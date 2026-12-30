<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Service\XlsxReader;
use App\Test\TestCase\AppTestCase;
use Konten\Model\Entity\ContentItem;
use Konten\Service\ContentImporter;
use Konten\Service\ContentTemplate;

/** Arsip, templat Excel, dan pembatasan per PIC untuk Medkom ITS. */
class KontenArchiveTest extends AppTestCase
{
    private function pic(string $name, ?int $userId = null): int
    {
        $t = $this->getTableLocator()->get('Konten.ContentPics');
        $e = $t->newEmptyEntity();
        $e->patch(['name' => $name, 'sort' => 1, 'active' => true, 'user_id' => $userId], ['guard' => false]);

        return (int)$t->saveOrFail($e)->get('id');
    }

    private function item(string $title, string $date = '2027-08-01', ?string $pics = null): ContentItem
    {
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $e = $t->newEmptyEntity();
        $e->patch(['title' => $title, 'platform' => 'instagram', 'scheduled_on' => $date, 'status' => 'draft', 'pic_ids' => $pics], ['guard' => false]);

        return $t->get($t->saveOrFail($e)->get('id'));
    }

    private function row(int $id): ContentItem
    {
        return $this->getTableLocator()->get('Konten.ContentItems')->get($id);
    }

    public function testAdminArchivesRestoresAndArchivedLeavesCalendar(): void
    {
        $this->loginFully('admin');
        $i = $this->item('Konten Lama');
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseContains('Konten Lama');
        $this->assertResponseContains('templat Excel');
        $this->get('/admin/konten/' . $i->id . '/arsip');
        $this->assertResponseCode(405);
        $this->post('/admin/konten/' . $i->id . '/arsip', ['back' => '/admin/konten']);
        $this->assertRedirect('/admin/konten');
        $this->assertNotNull($this->row($i->id)->archived);
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseNotContains('Konten Lama');
        $this->get('/admin/konten/' . $i->id . '/ubah');
        $this->assertResponseCode(404);
        $this->get('/admin/konten/arsip');
        $this->assertResponseOk();
        $this->assertResponseContains('Konten Lama');
        $this->post('/admin/konten/' . $i->id . '/pulihkan', ['jenis' => 'arsip']);
        $this->assertNull($this->row($i->id)->archived);
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseContains('Konten Lama');
        $logs = $this->getTableLocator()->get('AuditLogs')->find()->all()->extract('action')->toList();
        $this->assertContains('konten.archived', $logs);
        $this->assertContains('konten.unarchived', $logs);
    }

    public function testArchivePageTabsLinkAcrossAndRowsHaveNoEmptyMenu(): void
    {
        $this->loginFully('super_admin');
        $i = $this->item('Konten Arsip Tab');
        $this->post('/admin/konten/' . $i->id . '/arsip', ['back' => '/admin/konten']);
        $this->get('/admin/konten/arsip');
        $this->assertResponseOk();
        $this->assertResponseContains('Konten Arsip Tab');
        // Tab "Terhapus" harus menuju jenis=terhapus (bukan tetap di arsip).
        $this->assertResponseContains('href="/admin/konten/arsip?jenis=terhapus"');
        // Aksi baris hanya satu tombol utama; tidak ada menu "Lainnya" kosong.
        $this->assertResponseContains('Kembalikan');
        $this->assertResponseNotContains('>Lainnya');
        $this->assertResponseNotContains('menu--float');
        $this->assertResponseNotContains('card--deleted');
        $this->assertResponseContains('data-keepscroll');
    }

    public function testDeletedItemsAreListedAndRestorable(): void
    {
        $this->loginFully('super_admin');
        $i = $this->item('Terhapus Dulu');
        $this->post('/admin/konten/' . $i->id . '/hapus', ['back' => '/admin/konten']);
        $this->get('/admin/konten/arsip?jenis=terhapus');
        $this->assertResponseContains('Terhapus Dulu');
        $this->assertResponseContains('card--deleted');
        $this->assertResponseContains('Data terhapus');
        $this->post('/admin/konten/' . $i->id . '/pulihkan', ['jenis' => 'terhapus']);
        $this->assertNull($this->row($i->id)->deleted);
        $this->post('/admin/konten/' . $i->id . '/pulihkan', ['jenis' => 'terhapus']);
        $this->assertResponseCode(404);
    }

    public function testBulkArchiveUntilDateKeepsLaterItemsAndSurvivesReimport(): void
    {
        $this->loginFully('admin');
        $old = $this->item('Lama', '2026-12-30');
        $new = $this->item('Baru', '2027-01-05');
        $this->post('/admin/konten/arsip/massal', ['sampai' => 'bukan-tanggal']);
        $this->assertNull($this->row($old->id)->archived);
        $this->post('/admin/konten/arsip/massal', ['sampai' => '2026-12-31']);
        $this->assertNotNull($this->row($old->id)->archived);
        $this->assertNull($this->row($new->id)->archived);
        $this->assertSame(2, $this->row($old->id)->version, 'versi naik agar penyuntingan basi ditolak');
        // Impor ulang berkas berisi konten lama tidak membuat salinan baru.
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $t->updateAll(['import_key' => sha1('2026-12-30|lama')], ['id' => $old->id]);
        $csv = TMP . 'arsip-uji.csv';
        file_put_contents($csv, "Tanggal,Judul / brief,Status\n2026-12-30,Lama,Belum Mulai\n");
        $r = (new ContentImporter())->parse($csv, 'csv');
        unlink($csv);
        $this->assertSame(1, $r['existing']);
        $this->assertSame([], $r['records']);
    }

    public function testMedkomHasNoArchiveDeleteTemplateOrArchiveView(): void
    {
        $i = $this->item('Milik Tim');
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Templat Excel');
        $this->assertResponseNotContains('>Arsip<');
        $this->assertResponseNotContains('Arsipkan');
        $this->assertResponseContains('Impor');
        foreach (['/admin/konten/templat', '/admin/konten/arsip'] as $u) {
            $this->get($u);
            $this->assertResponseCode(403);
        }
        foreach (['/admin/konten/arsip/massal', '/admin/konten/' . $i->id . '/arsip', '/admin/konten/' . $i->id . '/pulihkan'] as $u) {
            $this->post($u, ['sampai' => '2030-01-01']);
            $this->assertResponseCode(403);
        }
        $this->assertNull($this->row($i->id)->archived);
        $this->get('/admin/konten/impor');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Unduh templat');
    }

    public function testTemplateDownloadIsValidAndImportable(): void
    {
        $this->pic('Adhiguna');
        $this->loginFully('admin');
        $this->get('/admin/konten/templat');
        $this->assertResponseOk();
        $this->assertContentType('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $bin = (string)$this->_response->getBody();
        $this->assertStringStartsWith('PK', $bin);
        $tmp = TMP . 'templat-uji.xlsx';
        file_put_contents($tmp, $bin);
        $rows = XlsxReader::rows($tmp, 'Kalender Konten');
        $this->assertSame(ContentTemplate::HEADERS, $rows[0]);
        $this->assertCount(1, $rows, 'tanpa baris contoh');
        $guide = implode("\n", array_map(static fn(array $r): string => implode('', $r), XlsxReader::rows($tmp, 'Petunjuk')));
        $this->assertStringContainsString('Adhiguna', $guide);
        $this->assertStringContainsString('Belum mulai', $guide);
        // Templat kosong terbaca importer (kolom dikenali) dan tidak menghasilkan konten.
        $r = (new ContentImporter())->parse($tmp, 'xlsx');
        unlink($tmp);
        $this->assertSame([], $r['records']);
        $this->assertContains('title', $r['columns']);
    }

    public function testMedkomItsSeesAndEditsOnlyOwnPicItems(): void
    {
        $its = $this->makeUser('medkom_its', 'its@example.test');
        $mine = $this->pic('PIC Saya', $its->id);
        $other = $this->pic('PIC Lain');
        $a = $this->item('Milik Saya', '2027-08-01', ',' . $mine . ',');
        $b = $this->item('Milik Orang Lain', '2027-08-02', ',' . $other . ',');
        $c = $this->item('Tanpa PIC', '2027-08-03');
        $this->loginAs($its);
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseOk();
        $this->assertResponseContains('Milik Saya');
        $this->assertResponseNotContains('Milik Orang Lain');
        $this->assertResponseNotContains('Tanpa PIC');
        $this->assertResponseContains('PIC Saya');
        $this->assertResponseNotContains('Semua PIC');
        $this->assertResponseNotContains('Impor');
        $this->assertResponseNotContains('Templat Excel');
        $this->assertResponseNotContains('Hapus');
        // Mencoba lewat parameter pic= milik orang lain tidak membuka data lain.
        $this->get('/admin/konten?tampil=daftar&pic=' . $other);
        $this->assertResponseNotContains('Milik Orang Lain');
        // Ekspor hanya data miliknya.
        $this->get('/admin/konten/ekspor');
        $this->assertResponseOk();
        $this->assertResponseContains('Milik Saya');
        $this->assertResponseNotContains('Milik Orang Lain');
        // Konten orang lain: 404 untuk lihat, ubah, status; tidak berubah.
        foreach ([$b, $c] as $x) {
            $this->get('/admin/konten/' . $x->id . '/ubah');
            $this->assertResponseCode(404);
            $this->post('/admin/konten/' . $x->id . '/ubah', ['title' => 'Dibajak', 'status' => 'published', 'version' => $x->version]);
            $this->assertResponseCode(404);
            $this->post('/admin/konten/' . $x->id . '/status', ['status' => 'published', 'version' => $x->version]);
            $this->assertResponseCode(404);
            $this->assertNotSame('Dibajak', $this->row($x->id)->title);
            $this->assertSame('draft', $this->row($x->id)->status);
        }
        // Konten sendiri: boleh diubah, tetapi tidak boleh mengganti PIC.
        $this->post('/admin/konten/' . $a->id . '/ubah', ['title' => 'Diubah ITS', 'status' => 'review', 'pic_ids' => [$other], 'version' => $a->version]);
        $this->assertRedirect('/admin/konten');
        $row = $this->row($a->id);
        $this->assertSame('Diubah ITS', $row->title);
        $this->assertSame(',' . $mine . ',', $row->pic_ids);
        $this->post('/admin/konten/' . $a->id . '/status', ['status' => 'published', 'version' => $row->version]);
        $this->assertSame('published', $this->row($a->id)->status);
        // Tidak ada hak lain.
        foreach (['/admin/konten/baru', '/admin/konten/impor', '/admin/konten/sinkron', '/admin/konten/master', '/admin/konten/arsip', '/admin/konten/templat'] as $u) {
            $this->get($u);
            $this->assertResponseCode(403);
        }
        $this->post('/admin/konten/' . $a->id . '/hapus');
        $this->assertResponseCode(403);
        $this->post('/admin/konten/' . $a->id . '/arsip');
        $this->assertResponseCode(403);
        $this->assertNull($this->row($a->id)->deleted);
        // Halaman lain staf: ditolak; dashboard dialihkan ke Kalender Konten.
        $this->get('/admin/berita');
        $this->assertResponseCode(403);
        $this->get('/admin');
        $this->assertRedirect('/admin/konten');
    }

    public function testMedkomItsWithoutLinkedPicSeesNothing(): void
    {
        $its = $this->makeUser('medkom_its', 'kosong@example.test');
        $this->pic('PIC Lain');
        $this->item('Rahasia Tim', '2027-08-01', ',1,');
        $this->loginAs($its);
        $this->get('/admin/konten?tampil=daftar');
        $this->assertResponseOk();
        $this->assertResponseNotContains('Rahasia Tim');
        $this->assertResponseContains('belum ditautkan');
    }

    public function testAdminLinksPicToItsAccountOnlyForActiveItsUsers(): void
    {
        $its = $this->makeUser('medkom_its', 'link@example.test');
        $med = $this->makeUser('medkom', 'bukan-its@example.test');
        $p = $this->pic('PIC Tautan');
        $this->loginFully('admin');
        $this->get('/admin/konten/master');
        $this->assertResponseContains('link@example.test');
        $this->assertResponseNotContains('bukan-its@example.test');
        $this->post('/admin/konten/master', ['jenis' => 'pic', 'id' => $p, 'user_id' => $med->id]);
        $this->assertNull($this->getTableLocator()->get('Konten.ContentPics')->get($p)->user_id, 'hanya akun Medkom ITS yang boleh ditautkan');
        $this->post('/admin/konten/master', ['jenis' => 'pic', 'id' => $p, 'user_id' => $its->id]);
        $pic = $this->getTableLocator()->get('Konten.ContentPics')->get($p);
        $this->assertSame($its->id, $pic->user_id);
        $this->assertSame('PIC Tautan', $pic->name, 'nama tidak berubah saat menautkan akun');
        $this->post('/admin/konten/master', ['jenis' => 'pic', 'id' => $p, 'user_id' => 0]);
        $this->assertNull($this->getTableLocator()->get('Konten.ContentPics')->get($p)->user_id);
    }
}
