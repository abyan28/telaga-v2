# Struktur Data TELAGA

Struktur data mengikuti aturan di `docs/alur-dan-aturan.md`. Dokumen ini dibagi per modul. Setiap modul berisi ERD (Mermaid), daftar kolom setiap tabel, kunci unik, dan relasi.

## Konvensi

### Database
- MySQL 8.0.16 ke atas atau MariaDB 10.6 ke atas, mesin InnoDB, set karakter `utf8mb4`. MySQL baru menjalankan `CHECK` mulai versi 8.0.16. Versi sebelumnya membaca `CHECK` tetapi mengabaikannya.
- Zona waktu aplikasi Asia/Jakarta. Waktu disimpan dalam WIB, karena satu instalasi hanya untuk satu sekolah.

### Nama
- Nama tabel dan kolom memakai bahasa Indonesia, huruf kecil, dan garis bawah (snake_case).
- Nama tabel memakai bentuk tunggal, misalnya `murid`, `tagihan`, dan `pembayaran`, karena bentuk jamak bahasa Indonesia berupa kata ulang.
- Tabel penghubung menggabungkan nama kedua tabel, misalnya `akun_peran`.
- Kolom yang merujuk tabel lain diakhiri `_id`. Biasanya namanya sama dengan nama tabel yang dirujuk, misalnya `murid_id`. Jika satu tabel merujuk akun lebih dari sekali, namanya menyebut perannya, misalnya `dicatat_oleh_id` dan `dibatalkan_oleh_id`.
- Kolom tanggal bernama `tanggal` atau diawali `tanggal_`, misalnya `tanggal_bayar`. Pengecualian: `jatuh_tempo`, dan `bulan` yang menyimpan tanggal 1 bulan yang dimaksud.
- Kolom waktu yang menyimpan tanggal dan jam diakhiri `_pada`, misalnya `diterbitkan_pada`. Kolom jam tanpa tanggal diawali `jam_`, misalnya `jam_masuk`.
- Laravel menebak nama tabel dari bahasa Inggris, sehingga setiap model menyebut nama tabelnya sendiri.

### Tabel bawaan Laravel
- Tabel teknis bawaan Laravel tetap memakai nama dan kolom aslinya: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `password_reset_tokens`, dan `notifications`. Kolom `user_id` di `sessions` juga tetap.
- `notifications` menyimpan notifikasi di sistem (lihat bagian 12 di `docs/alur-dan-aturan.md`). Penerimanya selalu akun, lewat kolom `notifiable_type` dan `notifiable_id`. Kolom `data` berisi judul, pesan, dan alamat halaman tujuan, dengan susunan mengikuti notifikasi database Filament. Lonceng di panel staf dan portal wali sama-sama memakai komponen buatan sendiri (tanpa tombol hapus massal bawaan Filament) yang membaca kolom yang sama. Kolom `read_at` menandai waktu dibaca.
- Tabel `users` diganti menjadi `akun`, karena dirujuk banyak tabel lain. Kolom autentikasi bawaan di dalamnya tetap memakai nama aslinya: `password` dan `remember_token`.
- Setiap tabel punya `created_at` dan `updated_at` bawaan Laravel. Pengecualian:
  - Tabel yang isinya hanya ditambah dan tidak pernah diubah, misalnya log aktivitas, cukup punya `created_at`.
  - Tabel penghubung murni, misalnya `akun_peran`, tidak punya kolom waktu. Riwayat perubahannya ada di log aktivitas.
  - Tabel data acuan dari luar, yaitu `wilayah` dan `standar_antropometri`, tidak punya kolom waktu.
- Peran, izin, dan log aktivitas dibuat sendiri, tanpa paket Spatie, agar nama tabel tetap berbahasa Indonesia. Fitur yang tidak ikut dibuat, misalnya izin langsung ke akun tanpa peran, tidak dibutuhkan.

### ID
- Setiap tabel punya kolom `id` berupa angka berurutan (`BIGINT UNSIGNED` auto-increment). Pengecualian:
  - Tabel penghubung murni memakai kunci gabungan dari kolom rujukannya: `akun_peran`, `peran_izin`, `wali_murid`, `periode_dokumen`, dan `penerima_pengumuman`.
  - Tabel data acuan dari luar memakai kunci dari datanya: `wilayah` dan `standar_antropometri`.
  - Tabel bawaan `notifications` memakai UUID, mengikuti Laravel.
- Tabel penghubung yang punya isian sendiri dan dapat diubah, misalnya `pembayaran_tagihan` dan `rapor_capaian`, tetap memakai `id`, ditambah kunci unik pada kolom rujukannya. Model Laravel paling mudah menyimpan baris yang punya satu kolom `id`.
- ID boleh tampil di alamat halaman. Setiap akses tetap diperiksa izin dan batas datanya di server (lihat bagian 1 di `docs/alur-dan-aturan.md`).

### Tipe data
- **Uang** disimpan sebagai bilangan bulat rupiah (`BIGINT`) tanpa desimal. Nominal yang tidak boleh negatif dijaga dengan `CHECK`.
- **Angka berkoma** selain uang, misalnya berat badan, memakai `DECIMAL`, bukan `FLOAT`.
- **Nomor identitas dan telepon** disimpan sebagai teks (`VARCHAR`), bukan angka, agar angka 0 di depan tidak hilang. Isinya hanya angka: NIK dan Nomor KK tepat 16 digit, Nomor HP 9 sampai 14 digit. Aturan ini diperiksa di peramban dan di server (bagian 4 `docs/ui-ux.md`).
- **Tanggal** tanpa jam memakai `DATE`. Tanggal dengan jam memakai `DATETIME`. Jam tanpa tanggal memakai `TIME`. Kolom `created_at` dan `updated_at` mengikuti bawaan Laravel.
- **Ya/tidak** memakai `BOOLEAN`, dengan nama berupa kata sifat atau keadaan, misalnya `aktif` dan `wajib_absen`.
- **Status** disimpan sebagai teks pendek (`VARCHAR`) berisi nilai snake_case, misalnya `belum_dibayar`. Daftar nilainya ditulis di kode dan di dokumen ini per tabel. Tipe `ENUM` MySQL tidak dipakai, karena menambah nilai baru berarti mengubah struktur tabel.
- **Salinan saat terbit**, misalnya isi rapor dan surat yang sudah terbit, disimpan di kolom `JSON`.
- **Berkas** seperti foto dan lampiran disimpan di penyimpanan berkas. Tabel hanya menyimpan lokasi berkas dan data pendukungnya. Tempat penyimpanan, batas ukuran, dan pengecilan foto ada di bagian 5 `docs/arsitektur.md`.

### Menghapus data
Soft delete Laravel tidak dipakai, sehingga tidak ada kolom `deleted_at`. Data diperlakukan menurut jenisnya:

| Jenis data | Contoh | Cara "menghapus" |
|---|---|---|
| Transaksi | Tagihan, pembayaran, catatan kas, setoran tabungan, surat terbit | Tidak pernah dihapus. Statusnya diubah menjadi Dibatalkan. |
| Data induk | Jenis tagihan, akun kas, kategori, jenis surat, kelas | Dinonaktifkan dengan kolom `aktif`. Hapus permanen hanya jika belum pernah dirujuk. |
| Orang | Akun, murid | Diubah statusnya, misalnya akun Nonaktif atau murid Keluar. Tidak dihapus. |
| Draf yang belum berdampak | Pengumuman draf, surat draf yang belum bernomor | Boleh dihapus permanen. |

- Tabel yang datanya dapat dibatalkan memakai kolom yang sama: `status`, `alasan_batal`, `dibatalkan_oleh_id`, dan `dibatalkan_pada`.
- Data lain yang boleh dihapus permanen disebut di tabelnya masing-masing, misalnya `hari_libur`, `kelas` yang belum pernah dipakai, dan `foto_kegiatan` yang tidak dipakai rapor terbit.
- Relasi memakai `ON DELETE RESTRICT`, sehingga database menolak penghapusan data yang masih dirujuk. Pengecualian:
  - `ON DELETE CASCADE` hanya dipakai untuk baris anak yang tidak berarti tanpa induknya, dan hanya jika induknya termasuk data yang boleh dihapus permanen: `peran_izin` dan `lampiran_pengumuman`.
  - `ON DELETE SET NULL` hanya dipakai untuk `rapor_lampiran.foto_kegiatan_id`, karena foto yang hanya dipakai draf rapor boleh dihapus.
- Setiap penghapusan tetap dicatat di log aktivitas beserta nilai lamanya (lihat bagian 2 di `docs/alur-dan-aturan.md`).

### Aturan yang dijaga database dan aplikasi
Setiap aturan diperiksa aplikasi lebih dulu, agar pengguna mendapat pesan yang jelas. Sebagian aturan juga dijaga database sebagai pengaman terakhir, misalnya jika ada kesalahan kode atau dua proses berjalan bersamaan.

| Dijaga oleh | Jenis aturan | Contoh |
|---|---|---|
| Database | Data yang tidak boleh ganda (kunci unik) | NIK murid, nomor kuitansi, nomor surat, satu SPP per murid per bulan |
| Database | Batas nilai di dalam satu baris (`CHECK`) | Nominal uang lebih dari 0, `terbayar` tidak melebihi `nominal`, saldo tabungan tidak kurang dari 0 |
| Database | Rujukan antartabel | Data yang masih dirujuk tidak dapat dihapus |
| Database dan aplikasi | Angka yang dapat diubah dua proses bersamaan | Nomor urut, saldo tabungan, dan kuota PPDB. Barisnya dikunci di dalam transaksi. |
| Aplikasi | Aturan yang melibatkan beberapa baris | Tanggal pengajuan tidak bertumpuk, satu tahun ajaran aktif, satu wali kelas per kelas pada satu tanggal, jumlah pembagian pembayaran sama dengan jumlah pembayaran |
| Aplikasi | Isian yang wajib pada keadaan tertentu | Alasan wajib jika ditolak, nomor rekening wajib untuk akun bank |
| Aplikasi | Aturan waktu dan status | Tanggal catatan kas tidak di masa depan, data Terbit yang tidak dapat diubah |

- Isian yang wajib pada keadaan tertentu tidak dibuat `CHECK`, karena syaratnya bergantung pada status dan alur yang dapat berubah.
- Data impor lama yang belum lengkap tidak boleh mengunci perubahan data. Aturan format yang belum dipenuhi data lama, misalnya NIK dan Nomor KK 16 angka, hanya diperiksa jika nilainya diisi atau diubah. Isian lain pada data itu tetap dapat diubah.

### Indeks
- MySQL dan MariaDB membuat indeks otomatis untuk setiap kolom rujukan yang belum punya indeks. Indeks yang ditulis di setiap tabel adalah indeks untuk pencarian dan laporan yang sering dipakai.
- Jumlah data TELAGA kecil, sekitar 200 orang per tahun. Indeks tambahan dibuat saat ada halaman yang terbukti lambat.

### ERD
- ERD setiap modul hanya menggambar relasi utama. Rujukan ke akun pelaku, misalnya `dicatat_oleh_id` dan `dibatalkan_oleh_id`, tidak digambar.
- Hubungan antarmodul digambar di Peta antarmodul di akhir dokumen.

## Nomor urut
Satu tabel untuk semua nomor yang harus berurutan dan tidak boleh ganda: NIS, nomor pendaftaran, nomor kuitansi, dan nomor surat.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kunci` | VARCHAR(50) | ya | Unik. Nama penghitung dan masa berlakunya, misalnya `kuitansi:2027`, `nis:2027`, `pendaftaran:2027`, atau `surat:2026/2027` |
| `nomor_terakhir` | INT UNSIGNED | ya | Nomor terakhir yang sudah dipakai |
| `created_at`, `updated_at` | | | |

- Saat mengambil nomor, baris penghitung dikunci sampai transaksi selesai, sehingga dua proses yang berjalan bersamaan tidak mendapat nomor yang sama.
- Baris baru dibuat otomatis saat masa berlaku baru dimulai, misalnya kuitansi pertama di tahun baru.

## Akun, peran, izin, log aktivitas, dan pengaturan
Terkait `docs/alur-dan-aturan.md` bagian 1–3. Tautan wali dan anak ada di modul murid, karena merujuk tabel `murid`.

```mermaid
erDiagram
    akun ||--o{ akun_peran : memegang
    peran ||--o{ akun_peran : dipegang
    peran ||--o{ peran_izin : punya
    akun ||--o{ token_akun : punya
    akun |o--o{ log_aktivitas : melakukan
    akun |o--o| pegawai : terhubung
```

### akun
Semua pengguna: Admin, guru dan staf, wali, dan calon wali.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | |
| `email` | VARCHAR(255) | ya | Unik. Disimpan dalam huruf kecil. |
| `username` | VARCHAR(50) | ya | Unik. Tidak boleh berisi `@`. Dibuat otomatis dari bagian depan email saat akun dibuat. |
| `password` | VARCHAR(255) | tidak | Hash kata sandi. Kosong sampai akun diaktifkan. |
| `remember_token` | VARCHAR(100) | tidak | Bawaan Laravel untuk "ingat saya" |
| `status` | VARCHAR(20) | ya | `belum_aktif` (bawaan), `aktif`, `nonaktif` |
| `nonaktif_karena` | VARCHAR(20) | tidak | `otomatis` atau `manual`. Diisi saat status `nonaktif`. Menentukan cara mengaktifkan kembali. |
| `dinonaktifkan_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Kosong untuk nonaktif otomatis. |
| `dinonaktifkan_pada` | DATETIME | tidak | |
| `tanggal_calon_nonaktif` | DATE | tidak | Khusus akun wali. Diisi tugas harian saat syarat 1 dan 2 nonaktif otomatis terpenuhi, dan dikosongkan lagi jika syarat tidak terpenuhi. Akun dinonaktifkan 30 hari setelah tanggal ini. |
| `wajib_absen` | BOOLEAN | ya | Bawaan `false` |
| `wajib_absen_sejak` | DATE | tidak | Tanggal tanda wajib absen dinyalakan. Kosong jika tidak wajib absen. Awal hitungan hari kerja di rekap pegawai. |
| `terakhir_login_pada` | DATETIME | tidak | |
| `created_at`, `updated_at` | | | |

- Pembanding email dan username tidak membedakan huruf besar dan kecil.
- Akun tidak pernah dihapus (lihat Menghapus data di atas).

### pegawai
Satu baris untuk satu pegawai sekolah: guru, staf, atau tenaga honor seperti penjaga. Pegawai dicatat terpisah dari `akun`, karena tidak semua pegawai punya akun masuk dan `akun` dipakai semua pengguna termasuk wali. Isian wajib pegawai (bagian 10 `docs/alur-dan-aturan.md`) diperiksa aplikasi; kolomnya tetap boleh kosong untuk data lama. Nama pegawai disimpan di sini, dan akun yang terhubung mengikutinya. `wajib_absen` tetap di `akun`, karena pengaturan perilaku akun.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | Tanpa gelar. Mengubahnya mengubah `akun.nama` pegawai yang terhubung, dan sebaliknya. |
| `foto` | VARCHAR(255) | tidak | Lokasi berkas foto pegawai di folder privat |
| `no_hp` | VARCHAR(20) | tidak | Nomor HP pegawai, wajib diisi, juga untuk pegawai berakun. Akun tidak menyimpan nomor HP (Task 14.14); akun staf membaca dari sini, akun wali dari orang tua anak. |
| `akun_id` | BIGINT UNSIGNED | tidak | Unik. Rujukan ke `akun`. Kosong untuk pegawai yang hanya dicatat. Dapat diisi belakangan lewat Hubungkan Akun. |
| `fungsi` | VARCHAR(10) | ya | `guru` atau `tendik` (bawaan). Akun berperan Guru atau Kepala RA selalu dibaca Guru, apa pun isi kolom ini |
| `jabatan` | VARCHAR(100) | tidak | Teks bebas, misalnya Kepala RA atau Guru. Dipakai di surat dan papan data sekolah. |
| `gelar` | VARCHAR(50) | tidak | Gelar di belakang nama, misalnya S.Pd |
| `nik` | CHAR(16) | tidak | Unik |
| `nuptk` | VARCHAR(20) | tidak | Tepat 16 angka. Dipakai di surat (bagian 11) |
| `jenis_kelamin` | CHAR(1) | tidak | `L` atau `P` |
| `tempat_lahir` | VARCHAR(100) | tidak | |
| `tanggal_lahir` | DATE | tidak | |
| `pendidikan_terakhir` | VARCHAR(20) | tidak | Kode dari daftar pilihan pendidikan (sama dengan pilihan orang tua) |
| `jurusan` | VARCHAR(100) | tidak | |
| `status_kepegawaian` | VARCHAR(10) | tidak | `gty`, `gtt`, `lainnya` |
| `mulai_mengajar` | DATE | tidak | |
| `sertifikasi_pendidik` | BOOLEAN | tidak | |
| `alamat` | VARCHAR(255) | tidak | |
| `kartu_nfc` | VARCHAR(32) | tidak | Unik. Nomor seri kartu atau stiker NFC untuk absen (bagian 10 `docs/alur-dan-aturan.md`), huruf besar heksadesimal tanpa pemisah. Diisi Operator atau Admin, hanya bermakna bagi pegawai berakun yang wajib absen. |
| `created_at`, `updated_at` | | | |

- Tabel ini sebelumnya bernama `profil_pegawai` (satu baris per akun). Migrasi mengganti namanya, menyalin nama dari akun ke baris yang ada, dan memindahkan rujukan `surat.pegawai_id` dari id akun ke id pegawai.
- Pegawai dibuat dari halaman Pegawai (Tambah Pegawai) atau dari aksi Lengkapi Profil di Manajemen Akun, bukan otomatis untuk setiap akun. Pegawai yang juga wali murid dihubungkan ke akun walinya (satu orang satu akun, Task 11.13), tetapi aksi Lengkapi Profil di Manajemen Akun hanya untuk akun guru dan staf. Pegawai tanpa akun tidak ikut absensi karena absen lewat login.
- Satu akun hanya satu pegawai (`akun_id` unik). Pegawai tanpa akun boleh banyak.
- NIK dan NUPTK tidak dienkripsi per kolom (sama dengan NIK murid, bagian 4 `docs/arsitektur.md`) dan hanya terlihat lewat izin pegawai.

### token_akun
Tautan aktivasi, aktivasi ulang, dan konfirmasi ganti email. Lupa kata sandi memakai tabel bawaan Laravel, `password_reset_tokens`.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `jenis` | VARCHAR(20) | ya | `aktivasi`, `aktivasi_ulang`, `ganti_email` |
| `token_hash` | CHAR(64) | ya | Unik. Hash dari token. Token aslinya hanya ada di tautan. |
| `email_tujuan` | VARCHAR(255) | tidak | Khusus `ganti_email`: email baru yang menunggu konfirmasi |
| `kedaluwarsa_pada` | DATETIME | ya | Masa berlakunya ada di bagian 4 `docs/arsitektur.md` |
| `dipakai_pada` | DATETIME | tidak | Tautan yang sudah dipakai tidak dapat dipakai lagi |
| `created_at`, `updated_at` | | | |

- Indeks: `akun_id`, `jenis`.
- Saat token baru dibuat, token lama dengan akun dan jenis yang sama yang belum dipakai dihapus. Pengiriman tautan tetap tercatat di log aktivitas.
- Karena token disimpan sebagai hash, tombol "salin tautan" membuat token baru. Tautan yang sudah terkirim lewat email ikut batal.

### peran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kode` | VARCHAR(30) | tidak | Unik. Diisi untuk peran bawaan: `admin`, `operator`, `kepala_ra`, `bendahara`, `guru`, `wali`. Peran buatan Admin tidak punya kode. Dipakai sistem untuk menemukan Admin dan Wali. |
| `nama` | VARCHAR(50) | ya | Unik |
| `dikunci` | BOOLEAN | ya | `true` untuk Admin dan Wali |
| `created_at`, `updated_at` | | | |

- Peran yang masih dipegang akun tidak dapat dihapus. Peran yang dikunci tidak dapat dihapus sama sekali.

### akun_peran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `peran_id` | BIGINT UNSIGNED | ya | Rujukan ke `peran` |

- Kunci utama: (`akun_id`, `peran_id`).
- Peran Wali yang diberikan otomatis juga dicatat di sini.

### peran_izin

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `peran_id` | BIGINT UNSIGNED | ya | Rujukan ke `peran`. Baris ikut terhapus jika perannya dihapus. |
| `izin` | VARCHAR(100) | ya | Kode izin dari kode program, misalnya `pembayaran.verifikasi` |

- Kunci utama: (`peran_id`, `izin`).
- Tidak ada tabel izin. Daftar izin ditulis di kode (lihat bagian 1 di `docs/alur-dan-aturan.md`). Kode izin yang sudah tidak ada di kode diabaikan, lalu dibersihkan.
- Peran yang dikunci tidak punya baris di sini. Admin selalu memegang semua izin, dan izin Wali ditulis di kode.

### log_aktivitas
Hanya ditambah, tidak pernah diubah atau dihapus, sehingga hanya punya `created_at`.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `akun_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Kosong untuk login gagal dengan akun yang tidak dikenal dan untuk tugas otomatis sistem. |
| `aksi` | VARCHAR(50) | ya | Misalnya `login`, `logout`, `login_gagal`, `tambah`, `ubah`, `hapus`, `ekspor`, atau kode tindakan seperti `pembayaran.verifikasi` |
| `subjek_tipe` | VARCHAR(50) | tidak | Nama tabel data yang terkena, misalnya `tagihan` |
| `subjek_id` | BIGINT UNSIGNED | tidak | `id` data yang terkena |
| `keterangan` | TEXT | ya | Kalimat yang dapat dibaca orang, misalnya "mengubah nominal tagihan SPP Budi dari 150.000 menjadi 175.000" |
| `nilai_lama` | JSON | tidak | Kolom yang berubah, sebelum diubah |
| `nilai_baru` | JSON | tidak | Kolom yang berubah, sesudah diubah |
| `data_tambahan` | JSON | tidak | Misalnya identitas yang dipakai pada login gagal, atau saringan data yang diekspor |
| `kode_kelompok` | CHAR(36) | tidak | UUID yang sama untuk semua baris dari satu tindakan massal, misalnya satu kali impor Excel |
| `ip` | VARCHAR(45) | tidak | |
| `user_agent` | VARCHAR(255) | tidak | |
| `created_at` | | | |

- Indeks: (`subjek_tipe`, `subjek_id`), (`akun_id`, `created_at`), `created_at`, dan `kode_kelompok`.
- Kata sandi, token, dan isi kolom `password` serta `remember_token` tidak pernah disimpan di `nilai_lama`, `nilai_baru`, atau `data_tambahan`.
- Aplikasi tidak menyediakan cara mengubah atau menghapus log. Hak database pada tabel ini tidak dicabut (lihat bagian 4 `docs/arsitektur.md`).

### pengaturan
Satu baris untuk setiap pengaturan. Daftar kunci, tipe, dan nilai bawaannya ditulis di kode dan di tabel di bawah. Menambah pengaturan baru tidak perlu mengubah struktur tabel.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kunci` | VARCHAR(100) | ya | Unik |
| `nilai` | JSON | tidak | Kosong berarti memakai nilai bawaan dari kode |
| `created_at`, `updated_at` | | | |

| Kunci | Isi | Bawaan | Bagian di `docs/alur-dan-aturan.md` |
|---|---|---|---|
| `nama_aplikasi` | Teks | TELAGA | `docs/prd.md` |
| `kepanjangan_aplikasi` | Teks | kosong | `docs/prd.md` |
| `nama_sekolah` | Teks | kosong | `docs/prd.md` |
| `nsm` | 12 digit angka | kosong | 5 (NIS) |
| `logo` | Lokasi berkas | kosong | 9 |
| `alamat` | Teks | kosong | 11 (penanda `${alamat_sekolah}`) |
| `kota` | Teks | kosong | 9 (tempat di pengesahan rapor) |
| `kode_wilayah_sekolah` | Kode `wilayah` tingkat kabupaten/kota | kosong | Pilihan awal alamat di formulir (bagian 8 `docs/arsitektur.md`) |
| `hari_sekolah` | Daftar hari | Senin–Jumat | 8 |
| `batas_bayar_biaya_pendaftaran` | Jumlah hari | 7 | 5 |
| `batas_email_massal_harian` | Jumlah email, 1–200 | 170 | `docs/arsitektur.md` bagian 3 (Antrean) |
| `persen_potongan_pengunduran_diri` | Persen | 30 | 5 |
| `persen_syarat_aktif` | Persen | 30 | 5 |
| `batas_pindahan_kelompok_b` | Tanggal dan bulan | 7 September | 5 |
| `tanggal_buat_spp` | Angka 1–28 | 1 | 6 |
| `akun_kas_tunai_bawaan_id` | `id` akun kas | kosong | 7 |
| `akun_kas_tabungan_bawaan_id` | `id` akun kas | kosong | 7 |
| `bulan_pembagian_tabungan` | Angka 1–12 | 5 (Mei) | 7 |
| `refleksi_guru_bawaan` | Teks | kosong | 9 |
| `fase_rapor` | Teks | Fondasi | 9 (kepala rapor) |
| `logo_qiroati` | Lokasi berkas | kosong | 9 (kop rapor hafalan) |
| `jam_kerja` | Jam masuk dan pulang per hari | 07.00–12.00 setiap hari kerja | 10 |
| `absen_ponsel_aktif` | `true` atau `false` | `false` | 10 (jalur ponsel pribadi dengan cek lokasi disembunyikan) |
| `jeda_tap_kartu` | Menit, 1–240 | 30 | 10 (tap kedua dalam jeda ini ditolak) |
| `toleransi_telat` | Menit, 0–120 | 15 | 10 (toleransi Terlambat dan Pulang cepat, disalin ke `absensi_pegawai.toleransi_menit`) |
| `lama_profil_tap` | Detik, 2–30 | 5 | 10 (lama profil tampil di layar absen kartu) |
| `akun_penanda_tangan_id` | `id` akun Kepala RA | kosong | 9, 11 |
| `format_nomor_surat` | Pola nomor | `{urut}/RA.10.15.027/{kode}/{bulan}/{tahun}` | 11 |
| `jabatan_penanda_surat` | Teks, paling banyak 100 | `Kepala RA` | 11 |
| `gambar_tanda_tangan` | Lokasi berkas privat dan `akun_id` pemiliknya | kosong | 11 |
| `gambar_stempel` | Lokasi berkas privat | kosong | 11 |
| `npsn` | Teks | kosong | 13 (kaki landing page) |
| `nama_yayasan` | Teks | kosong | 4 (papan data sekolah) |
| `akta_notaris` | Nomor dan tanggal akta | kosong | 4 (papan data sekolah) |
| `akreditasi` | Peringkat, nomor SK, dan tanggal berlaku sampai | kosong | 13 (profil) |
| `sk_izin_operasional` | Nomor dan tanggal SK | kosong | Belum dipakai. Kop surat diketik di template Word (bagian 11). |
| `tahun_berdiri` | Tahun | kosong | 13 (fakta di landing page) |
| `situs_judul` | Teks, dengan penanda `{kata}` untuk kata yang berganti | Tempat anak `{kata}` dengan gembira | 13 |
| `situs_kata_berganti` | Daftar kata | belajar, bermain, mengaji, bertumbuh | 13 |
| `situs_pengantar` | Teks | kosong | 13 |
| `situs_foto_pembuka` | Lokasi berkas | kosong | 13 |
| `situs_karya_anak` | Daftar lokasi berkas, paling banyak 4 | kosong | 13 |
| `situs_fakta` | Daftar nilai dan keterangan, paling banyak 3. Contoh: "2002", "mendidik anak usia dini sejak" | kosong | 13 |
| `situs_visi` | Teks | kosong | 13 |
| `situs_misi` | Daftar teks | kosong | 13 |
| `situs_profil` | Teks | kosong | 13 |
| `situs_tanya_jawab_ppdb` | Daftar pertanyaan dan jawaban | kosong | 13 |
| `situs_ppdb_berikutnya` | Teks, perkiraan waktu PPDB dibuka | kosong | 13 |
| `situs_judul_bagian` | Judul dan pengantar per bagian landing page, ditambah kalimat ajakan kaki halaman. Bagian yang tidak diisi memakai bawaan dari kode | kosong | 13 |
| `situs_program_kelas` | Daftar kelompok, paling banyak 4: usia, nama, keterangan, dan butir program (paling banyak 6) | kosong | 13 |
| `situs_kegiatan` | Daftar kegiatan belajar, paling banyak 9: ikon, judul, dan keterangan | kosong | 13 |
| `situs_jadwal_harian` | Daftar jadwal sehari, paling banyak 10: jam, kegiatan, dan keterangan. Ditampilkan urut jam | kosong | 13 |
| `situs_pembiasaan` | Daftar pembiasaan islami, paling banyak 8: ilustrasi bawaan, foto sendiri (lokasi `foto_kartu/…`, opsional), judul, dan keterangan | kosong | 13 |
| `situs_fasilitas` | Daftar fasilitas, paling banyak 8: ilustrasi bawaan, foto sendiri (lokasi `foto_kartu/…`, opsional), nama, dan keterangan | kosong | 13 |
| `kontak_whatsapp` | Teks, angka saja 9 sampai 14 digit | 085119500027 | 13 (tampil sebagai `0851-1950-0027` lewat `FormatNomorTelepon`; juga tombol WhatsApp, lewat `https://wa.me/6285119500027`). Sekolah tidak punya isian telepon terpisah |
| `kontak_email` | Teks | kosong | 13 |
| `kontak_jam_layanan` | Teks | kosong | 13 |
| `medsos_instagram` | Alamat lengkap akun | https://www.instagram.com/alkautsarceria_ | 13 (tombol media sosial) |
| `medsos_facebook` | Alamat lengkap akun | https://www.facebook.com/share/19sN6WQiit/ | 13 (tombol media sosial) |
| `medsos_youtube` | Alamat lengkap kanal | https://youtube.com/@al-kautsarceria | 13 (tombol media sosial) |
| `titik_peta` | Lintang dan bujur sekolah. Dipakai sebagai pusat awal peta pemilih lokasi rumah di portal wali (spec 4A.3) | -6,3629569 dan 107,3782270 | 13 |

- Nilai yang merujuk data lain, misalnya `akun_penanda_tangan_id`, diperiksa aplikasi, bukan database. Data yang sedang dirujuk pengaturan tidak dapat dinonaktifkan sebelum pengaturannya diganti.
- Perubahan pengaturan dicatat di log aktivitas beserta nilai lama dan nilai baru.
- Nilai pengaturan dibaca dari cache, karena sebagian dipakai di setiap halaman. Cache dihapus setiap kali pengaturan disimpan, sehingga perubahan langsung terlihat. Hal ini dites.

## Tahun ajaran, kelas, murid, dan wali
Terkait `docs/alur-dan-aturan.md` bagian 3 (wali dan anak) dan bagian 4. Kolom biodata murid mengikuti `referensi/Formulir PPDB.pdf`, ditambah kolom yang dibutuhkan EMIS.

```mermaid
erDiagram
    tahun_ajaran ||--|{ semester : dibagi
    tahun_ajaran ||--o{ kelas : punya
    tingkat ||--o{ kelas : menggolongkan
    kelas ||--o{ penempatan_kelas : berisi
    murid ||--o{ penempatan_kelas : ditempatkan
    kelas ||--o{ penugasan_guru : diajar
    akun ||--o{ penugasan_guru : bertugas
    murid ||--o{ rencana_kenaikan : direncanakan
    tahun_ajaran ||--o{ rencana_kenaikan : tujuan
    kelas |o--o{ rencana_kenaikan : kelas_tujuan
    akun ||--o{ wali_murid : mewalikan
    murid ||--o{ wali_murid : diwalikan
    murid ||--o{ dokumen_murid : melengkapi
    wilayah |o--o{ murid : alamat
```

### tahun_ajaran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(9) | ya | Unik, misalnya `2027/2028` |
| `tanggal_mulai` | DATE | ya | |
| `tanggal_selesai` | DATE | ya | |
| `status` | VARCHAR(10) | ya | `disiapkan` (bawaan), `aktif`, `selesai` |
| `created_at`, `updated_at` | | | |

- Hanya satu tahun ajaran yang boleh `aktif`. Aturan ini dijaga aplikasi saat aktivasi, di dalam satu transaksi.

### semester

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tahun_ajaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `tahun_ajaran` |
| `jenis` | VARCHAR(6) | ya | `ganjil` atau `genap` |
| `tanggal_mulai` | DATE | ya | |
| `tanggal_selesai` | DATE | ya | |
| `tanggal_akhir_hitung` | DATE | tidak | Batas hitung kehadiran di rapor. Kosong berarti sama dengan `tanggal_selesai` (bagian 9). |
| `tanggal_pembagian_rapor` | DATE | tidak | Wali dapat melihat rapor mulai tanggal ini (bagian 9) |
| `created_at`, `updated_at` | | | |

- Unik: (`tahun_ajaran_id`, `jenis`).

### tingkat

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kode` | VARCHAR(5) | ya | Unik: `A` dan `B` |
| `nama` | VARCHAR(50) | ya | Kelompok A, Kelompok B |
| `urutan` | TINYINT UNSIGNED | ya | Unik. Tingkat dengan urutan terbesar adalah tingkat akhir. |
| `created_at`, `updated_at` | | | |

### kelas

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tahun_ajaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `tahun_ajaran` |
| `tingkat_id` | BIGINT UNSIGNED | ya | Rujukan ke `tingkat` |
| `nama` | VARCHAR(50) | ya | Nama bebas |
| `created_at`, `updated_at` | | | |

- Unik: (`tahun_ajaran_id`, `nama`).
- Kelas yang belum pernah berisi murid atau penugasan boleh dihapus.

### murid
Kolom yang wajib di database hanya `nama_lengkap`, `jenis_kelamin`, dan `status`, karena data murid lama hasil impor Excel bisa tidak lengkap. Kelengkapan isian untuk pendaftar baru dijaga formulir PPDB.

**Identitas**

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat Profil Anak di portal wali (`/portal/anak/{slug}`), diisi otomatis saat murid dibuat (Task 14.26). Tidak berubah walau nama berubah. |
| `nis` | VARCHAR(20) | tidak | Unik. Dibuat saat menjadi Aktif (bagian 5). |
| `nisn` | VARCHAR(10) | tidak | Unik |
| `nik` | CHAR(16) | tidak | Unik, sehingga satu anak hanya punya satu data murid. Boleh kosong untuk data impor lama. Anak yang pernah keluar lalu diterima lagi memakai baris murid yang sama (bagian 5). |
| `no_kk` | CHAR(16) | tidak | Nomor Kartu Keluarga |
| `nama_lengkap` | VARCHAR(100) | ya | Diindeks |
| `nama_panggilan` | VARCHAR(50) | tidak | |
| `jenis_kelamin` | CHAR(1) | ya | `L` atau `P` |
| `agama` | VARCHAR(20) | tidak | |
| `tempat_lahir` | VARCHAR(100) | tidak | |
| `tanggal_lahir` | DATE | tidak | |
| `anak_ke` | TINYINT UNSIGNED | tidak | |
| `jumlah_saudara` | TINYINT UNSIGNED | tidak | |
| `kewarganegaraan` | VARCHAR(50) | tidak | |
| `bahasa_sehari_hari` | VARCHAR(100) | tidak | |
| `riwayat_penyakit` | VARCHAR(255) | tidak | Kelainan jasmani atau penyakit yang pernah dialami |
| `foto` | VARCHAR(255) | tidak | Lokasi berkas foto anak |

**Alamat anak**

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `alamat_jalan` | VARCHAR(255) | tidak | Nama jalan, blok, dan nomor rumah |
| `alamat_rt` | VARCHAR(3) | tidak | |
| `alamat_rw` | VARCHAR(3) | tidak | |
| `kode_wilayah` | VARCHAR(13) | tidak | Rujukan ke `wilayah` tingkat desa/kelurahan. Kecamatan, kabupaten/kota, dan provinsi dibaca dari kodenya. |
| `kode_pos` | CHAR(5) | tidak | Terisi otomatis dari `wilayah` saat desa/kelurahan dipilih, dan dapat diubah |

**Orang tua**: kolom berikut ada untuk ayah (awalan `ayah_`) dan ibu (awalan `ibu_`).

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `ayah_status` | VARCHAR(20) | tidak | `hidup`, `meninggal`, atau `tidak_diketahui` |
| `ayah_nama` | VARCHAR(100) | tidak | |
| `ayah_nik` | CHAR(16) | tidak | |
| `ayah_tempat_lahir` | VARCHAR(100) | tidak | |
| `ayah_tanggal_lahir` | DATE | tidak | |
| `ayah_agama` | VARCHAR(20) | tidak | |
| `ayah_pendidikan` | VARCHAR(20) | tidak | Kode dari daftar pilihan |
| `ayah_pekerjaan` | VARCHAR(30) | tidak | Kode dari daftar pilihan |
| `ayah_pekerjaan_lainnya` | VARCHAR(100) | tidak | Diisi jika pekerjaan "Lainnya" |
| `ayah_penghasilan` | VARCHAR(20) | tidak | Kode dari daftar pilihan |
| `ayah_alamat` | VARCHAR(255) | tidak | Kosong berarti sama dengan alamat anak |
| `ayah_no_hp` | VARCHAR(20) | tidak | |
| `ayah_kewarganegaraan` | VARCHAR(50) | tidak | Bawaan `WNI` |
| `ayah_domisili` | VARCHAR(15) | tidak | `dalam_negeri` (bawaan) atau `luar_negeri` |

**Keterangan lain**

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `sudah_mengaji` | BOOLEAN | tidak | |
| `tempat_mengaji` | VARCHAR(100) | tidak | |
| `metode_mengaji` | VARCHAR(100) | tidak | |
| `jilid_mengaji` | VARCHAR(20) | tidak | |
| `riwayat_belajar` | VARCHAR(10) | tidak | `paud`, `les`, atau `belum` |
| `tempat_belajar` | VARCHAR(100) | tidak | Nama PAUD atau tempat les |
| `ukuran_baju` | VARCHAR(10) | tidak | `S`, `M`, `L`, `XL`, `XXL`, `jumbo` |
| `kebutuhan_khusus` | VARCHAR(30) | tidak | Kode dari daftar pilihan EMIS, bawaan `tidak_ada`. Diisi di formulir pendaftaran (bagian 5). |
| `disabilitas` | VARCHAR(30) | tidak | Kode dari daftar pilihan EMIS, bawaan `tidak_ada`. Diisi di formulir pendaftaran. |

**Data tambahan untuk EMIS** (bagian 5 `docs/alur-dan-aturan.md`). Diisi wali setelah anak diterima, bukan di formulir pendaftaran.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `yang_membiayai` | VARCHAR(20) | tidak | `orang_tua`, `wali`, `sendiri`, `lainnya` |
| `status_tempat_tinggal` | VARCHAR(30) | tidak | Kode dari 10 pilihan EMIS |
| `transportasi` | VARCHAR(30) | tidak | Kode dari 12 pilihan EMIS |
| `jarak_ke_sekolah` | VARCHAR(20) | tidak | Kode dari 5 rentang EMIS |
| `waktu_tempuh` | VARCHAR(20) | tidak | Kode dari 6 rentang EMIS |
| `lintang` | DECIMAL(10,7) | tidak | Koordinat rumah, data sensitif |
| `bujur` | DECIMAL(10,7) | tidak | |
| `nama_kepala_keluarga` | VARCHAR(100) | tidak | |
| `nomor_kip` | VARCHAR(30) | tidak | |
| `nomor_kks` | VARCHAR(30) | tidak | |
| `nomor_pkh` | VARCHAR(30) | tidak | |
| `cita_cita` | VARCHAR(20) | tidak | Kode dari 10 pilihan EMIS |
| `hobi` | VARCHAR(20) | tidak | Kode dari 6 pilihan EMIS |
| `imunisasi` | JSON | tidak | Daftar jenis yang sudah: `hepatitis_b`, `polio`, `bcg`, `campak`, `dpt`, `covid` |
| `data_tambahan_lengkap_pada` | DATETIME | tidak | Diisi saat semua isian wajib data tambahan (alur 5) terisi, dikosongkan jika ada yang dikosongkan lagi. Kosong berarti banner pengingat tampil ke wali. |

**Wali** (hanya terisi jika ayah dan ibu sama-sama `meninggal` atau `tidak_diketahui`): `wali_nama`, `wali_nik`, `wali_tempat_lahir`, `wali_tanggal_lahir`, `wali_pendidikan`, `wali_pekerjaan`, `wali_penghasilan`, `wali_no_hp`. Jenis dan panjangnya sama dengan kolom `ayah_` yang bernama sama, dan semuanya tidak wajib.

**Status**

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `status` | VARCHAR(10) | ya | `calon` (bawaan), `aktif`, `lulus`, `pindah`, `keluar` |
| `tanggal_aktif` | DATE | tidak | Tanggal menjadi Aktif. Dipakai untuk menentukan bulan awal tagihan SPP (bagian 6). |
| `tanggal_keluar` | DATE | tidak | Tanggal status Lulus, Pindah, atau Keluar berlaku. Tagihan baru tidak dibuat sejak tanggal ini. |
| `sekolah_tujuan` | VARCHAR(150) | tidak | Khusus Pindah |
| `alasan_keluar` | VARCHAR(30) | tidak | Kode dari 8 alasan di bagian 4 `docs/alur-dan-aturan.md`. Khusus Pindah dan Keluar. |
| `keterangan_keluar` | TEXT | tidak | Keterangan bebas tentang pindah atau keluar |
| `golongan_darah` | VARCHAR(2) | tidak | `A`, `B`, `O`, `AB`. Diisi wali, Operator, atau wali kelas. |
| `saudara_tiri`, `saudara_angkat` | TINYINT UNSIGNED | tidak | Lembar buku induk. Saudara kandung memakai `jumlah_saudara` |
| `ciri_khusus` | VARCHAR(255) | tidak | Lembar buku induk |
| `asal_ra_tk`, `sekolah_lanjutan` | VARCHAR(150) | tidak | Diisi staf. Mutasi masuk dan sekolah sesudah tamat. |
| `no_ijazah` | VARCHAR(50) | tidak | Diisi staf |
| `tanggal_ijazah` | DATE | tidak | Diisi staf |
| `created_at`, `updated_at` | | | |

- Daftar pilihan ditulis di kode dan sama persis dengan pilihan di EMIS (laporan penjelajahan EMIS, 2026-12-06), agar ekspor dapat langsung disalin: agama (6), pendidikan (11, termasuk Tidak Bersekolah dan Lainnya), pekerjaan (18), penghasilan (10 rentang), kewarganegaraan, status orang tua, kebutuhan khusus, disabilitas, dan semua pilihan data tambahan.
- Kolom `ibu_` mengikuti kolom `ayah_` di atas, termasuk `ibu_kewarganegaraan` dan `ibu_domisili`. Isian ayah dan ibu pada tabel `pendaftaran` (`data_formulir`) memakai nama kolom yang sama.
- Isian data tambahan, wali, dan `alasan_keluar` tidak ada di `data_formulir` pendaftaran, kecuali `kebutuhan_khusus` dan `disabilitas`, yang ikut tersalin saat diterima.
- Formulir pendaftaran adik dapat diisi otomatis dari data orang tua kakaknya yang tertaut ke akun yang sama.

### wilayah
Data wilayah administrasi resmi (kode Kemendagri) untuk pilihan alamat bertingkat. Diisi dari data resmi saat pemasangan, tidak diubah dari dalam aplikasi.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `kode` | VARCHAR(13) | ya | Kunci utama, misalnya `32.15.07.2005`. Pengecualian dari konvensi `id`, karena kode resmi sudah unik dan dipakai langsung sebagai rujukan. |
| `kode_induk` | VARCHAR(13) | tidak | Kode wilayah satu tingkat di atasnya. Kosong untuk provinsi. |
| `nama` | VARCHAR(100) | ya | |
| `tingkat` | VARCHAR(10) | ya | `provinsi`, `kabupaten`, `kecamatan`, `desa` |
| `kode_pos` | CHAR(5) | tidak | Khusus desa/kelurahan. Kosong jika tidak ada di data kode pos. |
| `aktif` | BOOLEAN | ya | Bawaan `true`. `false` untuk kode yang tidak ada lagi di versi data terbaru. |

- Indeks: `kode_induk`.
- Tanpa `created_at` dan `updated_at`, karena isinya data acuan dari luar.
- Kode yang tidak aktif tidak muncul di pilihan alamat, tetapi tetap tampil benar pada alamat yang sudah memakainya.
- Sumber, versi, dan cara pembaruan data ada di bagian 8 `docs/arsitektur.md`.

### penempatan_kelas
Riwayat kelas setiap murid.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` |
| `tanggal_mulai` | DATE | ya | |
| `tanggal_selesai` | DATE | tidak | Hari terakhir murid di kelas itu. Kosong berarti masih berlaku. |
| `created_at`, `updated_at` | | | |

- Indeks: (`murid_id`, `tanggal_mulai`) dan `kelas_id`.
- Pada satu tanggal, seorang murid hanya punya satu penempatan. Aturan ini dijaga aplikasi.
- Pindah kelas di tengah tahun menutup penempatan lama sehari sebelum tanggal pindah, lalu membuka penempatan baru mulai tanggal pindah.

### rencana_kenaikan
Hasil alat kenaikan kelas (bagian 4). Rencana baru diterapkan saat tahun ajaran tujuan diaktifkan.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `tahun_ajaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `tahun_ajaran` tujuan |
| `hasil` | VARCHAR(15) | ya | `naik`, `tinggal_kelas`, atau `lulus` |
| `kelas_tujuan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `kelas` di tahun ajaran tujuan. Wajib kecuali `lulus`. |
| `diterapkan_pada` | DATETIME | tidak | Diisi saat tahun ajaran tujuan diaktifkan |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `tahun_ajaran_id`).
- Saat diterapkan, `naik` dan `tinggal_kelas` membuat penempatan baru mulai tanggal awal tahun ajaran tujuan, dan `lulus` mengubah status murid menjadi Lulus.
- Hasil `tinggal_kelas` di Kelompok B juga dipakai Bendahara untuk menagih Daftar ulang (bagian 6).

### penugasan_guru

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` guru |
| `jenis` | VARCHAR(20) | ya | `wali_kelas` atau `guru_pendamping` |
| `guru_qiraati` | BOOLEAN | ya | Bawaan tidak. Wali kelas atau guru pendamping, satu per kelas pada satu tanggal, dan tidak bertugas di kelas lain pada tahun ajaran itu |
| `tanggal_mulai` | DATE | ya | |
| `tanggal_selesai` | DATE | tidak | Kosong berarti masih berlaku |
| `created_at`, `updated_at` | | | |

- Indeks: `akun_id` dan (`kelas_id`, `jenis`).
- Pada satu tanggal, satu kelas hanya punya satu wali kelas. Aturan ini dijaga aplikasi.

### wali_murid

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |

- Kunci utama: (`akun_id`, `murid_id`).
- `murid_id` unik: satu murid hanya tertaut ke satu akun wali, sedangkan satu akun boleh tertaut ke beberapa murid (Task 14.13). Aplikasi menolak lebih dulu dengan pesan; aturan unik ini pengaman terakhir.
- Memasang dan melepas tautan dicatat di log aktivitas (bagian 3).

### dokumen_murid

Kartu Keluarga dan akta kelahiran yang diunggah di luar formulir PPDB. Berkas dari formulir PPDB tetap di `dokumen_pendaftaran`.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (berkas), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `jenis` | VARCHAR(20) | ya | `kartu_keluarga`, `akta_kelahiran` |
| `berkas` | VARCHAR(255) | ya | Lokasi berkas di folder privat |
| `nama_berkas_asli` | VARCHAR(255) | ya | |
| `ukuran` | INT UNSIGNED | ya | Byte |
| `diunggah_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `jenis`). Mengunggah ulang menimpa baris dan menghapus berkas lamanya, dan dicatat di log aktivitas.

## PPDB
Terkait `docs/alur-dan-aturan.md` bagian 5. Tagihan biaya pendaftaran, biaya penerimaan (uang pangkal, baju seragam, mutu pendidikan, SPP Juli), dan potongan pengunduran diri ada di modul tagihan.

```mermaid
erDiagram
    tahun_ajaran ||--o| periode_ppdb : tujuan
    periode_ppdb ||--o{ periode_dokumen : mewajibkan
    jenis_dokumen ||--o{ periode_dokumen : diwajibkan
    periode_ppdb ||--o{ pendaftaran : menerima
    akun ||--o{ pendaftaran : mendaftarkan
    tingkat ||--o{ pendaftaran : tujuan
    murid |o--o{ pendaftaran : hasil
    pendaftaran ||--o{ dokumen_pendaftaran : melampirkan
    jenis_dokumen ||--o{ dokumen_pendaftaran : jenis
    pendaftaran ||--o{ riwayat_pendaftaran : mencatat
```

### periode_ppdb

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tahun_ajaran_id` | BIGINT UNSIGNED | ya | Unik. Rujukan ke `tahun_ajaran` tujuan. |
| `status` | VARCHAR(10) | ya | `draf` (bawaan), `dibuka`, `ditutup` |
| `tanggal_buka` | DATE | tidak | |
| `tanggal_tutup` | DATE | tidak | |
| `kuota` | SMALLINT UNSIGNED | ya | |
| `jatuh_tempo_uang_pangkal` | DATE | ya | Bawaan 31 Januari sebelum tahun ajaran tujuan |
| `created_at`, `updated_at` | | | |

- Pengiriman formulir mengunci baris periode selama kuota dihitung, agar dua formulir yang dikirim bersamaan tidak melewati kuota.
- Periode berstatus `ditutup` dapat dibuat untuk menampung murid pindahan pada tahun ajaran yang belum punya periode (bagian 5).

### jenis_dokumen
Data induk dokumen pendaftaran.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kode` | VARCHAR(30) | ya | Unik. Bawaan: `kartu_keluarga`, `akta_kelahiran`, `foto_anak`. Jenis tambahan memakai kode dari namanya. |
| `nama` | VARCHAR(100) | ya | Unik |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Foto dari dokumen `foto_anak` disalin menjadi `murid.foto` saat pendaftaran diterima.

### periode_dokumen
Dokumen wajib setiap periode.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `periode_ppdb_id` | BIGINT UNSIGNED | ya | Rujukan ke `periode_ppdb` |
| `jenis_dokumen_id` | BIGINT UNSIGNED | ya | Rujukan ke `jenis_dokumen` |

- Kunci utama: (`periode_ppdb_id`, `jenis_dokumen_id`).

### pendaftaran
Satu baris untuk satu anak, termasuk pendaftaran murid pindahan.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (rincian dan formulir), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `nomor` | VARCHAR(10) | tidak | Unik. Dibuat saat formulir pertama kali dikirim, berurutan per periode, misalnya `2027-0001` (tahun awal tahun ajaran tujuan). |
| `periode_ppdb_id` | BIGINT UNSIGNED | ya | Rujukan ke `periode_ppdb` |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` pendaftar (calon wali) |
| `diisi_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` yang membuat pendaftaran. Sama dengan `akun_id`, atau akun Operator yang mengisi atas nama wali. |
| `jenis` | VARCHAR(10) | ya | `ppdb`, `pindahan`, atau `peralihan` |
| `tingkat_id` | BIGINT UNSIGNED | ya | Rujukan ke `tingkat` tujuan. Diusulkan sistem dari usia, dapat diubah Operator. |
| `status` | VARCHAR(20) | ya | `draf` (bawaan), `dikirim`, `perlu_perbaikan`, `daftar_tunggu`, `diterima`, `ditolak`, `dibatalkan` |
| `nama_lengkap` | VARCHAR(100) | ya | |
| `nik` | CHAR(16) | tidak | Wajib saat dikirim |
| `jenis_kelamin` | CHAR(1) | tidak | Wajib saat dikirim |
| `tanggal_lahir` | DATE | tidak | Wajib saat dikirim. Dipakai untuk cek usia. |
| `data_formulir` | JSON | tidak | Isian formulir lainnya. Nama kuncinya sama dengan nama kolom di `murid`, misalnya `ayah_nama` dan `kode_wilayah`. |
| `dikirim_pada` | DATETIME | tidak | Waktu formulir pertama kali dikirim. Urutan daftar tunggu. |
| `murid_id` | BIGINT UNSIGNED | tidak | Rujukan ke `murid`. Diisi saat diterima. |
| `dikecualikan_pada` | DATETIME | tidak | Dispensasi syarat pembayaran untuk menjadi Aktif (bagian 5) |
| `dikecualikan_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `alasan_pengecualian` | VARCHAR(255) | tidak | |
| `persen_potongan` | TINYINT UNSIGNED | tidak | Persen potongan yang dipakai saat pengunduran diri setelah diterima. Disimpan agar perubahan pengaturan tidak mengubah pembatalan lama. |
| `nominal_potongan` | BIGINT | tidak | Hasil hitung potongan dalam rupiah |
| `total_biaya_penerimaan` | BIGINT | tidak | Dasar hitung persen (bagian 5): jumlah nominal biaya pendaftaran dan keempat tagihan biaya penerimaan saat diterima. Berkurang hanya oleh keringanan Biaya Masuk per murid yang disetujui sesudahnya. Keringanan satu tagihan, keringanan tunggakan, dan potongan tidak mengubahnya. |
| `jatuh_tempo_penerimaan` | DATE | tidak | Jatuh tempo biaya penerimaan yang diisi Operator untuk pindahan (bagian 5). Kosong berarti `periode_ppdb.jatuh_tempo_uang_pangkal`. |
| `created_at`, `updated_at` | | | |

- Indeks: (`periode_ppdb_id`, `status`), (`periode_ppdb_id`, `nik`), `akun_id`, dan `murid_id`.
- NIK yang sama dalam satu periode hanya menjadi peringatan, sehingga tidak dibuat unik di tabel ini (bagian 5).
- **Kursi terisi** dihitung dari pendaftaran berstatus `dikirim`, `perlu_perbaikan`, atau `diterima` pada periode itu, termasuk jenis `pindahan`, ditambah pendaftaran jenis `peralihan` berstatus `draf`. Pendaftaran yang dihitung selalu sudah ditagih biaya pendaftaran. Tagihan biaya pendaftaran `peralihan` dibuat saat pendaftarannya dibuat (bagian 5).
- Alasan penolakan dan pembatalan, beserta pelaku dan waktunya, disimpan di `riwayat_pendaftaran`. Karena itu tabel ini tidak memakai kolom pembatalan bersama (`alasan_batal`, `dibatalkan_oleh_id`, `dibatalkan_pada`).
- Saat diterima, isi `data_formulir` beserta kolom inti disalin ke `murid` (bagian 5). Pendaftaran tetap disimpan apa adanya sebagai catatan.
- Formulir pendaftaran adik dapat diisi awal dari data murid kakaknya yang tertaut ke akun yang sama.

### dokumen_pendaftaran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (berkas), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `pendaftaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `pendaftaran` |
| `jenis_dokumen_id` | BIGINT UNSIGNED | ya | Rujukan ke `jenis_dokumen` |
| `berkas` | VARCHAR(255) | ya | Lokasi berkas |
| `nama_berkas_asli` | VARCHAR(255) | ya | |
| `ukuran` | INT UNSIGNED | ya | Dalam byte |
| `status` | VARCHAR(10) | ya | `menunggu` (bawaan), `diterima`, `ditolak` |
| `catatan` | VARCHAR(255) | tidak | Wajib jika `ditolak` |
| `diperiksa_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `diperiksa_pada` | DATETIME | tidak | |
| `created_at`, `updated_at` | | | |

- Unik: (`pendaftaran_id`, `jenis_dokumen_id`).
- Saat wali mengunggah ulang dokumen yang ditolak, berkas lama diganti dan dihapus dari penyimpanan, lalu status kembali `menunggu`. Penggantian berkas dicatat di log aktivitas.

### riwayat_pendaftaran
Hanya ditambah, sehingga hanya punya `created_at`.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `pendaftaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `pendaftaran` |
| `status_lama` | VARCHAR(20) | tidak | Kosong untuk baris pertama |
| `status_baru` | VARCHAR(20) | ya | |
| `catatan` | TEXT | tidak | Alasan penolakan atau pembatalan, catatan perbaikan, atau alasan membuka kembali keputusan |
| `oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Kosong untuk perubahan otomatis oleh sistem. |
| `created_at` | | | |

- Indeks: `pendaftaran_id`.

### pengecualian_tunggakan_ppdb
Akun wali yang menunggak tetapi diizinkan mengirim formulir PPDB pada satu periode (bagian 5, Pendaftaran).

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` wali |
| `periode_ppdb_id` | BIGINT UNSIGNED | ya | Rujukan ke `periode_ppdb` yang sedang Dibuka saat diberikan |
| `alasan` | VARCHAR(500) | ya | |
| `dibuat_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` pemberi |
| `created_at`, `updated_at` | | | |

- Unik: (`akun_id`, `periode_ppdb_id`).

## Tagihan dan pembayaran
Terkait `docs/alur-dan-aturan.md` bagian 6. Tabel `akun_kas` ada di modul kas.

```mermaid
erDiagram
    jenis_tagihan ||--o{ penagihan : jenis
    jenis_tagihan ||--o{ tagihan : jenis
    penagihan |o--o{ tagihan : membuat
    murid ||--o{ tagihan : ditagih
    pendaftaran |o--o{ tagihan : asal
    pembayaran ||--|{ pembayaran_tagihan : dibagi
    tagihan ||--o{ pembayaran_tagihan : dibayar
    akun_kas ||--o{ pembayaran : menerima
    tagihan ||--o{ pengembalian : dikembalikan
    akun_kas ||--o{ pengembalian : mengeluarkan
    murid ||--o{ keringanan_murid : diringankan
    keringanan_murid |o--o{ tagihan : memotong
    murid |o--o{ keringanan_tagihan : diringankan
```

### jenis_tagihan

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kode` | VARCHAR(30) | tidak | Unik. Diisi untuk jenis bawaan yang dipakai alur otomatis: `biaya_pendaftaran`, `uang_pangkal`, `baju_seragam`, `mutu_pendidikan`, `daftar_ulang`, `spp`, `biaya_kegiatan`. Jenis buatan Bendahara tidak punya kode. |
| `nama` | VARCHAR(100) | ya | Unik |
| `sifat` | VARCHAR(10) | ya | `bulanan` atau `sekali` |
| `nominal_bawaan` | BIGINT | tidak | Kosong untuk Biaya kegiatan, karena nominalnya diisi per kegiatan |
| `boleh_dicicil` | BOOLEAN | ya | |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

### penagihan
Satu kali pembuatan tagihan secara massal, misalnya SPP satu bulan, Daftar ulang satu tahun, atau satu kegiatan untuk satu kelas. Dipakai untuk melihat semua tagihan dari satu kegiatan dan untuk membayarnya dari tabungan sekaligus (bagian 7).

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `jenis_tagihan_id` | BIGINT UNSIGNED | ya | Rujukan ke `jenis_tagihan` |
| `nama` | VARCHAR(150) | ya | Misalnya "SPP Agustus 2027" atau "Outbound semester Ganjil" |
| `nominal` | BIGINT | ya | |
| `jatuh_tempo` | DATE | ya | |
| `sasaran` | JSON | ya | Kelas, tingkat, atau daftar murid yang dipilih |
| `dibuat_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Kosong jika dibuat otomatis oleh sistem, misalnya SPP bulanan. |
| `created_at`, `updated_at` | | | |

### tagihan

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (tautan Bayar Tagihan Ini (`?tagihan=`)), diisi otomatis saat baris dibuat (Task 14.26). |
| `murid_id` | BIGINT UNSIGNED | tidak | Rujukan ke `murid`. Kosong hanya untuk tagihan biaya pendaftaran yang anaknya belum diterima, lalu diisi saat diterima (keputusan pemilik projek 2026-12-04, dikerjakan Task 4.3). |
| `jenis_tagihan_id` | BIGINT UNSIGNED | ya | Rujukan ke `jenis_tagihan` |
| `penagihan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `penagihan`. Kosong untuk tagihan satuan, misalnya biaya PPDB atau SPP susulan murid pindahan. |
| `pendaftaran_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pendaftaran`, untuk biaya pendaftaran dan biaya penerimaan |
| `nama` | VARCHAR(150) | ya | Nama yang tampil ke wali, misalnya "SPP Juli 2027" |
| `bulan` | DATE | tidak | Khusus jenis bulanan: tanggal 1 bulan tagihan |
| `nominal` | BIGINT | ya | |
| `nominal_penuh` | BIGINT | tidak | Nominal sebelum keringanan apa pun, diisi saat keringanan pertama (per murid, satu tagihan, atau tunggakan). Kosong berarti tidak pernah diringankan. |
| `keringanan_murid_id` | BIGINT UNSIGNED | tidak | Rujukan ke `keringanan_murid` yang memotong tagihan ini. Dipakai label wali dan rekap keringanan. |
| `potongan_keringanan` | BIGINT | ya | Bawaan 0. Potongan keringanan per murid yang benar-benar diterapkan. |
| `terbayar` | BIGINT | ya | Bawaan 0 |
| `jatuh_tempo` | DATE | ya | |
| `status` | VARCHAR(15) | ya | `belum_dibayar` (bawaan), `sebagian`, `lunas`, `dibatalkan` |
| `lunas_pada` | DATETIME | tidak | Waktu tagihan menjadi `lunas` (juga karena keringanan). Diisi saat hitung ulang status, dikosongkan bila tidak lagi lunas. Dipakai urutan tab Lunas (Task 14.7) |
| `saldo_awal` | BOOLEAN | ya | `true` untuk tunggakan lama hasil impor |
| `keterangan` | VARCHAR(255) | tidak | Misalnya "potongan pengunduran diri 30%" |
| `dibuat_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Kosong jika dibuat otomatis. |
| `alasan_batal`, `dibatalkan_oleh_id`, `dibatalkan_pada` | | tidak | Kolom pembatalan bersama |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `jenis_tagihan_id`, `bulan`), sehingga satu murid hanya punya satu SPP per bulan. Untuk jenis sekali, `bulan` kosong dan tidak terkena batasan ini.
- Indeks: (`murid_id`, `status`), (`status`, `jatuh_tempo`), `penagihan_id`, dan `pendaftaran_id`.
- Kunci asing `pendaftaran_id` dipasang oleh migrasi tabel `pendaftaran`, karena tabel `tagihan` dibuat lebih dulu.
- `CHECK`: `0 <= terbayar <= nominal`, dan `murid_id` atau `pendaftaran_id` terisi.
- `terbayar` = jumlah bagian pembayaran berstatus `sah` − jumlah pengembalian berstatus `sah`. Nilai ini dan `status` dihitung ulang di dalam transaksi yang sama setiap kali pembayaran, pembatalan, atau pengembalian dicatat. Keduanya tidak diubah manual.
- Tunggakan adalah tagihan dengan `status` `belum_dibayar` atau `sebagian` yang `jatuh_tempo`-nya sudah lewat.
- Keringanan dan potongan pengunduran diri mengubah `nominal`. Nilai lama dan nilai baru tercatat di log aktivitas. Tagihan yang `nominal_penuh` − `nominal` lebih besar dari `potongan_keringanan` pernah diberi keringanan satu tagihan atau tunggakan, sehingga dilewati saat keringanan per murid disetujui.

### pembayaran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (kuitansi dan bukti transfer), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `nomor_kuitansi` | VARCHAR(20) | tidak | Unik. Dibuat saat pembayaran menjadi `sah`, misalnya `KW-2027-00001`. Kosong untuk `saldo_awal`. |
| `cara` | VARCHAR(20) | ya | `unggah_wali`, `dicatat_bendahara`, `dari_tabungan`, atau `saldo_awal` (pembayaran lama, sebelum tanggal mulai pembukuan) |
| `metode` | VARCHAR(10) | ya | `tunai`, `transfer`, atau `tabungan` |
| `jumlah` | BIGINT | ya | `CHECK` lebih dari 0 |
| `tanggal_bayar` | DATE | ya | Tanggal transfer atau tanggal uang tunai diterima |
| `bank_asal` | VARCHAR(50) | tidak | Untuk transfer |
| `bukti` | VARCHAR(255) | tidak | Lokasi berkas bukti transfer |
| `akun_kas_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun_kas` tempat uang masuk. Wajib, kecuali untuk `saldo_awal`. |
| `akun_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` wali yang mengunggah bukti |
| `dicatat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` yang membuat catatan ini |
| `status` | VARCHAR(20) | ya | `menunggu_verifikasi`, `sah`, `ditolak`, `dibatalkan` |
| `diverifikasi_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` yang menandai `sah` atau `ditolak` |
| `sah_pada` | DATETIME | tidak | Dipakai untuk tahun nomor kuitansi dan tanggal pengesahan di kuitansi |
| `alasan_tolak` | VARCHAR(255) | tidak | Wajib jika `ditolak` |
| `ditolak_pada` | DATETIME | tidak | Waktu bukti ditolak. Dipakai urutan tab Ditolak (Task 14.7) |
| `keterangan` | VARCHAR(255) | tidak | |
| `alasan_batal`, `dibatalkan_oleh_id`, `dibatalkan_pada` | | tidak | Kolom pembatalan bersama |
| `created_at`, `updated_at` | | | |

- Indeks: (`status`, `created_at`), `tanggal_bayar`, dan `akun_id`.
- Satu tagihan hanya boleh punya satu pembayaran `menunggu_verifikasi`. Aturan ini dijaga aplikasi.
- Untuk `dari_tabungan`, catatan penggunaan tabungan merujuk pembayaran ini (modul tabungan).
- `CHECK`: `akun_kas_id` kosong jika dan hanya jika `cara` bernilai `saldo_awal`.
- Pembayaran `saldo_awal` langsung `sah` dan tidak punya baris `transaksi_kas`, karena uangnya sudah termasuk di saldo awal akun kas. Aturan berikut dijaga aplikasi: hanya untuk tagihan pendaftaran jenis `peralihan`, dan `tanggal_bayar` sebelum `tanggal_saldo_awal` akun kas yang paling awal (tanggal mulai).

### pembayaran_tagihan
Pembagian satu pembayaran ke tagihan-tagihannya.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `pembayaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `pembayaran` |
| `tagihan_id` | BIGINT UNSIGNED | ya | Rujukan ke `tagihan` |
| `jumlah` | BIGINT | ya | `CHECK` lebih dari 0 |
| `created_at`, `updated_at` | | | |

- Unik: (`pembayaran_id`, `tagihan_id`).
- Indeks: `tagihan_id`.
- Jumlah semua baris sama dengan `pembayaran.jumlah`. Aturan ini dan aturan jenis yang tidak boleh dicicil dijaga aplikasi (bagian 6).

### pengembalian
Uang yang dikembalikan ke wali, misalnya kelebihan bayar uang pangkal Calon yang mundur.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tagihan_id` | BIGINT UNSIGNED | ya | Rujukan ke `tagihan` asal uang |
| `jumlah` | BIGINT | ya | `CHECK` lebih dari 0 |
| `tanggal` | DATE | ya | |
| `akun_kas_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun_kas` sumber uang keluar |
| `penerima` | VARCHAR(100) | ya | |
| `alasan` | VARCHAR(255) | ya | |
| `kelebihan_pengunduran` | BOOLEAN | ya | Bawaan `false`. `true` untuk pengembalian kelebihan bayar pengunduran diri (bagian 5), yang ikut menurunkan `nominal` tagihannya atau membatalkannya jika seluruh uangnya kembali. Pembatalan pengembalian ini memulihkan nominal dan statusnya. |
| `status` | VARCHAR(10) | ya | `sah` atau `dibatalkan` |
| `dicatat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `alasan_batal`, `dibatalkan_oleh_id`, `dibatalkan_pada` | | tidak | Kolom pembatalan bersama |
| `created_at`, `updated_at` | | | |

- Pengembalian tidak boleh melebihi `terbayar` tagihan asalnya.
- Tagihan biaya penerimaan anak yang mengundurkan diri setelah diterima hanya dikembalikan lewat Kembalikan Kelebihan, agar nominalnya ikut turun.

### keringanan_murid
Keringanan persen per murid (bagian 6, Keringanan). Satu baris satu keputusan. Persennya tidak pernah diubah: mengubah persen berarti pengajuan baru.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `sasaran` | VARCHAR(15) | ya | `biaya_masuk` atau `spp` |
| `persen` | TINYINT UNSIGNED | ya | 1 sampai 99 |
| `kategori` | VARCHAR(20) | ya | `anak_pegawai`, `yatim`, `piatu`, `yatim_piatu`, `kurang_mampu`, `lainnya` |
| `keterangan` | VARCHAR(500) | ya | Alasan. Hanya untuk staf, tidak dikirim ke portal wali. |
| `berlaku_mulai`, `berlaku_sampai` | DATE | tidak | Khusus SPP: tanggal 1 bulan. `berlaku_sampai` kosong berarti tanpa batas. Kosong untuk Biaya Masuk. |
| `status` | VARCHAR(10) | ya | `diajukan` (bawaan), `berlaku`, `ditolak`, `ditarik`, `berakhir` |
| `diajukan_oleh_id`, `diajukan_pada` | | ya | Rujukan ke `akun` pengaju dan waktunya |
| `diputuskan_oleh_id`, `diputuskan_pada` | | tidak | Persetujuan atau penolakan |
| `catatan_keputusan` | VARCHAR(500) | tidak | Wajib saat ditolak |
| `alasan_pencabutan`, `pencabutan_diajukan_oleh_id`, `pencabutan_diajukan_pada` | | tidak | Pengajuan pencabutan yang menunggu. Status tetap `berlaku` selama menunggu. |
| `diakhiri_oleh_id`, `diakhiri_pada` | | tidak | Saat ditarik, dicabut, atau digantikan |
| `created_at`, `updated_at` | | | |

- Indeks: (`murid_id`, `sasaran`, `status`) dan (`status`, `diajukan_pada`).
- Satu murid hanya punya satu baris `berlaku` dan satu baris `diajukan` per sasaran. Aturan ini dijaga aplikasi di dalam kunci baris murid.
- SPP yang `berakhir` tetap memotong sampai `berlaku_sampai`-nya, sehingga pencabutan berlaku mulai bulan berikutnya. Masa berlaku yang lama dan penggantinya tidak pernah bertumpuk.

### keringanan_tagihan
Satu baris satu tindakan keringanan pada tagihan yang sudah terbit: satu tagihan, atau banyak tagihan lewat keringanan tunggakan. Rincian per tagihan ada di log dengan kode kelompok yang sama. Dipakai rekap keringanan.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | tidak | Rujukan ke `murid`. Kosong untuk biaya pendaftaran anak yang belum diterima. |
| `jenis` | VARCHAR(15) | ya | `satu_tagihan` atau `tunggakan` |
| `sisa_sebelum`, `sisa_sesudah` | BIGINT UNSIGNED | ya | Sisa yang harus dibayar sebelum dan sesudah keringanan |
| `alasan` | VARCHAR(255) | ya | |
| `dibuat_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Indeks: `created_at`.

## Kas dan tabungan
Terkait `docs/alur-dan-aturan.md` bagian 7.

Kas dan tabungan masing-masing punya satu **buku besar**, yaitu `transaksi_kas` dan `mutasi_tabungan`. Barisnya hanya ditambah, tidak pernah diubah atau dihapus, sehingga hanya punya `created_at`. Membatalkan sebuah baris berarti menambah **baris pembalik** dengan nominal yang sama, yang merujuk baris asal lewat `membatalkan_id`. Baris pembalik selalu memakai tanggal baris asal. Karena itu, buku besar tidak memakai kolom pembatalan bersama.

```mermaid
erDiagram
    akun_kas ||--o{ transaksi_kas : mencatat
    kategori_kas |o--o{ transaksi_kas : kategori
    jenis_tagihan |o--o| kategori_kas : kategori_otomatis
    pembayaran |o--o{ transaksi_kas : sumber
    pengembalian |o--o{ transaksi_kas : sumber
    setoran_tabungan |o--o{ transaksi_kas : sumber
    mutasi_tabungan |o--o{ transaksi_kas : sumber
    murid ||--o| tabungan : memiliki
    tabungan ||--o{ mutasi_tabungan : mencatat
    kelas |o--o{ setoran_tabungan : dicatat_di
    setoran_tabungan ||--|{ setoran_tabungan_rincian : berisi
    murid ||--o{ setoran_tabungan_rincian : menyetor
    setoran_tabungan_rincian |o--o{ mutasi_tabungan : sumber
    pembayaran |o--o{ mutasi_tabungan : sumber
    akun_kas |o--o{ setoran_tabungan : menyimpan
    akun_kas |o--o{ mutasi_tabungan : penarikan
```

### bank
Daftar nama bank dan dompet digital untuk pilihan di isian bank. Disusun dari daftar OJK Juni 2026 (`referensi/Daftar Alamat Kantor Pusat Bank Umum Dan Syariah - Juni 2026.xlsx`), tanpa kantor cabang bank asing dan bank kecil yang jarang dipakai wali; yang tidak ada diketik lewat pilihan Lainnya.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(50) | ya | Unik. Nama yang dikenal wali, misalnya "Bank BCA" atau "GoPay". |
| `jenis` | VARCHAR(15) | ya | `bank` atau `dompet_digital` |
| `kelompok` | VARCHAR(15) | ya | Judul kelompok di pilihan: `bank`, `bank_digital`, `bank_syariah`, `bank_daerah`, atau `dompet_digital` (enum `KelompokBank`, yang juga menurunkan `jenis`) |
| `created_at`, `updated_at` | | | |

- Tidak merujuk dan tidak dirujuk tabel lain. Kolom `akun_kas.nama_bank` dan `pembayaran.bank_asal` menyimpan teks, bukan `id`, sehingga bank yang kelak dihapus dari daftar tidak mengubah data lama.
- Pilihan rekening tujuan sekolah hanya memuat `jenis` `bank`. Pilihan bank asal wali memuat keduanya.

### akun_kas

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | Unik. Misalnya "Kas tunai", "Kas kecil", "BSI sekolah". |
| `jenis` | VARCHAR(5) | ya | `tunai` atau `bank` |
| `nama_bank` | VARCHAR(50) | tidak | Wajib untuk `bank`. Berupa teks nama bank yang dipilih dari tabel `bank` (jenis `bank`) atau diketik lewat pilihan Lainnya. |
| `nomor_rekening` | VARCHAR(30) | tidak | Wajib untuk `bank` |
| `atas_nama` | VARCHAR(100) | tidak | Wajib untuk `bank` |
| `tampil_ke_wali` | BOOLEAN | ya | Bawaan `false`. Hanya untuk `bank`. Rekening yang ditandai menjadi pilihan rekening tujuan saat wali mengunggah bukti transfer (bagian 6). |
| `saldo_awal` | BIGINT | ya | Bawaan 0 |
| `tanggal_saldo_awal` | DATE | ya | Tanggal mulai, atau tanggal akun dibuat jika dibuat setelahnya |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Saldo tidak disimpan. Saldo dihitung dari `saldo_awal` ditambah semua baris `transaksi_kas` akun itu (lihat di bawah).
- Akun hanya dapat dinonaktifkan jika saldonya nol, dan tidak dapat menjadi akun bawaan di pengaturan selama nonaktif.

### kategori_kas

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | |
| `arah` | VARCHAR(6) | ya | `masuk` atau `keluar` |
| `jenis_tagihan_id` | BIGINT UNSIGNED | tidak | Unik. Rujukan ke `jenis_tagihan`. Diisi untuk kategori uang masuk yang dibuat otomatis bersama jenis tagihan, misalnya kategori "SPP". |
| `kode` | VARCHAR(30) | tidak | Unik. Diisi untuk kategori otomatis yang tidak tertaut ke jenis tagihan: `pengembalian` (uang keluar "Pengembalian Uang", bagian 7). |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Unik: (`nama`, `arah`).
- Kategori otomatis, yaitu yang tertaut ke jenis tagihan atau berkode, tidak dapat dipilih untuk catatan manual, diubah, atau dihapus. Dengan begitu, laporan SPP masuk hanya berisi pembayaran wali.

### transaksi_kas
Buku besar kas. Satu baris untuk setiap uang masuk, uang keluar, titipan tabungan masuk atau keluar, dan pindah dana.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tanggal` | DATE | ya | Dari tanggal saldo awal akunnya sampai hari ini |
| `akun_kas_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun_kas`. Untuk pindah dana, akun asal. |
| `jenis` | VARCHAR(15) | ya | `masuk`, `keluar`, `titipan_masuk`, `titipan_keluar`, atau `pindah` |
| `akun_kas_tujuan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun_kas`. Wajib untuk `pindah`, dan tidak boleh sama dengan `akun_kas_id`. |
| `kategori_kas_id` | BIGINT UNSIGNED | tidak | Rujukan ke `kategori_kas`. Wajib untuk `masuk` dan `keluar`, dengan arah yang sama. |
| `nominal` | BIGINT | ya | `CHECK` lebih dari 0 |
| `keterangan` | VARCHAR(255) | tidak | Untuk baris pembalik, wajib diisi alasan pembatalan |
| `nota` | VARCHAR(255) | tidak | Lokasi berkas foto nota |
| `pembayaran_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pembayaran`, untuk uang masuk dari pembayaran wali |
| `pengembalian_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pengembalian`, untuk uang keluar pengembalian |
| `setoran_tabungan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `setoran_tabungan`, untuk titipan masuk saat setoran diposting |
| `mutasi_tabungan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `mutasi_tabungan`, untuk titipan keluar saat penarikan tunai atau bayar tagihan dari tabungan |
| `membatalkan_id` | BIGINT UNSIGNED | tidak | Unik. Rujukan ke baris `transaksi_kas` yang dibatalkan oleh baris ini. |
| `dicatat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at` | | | |

- Indeks: (`akun_kas_id`, `tanggal`), (`akun_kas_tujuan_id`, `tanggal`), `tanggal`, `pembayaran_id`, `pengembalian_id`, `setoran_tabungan_id`, dan `mutasi_tabungan_id`.
- **Saldo akun** = `saldo_awal` + `masuk` + `titipan_masuk` + `pindah` yang masuk ke akun ini − `keluar` − `titipan_keluar` − `pindah` yang keluar dari akun ini. Baris pembalik dihitung dengan tanda kebalikan dari baris asalnya.
- Pindah dana dicatat sebagai satu baris `pindah`, sehingga pengurangan di akun asal dan penambahan di akun tujuan selalu terjadi bersamaan.
- Satu pembayaran wali yang Sah, kecuali `saldo_awal`, dicatat sebagai satu baris `masuk` untuk setiap jenis tagihan yang dibayarnya, dengan kategori yang tertaut ke jenis itu. Pembayaran SPP dan Biaya kegiatan sekaligus menjadi dua baris dengan `pembayaran_id` yang sama.
- Baris yang dibuat otomatis dari pembayaran, pengembalian, atau tabungan hanya dapat dibatalkan lewat catatan asalnya. Baris pembaliknya juga dibuat otomatis.
- Baris asal yang sudah punya baris pembalik ditampilkan sebagai Dibatalkan. Baris asal dan pembaliknya bertanggal sama, sehingga laporan periode itu dapat menyembunyikan keduanya.

### tabungan
Rekening tabungan satu murid.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | ya | Unik. Rujukan ke `murid`. |
| `saldo` | BIGINT | ya | Bawaan 0. `CHECK` tidak kurang dari 0. |
| `created_at`, `updated_at` | | | |

- Dibuat otomatis saat pertama dibutuhkan: mutasi pertama, termasuk saldo awal yang diimpor. Murid tanpa baris dianggap bersaldo 0. Cara ini sama hasilnya dengan membuat rekening saat murid menjadi Aktif (bagian 7), tanpa bergantung pada setiap jalan menjadi Aktif.
- `saldo` adalah jumlah semua baris `mutasi_tabungan` rekening itu. Nilai ini diperbarui di dalam transaksi yang sama setiap kali mutasi dicatat, dan tidak diubah manual.
- Setiap penggunaan tabungan mengunci baris rekening sampai transaksi selesai. Dengan begitu, dua penggunaan yang dicatat bersamaan tidak dapat membuat saldo kurang dari nol. Jika terjadi juga, `CHECK` menolaknya.

### setoran_tabungan
Satu catatan setoran, baik yang dicatat wali kelas untuk banyak anak maupun yang dicatat langsung oleh Bendahara.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `cara` | VARCHAR(20) | ya | `lewat_wali_kelas` atau `langsung` |
| `kelas_id` | BIGINT UNSIGNED | tidak | Rujukan ke `kelas`. Wajib untuk `lewat_wali_kelas`. |
| `tanggal` | DATE | ya | Tanggal uang dikumpulkan dari anak |
| `status` | VARCHAR(10) | ya | `dicatat`, `diposting`, atau `dibatalkan`. Setoran `langsung` langsung `diposting`. |
| `dicatat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` wali kelas atau Bendahara |
| `akun_kas_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun_kas` tempat uang disimpan. Diisi saat diposting. |
| `tanggal_diposting` | DATE | tidak | Tanggal uang diterima Bendahara. Dipakai sebagai tanggal titipan masuk dan tanggal mutasi tabungan. |
| `diposting_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `alasan_batal`, `dibatalkan_oleh_id`, `dibatalkan_pada` | | tidak | Kolom pembatalan bersama |
| `created_at`, `updated_at` | | | |

- Indeks: (`kelas_id`, `status`) dan (`status`, `tanggal`).
- Saat diposting, sistem membuat satu baris `mutasi_tabungan` per anak dan satu baris `titipan_masuk` di `transaksi_kas` sebesar total uang yang diterima.
- Membatalkan setoran yang sudah diposting membuat baris pembalik di kedua buku besar. Pembatalan ditolak jika saldo tabungan salah satu anak akan menjadi kurang dari nol, karena uangnya sudah terpakai.

### setoran_tabungan_rincian

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `setoran_tabungan_id` | BIGINT UNSIGNED | ya | Rujukan ke `setoran_tabungan` |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `nominal_dicatat` | BIGINT | ya | Nominal yang dicatat wali kelas. `CHECK` lebih dari 0. |
| `nominal_diterima` | BIGINT | tidak | Nominal yang diterima Bendahara. Diisi saat diposting. `CHECK` tidak kurang dari 0. |
| `keterangan` | VARCHAR(255) | tidak | Wajib jika `nominal_diterima` berbeda dari `nominal_dicatat` |
| `created_at`, `updated_at` | | | |

- Unik: (`setoran_tabungan_id`, `murid_id`).
- Indeks: `murid_id`.

### mutasi_tabungan
Buku besar tabungan. Satu baris untuk setiap uang yang masuk ke atau keluar dari rekening tabungan.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tabungan_id` | BIGINT UNSIGNED | ya | Rujukan ke `tabungan` |
| `tanggal` | DATE | ya | Dari tanggal mulai pembukuan sampai hari ini; saldo awal bertanggal tanggal mulai |
| `jenis` | VARCHAR(15) | ya | `saldo_awal`, `setoran`, `bayar_tagihan`, atau `penarikan` |
| `nominal` | BIGINT | ya | `CHECK` lebih dari 0 |
| `setoran_tabungan_rincian_id` | BIGINT UNSIGNED | tidak | Rujukan ke `setoran_tabungan_rincian`. Wajib untuk `setoran`. |
| `pembayaran_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pembayaran`. Wajib untuk `bayar_tagihan`. |
| `akun_kas_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun_kas` sumber uang. Wajib untuk `penarikan`. |
| `penerima` | VARCHAR(100) | tidak | Wajib untuk `penarikan`. Nama orang tua atau wali yang menerima uang. |
| `pembagian_akhir_tahun` | BOOLEAN | ya | Bawaan `false`. `true` untuk potongan dan penarikan saat pembagian akhir tahun. |
| `keterangan` | VARCHAR(255) | tidak | Wajib untuk penarikan murid Aktif di luar bulan pembagian, dan untuk baris pembalik |
| `membatalkan_id` | BIGINT UNSIGNED | tidak | Unik. Rujukan ke baris `mutasi_tabungan` yang dibatalkan oleh baris ini. |
| `dicatat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at` | | | |

- Indeks: (`tabungan_id`, `tanggal`), `setoran_tabungan_rincian_id`, dan `pembayaran_id`.
- `saldo_awal` dan `setoran` menambah saldo. `bayar_tagihan` dan `penarikan` menguranginya. Baris pembalik dihitung dengan tanda kebalikan.
- `saldo_awal` tidak punya baris di `transaksi_kas`, karena uangnya sudah termasuk di saldo awal akun kas.
- `penarikan` dan `bayar_tagihan` masing-masing punya baris `titipan_keluar` di `transaksi_kas`. `bayar_tagihan` juga punya baris `masuk` dari pembayarannya.
- Pembagian akhir tahun tidak punya tabel sendiri. Usulan potongan dihitung saat halaman dibuka. Saat Bendahara menandai anak yang uangnya sudah diserahkan, sistem mencatat pembayaran dari tabungan dan penarikan dengan `pembagian_akhir_tahun` bernilai `true`.

## Absensi murid dan pengumuman
Terkait `docs/alur-dan-aturan.md` bagian 8.

```mermaid
erDiagram
    kelas ||--o{ absensi_kelas : disimpan
    kelas ||--o{ absensi_murid : tercatat_di
    murid ||--o{ absensi_murid : diabsen
    pengajuan_izin |o--o{ absensi_murid : mengisi
    murid ||--o{ pengajuan_izin : untuk
    akun ||--o{ pengajuan_izin : mengajukan
    pengumuman ||--o{ lampiran_pengumuman : melampirkan
    pengumuman ||--o{ penerima_pengumuman : dikirim_ke
    akun ||--o{ penerima_pengumuman : menerima
```

### hari_libur

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tanggal_mulai` | DATE | ya | |
| `tanggal_selesai` | DATE | ya | Sama dengan `tanggal_mulai` untuk libur satu hari |
| `keterangan` | VARCHAR(150) | ya | Misalnya "Libur Idulfitri" |
| `pegawai_tetap_masuk` | BOOLEAN | ya | Bawaan `false`. `true` berarti hari itu libur untuk murid, tetapi tetap hari kerja pegawai (bagian 10). |
| `dibuat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Indeks: (`tanggal_mulai`, `tanggal_selesai`).
- Hari libur boleh diubah dan dihapus. Perubahan dicatat di log aktivitas.

### absensi_kelas
Penanda bahwa absensi satu kelas pada satu tanggal sudah disimpan. Hari efektif tanpa baris ini berstatus Belum diisi.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` |
| `tanggal` | DATE | ya | |
| `disimpan_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` yang pertama kali menyimpan |
| `created_at`, `updated_at` | | | |

- Unik: (`kelas_id`, `tanggal`).

### absensi_murid

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `tanggal` | DATE | ya | |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` tempat murid ditempatkan pada tanggal itu |
| `status` | VARCHAR(5) | ya | `hadir`, `sakit`, `izin`, atau `alpa` |
| `keterangan` | VARCHAR(255) | tidak | |
| `pengajuan_izin_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pengajuan_izin` jika status diisi dari pengajuan wali |
| `diubah_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` yang terakhir mengisi atau mengubah |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `tanggal`).
- Indeks: (`kelas_id`, `tanggal`) dan `pengajuan_izin_id`.
- Baris dari pengajuan yang diterima dapat ada sebelum `absensi_kelas` disimpan. Hari itu tetap Belum diisi untuk kelasnya sampai guru menyimpan absensi kelas (bagian 8).
- Koreksi status setelah absensi kelas disimpan dicatat di log aktivitas beserta status lama dan status baru.
- Saat tanggal dijadikan hari libur, baris `absensi_murid` dan `absensi_kelas` pada tanggal itu dihapus setelah dikonfirmasi. Penghapusan dicatat di log aktivitas.

### pengajuan_izin

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (lampiran), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` wali yang mengajukan |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` anak saat pengajuan dikirim. Menentukan wali kelas yang memproses. |
| `jenis` | VARCHAR(5) | ya | `sakit` atau `izin` |
| `tanggal_mulai` | DATE | ya | Paling lama 7 hari sebelum hari pengajuan |
| `tanggal_selesai` | DATE | ya | Paling lambat akhir semester berjalan |
| `keterangan` | VARCHAR(255) | ya | |
| `lampiran` | VARCHAR(255) | tidak | Lokasi berkas foto, misalnya surat dokter |
| `status` | VARCHAR(10) | ya | `diajukan` (bawaan), `diterima`, `ditolak`, atau `dibatalkan` |
| `diproses_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` wali kelas atau Operator |
| `diproses_pada` | DATETIME | tidak | |
| `alasan_tolak` | VARCHAR(255) | tidak | Wajib jika `ditolak` |
| `dibatalkan_pada` | DATETIME | tidak | Diisi saat wali membatalkan. Wali tidak perlu mengisi alasan. |
| `created_at`, `updated_at` | | | |

- Indeks: (`kelas_id`, `status`) dan (`murid_id`, `tanggal_mulai`).
- Pemeriksaan tanggal bertumpuk dengan pengajuan `diajukan` atau `diterima` lain untuk anak yang sama dijaga aplikasi.

### pengumuman

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (halaman Pengumuman di portal (`?baca=`)), diisi otomatis saat baris dibuat (Task 14.26). |
| `judul` | VARCHAR(150) | ya | |
| `isi` | TEXT | ya | |
| `sasaran` | VARCHAR(15) | ya | `semua`, `tingkat`, `kelas`, atau `pendaftar_ppdb` |
| `sasaran_rincian` | JSON | tidak | Daftar `id` tingkat, kelas, atau periode PPDB yang dipilih. Kosong untuk `semua`. |
| `kirim_email` | BOOLEAN | ya | Bawaan `false` |
| `status` | VARCHAR(10) | ya | `draf` (bawaan), `terbit`, atau `ditarik` |
| `dibuat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `terbit_pada` | DATETIME | tidak | |
| `diperbarui_pada` | DATETIME | tidak | Diisi saat pengumuman diubah setelah terbit. Dasar tanda **Diperbarui** di sisi wali. |
| `ditarik_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `ditarik_pada` | DATETIME | tidak | |
| `created_at`, `updated_at` | | | |

- Indeks: (`status`, `terbit_pada`) dan `dibuat_oleh_id`.
- Pengumuman berstatus `draf` boleh dihapus. Pengumuman yang pernah terbit hanya dapat ditarik.

### lampiran_pengumuman

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (lampiran), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `pengumuman_id` | BIGINT UNSIGNED | ya | Rujukan ke `pengumuman` |
| `berkas` | VARCHAR(255) | ya | Lokasi berkas |
| `nama_berkas_asli` | VARCHAR(255) | ya | |
| `jenis_berkas` | VARCHAR(100) | ya | Jenis MIME, misalnya `image/jpeg` atau `application/pdf` |
| `ukuran` | INT UNSIGNED | ya | Dalam byte |
| `urutan` | TINYINT UNSIGNED | ya | |
| `created_at`, `updated_at` | | | |

- Indeks: `pengumuman_id`.
- Baris ikut terhapus jika pengumuman draf dihapus (`ON DELETE CASCADE`). Berkasnya juga dihapus dari penyimpanan.

### penerima_pengumuman
Daftar penerima yang ditetapkan saat pengumuman terbit.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `pengumuman_id` | BIGINT UNSIGNED | ya | Rujukan ke `pengumuman` |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` wali |
| `dibaca_pada` | DATETIME | tidak | Diisi saat wali pertama kali membuka pengumuman |

- Kunci utama: (`pengumuman_id`, `akun_id`). Dengan begitu, wali yang punya beberapa anak dalam sasaran yang sama hanya tercatat satu kali.
- Indeks: (`akun_id`, `pengumuman_id`) untuk beranda wali.
- Tidak punya `created_at` dan `updated_at`, karena waktu masuknya sama dengan `pengumuman.terbit_pada`.

## Rapor dan pengukuran tumbuh kembang
Terkait `docs/alur-dan-aturan.md` bagian 9.

```mermaid
erDiagram
    tahun_ajaran ||--o{ bagian_capaian : memuat
    bagian_capaian ||--o{ butir_capaian : berisi
    tahun_ajaran ||--o{ daftar_rapor : memuat
    kelas ||--o{ kokurikuler_kelas : mengisi
    semester ||--o{ kokurikuler_kelas : untuk
    kelas ||--o{ foto_kegiatan : menyimpan
    murid ||--o{ rapor : menerima
    semester ||--o{ rapor : untuk
    kelas ||--o{ rapor : disusun_di
    rapor ||--o{ rapor_capaian : berisi
    butir_capaian ||--o{ rapor_capaian : dinilai
    rapor ||--o{ rapor_panca_cinta : berisi
    daftar_rapor ||--o{ rapor_panca_cinta : aspek_dan_predikat
    rapor ||--o{ rapor_lampiran : berisi
    daftar_rapor ||--o{ rapor_lampiran : dimensi
    foto_kegiatan |o--o{ rapor_lampiran : dipakai
    murid ||--o{ pengukuran : diukur
    kelas ||--o{ pengukuran : tercatat_di
    murid ||--o{ pemeriksaan_kesehatan : diperiksa
    semester ||--o{ pemeriksaan_kesehatan : pada
    standar_antropometri }o..o{ pengukuran : acuan
```

### bagian_capaian
Bagian A, B, dan C rapor untuk satu tahun ajaran.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tahun_ajaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `tahun_ajaran` |
| `kode` | CHAR(1) | ya | `A`, `B`, atau `C` |
| `nama` | VARCHAR(150) | ya | Misalnya "Nilai Agama dan Budi Pekerti" |
| `kalimat_capaian_umum` | TEXT | ya | |
| `urutan` | TINYINT UNSIGNED | ya | |
| `created_at`, `updated_at` | | | |

- Unik: (`tahun_ajaran_id`, `kode`).

### butir_capaian

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `bagian_capaian_id` | BIGINT UNSIGNED | ya | Rujukan ke `bagian_capaian` |
| `teks` | TEXT | ya | |
| `urutan` | SMALLINT UNSIGNED | ya | |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Indeks: (`bagian_capaian_id`, `urutan`).
- Butir yang sudah dinilai di rapor mana pun tidak dihapus, tetapi dinonaktifkan. Butir nonaktif tidak muncul di rapor baru.

### daftar_rapor
Daftar isian rapor lain untuk satu tahun ajaran: aspek Panca Cinta, predikat Panca Cinta, dan dimensi profil lulusan.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `tahun_ajaran_id` | BIGINT UNSIGNED | ya | Rujukan ke `tahun_ajaran` |
| `jenis` | VARCHAR(20) | ya | `aspek_panca_cinta`, `predikat_panca_cinta`, atau `dimensi_profil` |
| `nama` | VARCHAR(100) | ya | |
| `urutan` | TINYINT UNSIGNED | ya | |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Unik: (`tahun_ajaran_id`, `jenis`, `nama`).
- Saat tahun ajaran baru dibuat, `bagian_capaian`, `butir_capaian`, dan `daftar_rapor` yang aktif dari tahun sebelumnya disalin.
- Tingkat ketercapaian BB, MB, BSH, dan BSB tetap, sehingga ditulis di kode dan tidak disimpan di tabel ini.

### kokurikuler_kelas

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` |
| `semester_id` | BIGINT UNSIGNED | ya | Rujukan ke `semester` |
| `uraian` | TEXT | ya | Uraian kegiatan kokurikuler |
| `diubah_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Unik: (`kelas_id`, `semester_id`).

### foto_kegiatan
Galeri foto kegiatan satu kelas pada satu semester.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` |
| `semester_id` | BIGINT UNSIGNED | ya | Rujukan ke `semester` |
| `berkas` | VARCHAR(255) | ya | Lokasi berkas hasil pengecilan |
| `ukuran` | INT UNSIGNED | ya | Dalam byte |
| `keterangan` | VARCHAR(150) | tidak | |
| `diunggah_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Indeks: (`kelas_id`, `semester_id`).
- Foto yang dipakai `rapor_lampiran` dari rapor yang pernah Terbit tidak dapat dihapus. Foto yang hanya dipakai draf dapat dihapus, dan pilihannya di draf menjadi kosong.

### rapor
Satu versi rapor satu murid pada satu semester.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `slug` | CHAR(12) | ya | Unik. Kode acak huruf kecil dan angka untuk alamat yang dibuka wali (unduhan PDF rapor di portal), diisi otomatis saat baris dibuat, agar alamat tidak dapat ditebak lewat id (Task 14.26). |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `semester_id` | BIGINT UNSIGNED | ya | Rujukan ke `semester` |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` tempat murid berada pada batas tanggal kehadiran |
| `jenis` | VARCHAR(10) | ya | `utama` (bawaan) atau `hafalan` |
| `versi` | TINYINT UNSIGNED | ya | Bawaan 1. Bertambah setiap revisi. |
| `status` | VARCHAR(15) | ya | `draf` (bawaan), `diajukan`, `dikembalikan`, atau `terbit` |
| `capaian_kokurikuler` | TEXT | tidak | Capaian anak dalam kegiatan kokurikuler |
| `refleksi_guru` | TEXT | tidak | Diisi awal dari pengaturan `refleksi_guru_bawaan` |
| `qiraati` | VARCHAR(100) | tidak | Rapor hafalan: jilid dan halaman |
| `catatan_hafalan` | TEXT | tidak | Rapor hafalan: catatan Guru Qiraati |
| `diajukan_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` wali kelas, atau Guru Qiraati untuk rapor hafalan |
| `diajukan_pada` | DATETIME | tidak | |
| `catatan_pengembalian` | TEXT | tidak | Catatan terakhir dari Kepala RA. Wajib saat dikembalikan. |
| `disetujui_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` Kepala RA |
| `terbit_pada` | DATETIME | tidak | |
| `alasan_revisi` | VARCHAR(255) | tidak | Wajib untuk versi 2 dan seterusnya |
| `dibuka_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` Kepala RA yang membuka revisi |
| `isi_terbit` | JSON | tidak | Salinan seluruh isi rapor saat terbit: kepala rapor, butir capaian beserta tingkatnya, kokurikuler, Panca Cinta, refleksi guru, kehadiran, pengukuran, lampiran beserta lokasi fotonya, serta nama wali kelas dan Kepala RA |
| `email_dikirim_pada` | DATETIME | tidak | Waktu email pemberitahuan rapor dimasukkan ke antrean |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `semester_id`, `jenis`, `versi`). Versi rapor utama dan rapor hafalan berjalan sendiri-sendiri.
- Indeks: (`kelas_id`, `semester_id`, `status`).
- Satu murid hanya boleh punya satu versi yang belum Terbit per jenis pada satu semester. Aturan ini dijaga aplikasi.
- Wali melihat versi Terbit dengan `versi` terbesar, mulai `semester.tanggal_pembagian_rapor`.
- PDF rapor yang sudah Terbit dibuat hanya dari `isi_terbit`. Fase pada kepala rapor diambil dari pengaturan `fase_rapor` saat rapor terbit, sehingga perubahan pengaturan tidak mengubah rapor yang sudah terbit.
- Revisi membuat baris baru dengan `versi` berikutnya, lalu menyalin `rapor_capaian`, `rapor_panca_cinta`, dan `rapor_lampiran` dari versi sebelumnya.
- Pengajuan, pengembalian, persetujuan, dan pembukaan revisi dicatat di log aktivitas.

### bagian_hafalan, butir_hafalan, dan rapor_hafalan_nilai
Butir rapor hafalan per tahun ajaran dan kelompok, serta penilaiannya (bagian 9 `docs/alur-dan-aturan.md`).

| Tabel | Kolom | Keterangan |
|---|---|---|
| `bagian_hafalan` | `tahun_ajaran_id`, `tingkat_id`, `kode` VARCHAR(2), `nama` VARCHAR(100), `urutan` | Indeks (`tahun_ajaran_id`, `tingkat_id`) |
| `butir_hafalan` | `bagian_hafalan_id`, `teks` VARCHAR(255), `urutan`, `aktif` | Butir yang sudah dinilai hanya dinonaktifkan |
| `rapor_hafalan_nilai` | `rapor_id`, `butir_hafalan_id`, `tingkat` VARCHAR(3) | Unik (`rapor_id`, `butir_hafalan_id`) |

- Tahun ajaran baru menyalin butir aktif tahun sebelumnya per kelompok. Jika belum ada, dipakai isi bawaan.
- `isi_terbit` rapor hafalan memuat identitas, butir beserta tingkatnya, Qiraati, catatan, serta nama Guru Qiraati dan Kepala RA.

### rapor_capaian

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `rapor_id` | BIGINT UNSIGNED | ya | Rujukan ke `rapor` |
| `butir_capaian_id` | BIGINT UNSIGNED | ya | Rujukan ke `butir_capaian` |
| `tingkat` | VARCHAR(3) | ya | `bb`, `mb`, `bsh`, atau `bsb` |
| `created_at`, `updated_at` | | | |

- Unik: (`rapor_id`, `butir_capaian_id`).

### rapor_panca_cinta

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `rapor_id` | BIGINT UNSIGNED | ya | Rujukan ke `rapor` |
| `aspek_id` | BIGINT UNSIGNED | ya | Rujukan ke `daftar_rapor` berjenis `aspek_panca_cinta` |
| `predikat_id` | BIGINT UNSIGNED | tidak | Rujukan ke `daftar_rapor` berjenis `predikat_panca_cinta` |
| `deskripsi` | TEXT | tidak | |
| `created_at`, `updated_at` | | | |

- Unik: (`rapor_id`, `aspek_id`).

### rapor_lampiran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `rapor_id` | BIGINT UNSIGNED | ya | Rujukan ke `rapor` |
| `dimensi_id` | BIGINT UNSIGNED | ya | Rujukan ke `daftar_rapor` berjenis `dimensi_profil` |
| `capaian` | TEXT | tidak | |
| `foto_kegiatan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `foto_kegiatan`. Menjadi kosong jika fotonya dihapus (`ON DELETE SET NULL`). |
| `created_at`, `updated_at` | | | |

- Unik: (`rapor_id`, `dimensi_id`).
- Indeks: `foto_kegiatan_id`.

### pengukuran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id` | BIGINT UNSIGNED | ya | Rujukan ke `murid` |
| `kelas_id` | BIGINT UNSIGNED | ya | Rujukan ke `kelas` saat diukur |
| `bulan` | DATE | ya | Tanggal 1 bulan pengukuran |
| `tanggal_ukur` | DATE | ya | Harus di dalam `bulan` |
| `umur_bulan` | SMALLINT UNSIGNED | ya | Umur anak dalam bulan penuh pada tanggal ukur |
| `tinggi_badan` | DECIMAL(4,1) | ya | Dalam cm |
| `berat_badan` | DECIMAL(4,1) | ya | Dalam kg |
| `lingkar_kepala` | DECIMAL(4,1) | ya | Dalam cm |
| `keterangan_tb_sistem` | VARCHAR(30) | tidak | Hasil hitung tinggi badan menurut umur. Kosong jika umur di luar jangkauan tabel. |
| `keterangan_tb` | VARCHAR(30) | ya | Keterangan yang dipakai rapor. Diisi awal dari hasil hitung, dapat diubah guru. |
| `keterangan_bb_sistem` | VARCHAR(30) | tidak | Hasil hitung berat badan menurut umur |
| `keterangan_bb` | VARCHAR(30) | ya | |
| `keterangan_lk_sistem` | VARCHAR(30) | tidak | Hasil hitung lingkar kepala menurut umur |
| `keterangan_lk` | VARCHAR(30) | ya | |
| `dicatat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `bulan`).
- Indeks: (`kelas_id`, `bulan`).
- Saat ukuran atau tanggal ukur diubah, hasil hitung sistem dihitung ulang. Keterangan yang sudah diubah guru tetap dipertahankan, dan guru melihat tanda jika berbeda dari hasil hitung baru.

### pemeriksaan_kesehatan
Pemeriksaan jasmani untuk buku induk, satu baris per anak per semester.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `murid_id`, `semester_id`, `kelas_id` | BIGINT UNSIGNED | ya | Rujukan; `kelas_id` kelas saat diperiksa |
| `mata`, `telinga`, `mulut`, `gigi`, `hidung`, `kulit`, `anggota_badan` | VARCHAR(10) | ya | `baik`, `cukup`, `kurang` |
| `catatan` | VARCHAR(255) | tidak | Catatan khusus pertumbuhan badan atau jasmani |
| `diperiksa_oleh` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Unik: (`murid_id`, `semester_id`).
- Berat dan tinggi badan tidak disimpan di sini; diambil dari `pengukuran`.

### standar_antropometri
Tabel acuan untuk menghitung keterangan pengukuran. Diisi sekali dari data resmi, tidak diubah dari aplikasi.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `indeks` | VARCHAR(5) | ya | `tb_u` (tinggi badan menurut umur), `bb_u` (berat badan menurut umur), atau `lk_u` (lingkar kepala menurut umur) |
| `jenis_kelamin` | CHAR(1) | ya | `L` atau `P` |
| `umur_bulan` | SMALLINT UNSIGNED | ya | |
| `min_3sd` | DECIMAL(5,2) | ya | Nilai pada −3 SD |
| `min_2sd` | DECIMAL(5,2) | ya | |
| `min_1sd` | DECIMAL(5,2) | ya | |
| `median` | DECIMAL(5,2) | ya | |
| `plus_1sd` | DECIMAL(5,2) | ya | |
| `plus_2sd` | DECIMAL(5,2) | ya | |
| `plus_3sd` | DECIMAL(5,2) | ya | |
| `sumber` | VARCHAR(50) | ya | Misalnya "PMK 2/2020" atau "WHO 2007" |

- Kunci utama: (`indeks`, `jenis_kelamin`, `umur_bulan`).
- Tidak punya `id`, `created_at`, dan `updated_at`, sama seperti `wilayah`.
- Sumber dan jangkauan umur:

| Indeks | Umur 0–60 bulan | Umur 61 bulan ke atas |
|---|---|---|
| `tb_u` | Permenkes Nomor 2 Tahun 2020, Tabel 3 dan Tabel 10 (umur 24–60 bulan) | Height-for-age, WHO Growth Reference 2007 |
| `bb_u` | Permenkes Nomor 2 Tahun 2020, Tabel 1 dan Tabel 8 | Weight-for-age, WHO Growth Reference 2007 (tersedia sampai 120 bulan) |
| `lk_u` | Head circumference-for-age, WHO Child Growth Standards 2006 | Tidak ada standar, sehingga keterangan diisi guru |

- Untuk umur 5–18 tahun, Permenkes 2/2020 hanya memakai IMT menurut umur, tanpa tabel tinggi badan atau berat badan menurut umur. Rapor meminta keterangan tinggi badan menurut umur dan berat badan menurut umur secara terpisah, sehingga untuk umur di atas 60 bulan dipakai tabel WHO Growth Reference 2007. Rujukan ini sama dengan yang dinyatakan Permenkes sebagai dasarnya untuk umur 5–18 tahun.
- Lingkar kepala tidak diatur di Permenkes 2/2020.
- Batas kategori, dengan Z = posisi ukuran anak terhadap baris tabel umurnya:

| Indeks | Kategori | Sumber |
|---|---|---|
| `tb_u` | Z < −3: Sangat pendek. −3 ≤ Z < −2: Pendek. −2 ≤ Z ≤ +3: Normal. Z > +3: Tinggi. | Permenkes 2/2020, Pasal 4 ayat (3) dan Lampiran Bab II huruf B. Dipakai juga untuk umur di atas 60 bulan. |
| `bb_u` | Z < −3: Sangat kurang. −3 ≤ Z < −2: Kurang. −2 ≤ Z ≤ +1: Normal. Z > +1: Risiko lebih. | Permenkes 2/2020, Pasal 4 ayat (2) dan Lampiran Bab II huruf B. Dipakai juga untuk umur di atas 60 bulan. |
| `lk_u` | Z < −2: Mikrosefali. −2 ≤ Z ≤ +2: Normal. Z > +2: Makrosefali. | Bukan dari Permenkes. Batas ±2 SD lazim dipakai bersama standar WHO. |

- Nama kategori ditulis singkat (Permenkes: "Berat badan sangat kurang", "Berat badan kurang", "Berat badan normal", "Risiko berat badan lebih"), karena baris rapor sudah menyebut ukurannya, misalnya "17 kg/Normal" (keputusan pemilik projek, 2026-12-07).
- Z dibaca dengan membandingkan ukuran langsung dengan nilai SD di baris umurnya, seperti membaca tabel Permenkes. Isi tabel dimuat dari `database/data/standar-antropometri.csv`, yang disalin dari Excel resmi WHO; angka 0–60 bulan sama dengan tabel Permenkes 2/2020 (spec 7.6).
- Batas kategori `tb_u` dan `bb_u` sudah dicocokkan dengan teks Permenkes 2/2020 di peraturan.go.id. Angka tabel per umur diketik dari dokumen sumbernya saat data diisi, lalu diperiksa ulang.
- Umur dihitung dalam bulan penuh, sesuai Lampiran Permenkes: 2 bulan 29 hari dihitung 2 bulan.

## Absensi pegawai
Terkait `docs/alur-dan-aturan.md` bagian 10. Pegawai adalah `akun` dengan `wajib_absen` bernilai `true`.

```mermaid
erDiagram
    akun ||--o{ absensi_pegawai : absen
    akun ||--o| perangkat_absen : akun_perangkat
    titik_absen ||--o{ perangkat_absen : lokasi_perangkat
    titik_absen |o--o{ absensi_pegawai : lokasi
    jenis_ketidakhadiran |o--o{ absensi_pegawai : jenis
    akun ||--o{ pengajuan_ketidakhadiran : mengajukan
    jenis_ketidakhadiran ||--o{ pengajuan_ketidakhadiran : jenis
    pengajuan_ketidakhadiran |o--o{ absensi_pegawai : mengisi
```

### titik_absen

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | Unik. Misalnya "Gedung 1". |
| `lintang` | DECIMAL(10,7) | ya | Garis lintang |
| `bujur` | DECIMAL(10,7) | ya | Garis bujur |
| `radius` | SMALLINT UNSIGNED | ya | Dalam meter. Bawaan 20. |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

### perangkat_absen
Akun perangkat yang dipakai HP absensi kartu NFC (bagian 10 `docs/alur-dan-aturan.md`). Kelak juga dipakai alat ESP32.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | Unik. Misalnya "HP absensi pintu depan". |
| `akun_id` | BIGINT UNSIGNED | ya | Unik. Rujukan ke `akun` perangkat, yang berperan buatan Admin dengan izin memakai layar absen kartu. |
| `titik_absen_id` | BIGINT UNSIGNED | ya | Rujukan ke `titik_absen`. Titik tempat HP berada. |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Akun perangkat tidak boleh punya `pegawai` dan tidak diabsen. Menonaktifkan perangkat langsung menolak semua tap.
- Kolom token untuk alat ESP32 ditambahkan pada task ESP32, bukan sekarang.

### jenis_ketidakhadiran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(50) | ya | Unik. Bawaan: Sakit, Izin, Cuti melahirkan, Cuti kematian. |
| `batas_hari_tanpa_bukti` | TINYINT UNSIGNED | tidak | Pengajuan yang lebih panjang dari jumlah hari kerja ini wajib dilampiri bukti. Bawaan 3 untuk Sakit, dan kosong untuk jenis lain, yang berarti bukti tidak wajib. |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Kolom rekap dan pilihan diurutkan menurut `id` (urutan dibuat). Kolom `urutan` dihapus pada Task 14.17.

### absensi_pegawai
Satu baris untuk satu pegawai pada satu tanggal. Hari kerja tanpa baris berstatus Tanpa keterangan setelah hari itu berakhir.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` pegawai |
| `tanggal` | DATE | ya | |
| `jam_masuk` | TIME | tidak | Jam server saat absen Masuk |
| `titik_masuk_id` | BIGINT UNSIGNED | tidak | Rujukan ke `titik_absen` |
| `jarak_masuk` | SMALLINT UNSIGNED | tidak | Jarak ke titik, dalam meter |
| `akurasi_masuk` | SMALLINT UNSIGNED | tidak | Akurasi lokasi yang dilaporkan ponsel, dalam meter |
| `metode_masuk` | VARCHAR(10) | tidak | `ponsel`, `kartu`, atau `koreksi`. Untuk `kartu`, titik diisi dari perangkat dan jarak serta akurasi dikosongkan. |
| `jam_pulang` | TIME | tidak | |
| `titik_pulang_id` | BIGINT UNSIGNED | tidak | Rujukan ke `titik_absen` |
| `jarak_pulang` | SMALLINT UNSIGNED | tidak | |
| `akurasi_pulang` | SMALLINT UNSIGNED | tidak | |
| `metode_pulang` | VARCHAR(10) | tidak | Sama dengan `metode_masuk` |
| `jam_masuk_resmi` | TIME | tidak | Salinan jam masuk resmi hari itu dari pengaturan `jam_kerja`, disimpan saat baris dibuat |
| `jam_pulang_resmi` | TIME | tidak | Salinan jam pulang resmi hari itu |
| `toleransi_menit` | SMALLINT UNSIGNED | ya | Salinan pengaturan `toleransi_telat` saat baris dibuat, bawaan 15 (Task 14.16) |
| `jenis_ketidakhadiran_id` | BIGINT UNSIGNED | tidak | Rujukan ke `jenis_ketidakhadiran`. Diisi jika pegawai tidak hadir dengan keterangan. |
| `pengajuan_ketidakhadiran_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pengajuan_ketidakhadiran` jika diisi dari pengajuan |
| `keterangan` | VARCHAR(255) | tidak | |
| `dikoreksi_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` yang terakhir mengoreksi |
| `created_at`, `updated_at` | | | |

- Unik: (`akun_id`, `tanggal`).
- Indeks: `tanggal` dan `pengajuan_ketidakhadiran_id`.
- Satu baris berisi absen Masuk dan Pulang, atau ketidakhadiran, tidak keduanya. Saat ketidakhadiran dicatat, kolom Masuk dan Pulang dikosongkan, dan nilai lamanya dicatat di log aktivitas.
- Terlambat, Pulang cepat, dan Tidak absen pulang dihitung saat laporan dibuat dari jam absen dan jam resmi yang tersimpan di baris ini. Dengan begitu, perubahan pengaturan jam kerja tidak mengubah rekap bulan lalu.
- Koordinat pegawai tidak disimpan.
- Koreksi dicatat di log aktivitas beserta alasan, nilai lama, dan nilai baru.

### pengajuan_ketidakhadiran

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` pegawai yang mengajukan |
| `jenis_ketidakhadiran_id` | BIGINT UNSIGNED | ya | Rujukan ke `jenis_ketidakhadiran` |
| `tanggal_mulai` | DATE | ya | Paling lama 7 hari sebelum hari pengajuan |
| `tanggal_selesai` | DATE | ya | |
| `keterangan` | VARCHAR(255) | ya | |
| `lampiran` | VARCHAR(255) | tidak | Lokasi berkas bukti. Boleh diunggah menyusul selama `diajukan`. |
| `status` | VARCHAR(10) | ya | `diajukan` (bawaan), `diterima`, `ditolak`, atau `dibatalkan` |
| `diproses_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Untuk pengajuan yang langsung diterima, diisi akun pengaju itu sendiri. |
| `diproses_pada` | DATETIME | tidak | |
| `alasan_tolak` | VARCHAR(255) | tidak | Wajib jika `ditolak` |
| `dibatalkan_pada` | DATETIME | tidak | Diisi saat pegawai membatalkan. Tidak perlu alasan. |
| `created_at`, `updated_at` | | | |

- Indeks: (`status`, `created_at`) dan (`akun_id`, `tanggal_mulai`).
- Pemeriksaan tanggal bertumpuk dan kewajiban bukti dijaga aplikasi.

## Surat
Terkait `docs/alur-dan-aturan.md` bagian 11.

```mermaid
erDiagram
    jenis_surat ||--o{ surat : jenis
    murid |o--o{ surat : tentang
    pegawai |o--o{ surat : tentang_pegawai
    akun |o--o{ surat : ditandatangani
```

### jenis_surat

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | Unik. Misalnya "Surat Keterangan Aktif". |
| `kode` | VARCHAR(10) | ya | Unik. Kode jenis di nomor surat, misalnya `SKA`. |
| `sumber_data` | VARCHAR(10) | ya | `murid`, `pegawai`, atau `tanpa` |
| `template` | VARCHAR(255) | tidak | Lokasi berkas Word `.docx` template di disk privat. Kosong berarti Operator mengunggah berkas Word setiap membuat surat. |
| `penanda` | JSON | tidak | Daftar penanda `${…}` yang ditemukan di template |
| `aktif` | BOOLEAN | ya | Bawaan `true` |
| `created_at`, `updated_at` | | | |

- Perubahan template tidak mengubah surat yang sudah dibuat atau terbit. Berkas template ikut dihapus saat jenisnya dihapus atau templatenya diganti.

### surat

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `jenis_surat_id` | BIGINT UNSIGNED | ya | Rujukan ke `jenis_surat` |
| `murid_id` | BIGINT UNSIGNED | tidak | Rujukan ke `murid`. Wajib untuk jenis bersumber data `murid`. |
| `pegawai_id` | BIGINT UNSIGNED | tidak | Rujukan ke `pegawai` (boleh pegawai tanpa akun). Wajib untuk jenis bersumber data `pegawai`. |
| `berkas` | VARCHAR(255) | ya | Lokasi berkas Word Draf di disk privat: salinan template atau unggahan Operator yang penanda datanya sudah diisi. Dapat diganti selama `draf`. |
| `penanda` | JSON | tidak | Daftar penanda `${…}` yang ditemukan di berkas sebelum diisi |
| `status` | VARCHAR(10) | ya | `draf` (bawaan), `terbit`, atau `dibatalkan` |
| `nomor` | VARCHAR(60) | tidak | Unik. Dibuat saat terbit dari pengaturan `format_nomor_surat` dan penghitung `nomor_urut` per tahun ajaran. |
| `tanggal_surat` | DATE | tidak | Tanggal terbit. Dasar bulan dan tahun pada nomor. |
| `penanda_tangan_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` dari pengaturan `akun_penanda_tangan_id` saat terbit |
| `berkas_terbit` | VARCHAR(255) | tidak | Lokasi berkas Word yang terbit: nomor, tanggal, data penanda tangan, dan gambar tanda tangan sudah diisi. Tidak pernah ditimpa. |
| `data_terbit` | JSON | tidak | Salinan saat terbit: nama, jabatan, dan NUPTK penanda tangan, serta apakah gambar tanda tangan tertempel |
| `pindaian` | VARCHAR(255) | tidak | Lokasi berkas pindaian surat yang sudah ditandatangani. Tidak wajib. |
| `dibuat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `diterbitkan_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun` |
| `terbit_pada` | DATETIME | tidak | |
| `alasan_batal`, `dibatalkan_oleh_id`, `dibatalkan_pada` | | tidak | Kolom pembatalan bersama |
| `created_at`, `updated_at` | | | |

- Indeks: (`status`, `tanggal_surat`), `jenis_surat_id`, `murid_id`, dan `pegawai_id`.
- Nomor urut diambil dari `nomor_urut` dengan kunci tahun ajaran, misalnya `surat:2026/2027`, sehingga dimulai dari 1 lagi setiap 1 Juli dan dipakai bersama semua jenis surat. Nomor surat yang dibatalkan tidak dipakai lagi.
- Draf boleh dihapus. Surat yang pernah terbit hanya dapat dibatalkan.
- Surat terbit dan surat dibatalkan diunduh dari `berkas_terbit`, Draf dari `berkas`. Berkas Draf ikut dihapus saat Draf dihapus.

## Situs web
Terkait `docs/alur-dan-aturan.md` bagian 13. Isi landing page selain berita dan galeri disimpan di `pengaturan`. Kedua tabel di bawah hanya merujuk akun pelaku, sehingga tidak punya ERD.

### berita

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `judul` | VARCHAR(150) | ya | |
| `slug` | VARCHAR(170) | ya | Unik. Bagian alamat halaman berita, dibuat dari judul. Tidak berubah saat judul diubah setelah terbit. |
| `foto_sampul` | VARCHAR(255) | tidak | Lokasi berkas |
| `isi` | TEXT | ya | HTML dari editor teks berita. Dibersihkan saat disimpan. |
| `status` | VARCHAR(10) | ya | `draf` (bawaan) atau `terbit` |
| `terbit_pada` | DATETIME | tidak | Diisi saat pertama kali terbit |
| `dibuat_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Indeks: (`status`, `terbit_pada`).
- Berita boleh dihapus permanen, juga yang sudah terbit. Foto sampulnya ikut dihapus dari penyimpanan.

### foto_galeri

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `berkas` | VARCHAR(255) | ya | Lokasi berkas hasil pengecilan |
| `ukuran` | INT UNSIGNED | ya | Dalam byte |
| `nama_kegiatan` | VARCHAR(150) | ya | |
| `diunggah_oleh_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `created_at`, `updated_at` | | | |

- Urutan tampil: waktu unggah terbaru lebih dulu; foto dari satu kali unggahan memakai waktu yang sama dan tetap berurutan menurut `id`. Tanggal kegiatan dihapus (Task 14.30).
- Foto boleh dihapus permanen. Berkasnya ikut dihapus dari penyimpanan.

## Peta antarmodul
Gambar ini hanya memuat tabel yang menghubungkan modul. Rincian setiap modul ada di bagiannya masing-masing.

```mermaid
erDiagram
    tahun_ajaran ||--|{ semester : dibagi
    tahun_ajaran ||--o{ kelas : punya
    kelas ||--o{ penempatan_kelas : berisi
    murid ||--o{ penempatan_kelas : ditempatkan
    akun ||--o{ penugasan_guru : bertugas
    kelas ||--o{ penugasan_guru : diajar
    akun ||--o{ wali_murid : mewalikan
    murid ||--o{ wali_murid : diwalikan
    tahun_ajaran ||--o| periode_ppdb : tujuan
    periode_ppdb ||--o{ pendaftaran : menerima
    akun ||--o{ pendaftaran : mendaftarkan
    murid |o--o{ pendaftaran : hasil
    murid ||--o{ tagihan : ditagih
    pendaftaran |o--o{ tagihan : asal
    pembayaran ||--|{ pembayaran_tagihan : dibagi
    tagihan ||--o{ pembayaran_tagihan : dibayar
    akun_kas ||--o{ pembayaran : menerima
    akun_kas ||--o{ transaksi_kas : mencatat
    pembayaran |o--o{ transaksi_kas : sumber
    jenis_tagihan |o--o| kategori_kas : kategori_otomatis
    murid ||--o| tabungan : memiliki
    tabungan ||--o{ mutasi_tabungan : mencatat
    pembayaran |o--o{ mutasi_tabungan : bayar_dari_tabungan
    mutasi_tabungan |o--o{ transaksi_kas : titipan_keluar
    kelas ||--o{ absensi_murid : tercatat_di
    murid ||--o{ absensi_murid : diabsen
    akun ||--o{ penerima_pengumuman : menerima
    murid ||--o{ rapor : menerima
    semester ||--o{ rapor : untuk
    kelas ||--o{ rapor : disusun_di
    murid ||--o{ pengukuran : diukur
    akun ||--o{ absensi_pegawai : absen
    akun |o--o| pegawai : terhubung
    murid |o--o{ surat : tentang
    pegawai |o--o{ surat : tentang_pegawai
```

| Modul | Tabel |
|---|---|
| Sistem | `nomor_urut`, `akun`, `pegawai`, `token_akun`, `peran`, `akun_peran`, `peran_izin`, `log_aktivitas`, `pengaturan` |
| Tahun ajaran, kelas, murid, dan wali | `tahun_ajaran`, `semester`, `tingkat`, `kelas`, `murid`, `wilayah`, `penempatan_kelas`, `rencana_kenaikan`, `penugasan_guru`, `wali_murid`, `dokumen_murid` |
| PPDB | `periode_ppdb`, `jenis_dokumen`, `periode_dokumen`, `pendaftaran`, `dokumen_pendaftaran`, `riwayat_pendaftaran`, `pengecualian_tunggakan_ppdb` |
| Tagihan dan pembayaran | `jenis_tagihan`, `penagihan`, `tagihan`, `pembayaran`, `pembayaran_tagihan`, `pengembalian`, `keringanan_murid`, `keringanan_tagihan` |
| Kas dan tabungan | `bank`, `akun_kas`, `kategori_kas`, `transaksi_kas`, `tabungan`, `setoran_tabungan`, `setoran_tabungan_rincian`, `mutasi_tabungan` |
| Absensi murid dan pengumuman | `hari_libur`, `absensi_kelas`, `absensi_murid`, `pengajuan_izin`, `pengumuman`, `lampiran_pengumuman`, `penerima_pengumuman` |
| Rapor dan pengukuran | `bagian_capaian`, `butir_capaian`, `daftar_rapor`, `kokurikuler_kelas`, `foto_kegiatan`, `rapor`, `rapor_capaian`, `rapor_panca_cinta`, `rapor_lampiran`, `bagian_hafalan`, `butir_hafalan`, `rapor_hafalan_nilai`, `pengukuran`, `pemeriksaan_kesehatan`, `standar_antropometri` |
| Absensi pegawai | `titik_absen`, `perangkat_absen`, `jenis_ketidakhadiran`, `absensi_pegawai`, `pengajuan_ketidakhadiran` |
| Surat | `jenis_surat`, `surat` |
| Situs web | `berita`, `foto_galeri` |

- Jumlahnya 72 tabel, ditambah tabel teknis bawaan Laravel.
- Tabel yang tidak dirujuk dan tidak merujuk tabel lain, selain akun pelaku: `nomor_urut`, `pengaturan`, `bank`, `hari_libur`, `standar_antropometri`, `berita`, dan `foto_galeri`. Aturannya dibaca aplikasi dari kunci atau tanggalnya.
