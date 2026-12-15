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
        // Redirect 301 deterministik dari situs lama (file statis di webroot/logo tetap dilayani server lebih dulu).
        $builder->redirect('/logo', '/identitas-logo', ['status' => 301]);
        $builder->redirect('/logo/*', '/identitas-logo', ['status' => 301]);
        $builder->redirect('/masuk', '/', ['status' => 301]);
        $builder->redirect('/akun', '/', ['status' => 301]);
    });

    $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $builder): void {
        $builder->connect('/', ['controller' => 'Dashboard', 'action' => 'index']);
        $builder->connect('/masuk', ['controller' => 'Auth', 'action' => 'login']);
        $builder->connect('/keluar', ['controller' => 'Auth', 'action' => 'logout']);
        $builder->connect('/2fa', ['controller' => 'TwoFactor', 'action' => 'index']);
        $builder->connect('/pengguna', ['controller' => 'Users', 'action' => 'index']);
        $builder->connect('/pengguna/baru', ['controller' => 'Users', 'action' => 'add']);
        $builder->connect('/pengguna/{id}/ubah', ['controller' => 'Users', 'action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/pengguna/{id}/nonaktifkan', ['controller' => 'Users', 'action' => 'deactivate'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/pengaturan', ['controller' => 'Settings', 'action' => 'index']);
        $builder->connect('/pengaturan/fitur', ['controller' => 'Settings', 'action' => 'toggle']);
        $builder->connect('/audit', ['controller' => 'AuditLogs', 'action' => 'index']);
        $builder->connect('/akun', ['controller' => 'Account', 'action' => 'index']);
        $builder->connect('/akun/kode-cadangan', ['controller' => 'Account', 'action' => 'codes']);
        $builder->connect('/akun/kode-cadangan/baru', ['controller' => 'Account', 'action' => 'regenerate']);
        $builder->connect('/pengaturan/nilai', ['controller' => 'Settings', 'action' => 'values']);
        $builder->connect('/pengguna/{id}/reset-2fa', ['controller' => 'Users', 'action' => 'reset2fa'], ['id' => '\d+', 'pass' => ['id']]);
        $builder->connect('/pengguna/{id}/aktifkan', ['controller' => 'Users', 'action' => 'activate'], ['id' => '\d+', 'pass' => ['id']]);
    });
};
