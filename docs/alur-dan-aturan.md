# Alur dan Aturan TELAGA

Tugas tiap peran ada di `docs/prd.md`. File ini berisi aturan yang mengikat cara sistem bekerja.

## 1. Hak akses

### Peran bawaan

| Peran | Sifat |
|---|---|
| Admin | Dikunci. Selalu memegang semua izin, tidak dapat dihapus atau diubah namanya. Minimal satu akun aktif harus memegang peran ini. |
| Operator | Dapat diubah izinnya |
| Kepala RA | Dapat diubah izinnya |
| Bendahara | Dapat diubah izinnya |
| Guru | Dapat diubah izinnya |
| Wali | Dikunci. Izinnya tetap dan tidak tampil di halaman pengaturan izin. Data yang dapat diakses ditentukan oleh hubungannya dengan anak. |

### Aturan peran dan izin
- Peran baru dibuat dari dalam sistem.
- Hanya Admin yang dapat membuat peran, mengatur izin peran, dan memberikan peran ke akun. Pengecualian: peran Wali diberikan otomatis oleh sistem (lihat bagian 3). Ketiga tindakan ini tidak menjadi izin yang dapat diberikan ke peran lain, karena pemegangnya dapat memberi dirinya sendiri semua izin.
- Satu akun boleh memegang beberapa peran. Aksesnya adalah gabungan izin dari semua perannya.
- Daftar izin ditulis di kode dan dikelompokkan per modul. Izin dinamai menurut tindakan nyata dalam alur kerja, bukan tambah/lihat/ubah/hapus per tabel. Contoh: `pembayaran.catat`, `pembayaran.verifikasi`, `ppdb.terima`.
- Izin tiap peran diatur dengan centang, dikelompokkan per modul.
- Sistem memeriksa izin, bukan nama peran.
- Menu yang tidak berhak diakses tidak ditampilkan. Setiap tindakan tetap diperiksa di server, karena menyembunyikan menu tidak cukup untuk mengamankan akses.

### Batas data
Ditulis di kode dan tidak dapat diubah lewat pengaturan izin.

- Izin yang menyangkut murid ada dua macam. **Izin lingkup kelas** hanya berlaku untuk murid di kelas yang ditugaskan kepada pengguna (lihat bagian 4), misalnya mencatat absensi kelas sendiri. **Izin semua kelas** berlaku untuk semua murid, misalnya mengoreksi absensi.
- Jika satu akun memegang keduanya untuk tindakan yang sama, misalnya Guru yang juga Operator, yang berlaku izin semua kelas.
- Izin lingkup kelas berikut hanya berlaku untuk wali kelas, tidak untuk guru pendamping: mengajukan rapor, mencatat setoran tabungan, melihat saldo tabungan, memproses pengajuan izin dan sakit dari wali, mengirim pengumuman ke kelas, dan mengubah biodata murid kelas sendiri.
- Mengubah biodata murid kelas sendiri (Task 14.23) berlaku untuk murid yang hari ini ditempatkan di kelas yang hari ini diwalikan akun itu. Ubah status, NIS, penempatan kelas, foto, dan dokumen tetap hanya pemegang izin mengubah biodata dan status murid.
- Wali hanya mengakses data anak yang tertaut ke akunnya (lihat bagian 3). Calon wali hanya mengakses pendaftarannya sendiri (lihat bagian 5).
- Absen pegawai dari ponsel tidak memakai izin. Yang menentukan adalah tanda wajib absen di data pegawai (lihat bagian 10).

### Izin bawaan per peran
Tabel ini adalah isi awal pengaturan izin. Admin dapat mengubahnya kecuali untuk peran yang dikunci. Admin selalu memegang semua izin, sehingga tidak ditulis di tabel. Izin Wali tetap dan diatur di bagian masing-masing.

✓ = boleh. L = hanya lihat. Kosong = tidak punya izin.

| Modul | Izin | Operator | Kepala RA | Bendahara | Guru |
|---|---|---|---|---|---|
| Sistem | Melihat log aktivitas | | L | | |
| Akun wali | Melihat akun wali murid di profil dan daftar murid | L | L | | |
| Akun wali | Mengelola akun wali dan tautan wali–anak | ✓ | | | |
| Akademik | Tahun ajaran, kelas, penugasan guru, kenaikan kelas | ✓ | L | | |
| Murid | Melihat semua murid | ✓ | ✓ | ✓ | |
| | Melihat murid kelas sendiri | | | | ✓ |
| | Mengubah biodata dan status murid, impor dari Excel, ekspor untuk EMIS | ✓ | | | |
| | Mengubah biodata murid kelas sendiri, khusus wali kelas (keputusan pemilik projek, 2026-12-20), serta membuka Kelengkapan Data kelasnya | | | | ✓ |
| | Mengunduh data lengkap (seluruh isi halaman rincian, termasuk NIK) dari tabel Murid, Pendaftaran PPDB, Pembayaran, dan Pegawai (keputusan pemilik projek, 2026-12-10). Guru memegangnya sejak 2026-12-20, isinya tetap murid kelas yang diampu | ✓ | ✓ | ✓ | ✓ |
| | Mengunduh Biodata (PDF) satu murid atau satu pegawai, hanya bagi yang boleh melihat orangnya. Pegawai juga boleh mengunduh biodatanya sendiri dari halaman Profil (Task 14.21) | ✓ | ✓ | ✓ | ✓ |
| PPDB | Periode, pemeriksaan berkas, daftar tunggu, ubah keputusan, isi formulir atas nama wali, pendaftaran pindahan dan formulir kertas, pengunduran diri, pembuatan NIS | ✓ | L | L | |
| | Mengizinkan wali yang menunggak mengirim formulir PPDB (bagian 5, Pendaftaran) | ✓ | ✓ | ✓ | |
| Tagihan | Jenis tagihan, membuat dan membatalkan tagihan, impor saldo awal | L | L | ✓ | |
| | Keringanan satu tagihan dan keringanan tunggakan (bagian 6, Keringanan). Operator melihat tagihan karena izin ini. | ✓ | ✓ | ✓ | |
| | Mengajukan keringanan per murid dan pencabutannya | ✓ | | ✓ | |
| | Menyetujui atau menolak keringanan per murid dan pencabutannya | | ✓ | | |
| Pembayaran | Mencatat (termasuk pembayaran lama), memverifikasi, membatalkan, pengembalian uang, kuitansi | | L | ✓ | |
| Kas | Akun kas, kategori, pencatatan, pembatalan | | L | ✓ | |
| Tabungan | Menerima setoran kelas, setoran langsung, bayar tagihan dari tabungan, penarikan tunai, pembagian akhir tahun, pembatalan, impor saldo awal | | L | ✓ | |
| | Mencatat setoran kelas sendiri | | | | ✓ |
| | Melihat saldo tabungan murid kelas sendiri | | | | ✓ |
| Laporan keuangan | Rekap tunggakan, laporan kas, laporan tabungan, rekap keringanan | | ✓ | ✓ | |
| Absensi murid | Mencatat absensi kelas sendiri | | | | ✓ |
| | Memproses pengajuan izin dan sakit dari wali, kelas sendiri | | | | ✓ |
| | Mengoreksi absensi semua kelas, memproses pengajuan izin dan sakit semua kelas, mengelola hari libur | ✓ | | | |
| | Melihat absensi semua kelas dan daftar Belum diisi | ✓ | ✓ | | |
| Pengumuman | Mengirim ke semua sasaran | ✓ | ✓ | | |
| | Mengirim ke kelas sendiri | | | | ✓ |
| | Menarik pengumuman orang lain | | ✓ | | |
| Rapor | Mengisi draf rapor kelas sendiri dan mengajukannya | | | | ✓ |
| | Menyetujui, mengembalikan, dan membuka kembali rapor | | ✓ | | |
| | Batas tanggal kehadiran dan tanggal pembagian rapor | ✓ | | | |
| | Melihat dan mengunduh rapor semua kelas | ✓ | ✓ | | |
| | Mengatur template rapor (butir dan bagian capaian, daftar isian) dan tampilan rapor (gambar latar) | ✓ | ✓ | | |
| | Membuat dan mengunduh buku induk | ✓ | ✓ | | |
| Pengukuran tumbuh kembang | Mencatat pengukuran kelas sendiri | | | | ✓ |
| | Melihat pengukuran semua kelas | ✓ | ✓ | | |
| Absensi pegawai | Mengoreksi absensi, mencatat ketidakhadiran | ✓ | | | |
| | Memakai layar absen kartu (izin ini saja belum cukup: akunnya juga harus terdaftar sebagai perangkat absensi, bagian 10; Admin tidak otomatis boleh) | | | | |
| | Melihat absensi semua pegawai dan rekapnya | | ✓ | | |
| | Memproses pengajuan ketidakhadiran pegawai | | ✓ | | |
| Surat | Membuat, menerbitkan, membatalkan surat, mengunggah pindaian | ✓ | L | | |
| Pegawai | Menambah, melihat, dan mengubah data pegawai (nama, jabatan, data kepegawaian), serta menghubungkan pegawai ke akun, dan mendaftarkan kartu absen | ✓ | ✓ | | |
| Situs web | Mengubah isi landing page, berita, galeri, dan karya anak | ✓ | | | |

Bawaannya hanya dipegang Admin: pengaturan sistem, akun guru dan staf, daftar email gagal, titik lokasi, jam kerja, dan jenis ketidakhadiran pegawai, serta jenis surat dan template.

## 2. Log aktivitas

### Yang dicatat
- Login, logout, dan login yang gagal
- Setiap penambahan, perubahan, dan penghapusan data, beserta nilai lama dan nilai baru. Contoh: "Bendahara A mengubah nominal tagihan SPP Budi dari 150.000 menjadi 175.000".
- Tindakan penting, seperti verifikasi pembayaran, penerimaan PPDB, dan perubahan peran atau izin
- Unduhan dan ekspor data murid, termasuk Excel untuk EMIS

### Yang tidak dicatat
- Sekadar membuka halaman
- Kata sandi dan kode rahasia dalam bentuk apa pun

### Aturan
- Log tidak dapat diubah atau dihapus dari dalam sistem, termasuk oleh Admin.
- Log disimpan tanpa batas waktu. Masa simpan dapat dibahas ulang nanti.
- Halaman log dapat dibuka oleh Admin dan Kepala RA. Kepala RA hanya dapat melihat.

## 3. Akun dan login

### Aturan umum
- Satu orang satu akun. Guru yang anaknya bersekolah di RA memakai satu akun dengan peran Guru dan Wali.
- Setiap akun wajib punya email. Email tidak boleh dipakai dua akun.
- Setiap akun wajib punya username. Username dibuat otomatis dari bagian depan email saat akun dibuat (misalnya `budi.santoso` dari `budi.santoso@gmail.com`, atau `budi2` jika sudah dipakai). Pengguna boleh menggantinya saat aktivasi atau di profil, dan tidak boleh mengosongkannya. Hanya pemiliknya yang dapat menggantinya; di jendela Ubah akun, Admin melihatnya terkunci. Username 3–50 karakter berupa huruf, angka, titik, garis bawah, atau tanda minus, disimpan huruf kecil, tidak boleh dipakai dua akun, dan tidak boleh berisi `@`. Saat mengisi atau mengubahnya, halaman langsung memberi tahu apakah username itu tersedia.
- Login memakai email atau username, ditambah kata sandi. Semua peran login dari halaman yang sama.
- Status akun: **Belum aktif** (tautan aktivasi belum dipakai), **Aktif**, **Nonaktif**. Akun yang belum aktif atau nonaktif tidak dapat login.
- Akun tidak dihapus, hanya dinonaktifkan, agar data dan log tetap utuh.
- Operator di bagian ini berarti peran bawaan yang memegang izin mengelola akun wali. Izin ini dapat dipindah ke peran lain (lihat bagian 1).

### Pembuatan akun

| Akun | Dibuat oleh | Cara |
|---|---|---|
| Guru dan staf | Admin | Admin mengisi nama, email, dan peran, semuanya wajib. Nomor HP tidak diisi di akun (lihat di bawah tabel). Sistem mengirim tautan aktivasi. |
| Wali murid yang sudah bersekolah | Operator | Satu per satu di halaman Akun Wali, atau massal saat impor Excel murid (kolom Nama Akun Wali dan Email Akun Wali). Impor tidak mengirim email. Tautan aktivasi dikirim dari Akun Wali, satu per satu atau dengan mencentang beberapa akun lalu Kirim Tautan Aktivasi. Nama dan email wajib; pada impor, baris berisi Email Akun Wali tanpa Nama Akun Wali ditolak. |
| Calon wali | Mendaftar sendiri saat PPDB, atau dibantu Operator | Nama dan email. Lihat bagian 5. |

Akun tidak menyimpan nomor HP (keputusan pemilik projek, 2026-12-20, meninjau ulang keputusan 2026-12-12). Form akun staf, akun wali, impor murid, dan perintah pembuat Admin tidak meminta nomor HP. Nomor HP akun dibaca dari sumbernya:
- **Pegawai (termasuk guru dan staf berakun):** nomor HP di data pegawai, yang wajib diisi di sana. Akun staf yang belum terhubung ke data pegawai diarahkan ke Lengkapi Profil, dan akun staf tanpa data pegawai (misalnya Admin teknis) tidak punya nomor HP.
- **Wali:** nomor HP orang tua anak yang tertaut: ibu, lalu ayah, lalu wali, dari anak pertama yang punya nomor. Kartu Akun Wali di portal tidak menampilkan nomor HP karena sudah ada di tab Orang Tua/Wali.
- **Calon wali** yang formulirnya belum dikirim hanya dapat dihubungi lewat email.

### Tautan aktivasi
- Dikirim ke email akun. Hanya dapat dipakai sekali dan masa berlakunya terbatas. Tautan baru membatalkan tautan lama.
- Pengguna membuka tautan, membuat kata sandi, dan boleh mengganti username yang sudah disarankan. Jika kolom username dikosongkan, username awal dari email dipakai. Setelah itu akun menjadi Aktif. Membuka tautan sekaligus membuktikan bahwa email itu milik pengguna.
- Pada pembuatan massal, email dikirim bertahap lewat antrean. Baris tanpa email dilewati dan dilaporkan. Email yang sama pada beberapa baris menjadi satu akun yang tertaut ke semua anak tersebut.
- Jika email tidak sampai, Admin atau Operator dapat mengirim ulang tautan, atau menyalinnya untuk dikirim manual (misalnya lewat WhatsApp).

### Lupa kata sandi dan ganti email
- Dari halaman login, pengguna meminta tautan atur ulang kata sandi ke emailnya sendiri. Tautan hanya dapat dipakai sekali dan masa berlakunya singkat.
- Isi email lupa kata sandi mengikuti status akun: Aktif mendapat tautan atur ulang kata sandi, Belum aktif mendapat tautan aktivasi baru, nonaktif otomatis mendapat tautan aktivasi ulang, dan nonaktif manual mendapat pemberitahuan tanpa tautan agar menghubungi sekolah. Email yang tidak terdaftar tidak dikirimi apa pun. Pesan di layar ada di akhir bagian Penonaktifan.
- Setelah kata sandi diganti, semua sesi lain akun tersebut dikeluarkan. Pengguna juga dapat keluar dari semua perangkat lewat profil.
- Masa berlaku tautan, aturan kata sandi, batas percobaan login, dan lama sesi ada di bagian 4 `docs/arsitektur.md`.
- Pengguna dapat mengganti email di profil. Email baru berlaku setelah dikonfirmasi lewat tautan yang dikirim ke email baru.
- Jika pengguna tidak dapat lagi membuka emailnya, Operator (untuk wali) atau Admin (untuk guru dan staf) mengganti email akun lalu mengirim tautan aktivasi ke email baru.

### Wali dan anak
- Satu anak hanya tertaut ke satu akun wali, ayah atau ibu. Satu akun wali boleh tertaut ke beberapa anak. Akibatnya ayah dan ibu memakai satu login bersama, dan notifikasi serta email hanya sampai ke satu alamat (keputusan 137, Task 14.13).
- Penautan dilakukan dari halaman Akun Wali (Tambah Akun Wali, Tautkan Anak) atau dari kartu Akun Wali di tab Orang Tua/Wali profil murid (Tautkan Akun Wali). Pilihan murid hanya yang belum tertaut. Saat menautkan, sistem mencari saudara dengan Nomor KK yang sama; jika saudaranya sudah tertaut, muncul keterangan "Saudaranya, [nama], tertaut ke akun [nama akun]" beserta tombol "Pakai akun ini" yang mengisi email akun itu.
- Kartu Akun Wali di profil murid menampilkan nama, email, username, status, dan terakhir masuk akun yang tertaut, atau "Belum punya akun wali". Isinya terlihat oleh pemegang izin melihat atau mengelola akun wali (Operator, Kepala RA, Admin). Aksinya (Kirim Tautan Aktivasi, Salin Tautan, Lepas, Tautkan Akun Wali) hanya untuk pengelola akun wali. Guru dan Bendahara tidak melihat kartu ini. Tabel Murid punya saringan "Belum Punya Akun Wali" dan kolom Akun Wali (tersembunyi bawaan) bagi pemegang izin yang sama.
- **Cek email langsung** di Tambah Akun Wali, Tautkan Akun Wali, dan Tambah Akun staf: email dicek ke server setelah formatnya benar (`nama@domain.tld`), saat kotak ditinggalkan atau setelah berhenti mengetik. Email yang sudah dipakai memunculkan kotak di bawah isian Email, misalnya "Email ini sudah dipakai akun Rina Marlina · Aktif · wali dari Aisyah". Isian Nama diganti nama akun lama yang tidak dapat diubah, dan tombol simpan menjadi "Tautkan ke Akun Ini" (form wali) atau "Tambahkan Peran ke Akun Ini" (form akun staf, misalnya wali murid yang menjadi guru). Akun yang dinonaktifkan sekolah diberi tahu di kotak itu dan tidak dapat dipakai. Server memeriksa ulang saat simpan: jika email ternyata dipakai akun yang tidak ditampilkan form, simpan ditolak dengan pesan, bukan ditautkan diam-diam.
- Tautan dibuat oleh Operator, atau otomatis saat pendaftaran PPDB diterima (lihat bagian 5). Memasang dan melepas tautan dicatat di log.
- Peran Wali diberikan otomatis saat akun tertaut ke anak pertama.
- Guru atau staf yang mau mendaftarkan anaknya sebagai murid baru memakai menu akun "Daftarkan Anak ke RA" (muncul di semua akun staf yang belum berperan Wali), atau Operator membuatkan pendaftarannya. Peran Wali terpasang saat pendaftaran diterima. Anak yang sudah bersekolah ditautkan Operator lewat Akun Wali. Pegawai tanpa akun (penjaga, tenaga honor) yang punya anak di RA atau mau mendaftarkan anaknya memakai satu akun wali, dengan salah satu dari tiga jalan: Operator memakai aksi **Buat Akun Wali** di baris pegawainya (email wajib, anak yang sudah bersekolah boleh dipilih; akun berperan Wali bila ada anak, dan tanpa peran bila belum), Operator membuat akun di Akun Wali lalu memakai **Hubungkan Akun** di halaman Pegawai, atau pegawai mendaftar sendiri di PPDB lalu Operator memakai Hubungkan Akun. Email yang sudah dipakai akun lain menautkan akun itu, selama akun itu belum terhubung ke pegawai lain, dan namanya menjadi nama pegawai. Guru atau staf berakun tidak dibuatkan akun kedua: murid yang sudah bersekolah ditautkan Operator ke akun gurunya, dan murid baru didaftarkan lewat menu akun di atas (Task 11.13, `docs/spec/11.13-pegawai-dan-wali.md`). Daftar Akun Wali menandai wali yang juga pegawai, dan halaman rincian pegawai menampilkan "Wali dari" nama anaknya.
- Jika semua anak yang tertaut sudah lulus, pindah, atau keluar, akun wali hanya dapat melihat, misalnya riwayat bayar, tunggakan, dan rapor. Pengecualiannya, wali tetap dapat mengunggah bukti transfer untuk melunasi tagihan anak itu yang belum lunas.
- Jika tautan terakhir dilepas, peran Wali dicabut dari akun (peran lain, misalnya Guru, tetap), karena akun tanpa anak tidak punya data yang dapat diakses.
- Akun wali diubah, dinonaktifkan, dan dikirimi tautan oleh Operator. Akun yang juga berperan Guru atau staf diubah dan dinonaktifkan Admin lewat Manajemen Akun, sedangkan Operator hanya mengelola tautan anaknya.

### Penonaktifan
Ada dua jenis penonaktifan.

**Nonaktif otomatis** (khusus akun wali). Akun dinonaktifkan sistem jika semua syarat ini terpenuhi:
1. Semua anak yang tertaut sudah lulus, pindah, atau keluar.
2. Tidak ada tagihan yang belum lunas (Belum dibayar atau Sebagian), termasuk yang belum jatuh tempo, dan saldo tabungan semua anak tersebut nol.
3. Sudah lewat 30 hari sejak syarat 1 dan 2 terpenuhi. Jika tagihan baru lunas atau dibatalkan, atau tabungan baru dicairkan belakangan, 30 hari dihitung dari saat itu.

Akun yang nonaktif otomatis dapat diaktifkan kembali oleh wali sendiri lewat tautan aktivasi ulang yang dikirim ke emailnya. Tautan dikirim jika wali:
- mendaftar PPDB dengan email yang sama (tidak dibuat akun kedua);
- login dengan kata sandi yang benar, lalu meminta tautan aktivasi ulang;
- memakai "Lupa kata sandi"; atau
- ditautkan Operator ke anak baru.

Setelah aktif kembali, riwayat anak sebelumnya tetap dapat dilihat.

**Nonaktif manual.** Akun dinonaktifkan oleh Admin (guru dan staf) atau Operator (wali), misalnya karena guru berhenti. Akun ini hanya dapat diaktifkan kembali oleh pihak yang berwenang menonaktifkannya, tidak bisa lewat PPDB atau tautan email.

**Pesan di layar** (keputusan pemilik projek, 2026-12-12). Layar memberi tahu apakah email terdaftar, tetapi tidak status akunnya dan tidak namanya; penjelasan lainnya ada di isi email. Risiko orang luar mengecek email diterima karena formulirnya dilindungi Turnstile dan batas permintaan.

- **Masuk (login) dengan akun Belum aktif** (keputusan pemilik projek, 2026-12-15): layar menampilkan "Akun Anda belum diaktifkan. Buka tautan aktivasi di email Anda, atau pakai Lupa Kata Sandi untuk meminta tautan baru." tanpa memeriksa kata sandi, karena akun ini belum punya kata sandi. Akibatnya orang yang mengetik username atau email dapat mengetahui bahwa akun itu ada dan belum aktif; risiko ini diterima, dan setiap percobaan ikut dihitung dalam batas percobaan masuk. Akun Nonaktif manual tetap mendapat pesannya hanya setelah kata sandi benar, dan akun yang salah kata sandi atau tidak ada mendapat pesan umum "Email/username atau kata sandi salah."
- **Lupa kata sandi:** email terdaftar mendapat "Petunjuk sudah dikirim ke [email]. Periksa juga folder spam." Email tidak terdaftar mendapat "Email ini belum terdaftar. Periksa ejaannya, atau hubungi sekolah jika lupa email yang dipakai."
- **Pendaftaran akun PPDB:** email milik akun Aktif mendapat "Email ini sudah punya akun. Silakan masuk." beserta tombol Masuk dan Lupa Kata Sandi, dan tetap dikirimi email pemberitahuan. Email baru dan status lain diarahkan mengecek email.
- **Melewati batas** (juga pada permintaan aktivasi ulang dari halaman masuk): "Terlalu banyak permintaan. Coba lagi dalam [sisa waktu].", dan email tidak dikirim. Percobaan dengan email yang tidak terdaftar ikut dihitung.

## 4. Tahun ajaran, kelas, dan murid

Izin bawaan untuk bagian ini ada di bagian 1.

### Tahun ajaran
- Status tahun ajaran: **Disiapkan**, **Aktif**, **Selesai**. Hanya satu tahun ajaran yang boleh Aktif.
- Satu tahun ajaran dibagi dua semester, Ganjil dan Genap. Setiap semester punya tanggal mulai dan tanggal selesai.
- Tanggalnya berubah setiap tahun, sehingga diisi Admin. Di RA Al Kautsar, tahun ajaran biasanya berjalan dari pekan ke-2 Juli sampai pekan ke-3 Juni. Semester Ganjil berakhir pekan ke-3 Desember, dan semester Genap mulai pekan ke-2 Januari.
- Tombol "Buat tahun ajaran berikutnya" mengisi otomatis nama (misalnya 2027/2028) serta usulan tanggal tahun ajaran dan semester dari tahun sebelumnya. Semuanya dapat diubah sebelum disimpan. Struktur kelas tahun sebelumnya boleh disalin, tanpa murid dan guru.
- Hari di luar tanggal semester bukan hari efektif absensi murid (lihat bagian 8).
- Tahun ajaran dapat dibuat lebih awal dengan status Disiapkan, misalnya sebagai tujuan PPDB (lihat bagian 5).
- Sebelum tahun ajaran baru diaktifkan, sistem menampilkan peringatan jika pekerjaan tahun lama belum selesai, misalnya ada murid aktif yang belum ditempatkan di kelas tahun baru atau rapor yang belum terbit. Peringatan ini juga menampilkan Calon yang akan dibatalkan karena belum membayar biaya penerimaan (lihat bagian 5). Peringatan ini tidak memblokir.
- Saat tahun ajaran baru diaktifkan, tahun lama menjadi Selesai.
- Jika tahun ajaran diaktifkan sebelum tanggal mulainya, peringatan menjelaskan bahwa murid yang naik atau tinggal kelas baru pindah kelas pada tanggal mulai itu, murid yang lulus langsung berstatus Lulus, dan tahun lama dikunci sebelum tanggal selesainya. Peringatan ini juga tidak memblokir.
- Aktivasi tidak terjadi otomatis. Sebagai pengingat, Operator menerima notifikasi 14 hari sebelum tanggal mulai tahun ajaran berikutnya, lalu setiap hari mulai tanggal mulainya selama tahun itu belum diaktifkan (lihat bagian 12).
- Pada tahun ajaran yang Selesai, data akademik dikunci: kelas, penempatan murid, penugasan guru, absensi, dan rapor. Keuangan tetap berjalan karena tunggakan tahun lama masih dapat dibayar.

### Tingkat
- Tingkat bawaan: **Kelompok A** dan **Kelompok B**. Kelompok B adalah tingkat akhir. Tidak ada Kelompok Bermain.
- Usia anak dihitung per 30 Juni tahun awal tahun ajaran, sama dengan aturan usia PPDB (lihat bagian 5).
- Anak yang sudah genap 5 tahun pada tanggal itu diusulkan masuk Kelompok B, sehingga genap 6 tahun saat lulus. Selebihnya diusulkan masuk Kelompok A. Contoh untuk 2027/2028: lahir sampai 30 Juni 2022 ke Kelompok B, lahir 1 Juli 2022 dan sesudahnya ke Kelompok A.
- Usulan tingkat dapat diubah Operator, misalnya untuk anak yang tinggal kelas.

### Kelas
- Setiap kelas terikat pada satu tahun ajaran. Datanya berisi nama kelas dan tingkat. Nama kelas bebas.
- Gedung tidak dicatat.

### Status murid

| Status | Keterangan |
|---|---|
| Calon | Sudah diterima lewat PPDB atau sebagai murid pindahan, belum mulai bersekolah. Menjadi Aktif setelah syarat pembayaran biaya penerimaan terpenuhi atau diberi pengecualian (lihat bagian 5). |
| Aktif | Sedang bersekolah |
| Lulus | Menyelesaikan tingkat akhir |
| Pindah | Pindah ke sekolah lain. Dicatat tanggal, sekolah tujuan, dan alasannya. |
| Keluar | Berhenti tanpa pindah sekolah, misalnya karena tidak melanjutkan atau meninggal dunia. Dicatat tanggal dan keterangannya. |

- Murid Pindah dan Keluar dicatat dengan alasan berpilihan (Kendala ekonomi, Kendala akademik, Sakit, Ikut pindah orang tua, Kurang perhatian orang tua, Pengaruh teman atau lingkungan, Hilang atau tidak ada kabar, Lainnya), ditambah keterangan bebas. Daftar ini mengikuti EMIS tanpa pilihan Menikah dan Pelanggaran disiplin (keputusan pemilik projek, 2026-12-06).
- Tidak ada status khusus untuk murid yang meninggal dunia. Murid tersebut berstatus Keluar, dan alasannya ditulis di keterangan.
- Murid lama (yang sudah bersekolah sebelum sistem dipakai) ditambah Operator langsung berstatus Aktif dengan tanggal aktif, atau lewat impor Excel. Calon hanya dibuat oleh PPDB.
- Tanggal keluar (tanggal Lulus, Pindah, atau Keluar berlaku, sejak itu tagihan baru berhenti) tidak harus sama dengan hari terakhir murid di kelas. Keduanya dicatat terpisah. Jika salah satunya tidak diisi atau tidak diketahui, ia mengikuti yang lain.
- Pembatalan status hanya untuk murid yang pernah Aktif. Murid yang keluar sebagai Calon (pengunduran diri) dibuka kembali lewat alur PPDB.
- Sejak tanggal pindah atau keluar, tagihan baru tidak dibuat lagi, tetapi tunggakan tetap ada (lihat bagian 6).
- Status yang salah dicatat (misalnya salah menandai Lulus) dapat dibatalkan oleh pemegang izin. Pembatalan dicatat di log.

### Penempatan murid
- Dalam satu tahun ajaran, seorang murid hanya berada di satu kelas pada satu waktu. Riwayat kelasnya disimpan.
- Kenaikan kelas tidak terjadi otomatis. Di akhir tahun, Admin atau Operator memakai alat massal per kelas:
  1. Memilih kelas tujuan di tahun ajaran berikutnya untuk semua murid di kelas itu sekaligus.
  2. Mengubah tujuan murid tertentu.
  3. Menandai murid di tingkat akhir sebagai Lulus.
- Murid Kelompok A selalu naik ke Kelompok B. Murid Kelompok B lulus, atau tinggal kelas dan tetap di Kelompok B.
- Hasil alat ini baru berlaku saat tahun ajaran baru diaktifkan. Sebelum itu, murid tetap Aktif di kelas lamanya.
- Saat diterapkan, murid yang naik atau tinggal kelas mendapat penempatan baru mulai tanggal mulai tahun ajaran baru. Murid yang lulus berstatus Lulus dengan tanggal keluar sama dengan tanggal selesai tahun ajaran lama.
- Rencana untuk murid yang sudah tidak Aktif, atau yang sudah ditempatkan manual di kelas tahun baru, dilewati dan dicatat di log. Rencana ini disebut di peringatan sebelum aktivasi.
- Semua penempatan di tahun lama yang masih berjalan ditutup pada tanggal selesai tahun lama. Murid Aktif yang tidak diberi rencana tetap Aktif tanpa kelas di tahun baru, lalu ditempatkan manual.
- Pindah kelas di tengah tahun memakai tanggal: penempatan lama ditutup dan penempatan baru dibuka pada tanggal itu. Absensi dan rapor mengikuti tanggal tersebut.
- Tanggal penempatan harus di dalam tahun ajaran kelasnya. Hanya murid Calon dan Aktif yang dapat ditempatkan.

### Penugasan guru
- Penugasan dibuat per kelas per tahun ajaran dan punya dua jenis: **Wali kelas** (satu orang) dan **Guru pendamping** (boleh lebih dari satu atau tidak ada).
- Satu guru boleh memegang beberapa kelas.
- Penugasan punya tanggal mulai dan tanggal selesai, sehingga pergantian guru di tengah tahun tetap tercatat.
- Tanggal penugasan tidak dibatasi rentang tahun ajarannya, karena sekolah menyiapkan kelas dan wali kelasnya sebelum tahun ajaran dimulai (keputusan pemilik projek, 2026-12-03).
- Selama penugasan berlaku, wali kelas dan guru pendamping dapat mengakses data murid di kelasnya. Wali kelas juga dapat mengubah biodata murid kelasnya lewat Ubah Murid dengan aturan isian yang sama (bagian 1, Batas data).
- Setelah penugasan selesai, guru masih dapat melihat (hanya baca) data kelas itu dari masa penugasannya, misalnya rapor lama.
- Tugas yang khusus untuk wali kelas ada di bagian 7 (tabungan), bagian 8 (pengumuman), dan bagian 9 (rapor).

### Isian wajib biodata murid
- Patokannya (keputusan pemilik projek, 2026-12-12): isian disimpan hanya jika ada di EMIS, buku induk, atau formulir PPDB, dan yang masuk EMIS wajib kecuali yang jawabannya memang boleh kosong.
- **Tambah Murid** oleh staf hanya mewajibkan isian minimum yang sama dengan impor Excel: Nama Lengkap, Jenis Kelamin, dan Tanggal Aktif (keputusan pemilik projek, 2026-12-20, meninjau ulang keputusan 2026-12-12). Isian wajib lain, data tambahan, NISN, dan NIS tidak menghalangi simpan, dan yang masih kosong langsung dihitung merah seperti pada Ubah Murid. Format tetap diperiksa jika diisi, misalnya NIK 16 angka dan NIK yang tidak boleh ganda.
- **Ubah Murid:** isian wajib (formulir PPDB dan data tambahan) yang sudah terisi tidak boleh dikosongkan, dan yang masih kosong tidak menghalangi simpan. Aturan ini juga berlaku saat Operator membetulkan formulir PPDB yang dikirim sebelum NIK orang tua, Nomor KK, RT, RW, dan rincian mengaji diwajibkan.
- **Impor Excel** tetap longgar.
- Isian wajib yang masih kosong dihitung di angka merah tab profil murid dan di halaman Kelengkapan Data. NIS wajib bagi murid Aktif (murid Calon tidak dihitung karena NIS-nya belum terbit). NISN terbit dari EMIS setelah murid didaftarkan. NISN murid baru (Tanggal Aktif di tahun ajaran Aktif) tidak wajib: yang kosong ditandai kuning "Menunggu EMIS" dan tidak ikut angka merah; di Kelengkapan Data tetap membuat murid belum lengkap, sebagai isian yang ditunggu sekolah berwarna jingga (Task 14.23). NISN murid lama (Tanggal Aktif kosong atau sebelum tahun ajaran Aktif dimulai) wajib dan yang kosong dihitung merah seperti isian wajib lain (keputusan pemilik projek, 2026-12-23). Selama belum ada tahun ajaran Aktif, semua murid dianggap baru. NISN kosong dapat disaring lewat "Belum Punya NISN" di tabel Murid dan Kelengkapan Data.
- **Anak Ke dan Jumlah Saudara Kandung:** jumlah saudara kandung tidak menghitung anak itu sendiri, sehingga Anak Ke paling besar Jumlah Saudara Kandung + 1 ("Anak Ke paling besar 3, karena jumlah saudara kandung 2."). Diperiksa di peramban saat keduanya terisi dan ulang di server, di formulir PPDB, Tambah dan Ubah Murid, serta impor Excel (baris yang bertentangan ditolak). Data lama yang sudah bertentangan tidak mengunci perubahan isian lain.
- Jumlah saudara kandung hanya ditanyakan sekali (`jumlah_saudara`), dan dipakai juga di buku induk.

### Huruf kapital otomatis

Saat disimpan, termasuk dari impor Excel, huruf kapital dirapikan per kata (keputusan pemilik projek, 2026-12-20): kata yang seluruhnya huruf kecil diberi huruf besar di awal ("Budi santoso" menjadi "Budi Santoso"), kata yang seluruhnya kapital dirapikan kecuali singkatan terdaftar, dan kata campuran ("McDonald") dibiarkan. Huruf setelah tanda hubung ikut besar ("al-fatih" menjadi "Al-Fatih"), huruf setelah apostrof tidak ("nur'aini" menjadi "Nur'aini"). Isian lama yang tidak diubah tidak disentuh.

- Berlaku untuk nama orang (termasuk nama akun dan penerima uang), tempat lahir, alamat, jabatan (termasuk jabatan penanda surat), jurusan, pekerjaan lainnya, bahasa sehari-hari, tempat mengaji, dan nama sekolah atau PAUD.
- Tidak berlaku untuk email, username, gelar, nomor, nama bank, keterangan, alasan, dan catatan.
- Singkatan tetap kapital (misalnya RA, TK, SDN, PAUD, RT, RW, DKI), "bin", "binti", dan kata sambung "dan" tetap huruf kecil (kecuali di awal teks), dan kata yang memuat angka (nomor blok atau rumah) ditulis kapital.

### Papan data sekolah dan kelengkapan data
- **Excel papan data sekolah** berisi dua tabel yang sama dengan banner sekolah: data pendidik dan tenaga kependidikan (dari data pegawai, bagian 10) dan rekap murid per tahun ajaran (Kelompok A dan B, laki-laki dan perempuan, jumlah, jumlah rombel, dan jumlah anak). Rekap hanya mencakup tahun ajaran yang ada di sistem. Tahun yang lebih lama diketik di Excel oleh Operator. Kepala berkas memuat nama yayasan, akta notaris, nama RA, NSM, dan NPSN dari pengaturan.
- **Kelengkapan Data** (dirancang ulang di Task 14.23) menghitung murid Aktif yang isian wajib EMIS-nya dan NISN-nya sudah terisi. Murid yang belum lengkap dikelompokkan menurut yang ditunggu: **Menunggu Sekolah** (isian yang dilengkapi petugas lewat Ubah Murid, termasuk NISN) dan **Menunggu Wali** (isian Data Tambahan yang dilengkapi wali lewat portal: yang membiayai, tempat tinggal, transportasi, jarak, waktu tempuh, koordinat, kepala keluarga, cita-cita, hobi, kewarganegaraan dan domisili orang tua, serta data wali). Satu murid dapat masuk kedua kelompok.
- Rincian per Isian menghitung berapa murid yang tiap isian wajibnya masih kosong, dan memilih satu isian menyaring daftar murid ke yang isian itu kosong. Halaman ini hanya melihat, tanpa mengubah data.
- Petugas pemegang izin mengubah biodata murid melihat semua kelas. Wali kelas melihat kelas yang diwalikannya saja ("Kelengkapan Data Kelas A1"). Guru pendamping tidak.

## 5. PPDB

Izin bawaan untuk bagian ini ada di bagian 1. Verifikasi pembayaran, nominal biaya, dan batas waktu bayar diatur di bagian 6.

### Periode PPDB
- Satu periode untuk satu tahun ajaran tujuan. Tahun ajaran tujuan boleh masih berstatus Disiapkan.
- Status periode: **Draf**, **Dibuka**, **Ditutup**. Formulir baru hanya dapat dikirim saat periode Dibuka.
- Periode memuat tanggal buka dan tutup, kuota, dan daftar dokumen wajib. Dokumen wajib bawaan: Kartu Keluarga, akta kelahiran, dan foto anak.
- Operator membuka periode dengan tombol Buka. Tanggal buka hanya informasi. Periode tertutup otomatis setiap malam setelah tanggal tutupnya lewat, atau ditutup lebih awal oleh Operator. Periode Draf boleh langsung Ditutup, misalnya untuk murid pindahan atau pendaftaran formulir kertas.
- Hanya satu periode yang boleh Dibuka pada satu waktu. Periode yang Ditutup boleh dibuka kembali, dan pembukaan itu dicatat di log. Pendaftaran Daftar tunggu yang sudah Ditolak saat penutupan tetap Ditolak.
- Dokumen wajib terkunci setelah ada formulir yang dikirim pada periode itu. Kuota boleh diubah kapan saja, tetapi tidak boleh di bawah kursi terisi (keputusan pemilik projek, 2026-12-04).
- Periode lama tetap tersimpan.
- PPDB biasanya dibuka bulan Oktober untuk tahun ajaran berikutnya.

### Pendaftaran
- Calon wali membuat akun dengan email, lalu mengaktifkannya lewat tautan (lihat bagian 3).
- Satu pendaftaran untuk satu anak. Satu akun boleh mendaftarkan beberapa anak, masing-masing dengan status dan tagihan sendiri.
- Setiap pendaftaran mendapat nomor pendaftaran saat formulir pertama kali dikirim, misalnya `2027-0001`. Nomor berurutan per periode dan tampil ke wali dan Operator.
- Formulir boleh disimpan sebagai draf sebelum dikirim.
- **Wali yang menunggak** tidak dapat mengirim formulir PPDB untuk pertama kali, siapa pun yang mengirimnya (wali atau Operator atas nama wali). Tunggakan dihitung dari semua anak yang tertaut ke akun itu, apa pun status anaknya. Pesannya menyebut jumlah tunggakan tanpa nama anak dan meminta wali menghubungi Bendahara. Draf tetap dapat disimpan. Kirim ulang setelah perbaikan, murid pindahan, dan pendaftaran formulir kertas tidak diperiksa. Akun yang terhubung ke data pegawai tidak diblokir. Pemegang izin pengecualian dapat mengizinkan satu akun wali untuk periode yang sedang Dibuka, dengan alasan wajib (Kepala RA dan pemilik projek, 2026-12-10).
- Wali hanya dapat mengubah formulir yang berstatus Draf atau Perlu perbaikan.
- Batas usia dihitung per 30 Juni tahun awal tahun ajaran tujuan, dan hanya untuk pendaftaran baru (murid yang naik kelompok tidak diperiksa):
  - Termuda: sudah genap 4 tahun, sehingga genap 6 tahun saat lulus.
  - Tertua: lahir paling awal 1 Juni, enam tahun sebelum tahun awal.
  - Contoh untuk 2027/2028: lahir 1 Juni 2021 sampai 30 Juni 2023.
  - Diperiksa langsung saat tanggal lahir diisi, lalu diperiksa ulang saat dikirim. Formulir tidak dapat dikirim jika di luar batas.
  - Operator boleh menempatkan anak di Kelompok B walau belum genap 6 tahun saat lulus. Sistem hanya memberi peringatan.
- Saat dikirim, semua isian yang ada di formulir kertas wajib diisi, ditambah NIK anak, NIK ayah dan ibu, Nomor KK, RT, dan RW. Tempat mengaji, metode, dan jilid wajib jika sudah mengaji, dan nama PAUD atau tempat les wajib jika pernah belajar di sana. Yang tetap opsional hanya kelainan jasmani atau penyakit dan kode pos (terisi otomatis). Untuk ayah atau ibu yang meninggal, cukup keadaan dan namanya. Untuk yang tidak diketahui, cukup keadaannya. Jika ayah dan ibu sama-sama meninggal atau tidak diketahui, formulir meminta Nama Wali dan Nomor HP Wali (keputusan pemilik projek, 2026-12-12). Alamat orang tua yang tidak diisi berarti sama dengan alamat anak. Isian yang dapat dipilih memakai pilihan, bukan diketik (keputusan pemilik projek, 2026-12-04).
- Formulir juga memuat dua isian pilihan untuk EMIS: Kebutuhan khusus (Tidak Ada, Lamban Belajar, Kesulitan Belajar spesifik, Gangguan komunikasi, Berbakat atau kemampuan dan kecerdasan luar biasa, Lainnya) dan Disabilitas (Tidak Ada, Tuna Netra, Tuna Rungu, Tuna Wicara, Tuna Daksa, Tuna Grahita, Tuna Laras, Lainnya). Bawaannya Tidak Ada, dan keduanya tidak wajib diubah. Kelainan jasmani atau penyakit (teks bebas, untuk guru) tetap isian terpisah (keputusan pemilik projek, 2026-12-06).
- Pilihan pendidikan, pekerjaan, dan penghasilan orang tua di formulir mengikuti EMIS (keputusan pemilik projek, 2026-12-06), sehingga lebih panjang daripada pilihan di formulir kertas lama. Formulir kertas diperbarui menyesuaikan.
- Tingkat tujuan (Kelompok A atau B) diusulkan sistem dari usia anak (lihat bagian 4), dan dapat diubah Operator. Anak boleh langsung masuk Kelompok B.
- NIK anak yang sama dalam satu periode ditandai sebagai kemungkinan ganda. Ini peringatan untuk Operator, bukan penolakan otomatis.
- Saat NIK diketik, formulir memeriksa NIK itu lewat AJAX. Di panel Operator, NIK yang sudah dipakai menampilkan nama anaknya. Di formulir wali, jika NIK itu milik anak yang sudah tertaut ke akun wali itu sendiri (misalnya pendaftaran adik atau daftar ulang), pesannya menyebut anak itu. Jika NIK sudah dipakai anak lain, wali mendapat pesan umum tanpa nama: "NIK ini sudah terdaftar di sekolah. Periksa kembali. Jika sudah benar, formulir tetap dapat dikirim dan petugas akan memeriksanya." (keputusan pemilik projek, 2026-12-07). Pemeriksaan dibatasi 10 kali per menit untuk setiap akun wali (staf tidak dibatasi), agar NIK tidak dapat ditebak satu per satu. Hasilnya tetap hanya peringatan, karena anak yang pernah keluar dan mendaftar lagi memang ber-NIK sama, dan NIK yang salah bisa saja ada di data yang lama.
- **Operator membetulkan isian pendaftaran.** Pemegang `ppdb.daftarkan` dapat mengubah isian formulir (data anak dan orang tua, termasuk NIK) langsung tanpa lewat wali, selama pendaftaran berstatus Dikirim atau Perlu perbaikan (keputusan pemilik projek, 2026-12-07). Alasan perubahan wajib diisi. Log mencatat pelaku, alasan, dan nama isian yang berubah, tanpa nilainya. Wali menerima notifikasi (tanpa email) yang menyebut nama isian dan alasannya, tanpa nilainya. Isian diperiksa sama ketatnya dengan saat formulir dikirim, dan pembetulan tanpa isian yang berubah ditolak. Dokumen dan status tidak berubah lewat jalan ini (dokumen diperiksa seperti biasa). Setelah NIK diubah, pemeriksaan NIK ganda berjalan lagi. Setelah Diterima, data murid sudah terbentuk, sehingga pembetulan dilakukan di Murid, Ubah.
- Operator dapat mengisi formulir atas nama orang tua yang datang langsung ke sekolah. Akun tetap dibuat dari email orang tua.
- Saat Operator membuat pendaftaran (atas nama orang tua, pindahan, atau formulir kertas), email baru mendapat tautan aktivasi, sedangkan email yang sudah milik akun Aktif mendapat email dan notifikasi bahwa sekolah membuatkan pendaftaran, beserta tautan ke formulirnya (keputusan pemilik projek, 2026-12-04). Status akun lain mengikuti pembuatan akun wali (bagian 3).

### Status pendaftaran

| Status | Arti |
|---|---|
| Draf | Belum dikirim |
| Dikirim | Menunggu pembayaran biaya pendaftaran dan pemeriksaan berkas |
| Perlu perbaikan | Dikembalikan ke wali dengan catatan |
| Daftar tunggu | Dikirim saat kuota penuh. Belum ditagih biaya pendaftaran dan belum diperiksa. |
| Diterima | |
| Ditolak | Wajib diisi alasannya |
| Dibatalkan | Ditarik wali atau dibatalkan sekolah. Wajib diisi alasannya. |

Setiap perubahan status dicatat di riwayat pendaftaran beserta pelaku dan waktunya.

### Pemeriksaan dan penerimaan
Tidak ada seleksi. Anak yang berkasnya lengkap dan terverifikasi selalu diterima selama kuota masih ada.

1. Saat formulir dikirim dan kuota belum penuh, tagihan biaya pendaftaran dibuat dan wali membayarnya. Berkas baru dapat diperiksa setelah biaya pendaftaran lunas dan pembayarannya terverifikasi.
2. Operator memeriksa setiap dokumen dan menandainya diterima atau ditolak dengan catatan. Jika ada dokumen yang ditolak atau data yang perlu dibetulkan, Operator menekan Minta Perbaikan dengan catatan, sehingga status menjadi Perlu perbaikan dan wali menerima satu email berisi semua yang perlu diperbaiki (keputusan pemilik projek, 2026-12-04). Setelah wali memperbaiki dan mengirim ulang, status kembali Dikirim. Dokumen yang sudah diterima tidak perlu diperiksa lagi.
   - Di jendela Minta Perbaikan, Operator mencentang dokumen yang harus diunggah ulang (keputusan pemilik projek, 2026-12-12). Yang dicentang menjadi Ditolak sehingga dapat diganti wali, termasuk yang sudah Diterima. Dokumen Ditolak yang centangnya dilepas kembali Menunggu. Daftar ini baru tampil setelah biaya pendaftaran Lunas.
   - Minta Perbaikan dapat ditekan lagi saat Perlu perbaikan, untuk menambah dokumen atau catatan yang terlewat. Catatan sebelumnya sudah terisi, dan wali dikabari lagi.
3. Saat semua dokumen wajib diterima, sistem otomatis mengubah status menjadi Diterima. Kursinya sudah tertahan sejak tagihan biaya pendaftaran dibuat (lihat Kuota dan daftar tunggu).

- Ditolak hanya dipakai untuk pendaftaran yang tidak dapat diterima, misalnya data tidak benar dan tidak diperbaiki, atau tidak mendapat tempat dari daftar tunggu.
- Biaya pendaftaran tidak dikembalikan jika pendaftaran ditolak atau dibatalkan.
- Biaya pendaftaran yang belum dibayar sama sekali ikut dibatalkan saat pendaftaran ditolak atau dibatalkan.
- Keputusan yang salah dapat diubah Operator lewat tombol Ubah Keputusan selama belum ada pembayaran biaya penerimaan dan tidak ada bukti transfernya yang Menunggu verifikasi. Perubahan dicatat di log beserta alasannya, dan wali dikabari status terbaru, alasannya, serta tagihan yang dibatalkan atau dibuat lagi (keputusan pemilik projek, 2026-12-12).
  - Ditolak atau Dibatalkan sebelum diterima kembali ke status sebelumnya. Jika status itu menahan kursi, kuota harus masih ada.
  - Diterima kembali menjadi Dikirim. Keempat tagihan biaya penerimaan dibatalkan, dan data murid tidak dihapus, tetapi menjadi Keluar dengan keterangan "Penerimaan PPDB ditarik". Jika anak itu diterima lagi, data murid yang sama dipakai (keputusan pemilik projek, 2026-12-04).
  - Pengunduran diri setelah diterima tidak dapat diubah. Anak mendaftar lagi.

### Kuota dan daftar tunggu
- **Kursi terisi** = pendaftaran Diterima + pendaftaran yang sudah ditagih biaya pendaftaran dan belum diputuskan (Dikirim atau Perlu perbaikan). Murid pindahan yang masuk ke tahun ajaran yang sama ikut dihitung (lihat Murid pindahan di bawah), begitu juga pendaftaran formulir kertas sejak dibuat (lihat Pendaftaran formulir kertas di bawah). Dengan cara ini, anak yang sudah membayar biaya pendaftaran pasti mendapat tempat.
- Kuota penuh jika kursi terisi sama dengan kuota. Halaman PPDB menampilkan peringatan sebelum wali mengirim formulir.
- Formulir yang dikirim saat kuota penuh langsung berstatus Daftar tunggu, tanpa tagihan biaya pendaftaran dan tanpa pemeriksaan berkas.
- Jika ada kursi kosong, misalnya karena ada yang mundur, dibatalkan, ditolak, atau kuota dinaikkan, Operator memilih anak dari daftar tunggu. Daftar diurutkan menurut waktu kirim. Status anak yang dipilih menjadi Dikirim, dan tagihan biaya pendaftaran dibuat.
- Saat periode Ditutup, pendaftaran yang masih berstatus Daftar tunggu otomatis menjadi Ditolak dengan alasan "kuota penuh". Tidak ada uang yang perlu dikembalikan.
- Batas waktu bayar biaya pendaftaran diatur di pengaturan, bawaannya 7 hari sejak tagihan dibuat. Pendaftaran yang lewat batas ditampilkan ke Operator, yang boleh membatalkannya agar kursinya terbuka.

### Saat diterima
Sistem otomatis menjalankan langkah berikut dalam satu proses:
- menyalin data anak ke data murid dengan status Calon;
- menautkan akun pendaftar ke anak, sehingga akun itu mendapat peran Wali (lihat bagian 3);
- membuat empat tagihan biaya penerimaan: uang pangkal, baju seragam, mutu pendidikan, dan SPP Juli (lihat Biaya penerimaan di bawah).

Proses ini tidak boleh menghasilkan data ganda jika dijalankan ulang. Data pendaftaran tetap disimpan. Pendaftar yang ditolak atau dibatalkan tidak masuk data murid.

Satu anak hanya punya satu data murid, dikenali dari NIK-nya:
- Jika NIK anak sudah ada di data murid berstatus Lulus, Pindah, atau Keluar, misalnya anak yang pernah keluar lalu mendaftar lagi, sistem memakai data murid itu. Biodatanya diperbarui dari formulir, dan statusnya kembali menjadi Calon. Riwayat bayar, tabungan, dan rapor lamanya tetap tersambung.
- Jika NIK anak sudah dipakai murid berstatus Calon atau Aktif, pendaftaran tidak dapat diterima otomatis. Pendaftaran tetap Dikirim, dan Operator diberi tahu untuk memeriksa apakah NIK salah ketik atau anak yang sama didaftarkan dua kali.

### Data tambahan untuk EMIS
Data ini melengkapi biodata murid agar dapat dipakai mengisi EMIS (keputusan pemilik projek, 2026-12-06). Formulir pendaftaran tetap mengikuti formulir kertas.
- Setelah pendaftaran Diterima, wali melihat banner pengingat di beranda portal sampai data tambahan lengkap. Banner tidak memblokir halaman lain dan bukan syarat menjadi Aktif. Operator dan wali kelas melihat murid yang datanya belum lengkap di halaman Kelengkapan Data.
- Wali mengisi lewat portal. Operator juga dapat mengisinya atas nama wali.
- **Wajib diisi untuk menandai lengkap** (keputusan pemilik projek, 2026-12-12): yang membiayai sekolah, status tempat tinggal, transportasi ke sekolah, jarak tempat tinggal ke sekolah, waktu tempuh, koordinat rumah, nama kepala keluarga, cita-cita, hobi, kewarganegaraan dan domisili (dalam atau luar negeri) ayah dan ibu yang masih ada (bawaan WNI dan dalam negeri), serta semua data wali jika bagian wali muncul. Koordinat diambil dengan tombol "Gunakan lokasi saya" atau pin di peta. Wajib di sini berarti pengingat tampil sampai lengkap, tidak memblokir portal.
- **Opsional:** nomor KIP, nomor KKS, nomor PKH, imunisasi, golongan darah, saudara tiri dan angkat, dan ciri khusus.
- **Jarak dan waktu tempuh otomatis** (keputusan pemilik projek, 2026-12-07): setelah koordinat rumah terisi (koordinat sekolah dari Pengaturan, atau titik bawaan sekolah jika belum diisi), sistem dapat mengisi jarak dan waktu tempuh lewat layanan rute OpenRouteService (tombol Hitung Jarak dan Waktu, dipanggil dari server). Isiannya tidak otomatis berubah sebelum tombol ditekan. Yang dikirim hanya dua titik (rumah dan sekolah), tanpa nama atau identitas anak, dan koordinat tidak ditulis ke log. Hasilnya dibulatkan ke rentang pilihan EMIS. Waktu tempuh memakai moda sesuai transportasi yang dipilih: jalan kaki, sepeda, atau kendaraan bermotor untuk lainnya. Hasilnya hanya usulan dengan label "perkiraan" beserta atribusi OpenStreetMap dan HeiGIT, dan tetap dapat diubah. Panggilan dibatasi 20 per jam untuk setiap akun dan 600 per hari untuk seluruh sistem. Jika layanan tidak dapat dihubungi, atau kuota habis, isian diisi manual dan penyimpanan tidak terhalang. Formulir memberi tahu bahwa lokasi rumah dikirim ke layanan peta untuk menghitung jarak.
- Koordinat rumah adalah data sensitif: hanya terlihat oleh staf yang berizin melihat data murid, dan tidak tampil di halaman publik.
- **Wali:** bagian wali hanya muncul jika ayah dan ibu sama-sama berstatus Sudah meninggal atau Tidak diketahui. Isinya nama, NIK, tempat dan tanggal lahir, pendidikan, pekerjaan, penghasilan, dan nomor HP. Jika tidak, wali dianggap orang tua yang masih hidup (ayah lebih dulu), dan ekspor EMIS mengisi kolom wali dari orang tua itu.
- Tanggal masuk dan tingkat kelas murid tidak diisi wali: sekolah yang menentukan (tanggal aktif dan penempatan kelas, bagian 4).

### Biaya penerimaan
- Biaya penerimaan adalah biaya sekali bayar untuk anak yang diterima lewat PPDB atau sebagai murid pindahan. Isinya lima komponen: biaya pendaftaran Rp100.000 (sudah ditagih saat formulir dikirim), lalu empat tagihan yang dibuat saat anak diterima: uang pangkal Rp1.300.000, baju seragam 4 stel Rp850.000, mutu pendidikan Rp840.000, dan SPP Juli Rp160.000 (SPP bulan pertama tahun ajaran tujuan). Totalnya Rp3.250.000, sesuai formulir PPDB 2027/2028. Istilah "daftar ulang" hanya dipakai untuk biaya kenaikan dari Kelompok A ke Kelompok B (lihat bagian 6).
- Total biaya penerimaan boleh dicicil. Jatuh temponya diisi di periode PPDB, bawaannya 31 Januari sebelum tahun ajaran tujuan. Pembayaran dibagi ke keempat tagihan menurut aturan pembayaran (bagian 6).
- **Dasar hitung persen** (syarat menjadi Aktif dan potongan pengunduran diri) adalah total biaya penerimaan Rp3.250.000, termasuk biaya pendaftaran dan SPP Juli. Nilainya disimpan saat anak diterima. Keringanan Biaya Masuk per murid (bagian 6, Keringanan) menguranginya sebesar potongan yang diterapkan. Keringanan satu tagihan, keringanan tunggakan, dan potongan pengunduran diri tidak mengubahnya. Pembayaran Sah pada biaya pendaftaran dan keempat tagihan, dikurangi pengembaliannya, dihitung sebagai jumlah yang sudah dibayar.
- Biaya penerimaan yang belum lunas saat jatuh tempo menjadi tunggakan dan muncul di rekap tunggakan. Tidak ada tindakan otomatis, dan penerimaan tidak batal, termasuk setelah anak mulai bersekolah. Syarat menjadi Aktif diatur di NIS dan menjadi murid aktif di bawah.
- Murid yang keluar setelah menjadi Aktif tidak mendapat pengembalian biaya penerimaan, dan sisa yang belum lunas tetap ditagih.

### Pengunduran diri
Pengunduran diri dicatat Operator atas permintaan wali, beserta alasannya. Pengembalian uangnya dicatat Bendahara (lihat bagian 6).

- Sebelum diterima: pendaftaran menjadi Dibatalkan. Biaya pendaftaran tidak dikembalikan.
- Setelah diterima, selama murid masih Calon: pendaftaran menjadi Dibatalkan dan murid menjadi Keluar. Potongan = persen potongan × total biaya penerimaan (bawaannya 30% × Rp3.250.000 = Rp975.000). Pengembalian = jumlah yang sudah dibayar (biaya pendaftaran dan keempat tagihan) − potongan, jika hasilnya lebih dari nol. Jika jumlah yang sudah dibayar kurang dari potongan, termasuk belum membayar sama sekali selain biaya pendaftaran, kekurangannya ditagih ke wali.
- Potongan dicatat dengan menyesuaikan tagihan biaya penerimaan, dengan keterangan misalnya "potongan pengunduran diri 30%", sehingga wali hanya melihat tagihan yang tersisa dan jumlah akhirnya sama dengan rumus di atas. Kelebihan bayar dicatat sebagai pengembalian (lihat bagian 6).
- Biaya pendaftaran tidak diubah. Sisa potongan menempel pada uang pangkal lebih dulu, lalu baju seragam, mutu pendidikan, dan SPP Juli. Tagihan yang tidak kebagian dan belum dibayar dibatalkan. Kelebihan bayar dikembalikan Bendahara sekaligus, diambil dari SPP Juli lebih dulu, lalu mutu pendidikan, baju seragam, dan uang pangkal. Contoh: anak yang baru membayar biaya pendaftaran mundur, maka uang pangkal menjadi Rp875.000 dan tiga tagihan lain dibatalkan (keputusan pemilik projek, 2026-12-04).
- Persen potongan bawaan 30% dan dapat diubah di pengaturan sistem. Persen yang dipakai disimpan bersama pembatalan, sehingga perubahan pengaturan tidak mengubah pembatalan lama.

### NIS dan menjadi murid aktif
- **Syarat pembayaran:** biaya penerimaan yang terbayar Sah (termasuk biaya pendaftaran) minimal sebesar persen di pengaturan, bawaannya 30% dari total biaya penerimaan, yaitu Rp975.000. Murid pindahan punya syarat sendiri (lihat Murid pindahan di bawah). Operator boleh memberi pengecualian untuk anak tertentu dengan alasan, dan pengecualian itu dicatat di log.
- Dalam praktiknya, sekolah memberi pengecualian kepada setiap Calon yang sudah membayar salah satu tagihan biaya penerimaan, berapa pun nominalnya. Calon yang belum membayar tagihan itu sama sekali (biaya pendaftaran tidak dihitung) tidak mendapat NIS dan tidak menjadi Aktif. Daftar Calon yang belum memenuhi syarat dipisah menjadi "sudah membayar sebagian" dan "belum membayar", dan pengecualian untuk kelompok pertama dapat diberikan sekaligus.
- Operator membuat NIS secara massal setelah periode Ditutup, hanya untuk Calon yang memenuhi syarat pembayaran atau diberi pengecualian. Syarat lainnya, NSM sekolah sudah diisi di pengaturan.
- Format NIS: NSM + 2 digit terakhir tahun awal tahun ajaran tujuan + 3 digit nomor urut. Calon diurutkan menurut abjad nama.
- Anak yang diterima atau memenuhi syarat belakangan mendapat nomor lanjutan. NIS yang sudah terbit tidak berubah. Anak yang pernah bersekolah di sini dan sudah punya NIS tetap memakai NIS lamanya.
- Saat tahun ajaran tujuan diaktifkan, Calon yang memenuhi syarat atau diberi pengecualian menjadi Aktif. Yang belum punya NIS langsung mendapat NIS lanjutan (keputusan pemilik projek, 2026-12-04). Penempatan kelas dilakukan terpisah, ke kelas di tahun ajaran tujuan (lihat bagian 4).
- Calon yang sampai tahun ajaran tujuan diaktifkan belum membayar tagihan biaya penerimaan sama sekali (biaya pendaftaran tidak dihitung) dan tidak diberi pengecualian otomatis dibatalkan saat aktivasi itu: pendaftaran menjadi Dibatalkan dan murid menjadi Keluar. Potongan pengunduran diri tetap ditagih seperti pengunduran diri setelah diterima, karena tagihan biaya penerimaan sudah ada sejak anak diterima (jawaban Kepala RA). Daftarnya ditampilkan di peringatan sebelum aktivasi (lihat bagian 4).
- Calon yang sudah membayar sebagian tetapi belum memenuhi syarat dan belum diberi pengecualian tetap berstatus Calon dan tidak ditagih SPP. Sistem menampilkan daftarnya agar Operator memutuskan: mencatat pengunduran diri, atau memberi pengecualian.
- Calon yang memenuhi syarat setelah tahun ajaran tujuan diaktifkan dijadikan Aktif oleh Operator, lalu langsung mendapat NIS lanjutan. SPP-nya ditagih mulai bulan pertama semester saat ia menjadi Aktif (lihat bagian 6).

### Murid pindahan
Murid pindahan masuk di tengah tahun ajaran, di luar periode PPDB. Pendaftarannya tidak dibuka untuk umum.

1. Operator membuat pendaftaran pindahan untuk tahun ajaran yang sedang Aktif, sekaligus membuat akun wali dari email orang tua. Sistem mengirim tautan aktivasi (lihat bagian 3).
2. Formulir boleh diisi Operator sampai selesai, atau dilengkapi wali sendiri setelah akunnya aktif. Formulirnya sama dengan pendaftaran PPDB.
3. Selanjutnya alurnya sama dengan PPDB: biaya pendaftaran, pemeriksaan berkas, lalu otomatis Diterima jika semua dokumen wajib terverifikasi.

Perbedaannya dengan PPDB biasa:
- Pindahan ke Kelompok A dapat diterima kapan saja. Pindahan ke Kelompok B hanya dapat dibuat sampai tanggal batas di pengaturan, bawaannya 7 September. Operator mengisi tanggal lahir dan memilih tingkat (diusulkan dari usia) saat membuat pendaftaran pindahan. Batas diperiksa saat itu dan saat tingkatnya diubah ke Kelompok B, dan formulir tidak mengusulkan ulang tingkatnya (keputusan pemilik projek, 2026-12-04).
- Pindahan memakai kuota periode PPDB yang tahun ajaran tujuannya sama. Pendaftaran pindahan hanya dapat dibuat jika kuota itu belum penuh, dan tidak ada daftar tunggu untuk pindahan.
- Jika tahun ajaran itu belum punya periode PPDB di sistem, misalnya pada tahun pertama sistem dipakai, Operator membuat periode berstatus Ditutup untuk mengisi kuotanya.
- Semua biayanya sama dengan pendaftar baru. Jatuh tempo biaya penerimaan diisi Operator saat membuat pendaftaran pindahan, karena jatuh tempo di periode PPDB bisa sudah lewat.
- Saat diterima, anak berstatus Calon. Karena tahun ajaran sudah berjalan, syarat menjadi Aktif adalah seluruh biaya penerimaan lunas. Operator tetap boleh memberi pengecualian dengan alasan, dan pengecualian itu dicatat di log.
- Setelah syarat terpenuhi atau diberi pengecualian, Operator menjadikan anak Aktif. Anak langsung mendapat NIS dengan nomor lanjutan, lalu Operator menempatkannya di kelas.
- SPP ditagih mulai bulan pertama semester saat anak menjadi Aktif (lihat bagian 6).

### Pendaftaran formulir kertas
Pendaftaran formulir kertas dipakai untuk anak yang sudah mendaftar di luar sistem sebelum tanggal mulai (lihat bagian 7). Contohnya pendaftar PPDB 2027/2028 RA Al Kautsar yang mendaftar dengan formulir kertas. Sekolah meminta walinya mengisi data ke sistem.

1. Operator membuat periode PPDB untuk tahun ajaran tujuannya, jika belum ada. Statusnya Dibuka jika pendaftaran masih diterima, atau Ditutup jika sudah tutup.
2. Untuk setiap pendaftar, Operator membuat pendaftaran formulir kertas, sekaligus akun wali dari email orang tua, lalu sistem mengirim tautan aktivasi (lihat bagian 3). Jika email itu sudah punya akun, pendaftaran ditautkan ke akun tersebut.
3. Tagihan biaya pendaftaran dibuat saat pendaftaran formulir kertas dibuat, tanpa email tagihan baru karena biasanya sudah dibayar di luar sistem (keputusan pemilik projek, 2026-12-04). Jika biayanya sudah dibayar di luar sistem, Bendahara mencatatnya sebagai pembayaran sebelum tanggal mulai (lihat bagian 6).
4. Formulir dilengkapi wali setelah akunnya aktif, atau diisi Operator. Selanjutnya alurnya sama dengan PPDB biasa: pemeriksaan berkas, lalu otomatis Diterima jika semua dokumen wajib terverifikasi.
5. Saat diterima, keempat tagihan biaya penerimaan dibuat dengan nominal penuh. Cicilan yang sudah dibayar di luar sistem dicatat Bendahara sebagai pembayaran sebelum tanggal mulai.

Perbedaannya dengan PPDB biasa:
- Pendaftaran formulir kertas hanya dapat dibuat Operator, saat periode Dibuka maupun Ditutup.
- Pendaftaran formulir kertas memegang kursi sejak dibuat, termasuk selama masih Draf, sehingga tidak dapat didahului pendaftar online.
- Pendaftaran formulir kertas hanya dapat dibuat jika kuota belum penuh. Jika pendaftar di luar sistem lebih banyak dari kuota, Operator menaikkan kuota. Tidak ada daftar tunggu untuk pendaftaran formulir kertas.
- Pendaftaran formulir kertas yang belum dikirim wali ditampilkan terpisah ke Operator, agar sekolah dapat mengingatkan walinya.
- Syarat usia, dokumen wajib, biaya penerimaan, syarat menjadi Aktif, NIS, dan pengunduran diri sama dengan PPDB biasa.

### Calon wali
- Akun yang belum punya anak diterima hanya dapat membuat dan melihat pendaftarannya sendiri.
- Ayah dan ibu yang ingin akun terpisah ditautkan ke anak oleh Operator (lihat bagian 3).

### Email ke wali
Dikirim lewat antrean saat pendaftaran perlu perbaikan, masuk daftar tunggu, dipilih dari daftar tunggu, diterima, ditolak, dibatalkan, atau keputusannya diubah. Email pembatalan dikirim untuk semua pembatalan, termasuk yang dilakukan sekolah dan pengunduran diri, dan memuat alasan serta potongan dan pengembalian uang jika ada. Kegagalan kirim email tidak membatalkan perubahan status. Setiap email ini juga dibuat sebagai notifikasi di sistem (lihat bagian 12).

## 6. Tagihan dan pembayaran

Izin bawaan untuk bagian ini ada di bagian 1.

### Jenis tagihan
- Jenis tagihan dibuat dari dalam sistem. Setiap jenis berisi nama, sifat (**bulanan** atau **sekali**), nominal bawaan, dan keterangan boleh dicicil atau tidak.
- Jenis bawaan:

| Jenis | Nominal bawaan | Sifat | Boleh dicicil |
|---|---|---|---|
| Biaya pendaftaran | Rp100.000 | sekali | tidak |
| Uang pangkal | Rp1.300.000 | sekali | ya |
| Baju seragam 4 stel | Rp850.000 | sekali | ya |
| Mutu pendidikan | Rp840.000 | sekali | ya |
| Daftar ulang | Rp800.000 | sekali | tidak |
| SPP | Rp160.000 | bulanan | tidak |
| Biaya kegiatan | diisi per kegiatan | sekali | tidak |

- Nominal bawaan mengikuti formulir PPDB 2027/2028. Tagihan SPP Juli yang dibuat saat anak diterima (bagian 5) ikut dicicil sebagai bagian dari total biaya penerimaan, walaupun jenis SPP biasa tidak boleh dicicil.
- Nominal sama untuk semua tingkat. Nominal bawaan dapat diubah di jenis tagihan.
- Biaya lain ditambahkan sebagai jenis baru, dan harus dibayar penuh per tagihan.
- Tidak ada denda keterlambatan.

### Pembuatan tagihan
- **SPP** dibuat otomatis setiap bulan untuk murid berstatus Aktif, pada tanggal yang diatur di pengaturan (1–28, bawaannya tanggal 1). Ada juga tombol untuk membuatnya manual sebagai cadangan. Satu murid hanya mendapat satu tagihan SPP per bulan, meskipun prosesnya dijalankan ulang.
  - Jika server sempat mati, SPP bulan yang terlewat dibuat saat proses berjalan lagi.
  - Murid yang keluar sebelum proses yang tertunda berjalan tetap ditagih SPP bulan keluarnya.
  - Murid yang masih Aktif tetapi direncanakan Lulus ke tahun ajaran yang mulai di bulan itu (misalnya SPP Juli sebelum tahun baru diaktifkan) tidak ditagih.
- SPP ditagih 12 bulan, Juli sampai Juni, tanpa bulan libur.
- Murid yang menjadi Aktif setelah tahun ajaran dimulai, yaitu murid pindahan atau Calon yang terlambat memenuhi syarat pembayaran (lihat bagian 5), ditagih SPP mulai bulan pertama semester saat ia menjadi Aktif. Contoh: Aktif 15 Oktober, SPP ditagih mulai Juli. Aktif Februari, SPP ditagih mulai Januari. Tagihan bulan-bulan yang terlewat dibuat sekaligus saat ia menjadi Aktif.
- SPP bulan saat murid pindah atau keluar tetap ditagih penuh.
- **Biaya pendaftaran dan biaya penerimaan** (uang pangkal, baju seragam, mutu pendidikan, dan SPP Juli) dibuat otomatis oleh alur PPDB (lihat bagian 5). Jatuh tempo biaya pendaftaran mengikuti batas waktu bayar di pengaturan. Jatuh tempo biaya penerimaan diisi di periode PPDB. SPP Juli anak baru dibuat saat ia diterima, jadi SPP bulanan otomatis tidak membuatnya lagi (satu SPP per bulan).
- **Daftar ulang** ditagih menjelang tahun ajaran baru kepada murid Aktif yang akan berada di Kelompok B pada tahun berikutnya:
  - Murid Kelompok A ditagih secara massal oleh Bendahara, tanpa menunggu alat kenaikan kelas, karena murid Kelompok A selalu naik ke Kelompok B (lihat bagian 4).
  - Murid Kelompok B yang tinggal kelas juga ditagih. Tagihannya dibuat Bendahara setelah murid itu ditetapkan tinggal kelas di alat kenaikan kelas.
  - Periode bayarnya singkat, sekitar setengah bulan, sehingga dibayar penuh sekali. Jatuh tempo diisi Bendahara dan harus sebelum tahun ajaran baru dimulai.
  - Anak yang langsung masuk Kelompok B lewat PPDB atau sebagai murid pindahan tidak ditagih Daftar ulang, karena sudah membayar biaya penerimaan.
- **Biaya kegiatan** dibuat Bendahara untuk setiap kegiatan, berisi nama kegiatan, nominal, dan jatuh tempo, secara massal (per kelas atau per tingkat) atau untuk satu murid.
- **Biaya lain** dibuat Bendahara dengan cara yang sama.
- Murid yang pindah atau keluar tidak mendapat tagihan baru sejak tanggal pindah atau keluar. Tagihan yang sudah ada tetap harus dibayar.

### Jatuh tempo dan tunggakan
- Jatuh tempo SPP adalah hari terakhir bulan tagihan. Jatuh tempo jenis lain diisi saat tagihan dibuat.
- **Tunggakan** adalah tagihan yang sudah lewat jatuh tempo dan belum lunas.
- Di grafik, tagihan dikelompokkan per **bulan tagihan**: SPP menurut bulan SPP-nya, tagihan sekali bayar menurut bulan jatuh temponya (keputusan pemilik projek, 2026-12-08).

### Status tagihan

| Status | Arti |
|---|---|
| Belum dibayar | Belum ada pembayaran yang Sah |
| Sebagian | Sudah dicicil, belum lunas. Jenis yang tidak boleh dicicil hanya dapat berstatus ini karena sebagian sisanya dibayar dari tabungan (bagian 7) |
| Lunas | Total pembayaran yang Sah sama dengan nominal tagihan |
| Dibatalkan | Tagihan salah dibuat. Wajib diisi alasannya. |

- Status Belum dibayar, Sebagian, dan Lunas dihitung sistem dari total pembayaran yang Sah, tidak diubah manual.
- Tagihan tidak pernah dihapus. Tagihan hanya dapat dibatalkan jika belum ada pembayaran yang Sah.

### Keringanan
Ada tiga macam keringanan (Kepala RA dan pemilik projek, 2026-12-10). Tidak ada beasiswa 100% dan potongan prorata. Semua keringanan bukan pemasukan, tidak masuk kas, dan dicatat di log beserta alasannya.

**Keringanan per murid** (misalnya anak pegawai, yatim, piatu, atau kurang mampu)
- Berupa persen 1 sampai 99 untuk salah satu sasaran: **Biaya Masuk** (uang pangkal, baju seragam, mutu pendidikan, dan SPP Juli dari paket biaya penerimaan) atau **SPP** bulanan. Biaya pendaftaran dan jenis tagihan lain tidak dipotong.
- Potongan = ⌊nominal penuh × persen / 100⌋ per tagihan. Untuk Biaya Masuk, total potongan dihitung dari jumlah keempat tagihan dan sisa pembulatannya masuk ke uang pangkal. Satu murid punya satu persen per sasaran, tidak ditumpuk.
- Keringanan SPP punya bulan mulai dan boleh punya bulan akhir. Keringanan Biaya Masuk diajukan setelah anak Diterima (murid Calon) dan menyasar tagihan biaya penerimaan pendaftaran Diterima terakhir.
- Diajukan Bendahara atau Operator dengan kategori dan alasan wajib, lalu berlaku setelah disetujui Kepala RA. Pengajuan oleh Kepala RA langsung berlaku. Penolakan wajib diberi catatan. Pengaju (Bendahara atau Operator) dapat menarik pengajuannya selama belum diputuskan, begitu juga Kepala RA. Satu sasaran hanya boleh punya satu pengajuan yang menunggu. Hanya untuk murid Calon atau Aktif.
- Saat disetujui, tagihan sasaran yang Belum dibayar atau Sebagian langsung disesuaikan. Tagihan Lunas, Dibatalkan, yang punya bukti transfer Menunggu verifikasi, dan yang sudah diberi keringanan satu tagihan atau tunggakan dilewati. Nominal tidak pernah dinaikkan dan tidak di bawah yang sudah dibayar (jika sama, tagihan menjadi Lunas). Jendela persetujuan menampilkan daftar tagihan yang diubah dan yang dilewati lebih dulu.
- SPP bulanan dan SPP susulan yang dibuat sesudahnya langsung memakai potongan. Tagihan satuan, penagihan massal, dan impor saldo awal tidak.
- Pengajuan baru untuk sasaran yang sudah punya keringanan berlaku adalah penggantian: saat disetujui, yang lama berakhir (untuk SPP, sampai bulan sebelum bulan mulai yang baru). Pencabutan diajukan dan disetujui dengan alur yang sama, alasannya wajib. Pencabutan SPP berlaku mulai bulan berikutnya. Tagihan yang sudah disesuaikan tidak dikembalikan.
- Keringanan tidak terhubung ke status pegawai. Bila pegawai berhenti, pihak berwenang memilih mencabut atau membiarkannya.
- Wali hanya melihat label "Keringanan N% · dari Rp…" pada tagihan. Kategori dan alasan hanya terlihat staf.

**Keringanan satu tagihan**
- Mengubah nominal satu tagihan Belum dibayar atau Sebagian. Nominal baru lebih kecil dari nominal lama, tidak di bawah yang sudah dibayar, dan paling kecil Rp1. Jika sama dengan yang sudah dibayar, tagihan menjadi Lunas. Pembebasan penuh memakai pembatalan tagihan.
- Ditolak selama tagihan masih punya bukti transfer Menunggu verifikasi. Alasan wajib, nilai lama dan baru dicatat di log.

**Keringanan tunggakan**
- Mengurangi total sisa semua tagihan Belum dibayar atau Sebagian seorang murid menjadi jumlah yang disepakati (paling kecil Rp1). Tagihan yang punya bukti transfer Menunggu verifikasi tidak diikutkan.
- Pengurangan dibagi otomatis mulai dari tagihan terbaru (jatuh tempo terbaru), paling banyak sebesar sisa tiap tagihan, dan pembagiannya boleh diubah asal jumlahnya tetap sama. Tagihan yang habis dan belum dibayar dibatalkan, tagihan yang sudah dicicil menjadi Lunas.
- Contoh: SPP Oktober, November, dan Desember masing-masing Rp300.000 (Desember sudah dibayar Rp100.000) dan baju seragam Rp1.200.000. Sisa Rp2.000.000 diringankan menjadi Rp1.000.000: SPP Desember Lunas, SPP November dan Oktober dibatalkan, dan baju seragam menjadi Rp1.000.000.

Keringanan satu tagihan dan keringanan tunggakan dapat dilakukan Bendahara, Operator, atau Kepala RA tanpa persetujuan tambahan.

### Pencatatan pembayaran
Ada empat cara mencatat pembayaran:

1. **Wali mengunggah bukti transfer.** Wali memilih tagihan, lalu mengisi jumlah, tanggal transfer, bank asal (dipilih dari daftar bank dan dompet digital, atau Lainnya untuk mengetik sendiri), rekening tujuan, dan foto bukti. Pilihan rekening tujuan diambil dari akun kas berjenis bank yang ditandai tampil ke wali (lihat bagian 7). Status pembayaran menjadi Menunggu verifikasi. Bendahara mencocokkannya dengan mutasi rekening, lalu menandainya Sah atau Ditolak.
2. **Bendahara mencatat langsung**, untuk pembayaran tunai di sekolah atau transfer yang sudah terlihat di mutasi rekening. Pembayaran ini langsung Sah.
3. **Bendahara membayar dari tabungan murid**, tanpa menunggu permintaan wali. Pembayaran ini langsung Sah. Aturannya ada di bagian 7.
4. **Bendahara mencatat pembayaran lama**, hanya untuk tagihan pendaftaran formulir kertas (lihat bagian 5). Isinya biaya pendaftaran dan cicilan uang pangkal yang sudah dibayar di luar sistem, dengan jumlah dan tanggal bayar dari buku lama. Tanggal bayar harus sebelum tanggal mulai (lihat bagian 7).
   - Langsung Sah.
   - Tidak dicatat di kas, karena uangnya sudah termasuk di saldo awal akun kas.
   - Tidak diberi nomor kuitansi, karena wali sudah menerima kuitansi kertas.
   - Tidak dikirimi email atau notifikasi.
   - Jika salah catat, pembayaran dibatalkan seperti biasa, tanpa koreksi di kas.

### Status pembayaran

| Status | Arti |
|---|---|
| Menunggu verifikasi | Bukti dari wali belum diperiksa |
| Sah | Uang sudah diterima sekolah. Hanya pembayaran Sah yang mengurangi tagihan. |
| Ditolak | Bukti tidak cocok dengan mutasi rekening. Wajib diisi alasannya. |
| Dibatalkan | Pembayaran Sah yang ternyata salah catat. Wajib diisi alasannya. |

### Pembagian ke tagihan
- Satu pembayaran boleh mencakup beberapa tagihan, termasuk tagihan beberapa anak dari wali yang sama.
- Sistem membagi jumlah bayar mulai dari tagihan yang paling lama. Bendahara boleh mengubah pembagian itu sebelum menandai pembayaran Sah.
- Jumlah bayar tidak boleh melebihi total sisa tagihan yang dipilih. Tidak ada saldo titipan.
- Untuk jenis yang tidak boleh dicicil, bagian yang masuk ke satu tagihan harus sama dengan sisa tagihan itu. Pengecualiannya bayar dari tabungan (bagian 7).
- Satu tagihan hanya boleh punya satu bukti yang Menunggu verifikasi. Selama bukti itu belum disahkan atau ditolak, tagihan itu juga tidak dapat dicatat langsung oleh Bendahara atau dibayar dari tabungan, agar tidak terbayar dua kali. Tagihan lain milik anak yang sama tetap dapat dibayar, termasuk dengan bukti baru. Contoh: bukti SPP masih menunggu, lalu tagihan rekreasi terbit. Wali tetap dapat mengunggah bukti untuk tagihan rekreasi.

### Koreksi dan pengembalian
- Pembayaran yang sudah Sah tidak dapat diubah atau dihapus. Jika salah, Bendahara membatalkannya dengan alasan, lalu mencatat ulang. Status tagihan dihitung ulang otomatis.
- Pengembalian uang, misalnya untuk Calon yang mundur (lihat bagian 5), dicatat sebagai transaksi pengembalian yang tertaut ke tagihan asalnya. Pengembalian mengurangi jumlah terbayar tagihan itu.
- Pembatalan dan pengembalian dicatat di log.

### Kuitansi
Setiap pembayaran Sah, kecuali pembayaran lama, mendapat nomor kuitansi dengan format `KW-<tahun>-<nomor urut lima digit>`, misalnya `KW-2027-00001`. Tahun diambil dari saat pembayaran menjadi Sah, dan nomor urut mulai dari 00001 lagi setiap 1 Januari. Kuitansi dapat dicetak atau diunduh sebagai PDF oleh Bendahara dan wali.

Kuitansi berupa kuitansi elektronik: tanpa tanda tangan dan stempel, dan tanpa kalimat "sah tanpa tanda tangan". Kepalanya memakai logo dari Pengaturan (Logo Sekolah). Tanggal bayar dan tanggal disahkan sama-sama tercantum. Ruang tanda tangan diganti kotak Pengesahan berisi nama Bendahara yang mengesahkan beserta tanggal dan jam pembayaran menjadi Sah (Task 14.10).

### Hubungan dengan kas sekolah
Pembayaran yang Sah otomatis tercatat sebagai uang masuk di kas sekolah, kecuali pembayaran lama. Pembatalan dan pengembalian otomatis dicatat sebagai koreksinya. Rinciannya ada di bagian 7.

### Yang dilihat wali
Wali dapat melihat semua tagihan anaknya beserta statusnya, total tunggakan, riwayat pembayaran (termasuk yang Menunggu verifikasi, serta yang Ditolak beserta alasannya), dan kuitansi. Saat mengunggah bukti, wali dapat mencentang tagihan semua anaknya sekaligus.

### Email ke wali
Email dikirim lewat antrean saat ada tagihan baru dan saat pembayaran Sah atau Ditolak. Email Sah dan Ditolak memuat rincian pembayaran dan sisa tunggakan. Pengingat tunggakan otomatis tidak dibuat. Kegagalan kirim email tidak membatalkan transaksi. Setiap email ini juga dibuat sebagai notifikasi di sistem (lihat bagian 12). Pembayaran sebelum tanggal mulai tidak dikirimi email dan notifikasi.

### Saldo awal saat sistem mulai dipakai
- Tagihan hanya dibuat oleh sistem sejak tanggal mulai (lihat bagian 7). Riwayat bayar sebelum itu tetap di buku.
- Tunggakan lama diimpor Bendahara dari Excel, satu baris per murid per tagihan. Contoh: SPP Oktober 2026 belum dibayar, atau Uang pangkal dengan sisa Rp300.000.
- Tagihan hasil impor ditandai sebagai **saldo awal** dan diperlakukan seperti tagihan biasa. Nominalnya sisa yang masih harus dibayar. Wali tidak dikabari lewat notifikasi atau email, karena tunggakan lama bukan tagihan baru.
- SPP dan jenis bulanan lain hanya diimpor untuk bulan sebelum tanggal mulai, karena SPP sejak tanggal mulai dibuat sistem. Jatuh temponya hari terakhir bulan itu. Jenis sekali wajib diisi jatuh temponya.
- Biaya pendaftaran dan biaya penerimaan anak yang mendaftar di luar sistem tidak diimpor sebagai tunggakan. Tagihannya dibuat lewat pendaftaran formulir kertas (lihat bagian 5) dengan nominal penuh, dan yang sudah dibayar dicatat sebagai pembayaran sebelum tanggal mulai. Dengan begitu, syarat menjadi Aktif dan potongan pengunduran diri tetap dihitung dari total biaya penerimaan.

### Tanpa payment gateway
Versi pertama tidak memakai payment gateway atau virtual account. Semua pembayaran non-tunai diverifikasi manual.

## 7. Kas sekolah dan tabungan

Izin bawaan untuk bagian ini ada di bagian 1.

Saat ini keuangan diurus Kepala RA sendiri, sehingga akun Kepala RA juga diberi peran Bendahara (lihat bagian 1).

### Tanggal mulai
- Saldo awal kas, tunggakan (lihat bagian 6), dan tabungan dihitung per satu tanggal mulai yang sama, yaitu tanggal 1 suatu bulan. Dengan begitu, laporan bulan pertama langsung utuh.
- Transaksi sebelum tanggal mulai tetap di buku lama dan tidak diketik ulang.
- Jika sistem baru dipakai setelah tanggal mulai, transaksi sejak tanggal mulai sampai hari sistem dipakai dicatat di buku dulu, lalu diketik susulan dengan tanggal aslinya. Pembayaran wali pada masa ini dicatat Bendahara langsung (lihat bagian 6), dan tagihan SPP bulan itu dibuat sistem seperti biasa.
- Tanggal mulai untuk RA Al Kautsar tercantum di `docs/prd.md`.

### Akun kas
- Kas dicatat per akun. Setiap akun berjenis **tunai** atau **bank**. Akun bank berisi nama bank (dipilih dari daftar bank, atau Lainnya untuk mengetik sendiri), nomor rekening, dan atas nama. Daftar akun dibuat Bendahara. Daftar bank dan dompet digital berasal dari tabel `bank`, disusun dari daftar OJK Juni 2026 (keputusan pemilik projek 2026-12-16); dompet digital hanya muncul sebagai bank asal, bukan rekening sekolah.
- Akun bank yang ditandai **tampil ke wali** menjadi pilihan rekening tujuan saat wali mengunggah bukti transfer (lihat bagian 6).
- Akun hanya dapat dinonaktifkan jika saldonya nol, bukan akun bawaan di pengaturan, dan tidak sedang menjadi rekening tujuan bukti transfer yang Menunggu verifikasi.
- Dana BOP masuk ke rekening sekolah, sehingga tidak ada akun BOP tersendiri.
- Kas kecil yang dipegang Kepala RA dibuat sebagai akun tunai sendiri, dan diisi dengan pindah dana dari akun lain.
- Setiap akun punya saldo awal per tanggal mulai. Saldo awal diisi dari uang yang benar-benar ada pada tanggal itu: hasil hitung kotak kas atau saldo rekening, termasuk uang tabungan yang tersimpan di dalamnya. Akun yang dibuat setelah tanggal mulai diisi saldo awal per tanggal pembuatannya. Akun kas pertama memilih Bulan Mulai Pembukuan (tanggal 1 bulan itu menjadi tanggal mulai untuk semua akun). Akun berikutnya memilih tanggal dari tanggal mulai sampai hari ini, terisi hari ini, dan server menolak tanggal di masa depan. Tanggal hanya diperiksa saat akun baru atau tanggalnya berubah, jadi mengganti nama akun paling awal tidak tersangkut aturan tanggal (Task 14.10).
- Saldo akun dihitung sistem dari saldo awal, ditambah uang masuk dan titipan tabungan masuk, dikurangi uang keluar dan titipan tabungan keluar (lihat Tabungan di akun kas). Saldo tidak diketik manual. Dengan begitu, saldo akun sama dengan isi kotak kas atau saldo bank.
- Saldo akun tidak boleh kurang dari nol, karena kotak kas dan rekening tidak pernah minus. Uang keluar, pindah dana, pengembalian, dan penarikan tabungan yang membuat saldo akun kurang dari nol ditolak. Begitu pula pembatalan uang masuk yang uangnya sudah terpakai. Yang diperiksa saldo akun setelah semua catatan, bukan saldo pada tanggal catatan, agar catatan susulan dapat diketik tanpa urutan. Jika uang masuknya belum diketik, Bendahara mengetiknya dulu.

### Kategori
- Setiap uang masuk dan uang keluar diberi kategori. Daftar kategori diatur Bendahara, misalnya BOP dan infak untuk uang masuk, serta honor guru, ATK, dan listrik untuk uang keluar.
- Uang masuk dari pembayaran wali otomatis diberi kategori sesuai jenis tagihannya.
- Sistem tidak menghitung saldo per sumber dana. Contoh: honor guru dibiayai dari uang SPP. Laporan menampilkan SPP masuk dan honor keluar per bulan, tetapi tidak ada "saldo SPP" tersendiri.
- BOP hanya menjadi kategori uang masuk. Tidak ada laporan penggunaan BOP terpisah.

### Pencatatan kas
- Bendahara mencatat tanggal, akun, kategori, dan nominal. Keterangan dan foto nota boleh ditambahkan, tetapi tidak wajib.
- Uang keluar tidak memerlukan persetujuan. Bendahara langsung mencatat, dan Kepala RA memantau lewat laporan.
- **Pindah dana** antar-akun, misalnya menyetor uang tunai ke bank, tidak dihitung sebagai uang masuk atau keluar. Pengurangan di akun asal dan penambahan di akun tujuan dicatat bersamaan. Uang tabungan di dalamnya tidak perlu dipisahkan.

### Pembayaran wali di kas
- Satu pembayaran Sah dicatat sebagai uang masuk, dipecah per jenis tagihan yang dibayarnya agar setiap bagian mendapat kategori yang tepat. Contoh: pembayaran SPP dan Biaya kegiatan sekaligus menjadi dua uang masuk. Uang masuk itu dapat ditelusuri ke pembayaran dan tagihan-tagihannya.
- Kategori uang masuk untuk setiap jenis tagihan dibuat otomatis bersama jenis tagihannya, dan tidak dapat dipilih untuk catatan manual.
- Pembayaran tunai masuk ke akun tunai bawaan di pengaturan. Transfer masuk ke rekening tujuan yang dipilih wali saat mengunggah bukti, atau yang dipilih Bendahara saat mencatat.
- Tanggal uang masuk selalu tanggal bayar, yaitu tanggal transfer atau tanggal uang tunai diterima, walaupun pembayaran baru menjadi Sah di bulan berikutnya. Dengan begitu, kas cocok dengan mutasi bank.
- Pembayaran dari tabungan dicatat di kas seperti dijelaskan di Tabungan di akun kas.
- Pembayaran lama (lihat bagian 6) tidak dicatat di kas, karena uangnya sudah termasuk di saldo awal akun kas.
- Pengembalian uang (lihat bagian 6) dicatat sebagai uang keluar dari akun yang dipilih Bendahara, dengan kategori keluar "Pengembalian Uang" yang dibuat otomatis oleh sistem. Kategori ini tidak dapat dipilih untuk catatan manual.

### Tabungan murid
- Tabungan adalah uang titipan, bukan pendapatan sekolah.
- Tabungan wajib untuk semua murid, tanpa nominal setoran minimal.
- Setiap murid punya satu rekening tabungan, dibuat otomatis oleh sistem. Saldo murid yang belum pernah menabung dibaca nol.
- Saldo dihitung dari setoran yang Diterima dikurangi penggunaan tabungan (lihat Penggunaan tabungan). Saldo tidak boleh kurang dari nol.
- Saldo awal per tanggal mulai diimpor dari Excel, satu baris per murid. Satu murid hanya punya satu saldo awal. Saldo awal yang salah ketik dibatalkan Bendahara dengan alasan (ditolak jika tabungannya sudah terpakai), lalu diimpor ulang.

### Tabungan di akun kas
- Uang tabungan disimpan bersama uang sekolah, di kas tunai atau di rekening sekolah. Karena itu, uang tabungan dicatat pada akun kas tempat uangnya berada, sebagai **titipan tabungan**. Titipan bukan uang masuk atau uang keluar, sehingga tidak menambah pemasukan atau pengeluaran sekolah.
- Setoran yang Diterima menjadi titipan masuk, dan penarikan tunai menjadi titipan keluar, pada akun yang dipilih Bendahara. Akun bawaannya diatur di pengaturan.
- Bayar tagihan dari tabungan tidak memindahkan uang. Pembayaran ini dicatat sebagai titipan keluar dan uang masuk dengan nominal yang sama, pada akun yang sama. Kategori uang masuknya mengikuti jenis tagihan.
- **Uang milik sekolah** = total saldo semua akun − total saldo tabungan semua murid. Angka ini ditampilkan di laporan kas semua akun.

### Setoran tabungan
Ada dua cara mencatat setoran.

1. **Lewat wali kelas.**
   1. Wali kelas mencatat setoran di halaman daftar murid kelasnya. Isinya tanggal dan nominal per anak. Satu catatan berisi setoran banyak anak sekaligus. Pada tahap ini saldo belum bertambah.
   2. Wali kelas menyerahkan uangnya ke Bendahara. Dalam praktiknya, uang diserahkan setiap Kamis. Sistem tidak membatasi harinya.
   3. Bendahara menghitung uangnya, lalu menekan Terima Setoran dan memilih akun tempat uangnya disimpan. Saldo baru bertambah setelah setoran diterima.
   4. Jika uang yang diterima berbeda dari catatan, Bendahara mengubah nominal anak yang bersangkutan dan wajib mengisi keterangan. Nominal yang dicatat wali kelas dan nominal yang diterima Bendahara sama-sama disimpan.
2. **Langsung oleh Bendahara**, misalnya jika wali menyetor ke kantor. Setoran ini langsung Diterima.

Aturan tambahan:
- Hanya wali kelas yang dapat mencatat setoran di kelas, selama penugasannya berlaku. Guru pendamping tidak mencatat setoran. Jika wali kelas berhalangan, Bendahara mencatat langsung.
- Wali kelas dapat mengubah atau membatalkan catatannya selama belum diterima.

| Status catatan setoran | Arti |
|---|---|
| Dicatat | Dicatat wali kelas, uang belum diterima Bendahara. Saldo belum bertambah. |
| Diterima | Uang sudah diterima Bendahara. Saldo bertambah. |
| Dibatalkan | Wajib diisi alasannya |

### Penggunaan tabungan
Tabungan hanya dapat keluar dengan dua cara: membayar tagihan, atau ditarik tunai oleh orang tua. Keduanya hanya dicatat Bendahara. Wali tidak dapat mengajukannya dari aplikasi.

- Penggunaan tidak boleh melebihi saldo. Pemeriksaan ini tetap berlaku meskipun dua penggunaan dicatat bersamaan.

**Bayar tagihan dari tabungan**
- Bendahara memilih tagihan, lalu membayarnya dari tabungan murid. Sekolah tidak menunggu permintaan wali.
- Dapat dilakukan untuk satu murid, atau sekaligus untuk satu tagihan banyak murid, misalnya biaya kegiatan satu kelas.
- Pembayarannya langsung Sah, mendapat kuitansi, dan wali menerima email seperti pembayaran biasa (lihat bagian 6).
- Tabungan boleh membayar sebagian sebesar saldo untuk semua jenis tagihan, termasuk yang tidak boleh dicicil. Tagihan dibayar dari yang paling lama, dan tagihan terakhir yang terjangkau dibayar sebagian sebesar sisa saldo. Setiap tagihan yang dipilih harus kebagian saldo. Sisanya dibayar wali seperti biasa: untuk jenis yang tidak boleh dicicil, bagian dari wali tetap harus sama dengan sisa tagihan (keputusan 185, Task 14.9).
- Tagihan yang masih punya bukti transfer Menunggu verifikasi tidak dapat dibayar dari tabungan, agar tidak terbayar dua kali.
- Pada pembayaran sekaligus, murid yang saldonya kurang dibayar sebagian sebesar saldonya. Murid yang saldonya nol atau tagihannya masih punya bukti Menunggu verifikasi dilewati, lalu ditampilkan ke Bendahara.
- Kegiatan sekolah yang dibiayai dari tabungan tetap ditagih sebagai Biaya kegiatan (lihat bagian 6), lalu dibayar dengan cara ini. Dengan begitu, uangnya tercatat sebagai uang masuk sekolah.

**Penarikan tunai**
- Isinya tanggal, akun, nominal, penerima, dan keterangan. Penerima dipilih dari orang tua atau wali yang tercatat di data murid. Jika murid belum punya data ayah, ibu, maupun akun wali, Bendahara mengetik nama penerima (keputusan pemilik projek, 2026-12-04).
- Penarikan tunai biasanya hanya saat pembagian akhir tahun (lihat di bawah).
- Penarikan untuk murid Aktif di luar bulan pembagian tetap boleh, tetapi sistem menampilkan peringatan dan alasannya wajib diisi.
- Murid yang pindah atau keluar dapat mengambil seluruh saldonya kapan saja.

### Pembagian akhir tahun
- Setiap tahun pada bulan pembagian, seluruh saldo tabungan setiap murid dibagikan ke orang tua sampai nol. Bulan pembagian diatur di pengaturan, bawaannya Mei.
- Sebelum dibagikan, saldo dipotong untuk membayar tunggakan anak itu. Sistem mengusulkan potongan mulai dari tunggakan paling lama, mengikuti aturan bayar tagihan dari tabungan. Bendahara boleh mengubah usulan itu, termasuk menambahkan tagihan yang belum jatuh tempo, misalnya SPP bulan berjalan.
- Halaman pembagian menampilkan setiap anak per kelas: saldo, potongan beserta tagihannya, dan uang yang diterima orang tua. Daftar ini dapat dicetak sebagai tanda terima PDF dengan kolom nama penerima dan tanda tangan orang tua. Tanda terima hanya ditandatangani Kepala RA (keputusan pemilik projek, 2026-12-04). Bentuknya ada di bagian 6 `docs/arsitektur.md`.
- Bendahara menandai anak yang uangnya sudah diserahkan, satu per satu atau beberapa sekaligus. Saat itu potongan dicatat sebagai pembayaran dari tabungan, dan sisanya sebagai penarikan tunai.
- Anak yang orang tuanya belum mengambil tetap muncul di daftar sampai saldonya nol.

### Murid yang tidak aktif lagi
Laporan tabungan menandai murid yang sudah lulus, pindah, atau keluar, tetapi saldo tabungannya belum nol. Akun wali baru dapat dinonaktifkan otomatis setelah saldo itu nol (lihat bagian 3).

### Koreksi
- Catatan kas, setoran yang sudah Diterima, dan penarikan tunai tidak dapat diubah atau dihapus.
- Jika salah, catatan dibatalkan dengan alasan, lalu dicatat ulang.
- Membatalkan pembayaran dari tabungan (lihat bagian 6) mengembalikan nominalnya ke saldo tabungan.
- Membatalkan setoran yang sudah Diterima ditolak jika saldo tabungan anak akan menjadi kurang dari nol, karena uangnya sudah terpakai. Penggunaannya harus dibatalkan lebih dulu.
- Pembatalan dicatat di log.

### Tanggal catatan
Tidak ada tutup buku, karena Kepala RA tidak membutuhkan laporan bulanan yang dikunci (keputusan pemilik projek 2026-12-20).
- Catatan kas dan tabungan baru boleh bertanggal dari tanggal mulai pembukuan (dan tidak sebelum tanggal saldo awal akunnya) sampai hari ini.
- Pembatalan selalu memakai tanggal catatan semula, sehingga catatan yang dibatalkan dan koreksinya saling menghapus di laporan periode itu. Akibatnya, laporan periode yang sudah lewat dapat berubah bila catatannya dibatalkan.
- Uang masuk dari pembayaran selalu memakai tanggal bayar.
- Pengamannya: Catatan Kas diurutkan menurut waktu dicatat, sehingga catatan bertanggal mundur tetap terlihat di atas, dan semua pencatatan serta pembatalan tercatat di log aktivitas.

### Yang dilihat wali
Wali dapat melihat saldo tabungan setiap anak, riwayat setoran yang sudah Diterima, dan riwayat penggunaan tabungan, termasuk tagihan yang dibayar dari tabungan. Tidak ada email untuk setiap setoran atau penarikan tunai. Pembayaran dari tabungan tetap dikirimi email seperti pembayaran biasa.

### Laporan
- Periode laporan kas dan tabungan: Bulan, Semester, Tahun Ajaran, atau Tahun (Januari sampai Desember). Semester dan tahun ajaran dibulatkan ke bulan penuh, dari awal bulan tanggal mulai sampai akhir bulan tanggal selesai. Bawaannya bulan ini.
- **Ringkasan:** halaman pertama menu Kas untuk pemegang `laporan_keuangan.lihat`. Isinya uang milik sekolah, tabungan murid, uang masuk, uang keluar, dan arus kas bersih (masuk dikurangi keluar) untuk periode yang dipilih, saldo tiap akun kas pada akhir periode (paling lambat hari ini), dan butir yang perlu ditindaklanjuti. Titipan tabungan dan pindah dana tidak dihitung sebagai uang masuk atau keluar.
- **Mutasi Akun:** seperti mutasi rekening bank, untuk satu akun kas dan satu rentang tanggal, dibuka oleh pemegang izin kas mana pun (sama dengan Catatan Kas). Isinya saldo awal, baris catatan menurut tanggal naik lalu waktu dicatat dengan saldo berjalan, dan saldo akhir; saldo awal ditambah masuk, dikurangi keluar, ditambah pindah dana bersih sama dengan saldo akhir. Titipan tabungan ikut dihitung sebagai uang masuk dan keluar akun itu karena mengubah saldonya, dan pindah dana dari akun lain tampil di kolom Masuk akun tujuan. Excel dan PDF-nya memuat semua baris rentang itu.
- **Kas:** laporan satu periode untuk setiap akun dan untuk semua akun. Isinya saldo awal, uang masuk dan keluar per kategori, titipan tabungan masuk dan keluar, serta saldo akhir. Laporan semua akun juga menampilkan total saldo tabungan dan uang milik sekolah.
- **Tabungan:** saldo per murid dan per kelas, rekap setoran dan penggunaan per periode, serta daftar pembagian akhir tahun.
- Excel laporan kas dan tabungan untuk periode lebih dari sebulan diberi kolom per bulan ditambah kolom Total.
- **Keringanan:** potongan per bulan dalam satu tahun, per kategori keringanan per murid dan untuk keringanan tagihan (satu tagihan dan tunggakan), beserta totalnya. SPP dihitung menurut bulannya, tagihan sekali bayar menurut bulan jatuh tempo, keringanan tagihan menurut tanggal dicatat. Tagihan Dibatalkan tidak dihitung.
- Semua laporan kecuali rekap keringanan dapat diunduh sebagai Excel dan PDF.

## 8. Absensi murid dan pengumuman

Izin bawaan untuk bagian ini ada di bagian 1.

### Hari sekolah dan hari libur
- Hari sekolah per minggu diatur di pengaturan sistem. Bawaannya Senin sampai Jumat.
- Admin dan Operator mengisi daftar hari libur. Isinya tanggal atau rentang tanggal, beserta keterangan, misalnya libur semester, libur Ramadan, atau libur Idulfitri. Hari libur berlaku untuk semua kelas.
- **Hari efektif** adalah hari sekolah di dalam tanggal semester (lihat bagian 4) yang bukan hari libur. Absensi hanya dapat diisi pada hari efektif.
- Jika tanggal yang sudah berisi absensi dijadikan hari libur, sistem meminta konfirmasi, lalu menghapus absensi pada tanggal itu.
- Jika hari libur dihapus atau dipersingkat, pengajuan izin dan sakit wali yang sudah Diterima diisikan lagi ke tanggal yang kembali menjadi hari efektif. Catatan absensi yang sudah ada pada tanggal itu tidak ditimpa.

### Pencatatan absensi
- Satu catatan untuk satu murid pada satu tanggal. Statusnya **Hadir**, **Sakit**, **Izin**, atau **Alpa**. Keterangan boleh diisi, misalnya "demam".
- Keterlambatan murid tidak dicatat dan tidak dicantumkan di rapor.
- Halaman absensi menampilkan semua murid di kelas itu, dengan pilihan status di setiap baris. Guru dapat memanggil dan menandai murid satu per satu.
- Untuk tanggal yang belum diisi, semua murid sudah terpilih Hadir saat halaman dibuka. Guru cukup mengubah murid yang tidak masuk. Absensi baru tersimpan setelah guru menekan Simpan.
- Daftar murid berisi murid Aktif yang ditempatkan di kelas itu pada tanggal tersebut (lihat bagian 4).
- Wali kelas dan guru pendamping mencatat absensi selama penugasannya berlaku. Admin dan Operator dapat mengoreksinya.
- Tanggal absensi tidak boleh di masa depan. Guru boleh mengisi atau mengoreksi tanggal lampau dalam masa penugasannya, misalnya saat memindahkan buku absen kertas seminggu sekali.
- Absensi dikunci saat tahun ajaran Selesai (lihat bagian 4). Absensi tidak dikunci setelah rapor terbit (lihat bagian 9).

### Absensi yang belum diisi
- Hari efektif yang absensinya belum disimpan ditandai **Belum diisi**. Hari itu tidak pernah dianggap Hadir.
- Wali kelas, Operator, dan Kepala RA dapat melihat daftar kelas dan tanggal yang absensinya belum diisi.

### Rekap absensi
- Rekap per kelas per bulan dan per murid per semester berisi jumlah Hadir, Sakit, Izin, Alpa, dan Belum diisi.
- Rapor mencantumkan jumlah Sakit, Izin, dan Alpa (rentang hitungnya di bagian 9).
- Rekap dapat diunduh sebagai Excel dan PDF.
- **Persen kehadiran** di grafik adalah Hadir dibagi (Hadir + Sakit + Izin + Alpa). Hari Belum diisi tidak dihitung (keputusan pemilik projek, 2026-12-08).

### Absensi yang dilihat wali
Wali dapat melihat kalender absensi anaknya per bulan (status tiap hari sekolah, hari yang belum diisi guru ditandai) dan rekap lima kotak (Hadir, Sakit, Izin, Alpa, Belum), serta keterangan tiap tanggal. Tidak ada email untuk setiap ketidakhadiran.

### Pengajuan izin dan sakit dari wali
Wali dapat mengajukan izin atau sakit untuk anaknya lewat aplikasi. Guru tetap boleh mencatat ketidakhadiran yang dikabarkan wali di luar aplikasi, misalnya lewat WhatsApp.

- Isi pengajuan: anak, jenis (Sakit atau Izin), rentang tanggal, dan keterangan. Foto lampiran, misalnya surat dokter, boleh dilampirkan tetapi tidak wajib.
- Tanggal awal paling lama 7 hari sebelum hari pengajuan. Tanggal akhir boleh kapan saja selama masih dalam semester berjalan.
- Satu anak tidak boleh punya dua pengajuan Diajukan atau Diterima yang tanggalnya bertumpuk.
- Pengajuan diproses oleh wali kelas dari kelas anak saat pengajuan dikirim, selama penugasannya berlaku. Operator dapat memproses pengajuan semua kelas, misalnya saat wali kelas berhalangan. Guru pendamping tidak memproses pengajuan.
- Pengajuan yang belum diproses ditampilkan di halaman absensi kelas. Pengajuan tetap dapat diproses meskipun tanggalnya sudah lewat.

| Status pengajuan | Arti |
|---|---|
| Diajukan | Menunggu diproses |
| Diterima | Absensi sudah diisi otomatis |
| Ditolak | Wajib diisi alasannya |
| Dibatalkan | Dibatalkan wali sebelum diproses |

**Saat diterima**
- Sistem mengisi status Sakit atau Izin untuk anak itu pada setiap hari efektif dalam rentang tanggalnya. Keterangan pengajuan ikut disalin. Hari yang bukan hari efektif dilewati.
- Status yang sudah ada pada tanggal itu ditimpa. Sebelum menerima, pemroses melihat status lama setiap tanggal.
- Jika absensi kelas pada tanggal itu belum disimpan, hari itu tetap Belum diisi untuk kelas tersebut sampai guru menyimpan absensi kelas. Saat guru membuka halaman absensi, anak itu sudah terpilih Sakit atau Izin dengan tanda "dari pengajuan wali".
- Pengajuan yang sudah Diterima tidak dibatalkan. Jika ternyata salah, guru atau Operator mengoreksi absensinya langsung.

**Yang dilihat wali**
Wali melihat status setiap pengajuannya, termasuk alasan penolakan. Tidak ada email saat pengajuan diproses, tetapi wali menerima notifikasi di sistem (lihat bagian 12).

### Pengumuman
Pengumuman adalah komunikasi satu arah dari sekolah ke wali. Wali tidak dapat membalas atau berkomentar. Berita untuk pengunjung umum terpisah dari pengumuman (lihat bagian 13).

**Penerima**

| Pilihan Penerima | Yang menerima |
|---|---|
| Semua wali | Wali dari murid Aktif dan Calon |
| Per tingkat | Wali dari murid Aktif di kelas pada tingkat yang dipilih |
| Per kelas | Wali dari murid Aktif di kelas yang dipilih. Boleh lebih dari satu kelas. |
| Pendaftar PPDB | Akun yang punya pendaftaran pada periode yang dipilih, kecuali yang berstatus Draf, Ditolak, atau Dibatalkan |

- Wali yang punya beberapa anak dalam sasaran yang sama hanya menerima pengumuman satu kali.
- Tidak ada pengumuman untuk satu anak, dan tidak ada pengumuman untuk guru dan staf.

**Pembuat**
- Operator dan Kepala RA dapat mengirim ke semua sasaran.
- Wali kelas dapat mengirim hanya ke kelasnya sendiri, selama penugasannya berlaku.
- Untuk sasaran per tingkat, per kelas, atau Pendaftar PPDB, minimal satu tingkat, kelas, atau periode wajib dipilih.
- Pengumuman tidak perlu disetujui Kepala RA sebelum terbit. Kepala RA dapat melihat semua pengumuman dan menariknya.
- Pembuat dapat mengubah dan menarik pengumumannya sendiri.

**Status**

| Status | Arti |
|---|---|
| Draf | Belum terbit, hanya terlihat oleh pembuat |
| Terbit | Tampil di beranda wali penerima |
| Ditarik | Tidak lagi tampil di beranda wali, tetapi tetap tersimpan |

**Penerbitan**
- Pengumuman terbit saat tombol Terbitkan ditekan. Tidak ada penjadwalan.
- Daftar penerima ditentukan dan disimpan saat pengumuman terbit. Wali yang bergabung sesudahnya tidak menerima pengumuman itu.
- Setiap wali penerima mendapat notifikasi di sistem (bagian 12). Pembuat dapat memilih untuk mengirim pengumuman juga lewat email. Notifikasi dan email dikirim lewat antrean, dan kegagalan kirim tidak membatalkan pengumuman.
- Lampiran boleh berupa gambar atau PDF, dengan jumlah dan ukuran terbatas (lihat bagian 5 `docs/arsitektur.md`).
- Pengumuman yang sudah terbit boleh diubah. Wali melihat tanda **Diperbarui**, dan email tidak dikirim ulang.
- Sistem mencatat saat wali membuka pengumuman, atau notifikasinya, yang menandai keduanya sudah dibaca. Pembuat dapat melihat jumlah penerima yang sudah membaca dan daftar yang belum, beserta anak yang membuat wali itu menjadi penerima (misalnya "Rina Marlina · wali Aisyah (A1)"), agar dapat ditindaklanjuti di luar sistem.

## 9. Rapor

Izin bawaan untuk bagian ini ada di bagian 1.

### Template
- Rapor mengikuti rapor yang dipakai sekolah pada tahun ajaran 2026/2027, di `referensi/Raport RA Alkautsar 26-27 (1).docx`, beserta lampirannya di `referensi/Lembar Kreatifitas Anak DPL.docx`. Template LCPA lama (`referensi/LAPORAN CAPAIAN PEMBELAJARAN ANAK.docx`) tidak dipakai lagi.
- Satu rapor untuk satu murid pada satu semester. Rapor dibagikan setiap semester, biasanya pada bulan Desember dan Juni.
- Template dan butir capaiannya sama untuk Kelompok A dan Kelompok B.
- Sekolah tidak punya ekstrakurikuler, sehingga rapor tidak punya bagian ekstrakurikuler.

| Bagian | Isi | Sumber |
|---|---|---|
| Kepala rapor | Logo, judul "Laporan Capaian Pembelajaran Anak", nama sekolah, tahun pelajaran. Lalu nama murid, tahun pelajaran, semester (Ganjil atau Genap), kelompok/kelas, dan fase. | Otomatis dari pengaturan, data murid, tahun ajaran, dan kelas. Fase diatur di pengaturan, bawaannya Fondasi. |
| A. Nilai Agama dan Budi Pekerti | Kalimat capaian umum, lalu butir capaian dengan tingkat ketercapaian | Butir dari data butir capaian, tingkat diisi guru |
| B. Jati Diri | Sama seperti bagian A | Sama seperti bagian A |
| C. Dasar-dasar Literasi, Matematika, Sains, Teknologi, Rekayasa, dan Seni | Sama seperti bagian A | Sama seperti bagian A |
| Deskripsi Kegiatan Kokurikuler | Uraian kegiatan kokurikuler semester itu, lalu capaian anak dalam kegiatan itu | Uraian kegiatan diisi per kelas, capaian anak diisi per murid |
| Deskripsi Penilaian Panca Cinta | Untuk setiap aspek: predikat capaian dan deskripsinya | Diisi guru |
| Refleksi Guru | Teks | Kalimat bawaan dari pengaturan, dapat diubah per murid |
| Refleksi Orang Tua | Garis kosong | Ditulis tangan di cetakan |
| Presensi dan DDTK | Jumlah Sakit, Izin, Tanpa Keterangan; tinggi badan, berat badan, dan lingkar kepala beserta keterangannya | Kehadiran dari absensi, pengukuran dari catatan pengukuran |
| Pengesahan | Tempat dan tanggal, orang tua/wali, wali kelas, dan "Mengetahui" Kepala RA, masing-masing dengan nama tanpa NUPTK | Otomatis, tanda tangan basah di cetakan |
| Lampiran: Dokumentasi Kegiatan 8 Dimensi Profil Lulusan | Untuk setiap dimensi: foto kegiatan dan capaian pembelajaran anak | Diisi guru |

### Butir capaian dan daftar isian
- Daftar berikut disimpan sebagai data, bukan ditulis di kode, dan diatur Admin, Operator, dan Kepala RA (izin `rapor.atur`) per tahun ajaran. Saat tahun ajaran berikutnya dibuat, daftar tahun sebelumnya disalin.
  - Bagian capaian (bawaannya A, B, dan C) beserta kalimat capaian umum dan butir capaiannya. Bagian dapat ditambah (D, E, dan seterusnya, paling banyak 26) dan dihapus selama belum punya butir. Kode bagian otomatis berurutan menurut urutannya, dan setiap bagian dicetak satu halaman di rapor.
  - Aspek Panca Cinta. Bawaannya Cinta Allah Swt. dan Rasul-Nya, Cinta Ilmu, Cinta Lingkungan, Cinta Diri dan Sesama Manusia, dan Cinta Tanah Air.
  - Dimensi profil lulusan untuk lampiran. Bawaannya Keimanan dan Ketaqwaan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, dan Komunikasi.
  - Predikat Panca Cinta. Bawaannya Sangat Baik, Baik, dan Cukup Baik.
- Tingkat ketercapaian butir capaian dipilih dari BB (Belum Berkembang), MB (Mulai Berkembang), BSH (Berkembang Sesuai Harapan), dan BSB (Berkembang Sangat Baik). Di rapor ditulis lengkap, misalnya "Berkembang Sangat Baik".
- Perubahan daftar tidak mengubah rapor yang sudah terbit.

### Penyusunan
- Wali kelas dan guru pendamping dapat mengisi draf rapor murid di kelasnya selama penugasannya berlaku. Hanya wali kelas yang dapat mengajukan rapor ke Kepala RA.
- Uraian kegiatan kokurikuler diisi sekali per kelas per semester dan tampil di rapor semua murid kelas itu. Uraian dapat disalin dari kelas lain.
- Predikat Panca Cinta dipilih dari daftar, lalu deskripsinya ditulis. Di rapor ditulis "Capaian Sangat Baik." diikuti deskripsinya.
- Refleksi Orang Tua dan tanda tangan orang tua tidak diisi dari aplikasi. Keduanya ditulis tangan di cetakan.
- Rapor tidak dapat diajukan selama masih ada isian yang kosong: tingkat ketercapaian setiap butir, capaian kokurikuler anak, predikat dan deskripsi setiap aspek Panca Cinta, refleksi guru, dan teks capaian setiap dimensi di lampiran. Foto lampiran tidak wajib.

### Foto lampiran
- Setiap dimensi di lampiran punya satu foto untuk setiap anak.
- Guru mengunggah foto ke galeri kegiatan kelas per semester, lalu memilih foto dari galeri untuk setiap anak dan dimensi. Satu foto, misalnya foto bersama satu kelas, boleh dipakai untuk banyak anak dan hanya disimpan sekali.
- Foto dikecilkan otomatis saat diunggah agar hemat ruang, tetapi tetap jelas dilihat walaupun tidak setajam aslinya. Ukuran dan mutu hasilnya ada di bagian 5 `docs/arsitektur.md`.
- Dimensi tanpa foto tetap dicetak dengan area foto kosong.
- Foto yang dipakai rapor yang sudah Terbit tidak dapat dihapus dari galeri.

### Pengukuran tumbuh kembang
- Guru mengukur tinggi badan, berat badan, dan lingkar kepala setiap anak setiap bulan. Pengukuran dicatat di halaman pengukuran kelas, terpisah dari rapor, dan riwayatnya disimpan.
- Wali kelas dan guru pendamping mencatat pengukuran kelasnya selama penugasannya berlaku. Isinya tanggal ukur, tinggi badan (cm), berat badan (kg), dan lingkar kepala (cm). Satu anak punya paling banyak satu catatan per bulan, dan catatan yang salah diubah langsung.
- Keterangan setiap ukuran, misalnya Normal, dihitung otomatis dari standar antropometri anak Kemenkes yang berbasis standar WHO. Hitungannya menurut jenis kelamin dan umur anak dalam bulan pada tanggal ukur. Guru boleh mengubah keterangan itu, dan hasil hitungan sistem tetap disimpan.
- Keterangan mengikuti baris di rapor: tinggi badan menurut umur, berat badan menurut umur, dan lingkar kepala.
- Tabel acuan untuk umur sampai 60 bulan adalah Standar Antropometri Anak dari Permenkes Nomor 2 Tahun 2020. Untuk umur di atas 60 bulan, Permenkes hanya memakai IMT menurut umur, yang tidak sesuai dengan baris rapor. Karena itu, tinggi badan dan berat badan memakai rujukan WHO 2007, yaitu rujukan yang menjadi dasar Permenkes untuk umur 5–18 tahun, dengan kategori yang sama seperti balita.
- Lingkar kepala tidak diatur di Permenkes. Sampai 60 bulan, keterangannya dihitung dari standar WHO 2006. Di atas 60 bulan, keterangannya diisi guru. Rinciannya ada di `docs/database.md`.
- Jika umur anak di luar jangkauan tabel, keterangan diisi guru.
- Rapor memakai pengukuran terakhir dalam semester itu sampai batas tanggal kehadiran. Formatnya seperti "105 cm/Normal".
- Rapor tidak dapat diajukan jika anak belum punya pengukuran dalam semester itu.
- Wali dapat melihat riwayat pengukuran anaknya.
- Pengukuran dikunci saat tahun ajaran Selesai (lihat bagian 4).

### Kehadiran di rapor
- Setiap semester punya **batas tanggal kehadiran**. Bawaannya tanggal akhir semester, dan dapat diubah, misalnya jika rapor dibagikan sebelum semester selesai.
- Jumlah Sakit, Izin, dan Alpa dihitung dari tanggal awal semester sampai batas tanggal kehadiran, mencakup semua kelas yang ditempati murid pada semester itu. Alpa ditulis "Tanpa Keterangan" di rapor.
- Rapor tidak dapat diajukan selama masih ada hari Belum diisi (lihat bagian 8) dalam rentang tersebut untuk murid itu.

### Status rapor

| Status | Arti |
|---|---|
| Draf | Sedang disusun guru |
| Diajukan | Menunggu persetujuan Kepala RA. Tidak dapat diubah guru. |
| Dikembalikan | Dikembalikan Kepala RA dengan catatan. Dapat diubah dan diajukan ulang. |
| Terbit | Disetujui Kepala RA. Isinya tidak dapat diubah. |

### Persetujuan dan penerbitan
- Kepala RA dapat menyetujui banyak rapor dalam satu kelas sekaligus, dan dapat mengembalikan rapor tertentu dengan catatan wajib.
- Wali kelas boleh mengajukan kapan saja setelah rapor lengkap. Kepala RA baru dapat menyetujui mulai batas tanggal kehadiran, dan saat itu kelengkapan, termasuk absensi dan pengukuran, diperiksa ulang. Rapor yang menjadi tidak lengkap sejak diajukan harus dikembalikan dulu (keputusan pemilik projek, 2026-12-07).
- Rapor baru dapat disetujui jika tanggal pembagian rapor semester itu dan penanda tangan Kepala RA sudah diatur (keputusan pemilik projek, 2026-12-07).
- Rapor yang disetujui langsung Terbit. Saat terbit, sistem menyimpan salinan seluruh isi rapor, termasuk kepala rapor, butir capaian, deskripsi, kehadiran, pengukuran, lampiran beserta fotonya, serta nama penanda tangan. Perubahan data sumber sesudahnya tidak mengubah rapor yang sudah terbit.
- Absensi tidak dikunci setelah rapor terbit. Koreksi absensi sesudahnya tidak mengubah angka di rapor yang sudah terbit.

### Revisi
- Kepala RA dapat membuka kembali rapor yang sudah Terbit dengan alasan wajib. Hasilnya versi baru berstatus Draf yang melewati alur yang sama.
- Versi lama tetap disimpan. Selama revisi berjalan, wali tetap melihat versi Terbit sebelumnya. Setelah versi baru terbit, wali melihat versi terbaru.
- Pembukaan kembali dicatat di log.
- Rapor di tahun ajaran yang Selesai tidak dapat direvisi (lihat bagian 4).

### Yang dilihat wali
- Setiap semester punya **tanggal pembagian rapor**. Wali dapat melihat dan mengunduh PDF rapor anaknya mulai tanggal itu, dan hanya versi yang Terbit. Tanggal ini tidak boleh sebelum semester mulai dan paling lambat 60 hari setelah semester selesai (keputusan pemilik projek, 2026-12-16).
- Rapor tidak ditahan meskipun anak masih punya tunggakan.
- Pada tanggal pembagian rapor, sistem otomatis mengirim email lewat antrean ke wali dari murid yang rapornya sudah Terbit. Rapor yang terbit setelah tanggal itu, termasuk hasil revisi, langsung dikirimi email saat terbit. Kegagalan kirim email tidak membatalkan penerbitan. Setiap email ini juga dibuat sebagai notifikasi di sistem (lihat bagian 12).

### Cetak
- Rapor dapat diunduh sebagai PDF per murid atau satu kelas sekaligus untuk dicetak. Lampiran ikut dalam PDF yang sama, setelah halaman pengesahan.
- Tempat di pengesahan diambil dari pengaturan, misalnya Karawang. Tanggalnya adalah tanggal pembagian rapor.
- PDF memuat nama wali kelas dan Kepala RA tanpa NUPTK dan tanpa gambar tanda tangan. Akun Kepala RA diambil dari pengaturan penanda tangan (lihat bagian 11). Tanda tangan dan stempel dibubuhkan langsung di cetakan (keputusan Kepala RA, 2026-12-07).
- PDF mengikuti urutan bagian, tabel, dan area foto pada template, tetapi tidak harus sama persis. Tampilannya ada di bagian 6 `docs/arsitektur.md`.

### Murid pindah kelas, pindah sekolah, atau keluar
- Murid yang pindah kelas di tengah semester mendapat rapor dari wali kelas tempat ia berada pada batas tanggal kehadiran.
- Murid yang pindah sekolah atau keluar sebelum batas tanggal kehadiran tidak dibuatkan rapor semester itu.

### Rapor hafalan
Dokumen terpisah dari rapor utama, per murid per semester, tetap di menu Rapor (keputusan Kepala RA, 2026-12-07). Contohnya ada di `referensi/rapor/`.
- Isinya bagian A sampai D berupa butir dengan penilaian BB/MB/BSH/BSB (butir dinamis seperti rapor utama), lalu bagian E Qiraati.
- Bagian E hanya satu baris teks berformat jilid dan halaman, misalnya `Jilid 2. Hal 8.`, tanpa penilaian.
- Di bawahnya ada satu kotak catatan guru per murid tentang hafalan dan Qiraati, yang wajib diisi (keputusan pemilik projek, 2026-12-08).
- Rapor hafalan tidak dapat diajukan sebelum semua butir dinilai, baris Qiraati terisi, dan catatan terisi.
- Butir hafalan berbeda untuk Kelompok A dan Kelompok B. Yang menyusunnya setiap tahun ajaran adalah Kepala RA dan Operator.
- Tidak ada kelompok mengaji tersendiri: kelompok mengaji sama dengan kelas. Setiap kelas punya satu Guru Qiraati, yaitu wali kelas atau salah satu guru pendamping kelas itu, dan ia tidak mengajar di kelas lain pada tahun ajaran itu (keputusan pemilik projek, 2026-12-20). Ia mengisi rapor hafalan murid kelasnya, mengajukannya ke Kepala RA, dan menandatanganinya (tanda tangan basah di cetakan, PDF hanya memuat nama). Wali kelas yang sekaligus Guru Qiraati mengisi, mengajukan, dan menandatangani rapor utama dan rapor hafalan.
- Murid pindah kelas mengikuti kelas pada batas tanggal kehadiran, sama seperti rapor utama.
- Disetujui Kepala RA sebelum dilihat wali, dengan status, syarat terbit, revisi, dan penguncian yang sama seperti rapor utama. Tanggal pembagiannya sama. Jika baru salah satu dari rapor utama atau rapor hafalan yang Terbit, wali melihat yang sudah Terbit (keputusan pemilik projek, 2026-12-08).
- Kop memuat logo RA di kiri dan logo Qiroati di kanan. Logo Qiroati diunggah lewat sistem.

### Buku induk
Lembar profil dan rapor per anak, dicetak untuk semua murid RA pada satu tahun ajaran dan diurutkan menurut NIS (keputusan Kepala RA, 2026-12-07). Contohnya ada di `referensi/ppdb/`.
- Dapat dibuat kapan saja dengan isian seadanya. Isian lengkapnya baru ada setelah akhir tahun ajaran.
- "NO. URUT" di pojok lembar adalah nomor urut anak di dalam buku induk itu. Kode kecamatan, kabupaten/kota, dan provinsi diambil dari alamat sekolah.
- No. Ijazah diketik manual (Operator). "Tamat belajar" diisi tanggal ijazah, yang sama dengan tanggal kelulusan.
- Status yatim atau piatu dihitung otomatis dari status ayah dan ibu `meninggal` di data murid, tidak diisi terpisah.
- Jumlah saudara, bahasa sehari-hari, dan imunisasi sudah ada di formulir PPDB. Yang ditambahkan ke formulir Data Tambahan wali: saudara tiri dan angkat, ciri khusus, dan golongan darah. Saudara kandung di buku induk memakai jumlah saudara dari formulir PPDB.
- Golongan darah juga dapat diisi Operator (data murid) atau wali kelas (halaman pemeriksaan kesehatan). Asal RA/TK dan sekolah lanjutan diisi Operator. Wali kelas tidak diberi hak ubah data murid selain itu.
- **Pemeriksaan kesehatan** diisi wali kelas kelasnya sekali per anak per semester: mata, telinga, mulut, gigi, hidung, kulit, dan anggota badan, masing-masing Baik, Cukup, atau Kurang, serta catatan khusus. Baris berat dan tinggi badan di buku induk mencetak angka pengukuran terakhir semester itu.
- Buku induk dibuat dan diunduh Operator dan Kepala RA. Hasilnya satu berkas utuh untuk semua murid, dengan pilihan cetak satu sisi atau bolak-balik.
- Murid yang pindah atau keluar di tengah tahun ajaran ikut dicetak. Hanya rapor dan rapor hafalan yang sudah Terbit yang dimasukkan. Gambar latar hias rapor tidak dicetak di buku induk (keputusan pemilik projek, 2026-12-08).

### Biodata
Lembar satu orang untuk berkas sekolah, dibuat langsung saat diunduh tanpa antrean (keputusan pemilik projek, 2026-12-20). Bukan buku induk dan tanpa versi Word.
- **Murid**: tombol Unduh Biodata di profil murid. Isinya dua halaman profil buku induk (keterangan murid, orang tua atau wali, mutasi, kesehatan) tanpa nomor urut dan tanpa lembar rapor. Tahun ajaran di lembar adalah tahun kelas terakhir murid, atau tahun Aktif bila belum pernah ditempatkan.
- **Pegawai**: tombol Unduh Biodata di profil pegawai, berisi identitas, kepegawaian, alamat dan kontak, serta foto.
- Yang boleh mengunduh: pemegang izin data lengkap (`ekspor.data_lengkap`) yang boleh melihat orangnya, sehingga Guru hanya untuk murid kelasnya dan Bendahara tidak untuk pegawai. Pegawai selalu boleh mengunduh biodatanya sendiri. Setiap unduhan dicatat di log sebagai Ekspor data.

### Dokumen dan foto murid
- Profil murid punya tab Dokumen berisi Kartu Keluarga dan akta kelahiran. Yang melihat mengikuti izin PPDB (Admin, Operator, Kepala RA, dan Bendahara). Guru tidak melihatnya.
- Berkas dari formulir PPDB tampil otomatis. Operator dapat mengunggah atau menggantinya. Unggahan itu menggantikan tampilan di profil, sedangkan berkas pada riwayat pendaftarannya tidak diubah.
- Wali dapat mengunggahnya dari halaman Data Tambahan, hanya selama dokumen itu belum ada. Sifatnya opsional, tanpa pengingat dan tanpa pemeriksaan Operator. Sesudah ada, hanya Operator yang dapat menggantinya.
- Foto murid hanya satu: foto PPDB menjadi foto profil, dan sekolah dapat menggantinya dengan foto resmi. Buku induk memuat satu tempat foto berisi foto profil.

## 10. Absensi pegawai

Izin bawaan untuk bagian ini ada di bagian 1.

### Pegawai yang absen
- Absensi berlaku untuk akun guru dan staf yang ditandai **wajib absen** di halaman pegawainya. Semua guru dan Kepala RA wajib absen.
- Pegawai tanpa akun, misalnya penjaga atau tenaga honor, tidak diabsen di sistem karena absen lewat login (keputusan pemilik projek, 2026-12-10).
- Guru dan Kepala RA ditandai otomatis. Staf lain ditandai di halaman Pegawai. Hari kerja seorang pegawai dihitung sejak tanggal ia ditandai, sehingga hari sebelumnya tidak pernah berstatus Tanpa keterangan (keputusan pemilik projek, 2026-12-08).
- Pegawai dicatat terpisah dari akun (keputusan pemilik projek, 2026-12-10). Nama pegawai disimpan di data pegawai, dan akun yang terhubung mengikutinya: mengubah nama pegawai mengubah nama akunnya, dan mengubah nama akun di Manajemen Akun mengubah nama pegawainya. Pegawai tanpa akun hanya dicatat: tampil di daftar pegawai, papan data sekolah, Excel Daftar GTK (di lembar sesuai Fungsinya), dan dapat dipilih di surat. Pegawai dapat dihubungkan ke akun belakangan, dan satu akun hanya satu pegawai. Akun yang hanya berperan Wali boleh dihubungkan ke pegawai (pegawai yang juga wali murid memakai satu akun, Task 11.13). Pegawai yang terhubung ke akun tanpa peran staf tidak ikut absensi: tanda wajib absen tidak berlaku dan tidak ditampilkan untuknya, dan akunnya tetap tidak dapat membuka panel staf.
- Jabatan dan NUPTK guru dan staf disimpan di data pegawai, bukan di akun. Keduanya dipakai di surat (bagian 11). NIP tidak disimpan. Rapor hanya memakai nama (bagian 9).
- Data pegawai juga menyimpan data lain: nomor HP (disimpan di data pegawai, juga untuk pegawai berakun), gelar, NIK, NUPTK, jenis kelamin, tempat dan tanggal lahir, pendidikan terakhir dan jurusan, status kepegawaian (GTY/PTY, GTT/PTT, atau Lainnya), Fungsi (Guru atau Tenaga Kependidikan), tanggal mulai mengajar, status sertifikasi pendidik, dan alamat. Wajib diisi: nama, jenis kelamin, NIK, tempat dan tanggal lahir, nomor HP, alamat, jabatan, status kepegawaian, pendidikan terakhir, dan Fungsi. Gelar, NUPTK, jurusan, tanggal mulai mengajar, dan sertifikasi tidak wajib. NUPTK harus tepat 16 angka jika diisi. Dipakai untuk Excel Daftar GTK (membantu mengisi EMIS GTK) dan tabel pendidik di Excel papan data sekolah (bagian 4). Pemegang izin `pegawai.kelola` (bawaan Operator dan Admin) dapat menambah pegawai, melihat rinciannya, dan mengubahnya dari halaman Pegawai, atau lewat aksi Lengkapi Profil di Manajemen Akun. Admin tetap membuat akun login di Manajemen Akun (atau lewat aksi Buat Akun di baris pegawai), lalu menghubungkannya ke pegawai. Pegawai hanya melihat data kepegawaiannya sendiri di halaman Profil, termasuk NIK dan NUPTK-nya (pemilik data berhak melihatnya; keputusan pemilik projek 2026-12-21, menggantikan usulan awal 4A.5 yang menyembunyikannya). NIK dan NUPTK tidak tampil di halaman lain.
- **Foto pegawai** tidak wajib dan privat: dipasang Operator atau Admin di halaman pegawai, atau oleh pegawai sendiri di halaman Profil panel staf. Tampil di daftar, rincian, dan profil pegawai, tidak di landing page. Hanya pemegang izin `pegawai.kelola` dan pegawai itu sendiri yang dapat membukanya.
- **Fungsi** menentukan lembar pegawai di Excel Daftar GTK. Akun berperan Guru atau Kepala RA otomatis Guru dan terkunci, apa pun peran lainnya. Fungsinya dibaca dari peran akun, sehingga ikut berubah saat peran itu dicabut atau ditambahkan. Akun tanpa peran itu bawaannya Tenaga Kependidikan dan boleh dipilih. Pegawai tanpa akun wajib dipilih. Tugas rangkapan (bendahara, sekretaris, dan sejenisnya) ditulis di Jabatan, yang tampil di kolom Tugas Excel. Guru yang mengajar sebaiknya selalu diberi peran Guru, karena peran itu juga yang membuatnya wajib absen dan dapat mengisi rapor.

### Hari dan jam kerja
- Hari kerja pegawai mengikuti hari sekolah dan daftar hari libur (lihat bagian 8).
- Setiap hari libur punya pilihan **pegawai tetap masuk**. Pegawai biasanya tetap masuk saat libur semester untuk menyiapkan semester berikutnya. Pada hari itu pegawai tetap wajib absen.
- Jam masuk dan jam pulang resmi diatur per hari di pengaturan. Bawaannya 07.00–12.00 untuk semua hari kerja, termasuk Jumat.

### Absen dari ponsel
- Pegawai menekan **Masuk** dan **Pulang** dari ponsel, masing-masing sekali per hari kerja. Pulang hanya dapat ditekan setelah Masuk.
- Jam diambil dari server, bukan dari ponsel.
- Admin mengisi daftar titik lokasi, misalnya satu titik per gedung. Setiap titik berisi nama, koordinat, dan radius. Radius bawaan 20 meter dan dapat diubah per titik.
- Lokasi dibaca saat tombol ditekan, bukan lokasi lama yang tersimpan di ponsel.
- Jika ponsel melaporkan lokasi yang kurang akurat, absen tidak diproses dan pegawai diminta mencoba lagi, misalnya di luar ruangan. Batas akurasinya ada di bagian 7 `docs/arsitektur.md`.
- Absen diterima jika pegawai berada dalam radius salah satu titik. Absen di luar area ditolak dan tidak disimpan.
- Yang disimpan hanya jam, nama titik, jarak ke titik itu, dan akurasi lokasi. Koordinat pegawai tidak disimpan.
- Pengecekan lokasi hanya menghalangi kecurangan ringan. Lokasi ponsel dapat dipalsukan dan akun dapat dipakai orang lain. Metode ini dipilih karena rekap absensi tidak memengaruhi honor (lihat Rekap). Jika kelak perlu pencegahan yang lebih kuat, foto selfie saat absen dapat ditambahkan.

### Absen dengan kartu NFC
Keputusan pemilik projek 2026-12-16. Pegawai absen dengan menempelkan kartu atau stiker NFC ke satu HP milik sekolah yang diletakkan di tempat tetap. Alat khusus (ESP32) menyusul kelak dan memakai aturan yang sama.

- **Kartu.** Tiap pegawai wajib absen yang punya akun diberi satu kartu atau stiker (disarankan NTAG213). Nomor serinya didaftarkan Admin, Operator, atau Kepala RA (pemegang izin pegawai). Satu nomor hanya untuk satu pegawai, dan kartu yang hilang diganti dengan mendaftarkan nomor baru, yang langsung membuat kartu lama tidak berlaku. Nomor tidak ditampilkan utuh: hanya empat karakter terakhir yang terlihat di layar dan log.
- **Mendaftarkan kartu.** Cara utama: petugas memilih pegawai di laptop lalu menekan Daftarkan Kartu dan memilih HP absensi; HP itu masuk mode pendaftaran selama 90 detik, dan kartu pertama yang ditempel di HP itu menjadi kartu pegawai tersebut, bukan absen. Selama mode itu, pegawai lain yang menempel kartu di HP itu tidak tercatat absen. Cadangan: mengetik nomor, atau tombol Pindai di HP Chrome milik petugas.
- **Akun perangkat.** HP absensi masuk dengan akun khusus berperan buatan Admin, misalnya "Perangkat Absensi", yang hanya memegang izin memakai layar absen kartu, dan didaftarkan Admin di halaman Perangkat Absensi. Layar hanya terbuka untuk akun yang terdaftar sebagai perangkat aktif; Admin dan pegawai tidak dapat mengabsenkan siapa pun lewat jalur ini. Akun ini bukan milik pegawai dan terikat ke satu titik lokasi. Masuknya dibuat tahan lama agar HP jarang keluar sendiri. Pengikatan ke satu HP tertentu tidak dipakai.
- **Tanpa cek lokasi.** Titik lokasi sudah pasti dari akun perangkat, sehingga GPS tidak dipakai. Yang dicatat tetap jam server dan nama titik.
- **Masuk atau Pulang ditentukan sistem.** Tap pertama pada hari kerja = Masuk. Tap kedua = Pulang. Penentuannya dari data absensi hari itu di server, bukan dari sesi HP, jadi tetap benar walau HP dimatikan atau akunnya keluar di antara dua tap.
- **Penolakan.** Layar menolak dengan pesan jelas dan nada berbeda, dan tidak ada data berubah, untuk: tap kedua dalam 30 menit setelah Masuk ("Sudah absen Masuk pukul …"), tap sesudah Pulang ("Sudah absen Pulang"), kartu tidak dikenal, pegawai yang tidak wajib absen atau tidak aktif, pegawai yang hari itu tercatat tidak hadir dengan keterangan, dan hari yang bukan hari kerja. Jeda 30 menit dapat diubah di Pengaturan.
- **Layar profil.** Setelah tap berhasil, layar menampilkan foto, nama beserta gelar, jabatan, tulisan besar Masuk atau Pulang dengan jam server, serta keterangan Tepat waktu atau Terlambat sekian menit (Masuk), atau Pulang cepat dan lama bekerja hari itu (Pulang). Profil hilang sendiri setelah sekitar 5 detik, dapat diubah di Pengaturan, dan layar kembali ke keadaan siap. Tap berikutnya langsung menggantikannya. Data pribadi lain tidak ditampilkan, karena layar dilihat orang di sekitar. Keadaan siap menampilkan jam server, tanggal, nama titik, dan ringkasan "x dari y pegawai sudah Masuk".
- **Layar tetap menyala.** Selama layar absen kartu terbuka, layar HP dijaga tidak mati.
- **Suara.** Layar membunyikan bip lalu mengucapkan kalimat singkat berbahasa Indonesia dengan suara perempuan bila HP menyediakannya (tanpa getar), misalnya "Selamat pagi, Bu Siti. Absen masuk berhasil." Suara dapat dimatikan di HP itu.
- **Jalur ponsel pribadi disembunyikan.** Pengaturan "Absen dari ponsel pribadi" (bawaan mati) menyembunyikan tombol Masuk dan Pulang dari ponsel pegawai (halaman Absen Saya tetap ada untuk rekap dan pengajuan ketidakhadiran), dan server menolak absen dari ponsel selama pengaturan mati. Kodenya dan daftar titik lokasi tidak dihapus, sehingga jalur itu dapat dinyalakan lagi bila absensi kartu tidak berjalan sesuai rencana.
- **Tanpa antrean offline.** Bila internet putus saat tap, layar menolak dengan pesan gagal dan pegawai mengulang, atau Operator memakai Koreksi. Antrean offline hanya ditambahkan bila internet sekolah ternyata sering putus.
- **Penolakan tidak dicatat di log aktivitas** (tidak ada data yang berubah); pengamannya batas laju per perangkat.
- **Batas pengamanan.** Seperti pengecekan lokasi, kartu hanya menghalangi kecurangan ringan: kartu dapat dititipkan. Tampilnya foto dan nama saat tap membuat penitipan mudah terlihat. Rekap absensi tidak memengaruhi honor (lihat Rekap).
- Absensi dari kartu tercatat di baris `absensi_pegawai` yang sama dengan jalur ponsel, dengan penanda metode. Rekap, Terlambat, dan Pulang cepat dihitung sama.

### Status harian

| Status | Arti |
|---|---|
| Hadir | Sudah absen Masuk |
| Tidak hadir dengan keterangan | Ketidakhadiran yang dicatat beserta jenisnya, misalnya sakit atau izin |
| Tanpa keterangan | Hari kerja yang sudah berakhir tanpa absen Masuk dan tanpa keterangan |

Tanda pada status Hadir:
- **Terlambat**: Masuk lewat dari jam masuk resmi ditambah toleransi.
- **Pulang cepat**: Pulang lebih awal dari jam pulang resmi dikurangi toleransi.
- Toleransi diatur di Jam Kerja (bawaan 15 menit) dan berlaku untuk keduanya. Nilainya disalin ke setiap catatan saat dibuat, seperti jam resmi, sehingga mengubah toleransi tidak mengubah rekap yang lalu. Perbandingannya per menit: dengan jam kerja 07.00–12.00, masuk 07.15 masih tepat waktu dan 07.16 Terlambat, pulang 11.45 tidak pulang cepat dan 11.44 Pulang cepat. Menitnya dihitung dari jam resmi, bukan dari batas toleransi: masuk 07.20 tampil "Terlambat 20 menit" di layar kartu dan laporan (keputusan 102, Task 14.16).
- **Tidak absen pulang**: hari kerja berakhir tanpa absen Pulang.

Tanda ini hanya muncul di laporan.

### Jenis ketidakhadiran
- Jenis ketidakhadiran disimpan sebagai data dan diatur Admin. Bawaannya Sakit, Izin, Cuti melahirkan, dan Cuti kematian. Jenis lain, misalnya Dinas luar, dapat ditambahkan.
- Kolom rekap dan pilihan jenis mengikuti urutan dibuat: jenis bawaan lebih dulu, jenis baru di belakang. Tidak ada isian urutan (keputusan pemilik projek, 2026-12-20).
- Tidak ada jatah cuti tahunan. Lama cuti diputuskan Kepala RA, dan sistem tidak membatasinya. Cuti melahirkan biasanya sekitar 40 hari.
- Bukti tidak diperlukan, kecuali Sakit lebih dari 3 hari kerja dalam satu pengajuan, yang wajib dilampiri surat dokter. Batas hari ini diatur Admin per jenis ketidakhadiran, sehingga jenis lain juga dapat diberi kewajiban bukti.

### Pengajuan ketidakhadiran
Pegawai mengajukan ketidakhadirannya sendiri lewat aplikasi, lalu Kepala RA memprosesnya.

- Isi pengajuan: jenis, rentang tanggal, dan keterangan. Lampiran boleh diunggah, dan wajib untuk Sakit lebih dari 3 hari kerja.
- Tanggal awal paling lama 7 hari sebelum hari pengajuan. Tanggal akhir boleh kapan saja, misalnya untuk cuti melahirkan yang sudah direncanakan.
- Satu pegawai tidak boleh punya dua pengajuan Diajukan atau Diterima yang tanggalnya bertumpuk.
- Surat dokter boleh diunggah menyusul selama pengajuan masih Diajukan. Pengajuan Sakit lebih dari 3 hari kerja baru dapat diterima setelah surat dokternya ada.
- Pengajuan dari akun yang memegang izin memproses pengajuan, yaitu Kepala RA, langsung Diterima tanpa persetujuan. Pengajuan itu tetap dicatat di log dan muncul di rekap.

| Status pengajuan | Arti |
|---|---|
| Diajukan | Menunggu diproses Kepala RA |
| Diterima | Ketidakhadiran sudah dicatat otomatis |
| Ditolak | Wajib diisi alasannya |
| Dibatalkan | Dibatalkan pegawai sebelum diproses |

- Saat diterima, sistem mencatat ketidakhadiran dengan jenis itu pada setiap hari kerja dalam rentang tanggalnya. Absen Masuk atau Pulang yang sudah ada pada tanggal itu ditimpa. Sebelum menerima, Kepala RA melihat status lama setiap tanggal.
- Pengajuan yang sudah Diterima tidak dibatalkan. Jika ternyata salah, Admin atau Operator mengoreksi absensinya (lihat Koreksi).
- Ketidakhadiran yang lebih lama dari batas 7 hari ke belakang, atau milik pegawai yang tidak dapat mengajukan sendiri, dicatat Admin atau Operator.
- Tidak ada email saat pengajuan diproses. Pegawai menerima notifikasi di sistem (lihat bagian 12) dan melihat statusnya di aplikasi.

### Koreksi
- Lupa absen, lokasi gagal terbaca, atau absen yang ditolak padahal pegawai berada di sekolah dikoreksi oleh Admin atau Operator. Alasan wajib diisi.
- Keadaan Hadir dipilih lewat dua pilihan tanpa mengetik jam (keputusan 154, Task 14.16): **Datang** (Tepat waktu, bawaan, atau Terlambat) dan **Pulang** (Sesuai jam pulang, bawaan, Pulang cepat, atau Tidak absen pulang). Tepat waktu dan Sesuai jam pulang menyimpan jam resmi hari itu dengan metode koreksi. Jam hanya diketik untuk Terlambat dan Pulang cepat, dan jam itu harus memang lewat dari toleransi.
- Jika pegawai sudah absen Masuk lewat kartu atau ponsel, jam masuk aslinya dipertahankan dan Operator cukup memilih bagian Pulang. Jika jam pulang resmi hari ini belum lewat, Sesuai jam pulang tidak dapat dipilih. Jam di masa depan tetap ditolak.
- **Tandai Hadir** (massal): untuk kejadian yang menggagalkan absen banyak pegawai sekaligus, misalnya mati listrik, internet putus, atau HP absensi mati. Operator mencentang beberapa pegawai pada satu tanggal dengan satu alasan. Hasilnya sama dengan koreksi Tepat waktu dan Sesuai jam pulang; yang sudah absen Masuk hanya dilengkapi Pulang-nya, dan Pulang dibiarkan kosong jika jam pulang resmi belum lewat. Pegawai yang hari itu tercatat tidak hadir dengan keterangan, yang absennya sudah lengkap, dan dirinya sendiri tidak dapat dicentang. Semua disimpan dalam satu transaksi, dan setiap pegawai dicatat terpisah di log.
- Koreksi dicatat di log beserta nilai lama dan nilai baru.
- Pemegang izin koreksi tidak dapat mengoreksi absensinya sendiri, termasuk mencatat ketidakhadirannya sendiri. Absensinya dikoreksi pemegang izin yang lain. Pengajuan ketidakhadiran diatur terpisah (lihat Pengajuan ketidakhadiran).

- Pegawai yang sudah absen Masuk tetapi belum Pulang diingatkan lewat notifikasi di sistem, satu jam setelah jam pulang resmi hari itu, sekali per hari (keputusan pemilik projek, 2026-12-09). Pegawai yang hari itu tercatat tidak hadir tidak diingatkan. Pengingat tidak mengubah absensi, dan jika tetap lupa, koreksinya seperti di atas.

### Yang dilihat pegawai
Pegawai dapat melihat absensinya sendiri: jam masuk dan pulang, tanda, ketidakhadiran, status pengajuannya, dan rekap bulanannya.

### Rekap
- Rekap per pegawai per bulan berisi jumlah hari kerja, Hadir, Terlambat, Pulang cepat, Tidak absen pulang, setiap jenis ketidakhadiran, dan Tanpa keterangan.
- Rekap dipakai untuk memantau kehadiran. Absensi, Terlambat, dan Pulang cepat tidak memengaruhi honor. Hari Sakit, Izin, dan cuti tetap dibayar, kecuali Cuti melahirkan. Jumlah hari Cuti melahirkan terlihat di rekap. Sistem tidak menghitung honor.
- Rekap dapat diunduh sebagai Excel dan PDF.

## 11. Surat

Izin bawaan untuk bagian ini ada di bagian 1.

### Cakupan
- Sistem hanya mengelola surat keluar. Surat masuk tidak dicatat.
- Wali tidak dapat meminta surat lewat aplikasi dan tidak melihat surat di aplikasi. Wali meminta lewat WhatsApp atau datang ke sekolah, lalu Operator membuatkannya.

### Jenis surat dan template
- Jenis surat tidak ditetapkan di depan. Admin menambahkan jenis surat dari dalam sistem kapan saja dibutuhkan. Isinya nama, kode jenis untuk nomor surat, sumber data (murid, pegawai, atau tanpa data), dan template berupa berkas Word yang tidak wajib.
- Jumlah surat per bulan tidak menentu, sehingga tidak ada batas jumlah.
- Semua surat ditandatangani Kepala RA. Akun Kepala RA yang menandatangani dipilih di pengaturan, lalu nama dari akun itu dan NUPTK dari data pegawainya. Jabatan yang dicetak di atas tanda tangan diambil dari pengaturan Jabatan Penanda Tangan (bawaan "Kepala RA", dapat diisi misalnya "Kepala RA Al Kautsar Klari"), bukan dari data pegawai. Pengaturan yang sama dipakai untuk nama Kepala RA di rapor (lihat bagian 9).
- Surat dibuat dan disunting di Word (Task 14.31, keputusan pemilik projek 2026-12-21). Template dan berkas surat memuat penanda `${…}` yang diisi sistem, misalnya `${nama_murid}`, `${nis}`, `${kelas}`, `${nama_pegawai}`, dan `${nuptk}`. Daftar penanda ditulis di kode dan tampil di sistem dengan tombol salin, beserta contoh template Word (lihat bagian 6 `docs/arsitektur.md`).
- Berkas wajib memuat `${nomor}`. Penanda lain yang diisi saat terbit tidak wajib: `${tanggal}` (tanggal terbit), `${ttd}` (gambar tanda tangan dan stempel), `${nama_penanda}`, `${nuptk_penanda}`, dan `${jabatan_penanda}`. Penanda yang tidak dikenal, atau penanda data yang tidak sesuai sumber data jenisnya, ditolak dengan menyebut penandanya.
- Kop surat, blok tanda tangan, dan ukuran kertas ditulis Admin di template Word, mengikuti surat asli sekolah.
- Jenis surat yang sudah dipakai tidak dapat dihapus dan sumber datanya tidak dapat diganti. Jenis yang tidak dipakai lagi dinonaktifkan.

### Pembuatan
1. Operator memilih jenis surat, lalu memilih murid atau pegawai jika jenis itu memakai data. Pegawai yang dipilih boleh pegawai tanpa akun.
2. Jika jenisnya bertemplate, sistem membuat berkas Word Draf dari template dan mengisi penanda datanya. Jika tidak, Operator mengunggah berkas Word sendiri, yang diperiksa dan diisi dengan cara yang sama.
3. Selama Draf, berkas dapat diunduh, disunting di Word, lalu diunggah ulang. Halaman surat menampilkan penanda yang ditemukan di berkas.
4. Operator menerbitkan surat. Nomor surat dibuat saat itu.

| Status | Arti |
|---|---|
| Draf | Belum bernomor. Berkasnya dapat diganti. |
| Terbit | Sudah bernomor. Berkas terbitnya tidak dapat diubah. |
| Dibatalkan | Wajib diisi alasannya |

### Nomor surat
- Nomor tidak boleh ganda, termasuk jika dua surat diterbitkan bersamaan.
- Nomor surat yang dibatalkan tidak dipakai lagi.
- Format nomor: `<nomor urut>/RA.10.15.027/<kode jenis>/<bulan Romawi>/<tahun>`. Contoh: `001/RA.10.15.027/SKA/X/2026`.
  - Nomor urut tiga digit dengan nol di depan, dipakai bersama untuk semua jenis surat.
  - Nomor urut mulai dari 001 lagi setiap tanggal 1 Juli.
  - Kode jenis diambil dari jenis surat.
  - Bulan dan tahun diambil dari tanggal surat terbit. Tahun ditulis tahun kalender, sehingga surat bulan Januari memakai tahun baru meskipun nomor urutnya melanjutkan dari Juli.
- Format nomor disimpan di pengaturan. Bagian tetap `RA.10.15.027` dan susunan bagiannya dapat diubah Admin. Perubahan format tidak mengubah nomor surat yang sudah terbit. Format wajib memuat nomor urut, bulan, dan tahun, agar nomor tidak berulang setelah nomor urut mulai lagi.

### Terbit dan pembatalan
- Saat terbit, sistem mengisi nomor, tanggal, data penanda tangan, dan `${ttd}` di berkas Draf, lalu menyimpannya sebagai berkas terbit yang tidak pernah ditimpa, beserta nama, jabatan, dan NUPTK penanda tangan. Perubahan template, data sumber, atau pengaturan sesudahnya tidak mengubah surat yang sudah terbit.
- Surat yang salah dibatalkan dengan alasan, lalu dibuat surat baru dengan nomor baru.
- Penerbitan dan pembatalan dicatat di log.

### Unduhan dan arsip
- Surat diunduh sebagai berkas Word: Draf dari berkas Draf, surat Terbit dan Dibatalkan dari berkas terbitnya. Sistem tidak membuat PDF surat; PDF dibuat Operator dari Word bila perlu.
- `${ttd}` diganti gambar tanda tangan Kepala RA yang ditimpa gambar stempel sekolah (keputusan Kepala RA, 2026-12-07). Kedua gambar PNG diunggah Operator atau Kepala RA di Pengaturan, disimpan privat, dan hanya dipakai saat surat terbit. Hanya tanda tangan Kepala RA yang berupa gambar.
- Gambar tanda tangan dicatat sebagai milik penanda tangan saat diunggah, dan hanya ditempel pada surat yang penanda tangannya sama. Setelah Kepala RA berganti, gambar baru harus diunggah. Tanpa gambar yang cocok, `${ttd}` diganti ruang kosong untuk tanda tangan basah.
- Berkas Word dapat diedit di luar sistem, sehingga surat yang dikirim bisa berbeda dari salinan di sistem. Operator boleh mengunggah scan atau PDF surat yang sudah ditandatangani ke arsip surat itu. Unggahan ini tidak wajib.
- Arsip surat keluar dapat dicari menurut tanggal, jenis, nomor, murid, atau pegawai. Surat tentang seorang murid juga tampil di halaman data murid tersebut.

## 12. Notifikasi

### Aturan umum
- Setiap pengguna punya notifikasi di sistem: ikon lonceng dengan jumlah yang belum dibaca, dan halaman daftar notifikasi.
- Membuka notifikasi membawa pengguna ke halaman terkait dan menandainya sudah dibaca. Ada tombol untuk menandai semua sudah dibaca.
- Notifikasi di sistem selalu dibuat untuk kejadian di tabel bawah. Untuk kejadian yang juga dikirimi email, email menjadi salinannya. Wali yang tidak menerima email, misalnya karena email gagal atau masuk spam, tetap melihat kabarnya saat login.
- Tautan aktivasi, aktivasi ulang, atur ulang kata sandi, dan konfirmasi ganti email hanya dikirim lewat email, karena penerimanya belum atau tidak dapat login (lihat bagian 3).
- Pengumuman yang terbit dibuatkan notifikasi "Pengumuman baru: [judul]" untuk setiap wali penerima, lewat antrean (sekitar 150 baris sekali terbit). Membuka pengumuman atau notifikasinya menandai keduanya sudah dibaca (lihat bagian 8).
- Notifikasi staf dikirim ke pemegang izin dan batas data yang sesuai pada saat kejadian. Akun yang memegang izin itu hanya karena peran Admin tidak ikut menerima, agar Admin tidak menerima semua notifikasi.
- Halaman tujuan tetap diperiksa izinnya saat dibuka. Jika pekerjaan sudah diproses orang lain, halaman menampilkan status terbarunya.
- Notifikasi yang lebih dari 12 bulan dihapus otomatis. Data asalnya, misalnya pembayaran atau rapor, tetap tersimpan.

### Kejadian

| Penerima | Kejadian | Email |
|---|---|---|
| Wali | Pendaftaran PPDB perlu perbaikan, masuk daftar tunggu, dipilih dari daftar tunggu, diterima, ditolak, dibatalkan, atau keputusannya diubah (bagian 5) | Ya |
| Wali | Operator membetulkan isian formulir pendaftaran anaknya (bagian 5) | Tidak |
| Wali | Sekolah membuatkan pendaftaran untuk akun wali yang sudah Aktif (bagian 5) | Ya |
| Wali | Pendaftaran Diterima: ajakan melengkapi data tambahan EMIS anak, sekali per anak (bagian 5, Data tambahan untuk EMIS) | Ya |
| Wali | Tagihan baru (bagian 6) | Ya |
| Wali | Pembayaran Sah atau Ditolak, termasuk pembayaran dari tabungan (bagian 6 dan 7) | Ya |
| Wali | Rapor terbit, pada tanggal pembagian atau saat terbit sesudahnya (bagian 9) | Ya |
| Wali | Pengumuman baru terbit untuknya (bagian 8). Email hanya bila pembuat memilihnya. | Pilihan pembuat |
| Wali | Pengajuan izin atau sakit anaknya Diterima atau Ditolak (bagian 8) | Tidak |
| Wali | Diizinkan mengirim formulir PPDB walau masih menunggak (bagian 5) | Tidak |
| Pegawai | Pengajuan ketidakhadirannya Diterima atau Ditolak (bagian 10) | Tidak |
| Pegawai | Sudah absen Masuk tetapi belum Pulang, satu jam setelah jam pulang resmi (bagian 10) | Tidak |
| Bendahara | Bukti transfer baru Menunggu verifikasi (bagian 6) | Tidak |
| Wali kelas | Pengajuan izin atau sakit baru dari wali murid kelasnya (bagian 8) | Tidak |
| Wali kelas | Rapor dikembalikan Kepala RA (bagian 9) | Tidak |
| Kepala RA | Rapor diajukan (bagian 9) | Tidak |
| Kepala RA | Pengajuan ketidakhadiran pegawai baru (bagian 10) | Tidak |
| Kepala RA | Pengajuan keringanan per murid atau pencabutannya (bagian 6) | Tidak |
| Bendahara, Operator | Pengajuan keringanan per murid atau pencabutannya yang ia ajukan disetujui atau ditolak (bagian 6) | Tidak |
| Operator | Pendaftaran PPDB dikirim atau dikirim ulang setelah perbaikan, dan NIK anak yang sudah dipakai murid lain (bagian 5) | Tidak |
| Operator | Tahun ajaran berikutnya belum diaktifkan: 14 hari sebelum tanggal mulainya, lalu setiap hari setelah tanggal mulainya lewat (bagian 4). Dikirim ke Admin jika tidak ada pemegang izin lain. | Tidak |
| Admin | Email yang tetap gagal setelah dicoba ulang (lihat `docs/arsitektur.md` bagian 3) | Tidak |
| Admin | Cadangan database atau berkas terakhir lebih dari 36 jam yang lalu (lihat `docs/arsitektur.md` bagian 9) | Ya |

- Setoran tabungan yang Dicatat wali kelas tidak dibuatkan notifikasi untuk Bendahara, karena dicatat hampir setiap hari. Jumlah setoran yang belum diterima tampil di dashboard Bendahara.

## 13. Situs web

Izin bawaan untuk bagian ini ada di bagian 1. Susunan dan tampilan landing page ada di bagian 9 `docs/ui-ux.md`.

### Isi landing page
- Landing page terdiri dari bagian yang tetap. Operator mengisi kolom setiap bagian, tetapi tidak dapat menambah bagian atau mengubah urutannya.
- Bagian yang belum ada isinya tidak ditampilkan.
- Nama sekolah, logo, alamat, dan NPSN diambil dari pengaturan sekolah. Nama sekolah, alamat, dan kota wajib diisi dan tidak dapat dikosongkan lagi. NSM dan NPSN boleh kosong selama masih diurus (keputusan pemilik projek, 2026-12-12). Daftar kolom yang diisi Operator ada di tabel `pengaturan` di `docs/database.md`.
- Perubahan isi landing page langsung tampil, tanpa persetujuan Kepala RA.
- Kartu Pembiasaan Islami dan Fasilitas memakai ilustrasi bawaan atau foto sendiri (pilihan Operator per kartu, Task 14.30). Foto yang menampilkan wajah anak mengikuti kebijakan yang sama dengan Galeri (sekolah yang menentukan). Foto yang tidak dipakai lagi dihapus dari penyimpanan saat Isi Halaman disimpan.
- Program Kelas, Kegiatan Belajar, Sehari di sekolah (jadwal), Pembiasaan Islami, dan Fasilitas diisi Operator sebagai daftar. Daftar yang kosong membuat bagiannya tidak tampil (keputusan pemilik projek, 2026-12-08).
- Judul dan kalimat pengantar setiap bagian, serta kalimat ajakan di kaki halaman, boleh diubah Operator. Isian yang dikosongkan memakai bawaan (keputusan pemilik projek, 2026-12-08).
- Langkah Mendaftar tidak diisi Operator. Isinya mengikuti alur PPDB di bagian 5, dan nominal biaya pendaftaran diambil dari jenis tagihannya.

### Info PPDB
- Saat ada periode Dibuka (bagian 5), landing page menampilkan tahun ajaran tujuan, tanggal tutup, syarat usia, dokumen wajib periode itu, nominal biaya pendaftaran, dan tombol formulir. Semuanya diambil dari data PPDB, bukan diketik ulang.
- Jika kuota sudah penuh, ditampilkan bahwa formulir yang dikirim masuk daftar tunggu.
- Saat tidak ada periode Dibuka, ditampilkan bahwa pendaftaran belum dibuka, beserta perkiraan waktu buka jika Operator mengisinya.
- Tanya jawab PPDB diisi Operator.

### Berita
- Berita ditujukan untuk pengunjung umum. Pengumuman (bagian 8) ditujukan untuk wali yang login.
- Berita berisi judul, foto sampul, dan isi.
- Status berita **Draf** atau **Terbit**. Berita Terbit tampil di landing page dan halaman berita, terbaru di atas.
- Berita boleh diubah setelah terbit dan boleh dihapus. Perubahan dan penghapusan dicatat di log aktivitas.
- Berita tidak dikirim lewat email dan tidak dibuatkan notifikasi.

### Galeri
- Operator mengunggah foto kegiatan beserta nama kegiatannya. Tanggal kegiatan tidak dicatat (Task 14.30): galeri di landing page dan di tabel diurutkan menurut waktu unggah terbaru, dan foto dari satu kali unggahan tetap berurutan.
- Foto kegiatan untuk lampiran rapor (bagian 9) tidak otomatis masuk galeri. Foto rapor hanya dilihat wali murid yang bersangkutan, sedangkan galeri dapat dilihat siapa saja.
- Foto galeri boleh dihapus.

### Karya anak
- Operator mengunggah paling banyak 4 gambar karya murid yang sudah dipindai. Gambar ini menjadi hiasan di bagian pembuka.
- Nama anak pembuat karya tidak ditampilkan.

### Foto dan karya anak di halaman publik
- Semua isi situs web dapat dilihat siapa saja tanpa login.
- Foto kegiatan dan karya anak boleh diunggah tanpa izin wali tersendiri (jawaban Kepala RA). Formulir PPDB tidak memakai kolom izin, dan sistem tidak menampilkan pengingat izin saat mengunggah.
