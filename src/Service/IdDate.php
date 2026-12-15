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

    private const DAYS = ['', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

    /** Nama hari (Senin..Minggu) dari tanggal. */
    public static function weekday(DateTimeInterface|ChronosDate $d): string
    {
        return self::DAYS[(int)$d->format('N')];
    }

    /** Singkatan bulan huruf kapital (JAN..DES). */
    public static function month(DateTimeInterface|ChronosDate $d): string
    {
        return self::SHORT[(int)$d->format('n')];
    }

    public static function long(DateTimeInterface|ChronosDate $d): string
    {
        return (int)$d->format('j') . ' ' . self::MONTHS[(int)$d->format('n')] . ' ' . $d->format('Y');
    }

    public static function short(DateTimeInterface|ChronosDate $d): string
    {
        return $d->format('d') . ' ' . self::SHORT[(int)$d->format('n')] . ' ' . $d->format('Y');
    }
}
