# RUNBOOK (ringkas; dilengkapi di Gerbang 6)

- **Cek kesehatan:** `GET /health` (200 `{"status":"ok"}`; 503 bila DB tidak terjangkau). Tanpa data sensitif.
- **Deploy (idempoten):** tarik kode, `composer install --no-dev --optimize-autoloader`, `bin/cake migrations migrate` (aman diulang), `bin/cake cache clear_all`.
- **Super Admin pertama:** `bin/cake create_super_admin email "Nama"` (kata sandi lewat prompt). Aman diulang: akun yang ada tidak diubah.
- **Akun terkunci 2FA (kehilangan perangkat):** hapus `totp_*` pengguna itu lewat SQL oleh pemilik server dan catat di log insiden; pendaftaran ulang dipaksa saat login berikutnya. Prosedur resmi dibakukan di Gerbang 6.
- **Integritas audit:** halaman `/admin/audit` menampilkan status rantai hash; jika putus, anggap ada perubahan langsung di DB dan selidiki.
- **Backup:** dump DB harian di luar webroot (jadwal & retensi: Gerbang 6). Migrasi tidak pernah menghapus data.
- **Jangan:** menjalankan seeder sayembara/seed lama di produksi, memanggil cron produksi situs lama, mengirim e-mail massal otomatis.
