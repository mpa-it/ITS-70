<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Entity\Setting;
use Cake\ORM\Locator\LocatorAwareTrait;
use InvalidArgumentException;

/** Setelan sederhana kunci-nilai + bendera fitur (prefix "feature."). Default aman = mati. */
final class Settings
{
    use LocatorAwareTrait;

    /** Daftar bendera fitur yang dikenal, beserta default. Kunci tak dikenal ditolak. */
    public const FLAGS = [
        'feature.logo_winner' => false, // blok pemenang/kredit logo (default MATI)
        'feature.logo_rules' => false, // ruang bebas & ukuran minimum tampil setelah pedoman resmi
        'feature.chatbot' => false, // ditunda ke fase 2
        'feature.verifikasi' => false, // /verifikasi hanya-baca; MATI sampai kunci publik & format token tersedia
        'feature.bukber_rsvp' => false, // formulir publik pendaftaran Civil Bukber (/bukber/daftar)
        'feature.depth' => true, // efek kedalaman situs publik (kaca, neumorfik, 3D); matikan = tampilan sebelumnya
        'feature.two_factor' => false, // verifikasi autentikator (TOTP) saat masuk admin; dimatikan atas keputusan panitia
    ];

    /** Bendera keamanan: hanya Super Admin yang boleh mengubahnya. */
    public const SUPER_ADMIN_FLAGS = ['feature.two_factor'];

    /** Label & penjelasan bendera untuk layar Pengaturan. */
    public const FLAG_INFO = [
        'feature.logo_winner' => [
            'Kredit pencipta logo',
            'Menampilkan nama pemenang/pencipta logo di halaman Identitas Logo. Nyalakan bila kredit resmi sudah disetujui.',
        ],
        'feature.logo_rules' => [
            'Aturan ruang bebas & ukuran minimum logo',
            'Menampilkan pedoman teknis pemakaian logo. Nyalakan setelah pedoman resmi ditetapkan.',
        ],
        'feature.chatbot' => ['Asisten tanya-jawab (belum tersedia)', 'Disiapkan untuk tahap berikutnya; menyalakannya belum menampilkan apa pun.'],
        'feature.depth' => [
            'Efek kedalaman (glass, neumorphic, 3D)',
            'Kaca beku tipis di header & kartu di atas foto, bayangan lembut di permukaan gading, dan '
                . 'kemiringan 3D halus saat kursor di atas kartu. Matikan untuk kembali ke tampilan '
                . 'sebelumnya; berlaku seketika.',
        ],
        'feature.bukber_rsvp' => [
            'Pendaftaran Civil Bukber di situs',
            'Membuka formulir /bukber/daftar. Pendaftar masuk status "Menunggu" dan baru mendapat QR '
                . 'setelah disetujui panitia di menu Undangan Bukber.',
        ],
        'feature.two_factor' => [
            'Verifikasi dua langkah (autentikator) saat masuk admin',
            'Bila menyala, Super Admin dan Admin wajib memasukkan kode dari aplikasi autentikator setelah '
                . 'kata sandi. Bila mati, cukup email dan kata sandi (atau Google). Data autentikator yang '
                . 'sudah terdaftar tetap disimpan dan dipakai lagi bila dinyalakan. Hanya Super Admin yang dapat mengubah.',
        ],
        'feature.verifikasi' => [
            'Halaman verifikasi sertifikat',
            'Halaman /verifikasi untuk memeriksa keaslian sertifikat. Tetap mati sampai kunci publik dan format kode resmi tersedia.',
        ],
    ];

    /** Nilai teks yang dapat diatur Super Admin (tanpa nilai bawaan; tidak pernah ditebak). */
    public const VALUES = [
        'bank.name' => ['Nama bank', 'Mis. nama bank penerima dana sponsorship.'],
        'bank.account' => ['Nomor rekening', 'Rekening resmi panitia/departemen untuk penerimaan sponsorship.'],
        'bank.holder' => ['Atas nama', 'Nama pemilik rekening sesuai buku tabungan.'],
    ];

    public function get(string $name, ?string $default = null): ?string
    {
        $row = $this->fetchTable('Settings')->find()->where(['name' => $name])->first();

        return $row instanceof Setting ? $row->value : $default;
    }

    public function set(string $name, ?string $value, ?int $userId = null): void
    {
        $t = $this->fetchTable('Settings');
        $row = $t->find()->where(['name' => $name])->first() ?? $t->newEmptyEntity();
        $t->patchEntity(
            $row,
            ['name' => $name, 'value' => $value, 'modified' => Clock::now(), 'modified_by' => $userId],
            ['accessibleFields' => ['*' => true]],
        );
        $t->saveOrFail($row);
    }

    public function flag(string $name): bool
    {
        if (!array_key_exists($name, self::FLAGS)) {
            return false;
        }
        $v = $this->get($name);

        return $v === null ? self::FLAGS[$name] : $v === '1';
    }

    /** Apakah verifikasi autentikator (2FA) diwajibkan saat masuk admin. */
    public static function twoFactorOn(): bool
    {
        return (new self())->flag('feature.two_factor');
    }

    public function setFlag(string $name, bool $on, ?int $userId = null): void
    {
        if (!array_key_exists($name, self::FLAGS)) {
            throw new InvalidArgumentException('Bendera fitur tidak dikenal.');
        }
        $this->set($name, $on ? '1' : '0', $userId);
    }
}
