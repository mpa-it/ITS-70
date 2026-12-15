<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Fase D: catatan internal calon sponsor, etalase sponsor + statistik agregat harian (tanpa data pribadi),
 * kode cadangan 2FA (hanya hash). Idempoten, aditif, tidak menghapus data.
 */
class AdminSuite extends BaseMigration
{
    public function up(): void
    {
        $leads = $this->table('sponsor_leads');
        if (!$leads->hasColumn('admin_notes')) {
            $leads->addColumn('admin_notes', 'text', ['null' => true])->update();
        }
        if (!$this->hasTable('sponsors')) {
            $this->table('sponsors')
                ->addColumn('name', 'string', ['limit' => 160])
                ->addColumn('website', 'string', ['limit' => 300, 'null' => true])
                ->addColumn('package_slug', 'string', ['limit' => 40])
                ->addColumn('agenda_slugs', 'string', ['limit' => 300, 'null' => true]) // ",golf,civilrun,"
                ->addColumn('logo_file', 'string', ['limit' => 120, 'null' => true])
                ->addColumn('lead_id', 'integer', ['null' => true])
                ->addColumn('published', 'boolean', ['default' => false])
                ->addColumn('sort', 'integer', ['default' => 0])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['published', 'package_slug'])
                ->create();
        }
        if (!$this->hasTable('sponsor_stats')) {
            $this->table('sponsor_stats')
                ->addColumn('sponsor_id', 'integer')
                ->addColumn('day', 'date')
                ->addColumn('impressions', 'integer', ['default' => 0])
                ->addColumn('clicks', 'integer', ['default' => 0])
                ->addIndex(['sponsor_id', 'day'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('user_backup_codes')) {
            $this->table('user_backup_codes')
                ->addColumn('user_id', 'integer')
                ->addColumn('code_hash', 'string', ['limit' => 64])
                ->addColumn('used_at', 'datetime', ['null' => true])
                ->addColumn('created', 'datetime')
                ->addIndex(['user_id'])
                ->addIndex(['code_hash'], ['unique' => true])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
