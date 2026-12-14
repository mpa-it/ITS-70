<?php
declare(strict_types=1);

namespace Konten;

use Cake\Core\BasePlugin;
use Cake\Routing\RouteBuilder;

/** Plugin Konten: kalender konten Medkom (hanya admin; tidak ada halaman publik). */
class KontenPlugin extends BasePlugin
{
    protected ?string $name = 'Konten';

    public function routes(RouteBuilder $routes): void
    {
        $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $b): void {
            $i = ['plugin' => 'Konten', 'controller' => 'Items'];
            $b->connect('/konten', $i + ['action' => 'index']);
            $b->connect('/konten/baru', $i + ['action' => 'add']);
            $b->connect('/konten/{id}/ubah', $i + ['action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/konten/{id}/hapus', $i + ['action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
        });
    }
}
