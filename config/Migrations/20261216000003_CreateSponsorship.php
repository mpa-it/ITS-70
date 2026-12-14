<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/** Plugin Sponsorship. Idempoten; tidak pernah menghapus data. IP hanya disimpan ter-HMAC. */
class CreateSponsorship extends BaseMigration
{
    public function up(): void
    {
        if (!$this->hasTable('sponsor_packages')) {
            $this->table('sponsor_packages')
                ->addColumn('slug', 'string', ['limit' => 40])
                ->addColumn('name', 'string', ['limit' => 60])
                ->addColumn('price_idr', 'biginteger')
                ->addColumn('sort', 'integer')
                ->addColumn('published', 'boolean', ['default' => true])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addIndex(['slug'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('sponsor_benefit_rows')) {
            $this->table('sponsor_benefit_rows')
                ->addColumn('code', 'string', ['limit' => 40])
                ->addColumn('grp', 'string', ['limit' => 40])
                ->addColumn('label', 'string', ['limit' => 160])
                ->addColumn('cells', 'text') // JSON: {"diamond":"XL", ...}
                ->addColumn('sort', 'integer')
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addIndex(['code'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('sponsor_leads')) {
            $this->table('sponsor_leads')
                ->addColumn('idem_token', 'string', ['limit' => 64])
                ->addColumn('name', 'string', ['limit' => 120])
                ->addColumn('company', 'string', ['limit' => 160])
                ->addColumn('email', 'string', ['limit' => 190])
                ->addColumn('phone', 'string', ['limit' => 40, 'null' => true])
                ->addColumn('package_pref', 'string', ['limit' => 40, 'null' => true])
                ->addColumn('message', 'text', ['null' => true])
                ->addColumn('want_proposal', 'boolean', ['default' => false])
                ->addColumn('consent_at', 'datetime')
                ->addColumn('consent_text_ver', 'string', ['limit' => 20])
                ->addColumn('ip_hash', 'string', ['limit' => 64])
                ->addColumn('status', 'string', ['limit' => 12, 'default' => 'new'])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['idem_token'], ['unique' => true])
                ->addIndex(['status', 'created'])
                ->addIndex(['email'])
                ->create();
        }
        if (!$this->hasTable('proposal_downloads')) {
            $this->table('proposal_downloads')
                ->addColumn('lead_id', 'integer', ['null' => true])
                ->addColumn('via', 'string', ['limit' => 12]) // link | admin
                ->addColumn('day', 'date')
                ->addColumn('ip_hash', 'string', ['limit' => 64])
                ->addColumn('created', 'datetime')
                // unduhan via tautan dihitung satu per (lead, hari): refresh tidak menggandakan
                ->addIndex(['lead_id', 'via', 'day', 'ip_hash'], ['unique' => true])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
