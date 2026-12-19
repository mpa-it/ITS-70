<?php
declare(strict_types=1);

namespace App\Test\TestCase\Agenda;

use App\Test\TestCase\AppTestCase;
use Konten\Service\ContentImporter;
use Konten\Service\ContentSync;
use Laminas\Diactoros\UploadedFile;

/** Sinkronkan Kalender Konten dengan berkas: rencana, pilihan, versi, hapus-lunak, hak akses, audit. */
class KontenSyncTest extends AppTestCase
{
    private const HEAD = "Tanggal,Hari,Judul / brief,Pilar,Kanal,PIC,Status,Link terbit\n";

    /** Keadaan panel = "berkas lama" (impor awal). */
    private function seed(): void
    {
        $csv = self::HEAD
            . "2026-12-12,Sabtu,H-1 Soft Launching,Event Hype,\"REELS, TIKTOK\",Adhiguna (Lead),Belum Mulai,\n"
            . "2026-12-15,Selasa,Official Aftermovie,Event Hype,\"REELS, TIKTOK\",Kemal (Video),Belum Mulai,\n"
            . "2026-12-16,Rabu,Cerita di balik layar desainer,Campus Pulse,REELS,\"Kemal (Video), Medkom ITS\",Belum Mulai,\n"
            . "2026-12-17,Kamis,Apresiasi dewan juri,Event Hype,FEED,Adhiguna (Lead),Belum Mulai,\n"
            . "2026-12-24,Kamis,Kilas balik karya alumni,#SambungRasa,REELS,Medkom ITS,Belum Mulai,\n"
            . "2026-12-25,Jumat,Pesan akhir tahun,#SambungRasa,FEED,\"Adhiguna (Lead), Medkom ITS\",Belum Mulai,\n"
            . "2026-12-26,Sabtu,Tidak berubah,#SambungRasa,FEED,Medkom ITS,Belum Mulai,\n";
        $this->importCsv($csv);
    }

    private function importCsv(string $csv): void
    {
        $path = TMP . 'uji-sync-seed.csv';
        file_put_contents($path, $csv);
        $imp = new ContentImporter();
        $imp->apply($imp->parse($path, 'csv')['records']);
        unlink($path);
    }

    /** Berkas baru: 2 terbit + tautan, PIC 25 Des berubah, judul 24 Des diganti, 16 & 17 Des dihapus. */
    private function newCsv(): string
    {
        return self::HEAD
            . "2026-12-12,Sabtu,H-1 Soft Launching,Event Hype,\"REELS, TIKTOK\",Adhiguna (Lead),Terbit,https://www.instagram.com/p/AAA/\n"
            . "2026-12-15,Selasa,Official Aftermovie,Event Hype,\"REELS, TIKTOK\",Kemal (Video),Terbit,https://www.instagram.com/p/BBB/\n"
            . "2026-12-24,Kamis,Kilas balik karya Teknik Sipil,#SambungRasa,REELS,Medkom ITS,Belum Mulai,\n"
            . "2026-12-25,Jumat,Pesan akhir tahun,#SambungRasa,FEED,\"Medkom ITS, Krajan.bisri (Desain)\",Belum Mulai,\n"
            . "2026-12-26,Sabtu,Tidak berubah,#SambungRasa,FEED,Medkom ITS,Belum Mulai,\n"
            . "2026-12-30,Rabu,Baris benar-benar baru,#SambungRasa,FEED,Medkom ITS,Belum Mulai,\n";
    }

    /** @return array<string, mixed> */
    private function plan(string $csv): array
    {
        $path = TMP . 'uji-sync.csv';
        file_put_contents($path, $csv);
        $plan = (new ContentSync())->plan($path, 'csv');
        unlink($path);

        return $plan;
    }

    private function row(string $title): object
    {
        return $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => $title])->firstOrFail();
    }

    /** @return list<string> id tindakan menurut jenis */
    private function ids(array $plan, string $kind): array
    {
        return array_map(static fn(array $a): string => (string)$a['id'], $plan[$kind]);
    }

    public function testPlanFindsExactlyTheDifferences(): void
    {
        $this->seed();
        $p = $this->plan($this->newCsv());
        $this->assertSame(1, $p['same'], 'hanya satu baris identik');
        $this->assertCount(4, $p['updates'], '12, 15, 24 (ubah judul), 25 Des');
        $this->assertCount(1, $p['adds']);
        $this->assertSame('Baris benar-benar baru', $p['adds'][0]['record']['title']);
        $this->assertCount(2, $p['deletes']);
        $this->assertSame(['Cerita di balik layar desainer', 'Apresiasi dewan juri'], array_column($p['deletes'], 'title'));

        $byDate = [];
        foreach ($p['updates'] as $u) {
            $byDate[$u['date']] = $u;
        }
        $this->assertFalse($byDate['2026-12-24']['risky']);
        $this->assertTrue($byDate['2026-12-24']['rename'], 'judul berbeda pada tanggal yang sama = ubah judul');
        $this->assertSame('Kilas balik karya Teknik Sipil', $byDate['2026-12-24']['patch']['title']);
        $this->assertSame(['status', 'link_published'], array_column($byDate['2026-12-12']['changes'], 'field'));
        $this->assertSame(['pics'], array_column($byDate['2026-12-25']['changes'], 'field'));
        $this->assertFalse($byDate['2026-12-12']['rename']);
    }

    public function testApplyOnlySelectedLeavesEverythingElseAlone(): void
    {
        $this->seed();
        $plan = $this->plan($this->newCsv());
        $uid = [];
        foreach ($plan['updates'] as $u) {
            $uid[$u['date']] = $u['id'];
        }
        // pilih: dua "terbit" + ubah judul + penambahan; PIC 25 Des dan penghapusan TIDAK dipilih.
        $r = (new ContentSync())->apply($plan, [$uid['2026-12-12'], $uid['2026-12-15'], $uid['2026-12-24'], $plan['adds'][0]['id']]);
        $this->assertSame(1, $r['added']);
        $this->assertSame(3, $r['updated']);
        $this->assertSame(0, $r['deleted']);
        $this->assertSame([], $r['conflicts']);

        $a = $this->row('H-1 Soft Launching');
        $this->assertSame('published', $a->status);
        $this->assertSame('https://www.instagram.com/p/AAA/', $a->link_published);
        $this->assertSame('Kilas balik karya Teknik Sipil', $this->row('Kilas balik karya Teknik Sipil')->title);
        $this->assertSame(0, $this->getTableLocator()->get('Konten.ContentItems')->find()->where(['title' => 'Kilas balik karya alumni'])->count(), 'diganti, bukan digandakan');
        $this->assertSame(1, $this->getTableLocator()->get('Konten.ContentPics')->find()->where(['name' => 'Adhiguna (Lead)'])->count());
        $this->assertSame(0, $this->getTableLocator()->get('Konten.ContentPics')->find()->where(['name' => 'Krajan.bisri (Desain)'])->count(), 'PIC baru tidak dibuat bila barisnya tidak dipilih');
        $this->assertNull($this->row('Cerita di balik layar desainer')->deleted);

        // idempoten: rencana ulang tinggal yang tidak dipilih tadi
        $again = $this->plan($this->newCsv());
        $this->assertCount(1, $again['updates']);
        $this->assertSame(['pics'], array_column($again['updates'][0]['changes'], 'field'));
        $this->assertCount(0, $again['adds']);
        $this->assertCount(2, $again['deletes']);
    }

    public function testRenameKeepsSingleRowAndNewKeyIsStable(): void
    {
        $this->seed();
        $plan = $this->plan($this->newCsv());
        $rename = array_values(array_filter($plan['updates'], static fn(array $u): bool => $u['rename']))[0];
        (new ContentSync())->apply($plan, [$rename['id']]);
        $again = $this->plan($this->newCsv());
        $this->assertCount(0, array_filter($again['updates'], static fn(array $u): bool => $u['date'] === '2026-12-24'), 'tidak ada selisih lagi untuk 24 Des');
        $this->assertCount(2, $again['deletes'], 'baris judul baru tidak dianggap hilang');
    }

    public function testDeleteIsSoftAndOnlyWhenSelected(): void
    {
        $this->seed();
        $plan = $this->plan($this->newCsv());
        $r = (new ContentSync())->apply($plan, $this->ids($plan, 'deletes'));
        $this->assertSame(2, $r['deleted']);
        $row = $this->row('Apresiasi dewan juri');
        $this->assertNotNull($row->deleted, 'hapus-lunak: barisnya tetap ada di basis data');
        $this->assertSame(['konten.deleted', 'konten.deleted'], array_column($r['events'], 0));
    }

    public function testStaleVersionBecomesConflictNotOverwrite(): void
    {
        $this->seed();
        $plan = $this->plan($this->newCsv());
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $item = $this->row('H-1 Soft Launching');
        $item->set('notes', 'diedit orang lain');
        $t->saveOrFail($item); // versi naik setelah pratinjau
        $id = array_values(array_filter($plan['updates'], static fn(array $u): bool => $u['date'] === '2026-12-12'))[0]['id'];
        $r = (new ContentSync())->apply($plan, [$id]);
        $this->assertSame(0, $r['updated']);
        $this->assertCount(1, $r['conflicts']);
        $this->assertSame('todo', $this->row('H-1 Soft Launching')->status, 'tidak ditimpa');
    }

    public function testRiskyChangesAreFlaggedAndUnknownIdsIgnored(): void
    {
        $this->seed();
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $item = $this->row('Tidak berubah');
        $item->set('status', 'published');
        $item->set('link_published', 'https://www.instagram.com/p/XYZ/');
        $t->saveOrFail($item);
        $plan = $this->plan($this->newCsv());
        $risky = array_values(array_filter($plan['updates'], static fn(array $u): bool => $u['risky']));
        $this->assertCount(1, $risky, 'status turun dari Terbit + tautan dikosongkan');
        $this->assertSame('Tidak berubah', $risky[0]['title']);
        $r = (new ContentSync())->apply($plan, ['x99', 'u9999', '../etc']);
        $this->assertSame(0, $r['updated'] + $r['added'] + $r['deleted']);
    }

    public function testColumnsAbsentFromFileAreNotCompared(): void
    {
        $this->seed();
        $t = $this->getTableLocator()->get('Konten.ContentItems');
        $item = $this->row('Pesan akhir tahun');
        $item->set('notes', 'catatan panel');
        $item->set('cta', 'Ikuti kami');
        $t->saveOrFail($item);
        $p = $this->plan("Tanggal,Judul / brief,Status\n2026-12-25,Pesan akhir tahun,Belum Mulai\n");
        $this->assertSame(['date', 'title', 'status'], $p['columns']);
        $this->assertCount(0, array_filter($p['updates'], static fn(array $u): bool => $u['date'] === '2026-12-25'), 'catatan/CTA tidak dikosongkan karena kolomnya tidak ada');
    }

    public function testHttpFlowRequiresLoginAndMedkomMayUseItAndWritesAudit(): void
    {
        $this->seed();
        $this->get('/admin/konten/sinkron');
        $this->assertRedirectContains('/admin/masuk');
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/konten/sinkron');
        $this->assertResponseOk();

        $this->_session = [];
        $_SESSION = [];
        $this->loginFully('admin');
        $this->get('/admin/konten/sinkron');
        $this->assertResponseOk();
        $this->assertResponseContains('Sinkronkan dengan berkas');

        $csv = TMP . 'uji-sync-http.csv';
        file_put_contents($csv, $this->newCsv());
        $this->configRequest(['files' => ['berkas' => new UploadedFile($csv, (int)filesize($csv), UPLOAD_ERR_OK, 'baru.csv', 'text/csv')]]);
        $this->post('/admin/konten/sinkron');
        $this->assertResponseOk();
        $this->assertResponseContains('Perbarui konten yang sudah ada');
        $this->assertResponseContains('Ubah judul');
        $this->assertResponseContains('Ada di panel, tidak ada di berkas');
        $body = (string)$this->_response->getBody();
        preg_match('/name="token" value="([a-f0-9]{32})"/', $body, $m);
        $this->assertNotEmpty($m);
        preg_match_all('/name="pilih\[\]" value="(u\d+)"[^>]*?( checked)?>/', $body, $mm, PREG_SET_ORDER);
        $this->assertCount(4, $mm);
        if (is_file($csv)) {
            unlink($csv);
        }

        $this->replaceRequest([]);
        $this->post('/admin/konten/sinkron/simpan', ['token' => $m[1], 'pilih' => []]);
        $this->assertRedirect('/admin/konten/sinkron');
        $this->assertFlashMessage('Tidak ada perubahan yang dipilih. Tidak ada yang disimpan.');

        // token sudah terpakai (dihapus) -> tidak bisa dipakai ulang
        $this->post('/admin/konten/sinkron/simpan', ['token' => $m[1], 'pilih' => ['u1']]);
        $this->assertRedirect('/admin/konten/sinkron');
        $this->post('/admin/konten/sinkron/simpan', ['token' => '../../x', 'pilih' => ['u1']]);
        $this->assertRedirect('/admin/konten/sinkron');
    }

    public function testHttpApplyChangesRowsAndLogsAudit(): void
    {
        $this->seed();
        $this->loginFully('admin');
        $csv = TMP . 'uji-sync-http2.csv';
        file_put_contents($csv, $this->newCsv());
        $this->configRequest(['files' => ['berkas' => new UploadedFile($csv, (int)filesize($csv), UPLOAD_ERR_OK, 'baru.csv', 'text/csv')]]);
        $this->post('/admin/konten/sinkron');
        $body = (string)$this->_response->getBody();
        preg_match('/name="token" value="([a-f0-9]{32})"/', $body, $m);
        preg_match_all('/name="pilih\[\]" value="([uad]\d+)"/', $body, $all);
        if (is_file($csv)) {
            unlink($csv);
        }
        $this->replaceRequest([]);
        $this->post('/admin/konten/sinkron/simpan', ['token' => $m[1], 'pilih' => $all[1]]);
        $this->assertRedirectContains('/admin/konten');
        $this->assertSame('published', $this->row('H-1 Soft Launching')->status);
        $this->assertNotNull($this->row('Apresiasi dewan juri')->deleted);
        $audit = $this->getTableLocator()->get('AuditLogs');
        $this->assertSame(1, $audit->find()->where(['action' => 'konten.synced'])->count());
        $this->assertGreaterThanOrEqual(4, $audit->find()->where(['action' => 'konten.updated'])->count());
        $this->assertSame(2, $audit->find()->where(['action' => 'konten.deleted'])->count());
    }
}
