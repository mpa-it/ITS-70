<?php
declare(strict_types=1);

namespace App\Service;

use Cake\Core\Configure;

/**
 * Folder yang benar-benar disajikan web server. Di Hostinger berbeda dari folder aplikasi
 * (public_html/<subdomain>), jadi diambil dari lokasi index.php yang berjalan; cadangan WWW_ROOT.
 * Dapat ditimpa lewat Configure 'App.publicDir' (dipakai uji).
 */
final class PublicDir
{
    public static function path(): string
    {
        $forced = Configure::read('App.publicDir');
        if (is_string($forced) && $forced !== '') {
            return rtrim($forced, DIRECTORY_SEPARATOR);
        }
        $script = (string)($_SERVER['SCRIPT_FILENAME'] ?? '');
        if ($script !== '' && basename($script) === 'index.php' && PHP_SAPI !== 'cli') {
            return dirname($script);
        }

        return rtrim((string)WWW_ROOT, DIRECTORY_SEPARATOR);
    }
}
