<?php
declare(strict_types=1);

namespace App\Service;

/**
 * URL aset statis dengan sidik isi (?v=...) agar CDN/peramban tidak menyajikan CSS/JS lama setelah pembaruan.
 * Sidik dihitung dari berkas yang benar-benar disajikan: folder publik tempat index.php berjalan
 * (di Hostinger: public_html/<subdomain>), dengan cadangan WWW_ROOT.
 */
final class Asset
{
    /**
     * @var array<string, string>
     */
    private static array $memo = [];

    public static function url(string $path): string
    {
        if (isset(self::$memo[$path])) {
            return self::$memo[$path];
        }
        $rel = ltrim(str_replace(['..', '\\'], '', $path), '/');
        $v = '';
        foreach (self::roots() as $root) {
            $file = $root . DIRECTORY_SEPARATOR . $rel;
            if (is_file($file)) {
                $v = substr((string)md5_file($file), 0, 10);
                break;
            }
        }

        return self::$memo[$path] = $v !== '' ? $path . '?v=' . $v : $path;
    }

    /** @return list<string> */
    private static function roots(): array
    {
        $out = [];
        $script = (string)($_SERVER['SCRIPT_FILENAME'] ?? '');
        if ($script !== '' && basename($script) === 'index.php') {
            $out[] = dirname($script);
        }
        if (defined('WWW_ROOT')) {
            $out[] = rtrim((string)WWW_ROOT, DIRECTORY_SEPARATOR);
        }

        return $out;
    }
}
