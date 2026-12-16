<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Agenda yang sudah lewat tetap tampil sebagai riwayat (status "Selesai", dihitung dari tanggal):
 * - Soft Launching Logo 70th (13 Des 2026) diterbitkan kembali;
 * - Sayembara Logo (1-30 Nov 2026) ditambahkan sebagai agenda informasi saja (tanpa fitur pendaftaran/unggah karya);
 * - nomor urut mengikuti situs lama: 01 Sayembara, 02 Soft Launching, 03 Bukber ... 10 Civil Reunion.
 * Idempoten, aditif, tidak menghapus data. Nomor hanya diubah bila masih memakai urutan 1-8 (edit manual admin tidak ditimpa).
 */
class RestorePastAgendas extends BaseMigration
{
    public function up(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $exists = $this->fetchRow("SELECT id FROM agendas WHERE slug = 'sayembara-logo'");
        if (!$exists) {
            $this->table('agendas')->insert([
                'slug' => 'sayembara-logo', 'seq' => 1, 'title' => 'Sayembara Logo 70th', 'short_title' => 'Sayembara Logo',
                'starts_on' => '2026-11-01', 'ends_on' => '2026-11-30', 'venue' => 'Daring, melalui kanal resmi panitia',
                'note' => 'Logo terpilih: "The Connecting Span".', 'is_peak' => 0, 'published' => 1, 'version' => 1,
                'banner_focus' => 'center', 'created' => $now, 'modified' => $now,
            ])->saveData();
        }
        $this->execute("UPDATE agendas SET published = 1 WHERE slug = 'launching' AND deleted IS NULL");
        $this->execute("UPDATE agendas SET seq = 2 WHERE slug = 'launching' AND seq = 1");
        $seq = ['bukber' => 1, 'halalbihalal' => 2, 'golf' => 3, 'civilcare' => 4, 'civilrun' => 5, 'ricec' => 6, 'talkshow' => 7, 'reunion' => 8];
        foreach ($seq as $slug => $n) {
            $this->execute(sprintf("UPDATE agendas SET seq = %d WHERE slug = '%s' AND seq = %d", $n + 2, $slug, $n));
        }
    }

    public function down(): void
    {
        // Sengaja kosong: migrasi tidak pernah menghapus data.
    }
}
