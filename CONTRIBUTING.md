# Kontribusi

- Cabang kerja: `claude/stoic-allen-fowytd` (atau cabang fitur). **Jangan mengubah `main` dan jangan membuat PR tanpa persetujuan.**
- Komit kecil dan bermakna. Jangan komit rahasia, `config/app_local.php`, `.env`, data pribadi, atau dump DB.
- Sebelum push: `vendor/bin/phpcs`, `vendor/bin/phpunit`, PHPStan level 8, `composer audit --locked`, gitleaks.
- Setiap rute baru WAJIB punya aturan di `App\Policy\RequestPolicy::RULES` (tes akan gagal jika tidak) dan tes otorisasi.
- Tanpa `style=`/`on*=`/skrip inline (CSP). Teks antarmuka berbahasa Indonesia; jangan menebak data faktual (gelar, tanggal, rekening): beri `TODO` dan tanyakan.
- Migrasi harus idempoten dan tidak pernah menghapus data.
