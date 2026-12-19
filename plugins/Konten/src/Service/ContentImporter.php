<?php
declare(strict_types=1);

namespace Konten\Service;

use App\Service\XlsxReader;
use Cake\ORM\Locator\LocatorAwareTrait;
use DateTimeImmutable;
use Konten\Model\Entity\ContentItem;
use RuntimeException;

/**
 * Impor Kalender Konten dari XLSX ekspor kalender lama atau CSV ekspor panel ini.
 * Idempoten: kunci impor = sha1(tanggal|judul). Baris yang sudah ada TIDAK ditimpa (suntingan admin aman).
 * Pilar & PIC baru dibuat otomatis sesuai teks di berkas (tanpa menebak penggabungan nama).
 */
final class ContentImporter
{
    use LocatorAwareTrait;

    /** Judul kolom yang dikenali (huruf kecil) -> nama field. */
    public const HEADERS = [
        'tanggal' => 'date', 'judul / brief' => 'title', 'judul' => 'title', 'topik' => 'topic', 'pilar' => 'pillar',
        'sub-pilar' => 'sub_pillar', 'kanal' => 'channels', 'detail kanal / format' => 'format_detail', 'pic' => 'pics',
        'status' => 'status', 'cta' => 'cta', 'catatan / brief' => 'notes', 'catatan revisi' => 'revision_notes',
        'link draf' => 'link_draft', 'link referensi' => 'link_ref', 'link terbit' => 'link_published', 'agenda' => 'agenda_slug',
    ];

    private const STATUS_ALIASES = ['belum mulai' => 'todo', 'draf' => 'draft', 'proses' => 'draft'];
    private const CHANNEL_ALIASES = [
        'ALL IN' => 'ALLIN',
        'ALL-IN' => 'ALLIN',
        'YOUTUBE' => 'YT',
        'IG FEED' => 'FEED',
        'IG STORY' => 'STORY',
        'E-MAIL' => 'EMAIL',
        'WHATSAPP' => 'WA',
    ];

    /**
     * Baca berkas menjadi rekaman siap simpan + catatan masalah. Tidak menyentuh basis data kecuali membaca.
     * $includeExisting = true (dipakai Sinkronkan): baris yang kuncinya sudah ada tetap dikembalikan, tidak dilewati.
     * 'columns' = nama field yang kolomnya ADA di berkas (Sinkronkan hanya membandingkan kolom yang ada).
     *
     * @return array{records: list<array<string, mixed>>, invalid: list<array{0:int,1:string}>, warnings: list<array{0:int,1:string}>, existing: int, pillarsNew: list<string>, picsNew: list<string>, skippedHeaders: int, columns: list<string>}
     */
    public function parse(string $path, string $ext, bool $includeExisting = false): array
    {
        $rows = match ($ext) {
            'xlsx' => XlsxReader::rows($path, 'Kalender Konten'),
            'csv' => self::csvRows($path),
            default => throw new RuntimeException('Format tidak didukung. Gunakan XLSX atau CSV.'),
        };
        $map = null;
        $start = 0;
        foreach ($rows as $i => $r) {
            $m = [];
            foreach ($r as $c => $label) {
                $k = mb_strtolower(trim($label));
                if (isset(self::HEADERS[$k])) {
                    $m[$c] = self::HEADERS[$k];
                }
            }
            if (in_array('date', $m, true) && in_array('title', $m, true)) {
                $map = $m;
                $start = $i + 1;
                break;
            }
        }
        if ($map === null) {
            throw new RuntimeException('Kolom "Tanggal" dan "Judul" tidak ditemukan. Gunakan berkas ekspor Kalender Konten.');
        }
        $statusByLabel = [];
        foreach (ContentItem::STATUSES as $key => $label) {
            $statusByLabel[mb_strtolower($label)] = $key;
            $statusByLabel[$key] = $key;
        }
        $statusByLabel += self::STATUS_ALIASES;
        $items = $this->fetchTable('Konten.ContentItems');
        $pillarsKnown = array_map('mb_strtolower', $this->fetchTable('Konten.ContentPillars')->find()->all()->extract('name')->toList());
        $picsKnown = array_map('mb_strtolower', $this->fetchTable('Konten.ContentPics')->find()->all()->extract('name')->toList());
        $out = [
            'records' => [], 'invalid' => [], 'warnings' => [], 'existing' => 0, 'pillarsNew' => [], 'picsNew' => [], 'skippedHeaders' => 0,
            'columns' => array_values(array_unique($map)),
        ];
        $seen = [];
        for ($i = $start, $n = count($rows); $i < $n; $i++) {
            $line = $i + 1;
            $raw = [];
            foreach ($map as $c => $field) {
                $raw[$field] = trim((string)($rows[$i][$c] ?? ''));
            }
            if (implode('', $raw) === '') {
                continue;
            }
            $date = self::date($raw['date'] ?? '');
            if ($date === null) {
                if (($raw['title'] ?? '') === '') {
                    $out['skippedHeaders']++; // baris judul bulan, mis. "Oktober 2026"

                    continue;
                }
                $out['invalid'][] = [$line, 'Tanggal tidak dikenali: "' . ($raw['date'] ?? '') . '"'];

                continue;
            }
            $title = $raw['title'] ?? '';
            if ($title === '') {
                $out['invalid'][] = [$line, 'Judul kosong'];

                continue;
            }
            $statusText = mb_strtolower($raw['status'] ?? '');
            $status = $statusText === '' ? 'todo' : ($statusByLabel[$statusText] ?? null);
            if ($status === null) {
                $out['invalid'][] = [$line, 'Status tidak dikenal: "' . ($raw['status'] ?? '') . '"'];

                continue;
            }
            $channels = [];
            foreach (preg_split('/\s*,\s*/', strtoupper($raw['channels'] ?? '')) ?: [] as $code) {
                if ($code === '') {
                    continue;
                }
                $code = self::CHANNEL_ALIASES[$code] ?? $code;
                if (isset(ContentItem::CHANNELS[$code])) {
                    $channels[] = $code;
                } else {
                    $out['warnings'][] = [$line, 'Kanal "' . $code . '" diabaikan'];
                }
            }
            $pics = array_values(array_filter(array_map('trim', preg_split('/\s*,\s*/', $raw['pics'] ?? '') ?: []), static fn(string $p): bool => $p !== ''));
            foreach ($pics as $p) {
                if (!in_array(mb_strtolower($p), $picsKnown, true) && !in_array($p, $out['picsNew'], true)) {
                    $out['picsNew'][] = $p;
                }
            }
            $pillar = $raw['pillar'] ?? '';
            if ($pillar !== '' && !in_array(mb_strtolower($pillar), $pillarsKnown, true) && !in_array($pillar, $out['pillarsNew'], true)) {
                $out['pillarsNew'][] = $pillar;
            }
            $links = [];
            foreach (['link_draft', 'link_ref', 'link_published'] as $lf) {
                $v = $raw[$lf] ?? '';
                if ($v !== '' && !preg_match('#^https?://[^\s<>"]+$#i', $v)) {
                    $out['warnings'][] = [$line, 'Tautan tidak valid diabaikan: ' . mb_substr($v, 0, 60)];
                    $v = '';
                }
                $links[$lf] = $v === '' ? null : mb_substr($v, 0, 500);
            }
            $key = sha1($date . '|' . mb_strtolower($title));
            if (isset($seen[$key])) {
                $out['warnings'][] = [$line, 'Duplikat dalam berkas (tanggal & judul sama), dilewati'];

                continue;
            }
            $seen[$key] = true;
            if (!$includeExisting && $items->find()->where(['import_key' => $key])->count() > 0) {
                $out['existing']++;

                continue;
            }
            $platforms = array_values(array_unique(array_map(static fn(string $c): string => ContentItem::CHANNEL_PLATFORM[$c], $channels)));
            $out['records'][] = [
                'import_key' => $key, 'scheduled_on' => $date, 'title' => mb_substr($title, 0, 160), 'topic' => self::opt($raw['topic'] ?? '', 200),
                'pillar' => $pillar, 'sub_pillar' => self::opt($raw['sub_pillar'] ?? '', 60), 'channels' => $channels,
                'platform' => count($platforms) === 1 ? $platforms[0] : 'multi', 'format_detail' => self::opt($raw['format_detail'] ?? '', 200),
                'pics' => $pics, 'status' => $status, 'cta' => self::opt($raw['cta'] ?? '', 255), 'notes' => self::opt($raw['notes'] ?? '', 5000),
                'revision_notes' => self::opt($raw['revision_notes'] ?? '', 5000), 'agenda_slug' => self::opt($raw['agenda_slug'] ?? '', 80),
            ] + $links;
        }

        return $out;
    }

    /**
     * Simpan rekaman hasil parse(). Aman diulang: baris dengan kunci impor yang sudah ada dilewati.
     *
     * @param list<array<string, mixed>> $records
     * @return array{created:int, skipped:int, pillars:int, pics:int}
     */
    public function apply(array $records): array
    {
        $items = $this->fetchTable('Konten.ContentItems');
        $pillarsT = $this->fetchTable('Konten.ContentPillars');
        $picsT = $this->fetchTable('Konten.ContentPics');
        $res = ['created' => 0, 'skipped' => 0, 'pillars' => 0, 'pics' => 0];
        $items->getConnection()->transactional(function () use ($records, $items, $pillarsT, $picsT, &$res): void {
            $pillarId = [];
            foreach ($pillarsT->find()->all() as $p) {
                $pillarId[mb_strtolower((string)$p->get('name'))] = (int)$p->get('id');
            }
            $picId = [];
            foreach ($picsT->find()->all() as $p) {
                $picId[mb_strtolower((string)$p->get('name'))] = (int)$p->get('id');
            }
            foreach ($records as $r) {
                if ($items->find()->where(['import_key' => $r['import_key']])->count() > 0) {
                    $res['skipped']++;

                    continue;
                }
                $pid = null;
                $pname = (string)$r['pillar'];
                if ($pname !== '') {
                    $k = mb_strtolower($pname);
                    if (!isset($pillarId[$k])) {
                        $e = $pillarsT->newEntity(['name' => mb_substr($pname, 0, 60), 'sort' => count($pillarId) + 1]);
                        $pillarsT->saveOrFail($e);
                        $pillarId[$k] = (int)$e->get('id');
                        $res['pillars']++;
                    }
                    $pid = $pillarId[$k];
                }
                $ids = [];
                foreach ((array)$r['pics'] as $name) {
                    $k = mb_strtolower((string)$name);
                    if (!isset($picId[$k])) {
                        $e = $picsT->newEntity(['name' => mb_substr((string)$name, 0, 80), 'sort' => count($picId) + 1]);
                        $picsT->saveOrFail($e);
                        $picId[$k] = (int)$e->get('id');
                        $res['pics']++;
                    }
                    $ids[] = $picId[$k];
                }
                $data = $r;
                unset($data['pillar'], $data['pics'], $data['import_key']);
                $data['pillar_id'] = $pid;
                $data['pic_ids'] = $ids;
                $item = $items->newEntity($data);
                $item->set('import_key', $r['import_key']);
                $items->saveOrFail($item);
                $res['created']++;
            }
        });

        return $res;
    }

    private static function opt(string $v, int $max): ?string
    {
        return $v === '' ? null : mb_substr($v, 0, $max);
    }

    private static function date(string $v): ?string
    {
        if ($v === '') {
            return null;
        }
        if (is_numeric($v)) {
            return XlsxReader::serialToDate($v);
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'Y-m-d H:i:s'] as $f) {
            $d = DateTimeImmutable::createFromFormat('!' . $f, $v);
            if ($d !== false && $d->format($f) === $v) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }

    /** @return list<list<string>> */
    private static function csvRows(string $path): array
    {
        $fh = fopen($path, 'rb');
        if ($fh === false) {
            throw new RuntimeException('Berkas tidak dapat dibaca.');
        }
        $first = (string)fgets($fh);
        rewind($fh);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $out = [];
        while (($r = fgetcsv($fh, 0, $delim, '"', '')) !== false) {
            $row = array_map(static fn($c): string => (string)$c, $r);
            if ($out === [] && isset($row[0])) {
                $row[0] = (string)preg_replace('/^\xEF\xBB\xBF/', '', $row[0]); // BOM
            }
            // Ekspor kami menetralkan rumus dengan awalan petik; kembalikan nilainya.
            $out[] = array_map(static fn(string $c): string => preg_match("/^'[=+\-@]/", $c) ? substr($c, 1) : $c, $row);
        }
        fclose($fh);

        return $out;
    }
}
