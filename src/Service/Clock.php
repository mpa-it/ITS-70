<?php
declare(strict_types=1);

namespace App\Service;

use Cake\I18n\DateTime;

/** Sumber waktu yang bisa dibekukan di tes. Semua waktu UTC. */
final class Clock
{
    private static ?DateTime $frozen = null;

    public static function now(): DateTime
    {
        return self::$frozen ?? DateTime::now('UTC');
    }

    public static function freeze(?DateTime $at): void
    {
        self::$frozen = $at;
    }
}
