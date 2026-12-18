# Runbook pindah domain: stagits.multipowerabadi.co.id → https://www.tekniksipilits70th.com

> **STATUS: SELESAI 18 Des 2026 (±16.00 WIB).** Yang dilakukan: `.env` (APP_FULL_BASE_URL baru, APP_STAGING dihapus, APP_ALIAS_HOSTS=stagits…); domain apex dilepas dari proyek Vercel `sambang70`
> (alihan `teknikcivilits70th.com` ke www tetap karena `www` dibiarkan di proyek); Vercel DNS: record **A apex** dan **A www** → `145.79.28.6` (TTL 60; sempat salah ketik `149…`, diperbaiki);
> SSL Hostinger terbit otomatis setelah DNS. Hasil uji pasca-cutover: HTTPS 200 (PHP 8.3.38, HSTS aktif), apex 301→www, stagits 302→www, `/logo`→`/identitas-logo`, robots/sitemap/canonical memakai domain baru,
> peta Google tersemat, tombol login Google tampil. `/berita` dan `/galeri` 404 karena belum ada isi terbit (perilaku yang dirancang). Pembaruan berikutnya diunggah ke
> `~/domains/tekniksipilits70th.com/public_html`. Rollback tetap berlaku (hapus kedua record A; tambahkan lagi apex ke proyek Vercel dengan alihan ke www; pulihkan `config/.env.sebelum-cutover`).


Dibuat 18 Des 2026. **Domain tujuan saat ini masih melayani situs lama (Next.js di Vercel).** Pemindahan ini menggantikan
situs yang sedang tayang, jadi lakukan berurutan dan jangan melompati tahap uji.

## Fakta kondisi saat ini (dibaca dari DNS publik, 18 Des 2026)
| Hal | Nilai |
|---|---|
| Nameserver | `ns1.vercel-dns.com`, `ns2.vercel-dns.com` → DNS dikelola di **Vercel DNS** (bukan Hostinger) |
| `tekniksipilits70th.com` (apex) | ALIAS ke Vercel, dialihkan 308 ke `www` |
| `www.tekniksipilits70th.com` | ikut wildcard ALIAS ke Vercel (situs lama, ber-`noindex`) |
| MX | `10 receive-apne1.forge.rmta.net` → **ada email masuk di domain ini; JANGAN diubah/dihapus** |
| Record DNS (dari dashboard Vercel, 18 Des 2026) | **apex = ALIAS** `741dfb9d98cc3416.vercel-dns-017.com`; **`*` (wildcard) = ALIAS** `cname.vercel-dns-016.com` (keduanya terkunci "Vercel automatically managed"); `MX` 10 `receive-apne1.forge.rmta.net`; `_dmarc` TXT; `send` & `rsend` CNAME; `resend._domainkey` TXT (DKIM); 3 `CAA` (`pki.goog`, `sectigo.com`, `letsencrypt.org`). TTL semua 60 detik (resolver bisa menyimpan jawaban hingga ±30 menit) |
| Cara termudah | `www` tercakup wildcard `*`; **record eksplisit `www` mengalahkan wildcard**, jadi cukup menambah satu record **A `www` → IP hosting**. Apex dibiarkan di Vercel (sudah mengalihkan 308 ke `www`) |
| HSTS situs lama | `max-age=63072000; includeSubDomains` (2 tahun): peramban yang pernah membuka domain ini **menolak sertifikat yang belum valid tanpa tombol "lanjutkan"** |
| Situs baru | `stagits.multipowerabadi.co.id` (Hostinger, PHP 8.2). IP hosting menurut hPanel: **145.79.28.6** (terverifikasi menjawab aplikasi ini) |

Yang mengubah DNS = pemilik akun Vercel DNS domain itu (akun yang tersambung ke sesi Claude **tidak punya akses**; Claude tidak mengubah DNS).

## Yang disiapkan di kode (sudah selesai)
- Varian tanpa `www.` (apex) dialihkan 301 ke `www`; host pada `APP_ALIAS_HOSTS` (mis. staging lama) dialihkan 302. Tanpa ini apex/staging akan **error 400** karena pemeriksaan Host header.
- URL lama `/logo`, `/logo/*`, `/masuk`, `/akun` sudah dialihkan. `/verifikasi` (situs lama) belum ada di situs baru (404, item terbuka).
- Situs lama sudah `noindex`, jadi tidak ada peringkat Google yang hilang. Setelah `APP_STAGING` dihapus, situs baru boleh diindeks.
- Contoh konfigurasi: `config/production.env.example`.

## Tahap 0: Persiapan (H-3 s.d. H-2, tanpa risiko ke situs yang tayang)
1. **Catat semua record DNS** di Vercel DNS (tangkapan layar/ekspor): A, AAAA, CNAME, MX, TXT. Ini bahan rollback.
2. TTL record sudah 60 detik (tidak perlu diturunkan). Beri jeda ±30 menit setelah perubahan DNS karena resolver dapat menyimpan jawaban lama.
3. **Hostinger (kondisi aktual, 18 Des 2026):** `stagits` adalah vhost subdomain; Hostinger menolak parked domain di sana, dan **document root tidak bisa dipakai bersama
   dua website**. Yang dikerjakan: `tekniksipilits70th.com` dibuat sebagai **website addon terpisah** (hPanel → Tambah website → hubungkan domain eksternal → "Buat website kosong"),
   foldernya `~/domains/tekniksipilits70th.com/public_html`. **Aplikasi, `.env`, dan database tetap satu** (`~/its70/stagits-its70`); folder publik baru hanya salinan isi
   folder publik `stagits` (`cp -a …/stagits/. …/tekniksipilits70th.com/public_html/`), berkas `app-root.txt` menunjuk ke folder aplikasi, dan `default.php` bawaan Hostinger diganti nama.
   **Jangan mengubah nameserver domain ke Hostinger.** IP hosting: **145.79.28.6**. Setelah cutover, berkas publik (`*-web.zip`) diunggah ke **folder baru ini**; folder `stagits` menjadi arsip.
   PHP diatur **per website**: set PHP 8.3 + 9 ekstensi di website baru (hPanel → Tingkat Lanjut → Konfigurasi PHP).
4. **Google Cloud Console** → OAuth client → tambah *Authorized redirect URI*:
   `https://www.tekniksipilits70th.com/admin/masuk/google/kembali` (URI staging dibiarkan sampai selesai).
5. **Bersihkan data uji** (lihat bagian "Data uji" di bawah) dan **cadangkan database** (hPanel → Databases → Export/Backup).
6. Backup `config/.env` ke tempat aman milik Anda (bukan repo, bukan chat).

## Tahap 1: Uji di domain baru SEBELUM DNS diubah (dry-run di server)
Sebelum SSL ada, HTTPS untuk domain baru gagal total (`tlsv1 alert internal error`) dan "Paksa HTTPS" milik Hostinger mengalihkan HTTP, jadi uji lewat peramban/curl dari luar
**tidak mungkin**. Gantinya: jalankan aplikasi **sekali jalan lewat PHP CLI** di server (tanpa server HTTP; server HTTP sementara di port lokal ditolak oleh hosting) dengan variabel
lingkungan domain baru. Pemuat `.env` hanya membaca variabel yang belum ada, jadi `.env` dan staging tidak tersentuh. Skrip uji (di luar folder publik) membuat satu permintaan GET tiruan lewat
`Cake\Http\Server::run()` dan mencetak status. Hasil 18 Des 2026 (PHP 8.3 CLI): `/health`, `/`, `/agenda`, `/agenda/civilrun`, `/identitas-logo`, `/sponsorship`, `/panitia`, `/privasi`,
`/admin/masuk`, `/robots.txt`, `/sitemap.xml` semuanya **200**; apex → **301** ke `www`; `robots.txt` tanpa `Disallow: /`; sitemap berisi `https://www…`; host asing → **400**.
Yang baru bisa diuji setelah cutover: TLS, login + 2FA, login Google di peramban.

## Tahap 2: Cutover (pilih jam sepi)
1. SSH, edit `~/its70/stagits-its70/config/.env`:
   - `APP_FULL_BASE_URL=https://www.tekniksipilits70th.com`
   - **hapus** baris `APP_STAGING=...`
   - tambah `APP_ALIAS_HOSTS=stagits.multipowerabadi.co.id`
2. Hapus cache: `rm -rf ~/its70/stagits-its70/tmp/cache/views/* ~/its70/stagits-its70/tmp/cache/persistent/*`
3. Di **Vercel DNS** arahkan ke Hostinger: **`www`** = record `A` → `<IP-HOSTING>` (TTL 60; mengalahkan wildcard `*`) dan **apex** = record `A` → `<IP-HOSTING>`
   (support: A record apex dan `www` sama-sama perlu agar addon domain dan SSL diproses). Apex saat ini **ALIAS terkunci** milik proyek Vercel lama; agar bisa diganti,
   hapus dulu domain apex dari proyek Vercel (Project → Settings → Domains → `tekniksipilits70th.com` → Remove). Aplikasi kita yang kemudian mengalihkan apex ke `www` (301).
   **Jangan menyentuh MX, send, rsend, resend._domainkey, _dmarc, CAA.** Pastikan tidak ada record A/AAAA/CNAME lain yang bertabrakan di `@` dan `www`.
4. Di Hostinger pasang/terbitkan **SSL** untuk `tekniksipilits70th.com` dan `www` (hPanel → Security → SSL; baru bisa setelah DNS terdeteksi, biasanya 5–30 menit).
   **Selama sertifikat belum terbit, pengunjung yang pernah membuka situs lama melihat galat sertifikat tanpa tombol lanjut (HSTS).** Karena itu lakukan cutover di jam sepi dan pantau sampai SSL aktif. Rollback (bagian bawah) tetap tersedia.
5. Uji dari jaringan seluler (bukan jaringan yang sama dengan komputer Anda): `/health`, `/`, `/agenda/civilrun`, `/sponsorship`, `/identitas-logo`,
   `https://tekniksipilits70th.com` (harus 301 ke www), `/admin/masuk` + login Google, `/robots.txt` (tidak lagi `Disallow: /`), `/sitemap.xml` (berisi domain baru).

## Tahap 3: Pemantauan 24 jam & penyelesaian
- Pantau `/health`, `logs/error.log`, dan Info Sistem (Admin → Sistem).
- Setelah stabil: daftarkan `https://www.tekniksipilits70th.com` + sitemap di Google Search Console,
  atur SPF/DKIM bila situs mengirim email dari domain ini (saat ini `EMAIL_FROM` memakai `multipowerabadi.co.id`).
- **Kirim undangan Bukber SETELAH cutover** agar tautan QR memakai domain akhir.
- Hapus redirect URI staging di Google Cloud Console bila tidak dipakai lagi.

## Rollback (bila ada masalah serius)
1. Di Vercel DNS **hapus record A `www` dan A apex** yang ditambahkan. Di proyek Vercel lama **tambahkan kembali domain apex** (Settings → Domains → Add); Vercel membuat ulang ALIAS apex
   dan alihan ke `www`. Wildcard ALIAS otomatis melayani `www` lagi. Situs lama kembali dalam hitungan menit (resolver bisa ±30 menit).
2. `config/.env`: kembalikan `APP_FULL_BASE_URL` ke alamat staging dan tambahkan lagi `APP_STAGING=true` (atau pulihkan `.env.cadangan-staging`), hapus cache.
3. Database tidak perlu dipulihkan kecuali ada perubahan data yang salah; gunakan cadangan Tahap 0.

## Data uji (diputuskan oleh panitia, **jangan dihapus sebelum daftarnya disetujui**)
Basis data staging berisi data percobaan: undangan/pindaian Bukber uji, calon sponsor uji, akun uji, entri audit log. Sebelum domain akhir dibuka,
tentukan mana yang dihapus (usul: semua undangan & pindaian uji, calon sponsor uji, berita/galeri contoh; **pertahankan** akun Super Admin asli,
agenda, panitia, pengaturan). Audit log tidak dihapus (jejak tak boleh diubah).

## Kontingensi
- **SSL Hostinger gagal/tertunda:** Hostinger biasanya meminta sertifikat untuk domain *dan* `www`; bila apex belum menunjuk ke Hostinger, penerbitan bisa
  gagal. Kirim tangkapan layar galatnya. Opsi lanjutan: pindahkan apex juga (hapus domain dari proyek Vercel lama, lalu record A apex ke IP hosting).
  CAA yang ada mengizinkan `letsencrypt.org`, `sectigo.com`, `pki.goog`; bila Hostinger memakai CA lain, tambah record CAA yang sesuai.
- **Vercel menolak menambah record `www`:** kirim tangkapan layar; alternatifnya memindahkan apex+www sekaligus (lihat di atas).
- **Email:** MX/DMARC/DKIM/`send`/`rsend` di domain ini menandakan domain sudah disiapkan untuk layanan email (Resend). Biarkan utuh. Bila ingin
  mengirim email situs dari `@tekniksipilits70th.com`, itu keputusan terpisah (SMTP Resend + ubah `EMAIL_FROM`).
