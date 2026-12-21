<?php
declare(strict_types=1);

namespace Konten\Service;

use Konten\Model\Entity\ContentItem;
use RuntimeException;
use ZipArchive;

/**
 * Templat XLSX kosong untuk kalender konten baru. Lembar "Kalender Konten" memakai judul kolom yang sama dengan
 * ekspor panel, sehingga langsung bisa diunggah di Impor. Lembar "Petunjuk" memuat isian yang valid.
 * Tanpa baris contoh: baris contoh yang lupa dihapus akan ikut terimpor sebagai konten sungguhan.
 */
final class ContentTemplate
{
    public const HEADERS = [
        'Tanggal', 'Judul / brief', 'Topik', 'Pilar', 'Sub-pilar', 'Kanal', 'Detail kanal / format', 'PIC', 'Status',
        'CTA', 'Catatan / brief', 'Catatan revisi', 'Link draf', 'Link referensi', 'Link terbit', 'Agenda',
    ];
    private const WIDTHS = [12, 38, 24, 18, 16, 18, 24, 18, 14, 24, 36, 28, 26, 26, 26, 18];
    private const ROWS = 500;

    /**
     * @param list<string> $pillars nama pilar aktif
     * @param list<string> $pics nama PIC aktif
     * @return string isi berkas .xlsx
     */
    public function build(array $pillars, array $pics): string
    {
        if (!class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP zip tidak tersedia.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'tpl');
        if ($tmp === false) {
            throw new RuntimeException('Tidak dapat membuat berkas sementara.');
        }
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Tidak dapat membuat templat.');
        }
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rels('officeDocument', 'xl/workbook.xml'));
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->mainSheet());
        $zip->addFromString('xl/worksheets/sheet2.xml', $this->guideSheet($pillars, $pics));
        $zip->close();
        $bin = (string)file_get_contents($tmp);
        unlink($tmp);

        return $bin;
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function col(int $i): string
    {
        return chr(ord('A') + $i);
    }

    private static function str(string $ref, string $text, int $style = 0): string
    {
        $s = $style > 0 ? ' s="' . $style . '"' : '';

        return '<c r="' . $ref . '" t="inlineStr"' . $s . '><is><t xml:space="preserve">' . self::e($text) . '</t></is></c>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet2.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/></Types>';
    }

    private function rels(string $type, string $target): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/' . $type
            . '" Target="' . $target . '"/></Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>'
            . '<sheet name="Kalender Konten" sheetId="1" r:id="rId1"/><sheet name="Petunjuk" sheetId="2" r:id="rId2"/></sheets></workbook>';
    }

    private function workbookRels(): string
    {
        $t = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="' . $t . 'worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="' . $t . 'worksheet" Target="worksheets/sheet2.xml"/>'
            . '<Relationship Id="rId3" Type="' . $t . 'styles" Target="styles.xml"/></Relationships>';
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="yyyy\-mm\-dd"/></numFmts>'
            . '<fonts count="3"><font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="12"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF16315F"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="4"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1">'
            . '<alignment vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/>'
            . '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/></cellXfs></styleSheet>';
    }

    private function mainSheet(): string
    {
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach (self::WIDTHS as $i => $w) {
            $x .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $w . '" customWidth="1"' . ($i === 0 ? ' style="2"' : '') . '/>';
        }
        $x .= '</cols><sheetData><row r="1" ht="30" customHeight="1">';
        foreach (self::HEADERS as $i => $h) {
            $x .= self::str(self::col($i) . '1', $h, 1);
        }
        $statuses = implode(',', ContentItem::STATUSES);
        $x .= '</row></sheetData><dataValidations count="1"><dataValidation type="list" allowBlank="1" showErrorMessage="1" '
            . 'errorTitle="Status tidak dikenal" error="Pilih salah satu status dari daftar." sqref="I2:I' . (self::ROWS + 1) . '">'
            . '<formula1>"' . self::e($statuses) . '"</formula1></dataValidation></dataValidations></worksheet>';

        return $x;
    }

    /**
     * @param list<string> $pillars
     * @param list<string> $pics
     */
    private function guideSheet(array $pillars, array $pics): string
    {
        $lines = [
            [3, 'Cara memakai templat Kalender Konten'],
            [0, '1. Isi lembar "Kalender Konten" mulai baris 2. Jangan mengubah, menambah, atau mengurutkan ulang judul kolom di baris 1.'],
            [0, '2. Kolom wajib: Tanggal dan Judul / brief. Kolom lain boleh kosong.'],
            [0, '3. Tanggal ditulis 2027-01-31 (tahun-bulan-tanggal) atau tanggal biasa Excel.'],
            [0, '4. Kanal: kode dipisah koma, mis. FEED, STORY, REELS. Kode yang tidak dikenal diabaikan.'],
            [0, '5. PIC dan Pilar: tulis sesuai daftar di bawah. Nama baru dibuat otomatis saat impor; periksa pratinjau agar tidak terjadi salah ketik.'],
            [0, '6. Status: pilih dari daftar. Bila kosong, otomatis "Belum mulai".'],
            [0, '7. Link draf, referensi, dan terbit harus diawali http:// atau https://.'],
            [0, '8. Unggah di Kalender Konten → Impor. Ada pratinjau dulu; tidak ada yang tersimpan sebelum Anda menekan "Simpan impor".'],
            [0, '9. Konten dengan tanggal dan judul yang sama dengan yang sudah ada (termasuk yang diarsipkan) dilewati, tidak ditimpa.'],
            [0, ''],
            [3, 'Status yang valid'],
        ];
        foreach (ContentItem::STATUSES as $label) {
            $lines[] = [0, $label];
        }
        $lines[] = [0, ''];
        $lines[] = [3, 'Kode kanal'];
        foreach (ContentItem::CHANNELS as $code => $label) {
            $lines[] = [0, $code . ' = ' . $label];
        }
        $lines[] = [0, ''];
        $lines[] = [3, 'Pilar saat ini'];
        foreach ($pillars === [] ? ['(belum ada)'] : $pillars as $p) {
            $lines[] = [0, $p];
        }
        $lines[] = [0, ''];
        $lines[] = [3, 'PIC saat ini'];
        foreach ($pics === [] ? ['(belum ada)'] : $pics as $p) {
            $lines[] = [0, $p];
        }
        $x = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<cols><col min="1" max="1" width="120" customWidth="1"/></cols><sheetData>';
        foreach ($lines as $i => [$style, $text]) {
            $x .= '<row r="' . ($i + 1) . '">' . ($text === '' ? '' : self::str('A' . ($i + 1), $text, $style)) . '</row>';
        }

        return $x . '</sheetData></worksheet>';
    }
}
