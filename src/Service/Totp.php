<?php
declare(strict_types=1);

namespace App\Service;

use InvalidArgumentException;
use OTPHP\TOTP as OtpTotp;

/** TOTP (RFC 6238) 6 digit / 30 detik; toleransi ±1 langkah; langkah yang sudah dipakai ditolak (anti-replay). */
final class Totp
{
    public function newSecret(): string
    {
        return OtpTotp::generate()->getSecret();
    }

    public function uri(string $secret, string $email): string
    {
        if ($secret === '' || $email === '') {
            throw new InvalidArgumentException('Secret dan e-mail wajib diisi.');
        }
        $totp = OtpTotp::createFromSecret($secret);
        $totp->setLabel($email);
        $totp->setIssuer('70th Teknik Sipil ITS');

        return $totp->getProvisioningUri();
    }

    /**
     * @return int|null Langkah waktu yang cocok (untuk disimpan sebagai totp_last_step) atau null bila salah/replay.
     */
    public function verify(string $secret, string $code, ?int $lastStep, ?int $now = null): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{6}$/', $code)) {
            return null;
        }
        if ($secret === '') {
            return null;
        }
        $now ??= time();
        $totp = OtpTotp::createFromSecret($secret);
        $step = intdiv($now, 30);
        foreach ([0, -1, 1] as $delta) {
            $candidate = $step + $delta;
            if ($lastStep !== null && $candidate <= $lastStep) {
                continue;
            }
            if (hash_equals($totp->at(max(0, $candidate * 30)), $code)) {
                return $candidate;
            }
        }

        return null;
    }
}
