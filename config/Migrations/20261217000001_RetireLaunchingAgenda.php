<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Soft Launching Logo 70th (13 Des 2026) sudah selesai: tidak ditampilkan lagi di situs.
 * Idempoten dan tidak menghapus data: baris hanya di-unpublish (bisa diaktifkan lagi dari admin),
 * urutan agenda dirapikan menjadi 1-8, dan teks sponsor "9 agenda" menjadi "8 agenda"
 * hanya bila belum diubah manual oleh admin.
 */
class RetireLaunchingAgenda extends BaseMigration
{
    public function up(): void
    {
        $this->execute("UPDATE agendas SET published = 0 WHERE slug = 'launching'");
        $seq = ['bukber' => 1, 'halalbihalal' => 2, 'golf' => 3, 'civilcare' => 4, 'civilrun' => 5, 'ricec' => 6, 'talkshow' => 7, 'reunion' => 8];
        foreach ($seq as $slug => $n) {
            // hanya bila masih memakai urutan lama (n + 1), sehingga edit manual admin tidak ditimpa
            $this->execute(sprintf("UPDATE agendas SET seq = %d WHERE slug = '%s' AND seq = %d", $n, $slug, $n + 1));
        }
        $this->execute("UPDATE sponsor_benefit_rows SET label = 'Logo di halaman seluruh 8 agenda' WHERE code = "
            . "'logo_all_agenda' AND label = 'Logo di halaman seluruh 9 agenda'");
    }

    public function down(): void
    {
        // Sengaja kosong: tidak ada data yang dihapus; aktifkan kembali dari admin bila perlu.
    }
}
