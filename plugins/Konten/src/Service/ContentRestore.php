<?php
declare(strict_types=1);

namespace Konten\Service;

use App\Service\Clock;
use Cake\Database\Expression\QueryExpression;
use Cake\ORM\TableRegistry;
use RuntimeException;

/**
 * Pemulihan Kalender Konten dari berkas backup (JSON). Tidak pernah menghapus data.
 * - mode "hilang": hanya menambahkan konten yang tidak ada lagi di basis data (id asli dipertahankan).
 * - mode "semua": menambahkan yang hilang DAN mengembalikan isi/status konten yang berbeda ke versi backup.
 * Sebelum menyimpan, kondisi saat ini selalu dibackup otomatis (kalender + arsip) sehingga pemulihan bisa dibatalkan.
 */
final class ContentRestore
{
    public const MODES = ['hilang' => 'Tambahkan yang hilang saja', 'semua' => 'Tambahkan yang hilang dan kembalikan yang berubah'];
    /** Kolom yang tidak dibandingkan (berubah otomatis). */
    private const IGNORED = ['id', 'version', 'created', 'modified'];
    private const SAMPLE = 25;

    /** @return array<string, mixed> */
    public function load(string $path): array
    {
        $raw = (string)file_get_contents($path);
        $data = json_decode($raw, true);
        if (!is_array($data) || ($data['format'] ?? '') !== 'konten-backup/1' || !isset($data['konten']) || !is_array($data['konten'])) {
            throw new RuntimeException('Berkas backup tidak valid.');
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{total:int, missing:int, differs:int, same:int, orphanPillars:int, sample:list<array{id:int, title:string, kind:string}>}
     */
    public function plan(array $data): array
    {
        $r = ['total' => 0, 'missing' => 0, 'differs' => 0, 'same' => 0, 'orphanPillars' => 0, 'sample' => []];
        $pillarIds = $this->ids('Konten.ContentPillars');
        foreach ($this->rows($data) as $row) {
            $r['total']++;
            $cur = $this->current((int)$row['id']);
            $kind = $cur === null ? 'hilang' : ($this->differs($row, $cur) ? 'berbeda' : 'sama');
            if ($kind === 'hilang') {
                $r['missing']++;
            } elseif ($kind === 'berbeda') {
                $r['differs']++;
            } else {
                $r['same']++;
                continue;
            }
            if (!empty($row['pillar_id']) && !isset($pillarIds[(int)$row['pillar_id']])) {
                $r['orphanPillars']++;
            }
            if (count($r['sample']) < self::SAMPLE) {
                $r['sample'][] = ['id' => (int)$row['id'], 'title' => (string)($row['title'] ?? ''), 'kind' => $kind];
            }
        }

        return $r;
    }

    /**
     * @param array<string, mixed> $data
     * @return array{inserted:int, updated:int, skipped:int, safety:list<string>}
     */
    public function apply(array $data, string $mode): array
    {
        if (!isset(self::MODES[$mode])) {
            throw new RuntimeException('Mode pemulihan tidak dikenal.');
        }
        $rows = $this->rows($data);
        $backup = new ContentBackup();
        $safety = [$backup->create('kalender')['name'], $backup->create('arsip')['name']];
        $items = TableRegistry::getTableLocator()->get('Konten.ContentItems');
        $cols = array_values($items->getSchema()->columns());
        $now = Clock::now()->format('Y-m-d H:i:s');
        $out = ['inserted' => 0, 'updated' => 0, 'skipped' => 0, 'safety' => $safety];
        $items->getConnection()->transactional(function () use ($rows, $mode, $items, $cols, $now, &$out): void {
            foreach ($rows as $row) {
                $vals = $this->clean($row, $cols);
                $cur = $this->current((int)$row['id']);
                if ($cur === null) {
                    $items->getConnection()->insert($items->getTable(), $vals);
                    $out['inserted']++;
                } elseif ($mode === 'semua' && $this->differs($row, $cur)) {
                    unset($vals['id'], $vals['created'], $vals['version']);
                    $vals['modified'] = $now;
                    $items->updateAll($vals, ['id' => (int)$row['id']]);
                    $items->updateAll(new QueryExpression('version = version + 1'), ['id' => (int)$row['id']]);
                    $out['updated']++;
                } else {
                    $out['skipped']++;
                }
            }
        });

        return $out;
    }

    /**
     * @param array<string, mixed> $data
     * @return list<array<string, mixed>>
     */
    private function rows(array $data): array
    {
        $out = [];
        foreach ($data['konten'] as $row) {
            if (is_array($row) && isset($row['id']) && is_numeric($row['id']) && isset($row['title'], $row['scheduled_on'])) {
                $out[] = $row;
            }
        }

        return $out;
    }

    /**
     * @param array<string, mixed> $row
     * @param list<string> $cols
     * @return array<string, mixed>
     */
    private function clean(array $row, array $cols): array
    {
        $v = [];
        foreach ($cols as $c) {
            if (array_key_exists($c, $row)) {
                $v[$c] = $row[$c];
            }
        }
        $v['scheduled_on'] = substr((string)$row['scheduled_on'], 0, 10);
        $v['id'] = (int)$row['id'];

        return $v;
    }

    /** @return array<string, mixed>|null */
    private function current(int $id): ?array
    {
        $r = TableRegistry::getTableLocator()->get('Konten.ContentItems')->find()->disableHydration()->where(['id' => $id])->first();
        if (!is_array($r)) {
            return null;
        }

        return array_map(static fn($v) => is_object($v) && method_exists($v, 'format') ? $v->format('Y-m-d H:i:s') : $v, $r);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, mixed> $cur
     */
    private function differs(array $row, array $cur): bool
    {
        foreach ($cur as $k => $v) {
            if (in_array($k, self::IGNORED, true) || !array_key_exists($k, $row)) {
                continue;
            }
            $a = $k === 'scheduled_on' ? substr((string)$row[$k], 0, 10) : $row[$k];
            $b = $k === 'scheduled_on' ? substr((string)$v, 0, 10) : $v;
            if ((string)($a ?? '') !== (string)($b ?? '')) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, true> */
    private function ids(string $alias): array
    {
        $out = [];
        foreach (TableRegistry::getTableLocator()->get($alias)->find()->select(['id'])->disableHydration()->all() as $r) {
            $out[(int)$r['id']] = true;
        }

        return $out;
    }
}
