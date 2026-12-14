<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\Totp;
use Cake\TestSuite\TestCase;
use OTPHP\TOTP as Otp;

class TotpTest extends TestCase
{
    public function testVerifyWindowReplayAndGarbage(): void
    {
        $t = new Totp();
        $secret = $t->newSecret();
        $now = 1_800_000_000;
        $code = Otp::createFromSecret($secret)->at($now);
        $step = $t->verify($secret, $code, null, $now);
        $this->assertSame(intdiv($now, 30), $step);
        // replay: langkah yang sama / lebih lama ditolak
        $this->assertNull($t->verify($secret, $code, $step, $now));
        // toleransi ±1 langkah
        $prev = Otp::createFromSecret($secret)->at($now - 30);
        $this->assertNotNull($t->verify($secret, $prev, null, $now));
        // di luar jendela
        $old = Otp::createFromSecret($secret)->at($now - 120);
        $this->assertNull($t->verify($secret, $old, null, $now));
        foreach (['', 'abcdef', '12345', '1234567', '000000'] as $bad) {
            $this->assertNull($t->verify($secret, $bad, null, $now), $bad);
        }
    }
}
