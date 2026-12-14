<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;

/**
 * Tanda tangan HMAC-SHA256 untuk tautan/token (proposal, waktu formulir). Kunci diturunkan per-tujuan
 * dari Security.salt sehingga token satu tujuan tidak berlaku untuk tujuan lain. Perbandingan konstan-waktu.
 */
final class Signer
{
    public static function sign(string $payload, string $purpose): string
    {
        $p = self::b64($payload);

        return $p . '.' . self::b64(hash_hmac('sha256', $p, self::key($purpose), true));
    }

    /** @return string|null payload asli bila tanda tangan sah, selain itu null */
    public static function verify(string $token, string $purpose): ?string
    {
        $parts = explode('.', $token);
        if (count($parts) !== 2 || $parts[0] === '' || $parts[1] === '') {
            return null;
        }
        $expected = self::b64(hash_hmac('sha256', $parts[0], self::key($purpose), true));
        if (!hash_equals($expected, $parts[1])) {
            return null;
        }
        $raw = base64_decode(strtr($parts[0], '-_', '+/'), true);

        return $raw === false ? null : $raw;
    }

    private static function key(string $purpose): string
    {
        return hash_hmac('sha256', 'signer:' . $purpose, (string)Configure::read('Security.salt'), true);
    }

    private static function b64(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }
}
