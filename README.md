# Goes to 70th Teknik Sipil ITS: situs resmi

Situs resmi peringatan 70 tahun Teknik Sipil ITS (1957 - 2027). Dibangun ulang di **CakePHP 5 + MySQL/MariaDB**, PHP 8.2+,
untuk hosting bersama Hostinger. Tidak ada Node/Prisma/Supabase di produksi.

> **Status:** Gerbang 1 (audit), 2 (desain), 3 (fondasi) selesai; Gerbang 4 (fitur per plugin) berikutnya. Lihat `docs/`.

## Menjalankan lokal
```bash
composer install
cp config/app_local.example.php config/app_local.php   # isi salt acak & DB; berkas ini TIDAK dikomit
bin/cake migrations migrate
bin/cake create_super_admin email@contoh.id "Nama Lengkap"   # kata sandi diminta lewat prompt
php -S 127.0.0.1:8080 -t webroot
```
Ekstensi PHP: intl, mbstring, pdo_mysql, simplexml, sodium. Variabel lingkungan lihat `.env.example`.

## Pemeriksaan mutu
```bash
vendor/bin/phpcs                 # gaya kode
vendor/bin/phpunit               # tes (SQLite default; DATABASE_TEST_URL untuk MariaDB)
php phpstan.phar analyse         # PHPStan level 8 (phar diunduh seperti di .github/workflows/ci.yml)
composer audit --locked
```
Dokumen: `docs/ARCHITECTURE.md`, `SECURITY.md`, `CONTRIBUTING.md`, `docs/RUNBOOK.md`, laporan gerbang `docs/gate-*.md`.
Rancangan visual statis: `design/mockups/` (lihat `design/screens/`).
