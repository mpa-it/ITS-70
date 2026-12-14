<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Chronos\ChronosDate;
use DateTimeInterface;

/** Format tanggal Bahasa Indonesia tanpa bergantung pada locale sistem. */
final class IdDate
{
    private const MONTHS = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    private const SHORT = ['', 'JAN', 'FEB', 'MAR', 'APR', 'MEI', 'JUN', 'JUL', 'AGU', 'SEP', 'OKT', 'NOV', 'DES'];

    public static function long(DateTimeInterface|ChronosDate $d): string
    {
        return (int)$d->format('j') . ' ' . self::MONTHS[(int)$d->format('n')] . ' ' . $d->format('Y');
    }

    public static function short(DateTimeInterface|ChronosDate $d): string
    {
        return $d->format('d') . ' ' . self::SHORT[(int)$d->format('n')] . ' ' . $d->format('Y');
    }
}
