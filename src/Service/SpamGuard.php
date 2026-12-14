<?php
declare(strict_types=1);

namespace App\Service;

/**
 * Perlindungan formulir publik tanpa pihak ketiga: (1) kolom jebakan (honeypot) harus kosong, (2) waktu pengisian
 * bertanda tangan: terlalu cepat (<3 dtk) atau kedaluwarsa (>2 jam) ditolak, (3) pembatas laju per IP (HMAC).
 * Antarmuka sederhana agar dapat diganti ALTCHA/Turnstile tanpa mengubah controller.
 */
final class SpamGuard
{
    public const HONEYPOT = 'website';
    public const MIN_SECONDS = 3;
    public const MAX_SECONDS = 7200;

    public function __construct(private readonly RateLimiter $limiter = new RateLimiter())
    {
    }

    public function issueTimeToken(): string
    {
        return Signer::sign((string)Clock::now()->getTimestamp(), 'form-time');
    }

    /**
     * @param array<string, mixed> $data
     * @return string|null alasan penolakan (untuk log, bukan untuk pengguna), null bila lolos
     */
    public function check(array $data, string $scope, string $ip, int $maxPerHour = 5): ?string
    {
        if (trim((string)($data[self::HONEYPOT] ?? '')) !== '') {
            return 'honeypot';
        }
        $payload = Signer::verify((string)($data['_t'] ?? ''), 'form-time');
        if ($payload === null || !ctype_digit($payload)) {
            return 'token-waktu';
        }
        $age = Clock::now()->getTimestamp() - (int)$payload;
        if ($age < self::MIN_SECONDS) {
            return 'terlalu-cepat';
        }
        if ($age > self::MAX_SECONDS) {
            return 'kedaluwarsa';
        }
        if (!$this->limiter->allow($scope, $ip, $maxPerHour, 3600)) {
            return 'laju';
        }

        return null;
    }
}
