# Gerbang 7 · Audit menyeluruh & rencana redesign (publik + admin)

Tanggal audit: 15 Desember 2026. Sumber: situs lama https://www.tekniksipilits70th.com (dirender penuh dengan
Chromium, 12 halaman publik; halaman admin lama hanya dari tangkapan layar Bapak karena memerlukan login),
situs baru di branch `claude/stoic-allen-fowytd` (semua template publik & admin dibaca, halaman dirender desktop & mobile).

Status: **rencana revisi 2 (keputusan Bapak sudah masuk di bagian 6), belum diimplementasikan.** Menunggu persetujuan untuk Fase A.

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

## 6. Keputusan Bapak (15 Desember 2026)

| # | Keputusan | Implikasi |
|---|---|---|
| 1 | Berita & Galeri **dibangun**, disembunyikan otomatis selama kosong | Modul baru (fase E) |
| 2 | Tipografi: Montserrat + **aksen serif minimal** | Serif hanya untuk angka besar, kutipan, nomor agenda; tidak untuk teks isi, menu, atau admin |
| 3 | Tabel benefit sponsorship **disalin persis** dari situs lama | 7 paket + seluruh baris benefit; diambil dari DOM situs lama, bukan diketik ulang |
| 4 | Data Kalender Konten lama **dipindahkan** (file ekspor XLSX diterima) | Lihat 6.1 |
| 5 | ID/EN **ditunda** | Hanya Bahasa Indonesia |
| 6 | **Tidak ada fitur Sayembara Logo** (termasuk Mode Uji Coba, juri, peserta, sertifikat sayembara) | Tidak dibangun |

### 6.1 Temuan dari file ekspor Kalender Konten (121 konten, 21 Okt 2026 – 30 Nov 2027)
16 kolom: Tanggal, Hari, Judul/brief, Topik, Pilar, Sub-pilar, Kanal, Detail kanal/format, PIC, Status, CTA,
Catatan/brief, Catatan revisi, Link draf, Link referensi, Link terbit.

- **Pilar**: 4 pilar utama (Event Hype 59, #SambungRasa 20, Campus Pulse 16, #MoreThanStructures 13) + penanda
  khusus (Setup Internal, EVENT 01–10, Jembatan Fase 3, Penutup). Disimpan sebagai daftar pilar yang dapat dikelola
  admin, bukan teks bebas, agar filter & statistik akurat.
- **Kanal**: satu konten bisa **banyak kanal** (FEED, STORY, REELS, TIKTOK, YT, WA, EMAIL, ALL IN) → relasi banyak.
- **PIC**: bisa **lebih dari satu** per konten (mis. "Kemal (Video), Medkom ITS") → relasi banyak; daftar PIC dikelola
  admin (Adhiguna (Lead), Krajan.bisri (Desain), Kemal (Video), Tim Dok, Medkom ITS).
- **Status lama**: Belum Mulai 89, Terbit 23, Ditunda 9. Status baru: Ide → Belum Mulai → Dikerjakan → Ditinjau →
  Terjadwal → Terbit, plus Ditunda. Pemetaan data lama apa adanya (tidak ada status yang ditebak).
- Catatan revisi bisa sampai ±900 karakter → kolom teks panjang.
- **Impor**: perintah impor dan menu "Impor Data" menerima XLSX ekspor lama dan CSV; **idempotent** (kunci: tanggal +
  judul), menampilkan pratinjau dan jumlah baris baru/diperbarui/dilewati sebelum disimpan. Berkas ekspor
  **tidak** disimpan di repositori (berisi nama tim internal).

### 6.2 Fungsi admin lama dari tangkapan layar (dipertahankan, tanpa sayembara)
- **Header**: jam WIB langsung, tanggal, avatar + nama + peran, tombol Keluar; sidebar berikon yang dapat diciutkan.
- **Ringkasan**: kartu KPI berikon dengan keterangan, grafik tren harian, bar per kategori, "data per [waktu] WIB".
- **Sponsorship**: KPI (calon sponsor baru, sepakat/lunas, sponsor tayang, tayangan & klik logo 30 hari); tabel calon
  sponsor dengan status & catatan; **etalase sponsor** (logo, nama, tier, agenda tempat tampil, statistik, aksi);
  form tambah sponsor; tautan ke halaman publik; unduh proposal. Tier Diamond & Platinum tampil di semua agenda,
  tier lain di agenda yang dicentang (sesuai tabel benefit). Statistik tayangan/klik dihitung **agregat tanpa data pribadi**.
  "Rekening penerimaan" hanya diisi oleh admin di Pengaturan; tidak ada nilai contoh atau tebakan.
- **Akun Staf**: nama, email, peran, login terakhir, status, jumlah sesi aktif, nonaktifkan/aktifkan, form tambah di samping.
  (Login Google/OTP situs lama **tidak** ditiru: tetap kata sandi + 2FA sesuai standar keamanan yang disepakati.)
- **Email & Outbox**: email ke segmen penerima dengan sapaan {nama}, pratinjau, **kirim uji ke email sendiri**, pratinjau
  template resmi, log seluruh notifikasi. Segmen di sistem baru hanya **calon sponsor** (tidak ada data peserta).
  Pengaman: konfirmasi ulang yang menampilkan jumlah penerima, pengiriman lewat antrean bertahap, tercatat di audit log
  (email tidak dapat ditarik kembali).
- **Ekspor**: ekspor CSV untuk konten dan calon sponsor.
- Tidak dibangun: Karya & Seleksi, Peserta, Juri, Nilai, Rekap & Pemenang, Pengumuman & Sertifikat sayembara, Mode Uji Coba,
  "Kalender Konten ITS" (mohon konfirmasi bila modul terakhir ini ternyata masih dipakai tim Medkom ITS).

## 7. Urutan implementasi (setiap fase diakhiri demo & persetujuan)

| Fase | Isi | Hasil yang bisa dicek |
|---|---|---|
| A | Sistem desain v3 (token, ikon SVG lokal, aksen serif minimal, komponen bersama publik+admin) · shell publik · Beranda (hero + countdown, kontak, lokasi) · halaman `/agenda` baru · detail agenda · perbaikan kontras | Paket pembaruan staging |
| B | Sponsorship (piramida paket, tabel benefit lengkap, etalase sponsor publik) · Panitia (bagan bertingkat) · Identitas Logo · Privasi · 404/500 · tombol WhatsApp mengambang | Paket pembaruan staging |
| C | Shell admin (sidebar berikon & dapat diciutkan, jam WIB, menu pengguna, laci mobile) · Ringkasan (KPI, perlu tindakan, grafik SVG tanpa pustaka luar) · **Kalender Konten** (kalender bulanan ↔ daftar, statistik, pencarian, filter pilar/status/kanal/PIC, tambah cepat via modal, ubah status langsung, pilar & PIC terkelola, ekspor CSV, **impor XLSX/CSV + migrasi 121 konten lama**) | Paket + migrasi + impor |
| D | Sponsorship admin (KPI, pipeline calon sponsor, etalase sponsor + logo + tier + agenda, statistik agregat) · Proposal · Email & Outbox (segmen calon sponsor, pratinjau, kirim uji, pengaman) · Agenda · Panitia · Akun Staf (login terakhir, sesi) · Pengaturan (sakelar manusiawi, rekening penerimaan) · Audit (filter, paginasi) · 2FA (QR lokal + kode cadangan + pemulihan) | Paket + migrasi |
| E | Berita & Galeri (admin CRUD, unggah gambar ber-whitelist & dikompres, publik daftar/detail, tersembunyi bila kosong) | Paket + migrasi |
| F | Gerbang mutu: PHPUnit, PHPStan 8, PHPCS, composer audit, E2E + axe **termasuk admin dan setelah animasi selesai**, 3 lebar layar (390/834/1440), Lighthouse | Laporan uji |

Prinsip yang tidak berubah: rute & URL publik tetap; data tidak dihapus; migrasi hanya aditif dan dapat diulang;
CSP tanpa inline; RBAC deny-by-default; tidak ada rahasia maupun berkas data di repo.

## 8. Hasil Fase A (16 Desember 2026)

Dikerjakan:
- **Sistem desain v3**: aksen serif Cinzel (OFL, lokal) hanya untuk angka besar/hitung mundur/tanggal; set ikon garis
  lokal `webroot/img/icons.svg` (+ `IconHelper`, termasuk ikon per agenda); `components.css` dipakai publik **dan** admin
  (chip status, empty state, catatan, ikon).
- **Beranda**: hitung mundur pindah ke hero (nilai awal dihitung server agar benar tanpa JavaScript); seksi Puncak
  dengan tombol rincian & kalender; kontak berikon dengan jam layanan WhatsApp (09.00–17.00 WIB, dari situs lama);
  **kartu lokasi** dengan alamat, "Petunjuk arah", dan "Buka di Google Maps" tanpa peta tertanam (tanpa cookie pihak ketiga);
  tombol "Lihat halaman agenda lengkap".
- **Halaman baru `/agenda`**: ringkasan angka (agenda/mendatang/selesai), kartu "Agenda berikutnya" dengan hitung mundur,
  filter Semua/Mendatang/Selesai (nilai query di-whitelist), daftar per bulan, simpan ke kalender per agenda, empty state.
  Menu "Agenda" kini menuju `/agenda`; `/agenda` masuk sitemap.
- **Detail agenda**: kepala navy dengan ikon & nomor agenda, status, hitung mundur per agenda (atau "telah terlaksana"),
  kartu fakta Tanggal/Waktu/Lokasi/Pendaftaran, "Cara mengikuti", daftar rangkaian dengan status, narahubung berikon.
  Header otomatis berwarna terang di atas kepala gelap.
- **Perbaikan**: kontras paragraf di seksi gelap (cacat lama); E2E kini menjalankan axe **setelah animasi ditampilkan penuh**.

Uji: PHPUnit 102 tes/538 asersi OK · PHPStan level 8 bersih · PHPCS 0 pelanggaran · composer audit bersih ·
E2E 144 pemeriksaan 0 gagal (desktop 1440 & mobile 390, axe, tanpa error konsol/CSP, tanpa scroll horizontal).
Belum diuji: lebar tablet 834 px secara otomatis, Safari/Firefox, Lighthouse.

## 9. Hasil Fase B (16 Desember 2026)

- **Sponsorship**: kepala navy dengan angka ringkas; 4 alasan berikon; deretan 8 agenda yang dapat disponsori; **tingkatan
  paket bertingkat** (Diamond Rp 300 jt → Kawan 70th Rp 5 jt); **tabel benefit lengkap 18 baris / 3 kelompok disalin persis
  dari DOM situs lama** (satu penyesuaian: "seluruh 10 agenda" → "seluruh 8 agenda"), kolom benefit lengket saat digeser,
  tanda ✓/– terbaca pembaca layar; komitmen UU PDP; alur 3 langkah; formulir 2 kolom dengan **kolom Jabatan** (ada di formulir
  lama; migrasi aditif `20261217000003_AddLeadJobTitle`, juga tampil di admin & e-mail notifikasi).
  "Sponsor yang telah bergabung" ditunda ke Fase D (butuh modul etalase sponsor di admin agar tidak tampil kosong).
- **Panitia**: bagan bertingkat Pelindung → Penanggung Jawab → Ketua → Wakil → Sekretaris | Bendahara, monogram, kode angkatan.
- **Identitas Logo**: seksi palet warna (nilai dari token yang diukur dari logo) dan tipografi.
- **Privasi**: ringkasan 3 poin + daftar isi lengket.
- **404/500**: tata letak mandiri bergaya situs (tanpa akses DB), tautan pemulihan.
- **Tombol "Tanya panitia" (WhatsApp) mengambang** di semua halaman publik.
- Cache-busting aset (`?v=` sidik isi) agar CDN Hostinger tidak menyajikan CSS lama.

Catatan pemasangan: setelah migrasi **wajib** `bin/cake.php schema_cache clear`; tanpa itu kolom baru diabaikan diam-diam
(ditemukan saat uji lokal).

Uji: PHPUnit 106 tes/560 asersi OK · PHPStan 8 bersih · PHPCS 0 · E2E 146 pemeriksaan 0 gagal (termasuk 404 + axe,
formulir sponsor dengan Jabatan). Belum: tablet 834 px otomatis, Safari/Firefox, Lighthouse.

## 10. Hasil Fase C (16 Desember 2026)

- **Kerangka admin baru**: sidebar berikon dan berkelompok (Ringkasan, Acara, Media & Konten, Sponsorship, Sistem) yang
  dapat diciutkan (diingat di peramban), laci + latar gelap di mobile, bilah atas dengan judul halaman, **jam WIB**, menu
  pengguna (email, lihat situs, keluar); dialog konfirmasi bersama untuk aksi berisiko; pesan dapat ditutup.
- **Dashboard**: sapaan + hari menuju agenda berikutnya & puncak; kartu angka (calon sponsor baru, konten 7 hari, lewat
  tanggal, terbit); **"Perlu tindakan"** dihitung otomatis (konten lewat tanggal, calon sponsor baru, email gagal, SMTP belum
  diatur, agenda belum lengkap, panitia tanpa gelar, proposal belum diunggah); grafik konten per bulan (CSS, tanpa pustaka,
  dengan tabel tersembunyi untuk pembaca layar); konten 7 hari ke depan; pintasan; aktivitas terbaru berlabel manusiawi
  (Super Admin). Isi menyesuaikan peran.
- **Kalender Konten**: tampilan **Kalender bulanan** (chip kanal + warna status, tanda lewat tanggal, "+N lainnya", tambah dari
  sel tanggal) ↔ **Daftar** (tanggal+hari, judul+topik, pilar, kanal, PIC, ubah status langsung, sembunyikan dengan konfirmasi,
  paginasi 50); kartu statistik; pencarian; filter pilar/status/kanal/PIC/lewat tanggal (semua di-whitelist); **dialog tambah
  cepat**; formulir lengkap per bagian (Rencana, Klasifikasi, Isi & arahan, Tautan) dengan kanal & PIC pilihan ganda;
  **Ekspor CSV** (UTF-8 + BOM, mengikuti filter, sel berawalan rumus dinetralkan); **Impor XLSX/CSV** dengan pratinjau
  (baru/sudah ada/tidak valid/master baru) lalu simpan; **Pilar & PIC** dikelola (tambah, ganti nama, aktif/nonaktif).
- Model data: migrasi aditif `20261218000001_ExtendContentCalendar` (12 kolom + tabel `content_pillars`, `content_pics`).
  Status baru: Ide, Belum mulai, Dikerjakan, Ditinjau, Terjadwal, Terbit, Ditunda (kunci lama tetap sah).
- **Migrasi data lama**: berkas ekspor 121 konten terbaca utuh (14 baris judul bulan diabaikan, 0 tidak valid): 23 Terbit,
  89 Belum mulai, 9 Ditunda, 17 pilar, 6 PIC. Impor ulang melewati 121 baris (idempoten). Perintah CLI: `konten_import`.
- RBAC: Medkom dapat melihat, mengubah, mengubah status, dan mengekspor; tidak dapat menambah, menyembunyikan, mengimpor,
  atau mengelola pilar/PIC (diuji).

Uji: PHPUnit 110 tes/592 asersi OK (termasuk kalender, normalisasi kanal, RBAC Medkom, CSV + netralisasi rumus, impor
idempoten) · PHPStan 8 bersih · PHPCS 0 · E2E publik 146/0 · axe halaman admin Fase C: 0 pelanggaran di 1440 & 390 px,
tanpa scroll horizontal · alur nyata di peramban: dialog tambah cepat, ubah status otomatis, konfirmasi sembunyikan,
unggah impor XLSX, unduh ekspor — semua berhasil.
Belum: halaman admin Fase D (agenda, panitia, sponsor, outbox, pengguna, pengaturan, audit) masih tampilan lama di kerangka baru.

## 11. Hasil Fase D (16 Desember 2026)

**Sponsorship**
- **Calon Sponsor**: kartu angka (baru, masuk 30 hari, sepakat/lunas, sponsor tayang), tab status dengan jumlah, pencarian,
  filter paket, paginasi, ekspor CSV (dicatat di audit). Status baru: Baru → Dihubungi → Negosiasi → Sepakat → Lunas, plus
  Ditutup (kunci lama tetap sah). Detail: tahapan visual, data kontak (email/WhatsApp satu klik), pesan, **catatan internal**,
  rekening penerimaan (bila diisi), tombol "Tambahkan ke etalase" saat Sepakat/Lunas.
- **Etalase Sponsor** (baru): nama, situs, paket, agenda pilihan, logo, urutan, tayang/tidak. Aturan paket dari tabel benefit
  ditegakkan server: Diamond/Platinum semua agenda; Gold ≤3, Silver ≤2, Bronze ≤1 agenda pilihan; Sahabat/Kawan beranda saja
  (Kawan = nama). Logo hanya PNG/JPG/WebP ≤2 MB, **digambar ulang** dengan GD menjadi PNG (SVG ditolak), disimpan di
  `uploads/sponsor/` folder publik dengan `.htaccess` penolak skrip.
- **Tampil publik otomatis**: "Didukung oleh" (beranda), "Mitra agenda ini" (detail agenda), "Sponsor yang telah bergabung"
  (Sponsorship) — **tidak tampil sama sekali bila belum ada sponsor**. Tayangan & klik dihitung agregat per hari tanpa data
  pengunjung, bot diabaikan; klik lewat `/mitra/{id}` (302 ke situs sponsor, `rel="sponsored"`).
- **Email & Outbox**: tab status + filter jenis + paginasi; peringatan SMTP dengan langkah perbaikan. **Tulis email** ke segmen
  calon sponsor: `{nama}`, pratinjau, kirim uji ke email sendiri, kirim hanya setelah **mengetik jumlah penerima**, maks. 300,
  satu email per penerima per isi (dedupe), tanda tangan + keterangan berhenti otomatis, tercatat di audit.
- **Proposal**: kartu berkas aktif + unggah/ganti dengan konfirmasi.

**Sistem**
- **2FA**: kode QR dibuat di peramban (pustaka lokal `qrcode-generator`, MIT; tanpa layanan luar), kunci manual sebagai
  cadangan; **10 kode cadangan** sekali pakai (hanya HMAC tersimpan) ditampilkan sekali setelah aktivasi; masuk dengan kode
  cadangan; **Akun saya** (status 2FA, sisa kode, buat ulang dengan kode autentikator); Super Admin dapat **reset 2FA** staf
  lain; perintah pemulihan `bin/cake reset_2fa <email>`.
- **Akun Staf**: semua akun (aktif/nonaktif), 2FA, masuk terakhir, aktifkan kembali, form tambah dengan penjelasan peran.
- **Pengaturan**: sakelar dengan nama & penjelasan manusiawi; **rekening penerimaan** (Super Admin, kosong sampai diisi).
- **Audit Log**: label manusiawi, filter aksi/pengguna/tanggal, paginasi, rincian konteks, status rantai hash.
- **Agenda / Panitia / Identitas Logo**: tabel kelengkapan data, formulir per bagian, tautan "lihat di situs", penanda gelar
  belum diisi. Menu Identitas Logo kini hanya untuk Super Admin/Admin (sesuai RBAC; sebelumnya Medkom melihat menu yang 403).

Migrasi aditif: `20261219000001_AdminSuite` (catatan calon sponsor, `sponsors`, `sponsor_stats`, `user_backup_codes`).

Uji: PHPUnit 115 tes/641 asersi OK (baru: kode cadangan sekali tampil & sekali pakai, reset 2FA, aturan paket, tampil publik,
klik & bot, konfirmasi email + dedupe, RBAC Medkom) · PHPStan 8 bersih · PHPCS 0 · E2E publik 146/0 · **axe 19 halaman admin
× 2 lebar (1440/390): 0 pelanggaran, tanpa scroll horizontal** · alur nyata di peramban: tambah sponsor + logo, aturan paket,
tampil & klik publik, tindak lanjut calon sponsor, email uji/kirim/kirim-ulang, aktivasi 2FA dengan QR, kode cadangan, masuk
dengan kode cadangan.
Catatan kejujuran: satu putaran uji axe admin sempat tidak sah (skrip gagal masuk setelah format kunci 2FA berubah dan menguji
halaman 2FA); skrip diperbaiki dan seluruh pemeriksaan diulang dengan verifikasi URL akhir.

## 12. Hasil Fase E (16 Desember 2026)

- **Berita** (`/berita`, `/berita/{slug}`): berita utama besar + kartu, paginasi 9, artikel dengan sampul, waktu baca, agenda
  terkait, bagikan via WhatsApp, kabar lainnya; `og:image` memakai sampul berita. Isi teks biasa (paragraf), selalu di-escape.
- **Galeri** (`/galeri`, `/galeri/{slug}`): kartu album (sampul, jumlah foto, tanggal), grid foto bergaya masonry,
  **lightbox** (`<dialog>`: tombol, panah keyboard, geser di layar sentuh, fokus kembali ke foto asal; tanpa JS membuka foto besar).
- **Tersembunyi saat kosong**: menu, tautan footer, seksi beranda, seksi agenda, dan sitemap hanya muncul bila ada berita terbit /
  album tayang berfoto; halaman `/berita` & `/galeri` mengembalikan 404 selama kosong.
- **Beranda & agenda**: seksi "Kabar terbaru" (3 berita + album) dan "Kabar & foto {agenda}" bila ada isi terkait.
- **Admin Berita**: tab status (Draf, Siap ditinjau, Terbit), pencarian, formulir per bagian, sampul, waktu terbit (bisa
  dijadwalkan), agenda terkait, slug unik otomatis. **Medkom dapat menulis tetapi tidak menerbitkan** (otomatis "Siap ditinjau")
  dan tidak dapat menyembunyikan.
- **Admin Galeri**: kartu album, album baru, unggah hingga 20 foto sekaligus (maks. 300/album), keterangan & urutan per foto,
  jadikan sampul, sembunyikan foto/album; album hanya dapat ditayangkan bila berisi foto (Super Admin/Admin).
- **Foto aman**: isi berkas diperiksa (JPG/PNG/WebP), ≤ 8 MB, orientasi EXIF diterapkan lalu **digambar ulang** (maks. 1920 px +
  gambar kecil 640 px) sehingga **metadata termasuk lokasi GPS terbuang**; folder `uploads/` diberi `.htaccess` penolak skrip.
- Ditempatkan di namespace aplikasi (`App\`) agar tidak perlu mengubah `vendor/` (autoload Composer) di server.

Migrasi aditif: `20261220000001_NewsAndGallery` (`news_posts`, `gallery_albums`, `gallery_photos`).

Uji: PHPUnit 119 tes/684 asersi OK (baru: tersembunyi saat kosong, draf/terjadwal tidak tampil, escape isi, slug unik, Medkom
tidak dapat menerbitkan/menyembunyikan, unggah palsu ditolak, album tanpa foto tidak tayang) · PHPStan 8 bersih · PHPCS 0 ·
E2E publik 146/0 (39 tautan internal termasuk berita & galeri) · axe 0 pelanggaran: 6 halaman publik + 6 halaman admin baru ×
2 lebar · alur nyata: 4 berita (3 bersampul), album 5 foto, tayang, menu muncul, lightbox & panah keyboard, sitemap.

## 13. Penyempurnaan pra-Fase F (15 Desember 2026)

1. **Hero beranda** dibuat minimalis: logo 70 sebagai fokus tunggal di tengah, judul kecil "Goes to 70th Teknik Sipil ITS",
   satu baris info puncak (Civil Reunion · 20 November 2027 · Graha ITS), dua tombol. Ornamen dihapus (angka 1957/2027 bergaris,
   garis emas, kisi, cincin, baris kaki). Hitung mundur dipindah ke seksi "Puncak" tepat di bawahnya (fungsi tetap).
2. **Etalase sponsor**: "Sembunyikan/Tayangkan" (tidak menghapus, `POST /admin/etalase/{id}/tayang`) dan **Hapus permanen**
   (`/admin/etalase/{id}/hapus`: halaman konfirmasi, nama sponsor wajib diketik ulang, cek versi; menghapus baris sponsor,
   statistik tayang/klik, dan berkas logo bila tidak dipakai sponsor lain; ringkasan tercatat di audit `etalase.purged`).
   Hanya Super Admin/Admin. Halaman publik membaca DB langsung (tanpa cache), jadi langsung berubah.
3. **Identitas Logo** didesain ulang: Filosofi · Anatomi (6 elemen bernomor pada logo) · Warna (proporsi diukur dari berkas
   logo: Navy 61,5%, Biru 27,9%, Biru lengkung 10,3%, Biru muda 0,3%) · Tipografi · Panduan Boleh/Jangan visual · Co-brand ·
   Unduhan. Makna resmi (umum & per elemen) hanya dari isian admin (6 kolom baru di `/admin/identitas-logo`); tanpa isian,
   halaman hanya menampilkan uraian bentuk, bukan tafsir.
4. **Banner agenda**: 8 gambar dari panitia menjadi banner bawaan (`webroot/photo/agenda/<slug>.webp`), dengan gradasi navy
   agar teks terbaca, versi ponsel menampilkan foto di atas. Admin dapat mengunggah pengganti (JPG/PNG/WebP ≤ 8 MB, lebar
   ≥ 1200 px, metadata dibuang), mengatur keterangan & fokus potongan, atau kembali ke bawaan. og:image ikut banner.
5. **Riwayat & kemajuan agenda**: status tiga fase Akan Datang / Sedang Berlangsung / Selesai (+ penanda Berikutnya/Puncak),
   kolom baru `ends_on` untuk agenda lebih dari sehari, filter "Sedang Berlangsung", bar kemajuan (ruas per agenda + batang
   waktu menuju puncak) di beranda, /agenda, dan halaman rincian; ringkasan angka di admin. Semua dihitung dari tanggal WIB.

Migrasi: `20261221000001_AgendaBannerAndRange` (aditif, idempoten). Wajib `schema_cache clear` setelahnya.

Uji: PHPUnit 126 tes/780 asersi OK (7 tes baru) · PHPStan 8 bersih · PHPCS 0 · E2E 146/0 · axe 0 pelanggaran pada 9 halaman
publik + 7 halaman admin × 2 lebar, tanpa luapan horizontal. Catatan: gambar Civil Run yang diterima hanya 642 px (tampak
kurang tajam di layar lebar); sebaiknya unggah versi ≥ 1600 px lewat admin.

### 13a. Revisi setelah tinjauan staging (16 Desember 2026)
- Gambar dihapus dari kartu jadwal & kartu "agenda berikutnya"; banner hanya di halaman rincian agenda.
- Gradasi banner disamakan dengan situs lama: tint biru navy merata (foto tetap terlihat), teks tetap kontras.
- Sayembara Logo (1–30 Nov 2026) dan Soft Launching (13 Des 2026) tampil lagi sebagai riwayat berstatus Selesai,
  nomor 01–10 mengikuti situs lama (migrasi `20261222000001_RestorePastAgendas`, aditif). Tidak ada fitur sayembara
  (`/sayembara` tetap 404). Halaman agenda selesai tidak menampilkan langkah pendaftaran, simpan kalender, atau ajakan sponsor.
- Lokasi Sayembara diisi "Daring, melalui kanal resmi panitia" — mohon dikoreksi panitia di admin bila kurang tepat.
- Koreksi laporan sebelumnya: PHPCS saat commit 66a7274 sebenarnya masih 3 pelanggaran format (bukan 0); kini 0 (diverifikasi kode keluar).

## 14. Login Google & Undangan Civil Bukber berkode QR (16 Desember 2026)

Keputusan pemilik: login Google khusus staf; QR perorangan **dan** kelompok; pengiriman via tautan WhatsApp + email (saat SMTP siap);
data dari input/impor admin **dan** pendaftaran publik (RSVP, bendera fitur `feature.bukber_rsvp`, default mati).

**Login Google** (`/admin/masuk/google`): OpenID Connect code flow + PKCE, `state` & `nonce` sekali pakai (10 menit), id_token diambil
langsung dari endpoint token Google via HTTPS lalu klaim iss/aud/exp/iat/nonce/email_verified divalidasi. Hanya akun staf aktif
(email cocok, tanpa beda huruf besar/kecil); akun terikat ke `sub` Google pertama dan tidak bisa diambil alih akun Google lain.
2FA tetap wajib untuk Super Admin/Admin. Tombol hanya tampil bila `GOOGLE_CLIENT_ID` & `GOOGLE_CLIENT_SECRET` diisi. Bisa diputus di Akun saya.

**Peran baru "Petugas Check-in"**: hanya halaman pemindai (+akun & keluar); tidak melihat no. WA/email. Kebijakan `AUTH` kini = staf inti
(Super Admin/Admin/Medkom); petugas mendapat izin eksplisit (`ANY`/daftar peran).

**Undangan**: 1 undangan = 1 QR (token 128-bit; DB menyimpan hash SHA-256 + salinan terenkripsi). Kelompok 2–20 orang, boleh masuk bertahap.
Admin: tambah, impor XLSX/CSV (deteksi kolom, lewati duplikat WA/nama+angkatan), setujui/tolak/cabut/aktifkan, ganti QR, kirim WA
(teks siap kirim), antrekan email (sekali per QR), koreksi jumlah hadir, ekspor CSV (diaudit), riwayat pemindaian.
Tamu: `/u/{token}` (QR + simpan PNG, no-store, no-referrer, noindex). Pendaftaran: `/bukber/daftar` (honeypot, token waktu, batas laju, persetujuan PDP).

**Check-in untuk antrean besar**: perorangan langsung masuk saat QR terbaca; kelompok satu ketukan (bawaan = sisa kuota, opsi "langsung semua");
cari nama untuk tamu tanpa QR; bunyi/getar; beberapa perangkat sekaligus (nama perangkat tercatat). Server memutuskan semuanya dengan
satu UPDATE bersyarat (`checked_in + n <= quota`) dan `request_id` idempoten (dicakup per undangan) — kiriman ulang tidak dihitung dua kali.
Semua penolakan (kuota penuh, dicabut, belum disetujui, QR asing) dicatat. Kamera hanya diizinkan di `/admin/bukber/pindai`
(`Permissions-Policy: camera=(self)`). Dekoder QR: BarcodeDetector bila ada, selain itu jsQR 1.4.0 (Apache-2.0, lokal).

**Uji**: PHPUnit 141 tes/1033+ asersi; uji serbu nyata di MariaDB 10.11 (12 proses): 60 percobaan untuk kuota 20 → tepat 20 masuk;
36 kiriman ulang serentak → tepat 1. Uji ujung-ke-ujung kamera (video palsu berisi QR asli) di Chromium: QR terbaca ±150–180 ms,
perorangan masuk, QR yang sama ditolak & tercatat, kelompok 3 orang via satu ketukan. Bug yang ditemukan & diperbaiki saat uji:
Referrer-Policy halaman undangan tertimpa middleware; request_id lintas undangan dianggap duplikat; penolakan kuota penuh tidak tercatat;
layout pemindai tertimpa layout admin. Belum diuji: Safari iOS fisik & kamera ponsel sungguhan, alur Google sungguhan (butuh kredensial).

## 15. Fase F: gerbang mutu akhir (16 Desember 2026)
Rincian & SOP: `docs/SERAH-TERIMA.md`. Perbaikan yang ditemukan di fase ini: Sponsorship hanya menampilkan agenda yang akan datang
(sebelumnya "10 agenda" ikut menghitung yang sudah lewat); logo ITS terdistorsi di blok co-brand; gambar LCP beranda (latar Puncak)
kini WebP 1600/800 + preload; cache CSS/JS 1 tahun (URL berversi hash), gambar 7 hari, font/video 30 hari; awalan -webkit-
untuk backdrop-filter header admin (Safari); Kebijakan Privasi mencakup undangan Bukber, data pemindaian, dan login Google staf;
panduan pembaruan diganti ke `unzip -o`. Hasil: PHPUnit 143/1045, PHPStan 0, PHPCS 0, composer audit 0, E2E 146/0, crawl 130
pemeriksaan × 0 masalah nyata, Lighthouse ponsel (gzip+cache) 90–96/100/100/100, 152 permintaan anonim ke rute admin semua ditolak.
Belum diuji: Safari/Firefox nyata, kamera ponsel fisik, Google OAuth asli, SMTP nyata.
