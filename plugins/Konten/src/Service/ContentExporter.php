<?php
declare(strict_types=1);

namespace Konten\Service;

use Konten\Model\Entity\ContentItem;
use LogicException;
use RuntimeException;
use ZipArchive;

/**
 * Ekspor Kalender Konten ke tiga format (CSV, Excel XLSX, PDF) dari satu sumber baris yang sama,
 * sehingga isi ketiganya selalu identik. Tanpa pustaka luar. CSV/XLSX menetralkan sel berawalan rumus.
 */
final class ContentExporter
{
    public const FORMATS = [
        'csv' => 'text/csv; charset=UTF-8',
        'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'pdf' => 'application/pdf',
    ];

    /** Judul kolom: sama dengan templat/impor (ditambah "Hari"). */
    public const HEADERS = [
        'Tanggal', 'Hari', 'Judul / brief', 'Topik', 'Pilar', 'Sub-pilar', 'Kanal', 'Detail kanal / format', 'PIC', 'Status',
        'CTA', 'Catatan / brief', 'Catatan revisi', 'Link draf', 'Link referensi', 'Link terbit', 'Agenda',
    ];
    private const XLSX_WIDTHS = [12, 10, 38, 24, 18, 16, 18, 24, 18, 14, 24, 36, 28, 26, 26, 26, 18];
    private const DAYS = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Kolom PDF: indeks kolom HEADERS => lebar relatif. */
    private const PDF_COLS = [0 => 62, 2 => 200, 3 => 130, 4 => 90, 6 => 80, 8 => 100, 9 => 64];

    /** Lebar glif Helvetica (per 1000 em) untuk ASCII 32..126. */
    private const W = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278,
        584, 584, 584, 556, 1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667,
        944, 667, 667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, 556, 556,
        333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,
    ];

    /**
     * @param iterable<mixed> $items
     * @param array<int, string> $pillars id => nama
     * @param array<int, string> $pics id => nama
     * @return list<list<string>>
     */
    public function rows(iterable $items, array $pillars, array $pics): array
    {
        $out = [];
        foreach ($items as $i) {
            if (!$i instanceof ContentItem) {
                continue;
            }
            $picNames = array_values(array_filter(array_map(static fn(int $id): string => $pics[$id] ?? '', $i->picIdList())));
            $out[] = array_map(static fn($v): string => (string)$v, [
                $i->scheduled_on->format('Y-m-d'), self::DAYS[(int)$i->scheduled_on->format('N')], $i->title, $i->topic,
                $i->pillar_id !== null ? ($pillars[$i->pillar_id] ?? '') : '', $i->sub_pillar, implode(', ', $i->channelList()), $i->format_detail,
                implode(', ', $picNames), ContentItem::STATUSES[$i->status] ?? $i->status, $i->cta, $i->notes, $i->revision_notes,
                $i->link_draft, $i->link_ref, $i->link_published, $i->agenda_slug,
            ]);
        }

        return $out;
    }

    /** @param list<list<string>> $rows */
    public function csv(array $rows): string
    {
        $fh = fopen('php://temp', 'w+');
        if ($fh === false) {
            throw new LogicException('Tidak dapat membuat berkas sementara.');
        }
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, self::HEADERS, ',', '"', '');
        foreach ($rows as $r) {
            fputcsv($fh, array_map([self::class, 'safe'], $r), ',', '"', '');
        }
        rewind($fh);
        $csv = (string)stream_get_contents($fh);
        fclose($fh);

        return $csv;
    }

    /** Netralkan sel berawalan rumus (CSV injection). */
    public static function safe(string $v): string
    {
        return preg_match('/^[=+\-@\t\r]/', $v) === 1 ? "'" . $v : $v;
    }

    /** @param list<list<string>> $rows */
    public function xlsx(array $rows, string $sheetTitle = 'Kalender Konten'): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'xls');
        if ($tmp === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara.');
        }
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat berkas Excel.');
        }
        $ns = 'http://schemas.openxmlformats.org/';
        $head = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>';
        $zip->addFromString('[Content_Types].xml', $head . '<Types xmlns="' . $ns . 'package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', $head . '<Relationships xmlns="' . $ns . 'package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', $head
            . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . self::e(mb_substr($sheetTitle, 0, 31)) . '" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', $head . '<Relationships xmlns="' . $ns . 'package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/styles.xml', $head . '<styleSheet xmlns="' . $ns . 'spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/>'
            . '<color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts><fills count="3"><fill>'
            . '<patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill><fill>'
            . '<patternFill patternType="solid"><fgColor rgb="FF013880"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills><borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="3"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1">'
            . '<alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyAlignment="1">'
            . '<alignment vertical="top" wrapText="1"/></xf></cellXfs></styleSheet>');
        $n = count(self::HEADERS);
        $x = $head . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach (self::XLSX_WIDTHS as $i => $w) {
            $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"/>';
        }
        $x .= '</cols><sheetData><row r="1" ht="28" customHeight="1">';
        foreach (self::HEADERS as $i => $h) {
            $x .= self::cell($i, 1, $h, 1);
        }
        $x .= '</row>';
        foreach ($rows as $ri => $r) {
            $x .= '<row r="' . ($ri + 2) . '">';
            foreach ($r as $ci => $v) {
                if ($v !== '') {
                    $x .= self::cell($ci, $ri + 2, $v, 2);
                }
            }
            $x .= '</row>';
        }
        $x .= '</sheetData><autoFilter ref="A1:' . self::col($n - 1) . (count($rows) + 1) . '"/></worksheet>';
        $zip->addFromString('xl/worksheets/sheet1.xml', $x);
        $zip->close();
        $bin = (string)file_get_contents($tmp);
        unlink($tmp);

        return $bin;
    }

    /**
     * PDF A4 lanskap, tabel dengan baris ber-pembungkus teks dan judul kolom yang diulang di tiap halaman.
     *
     * @param list<list<string>> $rows
     */
    public function pdf(array $rows, string $title, string $subtitle): string
    {
        $pageW = 842.0;
        $pageH = 595.0;
        $m = 28.0;
        $sum = array_sum(self::PDF_COLS);
        $cols = [];
        $x = $m;
        foreach (self::PDF_COLS as $idx => $w) {
            $cw = $w / $sum * ($pageW - 2 * $m);
            $cols[$idx] = [$x, $cw];
            $x += $cw;
        }
        $fs = 7.5;
        $lh = 9.5;
        $pages = [];
        $cur = '';
        $y = 0.0;
        $newPage = function () use (&$cur, &$y, &$pages, $title, $subtitle, $pageW, $pageH, $m, $cols, $lh): void {
            if ($cur !== '') {
                $pages[] = $cur;
            }
            $cur = '0.004 0.22 0.502 rg ' . self::n($m) . ' ' . self::n($pageH - 52) . ' ' . self::n($pageW - 2 * $m) . ' 24 re f '
                . self::text($title, $m + 8, $pageH - 40, 12, 'F2', '1 1 1');
            $cur .= self::text($subtitle, $m, $pageH - 64, 8, 'F1', '0.35 0.35 0.35');
            $y = $pageH - 78;
            $cur .= '0.004 0.22 0.502 rg ' . self::n($m) . ' ' . self::n($y - 4 - $lh) . ' ' . self::n($pageW - 2 * $m) . ' ' . self::n($lh + 5) . ' re f ';
            foreach ($cols as $idx => [$cx]) {
                $cur .= self::text(self::HEADERS[$idx], $cx + 3, $y - $lh + 2, 7.5, 'F2', '1 1 1');
            }
            $y -= $lh + 8;
        };
        $newPage();
        foreach ($rows as $ri => $r) {
            $cells = [];
            $maxLines = 1;
            foreach ($cols as $idx => [, $cw]) {
                $cells[$idx] = self::wrap($r[$idx] ?? '', $cw - 6, $fs);
                $maxLines = max($maxLines, count($cells[$idx]));
            }
            $maxLines = min($maxLines, 8);
            $h = $maxLines * $lh + 5;
            if ($y - $h < 34) {
                $newPage();
            }
            if ($ri % 2 === 1) {
                $cur .= '0.94 0.96 0.99 rg ' . self::n($m) . ' ' . self::n($y - $h + 3) . ' ' . self::n($pageW - 2 * $m) . ' ' . self::n($h) . ' re f ';
            }
            foreach ($cols as $idx => [$cx]) {
                foreach (array_slice($cells[$idx] ?? [], 0, $maxLines) as $li => $line) {
                    $cur .= self::text($line, $cx + 3, $y - ($li + 1) * $lh + 2, $fs, 'F1', '0.1 0.1 0.15');
                }
            }
            $y -= $h;
        }
        if ($rows === []) {
            $cur .= self::text('Tidak ada konten pada pilihan ini.', $m + 3, $y - 12, 9, 'F1', '0.35 0.35 0.35');
        }
        $pages[] = $cur;
        $total = count($pages);
        foreach ($pages as $pi => $content) {
            $pages[$pi] = $content
                . self::text('Halaman ' . ($pi + 1) . ' dari ' . $total . '  |  Goes to 70th Teknik Sipil ITS', $m, 18, 7, 'F1', '0.45 0.45 0.45');
        }

        return $this->assemblePdf($pages, $pageW, $pageH);
    }

    /** @param list<string> $pages */
    private function assemblePdf(array $pages, float $w, float $h): string
    {
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $n = count($pages);
        for ($i = 0; $i < $n; $i++) {
            $kids[] = (6 + $i * 2) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $n . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objs[5] = '<< /Producer (Goes to 70th Teknik Sipil ITS) >>';
        foreach ($pages as $i => $content) {
            $pn = 6 + $i * 2;
            $objs[$pn] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::n($w) . ' ' . self::n($h) . '] '
                . '/Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . ($pn + 1) . ' 0 R >>';
            $filter = '';
            if (function_exists('gzcompress')) {
                $z = gzcompress($content, 6);
                if ($z !== false) {
                    $content = $z;
                    $filter = ' /Filter /FlateDecode';
                }
            }
            $objs[$pn + 1] = '<< /Length ' . strlen($content) . $filter . " >>\nstream\n" . $content . "\nendstream";
        }
        ksort($objs);
        $out = "%PDF-1.4\n";
        $offs = [];
        foreach ($objs as $num => $body) {
            $offs[$num] = strlen($out);
            $out .= $num . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $max = (int)max(array_keys($objs));
        $out .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offs[$i]);
        }

        return $out . 'trailer << /Size ' . ($max + 1) . ' /Root 1 0 R /Info 5 0 R >>' . "\nstartxref\n" . $xref . "\n%%EOF\n";
    }

    private static function n(float $v): string
    {
        return rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.');
    }

    private static function text(string $s, float $x, float $y, float $size, string $font, string $rgb): string
    {
        $enc = (string)mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        $enc = str_replace(['\\', '(', ')', "\r", "\n"], ['\\\\', '\\(', '\\)', ' ', ' '], $enc);

        return 'BT ' . $rgb . ' rg /' . $font . ' ' . self::n($size) . ' Tf ' . self::n($x) . ' ' . self::n($y) . ' Td (' . $enc . ') Tj ET ';
    }

    private static function width(string $s, float $size): float
    {
        $t = 0;
        $len = mb_strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $o = mb_ord(mb_substr($s, $i, 1)) ?: 63;
            $t += $o >= 32 && $o <= 126 ? self::W[$o - 32] : 556;
        }

        return $t * $size / 1000;
    }

    /** @return list<string> */
    private static function wrap(string $s, float $maxW, float $size): array
    {
        $s = trim((string)preg_replace('/\s+/u', ' ', $s));
        if ($s === '') {
            return [''];
        }
        $lines = [];
        $line = '';
        foreach (explode(' ', $s) as $word) {
            while (self::width($word, $size) > $maxW && mb_strlen($word) > 1) { // kata terlalu panjang (mis. tautan)
                $cut = mb_strlen($word);
                while ($cut > 1 && self::width(mb_substr($word, 0, $cut), $size) > $maxW) {
                    $cut--;
                }
                if ($line !== '') {
                    $lines[] = $line;
                    $line = '';
                }
                $lines[] = mb_substr($word, 0, $cut);
                $word = mb_substr($word, $cut);
            }
            $try = $line === '' ? $word : $line . ' ' . $word;
            if ($line !== '' && self::width($try, $size) > $maxW) {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function col(int $i): string
    {
        return $i < 26 ? chr(65 + $i) : chr(64 + intdiv($i, 26)) . chr(65 + $i % 26);
    }

    private static function cell(int $col, int $row, string $text, int $style): string
    {
        $clean = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $text);

        return '<c r="' . self::col($col) . $row . '" t="inlineStr" s="' . $style . '"><is><t xml:space="preserve">' . self::e($clean) . '</t></is></c>';
    }
}
