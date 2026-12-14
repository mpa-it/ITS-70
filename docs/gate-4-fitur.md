# Gerbang 4 — Fitur per plugin

Status: **menunggu persetujuan**. Cabang `claude/stoic-allen-fowytd` (tanpa PR, `main` tidak diubah).

## 1. Yang selesai

| Plugin / bagian | Isi |
|---|---|
| Situs publik | Beranda (hero "Langit & Dek"), layout publik, footer agenda, `/privasi` (ditulis ulang untuk cakupan baru), `/robots.txt`, `/sitemap.xml` |
| Agenda | 9 agenda + seeder idempotens, `/agenda/{slug}`, ICS, status dari tanggal, admin CRUD (kunci optimis, soft delete) |
| Sponsorship | Formulir (honeypot + token waktu bertanda tangan + rate limit), lead idempoten, outbox email (dedupe), proposal PDF di luar webroot (tautan 30 hari / unduh Super Admin tercatat audit), admin lead/proposal/outbox |
| Panitia | `/panitia` publik, admin anggota, seeder 12 anggota |
| Konten (Medkom) | Kalender konten; Medkom hanya ubah, tambah/hapus SA+Admin |
| IdentitasLogo | `/identitas-logo` (varian A–D, unduhan SVG+PNG, co-brand), teks makna & blok pemenang dari admin (blok pemenang default MATI), aturan ruang bebas/ukuran minimum di balik bendera `feature.logo_rules` (default MATI) |
| Redirect 301 | `/logo`, `/logo/*` → `/identitas-logo`; `/masuk`, `/akun` → `/` |
| Inti | `Signer`, `RateLimiter`, `Outbox`/`OutboxSender` (+ perintah `outbox_send`), `SpamGuard` |

## 2. Hasil pengujian (apa adanya)

| Pemeriksaan | Hasil |
|---|---|
| PHPUnit pada **SQLite** | 91 tes / 502 assert — OK |
| PHPUnit pada **MariaDB 10.11** | 91 tes / 502 assert — OK (setelah memperbaiki 1 tes yang bergantung pada id auto-increment) |
| Migrasi dijalankan 2× di MariaDB | 6 migrasi `up`, putaran kedua tanpa perubahan |
| Seeder agenda/panitia dijalankan 2× | Putaran kedua menambah 0 baris |
| PHPStan level 8 | Tanpa error, tanpa baseline |
| PHPCS | 0 error (hanya peringatan panjang baris) |
| `composer audit` / `validate` | Bersih / valid |
| Pemindaian rahasia | **manual** (gitleaks tak tersedia di sini); tidak ada temuan. CI akan menjalankan gitleaks |
| Uji manual | Beranda, `/agenda/civilrun`, `/sponsorship` sama dengan mockup, tanpa error konsol; kirim formulir → 1 lead, 2 outbox, `outbox_send` menandai LOGGED |

**Belum diuji:** cakupan kode (%), Playwright E2E otomatis di CI, Lighthouse pada halaman CakePHP, CI GitHub (belum pernah berjalan), Hostinger, kirim email nyata (SMTP belum dikonfigurasi).

## 3. Belum dikerjakan / diblokir

1. **`/verifikasi` (Ed25519, `S70.1…`) — DIBLOKIR.** Repo lama tidak dapat diakses sesi ini, sehingga **kunci publik** dan **format payload token** tidak ada. Saya tidak menebak format kriptografi. Dibutuhkan: kunci publik, satu token nyata, dan spesifikasi/ kode verifikasi lama. Sampai itu ada, `/verifikasi` belum ada (404). Pertanyaan tetap: apakah masih ada sertifikat yang belum terbit sebelum sistem lama dimatikan?
2. `/_styleguide` admin-only, OG image/favicon meta, manifest — belum.
3. Dokumen SECURITY/CONTRIBUTING belum diperbarui untuk plugin baru.

## 4. Keputusan & data yang dibutuhkan dari Anda

| # | Hal | Status sementara |
|---|---|---|
| 1 | Kunci publik + token nyata + format token untuk `/verifikasi` | blokir |
| 2 | Naskah makna logo | kosong; bagian makna tidak tampil sampai diisi di admin |
| 3 | Tabel manfaat sponsor lengkap (baru 4 baris diketahui) | TODO, tidak dikarang |
| 4 | Ejaan "Nur Bayyiti Monica Karena" (Karina?) dan gelar 6 anggota | tanpa gelar, ejaan lama |
| 5 | Berkas proposal PDF | belum diunggah |
| 6 | SMTP (`EMAIL_TRANSPORT_DEFAULT_URL`, `EMAIL_FROM`) | email hanya dicatat (LOGGED) |
| 7 | Retensi data: saya memakai aturan lama (maks. 2 tahun setelah 20 Nov 2027) | perlu ditinjau hukum |
| 8 | Teks `/privasi` adalah **draf**, perlu tinjauan pihak berwenang | |
| 9 | Judul sponsor "9 agenda · 11 bulan" (lama: 10 agenda · 13 bulan) | asumsi saya, mohon konfirmasi |
| 10 | Logo ITS hanya raster resolusi rendah; SVG logo 70th adalah hasil tracing, bukan master CDR | minta master |
| 11 | Halaman sponsorship & panitia disusun dari sistem desain tanpa mockup terpisah | mohon dicek visual |
| 12 | Captcha: dipakai honeypot + token waktu + rate limit (tanpa pihak ketiga) | bila ingin ALTCHA/Turnstile, putuskan |

## 5. Risiko

- QR sertifikat lama akan 404 sampai `/verifikasi` selesai — jangan matikan sistem lama sebelum itu.
- Tes bergantung pada SQLite dan MariaDB; produksi Hostinger belum diuji (Gerbang 6).
