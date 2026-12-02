# Arsitektur TELAGA

## 1. Stack dan hosting

### Stack
- Laravel 13 dengan PHP 8.4. PHP 8.5 juga boleh jika hosting menyediakannya. PHP 8.3 tidak dipakai, karena pembaruan keamanannya berakhir 31 Desember 2027, setahun setelah sistem mulai dipakai. PHP 8.4 mendapat pembaruan keamanan sampai 31 Desember 2028, dan PHP 8.5 sampai 31 Desember 2029.
- Versi PHP di `composer.json` (`config.platform.php`) dikunci ke versi PHP hosting, agar paket yang terpasang di komputer pengembang pasti berjalan di hosting.
- Livewire 4 (mulai 4.2, versi pertama yang mendukung Laravel 13), Alpine bawaan Livewire, dan Tailwind CSS 4.
- Panel staf memakai Filament 5, versi Filament untuk Livewire 4. Portal wali dan halaman publik memakai Blade dan Livewire buatan sendiri. Alasan dan jalan keluarnya ada di bagian 1 `docs/ui-ux.md`. Dukungan Filament 5 untuk Laravel 13 dipastikan dari batasan versi di Composer saat pemasangan.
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
| `upload_max_filesize` dan `post_max_size` minimal 12 MB, `memory_limit` minimal 256 MB | Unggahan foto ponsel dan pengolahannya (bagian 5) |
| Disk minimal 10 GB | Perkiraan di bagian 5 |

Perkiraan biaya hosting dibuat di bagian pemasangan dan cadangan, untuk diajukan ke sekolah.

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
| Menghapus PDF rapor satu kelas dan Excel impor yang lebih dari 24 jam | Setiap jam |
| Email dan notifikasi rapor pada tanggal pembagian | Setiap hari pukul 06.00 |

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
| Formulir publik yang mengirim email, per alamat email | 5 kali per jam | Tunggu sampai jam berikutnya |
| Formulir publik yang mengirim email, per alamat IP | 20 kali per jam | Tunggu sampai jam berikutnya |

- Akun tidak pernah dikunci permanen karena salah kata sandi. Penguncian permanen dapat dipakai orang lain untuk sengaja mengunci akun wali.
- Batas login tidak dihitung per IP saja, karena banyak wali dapat memakai jaringan yang sama, misalnya wifi sekolah.
- Formulir publik yang mengirim email adalah pendaftaran akun PPDB, lupa kata sandi, dan permintaan aktivasi ulang. Ketiganya juga dilindungi Cloudflare Turnstile, agar bot tidak menghabiskan kuota email.
- Pesan formulir publik tetap sama seperti aturan di bagian 3 `docs/alur-dan-aturan.md`, termasuk saat batas terlampaui.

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
- HTTPS wajib di semua halaman, dengan HSTS. Cookie diberi tanda `Secure` dan `HttpOnly`.
- Perlindungan CSRF dan escape isian di tampilan memakai bawaan Laravel dan Blade.
- `APP_DEBUG=false` di hosting.
- Header keamanan: halaman tidak boleh dimuat di dalam frame situs lain (`X-Frame-Options`), jenis berkas tidak ditebak browser (`X-Content-Type-Options`), dan `Referrer-Policy` dibatasi.
- `composer audit` dijalankan di CI, ditambah Dependabot.
- NIK dan Nomor KK tidak dienkripsi per kolom, karena pengecekan NIK ganda dan pencarian menjadi rumit. Perlindungannya lewat izin, batas data, HTTPS, dan cadangan yang dienkripsi.

## 5. Penyimpanan berkas

### Lokasi
- Berkas disimpan di disk hosting, di folder privat di luar `public/`. Setiap unduhan melewati aplikasi, yang memeriksa izin dan batas data lebih dulu. Misalnya, wali hanya dapat membuka berkas anaknya sendiri.
- Pengecualian: logo sekolah dan berkas situs web (foto pembuka, karya anak, foto berita, dan foto galeri) disimpan di folder publik, karena tampil di landing page untuk siapa saja.
- Kode memakai `Storage` Laravel, sehingga pindah ke penyimpanan awan (misalnya Cloudflare R2) cukup dengan mengubah pengaturan.
- Nama berkas di disk dibuat acak. Nama asli dari pengguna hanya disimpan di database untuk ditampilkan.
- PDF rapor, PDF surat, dan Excel ekspor tidak disimpan. Semuanya dibuat saat diunduh dari data yang tersimpan. Pengecualian: PDF rapor satu kelas disimpan sementara 24 jam (bagian 6).

### Format dan batas ukuran unggah

| Berkas | Format | Batas per berkas |
|---|---|---|
| Foto kegiatan untuk lampiran rapor | JPG, PNG, WebP | 10 MB |
| Dokumen PPDB, bukti transfer, lampiran pengajuan izin murid dan pegawai, nota kas, pindaian surat | JPG, PNG, WebP, PDF | 5 MB |
| Foto anak (dokumen PPDB) | JPG, PNG, WebP | 5 MB |
| Lampiran pengumuman | JPG, PNG, WebP, PDF | 5 MB, paling banyak 5 berkas per pengumuman |
| Logo sekolah | PNG, JPG | 1 MB |
| Foto pembuka, foto berita, foto galeri | JPG, PNG, WebP | 10 MB |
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
| Foto anak | 800 px | 85% | 80–120 KB |
| Foto pembuka, foto berita, foto galeri | 1600 px | 80% | 200–350 KB |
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

### Perkiraan ukuran disk

| Berkas per tahun | Perkiraan |
|---|---|
| Bukti transfer, sekitar 150 per bulan | 550 MB |
| Foto kegiatan, 6 kelas × 2 semester × sekitar 60 foto | 150 MB |
| Dokumen PPDB, sekitar 60 pendaftar | 100 MB |
| Lampiran pengajuan, nota, lampiran pengumuman, pindaian surat | 200 MB |
| Foto berita dan galeri, sekitar 100 | 30 MB |
| Total | sekitar 1 GB |

Ditambah aplikasi sekitar 200 MB dan database di bawah 500 MB untuk beberapa tahun. Disk hosting 10 GB cukup untuk lebih dari 5 tahun, dengan cadangan disimpan di luar hosting.

## 6. PDF, Word, dan Excel

### Alat
Shared hosting tidak dapat menjalankan Chromium atau LibreOffice, sehingga semua alat berupa paket PHP murni.

| Kebutuhan | Alat | Keterangan |
|---|---|---|
| PDF | `barryvdh/laravel-dompdf` 3.1.2 ke atas | Versi pertama yang mendukung Laravel 13. Halaman disusun dengan HTML dan CSS sederhana. |
| Word | PhpWord 1.4 ke atas | Mengubah HTML menjadi `.docx` |
| Excel | PhpSpreadsheet, tanpa paket pembungkus | Data TELAGA kecil, sekitar 200 baris |

- Huruf disertakan di aplikasi: Arimo sebagai pengganti Arial dan Tinos sebagai pengganti Times New Roman. Ukurannya sama persis dengan aslinya, sehingga tata letak tidak bergeser, dan lisensinya boleh disertakan.
- Template di `referensi/` tidak memuat tulisan Arab. Jika kelak dibutuhkan, alat PDF diganti ke mPDF, karena dompdf tidak dapat menyusun huruf Arab dengan benar.

### Template surat
- Template diketik Admin di editor di dalam sistem, bukan diunggah sebagai berkas Word. Berkas Word tidak dapat diubah menjadi PDF yang rapi tanpa LibreOffice, dan isi surat Draf harus dapat diubah di sistem.
- Editor memakai TipTap, dengan tombol tebal, miring, garis bawah, perataan, daftar, dan tabel. Tampilannya diatur di `docs/ui-ux.md`.
- Isian otomatis disisipkan lewat tombol "Sisipkan isian" dan tampil sebagai label di editor, sehingga tidak dapat salah ketik. Daftar isian ditulis di kode.
- Template disimpan sebagai HTML. Kop surat dan blok tanda tangan tidak ditulis di template, tetapi dibuat sistem dari pengaturan, agar semua surat seragam.
- Satu isi surat menghasilkan PDF dan Word. Word memakai format yang lebih sederhana dan dimaksudkan untuk diedit di luar sistem.
- Ukuran kertas (A4 atau F4) dipilih Operator per surat. Jenis surat hanya menentukan pilihan bawaannya.

### PDF rapor
- Kertas A4 tegak. Margin mengikuti template rapor: atas 2 cm, kanan 2 cm, bawah 2,7 cm, kiri 2,54 cm. Huruf Arimo.
- Lampiran Dokumentasi 8 Dimensi memakai kertas dan huruf yang sama dengan rapor, karena berada di PDF yang sama. Template aslinya memakai kertas Letter dan huruf Century Gothic.
- Kaki halaman memuat nama murid dan "Halaman x dari y", agar cetakan satu kelas mudah disusun.
- Foto lampiran ditaruh di kotak berukuran tetap, diperkecil tanpa dipotong, dan dirata tengah.
- PDF satu murid dibuat langsung saat diunduh.
- PDF satu kelas dibuat di antrean, karena dapat melewati batas waktu halaman di shared hosting. Guru menekan tombol buat, lalu tombol unduh muncul setelah PDF siap. Berkasnya disimpan sementara 24 jam, lalu dihapus.
- Sebelum coding fitur rapor, dibuat contoh PDF dari data contoh untuk dicocokkan dengan template.

### PDF lain

| PDF | Kertas |
|---|---|
| Surat | A4 atau F4, dipilih per surat |
| Kuitansi | A5 mendatar. Sekolah tidak punya bentuk kuitansi sendiri, sehingga dipakai bentuk standar: kop sekolah, nomor kuitansi, tanggal, nama murid, rincian tagihan yang dibayar, jumlah dalam angka dan huruf, cara bayar, dan nama Bendahara. |
| Laporan dan rekap | A4, mendatar untuk tabel yang lebar |

### Impor Excel
Berlaku untuk impor data murid lama, tunggakan lama, dan saldo awal tabungan.

1. Pengguna mengunduh template dari sistem. Template berisi baris judul, satu baris contoh, lembar petunjuk, dan pilihan dropdown untuk kolom berpilihan, misalnya jenis kelamin, kelas, dan jenis tagihan.
2. Pengguna mengunggah berkas yang sudah diisi.
3. Sistem menampilkan pratinjau semua baris beserta kesalahan per baris, misalnya "Baris 12: NIK harus 16 angka".
4. Tombol simpan baru aktif jika tidak ada kesalahan. Semua baris disimpan dalam satu transaksi, sehingga tidak ada impor setengah jadi.
5. Semua baris dari satu impor diberi `kode_kelompok` yang sama di log aktivitas.

### Ekspor Excel
- Ekspor EMIS berupa satu lembar dengan urutan kolom mengikuti layar isian EMIS. Daftar kolomnya dicocokkan dengan layar EMIS (lihat catatan tahap 4 di `docs/aturan-diskusi.md`).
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

## 8. Data wilayah

### Sumber dan versi
- Acuan resmi: Kepmendagri No. 300.2.2-2138 Tahun 2025, beserta perubahannya No. 300.2.2-2430 Tahun 2025. Kemendagri menerbitkannya sebagai lampiran PDF, bukan berkas data.
- Sumber data: berkas `db/wilayah.sql` dari repositori `cahyadsn/wilayah` di GitHub, yang menyalin lampiran Kepmendagri 300.2.2-2430/2025. Repositori ini buatan pihak ketiga. Saat diimpor, lisensinya dicek, dan beberapa kode dicocokkan dengan PDF resmi, terutama wilayah sekitar sekolah.
- Kode pos: repositori `cahyadsn/wilayah_kodepos`, yang masih memakai kode wilayah Kepmendagri 2022. Desa yang kodenya tidak ditemukan di sana tidak punya kode pos bawaan.

### Pemuatan
- Data diubah ke format tabel `wilayah`, lalu disimpan di repositori TELAGA sebagai `database/data/wilayah-kepmendagri-2025.csv`. Versi sumbernya tertulis di nama berkas dan di bagian ini.
- Tingkat dan kode induk dihitung dari panjang kode: 2 karakter provinsi, 5 kabupaten/kota, 8 kecamatan, dan 13 desa/kelurahan.
- Data dimuat sekali saat pemasangan.

### Pembaruan
- Saat terbit Kepmendagri baru, pengembang mengganti berkas data lalu menjalankan perintah pembaruan. Nama yang berubah diperbarui dan kode baru ditambahkan.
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
- Cadangan database dibahas di bagian pemasangan dan cadangan.
