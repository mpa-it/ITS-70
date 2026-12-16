<?php
declare(strict_types=1);

namespace App\Service;

use GdImage;
use RuntimeException;

/**
 * Foto berita & galeri: hanya JPEG/PNG/WebP (dicek dari isi), maks 8 MB, orientasi EXIF diterapkan, lalu digambar ulang
 * dengan GD menjadi JPEG (sisi terpanjang maks 1920 px) + gambar kecil 640 px. Metadata (termasuk lokasi GPS) terbuang.
 */
final class ImageProcessor
{
    public const MAX_BYTES = 8 * 1024 * 1024;

    /**
     * @return array{file:string, thumb:string, width:int, height:int}
     */
    public static function store(string $tmpPath, int $size, string $subdir): array
    {
        if (!function_exists('imagecreatefromstring')) {
            throw new RuntimeException('Ekstensi PHP GD tidak tersedia; foto tidak dapat diproses.');
        }
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new RuntimeException('Ukuran foto maksimal 8 MB.');
        }
        $raw = (string)file_get_contents($tmpPath);
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- berkas unggahan bisa rusak; kegagalan ditangani lewat nilai kembali
        $info = @getimagesizefromstring($raw);
        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Format foto harus JPG, PNG, atau WebP.');
        }
        if ($info[0] < 200 || $info[1] < 150 || $info[0] * $info[1] > 40_000_000) {
            throw new RuntimeException('Dimensi foto tidak wajar (minimal 200×150, maksimal 40 megapiksel).');
        }
        // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- berkas unggahan bisa rusak; kegagalan ditangani lewat nilai kembali
        $src = @imagecreatefromstring($raw);
        if (!$src instanceof GdImage) {
            throw new RuntimeException('Foto tidak dapat dibaca.');
        }
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            // phpcs:ignore Generic.PHP.NoSilencedErrors.Discouraged -- berkas unggahan bisa rusak; kegagalan ditangani lewat nilai kembali
            $exif = @exif_read_data('data://image/jpeg;base64,' . base64_encode($raw));
            $o = is_array($exif) ? (int)($exif['Orientation'] ?? 1) : 1;
            $rot = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
            if ($rot !== 0) {
                $r = imagerotate($src, $rot, 0);
                if ($r instanceof GdImage) {
                    $src = $r;
                }
            }
        }
        $dir = PublicDir::path() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $subdir;
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Folder unggahan tidak dapat dibuat.');
        }
        $guard = PublicDir::path() . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($guard)) {
            file_put_contents($guard, "Options -Indexes\n<FilesMatch \"\\.(php|phtml|phar|pl|py|cgi|sh)$\">\n  Require all denied\n</FilesMatch>\n");
        }
        [$big, $w, $h] = self::resized($src, 1920);
        [$small] = self::resized($src, 640);
        $name = bin2hex(random_bytes(12));
        imagejpeg($big, $dir . DIRECTORY_SEPARATOR . $name . '.jpg', 82);
        imagejpeg($small, $dir . DIRECTORY_SEPARATOR . $name . '-k.jpg', 78);

        return ['file' => $name . '.jpg', 'thumb' => $name . '-k.jpg', 'width' => $w, 'height' => $h];
    }

    /** @return array{0:\GdImage, 1:int, 2:int} */
    private static function resized(GdImage $src, int $max): array
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $k = min(1, $max / max($w, $h));
        $nw = max(1, (int)round($w * $k));
        $nh = max(1, (int)round($h * $k));
        $dst = imagecreatetruecolor($nw, $nh);
        $white = (int)imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white); // latar putih untuk PNG/WebP transparan
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        return [$dst, $nw, $nh];
    }
}
