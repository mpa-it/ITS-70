<?php
declare(strict_types=1);

use Cake\Routing\Route\DashedRoute;
use Cake\Routing\RouteBuilder;

/**
 * Rute eksplisit saja. Tidak ada $builder->fallbacks(): rute tak terdaftar = 404.
 * Setiap rute juga harus punya aturan di App\Policy\RequestPolicy::RULES (deny-by-default).
 */
return function (RouteBuilder $routes): void {
    $routes->setRouteClass(DashedRoute::class);

    $routes->scope('/', function (RouteBuilder $builder): void {
        $builder->connect('/', ['controller' => 'Pages', 'action' => 'display', 'home']);
        $builder->connect('/privasi', ['controller' => 'Legal', 'action' => 'privacy']);
        $builder->connect('/robots.txt', ['controller' => 'Seo', 'action' => 'robots']);
        $builder->connect('/sitemap.xml', ['controller' => 'Seo', 'action' => 'sitemap']);
        $builder->connect('/health', ['controller' => 'Health', 'action' => 'index']);
        $builder->connect('/berita', ['controller' => 'Berita', 'action' => 'index']);
        $builder->connect('/berita/{slug}', ['controller' => 'Berita', 'action' => 'view'], ['slug' => '[a-z0-9-]+', 'pass' => ['slug']]);
        $builder->connect('/galeri', ['controller' => 'Galeri', 'action' => 'index']);
        $builder->connect('/galeri/{slug}', ['controller' => 'Galeri', 'action' => 'view'], ['slug' => '[a-z0-9-]+', 'pass' => ['slug']]);
        $builder->connect('/u/{token}', ['controller' => 'Undangan', 'action' => 'view'], ['token' => '[A-Za-z0-9_-]{22}', 'pass' => ['token']]);
        $builder->connect('/bukber/daftar', ['controller' => 'Undangan', 'action' => 'rsvp']);
        $builder->connect('/bukber/terima-kasih', ['controller' => 'Undangan', 'action' => 'thanks']);
        // Redirect 301 deterministik dari situs lama (file statis di webroot/logo tetap dilayani server lebih dulu).
        $builder->redirect('/logo', '/identitas-logo', ['status' => 301]);
        $builder->redirect('/logo/*', '/identitas-logo', ['status' => 301]);
        $builder->redirect('/masuk', '/', ['status' => 301]);
        $builder->redirect('/akun', '/', ['status' => 301]);
    });

    $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $builder): void {
        $builder->connect('/', ['controller' => 'Dashboard', 'action' => 'index']);
        $builder->connect('/masuk', ['controller' => 'Auth', 'action' => 'login']);
        $builder->connect('/masuk/google', ['controller' => 'Auth', 'action' => 'google']);
        $builder->connect('/masuk/google/kembali', ['controller' => 'Auth', 'action' => 'googleCallback']);
        $builder->connect('/akun/google/putus', ['controller' => 'Account', 'action' => 'unlinkGoogle']);
        $id = ['id' => '\d+', 'pass' => ['id']];
        $builder->connect('/bukber', ['controller' => 'Bukber', 'action' => 'index']);
        $builder->connect('/bukber/baru', ['controller' => 'Bukber', 'action' => 'add']);
        $builder->connect('/bukber/impor', ['controller' => 'Bukber', 'action' => 'import']);
        $builder->connect('/bukber/impor/simpan', ['controller' => 'Bukber', 'action' => 'importApply']);
        $builder->connect('/bukber/ekspor', ['controller' => 'Bukber', 'action' => 'export']);
        $builder->connect('/bukber/riwayat', ['controller' => 'Bukber', 'action' => 'history']);
        $builder->connect('/bukber/statistik', ['controller' => 'Bukber', 'action' => 'stats']);
        $builder->connect('/bukber/pindai', ['controller' => 'Bukber', 'action' => 'scan']);
        $builder->connect('/bukber/pindai/cek', ['controller' => 'Bukber', 'action' => 'lookup']);
        $builder->connect('/bukber/pindai/masuk', ['controller' => 'Bukber', 'action' => 'checkin']);
        $builder->connect('/bukber/pindai/cari', ['controller' => 'Bukber', 'action' => 'search']);
        $builder->connect('/bukber/{id}', ['controller' => 'Bukber', 'action' => 'view'], $id);
        $builder->connect('/bukber/{id}/ubah', ['controller' => 'Bukber', 'action' => 'edit'], $id);
        $builder->connect('/bukber/{id}/putuskan', ['controller' => 'Bukber', 'action' => 'decide'], $id);
        $builder->connect('/bukber/{id}/token', ['controller' => 'Bukber', 'action' => 'token'], $id);
        $builder->connect('/bukber/{id}/email', ['controller' => 'Bukber', 'action' => 'email'], $id);
        $builder->connect('/bukber/{id}/koreksi', ['controller' => 'Bukber', 'action' => 'adjust'], $id);
        $builder->connect('/bukber/{id}/hapus', ['controller' => 'Bukber', 'action' => 'delete'], $id);
        $builder->connect('/keluar', ['controller' => 'Auth', 'action' => 'logout']);
        $builder->connect('/2fa', ['controller' => 'TwoFactor', 'action' => 'index']);
        $builder->connect('/pengguna', ['controller' => 'Users', 'action' => 'index']);
        $builder->connect('/pengguna/baru', ['controller' => 'Users', 'action' => 'add']);
        $builder->connect('/pengguna/{id}/ubah', ['controller' => 'Users', 'action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/pengguna/{id}/nonaktifkan', ['controller' => 'Users', 'action' => 'deactivate'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/pengaturan', ['controller' => 'Settings', 'action' => 'index']);
        $builder->connect('/pengaturan/fitur', ['controller' => 'Settings', 'action' => 'toggle']);
        $builder->connect('/audit', ['controller' => 'AuditLogs', 'action' => 'index']);
        $builder->connect('/sistem', ['controller' => 'System', 'action' => 'index']);
        $builder->connect('/akun', ['controller' => 'Account', 'action' => 'index']);
        $builder->connect('/berita', ['controller' => 'News', 'action' => 'index']);
        $builder->connect('/berita/baru', ['controller' => 'News', 'action' => 'add']);
        $builder->connect('/berita/{id}/ubah', ['controller' => 'News', 'action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/berita/{id}/hapus', ['controller' => 'News', 'action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/galeri', ['controller' => 'Gallery', 'action' => 'index']);
        $builder->connect('/galeri/baru', ['controller' => 'Gallery', 'action' => 'add']);
        $builder->connect('/galeri/{id}', ['controller' => 'Gallery', 'action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/galeri/{id}/unggah', ['controller' => 'Gallery', 'action' => 'upload'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/galeri/{id}/foto/{photoId}', ['controller' => 'Gallery', 'action' => 'photo'], ['id' => '\d+', 'photoId' => '\d+', 'pass' => ['id', 'photoId']]);
        $builder->connect('/galeri/{id}/hapus', ['controller' => 'Gallery', 'action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/akun/kode-cadangan', ['controller' => 'Account', 'action' => 'codes']);
        $builder->connect('/akun/kode-cadangan/baru', ['controller' => 'Account', 'action' => 'regenerate']);
        $builder->connect('/pengaturan/nilai', ['controller' => 'Settings', 'action' => 'values']);
        $builder->connect('/pengguna/{id}/reset-2fa', ['controller' => 'Users', 'action' => 'reset2fa'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/pengguna/{id}/aktifkan', ['controller' => 'Users', 'action' => 'activate'], ['id' => '\d+', 'pass' => ['id']]);
    });
};
