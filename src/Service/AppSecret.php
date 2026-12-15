<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Utility\Security;
use RuntimeException;

/**
 * Satu-satunya pintu untuk rahasia aplikasi (SECURITY_SALT).
 * CakePHP memindahkan Security.salt keluar dari Configure saat boot (Configure::consume), sehingga
 * Configure::read('Security.salt') kosong di produksi. Kunci yang kosong/pendek HARUS gagal keras
 * (fail closed), bukan diam-diam menghasilkan HMAC yang bisa dipalsukan.
 */
final class AppSecret
{
    public const MIN_LENGTH = 32;

    public static function salt(): string
    {
        $salt = Security::getSalt();
        if (strlen($salt) < self::MIN_LENGTH) {
            throw new RuntimeException('SECURITY_SALT belum diatur atau terlalu pendek (minimal 32 karakter).');
        }

        return $salt;
    }
}
