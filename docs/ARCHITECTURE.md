# Arsitektur (Gerbang 3: fondasi)

```
webroot/            satu-satunya folder publik (css, fonts, img, index.php)
config/             app.php (tanpa rahasia), app_local.php (rahasia, gitignored), Migrations/
src/
  Application.php   urutan middleware: SecurityHeaders > ErrorHandler > Host > Asset > Routing > BodyParser > CSRF
                    > Authentication > TwoFactor > Authorization > RequestAuthorization
  Policy/           RequestPolicy (RBAC deny-by-default)
  Service/          SecretBox, Totp, AuditLogger, LoginThrottle, Settings (+bendera fitur), IdempotencyGuard, JobLock, Clock, Hasher
  Model/            Users (+penguncian optimis, soft delete), AuditLogs (append-only), LoginAttempts, Settings, JobLocks, IdempotencyKeys
  Controller/Admin  Auth, TwoFactor, Dashboard, Users, Settings, AuditLogs;  Health, Pages
  Command/          create_super_admin
templates/ tests/ design/ (rancangan statis Gerbang 2)
```
Prinsip: 12-factor (konfigurasi lewat env), semua waktu UTC (tampil Asia/Jakarta), tanpa rute otomatis, data-driven, fitur di balik bendera.
Modul domain (Agenda, Sponsorship, Panitia, Konten/Medkom, Verifikasi, IdentitasLogo) menjadi plugin di `plugins/` pada Gerbang 4;
layanan inti di atas dipakai bersama (peristiwa/event CakePHP sebagai antarmuka antarmodul).

## Skema Gerbang 3
users, login_attempts, settings, audit_logs, job_locks, idempotency_keys (lihat `config/Migrations/`). Tabel agenda, sponsor_leads,
email_outbox, proposal_downloads menyusul di Gerbang 4 sesuai sketsa di `docs/gate-1-audit-dan-rencana.md`.
