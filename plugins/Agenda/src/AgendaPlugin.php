<?php
declare(strict_types=1);

namespace Agenda;

use Cake\Core\BasePlugin;
use Cake\Routing\RouteBuilder;

/** Plugin Agenda: delapan agenda, linimasa, halaman /agenda/{slug}, berkas kalender .ics, admin agenda. */
class AgendaPlugin extends BasePlugin
{
    protected ?string $name = 'Agenda';

    public function routes(RouteBuilder $routes): void
    {
        $routes->scope('/', function (RouteBuilder $b): void {
            // Agenda yang sudah selesai dan ditarik dari situs: alihkan permanen (bukan 404) agar tautan lama tidak mati.
            $b->redirect('/agenda/launching', '/', ['status' => 301]);
            $b->connect('/agenda', ['plugin' => 'Agenda', 'controller' => 'Agendas', 'action' => 'index']);
            $b->connect('/agenda/{slug}', ['plugin' => 'Agenda', 'controller' => 'Agendas', 'action' => 'view'], ['slug' => '[a-z0-9-]+', 'pass' => ['slug']]);
            $b->connect('/agenda/{slug}/kalender.ics', ['plugin' => 'Agenda', 'controller' => 'Agendas', 'action' => 'ics'], ['slug' => '[a-z0-9-]+', 'pass' => ['slug']]);
        });
        $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $b): void {
            $b->connect('/agenda', ['plugin' => 'Agenda', 'controller' => 'Agendas', 'action' => 'index']);
            $b->connect('/agenda/{id}/ubah', ['plugin' => 'Agenda', 'controller' => 'Agendas', 'action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/agenda/{id}/hapus', ['plugin' => 'Agenda', 'controller' => 'Agendas', 'action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
        });
    }
}
