<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Fondasi Gerbang 3. Idempoten: tabel dibuat hanya bila belum ada; tidak pernah menghapus data.
 * Semua waktu disimpan UTC.
 */
class CreateFoundation extends BaseMigration
{
    public function up(): void
    {
        if (!$this->hasTable('users')) {
            $this->table('users')
                ->addColumn('email', 'string', ['limit' => 190])
                ->addColumn('name', 'string', ['limit' => 120])
                ->addColumn('password_hash', 'string', ['limit' => 255])
                ->addColumn('role', 'string', ['limit' => 30])
                ->addColumn('totp_secret_enc', 'text', ['null' => true])
                ->addColumn('totp_confirmed_at', 'datetime', ['null' => true])
                ->addColumn('totp_last_step', 'biginteger', ['null' => true])
                ->addColumn('is_active', 'boolean', ['default' => true])
                ->addColumn('last_login_at', 'datetime', ['null' => true])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['email'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('login_attempts')) {
            $this->table('login_attempts')
                ->addColumn('identifier_hash', 'string', ['limit' => 64])
                ->addColumn('ip_hash', 'string', ['limit' => 64])
                ->addColumn('succeeded', 'boolean', ['default' => false])
                ->addColumn('created', 'datetime')
                ->addIndex(['identifier_hash', 'created'])
                ->addIndex(['ip_hash', 'created'])
                ->create();
        }
        if (!$this->hasTable('settings')) {
            $this->table('settings')
                ->addColumn('name', 'string', ['limit' => 100])
                ->addColumn('value', 'text', ['null' => true])
                ->addColumn('modified', 'datetime')
                ->addColumn('modified_by', 'integer', ['null' => true])
                ->addIndex(['name'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('audit_logs')) {
            $this->table('audit_logs')
                ->addColumn('user_id', 'integer', ['null' => true])
                ->addColumn('action', 'string', ['limit' => 80])
                ->addColumn('entity', 'string', ['limit' => 80, 'null' => true])
                ->addColumn('entity_id', 'string', ['limit' => 64, 'null' => true])
                ->addColumn('context', 'text', ['null' => true])
                ->addColumn('ip_hash', 'string', ['limit' => 64, 'null' => true])
                ->addColumn('prev_hash', 'string', ['limit' => 64])
                ->addColumn('row_hash', 'string', ['limit' => 64])
                ->addColumn('created', 'datetime')
                ->addIndex(['created'])
                ->addIndex(['action'])
                ->create();
        }
        if (!$this->hasTable('job_locks')) {
            $this->table('job_locks')
                ->addColumn('name', 'string', ['limit' => 80])
                ->addColumn('owner', 'string', ['limit' => 64])
                ->addColumn('locked_until', 'datetime')
                ->addIndex(['name'], ['unique' => true])
                ->create();
        }
        if (!$this->hasTable('idempotency_keys')) {
            $this->table('idempotency_keys')
                ->addColumn('scope', 'string', ['limit' => 60])
                ->addColumn('token', 'string', ['limit' => 64])
                ->addColumn('created', 'datetime')
                ->addColumn('expires', 'datetime')
                ->addIndex(['scope', 'token'], ['unique' => true])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja tidak menghapus tabel/data. Pemulihan lewat backup (lihat RUNBOOK).
    }
}
