<?php
declare(strict_types=1);

namespace App\Service;

use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

/**
 * Pembaca XLSX minimal (tanpa pustaka luar): membaca nilai sel satu lembar sebagai teks.
 * Aman: menolak arsip > 25 MB setelah dibuka (zip bomb), tanpa entitas eksternal XML, tanpa rumus dieksekusi.
 */
final class XlsxReader
{
    private const MAX_UNPACKED = 25 * 1024 * 1024;

    /**
     * @return list<list<string>> baris -> sel (kolom A.. berurutan, sel kosong = '')
     */
    public static function rows(string $path, ?string $sheetName = null): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia; unggah berkas CSV.');
        }
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Berkas bukan XLSX yang valid.');
        }
        try {
            $total = 0;
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $total += (int)($st['size'] ?? 0);
            }
            if ($total > self::MAX_UNPACKED) {
                throw new RuntimeException('Isi berkas terlalu besar.');
            }
            $shared = [];
            $ss = $zip->getFromName('xl/sharedStrings.xml');
            if (is_string($ss)) {
                foreach (self::xml($ss)->si as $si) {
                    $shared[] = self::text($si);
                }
            }
            $sheetPath = self::sheetPath($zip, $sheetName);
            $xml = $zip->getFromName($sheetPath);
            if (!is_string($xml)) {
                throw new RuntimeException('Lembar kerja tidak ditemukan.');
            }
            $out = [];
            foreach (self::xml($xml)->sheetData->row as $row) {
                $cells = [];
                foreach ($row->c as $c) {
                    $ref = (string)$c['r'];
                    $col = self::colIndex((string)preg_replace('/\d+/', '', $ref));
                    $t = (string)$c['t'];
                    $v = (string)$c->v;
                    $val = match ($t) {
                        's' => $shared[(int)$v] ?? '',
                        'inlineStr' => self::text($c->is),
                        default => $v,
                    };
                    $cells[$col] = $val;
                }
                $line = [];
                $max = $cells === [] ? -1 : max(array_keys($cells));
                for ($i = 0; $i <= $max; $i++) {
                    $line[] = $cells[$i] ?? '';
                }
                $out[] = $line;
            }

            return $out;
        } finally {
            $zip->close();
        }
    }

    /** Nomor seri tanggal Excel (sistem 1900) -> Y-m-d; null bila bukan angka wajar. */
    public static function serialToDate(string $v): ?string
    {
        if (!is_numeric($v) || (float)$v < 1 || (float)$v > 80000) {
            return null;
        }

        return gmdate('Y-m-d', (int)round(((float)$v - 25569) * 86400));
    }

    private static function sheetPath(ZipArchive $zip, ?string $name): string
    {
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (!is_string($wb) || !is_string($rels)) {
            return 'xl/worksheets/sheet1.xml';
        }
        $target = [];
        foreach (self::xml($rels)->Relationship as $r) {
            $target[(string)$r['Id']] = (string)$r['Target'];
        }
        $w = self::xml($wb);
        foreach ($w->sheets->sheet as $s) {
            $rid = (string)$s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if ($name === null || (string)$s['name'] === $name) {
                $t = $target[$rid] ?? 'worksheets/sheet1.xml';

                return str_starts_with($t, '/') ? ltrim($t, '/') : 'xl/' . $t;
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    private static function xml(string $s): SimpleXMLElement
    {
        if (preg_match('/<!DOCTYPE/i', $s)) {
            throw new RuntimeException('XML tidak diizinkan (DOCTYPE).');
        }
        $prev = libxml_use_internal_errors(true);
        try {
            $x = simplexml_load_string($s, SimpleXMLElement::class, LIBXML_NONET);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
        if ($x === false) {
            throw new RuntimeException('XML rusak.');
        }

        return $x;
    }

    private static function text(?SimpleXMLElement $node): string
    {
        if ($node === null) {
            return '';
        }
        if (isset($node->t)) {
            $s = (string)$node->t;
            foreach ($node->r as $r) {
                $s .= (string)$r->t;
            }

            return $s;
        }
        $s = '';
        foreach ($node->r as $r) {
            $s .= (string)$r->t;
        }

        return $s;
    }

    private static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + ord($ch) - 64;
        }

        return max(0, $n - 1);
    }
}
