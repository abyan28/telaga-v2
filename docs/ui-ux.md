# Tampilan TELAGA

Dokumen ini berisi pembagian tampilan, gaya visual, menu, daftar halaman, komponen, dan animasi. Aturan bisnis dan izin ada di `docs/alur-dan-aturan.md`. Contoh tampilan yang disetujui ada di kanvas desain "Contoh Tampilan TELAGA" (https://claude.ai/artifact/EXNjC1zYvmdDzGt1ff8GHF): arah tampilan, beranda wali, beranda Bendahara, dan landing page versi 2.

## 1. Pembagian tampilan

| Bagian | Pengguna | Dibangun dengan | Perangkat utama |
|---|---|---|---|
| Panel staf | Admin, Operator, Kepala RA, Bendahara, Guru | Filament 5 | Laptop. Halaman yang sering dibuka guru dari ponsel (absensi kelas, absen pegawai, setoran tabungan) wajib nyaman di layar 360 px. |
| Portal wali | Wali dan calon wali | Blade dan Livewire buatan sendiri | Ponsel |
| Halaman publik | Pengunjung umum | Blade buatan sendiri, Livewire hanya untuk formulir | Ponsel dan laptop |

- Halaman publik terdiri dari landing page, halaman berita, login, aktivasi akun, lupa kata sandi, dan formulir PPDB.
- Filament dipilih untuk panel staf karena sebagian besar halamannya berupa tabel, filter, dan formulir. Filament menyediakan semuanya, beserta mode gelap, tampilan ponsel, dan lonceng notifikasi. Alur khusus, misalnya verifikasi pembayaran, pengisian rapor, dan absen pegawai, dibuat sebagai halaman khusus di dalam panel.
- Portal wali dan halaman publik dibuat sendiri, karena di sinilah identitas sekolah paling terasa dan halamannya harus ringan di ponsel.
- **Jalan keluar:** jika portal wali dan halaman publik buatan sendiri ternyata kurang bagus, semuanya dipindah ke Filament (keputusan pemilik projek, 2 Desember 2026).
- Semua bagian memakai satu halaman login. Setelah login, akun yang punya peran staf masuk ke panel staf, dan akun yang hanya wali masuk ke portal wali. Akun yang memegang keduanya, misalnya guru yang juga wali murid, dapat berpindah lewat menu akun.

## 2. Gaya visual

### Rasa
Hangat dan ramah, tetapi tetap alat kerja. Panel staf tenang dan rapi. Portal wali sedikit lebih hidup. Landing page paling ekspresif.

### Warna TELAGA (panel staf dan portal wali)

| Nama | Terang | Gelap | Dipakai untuk |
|---|---|---|---|
| Latar | `#FAF7F1` | `#121816` | Latar halaman, kertas hangat |
| Permukaan | `#FFFFFF` | `#1A2220` | Kartu, tabel, dialog |
| Permukaan 2 | `#F3EEE4` | `#222C29` | Latar sekunder, pesan info |
| Garis | `#E4DDCF` | `#2F3B38` | Garis tepi dan pemisah |
| Tinta | `#1E2B28` | `#EAF0EE` | Teks utama |
| Tinta redup | `#56605C` | `#A7B3AF` | Teks keterangan |
| Hijau telaga | `#0E6B63` | `#5CC2B5` | Warna utama: tombol utama, menu aktif, tautan |
| Telaga muda | `#DDEFEA` | `#173A35` | Latar pilihan aktif |
| Jingga | `#B45309` | `#F0A45A` | Aksen, hanya untuk satu hal terpenting di tiap layar |

- Warna status selalu disertai teks, tidak pernah warna saja: Belum dibayar (merah), Menunggu verifikasi (kuning), Lunas (hijau), Dibatalkan (abu-abu).
- Filament diberi warna utama hijau telaga dan latar kertas hangat lewat tema sendiri (`resources/css/filament/staf/theme.css`).

### Gaya panel staf
Minimalis dan lega: garis tipis (1 px) sebagai pemisah, bayangan sangat halus, jarak antarbagian 16 px, sudut 10 px untuk kartu dan 8 px untuk butir menu dan tombol. Warna tetap palet TELAGA di atas.
- **Kerangka inset** (meniru demo shadcn): sidebar setinggi layar berisi logo di atas, tanpa bilah atas melintang. Isi halaman berupa kartu bersudut 14 px berjarak 8 px dari tepi, dengan bilah atas di dalamnya (tombol sidebar di kiri; lencana tahun ajaran, sakelar mode, lonceng, dan avatar menu akun di kanan). Sidebar 16 rem, ciut 3 rem, butir menu 40 px bersudut 8 px, ikon 16 px.
- **Judul halaman** berada di kartu bergaris sendiri: judul di kiri dan rute di kanan, "Beranda / Kelompok Menu / Halaman" dengan pemisah garis miring (acuan "User Table" di demo). Tombol tambah halaman daftar tidak di kartu judul, tetapi di kartu datatable (lihat Kartu datatable).
- **Bilah alat tabel (Task 12.18):** selalu satu baris di semua lebar. Tombol tambah berjarak sekitar 12 px dari ikon di sebelah kirinya, dan sisa ruang diserap pengisi di antara tab dan ikon. Ikon cari yang diklik melebar 160 sampai 300 px di dalam baris itu (tidak melayang), dan ditutup dengan tombol ×. Di ponsel, kotak cari yang terbuka mengambil seluruh baris. Bila tidak muat (dihitung dari lebar sebenarnya di peramban), isinya dilipat bertahap, langkah berikutnya hanya bila sebelumnya belum cukup: (1) tombol selain tombol utama masuk ke menu ⋯ satu per satu dari belakang; (2) tab yang tidak muat masuk ke dropdown "Lainnya", dan bila tab aktif ada di dalamnya dropdown menampilkan nama dan jumlahnya; (3) bila satu tab pun tidak muat, semua tab menjadi satu dropdown berisi tab aktif; (4) unduh masuk ke menu ⋯ dan tombol utama menjadi ikon +. Menu ⋯ hanya meneruskan klik ke tombol aslinya, sehingga aksi dan izinnya sama. Lipatan ada di `resources/js/datatable.js`.
- **Kepala kartu berikon (Task 11.4):** ikon sejajar dengan judul dan berwarna utama (tidak pudar), keterangan rata kiri di bawahnya. Berlaku untuk semua kartu Filament (`Section`) lewat satu aturan `.fi-section-header:has(> .fi-icon)` di `resources/css/filament/staf/theme.css`, tanpa mengubah tiap halaman.
- **Tabel kosong:** ikon kotak masuk kosong (`lucide-inbox`), dipasang untuk semua tabel lewat `Table::configureUsing()` di `StafPanelProvider`; silang dalam lingkaran bawaan Filament mirip tombol tutup.
- **Tombol formulir (Task 12.2):** Simpan, Batal, dan sejenisnya berada di kanan bawah formulir dan jendela, tombol utama paling ujung. Jendela konfirmasi tetap di tengah. Tombol `Actions` buatan sendiri di halaman diberi `alignEnd()`.
- **Teks terpotong (Task 12.2):** menu, pilihan, dan sel yang terpotong menampilkan isi lengkapnya saat disorot (`resources/js/teks-terpotong.js`).
- **Isian wajib kosong di profil murid (Task 12.8):** tab yang berangka merah menyebut isiannya dalam satu baris "Belum diisi: ..." di atas kartu, dan isian yang kosong bertanda merah "Belum diisi".
- **Kotak unggah berkas panel:** diberi ikon unggah (Lucide `upload`) lewat CSS di atas teks "Seret & Jatuhkan".
- **Sidebar:** jarak antar menu utama (grup) 0,75 rem; jarak antar sub menu tidak berubah.
- **Footer dan judul tab (Task 11.1):** halaman publik dan formulir PPDB memakai footer yang sama. Di panel, footer berada di dasar kartu konten (bukan di sidebar) dan menempel di dasar walau halaman pendek (`components/footer-sistem.blade.php`, dipasang lewat hook `FOOTER` di `StafPanelProvider` dan di bawah isi `layouts.portal`). Isinya "© <tahun berjalan> <nama sekolah> · TELAGA - <kepanjangan>. All Rights Reserved."; di layar sempit (di bawah 640 px) hanya "© <tahun> <nama sekolah>. All Rights Reserved.". Nama sekolah dan kepanjangan dibaca dari Pengaturan. Judul tab: "<Nama halaman> · TELAGA <nama sekolah>" (`Pengaturan::judulTab()`; layout dasar Filament disalin ke `resources/views/vendor/filament-panels/components/layout/base.blade.php` hanya untuk mengganti `<title>`, jadi periksa salinannya saat Filament diperbarui). Kepala sidebar memuat baris kedua berisi nama sekolah di bawah nama TELAGA, dan hilang saat sidebar diciutkan. Judul tab halaman landing tidak berubah.
- **CSS panel terpotong:** aturan terakhir tema menetapkan `--telaga-css-lengkap: 1`. `resources/js/pulih-css.js` memeriksanya setelah tiap pemuatan dan perpindahan halaman, memuat ulang stylesheet bila hilang, lalu memuat ulang halaman satu kali bila masih gagal. Penyebab pastinya belum dapat direproduksi (40 perpindahan di server satu proses dan empat pekerja, mode build dan Vite dev); dugaan terkuat adalah berkas tema 750 KB lebih terpotong di server bawaan PHP lokal.
- **Aksi baris tabel:** kolom berjudul "Aksi", rata kanan, berisi tombol ikon tanpa teks dengan tooltip. Warna berubah saat disorot: ubah mengikuti warna utama, hapus merah. Aksi masuk ke menu tiga titik (dropdown ikon dan teks) bila lebih dari 3 aksi, atau bila tabel lebar (6 kolom tampil atau lebih) dan aksi lebih dari satu. Dipasang lewat `App\Filament\Support\AksiBaris::pada()`.
- **Tombol utama** hijau telaga penuh berhuruf putih (mode gelap: hijau muda berhuruf gelap).
- **Sub-halaman kelompok** (Tahun Ajaran, Kelas, Penugasan Guru, Kenaikan Kelas) menjadi tab bergaris bawah di dalam kartu judul, bukan sidebar kedua, supaya tabel memakai lebar penuh.
- **Tab saringan cepat** berbentuk pil di dalam kartu datatable, di sisi kiri bilah alat, dengan jumlah di tiap tab. Dipakai bila daftar punya saringan yang paling sering dipakai (sekarang Manajemen Akun: Semua, Aktif, Belum aktif, Nonaktif).
- **Kartu datatable:** bilah alat di dalam kartu tabel mengikuti halaman User Datatable dan Tickets di demo. Setiap tabel memilih satu mode menurut kebutuhannya (`App\Filament\Support\Datatable::pada()`):

  | Mode | Kapan | Tata letak bilah alat |
  |---|---|---|
  | `cari` | Hanya perlu cari | Kotak cari utuh (tampilan bawaan) |
  | `cari-tambah` | Perlu cari dan tambah | Kotak cari di pojok kiri, tombol tambah di pojok kanan |
  | `ikon` | Lebih dari dua kebutuhan, atau tabel bertab | Tab saringan (bila ada) di kiri. Di kanan: ikon cari (melebar saat diklik), filter, atur kolom, unduh, lalu tombol tambah |
  | `tambah` | Hanya perlu tambah | Tombol tambah di pojok kanan atas kartu |

  Penilaian per tabel: Manajemen Akun, Penugasan Guru, dan Log Aktivitas memakai `ikon` dengan unduh (daftarnya panjang, perlu cari, saring, dan dibawa ke Excel). Kelas memakai `ikon` tanpa cari dan unduh (hanya belasan baris, cukup filter dan tambah). Tahun Ajaran dan Manajemen Peran memakai `tambah` (baris sedikit, cari dan saring tidak berguna). Akun Wali memakai `ikon` dengan tab status (Semua, Aktif, Belum aktif, Nonaktif), cari (nama, email, nama anak), unduh, dan aksi massal Kirim Tautan Aktivasi di bilah pilihan. Jendela Tambah Akun Wali berurutan Anak (hanya murid yang belum tertaut), kotak saran akun saudara, Email dengan cek langsung beserta kotak akun lama, lalu Nama (Task 14.13, aturannya di alur 3). Murid memakai `ikon` dengan tab status (Semua, Calon, Aktif, Lulus, Pindah, Keluar), cari (nama, NIS, NISN, NIK), saringan kelas dan tingkat, dan unduh, ditambah saringan Belum Punya Akun Wali dan kolom Akun Wali (tersembunyi bawaan) bagi pemegang izin akun wali. Kenaikan Kelas memakai `tambah` tanpa tombol tambah (satu baris per kelas tahun Aktif, tanpa cari dan saring), dengan aksi baris Atur Kenaikan yang membuka jendela lebar berisi daftar murid kelas itu. Email Gagal tetap tanpa bilah alat (biasanya kosong). Daftar Tagihan memakai `ikon` dengan tab status (Semua, Belum dibayar, Sebagian, Lunas, Dibatalkan), cari (nama murid, nama tagihan), saringan jenis, penagihan, dan tunggakan, unduh, serta aksi baris Keringanan dan Batalkan. Penagihan memakai `ikon` dengan cari, saringan jenis, unduh, tombol Buat SPP (cadangan SPP otomatis) dan Buat Penagihan, serta aksi baris Lihat Tagihan yang membuka Daftar Tagihan tersaring penagihan itu. Jenis Tagihan memakai `tambah` (baris sedikit). Daftar Pembayaran memakai `ikon` dengan tab status (Semua, Menunggu verifikasi, Sah, Ditolak, Dibatalkan), cari (nama murid, kuitansi), saringan cara, metode, dan akun kas, unduh, tombol Catat Pembayaran dan Catat Sebelum Tanggal Mulai (pendaftaran peralihan yang masih punya tagihan belum lunas, tanpa rekening tujuan), serta aksi baris Periksa (membuka Verifikasi Pembayaran), Rincian, Kuitansi (PDF di tab baru, hanya pembayaran bernomor kuitansi), dan Batalkan. Pengembalian memakai `ikon` dengan tab status (Semua, Sah, Dibatalkan), cari (nama murid, penerima), unduh, tombol Catat Pengembalian, dan aksi baris Batalkan. Catatan Kas memakai `ikon` dengan cari keterangan, saringan akun, jenis, kategori, dan bulan, unduh, tombol Catat Uang Masuk, Catat Uang Keluar, dan Pindah Dana, serta aksi baris Nota dan Batalkan (hanya catatan manual yang berlaku). Akun Kas memakai `ikon` tanpa cari dan unduh (baris sedikit, cukup atur kolom dan tambah), dengan kolom Saldo terkini. Kategori kas memakai `cari-tambah`; kategori otomatis tampil tanpa aksi. Saldo Tabungan memakai `ikon` dengan cari nama, saringan kelas dan "Tidak aktif, masih bersaldo", unduh, tombol Setoran Langsung, serta aksi baris Mutasi, Bayar Tagihan, Tarik Tunai, Batalkan Penarikan, dan Batalkan Saldo Awal. Setoran tabungan memakai `ikon` dengan tab status (Semua, Dicatat, Diposting, Dibatalkan), unduh, tombol Catat Setoran Kelas, serta aksi baris Posting, Ubah, dan Batalkan. Pembagian Akhir Tahun memakai `ikon` tanpa halaman bernomor, dengan cari nama, saringan kelas (termasuk "Sudah tidak aktif"), unduh, tombol Cetak Tanda Terima, aksi baris Atur Potongan dan Serahkan, serta aksi massal Serahkan di bilah pilihan. Penagihan mendapat aksi baris Bayar dari Tabungan. Pendaftaran PPDB memakai `ikon` dengan tab Perlu Diperiksa, Menunggu Bayar, Perlu Perbaikan, Daftar Tunggu, Diterima, Ditolak, Dibatalkan, Belum Dikirim (draf yang dibuat sekolah), dan Semua (draf PPDB milik wali tidak tampil), cari (nama, nomor, NIK), saringan periode (bawaan periode terbaru), jenis, tingkat, dan lewat batas bayar, unduh, tombol Buat Pendaftaran (jenis PPDB, pindahan, atau peralihan; nama dan email wali, nama anak, lalu isian sesuai jenis, kemudian membuka formulir), tanda peringatan NIK ganda di samping nama, serta aksi baris Periksa yang membuka halaman Periksa Pendaftaran. Calon Murid memakai `ikon` dengan tab Semua Calon, Memenuhi Syarat (termasuk yang dikecualikan), Sudah Membayar Sebagian, Belum Membayar, dan Sudah Aktif, cari (nama, nomor, NIS), saringan periode (bawaan periode terbaru) dan jenis, unduh, tombol Buat NIS (memilih periode Ditutup, setiap pilihan menyebut jumlah anak dan NIS pertama), aksi massal Beri Pengecualian di bilah pilihan tab Sudah Membayar Sebagian, serta aksi baris Beri Pengecualian, Cabut Pengecualian, Jadikan Aktif, Pengunduran Diri, dan Periksa. Pengembalian mendapat tombol Kembalikan Kelebihan untuk anak yang mengundurkan diri dan masih punya kelebihan bayar. Pada Murid, Pendaftaran PPDB, Pembayaran, dan Pegawai ikon unduh membuka menu: "Unduh tabel ini (N baris)", "Unduh data lengkap (N baris)" (seluruh isi halaman rincian, hanya bagi pemegang izin `ekspor.data_lengkap`), dan khusus Murid "Ekspor untuk EMIS" (jendela pilihan status dan kelas yang terisi awal dari tab dan saringan aktif). Tabel lain tetap satu tombol Unduh Data.  Unduh Data menghasilkan berkas Excel berisi baris dan kolom yang sedang tampil (menurut cari, saringan, tab, urutan, dan atur kolom), paling banyak 5.000 baris, dan dicatat di log aktivitas sebagai Ekspor data.
- **Kerangka profil** (`App\Filament\Support\KerangkaProfil`, Task 11.7) dipakai halaman yang menyajikan banyak data tentang satu hal; contoh pertamanya halaman Lihat Murid. Kepala profil berupa kartu di atas halaman: foto bulat (inisial nama bila belum ada foto), nama, lencana status, dan baris keterangan yang disambung titik tengah ("NIS · NISN · Kelas · Usia · Jenis kelamin"), tetap terlihat di semua tab. Kartu judul halaman tetap berisi judul penanda jenis halaman ("Profil Murid", "Profil Pegawai", "Periksa Pendaftaran") di kiri dan penelusuran di kanan, yang diakhiri nama orangnya tanpa kata "Lihat". Tombol aksi ada di kanan kartu profil (lihat Tombol aksi di kartu), dan foto diganti dengan mengeklik foto (ikon kamera tampil saat disorot, dan selalu tampil kecil di layar sentuh). Di bawahnya ada tab yang diingat di alamat halaman (`?tab=`) dan dapat digeser mendatar di layar sempit. Tab **Keuangan** di profil murid (Task 14.20) memuat isinya saat dibuka dan memisahkan bagiannya menurut izin: ringkasan (belum dibayar, lewat jatuh tempo, saldo tabungan), tabel Tagihan dan Pembayaran (10 baris per halaman), 20 mutasi tabungan terakhir dengan tautan Lihat Semua, dan Keringanan. Tab **Dokumen** menampilkan gambar sebagai gambar kecil yang diklik untuk dibesarkan, dan PDF sebagai kartu berikon beserta ukurannya. Isi tab berupa kartu kecil bersubjudul berikon dalam dua kolom di layar lebar (satu kolom di ponsel); setiap entri berupa label kecil redup di atas nilai tebal, isian kosong tetap "-". Lencana merah pada tab menunjukkan jumlah isian wajib yang belum lengkap (dibaca `KelengkapanMurid::kunciWajibKosong()`). Profil murid memakai tab Ringkasan, Orang Tua/Wali (kartu Akun Wali selebar tab paling atas bagi pemegang izin akun wali, lalu Ayah dan Ibu berdampingan, kartu Wali di bawahnya bila ayah dan ibu sama-sama tidak ada), Keterangan Lain, Data Tambahan, Buku Induk, Dokumen, Riwayat Kelas, Surat, dan Keringanan (tiga terakhir dari relation manager, yang tidak lagi tampil di halaman Ubah). Tab Keringanan hanya tampil bagi pemegang izin keringanan, dan tab Dokumen (kartu Kartu Keluarga dan Akta Kelahiran dengan tombol Lihat dan Unggah) hanya bagi pemegang izin lihat PPDB.
  Pemakaian kerangka (Task 11.8): Periksa Pendaftaran memakai kepala profil (nama anak, lencana status pendaftaran, "nomor · periode · jenis · tingkat") dan tab Ringkasan, Dokumen (lencana jumlah dokumen yang menunggu), Identitas Anak, Orang Tua/Wali, Keterangan Lain, Buku Induk, Riwayat Status, dan Tagihan; tabnya diingat lewat `?tab=`. Pengaturan (7 bagian) dan Isi Halaman landing (10 bagian) memakai tab per bagian (`KerangkaProfil::tabForm()`), dan isian tak valid di tab tersembunyi membuka tab itu (`resources/js/validasi.js`). Halaman rincian Pegawai (Task 11.12) memakai kepala profil (foto atau inisial nama, nama beserta gelar, lencana status akun, "jabatan · status kepegawaian") dan tab Ringkasan, Identitas, serta Akun dan Absensi; tombol Ubah Pegawai, Hubungkan Akun, Buat Akun, dan Buat Akun Wali (Task 11.13) ada di kepala halaman dan di baris tabel, dan tab Akun dan Absensi menampilkan "Wali dari" nama anak bila akunnya punya anak tertaut. Daftar Akun Wali punya kolom Pegawai yang menandai wali yang juga pegawai. Tidak memakai kerangka: Lihat Surat (dua kartu pendek, tab hanya menambah ketukan), Isi Rapor dan Buku Induk rapor (isian beruntun yang diisi wali kelas dari atas ke bawah lalu disimpan sekali, dan bagiannya mengikuti urutan rapor kertas), serta halaman portal wali (bukan panel Filament; tampilan satu kolom di ponsel dengan data sedikit per anak).
  Halaman Profil sendiri (Task 14.22) memakai kerangka yang sama dengan Lihat Pegawai: kepala berfoto (foto diganti dengan mengeklik foto) lalu tab Ringkasan, Identitas, serta Akun dan Absensi yang baca saja. NIK dan NUPTK milik sendiri ikut tampil di tab Identitas. Tombol Ganti Username, Ganti Kata Sandi, Ganti Email, Keluar dari Semua Perangkat, dan Unduh Biodata ada di kartu Akun Masuk (selebar tab), bukan di kepala profil. Akun yang belum punya data pegawai, misalnya Admin, hanya melihat tab Akun. Kolom Foto di tabel Pegawai tersembunyi secara bawaan dan dapat dimunculkan lewat Atur Kolom.
- **Kolom pelengkap:** agar tabel muat di layar laptop 1366 px, kolom yang jarang dibutuhkan disembunyikan bawaan dan dapat dimunculkan lewat atur kolom: Kategori dan Sumber (Catatan Kas), Akun Kas (Daftar Pembayaran; Metode tampil bawaan sejak Task 14.12), Bank dan Rekening serta Tampil ke Wali (Akun Kas), Dicatat Oleh (Setoran tabungan), serta Dibuat Oleh dan Dibuat (Penagihan). Tabel yang masih lebih lebar dari kartu digulir ke samping dengan bilah gulir yang selalu terlihat.
- **Urutan kolom:** setiap kolom tabel panel staf dapat diurutkan naik dan turun dengan mengeklik judulnya. Kolom yang isinya bukan kolom database biasa memakai kueri urut sendiri (`App\Filament\Support\UrutKolom`):
- **Catatan Kas dan Kanal (Task 14.12):**
  - Kolom Jenis berupa lencana berwarna dengan ikon panah (`lucide-arrow-down-left` masuk hijau, `lucide-arrow-up-right` keluar merah, `lucide-arrow-left-right` pindah dana biru, titipan abu-abu). Kolom Status hanya berlencana untuk Dibatalkan (abu-abu) dan Koreksi (kuning); baris Berlaku tidak diberi lencana. Baris Dibatalkan diredam sedikit (`opacity-85`, bukan lebih rendah karena axe menolak kontrasnya) dan keterangannya dicoret.
  - Kolom Masuk berteks hijau tebal berawalan +, Keluar merah tebal berawalan −, titipan abu-abu (kelas `telaga-nominal-redam`), baris koreksi kuning dengan tanda −. Pindah dana mengosongkan Masuk dan Keluar; jumlahnya ada di baris kedua Keterangan ("Rp100.000 · tidak dihitung masuk atau keluar").
  - Tabel Pembayaran: kolom dan filter Kanal (`App\Enums\Keuangan\KanalPembayaran`) menggantikan Cara. Nilainya Wali, Bendahara, Operator, Admin, Tabungan, atau Saldo Awal, diturunkan dari cara dan peran pencatat (urutan Bendahara, Operator, Admin bila peran ganda; pencatat tanpa ketiganya dianggap Bendahara). Peran pencatat dimuat sekaligus (`dicatatOleh.peran`), urut dan filter memakai ekspresi SQL yang sama maknanya (diuji sepadan). Excel data lengkap dan rincian pembayaran ikut memakai kata Kanal.
  - Laporan Kas: Total uang masuk dan Total uang keluar berupa blok berlatar lembut (hijau dan merah) berikon panah dan tanda +/−, Saldo akhir berlatar abu-abu dan berukuran paling besar. Warna teks blok diperiksa axe (kontras) di mode terang dan gelap.
  - Ikon tabungan `lucide-vault` (brankas) dipakai di cluster Tabungan, Laporan Tabungan, kartu grafik uang kas, aksi Bayar dari Tabungan di Penagihan, aksi Tarik Tunai dan Serahkan, serta kartu Mutasi Tabungan di profil murid (keputusan pemilik projek 2026-12-21, setelah `lucide-piggy-bank` dan `lucide-hand-coins`). `lucide-hand-coins` kini khusus untuk pembayaran (menu Pembayaran, Catat Pembayaran, Kembalikan Kelebihan, Ringankan Tunggakan).
- **Ringkasan, strip kartu, dan Mutasi Akun (Task 14.11):**
  - Strip kartu adalah komponen Blade bersama `<x-strip-kartu :kartu="[...]">`: kartu-kartu menyatu dalam satu bingkai (satu baris di layar lebar, dua kolom lalu satu kolom di layar sempit), tiap kartu berjudul dengan ikon kecil di kanan, nilai besar dengan tanda + atau −, dan keterangan kecil. Dipakai di Ringkasan (5 kartu), Catatan Kas (4: Saldo Akhir, Uang Masuk, Uang Keluar, Selisih, mengikuti filter Akun dan Bulan), Mutasi Akun (5), dan Laporan Kas (3). Warna teks lolos axe di mode terang dan gelap.
  - Kartu judul halaman-halaman ini berisi judul, keterangan singkat (`getSubheading()`) di bawahnya, dan rute di kanan. Pilihan periode dan filter berada di bawah kartu judul, unduhan di bilah alat kartu tabel.
  - Ringkasan: strip, kartu Saldo per Akun Kas (ikon, jenis, bilah porsi, saldo; baris menuju Mutasi Akun), dan kartu Perlu Ditindaklanjuti (butir tampil menurut izin halaman tujuannya).
  - Mutasi Akun: filter Akun Kas, Dari, Sampai; strip 5 kartu; tabel Tanggal, Keterangan, Masuk, Keluar, Saldo (urutan tetap, tanpa kolom yang dapat diurutkan) dengan baris Saldo awal di atas dan baris Saldo akhir beserta total masuk dan keluar di bawah. Pindah dana tampil biru (`telaga-nominal-biru`), titipan tabungan abu-abu, koreksi kuning bertanda −. Menu unduh membuka Excel dan PDF yang memuat semua baris periode.
- **Urutan bawaan tabel bertab status** (`App\Filament\Support\UrutanTab`, Task 14.7): satu aturan untuk semua tabel bertab. Tab antrean (Menunggu Verifikasi, Dikirim, Dicatat, Menunggu, Menunggu Persetujuan, Draf, Belum Dikirim, Perlu Diperiksa, Daftar Tunggu) menaruh yang paling lama di atas. Tab status akhir (Sah, Lunas, Diterima, Ditolak, Dibatalkan, Terbit, Ditarik, Diposting) menurut waktu status itu tercapai, terbaru di atas. Tab Semua menurut waktu dibuat terbaru, dan Sebagian di Daftar Tagihan menurut pembayaran Sah terakhir. Baris yang waktunya sama diurutkan menurut nama bila tabelnya punya nama yang jelas. Urutan yang dipilih pengguna lewat judul kolom tetap didahulukan. Waktu tambahan (Dibuat, Disahkan, Ditolak, Lunas, Dicatat, dan sejenisnya) tersedia sebagai kolom yang tersembunyi bawaan lewat tombol kolom. Tabel bertab baru memakai `UrutanTab::bawaan()` pada `defaultSort()`, dan kolom waktunya `UrutanTab::kolomWaktu()`. Catatan Kas tidak bertab: diurutkan menurut waktu dicatat (kolom Dicatat), sedangkan urutan menurut tanggal dengan saldo berjalan menjadi tugas halaman Mutasi Akun.
  - Status mengikuti urutan alur, bukan abjad: Murid Calon, Aktif, Lulus, Pindah, Keluar; Akun Aktif, Belum aktif, Nonaktif; Tagihan Belum dibayar, Sebagian, Lunas, Dibatalkan; Tahun Ajaran Disiapkan, Aktif, Selesai; Jenis Penugasan Wali Kelas, Guru Pendamping; Keadaan Belum mulai, Berlaku, Selesai.
  - Kolom berisi beberapa nilai: Anak (Akun Wali) dan Peran (Manajemen Akun) menurut nama pertama secara abjad. Izin (Manajemen Peran) menurut jumlah izin, dengan peran terkunci ("Semua izin") dianggap paling banyak. Sasaran (Penagihan) menurut label yang tampil. Murid (Daftar Pembayaran) menurut nama anak pertama secara abjad, termasuk anak pendaftar PPDB yang belum menjadi murid. Biaya Pendaftaran (Pendaftaran PPDB) menurut jumlah terbayar, dan Dokumen menurut jumlah dokumen yang Diterima. Di Calon Murid, Terbayar dan Persen menurut jumlah terbayar, Syarat menurut urutan Memenuhi, Dikecualikan, Sudah membayar sebagian, Belum membayar, dan Periode menurut tanggal mulai tahun ajaran tujuannya.
  - Tingkat menurut urutan tingkat, Usia menurut tanggal lahir, Aksi log menurut label yang tampil, dan angka Kenaikan Kelas menurut angka yang tampil. Baris tanpa nilai (misalnya murid belum ditempatkan) ada di akhir.
  - Tanpa urut: Penerima, Jenis Email, dan Alasan Gagal di Email Gagal (tersimpan di dalam isi antrean), serta Keterangan di Log Aktivitas (teks bebas, cukup dicari).
- **Jendela mengambang** tetap dipakai untuk tambah, ubah, dan lihat data yang sedikit. Lebarnya mengikuti isi: konfirmasi tanpa isian selebar md (28rem), isian satu kolom selebar lg (32rem, bawaan panel), isian berbagian dua kolom selebar 2xl (Tahun Ajaran, detail Log Aktivitas), dan tabel isian atau kotak centang izin selebar 4xl (Atur Kenaikan, Peran dengan bagian modul berjajar dua kolom).
- **Dropdown** panel staf memakai tampilan panel yang sama (bukan bawaan peramban), dan daftarnya langsung tampil saat diklik. Daftar diambil saat diklik, bukan saat halaman dibuka. Isian berdata banyak (murid, pembayar, tagihan, akun, wali menunggak) menampilkan paling banyak 50, dan mengetik mencari seluruh data di server. Yang tetap diketik dengan teks petunjuk: desa bila kecamatan belum dipilih, dan kabupaten se-Indonesia di Pengaturan. Portal wali dan formulir PPDB memakai dropdown buatan sendiri yang tampilannya sama (Task 14.4, lihat Pola isian di bawah), bukan bawaan ponsel. Dropdown polos yang tersisa di panel (saringan grafik, bulan Absensi Saya, tahun Impor Murid, jumlah baris tabel) digayakan lewat CSS, sehingga di peramban yang belum mendukungnya tampil bawaan.
- **Rute tab asal** (Task 14.6): halaman rincian yang dibuka dari tabel bertab (Pendaftaran, Calon Murid, Murid, Surat, Pembayaran) memuat tab asalnya sebagai satu rute yang dapat diklik, misalnya "Beranda / PPDB / Pendaftaran / Perlu Diperiksa / Kayla Maharani Siregar". Tab itu menuju daftar dengan tab, pencarian, filter, urutan, dan nomor halaman seperti sebelum baris diklik; keadaan itu dibawa di parameter `dari` pada tautan baris (`App\Filament\Support\TabAsal`) dan dipakai halaman rincian lewat trait `DenganTabAsal`. Tanpa parameter itu (notifikasi, tautan langsung), tab diturunkan dari status data, dan setelah aksi yang mengubah status rutenya tetap menunjuk tab asal. Daftar bertab baru yang barisnya membuka halaman rincian wajib memakai `TabAsal::tautan()` di tautan barisnya.
- **Tombol aksi di kartu** (Task 14.5, acuan demo shadcn yang kartu judulnya hanya berisi judul dan rute): di panel staf, kartu judul halaman tidak pernah memuat tombol. Tombol aksi halaman dipasang di kartu yang dikenai aksinya. Halaman memakai trait `App\Filament\Support\DenganAksiDiKartu` (aksi tetap didaftarkan lewat `getHeaderActions()`, sehingga izin, jendela konfirmasi, dan tesnya tidak berubah) dan menaruh `<x-aksi-kartu />` (atau `AksiKartu::bilah()` di `afterHeader()` Section skema) di kepala kartunya. Penyusunnya `AksiKartu::susun()`: paling banyak dua tombol terlihat, yaitu tombol utama (`data-telaga-utama`, selalu paling depan) dan satu tombol kedua, sisanya di menu ⋯, dan aksi berbahaya (berwarna `danger`) selalu di menu itu, paling bawah. Aksi bertanda `AksiKartu::TANPA_TOMBOL` (Unggah Foto) dipicu dari elemen lain dan tidak diberi tombol. Letak tiap halaman: kepala profil (Lihat Murid, Lihat Pegawai, Periksa Pendaftaran); kepala kartu Rincian (Lihat Surat); bawah formulir bersama Simpan (Ubah Berita: Simpan dan Terbitkan); kepala kartu Absensi Saya per Bulan (Absen Saya: Pengajuan Ketidakhadiran); di atas daftar murid (Pengisian Rapor: PDF Kelas dan Ajukan Semua); di atas pratinjau latar (Tampilan Rapor: Contoh Rapor); kepala kartu laporan (Laporan Kas, Laporan Tabungan, Rekap Absensi, Absensi Pegawai: Excel dan PDF); kepala kartu Berkas Impor (Unduh Template di tiga halaman impor); kartu Data Akun (Profil, dengan foto di kartu Data Kepegawaian); kartu status (Isi Rapor); kartu Buku Induk, kartu Template Word (Ubah Jenis Surat: Unduh Template dan Hapus Template), dan footer kartu isian (Lihat Situs di Isi Halaman). Tanda Tangan & Stempel: tiap kartu punya tombol Ganti dan ikon Hapus di kepalanya, atau tombol Unggah di tengah kartu bila belum ada gambar. Tabel di tab profil yang punya tombol di kepala kartunya (tab Keringanan) memakai mode bilah ikon `Datatable::pada()`: judul kartu, ikon cari, atur kolom, dan tombol dalam satu baris, tanpa baris kedua yang hanya berisi kotak cari.
- **Tombol halaman di ponsel** (di bawah 640 px, `resources/js/bilah-aksi.js`, Task 12.22 dan 14.5): tombol aksi halaman pindah ke bilah yang menempel di bawah layar, tanpa menutupi isi dan footer; laptop tidak berubah, dan tombol Simpan di formulir tidak termasuk. Sumbernya deretan datar `.telaga-aksi-kartu-ponsel` yang disisipkan `<x-aksi-kartu>` di samping deretan layar lebar (CSS menyembunyikan salah satunya menurut lebar layar); halaman lama tanpa kartu masih memakai `.fi-header-actions-ctn`. Satu atau dua tombol selebar bilah, berdampingan bila teksnya pendek dan bertumpuk bila panjang. Tiga tombol atau lebih menjadi satu tombol utama dan tombol ⋯ yang membuka daftar dari bawah layar, aksi berbahaya berwarna merah di paling bawah. Tombol utama ditandai `data-telaga-utama` (Ubah Biodata, Ubah Pegawai, Terima Pendaftaran, Ajukan ke Kepala RA, Setujui); tanpa tanda, tombol berwarna utama yang pertama. Profil tidak punya tombol utama, jadi semua tombolnya ada di balik "Kelola Akun". Bilah kartu tetap tampil walau halamannya punya tabel berbilah alat.
- **Pratinjau** (`x-pratinjau`, Task 12.19, diubah Task 14.2): di layar 1024 px ke atas (laptop; panel 20 rem, mulai 1280 px selebar 31 rem) berupa panel di kanan isian yang menempel saat digulir dan dapat disembunyikan; di layar lebih sempit (tablet dan ponsel) berupa tombol melayang yang membuka pratinjau satu layar penuh. Pratinjau tidak menyimpan apa pun, bertanda "Belum disimpan" bila ada perubahan, dan izinnya sama dengan halaman isiannya (diperiksa di server). Pengumuman tidak diberi pratinjau karena hanya teks pendek. Surat tidak diberi pratinjau sejak dibuat di Word (Task 14.31); gantinya, Jenis Surat dan Buat Surat menampilkan kartu **Penanda** di kanan isian (di bawahnya di layar sempit): penanda `${…}` dikelompokkan (Diisi saat terbit, Data sekolah, Data murid atau Data pegawai) dengan tombol salin berikon Lucide yang berubah menjadi centang sesaat, serta tautan Unduh Contoh Template. Halaman Lihat Surat menampilkan kartu Penanda di Berkas: penanda yang ditemukan di berkas beserta keterangan kapan diisi. Rapor lewat tombol, bukan langsung berubah, karena PDF-nya perlu sekitar 2 detik: tombol Lihat Contoh Rapor di Template Rapor, Daftar Isian Rapor, Tampilan Rapor, dan Butir Hafalan membuka contoh PDF menurut tahun ajaran (dan kelompok untuk hafalan) yang dipilih, dengan template, latar, dan logo yang berlaku serta anak karangan bertanda CONTOH (izin `rapor.atur`). Di Isi Rapor, tombol Pratinjau menyimpan draf lebih dulu lalu membuka PDF; untuk rapor yang tidak dapat diubah, hanya membuka PDF. Isi Halaman dan form berita: panel menampilkan halaman publik seperti yang dilihat pengunjung, selebar panel (jadi bertata letak ponsel), mengikuti ketikan tanpa menyimpan, termasuk berita yang masih Draf; tautan dan tombol di dalamnya mati dan petanya diganti keterangan. Di Isi Halaman, halaman bergulir ke bagian milik tab yang dibuka dan memberinya bingkai beserta namanya, dan bagian yang masih kosong ditandai "Belum tampil karena belum diisi." (tanda ini hanya ada di pratinjau). Tab Isi Halaman ada sepuluh: Pembuka (termasuk foto pembuka, karya anak, dan fakta sekolah), Profil, Program Kelas, Kegiatan Belajar, Sehari di Sekolah, Pembiasaan Islami, Fasilitas, Info PPDB, Kontak, serta Berita, Galeri, dan Kaki Halaman.

### Warna sekolah (landing page)
Diambil langsung dari logo baru RA Al Kautsar, bukan dari kode warna yang tercetak di gambar pratinjau logo.

| Nama | Terang | Gelap | Dipakai untuk |
|---|---|---|---|
| Hijau kubah | `#0A4D37` | `#1E7A58` (latar), `#8FD3B1` (teks) | Warna utama, bagian Profil dan Kontak |
| Emas bintang | `#A47A0A` | `#D9AE3F` | Hiasan dan bingkai. Untuk teks kecil dipakai `#7A5A05` agar kontrasnya cukup. |
| Krem | `#F6ECCF` | `#16261F` | Latar bagian |
| Latar | `#FBF6E9` | `#0F1B16` | Latar halaman |

### Huruf
- Plus Jakarta Sans untuk semua bagian, disimpan di server sendiri (tidak memuat dari Google Fonts).
- Alasan: dirancang studio huruf Indonesia, berlisensi terbuka, bentuknya bulat terbuka sehingga ramah tanpa kesan kekanak-kanakan, dan angkanya rapi untuk nominal rupiah.
- Nominal uang memakai angka sama lebar (`tabular-nums`) agar sejajar di tabel.
- Tanggal yang dibaca pengguna (tabel, pesan, peringatan, notifikasi, log) ditulis `dd/mm/yyyy`, misalnya 08/07/2027.
- **Pola isian (Task 14.4)**: satu pola per jenis isian, di panel staf, portal wali, dan formulir PPDB. Semuanya hanya kemudahan pengguna, server tetap memeriksa ulang. Perilakunya di `resources/js/isian.js`, gayanya di `resources/css/telaga/isian.css`.
  - **Angka saja**: huruf tidak dapat diketik dan yang ditempel dibersihkan (`0812-3456` menjadi `08123456`, nol di depan dipertahankan), papan angka di ponsel. Daftar: NIK, Nomor KK, NISN, NIS, Nomor HP, NUPTK, NPSN, NSM, RT, RW, kode pos, dan nomor rekening. Portal dan PPDB memakai `<x-isian angka>`; panel memakai `->inputMode('numeric')` pada `TextInput` (JavaScript membuang huruf dari isian berinputmode numeric di dalam `.fi-input-wrp`). WhatsApp sekolah di Pengaturan dan Isi Halaman juga angka saja (9 sampai 14 digit); tanda baca ditambahkan saat tampil lewat `FormatNomorTelepon` (`0851-1950-0027`). Sekolah tidak punya isian telepon terpisah.
  - **Nominal rupiah**: kotak teks bertitik ribuan (`150.000`) tanpa spinner, nilai yang disimpan bilangan bulat. Portal memakai `<x-isian.nominal>`; panel memakai `->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)` (`App\Filament\Support\Nominal`), dan batas `minValue`/`maxValue` diperiksa di peramban dengan pesan "Nominal minimal Rp1.". Isian rupiah baru di panel wajib memakai pola itu (`IsianBersamaTest` memeriksanya).
  - **Isian `type="number"` lain** (kuota, jumlah, jam): spinner disembunyikan dan gulir mouse tidak mengubah nilainya, lewat satu aturan global.
  - **Dropdown**: buatan sendiri di semua perangkat. Panel staf memakai `App\Filament\Forms\Select` (turunan Select Filament); portal dan PPDB memakai `<x-isian.pilihan>` (Alpine `pilihanTelaga`, `<select>` aslinya tetap tersembunyi sebagai sumber nilai). Sudut bulat, panah berjarak dari tepi, daftar selebar kotak, membuka ke atas bila ruang bawah sempit, kotak cari untuk daftar lebih dari 8 pilihan, papan ketik (panah, Home, End, Enter, Escape, huruf pertama) dan peran listbox untuk pembaca layar. **Tidak ada tombol ×**: isian opsional diberi baris pertama "Tidak dipilih" untuk mengosongkan pilihan, isian wajib tidak punya baris itu. Pilihan bulan dan tahun di dalam Kalender Telaga masih `<select>` bawaan peramban.
  - **Tempat Lahir**: kotak ketik dengan saran kota (`data-saran-kota` pada isian teks), bukan `<datalist>`. Daftar kota diambil dari satu berkas statis `public/data/kota.json` (dibuat `php artisan telaga:buat-daftar-kota` dari data wilayah, dijalankan ulang setelah data wilayah diperbarui) dan baru dimuat saat isian disentuh. Mengetik menyaring (yang diawali ketikan lebih dulu), kota lain boleh diketik sendiri. Dipakai di PPDB (anak dan orang tua), Data Tambahan wali, form Murid, dan form Pegawai.
- **Kalender bulanan (Task 14.19)**: satu tampilan bulan, `<x-kalender-bulan>` (`resources/views/components/kalender-bulan.blade.php`, perilaku Alpine `resources/js/kalender-bulan.js`, gaya `resources/css/telaga/kalender-bulan.css`), terpisah dari pemilih tanggal di bawah. Dipakai di Hari Libur (tab Kalender dan Daftar, klik tanggal kosong membuka Tambah dengan tanggal terisi), Belum Diisi (angka jumlah kelas per tanggal), Absen Saya, jendela Kalender per pegawai di Rekap Bulanan, dan Absensi portal wali (`KalenderAnak`, Task 14.25). Isi satu bulan dikirim sekali dan memilih tanggal hanya mengubah keadaan Alpine; pindah bulan memanggil `geserBulan()` (trait `DenganKalenderBulan`) dengan satu kueri per sumber data. Isi sel disusun `App\Support\Kalender\KalenderLibur`, `KalenderBelumDiisi`, `KalenderPegawai`, dan `KalenderAnak`, kartu keterangan per tanggal berupa tampilan Blade di `resources/views/filament/absensi/kalender/`. Huruf: H hijau, jenis ketidakhadiran pegawai berhuruf pertama namanya berwarna biru (Sakit S, Izin I, Cuti C), tanpa keterangan "–" merah, libur "L" ungu, belum diisi bergaris putus-putus, titik kuning menandai terlambat atau pulang cepat. Halaman bertabel yang menyembunyikan tabelnya di tampilan Kalender wajib memasang `<x-filament-actions::modals />` sendiri.
- **Isian tanggal (Kalender Telaga, Task 14.3)**: satu pemilih tanggal untuk panel staf, portal wali, dan formulir PPDB, bukan isian `type="date"` bawaan peramban dan bukan `DatePicker` bawaan Filament. Di panel dipakai `App\Filament\Forms\DatePicker` (menimpa tampilan Filament), di portal dan PPDB `<x-isian jenis="date">`; keduanya menggambar `<x-kalender>` (`resources/views/components/kalender.blade.php`, perilaku `resources/js/kalender.js`, gaya `resources/css/telaga/kalender.css`). Isian diketik `dd/mm/yyyy` (garis miring muncul sendiri, hanya angka) atau dipilih dari kalender lewat ikon di kanan; format yang salah ditolak dengan pesan Indonesia. Kalender: pekan mulai Senin, bulan dan tahun berupa pilihan, hari di luar batas (`minDate`, `maxDate`) pudar dan tidak dapat diklik, pintasan Hapus dan Hari ini. Di bawah 640 px kalender muncul sebagai lembar dari bawah. Papan ketik: panah bawah membuka, panah dan Home, End, PageUp, PageDown menggeser hari atau bulan (Shift untuk tahun), Enter memilih, Escape menutup. **Tanggal selesai** dibatasi tanggal mulai langsung di peramban tanpa ke server: di panel `->tidakSebelum('tanggal_mulai')` (juga memasang aturan `afterOrEqual` di server), di portal atribut `sesudah="<jalur wire:model tanggal mulai>"`; bila tanggal mulai diubah melewati tanggal selesai, tanggal selesai dikosongkan. Isian tanggal baru wajib memakai keduanya, dan `KalenderTelagaTest` menjaga agar tidak ada yang kembali ke bawaan.

### Ikon
- **Panel staf:** Lucide (gaya shadcn) lewat paket `mallardduck/blade-lucide-icons`, ditulis `lucide-nama`. Ikon internal Filament (panah, silang, cari) tetap Heroicons.
- **Logo sementara:** logo RA Al Kautsar (`public/images/logo-ra.png`, latar transparan) dipakai sebagai logo sistem, ikon sidebar ciut, favicon (`favicon.ico`, `favicon-32.png`), dan ikon layar beranda ponsel (`apple-touch-icon.png`) sampai logo sistem selesai dibuat. Logo yang diunggah di Pengaturan menggantikannya.
- **Portal wali:** Heroicons versi garis. Bila hasil tampilan portal wali kurang bagus, seluruh portal beralih ke gaya dan ikon panel staf.
- Ikon hanya dipakai jika membantu mengenali menu atau tindakan. Tidak ada emoji di tampilan.

### Ciri lengkung
- Bentuk pintu lengkung dari logo menjadi ciri yang diulang, dipakai hemat: kartu terpenting di beranda wali, bingkai foto di landing page, dan gambar tampilan kosong.
- Sudut biasa memakai tiga ukuran: 8 px (label), 10–12 px (tombol, isian), 16–20 px (kartu).

### Penulisan teks
- **Kapital di tiap kata** (Title Case) untuk judul halaman, butir dan kelompok menu, judul bagian, judul kolom tabel, label isian, label tombol atau tautan, dan judul dialog. Kata hubung dan kata depan tetap huruf kecil kecuali di awal: dan, atau, di, ke, dari, yang, untuk, dengan, pada, dalam, oleh, serta, tanpa, per. Berlaku juga untuk portal wali dan formulir PPDB. Contoh: "Akun Staf", "Peran dan Izin", "Email atau Username", "Lupa Kata Sandi?", "Tambah Akun Staf", "Hapus Peran Guru?".
- **Huruf kapital biasa** (gaya kalimat) untuk yang lain: pesan galat dan pemberitahuan, teks petunjuk, keterangan, isi tampilan kosong, nilai status ("Belum aktif"), isi tabel, dan kalimat di landing page.
- Singkatan tetap huruf besar semua (NUPTK, NPSN, HP, IP). Nama sendiri mengikuti penulisannya (WhatsApp).

## 3. Mode gelap
- Ada tombol mode gelap di panel staf, portal wali, dan landing page.
- Bawaannya mengikuti setelan perangkat. Pilihan pengguna disimpan di peramban.
- Setiap warna punya pasangan gelap (tabel di bagian 2), dan kedua tema harus lolos kontras yang sama.

## 4. Aksesibilitas dan keadaan halaman
- Kontras teks minimal 4,5:1 (WCAG AA), dicek dengan alat pengecek kontras saat coding.
- Area sentuh tombol dan tautan minimal 44 × 44 px.
- Semua tindakan dapat dilakukan dengan papan ketik, dengan tanda fokus yang terlihat.
- Setiap isian punya label. Pesan galat ditulis di bawah isiannya dan menjelaskan cara memperbaikinya.
- **Validasi isian dilakukan di dua tempat.** Di peramban, isian diperiksa langsung saat diketik dan saat ditinggalkan, dengan pesan berbahasa Indonesia di bawah isiannya. Pesan baru tampil setelah isian diubah lalu ditinggalkan, atau saat formulir dikirim, sehingga isian yang hanya dilewati (misalnya isian autofocus saat latar atau sakelar mode diklik) tidak langsung merah, dan formulir tidak terkirim selama masih ada isian yang salah. Isian angka (NIK, Nomor KK, Nomor HP) menolak huruf sejak diketik dan memunculkan papan angka di ponsel. Di server, aturan yang sama selalu diperiksa ulang, karena pemeriksaan di peramban hanya memudahkan pengguna dan dapat dilewati. Format setiap data ada di bagian Tipe data `docs/database.md`.
- Setiap isian yang wajib, bertipe email atau tanggal, atau punya batas (panjang, pola, rentang, ukuran dan format berkas, nominal) diperiksa di peramban dengan pesan berbahasa Indonesia, bukan pesan bawaan peramban. Di portal wali dan halaman publik, aturan ditulis sebagai atribut komponen isian (bagian 10), dan isian yang sering dipakai punya komponen siap pakai, misalnya `x-isian.nik` dan `x-isian.no-hp`. Di panel staf, aturan yang sama dipasang pada isian Filament lewat `App\Filament\Support\ValidasiPeramban`. Pesan Indonesia ditulis sekali di `resources/js/validasi.js`. Setiap isian baru yang punya aturan di server wajib mendapat aturan yang sama di peramban.
- Setiap daftar punya tampilan kosong, tampilan saat memuat, dan tampilan galat.
- Halaman galat (403, 404, 419, 500, dan lainnya) berbahasa Indonesia, mengikuti mode terang atau gelap, dan punya tombol Kembali serta Kembali ke halaman awal (`resources/views/errors/minimal.blade.php`, tanpa Vite).
- Tombol yang sedang diproses berganti tulisan, misalnya "Menyimpan...", dan tidak dapat ditekan dua kali.
- **Notifikasi** (Task 14.2): semua notifikasi hilang sendiri dan punya tombol tutup. Sukses 6 detik (bawaan Filament), gagal dan peringatan 10 detik, dan toast portal wali 5 detik (galat 10 detik). Notifikasi berisi daftar rinci yang perlu dibaca pelan atau disalin (impor ditolak, murid atau tagihan yang dilewati, pencairan sebagian gagal, tautan aktivasi) tetap terbuka sampai ditutup. Notifikasi gagal dan peringatan di panel staf dibuat lewat `App\Filament\Support\Notifikasi` (`gagal()`, `peringatan()`, `lama()`, `rinci()`), bukan `Notification::make()->danger()` atau `->persistent()` langsung; `NotifikasiAturanTest` menjaganya.
- **Hitung mundur** (Task 14.2): pesan "Coba lagi dalam N detik" atau "N menit" dari server dihitung mundur di peramban tanpa permintaan ke server (`resources/js/hitung-mundur.js`), dan berganti "Waktu tunggu selesai. Silakan coba lagi." saat habis. Bunyi pesan baru harus tetap memakai pola "Coba lagi dalam N detik|menit".
- **Tombol salin** (Task 14.2): `resources/js/salin.js` memasang pengganti `navigator.clipboard.writeText` bila peramban tidak menyediakannya (halaman HTTP biasa), sehingga semua tombol salin berjalan di lingkungan lokal.

## 5. Animasi

### Umum
Animasi hanya untuk memberi tahu bahwa sesuatu berubah.

| Tempat | Animasi | Durasi |
|---|---|---|
| Tombol, tautan, baris tabel | Warna berubah halus | 150 ms |
| Dialog, panel, menu lonceng | Pudar dan sedikit bergeser | 200 ms |
| Halaman (panel staf) | Tiap blok masuk bergantian: pudar, kabur 8 px ke tajam, naik 10 px. Selang 60 ms antarblok (maksimal 6 blok) | 500 ms |
| Pindah halaman (panel staf) | Tanpa muat ulang (mode SPA): hanya isi berganti, sidebar tetap. Bilah progres 3 px berwarna utama di tepi atas | menyesuaikan |
| Menu tiga titik, tooltip | Menu masuk 100 ms, butirnya bergantian (pudar, kabur 2 px, turun 4 px, selang 25 ms). Tooltip muncul pudar | 100 sampai 200 ms |
| Sorotan menu sidebar | Dua latar yang meluncur: sorotan hover berpindah dari butir ke butir yang disorot, dan latar butir aktif meluncur dari butir halaman sebelumnya ke butir halaman baru saat pindah halaman | 280 sampai 320 ms |
| Spinner pindah halaman | Cincin kecil berputar di tengah atas selama halaman berpindah (muncul bila lebih dari 150 ms) | 400 ms per putaran |
| Ikon aksi baris | Warna latar dan ikon berubah halus saat disorot, mengecil sedikit saat ditekan | 150 ms |
| Baris tabel (panel staf) | Muncul berurutan, selang 45 ms antarbaris | 400 ms |
| Ikon menu sidebar | Digambar ulang saat disorot atau difokus. Hanya ikon varian garis | 800 ms |
| Ganti mode terang dan gelap | Lingkaran membesar dari tombol sakelar (View Transitions API). Tanpa dukungan peramban, mode berganti langsung | 550 ms |
| Pesan berhasil atau gagal | Masuk dari pojok, hilang sendiri setelah beberapa detik | 200 ms |
| Tanya jawab yang dibuka | Membuka dan menutup halus | 300 ms |
| Isian yang salah | Bergetar singkat sekali | 300 ms |
| Grafik | Garis terbuka dari kiri, batang tumbuh dari dasar, angka muncul pudar saat kolom disorot | 150 sampai 700 ms |

- **Aturan berjalan:** setiap tombol atau aksi baru yang mungkin dianimasikan wajib diberi animasi, dengan acuan dashboard shadcn (`https://demos.shadcndashboard.dev/`). Gaya dan gerak ditiru, kodenya tidak disalin.
- Tidak dipakai: elemen melayang, parallax, preloader, kursor khusus, dan animasi yang berulang tanpa henti di panel staf dan portal wali.
- Jika perangkat memakai setelan "kurangi gerakan", semua animasi dimatikan atau dikurangi: transisi lingkaran diganti perubahan langsung dan latar air halaman masuk menjadi satu bingkai diam tanpa riak.

### Halaman masuk dan sejenisnya
Berlaku untuk Masuk, Lupa Kata Sandi, Buat Kata Sandi Baru, Aktivasi Akun, dan Konfirmasi Email, dan Daftar PPDB (kerangka `components/layouts/masuk.blade.php`).
- Layar penuh berlatar air (shader WebGL2 di `resources/js/gradien.js`, dipilih pemilik projek 2026-12-03): gradien krem, hijau telaga, dan jingga lembut yang mengalir, tampil seperti dilihat lewat permukaan telaga yang disimulasikan, dengan kilau dan pola cahaya tipis. Kursor meninggalkan jejak gelombang, klik atau sentuhan menjatuhkan tetes yang riaknya menyebar dan memantul, dan sesekali ada gerimis kecil. Warnanya mengikuti mode terang atau gelap.
- Isi berada di kartu kaca (setengah tembus pandang dengan kabur) yang naik pelan saat halaman dibuka. Tidak ada logo atau sakelar di pojok layar.
- Kepala kartu (`<x-masuk.kepala />`): logo yang menaut ke landing page, "Selamat Datang di <nama aplikasi> <nama sekolah>" (dari Pengaturan), kepanjangan aplikasi dalam teks kecil (`kepanjangan_aplikasi`, bawaan "Teknologi Layanan Akademik & Guru Al Kautsar"), lalu judul halaman. Kartu Daftar PPDB tidak memuat keterangan periode, syarat, atau daftar dokumen (sudah ada di landing page); pesan status tetap.
- Mode terang atau gelap mengikuti pengaturan perangkat, tanpa sakelar, dan berganti saat pengaturan perangkat berganti (pilihan mode panel yang tersimpan di peramban tidak dipakai di sini). Widget Turnstile mengikuti mode itu.
- Tombol di halaman ini bergaya landing page (tebal, timbul, naik saat disorot, turun saat ditekan) lewat selektor `.latar-masuk .tombol-telaga` di `resources/css/app.css`; tombol di tempat lain tidak berubah. Isian tidak diubah.
- Bila perangkat tidak sanggup menyimulasikan air, gradiennya saja yang mengalir tanpa riak. Bila WebGL2 tidak tersedia, gradien CSS di `.latar-masuk` tetap tampil. Gambar dibuat setengah resolusi, air disimulasikan di kisi kecil (lebar 256), dan semuanya berhenti saat tab tersembunyi.

### Landing page
Mengikuti contoh desain yang disetujui pemilik projek pada 2026-12-08 (https://claude.ai/artifact/3dbZY2raaKcSKxYcueGdAs). Momen khasnya:

1. **Dua maskot:** anak berpeci dan anak berkerudung berseragam batik, berganti pose di tiap bagian (melambai, hore, menunjuk, berdoa, memegang Al-Qur'an). Badannya bernapas pelan dan tangannya bergerak.
2. **Gerbang lengkung:** foto pembuka di bingkai lengkung hijau dan emas dengan bintang berkerlip di puncaknya, membesar sekali saat halaman dibuka. Kedua maskot masuk dari kiri dan kanan. Selama foto pembuka belum diunggah, gerbang berisi ilustrasi tampak depan sekolah.
3. **Karya anak:** gambar asli murid yang dipindai ditempel berselotip di sekitar gerbang, melayang pelan, dan membesar saat disorot. Selama belum ada unggahan, yang tampil empat gambar krayon contoh dari contoh desain (keputusan pemilik projek, 2026-12-08).
4. **Kata berganti di judul:** "Tempat anak *belajar / bermain / mengaji / bertumbuh* dengan gembira". Daftar katanya diisi Operator.
5. **Muncul saat digulir:** setiap blok memudar masuk sekali saat terlihat (naik, dari kiri, dari kanan, membesar, atau meletup), dan isi daftar muncul bergantian. Judul bagian naik per kata. Memakai sedikit JavaScript (IntersectionObserver). Tanpa JavaScript, semua isi tetap tampil.
6. **Ombak** sebagai pembatas antarbagian yang warnanya berbeda.
7. **Matahari di jadwal sehari:** matahari bergerak melengkung mengikuti jam kegiatan yang disorot, diketuk, atau difokus.
8. **Galeri polaroid yang bergeser terus.** Syaratnya:
   - berhenti saat disentuh, saat kursor di atasnya, atau saat salah satu foto mendapat fokus papan ketik. Tanpa tombol Jeda (keputusan pemilik projek, 2026-12-08), sehingga di ponsel galeri hanya berhenti selama disentuh;
   - salinan foto untuk efek berulang disembunyikan dari pembaca layar;
   - jika "kurangi gerakan" aktif, galeri menjadi deretan biasa yang dapat digeser dengan jari.
9. **Fakta nyata** (misalnya tahun berdiri dan jumlah guru) diisi Operator. Angka naik dari nol satu kali. Bagian ini tidak tampil jika kosong.

Lainnya:
- Tombol tebal bergaya timbul: turun saat ditekan, naik sedikit saat disorot. Kartu terangkat atau sedikit miring saat disorot.
- Bilah atas menempel di atas layar, bersembunyi saat digulir ke bawah, dan muncul lagi saat digulir ke atas atau mendapat fokus.
- Tanya jawab PPDB membuka dan menutup. Sakelar mode gelap bergaya matahari dan bulan.
- Di laptop, setiap bagian kira-kira setinggi layar. Di ponsel, kartu yang berderet (program, kegiatan, pembiasaan, fasilitas) digeser ke samping dengan petunjuk geser.
- Jika "kurangi gerakan" aktif, semua animasi dan transisi dimatikan, dan isi langsung tampil.

Batas beban landing page: JavaScript tambahan di luar Livewire dan Alpine paling banyak 10 KB. Tidak memakai GSAP, Lenis, WebGL, video latar, atau pustaka animasi React. Maskot dan ilustrasi berupa SVG di dalam halaman, tanpa berkas gambar tambahan. WebGL hanya dipakai di halaman masuk dan sejenisnya, yang tidak memuat landing page.

## 6. Menu

### Panel staf
Menu dikelompokkan per modul. Menu yang tidak berhak dibuka tidak ditampilkan (bagian 1 `docs/alur-dan-aturan.md`).

- **Sidebar** berlabel, dapat diciutkan ke ikon lewat tombol di pojok kiri bilah atas kartu isi. Saat diciutkan, nama menu muncul sebagai tooltip saat disorot atau difokus. Di ponsel, sidebar menjadi laci.
- **Bilah atas** (di dalam kartu isi): tombol sidebar, lalu di kanan lencana tahun ajaran Aktif (`TA 2026/2027 · Ganjil`, hanya tampilan tanpa pemilih atau saringan; layar sempit hanya `2026/2027`; tanpa tahun Aktif tampil "Belum ada tahun aktif" bernada peringatan), sakelar mode (satu tombol matahari atau bulan), lonceng notifikasi, dan avatar menu akun. Logo dan nama aplikasi ada di kepala sidebar. Menu akun (avatar dengan Profil, Portal Wali, keluar) ada di bilah atas, di samping lonceng. Akun staf yang belum berperan Wali melihat "Daftarkan Anak ke RA" (membuka formulir PPDB) sebagai ganti Portal Wali, selama ada periode PPDB yang Dibuka. Tidak ada kotak cari global.
- **Sub-halaman kelompok** menjadi tab di bawah judul halaman (bagian 2).

| Kelompok | Menu |
|---|---|
| (tanpa kelompok) | Beranda, Absen Saya |
| Kesiswaan | Tahun Ajaran dan Kelas, Murid, Kelengkapan Data, Akun Wali, Impor Murid, PPDB |
| Keuangan | Tagihan, Pembayaran, Kas, Tabungan, Laporan Keuangan |
| Absensi | Absensi Kelas, Belum Diisi, Hari Libur, Pengajuan Izin (murid), Rekap Absensi, Absensi Pegawai, Pengajuan Ketidakhadiran, Perangkat Absensi (Admin), Layar Absen Kartu (hanya akun perangkat) |
| Rapor | Pengisian Rapor, Persetujuan Rapor (Kepala RA), Kokurikuler Kelas, Foto Kegiatan, Jadwal Rapor (Operator), Pengukuran Tumbuh Kembang, Template Rapor, Daftar Isian Rapor, dan Latar dan Logo Rapor (Admin, Operator, Kepala RA), Butir Hafalan (sama), Rapor Hafalan (diisi Guru Qiraati), Persetujuan Hafalan (Kepala RA), Pemeriksaan Kesehatan (diisi wali kelas), Buku Induk (Admin, Operator, Kepala RA) |
| Komunikasi | Pengumuman, Surat |
| Kepegawaian | Pegawai (sebelumnya Profil Pegawai, Task 11.12) |
| Situs Sekolah | Isi Halaman, Berita, Galeri |
| Sistem | Manajemen Akun, Manajemen Peran, Pengaturan, Tanda Tangan & Stempel, Log Aktivitas, Email Gagal |

- Tahun Ajaran dan Kelas berisi tab Tahun Ajaran, Kelas, dan Penugasan Guru. Tagihan berisi tab Daftar Tagihan, Tagihan Massal, Jenis Tagihan, Keringanan, dan Impor Tunggakan. Laporan Keuangan berisi tab Rekap Tunggakan, Laporan Kas, Laporan Tabungan, dan Rekap Keringanan. Pembayaran berisi tab Daftar Pembayaran dan Pengembalian. Kas berisi tab Ringkasan, Catatan Kas, Mutasi Akun, Akun Kas, dan Kategori. Tabungan berisi tab Saldo Tabungan, Setoran, Catat Setoran Kelas, Pembagian Akhir Tahun, dan Impor Saldo Awal. Verifikasi Pembayaran dibuka dari aksi Periksa atau dari notifikasi bukti transfer baru. PPDB berisi tab Pendaftaran, Calon Murid, Periode, dan Jenis Dokumen. Surat berisi tab Surat Keluar dan Jenis Surat. Periksa Pendaftaran dibuka dari aksi Periksa atau dari notifikasi formulir PPDB baru dan NIK ganda.
- Daftar Tagihan punya tab Semua, Tunggakan (lewat jatuh tempo dan belum lunas, yang paling lama di atas), lalu satu tab per status, masing-masing berjumlah. Di semua tab, jatuh tempo yang lewat dan belum lunas ditulis merah dengan keterangan "lewat N hari".

Menu yang tampil dengan izin bawaan:

| Peran | Kelompok yang tampil |
|---|---|
| Operator | Kesiswaan, Tagihan (lihat, keringanan), Absensi murid (semua kelas) dan hari libur, Absensi pegawai (koreksi), Kepegawaian (Pegawai), Rapor (lihat), Komunikasi, Tanda Tangan & Stempel, Situs web |
| Kepala RA | Kesiswaan (Tahun Ajaran dan Kelas, Murid, PPDB untuk dilihat), Laporan keuangan dan menu keuangan lain untuk dilihat, Absensi, Rapor (persetujuan), Pengumuman, Surat (lihat), Tanda Tangan & Stempel, Log aktivitas |
| Bendahara | Murid (lihat), PPDB (lihat), Keuangan |
| Guru | Murid kelas sendiri, Kelengkapan Data (wali kelas), Absensi murid kelas sendiri, Pengajuan ketidakhadiran miliknya, Pengajuan izin murid (wali kelas), Setoran tabungan (wali kelas), Rapor dan pengukuran kelas sendiri, Pengumuman kelas (wali kelas) |
| Admin | Semua menu |

- "Absen saya" dan "Pengajuan Ketidakhadiran" (milik sendiri) tampil untuk akun yang bertanda wajib absen (bagian 10 `docs/alur-dan-aturan.md`). "Absen saya" hanya tampil bila pengaturan Absen dari ponsel pribadi menyala (bawaan mati). Akun perangkat hanya melihat Layar Absen Kartu, tanpa menu lain.
- Lonceng notifikasi ada di bilah atas.

### Portal wali
Satu kerangka untuk ponsel dan PC (`components/layouts/portal.blade.php`, Task 14.24, keputusan kelompok 14).

- **Ponsel (di bawah 1024 px):** bilah atas dan navigasi bawah enam menu: Beranda, Tagihan, Absensi, Rapor, PPDB, Akun. Muat di ponsel 320 px. Pengumuman dan tabungan dibuka dari Beranda. Footer pendek (tahun dan nama sekolah) di atas navigasi bawah.
- **PC (mulai 1024 px):** navigasi bawah berganti sidebar kiri di atas latar krem: Beranda, Tagihan, Absensi, Rapor, Tabungan, Pengumuman, garis, PPDB, Akun, lalu Keluar merah di paling bawah. Isi halaman di dalam kartu membulat seperti panel staf; bilah atas kartu berisi remah roti (menu aktif, lalu judul halaman bila berbeda). Footer panjang di dasar kartu. Halaman yang belum dirancang ulang untuk PC tetap selebar 768 px; halaman yang sudah dirancang memakai `lebar="penuh"`.
- **Kanan bilah atas**, di ponsel dan PC, dari kiri: mode gelap, lonceng notifikasi, chip anak aktif. Tanpa lencana tahun ajaran dan tanpa avatar wali.
- **Chip anak aktif** (`App\Livewire\Portal\PemilihAnak`): inisial dan nama depan di ponsel, ditambah kelas di PC. Membuka daftar anak (inisial, nama lengkap, kelas, tanda "sedang dilihat", dan tombol Profil bila halaman Profil Anak sudah ada): lembar dari bawah di ponsel, menu kecil di bawah chip di PC. Memilih anak memuat ulang halaman yang sama dengan anak baru. Wali satu anak tetap melihat chip; akun tanpa anak tertaut tidak. Daftar anak dibaca sekali per permintaan (`AnakWali`), dipakai bersama bilah atas dan isi halaman.
- **Keluar** ada di dasar sidebar PC dan di dasar halaman Akun ponsel (bukan di bilah atas), dengan konfirmasi "Keluar dari TELAGA?": lembar dari bawah di ponsel, jendela di tengah di PC. Akun yang juga punya peran staf melihat tautan Panel Staf di atas Keluar.
- Pengajuan izin dan sakit ada di menu Absensi.
- Calon wali (akun tanpa anak berstatus Aktif, termasuk wali yang anaknya masih Calon) melihat tiga menu: Beranda, PPDB, dan Akun (keputusan pemilik projek, 2026-12-04), juga di sidebar PC. PPDB menggantikan Tagihan, Absensi, dan Rapor. Akun tanpa peran masuk langsung ke menu PPDB.
- Penanda angka di menu bawah dan sidebar hanya untuk hal yang perlu ditindak wali, berwarna kuning atau merah jika ada tagihan lewat jatuh tempo, dan lebih dari 9 ditulis "9+" (sidebar: lebih dari 99 ditulis "99+"):
  - Tagihan: tagihan belum lunas anak, kecuali yang buktinya menunggu verifikasi.
  - PPDB: pendaftaran Perlu perbaikan, ditambah tagihan yang tidak tampil di menu Tagihan (semua tagihan bagi calon wali, dan biaya pendaftaran anak yang belum menjadi murid bagi wali).
- Wali yang mendaftarkan adik melihat kartu Pendaftaran PPDB di Beranda selama pendaftarannya berstatus Draf, Dikirim, Perlu perbaikan, atau Daftar tunggu (keputusan pemilik projek, 2026-12-04).

## 7. Beranda per peran
Beranda panel staf dan portal wali dibuka dengan kartu sambutan yang sama (`components/sambutan.blade.php`, gaya `resources/css/telaga/sambutan.css`): salam menurut jam (pagi 04.00, siang 11.00, sore 15.00, malam 18.00, zona waktu aplikasi) yang ditulis seperti kalimat biasa ("Selamat pagi"), nama depan, ikon dan warna kartu yang ikut berganti, serta hari, tanggal, dan jam yang berdetak. Portal wali menyapa dengan nama depan akun tanpa "Bu" atau "Pak" karena jenis kelamin tidak disimpan (misalnya "Selamat pagi, Rina"), tanpa pesan pendamping dan tanpa baris peran; di bawah 1024 px kartunya versi pendek (salam dan tanggal, tanpa jam). Di kanan kartu ada ilustrasi SVG buatan sendiri (`sambutan-ilustrasi.blade.php`): matahari atau bulan berpindah posisi menurut waktu, awan melayang, burung (pagi dan siang), bintang (malam), serta siluet masjid di atas bukit yang jendelanya menyala sore dan malam. Semua animasi CSS dan mengikuti pengurangan gerak. Kepala setiap kartu bagian (Section) di panel staf berikon Lucide di samping judul, dengan garis pemisah di bawahnya, seperti kartu di demo. Aturan jamnya ada di `App\Support\Beranda\Sambutan`. Di bawahnya, beranda menampilkan pekerjaan yang menunggu peran itu, bukan deretan kartu angka. Akun yang memegang beberapa peran melihat bagian dari setiap perannya.

| Peran | Isi beranda |
|---|---|
| Wali | Urutan ponsel (Task 14.25): kartu sambutan, kartu tagihan lengkung "Tagihan Aisyah Belum Dibayar" dengan lencana tunggakan berlatar terang (atau "Semua tagihan Aisyah lunas"), grid 2×2 (Kehadiran bulan ini dengan rincian "7 dari 14 hari" dan "1 sakit, 1 alpa, 5 belum diisi", Saldo Tabungan, Rapor, Pengumuman belum dibaca), bagian Pengumuman Terbaru yang selalu tampil (kosong bila belum ada), pengingat Data Tambahan, lalu kartu Pendaftaran PPDB selama ada pendaftaran yang belum selesai. PC: dua kolom (kiri tagihan dan pengumuman, kanan grid, Data Tambahan, dan Pendaftaran), tanpa tabel tagihan. Kartu Data Anak tidak ada; biodata anak ada di Profil Anak |
| Calon wali | Kartu Pendaftaran: pendaftaran terbaru dengan statusnya, atau tombol Daftarkan Anak saat periode Dibuka |
| Bendahara | Bukti transfer yang menunggu verifikasi beserta panel periksa, setoran tabungan belum diterima, SPP bulan berjalan yang belum ditagih (butir kuning berisi jumlah dan nama murid; saat diklik membuka jendela Buat SPP dengan bulan itu terpilih, dan menjadi "Lengkap" bila semua sudah ditagih) |
| Operator | Pendaftaran PPDB yang menunggu pemeriksaan, kelas yang absensinya belum diisi hari ini, pengajuan izin murid yang menunggu, surat draf |
| Kepala RA | Rapor yang menunggu persetujuan, pengajuan ketidakhadiran pegawai yang menunggu, keringanan yang menunggu persetujuan, kehadiran pegawai hari ini, total tunggakan |
| Guru | Absensi kelas hari ini, tombol absen pegawai, pengajuan izin dari wali dan setoran tabungan (wali kelas), keadaan draf rapor |
| Admin | Email gagal, akun staf yang belum aktif |

### Grafik beranda
Keputusan pemilik projek, 2026-12-08: data yang berupa tren dibuat grafik garis; perbandingan kategori dibuat grafik batang. Setiap grafik hanya memuat data yang memang boleh dilihat peran itu, diperiksa di server.

| Grafik | Bentuk | Dilihat | Saringan |
|---|---|---|---|
| Tumbuh kembang (tinggi, berat, lingkar kepala) per anak, dengan garis acuan standar antropometri | Garis | Guru (kelasnya), Operator, Kepala RA, Admin, Wali (anaknya) | Ukuran, rentang waktu |
| Jumlah murid per tahun ajaran | Garis | Admin, Operator, Kepala RA | Kelompok, jenis kelamin |
| Pemasukan dan pengeluaran | Garis | Admin, Bendahara, Kepala RA | Per bulan dalam satu tahun ajaran, atau total per tahun ajaran; akun kas |
| Saldo akun kas pada akhir bulan | Garis | Admin, Bendahara, Kepala RA | Tahun ajaran, akun kas |
| Uang sekolah dan titipan tabungan pada akhir bulan, untuk memperlihatkan bahwa tabungan bukan pemasukan | Batang bertumpuk | Admin, Bendahara, Kepala RA | Tahun ajaran |
| Tunggakan per bulan tagihan | Batang | Admin, Bendahara, Kepala RA | Tahun ajaran, jenis tagihan |
| Kehadiran murid per bulan (persen) | Garis | Admin, Operator, Kepala RA, Guru (kelasnya), Wali (anaknya) | Tahun ajaran, kelas |
| Pendaftar dan yang diterima PPDB per tahun ajaran | Garis | Admin, Operator, Kepala RA | Jalur |
| Rincian pendaftar satu periode: status, formulir masuk per bulan, kuota, biaya penerimaan, jalur, kelompok tujuan, jenis kelamin, usia, kecamatan, riwayat belajar, mengaji, ukuran baju, serta pekerjaan dan penghasilan ayah dan ibu | Batang (formulir masuk: garis) | Admin, Operator, Kepala RA | Periode, jalur |
| Kelengkapan data EMIS | Batang | Admin, Operator | Kelas |
| Kemajuan pengisian rapor per kelas | Batang | Guru (kelasnya), Kepala RA | Semester |
| Saldo tabungan anak | Garis | Wali | Anak, tahun ajaran |
| Tagihan terbayar dan belum | Batang | Wali | Anak, tahun ajaran |

- Semua grafik memakai komponen `x-grafik`. Angka tampil saat disorot atau diketuk dan lengkap di "Lihat Angka".
- Saringan tahun ajaran bawaannya tahun yang Aktif.
- Di portal wali, grafik berada di halaman terkait, bukan di Beranda: kehadiran di menu Absensi, saldo tabungan di halaman Tabungan, tagihan di menu Tagihan, dan tumbuh kembang di menu Rapor (keputusan pemilik projek, 2026-12-08).
- Grafik antartahun baru bermakna setelah ada dua tahun ajaran di sistem. Data tahun lama tidak diketik susulan.

## 8. Daftar halaman

### Halaman publik
| Halaman | Isi |
|---|---|
| Landing page | Bagian 9 |
| Daftar berita dan isi berita | Berita yang terbit, terbaru di atas |
| Login, aktivasi akun, lupa kata sandi | Bagian 3 `docs/alur-dan-aturan.md`. Tampilan: bagian 5 (Halaman masuk dan sejenisnya) |
| Formulir PPDB | Bagian 5 `docs/alur-dan-aturan.md`. Operator yang mengisinya atas nama wali melihat keterangan nama dan email wali, dan kembali ke Periksa Pendaftaran |

### Portal wali
| Halaman | Isi |
|---|---|
| Beranda | Bagian 7 |
| Tagihan | Judul "Tagihan Aisyah" (nama depan anak aktif). Sisa tagihan dan tunggakan, tab Semua, Belum Dibayar, Menunggu Verifikasi, dan Lunas beserta jumlahnya (`?tab=`), daftar tagihan (kartu di ponsel, tabel mulai 1024 px; belum lunas di atas; jatuh tempo yang lewat ditulis merah "lewat N hari") tanpa tombol bayar per baris, riwayat bayar dengan alasan tolak, kuitansi, dan bukti. Satu tombol Unggah Bukti Transfer. Unggah bukti transfer di halaman tersendiri (`/portal/tagihan/unggah`): centang tagihan semua anak, jumlah mengikuti centang, rekening tujuan dipilih dari daftar berisi nama bank, nomor rekening, dan atas nama |
| Absensi | Judul "Absensi Aisyah". Kalender bulanan `<x-kalender-bulan>` (H, S, I, A, Libur, hari belum diisi bergaris putus-putus bertanda "-"; mengetuk tanggal mengganti kartu keterangan), rekap lima kotak (Hadir, Sakit, Izin, Alpa, Belum), pengajuan izin dan sakit beserta pembatalannya, dan grafik. PC: kalender di kiri, rekap dan pengajuan di kanan. Bulan dibatasi dari semester paling awal sampai bulan ini |
| Rapor | Rapor terbit dan unduhan PDF, pengukuran tumbuh kembang |
| Tabungan | Saldo dan mutasi anak terpilih, terbaru di atas, 20 baris per tahap (`/portal/tabungan`, dibuka dari kartu saldo di Beranda) |
| Pengumuman | `/portal/pengumuman` (Task 14.27). PC: daftar di kiri (cuplikan isi, tanda Baru dan Diperbarui) dan isi di kanan (judul, tanggal, pembuat, isi, lampiran lewat rute berkas); ponsel: daftar lalu isi dengan tombol Semua Pengumuman. Tab Semua, Belum Dibaca, Sudah Dibaca beserta jumlahnya. Memilih pengumuman mengambil isi penuhnya lalu menandainya terbaca (lonceng ikut turun); alamat `?baca={id}` dipakai notifikasi dan kartu di Beranda. Menu di sidebar PC selalu ada, juga saat belum ada pengumuman |
| Notifikasi | Daftar notifikasi |
| Data tambahan | Formulir data tambahan untuk EMIS (alur 5), dibuka dari banner pengingat di Beranda atau tombol Data Tambahan Anak di kartu Data Anak. Tombol Gunakan Lokasi Saya dan pin di peta OpenStreetMap untuk koordinat. Bagian wali muncul hanya jika ayah dan ibu sama-sama meninggal atau tidak diketahui. Dapat disimpan sebagian, dan banner hilang setelah semua isian wajib terisi Kartu Dokumen di bagian atas untuk mengunggah KK dan akta selama masih kosong. |
| Akun | Tiga kartu (Task 14.26): Data Akun (nama, email, username, nomor HP, status, keterangan "Nama dan nomor HP diubah oleh sekolah"), Anak Tertaut (menaut ke Profil Anak), dan Keamanan (Ganti Username, Ganti Kata Sandi, Ganti Email, Keluar dari Semua Perangkat). PC: dua kolom. Di ponsel ditutup tautan Panel Staf (akun staf) dan tombol Keluar |
| Profil Anak | `/portal/anak/{murid}`, baca saja, hanya anak tertaut (selain itu 404, termasuk anak yang sudah lulus tetap dapat dibuka). Dibuka dari tombol Profil di chip anak dan daftar Anak Tertaut di Akun. Kepala profil (foto atau inisial, nama, lencana status, NIS, NISN, kelas, usia, jenis kelamin), keterangan "Hubungi sekolah untuk memperbaiki data", lalu lima tab: Biodata, Orang Tua/Wali (kartu Ayah dan Ibu berdampingan di PC), Keterangan Lain, Data Tambahan (lencana kelengkapan dan tombol Ubah Data Tambahan ke halaman Data Tambahan), dan Dokumen (Kartu Keluarga dan akta kelahiran: gambar kecil yang dapat dibesarkan atau kartu PDF, lewat rute berkas privat). Tab keadaan Alpine dengan `?tab=`. Buku Induk tidak ditampilkan ke wali |
| Pendaftaran | Daftar pendaftaran PPDB milik akun (`/portal/pendaftaran`) dengan tombol Daftarkan Anak saat periode Dibuka. Rinciannya (`/portal/pendaftaran/{id}`, hanya pemilik): ringkasan dengan tombol Lanjutkan Mengisi atau Lihat Formulir, catatan perbaikan, status setiap berkas beserta alasan tolak, tagihan pendaftaran dengan tombol Bayar Tagihan Ini, riwayat bayar dengan kuitansi, dan riwayat status. Unggah bukti biaya pendaftaran memakai halaman unggah bukti Tagihan, lalu kembali ke rincian |
| Formulir PPDB | `/ppdb/formulir/baru` dan `/ppdb/formulir/{id}` (Task 14.28). Wali pemilik: kerangka portal, butir PPDB aktif, tautan Kembali ke Daftar Pendaftaran, lencana status dan penanda "Perubahan belum disimpan", pil lompat bagian (A. Identitas Anak, Alamat Anak, B. Ayah, C. Ibu, Wali bila perlu, D. Keterangan Lain, E. Dokumen), bilah Simpan Draf dan Kirim Formulir yang menempel di atas menu bawah (ponsel) atau di dasar kartu isi (PC), dan dialog tiga pilihan (Tetap di Sini, Tinggalkan Tanpa Menyimpan, Simpan Draf dan Lanjutkan) saat meninggalkan isian yang berubah; muat ulang atau tutup tab memakai peringatan peramban. Staf yang mengisi atas nama wali dan pembetulan Operator tetap memakai tampilan publik tanpa perubahan |

### Panel staf
Satu halaman daftar per menu di bagian 6, dengan gaya di bagian 2 (Gaya panel staf), ditambah halaman khusus berikut:

| Halaman khusus | Isi |
|---|---|
| Verifikasi pembayaran | Foto bukti transfer di samping rincian, tombol Sahkan dan Tolak dengan alasan |
| Periksa pendaftaran | Ringkasan (termasuk Dibuat Oleh dan jatuh tempo biaya penerimaan pindahan) dan peringatan NIK ganda, dokumen wajib dengan pratinjau dan tombol Terima atau Tolak per dokumen (dokumen Diterima hanya punya Tolak, dan yang Ditolak hanya Terima), isian formulir per bagian (baca saja), riwayat status, dan tagihan pendaftaran. Setelah diterima, ringkasan biaya penerimaan (dasar, terbayar, syarat Aktif, atau potongan dan kelebihan setelah mundur). Tombol Isi Formulir (Operator, selama formulir masih dapat diubah), Minta Perbaikan, Terima Pendaftaran, Pilih dari Daftar Tunggu, Ubah Tingkat, Tolak, Batalkan, Pengunduran Diri, dan Ubah Keputusan tampil sesuai status dan izin |
| Kelengkapan data | Rancangan Task 14.23 (prototipe Gemini `kelengkapan-data.html` dan artefak wali kelas https://claude.ai/artifact/TqBGc6PPf1FGWNwSMvDpCE). Dari atas: kartu kemajuan ("28 dari 37 murid Aktif", persen, bilah yang tumbuh saat dimuat, kotak Menunggu Sekolah hijau Telaga dan Menunggu Wali jingga, serta keterangan bila satu murid masuk kedua kelompok), tabel murid yang belum lengkap (tab Semua, Menunggu Sekolah, Menunggu Wali berjumlah; kolom Murid dengan "+N isian opsional kosong", Kelas, Isian Wajib Kosong merah atau jingga bila hanya NISN, Belum Terisi berbaris Diisi Sekolah dan Diisi Wali dengan paling banyak 3 isian lalu "+N lainnya"; tombol Lengkapi ke Ubah Murid; urutan bawaan isian wajib kosong terbanyak, NISN saja paling bawah), lalu bagian lipat Rincian per Isian (tertutup, ringkasan tiga isian terbanyak kosong; klik baris menyaring tabel, saringan tampil di atas tabel dengan tombol hapus). Di ponsel baris tabel menjadi kartu dengan tombol "Lengkapi Data Murid" selebar kartu. Wali kelas: judul "Kelengkapan Data Kelas A1", tanpa kolom dan saringan Kelas, keterangan kotak "Dapat Anda lengkapi sendiri" dan "Ingatkan orang tua membuka portal". Hanya melihat |
| Absensi kelas | Daftar murid satu kelas pada satu tanggal, diisi dari ponsel |
| Absen saya | Tombol absen masuk dan pulang dengan cek lokasi. Tersembunyi selama Absen dari ponsel pribadi mati. |
| Layar Absen Kartu | Layar untuk HP absensi (rancangan disetujui di kanvas "Rancangan Layar Absen Kartu TELAGA", https://claude.ai/artifact/Q481YFPhBsbgjGKDsmHpzu): kartu putih di atas latar kertas hangat, bukan latar penuh satu warna. Keadaan siap berisi jam server besar, tiga cincin berdenyut di sekitar ikon NFC, ringkasan "x dari y pegawai sudah Masuk", dan tombol Mulai Pindai (satu ketukan). Profil pegawai (foto bulat dengan cincin hitung mundur, nama, jabatan, jam, lencana MASUK hijau atau PULANG biru, keterangan terlambat atau pulang cepat) hilang sekitar 5 detik; penolakan berlencana merah; mode pendaftaran kartu berbingkai garis putus jingga. Disertai bip dan kalimat suara perempuan, tanpa getar. Dua tata letak: portret (HP) dan lebar (tablet atau PC). Hanya akun perangkat. |
| Perangkat Absensi | Daftar akun perangkat dengan titik lokasinya, tambah dan nonaktifkan. Nomor kartu pegawai didaftarkan di halaman pegawai. |
| Pengisian rapor | Butir capaian per murid, foto lampiran, pengajuan ke Kepala RA |
| Persetujuan rapor | Per kelas, dengan tombol Setujui dan Kembalikan |
| Terima setoran tabungan | Aksi Terima Setoran di daftar Setoran: tabel anak satu setoran dengan nominal dicatat, nominal diterima, dan keterangan |
| Catat setoran kelas | Daftar murid kelas yang diampu wali kelas dengan isian nominal, nyaman di layar 360 px |
| Pembagian akhir tahun | Anak bersaldo per kelas dengan saldo, potongan beserta tagihannya, dan uang yang diterima; tanda terima PDF |
| Tutup buku | Pemeriksaan sebelum bulan ditutup |
| Keringanan | Bagian Keringanan di tab Keuangan halaman murid berisi keringanan per murid beserta statusnya, tombol Ajukan Keringanan (Tetapkan Keringanan bagi Kepala RA) dan Ringankan Tunggakan (sisa baru, pembagian per tagihan yang dapat diubah). Daftar Keringanan (menu Tagihan) bertab Menunggu Persetujuan, Berlaku, dan Semua, dengan lencana jumlah yang menunggu bagi Kepala RA. Aksi baris: Setujui (jendela menampilkan tagihan yang diubah dan yang dilewati), Tolak, Tarik, Ajukan Pencabutan, Setujui Pencabutan, Tolak Pencabutan |
| Izinkan wali menunggak | Tombol di halaman Pendaftaran PPDB selama ada periode Dibuka: pilih akun wali yang menunggak (dicari dari nama atau email, dengan jumlah tunggakannya) dan alasan |
| Rekap keringanan | Saringan tahun, tabel per bulan dengan kolom per kategori, keringanan tagihan, dan total |
| Impor Excel | Unggah, pratinjau kesalahan, simpan. Dipakai Impor Murid, Impor Tunggakan (menu Tagihan), dan Impor Saldo Awal (menu Tabungan, templatenya sudah berisi semua murid). Murid di template keuangan dipilih dari daftar "Nama · Kelas · #id" |
| Isi halaman situs | Formulir isi landing page per bagian |

## 9. Landing page
Isinya diatur Operator lewat menu Situs web. Aturannya ada di bagian 13 `docs/alur-dan-aturan.md`.

Urutan bagian:
1. Bilah atas: logo, nama sekolah, menu ke bagian halaman (di ponsel menjadi laci), sakelar mode gelap, tombol Masuk (bagi yang sudah masuk: Buka TELAGA). Dipakai juga di halaman berita.
2. Pembuka: judul dengan kata berganti, foto pembuka di gerbang lengkung dengan dua maskot dan karya anak, kalimat pengantar, tombol "Lihat info pendaftaran" dan "Datang ke sekolah", lalu fakta sekolah.
3. Profil: judul, profil sekolah, visi, misi, akreditasi, dan ilustrasi maskot mengaji.
4. Program Kelas: kartu per kelompok berisi rentang usia, nama, keterangan, dan butir program, masing-masing dengan maskot.
5. Kegiatan Belajar (latar hijau): ubin berisi ikon, judul, dan keterangan.
6. Sehari di sekolah: jadwal jam dan kegiatan di samping ilustrasi langit dengan matahari yang bergerak.
7. Pembiasaan Islami (latar krem): judul bawaan "Adab Baik yang Dibiasakan Sejak Dini"; kartu berilustrasi anak (tanpa maskot) berisi judul dan keterangan, dengan maskot berdoa di samping judul. Pilihan ilustrasi: Salam dan salim (anak mencium tangan guru), Berdoa (tangan menengadah), Wudhu dan sholat (anak sholat di atas sajadah), dan Kebersihan (anak membuang sampah ke tempat sampah). Kartu lama berilustrasi `berbagi` dipetakan ke Kebersihan.
8. Fasilitas: kartu berilustrasi lengkung berisi nama dan keterangan.
   - Kartu Pembiasaan Islami dan Fasilitas dapat memakai foto sendiri sebagai pengganti ilustrasi bawaan (Task 14.30): foto berukuran tetap 4:3 dan dimuat tertunda agar halaman tidak bergeser.
   - Kisi kartu (Program Kelas, Kegiatan Belajar, Pembiasaan Islami, Fasilitas) berukuran kartu tetap dan jumlah kolomnya menyesuaikan ruang. Baris yang tidak penuh, dan bagian yang hanya berisi satu atau dua kartu, terpusat dan tidak melebar. Di ponsel kartu tetap digeser ke samping.
9. PPDB (latar hijau): status pendaftaran, info periode, tombol formulir, dan maskot menunjuk; lalu Langkah Mendaftar dan tanya jawab.
10. Berita: satu berita utama dan tiga judul berikutnya, serta tombol Semua Berita.
11. Galeri kegiatan (latar krem): polaroid yang bergeser terus.
12. Kontak: alamat, WhatsApp, email, jam layanan, tombol media sosial, dan peta Google Maps satu lokasi dan tombol Buka Google Maps di baris di bawah peta (tidak menutupi kontrol peta). Peta terkunci sampai diklik, agar gulir halaman tidak berubah menjadi zoom peta, dan terkunci lagi saat kursor keluar.
13. Kaki halaman (hijau tua): ajakan dengan dua maskot melambai dan tombol info pendaftaran; nama sekolah dan yayasan dengan tombol media sosial; menu Jelajahi (Profil, Program, Keseharian, PPDB, Berita, Galeri, Kontak; tanpa Semua Berita) dibagi dua kolom 4 dan 3, jadi empat kolom bersama merek dan Kontak; lalu baris hak cipta "© <tahun berjalan> <nama sekolah>. All Rights Reserved." di kiri dan NPSN di kanan, dengan garis pemisah selebar isi. Di layar sempit baris itu bertumpuk dan rata tengah.

- Judul setiap bagian, kalimat pengantarnya, dan kalimat ajakan di kaki halaman diisi Operator, dengan bawaan dari contoh desain. Judul bagian PPDB dibuat dari data periode.
- Gambar kartu Pembiasaan Islami dan Fasilitas dipilih Operator: ilustrasi bawaan, atau foto sendiri yang diunggah per kartu (dikecilkan dan dikompres saat diunggah). Ikon Kegiatan Belajar dari daftar ikon Lucide. Maskot di kartu Program Kelas bergantian otomatis.
- Bagian yang belum ada isinya tidak ditampilkan.
- Tombol media sosial berurutan WhatsApp, Instagram, Facebook, YouTube, berupa ikon bulat dengan label untuk pembaca layar, dan membuka akun sekolah. Tombol WhatsApp memakai nomor `kontak_whatsapp`. Tombol yang alamatnya kosong tidak ditampilkan.
- Tidak ada testimoni, logo mitra, atau angka yang tidak dapat dibuktikan.

## 10. Komponen buatan sendiri
Dipakai di portal wali dan halaman publik, ditulis sebagai komponen Blade dengan Tailwind dan Alpine. Panel staf memakai komponen Filament.

| Komponen | Catatan |
|---|---|
| Tombol | Utama, kedua, teks, bahaya. Keadaan memuat. |
| Isian teks, pilihan, tanggal, nominal | Label, petunjuk, pesan galat. Validasi di peramban: wajib, angka saja, panjang, pola, harus sama dengan isian lain, rentang tanggal, nominal minimal dan maksimal. Siap pakai: NIK dan Nomor HP |
| Unggah berkas | Pratinjau foto, batas ukuran (bagian 5 `docs/arsitektur.md`), format diperiksa di peramban |
| Label status | Teks dan warna, tidak warna saja |
| Kartu dan daftar baris | |
| Kartu lengkung | Hanya untuk satu hal terpenting di layar |
| Dialog | Fokus terkunci di dalam, tutup dengan Esc |
| Pesan sementara (toast) | |
| Lonceng notifikasi | Jumlah belum dibaca, daftar, tandai semua dibaca |
| Navigasi bawah | Portal wali |
| Pemilih anak (chip di bilah atas) | Portal wali |
| Tampilan kosong dan galat | |
| Sakelar mode gelap | |
| Tanya jawab (accordion) | |
| Grafik (`x-grafik`) | Garis, batang, batang datar. Dipakai juga di panel staf |
| Galeri polaroid, kata berganti, fakta sekolah, pola motif | Khusus landing page |
