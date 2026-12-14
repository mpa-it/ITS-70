<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;

/** HMAC untuk data pribadi yang hanya perlu dibandingkan (IP, e-mail pada percobaan login). */
final class Hasher
{
    public static function ip(string $ip): string
    {
        return self::h('ip:' . $ip);
    }

    public static function identifier(string $id): string
    {
        return self::h('id:' . mb_strtolower(trim($id)));
    }

    private static function h(string $v): string
    {
        return hash_hmac('sha256', $v, (string)Configure::read('Security.salt'));
    }
}
