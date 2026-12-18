# Keamanan

Acuan: OWASP Top 10 dan ASVS Level 2. Laporkan kerentanan secara privat ke official.civilits70@gmail.com (jangan membuka isu publik).

## Kontrol yang sudah ada (Gerbang 3) dan buktinya
| Kontrol | Implementasi | Tes |
|---|---|---|
| Kata sandi | Argon2id, minimal 12 karakter dipaksa di model | `UserTest::testPasswordIsArgon2idAnd...` |
| Brute force | Throttle 5 gagal/akun & 20 gagal/IP per 15 menit; pesan galat generik; hash tiruan agar waktu respons seragam | `ThrottleSettingsIdempotencyTest`, `AuthFlowTest` |
| Sesi | Rotasi ID saat login, cookie Secure/HttpOnly/SameSite=Lax, timeout 60 menit, strict mode, destroy saat keluar | `AuthFlowTest::testLogout...` |
| 2FA TOTP | Saklar `feature.two_factor` (bawaan **mati** atas keputusan panitia, hanya Super Admin yang dapat mengubah). Bila menyala: wajib untuk Super Admin & Admin; secret terenkripsi libsodium; kode tidak bisa dipakai ulang; throttle | `TotpTest`, `AuthFlowTest`, `SecretBoxTest` |
| RBAC deny-by-default | `RequestPolicy::RULES`; rute/aksi tak terdaftar ditolak; tes menelusuri seluruh rute; tidak ada `fallbacks()` | `RequestPolicyTest`, `SiteAccessTest` |
| IDOR / otorisasi | Peran dicek per aksi; akun nonaktif ditolak; 404 untuk ID tak ada | `AuthFlowTest`, `AdminUsersTest` |
| CSRF | `CsrfProtectionMiddleware` semua POST | `AuthFlowTest::testCsrfRequiredOnLogin` |
| Mass assignment | `User::$_accessible` = hanya name & email; role/hash/status diset eksplisit | `UserTest`, `AdminUsersTest` |
| CSP & header | CSP nonce tanpa `unsafe-inline`, `frame-ancestors 'none'`, nosniff, Referrer/Permissions-Policy, HSTS (HTTPS); juga di halaman galat | `SiteAccessTest` |
| Audit log | Append-only (model menolak ubah/hapus) + rantai hash; verifikasi di panel; IP disimpan sebagai HMAC | `AuditLoggerTest` |
| Rahasia | Hanya via env / `config/app_local.php` (gitignored); `.gitleaks.toml` + gitleaks di CI | CI |
| Idempotensi | Unique index (token form, kunci cron), migrasi dapat diulang | `ThrottleSettingsIdempotencyTest`, migrasi 2x |

## Kontrol tambahan (Gerbang 4)
| Kontrol | Implementasi | Tes |
|---|---|---|
| Formulir publik | Honeypot `website`, token waktu bertanda tangan (min 3 dtk, maks 2 jam), rate limit 5/jam/IP, token idempotensi unik; penolakan dicatat tanpa IP mentah | `SponsorshipPublicTest::testBotsAreRejected`, `testRateLimitPerIpBlocksSixthAttempt`, `testRejectedAttemptsAreAuditedWithoutRawIp` |
| Tautan proposal | HMAC per-tujuan, kedaluwarsa 30 hari, perbandingan waktu-konstan, semua kegagalan 404, rate limit 30/jam | `testProposalLinkRejectsTamperedExpiredForeignAndMissingFile`, `SignerRateOutboxTest` |
| Unggah proposal | Hanya Super Admin; cek `%PDF-` + finfo, maks 15 MB, simpan di luar webroot, tulis atomik; unduhan tercatat audit | `testSuperAdminUploadsOnlyRealPdfsAndDownloadIsAudited` |
| Header injection e-mail | Karakter kontrol dibuang dari subjek; outbox dedupe key | `testOutboxEnqueueIsIdempotentAndStripsHeaderInjection` |
| Host header | Ditolak bila tak cocok `App.fullBaseUrl`; gagal-tutup bila kosong di produksi | `HostHeaderTest` |
| XSS | Semua keluaran di-escape `h()`; teks makna logo diuji berisi `<script>` | `IdentitasLogoTest::testAdminSavesEscapedText` |
| Berkas sensitif | `.htaccess` menolak `.env/.sql/.sqlite/.log/...`; E2E memastikan `/.env`, `/config/app.php`, `/vendor/...`, `/storage/...` tidak terbuka | `e2e/run.js` |
| Cache | Aset tak berversi tidak lagi `immutable` (temuan Gerbang 5) | pemeriksaan manual |

## Belum ada / terblokir
- Verifikasi sertifikat Ed25519 (`/verifikasi`): terblokir menunggu kunci publik dan format token dari sistem lama. Bendera `feature.verifikasi` MATI dan tautan footer disembunyikan.
- CAPTCHA pihak ketiga tidak dipakai (honeypot + token waktu + rate limit sebagai gantinya).
- Pemindaian gitleaks lokal belum dijalankan (alat tak tersedia di lingkungan build); dijalankan di CI. Pemindaian regex manual: tanpa temuan.

## Kebijakan data (UU PDP)
Data pribadi minimal; IP hanya sebagai HMAC; log percobaan login dipangkas (`LoginThrottle::purge`); data sayembara (KTP, rekening, catatan juri) tidak dimigrasikan.
