# TELAGA v2

Sistem administrasi sekolah berbasis web untuk RA Al Kautsar.

## Status

Perancangan selesai pada 2 Desember 2026. Pengerjaan kode mengikuti tahap dan task di `docs/tasks.md`.

- Rancangan sistem ada di folder `docs/`. Petunjuk untuk Claude Code ada di `CLAUDE.md`.
- Kode versi sebelumnya ada di branch `arsip/v2-awal`.
- Workflow di `.github/` diganti di Task 0.3. Sampai saat itu, CI masih gagal.
- Petunjuk menjalankan proyek di lokal ada di bagian berikut.

## Menjalankan di lokal

Kebutuhan: PHP 8.4 (ekstensi umum Laravel), Composer, Node.js, dan MariaDB 11.x.

1. Buat dua database kosong di MariaDB: `telaga` dan `telaga_test`.
2. Salin `.env.example` menjadi `.env`, lalu isi `DB_PORT` dan `DB_PASSWORD` sesuai MariaDB lokal. Pengembang memakai port 3307.
3. Jalankan `composer setup` (pasang paket, buat kunci aplikasi, migrasi, tautan `public/storage` untuk logo sekolah, pasang paket npm, build).
4. Jalankan `php artisan db:seed` untuk mengisi peran bawaan dan data contoh. Untuk mengulang dari awal: `php artisan migrate:fresh --seed`. Data contoh berisi satu akun aktif untuk setiap peran, dengan kata sandi `password`:

   | Username | Peran |
   |---|---|
   | `admin` | Admin |
   | `operator` | Operator |
   | `kepala` | Kepala RA |
   | `bendahara` | Bendahara |
   | `guru` | Guru |
   | `wali` | Wali |

   Email-nya `<username>@contoh.test`.
5. Jalankan `composer dev`, lalu buka `http://localhost:8000`. Semua peran masuk lewat `/login` dengan email atau username; staf diarahkan ke `/staf`, wali ke `/portal`. Dari perangkat lain di jaringan yang sama, buka `http://<IP-komputer>:8000` (lihat `ipconfig`); izinkan PHP dan Node.js di Windows Firewall untuk jaringan Private. Jika CSS tidak termuat karena komputer punya beberapa adapter jaringan, set variabel lingkungan `VITE_DEV_HOST=<IP-komputer>`. Mode debug aktif, jadi pakai hanya di jaringan yang dipercaya.
   Bila halaman sering tampil tanpa sebagian CSS atau menu sidebar tinggal separuh sesudah berpindah halaman (server bawaan PHP di Windows memotong respons sekitar 64 KB, lihat Task 11.4), jalankan lewat Apache XAMPP memakai `docs/server-lokal/httpd-apache-xampp.conf` (petunjuk di kepala berkas itu), lalu buka `http://localhost:8080`.
6. Email lokal tidak dikirim, tetapi ditulis ke `storage/logs/laravel.log` (`MAIL_MAILER=log`), termasuk tautan aktivasi dan atur ulang kata sandi. `composer dev` sudah menjalankan pekerja antrean untuk antrean `penting`. Turnstile lokal memakai kunci uji Cloudflare dari `.env.example`.

Perintah lain:

| Perintah | Fungsi |
|---|---|
| `npm run build` | Membangun aset. Jalankan sebelum tes atau membuka halaman |
| `composer test` | Menjalankan tes (memakai `telaga_test`) |
| `composer format` | Merapikan kode dengan Pint |
| `composer analyse` | Analisis statis Larastan |
| `composer ci:check` | Pint, Larastan, audit paket, dan tes, sama seperti CI |

Halaman contoh komponen ada di `/komponen` (tidak tersedia di produksi). Jangan memasukkan data anak asli ke komputer pengembang.

## Aturan penting

Tidak ada secret, kata sandi, atau data anak asli di repository.
