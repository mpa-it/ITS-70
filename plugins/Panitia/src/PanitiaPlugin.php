<?php
declare(strict_types=1);

namespace Panitia;

use Cake\Core\BasePlugin;
use Cake\Routing\RouteBuilder;

/** Plugin Panitia: susunan panitia publik dan pengelolaan anggota di admin. */
class PanitiaPlugin extends BasePlugin
{
    protected ?string $name = 'Panitia';

    public function routes(RouteBuilder $routes): void
    {
        $routes->scope('/', function (RouteBuilder $b): void {
            $b->connect('/panitia', ['plugin' => 'Panitia', 'controller' => 'Panitia', 'action' => 'index']);
        });
        $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $b): void {
            $m = ['plugin' => 'Panitia', 'controller' => 'Members'];
            $b->connect('/panitia', $m + ['action' => 'index']);
            $b->connect('/panitia/baru', $m + ['action' => 'add']);
            $b->connect('/panitia/{id}/ubah', $m + ['action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/panitia/{id}/hapus', $m + ['action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
        });
    }
}
