# Gerbang 1 - Audit & Rencana

Proyek: website baru "Goes to 70th Teknik Sipil ITS" (CakePHP 5 + MySQL/MariaDB, Hostinger).
Tanggal audit: 14 Desember 2026. Status: **menunggu persetujuan; belum ada kode aplikasi**.

Dokumen ini memisahkan tiga hal: **terverifikasi** (saya lihat/ukur sendiri), **asumsi** (default yang saya pilih), dan **belum diketahui** (butuh jawaban/akses dari Bapak).

---

## 0. Temuan yang harus Bapak ketahui lebih dulu

| # | Temuan | Dampak | Usulan |
|---|---|---|---|
| 1 | **Composio tidak tersedia di sesi ini.** Tidak ada CLI/tool Composio; yang ada hanya GitHub MCP dan `gh` dengan cakupan `mpa-it/ITS-70`. Nama akun ("IT-mpa" vs "ITS-repo") tidak bisa diverifikasi. | Instruksi "pakai Composio" tidak dapat dijalankan apa adanya. | Push memakai GitHub API (MCP/`gh api`), lalu saya baca ulang isi branch di remote sebagai bukti. Mohon konfirmasi. |
| 2 | **Repo lama `amanahkeberkahan/sambang70` tidak dapat diakses** (ditolak: di luar akses sesi). | Saya tidak bisa mengambil `src/lib/panitia.ts`, teks agenda, `public/brand`, **kunci publik sertifikat**, dan contoh token `S70.1...` dari kode. | Opsi: (a) beri akses repo itu ke sesi ini; (b) kirim berkas yang dibutuhkan (daftar di bagian 9). Sementara, teks publik saya ambil dari crawl situs. |
| 3 | **Branch kerja:** sistem sesi mewajibkan `claude/stoic-allen-fowytd`, bukan `claude/redesign-70th`. | Hanya nama. | Saya pakai `claude/stoic-allen-fowytd`. Tidak ada PR, `main` tidak disentuh. |
| 4 | **`.gitignore` di repo bergaya CakePHP 3** (`/config/app.php`, `/app/tmp/*`). Untuk CakePHP 5 yang perlu diabaikan adalah `config/app_local.php`, `.env`, `/tmp/*`, `/logs/*`, `/private/*`. | Risiko kebocoran rahasia bila dibiarkan. | Diganti di Gerbang 3 (hal pertama), sebelum commit kode apa pun. |
| 5 | **Logo master belum lengkap.** PNG berwarna/hitam 2000 px hanya saya terima sebagai gambar tempel, bukan berkas. SVG hasil auto-trace: warna datar, tanpa gradasi, **sudut tajam membulat** (terlihat pada pucuk "7"). CDR tidak terbaca vektornya (lihat 5.2). | Ini identitas inti website; kualitas SVG menentukan kesan "profesional". | **Mohon ekspor ulang dari CorelDRAW: SVG (teks diubah ke kurva, gradasi dipertahankan) + PNG 4000 px transparan.** Tanpa itu saya bangun ulang vektornya dari PNG dengan tracing terkendali + gradasi buatan tangan; hasilnya bagus tetapi bukan master resmi. |
| 6 | **Tidak ada `sitemap.xml`, `robots.txt`, maupun endpoint health** di situs lama (semua 404). Header keamanan lama: HSTS, nosniff, X-Frame-Options, Referrer-Policy, Permissions-Policy ada; **CSP tidak ada**. | Baseline SEO/keamanan lama lemah; tidak ada yang perlu "dipertahankan" di sini. | Dibangun baru. |
| 7 | **Lingkungan sesi:** PHP 8.3.6, Node 22, ffmpeg, ImageMagick, Chromium/Playwright ada. **Tidak ada** MySQL server (belum dicek), gitleaks, dig, rsvg. Composer plugin dinonaktifkan. | Memengaruhi cara uji. | MariaDB dipasang untuk uji (Gerbang 3). gitleaks dijalankan di CI. Cek DNS lewat HTTP DoH. |

---

## 1. Inventaris fitur situs lama (hasil crawl 14 Des 2026)

### 1.1 Peta URL dan status HTTP

| URL lama | HTTP | Keputusan | Tujuan baru |
|---|---|---|---|
| `/` | 200 | **Ubah** (redesain, hero video tetap) | `/` |
| `/agenda/bukber` `civilcare` `civilrun` `golf` `halalbihalal` `reunion` `ricec` `talkshow` | 200 | **Pertahankan** (slug sama) | sama |
| `/agenda/launching` | 200 | **Ubah** menjadi "Soft Launching Logo 70th" | sama |
| `/sponsorship` | 200 | **Pertahankan** (+ bersihkan teks sayembara) | sama |
| `/panitia` | 200 | **Pertahankan** | sama |
| `/privasi` | 200 | **Tulis ulang** (isi lama 70% tentang data sayembara) | sama |
| `/verifikasi` | 200 | **Pertahankan read-only** | sama |
| `/logo` (+ `/logo/*`, `/logo/brand-kit`, `/logo/panduan`) | 200 | **Hapus** | 301 ke `/identitas-logo` (bukan beranda; lihat 3) |
| `/masuk` | 200 | **Hapus** (login peserta) | 301 ke `/` |
| `/akun` | 307 ke `/masuk` | **Hapus** | 301 ke `/` |
| `/agenda/civilexpo`, `/expo`, `/main-event`, `/puncak` | 404 | Tidak ada (dikonfirmasi, bukan agenda) | tetap 404 |
| `/sitemap.xml`, `/robots.txt`, `/health` | 404 | **Baru** | - |

Tautan eksternal beranda: WhatsApp admin (+62 811-3328-445, "Iqbal"), `official.civilits70@gmail.com`, Instagram/TikTok/YouTube `@civilits70`, Google Maps (Departemen Teknik Sipil ITS, Sukolilo). Pemetaan ini hanya mencakup URL yang tertaut dari halaman publik; **URL yang pernah dibagikan lewat email/WA (mis. tautan dashboard, `/logo/pemenang`) tidak dapat saya lihat** - lihat pertanyaan 6.

### 1.2 Selisih "10 agenda" vs "9 tautan" - terjelaskan

Beranda menampilkan **10 agenda**, tetapi hanya **9** punya halaman `/agenda/*`. Sepuluh itu: (01) Sayembara Logo, yang menaut ke `/logo` bukan `/agenda/...`; lalu 9 agenda ber-slug: launching, bukber, halalbihalal, golf, civilcare, civilrun, ricec, talkshow, reunion. Setelah sayembara dihapus, **angka resmi baru = 9 agenda**, dan teks "10 agenda / sepuluh momen / 13 bulan" tersebar di beranda, sponsorship, dan proposal harus disesuaikan (lihat pertanyaan 4).

### 1.3 Fitur: hapus / pertahankan / ubah

| Fitur lama | Keputusan |
|---|---|
| Hero video + countdown ke 20 Nov 2027 (Graha ITS) | Pertahankan (countdown diperiksa zona waktu WIB) |
| Linimasa agenda 2026-2027, halaman detail agenda, "simpan ke kalender" | Pertahankan, data dari DB |
| Tema "Sambung Rasa / Sambang Kampus" (dua kartu makna) | Pertahankan teks apa adanya |
| Sponsorship: 7 paket (Diamond Rp 300 jt ... Kawan 70th Rp 5 jt), tabel benefit, formulir minat, minta proposal | Pertahankan; hapus baris "Sayembara Logo" dan "10 agenda" |
| Proposal PDF tertutup, tautan bertanda tangan 30 hari, unduhan Super Admin + audit | Pertahankan (di luar webroot) |
| Panitia + gelar | Pertahankan; 6 orang tanpa gelar + `TODO` |
| Chatbot "Asisten 70th" | **Tunda fase 2** (plugin + feature flag) |
| Saklar bahasa ID/EN di header | Ada di situs lama. Disiapkan lewat `__()`; terjemahan EN **tidak dibuat sekarang** kecuali Bapak minta |
| Login/daftar OTP peserta, tim, unggah karya, seleksi, penjurian, rekap, kunci hasil, GSM, sertifikat peserta, email massal, cron sayembara, brand-kit, panduan lomba | **Hapus total** (tidak dimigrasikan) |
| Verifikasi sertifikat (online + verifikator offline) | Online: pertahankan read-only. **Verifikator offline: keputusan terbuka** (pertanyaan 3) |
| Panel admin: agenda, kalender konten Medkom, sponsor, pengaturan, audit log, outbox email | Pertahankan versi ringan |

---

## 2. Aset media: hasil pemeriksaan

**Video hero lama** (`/media/hero-home.mp4`, `.webm`, poster `.jpg`): 1280x720, H.264, 24 fps, **15,75 detik**, 1,5 Mbps; mp4 2,9 MB, webm 2,0 MB, poster 143 KB.
- Isi: rekaman kampus (gerbang ITS, drone, papan Departemen Teknik Sipil, "Civil Engineering"), diberi *color grade* navy-monokrom.
- **Tidak memuat logo lama, teks sayembara, atau animasi branding.** Satu-satunya teks adalah papan nama fisik di lokasi. Aman dipakai ulang tanpa edit konten.
- Rencana: encode ulang (target mp4 <= 1,5 MB, webm <= 1,2 MB, tanpa audio), poster baru WebP/JPG. Overlay gradasi navy dibuat via CSS.

---

## 3. Sitemap baru dan peta redirect

```
/                        Beranda (hero video, linimasa, tema, sponsor, lokasi, kontak)
/agenda/{slug}           9 agenda (launching = Soft Launching Logo 70th)
/identitas-logo          BARU: makna, varian, aturan pakai, unduhan
/sponsorship             + POST formulir, GET /sponsorship/proposal/{token}
/panitia   /privasi
/verifikasi              read-only
/kontak                  (opsional; kontak sudah di beranda)
/health  /sitemap.xml  /robots.txt  /manifest.webmanifest
/admin/*                 login staf + 2FA, agenda, konten Medkom, sponsor, pengaturan, audit, outbox
/_styleguide             hanya admin
```

Redirect 301 (satu aturan, tanpa rantai):
`/logo`, `/logo/*` -> `/identitas-logo` (alasan: tautan sayembara yang tersebar ingin tahu "logo apa yang terpilih"; beranda kurang relevan) | `/masuk`, `/akun` -> `/` | domain alias (`teknikcivilits70th.com`, `www.`, apex) -> `https://www.tekniksipilits70th.com` pada satu hop.

---

## 4. Arsitektur usulan

### 4.1 Plugin CakePHP (satu domain = satu plugin)

| Plugin | Isi | Tabel utama |
|---|---|---|
| `Core` (bukan plugin fitur, library bersama) | Service contract: `MailerInterface`, `StorageInterface`, `CaptchaInterface`, `SignerInterface`; Setting + FeatureFlag; AuditLog; Outbox; Lock/Idempotency | `settings`, `audit_logs`, `email_outbox`, `idempotency_keys`, `job_locks` |
| `Agenda` | agenda, linimasa, countdown | `agendas` (soft delete, `version`) |
| `Panitia` | susunan panitia + gelar | `committee_roles`, `committee_members` |
| `Sponsorship` | paket, formulir minat, tautan proposal | `sponsor_packages`, `sponsor_leads`, `proposal_downloads` |
| `Konten` (Medkom) | kalender konten | `content_items` |
| `Verifikasi` | verifikasi tanda tangan Ed25519 (kunci publik saja) | tanpa tabel; (opsional) `verification_logs` |
| `IdentitasLogo` | halaman + unduhan + blok pemenang (flag) | `logo_assets` |
| `Admin` | login, 2FA, RBAC, UI admin | `users`, `login_attempts`, `totp_secrets` (terenkripsi) |

**Pertimbangan jujur:** delapan plugin untuk situs sekecil ini menambah biaya (route, migrasi, uji ganda). Saya tetap ikuti permintaan Bapak, tetapi saya sarankan **Konten digabung ke `Agenda`** bila Bapak ingin lebih ramping. Fitur masa depan (galeri, donasi, tiket) tetap masuk sebagai plugin baru.

### 4.2 Skema basis data (ringkas, utf8mb4, waktu disimpan UTC)

`users(id, email unique, password_hash, role enum[super_admin, admin, medkom], totp_secret_enc, totp_enabled, failed_logins, locked_until, created, modified)`
`agendas(id, slug unique, seq, title, subtitle, starts_on, ends_on, venue, status, body, published, deleted, version, created, modified)`
`sponsor_leads(id, idem_token unique, name, company, email, phone, package_pref, message, consent_at, consent_text_ver, ip_hash, created)` - IP disimpan ter-hash+garam, bukan mentah.
`email_outbox(id, dedupe_key unique, kind, to_hash/to, status enum[PENDING,SENT,FAILED,LOGGED], attempts, next_attempt_at, last_error, created)`
`proposal_downloads(id, token_id, ip_hash, created)` dengan unique `(token_id, hari)` agar refresh tidak menggandakan.
`audit_logs(id, user_id, action, entity, entity_id, ip, created)` - tabel append-only: akun DB aplikasi **tanpa** `UPDATE/DELETE` pada tabel ini (jika hosting mengizinkan akun DB terpisah; bila tidak, pemicu/trigger).
`settings(key unique, value json, type)`; `feature_flags` sebagai key khusus di `settings`.
`job_locks(name unique, locked_until, owner)` + `GET_LOCK` MySQL sebagai lapisan kedua.

### 4.3 Struktur repo

```
config/  src/  plugins/{Agenda,Panitia,Sponsorship,Konten,Verifikasi,IdentitasLogo,Admin}/
templates/  webroot/ (hanya ini publik)  private/ (proposal, di luar webroot)
tests/  docs/  .github/workflows/ci.yml  bin/deploy.sh
README.md ARCHITECTURE.md CONTRIBUTING.md SECURITY.md RUNBOOK.md
```

---

## 5. Aset logo: penilaian teknis

### 5.1 SVG auto-trace (4096 px)
50 path; warna `#013780` (25), `#01377F` (23), `#0B5AA7` (1), `#3496E4` (1). Teks sudah berupa kurva. **Gradasi hilang** (bagian "O" dan lengkung "span" menjadi datar, tidak sama dengan PNG). **Sudut tajam membulat** (mis. pucuk kiri atas "7"). Dua warna navy hampir identik (selisih 1 nilai) menandakan potongan tracing, bukan desain.
=> Dipakai hanya sebagai referensi bentuk. **Bukan master.**

### 5.2 CDR
Berkas CDR ternyata arsip ZIP (Corel versi 17-22), tetapi isi geometri (`page1-3.dat`, embed) berformat biner milik Corel; tidak dapat didekode andal tanpa CorelDRAW. Yang terbaca: `textinfo.xml` mengonfirmasi **tiga halaman** dan **teks** persis: `TEKNIK SIPIL ITS`, `1957 - 2027`, `SAMBUNG RASA SAMBANG KAMPUS`. Pratinjau hanya 256 px.

### 5.3 Rencana varian (Gerbang 2)
(a) berwarna latar putih, (b) putih untuk latar navy, (c) ikon "70" saja, (d) hitam/mono. Dibuat dari vektor bersih (hasil ekspor Corel bila ada; bila tidak, hasil tracing ulang dari PNG 2000 px yang saya rapikan menjadi Bezier dengan sudut tajam). Setiap varian dirender dan dibandingkan piksel terhadap PNG sebagai bukti.

---

## 6. Model ancaman (STRIDE singkat)

| Aset / permukaan | Ancaman utama | Kontrol |
|---|---|---|
| Login admin | **S**poofing/brute force, pengambilalihan sesi | Argon2id, TOTP, throttle + lockout, regenerasi sesi, cookie Secure/HttpOnly/SameSite |
| Formulir sponsor | **S**pam, **D**oS, duplikasi, XSS tersimpan | rate limit, honeypot+captcha, token idempotensi + unique DB, validasi, `h()` |
| Panel admin | **E**levation of privilege, IDOR | RBAC tolak-default, uji otorisasi per peran, pemeriksaan kepemilikan |
| Proposal PDF | **I**nformation disclosure | tautan HMAC berumur, `hash_equals`, file di luar webroot |
| Unggahan admin (SVG/gambar) | XSS via SVG, **T**ampering | daftar putih, cek MIME, sanitasi/tolak SVG, nama acak |
| Email | **R**epudiation, duplikasi, spoofing | dedupe_key, SPF/DKIM/DMARC, audit |
| Log audit | **R**epudiation | append-only |
| Supply chain | **T**ampering | `composer audit`, lock, gitleaks |
| `/verifikasi` | Enumerasi, **D**oS, token palsu | hanya kunci publik, rate limit, respons seragam |
| DNS cutover | **D**isruption email | salin SPF/DKIM/MX utuh sebelum pindah NS |

---

## 7. Hosting Hostinger: yang harus diverifikasi sebelum Gerbang 3 (belum saya ketahui)

1. Versi PHP tersedia (butuh >= 8.2) dan ekstensi: `intl`, `mbstring`, `pdo_mysql`, `simplexml`, **`sodium`**.
2. Akses SSH dan Composer (jika tidak ada, `vendor/` di-build di CI lalu diunggah).
3. **Document root**: bisa diarahkan ke `webroot/`? Jika tidak, struktur aman: isi `webroot/` ke `public_html`, aplikasi di folder sejajar, plus `.htaccess` penolak.
4. Batas: memori, `max_execution_time`, jumlah proses, **cron minimal interval**, batas email SMTP per jam.
5. Catatan handoff: paket Anda "web hosting bersama" dan juga terlihat opsi Web App Node.js; **Node.js tidak dipakai**.
6. Domain `tekniksipilits70th.com`: di registrar/DNS mana sekarang (Vercel DNS?) dan siapa pemiliknya? Ini menentukan siapa yang bisa memindahkan DNS.

---

## 8. Blind spot dan risiko (jujur)

1. **Cakupan terlalu lebar untuk satu rilis.** Daftar permintaan (2FA, plugin 8, antrean, Playwright, Lighthouse, ASVS L2) setara 3-4 bulan tim kecil. Rekomendasi **dua rilis**: **Rilis 1 (publik)**: beranda, agenda, sponsorship, panitia, privasi, identitas logo, verifikasi, redirect, admin minimal (agenda/pengaturan/sponsor). **Rilis 2**: kalender Medkom, antrean, dll. Rilis 1 yang sudah menggantikan situs lama sudah menutup risiko terbesar (QR sertifikat tetap hidup).
2. **Hasil sayembara belum resmi** dan keaslian karya belum tuntas. Default blok pemenang mati - tepat. Tambahan: sebelum nama/kredit dinyalakan, butuh **persetujuan tertulis pembuat logo** dan **surat keaslian/penyerahan hak** terarsip.
3. **Dua dokumen handoff bertentangan** soal kode inti (handoff2 menulis sertifikat Ed25519 `S70.1...`; handoff1 tidak menyinggungnya) dan soal jam cron. Tidak berdampak ke rancangan, tetapi menunjukkan perlunya satu sumber kebenaran (RUNBOOK).
4. **Kunci publik sertifikat** adalah satu-satunya hal yang membuat QR lama tetap sah. Bila hilang/salah salin, semua QR lama gagal verifikasi. Uji dengan **token sungguhan** wajib sebelum DNS dipindah.
5. **Captcha:** Cloudflare Turnstile memuat skrip pihak ketiga dan bertentangan dengan semangat "tanpa CDN pihak ketiga". Alternatif yang lebih selaras dengan privasi dan tanpa kunci: **honeypot + rate limit + proof-of-work swa-host (ALTCHA)**. Usul saya: ALTCHA sebagai default, Turnstile opsional.
6. **Email di hosting bersama** dibatasi kuota; Resend API lebih andal. Pasang DKIM/SPF/DMARC di DNS baru sebelum cutover.
7. **Privasi:** kebijakan `/privasi` lama menjanjikan perilaku yang tidak ada lagi (juri anonim, OTP). Harus ditulis ulang sesuai kenyataan agar tidak menjadi pernyataan menyesatkan; sebaiknya ditinjau penasihat hukum.
8. **Data lama (Supabase + bucket) berisi KTP/rekening finalis.** Arsip terenkripsi di akun MPA dengan jadwal hapus; bayar hadiah dulu, baru hapus. Itu amanah, bukan sekadar teknis.

---

## 9. Pertanyaan terbuka (butuh jawaban Bapak)

| # | Pertanyaan | Default bila tidak dijawab |
|---|---|---|
| 1 | Akses repo lama: beri akses atau kirim berkas (`src/lib/panitia.ts`, teks agenda, `public/brand/`, **kunci publik sertifikat**, 3 contoh token `S70.1...` nyata, daftar kode agenda)? | Saya lanjut dengan teks hasil crawl; `/verifikasi` ditunda sampai kunci tersedia |
| 2 | Ekspor ulang logo dari CorelDRAW (SVG kurva + gradasi, PNG 4000 px)? | Tracing ulang sendiri dari PNG |
| 3 | **Verifikator Offline** (aplikasi HTML) dipertahankan atau dibuang? Berkas `private/verifikator-template.html` ada di repo lama. | Dibuang; hanya verifikasi online |
| 4 | Angka rangkaian: "9 agenda" atau tetap menyebut "10" dengan Sayembara sebagai arsip? Dan rentang "13 bulan"? | "9 agenda", rentang Des 2026 - Nov 2027 |
| 5 | Soft Launching: tombol "Lihat Pemenang Logo" diganti "Lihat Identitas Logo". Setuju? | Ya |
| 6 | URL sayembara yang pernah dibagikan di email/WA/medsos selain yang tampak di crawl (mis. `/logo/pemenang`, tautan dashboard)? | Semua `/logo/*` -> `/identitas-logo` |
| 7 | Masih ada sertifikat peserta/finalis yang **belum terbit**? | Ditanyakan ulang sebelum situs lama dimatikan |
| 8 | Captcha: ALTCHA (swa-host), Turnstile (butuh kunci), atau honeypot + rate limit saja? | ALTCHA + honeypot + rate limit |
| 9 | Chatbot: tetap ditunda ke fase 2? | Ya |
| 10 | Enam gelar panitia dan ejaan "Nur Bayyiti Monica **Karena**/Karina" | Tanpa gelar + `TODO`; ejaan sesuai situs |
| 11 | Hosting: versi PHP/Composer/SSH/document root (bagian 7), registrar domain, siapa pemilik akun DNS? | Rancang kompatibel struktur aman + `.htaccess` |
| 12 | Bahasa Inggris (saklar EN) dipertahankan sekarang atau ditunda? | Ditunda; kerangka `__()` siap |
| 13 | Satu rilis besar atau **dua rilis** (usulan di 8.1)? | Dua rilis |
| 14 | Konfirmasi: push lewat GitHub API (bukan Composio) ke `claude/stoic-allen-fowytd` | Ya |

---

## 10. Rencana gerbang berikutnya

| Gerbang | Isi | Keluaran |
|---|---|---|
| 2 Desain | token, lockup logo 4 varian (terverifikasi piksel), mockup beranda desktop+mobile + halaman agenda | file HTML statis dapat dilihat |
| 3 Fondasi | kerangka CakePHP 5, `.gitignore` benar, CI (PHPStan, PHPCS, PHPUnit, audit, gitleaks), auth+RBAC+2FA, migrasi, setting+flag | CI hijau, laporan |
| 4 Fitur | per plugin + uji idempotensi (kirim ganda/paralel, cron 2x, migrasi 2x) | laporan uji |
| 5 Mutu | keamanan, idempotensi, bug, performa, aksesibilitas | laporan tertulis berbukti |
| 6 Deploy | subdomain Hostinger, daftar cek cutover, rollback | RUNBOOK |

**Batas kejujuran laporan:** Lighthouse, uji di Hostinger asli, dan cakupan kode hanya akan saya nyatakan lulus bila benar-benar dijalankan; hal yang tidak bisa diuji dari sini (mis. batas hosting, DNS produksi) akan ditulis sebagai "belum diuji".
