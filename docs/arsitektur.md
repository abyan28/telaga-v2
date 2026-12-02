# Arsitektur TELAGA

## 1. Stack dan hosting

### Stack
- Laravel 13 dengan PHP 8.4. PHP 8.5 juga boleh jika hosting menyediakannya. PHP 8.3 tidak dipakai, karena pembaruan keamanannya berakhir 31 Desember 2027, setahun setelah sistem mulai dipakai. PHP 8.4 mendapat pembaruan keamanan sampai 31 Desember 2028, dan PHP 8.5 sampai 31 Desember 2029.
- Versi PHP di `composer.json` (`config.platform.php`) dikunci ke versi PHP hosting, agar paket yang terpasang di komputer pengembang pasti berjalan di hosting.
- Livewire 4 (mulai 4.2, versi pertama yang mendukung Laravel 13), Alpine bawaan Livewire, dan Tailwind CSS 4.
- Database mengikuti `docs/database.md`.
- CSS dan JS dibangun dengan Vite di komputer pengembang atau di CI, lalu hasilnya ikut diunggah. Server tidak memerlukan Node.js.

### Hosting
Memakai shared hosting. Pindah ke VPS dibahas lagi jika muncul kebutuhan yang tidak dapat dipenuhi shared hosting. Biaya hosting ditanggung sekolah.

Syarat minimum paket hosting:

| Syarat | Alasan |
|---|---|
| PHP 8.4 atau 8.5 dapat dipilih, minimal rilis 8.4.28 atau 8.5.13, dan rutin diperbarui penyedia | Rilis sebelumnya terkena celah keamanan kritis tahun 2026 (CVE-2026-109618, CVE-2026-109619, CVE-2026-115560). Di shared hosting, pembaruan PHP menjadi tugas penyedia. |
| Ekstensi PHP `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` | Kebutuhan Laravel 13, pengolah gambar, dan pembaca Excel |
| Versi MySQL atau MariaDB sesuai `docs/database.md` | Fitur database yang dipakai |
| Akses SSH dan Composer | Memasang paket dan menjalankan migrasi |
| Cron setiap menit | Antrean email dan tugas terjadwal |
| Folder web dapat diarahkan ke `public/` | Kode dan berkas privat tidak dapat dibuka dari browser |
| SSL gratis (HTTPS) | Ada login dan data pribadi |
| Server di Indonesia | Halaman lebih cepat terbuka untuk wali |
| Cadangan otomatis dari penyedia | Pengaman tambahan di luar cadangan sendiri |

Ukuran disk dan kebutuhan email ditetapkan di bagian berikutnya. Setelah itu dibuat perkiraan biaya untuk diajukan ke sekolah.
