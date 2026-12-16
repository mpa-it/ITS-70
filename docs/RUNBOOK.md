# RUNBOOK (deploy: lihat docs/gate-6-deploy.md)

- **Cek kesehatan:** `GET /health` (200 `{"status":"ok"}`; 503 bila DB tidak terjangkau). Tanpa data sensitif.
- **Deploy (idempoten):** tarik kode, `composer install --no-dev --optimize-autoloader`, `bin/cake migrations migrate` (aman diulang), `bin/cake cache clear_all`.
- **Super Admin pertama:** `bin/cake create_super_admin email "Nama"` (kata sandi lewat prompt). Aman diulang: akun yang ada tidak diubah.
- **Akun terkunci 2FA (kehilangan perangkat):** hapus `totp_*` pengguna itu lewat SQL oleh pemilik server dan catat di log insiden; pendaftaran ulang dipaksa saat login berikutnya. Prosedur resmi dibakukan di Gerbang 6.
- **Integritas audit:** halaman `/admin/audit` menampilkan status rantai hash; jika putus, anggap ada perubahan langsung di DB dan selidiki.
- **Backup:** dump DB harian di luar webroot (jadwal & retensi: Gerbang 6). Migrasi tidak pernah menghapus data.
- **Jangan:** menjalankan seeder sayembara/seed lama di produksi, memanggil cron produksi situs lama, mengirim e-mail massal otomatis.
- **Seeder (aman diulang, tidak menghapus):** `bin/cake agenda_seed`, `sponsor_seed`, `panitia_seed`.
- **Outbox e-mail:** `bin/cake outbox_send` dari cron (kunci `JobLock` mencegah tumpang tindih). Tanpa `EMAIL_TRANSPORT_DEFAULT_URL` + `EMAIL_FROM`, pesan hanya berstatus LOGGED (tidak terkirim). Tidak ada kirim massal otomatis.
- **Proposal PDF:** unggah lewat `/admin/proposal` (Super Admin). Disimpan di `storage/private/proposal/` (di luar webroot; ikut dicadangkan, jangan dikomit). Tautan bertanda tangan berlaku 30 hari; mengganti `SECURITY_SALT` mematikan semua tautan lama.
- **Bendera fitur** (`/admin/pengaturan`): `feature.logo_winner` (default MATI), `feature.logo_rules` (MATI sampai pedoman resmi), `feature.verifikasi` (MATI, belum dibangun), `feature.chatbot` (MATI, fase 2).
- **Cache aset:** berkas statis tidak berversi di-cache 1 jam (`must-revalidate`); video/font 1 hari. Jangan kembalikan `immutable` tanpa penamaan berversi.
- **Uji E2E:** `BASE=https://... node e2e/run.js` (butuh `playwright`; opsional `AXE=path/axe.min.js`). Tidak mengirim e-mail nyata.

Pegangan operasional terbaru (Fase F, Des 2026): **docs/SERAH-TERIMA.md** — pembaruan dengan `unzip -o`, cron `outbox_send`,
cadangan, SOP check-in Civil Bukber, runbook pindah ke www.tekniksipilits70th.com, dan daftar hal terbuka.
