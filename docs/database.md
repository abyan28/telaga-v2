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
- Tabel teknis bawaan Laravel tetap memakai nama dan kolom aslinya: `sessions`, `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, dan `password_reset_tokens`. Kolom `user_id` di `sessions` juga tetap.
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
- Tabel penghubung yang punya isian sendiri dan dapat diubah, misalnya `pembayaran_tagihan` dan `rapor_capaian`, tetap memakai `id`, ditambah kunci unik pada kolom rujukannya. Model Laravel paling mudah menyimpan baris yang punya satu kolom `id`.
- ID boleh tampil di alamat halaman. Setiap akses tetap diperiksa izin dan batas datanya di server (lihat bagian 1 di `docs/alur-dan-aturan.md`).

### Tipe data
- **Uang** disimpan sebagai bilangan bulat rupiah (`BIGINT`) tanpa desimal. Nominal yang tidak boleh negatif dijaga dengan `CHECK`.
- **Angka berkoma** selain uang, misalnya berat badan, memakai `DECIMAL`, bukan `FLOAT`.
- **Tanggal** tanpa jam memakai `DATE`. Tanggal dengan jam memakai `DATETIME`. Jam tanpa tanggal memakai `TIME`. Kolom `created_at` dan `updated_at` mengikuti bawaan Laravel.
- **Ya/tidak** memakai `BOOLEAN`, dengan nama berupa kata sifat atau keadaan, misalnya `aktif` dan `wajib_absen`.
- **Status** disimpan sebagai teks pendek (`VARCHAR`) berisi nilai snake_case, misalnya `belum_dibayar`. Daftar nilainya ditulis di kode dan di dokumen ini per tabel. Tipe `ENUM` MySQL tidak dipakai, karena menambah nilai baru berarti mengubah struktur tabel.
- **Salinan saat terbit**, misalnya isi rapor dan surat yang sudah terbit, disimpan di kolom `JSON`.
- **Berkas** seperti foto dan lampiran disimpan di penyimpanan berkas. Tabel hanya menyimpan lokasi berkas dan data pendukungnya. Tempat penyimpanannya dibahas di tahap 5.

### Menghapus data
Soft delete Laravel tidak dipakai, sehingga tidak ada kolom `deleted_at`. Data diperlakukan menurut jenisnya:

| Jenis data | Contoh | Cara "menghapus" |
|---|---|---|
| Transaksi | Tagihan, pembayaran, catatan kas, setoran tabungan, surat terbit | Tidak pernah dihapus. Statusnya diubah menjadi Dibatalkan. |
| Data induk | Jenis tagihan, akun kas, kategori, jenis surat, kelas | Dinonaktifkan dengan kolom `aktif`. Hapus permanen hanya jika belum pernah dirujuk. |
| Orang | Akun, murid | Diubah statusnya, misalnya akun Nonaktif atau murid Keluar. Tidak dihapus. |
| Draf yang belum berdampak | Pengumuman draf, surat draf yang belum bernomor | Boleh dihapus permanen. |

- Tabel yang datanya dapat dibatalkan memakai kolom yang sama: `status`, `alasan_batal`, `dibatalkan_oleh_id`, dan `dibatalkan_pada`.
- Data lain yang boleh dihapus permanen disebut di tabelnya masing-masing, misalnya `hari_libur`, `kelas` yang belum pernah dipakai, `foto_kegiatan` yang tidak dipakai rapor terbit, dan `tutup_buku` saat bulan dibuka kembali.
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
| Aplikasi | Aturan waktu dan status | Bulan yang sudah ditutup, data Terbit yang tidak dapat diubah |

- Isian yang wajib pada keadaan tertentu tidak dibuat `CHECK`, karena syaratnya bergantung pada status dan alur yang dapat berubah.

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
```

### akun
Semua pengguna: Admin, guru dan staf, wali, dan calon wali.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `nama` | VARCHAR(100) | ya | |
| `email` | VARCHAR(255) | ya | Unik. Disimpan dalam huruf kecil. |
| `username` | VARCHAR(50) | tidak | Unik. Tidak boleh berisi `@`. |
| `no_hp` | VARCHAR(20) | tidak | Untuk mengirim tautan secara manual, misalnya lewat WhatsApp |
| `password` | VARCHAR(255) | tidak | Hash kata sandi. Kosong sampai akun diaktifkan. |
| `remember_token` | VARCHAR(100) | tidak | Bawaan Laravel untuk "ingat saya" |
| `status` | VARCHAR(20) | ya | `belum_aktif` (bawaan), `aktif`, `nonaktif` |
| `nonaktif_karena` | VARCHAR(20) | tidak | `otomatis` atau `manual`. Diisi saat status `nonaktif`. Menentukan cara mengaktifkan kembali. |
| `dinonaktifkan_oleh_id` | BIGINT UNSIGNED | tidak | Rujukan ke `akun`. Kosong untuk nonaktif otomatis. |
| `dinonaktifkan_pada` | DATETIME | tidak | |
| `tanggal_calon_nonaktif` | DATE | tidak | Khusus akun wali. Diisi tugas harian saat syarat 1 dan 2 nonaktif otomatis terpenuhi, dan dikosongkan lagi jika syarat tidak terpenuhi. Akun dinonaktifkan 30 hari setelah tanggal ini. |
| `nip` | VARCHAR(30) | tidak | Profil pegawai |
| `jabatan` | VARCHAR(100) | tidak | Profil pegawai |
| `wajib_absen` | BOOLEAN | ya | Bawaan `false` |
| `terakhir_login_pada` | DATETIME | tidak | |
| `created_at`, `updated_at` | | | |

- Pembanding email dan username tidak membedakan huruf besar dan kecil.
- Akun tidak pernah dihapus (lihat Menghapus data di atas).

### token_akun
Tautan aktivasi, aktivasi ulang, dan konfirmasi ganti email. Lupa kata sandi memakai tabel bawaan Laravel, `password_reset_tokens`.

| Kolom | Tipe | Wajib | Keterangan |
|---|---|---|---|
| `id` | BIGINT UNSIGNED | ya | |
| `akun_id` | BIGINT UNSIGNED | ya | Rujukan ke `akun` |
| `jenis` | VARCHAR(20) | ya | `aktivasi`, `aktivasi_ulang`, `ganti_email` |
| `token_hash` | CHAR(64) | ya | Unik. Hash dari token. Token aslinya hanya ada di tautan. |
| `email_tujuan` | VARCHAR(255) | tidak | Khusus `ganti_email`: email baru yang menunggu konfirmasi |
| `kedaluwarsa_pada` | DATETIME | ya | Masa berlakunya dibahas di tahap 5 |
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
- Aplikasi tidak menyediakan cara mengubah atau menghapus log. Apakah akun database aplikasi juga dicabut hak `UPDATE` dan `DELETE`-nya pada tabel ini dibahas di tahap 5.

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
| `nsm` | Teks | kosong | 5 (NIS) |
| `logo` | Lokasi berkas | kosong | 9, 11 |
| `alamat` | Teks | kosong | 11 (kop surat) |
| `kota` | Teks | kosong | 9 (tempat di pengesahan rapor) |
| `hari_sekolah` | Daftar hari | Senin–Jumat | 8 |
| `batas_usia_kelompok_b` | Jumlah bulan | 62 (5 tahun 2 bulan) | 4 |
| `batas_bayar_biaya_pendaftaran` | Jumlah hari | 7 | 5 |
| `persen_potongan_pengunduran_diri` | Persen | 30 | 5 |
| `persen_syarat_aktif` | Persen | 30 | 5 |
| `batas_pindahan_kelompok_b` | Tanggal dan bulan | 7 September | 5 |
| `tanggal_buat_spp` | Angka 1–28 | 1 | 6 |
| `akun_kas_tunai_bawaan_id` | `id` akun kas | kosong | 7 |
| `akun_kas_tabungan_bawaan_id` | `id` akun kas | kosong | 7 |
| `bulan_pembagian_tabungan` | Angka 1–12 | 5 (Mei) | 7 |
| `refleksi_guru_bawaan` | Teks | kosong | 9 |
| `fase_rapor` | Teks | Fondasi | 9 (kepala rapor) |
| `jam_kerja` | Jam masuk dan pulang per hari | 07.00–12.00 setiap hari kerja | 10 |
| `akun_penanda_tangan_id` | `id` akun Kepala RA | kosong | 9, 11 |
| `format_nomor_surat` | Pola nomor | `{urut}/RA.10.15.027/{kode}/{bulan}/{tahun}` | 11 |

- Nilai yang merujuk data lain, misalnya `akun_penanda_tangan_id`, diperiksa aplikasi, bukan database. Data yang sedang dirujuk pengaturan tidak dapat dinonaktifkan sebelum pengaturannya diganti.
- Perubahan pengaturan dicatat di log aktivitas beserta nilai lama dan nilai baru.
