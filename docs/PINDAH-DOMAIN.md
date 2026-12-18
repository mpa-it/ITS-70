# Runbook pindah domain: stagits.multipowerabadi.co.id → https://www.tekniksipilits70th.com

Dibuat 18 Des 2026. **Domain tujuan saat ini masih melayani situs lama (Next.js di Vercel).** Pemindahan ini menggantikan
situs yang sedang tayang, jadi lakukan berurutan dan jangan melompati tahap uji.

## Fakta kondisi saat ini (dibaca dari DNS publik, 18 Des 2026)
| Hal | Nilai |
|---|---|
| Nameserver | `ns1.vercel-dns.com`, `ns2.vercel-dns.com` → DNS dikelola di **Vercel DNS** (bukan Hostinger) |
| `tekniksipilits70th.com` (apex) | A ke Vercel, dialihkan 308 ke `www` |
| `www.tekniksipilits70th.com` | A ke Vercel (situs lama, ber-`noindex`) |
| MX | `10 receive-apne1.forge.rmta.net` → **ada email masuk di domain ini; JANGAN diubah/dihapus** |
| TTL record A | 1800 detik (30 menit); apex dan `www` masing-masing 2 record A milik Vercel |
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
2. **Turunkan TTL** record A `www` dan apex ke 60–300 detik; tunggu ≥ 1 jam (TTL lama 1800 detik) sebelum cutover.
3. **Hostinger**: Domain → tambahkan `tekniksipilits70th.com` ke paket hosting yang sama; *document root* diarahkan ke folder publik situs
   (`public_html/stagits`, yaitu folder yang sama dengan staging). Catat **alamat IP hosting** (hPanel → Websites → Dashboard → IP address).
4. **Google Cloud Console** → OAuth client → tambah *Authorized redirect URI*:
   `https://www.tekniksipilits70th.com/admin/masuk/google/kembali` (URI staging dibiarkan sampai selesai).
5. **Bersihkan data uji** (lihat bagian "Data uji" di bawah) dan **cadangkan database** (hPanel → Databases → Export/Backup).
6. Backup `config/.env` ke tempat aman milik Anda (bukan repo, bukan chat).

## Tahap 1: Uji di domain baru SEBELUM DNS diubah (dry-run, tanpa memengaruhi pengunjung)
Di komputer Anda, tambahkan baris ke berkas *hosts* (Windows: `C:\Windows\System32\drivers\etc\hosts`; perlu Admin):
```
<IP-HOSTING>  www.tekniksipilits70th.com
```
**Gunakan jendela Incognito/Private** (HSTS situs lama tersimpan per profil peramban; Incognito tidak membawanya sehingga peringatan sertifikat bisa dilewati). Atau uji dengan `curl.exe -k --resolve www.tekniksipilits70th.com:443:<IP-HOSTING> https://www.tekniksipilits70th.com/health`.
Lalu di server ubah `config/.env`: `APP_FULL_BASE_URL=https://www.tekniksipilits70th.com` dan hapus `APP_STAGING` (**jangan** menambah `APP_ALIAS_HOSTS` dulu),
hapus cache, lalu buka `https://www.tekniksipilits70th.com`. Peramban akan memperingatkan sertifikat (belum terbit sebelum DNS pindah): itu wajar untuk dry-run.
Cek `/health`, beranda, `/agenda`, `/admin/masuk` (+2FA), login Google. **Hapus baris hosts setelah selesai.**
> **Dampak:** selama `.env` memakai domain baru, `stagits...` menjawab 400 (host tidak cocok) sampai cutover. Jadi lakukan dry-run singkat dan lanjutkan
> ke Tahap 2 pada sesi yang sama. Bila dibatalkan: kembalikan `APP_FULL_BASE_URL` ke alamat staging, tambahkan lagi `APP_STAGING=true`, hapus cache.

## Tahap 2: Cutover (pilih jam sepi)
1. SSH, edit `~/its70/stagits-its70/config/.env`:
   - `APP_FULL_BASE_URL=https://www.tekniksipilits70th.com`
   - **hapus** baris `APP_STAGING=...`
   - tambah `APP_ALIAS_HOSTS=stagits.multipowerabadi.co.id`
2. Hapus cache: `rm -rf ~/its70/stagits-its70/tmp/cache/views/* ~/its70/stagits-its70/tmp/cache/persistent/*`
3. Di **Vercel DNS**: untuk `www` dan apex, **hapus kedua record A milik Vercel** lalu **tambah satu record A** ke `<IP-HOSTING>` (TTL 60–300). **Jangan menyentuh MX dan TXT.**
4. Di Hostinger pasang/terbitkan **SSL** untuk `tekniksipilits70th.com` dan `www` (hPanel → Security → SSL; baru bisa setelah DNS terdeteksi, biasanya 5–30 menit).
   **Selama sertifikat belum terbit, pengunjung yang pernah membuka situs lama melihat galat sertifikat tanpa tombol lanjut (HSTS).** Karena itu lakukan cutover di jam sepi dan pantau sampai SSL aktif. Rollback (bagian bawah) tetap tersedia.
5. Uji dari jaringan seluler (bukan jaringan yang sama dengan komputer Anda): `/health`, `/`, `/agenda/civilrun`, `/sponsorship`, `/identitas-logo`,
   `https://tekniksipilits70th.com` (harus 301 ke www), `/admin/masuk` + login Google, `/robots.txt` (tidak lagi `Disallow: /`), `/sitemap.xml` (berisi domain baru).

## Tahap 3: Pemantauan 24 jam & penyelesaian
- Pantau `/health`, `logs/error.log`, dan Info Sistem (Admin → Sistem).
- Setelah stabil: naikkan kembali TTL (mis. 3600), daftarkan `https://www.tekniksipilits70th.com` + sitemap di Google Search Console,
  atur SPF/DKIM bila situs mengirim email dari domain ini (saat ini `EMAIL_FROM` memakai `multipowerabadi.co.id`).
- **Kirim undangan Bukber SETELAH cutover** agar tautan QR memakai domain akhir.
- Hapus redirect URI staging di Google Cloud Console bila tidak dipakai lagi.

## Rollback (bila ada masalah serius)
1. Kembalikan record DNS `www`/apex ke nilai yang dicatat di Tahap 0 (situs lama kembali tayang dalam hitungan menit karena TTL rendah).
2. Di `config/.env` boleh dibiarkan; atau kembalikan `APP_FULL_BASE_URL` ke alamat staging dan tambahkan lagi `APP_STAGING=true`.
3. Database tidak perlu dipulihkan kecuali ada perubahan data yang salah; gunakan cadangan Tahap 0 poin 5.

## Data uji (diputuskan oleh panitia, **jangan dihapus sebelum daftarnya disetujui**)
Basis data staging berisi data percobaan: undangan/pindaian Bukber uji, calon sponsor uji, akun uji, entri audit log. Sebelum domain akhir dibuka,
tentukan mana yang dihapus (usul: semua undangan & pindaian uji, calon sponsor uji, berita/galeri contoh; **pertahankan** akun Super Admin asli,
agenda, panitia, pengaturan). Audit log tidak dihapus (jejak tak boleh diubah).
