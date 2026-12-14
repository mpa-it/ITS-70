<?php
declare(strict_types=1);

namespace App\Test\TestCase\Service;

use App\Service\SecretBox;
use Cake\TestSuite\TestCase;
use RuntimeException;

class SecretBoxTest extends TestCase
{
    public function testRoundTripAndTamper(): void
    {
        $b = new SecretBox(str_repeat('k', 40));
        $sealed = $b->seal('JBSWY3DPEHPK3PXP');
        $this->assertNotSame('JBSWY3DPEHPK3PXP', $sealed);
        $this->assertSame('JBSWY3DPEHPK3PXP', $b->open($sealed));
        $raw = base64_decode($sealed);
        $raw[strlen($raw) - 1] = $raw[strlen($raw) - 1] ^ "\x01";
        $this->assertNull($b->open(base64_encode($raw)));
        $this->assertNull($b->open('bukan-base64!!'));
        $this->assertNull((new SecretBox(str_repeat('x', 40)))->open($sealed));
    }

    public function testShortKeyRejected(): void
    {
        $this->expectException(RuntimeException::class);
        new SecretBox('pendek');
    }
}
