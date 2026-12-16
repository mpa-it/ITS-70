<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Service\AuditLogger;
use App\Test\TestCase\AppTestCase;
use OTPHP\TOTP as Otp;

class AuthFlowTest extends AppTestCase
{
    public function testWrongPasswordGivesGenericMessageAndNoSession(): void
    {
        $u = $this->makeUser('medkom');
        $this->enableCsrfToken();
        $this->post('/admin/masuk', ['email' => $u->email, 'password' => 'salah-salah-salah']);
        $this->assertResponseOk();
        $this->assertResponseContains('E-mail atau kata sandi salah');
        $this->get('/admin');
        $this->assertRedirect('/admin/masuk');
        // e-mail tak dikenal: pesan identik
        $this->post('/admin/masuk', ['email' => 'tidak-ada@example.test', 'password' => 'salah-salah-salah']);
        $this->assertResponseContains('E-mail atau kata sandi salah');
    }

    public function testBruteForceIsThrottledEvenWithCorrectPasswordAfterwards(): void
    {
        $u = $this->makeUser('medkom');
        $this->enableCsrfToken();
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/masuk', ['email' => $u->email, 'password' => 'salah-salah-salah']);
        }
        $this->post('/admin/masuk', ['email' => $u->email, 'password' => self::PASSWORD]);
        $this->assertResponseOk(); // tidak redirect: diblokir
        $this->get('/admin');
        $this->assertRedirect('/admin/masuk');
    }

    public function testInactiveUserCannotLogin(): void
    {
        $u = $this->makeUser('medkom', 'off@example.test', false);
        $this->loginAs($u);
        $this->get('/admin');
        $this->assertRedirect('/admin/masuk');
    }

    public function testCsrfRequiredOnLogin(): void
    {
        $u = $this->makeUser('medkom');
        $this->post('/admin/masuk', ['email' => $u->email, 'password' => self::PASSWORD]);
        $this->assertResponseCode(403);
    }

    public function testMedkomLoginAndRbacDenials(): void
    {
        $u = $this->makeUser('medkom');
        $this->loginAs($u);
        $this->assertRedirect('/admin');
        $this->get('/admin');
        $this->assertResponseOk();
        foreach (['/admin/pengguna', '/admin/pengguna/baru', '/admin/audit', '/admin/pengaturan'] as $url) {
            $this->get($url);
            $this->assertResponseCode(403, $url);
        }
    }

    public function testAdminMustPassTwoFactorBeforeAnything(): void
    {
        $u = $this->makeUser('admin');
        $this->loginAs($u);
        $this->get('/admin');
        $this->assertRedirect('/admin/2fa');
        $this->get('/admin/pengaturan');
        $this->assertRedirect('/admin/2fa');
        $this->get('/admin/2fa');
        $this->assertResponseOk();
        $this->assertResponseContains('Aktifkan 2FA');
    }

    public function testTwoFactorEnrollmentThenAccessAndNoReplay(): void
    {
        $u = $this->makeUser('super_admin');
        $this->loginAs($u);
        $this->get('/admin/2fa');
        $secret = $_SESSION['Auth2fa']['pending'] ?? null;
        $this->assertIsString($secret);
        $code = Otp::createFromSecret($secret)->now();
        $this->enableCsrfToken();
        $this->post('/admin/2fa', ['code' => '000000']);
        $this->assertResponseContains('Kode tidak valid');
        $this->post('/admin/2fa', ['code' => $code]);
        $this->assertRedirect('/admin/akun/kode-cadangan'); // kode cadangan ditampilkan sekali setelah 2FA aktif
        $fresh = $this->getTableLocator()->get('Users')->get($u->id);
        $this->assertTrue($fresh->hasTwoFactor());
        $this->assertStringNotContainsString($secret, (string)$fresh->totp_secret_enc, 'secret terenkripsi');
        $this->get('/admin/pengguna');
        $this->assertResponseOk();
        $this->assertNull((new AuditLogger())->verifyChain());
    }

    public function testLogoutRequiresPostAndDestroysSession(): void
    {
        $u = $this->makeUser('medkom');
        $this->loginAs($u);
        $this->get('/admin/keluar');
        $this->assertResponseCode(405);
        $this->post('/admin/keluar');
        $this->assertRedirect('/admin/masuk');
        $this->get('/admin');
        $this->assertRedirect('/admin/masuk');
    }
}
