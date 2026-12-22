<?php
declare(strict_types=1);

namespace Konten\Service;

use App\Service\Clock;
use Cake\ORM\TableRegistry;
use RuntimeException;

/**
 * Backup Kalender Konten: salinan penuh (semua kolom) ke berkas JSON di storage/backups/konten (di luar webroot).
 * - "kalender": konten aktif. - "arsip": konten yang diarsipkan dan yang dihapus (hapus-lunak).
 * Hanya menyalin; tidak pernah mengubah atau menghapus data konten. Backup tertua dipangkas (simpan KEEP terbaru per jenis).
 */
final class ContentBackup
{
    public const KINDS = ['kalender' => 'Kalender aktif', 'arsip' => 'Arsip (diarsipkan + terhapus)'];
    public const KEEP = 30;

    public static function dir(): string
    {
        $d = ROOT . DS . 'storage' . DS . 'backups' . DS . 'konten' . DS;
        if (!is_dir($d) && !mkdir($d, 0700, true) && !is_dir($d)) {
            throw new RuntimeException('Folder backup tidak dapat dibuat.');
        }

        return $d;
    }

    /** @return array{name:string, count:int} */
    public function create(string $kind): array
    {
        if (!isset(self::KINDS[$kind])) {
            throw new RuntimeException('Jenis backup tidak dikenal.');
        }
        $items = TableRegistry::getTableLocator()->get('Konten.ContentItems');
        $q = $items->find()->disableHydration()->orderBy(['scheduled_on' => 'ASC', 'id' => 'ASC']);
        $q = $kind === 'kalender'
            ? $q->where(['deleted IS' => null, 'archived IS' => null])
            : $q->where(['OR' => ['archived IS NOT' => null, 'deleted IS NOT' => null]]);
        $rows = array_map(static function (array $r): array {
            return array_map(static fn($v) => is_object($v) && method_exists($v, 'format') ? $v->format('Y-m-d H:i:s') : $v, $r);
        }, $q->all()->toList());
        $now = Clock::now()->setTimezone('Asia/Jakarta');
        $payload = [
            'format' => 'konten-backup/1', 'jenis' => $kind, 'dibuat' => $now->format('c'), 'jumlah' => count($rows),
            'pilar' => TableRegistry::getTableLocator()->get('Konten.ContentPillars')->find()->disableHydration()->all()->toList(),
            'pic' => TableRegistry::getTableLocator()->get('Konten.ContentPics')->find()->disableHydration()->all()->toList(),
            'konten' => $rows,
        ];
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($json === false) {
            throw new RuntimeException('Backup gagal disusun.');
        }
        $dir = self::dir();
        $base = 'konten-' . $kind . '-' . $now->format('Ymd-His');
        $name = $base . '.json';
        $n = 2;
        while (is_file($dir . $name)) { // jangan pernah menimpa backup yang sudah ada (mis. dua backup dalam satu detik)
            $name = $base . '-' . $n++ . '.json';
        }
        $tmp = $dir . $name . '.tmp';
        if (file_put_contents($tmp, $json, LOCK_EX) === false || !rename($tmp, $dir . $name)) {
            throw new RuntimeException('Backup tidak dapat disimpan.');
        }
        chmod($dir . $name, 0600);
        $this->prune($kind);

        return ['name' => $name, 'count' => count($rows)];
    }

    /** @return list<array{name:string, size:int, time:int}> terbaru dulu */
    public function list(string $kind): array
    {
        $out = [];
        foreach (glob(self::dir() . 'konten-' . $kind . '-*.json') ?: [] as $f) {
            $out[] = ['name' => basename($f), 'size' => (int)filesize($f), 'time' => (int)filemtime($f)];
        }
        usort($out, static fn(array $a, array $b): int => strnatcmp($b['name'], $a['name']));

        return $out;
    }

    /** Jalur berkas backup yang valid, atau null (nama di-whitelist ketat: tidak ada penelusuran folder). */
    public function path(string $name): ?string
    {
        if (preg_match('/^konten-(kalender|arsip)-\d{8}-\d{6}(-\d+)?\.json$/', $name) !== 1) {
            return null;
        }
        $p = self::dir() . $name;

        return is_file($p) ? $p : null;
    }

    private function prune(string $kind): void
    {
        foreach (array_slice($this->list($kind), self::KEEP) as $old) {
            unlink(self::dir() . $old['name']);
        }
    }
}
