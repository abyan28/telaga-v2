# TELAGA v2

Sistem administrasi sekolah berbasis web untuk RA Al Kautsar.

## Status

Perancangan selesai pada 2 Desember 2026. Pengerjaan kode mengikuti tahap dan task di `docs/tasks.md`.

- Rancangan sistem ada di folder `docs/`. Petunjuk untuk Claude Code ada di `CLAUDE.md`.
- Kode versi sebelumnya ada di branch `arsip/v2-awal`.
- Workflow di `.github/` diganti di Task 0.3. Sampai saat itu, CI masih gagal.
- Petunjuk menjalankan proyek di lokal ada di bagian berikut.

## Menjalankan di lokal

Kebutuhan: PHP 8.4 atau lebih baru (ekstensi umum Laravel), Composer, Node.js 22, dan MariaDB 11.4. Di Windows, pengembang memakai Laragon (lihat bagian Laragon di bawah).

1. Buat dua database kosong di MariaDB: `telaga` dan `telaga_test`.
2. Salin `.env.example` menjadi `.env`, lalu isi `DB_PORT` dan `DB_PASSWORD` sesuai MariaDB lokal. Di Laragon, MariaDB memakai port 3306 (bawaan).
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
   Bila halaman sering tampil tanpa sebagian CSS atau menu sidebar tinggal separuh sesudah berpindah halaman (server bawaan PHP di Windows memotong respons sekitar 64 KB, lihat Task 11.4), jalankan lewat Apache Laragon (bagian Laragon di bawah) dan buka `http://telaga.test`, bukan `composer dev`.
6. Email lokal tidak dikirim, tetapi ditulis ke `storage/logs/laravel.log` (`MAIL_MAILER=log`), termasuk tautan aktivasi dan atur ulang kata sandi. `composer dev` sudah menjalankan pekerja antrean untuk antrean `penting`. Turnstile lokal memakai kunci uji Cloudflare dari `.env.example`.

### Laragon (Windows)

Apache sungguhan di Laragon tidak memotong respons seperti server bawaan PHP. Pengaturan yang dipakai pengembang:

1. Pasang Laragon Full. Bawaannya PHP 8.3, jadi tambahkan PHP 8.4 atau lebih baru (build Thread Safe x64) sebagai folder baru di `C:\laragon\bin\php\`, lalu pilih lewat menu Laragon, PHP, Version. Pastikan `extension_dir` di `php.ini` folder itu menunjuk `ext` miliknya (garis miring biasa, misalnya `C:/laragon/bin/php/php-8.5.8-Win32-vs17-x64/ext`).
2. Tambahkan MariaDB 11.4 (sama dengan CI) sebagai folder di `C:\laragon\bin\mysql\` beserta `my.ini` berisi `datadir`, `port=3306`, `bind-address=127.0.0.1`, dan `character-set-server=utf8mb4`, lalu pilih lewat menu MySQL, Version. Laragon hanya menjalankan satu server database. Jangan jalankan layanan MariaDB atau MySQL lain di port yang sama.
3. Hubungkan folder projek ke Laragon tanpa memindahkannya: `mklink /J C:\laragon\www\telaga <folder projek>`. Dengan Auto Virtual Hosts menyala, Start All membuat alamat `http://telaga.test`.
4. Di `.env` set `APP_URL=http://telaga.test`, `DB_PORT=3306`, dan `DB_PASSWORD` sesuai MariaDB. Hapus `public/hot` (sisa `composer dev`) bila ada, lalu jalankan `npm run build`.
5. Node.js 22 bawaan Laragon sama dengan versi CI.
6. Dengan Laragon, `composer dev` tidak diperlukan untuk membuka aplikasi, karena Apache sudah melayaninya. Yang masih dijalankan sendiri:
   - Pekerja antrean (PDF rapor dan buku induk, email, notifikasi), di terminal terpisah: `php artisan queue:listen --queue=penting,cetak,massal,default --tries=1 --timeout=0`. Tanpa ini, pekerjaan yang masuk antrean tidak diproses.
   - Setelah mengubah CSS atau JavaScript: `npm run build`. Bila ingin muat ulang otomatis saat menyunting, jalankan `npm run dev`, dan hapus `public/hot` setiap kali selesai, karena berkas itu membuat halaman mengambil aset dari server Vite.
7. Akses dari jaringan lokal (HP, laptop lain): buat berkas `C:\laragon\etc\apache2\sites-enabled\telaga-lan.conf` berisi satu `VirtualHost *:80` ke `C:/laragon/www/telaga/public` dengan `ServerName telaga-lan.test` dan `ServerAlias *` (salin dari `telaga.test`, berkas bawaannya `auto.telaga.test.conf` ditimpa Laragon, jadi jangan diubah). Reload Apache dari menu Laragon, lalu buka `http://<IP-komputer>/` (lihat `ipconfig`). IP komputer tidak perlu ditulis di berkas. `APP_URL` tidak perlu diubah, aset mengikuti alamat yang dibuka. Windows Firewall perlu mengizinkan port 80 dari jaringan Private; jaringan berstatus Public biasanya memblokirnya. Untuk menyalakan atau mematikan akses ini tanpa mengubah nama berkas sendiri, jalankan `scripts\akses-lan.bat` dengan `aktif`, `mati` (alamat IP tidak membuka TELAGA), `tutup` (Apache hanya menerima sambungan dari komputer ini), atau `status`, lalu Stop dan Start Apache dari Laragon. Untuk membuka TELAGA ke internet (di luar jaringan lokal) lewat Cloudflare Quick Tunnel, nyalakan akses jaringan lokal (`aktif`), lalu jalankan `scripts\tunnel-cloudflare.bat`. Alamat `https://<acak>.trycloudflare.com` muncul di jendela dan berubah tiap kali dijalankan. Siapa pun yang tahu alamatnya bisa membuka aplikasi, jadi jangan dipakai bila `APP_DEBUG=true` bercampur data anak asli. `localhost` dan alamat IP lain juga membuka TELAGA; situs lain di Laragon tetap dibuka lewat nama `.test` masing-masing.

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
