<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use App\Service\Settings;
use App\Test\TestCase\AppTestCase;
use OTPHP\TOTP as Otp;

class AdminUsersTest extends AppTestCase
{
    private function superAdminSession(): User
    {
        $u = $this->makeUser('super_admin');
        $this->loginAs($u);
        if (Settings::twoFactorOn()) {
            $this->get('/admin/2fa');
            $secret = $_SESSION['Auth2fa']['pending'] ?? null;
            $this->post('/admin/2fa', ['code' => Otp::createFromSecret($secret)->now()]);
        }

        return $u;
    }

    public function testSuperAdminCreatesUserWithRoleAndHashedPassword(): void
    {
        $this->superAdminSession();
        $this->post('/admin/pengguna/baru', [
            'name' => 'Dr. Uji, S.T.', 'email' => 'baru@example.test', 'role' => 'medkom',
            'password' => 'kata-sandi-awal-123', 'is_active' => 0, 'password_hash' => 'x',
        ]);
        $this->assertRedirect('/admin/pengguna');
        $new = $this->getTableLocator()->get('Users')->find()->where(['email' => 'baru@example.test'])->firstOrFail();
        $this->assertSame('medkom', $new->role);
        $this->assertTrue($new->is_active, 'is_active dari input diabaikan');
        $this->assertStringStartsWith('$argon2id$', $new->password_hash);
    }

    public function testInvalidRoleAndShortPasswordRejected(): void
    {
        $this->superAdminSession();
        $this->post('/admin/pengguna/baru', ['name' => 'X', 'email' => 'y@example.test', 'role' => 'dewa', 'password' => 'pendek']);
        $this->assertResponseOk();
        $this->assertSame(0, $this->getTableLocator()->get('Users')->find()->where(['email' => 'y@example.test'])->count());
    }

    public function testCannotDeactivateSelfAndOthersAreSoftDeleted(): void
    {
        $me = $this->superAdminSession();
        $other = $this->makeUser('medkom', 'lain@example.test');
        $this->post('/admin/pengguna/' . $me->id . '/nonaktifkan');
        $this->assertTrue($this->getTableLocator()->get('Users')->get($me->id)->is_active);
        $this->post('/admin/pengguna/' . $other->id . '/nonaktifkan');
        $row = $this->getTableLocator()->get('Users')->get($other->id);
        $this->assertFalse($row->is_active);
        $this->assertNotNull($row->deleted, 'soft delete, baris tetap ada');
    }

    public function testNonexistentUserIs404NotLeak(): void
    {
        $this->superAdminSession();
        $this->get('/admin/pengguna/99999/ubah');
        $this->assertResponseCode(404);
    }

    public function testFlagToggleAuditedAndUnknownFlagRejected(): void
    {
        $this->superAdminSession();
        $this->post('/admin/pengaturan/fitur', ['flag' => 'feature.logo_winner', 'value' => '1']);
        $this->assertTrue((new Settings())->flag('feature.logo_winner'));
        $this->assertSame(1, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'flag.changed'])->count());
        $this->post('/admin/pengaturan/fitur', ['flag' => 'feature.sembarang', 'value' => '1']);
        $this->assertResponseCode(400);
    }

    public function testAuditPageShowsIntactChain(): void
    {
        $this->superAdminSession();
        $this->get('/admin/audit');
        $this->assertResponseOk();
        $this->assertResponseContains('Rantai hash utuh');
    }

    public function testNoInlineScriptOrStyleInAdminPages(): void
    {
        $this->superAdminSession();
        foreach (['/admin', '/admin/pengguna', '/admin/pengaturan', '/admin/audit', '/admin/pengguna/baru'] as $url) {
            $this->get($url);
            $html = (string)$this->_response->getBody();
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)/i', $html, $url);
            $this->assertDoesNotMatchRegularExpression('/\sstyle=|\son[a-z]+=/i', $html, $url);
        }
    }

    public function testEditRequiresCurrentVersionAndIgnoresPrivilegedFields(): void
    {
        $this->superAdminSession();
        $other = $this->makeUser('medkom', 'edit@example.test');
        $this->post('/admin/pengguna/' . $other->id . '/ubah', [
            'name' => 'Nama Baru', 'email' => 'edit@example.test', 'role' => 'medkom', 'version' => 1,
            'is_active' => 0, 'password_hash' => 'x',
        ]);
        $this->assertRedirect('/admin/pengguna');
        $row = $this->getTableLocator()->get('Users')->get($other->id);
        $this->assertSame('Nama Baru', $row->name);
        $this->assertSame(2, $row->version);
        $this->assertStringStartsWith('$argon2id$', $row->password_hash);
        // permintaan basi (version lama) ditolak, data tidak berubah
        $this->post('/admin/pengguna/' . $other->id . '/ubah', ['name' => 'Basi', 'email' => 'edit@example.test', 'role' => 'medkom', 'version' => 1]);
        $this->assertResponseContains('diubah pengguna lain');
        $this->assertSame('Nama Baru', $this->getTableLocator()->get('Users')->get($other->id)->name);
    }
}
