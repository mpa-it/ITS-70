<?php
declare(strict_types=1);

namespace IdentitasLogo;

use App\Service\Settings;

/** Teks yang dikelola admin untuk halaman identitas logo (disimpan di tabel settings). */
final class LogoContent
{
    public const MEANING = 'logo.meaning';
    public const WINNER_NAME = 'logo.winner_name';
    public const WINNER_CREDIT = 'logo.winner_credit';
    public const MAX = [self::MEANING => 4000, self::WINNER_NAME => 120, self::WINNER_CREDIT => 300];

    public function __construct(private readonly Settings $settings = new Settings())
    {
    }

    public function meaning(): ?string
    {
        $v = trim((string)$this->settings->get(self::MEANING, ''));

        return $v === '' ? null : $v;
    }

    /** @return array{name:string, credit:string}|null hanya bila bendera menyala DAN nama terisi */
    public function winner(): ?array
    {
        if (!$this->settings->flag('feature.logo_winner')) {
            return null;
        }
        $name = trim((string)$this->settings->get(self::WINNER_NAME, ''));
        if ($name === '') {
            return null;
        }

        return ['name' => $name, 'credit' => trim((string)$this->settings->get(self::WINNER_CREDIT, ''))];
    }

    public function rulesConfirmed(): bool
    {
        return $this->settings->flag('feature.logo_rules');
    }
}
