<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Layanan inti: kotak keluar e-mail (dedupe_key unik) dan pencatat pembatasan laju. Idempoten. */
class CreateOutboxAndRateHits extends BaseMigration
{
    public function up(): void
    {
        if (!$this->hasTable('email_outbox')) {
            $this->table('email_outbox')
                ->addColumn('dedupe_key', 'string', ['limit' => 120])
                ->addColumn('kind', 'string', ['limit' => 40])
                ->addColumn('to_email', 'string', ['limit' => 190])
                ->addColumn('subject', 'string', ['limit' => 255])
                ->addColumn('body_text', 'text')
                ->addColumn('status', 'string', ['limit' => 12, 'default' => 'PENDING'])
                ->addColumn('attempts', 'integer', ['default' => 0])
                ->addColumn('next_attempt_at', 'datetime', ['null' => true])
                ->addColumn('last_error', 'string', ['limit' => 255, 'null' => true])
                ->addColumn('sent_at', 'datetime', ['null' => true])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addIndex(['dedupe_key'], ['unique' => true])
                ->addIndex(['status', 'next_attempt_at'])
                ->create();
        }
        if (!$this->hasTable('rate_hits')) {
            $this->table('rate_hits')
                ->addColumn('bucket', 'string', ['limit' => 40])
                ->addColumn('key_hash', 'string', ['limit' => 64])
                ->addColumn('created', 'datetime')
                ->addIndex(['bucket', 'key_hash', 'created'])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
