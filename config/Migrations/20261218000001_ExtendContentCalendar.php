<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Kalender Konten v2: kolom sesuai ekspor kalender lama (topik, pilar, sub-pilar, multi-kanal, detail format,
 * multi-PIC, CTA, catatan revisi, tautan) + tabel pilar dan PIC yang dikelola admin. Idempoten, aditif.
 */
class ExtendContentCalendar extends BaseMigration
{
    public function up(): void
    {
        if (!$this->hasTable('content_pillars')) {
            $this->table('content_pillars')
                ->addColumn('name', 'string', ['limit' => 60])
                ->addColumn('sort', 'integer', ['default' => 0])
                ->addColumn('active', 'boolean', ['default' => true])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addIndex(['name'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('content_pics')) {
            $this->table('content_pics')
                ->addColumn('name', 'string', ['limit' => 80])
                ->addColumn('sort', 'integer', ['default' => 0])
                ->addColumn('active', 'boolean', ['default' => true])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addIndex(['name'], ['unique' => true])
                ->create();
        }
        $t = $this->table('content_items');
        $cols = [
            'topic' => ['string', ['limit' => 200, 'null' => true]],
            'pillar_id' => ['integer', ['null' => true]],
            'sub_pillar' => ['string', ['limit' => 60, 'null' => true]],
            'channels' => ['string', ['limit' => 200, 'null' => true]], // ",FEED,STORY,"
            'format_detail' => ['string', ['limit' => 200, 'null' => true]],
            'pic_ids' => ['string', ['limit' => 200, 'null' => true]], // ",1,3,"
            'cta' => ['string', ['limit' => 255, 'null' => true]],
            'revision_notes' => ['text', ['null' => true]],
            'link_draft' => ['string', ['limit' => 500, 'null' => true]],
            'link_ref' => ['string', ['limit' => 500, 'null' => true]],
            'link_published' => ['string', ['limit' => 500, 'null' => true]],
            'import_key' => ['string', ['limit' => 40, 'null' => true]],
        ];
        $changed = false;
        foreach ($cols as $name => [$type, $opt]) {
            if (!$t->hasColumn($name)) {
                $t->addColumn($name, $type, $opt);
                $changed = true;
            }
        }
        if ($changed) {
            $t->update();
        }
        $t = $this->table('content_items');
        if (!$t->hasIndexByName('ux_content_import_key')) {
            $t->addIndex(['import_key'], ['unique' => true, 'name' => 'ux_content_import_key'])->update();
        }
        if (!$t->hasIndexByName('ix_content_date')) {
            $t->addIndex(['scheduled_on'], ['name' => 'ix_content_date'])->update();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
