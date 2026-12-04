# Laporan Pemeriksaan Tahap 0–2
Tanggal: 04/12/2026, model: Gemini 4

## Ringkasan
- Butir skenario: Lulus 42, Gagal 3, Tidak dapat dicek 2
- Temuan: Bug 3, Izin 1, Tampilan 2, UX 4

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Halaman `/` rapi di laptop (1280 × 800) dan 360 × 740, terang dan gelap; pilihan mode gelap diingat setelah muat ulang. |
| A2 | Lulus | Latar air di `/login` mengikuti kursor dan beriak saat diklik tanpa celah tepi di desktop maupun 360 px; formulir terbaca di terang dan gelap. Lihat T6 untuk validasi saat mengklik latar. |
| A3 | Lulus | `/tidak-ada` menampilkan halaman `Galat 404` berbahasa Indonesia sesuai tema (terang dan gelap). |
| A4 | Lulus | Pindah halaman berjalan tanpa muat ulang penuh, menu samping dapat dilipat (256 px → 48 px) dan dibuka kembali, mode gelap rapi di seluruh panel (`A4-terang.png`, `A4-gelap.png`). |
| A5 | Lulus | Pada 390 px menu samping menjadi laci dan dapat dibuka/ditutup; ikon bilah atas tidak bertabrakan secara visual. Lihat T9 untuk potongan tepi ilustrasi kartu sambutan dan rapatnya jarak tombol bilah atas. |
| B1 | Lulus | Masuk dengan username `operator` maupun email `operator@contoh.test` sama-sama berhasil dan mengarah ke `/staf`. |
| B2 | Lulus | Masuk sebagai `wali` mengarah ke `/portal`; membuka `/staf` dan `/staf/murid` langsung ditolak dengan `Galat 403 / Akses ditolak`. |
| B3 | Lulus | Percobaan ke-11 untuk `guru` ditolak dengan pesan `"Terlalu banyak percobaan masuk. Coba lagi dalam …"`, kata sandi benar juga ditolak selama terkunci, sedangkan masuk sebagai `kepala` tetap berhasil. Lihat T3 terkait ketidaksesuaian sisa waktu pada pesan tunggu. |
| B4 | Tidak dapat dicek | Halaman `/lupa-kata-sandi` menampilkan widget verifikasi Cloudflare Turnstile (mode uji), sehingga pengiriman formulir tidak dilanjutkan otomatis oleh agen. |
| B5 | Tidak dapat dicek | Bergantung pada B4. |
| B6 | Lulus | Dua sesi terpisah `operator` berhasil; `Keluar dari Semua Perangkat` dari sesi pertama mengakhiri sesi kedua saat halaman dimuat ulang (kembali ke `/login`). |
| B7 | Lulus | Sebelum konfirmasi, email lama masih bisa masuk dan email baru ditolak; setelah menekan tombol Konfirmasi pada tautan di log, email lama ditolak dan `operator.baru@contoh.test` berhasil masuk; tautan yang sama dibuka ulang ditolak (`"Tautan Tidak Berlaku"`). |
| B8 | Lulus | Username terpakai (`guru`) ditolak (`"Username sudah dipakai akun lain."`); ganti username ke `operator.uji` dan ganti kata sandi ke `Telaga#Uji2026` berhasil dan tercatat di Log Aktivitas. |
| B9 | Gagal | Halaman `/staf/profil` tidak memiliki tombol maupun fitur Ganti Foto dan Hapus Foto (dicek pada akun `operator` dan `admin`). Lihat T1. |
| C1 | Lulus | Akun `Uji Staf` (`ujistaf@contoh.test`, peran Guru) berhasil dibuat dengan username otomatis `ujistaf`; tautan aktivasi tercatat di log; aksi `Salin Tautan` dan `Kirim Ulang Tautan` berfungsi dengan dialog konfirmasi yang jelas. Catatan: tidak ada isian username pada modal Tambah Akun (username dibuat otomatis dari email dan dapat diubah saat aktivasi). |
| C2 | Lulus | Aktivasi lewat tautan di log berhasil, langsung masuk ke `/staf` dengan menu peran Guru (`Beranda`, `Murid`, `Tabungan`). |
| C3 | Lulus | Daftar menu samping berbeda sesuai masing-masing peran (rincian di bagian Menu per peran). |
| C4 | Gagal | Halaman tunggal dan sub-halaman terlarang ditolak 403 (`Manajemen Akun`, `Manajemen Peran`, `Pengaturan`, `Log Aktivitas`, `Email Gagal`, `Akun Wali`, `Impor Murid`, `/staf/pembayaran/daftar-pembayaran`, `/staf/tagihan/daftar-tagihan`, `/staf/kas/catatan-kas`), tetapi 5 alamat akar klaster (`/staf/pembayaran`, `/staf/tagihan`, `/staf/kas`, `/staf/tahun-ajaran-dan-kelas`, `/staf/ppdb`) tetap terbuka dengan HTTP 200 halaman kosong. Lihat T2. |
| C5 | Lulus | Sebagai `guru`, halaman Murid hanya menampilkan 3 murid kelas A1 (`Aisyah`, `Bima`, `Citra`); membuka rincian murid B1 (`/staf/murid/4`) dan halaman ubahnya (`/staf/murid/4/ubah`) secara langsung ditolak (`Galat 404`). |
| C6 | Lulus | Daftar izin peran Guru tampil lengkap; peran baru `Uji Peran` dengan 1 izin (`Melihat semua murid`) berhasil dibuat dan diberikan ke `ujistaf`; setelah masuk ulang, `ujistaf` hanya melihat menu `Beranda` dan `Murid` tanpa tombol `Tambah Murid`. Lihat T10 untuk pengulangan label grup izin. |
| C7 | Lulus | Setelah `ujistaf` dinonaktifkan, percobaan masuk ditolak dengan pesan `"Akun Anda dinonaktifkan. Hubungi sekolah untuk mengaktifkannya kembali."`; setelah diaktifkan kembali, `ujistaf` dapat masuk lagi. |
| C8 | Lulus | Aksi `Nonaktifkan` tidak ditampilkan pada baris akun `admin` sendiri sehingga tidak dapat dipicu; percobaan melepas peran `Admin` dari akun sendiri ditolak dengan pesan `"Akun ini satu-satunya Admin aktif. Berikan peran Admin ke akun lain dulu."`. |
| D1 | Lulus | Log Aktivitas menampilkan tindakan dari Bagian B dan C dengan pelaku, waktu format `dd/mm/yyyy HH:MM:SS`, dan keterangan berbahasa Indonesia yang jelas; filter Aksi, Pelaku, serta pengurutan kolom berfungsi. |
| D2 | Lulus | Perubahan Nama Sekolah (`RA Al Kautsar Uji`) dan Kota (`Bandung`) tersimpan dan bertahan setelah muat ulang; isian tidak valid (`Nama Aplikasi` kosong, `Tanggal Pembuatan SPP` 35) ditolak dengan pesan langsung di isian tersebut. |
| D3 | Lulus | Halaman Email Gagal terbuka rapi dengan tampilan kosong (`"Tidak ada email gagal"`). |
| D4 | Lulus | Diuji pada akun `bendahara` yang memiliki 1 notifikasi belum dibaca; tanggal tampil `04/12/2026 17:30`, aksi `Tandai Semua Dibaca` menandai notifikasi terbaca dan angka lonceng hilang setelah muat ulang. Lihat T5 karena angka lonceng tidak langsung berkurang sebelum muat ulang. |
| D5 | Lulus | Beranda tampil sesuai peran (`admin`, `operator`, `kepala`, `bendahara`, `guru`), kartu terbaca rapi di mode terang dan gelap, dan tautan kartu (`Email gagal terkirim`, `Bukti transfer menunggu verifikasi`) membuka halaman tujuan yang benar. |
| E1 | Lulus | Tab Tahun Ajaran, Kelas, dan Penugasan Guru menampilkan data contoh dengan benar; ikon aksi baris pada tab Kelas (`Ubah` dan `Hapus` di kelas A2) berjarak cukup. Lihat T8 untuk kolom Aksi pada tab Tahun Ajaran di layar 1280 px. |
| E2 | Lulus | Kelas `A2` di tahun ajaran Aktif berhasil dibuat; penambahan nama ganda `A2` ditolak (`"Nama kelas sudah dipakai di tahun ajaran 2026/2027."`); penugasan `Uji Staf` sebagai `Guru pendamping` di `A2` tersimpan. |
| E3 | Lulus | Pilihan bertingkat alamat (`Jawa Barat` → `Kabupaten Bandung` → `Arjasari` → `Ancolmekar`) berfungsi dan kode pos terisi otomatis (`40379`); NIK 15 digit ditolak (`"NIK harus 16 angka."`); isian teks wajib kosong ditolak (`"Wajib diisi."`); `Kirana Contoh` tersimpan. Lihat T7 untuk pesan validasi `<select>`. |
| E4 | Lulus | Menyimpan murid lain dengan NIK sama dengan Kirana ditolak dengan pesan `"NIK 3273015505220001 sudah dipakai murid Kirana Contoh."`. |
| E5 | Lulus | Foto `foto.jpg` (1600 × 1200) berhasil diunggah, otomatis dikecilkan (800 × 600), tampil dengan alamat `/berkas/foto-murid/8?v=...` (bukan `/storage/...`), dan saat dibuka di jendela penyamaran diarahkan ke `/login`. |
| E6 | Lulus | Penempatan Kirana di `A2` tercatat di riwayat; ubah status ke `Pindah` (tanggal keluar `04/12/2026`, sekolah tujuan, alasan) menutup penempatan kelas dan memunculkan tombol `Batalkan Status`; pembatalan mengembalikan status `Aktif` dan membuka lagi penempatan `A2`. |
| E7 | Lulus | Pencarian (`Kirana`), filter (`Kelas: A1`), dan pengurutan kolom bekerja; pada lebar 390 px halaman tidak melebar dan tabel dapat digeser ke samping di dalam wadahnya. |
| F1 | Lulus | Akun wali `Wali Kirana` (`walikirana@contoh.test`) berhasil dibuat dan ditautkan ke `Kirana Contoh`; tautan aktivasi tercatat di log. |
| F2 | Lulus | Aksi massal `Kirim Tautan Aktivasi` untuk 2 akun wali belum aktif menampilkan pesan `"2 terkirim."` dan kedua email aktivasi tercatat di log. |
| F3 | Lulus | Aktivasi `walikirana@contoh.test` lewat tautan berhasil dan langsung masuk ke `/portal` menampilkan anak `Kirana Contoh` (kelas `A2`). |
| F4 | Lulus | Seluruh 7 halaman portal (`Beranda`, `Tagihan`, `Tabungan`, `Absensi`, `Rapor`, `Akun`, `Notifikasi`) di 360 × 740 terang dan gelap tidak perlu geser samping, bilah bawah tidak menutupi isi, dan seluruh teks terbaca jelas. |
| F5 | Lulus | Sebagai `wali`, perpindahan anak `Aisyah ↔ Bima` mengganti isi halaman (tagihan, tabungan, data anak) sesuai anak yang dipilih dan pilihan bertahan saat berpindah ke Tagihan maupun Tabungan. |
| F6 | Lulus | Di 360 × 740, ganti kata sandi (`"Kata sandi diganti."`) dan ganti email (`wali.baru@contoh.test`) berhasil dengan alur konfirmasi tautan seperti B7; pesan tampil jelas di layar ponsel. |
| F7 | Lulus | Sebagai `wali`, membuka foto murid lain (`/berkas/foto-murid/8` dan `/berkas/foto-murid/4`) ditolak `403 Akses ditolak`; membuka alamat `/portal/tagihan/4..99` ditolak `404`. |
| F8 | Lulus | Setelah `Lepas Anak` Kirana dari `Wali Kirana`, akun masih dapat masuk dan diarahkan rapi ke `/portal/pendaftaran` (menampilkan halaman PPDB kosong tanpa Kirana dan tanpa galat, bilah bawah menyesuaikan menjadi `Beranda`, `Pendaftaran`, `Akun`). Setelah menjalankan `php artisan telaga:nonaktifkan-wali-otomatis` (keluaran: `Dinonaktifkan: 0, ditandai calon nonaktif: 0, tanda dikosongkan: 0.`), akun tetap aktif dan bisa masuk. |
| G1 | Gagal | Template berhasil diunduh dan pratinjau 3 baris menampilkan 2 `Siap` serta 1 `Kesalahan` (`"Baris 4: NIK harus 16 angka."`), tetapi tombol **Simpan Impor** dinonaktifkan selama masih ada baris salah sehingga 2 murid valid tidak bisa langsung disimpan tanpa mengunggah ulang berkas bersih. Setelah berkas berisi 2 murid valid diunggah, `Simpan Impor` menyimpan 2 murid dan 2 akun wali baru. Lihat T4. |
| G2 | Lulus | Mengunggah berkas 2 murid yang sama sekali lagi menandai keduanya sebagai `Kesalahan` (`NIK ... sudah dipakai murid ...`), tombol Simpan Impor nonaktif, dan tidak tersimpan ganda. |
| G3 | Lulus | Rencana kenaikan kelas A1 ke B1 (2027/2028) tersimpan per murid (`Rencana kenaikan 3 murid disimpan.`). Catatan: pada Kelompok A, dialog menjelaskan `"Murid Kelompok A selalu naik ke Kelompok B"` dan pilihan Hasil hanya `Belum ditentukan` atau `Naik` (tidak ada pilihan tinggal kelas untuk Kelompok A). |
| G4 | Lulus | Dialog peringatan sebelum aktivasi `2027/2028` menyebutkan lengkap: kelas tanpa wali kelas (`A1, B1`), 6 murid aktif tanpa rencana kenaikan, 1 Calon PPDB (`Eka Ramadhan Contoh`) yang akan dibatalkan, serta peringatan bahwa tahun ajaran baru mulai `08/07/2027`. Setelah konfirmasi, `2026/2027` menjadi `Selesai`, `2027/2028` menjadi `Aktif`, dan penempatan kelas `B1 (2027/2028)` mulai `08/07/2027` terbuat untuk murid A1. |
| G5 | Lulus | Halaman Murid dan portal `wali` (`wali.baru@contoh.test`) terbuka tanpa galat setelah aktivasi. Sesuai peringatan G4, karena tanggal hari ini (`04/12/2026`) sebelum tanggal mulai `08/07/2027`, label `Kelas Saat Ini` masih menampilkan `A1`, sedangkan di rincian murid (`Aisyah`) riwayat penempatan sudah mencatat `B1` (`2027/2028`, Mulai `08/07/2027`, `Masih berlaku`). |

## Menu per peran (C3)
- admin: Beranda, Tahun Ajaran dan Kelas, Murid, Akun Wali, Impor Murid, PPDB, Tagihan, Pembayaran, Kas, Tabungan, Manajemen Akun, Manajemen Peran, Pengaturan, Log Aktivitas, Email Gagal
- operator: Beranda, Tahun Ajaran dan Kelas, Murid, Akun Wali, Impor Murid, PPDB
- kepala: Beranda, Tahun Ajaran dan Kelas, Murid, PPDB, Tagihan, Pembayaran, Kas, Tabungan, Log Aktivitas
- bendahara: Beranda, Murid, PPDB, Tagihan, Pembayaran, Kas, Tabungan
- guru: Beranda, Murid, Tabungan

## Temuan

### T1 · Bug · Sedang · Fitur Ganti Foto dan Hapus Foto tidak tersedia di halaman Profil staf
- Halaman dan peran: `/staf/profil` (peran `operator` dan `admin`)
- Langkah: Masuk sebagai `operator` (atau `admin`), buka menu pengguna di kanan atas, lalu pilih **Profil**.
- Harapan: Terdapat aksi untuk mengganti foto profil dengan berkas gambar (`foto.jpg`) dan menghapusnya kembali, sehingga foto tampil di bilah atas lalu hilang saat dihapus.
- Yang terjadi: Halaman Profil hanya menampilkan kartu `Data Akun` dan empat tombol aksi: `Ganti Username`, `Ganti Kata Sandi`, `Ganti Email`, dan `Keluar dari Semua Perangkat`. Tidak ada tombol, unggahan berkas, ataupun opsi untuk mengganti atau menghapus foto profil.
- Tangkapan layar: pengujian/tahap-0-2/B9.png
- Saran dari sisi pengguna: Sediakan tombol Ganti Foto dan Hapus Foto pada halaman Profil staf.

### T2 · Izin · Sedang · Alamat akar klaster terlarang masih terbuka dengan status HTTP 200 halaman kosong bagi peran yang tidak berhak
- Halaman dan peran: `/staf/pembayaran`, `/staf/tagihan`, `/staf/kas`, `/staf/tahun-ajaran-dan-kelas`, `/staf/ppdb` (peran `guru`)
- Langkah: Masuk sebagai `guru` (yang tidak memiliki menu Pembayaran, Tagihan, Kas, Tahun Ajaran dan Kelas, maupun PPDB), lalu ketik langsung kelima alamat tersebut di peramban.
- Harapan: Semua halaman yang bukan hak peran `guru` ditolak (403 Akses ditolak atau dialihkan).
- Yang terjadi: Sub-halaman yang memuat data (misalnya `/staf/pembayaran/daftar-pembayaran`, `/staf/tagihan/daftar-tagihan`, `/staf/kas/catatan-kas`) memang ditolak dengan `Galat 403 / Akses ditolak` sehingga tidak ada data yang bocor. Namun lima alamat akar klaster tersebut tetap terbuka dengan status HTTP 200 dan menampilkan halaman kosong hanya berisi judul `Menu Pembayaran`, `Menu Tagihan`, `Menu Kas`, `Tahun Ajaran Dan Kelas`, dan `Menu Ppdb`.
- Tangkapan layar: pengujian/tahap-0-2/C4-bocoran-staf-pembayaran.png
- Saran dari sisi pengguna: Tolak akses langsung ke alamat akar klaster tersebut dengan halaman 403 Akses ditolak agar konsisten dengan sub-halamannya.

### T3 · Bug · Sedang · Pesan sisa waktu tunggu batas percobaan masuk tidak sesuai dengan durasi penguncian sebenarnya
- Halaman dan peran: `/login` (belum masuk, menguji akun `guru`)
- Langkah: Masukkan kata sandi salah 11 kali berturut-turut untuk `guru` pada pukul 17:38, lalu coba masuk kembali pada pukul 17:41, 17:51, 17:52, dan 17:54.
- Harapan: Pesan sisa waktu tunggu mencerminkan berapa lama lagi pengguna harus menunggu sampai bisa masuk kembali.
- Yang terjadi: Pada percobaan ke-11 pukul 17:38:47 tampil pesan `"Terlalu banyak percobaan masuk. Coba lagi dalam 52 detik."`. Pada pukul 17:41 masih ditolak dengan `"Terlalu banyak percobaan masuk. Coba lagi dalam 51 detik."`. Pada pukul 17:52:50 (lebih dari 11 menit sesudahnya) akun `guru` masih ditolak dengan `"Terlalu banyak percobaan masuk. Coba lagi dalam 47 detik."`. Akun baru dapat masuk pada pukul 17:54 (sekitar 15 menit setelah penguncian awal).
- Tangkapan layar: pengujian/tahap-0-2/B3-rate-limit.png
- Saran dari sisi pengguna: Tampilkan sisa waktu tunggu yang sebenarnya (misalnya dalam menit dan detik) agar pengguna tidak mengira hanya perlu menunggu kurang dari satu menit.

### T4 · UX · Sedang · Impor Murid menonaktifkan Simpan Impor jika ada satu baris salah sehingga baris yang Siap tidak dapat langsung disimpan
- Halaman dan peran: `/staf/impor-murid` (peran `operator`)
- Langkah: Unduh template, isi 2 murid valid dan 1 murid dengan NIK 15 digit, lalu unggah di halaman Impor Murid.
- Harapan: Pratinjau menandai 2 `Siap` dan 1 `Kesalahan` dengan alasan jelas, lalu `Simpan Impor` dapat menyimpan 2 murid yang sudah siap.
- Yang terjadi: Pratinjau menampilkan 2 baris `Siap` dan 1 baris `Kesalahan` (`"Baris 4: NIK harus 16 angka."`), tetapi tombol **Simpan Impor** dinonaktifkan disertai keterangan `"3 baris, 1 kesalahan, 0 peringatan. Perbaiki berkasnya lalu unggah ulang. Tombol Simpan Impor aktif jika tidak ada kesalahan."`. Pengguna wajib memperbaiki atau menghapus baris salah terlebih dahulu lalu mengunggah ulang berkas baru 2 murid dapat disimpan.
- Tangkapan layar: pengujian/tahap-0-2/G1-pratinjau.png
- Saran dari sisi pengguna: Jika kebijakan impor memang mengharuskan seluruh berkas bersih, jelaskan sejak awal sebelum unggah; atau sediakan pilihan untuk tetap menyimpan baris yang sudah `Siap` sambil melewati baris yang salah.

### T5 · Bug · Ringan · Angka lonceng notifikasi di bilah atas tidak langsung berkurang setelah Tandai Semua Dibaca di halaman Notifikasi
- Halaman dan peran: `/staf/notifikasi` (peran `bendahara`)
- Langkah: Masuk sebagai `bendahara` (ikon lonceng menampilkan angka `1`), buka halaman `/staf/notifikasi`, lalu klik **Tandai Semua Dibaca**.
- Harapan: Angka pada lonceng notifikasi di bilah atas langsung hilang atau berkurang.
- Yang terjadi: Daftar notifikasi langsung berubah sudah dibaca, tetapi angka `1` di ikon lonceng bilah atas tetap tampil sampai halaman dimuat ulang atau berpindah halaman.
- Tangkapan layar: pengujian/tahap-0-2/D4-notifikasi-bendahara.png
- Saran dari sisi pengguna: Perbarui langsung jumlah pada ikon lonceng begitu tombol Tandai Semua Dibaca ditekan.

### T6 · UX · Ringan · Mengklik latar halaman Masuk langsung memunculkan pesan merah "Wajib diisi." sebelum formulir dikirim
- Halaman dan peran: `/login` (belum masuk)
- Langkah: Buka `/login` (kursor otomatis aktif di isian `Email atau Username`), lalu klik area latar air di luar kotak formulir.
- Harapan: Latar bereaksi dengan riak air tanpa menampilkan pesan galat formulir karena pengguna belum mengetik atau menekan tombol Masuk.
- Yang terjadi: Segera setelah area latar diklik, muncul teks merah `"Wajib diisi."` di bawah kolom `Email atau Username`.
- Tangkapan layar: pengujian/tahap-0-2/A2-desktop-terang.png
- Saran dari sisi pengguna: Tunda pesan `"Wajib diisi."` hingga pengguna menekan tombol Masuk atau sempat mengisi lalu menghapus isi kolom.

### T7 · UX · Ringan · Pesan validasi bawaan pada kolom pilihan wajib kosong dan tombol pilih berkas masih berbahasa Inggris
- Halaman dan peran: `/staf/murid/tambah` dan `/staf/impor-murid` (peran `operator`)
- Langkah: Pada `/staf/murid/tambah`, isi `Nama Lengkap` saja lalu biarkan `Jenis Kelamin*` kosong dan klik **Buat**; pada `/staf/impor-murid`, perhatikan label tombol unggah berkas Excel.
- Harapan: Semua pesan penolakan isian wajib kosong dan label kendali berbahasa Indonesia.
- Yang terjadi: Kolom teks menampilkan pesan Indonesia `"Wajib diisi."`, tetapi kolom pilihan `Jenis Kelamin*` menampilkan pesan bawaan peramban `"Please select an item in the list."`. Pada `/staf/impor-murid`, tombol unggah berkas bawaan menampilkan `"Choose File"`.
- Tangkapan layar: pengujian/tahap-0-2/G1-pratinjau.png
- Saran dari sisi pengguna: Gunakan pesan validasi berbahasa Indonesia juga untuk kolom pilihan wajib dan label berbahasa Indonesia untuk pemilih berkas impor.

### T8 · Tampilan · Ringan · Kolom Aksi pada tabel Tahun Ajaran tergeser ke luar layar di lebar laptop 1280 px
- Halaman dan peran: `/staf/tahun-ajaran-dan-kelas/tahun-ajaran` (peran `operator`, 1280 × 800)
- Langkah: Buka menu Tahun Ajaran dan Kelas → tab Tahun Ajaran pada layar 1280 px dengan menu samping terbuka.
- Harapan: Semua kolom utama termasuk kolom Aksi terlihat langsung di layar laptop tanpa perlu menggeser tabel ke samping.
- Yang terjadi: Kolom `Jumlah Kelas` menempel di tepi kanan kartu tabel dan kolom `Aksi` berada di luar tampilan sehingga harus digeser ke kanan terlebih dahulu untuk menemukan tombol `Aktifkan`, `Ubah`, atau `Hapus`.
- Tangkapan layar: pengujian/tahap-0-2/E1-tahun-ajaran.png
- Saran dari sisi pengguna: Padatkan lebar kolom tanggal semester atau gabungkan tampilan semester agar kolom Aksi langsung terlihat di layar 1280 px.

### T9 · Tampilan · Ringan · Tepi ilustrasi kartu sambutan tampak terpotong tegas di 390 px dan tombol Mode Gelap–Notifikasi di bilah atas sangat rapat
- Halaman dan peran: `/staf` (peran `admin`, 390 × 844)
- Langkah: Buka Beranda panel staf pada lebar layar 390 px.
- Harapan: Kartu sambutan tampil menyatu rapi dan tombol di bilah atas memiliki jarak area sentuh yang jelas.
- Yang terjadi: Pada kartu `Selamat Sore, Admin` di 390 px, tepi kiri kotak ilustrasi masjid tampak sebagai garis vertikal persegi tepat di belakang teks tanggal (`Jumat, 4 Desember 2026`). Selain itu, area klik tombol `Mode Gelap` dan `Notifikasi` di bilah atas sedikit tumpang tindih sekitar 6 px (meski ikonnya sendiri tidak saling menimpa secara visual).
- Tangkapan layar: pengujian/tahap-0-2/A5-390-tutup.png
- Saran dari sisi pengguna: Haluskan tepi ilustrasi kartu sambutan di layar sempit dan tambahkan sedikit jarak antar tombol ikon di bilah atas.

### T10 · UX · Ringan · Teks keterangan Data Akun di Profil staf bertentangan dan judul grup izin di Manajemen Peran tampil berulang
- Halaman dan peran: `/staf/profil` (peran `operator`) dan `/staf/manajemen-peran` modal Ubah Peran (peran `admin`)
- Langkah: Baca keterangan di bawah judul `Data Akun` pada `/staf/profil`; lalu sebagai `admin`, buka `Manajemen Peran` → `Ubah` pada peran `Guru`.
- Harapan: Teks panduan konsisten dan judul kelompok izin ringkas serta seragam kapitalisasinya.
- Yang terjadi: Di `/staf/profil` tertulis `"Nama, email, dan nomor HP diubah oleh Admin. Email dapat Anda ganti sendiri lewat tombol Ganti email."` (kalimat pertama masih menyebut email diubah oleh Admin, dan huruf `e` pada `"Ganti email"` tidak sama kapitalisasinya dengan tombol `"Ganti Email"`). Di modal `Ubah Peran`, judul setiap kelompok izin tercetak dua kali berturut-turut (`Sistem` / `Sistem`, `Akun wali` / `Akun wali`, `PPDB` / `Ppdb`).
- Tangkapan layar: pengujian/tahap-0-2/B9.png
- Saran dari sisi pengguna: Perbaiki teks di Profil menjadi `"Nama dan nomor HP diubah oleh Admin. Email dapat Anda ganti sendiri lewat tombol Ganti Email."` dan hilangkan pengulangan judul grup izin beserta penyeragaman huruf `PPDB`.

## Tidak dapat dicek
- B4: Halaman `/lupa-kata-sandi` menampilkan widget verifikasi Cloudflare Turnstile (mode uji), sehingga pengiriman formulir untuk meminta tautan atur ulang kata sandi tidak dilanjutkan otomatis oleh agen.
- B5: Bergantung pada B4.
