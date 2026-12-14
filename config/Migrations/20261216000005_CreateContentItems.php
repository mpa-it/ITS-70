<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Plugin Konten (kalender konten Medkom). Idempoten; tidak pernah menghapus data. */
class CreateContentItems extends BaseMigration
{
    public function up(): void
    {
        if ($this->hasTable('content_items')) {
            return;
        }
        $this->table('content_items')
            ->addColumn('title', 'string', ['limit' => 160])
            ->addColumn('platform', 'string', ['limit' => 20])
            ->addColumn('scheduled_on', 'date')
            ->addColumn('status', 'string', ['limit' => 12, 'default' => 'idea'])
            ->addColumn('agenda_slug', 'string', ['limit' => 80, 'null' => true])
            ->addColumn('caption', 'text', ['null' => true])
            ->addColumn('notes', 'text', ['null' => true])
            ->addColumn('version', 'integer', ['default' => 1])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addColumn('deleted', 'datetime', ['null' => true])
            ->addIndex(['scheduled_on'])
            ->addIndex(['status'])
            ->create();
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
