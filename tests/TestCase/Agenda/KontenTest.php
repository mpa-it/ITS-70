<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Test\TestCase\AppTestCase;
use Konten\Model\Entity\ContentItem;
use Konten\Service\ContentImporter;
use Laminas\Diactoros\UploadedFile;

class KontenTest extends AppTestCase
{
    private function item(string $title = 'Teaser Civil Run'): ContentItem
    {
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $e = $t->newEmptyEntity();
        $e->patch(['title' => $title, 'platform' => 'instagram', 'scheduled_on' => '2027-08-01', 'status' => 'draft'], ['guard' => false]);

        $t->saveOrFail($e);

        return $t->get($e->id);
    }

    /** @return array<string, mixed> */
    private function data(array $over = []): array
    {
        return $over + ['title' => 'Konten Baru', 'platform' => 'tiktok', 'scheduled_on' => '2027-09-01', 'status' => 'idea', 'caption' => 'c'];
    }

    public function testAnonymousIsRedirected(): void
    {
        $this->get('/admin/konten');
        $this->assertRedirectContains('/admin/masuk');
    }

    public function testMedkomCanViewAndEditButNotCreateDeleteOrArchive(): void
    {
        $i = $this->item();
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseOk();
        $this->assertResponseContains('Teaser Civil Run');
        $this->assertResponseNotContains('Tambah konten');
        $this->get('/admin/konten/baru');
        $this->assertResponseCode(403);
        $this->post('/admin/konten/baru', $this->data());
        $this->assertResponseCode(403);
        $this->post('/admin/konten/' . $i->id . '/ubah', $this->data(['title' => 'Diubah Medkom', 'status' => 'review', 'version' => $i->version]));
        $this->assertRedirect('/admin/konten');
        $row = $this->getTableLocator()->get('Konten.ContentItems')->get($i->id);
        $this->assertSame('Diubah Medkom', $row->title);
        $this->assertSame('review', $row->status);
        $this->assertSame(0, $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Konten Baru'])->count());
        $this->get('/admin/konten/' . $i->id . '/ubah');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Hapus konten');
        $this->assertResponseNotContains('Arsipkan konten');
        $this->post('/admin/konten/' . $i->id . '/hapus', ['back' => '/admin/konten']);
        $this->assertResponseCode(403);
        $this->post('/admin/konten/' . $i->id . '/arsip', ['back' => '/admin/konten']);
        $this->assertResponseCode(403);
        $this->assertNull($this->getTableLocator()->get('Konten.ContentItems')->get($i->id)->deleted, 'Medkom tidak boleh menghapus');
        $this->assertSame(0, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'konten.deleted'])->count());
    }

    public function testAdminCreatesValidatesAndSoftDeletes(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/konten/baru', $this->data());
        $this->assertRedirect('/admin/konten');
        $this->post('/admin/konten/baru', $this->data(['platform' => 'facebook', 'status' => 'ngawur', 'scheduled_on' => 'x']));
        $this->assertResponseContains('Platform tidak valid');
        $this->assertResponseContains('Status tidak valid');
        $this->assertResponseContains('Tanggal tidak valid');
        $this->post('/admin/konten/baru', $this->data(['title' => 'Mass', 'deleted' => '2020-01-01', 'version' => 9, 'id' => 987654]));
        $m = $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Mass'])->firstOrFail();
        $this->assertNull($m->get('deleted'));
        $this->assertSame(1, $m->version);
        $this->assertNotSame(987654, $m->id);
        $this->get('/admin/konten/' . $m->id . '/hapus');
        $this->assertResponseCode(405);
        $this->post('/admin/konten/' . $m->id . '/hapus');
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseNotContains('Mass');
        $this->assertSame(1, $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Mass'])->count());
    }

    public function testStaleVersionRejectedAndStatusFilterIsWhitelisted(): void
    {
        $this->loginFully('super_admin');
        $i = $this->item();
        $this->post('/admin/konten/' . $i->id . '/ubah', $this->data(['title' => 'Satu', 'version' => $i->version]));
        $this->post('/admin/konten/' . $i->id . '/ubah', $this->data(['title' => 'Dua basi', 'version' => $i->version]));
        $this->assertResponseContains('diubah pengguna lain');
        $this->assertSame('Satu', $this->getTableLocator()->get('Konten.ContentItems')->get($i->id)->title);
        $this->get('/admin/konten?tampil=daftar&status=' . rawurlencode("draft' OR 1=1 --"));
        $this->assertResponseOk();
        $this->assertResponseContains('Satu');
        $this->get('/admin/konten?tampil=daftar&status=published');
        $this->assertResponseNotContains('Satu');
    }

    public function testCalendarViewShowsMonthAndChannelsAreNormalised(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/konten/baru', ['title' => 'Kalender Uji', 'scheduled_on' => '2027-08-17', 'status' => 'todo', 'channels' => ['FEED', 'TIKTOK', 'HACK'], 'pic_ids' => ['3', 'x', '1']]);
        $this->assertRedirect('/admin/konten');
        $row = $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Kalender Uji'])->firstOrFail();
        $this->assertSame(',FEED,TIKTOK,', $row->channels, 'kanal di-whitelist');
        $this->assertSame('multi', $row->platform, 'platform diturunkan dari kanal');
        $this->assertSame(',1,3,', $row->pic_ids);
        $this->get('/admin/konten?bulan=2027-08');
        $this->assertResponseOk();
        $this->assertResponseContains('Agustus 2027');
        $this->assertResponseContains('Kalender Uji');
        $this->get('/admin/konten?tampil=daftar&kanal=TIKTOK');
        $this->assertResponseContains('Kalender Uji');
        $this->get('/admin/konten?tampil=daftar&kanal=WA');
        $this->assertResponseNotContains('Kalender Uji');
        $this->post('/admin/konten/baru', ['title' => 'Tanpa Kanal', 'scheduled_on' => '2027-08-18', 'status' => 'todo', 'channels' => '']);
        $this->assertResponseContains('Pilih minimal satu kanal');
    }

    public function testMedkomCanChangeStatusAndImportButNotManageMaster(): void
    {
        $i = $this->item();
        $this->loginAs($this->makeUser('medkom'));
        $this->post('/admin/konten/' . $i->id . '/status', ['status' => 'published', 'version' => $i->version]);
        $this->assertRedirect('/admin/konten');
        $this->assertSame('published', $this->getTableLocator()->get('Konten.ContentItems')->get($i->id)->status);
        $this->post('/admin/konten/' . $i->id . '/status', ['status' => 'review', 'version' => $i->version]);
        $this->assertSame('published', $this->getTableLocator()->get('Konten.ContentItems')->get($i->id)->status, 'versi basi ditolak');
        $this->get('/admin/konten/master');
        $this->assertResponseCode(403);
        foreach (['/admin/konten/impor', '/admin/konten/sinkron'] as $u) {
            $this->get($u);
            $this->assertResponseOk();
        }
        $this->get('/admin/konten/ekspor');
        $this->assertResponseOk();
    }

    public function testCalendarCardShowsStatusDotMatchingLegendAndOnlyAdminSeesRowDelete(): void
    {
        $i = $this->item();
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/konten?bulan=2027-08');
        $this->assertResponseOk();
        $body = (string)$this->_response->getBody();
        $this->assertMatchesRegularExpression('#class="chipc chipc--draft[^"]*"[^>]*><span class="chipc__k"><i class="dot dot--draft" aria-hidden="true"></i>#', $body);
        $this->assertStringContainsString('<p class="legend"', $body);
        $this->get('/admin/konten?tampil=daftar&bulan=2027-08');
        $this->assertResponseNotContains('/admin/konten/' . $i->id . '/hapus');
    }

    public function testAdminRowHasArchiveAndDelete(): void
    {
        $i = $this->item();
        $this->loginFully('admin');
        $this->get('/admin/konten?tampil=daftar&bulan=2027-08');
        $this->assertResponseContains('/admin/konten/' . $i->id . '/hapus');
        $this->assertResponseContains('/admin/konten/' . $i->id . '/arsip');
    }

    public function testMedkomCanPreviewAndApplyImport(): void
    {
        $csv = TMP . 'uji-medkom-impor.csv';
        file_put_contents($csv, "Tanggal,Judul / brief,Status\n2027-09-05,Konten dari Medkom,Belum Mulai\n");
        $this->loginAs($this->makeUser('medkom'));
        $this->configRequest(['files' => ['berkas' => new UploadedFile($csv, (int)filesize($csv), UPLOAD_ERR_OK, 'm.csv', 'text/csv')]]);
        $this->post('/admin/konten/impor');
        $this->assertResponseOk();
        preg_match('/name="token" value="([a-f0-9]{32})"/', (string)$this->_response->getBody(), $m);
        $this->assertNotEmpty($m);
        $this->replaceRequest([]);
        $this->post('/admin/konten/impor/simpan', ['token' => $m[1]]);
        $this->assertRedirectContains('/admin/konten');
        $this->assertSame(1, $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Konten dari Medkom'])->count());
        if (is_file($csv)) {
            unlink($csv);
        }
    }

    public function testExportIsCsvWithBomAndNeutralisesFormulas(): void
    {
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $e = $t->newEmptyEntity();
        $e->patch(['title' => '=HYPERLINK("http://x")', 'platform' => 'instagram', 'scheduled_on' => '2027-08-01', 'status' => 'todo', 'channels' => ',FEED,'], ['guard' => false]);
        $t->saveOrFail($e);
        $this->loginFully('admin');
        $this->get('/admin/konten/ekspor');
        $this->assertResponseOk();
        $this->assertContentType('text/csv');
        $body = (string)$this->_response->getBody();
        $this->assertStringStartsWith("\xEF\xBB\xBFTanggal,Hari,", $body);
        $this->assertStringContainsString("\"'=HYPERLINK(", $body);
    }

    public function testImportPreviewThenApplyIsIdempotentAndBoundToUser(): void
    {
        $csv = "\xEF\xBB\xBFTanggal,Hari,Judul / brief,Pilar,Kanal,PIC,Status\n"
            . "Oktober 2026,,,,,,\n"
            . "2026-10-21,Rabu,Infografis jadwal,Event Hype,\"FEED, STORY\",\"Adhiguna (Lead), Medkom ITS\",Terbit\n"
            . "2026-10-22,Kamis,Persiapan kanal,Setup Internal,\"TIKTOK, ALL IN\",Adhiguna (Lead),Belum Mulai\n"
            . "bukan-tanggal,,Baris rusak,,,,\n"
            . "2026-10-23,Jumat,Status aneh,,FEED,,Entah\n";
        $path = TMP . 'uji-impor.csv';
        file_put_contents($path, $csv);
        $imp = new ContentImporter();
        $p = $imp->parse($path, 'csv');
        $this->assertCount(2, $p['records']);
        $this->assertCount(2, $p['invalid']);
        $this->assertSame(1, $p['skippedHeaders']);
        $this->assertSame(['Event Hype', 'Setup Internal'], $p['pillarsNew']);
        $this->assertSame(['Adhiguna (Lead)', 'Medkom ITS'], $p['picsNew']);
        $r = $imp->apply($p['records']);
        $this->assertSame(['created' => 2, 'skipped' => 0, 'pillars' => 2, 'pics' => 2], $r);
        $row = $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Persiapan kanal'])->firstOrFail();
        $this->assertSame(',TIKTOK,ALLIN,', $row->channels);
        $this->assertSame('todo', $row->status);
        $again = $imp->parse($path, 'csv');
        $this->assertSame(0, count($again['records']));
        $this->assertSame(2, $again['existing']);
        unlink($path);
    }
}
