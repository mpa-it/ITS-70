<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;
use Cake\Database\Connection;
use Cake\Datasource\ConnectionManager;
use RuntimeException;
use Throwable;

/**
 * Ringkasan lingkungan server untuk Super Admin: versi PHP yang benar-benar dipakai web,
 * ekstensi wajib, batas unggah, basis data, dan migrasi yang belum dijalankan.
 * Sengaja tidak menampilkan jalur folder, variabel lingkungan, atau rahasia apa pun.
 */
final class SystemInfo
{
    public const MIN_PHP = '8.2.0';
    public const RECOMMENDED_PHP = '8.3.0';

    /** Ekstensi => kegunaan di aplikasi ini. */
    public const EXTENSIONS = [
        'intl' => 'Format tanggal & angka Indonesia',
        'mbstring' => 'Teks UTF-8 (nama, judul)',
        'pdo_mysql' => 'Koneksi basis data MySQL/MariaDB',
        'sodium' => 'Enkripsi rahasia 2FA & tanda tangan tautan',
        'openssl' => 'Koneksi aman (Login Google, SMTP)',
        'simplexml' => 'Impor berkas XLSX',
        'zip' => 'Impor berkas XLSX',
        'fileinfo' => 'Pemeriksaan jenis berkas unggahan',
        'gd' => 'Pengolahan foto, banner & logo',
    ];

    /** @return array{version: string, sapi: string, status: string} status: ok|warn|bad */
    public function php(): array
    {
        $v = PHP_VERSION;
        $status = version_compare($v, self::RECOMMENDED_PHP, '>=') ? 'ok' : (version_compare($v, self::MIN_PHP, '>=') ? 'warn' : 'bad');

        return ['version' => $v, 'sapi' => PHP_SAPI, 'status' => $status];
    }

    /** @return array<string, array{loaded: bool, purpose: string}> */
    public function extensions(): array
    {
        $out = [];
        foreach (self::EXTENSIONS as $ext => $purpose) {
            $out[$ext] = ['loaded' => extension_loaded($ext), 'purpose' => $purpose];
        }

        return $out;
    }

    /** @return array<string, string> */
    public function limits(): array
    {
        $out = [];
        foreach (['memory_limit', 'upload_max_filesize', 'post_max_size', 'max_execution_time'] as $k) {
            $out[$k] = (string)ini_get($k);
        }

        return $out;
    }

    /** @return array{framework: string, driver: string, server: string} */
    public function database(): array
    {
        $driver = '-';
        $server = 'tidak dapat dibaca';
        try {
            $d = $this->connection()->getDriver();
            $driver = (string)substr(strrchr(get_class($d), '\\') ?: get_class($d), 1);
            $server = $d->version();
        } catch (Throwable) {
            // tampilkan apa adanya; halaman tetap terbuka walau basis data bermasalah
        }

        return ['framework' => Configure::version(), 'driver' => $driver, 'server' => $server];
    }

    /** @return array{files: int, applied: int|null, pending: list<string>} applied null = tabel migrasi tidak terbaca */
    public function migrations(): array
    {
        $files = [];
        foreach (glob(CONFIG . 'Migrations' . DS . '*.php') ?: [] as $f) {
            if (preg_match('/^(\d{14})_(\w+)\.php$/', basename($f), $m) === 1) {
                $files[$m[1]] = $m[2];
            }
        }
        $applied = null;
        foreach (['cake_migrations', 'phinxlog'] as $table) {
            try {
                $rows = $this->connection()->selectQuery(['version'], $table)->execute()->fetchAll('assoc');
                $applied = array_map(static fn(array $r): string => (string)$r['version'], $rows);
                break;
            } catch (Throwable) {
                continue;
            }
        }
        $pending = $applied === null ? [] : array_values(array_diff_key($files, array_flip($applied)));

        return ['files' => count($files), 'applied' => $applied === null ? null : count($applied), 'pending' => $pending];
    }

    private function connection(): Connection
    {
        $c = ConnectionManager::get('default');
        if (!$c instanceof Connection) {
            throw new RuntimeException('Koneksi basis data tidak dikenal.');
        }

        return $c;
    }

    /** @return array<string, bool> folder yang harus bisa ditulis (nama pendek, tanpa jalur lengkap) */
    public function writable(): array
    {
        return ['tmp/' => is_writable(TMP), 'logs/' => is_writable(LOGS), 'unggahan publik' => is_writable(PublicDir::path())];
    }
}
