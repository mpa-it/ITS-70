<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Kalender Konten: kolom arsip pada konten dan tautan PIC -> akun Medkom ITS.
 * Idempoten; tidak pernah menghapus data.
 */
class KontenArchiveAndMedkomIts extends BaseMigration
{
    public function up(): void
    {
        $items = $this->table('content_items');
        if (!$items->hasColumn('archived')) {
            $items->addColumn('archived', 'datetime', ['null' => true, 'default' => null])->update();
        }
        $items = $this->table('content_items');
        if (!$items->hasIndexByName('ix_content_items_archived')) {
            $items->addIndex(['archived'], ['name' => 'ix_content_items_archived'])->update();
        }
        $pics = $this->table('content_pics');
        if (!$pics->hasColumn('user_id')) {
            $pics->addColumn('user_id', 'integer', ['null' => true, 'default' => null])->update();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
