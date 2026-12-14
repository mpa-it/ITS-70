# Gerbang 2 - Desain

Status: **menunggu persetujuan**. Yang dibuat: token desain, varian logo (diverifikasi terukur), hero video yang dikompres, mockup beranda + halaman agenda + Identitas Logo + panduan gaya. Belum ada kode CakePHP.

Cara melihat: `cd design/mockups && python3 -m http.server 8765` lalu buka `http://127.0.0.1:8765/index.html`. Tangkapan layar ada di `design/screens/` (desktop 1440 px, mobile 390 px, skala 1x, JPEG).

---

## 1. Logo

### 1.1 Cara pembuatan (dan batasnya, jujur)
SVG auto-trace dari panitia berwarna datar dan membulatkan sudut, sehingga **tidak dipakai**. Vektor dibangun ulang dari dua PNG 2000 px (mono + berwarna, bentuk ada di kanal alpha):

1. **Bentuk**: PNG dilacak dengan potrace (supersampel 4x, penghalusan ringan) menjadi kurva Bezier.
2. **Wilayah warna**: glyph dipotong di 3 batas (seam) yang terbaca dari PNG berwarna, lalu dilabeli: `7` (navy datar), `cincin` (gradasi), `lengkung bawah` (gradasi), `kait/lipatan` (gradasi), `teks` (navy datar). Koordinat seam ada di `design/tools/build_color_logo.py`.
3. **Gradasi**: tiap wilayah memakai gradasi linear (12 titik warna) yang dicocokkan dari piksel PNG berwarna (arah gradasi = regresi kecerahan terhadap posisi).
4. SVGO, `viewBox`, `<title>`, `role="img"`, id gradasi unik per berkas (aman di-inline berdampingan).

**Ini rekonstruksi, bukan master vektor.** Pengukuran (sesi ini, terhadap PNG sumber):

| Cek | Hasil |
|---|---|
| Varian berwarna vs PNG berwarna (piksel buram) | selisih rata-rata **1,6 dari 255**; 1,1% piksel selisih > 12 (tepi dan seam) |
| Varian hitam vs PNG mono (siluet) | **IoU 0,988** (sisa selisih = tepi, penghalusan ±1-2 px pada kanvas 2000 px) |
| Varian berwarna dan hitam vs pratinjau CDR hal. 1-2 (256 px) | rasio aspek 1,058 vs 1,062; IoU bentuk 0,94-0,95 pada thumbnail |
| Varian putih vs pratinjau CDR hal. 3 | cocok secara visual (berdampingan); IoU tidak terukur karena latar thumbnail |
| Teks logo | `TEKNIK SIPIL ITS`, `1957 - 2027`, `SAMBUNG RASA SAMBANG KAMPUS` (cocok dengan `textinfo.xml` CDR) |

Keterbatasan yang diketahui:
- **Sudut tajam membulat sedikit** (≈ 1-2 px pada 2000 px; tak terlihat di bawah ±1000 px, terlihat bila dicetak besar).
- Gradasi adalah **hampiran linear**; gradasi asli di CorelDRAW mungkin radial/berlapis.
- Dua seam (`kait|cincin`, `lengkung|kait`) ditentukan dengan pembacaan koordinat dari gambar; kemiripan tinggi tetapi bukan identik di piksel.
- Karena itu: **sebelum dipakai untuk cetak (spanduk, baliho), minta ekspor SVG asli dari CorelDRAW** (teks jadi kurva, gradasi dipertahankan, plus PNG 4000 px). Skrip akan dibuang bila master asli tersedia.

### 1.2 Varian (di `design/logo/`)
`logo-color.svg` (25 KB) · `logo-white.svg` · `logo-black.svg` · `logo-mono.svg` (`currentColor`) · `mark-color.svg` (ikon 70, 9 KB) · `mark-white.svg` · `mark-mono.svg`.
PNG di `design/logo/png/`: lockup 2400 px (berwarna/putih/hitam), ikon 1200 px, `favicon-32`, `favicon-192`, `apple-touch-icon-180`, `icon-512`, `icon-maskable-512`, `og-image-1200x630`.
Putih di atas navy = hitam mono diwarnai putih (persis bentuk master mono; hook/ring menyatu seperti di master hitam).

### 1.3 Aturan pemakaian (USULAN - perlu persetujuan)
Angka di bawah ini **buatan saya sebagai usulan**, bukan dari panitia/pembuat logo: ruang bebas ≥ tinggi angka "7" ke semua sisi; ukuran minimum lockup 120 px / 24 mm lebar, ikon 32 px / 10 mm; dilarang mengubah proporsi, memiringkan, mewarnai ulang, menambah bayangan, atau menaruh di latar berkontras rendah.

---

## 2. Token desain (`design/mockups/assets/css/tokens.css`)

Warna dari pengukuran logo: navy `#013880`, biru tengah `#0458A9`, biru muda `#49AFF7`; skala tambahan (navy-950 untuk footer, blue-700/500/400, sky-100/50) diturunkan di antara titik itu. Gradasi `--grad-span` = sky-300 → blue-600 → navy-900 (diagonal, seperti cincin "O").
Emas lama **dihapus** (logo baru tidak memakai emas).

Kontras (dihitung otomatis, WCAG 2.1; halaman `styleguide.html`):

| Pasangan | Depan / belakang | Rasio | Hasil |
|---|---|---|---|
| Teks isi | `#33445E` / `#FFFFFF` | 9,86:1 | lulus AA |
| Teks sekunder | `#5A6B85` / `#FFFFFF` | 5,42:1 | lulus AA |
| Judul (navy) | `#013880` / `#FFFFFF` | 11,18:1 | lulus AA |
| Tautan | `#0458A9` / `#FFFFFF` | 7,06:1 | lulus AA |
| Putih di navy | `#FFFFFF` / `#013880` | 11,18:1 | lulus AA |
| Putih di navy gelap | `#FFFFFF` / `#012456` | 15,13:1 | lulus AA |
| Biru muda di navy | `#49AFF7` / `#013880` | **4,66:1** | lulus AA (margin tipis) |
| Biru muda di navy gelap (footer) | `#49AFF7` / `#012456` | 6,31:1 | lulus AA |
| Teks footer | `#C9D8EE` / `#012456` | 10,48:1 | lulus AA |
| Navy di sky-100 | `#013880` / `#E4F2FE` | 9,81:1 | lulus AA |
| Teks isi / sekunder di mist | - | 9,26 / 5,09:1 | lulus AA |

Tipografi (self-hosted, lisensi OFL disertakan, total 135 KB): judul **Archivo 800** (grotesk tebal, paling dekat dengan huruf logo), isi **Inter**. Ini pilihan saya; mudah diganti lewat dua variabel (`--font-display`, `--font-body`). Skala ruang basis 4 px, radius, bayangan, gerak (dinonaktifkan oleh `prefers-reduced-motion`).

Motif: lengkung "span" sebagai pembatas bawah hero (SVG), garis aksen gradasi pada judul seksi dan kartu, lambang 70 sebagai watermark transparan.

---

## 3. Hero video

Video lama diperiksa: 1280x720, 15,75 dtk, rekaman kampus (gerbang ITS, drone, papan Departemen Teknik Sipil) ber-*grade* navy-monokrom. **Tidak memuat logo lama maupun teks sayembara**; satu-satunya teks adalah papan nama fisik di lokasi.
Hasil encode ulang (tanpa audio, 24 fps): **mp4 1,6 MB**, **webm 1,55 MB** (sedikit di atas target 1,5 MB; bisa ditekan lagi bila perlu), poster 200 KB. Diuji (lihat bagian 5): video hanya dimuat di layar >= 640 px tanpa *reduced-motion* dan tanpa *save-data*; selain itu poster saja tanpa mengunduh video; video gagal → elemen dilepas, poster tetap tampil.

---

## 4. Mockup (`design/mockups/`, dihasilkan oleh `build_mockups.py`)

- `index.html` - beranda: hero video + hitung mundur, 9 agenda (linimasa 2026/2027), tema, Identitas Logo, ajakan sponsor, kontak, footer.
- `agenda-civilrun.html` - halaman agenda (ITS Ultra Maraton x Civil Run): hero dengan nomor besar, meta tanggal/lokasi/status, simpan ke kalender, tanya panitia, linimasa samping, sebelumnya/berikutnya.
- `identitas-logo.html` - varian, aturan pemakaian, unduhan.
- `styleguide.html` - token, kontras, komponen (kelak `/_styleguide`, hanya admin).
- Tanpa `style=`, skrip inline, atau handler `on*`; tidak ada sumber pihak ketiga (siap CSP tanpa `unsafe-inline`). Peta Google **tidak** ditanam (iframe memuat pihak ketiga); diganti kartu + tautan "Buka di Google Maps".

Perubahan konten yang saya lakukan dan perlu Bapak setujui:
1. **Penomoran agenda berubah** karena Sayembara dihapus: Soft Launching Logo 70th kini 01 (dulu 02), Civil Bukber 02, ... Puncak Civil Reunion 09 (dulu 10). Judul seksi: "Sembilan agenda, satu perjalanan bersama" dan "Desember 2026 – November 2027".
2. Judul hero: "Sambung Rasa / Sambang Kampus" (sebelumnya "Celebrating Civil Engineering ITS").
3. Blok kredit pemenang ada di HTML mockup sebagai `hidden` dengan **placeholder `[Nama pembuat logo]`** (di produksi: dirender server hanya bila flag admin menyala, default mati).
4. Teks **makna logo** sengaja `TODO`: saya sempat menulis tafsir ("lengkung = jembatan antar angkatan") lalu **menghapusnya**, karena itu klaim yang harus datang dari pembuat/panitia.

---

## 5. Pemeriksaan otomatis (`design/tools/check_mockups.js`) - hasil dijalankan di sesi ini

**36 pemeriksaan lulus, 0 gagal** (setelah perbaikan di bawah), mencakup:
- axe-core (WCAG 2.0/2.1 A + AA + best-practice) pada 4 halaman x 2 lebar (390 dan 1440): 0 pelanggaran.
- Overflow horizontal pada 320, 390, 1440 px: 0.
- Tanpa inline style/skrip/handler, tanpa sumber eksternal pihak ketiga.
- Hero video: tayang di desktop; **tidak dimuat** pada *prefers-reduced-motion*, layar 390 px; **gagal dimuat** → poster tetap; **JS dimatikan** → navigasi tetap terjangkau, video tidak diunduh.

Lighthouse (mobile, throttling simulasi, **server lokal**, beranda): **Performance 93, Accessibility 100, Best Practices 100, SEO 100**; FCP 1,1 dtk, TBT 0 ms, CLS 0, **LCP 3,2 dtk**, 402 KiB. Target brief (Perf ≥ 85, A11y ≥ 95, SEO ≥ 95) terpenuhi pada baseline ini. LCP 3,2 dtk sudah saya coba perbaiki (preload poster, hapus rantai `@import`) tanpa perubahan; penyebabnya belum tuntas. Angka sesungguhnya baru bermakna di Hostinger (HTTP/2, kompresi, cache).

### Cacat yang ditemukan dan diperbaiki dalam gerbang ini
| Cacat | Perbaikan |
|---|---|
| Pelacakan awal menghasilkan kebalikan siluet (IoU 0,0004) | polaritas bitmap potrace dibalik; IoU 0,988 |
| Komentar sisipan mematikan `.resize()` (logo 4x lebih kecil, gradasi tak terlihat) | baris dibetulkan; diukur ulang |
| Ikon "70" terpotong datar di dasar cincin | batas potong dipindah (y 1250 → 1330) |
| Overflow 34 px di 320 px (footer), 22 px (tabel kontras) | kolom footer 1 kolom di mobile; tabel dibungkus area gulir |
| Landmark ganda (hero dan tema berjudul sama), nama aksesibel ≠ teks tampak pada tautan merek | label hero dilepas; `aria-label` merek dihapus |
| Hitung mundur mobile jatuh ke 3+1 kotak | grid 4 kolom |
| Judul hero pecah 3 baris | dua baris tegas |
| Teks makna logo hasil tafsir sendiri | diganti `TODO` |

### Belum diuji / belum diketahui
- Safari dan Firefox, perangkat nyata, jaringan nyata (hanya Chromium).
- **Kontras teks di atas video/foto bergerak** (hero): overlay navy dirancang agar terbaca, tetapi tidak diukur per-frame; axe tidak dapat menilai latar gradasi/video.
- "Biru muda di navy" (4,66:1) hanya margin tipis; di atas bagian gradasi yang lebih terang kontrasnya bisa turun (dipakai untuk label kecil/eyebrow).
- Hasil Lighthouse di hosting sebenarnya; `/_styleguide` di balik login belum ada (hanya mockup).
- Keluarga font: apakah Archivo mewakili huruf logo secara memuaskan - penilaian visual Bapak.

---

## 6. Keputusan yang saya perlukan

1. **Setujui arah desain** (navy + gradasi biru logo, lengkung span, hero video, font Archivo + Inter)? Atau ada referensi/revisi?
2. **Ekspor ulang logo dari CorelDRAW** (SVG kurva + gradasi, PNG 4000 px): diperlukan sebelum cetak; web sudah memadai dengan rekonstruksi ini.
3. **Naskah makna logo** dan aturan pemakaian resmi (ruang bebas, ukuran minimum): dari pembuat/panitia, atau setujui usulan di 1.3.
4. Penomoran/penghitungan agenda baru (9 agenda) dan judul hero.
5. Footer/lokasi: setuju **tanpa peta tersemat** (privasi dan kecepatan)?
6. Lanjut ke **Gerbang 3 (Fondasi)**: pertanyaan Gerbang 1 yang belum terjawab (akses repo lama untuk kunci publik sertifikat, versi PHP/SSH/document root Hostinger, captcha) tetap berlaku dan memakai default bila tidak dijawab.

---

## 7. Revisi desain (menanggapi: "terlalu terlihat AI-generated dan plain, logo ITS tidak ada")

**Diagnosis.** Versi pertama memakai pola generik (kartu membulat seragam, lencana pil, kaca-buram, teks gradasi, angka berkontur). Logo ITS/Departemen memang belum dimasukkan.

**Arah baru: bahasa gambar teknik sipil.** Tipografi kapital rapat (Archivo, sumbu lebar 76%) seperti huruf logo; label mono (IBM Plex Mono) bergaya stasioning ("STA 0+06"); garis dimensi "1957 ↔ 70 TAHUN ↔ 2027"; kisi blueprint; tanda potong pada pelat logo; tombol persegi; foto kampus nyata dari video hero dalam duotone navy.
- **Agenda** digambar sebagai jembatan lengkung (dek = waktu, gantungan = agenda, penanda "KINI"), diikuti daftar baris bergaya tabel stasiun. Grafik disembunyikan di bawah 760 px (daftar tetap).
- **Tema**: dua pilar foto (Sambung Rasa / Sambang Kampus) dihubungkan satu lengkung.
- **Sponsor/Kontak**: foto papan Departemen Teknik Sipil dan gerbang kampus (duotone), tanpa peta tersemat.

**Logo ITS.** Lockup resmi ITS + "Departemen Teknik Sipil" dipasang di header (kiri, dipisah garis tipis dari logo 70th), footer ("Diselenggarakan oleh"), dan lockup co-brand di beranda dan halaman Identitas Logo. **Keterbatasan:** file hanya raster 697×212 px yang diambil dari situs lama (`/brand/its-teknik-sipil*.png`); tajam di header tetapi tidak layak untuk cetak/layar retina besar. **Mohon file vektor resmi (SVG/AI/CDR) dan konfirmasi izin pemakaian logo ITS.**

**Foto.** Lima still dari video hero situs lama (gerbang ITS, ring road layang, papan Departemen, gerbang "Civil Engineering", halaman) - duotone navy. Pastikan panitia berhak memakai materi tersebut; idealnya diganti foto dokumentasi resmi.

**Hasil pemeriksaan ulang (otomatis, Chromium):** 36 pemeriksaan lulus, 0 gagal - axe 0 pelanggaran di 4 halaman × 2 lebar, tanpa overflow di 320/390/1440 px, siap CSP, tanpa sumber pihak ketiga, perilaku video hero sama seperti sebelumnya. Cacat yang ditemukan di iterasi ini dan diperbaiki: tautan merek tanpa nama aksesibel pada header solid (kini teks tersembunyi), tautan di dalam `role=img` (nested-interactive), kontras baris "selesai" (redup via opacity → warna solid ink-500), judul hero 3 baris di desktop.

**Belum diuji (tambahan):** Lighthouse belum dijalankan ulang untuk desain baru; kontras teks di atas video/foto tidak diukur per-frame; hanya Chromium; kecocokan visual dengan selera Bapak adalah penilaian subjektif - mohon dinilai pada `design/screens/`.

## 8. Revisi #2 - logo 70 tahun berwarna asli (permintaan: "logo asli muncul, bukan hanya monokrom")

**Diagnosis.** Pada revisi #1 logo 70th hanya tampil putih/monokrom (watermark transparan di hero, versi putih di footer, ikon putih di header saat di atas foto), sehingga warna asli (gradasi biru "7", lengkung "The Connecting Span") tidak pernah terlihat.

**Perubahan.**
- **Header** kini selalu putih; menampilkan lockup ITS/Departemen berwarna dan ikon "70" berwarna asli (bukan versi putih).
- **Hero beranda**: watermark putih dan rel vertikal dihapus; diganti **pelat putih bertanda potong berisi logo lengkap berwarna asli** ("TEKNIK SIPIL ITS · 1957 - 2027 · SAMBUNG RASA SAMBANG KAMPUS") di sisi kanan judul; di layar ≤ 860 px pelat turun di bawah tombol/hitung mundur. Judul disesuaikan agar tetap 2 baris.
- **Footer**: logo putih diganti pelat putih berisi logo berwarna asli. Versi monokrom/putih tetap hanya di halaman Identitas Logo sebagai varian resmi untuk latar gelap.
- Halaman lain (Agenda, Identitas Logo, Panduan Gaya) memakai header putih yang sama.

**Pemeriksaan ulang (otomatis, Chromium):** seluruh pemeriksaan lulus, 0 gagal (axe, overflow 320/390/1440, CSP-ready, tanpa pihak ketiga, perilaku video hero). Tangkapan layar diperbarui di `design/screens/`.

**Belum diuji:** Lighthouse untuk versi ini; kontras teks hero di atas video bergerak; hanya Chromium.

## 9. Revisi #3 - hero ditata ulang: "Langit & Dek" (masukan: panel/kartu logo terasa dipaksakan)

**Diagnosis.** Dua upaya menempelkan logo berwarna di atas foto gelap (kartu putih, lalu panel melengkung) terasa serabutan: logo biru-navy memang tidak cocok dengan latar navy, sehingga selalu butuh "wadah".
**Konsep baru.** Hero dibuat dua lapis seperti jembatan: **langit** (latar terang berkisi blueprint tipis) berisi judul navy dan **logo 70th berwarna asli tanpa wadah** sebagai subjek utama di kanan; **dek** (pita video navy dengan penggaris stasioning di tepi atas) berisi tanggal puncak dan hitung mundur. Warna logo tampil apa adanya di latar terang; video hero tetap ada (dipertahankan di dek, perilaku mp4/webm, reduced-motion, layar kecil tidak berubah). Di layar kecil logo berada di atas judul. Footer tetap memakai pelat putih.
**Perbaikan selama pengerjaan:** pemeriksaan poster dipindah ke elemen dek; lengkung halaman Agenda sempat hilang (tampil hitam) karena aturan CSS ikut terhapus, sudah dikembalikan.
**Pemeriksaan:** seluruh pemeriksaan otomatis lulus (axe, overflow 320/390/1440, CSP, video). Belum diukur ulang: Lighthouse, kontras teks dek di atas video bergerak.
