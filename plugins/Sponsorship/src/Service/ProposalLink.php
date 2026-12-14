<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use App\Service\Clock;
use App\Service\Signer;

/** Tautan proposal bertanda tangan HMAC berumur 30 hari, terikat pada id lead. */
final class ProposalLink
{
    public const TTL_DAYS = 30;
    private const PURPOSE = 'proposal-link';

    public static function make(int $leadId): string
    {
        $exp = Clock::now()->addDays(self::TTL_DAYS)->getTimestamp();

        return Signer::sign('p|' . $leadId . '|' . $exp, self::PURPOSE);
    }

    /** @return int|null id lead bila tanda tangan sah dan belum kedaluwarsa */
    public static function verify(string $token): ?int
    {
        $payload = Signer::verify($token, self::PURPOSE);
        if ($payload === null || !preg_match('/^p\|(\d{1,10})\|(\d{9,11})$/', $payload, $m)) {
            return null;
        }

        return (int)$m[2] >= Clock::now()->getTimestamp() ? (int)$m[1] : null;
    }
}
