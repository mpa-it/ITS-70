# Panduan deploy staging: stagits.multipowerabadi.co.id (Hostinger)

Berkas yang diunggah: `stagits-its70.zip` (9,4 MB). Cek keutuhan: SHA-256 ada di `stagits-its70.zip.sha256`. Zip **tidak berisi rahasia**; semua rahasia Anda isi sendiri di server (langkah 5).

## Ringkasan arsitektur di server
```
/home/u987619344/its70/            <- isi zip (di luar public_html: tidak bisa diakses publik)
    config/.env                    <- DIBUAT DI SERVER (rahasia)
    src/ vendor/ storage/ logs/ tmp/ ...
    webroot/                       <- satu-satunya folder publik = document root subdomain
```
(`u987619344` dari panel Anda. Jalur persis bisa dilihat di File Manager.)

## 1. Siapkan PHP
hPanel → **Website → Lanjutan → Konfigurasi PHP**: pilih **PHP 8.2 atau 8.3** (jangan di bawah 8.2). Pada tab Ekstensi pastikan aktif: `intl`, `mbstring`, `pdo_mysql`, `sodium`, `openssl`, `zip`, `fileinfo`. Aplikasi baru berjalan bila versi PHP ≥ 8.2.

## 2. Buat database MySQL
hPanel → **Database → Manajemen** → buat database + user + sandi (catat; Hostinger memberi awalan seperti `u987619344_`). Host database: `localhost`.

## 3. Buat subdomain
hPanel → **Domain → Subdomain** → nama `stagits` pada `multipowerabadi.co.id`. Pada **folder/custom directory**, pilih/ketik jalur ke folder `its70/webroot` (mis. `/home/u987619344/its70/webroot`). Bila panel tidak membolehkan jalur di luar `public_html`, pakai Opsi B di bawah.
Setelah dibuat, buka **Keamanan → SSL** dan pasang SSL untuk subdomain itu (gratis; tunggu hingga status aktif).

## 4. Unggah dan ekstrak
File Manager → buat folder `its70` di folder home (sejajar dengan `domains/`) → unggah `stagits-its70.zip` → klik kanan **Extract** ke dalam `its70`. Hapus zip setelahnya. Pastikan isi `its70/` langsung berupa `config/`, `src/`, `vendor/`, `webroot/` (bukan folder bertingkat).

**Opsi B (docroot tak bisa diarahkan ke `its70/webroot`)**: biarkan docroot subdomain di `public_html/stagits`, salin **isi** `its70/webroot/` ke sana (termasuk `.htaccess`), lalu buat berkas `public_html/stagits/app-root.txt` berisi satu baris jalur absolut folder aplikasi, mis. `/home/u987619344/its70`. `index.php` akan membaca berkas itu.

## 5. Buat `config/.env` (rahasia, hanya di server)
Salin `its70/config/staging.env.example` menjadi `its70/config/.env` (File Manager → Copy/Rename) lalu edit dan isi:
- `SECURITY_SALT`: 64 karakter acak (hex). Buat di komputer: `openssl rand -hex 32`, atau pakai pembuat sandi acak 64 karakter.
- `DATABASE_URL`: `mysql://NAMA_USER:SANDI@localhost/NAMA_DB?encoding=utf8mb4&timezone=UTC` (karakter khusus di sandi harus di-URL-encode: `@`→`%40`, `:`→`%3A`, `/`→`%2F`, `#`→`%23`).
- `EMAIL_TRANSPORT_DEFAULT_URL`: kosongkan dulu (email hanya tertahan di outbox). Isi nanti: `smtp://USER:SANDI@HOST:465?tls=true`.
Biarkan `DEBUG=false`, `APP_STAGING=true`, `APP_FULL_BASE_URL=https://stagits.multipowerabadi.co.id`.
Jangan kirim isi berkas ini ke siapa pun, termasuk ke saya.

## 6. Migrasi database, seeder, Super Admin (perlu SSH)
hPanel → **Lanjutan → Akses SSH** (aktifkan; catat host, port, user). Lalu:
```bash
cd ~/its70
php bin/cake.php migrations migrate
php bin/cake.php agenda_seed
php bin/cake.php sponsor_seed
php bin/cake.php panitia_seed
php bin/cake.php create_super_admin EMAIL_ANDA "Nama Lengkap"
```
Perintah pertama sampai keempat aman diulang (tidak menghapus data). Perintah terakhir meminta kata sandi (min. 12 karakter) lewat prompt. 2FA diminta saat login pertama hanya bila saklar "Verifikasi dua langkah" di Pengaturan menyala (bawaan: mati). Bila `php` di SSH versinya lama, pakai `php8.2`/`php8.3` atau jalur `/opt/alt/php82/usr/bin/php`.
Tanpa SSH: migrasi/seeder bisa dijalankan lewat **Cron Job** satu kali, tetapi pembuatan Super Admin butuh prompt; hubungi saya untuk jalur alternatif.

## 7. Izin tulis
Folder `its70/logs`, `its70/tmp` (dan isinya) dan `its70/storage` harus bisa ditulis (izin 755/775 pada Hostinger umumnya sudah cukup).

## 8. Uji asap
Buka dan cek: `https://stagits.multipowerabadi.co.id/health` (200), `/`, `/agenda/civilrun`, `/sponsorship`, `/panitia`, `/identitas-logo`, `/privasi` (semua tampil), `/logo` (pindah ke `/identitas-logo`), `/admin` (diarahkan ke login), `/.env` dan `/config/app.php` (harus **tidak** terbuka). Lalu login admin (aktifkan 2FA bila saklarnya dinyalakan), kirim satu formulir sponsor uji dan hapus datanya. Di staging, `view-source` harus memuat `<meta name="robots" content="noindex, nofollow">` dan `/robots.txt` berisi `Disallow: /`.
Opsional dari komputer Anda: `BASE=https://stagits.multipowerabadi.co.id node e2e/run.js` (butuh Node + Playwright).

## 9. Cron (setelah SMTP siap)
hPanel → **Lanjutan → Cron Job**, tiap 10 menit: `php /home/u987619344/its70/bin/cake.php outbox_send`. Hanya ini yang tersedia; belum ada perintah pembersihan retensi otomatis (jadwalkan penghapusan manual atau minta dibuatkan sebelum produksi).

## 10. Pindah ke https://www.tekniksipilits70th.com (nanti)
Tidak perlu hosting ulang. Di hPanel tambahkan domain itu sebagai domain tambahan/situs yang folder dokumennya sama (`its70/webroot`), pasang SSL, ubah DNS dari Vercel ke Hostinger (turunkan TTL sehari sebelumnya; simpan catatan DNS lama untuk rollback). Di `config/.env`: ubah `APP_FULL_BASE_URL=https://www.tekniksipilits70th.com` dan **hapus baris `APP_STAGING`** (atau set `false`) supaya situs bisa diindeks. Bersihkan data uji. Jangan menunggu sampai hari-H untuk email: atur SPF/DKIM untuk domain pengirim.

## Naik ke PHP 8.3 (disarankan)

Pengaturan **Konfigurasi PHP** di hPanel berlaku untuk **semua website dalam paket hosting**, termasuk situs utama perusahaan. Hostinger juga hanya mengizinkan **menurunkan versi selama sesi login yang sama**. Urutan aman:

1. Catat semua website di paket hosting. Unduh salinan `public_html/.htaccess` situs utama.
2. hPanel → Website → Kelola → Tingkat Lanjut → Konfigurasi PHP → pilih **PHP 8.3** → Perbarui.
3. Tab **Ekstensi**: pastikan `intl`, `mbstring`, `pdo_mysql`, `sodium`, `openssl`, `simplexml`, `zip`, `fileinfo`, `gd` aktif.
4. **Jangan logout dulu.** Masuk panel ITS-70 sebagai Super Admin → **Sistem → Info Sistem**: harus tampil "Server siap" dengan PHP 8.3.x. Uji juga situs utama perusahaan (beranda, formulir).
5. Bila ada yang rusak, turunkan kembali ke 8.2 saat itu juga.
6. Bila Info Sistem tetap menunjukkan 8.2, cari baris `SetHandler application/x-lsphp82` atau `AddHandler` di `.htaccess` folder publik dan folder induknya; hapus hanya baris itu (simpan salinan dulu). Paket ITS-70 sendiri tidak memuat baris handler.

## Pemecahan masalah singkat
- **Halaman 500/putih**: lihat `its70/logs/error.log`. Penyebab umum: PHP < 8.2, ekstensi kurang, `DATABASE_URL` salah, folder `tmp/`/`logs/` tak bisa ditulis.
- **Error "Invalid Host header" / 400**: `APP_FULL_BASE_URL` tidak sama dengan alamat yang dibuka (harus `https://stagits.multipowerabadi.co.id`, tanpa garis miring akhir).
- **404 di semua halaman selain beranda**: `.htaccess` di `webroot/` tidak terbawa (berkas titik tersembunyi di File Manager; aktifkan "tampilkan berkas tersembunyi") atau mod_rewrite mati.
- **Perubahan `.env` tak berpengaruh**: hapus isi `its70/tmp/cache/*` lalu muat ulang.

## Memasang pembaruan (setelah deploy pertama)
**Selalu dengan `unzip -o` di SSH. Jangan pernah "replace folder" di File Manager**: cara itu menghapus berkas lain di folder
yang sama (Des 2026 menyebabkan error 500 karena `src/` dan `config/.env` ikut terhapus).
1. Unggah `*-app.zip` ke `~/its70/stagits-its70/` dan `*-web.zip` ke folder publik situs.
2. `cd ~/its70/stagits-its70 && unzip -o -q NAMA-app.zip && rm NAMA-app.zip`
3. `cd ~/domains/multipowerabadi.co.id/public_html/stagits && unzip -o -q NAMA-web.zip && rm NAMA-web.zip`
4. `cd ~/its70/stagits-its70 && /opt/alt/php83/usr/bin/php bin/cake.php migrations migrate && /opt/alt/php83/usr/bin/php bin/cake.php schema_cache clear && rm -rf tmp/cache/views/* tmp/cache/persistent/*`
5. Migrasi aman diulang dan tidak menghapus data. `config/.env` tidak pernah ada di dalam zip.

Panduan operasional lengkap (peran, Civil Bukber, cron, cadangan, pindah domain, hal terbuka): `docs/SERAH-TERIMA.md`.
