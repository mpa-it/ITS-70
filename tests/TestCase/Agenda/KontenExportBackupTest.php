<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Test\TestCase\AppTestCase;
use Konten\Service\ContentBackup;
use Konten\Service\ContentExporter;
use ZipArchive;

/** Ekspor kalender konten (CSV, Excel, PDF) dan backup kalender/arsip. */
class KontenExportBackupTest extends AppTestCase
{
    private function item(string $title, string $date, array $extra = []): int
    {
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $e = $t->newEmptyEntity();
        $e->patch(['title' => $title, 'platform' => 'instagram', 'scheduled_on' => $date, 'status' => 'todo'] + $extra, ['guard' => false]);

        return (int)$t->saveOrFail($e)->get('id');
    }

    protected function tearDown(): void
    {
        foreach (glob(ContentBackup::dir() . 'konten-*.json') ?: [] as $f) {
            unlink($f);
        }
        parent::tearDown();
    }

    public function testExportInThreeFormatsHasSameRowsAndNeutralisesFormulas(): void
    {
        $this->loginFully('admin');
        $this->item('=HYPERLINK("x")', '2027-08-01');
        $this->item('Konten Biasa (uji) \\ ok', '2027-08-02');

        $this->get('/admin/konten/ekspor?format=csv');
        $this->assertResponseOk();
        $this->assertContentType('text/csv');
        $csv = (string)$this->_response->getBody();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringContainsString('Konten Biasa', $csv);

        $this->get('/admin/konten/ekspor?format=xlsx');
        $this->assertResponseOk();
        $xlsx = (string)$this->_response->getBody();
        $this->assertStringStartsWith('PK', $xlsx);
        $tmp = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($tmp, $xlsx);
        $zip = new ZipArchive();
        $this->assertTrue($zip->open($tmp));
        $sheet = (string)$zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($tmp);
        $this->assertStringContainsString('Konten Biasa (uji)', $sheet);
        $this->assertStringContainsString('Judul / brief', $sheet);

        $this->get('/admin/konten/ekspor?format=pdf');
        $this->assertResponseOk();
        $this->assertContentType('application/pdf');
        $pdf = (string)$this->_response->getBody();
        $this->assertStringStartsWith('%PDF-1.4', $pdf);
        $this->assertStringContainsString('%%EOF', $pdf);
        $this->assertStringContainsString('startxref', $pdf);

        $this->get('/admin/konten/ekspor?format=docx');
        $this->assertResponseCode(400);
    }

    public function testPdfWrapsLongTextAndHandlesEmptyAndAccents(): void
    {
        $ex = new ContentExporter();
        $row = array_fill(0, count(ContentExporter::HEADERS), '');
        $row[0] = '2027-01-01';
        $row[2] = str_repeat('Peringatan Dasawarsa Pengabdian Sipil Édisi ', 40) . 'https://contoh.example/' . str_repeat('a', 300);
        $many = array_fill(0, 120, $row);
        $pdf = $ex->pdf($many, 'Uji', 'sub');
        $this->assertGreaterThan(2, preg_match_all('/\/Type \/Page /', $pdf));
        $this->assertStringStartsWith('%PDF-1.4', $ex->pdf([], 'Kosong', 'sub'));
    }

    public function testBackupCreatesFullCopiesAndOnlyAdminCanUseIt(): void
    {
        $live = $this->item('Konten Aktif', '2027-08-01', ['notes' => 'catatan penuh']);
        $arch = $this->item('Konten Arsip', '2027-07-01', ['archived' => '2027-07-02 00:00:00']);
        $this->loginFully('admin');
        $this->get('/admin/konten/backup');
        $this->assertResponseOk();
        $this->assertResponseContains('Buat backup sekarang');

        $this->post('/admin/konten/backup/buat', ['jenis' => 'kalender']);
        $this->assertRedirect('/admin/konten/backup');
        $this->post('/admin/konten/backup/buat', ['jenis' => 'arsip']);
        $svc = new ContentBackup();
        $k = $svc->list('kalender');
        $a = $svc->list('arsip');
        $this->assertCount(1, $k);
        $this->assertCount(1, $a);
        $kj = json_decode((string)file_get_contents((string)$svc->path($k[0]['name'])), true);
        $aj = json_decode((string)file_get_contents((string)$svc->path($a[0]['name'])), true);
        $this->assertSame([$live], array_map('intval', array_column($kj['konten'], 'id')));
        $this->assertSame('catatan penuh', $kj['konten'][0]['notes']);
        $this->assertSame([$arch], array_map('intval', array_column($aj['konten'], 'id')));
        $this->assertSame(2, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'konten.backup_created'])->count());

        $this->get('/admin/konten/backup/unduh?berkas=' . rawurlencode($k[0]['name']));
        $this->assertResponseOk();
        $this->get('/admin/konten/backup/unduh?berkas=' . rawurlencode('../../config/.env'));
        $this->assertResponseCode(404);
        $this->get('/admin/konten/backup/buat');
        $this->assertResponseCode(405);
        $this->post('/admin/konten/backup/buat', ['jenis' => 'lain']);
        $this->assertResponseCode(400);
    }

    public function testMedkomCannotAccessBackup(): void
    {
        $this->loginFully('medkom');
        $this->get('/admin/konten/backup');
        $this->assertResponseCode(403);
        $this->post('/admin/konten/backup/buat', ['jenis' => 'kalender']);
        $this->assertResponseCode(403);
    }
}
