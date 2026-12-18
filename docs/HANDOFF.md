# HANDOFF: Website "Goes to 70th Teknik Sipil ITS" (1957–2027)

> Ringkasan untuk melanjutkan di chat baru. Status per **18 Des 2026**.
> Seluruh kode ada di GitHub `mpa-it/ITS-70`. Dokumen lengkap ada di `docs/SERAH-TERIMA.md` (baca file itu dulu bila butuh detail).

---

## 1. Tujuan utama

Membangun ulang situs resmi peringatan 70 tahun Teknik Sipil ITS untuk panitia: profesional, aman, cepat, dan mudah dikelola.

- **Stack:** CakePHP 5.4 + MySQL/MariaDB di **Hostinger shared hosting**. Hanya `webroot/` yang publik. Tidak memakai Node/Prisma/Supabase di produksi.
- **Produksi (sejak 18 Des 2026):** `https://www.tekniksipilits70th.com`. `https://stagits.multipowerabadi.co.id` hanya mengalihkan ke produksi.
- **Domain akhir (nanti):** `https://www.tekniksipilits70th.com`. Runbook pindah domain ada di `docs/SERAH-TERIMA.md` bagian 5.

---

## 2. Aturan kerja yang disepakati (wajib dipatuhi)

### Bahasa & gaya
- Semua teks situs dan semua jawaban dalam **Bahasa Indonesia** yang jelas, profesional, dan tidak bertele-tele.
- Jawab seperti penasihat strategis CEO: data → akar masalah → risiko → rekomendasi → langkah konkret.
- **Jujur soal hasil uji:** jangan pernah klaim lulus bila gagal, dan jangan klaim "tanpa bug".
- **Jangan menebak data faktual** (gelar, tanggal, jam, nomor rekening, angka). Tandai TODO atau tanyakan.

### Identitas visual
- Teks logo harus identik di mana pun: **"TEKNIK SIPIL ITS"**, **"1957 - 2027"**, **"SAMBUNG RASA SAMBANG KAMPUS"**.
- **Tidak ada fitur sayembara.** Sayembara Logo dan Soft Launching hanya tampil sebagai agenda riwayat berstatus "Selesai".

### Keamanan & data
- Standar: OWASP/ASVS L2, Argon2id, 2FA TOTP untuk Super Admin/Admin (kini di balik saklar `feature.two_factor`, bawaan mati sejak 18 Des 2026 atas keputusan pengguna), RBAC *deny-by-default*, CSRF, `_accessible` ketat, CSP tanpa inline style/script, audit log tak bisa diubah, dan migrasi idempoten yang **tidak pernah menghapus data**.
- **Jangan pernah meng-commit rahasia** (`.env`, `app_local.php`, API key), data pribadi (KTP, rekening, daftar peserta), atau dump DB.
- Pengguna **tidak boleh mengirim isi `.env` atau secret Google ke chat**.
- Data sayembara (KTP, rekening, catatan juri) **tidak dimigrasikan**.
- Jangan menjalankan seeder di produksi, jangan memanggil endpoint cron produksi, dan jangan mengirim email massal otomatis.

### Git & alur kerja
- Kerja di cabang **`claude/stoic-allen-fowytd`**. **Jangan membuat PR dan jangan mengubah `main`** kecuali diminta. Pengguna sendiri yang merge lewat Create pull request → Merge.
- Setelah push, buktikan remote = lokal (`git rev-parse HEAD FETCH_HEAD`). Bila push ditolak: fetch lalu merge, **jangan force-push**.
- Commit diakhiri trailer `Co-Authored-By` dan `Claude-Session` (lihat contoh di `git log`).
- Berhenti dan minta persetujuan di setiap gerbang atau perubahan besar.
- CI wajib hijau sebelum menyarankan merge: PHPCS **tanpa `-n`**, PHPStan **2.4.0** level 8, PHPUnit dengan cakupan baris **≥ 80%**, migrasi dua kali, E2E, gitleaks.

### Deploy ke Hostinger (WAJIB lewat SSH, JANGAN "replace folder" di File Manager)

Penggantian folder lewat File Manager pernah menyebabkan error 500 karena `src/` dan `config/.env` ikut terhapus.

- Aplikasi: `~/its70/stagits-its70/` (rahasia di `config/.env`)
- Folder publik AKTIF: `~/domains/tekniksipilits70th.com/public_html/` (folder `stagits` lama = arsip, jangan diisi pembaruan)

```bash
cd ~/its70/stagits-its70 && unzip -o -q NAMA-app.zip && rm NAMA-app.zip
```

```bash
cd ~/domains/tekniksipilits70th.com/public_html && unzip -o -q NAMA-web.zip && rm NAMA-web.zip
```

```bash
cd ~/its70/stagits-its70 && /opt/alt/php83/usr/bin/php bin/cake.php migrations migrate && /opt/alt/php83/usr/bin/php bin/cake.php schema_cache clear && rm -rf tmp/cache/views/* tmp/cache/persistent/*
```

---

## 3. Yang sudah selesai (ringkas)

- **Gerbang 1–7 dan Fase A–F** selesai: fondasi, desain, fitur publik dan admin, keamanan, deploy staging, dan gerbang mutu akhir. Fase F mencapai Lighthouse mobile A11y/BP/SEO 100 dan Performance 90–96.
- **Halaman publik:** Beranda (video kampus di balik selubung putih), Agenda (status selesai/berlangsung/berikutnya, banner, progress), Berita, Galeri, Identitas Logo, Sponsorship, Panitia, Privasi.
- **Admin:**
  - Agenda, Konten, Berita/Galeri, Panitia, Sponsorship (calon sponsor, etalase, proposal, outbox), Pengaturan (saklar fitur), Akun staf, Audit log.
  - **Info Sistem** (`/admin/sistem`, khusus Super Admin): versi PHP web, ekstensi, migrasi.
- **Login Google** untuk staf (OIDC + PKCE). Kredensial masih kosong di `.env`.
- **Civil Bukber:**
  - Undangan QR individu/kelompok dengan kuota.
  - Pemindai kamera untuk banyak petugas, check-in atomik dan idempoten.
  - Peran **petugas** yang tidak melihat data kontak.
  - RSVP publik dimatikan secara bawaan.
- **Efek kedalaman** (glass/neumorphic/3D) di balik saklar `feature.depth`, dengan zip cadangan tampilan.
- **CI dirapikan:** cakupan 83%, PHPStan dinaikkan ke 2.4.0 (versi 2.1.17 keliru membaca CakePHP 5.4), Dependabot mengabaikan `laminas-diactoros` 3.10+.
- **Hero beranda:** selubung putih ditipiskan di bagian tepi. Kontras teks diukur pada 16 frame video asli, semua ≥ 4,5:1. Di tablet (≤1020px) tetap memakai selubung lama.
- **Identitas Logo** memakai konten resmi desainer "The Connecting Span":
  - Filosofi dan makna elemen diisi lewat migrasi `20261224000001`, yang hanya mengisi kolom kosong.
  - 7 elemen, termasuk "Irisan 7 dan 0".
  - Tabel keterkaitan tema, sketsa proses perancangan, dan mockup penerapan.
  - Palet resmi: Biru ITS `#013880`, Sekunder `#045CAE`, Highlight `#49AFF7`, lengkap dengan CMYK. Porsi pada logo 63,9 / 29,4 / 6,7%.
  - Huruf logo: **Inter** (Black dan Medium Italic). Situs memakai Montserrat, Inter, dan Cinzel.
- **Peta lokasi:**
  - Peta Google asli tersemat dengan kueri **"Departemen Teknik Sipil FTSPK ITS"**. Kueri alamat panjang ternyata tidak menemukan satu titik pasti.
  - CSP `frame-src` hanya `www.google.com` dan `maps.google.com`.
  - Kebijakan privasi sudah diperbarui. Keputusan ini mengubah Gerbang 2/7 atas permintaan panitia.

### Status repo & server terakhir
- `main` sudah memuat semuanya sampai commit `acb7352` (lewat PR #19). CI hijau.
- Staging sudah terpasang dan terverifikasi sampai `acb7352`: peta, privasi, Identitas Logo, dan migrasi teks logo.
- Server: PHP web **8.2.36** (LiteSpeed), MariaDB 12.3.4, 9/9 ekstensi aktif, 16 migrasi mutakhir.

---

## 4. Keputusan penting yang sudah diambil

| Topik | Keputusan |
|---|---|
| Login Google | Hanya untuk staf admin (bukan pengunjung) |
| QR Bukber | Individu dan kelompok, dikirim lewat WhatsApp dan email, data dari impor XLSX/CSV maupun input manual |
| Ambang cakupan CI | Tetap 80%; tidak diturunkan, ditambah tes |
| `laminas-diactoros` | Tetap `<3.10` karena versi 3.10 butuh PHP 8.3, sedangkan server masih 8.2 |
| Peta | Peta Google asli langsung tampil (bukan klik-untuk-memuat) |
| Teks resmi logo | Disimpan di tabel `settings` sehingga admin bisa merevisi; migrasi tidak menimpa isian admin |

---

## 5. Pekerjaan terbuka / langkah berikutnya

1. **Kredit desainer logo:** menunggu persetujuan untuk menampilkan "Karya Ari Anggia Ritonga" beserta keterangannya (misalnya angkatan). Cara menampilkan: isi nama di Admin › Identitas Logo, lalu nyalakan "Kredit pencipta logo" di Pengaturan.
2. **Upgrade PHP ke 8.3** sebelum 31 Des 2026 (dukungan keamanan PHP 8.2 berakhir):
   - Pengaturan berlaku untuk **semua website di paket hosting**, termasuk situs perusahaan.
   - Turun versi hanya bisa dilakukan dalam sesi login yang sama.
   - Cek hasilnya di **Admin › Info Sistem** sebelum logout.
   - Setelah berhasil: naikkan `laminas-diactoros` ke 3.10.x, lalu hapus batas `<3.10` di `composer.json` dan aturan di `.github/dependabot.yml`.
   - Prosedur lengkap ada di `docs/PANDUAN-HOSTINGER-STAGING.md` bagian "Naik ke PHP 8.3".
3. Mockup booth dari desainer bertuliskan "EXIBITION" (ejaan benar: *Exhibition*). Minta revisi ke desainer bila gambar itu dipakai untuk cetak.
4. Data yang masih TODO:
   - Jam dan lokasi tiap agenda.
   - Gelar panitia.
   - Unggah PDF proposal.
   - SMTP dan cron `outbox_send`.
   - Kredensial Google OAuth.
   - Perintah pembersihan data sesuai retensi 2 tahun.
   - Halaman `/verifikasi` sertifikat.
   - Gambar Civil Run resolusi tinggi (≥1600px).
   - Tinjauan hukum teks privasi.
   - Uji di perangkat nyata (Safari/Firefox).
   - Pindah domain dan pembersihan data uji.

**Langkah terakhir yang sedang dikerjakan:** semua permintaan sudah selesai dan terpasang di staging. Yang menunggu hanya keputusan pengguna soal **kredit desainer** (poin 1) dan pelaksanaan **upgrade PHP 8.3** (poin 2).

---

## 6. Cara memulai di chat baru

Tempel isi file ini, lalu tulis permintaan baru. Contoh:

> "Lanjutkan proyek ITS-70 sesuai handoff.md. Repo `mpa-it/ITS-70`, cabang `claude/stoic-allen-fowytd`. Tugas berikutnya: …"
