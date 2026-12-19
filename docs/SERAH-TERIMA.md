# Serah Terima · Situs Goes to 70th Teknik Sipil ITS

Dokumen pegangan panitia & pengelola teknis. Status per **16 Desember 2026** (Fase F, gerbang mutu akhir).
**Produksi: `https://www.tekniksipilits70th.com`** (dipindah 18 Des 2026). Alamat lama `https://stagits.multipowerabadi.co.id` kini hanya mengalihkan (302) ke domain produksi.

---

## 1. Ringkasan sistem

| Bagian | Isi |
|---|---|
| Teknologi | CakePHP 5 + MySQL/MariaDB di Hostinger (shared hosting), PHP 8.2+ |
| Folder aplikasi (privat) | `~/its70/stagits-its70/` (kode, `config/.env`, `logs/`, `tmp/`) |
| Folder publik (AKTIF) | `~/domains/tekniksipilits70th.com/public_html/` (css, js, gambar, `index.php`, `.htaccess`, `app-root.txt`). Folder lama `~/domains/multipowerabadi.co.id/public_html/stagits/` hanya arsip: **jangan unggah pembaruan ke sana** |
| Rahasia | **hanya** di `config/.env` di server (tidak pernah di repo/zip) |
| Repo | `mpa-it/ITS-70`, cabang kerja `claude/stoic-allen-fowytd` |

**Halaman publik:** Beranda, Agenda (+rincian & berkas kalender), Berita, Galeri (muncul otomatis bila ada isi), Identitas Logo,
Sponsorship (+formulir), Susunan Panitia, Kebijakan Privasi, undangan pribadi `/u/{kode}`, pendaftaran Civil Bukber `/bukber/daftar` (bila diaktifkan).

**Panel admin** `/admin` (tombol kunci di header situs):

| Peran | Akses | 2FA (bila saklar menyala) |
|---|---|---|
| Super Admin | semua, termasuk Akun Staf, Proposal, Audit Log, nilai rekening | wajib |
| Admin | agenda, undangan Bukber & pemindai, panitia, konten, berita/galeri, identitas logo, sponsorship, pengaturan | wajib |
| Medkom | Kalender Konten (lihat, ubah, ubah status, ekspor, impor, sinkronkan; **tanpa** hapus, arsip, tampilan Arsip, templat Excel, tambah satu per satu, dan Pilar & PIC), Berita & Galeri (berita masuk "Siap ditinjau") | tidak |
| Medkom ITS | **Hanya** Kalender Konten, dan hanya konten yang PIC-nya ditautkan ke akunnya: lihat, ubah (PIC tidak bisa diganti), ubah status, ekspor milik sendiri. Tanpa impor/sinkron/hapus/arsip, tanpa Berita/Galeri. Konten PIC lain dijawab 404. Tautan akun ke PIC diatur Admin di Kalender Konten → Pilar & PIC. Akun yang belum ditautkan tidak melihat konten apa pun | tidak |
| Petugas Check-in | **hanya** layar Pindai QR (tanpa no. WA/email tamu) | tidak |

Masuk: email + kata sandi, atau **Masuk dengan Google** (hanya email staf terdaftar).

**Verifikasi dua langkah (autentikator) dimatikan secara bawaan** sejak 18 Des 2026 atas keputusan panitia. Super Admin dapat menyalakannya kembali di Admin › Pengaturan › "Verifikasi dua langkah (autentikator) saat masuk admin". Admin biasa tidak bisa mengubah saklar ini. Data autentikator yang sudah terdaftar tetap tersimpan, jadi staf yang pernah mendaftar tidak perlu mendaftar ulang. Rekomendasi: nyalakan lagi sebelum pindah ke domain akhir.

---

## 2. Pekerjaan rutin panitia

### Agenda
Admin › Agenda › Ubah: judul, tanggal mulai/selesai, waktu, lokasi, uraian, **banner** (≥1200 px; bawaan sudah terpasang).
Status *Akan Datang / Sedang Berlangsung / Selesai* dan bar kemajuan dihitung otomatis dari tanggal (WIB).
**Jangan menebak** waktu/lokasi: biarkan "Diumumkan panitia" sampai pasti.

### Kalender Konten: impor vs sinkronkan
- **Impor** (Admin › Kalender Konten › Impor) hanya **menambah** baris baru; baris dengan tanggal+judul sama dilewati, tidak ditimpa.
- **Arsip** (Super Admin + Admin): "Arsipkan" per konten, atau massal sampai tanggal tertentu (Kalender Konten › Arsip) untuk memulai kalender baru. Arsip tidak tampil di kalender/daftar/ekspor/sinkron, tetap tersimpan, dan bisa dikembalikan. Tab "Terhapus" menampung konten yang dihapus (hapus-lunak) dan bisa dipulihkan. Konten arsip tetap mengunci kunci impor, jadi mengimpor ulang kalender lama tidak membuat salinan.
- **Templat Excel** (Super Admin + Admin): tombol "Templat Excel" mengunduh XLSX kosong dengan kolom yang dikenali Impor, validasi status, dan lembar Petunjuk (status, kode kanal, pilar & PIC saat ini). Alur kalender baru: Arsipkan kalender lama → unduh templat → isi → Impor.
- **Sinkronkan** (Admin › Kalender Konten › Sinkronkan; Super Admin, Admin, Medkom): unggah XLSX/CSV terbaru, lihat perbedaan (nilai lama → baru), centang yang diterapkan. Mencakup tambah, perbarui (status, PIC, tautan, dst.), **ubah judul** (satu baris berkas + satu konten panel yang tak berpasangan pada tanggal yang sama), dan **sembunyikan** konten yang tak ada di berkas (hapus-lunak, tidak dicentang sejak awal). Perubahan berisiko (mengosongkan isian, menurunkan status dari Terbit) juga tidak dicentang. Hanya kolom yang ada di berkas yang dibandingkan. Konten yang berubah sejak pratinjau dilewati. Tercatat di audit log (`konten.synced`, `konten.updated`, `konten.deleted`). **Ekspor cadangan database dulu** sebelum menerapkan banyak baris.

### Berita & Galeri
Medkom menulis → Admin menerbitkan. Foto otomatis diperkecil dan **data lokasi (GPS) dihapus**.
Pastikan ada izin dari orang yang terlihat jelas di foto (UU PDP).

### Sponsorship
Calon Sponsor (status pipeline) → Etalase Sponsor (logo tayang di beranda/agenda sesuai paket).
"Sembunyikan" = turun sementara; "Hapus" = permanen dengan mengetik ulang nama sponsor.

### Identitas Logo
Admin › Identitas Logo: **makna resmi** logo dan makna elemen 1–4 (angka 7, angka 0, irisan, dua lengkungan) sudah diisi awal dari dokumen desainer "The Connecting Span" lewat migrasi `20261224000001` (hanya mengisi yang kosong; isian admin tidak ditimpa). Ubah hanya bila ada revisi resmi. Kredit pencipta logo tampil bila "Kredit pencipta logo" dinyalakan di Pengaturan dan nama diisi.

### Pengaturan (saklar fitur)
Kredit pencipta logo · Aturan ruang bebas logo · **Pendaftaran Civil Bukber di situs** · **Efek kedalaman** (kaca/neumorfik/3D; matikan = tampilan sebelumnya) · Verifikasi sertifikat (biarkan mati).

---

## 3. Civil Bukber: undangan QR & check-in

### Sebelum acara (H-14 s.d. H-1)
1. Admin › **Undangan Bukber** › *Impor* daftar tamu (XLSX/CSV: Nama, Angkatan, No WA, Email, Jumlah) atau *Tambah* satu per satu.
   Jumlah > 1 otomatis menjadi undangan **kelompok/keluarga** (1 QR untuk beberapa orang, boleh datang bertahap).
2. (Opsional) nyalakan **Pendaftaran Civil Bukber di situs**; pendaftar masuk status *Menunggu* → Setujui/Tolak.
3. Kirim undangan: tombol **Kirim via WhatsApp** (pesan siap kirim) atau email (setelah SMTP aktif).
4. Buat akun **Petugas Check-in** (Akun Staf) untuk setiap petugas pintu.
5. **Gladi H-1**: setiap petugas masuk di ponselnya, buka *Pindai QR*, izinkan kamera, beri nama perangkat (mis. "Gerbang A"),
   lalu pindai 2–3 undangan uji. Setelah gladi, *koreksi* jumlah hadir undangan uji atau hapus undangan uji.

### Hari-H
- Perorangan: QR terbaca → **langsung masuk** (layar hijau + bunyi).
- Kelompok: tampil sisa kuota → **satu ketukan** "Masukkan N orang" (opsi "langsung semua sisa" untuk antrean ramai).
- Layar **merah** = jangan izinkan masuk tanpa panitia inti: QR sudah terpakai penuh, dicabut, belum disetujui, atau bukan undangan.
- HP tamu mati / QR rusak: **Cari tanpa QR** (nama, kode BK-xxxxx, atau angkatan).
- Sinyal putus: tekan **Coba lagi**, tidak akan terhitung dua kali.
- Beberapa petugas boleh memindai bersamaan; kuota dijaga server (teruji: 60 pindaian serentak untuk kuota 20 → tepat 20 masuk).
- Pantau angka hadir & 12 pindaian terakhir di layar pemindai atau Admin › Undangan Bukber (dimuat ulang otomatis).

### Antisipasi
- Siapkan **daftar cetak** (Ekspor CSV) dan satu meja panitia inti untuk kasus khusus.
- Tautan undangan tersebar ke orang lain → buka undangan › **Ganti kode QR** (QR lama langsung mati) › kirim ulang.
- Salah hitung → buka undangan › **Koreksi: kurangi jumlah hadir** (tercatat di riwayat).

---

## 4. Operasional teknis

### Memasang pembaruan (WAJIB dengan `unzip -o`)
Jangan pernah mengganti folder lewat File Manager ("replace folder" menghapus berkas lain dan pernah menyebabkan error 500).
```
cd ~/its70/stagits-its70 && unzip -o -q PAKET-app.zip && rm PAKET-app.zip
cd ~/domains/tekniksipilits70th.com/public_html && unzip -o -q PAKET-web.zip && rm PAKET-web.zip
cd ~/its70/stagits-its70 && /opt/alt/php83/usr/bin/php bin/cake.php migrations migrate && /opt/alt/php83/usr/bin/php bin/cake.php schema_cache clear && rm -rf tmp/cache/views/* tmp/cache/persistent/*
```
Migrasi aman diulang dan tidak pernah menghapus data. `schema_cache clear` **wajib** setelah migrasi.

### Cron (setelah SMTP diatur)
hPanel › Advanced › Cron Jobs, tiap 5 menit:
`/opt/alt/php83/usr/bin/php ~/its70/stagits-its70/bin/cake.php outbox_send`
(Email tidak dapat ditarik kembali; outbox mengirim satu kali per pesan.)

### Cadangan
- hPanel › Backups: unduh **backup database** sebelum setiap pembaruan besar dan sebelum hari-H Bukber.
- Simpan salinan `config/.env` di pengelola kata sandi (bukan di chat/dokumen bersama).

### Perintah darurat (SSH)
- Lupa 2FA: `php bin/cake.php reset_2fa email@staf --ya`
- Super Admin baru: `php bin/cake.php create_super_admin`
- Log error: `tail -n 60 logs/error.log`

### Peta lokasi (Google Maps)
Bagian Lokasi di beranda menanam peta Google (tanpa API key) dengan kueri nama tempat resmi **"Departemen Teknik Sipil FTSPK ITS"**
(`Site::MAPS_EMBED`; tombol "Petunjuk arah" & "Buka di Google Maps" memakai kueri yang sama). Kueri alamat panjang tidak dipakai karena
Google tidak menemukan satu titik pasti. CSP hanya mengizinkan bingkai dari `www.google.com` dan `maps.google.com`. Peta dimuat *lazy*
dan menghubungkan peramban pengunjung ke Google (dapat memasang cookie Google); hal ini disebut di Kebijakan Privasi bagian 2.
Ini mengubah keputusan Gerbang 2/7 (dulu peta sengaja tidak ditanam) atas permintaan panitia (Des 2026).

### Login Google
Google Cloud Console › OAuth client (Web), redirect URI:
`https://stagits.multipowerabadi.co.id/admin/masuk/google/kembali` dan `https://www.tekniksipilits70th.com/admin/masuk/google/kembali`.
Isi `GOOGLE_CLIENT_ID` & `GOOGLE_CLIENT_SECRET` di `config/.env`. Tanpa keduanya, tombol tidak tampil.

---

## 5. Pindah ke `https://www.tekniksipilits70th.com`
Runbook lengkap bertahap (dengan dry-run, cutover, pemantauan, rollback): **`docs/PINDAH-DOMAIN.md`**. Ringkas:
DNS domain dikelola di **Vercel DNS** dan domain itu **masih melayani situs lama**; ada record **MX** yang tidak boleh diubah. Di server
`config/.env`: `APP_FULL_BASE_URL=https://www.tekniksipilits70th.com`, hapus `APP_STAGING`, tambah `APP_ALIAS_HOSTS=stagits.multipowerabadi.co.id`
(apex dialihkan otomatis ke www). Tambahkan redirect URI baru di Google Cloud Console. Kirim undangan Bukber **setelah** pindah domain.

---

## 6. Hasil uji akhir (Fase F)
- PHPUnit **143 tes** lolos · PHPStan level 8: 0 · PHPCS: 0 · `composer audit`: 0 kerentanan.
- E2E 146 pemeriksaan: 0 gagal. Crawl 26 halaman publik + seluruh menu admin × 3 lebar (390/834/1440): 0 error konsol/CSP, 0 luapan, 0 status error.
- axe (WCAG): 0 pelanggaran setelah animasi selesai.
- Lighthouse ponsel (simulasi 4G lambat, dengan gzip + cache seperti Hostinger): Performa 90–96, Aksesibilitas 100, Praktik Terbaik 100, SEO 100.
- Keamanan: 76 rute admin × GET/POST tanpa login → semua ditolak; API pemindai tanpa sesi/CSRF → 403; header CSP/HSTS/XFO/nosniff aktif.
- Check-in: uji serbu MariaDB (60 serentak/kuota 20 → 20; 36 kiriman ulang → 1); uji kamera Chromium end-to-end.

**Belum diuji (keterbatasan lingkungan):** Safari/Firefox nyata (hanya audit kompatibilitas kode), kamera ponsel fisik (iPhone/Android),
login Google dengan kredensial asli, pengiriman email nyata (SMTP belum ada).

---

## 7. Hal terbuka (perlu keputusan/aksi panitia)
| # | Hal | Siapa |
|---|---|---|
| 1 | Waktu & lokasi pasti tiap agenda (saat ini "Diumumkan panitia"); lokasi Sayembara Logo perlu dikonfirmasi | Panitia |
| 2 | Selesai: makna resmi logo dari dokumen desainer. Sisa: konfirmasi kredit pencipta (nama & keterangan) sebelum dinyalakan | Panitia |
| 3 | Gelar 6 anggota panitia yang belum lengkap | Sekretariat |
| 4 | Telaah hukum teks Kebijakan Privasi (sudah mencakup undangan Bukber & login Google staf) | Panitia/hukum |
| 5 | Unggah PDF proposal sponsorship (Admin › Proposal) | Super Admin |
| 6 | SMTP & cron `outbox_send` (email undangan/tanda terima) | Pengelola teknis |
| 7 | Kredensial Google OAuth di `.env` | Pengelola teknis |
| 8 | Perintah pembersihan data otomatis sesuai retensi 2 tahun (belum ada; sementara hapus manual) | Pengembang |
| 9 | Halaman `/verifikasi` sertifikat (butuh kunci publik & format kode resmi) | Panitia |
| 10 | Gambar Civil Run resolusi rendah (642 px) → unggah ≥1600 px | Medkom |
| 11 | PHP web di Hostinger masih 8.2 (berjalan normal; 8.3 disarankan). Ikuti "Naik ke PHP 8.3" di panduan Hostinger; periksa hasilnya di **Sistem → Info Sistem** | Pengelola teknis |
| 12 | Pindah domain + bersihkan data uji (bagian 5) | Pengelola teknis |
