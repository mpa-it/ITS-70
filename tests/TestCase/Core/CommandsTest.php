<?php
declare(strict_types=1);

namespace App\Test\TestCase\Core;

use App\Model\Entity\User;
use App\Test\TestCase\AppTestCase;
use Cake\Console\TestSuite\ConsoleIntegrationTestTrait;

/** Perintah CLI pemulihan: reset 2FA (dengan konfirmasi) dan pembuatan Super Admin pertama. */
class CommandsTest extends AppTestCase
{
    use ConsoleIntegrationTestTrait;

    public function testReset2faNeedsConfirmationClearsSecretAndIsAudited(): void
    {
        $u = $this->makeUser(User::ROLE_ADMIN, 'admin2@example.test');
        $users = $this->getTableLocator()->get('Users');
        $users->updateAll(['totp_secret_enc' => 'rahasia-terenkripsi', 'totp_last_step' => 5], ['id' => $u->id]);

        $this->exec('reset_2fa tidak-ada@example.test --ya');
        $this->assertExitError();
        $this->assertErrorContains('tidak ditemukan');

        $this->exec('reset_2fa Admin2@Example.TEST', ['n']);
        $this->assertExitSuccess();
        $this->assertOutputContains('Dibatalkan.');
        $this->assertSame('rahasia-terenkripsi', $users->get($u->id)->get('totp_secret_enc'));

        $this->exec('reset_2fa admin2@example.test', ['y']);
        $this->assertExitSuccess();
        $this->assertOutputContains('2FA direset');
        $this->assertNull($users->get($u->id)->get('totp_secret_enc'));
        $this->assertSame(1, $this->getTableLocator()->get('AuditLogs')->find()->where(['action' => 'user.2fa_reset'])->count());
    }

    public function testCreateSuperAdminDoesNotTouchExistingAccount(): void
    {
        $this->makeUser(User::ROLE_ADMIN, 'ada@example.test');
        $this->exec('create_super_admin ada@example.test "Nama Uji"');
        $this->assertExitSuccess();
        $this->assertOutputContains('sudah ada; tidak ada perubahan');
        $this->assertSame(User::ROLE_ADMIN, $this->getTableLocator()->get('Users')->find()->where(['email' => 'ada@example.test'])->firstOrFail()->get('role'));
    }
}
