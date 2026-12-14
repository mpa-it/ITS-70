<?php
declare(strict_types=1);

namespace App\Test\TestCase\Core;

use App\Service\Clock;
use App\Service\JobLock;
use App\Service\Outbox;
use App\Service\OutboxSender;
use App\Service\RateLimiter;
use App\Service\Signer;
use App\Service\SpamGuard;
use App\Test\TestCase\AppTestCase;
use RuntimeException;

class SignerRateOutboxTest extends AppTestCase
{
    public function testSignerRoundTripTamperingAndPurposeSeparation(): void
    {
        $t = Signer::sign('hello', 'a');
        $this->assertSame('hello', Signer::verify($t, 'a'));
        $this->assertNull(Signer::verify($t, 'b'), 'tujuan lain ditolak');
        [$p, $s] = explode('.', $t);
        $this->assertNull(Signer::verify($p . 'A.' . $s, 'a'));
        $this->assertNull(Signer::verify($p . '.' . strrev($s), 'a'));
        $this->assertNull(Signer::verify('', 'a'));
        $this->assertNull(Signer::verify('abc', 'a'));
        $this->assertNull(Signer::verify('a.b.c', 'a'));
    }

    public function testRateLimiterBlocksAfterMaxAndRecoversAfterWindow(): void
    {
        $r = new RateLimiter();
        $this->assertTrue($r->allow('x', 'ip1', 2, 60));
        $this->assertTrue($r->allow('x', 'ip1', 2, 60));
        $this->assertFalse($r->allow('x', 'ip1', 2, 60));
        $this->assertTrue($r->allow('x', 'ip2', 2, 60), 'kunci lain tidak terpengaruh');
        Clock::freeze(Clock::now()->addSeconds(61));
        $this->assertTrue($r->allow('x', 'ip1', 2, 60));
    }

    public function testSpamGuardRules(): void
    {
        $g = new SpamGuard();
        $base = ['_t' => $g->issueTimeToken()];
        $this->assertSame('terlalu-cepat', $g->check($base, 's', '1.1.1.1'));
        Clock::freeze(Clock::now()->addSeconds(5));
        $this->assertSame('honeypot', $g->check($base + ['website' => 'http://spam'], 's', '1.1.1.1'));
        $this->assertSame('token-waktu', $g->check(['_t' => 'palsu'], 's', '1.1.1.1'));
        $this->assertNull($g->check($base, 's', '1.1.1.1'));
        Clock::freeze(Clock::now()->addSeconds(SpamGuard::MAX_SECONDS + 10));
        $this->assertSame('kedaluwarsa', $g->check($base, 's', '1.1.1.1'));
    }

    public function testOutboxEnqueueIsIdempotentAndStripsHeaderInjection(): void
    {
        $o = new Outbox();
        $this->assertTrue($o->enqueue('k1', 'test', 'a@example.test', "Halo\r\nBcc: x@evil.test", 'isi'));
        $this->assertFalse($o->enqueue('k1', 'test', 'a@example.test', 'Halo', 'isi'));
        $rows = $this->getTableLocator()->get('EmailOutbox')->find()->all();
        $this->assertCount(1, $rows);
        $this->assertStringNotContainsString("\n", (string)$rows->first()->get('subject'));
    }

    public function testSenderSendsOnceRetriesAndFailsAfterMax(): void
    {
        $o = new Outbox();
        $o->enqueue('ok', 'test', 'a@example.test', 'S', 'B');
        $o->enqueue('bad', 'test', 'b@example.test', 'S', 'B');
        $log = [];
        $deliver = static function (string $to, string $s, string $b) use (&$log): void {
            if ($to === 'b@example.test') {
                throw new RuntimeException('smtp down');
            }
            $log[] = $to;
        };
        $r = (new OutboxSender($deliver, true))->run();
        $this->assertSame(['sent' => 1, 'failed' => 0, 'logged' => 0], $r);
        $r2 = (new OutboxSender($deliver, true))->run();
        $this->assertSame(0, $r2['sent'], 'pesan terkirim tidak dikirim ulang; yang gagal menunggu jeda');
        $this->assertSame(['a@example.test'], $log);
        $t = $this->getTableLocator()->get('EmailOutbox');
        for ($i = 0; $i < OutboxSender::MAX_ATTEMPTS; $i++) {
            Clock::freeze(Clock::now()->addDays(1 + $i));
            (new OutboxSender($deliver, true))->run();
        }
        $this->assertSame('FAILED', $t->find()->where(['dedupe_key' => 'bad'])->firstOrFail()->get('status'));
        $this->assertSame('SENT', $t->find()->where(['dedupe_key' => 'ok'])->firstOrFail()->get('status'));
    }

    public function testSenderWithoutSmtpOnlyLogs(): void
    {
        (new Outbox())->enqueue('l1', 'test', 'a@example.test', 'S', 'B');
        $called = false;
        $r = (new OutboxSender(static function () use (&$called): void {
            $called = true;
        }))->run();
        $this->assertSame(1, $r['logged']);
        $this->assertFalse($called);
    }

    public function testSenderRespectsJobLock(): void
    {
        (new Outbox())->enqueue('lk', 'test', 'a@example.test', 'S', 'B');
        $this->assertTrue((new JobLock())->acquire(OutboxSender::LOCK, 'orang-lain', 300));
        $r = (new OutboxSender(static fn() => null, true))->run();
        $this->assertSame(['sent' => 0, 'failed' => 0, 'logged' => 0], $r);
    }
}
