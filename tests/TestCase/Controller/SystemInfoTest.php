<?php
declare(strict_types=1);

namespace App\Test\TestCase\Controller;

use App\Model\Entity\User;
use App\Service\SystemInfo;
use App\Test\TestCase\AppTestCase;

/** Info Sistem: hanya Super Admin, menampilkan versi PHP web & ekstensi tanpa membocorkan jalur atau rahasia. */
class SystemInfoTest extends AppTestCase
{
    public function testOnlySuperAdminCanOpenIt(): void
    {
        $this->get('/admin/sistem');
        $this->assertRedirectContains('/admin/masuk');

        foreach ([User::ROLE_ADMIN, 'medkom'] as $role) {
            $this->_session = [];
            $_SESSION = [];
            $this->loginFully($role);
            $this->get('/admin/sistem');
            $this->assertResponseCode(403, $role . ' tidak boleh membuka Info Sistem');
        }
    }

    public function testShowsPhpExtensionsAndMigrationsWithoutSecrets(): void
    {
        $this->loginFully(User::ROLE_SUPER_ADMIN);
        $this->get('/admin/sistem');
        $this->assertResponseOk();
        $this->assertHeader('Cache-Control', 'no-store');
        $this->assertResponseContains('<strong>' . PHP_VERSION . '</strong>');
        foreach (array_keys(SystemInfo::EXTENSIONS) as $ext) {
            $this->assertResponseContains('<code>' . $ext . '</code>');
        }
        $this->assertResponseContains('Info Sistem');
        $body = (string)$this->_response->getBody();
        $this->assertStringNotContainsString(ROOT, $body, 'jalur folder server tidak ditampilkan');
        $this->assertStringNotContainsString((string)env('SECURITY_SALT'), $body);
        $this->assertStringNotContainsString('DATABASE_URL', $body);
    }

    public function testServiceReportsStatusAndPendingMigrations(): void
    {
        $info = new SystemInfo();
        $php = $info->php();
        $this->assertSame(PHP_VERSION, $php['version']);
        $this->assertContains($php['status'], ['ok', 'warn']);
        $m = $info->migrations();
        $this->assertGreaterThan(0, $m['files']);
        $this->assertNotNull($m['applied']);
        $this->assertSame([], $m['pending'], 'basis data uji sudah menjalankan semua migrasi');
        $this->assertArrayHasKey('upload_max_filesize', $info->limits());
        $this->assertTrue($info->writable()['tmp/']);
        $this->assertNotSame('tidak dapat dibaca', $info->database()['server']);
    }
}
