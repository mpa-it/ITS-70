<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\AppSecret;
use App\Service\Hasher;
use App\Service\SecretBox;
use App\Service\Signer;
use Cake\Core\Configure;
use Cake\TestSuite\TestCase;
use Cake\Utility\Security;
use RuntimeException;

/** Regresi: Configure::consume memindahkan salt; rahasia harus dibaca dari Security::getSalt() dan gagal keras bila kosong. */
class AppSecretTest extends TestCase
{
    public function testSaltIsNotInConfigureAfterBootButAvailableToServices(): void
    {
        $this->assertNull(Configure::read('Security.salt'), 'Cake memindahkan salt keluar dari Configure saat boot');
        $this->assertSame(64, strlen(AppSecret::salt()));
        $this->assertNotSame('', (new SecretBox())->seal('x'));
        $this->assertSame(64, strlen(Hasher::identifier('a@example.test')));
    }

    public function testEmptyOrShortSaltFailsClosedInsteadOfForgeableHmac(): void
    {
        $orig = Security::getSalt();
        try {
            Security::setSalt('pendek');
            foreach (
                [
                fn() => AppSecret::salt(),
                fn() => Hasher::ip('203.0.113.9'),
                fn() => Signer::sign('x', 'proposal'),
                ] as $call
            ) {
                try {
                    $call();
                    $this->fail('Seharusnya gagal keras');
                } catch (RuntimeException $e) {
                    $this->assertStringContainsString('SECURITY_SALT', $e->getMessage());
                }
            }
        } finally {
            Security::setSalt($orig);
        }
    }
}
