<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Kolom opsional "Jabatan" pada formulir minat sponsor (ada di formulir situs lama). Idempoten, aditif. */
class AddLeadJobTitle extends BaseMigration
{
    public function up(): void
    {
        $t = $this->table('sponsor_leads');
        if (!$t->hasColumn('job_title')) {
            $t->addColumn('job_title', 'string', ['limit' => 120, 'null' => true, 'after' => 'company'])->update();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
