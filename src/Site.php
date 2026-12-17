<?php
declare(strict_types=1);

namespace App;

/** Data kontak publik (dari situs lama). Satu sumber; tidak ada rahasia di sini. */
final class Site
{
    /** URL produksi (bawaan bila APP_FULL_BASE_URL kosong). */
    public const URL = 'https://www.tekniksipilits70th.com';
    public const NAME = 'Goes to 70th Teknik Sipil ITS';
    public const TAGLINE = 'Sambung Rasa Sambang Kampus';
    public const WA_NAME = 'Iqbal';
    public const WA_DISPLAY = '0811-3328-445';
    public const WA_NUMBER = '628113328445';
    public const EMAIL = 'official.civilits70@gmail.com';
    public const INSTAGRAM = 'https://www.instagram.com/civilits70/';
    public const TIKTOK = 'https://www.tiktok.com/@civilits70';
    public const YOUTUBE = 'https://www.youtube.com/@civilits70';
    public const ITS_ALT = 'Institut Teknologi Sepuluh Nopember, Departemen Teknik Sipil';
    public const MAPS = 'https://www.google.com/maps/search/?api=1&query=Departemen%20Teknik%20Sipil%20FTSPK%20ITS';

    /** Nama tempat resmi di Google Maps (kueri alamat panjang tidak menemukan satu titik pasti). Peta tersemat tanpa API key. */
    public const MAPS_EMBED = 'https://www.google.com/maps?q=Departemen%20Teknik%20Sipil%20FTSPK%20ITS&hl=id&z=16&output=embed';
    public const MAPS_DIR = 'https://www.google.com/maps/dir/?api=1&destination=Departemen%20Teknik%20Sipil%20FTSPK%20ITS';
    /** Jam layanan WhatsApp (dari situs lama). */
    public const WA_HOURS = '09.00–17.00 WIB';
    public const ADDRESS = 'Departemen Teknik Sipil – FTSPK ITS, Kampus ITS Sukolilo, Surabaya, Jawa Timur';

    /** URL dasar situs aktif: dari APP_FULL_BASE_URL (staging/produksi), tanpa garis miring akhir. */
    public static function url(): string
    {
        $env = (string)env('APP_FULL_BASE_URL', '');

        return rtrim($env !== '' ? $env : self::URL, '/');
    }

    /** Mode staging (APP_STAGING=true): mesin pencari dilarang mengindeks. */
    public static function isStaging(): bool
    {
        return filter_var(env('APP_STAGING', false), FILTER_VALIDATE_BOOLEAN);
    }
}
