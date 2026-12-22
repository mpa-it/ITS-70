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

    public function testRestoreAddsMissingAndRevertsChangedWithSafetyBackupAndNeverDeletes(): void
    {
        $keep = $this->item('Tetap Sama', '2027-08-01');
        $gone = $this->item('Akan Hilang', '2027-08-02', ['notes' => 'isi asli']);
        $chg = $this->item('Judul Asli', '2027-08-03');
        $this->loginFully('admin');
        $this->post('/admin/konten/backup/buat', ['jenis' => 'kalender']);
        $name = (new ContentBackup())->list('kalender')[0]['name'];

        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $t->deleteAll(['id' => $gone]); // hilang permanen
        $t->updateAll(['title' => 'Judul Diubah', 'archived' => '2027-08-04 00:00:00'], ['id' => $chg]);
        $extra = $this->item('Konten Baru Sesudah Backup', '2027-09-01');

        $this->get('/admin/konten/backup/pulihkan?berkas=' . rawurlencode($name));
        $this->assertResponseOk();
        $this->assertResponseContains('Akan Hilang');
        $this->assertResponseContains('Judul Asli');
        $this->assertSame(0, $t->find()->where(['id' => $gone])->count(), 'pratinjau tidak mengubah data');

        $this->post('/admin/konten/backup/pulihkan/simpan', ['berkas' => $name, 'mode' => 'hilang']);
        $this->assertRedirect('/admin/konten/backup');
        $this->assertSame('isi asli', $t->get($gone)->notes);
        $this->assertSame('Judul Diubah', $t->get($chg)->title, 'mode hilang tidak menyentuh yang sudah ada');

        $this->post('/admin/konten/backup/pulihkan/simpan', ['berkas' => $name, 'mode' => 'semua']);
        $this->assertSame('Judul Asli', $t->get($chg)->title);
        $this->assertNull($t->get($chg)->archived);
        $this->assertSame($keep, $t->get($keep)->id);
        $this->assertSame(1, $t->find()->where(['id' => $extra])->count(), 'konten baru tidak pernah dihapus');
        $this->assertGreaterThanOrEqual(3, count((new ContentBackup())->list('kalender')), 'backup pengaman otomatis dibuat');
        $this->assertSame(2, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'konten.backup_restored'])->count());

        $this->post('/admin/konten/backup/pulihkan/simpan', ['berkas' => $name, 'mode' => 'aneh']);
        $this->assertResponseCode(400);
        $this->get('/admin/konten/backup/pulihkan?berkas=' . rawurlencode('../x.json'));
        $this->assertResponseCode(404);
    }

    public function testMedkomCannotRestore(): void
    {
        $this->loginFully('medkom');
        $this->get('/admin/konten/backup/pulihkan?berkas=konten-kalender-20270101-000000.json');
        $this->assertResponseCode(403);
        $this->post('/admin/konten/backup/pulihkan/simpan', ['berkas' => 'x', 'mode' => 'hilang']);
        $this->assertResponseCode(403);
    }
}
