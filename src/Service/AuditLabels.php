<?php
declare(strict_types=1);

namespace App\Service;

/** Label manusiawi untuk kode aksi log audit (dipakai Dashboard dan Audit Log). */
final class AuditLabels
{
    public const LABELS = [
        'login.success' => 'Masuk ke panel', 'login.failed' => 'Percobaan masuk gagal',
        'login.blocked' => 'Masuk diblokir sementara (terlalu banyak percobaan)',
        'login.google_failed' => 'Masuk Google gagal (validasi)', 'login.google_denied' => 'Masuk Google ditolak (bukan staf aktif)',
        'login.google_unlinked' => 'Memutus akun Google',
        'bukber.created' => 'Menambah undangan Bukber', 'bukber.updated' => 'Mengubah undangan Bukber', 'bukber.approved' => 'Menyetujui undangan Bukber',
        'bukber.rejected' => 'Menolak pendaftaran Bukber', 'bukber.revoked' => 'Mencabut undangan Bukber', 'bukber.token' => 'Mengganti kode QR undangan',
        'bukber.emailed' => 'Mengantrekan email undangan', 'bukber.adjusted' => 'Mengoreksi jumlah hadir', 'bukber.deleted' => 'Menghapus undangan Bukber',
        'bukber.imported' => 'Mengimpor daftar undangan', 'bukber.exported' => 'Mengekspor daftar undangan', 'bukber.rsvp' => 'Pendaftaran Bukber dari situs',
        'logout' => 'Keluar dari panel', '2fa.enrolled' => 'Mengaktifkan verifikasi dua langkah', '2fa.verified' => 'Verifikasi dua langkah berhasil',
        '2fa.failed' => 'Kode verifikasi dua langkah salah',
        'agenda.updated' => 'Mengubah agenda', 'agenda.deleted' => 'Menyembunyikan agenda',
        'konten.created' => 'Menambah konten', 'konten.updated' => 'Mengubah konten', 'konten.status' => 'Mengubah status konten',
        'konten.deleted' => 'Menyembunyikan konten', 'konten.imported' => 'Mengimpor kalender konten',
        'konten.synced' => 'Menyinkronkan kalender konten dengan berkas',
        'konten.archived' => 'Mengarsipkan konten', 'konten.archived_bulk' => 'Mengarsipkan kalender konten sampai tanggal tertentu',
        'konten.unarchived' => 'Mengembalikan konten dari arsip', 'konten.restored' => 'Memulihkan konten yang dihapus',
        'konten.exported' => 'Mengekspor kalender konten', 'konten.backup_created' => 'Membuat backup kalender konten',
        'konten.backup_downloaded' => 'Mengunduh backup kalender konten', 'konten.backup_restored' => 'Memulihkan kalender konten dari backup',
        'konten.master' => 'Mengubah pilar/PIC', 'logo.content' => 'Mengubah konten identitas logo',
        'panitia.created' => 'Menambah anggota panitia', 'panitia.updated' => 'Mengubah anggota panitia', 'panitia.deleted' => 'Menyembunyikan anggota panitia',
        'proposal.uploaded' => 'Mengunggah proposal', 'proposal.downloaded' => 'Proposal diunduh',
        'sponsor.viewed' => 'Membuka data calon sponsor', 'sponsor.status' => 'Mengubah status calon sponsor',
        'sponsor.rejected' => 'Formulir sponsor ditolak (anti-spam)',
        'flag.changed' => 'Mengubah pengaturan fitur', 'setting.changed' => 'Mengubah data rekening/pengaturan',
        'user.activated' => 'Mengaktifkan kembali akun staf', 'user.2fa_reset' => 'Mereset 2FA akun staf',
        '2fa.backup_used' => 'Masuk dengan kode cadangan', '2fa.codes_regenerated' => 'Membuat kode cadangan baru',
        'sponsor.exported' => 'Mengekspor data calon sponsor', 'etalase.created' => 'Menambah sponsor ke etalase',
        'etalase.updated' => 'Mengubah sponsor di etalase', 'etalase.deleted' => 'Menyembunyikan sponsor dari etalase',
        'etalase.purged' => 'Menghapus permanen sponsor dari etalase', 'etalase.toggled' => 'Menayangkan/menyembunyikan sponsor',
        'email.test' => 'Mengirim email uji', 'email.campaign' => 'Mengirim email ke calon sponsor', 'user.created' => 'Menambah akun staf',
        'user.updated' => 'Mengubah akun staf', 'user.deactivated' => 'Menonaktifkan akun staf',
    ];

    public static function label(string $action): string
    {
        return self::LABELS[$action] ?? $action;
    }
}
