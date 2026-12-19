# HANDOFF: Website "Goes to 70th Teknik Sipil ITS" (1957–2027)

> Ringkasan untuk melanjutkan di chat baru. Status per **18 Des 2026 (sore WIB)**.
> Seluruh kode ada di GitHub `mpa-it/ITS-70`; `main` = produksi (commit `211b4ae`, PR #21, CI hijau).
> Dokumen lengkap: `docs/SERAH-TERIMA.md` (operasional), `docs/PINDAH-DOMAIN.md` (runbook & hasil cutover), `docs/PANDUAN-HOSTINGER-STAGING.md` (Hostinger, naik ke PHP 8.3).

---

## 1. Tujuan utama

Membangun ulang situs resmi peringatan 70 tahun Teknik Sipil ITS untuk panitia: profesional, aman, cepat, dan mudah dikelola.

- **Stack:** CakePHP 5.4 + MySQL/MariaDB di **Hostinger shared hosting**. Hanya `webroot/` yang publik. Tidak memakai Node/Prisma/Supabase di produksi.
- **PRODUKSI (live sejak 18 Des 2026): `https://www.tekniksipilits70th.com`** (SSL aktif, PHP 8.3.38, HSTS aktif).
- `https://stagits.multipowerabadi.co.id` kini **hanya mengalihkan (302)** ke produksi; apex `tekniksipilits70th.com` dialihkan 301 ke `www`.

---

## 2. Aturan kerja yang disepakati (wajib dipatuhi)

### Bahasa & gaya
- Semua teks situs dan semua jawaban dalam **Bahasa Indonesia** yang jelas, profesional, dan tidak bertele-tele.
- Jawab seperti penasihat strategis CEO: data → akar masalah → risiko → rekomendasi → langkah konkret.
- **Jujur soal hasil uji:** jangan pernah klaim lulus bila gagal, dan jangan klaim "tanpa bug". Bila sebuah tes ternyata tidak valid (mis. dijalankan dari lingkungan yang salah), katakan itu.
- **Jangan menebak data faktual** (gelar, tanggal, jam, nomor rekening, IP, angka). Tandai TODO atau tanyakan.

### Identitas visual
- Teks logo harus identik di mana pun: **"TEKNIK SIPIL ITS"**, **"1957 - 2027"**, **"SAMBUNG RASA SAMBANG KAMPUS"**.
- **Tidak ada fitur sayembara.** Sayembara Logo dan Soft Launching hanya tampil sebagai agenda riwayat berstatus "Selesai".

### Keamanan & data
- Standar: OWASP/ASVS L2, Argon2id, RBAC *deny-by-default*, CSRF, `_accessible` ketat, CSP tanpa inline style/script, audit log tak bisa diubah, migrasi idempoten yang **tidak pernah menghapus data**.
- **2FA TOTP** untuk Super Admin/Admin kini di balik saklar `feature.two_factor`, **bawaan MATI** (keputusan pengguna 18 Des 2026). Saran Claude: nyalakan sebelum situs dipromosikan.
- **Jangan pernah meng-commit rahasia** (`.env`, `app_local.php`, API key), data pribadi (KTP, rekening, daftar peserta), atau dump DB.
- Pengguna **tidak boleh mengirim isi `.env` atau secret Google ke chat**.
- Data sayembara (KTP, rekening, catatan juri) **tidak dimigrasikan**.
- Jangan menjalankan seeder di produksi, jangan memanggil endpoint cron produksi, dan jangan mengirim email massal otomatis.
- **Claude tidak punya akses ke DNS Vercel maupun hPanel Hostinger dan tidak mengubahnya.** Perubahan di sana dikerjakan pengguna langkah demi langkah; Claude memverifikasi dari luar (DNS, HTTPS, header).

### Git & alur kerja
- Kerja di cabang **`claude/stoic-allen-fowytd`**. **Jangan membuat PR dan jangan mengubah `main`** kecuali diminta; pengguna sendiri yang merge lewat Create pull request → Merge. Setelah merge, sebelum kerja baru: `git fetch && git merge --ff-only origin/main` di cabang kerja.
- Setelah push, buktikan remote = lokal (`git rev-parse HEAD FETCH_HEAD`). Bila push ditolak: fetch lalu merge, **jangan force-push**.
- Commit diakhiri trailer `Co-Authored-By` dan `Claude-Session` (lihat `git log`).
- Berhenti dan minta persetujuan di setiap gerbang atau perubahan besar.
- CI wajib hijau sebelum menyarankan merge: PHPCS **tanpa `-n`**, PHPStan **2.4.0** level 8, PHPUnit dengan cakupan baris **≥ 80%** (saat ini ±83%), migrasi dua kali, E2E, gitleaks.
- Sesi lain dari akun yang sama bisa mendorong commit ke cabang yang sama (mis. commit 2FA `f148ed4`): selalu `git pull --ff-only` dan baca `git log` sebelum bekerja.

### Deploy ke Hostinger (WAJIB lewat SSH, JANGAN "replace folder" di File Manager)

Penggantian folder lewat File Manager pernah menyebabkan error 500 karena `src/` dan `config/.env` ikut terhapus.

- **Aplikasi (privat, satu untuk semua):** `~/its70/stagits-its70/` (kode, `config/.env`, `logs/`, `tmp/`, database sama).
- **Folder publik AKTIF:** `~/domains/tekniksipilits70th.com/public_html/` (salinan isi `webroot/` + `app-root.txt` yang menunjuk ke folder aplikasi).
- Folder lama `~/domains/multipowerabadi.co.id/public_html/stagits/` = **arsip**, jangan diisi pembaruan.

```bash
cd ~/its70/stagits-its70 && unzip -o -q NAMA-app.zip && rm NAMA-app.zip
```

```bash
cd ~/domains/tekniksipilits70th.com/public_html && unzip -o -q NAMA-web.zip && rm NAMA-web.zip
```

```bash
cd ~/its70/stagits-its70 && /opt/alt/php83/usr/bin/php bin/cake.php migrations migrate && /opt/alt/php83/usr/bin/php bin/cake.php schema_cache clear && rm -rf tmp/cache/views/* tmp/cache/persistent/*
```

Setelah memasang paket, verifikasi dari luar (CSS `?v=<md5 10 huruf>` harus cocok dengan berkas di repo, isi halaman, `/health`).

### Konektor Hostinger (bila tersedia di sesi: alat `Hostinger_Connector`)
Dipakai 19 Des 2026 untuk memasang pembaruan Kalender Konten langsung ke server. Cara yang terbukti aman:
1. **Baca dulu:** `hosting_websites_list`, `hosting_files_info`, `hosting_files_list` (domain `tekniksipilits70th.com`; jalur relatif terhadap home `~`).
2. **Bandingkan hash** berkas server dengan commit sebelumnya lewat `hosting_shell_run` (`sha256sum`). Bila identik, pembaruan dipasang sebagai **tambalan** (`git diff <lama> HEAD`).
3. **Cadangkan** berkas yang akan diubah ke `~/its70/cadangan-rilis/<tanggal>-<nama>/` (di luar folder publik).
4. Kirim tambalan dengan `hosting_files_write` ke folder cadangan itu, jalankan `patch -p1 --dry-run`, baru `patch -p1`; CSS publik ditambal terpisah (`~/domains/tekniksipilits70th.com/public_html/css/`).
5. **Verifikasi hash akhir = hash repo**, `php -l`, bersihkan `tmp/cache/views` dan `tmp/cache/persistent`, lalu uji dari luar (`/health`, halaman publik, `/admin/konten` mengalihkan ke login).
Aturan: akun Hostinger ini juga menampung website lain (`multipowerabadi.co.id`, `sigaptest`...), **jangan menyentuhnya**; jangan menyentuh `config/.env`, `uploads`, atau data; jangan memakai `hostinger up`/`hosting_deploy` (menimpa isi situs); berkas > 5 MB lewat `hosting_files_start-upload`. Perubahan skema tetap lewat `migrations migrate` (SSH/`hosting_shell_run`).

### Jebakan yang pernah terjadi (jangan diulang)
- **Chat mengubah teks berawalan `www.` menjadi tautan markdown** saat pengguna menyalin perintah SSH (`[www…](https://…)`), sehingga perintah salah. Pecah nama domain lewat variabel: `D=tekniksipilits70th; h=www.$D.com`.
- **Ketik ulang IP dengan teliti:** pernah salah `149.79.28.6` (benar `145.79.28.6`). Verifikasi DNS dari luar setelah setiap perubahan.
- **Ekstensi PHP diatur per website** di Hostinger: website baru awalnya **tanpa `sodium`** (wajib untuk 2FA/SecretBox); sudah dicentang. Selalu cek **Info Sistem** setelah mengubah PHP/ekstensi.
- **Lingkungan sandbox Claude:** proxy mengabaikan `curl --resolve`, dan Vercel memberi 403 "Security Checkpoint" (anti-bot) ke klien non-browser. Uji yang butuh IP tertentu harus dijalankan pengguna di SSH.

---

## 3. Yang sudah selesai (ringkas)

- **Gerbang 1–7 dan Fase A–F:** fondasi, desain, fitur publik dan admin, keamanan, deploy, gerbang mutu akhir (Lighthouse mobile A11y/BP/SEO 100, Performance 90–96).
- **Halaman publik:** Beranda (video kampus di balik selubung putih), Agenda (status selesai/berlangsung/berikutnya, banner, progress), Berita & Galeri (**muncul otomatis; 404 bila belum ada isi terbit**), Identitas Logo, Sponsorship, Panitia, Privasi.
- **Admin:** Agenda, Konten, Berita/Galeri, Panitia, Sponsorship (calon sponsor, etalase, proposal, outbox), Pengaturan (saklar fitur), Akun staf, Audit log, **Info Sistem** (`/admin/sistem`, Super Admin: versi PHP web, ekstensi, migrasi).
- **Login Google** untuk staf (OIDC + PKCE); kredensial terpasang di `.env`; redirect URI staging dan produksi terdaftar; app Google masih berstatus **Testing** (hanya akun di *Test users* yang bisa masuk).
- **Civil Bukber:** undangan QR individu/kelompok dengan kuota, pemindai kamera untuk banyak petugas (check-in atomik & idempoten), peran petugas tanpa akses data kontak, RSVP publik mati secara bawaan.
- **Efek kedalaman** (glass/neumorphic/3D) di balik saklar `feature.depth`, dengan zip cadangan tampilan.
- **CI:** cakupan ±83%, PHPStan 2.4.0, Dependabot mengabaikan `laminas-diactoros` 3.10+.
- **Hero beranda:** selubung putih ditipiskan di tepi; kontras teks diukur pada 16 frame video asli (semua ≥ 4,5:1); tablet (≤1020px) memakai selubung lama.
- **Identitas Logo** memakai konten resmi desainer "The Connecting Span" (filosofi & makna elemen diisi lewat migrasi `20261224000001` yang hanya mengisi kolom kosong; 7 elemen; tabel keterkaitan tema; sketsa proses; mockup penerapan; palet resmi Biru ITS `#013880`, Sekunder `#045CAE`, Highlight `#49AFF7`; huruf logo Inter).
- **Peta lokasi:** peta Google tersemat dengan kueri "Departemen Teknik Sipil FTSPK ITS"; CSP `frame-src` hanya `www.google.com` dan `maps.google.com`; privasi diperbarui.
- **PINDAH DOMAIN SELESAI (18 Des 2026, ±16.00 WIB):**
  - `HostHeaderMiddleware`: apex → `www` (301), host di `APP_ALIAS_HOSTS` (mis. staging lama) → domain kanonik (302), host asing 400. Tujuan selalu `APP_FULL_BASE_URL` (bukan open redirect). Teruji.
  - `.env` produksi: `APP_FULL_BASE_URL=https://www.tekniksipilits70th.com`, `APP_ALIAS_HOSTS=stagits.multipowerabadi.co.id`, **tanpa** `APP_STAGING` (situs boleh diindeks). Cadangan: `config/.env.sebelum-cutover`.
  - Hostinger: `tekniksipilits70th.com` = **website addon terpisah** (parked domain ditolak karena `stagits` adalah vhost subdomain; docroot tidak bisa dibagi dua website). Folder publik disalin dari `stagits`; aplikasi, `.env`, dan database tetap satu.
  - PHP: website baru **8.3.38**, ekstensi wajib aktif termasuk `sodium`. Website `stagits` lama tetap 8.2 (tidak lagi dipakai).
  - DNS di **Vercel DNS** (nameserver tetap di Vercel): record **A apex** dan **A www** → `145.79.28.6` (TTL 60). Record email (MX, `send`, `rsend`, `resend._domainkey`, `_dmarc`) dan CAA **tidak diubah**. Apex dilepas dari proyek Vercel `sambang70`.
  - Hasil uji pasca-cutover: semua halaman publik 200, aset ber-cache panjang, robots tanpa `Disallow: /`, sitemap/canonical memakai domain baru, `/logo`→`/identitas-logo`, login admin dan Google berhasil (dikonfirmasi pengguna).

### Status repo & server terakhir
- `main` = `211b4ae` (PR #21) memuat semua pekerjaan di atas; CI hijau. Cabang kerja identik dengan `main`.
- Server: LiteSpeed, MariaDB 12.3.4, 16 migrasi mutakhir; PHP web produksi 8.3.38.
- Vercel: proyek **`sambang70`** (situs Next.js lama) **jangan dihapus**: masih melayani alihan `teknikcivilits70th.com`/`www.teknikcivilits70th.com` → `www.tekniksipilits70th.com` (baris `www` di proyek dibiarkan, status "Invalid Configuration" wajar) dan dibutuhkan untuk rollback.

---

## 4. Keputusan penting yang sudah diambil

| Topik | Keputusan |
|---|---|
| Login Google | Hanya untuk staf admin (bukan pengunjung) |
| QR Bukber | Individu dan kelompok, dikirim lewat WhatsApp dan email, data dari impor XLSX/CSV maupun input manual |
| Ambang cakupan CI | Tetap 80%; tidak diturunkan, ditambah tes |
| Peta | Peta Google asli langsung tampil (bukan klik-untuk-memuat) |
| Teks resmi logo | Disimpan di tabel `settings` sehingga admin bisa merevisi; migrasi tidak menimpa isian admin |
| 2FA admin | Dimatikan secara bawaan atas keputusan pengguna (saklar `feature.two_factor`); disarankan dinyalakan lagi |
| Arsitektur domain | Website addon terpisah + salin `webroot`; aplikasi/`.env`/DB satu. DNS tetap di Vercel (jangan pindah nameserver ke Hostinger: record email akan hilang) |
| Domain produksi | `www` kanonik; apex dialihkan ke `www` oleh aplikasi |
| Cutover | Dikerjakan sore hari (lalu lintas situs kecil); jam sepi tidak kritis, yang penting ada waktu 1,5 jam tanpa terburu-buru |

---

## 5. Rollback cutover (bila perlu, masih berlaku)

1. Vercel DNS: hapus dua record A (apex dan `www`).
2. Proyek `sambang70` → Settings → Domains → **Add Existing** `tekniksipilits70th.com` → *Redirect to* `www.tekniksipilits70th.com` (308); ALIAS apex dibuat ulang otomatis.
3. SSH: `cp -p ~/its70/stagits-its70/config/.env.sebelum-cutover ~/its70/stagits-its70/config/.env`, lalu hapus cache.

---

## 6. Pekerjaan terbuka / langkah berikutnya (urut prioritas)

1. **Putuskan 2FA admin** (saran: nyalakan di Admin › Pengaturan sebelum situs dipromosikan). Pastikan semua email staf yang memakai login Google ada di Google Cloud › Audience › Test users.
2. **Bersihkan data uji** sebelum undangan Bukber asli dikirim: undangan/pindaian uji, calon sponsor uji, berita/galeri contoh. Pertahankan akun Super Admin asli, agenda, panitia, pengaturan; audit log tidak dihapus. Daftar spesifik harus disetujui pengguna dulu.
3. **Kredit desainer logo:** menunggu persetujuan menampilkan "Karya Ari Anggia Ritonga" + keterangan (mis. angkatan). Caranya: isi nama di Admin › Identitas Logo, nyalakan "Kredit pencipta logo" di Pengaturan.
4. **Google Search Console:** daftarkan `https://www.tekniksipilits70th.com` + `sitemap.xml`.
5. **Setelah stabil ±1 minggu:**
   - hapus `config/.env.sebelum-cutover` di server dan salinan `env` + dump SQL di komputer pengguna (berisi rahasia);
   - hapus redirect URI staging di Google Cloud;
   - naikkan TTL DNS ke 3600;
   - karena produksi sudah PHP 8.3: naikkan `laminas-diactoros` ke 3.10.x, hapus batas `<3.10` di `composer.json` dan aturan di `.github/dependabot.yml`; pasang lewat paket (`composer install` di build), jalankan CI.
6. Data yang masih TODO: jam dan lokasi tiap agenda; gelar panitia; unggah PDF proposal; SMTP dan cron `outbox_send`; perintah pembersihan data sesuai retensi 2 tahun; halaman `/verifikasi` sertifikat (URL lama situs Next.js; kini 404); gambar Civil Run resolusi tinggi (≥1600px); tinjauan hukum teks privasi; uji di perangkat nyata (Safari/Firefox); atur SPF/DKIM bila situs mengirim email dari domain ini.
7. Mockup booth dari desainer bertuliskan "EXIBITION" (benar: *Exhibition*): minta revisi bila dipakai untuk cetak.
8. Opsional: unggah pembaruan hanya ke folder publik baru; hapus berkas `default.php.hostinger-asli` dan `default.php.bak` di folder publik baru bila ingin rapi (tidak berbahaya).

**Langkah terakhir yang sedang dikerjakan:** pindah domain selesai, terverifikasi, dan sudah di-merge ke `main`. Yang menunggu hanya keputusan pengguna: **2FA admin**, **pembersihan data uji**, dan **kredit desainer**.

---

## 7. Cara memulai di chat baru

Tempel isi file ini, lalu tulis permintaan baru. Contoh:

> "Lanjutkan proyek ITS-70 sesuai handoff.md. Repo `mpa-it/ITS-70`, cabang `claude/stoic-allen-fowytd` (sinkronkan dulu dengan `origin/main`). Produksi: www.tekniksipilits70th.com. Tugas berikutnya: …"
