<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Berita & Galeri. Idempoten, aditif, hapus-lunak (kolom deleted). */
class NewsAndGallery extends BaseMigration
{
    public function up(): void
    {
        if (!$this->hasTable('news_posts')) {
            $this->table('news_posts')
                ->addColumn('slug', 'string', ['limit' => 120])
                ->addColumn('title', 'string', ['limit' => 180])
                ->addColumn('excerpt', 'string', ['limit' => 300, 'null' => true])
                ->addColumn('body', 'text', ['null' => true])
                ->addColumn('cover_file', 'string', ['limit' => 120, 'null' => true])
                ->addColumn('cover_alt', 'string', ['limit' => 200, 'null' => true])
                ->addColumn('agenda_slug', 'string', ['limit' => 80, 'null' => true])
                ->addColumn('status', 'string', ['limit' => 12, 'default' => 'draft']) // draft | review | published
                ->addColumn('published_at', 'datetime', ['null' => true])
                ->addColumn('author_id', 'integer', ['null' => true])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['slug'], ['unique' => true])
                ->addIndex(['status', 'published_at'])
                ->create();
        }
        if (!$this->hasTable('gallery_albums')) {
            $this->table('gallery_albums')
                ->addColumn('slug', 'string', ['limit' => 120])
                ->addColumn('title', 'string', ['limit' => 180])
                ->addColumn('description', 'text', ['null' => true])
                ->addColumn('event_date', 'date', ['null' => true])
                ->addColumn('agenda_slug', 'string', ['limit' => 80, 'null' => true])
                ->addColumn('cover_photo_id', 'integer', ['null' => true])
                ->addColumn('published', 'boolean', ['default' => false])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['slug'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('gallery_photos')) {
            $this->table('gallery_photos')
                ->addColumn('album_id', 'integer')
                ->addColumn('file', 'string', ['limit' => 120])
                ->addColumn('thumb_file', 'string', ['limit' => 120])
                ->addColumn('width', 'integer', ['default' => 0])
                ->addColumn('height', 'integer', ['default' => 0])
                ->addColumn('caption', 'string', ['limit' => 300, 'null' => true])
                ->addColumn('sort', 'integer', ['default' => 0])
                ->addColumn('created', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['album_id', 'sort'])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
