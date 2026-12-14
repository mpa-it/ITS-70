<?php
declare(strict_types=1);

namespace IdentitasLogo;

use Cake\Core\BasePlugin;
use Cake\Routing\RouteBuilder;

/** Plugin IdentitasLogo: halaman identitas logo (varian, unduhan, aturan pakai) + blok pemenang (flag default MATI). */
class IdentitasLogoPlugin extends BasePlugin
{
    protected ?string $name = 'IdentitasLogo';

    public function routes(RouteBuilder $routes): void
    {
        $routes->scope('/', function (RouteBuilder $b): void {
            $b->connect('/identitas-logo', ['plugin' => 'IdentitasLogo', 'controller' => 'Logo', 'action' => 'index']);
        });
        $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $b): void {
            $b->connect('/identitas-logo', ['plugin' => 'IdentitasLogo', 'controller' => 'Content', 'action' => 'edit']);
        });
    }
}
