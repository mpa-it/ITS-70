# Keamanan

Acuan: OWASP Top 10 dan ASVS Level 2. Laporkan kerentanan secara privat ke official.civilits70@gmail.com (jangan membuka isu publik).

## Kontrol yang sudah ada (Gerbang 3) dan buktinya
| Kontrol | Implementasi | Tes |
|---|---|---|
| Kata sandi | Argon2id, minimal 12 karakter dipaksa di model | `UserTest::testPasswordIsArgon2idAnd...` |
| Brute force | Throttle 5 gagal/akun & 20 gagal/IP per 15 menit; pesan galat generik; hash tiruan agar waktu respons seragam | `ThrottleSettingsIdempotencyTest`, `AuthFlowTest` |
| Sesi | Rotasi ID saat login, cookie Secure/HttpOnly/SameSite=Lax, timeout 60 menit, strict mode, destroy saat keluar | `AuthFlowTest::testLogout...` |
| 2FA TOTP | Wajib untuk Super Admin & Admin; secret terenkripsi libsodium; kode tidak bisa dipakai ulang; throttle | `TotpTest`, `AuthFlowTest`, `SecretBoxTest` |
| RBAC deny-by-default | `RequestPolicy::RULES`; rute/aksi tak terdaftar ditolak; tes menelusuri seluruh rute; tidak ada `fallbacks()` | `RequestPolicyTest`, `SiteAccessTest` |
| IDOR / otorisasi | Peran dicek per aksi; akun nonaktif ditolak; 404 untuk ID tak ada | `AuthFlowTest`, `AdminUsersTest` |
| CSRF | `CsrfProtectionMiddleware` semua POST | `AuthFlowTest::testCsrfRequiredOnLogin` |
| Mass assignment | `User::$_accessible` = hanya name & email; role/hash/status diset eksplisit | `UserTest`, `AdminUsersTest` |
| CSP & header | CSP nonce tanpa `unsafe-inline`, `frame-ancestors 'none'`, nosniff, Referrer/Permissions-Policy, HSTS (HTTPS); juga di halaman galat | `SiteAccessTest` |
| Audit log | Append-only (model menolak ubah/hapus) + rantai hash; verifikasi di panel; IP disimpan sebagai HMAC | `AuditLoggerTest` |
| Rahasia | Hanya via env / `config/app_local.php` (gitignored); `.gitleaks.toml` + gitleaks di CI | CI |
| Idempotensi | Unique index (token form, kunci cron), migrasi dapat diulang | `ThrottleSettingsIdempotencyTest`, migrasi 2x |

## Belum ada (dijadwalkan)
Rate-limit/honeypot/captcha formulir publik, unggah berkas (admin, luar webroot, tolak/sanitasi SVG), tautan bertanda tangan HMAC untuk proposal, verifikasi sertifikat Ed25519: Gerbang 4. Pemindaian gitleaks lokal belum dijalankan (alat tidak tersedia di lingkungan build); dijalankan di CI.

## Kebijakan data (UU PDP)
Data pribadi minimal; IP hanya sebagai HMAC; log percobaan login dipangkas (`LoginThrottle::purge`); data sayembara (KTP, rekening, catatan juri) tidak dimigrasikan.
