<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Plugin Agenda. Idempoten; tidak pernah menghapus data. Tanggal agenda = tanggal kalender (tanpa zona). */
class CreateAgendas extends BaseMigration
{
    public function up(): void
    {
        if ($this->hasTable('agendas')) {
            return;
        }
        $this->table('agendas')
            ->addColumn('slug', 'string', ['limit' => 80])
            ->addColumn('seq', 'integer')
            ->addColumn('title', 'string', ['limit' => 160])
            ->addColumn('short_title', 'string', ['limit' => 80])
            ->addColumn('starts_on', 'date')
            ->addColumn('venue', 'string', ['limit' => 160])
            ->addColumn('note', 'string', ['limit' => 255, 'null' => true])
            ->addColumn('body', 'text', ['null' => true])
            ->addColumn('is_peak', 'boolean', ['default' => false])
            ->addColumn('published', 'boolean', ['default' => true])
            ->addColumn('version', 'integer', ['default' => 1])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addColumn('deleted', 'datetime', ['null' => true])
            ->addIndex(['slug'], ['unique' => true])
            ->addIndex(['seq'])
            ->create();
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
