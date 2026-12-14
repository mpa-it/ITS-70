<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Plugin Panitia. Idempoten; tidak pernah menghapus data. Gelar tidak pernah ditebak: kolom boleh kosong. */
class CreatePanitia extends BaseMigration
{
    public function up(): void
    {
        if (!$this->hasTable('committee_roles')) {
            $this->table('committee_roles')
                ->addColumn('slug', 'string', ['limit' => 40])
                ->addColumn('name', 'string', ['limit' => 80])
                ->addColumn('sort', 'integer')
                ->addIndex(['slug'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('committee_members')) {
            $this->table('committee_members')
                ->addColumn('role_id', 'integer')
                ->addColumn('name', 'string', ['limit' => 120])
                ->addColumn('title_prefix', 'string', ['limit' => 40, 'null' => true])
                ->addColumn('title_suffix', 'string', ['limit' => 80, 'null' => true])
                ->addColumn('angkatan', 'string', ['limit' => 10, 'null' => true])
                ->addColumn('sort', 'integer', ['default' => 0])
                ->addColumn('published', 'boolean', ['default' => true])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['role_id', 'sort'])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
