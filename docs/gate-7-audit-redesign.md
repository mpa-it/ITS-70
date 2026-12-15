# Gerbang 7 · Audit menyeluruh & rencana redesign (publik + admin)

Tanggal audit: 15 Desember 2026. Sumber: situs lama https://www.tekniksipilits70th.com (dirender penuh dengan
Chromium, 12 halaman publik; halaman admin lama hanya dari tangkapan layar Bapak karena memerlukan login),
situs baru di branch `claude/stoic-allen-fowytd` (semua template publik & admin dibaca, halaman dirender desktop & mobile).

Status: **rencana, belum diimplementasikan.** Menunggu persetujuan dan jawaban atas keputusan di bagian 6.

---

## 1. Ringkasan untuk pengambil keputusan

| Area | Kondisi sekarang | Penilaian jujur |
|---|---|---|
| Halaman publik | 7 halaman, desain "Span" konsisten, lolos uji aksesibilitas otomatis | Rapi secara visual, tetapi **substansi lebih tipis dari situs lama** di beberapa tempat (tabel benefit sponsor, lokasi/peta, countdown di hero, kontak). Beberapa halaman memakai pola yang sama berulang (phero + foto lengkung + teks). |
| Panel admin | 12 layar, rata-rata **10–30 baris template** | **Seadanya.** Hanya tabel + form. Tidak ada ringkasan data, pencarian, filter, tampilan kalender, aksi cepat, konfirmasi, maupun status kosong. Kalender Konten jauh di bawah versi lama. |
| Berita & galeri | Tidak ada di situs lama maupun baru | Fitur **baru**, bukan fitur yang hilang. Perlu keputusan (lihat 6.1). |
| Fungsi & keamanan | 101 uji unit, 120 cek E2E, RBAC, 2FA, CSRF, CSP, audit log | Fondasi kuat. Redesign **tidak menyentuh** alur bisnis, rute, atau aturan keamanan. |

Akar masalah: pada Gerbang 1 admin disepakati "versi ringan" untuk mengejar rilis publik. Hasilnya fungsional,
tetapi tidak pernah dirancang sebagai produk. Ini keputusan cakupan, bukan kelalaian teknis; sekarang saatnya diperbaiki.

## 2. Evaluasi situs lama

### 2.1 Peta halaman lama
`/` · `/agenda/{10 slug}` · `/sponsorship` · `/panitia` · `/privasi` · `/verifikasi` · `/logo` (sayembara) ·
`/logo/panduan` · `/logo/brand-kit` · `/masuk` (login peserta) · `/akun` · admin (Kalender Konten, Sayembara Logo, Email & Outbox, dll.)

### 2.2 Yang dikerjakan baik oleh situs lama (perlu dipertahankan/ditiru)
1. **Hero dengan countdown** (hari/jam/menit/detik) menuju Civil Reunion, langsung terlihat.
2. **Linimasa berbentuk jembatan zig-zag 10 node**, ikon per agenda, label tahun 2026/2027.
3. **Detail agenda**: countdown per agenda, panel "Rangkaian 70th" (daftar semua agenda), sponsor strip, narahubung.
4. **Sponsorship lengkap**: piramida paket (7 tingkat + harga), **tabel benefit ±20 baris** dalam 3 kelompok
   (Digital, Acara & Cetak, Apresiasi), komitmen UU PDP, "Sponsor yang telah bergabung", formulir minat.
5. **Kontak kaya**: kartu penyelenggara, WhatsApp + jam layanan (09.00–17.00 WIB), email, ikon media sosial,
   tombol verifikasi e-sertifikat.
6. **Lokasi**: peta Departemen Teknik Sipil ITS + "Buka Petunjuk Arah" / "Buka di Google Maps".
7. **Tombol mengambang** "Tanya kami" / "Hubungi kami".
8. **Panitia** dengan angkatan (mis. S-39) dan keterangan "Departemen bersama Komisariat Alumni (ALSITS)".
9. **Admin Kalender Konten**: kartu statistik (total, % terbit, belum terbit, lewat tanggal), pencarian teks,
   filter pilar/status/PIC, tampilan **Kalender bulanan ↔ Daftar**, chip format (REELS/FEED), arsip ide,
   ekspor & impor data, sinkron otomatis, jam WIB di header, sidebar berikon.

### 2.3 Kelemahan situs lama (jangan ditiru)
- Font serif emas di atas foto gelap kurang terbaca; teks kecil abu di atas navy.
- Navigasi mengambang menutupi konten saat menggulir (terlihat di tangkapan layar).
- Peta Google tertanam = cookie pihak ketiga (bertentangan dengan semangat UU PDP di halaman privasi).
- Banyak tautan ke fitur sayembara/peserta yang sudah tidak relevan.

## 3. Audit situs baru

### 3.1 Halaman publik

| Halaman | Temuan | Prioritas |
|---|---|---|
| Beranda | Countdown hanya di seksi bawah, bukan di hero. Tidak ada seksi kontak lengkap/lokasi. Seksi "Tema" memiliki **cacat kontras**: paragraf lead memakai warna teks gelap di atas navy (tidak tertangkap axe karena saat diuji elemen masih transparan oleh animasi). | Tinggi |
| Agenda (daftar) | Tidak ada halaman `/agenda` tersendiri (hanya seksi beranda). Lokasi masih "Diumumkan panitia" untuk 7 dari 8 agenda (data, bukan desain). | Sedang |
| Detail agenda | Pola sama untuk 8 agenda; tidak ada countdown per agenda, tidak ada ikon agenda, tidak ada sponsor strip. "Tentang agenda" pendek karena data uraian belum diisi. | Sedang |
| Sponsorship | **Tabel benefit hanya 4 baris** (lama ±20). Tidak ada visual tingkatan paket, tidak ada "Sponsor yang telah bergabung", tidak ada komitmen UU PDP di dekat tabel. Hero tanpa paragraf pengantar. | **Tinggi** (substansi hilang) |
| Panitia | Isi sesuai; tampil sebagai daftar panjang tanpa hierarki visual Ketua/Wakil. | Rendah |
| Identitas Logo | Cukup; makna logo masih TODO (data). | Rendah |
| Privasi | Teks draf; perlu tinjauan hukum (bukan desain). | Rendah |
| Global | Tidak ada tombol WhatsApp mengambang, tidak ada halaman 404 bergaya situs, footer belum memuat jam layanan. | Sedang |

### 3.2 Panel admin (temuan UX)

| Masalah | Dampak bagi admin |
|---|---|
| Dashboard hanya sapaan + tautan | Tidak tahu apa yang perlu dikerjakan hari ini (lead baru, konten lewat tanggal, email gagal). |
| Kalender Konten hanya tabel + filter berupa tautan | Tidak bisa melihat sebaran konten per bulan; tidak ada pencarian, pilar, PIC, format; perlu 3–4 klik untuk menambah satu ide. |
| Tidak ada pencarian/filter/paginasi di tabel sponsor, audit, outbox | Data akan sulit dikelola saat bertambah. |
| Aksi "Sembunyikan" tanpa konfirmasi, tombol besar di setiap baris | Risiko salah klik; tabel terasa berat. |
| Status ditampilkan sebagai teks polos ("ya/tidak", "AKTIF/mati") | Sulit dipindai cepat. |
| Form satu kolom panjang tanpa pengelompokan & bantuan | Lambat diisi, tidak jelas mana wajib. |
| Pengaturan menampilkan nama teknis (`feature.verifikasi`) | Tidak dipahami pengguna non-teknis. |
| 2FA tanpa kode QR & kode cadangan | Onboarding staf sulit; risiko terkunci. |
| Tidak ada status kosong (empty state) yang memandu | Halaman terasa "kosong/rusak". |

## 4. Arah desain: "Modern Heritage Luxury" v3

- **Warna**: navy (#012456/#013880) dominan, putih & ivory sebagai bidang, **emas sebagai aksen tipis**
  (garis, angka, ikon aktif), gradasi biru logo hanya untuk elemen data (timeline, progres, grafik).
- **Tipografi**: lihat keputusan 6.2.
- **Ikon**: satu set garis (stroke 1.5) disimpan lokal sebagai SVG sprite, dipakai di publik & admin.
- **Komponen bersama**: tombol, badge status, kartu, tabel, form, tab, modal (`<dialog>` native), toast, empty state,
  breadcrumb, pagination — satu definisi token untuk publik dan admin.
- **Gerak**: hanya transisi masuk halus & hover; semua mati bila pengguna memilih "reduce motion".
- Setiap halaman publik mendapat **komposisi khusus** (bukan template phero yang sama), lihat bagian 5.

## 5. Rencana per halaman

### Publik
1. **Beranda**: hero dengan logo + countdown; strip fakta (70 tahun, 8 agenda, 1 puncak); linimasa jembatan
   interaktif + kartu agenda berikutnya; tema Sambung Rasa/Sambang Kampus; identitas logo; ajakan sponsor dengan
   ringkasan paket; kontak + lokasi (peta statis + tombol Google Maps, tanpa embed pelacak); footer lengkap.
2. **`/agenda` (baru)**: daftar lengkap dengan filter "Semua / Mendatang / Selesai", tampilan per bulan,
   tombol simpan ke kalender per item.
3. **Detail agenda**: hero dengan ikon agenda + countdown; ringkasan (tanggal, waktu, lokasi, status, biaya bila ada);
   uraian; panel "Rangkaian 70th"; navigasi sebelumnya/berikutnya; narahubung; sponsor strip.
4. **Sponsorship**: hero dengan pengantar; 4 alasan; **tingkatan paket visual**; **tabel benefit lengkap** dengan
   kolom paket lengket (sticky) dan mode kartu di mobile; komitmen UU PDP; sponsor bergabung (disembunyikan bila kosong);
   formulir minat 2 kolom.
5. **Panitia**: Pelindung → Penanggung Jawab → Ketua → Wakil → Sekretaris → Bendahara sebagai bagan bertingkat.
6. **Identitas Logo, Privasi, Kontak**: tata letak dokumen dengan daftar isi lengket (privasi), galeri varian logo.
7. **404/500** bergaya situs dengan tautan balik.
8. **Berita & Galeri**: lihat 6.1.

### Admin (arsitektur informasi)
```
Ringkasan        Dashboard (perlu tindakan, agenda berikutnya, KPI, aktivitas terbaru)
Acara            Agenda · Panitia
Media & Konten   Kalender Konten (Kalender | Daftar | Arsip ide) · Identitas Logo · [Berita · Galeri]
Sponsorship      Calon Sponsor (pipeline) · Proposal · Outbox Email
Sistem           Pengguna · Pengaturan · Audit Log · Akun saya (2FA)
```
- **Shell**: sidebar berikon dan dapat diciutkan, header dengan judul halaman, breadcrumb, jam WIB, menu pengguna;
  di mobile sidebar menjadi laci.
- **Dashboard**: kartu "Perlu tindakan" (lead baru belum dihubungi, konten lewat tanggal, email gagal, anggota panitia
  tanpa gelar), KPI, agenda berikutnya + countdown, aktivitas audit terbaru.
- **Kalender Konten**: kartu statistik; pencarian; filter pilar/status/platform/PIC; **kalender bulanan** dengan chip
  per konten + **Daftar**; tambah cepat lewat modal; ubah status langsung; ekspor/impor CSV. Perlu kolom baru
  (pilar, format, PIC, CTA) melalui migrasi aditif yang aman diulang.
- **Calon Sponsor**: tab status (Baru · Dihubungi · Negosiasi · Deal · Batal) dengan jumlah, pencarian, detail di panel samping.
- **Tabel umum**: pencarian, filter, paginasi, badge status, menu aksi per baris, konfirmasi lewat modal.
- **Form**: dikelompokkan per bagian, label + bantuan, penanda wajib, simpan lengket di bawah, pratinjau publik (agenda).
- **Pengaturan**: sakelar dengan nama & penjelasan manusiawi.
- **2FA**: kode QR (dibuat di server, tanpa layanan luar) + 10 kode cadangan sekali pakai + perintah pemulihan resmi.

## 6. Keputusan yang dibutuhkan dari Bapak

1. **Berita & Galeri.** Tidak ada di situs lama. Saya sarankan dibangun sebagai modul baru (admin CRUD, unggah gambar
   ber-whitelist & dikompres, halaman publik daftar/detail), **disembunyikan otomatis selama belum ada isi** agar tidak
   ada halaman kosong. Setuju dibangun?
2. **Tipografi.** Situs lama memakai serif bergaya klasik; atas permintaan Bapak sebelumnya, situs baru memakai
   Montserrat (font logo 70). Usul: tetap Montserrat untuk judul & UI, ditambah **serif klasik hanya untuk aksen**
   (angka besar, kutipan, eyebrow) agar nuansa "heritage" muncul tanpa mengorbankan keterbacaan. Setuju, atau tetap Montserrat saja?
3. **Tabel benefit sponsorship.** Situs lama menampilkan ±20 baris benefit dan 7 paket (Rp 5 jt–300 jt). Data ini
   publik milik panitia; saya akan menyalinnya **persis** dari situs lama. Apakah masih berlaku?
4. **Kalender Konten.** Nilai pilihan **Pilar** dan daftar **PIC** yang dipakai tim Medkom? Apakah data konten lama
   perlu dipindahkan? Jika ya, mohon ekspor CSV dari menu "Ekspor Data" di admin lama (data konten bukan data pribadi).
5. **Bahasa Inggris (ID/EN).** Situs lama punya tombol ID/EN. Saran saya: tunda; fokus Bahasa Indonesia dulu.
6. **Tangkapan layar admin lama** lainnya (Ringkasan, Email & Outbox, pengelolaan sponsor) bila ada, agar tidak ada
   fungsi lama yang terlewat. Mohon **jangan** mengirim kata sandi; tangkapan layar cukup.

## 7. Urutan implementasi (setiap fase diakhiri demo & persetujuan)

| Fase | Isi | Hasil yang bisa dicek |
|---|---|---|
| A | Sistem desain v3 (token, ikon, komponen bersama) + shell publik + Beranda + `/agenda` + detail agenda + perbaikan kontras | Paket pembaruan staging |
| B | Sponsorship lengkap, Panitia, Identitas Logo, Privasi, 404/500, tombol WhatsApp | Paket pembaruan staging |
| C | Shell admin + Dashboard + Kalender Konten (kalender, filter, modal, CSV) | Paket + migrasi |
| D | Agenda, Panitia, Calon Sponsor, Proposal, Outbox, Pengguna, Pengaturan, Audit, 2FA QR & kode cadangan | Paket + migrasi |
| E | Berita & Galeri (bila disetujui) | Paket + migrasi |
| F | Gerbang mutu: PHPUnit, PHPStan 8, PHPCS, E2E + axe **termasuk halaman admin dan setelah animasi selesai**, uji 3 lebar layar (390/834/1440), Lighthouse | Laporan uji |

Prinsip yang tidak berubah: rute & URL publik tetap; data tidak dihapus; migrasi hanya aditif dan dapat diulang;
CSP tanpa inline; RBAC deny-by-default; tidak ada rahasia di repo.
