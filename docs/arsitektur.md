# Arsitektur TELAGA

## 1. Stack dan hosting

### Stack
- Laravel 13 dengan PHP 8.4. PHP 8.5 juga boleh jika hosting menyediakannya. PHP 8.3 tidak dipakai, karena pembaruan keamanannya berakhir 31 Desember 2027, setahun setelah sistem mulai dipakai. PHP 8.4 mendapat pembaruan keamanan sampai 31 Desember 2028, dan PHP 8.5 sampai 31 Desember 2029.
- Versi PHP di `composer.json` (`config.platform.php`) dikunci ke versi PHP hosting, agar paket yang terpasang di komputer pengembang pasti berjalan di hosting.
- Livewire 4 (mulai 4.2, versi pertama yang mendukung Laravel 13), Alpine bawaan Livewire, dan Tailwind CSS 4.
- Panel staf memakai Filament 5, versi Filament untuk Livewire 4. Portal wali dan halaman publik memakai Blade dan Livewire buatan sendiri. Alasan dan jalan keluarnya ada di bagian 1 `docs/ui-ux.md`. Dukungan Filament 5 untuk Laravel 13 dipastikan dari batasan versi di Composer saat pemasangan.
- Database mengikuti `docs/database.md`.
- CSS dan JS dibangun dengan Vite di komputer pengembang atau di CI, lalu hasilnya ikut diunggah. Server tidak memerlukan Node.js.

Penulisan `.env` lewat `putenv()` dimatikan (`Env::disablePutenv()` di `bootstrap/app.php`), karena tidak aman di server web berutas (Apache `mod_php`): permintaan serentak dapat gagal membaca `APP_KEY`, lalu permintaan Livewire berbalas 404.

### Hosting
Memakai shared hosting. Pindah ke VPS dibahas lagi jika muncul kebutuhan yang tidak dapat dipenuhi shared hosting. Biaya hosting ditanggung sekolah.

Syarat minimum paket hosting:

| Syarat | Alasan |
|---|---|
| PHP 8.4 atau 8.5 dapat dipilih, minimal rilis 8.4.28 atau 8.5.13, dan rutin diperbarui penyedia | Rilis sebelumnya terkena celah keamanan kritis tahun 2026 (CVE-2026-109618, CVE-2026-109619, CVE-2026-115560). Di shared hosting, pembaruan PHP menjadi tugas penyedia. |
| Ekstensi PHP `bcmath`, `ctype`, `curl`, `dom`, `fileinfo`, `gd`, `intl`, `mbstring`, `openssl`, `pdo_mysql`, `tokenizer`, `xml`, `zip` | Kebutuhan Laravel 13, pengolah gambar, dan pembaca Excel |
| Versi MySQL atau MariaDB sesuai `docs/database.md` | Fitur database yang dipakai |
| Akses SSH dengan kunci SSH, dapat dibuka dari alamat IP mana saja | Deploy dari GitHub Actions, yang alamat IP-nya selalu berganti (bagian 9) |
| Cron setiap menit | Antrean email dan tugas terjadwal |
| `mysqldump` dan program di folder home (rclone) dapat dijalankan dari cron | Cadangan (bagian 9) |
| Folder web dapat diarahkan ke `current/public/`, dan symlink diizinkan | Kode dan berkas privat tidak dapat dibuka dari browser, dan rilis diganti dengan memindah tautan (bagian 9) |
| Subdomain dan minimal 2 database | Situs uji (bagian 9) |
| Inode minimal 250.000 | Satu rilis berisi sekitar 30–40 ribu berkas, dan 5 rilis disimpan sekaligus (bagian 9) |
| SSL gratis (HTTPS) | Ada login dan data pribadi |
| Server di Indonesia | Halaman lebih cepat terbuka untuk wali |
| Cadangan otomatis dari penyedia | Pengaman tambahan di luar cadangan sendiri |
| `upload_max_filesize` dan `post_max_size` minimal 12 MB, `memory_limit` minimal 256 MB | Unggahan foto ponsel dan pengolahannya (bagian 5) |
| Disk minimal 10 GB | Perkiraan di bagian 5 |

Perkiraan biaya dan daftar pertanyaan untuk penyedia hosting ada di bagian 9.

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
| `Beranda` | Landing page, berita, galeri, dan beranda setiap peran |

### Susunan folder
```
app/
  Models/<Modul>/        satu model per tabel, misalnya Models/Keuangan/Tagihan.php
  Filament/Resources/<Modul>/   halaman daftar dan formulir panel staf
  Filament/Pages/<Modul>/       halaman khusus panel staf, misalnya verifikasi pembayaran
  Livewire/<Modul>/      halaman portal wali dan halaman publik
  Actions/<Modul>/       aturan bisnis, misalnya CatatPembayaran, TutupBukuKas, TerbitkanRapor
  Enums/<Modul>/         daftar status, misalnya StatusTagihan
resources/views/livewire/<modul>/
routes/web.php           memuat routes/modul/<modul>.php
tests/Feature/<Modul>/
database/migrations/     satu folder, bawaan Laravel
```

- Aturan bisnis ditulis di `Actions/`, tidak di komponen Livewire. Satu aturan dapat dipanggil dari beberapa tempat (misalnya pembayaran dari halaman Bendahara, impor saldo awal, atau bayar dari tabungan) dan dapat dites tanpa membuka halaman.
- Komponen Livewire serta resource dan halaman Filament hanya mengurus tampilan, memeriksa izin dan batas data, lalu memanggil action. Izin di Filament diperiksa lewat Policy Laravel yang membaca kode izin TELAGA.
- Aturan isian untuk data yang diisi dari lebih dari satu halaman ditulis sekali di `Actions/<Modul>/` dan dipakai semua halaman itu, lalu dites sekali. Contoh: formulir PPDB yang diisi wali di portal dan diisi Operator atas nama wali di panel staf, atau biodata murid. Aturan yang ditulis dua kali lama-lama berbeda.

### Konvensi kode
- Nama domain berbahasa Indonesia, mengikuti nama tabel: model, action, enum, nama route, dan kode izin. Istilah teknis Laravel tetap berbahasa Inggris, misalnya `store`, `Policy`, `mount`, dan `render`.
- Setiap fungsi dan method yang ditulis sendiri diberi penjelasan singkat berbahasa Indonesia di atasnya (docblock): apa yang dilakukan, dan alasannya jika tidak terlihat dari kode. Permintaan pemilik projek, agar kode mudah dipahami. Penjelasan ikut diubah setiap kali fungsinya berubah. Contoh:
  ```php
  /**
   * Mencatat pembayaran yang dibawa wali langsung ke sekolah.
   * Pembayaran langsung Sah dan dicatat sebagai uang masuk di kas.
   */
  public function handle(Tagihan $tagihan, int $jumlah): Pembayaran
  ```
- Setiap aturan isian ditulis di server, dan juga dipasang di peramban pada isiannya (bagian 4 `docs/ui-ux.md`). Server tidak pernah mengandalkan pemeriksaan peramban.
- Komentar di dalam isi fungsi hanya untuk hal yang tidak terlihat dari kodenya.
- Lazy loading dilarang di luar produksi (`preventLazyLoading`), sehingga relasi yang dipakai di daftar dimuat sekaligus. Hitungan yang tampil di setiap baris juga dibaca sekaligus, bukan satu kueri per baris.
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
- Pengirim utama Brevo paket gratis lewat SMTP: 300 email per hari. Pengiriman dari komputer pengembang sudah dicoba dan sampai (2026-12-09).
- Cadangan otomatis memakai email hosting, lewat mailer `failover` Laravel. Susunan ini berlaku sampai hosting dibeli. Saat itu kuota email hosting dicek, dan jika memungkinkan email hosting dijadikan pengirim utama (keputusan pemilik projek, 2026-12-09). Yang perlu ikut dicek: IP email hosting dipakai bersama banyak situs, sehingga lebih mudah masuk spam.
- Alamat pengirim memakai domain sekolah, misalnya `noreply@<domain-sekolah>`. Domain diberi catatan SPF, DKIM, dan DMARC.
- Penyedia diatur di `.env`. Pindah penyedia atau naik ke paket berbayar tidak mengubah kode.
- Isi email (nama murid, nominal tagihan) melewati server penyedia di luar negeri. Hal ini diberitahukan ke Kepala RA.
- Saat memasang di hosting, dicek apakah paket gratis menambahkan logo Brevo di email, dan apakah pembatasan alamat IP di Brevo menghalangi server.

### Antrean
- Antrean disimpan di database (tabel bawaan `jobs`).
- Shared hosting tidak dapat menjalankan proses terus-menerus. Satu cron di hosting, `* * * * * php artisan schedule:run`, menjalankan antrean setiap menit sampai kosong. Prosesnya dibatasi kurang dari satu menit dan tidak boleh tumpang tindih. Email terkirim paling lambat sekitar satu menit setelah kejadian.
- Pekerjaan berat yang ditunggu pengguna, misalnya PDF rapor satu kelas, memakai antrean `cetak` yang dikerjakan setelah antrean penting dan sebelum antrean massal.
- Email dibagi ke dua antrean:
  - **Penting:** tautan aktivasi, aktivasi ulang, atur ulang kata sandi, dan konfirmasi ganti email. Selalu dikirim saat itu juga.
  - **Massal:** semua email lain. Dibatasi 170 per hari agar kuota harian menyisakan ruang untuk email penting. Sisanya dikirim keesokan harinya. Batas ini disimpan di pengaturan.
- Email tagihan baru digabung per wali. Wali dengan dua anak menerima satu email berisi kedua tagihan.
- Email yang gagal dicoba ulang tiga kali dengan jeda 1 menit, 10 menit, lalu 1 jam. Setelah itu email dianggap gagal dan masuk tabel bawaan `failed_jobs`.

### Tampilan email
- Semua email memakai satu tampilan (`resources/views/vendor/mail`, Task 14.29): kepala berupa pita hijau Telaga berisi logo di lingkaran putih, nama sekolah, dan subjudul "Sistem Administrasi Sekolah TELAGA"; kartu putih di atas latar kertas hangat `#FAF7F1`; sapaan "Assalamu'alaikum, [nama]"; tombol utama besar di tengah; tautan cadangan berteks kecil yang dapat dipatahkan; dan kaki berisi nama serta alamat sekolah, baris "Butuh bantuan? Hubungi sekolah di WhatsApp [nomor]" (nomor dari Pengaturan, tanpa baris bila kosong), dan keterangan bahwa email dikirim otomatis.
- Email yang memuat data (Tagihan Baru, Pembayaran Sah, Pembayaran Ditolak) menampilkannya di kotak rincian berlatar `#F3EEE4`: label di kiri, nilai di kanan. Kelas notifikasinya mengisi `rincian()` dan `pengantarEmail()`.
- Logo memakai logo yang diunggah di Pengaturan, atau logo bawaan `public/images/logo-ra.png` bila belum ada (`Pengaturan::urlLogoEmail()`), selalu beralamat mutlak dari `APP_URL`.
- Tampilan terang saja, tanpa mode gelap. Gambar baru terbuka dari kotak masuk bila `APP_URL` berupa alamat yang dapat dijangkau penerima, sehingga di komputer pengembang hanya tampil saat email dibuka di komputer itu, dan email sungguhan diperiksa saat pemasangan (Task P.6). Di lokal, isi email diperiksa lewat `storage/logs/laravel.log`.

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
| Menghapus PDF rapor satu kelas, buku induk, dan Excel impor yang lebih dari 24 jam | Setiap jam |
| Email dan notifikasi rapor pada tanggal pembagian | Setiap hari pukul 06.00 |
| Memeriksa waktu cadangan terakhir yang berhasil (bagian 9) | Setiap hari pukul 08.00 |

- Setiap tugas aman dijalankan ulang tanpa menghasilkan data ganda.
- Pembuatan tagihan SPP dan penonaktifan akun wali dicatat di log aktivitas. Penghapusan tautan dan notifikasi lama tidak dicatat.

## 4. Keamanan akun dan data

### Masa berlaku tautan

| Tautan | Masa berlaku | Alasan |
|---|---|---|
| Aktivasi akun baru, termasuk aktivasi massal dan "salin tautan" | 7 hari | Wali sering tidak langsung membuka email, dan email massal dapat tertunda 1–2 hari karena kuota harian |
| Aktivasi ulang | 24 jam | Diminta sendiri oleh wali |
| Konfirmasi ganti email | 24 jam | Diminta sendiri oleh pengguna |
| Atur ulang kata sandi | 60 menit | Paling berbahaya jika bocor |

### Kata sandi
- Minimal 8 karakter, tanpa syarat wajib huruf besar, angka, atau simbol. Syarat rumit mendorong pola yang mudah ditebak dan kata sandi yang ditulis di kertas.
- Kata sandi yang pernah bocor ditolak, memakai aturan `Password::uncompromised()` Laravel. Yang dikirim ke layanan Have I Been Pwned hanya 5 karakter awal hash-nya, bukan kata sandinya.
- Kata sandi tidak boleh sama dengan email atau username.
- Isian kata sandi punya tombol untuk melihat yang diketik.
- Tidak ada kewajiban mengganti kata sandi berkala.
- Hash memakai bcrypt bawaan Laravel.

### Batas percobaan

| Tindakan | Batas | Jika terlampaui |
|---|---|---|
| Login gagal untuk satu akun dari satu alamat IP | 10 kali per menit | Tunggu 1 menit |
| Login gagal untuk satu akun dari alamat IP mana pun | 20 kali dalam 15 menit | Tunggu 15 menit |
| Formulir publik yang mengirim email, per alamat email | 5 kali per jam | Tunggu; lama tunggunya ditampilkan |
| Formulir publik yang mengirim email, per alamat IP | 20 kali per jam | Tunggu; lama tunggunya ditampilkan |

- Kata sandi saat ini yang diminta Ganti Kata Sandi, Ganti Email, dan Keluar dari Perangkat Lain dibatasi 10 kali salah per 15 menit per akun, dihitung bersama ketiganya (`PeriksaKataSandiSaatIni`, spec 10.1). Selama batas berlaku, kata sandi yang benar pun ditolak sampai waktunya habis.
- Akun tidak pernah dikunci permanen karena salah kata sandi. Penguncian permanen dapat dipakai orang lain untuk sengaja mengunci akun wali.
- Batas login tidak dihitung per IP saja, karena banyak wali dapat memakai jaringan yang sama, misalnya wifi sekolah.
- Formulir publik yang mengirim email adalah pendaftaran akun PPDB, lupa kata sandi, dan permintaan aktivasi ulang. Ketiganya juga dilindungi Cloudflare Turnstile, agar bot tidak menghabiskan kuota email.
- **Layanan luar OpenRouteService** menghitung jarak dan waktu tempuh rumah ke sekolah (alur 5, Data tambahan untuk EMIS; Task 5.9). Dipanggil dari server ke `https://api.heigit.org/openrouteservice` (host lama `api.openrouteservice.org` sudah dimatikan) dengan kunci API di `.env` (`ORS_API_KEY`, dikirim lewat header `Authorization`, tidak masuk repository), batas waktu 5 detik, dan kegagalannya tidak menghalangi penyimpanan. Hanya dua koordinat yang dikirim dan koordinat tidak ditulis ke log. Kuota gratis akun sekolah (dashboard `account.heigit.org`, 2026-12-07): Directions 2.000 per hari dan 40 per menit; kuota habis menghasilkan 403 atau 429. Pemakaian dibatasi sendiri 20 per jam per akun dan 600 per hari untuk seluruh sistem. Rinciannya di `docs/spec/5.9-jarak-otomatis-openrouteservice.md`.
- Pesan di layar formulir publik, termasuk saat batas terlampaui, ada di bagian 3 `docs/alur-dan-aturan.md`.

### Sesi
- Sesi disimpan di database (tabel bawaan `sessions`) dan berakhir setelah 2 jam tidak dipakai.
- "Ingat saya" berlaku 90 hari untuk akun yang hanya berperan Wali, dan 14 hari untuk akun yang punya peran lain. Akun staf punya akses lebih luas, misalnya keuangan dan data semua murid.
- Profil punya tombol "Keluar dari semua perangkat", misalnya saat ponsel hilang.

### Verifikasi dua langkah
Belum dipakai, agar tidak menyulitkan Admin dan Operator. Dapat ditambahkan nanti untuk Admin.

### Log aktivitas
Hak `UPDATE` dan `DELETE` akun database pada tabel `log_aktivitas` tidak dicabut. Shared hosting (cPanel) mengatur hak per database, bukan per tabel, dan biasanya tidak mengizinkan `GRANT` atau trigger. Log dilindungi dengan cara berikut:
- aplikasi tidak menyediakan cara mengubah atau menghapus log;
- kata sandi database hanya ada di `.env`;
- cadangan harian, sehingga perubahan log dapat dibandingkan dengan cadangan lama.

### Keamanan dasar
- HTTPS wajib di semua halaman, dengan HSTS. Cookie diberi tanda `Secure` dan `HttpOnly`. Keduanya menyala otomatis jika `APP_URL` berawalan `https://`, sehingga `APP_URL` di hosting wajib memakai https: HTTP dialihkan ke HTTPS, HSTS satu tahun termasuk subdomain, dan cookie bertanda `Secure` (`SESSION_SECURE_COOKIE` tetap dapat menimpanya). Di lokal (`http://`) tidak ada yang berubah.
- Perlindungan CSRF dan escape isian di tampilan memakai bawaan Laravel dan Blade.
- `APP_DEBUG=false` di hosting.
- Header keamanan, dipasang middleware `HeaderKeamanan` untuk semua respons: halaman hanya boleh dimuat di dalam frame situs sendiri (`X-Frame-Options: SAMEORIGIN`), jenis berkas tidak ditebak browser (`X-Content-Type-Options: nosniff`), dan `Referrer-Policy: strict-origin-when-cross-origin`, agar server peta OpenStreetMap tetap menerima asal situs tanpa alamat lengkap yang dapat memuat token.
- Folder `public/storage` menolak berkas skrip (`.php`, `.phtml`, `.phar`) lewat `public/.htaccess`.
- Excel buatan TELAGA dibuat lewat `PengikatNilaiAman::bukuBaru()`, sehingga isian berawalan `=` tetap teks dan tidak berjalan sebagai rumus saat dibuka.
- Content-Security-Policy (CSP) tidak dipasang. Livewire, Alpine, dan Filament memakai skrip dan gaya inline, sehingga CSP ketat merusak halaman. Perlindungan dari skrip sisipan bersandar pada escape Blade dan penolakan SVG saat unggah (bagian 5).
- `composer audit` dijalankan di CI, ditambah Dependabot.
- NIK dan Nomor KK tidak dienkripsi per kolom, karena pengecekan NIK ganda dan pencarian menjadi rumit. Perlindungannya lewat izin, batas data, HTTPS, dan cadangan yang dienkripsi.

## 5. Penyimpanan berkas

### Lokasi
- Berkas disimpan di disk hosting, di folder privat di luar `public/`. Setiap unduhan melewati aplikasi, yang memeriksa izin dan batas data lebih dulu. Misalnya, wali hanya dapat membuka berkas anaknya sendiri.
- Pengecualian: logo sekolah dan berkas situs web (foto pembuka, karya anak, foto berita, foto galeri, dan foto kartu) disimpan di folder publik, karena tampil di landing page untuk siapa saja.
- Kode memakai `Storage` Laravel, sehingga pindah ke penyimpanan awan (misalnya Cloudflare R2) cukup dengan mengubah pengaturan.
- Nama berkas di disk dibuat acak. Nama asli dari pengguna hanya disimpan di database untuk ditampilkan.
- Berkas Word surat (template, Draf, dan terbit) disimpan privat (bagian 6, Template surat). PDF rapor dan Excel ekspor tidak disimpan. Semuanya dibuat saat diunduh dari data yang tersimpan. Pengecualian: PDF rapor satu kelas dan buku induk disimpan sementara 24 jam (bagian 6).

### Format dan batas ukuran unggah

| Berkas | Format | Batas per berkas |
|---|---|---|
| Foto kegiatan untuk lampiran rapor | JPG, PNG, WebP | 10 MB |
| Dokumen PPDB, KK dan akta murid, bukti transfer, lampiran pengajuan izin murid dan pegawai, nota kas, pindaian surat | JPG, PNG, WebP, PDF | 5 MB |
| Foto anak (dokumen PPDB), foto pegawai | JPG, PNG, WebP | 5 MB |
| Template surat dan berkas Word surat | DOCX tanpa makro | 5 MB |
| Lampiran pengumuman | JPG, PNG, WebP, PDF | 5 MB, paling banyak 5 berkas per pengumuman |
| Logo sekolah | PNG, JPG | 1 MB |
| Foto pembuka, foto berita, foto galeri, foto kartu Pembiasaan Islami dan Fasilitas | JPG, PNG, WebP | 10 MB |
| Karya anak (pindaian gambar murid) | PNG, JPG | 5 MB |
| Excel impor data murid | `.xlsx` | 5 MB |

- Jenis berkas diperiksa dari isinya, bukan dari nama atau ekstensinya.
- SVG dan jenis lain tidak diterima, karena SVG dapat berisi skrip.
- Foto HEIC dari iPhone diubah otomatis oleh iPhone menjadi JPG saat diunggah lewat browser.

### Pengecilan foto
Semua gambar dikecilkan di server saat diunggah. Berkas aslinya tidak disimpan.

| Berkas | Sisi terpanjang | Mutu JPG | Perkiraan hasil |
|---|---|---|---|
| Foto kegiatan | 1280 px | 80% | 150–250 KB |
| Dokumen PPDB selain foto anak, bukti transfer, lampiran pengajuan, nota, pindaian surat, gambar lampiran pengumuman | 2000 px | 85% | 300–500 KB |
| Foto anak, foto pegawai | 800 px | 85% | 80–120 KB |
| Foto pembuka, foto berita, foto galeri | 1600 px | 80% | 200–350 KB |
| Foto kartu Pembiasaan Islami dan Fasilitas | 1000 px | 80% | 80–150 KB |
| Karya anak | 800 px | PNG tetap PNG agar latar transparan terjaga | 100–300 KB |

- Gambar yang lebih kecil dari ukuran di atas tidak diperbesar.
- Gambar diputar dulu sesuai posisi saat dipotret.
- Data tambahan di dalam foto, termasuk lokasi GPS dan info kamera, dihapus.
- PDF disimpan apa adanya.
- Pengolahan memakai Intervention Image dengan driver GD.

### Berkas sementara dan penghapusan
- Unggahan sementara Livewire yang tidak jadi disimpan dihapus otomatis setelah 24 jam.
- Excel impor dihapus setelah impornya selesai, atau paling lambat 24 jam.
- Berkas yang diganti, atau yang datanya dihapus, ikut dihapus dari disk (lihat `docs/database.md`).
- Berkas lain disimpan tanpa batas waktu, termasuk bukti transfer, karena merupakan catatan keuangan.

### Keselarasan berkas dan database
Berkas di disk dan baris di database tidak boleh berselisih, misalnya berkas tersimpan tetapi barisnya tidak ada (berkas yatim).
- Berkas ditulis ke disk lebih dulu, lalu barisnya disimpan. Jika penyimpanan baris gagal, berkas yang baru ditulis langsung dihapus dari disk.
- Jika penyimpanan berada di dalam transaksi database dan transaksi itu dibatalkan (rollback), berkas yang baru ditulis ikut dihapus (`DB::afterRollBack`).
- Berkas lama yang diganti dihapus dari disk hanya setelah transaksi berhasil (`DB::afterCommit`), agar tidak ada baris yang merujuk berkas yang sudah hilang.
- Semua unggahan lewat satu action bersama di `app/Actions/Sistem/`, sehingga aturan ini tidak diulang di setiap modul (dikerjakan di Task 2.3). Tesnya mencakup penyimpanan yang gagal dan rollback.

### Perkiraan ukuran disk

| Berkas per tahun | Perkiraan |
|---|---|
| Bukti transfer, sekitar 150 per bulan | 550 MB |
| Foto kegiatan, 6 kelas × 2 semester × sekitar 60 foto | 150 MB |
| Dokumen PPDB, sekitar 60 pendaftar | 100 MB |
| Lampiran pengajuan, nota, lampiran pengumuman, pindaian surat, berkas Word surat | 200 MB |
| Foto berita dan galeri, sekitar 100 | 30 MB |
| Total | sekitar 1 GB |

Ditambah aplikasi sekitar 200 MB dan database di bawah 500 MB untuk beberapa tahun. Disk hosting 10 GB cukup untuk lebih dari 5 tahun, dengan cadangan disimpan di luar hosting.

## 6. PDF, Word, dan Excel

### Alat
Shared hosting tidak dapat menjalankan Chromium atau LibreOffice, sehingga semua alat berupa paket PHP murni.

| Kebutuhan | Alat | Keterangan |
|---|---|---|
| PDF | `barryvdh/laravel-dompdf` 3.1.2 ke atas | Versi pertama yang mendukung Laravel 13. Halaman disusun dengan HTML dan CSS sederhana. |
| Gabung PDF | `setasign/fpdi` dengan `setasign/fpdf` | Menyatukan PDF per murid menjadi PDF satu kelas |
| Word | PhpWord 1.4 ke atas | `TemplateProcessor` membaca dan mengisi penanda `${…}` di berkas Word surat; contoh template dibuat dengan penulis Word2007 |
| Excel | PhpSpreadsheet, tanpa paket pembungkus | Data TELAGA kecil, sekitar 200 baris |
| Unduh Data di kartu datatable panel staf | OpenSpout (sudah terpasang sebagai dependensi Filament) | Berkas `.xlsx` sederhana: satu baris judul tebal lalu isi tabel, paling banyak 5.000 baris. Ekspor berformat khusus (EMIS, laporan) tetap memakai PhpSpreadsheet |

- Huruf disertakan di aplikasi: Arimo (biasa, tebal, miring, tebal miring) sebagai pengganti Arial, Tinos sebagai pengganti Times New Roman, dan Carlito sebagai pengganti Calibri. Semuanya berlisensi OFL. Ukurannya sama persis dengan aslinya, sehingga tata letak tidak bergeser, dan lisensinya boleh disertakan.
- Template di `referensi/` tidak memuat tulisan Arab. Jika kelak dibutuhkan, alat PDF diganti ke mPDF, karena dompdf tidak dapat menyusun huruf Arab dengan benar.

### Template surat
- Surat dibuat dan disunting di Word, bukan di editor sistem (Task 14.31). Template jenis surat berupa berkas `.docx` yang diunggah Admin dan tidak wajib; jenis tanpa template mengharuskan Operator mengunggah berkas Word setiap membuat surat.
- Isian otomatis ditulis sebagai penanda `${kunci}`, misalnya `${nama_murid}`. Daftar penanda ditulis di `App\Support\Surat\PenandaSurat` dan tampil di halaman Jenis Surat dan Buat Surat dengan tombol salin, beserta contoh template Word buatan sistem. Penanda yang dipecah Word menjadi beberapa bagian tetap terbaca karena `TemplateProcessor` menyatukannya.
- Berkas wajib memuat `${nomor}`. Penanda yang tidak dikenal, atau penanda data yang tidak sesuai sumber data jenisnya, ditolak dengan menyebut penandanya.
- Penanda data (sekolah, murid, pegawai) diisi saat Draf dibuat atau berkasnya diganti. `${nomor}`, `${tanggal}`, `${nama_penanda}`, `${jabatan_penanda}`, `${nuptk_penanda}`, dan `${ttd}` diisi saat terbit. `${ttd}` diganti gambar tanda tangan Kepala RA yang ditimpa stempel (digabung dengan GD, tinggi 2,2 cm bila penandanya tidak menyebut ukuran seperti `${ttd:5cm:2cm}`) hanya bila pemilik gambar sama dengan penanda tangan; selain itu diganti ruang kosong untuk tanda tangan basah.
- Kop surat dan blok tanda tangan ditulis Admin di template. Ukuran kertas mengikuti berkas Word. Sistem tidak membuat PDF surat, karena Word tidak dapat diubah menjadi PDF yang rapi tanpa LibreOffice. PDF dibuat Operator dari Word bila perlu, dan scan atau PDF final dapat diunggah sebagai Scan Surat.
- Keamanan berkas: hanya `.docx` sampai 5 MB. Berkas `.doc`, `.docm`, berkas dengan tipe isi bermakro atau `vbaProject.bin`, berkas bukan zip, dan zip tanpa `word/document.xml` ditolak. Zip dibatasi 500 entri, 40 MB setelah dibuka, dan rasio 100 untuk entri di atas 1 MB. Semua berkas disimpan privat di `surat/template`, `surat/draf`, dan `surat/terbit`, dan hanya diunduh lewat aplikasi dengan izin.
- Berkas terbit disimpan terpisah dan tidak pernah ditimpa, sehingga perubahan template, data murid, atau pengaturan tidak mengubah surat yang sudah terbit.
- Editor TipTap tetap dipakai untuk isi berita (`App\Filament\Support\EditorTeks`), dan HTML-nya dibersihkan `App\Support\Beranda\HtmlBerita`.

### PDF rapor
- Kertas A4 tegak. Margin mengikuti template rapor: atas 2 cm, kanan 2 cm, bawah 2,7 cm, kiri 2,54 cm. Huruf Arimo 12 pt untuk isi, judul rapor Tinos (Times New Roman) tebal 14 pt, mengikuti template Word. Latar halaman rapor (ikon sekolah yang dipudarkan) dan gambar anak-anak di tengah kaki halaman dipasang di setiap halaman; halaman Dokumentasi Kegiatan memakai latar sendiri (confetti, judulnya sudah menyatu di gambar). Latar dapat diganti Operator di halaman Tampilan Rapor (disimpan privat, bawaannya di `resources/img/rapor/`).
- Lampiran Dokumentasi 8 Dimensi memakai kertas dan huruf yang sama dengan rapor, karena berada di PDF yang sama. Template aslinya memakai kertas Letter dan huruf Century Gothic.
- Kaki halaman (selain halaman lampiran) memuat garis tipis, nama murid di kiri, dan "{nomor} | LCPA" di kanan (Carlito 11 pt, mengikuti template Word), agar cetakan satu kelas mudah disusun.
- Foto lampiran ditaruh di kotak berukuran tetap, diperkecil tanpa dipotong, dan dirata tengah.
- PDF satu murid dibuat langsung saat diunduh.
- PDF satu kelas dibuat di antrean, karena dapat melewati batas waktu halaman di shared hosting. Guru menekan tombol buat, lalu tombol unduh muncul setelah PDF siap. Berkasnya disimpan sementara 24 jam, lalu dihapus. Setiap rapor dirender sendiri lalu digabung, agar memori tidak membengkak dan nomor halaman mulai dari 1 di setiap murid.
- Rapor yang belum Terbit tetap dapat dicetak staf, dengan tanda pratinjau di setiap halaman.
- Biodata murid dan pegawai (Task 14.21) dibuat langsung saat diunduh, tanpa antrean dan tanpa disimpan: `BuatBiodataMurid` memakai tampilan `cetak.buku-induk` dengan penanda `biodata` (tanpa nomor urut), dan `BuatBiodataPegawai` memakai `cetak.biodata-pegawai`. Izinnya di `MuridPolicy::unduhBiodata` dan `PegawaiPolicy::unduhBiodata`, rutenya `biodata-murid.unduh` dan `biodata-pegawai.unduh`.
- Buku induk dibuat di antrean `cetak` secara bertahap (10 anak per pekerjaan), lalu digabung dengan menulis langsung ke berkas sehingga memori tidak membengkak. Foto kegiatan diperkecil ke 800 px dan latar hias tidak dicetak. Berkasnya terhapus setelah 24 jam. Ukuran 130 murid sekitar 80–100 MB dan pembuatannya belasan menit (diukur 2026-12-08 dengan foto buatan).
- Berkas yang dibuat di antrean menampilkan bilah kemajuan (`App\Support\Cetak\KeadaanBerkas` dan `resources/views/filament/kemajuan-berkas.blade.php`). Fitur antrean baru yang ditunggu pengguna memakai keduanya.
- Sebelum coding fitur rapor, dibuat contoh PDF dari data contoh untuk dicocokkan dengan template.

### PDF lain

| PDF | Kertas |
|---|---|
| Kuitansi | A5 mendatar. Sekolah tidak punya bentuk kuitansi sendiri, sehingga dipakai bentuk standar: kop sekolah, nomor kuitansi, tanggal, nama murid, rincian tagihan yang dibayar, jumlah dalam angka dan huruf, cara bayar, dan kotak Pengesahan berisi nama Bendahara beserta tanggal dan jam sah. Kuitansi elektronik: tanpa tanda tangan dan stempel, logo dari Pengaturan. |
| Tanda terima pembagian tabungan | A4 tegak: kop sekolah di setiap halaman, judul, tahun ajaran, kelas dan wali kelasnya, tabel anak (saldo, potongan beserta tagihannya, diterima, nama penerima, tanda tangan), baris Jumlah, tanda tangan Kepala RA dari pengaturan penanda tangan, dan nomor halaman. |
| Laporan dan rekap | A4, mendatar untuk tabel yang lebar |

### Impor Excel
Berlaku untuk impor data murid lama, tunggakan lama, dan saldo awal tabungan.

1. Pengguna mengunduh template dari sistem. Template berisi baris judul, satu baris contoh, lembar petunjuk, dan pilihan dropdown untuk kolom berpilihan, misalnya jenis kelamin, kelas, dan jenis tagihan.
2. Pengguna mengunggah berkas yang sudah diisi.
3. Sistem menampilkan pratinjau semua baris beserta kesalahan per baris, misalnya "Baris 12: NIK harus 16 angka".
4. Tombol simpan baru aktif jika tidak ada kesalahan. Semua baris disimpan dalam satu transaksi, sehingga tidak ada impor setengah jadi.
5. Semua baris dari satu impor diberi `kode_kelompok` yang sama di log aktivitas.

### Ekspor Excel
- Ikon unduh di bilah alat tabel menjadi menu bila tabel punya pilihan lebih dari satu. "Unduh tabel ini (N baris)" menulis kolom yang sedang tampil. "Unduh data lengkap (N baris)" menulis seluruh isi halaman rincian (kolom tidak mengikuti Atur Kolom, baris mengikuti cari, saringan, tab, dan urutan, paling banyak 5.000 baris), dengan lembar tambahan untuk data bertingkat. Data lengkap ada di tabel Murid (plus Riwayat Kelas), Pendaftaran PPDB (plus Dokumen, Riwayat Status, Tagihan), Pembayaran (plus Rincian Tagihan), dan Pegawai. Hanya pemegang izin `ekspor.data_lengkap` (Admin, Operator, Kepala RA, Bendahara, dan Guru untuk murid kelasnya) yang melihat butirnya, karena berkas memuat NIK dan data sensitif, dan setiap unduhan dicatat sebagai Ekspor data. Aturannya di `App\Actions\Sistem\UnduhDataLengkap`, isi tiap tabel di kelas turunan `App\Support\Ekspor\DataLengkap\`, dan tabel memasangnya lewat parameter `$lengkap` pada `Datatable::pada()`. "Ekspor untuk EMIS" (hanya Murid) juga butir menu itu, bukan tombol terpisah.
- Ekspor EMIS murid berupa dua lembar: satu mengikuti urutan layar isian EMIS (tab Data Siswa, Data Orang Tua, lalu Data Alamat), dan satu ringkas seperti ekspor daftar siswa EMIS (No, Nama, NISN, NIK, tempat dan tanggal lahir, kelas, umur, status, jenis kelamin, alamat, telepon, kebutuhan khusus, disabilitas, nomor KIP/PIP, nama ayah, ibu, dan wali). Isian dan pilihan sudah dicocokkan dengan layar EMIS (`docs/analisis-emis.md`).
- Excel Daftar GTK (dari data pegawai) membantu pengisian EMIS GTK. Excel papan data sekolah berisi dua tabel (alur 4). Keduanya memakai PhpSpreadsheet.
- Peta pemilih koordinat memakai Leaflet dan tile OpenStreetMap tanpa kunci API. Dipasang di data tambahan wali (rumah murid) dan, di panel staf lewat `App\Filament\Forms\PetaKoordinat` (Task 14.18), di Titik Lokasi absen (pin, lingkaran radius, Pakai Lokasi Saya), Isi Halaman tab Kontak (pin), serta Tambah dan Ubah Murid (sama dengan portal wali). Isian lintang dan bujur tetap ada dan ikut berubah saat pin digeser. Skrip peta (`resources/js/peta-lokasi.js`) diambil peramban hanya saat peta tampil, jadi halaman lain tidak memuatnya. Koordinat murid disimpan di `murid` dan hanya dibaca staf berizin.
- Laporan dan rekap menyimpan angka sebagai angka, bukan teks. Rupiah diberi format ribuan dan tanggal memakai format tanggal.
- Baris judul kolom dibekukan. Di atas tabel tertulis judul laporan, saringan yang dipakai, dan waktu unduh.

## 7. Absensi pegawai
Aturannya ada di bagian 10 `docs/alur-dan-aturan.md`. Metode yang dipakai adalah cek lokasi GPS dari browser ponsel, tanpa foto selfie, perangkat terdaftar, QR, atau cek wifi. Alasannya, rekap tidak memengaruhi honor, dan metode lain menambah kerepotan harian bagi pegawai atau Admin.

- Lokasi dibaca dengan Geolocation API browser, dengan `enableHighAccuracy: true`, `maximumAge: 0`, dan batas waktu 20 detik. Geolocation hanya berjalan di HTTPS.
- Batas akurasi 50 meter. Jika ponsel melaporkan akurasi lebih buruk dari itu, absen tidak dikirim, dan pegawai melihat pesan "Lokasi belum akurat, coba lagi di luar ruangan".
- Jarak ke setiap titik dihitung di server dengan rumus haversine. Absen diterima jika jaraknya ke salah satu titik tidak lebih dari radius titik itu.
- Jam absen diambil dari server.
- Radius bawaan 20 meter. GPS di dalam gedung sering meleset lebih dari itu, sehingga pegawai yang ada di sekolah dapat ditolak. Jika sering terjadi, Admin memperbesar radius titik yang bermasalah.
- Aplikasi web tidak dapat mendeteksi lokasi palsu.

### Absen kartu NFC (keputusan 2026-12-16)
Rancangan aturannya ada di bagian 10 `docs/alur-dan-aturan.md`.
- Pembacaan kartu memakai Web NFC (`NDEFReader`), hanya di Chrome Android dan HTTPS. Yang dibaca nomor seri kartu (`serialNumber`). Pemindaian dimulai dengan satu ketukan manual di layar, karena peramban mewajibkan gerakan pengguna. iPhone dan Firefox tidak didukung, sehingga HP absensi harus Android dengan Chrome.
- Layar dijaga menyala dengan Screen Wake Lock API. Kunci itu lepas bila layar dikunci atau tab tersembunyi, jadi halaman memintanya lagi saat kembali tampil dan memberi peringatan bila gagal.
- Layar absen kartu adalah halaman Livewire di panel staf, hanya untuk akun dengan izin memakai layar absen kartu. Nomor seri dikirim ke Action `app/Actions/Absensi/CatatAbsenKartu.php`, yang menentukan Masuk atau Pulang dari data hari itu lalu memakai logika pencatatan yang sama dengan jalur ponsel. Alat ESP32 kelak memanggil Action yang sama lewat endpoint dengan token perangkat.
- Respons berisi hasil, nama, foto (lewat URL bertanda tangan berumur singkat, karena foto pegawai privat), jabatan, jam, dan keterangan. Tidak ada antrean offline.
- Tap diberi batas laju per perangkat agar nomor kartu tidak dapat ditebak berulang.

## 8. Data wilayah

### Sumber dan versi
- Acuan resmi: Kepmendagri No. 300.2.2-2138 Tahun 2025, beserta perubahannya No. 300.2.2-2430 Tahun 2025. Kemendagri menerbitkannya sebagai lampiran PDF, bukan berkas data.
- Sumber data: berkas `db/wilayah.sql` dari repositori `cahyadsn/wilayah` di GitHub (lisensi MIT). Judul berkasnya menyebut Kepmendagri 300.2.2-2138/2025 (terakhir diubah 13 Februari 2026), sedangkan deskripsi repositorinya menyebut 300.2.2-2430/2025. Repositori ini buatan pihak ketiga, jadi beberapa kode, terutama wilayah sekitar sekolah, dicocokkan dengan PDF resmi oleh pengembang saat data diganti.
- Kode pos: berkas `db/wilayah_kodepos.sql` dari repositori `cahyadsn/wilayah_kodepos` (lisensi MIT), yang memakai kode wilayah Kepmendagri 300.2.2-2138/2025 yang sama. Desa yang kodenya tidak ditemukan di sana tidak punya kode pos bawaan.

### Pemuatan
- Data diubah ke format tabel `wilayah`, lalu disimpan di repositori TELAGA sebagai `database/data/wilayah-kepmendagri-2025.csv`. Versi sumbernya tertulis di nama berkas dan di bagian ini.
- Tingkat dan kode induk dihitung dari panjang kode: 2 karakter provinsi, 5 kabupaten/kota, 8 kecamatan, dan 13 desa/kelurahan.
- Berkas SQL sumber tidak disimpan di repositori dan tidak pernah dijalankan. Perintah `php artisan telaga:buat-csv-wilayah <wilayah.sql> <wilayah_kodepos.sql>` hanya membaca barisnya, memeriksa kode dan induknya, lalu menulis CSV.
- Data dimuat dengan `php artisan telaga:muat-wilayah` (sekitar 4 detik untuk 91 ribu baris). Seeder bawaan tidak memuatnya agar tes tetap cepat.

### Pembaruan
- Saat terbit Kepmendagri baru, pengembang membuat CSV baru dengan `telaga:buat-csv-wilayah`, mengganti berkas data, lalu menjalankan `telaga:muat-wilayah` lagi. Nama dan kode pos yang berubah diperbarui, kode baru ditambahkan, dan kode yang hilang ditandai tidak aktif (tidak dihapus). Perintah ini aman diulang dan mencatat satu baris log.
- Kode yang tidak ada lagi di versi baru tidak dihapus, karena mungkin masih dipakai alamat murid. Kode itu ditandai tidak aktif.
- Alamat murid tidak diubah otomatis. Alamat diperbarui saat data murid diubah.

### Pilihan alamat di formulir
- Empat pilihan bertingkat: provinsi, kabupaten/kota, kecamatan, desa/kelurahan.
- Kotak cari desa/kelurahan menampilkan hasil dengan nama lengkap, misalnya "Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat".
- Kabupaten/kota sekolah dari pengaturan terpilih otomatis.
- Kode pos terisi otomatis saat desa/kelurahan dipilih, dan dapat diubah jika tidak sesuai.

### Impor dan ekspor
- Template impor data murid memakai nama desa/kelurahan, kecamatan, dan kabupaten/kota, bukan kode. Sistem mencocokkan nama itu ke kode. Jika tidak cocok atau cocok dengan lebih dari satu wilayah, wilayah dikosongkan dan baris itu diberi peringatan di pratinjau. Peringatan ini tidak menghalangi penyimpanan, tidak seperti kesalahan (bagian 6).
- Ekspor EMIS menulis nama provinsi, kabupaten/kota, kecamatan, dan desa/kelurahan, bukan kode.
- Cadangan database diatur di bagian 9.

## 9. Pemasangan dan cadangan

### Lingkungan

| Lingkungan | Alamat | Database | Email | Isi |
|---|---|---|---|---|
| Lokal | Komputer pengembang | Lokal | Ditulis ke log | Data contoh |
| Uji | `uji.<domain>` (satu alamat untuk landing dan sistem) | `telaga_uji` | Ditulis ke log, tidak ada yang terkirim | Data contoh dari seeder |
| Produksi | `<domain>` untuk landing page, `telaga.<domain>` untuk sistem (lihat Alamat landing dan sistem) | Produksi | Brevo (bagian 3) | Data asli |

Situs uji:
- Berada di akun hosting yang sama dengan produksi, di folder dan database terpisah. Subdomain tidak menambah biaya.
- Setiap rilis dicoba di sini sebelum dipasang ke produksi.
- Berisi murid, wali, tagihan, dan akun fiktif dari seeder. Data contoh dapat dikembalikan ke kondisi awal dengan satu perintah.
- Dilindungi kata sandi tambahan dari server (Directory Privacy di cPanel) dan tidak diindeks mesin pencari.
- Cron berjalan seperti di produksi, kecuali cadangan.
- Data asli hanya boleh ada di situs uji selama uji pemulihan cadangan.

### Domain
- Sekolah belum punya domain. Usulannya `.sch.id`, karena murah dan madrasah termasuk yang boleh mendaftar. Nama domain dan biayanya ditanyakan di pertanyaan 35 `docs/pertanyaan-kepala-ra.md`.
- Dokumen yang biasanya diminta: surat permohonan berkop RA yang ditandatangani Kepala RA, surat kuasa jika yang mendaftar bukan Kepala RA, KTP penanggung jawab, dan izin operasional RA. Daftar pastinya mengikuti registrar.
- Pendaftaran perlu waktu beberapa hari kerja karena dokumen diperiksa PANDI, sehingga diajukan sebelum uji coba.
- Domain dibeli di penyedia yang sama dengan hosting.
- Akun hosting dan domain didaftarkan dengan email sekolah, bukan email pribadi pengembang. Pengembang diberi akses.

### Alamat landing dan sistem
Rencana (2026-12-09, nama domain masih rencana): `alkautsarceria.sch.id` untuk landing page dan `telaga.alkautsarceria.sch.id` untuk sistem. Satu aplikasi Laravel dan satu database melayani kedua alamat.
- Jalur landing (`/`, `/berita`, galeri) hanya hidup di domain utama. Jalur sistem (masuk, `/staf`, `/portal`, daftar PPDB dan formulirnya, tautan email) hanya hidup di `telaga.`. Alamat yang salah host dialihkan, misalnya `<domain>/login` ke `telaga.<domain>/login`, dan `telaga.<domain>/` ke halaman masuk atau beranda jika sudah masuk.
- `APP_URL` memakai alamat `telaga.`, karena tautan di email dibuat dari sana. Alamat landing disimpan di variabel lingkungan sendiri. Jika variabel itu kosong, aplikasi berjalan satu alamat seperti biasa (lokal dan situs uji `uji.<domain>`), sehingga pemisahan baru aktif di produksi.
- Tombol Masuk dan Daftar PPDB di landing memakai alamat penuh ke `telaga.`, dan logo di kartu masuk memakai alamat penuh ke domain utama.
- Cookie sesi tidak diberi `SESSION_DOMAIN`, jadi hanya berlaku di `telaga.`. Kunci Turnstile didaftarkan untuk kedua nama host. Alamat pengirim email tetap `noreply@<domain>`.
- Di cPanel, `telaga.` dibuat sebagai subdomain yang folder webnya sama dengan domain utama (`~/telaga/current/public`). Pertanyaan 9 di Pertanyaan untuk penyedia hosting memastikannya.
- Dikerjakan di Task 11.10: middleware `PisahkanAlamatSitus` (global, bekerja hanya jika `LANDING_URL` diisi; `config/telaga.php`, kunci `alamat_landing`), dan `App\Support\AlamatSitus` untuk tautan lintas host (`urlLanding()`, `urlSistem()`). Jalur landing: `/`, `/berita`, `/berita/*`. Jalur `up` dan `livewire*` hidup di kedua host. Pengalihan permanen (301) hanya untuk GET dan HEAD, dengan query dibawa; metode lain di host yang salah dijawab 404. Host lain (misalnya alamat sementara hosting) dibiarkan, tidak dialihkan.

### Susunan folder di hosting
```
~/telaga/
  releases/<waktu>/     satu folder per rilis
  shared/.env           tidak ikut rilis
  shared/storage/       berkas, log, sesi; dipakai bersama semua rilis
  current -> releases/<waktu>
~/telaga-uji/           susunan yang sama untuk situs uji
~/cadangan/             cadangan lokal, di luar folder web
```

- Folder web domain diarahkan ke `~/telaga/current/public`. Jika cPanel tidak mengizinkan mengubah folder web domain utama, `public_html` diganti dengan tautan ke folder itu.
- Produksi menyimpan 3 rilis terakhir, dan situs uji 2 rilis.

### Deploy
Deploy dijalankan GitHub Actions, yang masuk ke hosting lewat SSH. Hosting tidak perlu mengakses GitHub, dan server tidak memerlukan Composer atau Node.js.

1. Tes, Pint, dan Larastan dijalankan dan harus lulus.
2. CI menjalankan `composer install --no-dev --optimize-autoloader` dan `npm run build`, lalu memaketkan hasilnya.
3. Paket dikirim ke hosting dan dibuka di `releases/<waktu>/`, lalu `shared/.env` dan `shared/storage/` ditautkan, begitu juga `public/storage` (`php artisan storage:link`) agar logo sekolah dan berkas situs web di folder publik dapat dibuka.
4. Database dicadangkan.
5. `php artisan migrate --force`, lalu cache config, route, dan view dibuat.
6. Tautan `current` dipindah ke rilis baru, tanpa jeda layanan. Antrean dimulai ulang dengan `php artisan queue:restart`.
7. Rilis lama di luar batas simpan dihapus.

Aturan:
- Setiap push ke `main` yang lulus tes otomatis dipasang ke situs uji. Commit yang hanya mengubah `docs/` dilewati.
- Produksi hanya dipasang manual lewat tombol "Deploy produksi" di GitHub Actions, dengan commit yang sudah dicoba di situs uji. Alasannya, push ke `main` dapat berisi fitur setengah jadi, waktu deploy perlu dipilih, dan tidak ada orang kedua yang memeriksa.
- Deploy produksi dilakukan di luar jam sekolah, dan tidak pada hari SPP terbit, minggu pembagian rapor, atau hari pertama PPDB dibuka.
- Kunci SSH, alamat, dan port hosting disimpan di GitHub Secrets.
- Jika penyedia hanya membuka SSH untuk IP terdaftar, GitHub Actions menaruh paket rilis di cabang `rilis`, lalu hosting menariknya lewat Git Version Control di cPanel yang dijalankan cron.

### Membatalkan rilis
- Tautan `current` dikembalikan ke rilis sebelumnya.
- `migrate:rollback` tidak dijalankan di produksi. Jika migrasi merusak data, database dipulihkan dari cadangan yang dibuat di langkah 4.
- Migrasi ditulis agar kode rilis sebelumnya tetap berjalan, misalnya kolom baru dibuat boleh kosong dulu, dan kolom lama dihapus di rilis berikutnya.

### Pemasangan pertama
1. Buat database produksi dan database uji, lalu isi `shared/.env` masing-masing. `APP_KEY` dibuat sekali dan tidak diganti, karena dipakai untuk sesi dan tautan bertanda tangan. `APP_URL` memakai `https://` (bagian 4, Keamanan dasar), `APP_ENV=production`, dan `APP_DEBUG=false`.
2. Jalankan deploy pertama.
3. Isi peran, izin, dan tingkat bawaan dengan `php artisan db:seed --class=DataBawaanSeeder --force`, lalu muat data wilayah dengan `php artisan telaga:muat-wilayah` (bagian 8).
4. Buat akun Admin pertama dengan `php artisan telaga:buat-admin`.
5. Atur folder web, cron `schedule:run` setiap menit untuk produksi dan uji, serta cron cadangan.
6. Tambahkan catatan DNS SPF, DKIM, dan DMARC untuk Brevo (bagian 3), lalu pasang kunci Cloudflare Turnstile (bagian 4).
7. Pasang rclone dan hubungkan ke tempat cadangan.
8. Jalankan cadangan pertama, lalu uji pemulihannya di situs uji.

### Cadangan

| Yang dicadangkan | Cara | Jadwal | Disimpan di luar hosting |
|---|---|---|---|
| Database produksi | `mysqldump`, dikompres | Setiap hari pukul 02.00, dan setiap deploy | 30 cadangan harian, 12 bulanan (tanggal 1), dan 1 per tahun ajaran (akhir Juni) selama 5 tahun |
| Berkas (`shared/storage/app`) | Sinkron bertahap: hanya berkas baru atau yang berubah yang dikirim | Setiap hari pukul 02.30 | Berkas yang terhapus atau terganti disimpan 90 hari |
| `.env` | Tidak ikut cadangan otomatis | — | Disimpan pemilik projek di pengelola kata sandi |

- Cadangan dijalankan skrip shell dari cron, bukan dari PHP, karena shared hosting sering mematikan `proc_open` dan `exec` di PHP.
- Cadangan dikirim ke luar hosting dengan rclone, dan dienkripsi rclone sebelum dikirim. Tujuannya Google Drive dengan akun khusus sekolah (gratis 15 GB, cukup untuk lebih dari 5 tahun). Jika Google Drive bermasalah, dipakai Backblaze B2.
- Cadangan database juga disimpan 7 hari di `~/cadangan/`, untuk pemulihan cepat.
- Dengan cadangan otomatis dari penyedia hosting, data punya tiga salinan.
- Situs uji tidak dicadangkan.

Pemantauan:
- Skrip mencatat waktu cadangan terakhir yang berhasil ke berkas di `~/cadangan/`.
- Tugas terjadwal (bagian 3) memeriksanya setiap hari. Jika cadangan database atau berkas terakhir lebih dari 36 jam yang lalu, Admin menerima notifikasi (bagian 12 `docs/alur-dan-aturan.md`).

Target:
- Data yang dapat hilang paling banyak 1 hari. Pembayaran hari itu dapat diketik ulang dari bukti transfer dan kuitansi.
- Sistem pulih paling lama 1 hari kerja.

Uji pemulihan:
- Dilakukan sebelum sistem mulai dipakai, lalu setiap 6 bulan.
- Cadangan terbaru dari luar hosting dipulihkan ke situs uji. Lalu dicek login, saldo kas dan tabungan, tagihan, serta beberapa berkas contoh.
- Email situs uji tetap ditulis ke log. Setelah selesai, database dan berkas uji dikembalikan ke data contoh.
- Hasilnya dicatat: tanggal, lama pemulihan, dan masalah yang ditemukan.

Agar sekolah tidak bergantung pada satu orang:
- Kata sandi hosting, domain, akun Google Drive cadangan, dan kata sandi enkripsi cadangan dicetak, lalu diberikan ke Kepala RA dalam amplop tertutup.
- Amplop diganti setiap ada kata sandi yang berubah.

### Pembaruan
- Pembaruan keamanan, yang ditandai `composer audit` atau Dependabot, dipasang paling lambat 1 minggu.
- Pembaruan kecil Laravel, Filament, Livewire, dan paket lain dikumpulkan lalu dirilis sebulan sekali.
- Naik versi besar Laravel atau PHP dikerjakan saat libur sekolah (akhir Juni–Juli atau akhir Desember). Versi PHP baru dites di CI lebih dulu, baru `config.platform.php` diganti (bagian 1).

### Pemantauan situs
- Log Laravel dibuat per hari dan disimpan 30 hari di `shared/storage/logs/`.
- UptimeRobot (gratis) memeriksa situs setiap 5 menit dan mengirim email ke pemilik projek jika situs tidak dapat dibuka.

### Perkiraan biaya per tahun

| Pos | Perkiraan |
|---|---|
| Hosting cPanel dengan SSH, server Indonesia, disk 10 GB ke atas | Rp400.000–1.000.000, dihitung dari harga perpanjangan, bukan harga promo |
| Domain `.sch.id` | Rp50.000–100.000 |
| Brevo, Cloudflare Turnstile, UptimeRobot, GitHub, Google Drive 15 GB, OpenRouteService (kuota gratis, Task 5.9) | Gratis |
| Total | Rp0,5–1,1 juta |

Angka ini perkiraan dari hasil pencarian per Desember 2026. Angka pastinya diisi setelah penyedia menjawab pertanyaan di bawah.

### Pertanyaan untuk penyedia hosting
Ditanyakan pemilik projek lewat chat atau tiket penyedia, sebelum memilih paket.

1. Rilis PHP lengkap yang tersedia, misalnya 8.4.28, dan seberapa cepat rilis keamanan dipasang?
2. Versi MySQL atau MariaDB?
3. Batas inode?
4. Apakah SSH dengan kunci SSH dapat dibuka dari alamat IP mana saja, dan di port berapa?
5. Apakah `mysqldump` dan program di folder home dapat dijalankan dari cron?
6. Apakah symlink diizinkan, dan apakah folder web domain utama dapat diubah?
7. Nilai `upload_max_filesize`, `post_max_size`, dan `memory_limit`, serta apakah dapat diubah?
8. Berapa harga perpanjangan paket, dan apakah domain `.sch.id` dapat dibeli di sana?
9. Apakah subdomain (`telaga.<domain>`) dapat diarahkan ke folder web yang sama dengan domain utama, dan apakah AutoSSL menerbitkan sertifikat untuk keduanya?
