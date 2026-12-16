<?php
declare(strict_types=1);

namespace App\Service;

use Cake\ORM\Locator\LocatorAwareTrait;

/**
 * Kode cadangan 2FA: 10 kode sekali pakai, hanya HMAC-nya yang disimpan. Membuat set baru membatalkan set lama
 * (ditandai terpakai, tidak dihapus).
 */
final class BackupCodes
{
    use LocatorAwareTrait;

    public const COUNT = 10;
    private const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar tidak tertukar

    /** @return list<string> kode polos (ditampilkan sekali) */
    public function regenerate(int $userId): array
    {
        $t = $this->fetchTable('UserBackupCodes');
        $t->updateAll(['used_at' => Clock::now()], ['user_id' => $userId, 'used_at IS' => null]);
        $out = [];
        for ($i = 0; $i < self::COUNT; $i++) {
            $raw = '';
            for ($j = 0; $j < 10; $j++) {
                $raw .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
            }
            $code = substr($raw, 0, 5) . '-' . substr($raw, 5);
            $e = $t->newEmptyEntity();
            $e->patch(['user_id' => $userId, 'code_hash' => self::hash($userId, $code), 'created' => Clock::now()], ['guard' => false]);
            $t->saveOrFail($e);
            $out[] = $code;
        }

        return $out;
    }

    public static function looksLike(string $input): bool
    {
        return (bool)preg_match('/^[A-Za-z2-9]{5}-?[A-Za-z2-9]{5}$/', trim($input));
    }

    /** Pakai satu kode; true bila sah dan belum terpakai. */
    public function consume(int $userId, string $input): bool
    {
        $t = $this->fetchTable('UserBackupCodes');
        $row = $t->find()->where(['user_id' => $userId, 'code_hash' => self::hash($userId, $input), 'used_at IS' => null])->first();
        if ($row === null) {
            return false;
        }

        return $t->updateAll(['used_at' => Clock::now()], ['id' => $row->get('id'), 'used_at IS' => null]) === 1;
    }

    public function remaining(int $userId): int
    {
        return $this->fetchTable('UserBackupCodes')->find()->where(['user_id' => $userId, 'used_at IS' => null])->count();
    }

    public function revokeAll(int $userId): void
    {
        $this->fetchTable('UserBackupCodes')->updateAll(['used_at' => Clock::now()], ['user_id' => $userId, 'used_at IS' => null]);
    }

    private static function hash(int $userId, string $code): string
    {
        $norm = strtoupper(str_replace(['-', ' '], '', trim($code)));

        return hash_hmac('sha256', $userId . ':' . $norm, AppSecret::salt());
    }
}
