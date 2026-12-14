# Gerbang 6: Deploy ke subdomain staging Hostinger

Status: paket staging siap dan teruji lokal (simulasi ekstrak + MySQL/MariaDB + host stagits). Panduan langkah demi langkah: `docs/PANDUAN-HOSTINGER-STAGING.md`. Eksekusi di server dilakukan panitia.

## 1. Yang dibutuhkan dari panitia (jangan kirim lewat chat publik/repo)
| # | Kebutuhan | Catatan |
|---|---|---|
| 1 | Subdomain staging (mis. `staging.…`) dan cara akses: hPanel/SSH/FTP | Tentukan siapa yang mengunggah |
| 2 | Versi PHP di hPanel | Wajib ≥ 8.2; ekstensi: intl, mbstring, pdo_mysql, sodium, openssl, zip |
| 3 | MySQL: nama DB, user, kata sandi | Dimasukkan sendiri ke `config/app_local.php` di server |
| 4 | SMTP (host, port, user, sandi) dan `EMAIL_FROM` | Tanpa ini email tertahan di outbox (aman, tidak terkirim massal) |
| 5 | `SECURITY_SALT` baru (64 karakter acak) | Buat di server; jangan pakai nilai dari lingkungan dev |
| 6 | PDF proposal sponsorship | Diunggah Super Admin lewat admin (disimpan di luar webroot) |
| 7 | Kunci publik Ed25519 + contoh token `S70.1…` | Untuk `/verifikasi`; sampai ada, flag `feature.verifikasi` tetap OFF |

## 2. Membangun paket (di mesin pengembang)
```bash
bin/build-release.sh release.zip
```
Skrip hanya mengemas berkas terlacak git, `composer install --no-dev --no-scripts`, membuang tes vendor, dan **gagal** bila menemukan `app_local.php`, `.env`, `*.sqlite`, atau `*.pem/*.key` di luar `vendor/`. Hasil uji: 9,4 MB, 2.080 berkas, migrasi berjalan, `/` dan `/health` 200 dari hasil ekstrak.

## 3. Tata letak di Hostinger
Hanya `webroot/` yang boleh publik.
1. Ekstrak paket ke folder **di luar** docroot, mis. `~/its70/`.
2. Arahkan docroot subdomain ke `~/its70/webroot` (hPanel: Domains → Subdomain → document root). Bila tidak bisa diubah, salin isi `webroot/` ke docroot dan ubah `dirname(__DIR__)` di `index.php` menuju `~/its70`. Jangan pernah menaruh `config/`, `src/`, `vendor/`, `storage/` di docroot.
3. Buat `config/app_local.php` **di server** dari `config/app_local.example.php` (DB, salt, SMTP). Jangan dikomit.
4. `chmod` tulis untuk `logs/`, `tmp/`, `storage/`.
5. Jalankan: `php bin/cake.php migrations migrate` (aman diulang), lalu seeder agenda/panitia (idempoten, tidak menghapus data), lalu `php bin/cake.php cache clear_all`.
6. Cron (hPanel): pemroses outbox dan pembersihan retensi, dengan kunci agar tidak tumpang tindih. Jangan memanggil endpoint cron situs lama.
7. Pastikan `DEBUG=false` dan `APP_FULL_BASE_URL` = URL staging (https).

## 4. Uji asap setelah deploy
`/health` 200; `/`, `/agenda/civilrun`, `/sponsorship`, `/panitia`, `/identitas-logo`, `/privasi` 200; `/logo` → 301 `/identitas-logo`; `/masuk` → 301 `/`; `/admin` → login; `/.env`, `/config/app.php`, `/vendor/autoload.php` tidak terbuka; header keamanan dan CSP ada; kirim satu formulir sponsor uji (hapus setelahnya); login admin + 2FA. Skrip: `BASE=https://<staging> node e2e/run.js`.

## 5. Cutover domain utama (SETELAH staging disetujui, keputusan terpisah)
Tidak dilakukan otomatis. Sebelumnya: konfirmasi sertifikat belum-terbit di sistem lama, cadangkan sistem lama, turunkan TTL DNS, siapkan rollback (arahkan kembali DNS ke Vercel). Email yang sudah terkirim tidak bisa ditarik; jangan ada pengiriman massal otomatis.
