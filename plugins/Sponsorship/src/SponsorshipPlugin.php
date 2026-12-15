<?php
declare(strict_types=1);

namespace Sponsorship;

use Cake\Core\BasePlugin;
use Cake\Routing\RouteBuilder;

/** Plugin Sponsorship: paket, tabel benefit, formulir minat, tautan proposal bertanda tangan, admin leads. */
class SponsorshipPlugin extends BasePlugin
{
    protected ?string $name = 'Sponsorship';

    public function routes(RouteBuilder $routes): void
    {
        $routes->scope('/', function (RouteBuilder $b): void {
            $d = ['plugin' => 'Sponsorship', 'controller' => 'Sponsorship'];
            $b->connect('/sponsorship', $d + ['action' => 'index']);
            $b->connect('/sponsorship/terima-kasih', $d + ['action' => 'thanks']);
            $b->connect('/mitra/{id}', ['plugin' => 'Sponsorship', 'controller' => 'Mitra', 'action' => 'go'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/sponsorship/proposal/{token}', $d + ['action' => 'proposal'], ['token' => '[A-Za-z0-9._-]+', 'pass' => ['token']]);
        });
        $routes->prefix('Admin', ['path' => '/admin'], function (RouteBuilder $b): void {
            $l = ['plugin' => 'Sponsorship', 'controller' => 'Leads'];
            $b->connect('/sponsor', $l + ['action' => 'index']);
            $b->connect('/sponsor/ekspor', $l + ['action' => 'export']);
            $b->connect('/sponsor/{id}', $l + ['action' => 'view'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/sponsor/{id}/status', $l + ['action' => 'status'], ['id' => '\d+', 'pass' => ['id']]);
            $e = ['plugin' => 'Sponsorship', 'controller' => 'Sponsors'];
            $b->connect('/etalase', $e + ['action' => 'index']);
            $b->connect('/etalase/baru', $e + ['action' => 'add']);
            $b->connect('/etalase/{id}/ubah', $e + ['action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/etalase/{id}/hapus', $e + ['action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/etalase/{id}/tayang', $e + ['action' => 'toggle'], ['id' => '\d+', 'pass' => ['id']]);
            $p = ['plugin' => 'Sponsorship', 'controller' => 'Proposal'];
            $b->connect('/proposal', $p + ['action' => 'index']);
            $b->connect('/proposal/unggah', $p + ['action' => 'upload']);
            $b->connect('/proposal/unduh', $p + ['action' => 'download']);
            $b->connect('/outbox', ['plugin' => 'Sponsorship', 'controller' => 'Outbox', 'action' => 'index']);
            $b->connect('/outbox/kirim', ['plugin' => 'Sponsorship', 'controller' => 'Outbox', 'action' => 'compose']);
        });
    }
}
