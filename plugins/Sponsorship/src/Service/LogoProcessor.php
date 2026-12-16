<?php
declare(strict_types=1);

namespace Sponsorship\Service;

use App\Service\PublicDir;
use RuntimeException;

/**
 * Logo sponsor: hanya PNG/JPEG/WebP (dicek dari isi berkas, bukan nama), maks 2 MB, digambar ulang dengan GD
 * menjadi PNG maks 800x400 (membuang metadata & muatan tersembunyi). SVG ditolak (bisa memuat skrip).
 */
final class LogoProcessor
{
    public const MAX_BYTES = 2 * 1024 * 1024;
    private const MAX_W = 800;
    private const MAX_H = 400;

    public static function dir(): string
    {
        $d = PublicDir::path() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'sponsor';
        if (!is_dir($d)) {
            if (!mkdir($d, 0755, true) && !is_dir($d)) {
                throw new RuntimeException('Folder logo tidak dapat dibuat.');
            }
            file_put_contents(
                dirname($d) . DIRECTORY_SEPARATOR . '.htaccess',
                "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n",
            );
        }

        return $d;
    }

    /** @return string nama berkas hasil (mis. "3f2a….png") */
    public static function store(string $tmpPath, int $size): string
    {
        if (!function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Ekstensi PHP GD tidak tersedia; logo tidak dapat diproses.');
        }
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran logo maksimal 2 MB.');
        }
        $raw = (string)file_get_contents($tmpPath);
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- berkas unggahan bisa rusak; kegagalan ditangani lewat nilai kembali
        $info = @getimagesizefromstring($raw);
        if ($info === false || !in_array($info[2], [IMAGETYPE_PNG, IMAGETYPE_JPEG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Format logo harus PNG, JPG, atau WebP.');
        }
        if ($info[0] < 40 || $info[1] < 20 || $info[0] > 6000 || $info[1] > 6000) {
            throw new RuntimeException('Dimensi logo tidak wajar (minimal 40x20 piksel).');
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- berkas unggahan bisa rusak; kegagalan ditangani lewat nilai kembali
        $src = @imagecreatefromstring($raw);
        if ($src === false) {
            throw new RuntimeException('Logo tidak dapat dibaca.');
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $k = min(1, self::MAX_W / $w, self::MAX_H / $h);
        $nw = max(1, (int)round($w * $k));
        $nh = max(1, (int)round($h * $k));
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = (int)imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagepng($dst, null, 8);
        $png = (string)ob_get_clean();
        $name = substr(hash('sha256', $png), 0, 32) . '.png';
        file_put_contents(self::dir() . DIRECTORY_SEPARATOR . $name, $png);

        return $name;
    }
}
