<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Login Google staf (users.google_sub) + undangan Civil Bukber berkode QR dan riwayat pemindaian.
 * Idempoten dan aditif; tidak menghapus data.
 */
class GoogleLoginAndInvitations extends BaseMigration
{
    public function up(): void
    {
        $users = $this->table('users');
        if (!$users->hasColumn('google_sub')) {
            $users->addColumn('google_sub', 'string', ['limit' => 64, 'null' => true])
                ->addIndex(['google_sub'], ['unique' => true, 'name' => 'ux_users_google_sub'])
                ->update();
        }
        if (!$this->hasTable('invitations')) {
            $this->table('invitations')
                ->addColumn('event_slug', 'string', ['limit' => 80, 'default' => 'bukber'])
                ->addColumn('code', 'string', ['limit' => 12]) // kode pendek untuk pencarian manual, mis. BK-7F3K9
                ->addColumn('token_hash', 'string', ['limit' => 64, 'null' => true]) // sha256 token di QR/tautan
                ->addColumn('token_enc', 'text', ['null' => true]) // token terenkripsi (untuk menampilkan ulang tautan)
                ->addColumn('kind', 'string', ['limit' => 12, 'default' => 'individu']) // individu | kelompok
                ->addColumn('name', 'string', ['limit' => 160])
                ->addColumn('angkatan', 'string', ['limit' => 40, 'null' => true])
                ->addColumn('phone', 'string', ['limit' => 32, 'null' => true])
                ->addColumn('email', 'string', ['limit' => 254, 'null' => true])
                ->addColumn('quota', 'integer', ['default' => 1])
                ->addColumn('checked_in', 'integer', ['default' => 0])
                ->addColumn('status', 'string', ['limit' => 12, 'default' => 'pending']) // pending | approved | rejected | revoked
                ->addColumn('source', 'string', ['limit' => 12, 'default' => 'admin']) // admin | import | rsvp
                ->addColumn('notes', 'string', ['limit' => 500, 'null' => true])
                ->addColumn('consent_at', 'datetime', ['null' => true])
                ->addColumn('sent_at', 'datetime', ['null' => true])
                ->addColumn('first_checkin_at', 'datetime', ['null' => true])
                ->addColumn('last_checkin_at', 'datetime', ['null' => true])
                ->addColumn('version', 'integer', ['default' => 1])
                ->addColumn('created', 'datetime')
                ->addColumn('modified', 'datetime')
                ->addColumn('deleted', 'datetime', ['null' => true])
                ->addIndex(['code'], ['unique' => true])
                ->addIndex(['token_hash'], ['unique' => true])
                ->addIndex(['event_slug', 'status'])
                ->addIndex(['name'])
                ->create();
        }
        if (!$this->hasTable('checkins')) {
            $this->table('checkins')
                ->addColumn('invitation_id', 'integer', ['null' => true])
                ->addColumn('request_id', 'string', ['limit' => 64]) // idempoten: satu pindaian = satu catatan
                ->addColumn('result', 'string', ['limit' => 16]) // ok | full | over | revoked | pending | invalid | undo
                ->addColumn('count', 'integer', ['default' => 0])
                ->addColumn('after_count', 'integer', ['null' => true])
                ->addColumn('user_id', 'integer', ['null' => true])
                ->addColumn('device', 'string', ['limit' => 40, 'null' => true])
                ->addColumn('method', 'string', ['limit' => 8, 'default' => 'qr']) // qr | manual | koreksi
                ->addColumn('created', 'datetime')
                ->addIndex(['request_id'], ['unique' => true])
                ->addIndex(['invitation_id'])
                ->addIndex(['created'])
                ->create();
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
