<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Agenda\Model\Entity\Agenda;
use Agenda\Service\AgendaSeeder;
use Agenda\Service\AgendaTimeline;
use App\Service\Clock;
use App\Service\Settings;
use App\Test\TestCase\AppTestCase;
use Cake\Core\Configure;
use Cake\I18n\Date;
use Cake\I18n\DateTime;
use Laminas\Diactoros\UploadedFile;
use Sponsorship\Service\SponsorSeeder;

/** Penyempurnaan pra-Fase F: hapus sponsor permanen, status tiga fase + kemajuan agenda, banner agenda. */
class PreFaseFTest extends AppTestCase
{
    private string $pub;

    protected function setUp(): void
    {
        parent::setUp();
        (new SponsorSeeder())->run();
        (new AgendaSeeder())->run();
        $this->pub = TMP . 'pub-uji-' . bin2hex(random_bytes(4));
        mkdir($this->pub);
        Configure::write('App.publicDir', $this->pub);
    }

    protected function tearDown(): void
    {
        Clock::freeze(null);
        Configure::delete('App.publicDir');
        $rm = function (string $d) use (&$rm): void {
            foreach (array_diff(scandir($d) ?: [], ['.', '..']) as $f) {
                is_dir("$d/$f") ? $rm("$d/$f") : unlink("$d/$f");
            }
            rmdir($d);
        };
        if (is_dir($this->pub)) {
            $rm($this->pub);
        }
        parent::tearDown();
    }

    private function agenda(string $slug): Agenda
    {
        return $this->getTableLocator()->get('Agenda.Agendas')->find()->where(['slug' => $slug])->firstOrFail();
    }

    private function jpeg(int $w, int $h): string
    {
        $path = (string)tempnam(TMP, 'img');
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, (int)imagecolorallocate($im, 20, 60, 140));
        imagejpeg($im, $path, 90);

        return $path;
    }

    // ---- Sponsor: hapus permanen ----

    public function testSponsorDeleteNeedsTypedNameThenPurgesEverywhere(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/etalase/baru', ['name' => 'PT Hapus Saya', 'website' => 'https://example.com/', 'package_slug' => 'kawan', 'published' => '1']);
        $t = $this->getTableLocator()->get('Sponsorship.Sponsors');
        $s = $t->find()->where(['name' => 'PT Hapus Saya'])->firstOrFail();
        $this->configRequest(['environment' => ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/130']]);
        $this->get('/');
        $this->assertResponseContains('PT Hapus Saya');
        $this->assertGreaterThan(0, $this->getTableLocator()->get('Sponsorship.SponsorStats')->find()->where(['sponsor_id' => $s->id])->count());

        $this->get('/admin/etalase/' . $s->id . '/hapus');
        $this->assertResponseOk();
        $this->assertResponseContains('Hapus sponsor permanen');
        $this->assertResponseContains('name="konfirmasi"');

        $this->post('/admin/etalase/' . $s->id . '/hapus', ['konfirmasi' => 'PT Salah', 'version' => $s->version]);
        $this->assertRedirect('/admin/etalase/' . $s->id . '/hapus');
        $this->assertSame(1, $t->find()->where(['id' => $s->id])->count(), 'nama salah = tidak dihapus');

        $this->post('/admin/etalase/' . $s->id . '/hapus', ['konfirmasi' => '  pt hapus saya ', 'version' => $s->version]);
        $this->assertRedirect('/admin/etalase');
        $this->assertSame(0, $t->find()->where(['id' => $s->id])->count(), 'baris terhapus permanen');
        $this->assertSame(0, $this->getTableLocator()->get('Sponsorship.SponsorStats')->find()->where(['sponsor_id' => $s->id])->count());
        $log = $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'etalase.purged'])->firstOrFail();
        $this->assertStringContainsString('PT Hapus Saya', (string)$log->get('context'));

        $this->get('/');
        $this->assertResponseNotContains('PT Hapus Saya', 'langsung hilang dari halaman publik');
        $this->get('/mitra/' . $s->id);
        $this->assertResponseCode(404);
        $this->get('/admin/etalase/' . $s->id . '/hapus');
        $this->assertResponseCode(404);
    }

    public function testSponsorToggleHidesWithoutDeletingAndRolesAreEnforced(): void
    {
        $this->loginFully('admin');
        $this->post('/admin/etalase/baru', ['name' => 'PT Turun Naik', 'package_slug' => 'kawan', 'published' => '1']);
        $t = $this->getTableLocator()->get('Sponsorship.Sponsors');
        $s = $t->find()->where(['name' => 'PT Turun Naik'])->firstOrFail();
        $this->get('/admin/etalase/' . $s->id . '/tayang');
        $this->assertResponseCode(405);
        $this->post('/admin/etalase/' . $s->id . '/tayang', ['version' => $s->version]);
        $this->assertRedirect('/admin/etalase');
        $s2 = $t->get($s->id);
        $this->assertFalse((bool)$s2->get('published'));
        $this->get('/');
        $this->assertResponseNotContains('PT Turun Naik');
        $this->post('/admin/etalase/' . $s->id . '/tayang', ['version' => $s->version]);
        $this->assertSame((int)$s2->get('version'), (int)$t->get($s->id)->get('version'), 'versi basi ditolak');

        $this->_session = []; // keluar, lalu masuk sebagai medkom
        $this->loginAs($this->makeUser('medkom'));
        $this->get('/admin/etalase/' . $s->id . '/hapus');
        $this->assertResponseCode(403);
        $this->post('/admin/etalase/' . $s->id . '/hapus', ['konfirmasi' => 'PT Turun Naik', 'version' => $s2->get('version')]);
        $this->assertResponseCode(403);
        $this->assertSame(1, $t->find()->where(['id' => $s->id])->count());
    }

    // ---- Agenda: status tiga fase & kemajuan ----

    public function testLiveStateAndProgressComeFromDates(): void
    {
        $t = $this->getTableLocator()->get('Agenda.Agendas');
        $ricec = $this->agenda('ricec');
        $ricec->set('ends_on', new Date('2027-10-07'));
        $t->saveOrFail($ricec);
        $list = $t->find('published')->all()->toList();

        $s = AgendaTimeline::states($list, new Date('2027-10-06'));
        $by = [];
        foreach ($list as $a) {
            $by[$a->slug] = $s[$a->id];
        }
        $this->assertSame('live', $by['ricec'], 'hari kedua agenda tiga hari = berlangsung');
        $this->assertSame('done', $by['civilrun']);
        $this->assertSame('next', $by['talkshow']);
        $this->assertSame('peak', $by['reunion']);
        $p = AgendaTimeline::progress($list, $s, new Date('2027-10-06'));
        $this->assertSame(10, $p['total']);
        $this->assertSame(7, $p['done']);
        $this->assertSame(1, $p['live']);
        $this->assertSame(2, $p['upcoming']);
        $this->assertSame(45, $p['daysToPeak']);
        $this->assertSame('reunion', $p['peak']?->slug);
        $this->assertGreaterThan(0, $p['timePercent']);
        $this->assertLessThan(100, $p['timePercent']);

        $this->assertSame('done', AgendaTimeline::states($list, new Date('2027-10-08'))[$ricec->id]);
        $before = AgendaTimeline::progress($list, AgendaTimeline::states($list, new Date('2026-10-01')), new Date('2026-10-01'));
        $this->assertSame(0, $before['done']);
        $this->assertSame(0, $before['timePercent']);

        $ics = AgendaTimeline::ics($t->get($ricec->id), 'contoh.test', '20270101T000000Z');
        $this->assertStringContainsString('DTEND;VALUE=DATE:20271008', $ics, 'akhir acara multi-hari di berkas kalender');
    }

    public function testPublicPagesShowThreePhasesHistoryAndProgress(): void
    {
        Clock::freeze(new DateTime('2027-03-19 03:00:00', 'UTC')); // 10.00 WIB hari Halal Bihalal
        $this->get('/agenda');
        $this->assertResponseOk();
        $this->assertResponseContains('Sedang Berlangsung');
        $this->assertResponseContains('Selesai');
        $this->assertResponseContains('Akan Datang');
        $this->assertResponseContains('class="agprog');
        $this->assertResponseContains('<progress');
        $this->assertResponseContains('agenda selesai');
        $this->get('/agenda?tampil=selesai');
        $this->assertResponseContains('Civil Bukber', 'riwayat menampilkan agenda yang sudah lewat');
        $this->assertResponseNotContains('class="tl__link" href="/agenda/golf"');
        $this->get('/agenda?tampil=berlangsung');
        $this->assertResponseContains('Halal Bihalal');
        $this->get('/agenda/halalbihalal');
        $this->assertResponseContains('sedang berlangsung');
        $this->assertResponseNotContains('kalender.ics" download>Simpan', 'tidak menawarkan simpan kalender saat berlangsung');
        $this->get('/');
        $this->assertResponseContains('class="agprog');
    }

    // ---- Agenda: banner ----

    public function testAgendaShowsDefaultBannerWithOverlay(): void
    {
        $this->get('/agenda/golf');
        $this->assertResponseContains('class="evhead__media');
        $this->assertResponseContains('/photo/agenda/golf.webp');
        $this->assertResponseContains('class="evhead__shade"');
        $this->assertResponseContains('og:image" content="');
        $this->assertResponseContains('/photo/agenda/golf.jpg');
    }

    public function testAdminUploadsBannerValidatesAndCanRevert(): void
    {
        $this->loginFully('admin');
        $g = $this->agenda('golf');
        $base = ['title' => $g->title, 'short_title' => $g->short_title, 'starts_on' => '2027-05-22', 'venue' => $g->venue, 'published' => 1, 'is_peak' => 0];

        $this->configRequest(['files' => ['banner' => new UploadedFile($this->jpeg(800, 450), 1000, UPLOAD_ERR_OK, 'kecil.jpg', 'image/jpeg')]]);
        $this->post('/admin/agenda/' . $g->id . '/ubah', $base + ['version' => $g->version]);
        $this->assertResponseOk();
        $this->assertResponseContains('minimal 1200 piksel');
        $this->assertNull($this->agenda('golf')->banner_file);
        $this->assertSame([], glob($this->pub . '/uploads/agenda/*.jpg') ?: [], 'berkas tertolak tidak tertinggal');

        $this->replaceRequest([]);
        $this->configRequest(['files' => ['banner' => new UploadedFile($this->jpeg(1600, 900), 5000, UPLOAD_ERR_OK, 'golf.jpg', 'image/jpeg')]]);
        $this->post('/admin/agenda/' . $g->id . '/ubah', $base + ['version' => $g->version, 'banner_alt' => 'Lapangan golf', 'banner_focus' => 'bottom']);
        $this->assertRedirect('/admin/agenda');
        $g2 = $this->agenda('golf');
        $this->assertMatchesRegularExpression('/^[a-f0-9]{24}\.jpg$/', (string)$g2->banner_file);
        $this->assertFileExists($this->pub . '/uploads/agenda/' . $g2->banner_file);
        $this->assertSame('bottom', $g2->banner_focus);
        $this->replaceRequest([]);
        $this->get('/agenda/golf');
        $this->assertResponseContains('/uploads/agenda/' . $g2->banner_file);
        $this->assertResponseContains('evhead__media--bottom');
        $this->assertResponseContains('alt="Lapangan golf"');

        $this->post('/admin/agenda/' . $g->id . '/ubah', $base + ['version' => $g2->version, 'hapus_banner' => '1', 'banner_focus' => 'atas;evil']);
        $this->assertResponseContains('Pilihan fokus tidak valid');
        $this->post('/admin/agenda/' . $g->id . '/ubah', $base + ['version' => $g2->version, 'hapus_banner' => '1', 'banner_focus' => 'center', 'ends_on' => '2027-05-20']);
        $this->assertResponseContains('tidak boleh sebelum tanggal mulai');
        $this->post('/admin/agenda/' . $g->id . '/ubah', $base + ['version' => $g2->version, 'hapus_banner' => '1', 'banner_focus' => 'center', 'ends_on' => '']);
        $this->assertRedirect('/admin/agenda');
        $this->assertNull($this->agenda('golf')->banner_file);
        $this->assertFileDoesNotExist($this->pub . '/uploads/agenda/' . $g2->banner_file, 'berkas lama dibersihkan');
    }

    // ---- Identitas Logo ----

    public function testLogoPageSectionsAndAdminElementMeanings(): void
    {
        $this->get('/identitas-logo');
        $this->assertResponseOk();
        foreach (
            [
                'id="filosofi"', 'id="anatomi"', 'id="tema"', 'id="proses"', 'id="warna"', 'id="tipografi"', 'id="panduan"',
                'id="penerapan"', 'id="unduh"', 'anat__pin--7', 'Irisan 7 dan 0', 'Bridging Generation, Building Nation',
                '63,9%', '#013880', '#045CAE', '#49AFF7', 'C100 M56 Y0 K50', 'Inter Black', 'Montserrat', 'Jangan',
                'Hubungan kampus–alumni', '/photo/logo/proses-1-eksplorasi.webp', '/photo/logo/terapan-booth.webp',
            ] as $needle
        ) {
            $this->assertResponseContains($needle);
        }
        $this->assertResponseNotContains('Makna:</b>', 'tanpa isian (pengaturan kosong), tidak ada tafsir makna');
        foreach (['/photo/logo/proses-1-eksplorasi.webp', '/photo/logo/terapan-booth.webp', '/photo/logo/terapan-idcard.webp'] as $img) {
            $this->assertFileExists(WWW_ROOT . ltrim($img, '/'));
        }
        $this->assertResponseNotContains('Ruang bebas:');

        $this->loginFully('admin');
        $this->get('/admin/identitas-logo');
        $this->assertResponseContains('name="logo_el_span"');
        $this->post('/admin/identitas-logo', ['logo_meaning' => '', 'logo_winner_name' => '', 'logo_winner_credit' => '', 'logo_el_span' => 'Uji makna <b>lengkung</b>', 'logo_el_seven' => str_repeat('x', 601)]);
        $this->assertResponseContains('Teks terlalu panjang');
        $this->post('/admin/identitas-logo', ['logo_meaning' => '', 'logo_winner_name' => '', 'logo_winner_credit' => '', 'logo_el_span' => 'Uji makna <b>lengkung</b>']);
        $this->assertRedirectContains('/admin/identitas-logo');
        $this->get('/identitas-logo');
        $this->assertResponseContains('Makna:</b> Uji makna &lt;b&gt;lengkung&lt;/b&gt;');
    }

    public function testDepthEffectsCanBeSwitchedOffFromSettings(): void
    {
        $this->get('/');
        $this->assertResponseContains('/css/depth.css', 'aktif secara bawaan');
        $this->assertResponseContains('/js/depth.js');
        (new Settings())->setFlag('feature.depth', false);
        $this->get('/');
        $this->assertResponseNotContains('/css/depth.css', 'dimatikan = tampilan sebelumnya');
        $this->assertResponseNotContains('/js/depth.js');
    }

    public function testSponsorshipListsOnlyUpcomingAgendasAndPrivacyCoversInvitations(): void
    {
        Clock::freeze(new DateTime('2026-12-16 03:00:00', 'UTC'));
        $this->get('/sponsorship');
        $this->assertResponseOk();
        $this->assertResponseContains('8 agenda menuju puncak');
        $body = (string)$this->_response->getBody();
        $main = substr($body, (int)strpos($body, '<main'), (int)strpos($body, '</main>') - (int)strpos($body, '<main'));
        $this->assertStringNotContainsString('Sayembara Logo', $main, 'agenda yang sudah lewat tidak ditawarkan ke sponsor (footer tetap memuat riwayat)');
        $this->assertStringContainsString('Civil Bukber', $main);
        $this->get('/privasi');
        $this->assertResponseContains('Undangan &amp; pendaftaran Civil Bukber');
        $this->assertResponseContains('Petugas pemindai');
    }
}
