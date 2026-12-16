<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Banner per agenda + tanggal selesai (agenda lebih dari sehari).
 * Idempoten dan aditif: hanya menambah kolom yang belum ada, tidak menghapus data.
 */
class AgendaBannerAndRange extends BaseMigration
{
    public function up(): void
    {
        $t = $this->table('agendas');
        $changed = false;
        if (!$t->hasColumn('ends_on')) {
            $t->addColumn('ends_on', 'date', ['null' => true, 'after' => 'starts_on']);
            $changed = true;
        }
        if (!$t->hasColumn('banner_file')) {
            $t->addColumn('banner_file', 'string', ['limit' => 120, 'null' => true]);
            $changed = true;
        }
        if (!$t->hasColumn('banner_alt')) {
            $t->addColumn('banner_alt', 'string', ['limit' => 200, 'null' => true]);
            $changed = true;
        }
        if (!$t->hasColumn('banner_focus')) {
            $t->addColumn('banner_focus', 'string', ['limit' => 8, 'default' => 'center']);
            $changed = true;
        }
        if ($changed) {
            $t->update();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
