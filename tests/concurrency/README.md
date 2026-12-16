# Uji serbu check-in (konkurensi nyata)

Membuktikan kuota tidak pernah terlampaui dan kiriman ulang tidak dihitung dua kali
saat banyak petugas memindai bersamaan. Jalankan di salinan basis data (bukan data acara asli).

```bash
ID=$(php tests/concurrency/setup.php "$PWD" 20 "Rombongan Uji Serbu")
for w in $(seq 1 12); do php tests/concurrency/worker.php "$PWD" $ID 5 unique $w & done; wait
# harapan: tepat 20 "ok", sisanya "full"; invitations.checked_in = 20

ID=$(php tests/concurrency/setup.php "$PWD" 5 "Keluarga Uji Ulang")
for w in $(seq 1 12); do php tests/concurrency/worker.php "$PWD" $ID 3 same $w & done; wait
# harapan: tepat 1 "ok", sisanya "ok*" (duplikat); checked_in = 1
```

Hasil 16 Des 2026 di MariaDB 10.11: 60 percobaan serentak (12 proses) untuk kuota 20 → 20 ok, 40 full,
checked_in = 20; 36 kiriman ulang serentak dengan request_id sama → 1 ok, 35 duplikat, checked_in = 1.
