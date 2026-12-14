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
Modul domain adalah plugin di `plugins/` (namespace sendiri, rute eksplisit lewat `routes()`, didaftarkan di `Application::bootstrap`):
Agenda, Sponsorship (+ proposal & outbox admin), Panitia, Konten (Medkom), IdentitasLogo. **Verifikasi belum ada** (terblokir, lihat gate-4).
Layanan inti di `src/Service` (Signer, RateLimiter, Outbox, SpamGuard, AuditLogger, Settings/bendera, JobLock, IdempotencyGuard) dipakai bersama;
antarmodul memakai event CakePHP (mis. `Sponsorship.leadCreated`). Migrasi sengaja dipusatkan di `config/Migrations/` agar urutannya satu garis.
Akses tabel plugin memakai trait bertipe (`*TablesTrait`) agar PHPStan level 8 lolos tanpa baseline.

## Skema Gerbang 3
users, login_attempts, settings, audit_logs, job_locks, idempotency_keys (lihat `config/Migrations/`). Gerbang 4 menambah: agendas, email_outbox, rate_hits,
sponsor_packages, sponsor_benefit_rows, sponsor_leads, proposal_downloads, committee_roles, committee_members, content_items.
