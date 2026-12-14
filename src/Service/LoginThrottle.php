<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Pembatas percobaan login. Gagal beruntun dihitung per akun dan per IP dalam jendela tetap.
 * Diblokir selama jendela masih penuh (tanpa penguncian permanen akun agar tidak bisa dipakai untuk DoS).
 */
final class LoginThrottle
{
    use LocatorAwareTrait;

    public function __construct(
        private int $maxPerAccount = 5,
        private int $maxPerIp = 20,
        private int $windowSeconds = 900,
    ) {
    }

    public function isBlocked(string $identifier, string $ip): bool
    {
        $since = Clock::now()->subSeconds($this->windowSeconds);
        $t = $this->fetchTable('LoginAttempts');
        $byAccount = $t->find()->where([
            'identifier_hash' => Hasher::identifier($identifier), 'succeeded' => false, 'created >=' => $since,
        ])->count();
        $byIp = $t->find()->where(['ip_hash' => Hasher::ip($ip), 'succeeded' => false, 'created >=' => $since])->count();

        return $byAccount >= $this->maxPerAccount || $byIp >= $this->maxPerIp;
    }

    public function record(string $identifier, string $ip, bool $succeeded): void
    {
        $t = $this->fetchTable('LoginAttempts');
        $e = $t->newEmptyEntity();
        $t->patchEntity($e, [
            'identifier_hash' => Hasher::identifier($identifier), 'ip_hash' => Hasher::ip($ip),
            'succeeded' => $succeeded, 'created' => Clock::now(),
        ], ['accessibleFields' => ['*' => true]]);
        $t->saveOrFail($e);
        if ($succeeded) {
            // sukses mereset hitungan gagal akun ini
            $t->deleteAll(['identifier_hash' => Hasher::identifier($identifier), 'succeeded' => false]);
        }
    }

    /** Retensi: hapus catatan lama (dipanggil cron). */
    public function purge(int $olderThanSeconds = 86400): int
    {
        return $this->fetchTable('LoginAttempts')->deleteAll(['created <' => Clock::now()->subSeconds($olderThanSeconds)]);
    }
}
