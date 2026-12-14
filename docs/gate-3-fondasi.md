# Gerbang 3: Fondasi

## 1. Yang dikerjakan
- `.gitignore` gaya CakePHP 3 diganti (CakePHP 5 + larangan rahasia/dump/sqlite); kerangka **CakePHP 5.4** (PHP ≥ 8.2) + `cakephp/authentication` & `authorization`, `spomky-labs/otphp`; `composer.lock` dikomit.
- Layanan inti, model, migrasi, panel admin minimal, `/health`, perintah `create_super_admin`, CI GitHub Actions, gitleaks, `.htaccess` Hostinger, dokumen (README, SECURITY, CONTRIBUTING, ARCHITECTURE, RUNBOOK). Detail di `docs/ARCHITECTURE.md` dan `SECURITY.md`.
- Panel: masuk, 2FA, ringkasan, pengguna (Super Admin), bendera fitur (Super Admin/Admin; `feature.logo_winner` default **mati**), log audit (Super Admin).
- Rancangan halaman publik (Gerbang 2) **belum** dipasang ke templat CakePHP; itu bagian Gerbang 4 (beranda hanya placeholder).

## 2. Hasil pemeriksaan (dijalankan di lingkungan build ini)
| Pemeriksaan | Hasil |
|---|---|
| PHPUnit | **39 tes, 186 asersi, lulus**, di SQLite **dan** MariaDB 10.11 |
| Migrasi | jalan di MariaDB; dijalankan **dua kali** tanpa galat (idempoten) |
| PHPStan | **level 8, 0 galat** (tanpa `ignoreErrors`/baseline) |
| PHPCS (standar CakePHP) | 0 galat, 3 peringatan panjang baris (>160 kar.) |
| `composer audit --locked` | tidak ada advisori keamanan |
| Server nyata (`php -S` + MariaDB) | `/health` 200, `/admin` 302 ke masuk, `/nope` 404; header CSP/XFO ada |
| Gitleaks | **belum dijalankan** (alat tak ada di sini); pemindaian regex manual atas diff: tidak ada rahasia (hanya placeholder/nilai uji). Dijalankan otomatis di CI |
| Cakupan kode (%) | **belum diukur** (tak ada driver cakupan di sini); CI memakai pcov |

Yang diuji otomatis (rinci di `SECURITY.md`): login & pesan generik, throttle, akun nonaktif, CSRF, rotasi/penghancuran sesi, RBAC per peran (medkom 403, tamu dialihkan), 2FA wajib + pendaftaran + anti-replay, enkripsi secret TOTP, mass-assignment, penguncian optimis, soft delete, bendera fitur, token idempotensi, kunci cron, audit log append-only + deteksi rekayasa, header CSP (juga di 404), tanpa skrip/gaya inline di halaman admin, **setiap rute punya aturan otorisasi**.

## 3. Cacat yang ditemukan tes/analisis dan diperbaiki
| Cacat | Perbaikan |
|---|---|
| Tes rute "semua punya aturan" lulus kosong (0 rute termuat) | `loadRoutes()` + asersi tidak kosong |
| Tamu ke `/admin` mendapat 403, bukan dialihkan | `StaffUnauthorizedHandler` |
| Halaman galat (404/500) tanpa header keamanan | SecurityHeaders dipindah jadi middleware terluar + tes |
| `SecretBox` salah panjang kunci (libsodium) | kunci diturunkan dengan `generichash` 32 byte |
| Pelanggaran unique index lolos sebagai exception (idempotensi & kunci cron) | `UniqueViolation` mengenali SQLSTATE 23000 |
| Tanpa `app_local.php` (CI) aplikasi gagal start (salt null) | salt via env; tes memasang salt deterministik. Produksi: gagal-tertutup bila `SECURITY_SALT` tak ada |
| Peringatan usang Authentication 3.3 / `Entity::set(array)` | konfigurasi authenticator & `patch()` |
| Layout galat bawaan memakai `javascript:` dan aset CakePHP | diganti templat sendiri berbahasa Indonesia |
| ~55 galat PHPStan (identitas null, tipe ORM, generik) | helper bertipe (`currentUser()`, `users()`, `getLive()`), entitas `AuditLog`/`Setting` |

## 4. Belum diuji / keterbatasan jujur
- **Hostinger sebenarnya** (versi PHP, `.htaccess`, document root, cron, e-mail): belum; itu Gerbang 6.
- Browser/E2E (Playwright) untuk panel: belum; baru tes integrasi HTTP. Lighthouse untuk halaman CakePHP: Gerbang 5.
- Throttle memakai hitungan di DB (tanpa Redis); di balik proxy `clientIp()` perlu `trustProxy` bila IP asli dibutuhkan (diverifikasi di Gerbang 6).
- Panel admin masih polos (fungsional, bukan desain final); halaman pemulihan 2FA hanya prosedur manual (RUNBOOK).
- CI **belum pernah berjalan** di GitHub (push dari sini tidak memicu atau kami tak punya akses melihat); perintahnya sama dengan yang saya jalankan lokal, kecuali PHPStan memakai phar yang diunduh dari rilis (versi dipin di workflow; **belum diverifikasi ada**: periksa saat CI pertama).
- `composer install` di lingkungan ini harus memakai `--prefer-source` (unduhan zip GitHub diblokir proxy); di CI/Hostinger normal.
- Pemisahan 2FA "ingat perangkat" tidak ada (setiap sesi baru minta kode): sengaja demi keamanan.

## 5. Keputusan yang saya perlukan
1. Setujui fondasi dan lanjut ke **Gerbang 4** per plugin? Urutan usulan: Agenda + beranda publik → Sponsorship (formulir, outbox e-mail, proposal PDF) → Panitia → Konten/Medkom → Identitas Logo → Verifikasi (butuh kunci publik + token nyata).
2. Captcha formulir sponsor: ALTCHA (tanpa pihak ketiga) + honeypot + rate-limit **atau** Cloudflare Turnstile (perlu kunci)?
3. Masih menunggu (dari Gerbang 1/2): akses repo lama / kunci publik sertifikat, detail Hostinger (PHP/SSH/document root/DNS), file vektor logo ITS, naskah makna logo, 6 gelar.
