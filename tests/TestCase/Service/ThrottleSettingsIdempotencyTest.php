<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Clock;
use App\Service\IdempotencyGuard;
use App\Service\JobLock;
use App\Service\LoginThrottle;
use App\Service\Settings;
use App\Test\TestCase\AppTestCase;
use Cake\I18n\DateTime;
use InvalidArgumentException;

class ThrottleSettingsIdempotencyTest extends AppTestCase
{
    public function testThrottleBlocksAfterFiveFailuresAndSuccessResets(): void
    {
        $t = new LoginThrottle();
        for ($i = 0; $i < 4; $i++) {
            $t->record('Budi@Example.test', '198.51.100.1', false);
        }
        $this->assertFalse($t->isBlocked('budi@example.test', '198.51.100.2'));
        $t->record('budi@example.test', '198.51.100.1', false);
        $this->assertTrue($t->isBlocked('BUDI@example.test', '198.51.100.77'), 'per akun, huruf besar/kecil sama');
        $t->record('budi@example.test', '198.51.100.1', true);
        $this->assertFalse($t->isBlocked('budi@example.test', '198.51.100.77'));
    }

    public function testThrottlePerIpAndWindowExpiry(): void
    {
        $t = new LoginThrottle();
        for ($i = 0; $i < 20; $i++) {
            $t->record("u{$i}@example.test", '198.51.100.9', false);
        }
        $this->assertTrue($t->isBlocked('baru@example.test', '198.51.100.9'));
        Clock::freeze(Clock::now()->addSeconds(901));
        $this->assertFalse($t->isBlocked('baru@example.test', '198.51.100.9'));
    }

    public function testFlagsDefaultOffAndUnknownRejected(): void
    {
        $s = new Settings();
        $this->assertFalse($s->flag('feature.logo_winner'), 'blok pemenang default MATI');
        $this->assertFalse($s->flag('feature.tidak_ada'));
        $s->setFlag('feature.logo_winner', true, 1);
        $this->assertTrue($s->flag('feature.logo_winner'));
        $s->setFlag('feature.logo_winner', false, 1);
        $this->assertFalse($s->flag('feature.logo_winner'));
        $this->expectException(InvalidArgumentException::class);
        $s->setFlag('feature.sembarang', true);
    }

    public function testIdempotencyTokenUsableOnce(): void
    {
        $g = new IdempotencyGuard();
        $tok = $g->issue();
        $this->assertTrue($g->claim('sponsor', $tok));
        $this->assertFalse($g->claim('sponsor', $tok), 'duplikat ditolak');
        $this->assertTrue($g->claim('lain', $tok), 'scope berbeda terpisah');
        $this->assertFalse($g->claim('sponsor', 'bukan-token'));
        Clock::freeze(DateTime::now('UTC')->addDays(2));
        $this->assertTrue($g->claim('sponsor', $tok), 'setelah kedaluwarsa dapat dipakai lagi');
    }

    public function testJobLockExclusiveAndExpires(): void
    {
        $l = new JobLock();
        $this->assertTrue($l->acquire('cron.outbox', 'A', 60));
        $this->assertFalse($l->acquire('cron.outbox', 'B', 60));
        Clock::freeze(Clock::now()->addSeconds(61));
        $this->assertTrue($l->acquire('cron.outbox', 'B', 60), 'kunci kedaluwarsa diambil alih');
        $l->release('cron.outbox', 'A'); // bukan pemilik: tidak melepas
        Clock::freeze(null);
        $this->assertFalse($l->acquire('cron.outbox', 'C', 60));
        $l->release('cron.outbox', 'B');
        $this->assertTrue($l->acquire('cron.outbox', 'C', 60));
    }
}
