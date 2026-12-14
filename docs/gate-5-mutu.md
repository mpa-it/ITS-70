# Gerbang 5 — Gerbang mutu

Status: **menunggu persetujuan**. Cabang `claude/stoic-allen-fowytd` (tanpa PR, `main` tidak diubah).

## 1. Hasil (apa adanya)

| Pemeriksaan | Hasil |
|---|---|
| PHPUnit SQLite | 95 tes / 506 assert — OK |
| PHPUnit MariaDB 10.11 | 95 tes / 506 assert — OK |
| **Cakupan baris** (pcov) | **89,03 %** (1193/1340) — target ≥ 80 % tercapai |
| PHPStan level 8 | Tanpa error, tanpa baseline |
| PHPCS | 0 error |
| `composer audit` | Tanpa temuan |
| E2E Playwright (desktop 1440 + mobile 390) | 132 pemeriksaan, 0 gagal |
| axe-core (9 halaman × 2 viewport) | 0 pelanggaran |
| Lighthouse (lokal, throttling bawaan) | Home: Perf 79 · A11y 100 · BP 96 · SEO 100. Sponsorship: 90/100/100/100. Panitia: 92/100/100/100. Identitas Logo: 93/100/96/100 |

E2E mencakup: status 200, tanpa error konsol/CSP, tanpa scroll horizontal, header keamanan (CSP nonce, nosniff), satu `h1`, tautan internal tidak rusak, redirect 301 lama, anonim dialihkan dari semua halaman admin, berkas sensitif (`/.env`, `/config/app.php`, `/vendor/...`, `/storage/...`) tidak terbuka, robots/sitemap, login salah (pesan generik), kirim formulir sponsor.

## 2. Cacat yang ditemukan Gerbang ini dan sudah diperbaiki
1. **Tautan footer `/verifikasi` mengarah ke 404** (ditemukan pemeriksa tautan). Kini bendera `feature.verifikasi` default MATI dan tautan hanya tampil bila menyala.
2. **Cakupan plugin tidak terhitung** (pcov hanya memindai `src/`): angka sebelumnya (41 %) menyesatkan. Perbaikan: `pcov.directory=.` (CI + dokumen).
3. **`Cache-Control: immutable` 1 tahun pada aset tak berversi** — perubahan CSS/logo tidak akan sampai ke pengunjung. Diganti 1 jam `must-revalidate` (video/font 1 hari).
4. `.htaccess` menolak `*.xml` (berisiko menutup sitemap bila server berubah) — dihapus dari daftar tolak; ditambah kompresi `mod_deflate`.
5. `HostHeaderMiddleware` hanya 12,5 % terliput → 4 tes baru (host cocok, asing ditolak, gagal-tutup, mode debug).
6. Tes bergantung id auto-increment (gagal hanya di MariaDB) → diperbaiki.
7. Atribut `width/height` gambar varian logo + `fetchpriority="high"` pada logo hero (LCP).

## 3. Belum memenuhi / batasan (jujur)
- **Target 100 % pada otorisasi, tautan bertanda tangan, idempotensi belum tercapai sepenuhnya.** Penjaga utama 100 % (`RequestPolicy`, `Signer`, `RateLimiter`, `SecretBox`, `Hasher`); namun `IdempotencyGuard` dan `JobLock` 92 %, `ProposalStorage` 72 %, `AuthController` 95 %, `UsersController` 92 %. Cabang sisa belum diuji.
- Verifikasi sertifikat: **belum ada** (terblokir, lihat Gerbang 4), jadi tidak ada cakupan untuknya.
- Lighthouse dijalankan terhadap `php -S` lokal tanpa kompresi/cache server; skor performa Home 79 (LCP ≈ 5,6 dtk pada throttling mobile) akan membaik dengan `mod_deflate`/cache di Hostinger, tetapi **belum dibuktikan** — ulangi di Gerbang 6. Temuan sisa: gambar PNG besar (ITS 697 px ditampilkan 184 px), format modern (WebP) belum dipakai, CSS belum diminifikasi.
- Idempotensi diuji berurutan (kirim ulang token sama, migrasi/seeder 2×); **balapan paralel sungguhan tidak diuji** (server dev satu-utas). Pengaman akhirnya adalah unique index di DB.
- Playwright E2E tidak mencakup login staf yang berhasil (butuh kata sandi + TOTP); jalur itu dicakup tes integrasi PHPUnit (`loginFully`).
- CI GitHub (termasuk job `e2e` baru dan ambang cakupan 80 %) **belum pernah dijalankan**; YAML valid secara sintaks saja.
- gitleaks tidak tersedia di sini (regex manual: bersih); dijalankan di CI.
- Cek tautan rusak mencakup tautan internal; tautan eksternal (Instagram, Maps, dsb.) tidak diperiksa.
- Belum diuji: Hostinger, kirim e-mail nyata, cetak/ukuran file unduhan logo di aplikasi desain.

## 4. Yang dibutuhkan dari Anda untuk Gerbang 6
Subdomain staging dan akses Hostinger (hPanel/SSH/Git), versi PHP di paket, kredensial MySQL (lewat env, bukan chat), SMTP, kunci publik + token untuk `/verifikasi`, proposal PDF.

## 5. Revisi desain "Navy & Emas" (permintaan pemilik setelah Gerbang 5)
- Lapisan baru `webroot/css/luxe.css` (dimuat setelah `site.css`) + token emas di `tokens.css`: garis/ornamen emas tipis ("foil"), tombol utama berbingkai emas, angka/label emas, latar gading hangat, cincin emas di sekitar logo hero, garis emas pada header/footer/pemisah, hitung mundur beraksen emas, gerak masuk pelan (dihormati `prefers-reduced-motion`).
- **Huruf disamakan dengan logo 70th**: Montserrat (OFL, self-host) tebal kapital rapat untuk judul/label/tombol; kata penekanan memakai Montserrat miring emas (seperti subjudul miring pada logo); Inter tetap untuk teks isi. Cormorant (serif) sempat dicoba lalu dibuang atas permintaan.
- Kontras: teks emas di atas terang memakai `--gold-700` (≥ 5:1); emas terang hanya di atas navy/untuk garis. E2E + axe: 132 pemeriksaan, 0 gagal setelah revisi.
- Catatan: referensi Awwwards hanya bisa dibaca sebagai daftar situs + tag (tanpa detail visual), jadi arah desain mengikuti prinsip umum situs luxury (ruang lega, tipografi tegas, garis halus, aksen logam) dan bukan salinan situs tertentu. Mockup statis di `design/mockups/` **belum** disinkronkan.

## 6. Redesain menyeluruh v2 ("Span")

Perubahan: layout, komposisi, hierarki, interaksi dan UX dirancang ulang; konten, fungsi, DB, auth, dan admin tidak berubah.

- Konsep: lengkung "connecting span" dari logo (jendela foto berbentuk lengkung, garis lengkung tergambar, numeral 1957/2027 berkontur sebagai kedalaman). Biru navy tetap dominan; emas hanya aksen (teks emas di latar terang memakai `--gold-700`).
- CSS: `webroot/css/main.css` menggantikan `site.css` dan `luxe.css` (dihapus). JS: `webroot/js/site.js` ditulis ulang tanpa pustaka.
- Gerak (hanya bila tidak `prefers-reduced-motion` dan ada IntersectionObserver): paralaks hero/foto, reveal judul per kata, masking foto, garis jembatan tergambar, kemiringan 3D logo (pointer halus), hitung mundur ke 20 Nov 2027 dengan animasi angka, bilah progres gulir, menu overlay mobile, view transition antarhalaman. Tanpa JS/gerak konten tetap tampil penuh.
- Catatan teknis: elemen ber-`clip-path` tidak terdeteksi IntersectionObserver, sehingga yang diamati adalah elemen induknya.
- Hasil uji: PHPUnit 95 OK; PHPStan level 8 bersih; PHPCS 0 galat; E2E 132 pemeriksaan, 0 gagal (axe 0 pelanggaran, desktop & mobile).
- Belum diuji: Lighthouse ulang (LCP/CLS), peramban selain Chromium, perangkat nyata. Mockup di `design/mockups/` belum disinkronkan.
