<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use Agenda\Service\AgendaSeeder;
use App\Service\BackupCodes;
use App\Test\TestCase\AppTestCase;
use Cake\Core\Configure;
use Sponsorship\Service\SponsorSeeder;
use Sponsorship\Service\SponsorShowcase;

/** Fase D: kode cadangan 2FA, reset 2FA, etalase sponsor, klik mitra, email ke calon sponsor, RBAC. */
class AdminSuiteTest extends AppTestCase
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

    public function testBackupCodesShownOnceThenSingleUse(): void
    {
        $this->enableTwoFactor();
        $u = $this->loginFully('admin');
        $this->assertRedirect('/admin/akun/kode-cadangan');
        $this->get('/admin/akun/kode-cadangan');
        $this->assertResponseOk();
        preg_match_all('/<code>([A-Z2-9]{5}-[A-Z2-9]{5})<\/code>/', (string)$this->_response->getBody(), $m);
        $this->assertCount(BackupCodes::COUNT, $m[1]);
        $this->get('/admin/akun/kode-cadangan');
        $this->assertRedirect('/admin/akun'); // hanya sekali
        $codes = new BackupCodes();
        $this->assertTrue($codes->consume($u->id, $m[1][0]));
        $this->assertFalse($codes->consume($u->id, $m[1][0]), 'tidak bisa dipakai ulang');
        $this->assertTrue($codes->consume($u->id, strtolower(str_replace('-', '', $m[1][1]))), 'format longgar diterima');
        $this->assertSame(BackupCodes::COUNT - 2, $codes->remaining($u->id));
        $this->assertSame(0, $this->getTableLocator()->get('UserBackupCodes')->find()->where(['code_hash' => $m[1][2]])->count(), 'kode tidak disimpan polos');
    }

    public function testSuperAdminResetsAnotherUsersTwoFactor(): void
    {
        $this->enableTwoFactor();
        $this->makeUser('admin', 'lain@example.test');
        $other = $this->getTableLocator()->get('Users')->find()->where(['email' => 'lain@example.test'])->firstOrFail();
        $other->patch(['totp_secret_enc' => 'x', 'totp_confirmed_at' => '2026-12-01 00:00:00'], ['guard' => false]);
        $this->getTableLocator()->get('Users')->saveOrFail($other);
        $me = $this->loginFully('super_admin');
        $this->post('/admin/pengguna/' . $other->id . '/reset-2fa');
        $this->assertRedirect('/admin/pengguna');
        $this->assertFalse($this->getTableLocator()->get('Users')->get($other->id)->hasTwoFactor());
        $this->post('/admin/pengguna/' . $me->id . '/reset-2fa');
        $this->assertTrue($this->getTableLocator()->get('Users')->get($me->id)->hasTwoFactor(), 'akun sendiri tidak dapat direset dari panel');
    }

    public function testShowcaseRulesPublicDisplayAndClickStats(): void
    {
        $this->get('/');
        $this->assertResponseNotContains('class="showcase', 'tanpa sponsor tidak ada blok kosong');
        $this->loginFully('admin');
        $this->post('/admin/etalase/baru', ['name' => 'PT Emas', 'package_slug' => 'gold', 'agenda_slugs' => ['bukber', 'golf', 'civilrun', 'ricec'], 'published' => '0']);
        $this->assertResponseContains('hanya mendapat 3 agenda pilihan');
        $this->post('/admin/etalase/baru', ['name' => 'PT Nama', 'website' => 'https://example.com/', 'package_slug' => 'kawan', 'published' => '1']);
        $this->assertRedirect('/admin/etalase');
        $this->post('/admin/etalase/baru', ['name' => 'PT Tanpa Logo', 'package_slug' => 'gold', 'agenda_slugs' => ['golf'], 'published' => '1']);
        $this->assertResponseContains('Unggah logo sebelum menayangkan');
        $s = $this->getTableLocator()->get('Sponsorship.Sponsors')->find()->where(['name' => 'PT Nama'])->firstOrFail();
        $this->configRequest(['environment' => ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/130']]);
        $this->get('/');
        $this->assertResponseContains('PT Nama');
        $this->assertResponseContains('href="/mitra/' . $s->id . '"');
        $this->get('/agenda/golf');
        $this->assertResponseNotContains('PT Nama', 'Kawan hanya di beranda');
        $this->get('/mitra/' . $s->id);
        $this->assertRedirect('https://example.com/');
        $stats = (new SponsorShowcase())->stats(30);
        $this->assertSame(1, $stats[$s->id]['clicks']);
        $this->assertGreaterThanOrEqual(1, $stats[$s->id]['impressions']);
        $this->configRequest(['environment' => ['HTTP_USER_AGENT' => 'Googlebot/2.1']]);
        $this->get('/mitra/' . $s->id);
        $this->assertSame(1, (new SponsorShowcase())->stats(30)[$s->id]['clicks'], 'bot tidak dihitung');
        $this->get('/mitra/999999');
        $this->assertResponseCode(404);
    }

    public function testCampaignRequiresExactConfirmationAndIsDeduplicated(): void
    {
        $leads = $this->getTableLocator()->get('Sponsorship.SponsorLeads');
        foreach (['a@x.test', 'b@x.test'] as $i => $mail) {
            $l = $leads->newEmptyEntity();
            $l->patch(['idem_token' => str_repeat((string)$i, 32), 'name' => 'Nama ' . $i, 'company' => 'PT ' . $i, 'email' => $mail, 'consent_at' => '2026-12-01 00:00:00', 'consent_text_ver' => 'v1', 'ip_hash' => str_repeat('a', 64), 'status' => 'new'], ['guard' => false]);
            $leads->saveOrFail($l);
        }
        $this->loginFully('admin');
        $data = ['segmen' => 'new', 'subjek' => 'Halo sponsor', 'isi' => "Halo {nama},\n\nTerima kasih."];
        $outbox = $this->getTableLocator()->get('EmailOutbox');
        $before = $outbox->find()->where(['kind' => 'campaign'])->count();
        $this->post('/admin/outbox/kirim', $data + ['aksi' => 'kirim', 'konfirmasi' => '5']);
        $this->assertResponseContains('Ketik jumlah penerima (2)');
        $this->assertSame($before, $outbox->find()->where(['kind' => 'campaign'])->count());
        $this->post('/admin/outbox/kirim', $data + ['aksi' => 'kirim', 'konfirmasi' => '2']);
        $this->assertRedirect('/admin/outbox?jenis=campaign');
        $this->assertSame($before + 2, $outbox->find()->where(['kind' => 'campaign'])->count());
        $row = $outbox->find()->where(['kind' => 'campaign', 'to_email' => 'a@x.test'])->firstOrFail();
        $this->assertStringContainsString('Halo Nama 0,', (string)$row->get('body_text'));
        $this->post('/admin/outbox/kirim', $data + ['aksi' => 'kirim', 'konfirmasi' => '2']);
        $this->assertSame($before + 2, $outbox->find()->where(['kind' => 'campaign'])->count(), 'isi sama tidak dikirim dua kali');
    }

    public function testMedkomCannotReachSponsorshipOrSystemPages(): void
    {
        $this->loginAs($this->makeUser('medkom'));
        foreach (['/admin/etalase', '/admin/outbox/kirim', '/admin/sponsor/ekspor', '/admin/identitas-logo', '/admin/pengguna'] as $u) {
            $this->get($u);
            $this->assertResponseCode(403, $u);
        }
        $this->get('/admin/akun');
        $this->assertResponseOk();
    }
}
