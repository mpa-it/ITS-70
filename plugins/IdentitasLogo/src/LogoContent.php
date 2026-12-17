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
    /** Makna per elemen visual (teks resmi desainer diisi lewat migrasi bila kosong; admin dapat mengubah). */
    public const ELEMENTS = [
        'logo.el_seven' => 'Angka "7" · The Beginning',
        'logo.el_zero' => 'Angka "0" · The Continuity',
        'logo.el_overlap' => 'Irisan "7" dan "0" · The Connection',
        'logo.el_span' => 'Dua lengkungan · The Connecting Span',
        'logo.el_name' => 'Tulisan "TEKNIK SIPIL ITS"',
        'logo.el_years' => 'Angka tahun "1957 - 2027"',
        'logo.el_tagline' => 'Tema "SAMBUNG RASA SAMBANG KAMPUS"',
    ];
    public const MAX = [
        self::MEANING => 4000, self::WINNER_NAME => 120, self::WINNER_CREDIT => 300,
        'logo.el_seven' => 600, 'logo.el_zero' => 600, 'logo.el_overlap' => 600, 'logo.el_span' => 600,
        'logo.el_name' => 600, 'logo.el_years' => 600, 'logo.el_tagline' => 600,
    ];

    public function __construct(private readonly Settings $settings = new Settings())
    {
    }

    public function meaning(): ?string
    {
        $v = trim((string)$this->settings->get(self::MEANING, ''));

        return $v === '' ? null : $v;
    }

    /** @return array<string, string|null> kunci elemen => makna (null bila belum diisi) */
    public function elements(): array
    {
        $out = [];
        foreach (array_keys(self::ELEMENTS) as $k) {
            $v = trim((string)$this->settings->get($k, ''));
            $out[$k] = $v === '' ? null : $v;
        }

        return $out;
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
