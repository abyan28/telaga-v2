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

## 2. Struktur kode

### Struktur bawaan Laravel, dikelompokkan per modul
Paket `nwidart/laravel-modules` tidak dipakai, dengan alasan berikut.
- Komponen Livewire di folder `Modules/` tidak dikenali otomatis. Diperlukan paket jembatan yang belum terbukti mendukung Livewire 4, atau pendaftaran manual di setiap modul.
- Modul TELAGA saling terkait erat (lihat Peta antarmodul di `docs/database.md`), sehingga memisahkannya ke folder tersendiri tidak membuatnya berdiri sendiri.
- Fitur mematikan modul tidak diperlukan, karena satu instalasi melayani satu sekolah dan semua fitur dipakai.
- Naik versi Laravel tidak perlu menunggu paket modul diperbarui.

### Modul
| Modul | Isi |
|---|---|
| `Sistem` | Akun, peran, izin, pengaturan, log aktivitas, nomor urut |
| `Kesiswaan` | Tahun ajaran, kelas, penugasan guru, murid, wali |
| `Ppdb` | Periode dan pendaftaran |
| `Keuangan` | Tagihan, pembayaran, kas, tabungan |
| `Absensi` | Absensi murid, pengajuan izin murid, absensi pegawai, pengajuan izin pegawai |
| `Pengumuman` | Pengumuman ke wali |
| `Rapor` | Rapor dan pengukuran tumbuh kembang |
| `Surat` | Template dan surat keluar |
| `Beranda` | Landing page dan dashboard setiap peran |

### Susunan folder
```
app/
  Models/<Modul>/        satu model per tabel, misalnya Models/Keuangan/Tagihan.php
  Livewire/<Modul>/      halaman dan komponen tampilan
  Actions/<Modul>/       aturan bisnis, misalnya CatatPembayaran, TutupBukuKas, TerbitkanRapor
  Enums/<Modul>/         daftar status, misalnya StatusTagihan
resources/views/livewire/<modul>/
routes/web.php           memuat routes/modul/<modul>.php
tests/Feature/<Modul>/
database/migrations/     satu folder, bawaan Laravel
```

- Aturan bisnis ditulis di `Actions/`, tidak di komponen Livewire. Satu aturan dapat dipanggil dari beberapa tempat (misalnya pembayaran dari halaman Bendahara, impor saldo awal, atau bayar dari tabungan) dan dapat dites tanpa membuka halaman.
- Komponen Livewire hanya mengurus tampilan, memeriksa izin dan batas data, lalu memanggil action.

### Konvensi kode
- Nama domain berbahasa Indonesia, mengikuti nama tabel: model, action, enum, nama route, dan kode izin. Istilah teknis Laravel tetap berbahasa Inggris, misalnya `store`, `Policy`, `mount`, dan `render`.
- Komentar berbahasa Indonesia, hanya untuk hal yang tidak terlihat dari kodenya.
- Format kode diperiksa Pint dan analisis statis memakai Larastan. Keduanya dijalankan di CI GitHub bersama tes.

### Tes
- Memakai PHPUnit.
- Database tes memakai MariaDB, bukan SQLite. Banyak aturan dijaga database (`CHECK`, kunci unik, penguncian baris nomor urut), dan SQLite dapat meluluskan tes yang gagal di hosting.
- Yang wajib dites:
  - setiap aturan bisnis di `docs/alur-dan-aturan.md`, terutama keuangan;
  - setiap izin, yaitu peran yang boleh dan peran yang ditolak;
  - batas data, misalnya wali tidak dapat membuka data anak lain.
- Tampilan tidak dites satu per satu. Cukup dipastikan setiap halaman terbuka tanpa error untuk peran yang berhak.

## 3. Email, notifikasi, antrean, dan tugas terjadwal

### Perkiraan jumlah email
Sekitar 600–1.000 email per bulan, dengan puncak sekitar 400 dalam sehari, misalnya saat tagihan SPP terbit bersamaan dengan pengumuman. Pemakaian terbesar: aktivasi akun saat sistem mulai dipakai (~200 sekali), tagihan SPP (~180 per bulan), pembayaran Sah atau Ditolak, pengumuman yang dikirim lewat email, dan rapor terbit.

### Layanan pengirim
- Pengirim utama Mailjet paket gratis: 200 email per hari, maksimal 6.000 per bulan. Brevo pernah dicoba dan gagal.
- Cadangan otomatis memakai email hosting, lewat mailer `failover` Laravel. Email hosting tidak dijadikan pengirim utama, karena IP-nya dipakai bersama banyak situs sehingga mudah masuk spam.
- Alamat pengirim memakai domain sekolah, misalnya `noreply@<domain-sekolah>`. Domain diberi catatan SPF, DKIM, dan DMARC.
- Penyedia diatur di `.env`. Pindah penyedia atau naik ke paket berbayar tidak mengubah kode.
- Isi email (nama murid, nominal tagihan) melewati server penyedia di luar negeri. Hal ini diberitahukan ke Kepala RA.
- Saat mendaftar Mailjet, dicek apakah paket gratis menambahkan logo Mailjet di email.

### Antrean
- Antrean disimpan di database (tabel bawaan `jobs`).
- Shared hosting tidak dapat menjalankan proses terus-menerus. Satu cron di hosting, `* * * * * php artisan schedule:run`, menjalankan antrean setiap menit sampai kosong. Prosesnya dibatasi kurang dari satu menit dan tidak boleh tumpang tindih. Email terkirim paling lambat sekitar satu menit setelah kejadian.
- Email dibagi ke dua antrean:
  - **Penting:** tautan aktivasi, aktivasi ulang, atur ulang kata sandi, dan konfirmasi ganti email. Selalu dikirim saat itu juga.
  - **Massal:** semua email lain. Dibatasi 170 per hari agar kuota harian menyisakan ruang untuk email penting. Sisanya dikirim keesokan harinya. Batas ini disimpan di pengaturan.
- Email tagihan baru digabung per wali. Wali dengan dua anak menerima satu email berisi kedua tagihan.
- Email yang gagal dicoba ulang tiga kali dengan jeda 1 menit, 10 menit, lalu 1 jam. Setelah itu email dianggap gagal dan masuk tabel bawaan `failed_jobs`.

### Daftar email gagal
- Admin punya halaman daftar email gagal, berisi waktu, penerima, jenis email, dan alasan gagal.
- Admin dapat mengirim ulang email dari daftar ini setelah penyebabnya diperbaiki, misalnya alamat email wali dibetulkan.
- Admin menerima notifikasi di sistem untuk setiap email yang gagal.

### Notifikasi di sistem
- Aturan dan daftar kejadiannya ada di bagian 12 `docs/alur-dan-aturan.md`.
- Memakai fitur notifikasi Laravel. Satu kelas notifikasi mengirim ke dua saluran: `database` (selalu) dan `mail` (jika kejadian itu punya email). Notifikasi di sistem disimpan langsung, tidak menunggu antrean.

### Tugas terjadwal

| Tugas | Jadwal |
|---|---|
| Menjalankan antrean | Setiap menit |
| Membuat tagihan SPP bulanan | Setiap hari pukul 00.30. Tagihan dibuat jika tanggal SPP bulan itu sudah tiba dan tagihannya belum ada, sehingga tetap dibuat walaupun server sempat mati. |
| Menonaktifkan akun wali otomatis (syarat di bagian 3 `docs/alur-dan-aturan.md`) | Setiap hari pukul 01.00 |
| Menghapus tautan aktivasi dan atur ulang kata sandi yang kedaluwarsa | Setiap hari |
| Menghapus notifikasi yang lebih dari 12 bulan | Setiap hari |
| Email dan notifikasi rapor pada tanggal pembagian | Setiap hari pukul 06.00 |

- Setiap tugas aman dijalankan ulang tanpa menghasilkan data ganda.
- Pembuatan tagihan SPP dan penonaktifan akun wali dicatat di log aktivitas. Penghapusan tautan dan notifikasi lama tidak dicatat.
- Cadangan database dibahas di bagian pemasangan dan cadangan.
