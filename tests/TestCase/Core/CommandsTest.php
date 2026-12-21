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

    public function testImportStaffIsDryRunByDefaultIdempotentAndSkipsExisting(): void
    {
        $this->makeUser(User::ROLE_ADMIN, 'ada@example.test');
        $csv = tempnam(sys_get_temp_dir(), 'stf');
        file_put_contents($csv, "email,nama,peran,aktif\nada@example.test,Sudah Ada,medkom,1\nBaru@Example.test,Orang Baru,medkom_its,1\nlama@example.test,Nonaktif,admin,0\n");
        $users = $this->getTableLocator()->get('Users');

        $this->exec('import_staff ' . $csv);
        $this->assertExitSuccess();
        $this->assertOutputContains('Simulasi');
        $this->assertSame(0, $users->find()->where(['email' => 'baru@example.test'])->count());

        $this->exec('import_staff ' . $csv . ' --terapkan');
        $this->assertExitSuccess();
        $baru = $users->find()->where(['email' => 'baru@example.test'])->firstOrFail();
        $this->assertSame(User::ROLE_MEDKOM_ITS, $baru->get('role'));
        $this->assertTrue((bool)$baru->get('is_active'));
        $this->assertFalse((bool)$users->find()->where(['email' => 'lama@example.test'])->firstOrFail()->get('is_active'));
        $this->assertSame(User::ROLE_ADMIN, $users->find()->where(['email' => 'ada@example.test'])->firstOrFail()->get('role'));

        $this->exec('import_staff ' . $csv . ' --terapkan');
        $this->assertOutputContains('Dibuat: 0 akun');
        $this->assertSame(3, $users->find()->count());

        file_put_contents($csv, "email,nama,peran,aktif\nbukan-email,X,admin,1\n");
        $this->exec('import_staff ' . $csv . ' --terapkan');
        $this->assertExitError();
        unlink($csv);
    }
}
