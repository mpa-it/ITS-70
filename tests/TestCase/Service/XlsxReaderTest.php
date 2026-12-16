<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\XlsxReader;
use Cake\TestSuite\TestCase;
use RuntimeException;
use ZipArchive;

/** Pembaca XLSX minimal: shared strings, inline string, kolom kosong, pilih lembar, dan penolakan berkas berbahaya. */
class XlsxReaderTest extends TestCase
{
    /**
     * @var list<string>
     */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();
        if (!class_exists(ZipArchive::class)) {
            $this->markTestSkipped('Ekstensi zip tidak tersedia.');
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->files as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        parent::tearDown();
    }

    /** @param array<string, string> $entries */
    private function zip(array $entries): string
    {
        $path = (string)tempnam(TMP, 'xlsx');
        $this->files[] = $path;
        $z = new ZipArchive();
        $z->open($path, ZipArchive::OVERWRITE);
        foreach ($entries as $name => $body) {
            $z->addFromString($name, $body);
        }
        $z->close();

        return $path;
    }

    private function sheet(string $rows): string
    {
        return '<?xml version="1.0"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>'
            . $rows . '</sheetData></worksheet>';
    }

    private function workbook(): array
    {
        $r = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';

        return [
            'xl/workbook.xml' => '<?xml version="1.0"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="' . $r . '">'
                . '<sheets><sheet name="Petunjuk" sheetId="1" r:id="rId1"/><sheet name="Tamu" sheetId="2" r:id="rId2"/></sheets></workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                . '<Relationship Id="rId1" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Target="/xl/worksheets/sheet2.xml"/></Relationships>',
            'xl/sharedStrings.xml' => '<?xml version="1.0"?><sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                . '<si><t>Nama</t></si><si><r><t>Keluarga </t></r><r><t>Sari</t></r></si></sst>',
            'xl/worksheets/sheet1.xml' => $this->sheet('<row r="1"><c r="A1" t="inlineStr"><is><t>Baca saya</t></is></c></row>'),
            'xl/worksheets/sheet2.xml' => $this->sheet(
                '<row r="1"><c r="A1" t="s"><v>0</v></c><c r="C1" t="inlineStr"><is><t>Jumlah</t></is></c></row>'
                . '<row r="2"><c r="A2" t="s"><v>1</v></c><c r="C2"><v>4</v></c></row><row r="3"></row>',
            ),
        ];
    }

    public function testReadsNamedSheetWithSharedAndInlineStringsAndGaps(): void
    {
        $p = $this->zip($this->workbook());
        $this->assertSame([['Nama', '', 'Jumlah'], ['Keluarga Sari', '', '4'], []], XlsxReader::rows($p, 'Tamu'));
        $this->assertSame([['Baca saya']], XlsxReader::rows($p), 'tanpa nama: lembar pertama');
        $this->assertSame([['Baca saya']], XlsxReader::rows($p, 'Tidak Ada'), 'nama tak dikenal: cadangan sheet1');
    }

    public function testFallsBackToSheet1WithoutWorkbookAndReadsWideColumns(): void
    {
        $p = $this->zip(['xl/worksheets/sheet1.xml' => $this->sheet('<row r="1"><c r="AB1" t="inlineStr"><is><r><t>a</t></r><r><t>b</t></r></is></c></row>')]);
        $rows = XlsxReader::rows($p);
        $this->assertCount(28, $rows[0]);
        $this->assertSame('ab', $rows[0][27]);
    }

    public function testRejectsInvalidArchiveMissingSheetDoctypeAndBrokenXml(): void
    {
        $bad = (string)tempnam(TMP, 'xlsx');
        $this->files[] = $bad;
        file_put_contents($bad, 'bukan zip');
        $cases = [
            'Berkas bukan XLSX yang valid.' => $bad,
            'Lembar kerja tidak ditemukan.' => $this->zip(['lain.txt' => 'x']),
            'XML tidak diizinkan (DOCTYPE).' => $this->zip(['xl/worksheets/sheet1.xml' => '<?xml version="1.0"?><!DOCTYPE x [<!ENTITY e SYSTEM "file:///etc/passwd">]><x/>']),
            'XML rusak.' => $this->zip(['xl/worksheets/sheet1.xml' => '<worksheet><sheetData>']),
        ];
        foreach ($cases as $msg => $path) {
            try {
                XlsxReader::rows($path);
                $this->fail('Harus ditolak: ' . $msg);
            } catch (RuntimeException $e) {
                $this->assertSame($msg, $e->getMessage());
            }
        }
    }

    public function testRejectsZipBomb(): void
    {
        $p = $this->zip(['xl/worksheets/sheet1.xml' => str_repeat(' ', 26 * 1024 * 1024)]);
        $this->expectExceptionMessage('Isi berkas terlalu besar.');
        XlsxReader::rows($p);
    }

    public function testSerialToDate(): void
    {
        $this->assertSame('2027-01-01', XlsxReader::serialToDate('46388'));
        $this->assertNull(XlsxReader::serialToDate('abc'));
        $this->assertNull(XlsxReader::serialToDate('0'));
        $this->assertNull(XlsxReader::serialToDate('90000'));
    }
}
