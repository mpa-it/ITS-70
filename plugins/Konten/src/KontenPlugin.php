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
            $b->connect('/konten/ekspor', $i + ['action' => 'export']);
            $b->connect('/konten/backup', $i + ['action' => 'backups']);
            $b->connect('/konten/backup/buat', $i + ['action' => 'backupCreate']);
            $b->connect('/konten/backup/unduh', $i + ['action' => 'backupDownload']);
            $b->connect('/konten/backup/pulihkan', $i + ['action' => 'backupRestore']);
            $b->connect('/konten/backup/pulihkan/simpan', $i + ['action' => 'backupRestoreApply']);
            $b->connect('/konten/impor', $i + ['action' => 'import']);
            $b->connect('/konten/impor/simpan', $i + ['action' => 'importApply']);
            $b->connect('/konten/sinkron', $i + ['action' => 'sync']);
            $b->connect('/konten/sinkron/simpan', $i + ['action' => 'syncApply']);
            $b->connect('/konten/master', $i + ['action' => 'master']);
            $b->connect('/konten/templat', $i + ['action' => 'template']);
            $b->connect('/konten/arsip', $i + ['action' => 'archived']);
            $b->connect('/konten/arsip/massal', $i + ['action' => 'archiveBulk']);
            $b->connect('/konten/{id}/arsip', $i + ['action' => 'archive'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/konten/{id}/pulihkan', $i + ['action' => 'restore'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/konten/{id}/status', $i + ['action' => 'status'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/konten/{id}/ubah', $i + ['action' => 'edit'], ['id' => '\d+', 'pass' => ['id']]);
            $b->connect('/konten/{id}/hapus', $i + ['action' => 'delete'], ['id' => '\d+', 'pass' => ['id']]);
        });
    }
}
