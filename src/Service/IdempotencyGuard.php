<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;
use Exception;

/**
 * Token idempotensi untuk formulir publik: satu token hanya bisa dipakai sekali per scope.
 * Dijamin oleh unique index (scope, token), bukan oleh pengecekan di aplikasi saja.
 */
final class IdempotencyGuard
{
    use LocatorAwareTrait;

    public function issue(): string
    {
        return bin2hex(random_bytes(16));
    }

    /** @return bool true bila token baru (pertama kali), false bila duplikat/kedaluwarsa-ulang. */
    public function claim(string $scope, string $token, int $ttlSeconds = 86400): bool
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return false;
        }
        $t = $this->fetchTable('IdempotencyKeys');
        $now = Clock::now();
        $t->deleteAll(['expires <' => $now]);
        $e = $t->newEmptyEntity();
        $t->patchEntity(
            $e,
            ['scope' => $scope, 'token' => $token, 'created' => $now, 'expires' => $now->addSeconds($ttlSeconds)],
            ['accessibleFields' => ['*' => true]],
        );
        try {
            return (bool)$t->save($e);
        } catch (Exception $e) {
            if (!UniqueViolation::is($e)) {
                throw $e;
            }

            return false; // pelanggaran unique index = duplikat
        }
    }
}
