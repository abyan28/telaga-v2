# Skenario Uji TELAGA

Dokumen ini untuk dicoba sendiri oleh pemilik projek. Tidak perlu paham kode. Ikuti langkahnya berurutan dan cocokkan hasilnya dengan tulisan sesudah tanda →. Jika hasilnya berbeda, catat di `docs/notes.md` dengan format:

> `[baru] <nomor skenario>: <apa yang terjadi>, <apa yang diharapkan>`

Contoh: `[baru] D2: tombol Sahkan tidak muncul, seharusnya muncul`.

**Cara membaca langkah:**

- ❌ sengaja salah. Sistem harus **menolak** dengan pesan berbahasa Indonesia yang jelas, dan tidak ada data yang berubah.
- ✅ harus **berhasil**.
- Langkah ❌ selalu ditulis sebelum ✅, jadi kerjakan berurutan. Pengecualiannya hanya penolakan yang baru bisa dicoba sesudah berhasil (misalnya "lakukan sekali lagi"), yang ditulis tepat sesudah langkah berhasilnya.
- 💻 dicoba di laptop. 📱 dicoba di ponsel (atau jendela peramban dikecilkan sampai sekitar 360 px).
- `[done]` pada judul berarti sudah pernah Anda coba.

**Urutan mengerjakan:** A sampai K berurutan, lalu L, lalu **N** (uji dengan manipulasi database), dan **M paling akhir** karena mengaktifkan tahun ajaran baru dan tidak dapat dibatalkan. Bagian N sengaja ditulis sebelum M di berkas ini.

---

## Sebelum mulai

### Menyiapkan data uji

Semua nama dan nominal di dokumen ini memakai data uji yang baru dibuat. Untuk menyiapkannya (ini **menghapus seluruh isi database lokal**, hanya untuk komputer pengembang):

1. Di `.env`, set `MAIL_MAILER=log`, agar email uji tidak benar-benar terkirim. Email dan tautannya dibaca di `storage/logs/laravel.log`.
2. Jalankan satu per satu di terminal:

```
php artisan migrate:fresh --seed
php artisan telaga:muat-wilayah
php artisan db:seed --class=DataUjiBanyakSeeder
php artisan db:seed --class=UjiRaporContohSeeder
php artisan db:seed --class=UjiSitusContohSeeder
php artisan queue:clear --queue=massal
php artisan cache:clear
```

3. Nyalakan pekerja antrean di terminal terpisah dan biarkan terbuka selama menguji (email, notifikasi, dan PDF besar menunggu antrean):

```
php artisan queue:listen --queue=penting,cetak,massal,default --tries=1 --timeout=0
```

**Alamat.** Di komputer pengembang: `http://telaga.test` (Start All di Laragon).

### Tanggal

Semester Ganjil data uji berakhir **19 Desember 2026**. Absensi hari ini hanya dapat diisi pada hari sekolah di dalam semester. Di hari Sabtu, Minggu, atau sesudah 19 Desember, pakai hari sekolah terakhir sebelumnya.

### Akun

Kata sandi semuanya `password`.

| Username | Siapa |
|---|---|
| `admin` | Admin |
| `operator` | Operator |
| `kepala` | Kepala RA |
| `bendahara` | Bendahara |
| `guru` | Guru Contoh, wali kelas A1 |
| `guru2` | Guru Qiraati Contoh, pendamping A1 |
| `gurua2`, `gurub1`, `gurub2` | Wali kelas A2, B1, B2 |
| `wali` | Wali Aisyah dan Bima (A1), tunggakan Rp1.600.000, satu bukti transfer menunggu |
| `wali.ibu` | Wali Citra (A1), belum aktif |
| `wali01` sampai `wali28` | Satu akun per keluarga |
| `calonwali1` sampai `calonwali35` | Calon wali dengan pendaftaran PPDB di berbagai status |

Pegawai tanpa akun: **Penjaga Contoh**, **Suharto**, **Ratmini**, **Anwar Sanusi**, **Mulyani**, dan **Dwi Astuti**.

**Berkas untuk uji unggah** ada di `pengujian/uji-total/`: `foto.jpg` (sah), `palsu.jpg` (bukan gambar), `besar.jpg` (terlalu besar), `dokumen.pdf`, `ttd.png`, `stempel.png`, dan berkas Word surat: `surat-murid.docx` (template surat murid yang sah), `surat-pegawai.docx` (template surat pegawai yang sah), `surat-tanpa-nomor.docx` (tanpa `${nomor}`), `surat-penanda-salah.docx` (memuat `${nama_siswa}` dan `${nama_pegawai}`), dan `surat-makro.docm`.

**Berpindah akun:** keluar dulu lewat menu avatar, atau pakai jendela penyamaran.

**Menulis tanggal.** Semua kolom tanggal (panel staf, portal wali, dan formulir PPDB) memakai Kalender Telaga: ketik delapan angka (`15122027`, garis miring muncul sendiri) atau klik ikon kalender di kanan kolom. Bulan dan tahun dipilih dari daftar, hari di luar batas tampak pudar dan tidak dapat diklik, dan di bawahnya ada Hapus dan Hari ini. Di ponsel kalender muncul dari bawah layar. Tanggal selesai tidak dapat lebih awal dari tanggal mulai: coba di Absensi, **Hari Libur**, **Tambah Hari Libur**: isi Tanggal Mulai `15/12/2027`, lalu Tanggal Selesai `10/12/2027` (muncul pesan "Tanggal tidak boleh sebelum 15/12/2027.", dan hari 14 Desember 2027 ke belakang pudar di kalender); ubah Tanggal Mulai menjadi `25/12/2027` dan Tanggal Selesai yang terisi otomatis dikosongkan.

**Dropdown, angka, nominal, dan tempat lahir.** Semua dropdown (portal wali, formulir PPDB, dan panel staf) berbentuk sama: klik membuka daftar selebar kotak (ke atas bila bawahnya sempit), daftar panjang punya kotak cari, dan papan ketik berjalan (panah bawah membuka, panah memilih baris, Enter memilih, Escape menutup). Tidak ada tombol ×: isian yang tidak wajib punya baris pertama **Tidak dipilih** untuk mengosongkan pilihan. Isian angka saja (NIK, Nomor KK, NISN, NIS, Nomor HP, RT, RW, kode pos, dan nomor rekening) menolak huruf sejak diketik dan membersihkan tempelan: ketik `08ab12-34` di Nomor HP, hasilnya `081234`. Isian rupiah bertitik ribuan: ketik `150000`, tampil `150.000`. Tempat Lahir memberi saran kota: ketik `yogya`, pilih **Yogyakarta**; kota yang tidak ada di daftar tetap boleh diketik sendiri.

### Isian baku formulir anak

Dipakai di C7, C16, C26, F5, H1, dan L1. Di tiap skenario hanya nama anak, jenis kelamin, tanggal lahir, NIK, dan nama panggilan yang disebut. Isian lain selalu memakai nilai di bawah ini, ditulis persis seperti pilihan di layar.

- **Anak:** Agama `Islam`, Tempat Lahir `Karawang`, Anak ke `1`, Jumlah Saudara Kandung `1`, Kewarganegaraan `WNI (Indonesia)`, Bahasa Sehari-hari centang `Indonesia` (di formulir Murid panel staf: ketik `Indonesia`), Nomor KK `3215010101900001`. Kelainan Jasmani atau Penyakit dikosongkan.
- **Alamat anak:** Jalan `Jalan Melati Blok A12`, RT `03`, RW `04`, Provinsi `Jawa Barat`, Kabupaten/Kota `Kabupaten Karawang`, Kecamatan `Banyusari`, Desa/Kelurahan `Banyuasih` (Kode Pos terisi sendiri).
- **Ayah:** Keadaan `Masih hidup`, Nama `Budi Hartono`, NIK `3215010101850001`, Tempat Lahir `Karawang`, Tanggal Lahir `01-01-1985`, Agama `Islam`, Pendidikan Terakhir `SMA/Sederajat`, Pekerjaan `Wiraswasta`, Penghasilan per Bulan `Rp2.500.001 - Rp3.500.000`, Nomor HP `081234567001`, alamat dicentang sama dengan alamat anak.
- **Ibu:** Keadaan `Masih hidup`, Nama `Dewi Hartono`, NIK `3215010101880002`, Tempat Lahir `Karawang`, Tanggal Lahir `01-01-1988`, Agama `Islam`, Pendidikan Terakhir `SMA/Sederajat`, Pekerjaan `Tidak Bekerja`, Penghasilan per Bulan `Di bawah Rp800.000`, Nomor HP `081234567002`, alamat dicentang sama dengan alamat anak.
- **Keterangan Lain:** Sudah Mengaji `Belum`, Sudah Pernah Belajar di `Belum pernah`, Ukuran Baju `M`. Kebutuhan Khusus dan Disabilitas dibiarkan `Tidak Ada`.
- **Dokumen (hanya formulir PPDB di portal):** Kartu Keluarga `dokumen.pdf`, Akta Kelahiran `dokumen.pdf`, Foto Anak `foto.jpg`, semuanya dari `pengujian/uji-total/`.

---

## A. Masuk, kata sandi, dan keluar

Kata sandi semua akun di bagian ini `password`. Pengecualian: `gurub2` dan `wali.ibu` memakai kata sandi yang Anda buat di skenario ini.

### A2. Masuk gagal [done]

Kerjakan sebelum A1.

1. ❌ Buka halaman masuk, kosongkan semua isian, tekan Masuk. → Isian kosong diberi tahu sebelum dikirim.
2. ❌ Username `admin` dengan kata sandi salah. → Pesan tidak membocorkan apakah username itu ada.
3. ❌ Username `tidakada`. → Pesannya sama seperti langkah 2.
4. ❌ Salah berkali-kali sampai diminta menunggu. → Ada lama tunggunya, dan akun tidak terkunci selamanya.
5. ❌ Masuk sebagai `wali.ibu` (belum aktif), kata sandi apa saja. → Ditolak dengan pesan "Akun Anda belum diaktifkan. Buka tautan aktivasi di email Anda, atau pakai Lupa Kata Sandi untuk meminta tautan baru."

### A1. Masuk berhasil 💻 📱 [done]

1. ✅ Masuk `admin`. → Beranda panel staf dengan sapaan sesuai jam.
2. ✅ Keluar, lalu masuk `wali`. → Masuk portal wali, bukan panel staf.
3. ✅ Keluar, lalu masuk dengan email `operator@contoh.test`. → Berhasil seperti memakai username.

### A3. Lupa kata sandi [done]

1. ❌ Tekan Lupa Kata Sandi, isi `salah-format`. → Ditolak di isian.
2. ❌ Isi `tidakada@contoh.test`. → "Email ini belum terdaftar. Periksa ejaannya, atau hubungi sekolah jika lupa email yang dipakai.", formulir tetap terbuka, tidak ada email.
3. ✅ Isi `gurub2@mail.test`. → "Petunjuk sudah dikirim ke … Periksa juga folder spam.", dan tautannya ada di log.
4. ✅ Buka tautan itu, buat kata sandi baru `GuruBaru#2026`, lalu masuk sebagai `gurub2`. → Berhasil.
5. ❌ Buka tautan yang sama sekali lagi. → Ditolak, tautan sudah dipakai.

### A4. Keluar [done]

1. ✅ Menu avatar, Keluar. → Kembali ke halaman masuk.
2. ❌ Tekan tombol Kembali di peramban. → Tidak membuka halaman yang butuh masuk.

### A5. Mengganti kata sandi sendiri [done]

1. Masuk `gurub2` (kata sandi `GuruBaru#2026` dari A3), buka Profil, Ganti Kata Sandi.
2. ❌ Kata sandi lama salah. → Ditolak.
3. ❌ Kata sandi baru kurang dari 8 karakter. → Ditolak.
4. ❌ Kata sandi baru sama dengan email atau username, lalu `password`. → Ditolak dengan alasannya.
5. ✅ Kata sandi lama `GuruBaru#2026`, kata sandi baru `GuruBaru#2027`. → Tersimpan dan perangkat lain dikeluarkan. Sejak ini kata sandi `gurub2` adalah `GuruBaru#2027`.

### A6. Aktivasi akun 💻 [done]

1. Di Akun Wali (sebagai `operator`), pada akun `wali.ibu` tekan Kirim Tautan Aktivasi dua kali. Ambil kedua tautan dari log.
2. ❌ Buka tautan yang **pertama**. → Ditolak, karena tautan baru membatalkan yang lama.
3. ❌ Buka tautan kedua, isi kata sandi pendek `abc12`, lalu dua kata sandi yang tidak sama (`WaliIbu#2026` dan `WaliIbu#2027`). → Ditolak di isian.
4. ✅ Isi kata sandi `WaliIbu#2026` di kedua kolom. → Akun Aktif dan dapat masuk ke portal (username `wali.ibu`).
5. ❌ Buka tautan itu lagi. → Ditolak dengan jalan keluar yang jelas.

---

## B. Admin

Kata sandi semua akun di bagian ini `password`.

### B1. Membuat akun staf baru 💻 [done]

1. Masuk `admin`, buka Manajemen Akun, tambah akun.
2. ❌ Simpan kosong. → Pesan di setiap isian wajib.
3. ❌ Pakai email `operator@contoh.test`. → Ditolak, satu email satu akun.
4. ✅ Nama `Siti Aminah`, email `siti.aminah@mail.test`, peran Guru. Formulir tidak punya isian Nomor HP. → Akun Belum aktif, username otomatis `siti.aminah`, tautan aktivasi ada di log, tersedia tombol kirim ulang dan salin tautan.
5. ✅ Buka tautan aktivasi dari log, isi kata sandi `SitiAminah#2026` di kedua kolom. → Akun Aktif; `siti.aminah` dapat masuk dengan kata sandi itu.

### B2. Mengatur izin peran [done]

1. Buka Manajemen Peran.
2. → Peran Admin bertuliskan "Semua izin" tanpa tombol Ubah atau Hapus. Peran Wali tidak ada di daftar. Peran yang masih dipegang akun tidak punya tombol Hapus.
3. ✅ Pilih Bendahara. → Izinnya dapat dicentang dan dilepas.

### B3. Menonaktifkan akun dan Log Aktivitas [done]

1. ❌ Nonaktifkan akun `admin` (satu-satunya Admin). → Ditolak.
2. ✅ Nonaktifkan `gurub2`.
3. ❌ Masuk sebagai `gurub2` (kata sandi `GuruBaru#2027`). → Ditolak dengan pesan yang jelas.
4. ✅ Buka Log Aktivitas. → Tercatat siapa, kapan, dan akun mana. Aktifkan kembali `gurub2`.

### B4. Pengaturan 💻 [done]

1. Buka Pengaturan.
2. ❌ Kosongkan nama sekolah, pindah ke tab lain, tekan Simpan. → Tab yang bermasalah terbuka sendiri dan ditandai.
3. ✅ Ganti Nama Sekolah menjadi `RA Al Kautsar Uji`, simpan. → Tampil di bilah atas, kaki halaman, dan surat. Kembalikan namanya.
4. ✅ Muat ulang halaman. → Tab yang sama terbuka (`?tab=` di alamat).

### B5. Peran baru dan batas izinnya 💻 [done]

1. ❌ Tambah Peran tanpa nama, lalu dengan nama `Guru` (sudah ada). → Ditolak.
2. ✅ Buat peran `Petugas Arsip` berisi izin melihat semua murid saja. Buat akun: nama `Petugas Arsip`, email `arsip@mail.test`, HP `081234567801`, peran `Petugas Arsip` (username otomatis `arsip`). Aktifkan lewat tautan di log dengan kata sandi `Arsip#2026`.
3. Masuk `arsip` (kata sandi `Arsip#2026`).
4. ❌ Ketik `/staf/kas`, `/staf/pegawai`, `/staf/pengaturan`. → Ditolak (403).
5. ✅ Buka Murid. → Daftar tampil tanpa tombol Tambah, Ubah, atau Hapus.
6. Biarkan halaman Murid terbuka, lalu lewat `admin` di jendela lain cabut izin itu.
7. ❌ Klik satu murid di jendela pertama. → Ditolak.

### B6. Semua isian Pengaturan 💻 [done]

Kerjakan per tab. Di tiap tab, coba yang salah dulu baru yang benar.

1. ❌ Tab Keuangan, Tanggal Pembuatan SPP: isi `0`, simpan; lalu `29`, simpan. Tab Kelas dan PPDB, Batas Bayar Biaya Pendaftaran (Hari): isi `-5`, simpan; lalu `91`, simpan. → Ditolak, tiap isian ditandai di tabnya (batas yang sah: 1 sampai 28, dan 1 sampai 90).
2. ✅ Tanggal Pembuatan SPP `15` dan Batas Bayar Biaya Pendaftaran `10`, simpan, muat ulang. → Nilainya tetap 15 dan 10. Kembalikan: kosongkan keduanya, simpan (kosong berarti bawaan 1 dan 7).
3. ❌ Tab Kontak Sekolah: Email Sekolah `sekolah.mail.test` (tanpa @), simpan; lalu `sekolah@`. WhatsApp `08123x56789`, lalu `0812-3456-7890`. → Ditolak, tiap isian ditandai (peramban bisa menahan lebih dulu; nomor hanya boleh angka, spasi, dan tanda + - ( ), 6 sampai 30 karakter).
4. ✅ Isi **Surat dan Penanda Tangan**: penanda tangan = akun `kepala`, jabatan `Kepala RA`. → Tersimpan. (Dipakai E1 dan surat.)
5. ❌ Surat: Format Nomor Surat `SURAT/{kode}/{bulan}/{tahun}` (tanpa `{urut}`), simpan. → Ditolak: "Format nomor surat wajib memuat {urut}, {bulan}, dan {tahun}, agar nomor tidak ganda." Kosongkan isiannya lagi (kosong berarti bawaan).
6. ❌ Hari Sekolah dan Rapor: lepas semua centang, simpan. → Ditolak, Hari Sekolah wajib diisi.
7. ✅ Centang Senin sampai Jumat lagi dan tambah Sabtu, simpan, muat ulang. → Sabtu tetap tercentang. Lepas centang Sabtu, simpan (kembali Senin sampai Jumat).

### B7. Tanda Tangan dan Stempel 💻 [done]

1. ❌ Unggah `palsu.jpg`, `besar.jpg`, `dokumen.pdf`. → Semua ditolak.
2. ✅ Unggah `ttd.png` dan `stempel.png`. → Tampil.
3. ✅ Hapus, lalu unggah lagi. → Berhasil (dibutuhkan C32).

### B8. Absensi pegawai: titik, jam kerja, jenis 💻 [done]

1. Masuk `admin`, Absensi Pegawai.
2. ❌ Titik Lokasi, Tambah: Nama Titik `Titik Coba`, Lintang `-6.3629569`, Bujur `107.3782270`, Radius `0`, simpan; lalu Radius `100` dengan Lintang `200`. → Ditolak di isian yang salah.
3. ✅ Tambah: Nama Titik `Titik Coba`, Lintang `-6.3629569`, Bujur `107.3782270`, Radius `100`, Aktif menyala. Ubah Radius menjadi `150`, simpan, lalu hapus.
4. ❌ Jam Kerja, Senin: masuk `08:00`, pulang `07:00`. → Ditolak.
5. ✅ Senin: masuk `07:30`, pulang `12:30`, simpan. Lalu kembalikan ke masuk `07:00`, pulang `12:00`.
6. ❌ Jenis Ketidakhadiran, Tambah: Nama `Sakit`, Batas Hari Tanpa Bukti kosong, simpan. → Ditolak, nama sudah ada.
7. ✅ Tambah: Nama `Dinas luar`, Batas Hari Tanpa Bukti kosong, Aktif menyala. → Tampil paling bawah tabel, sesudah Cuti kematian. Ubah Batas Hari Tanpa Bukti menjadi `2`, simpan, lalu hapus.

### B9. Log Aktivitas dan Email Gagal 💻 [done]

1. ✅ Log Aktivitas: cari `gurub2` (dari B3), saring tanggal hari ini, saring satu jenis kejadian apa saja, buka rincian lima kejadian teratas. → Nilai lama dan baru benar, tidak ada kata sandi atau tautan rahasia.
2. ❌ Masuk `bendahara`, ketik `/staf/log-aktivitas`. → Ditolak.
3. ✅ Masuk `admin`, buka Email Gagal. → Kosong dengan tulisan yang jelas, kecuali memang ada email yang gagal.

### B10. Absensi kartu: peran, akun, dan perangkat 💻 [done]

Persiapan untuk C36 dan F10. HP absensi masuk dengan akun khusus yang bukan milik pegawai dan hanya boleh memakai layar absen kartu. Pegawai tidak diabsen lewat akun ini; ia hanya membaca kartu.

1. Masuk `admin`, buka Peran, Tambah Peran.
2. ✅ Nama `Perangkat Absensi`, centang hanya izin **Memakai layar absen kartu (hanya untuk akun perangkat absensi)**, simpan. → Peran muncul di daftar dengan satu izin.
3. Buka Manajemen Akun, tambah akun: nama `HP Absensi`, email `hp.absensi@mail.test`, peran `Perangkat Absensi`. Username otomatis `hp.absensi`. Ambil tautan aktivasi dari log, buka, isi kata sandi `PerangkatAbsen#2026`. → Akun Aktif.
4. Buka Absensi Pegawai, tab **Perangkat Absensi**. Tidak ada tombol Hapus di mana pun (perangkat hanya dinonaktifkan).
5. ❌ Tambah dengan semua isian kosong. → Pesan di isian wajib.
6. ❌ Nama `HP absensi pintu depan`, akun dengan username `wali` (cari `wali`), titik `Gedung Contoh`, simpan. → Ditolak: "Peran akun perangkat hanya boleh memegang izin memakai layar absen kartu, tanpa izin lain…". Akun milik pegawai (misalnya `guru` atau `bendahara`) tidak muncul di pilihan akun sama sekali.
7. ✅ Nama `HP absensi pintu depan`, akun `HP Absensi (hp.absensi)`, titik `Gedung Contoh`, Aktif, simpan. → Tampil di daftar; kolom Layar "Tidak terbuka".
8. ❌ Tambah perangkat kedua dengan nama `HP absensi pintu depan` lagi. → Ditolak, nama sudah dipakai. Akun `hp.absensi` juga sudah tidak ada di pilihan akun.
9. ❌ Buka Manajemen Akun, ubah akun `hp.absensi`: tambahkan peran `Guru`. → Ditolak: "Akun ini dipakai sebagai perangkat absensi, jadi hanya boleh berperan yang memegang izin layar absen kartu saja…".
10. ❌ Buka Pegawai, cari **Penjaga Contoh**, Hubungkan Akun, pilih `hp.absensi`. → Ditolak: "Akun ini dipakai sebagai perangkat absensi, jadi tidak dapat dihubungkan ke pegawai."
11. ❌ Buka Absensi Pegawai, Titik Lokasi, hapus `Gedung Contoh`. → Ditolak: titik dipakai perangkat absensi.
12. ✅ Buka Pengaturan, tab **Absensi Kartu Pegawai**. → Ada tiga isian: **Absen dari Ponsel Pribadi** (mati), **Jeda Tap Kartu (Menit)** `30`, **Lama Profil Tampil (Detik)** `5`.
13. ❌ Jeda `0` lalu `241`, lama profil `1` lalu `31`. → Ditolak di isiannya.
14. ✅ Muat ulang halaman Pengaturan. → Tab Absensi Kartu Pegawai yang sama terbuka, nilai bawaan tetap.

---

## C. Operator: kesiswaan, PPDB, komunikasi, pegawai, dan situs

Kata sandi semua akun di bagian ini `password`.

### C1. Melihat profil murid 💻 📱 [done]

1. ✅ Masuk `operator`, buka Murid, buka satu murid. → Kepala berisi foto atau inisial, nama, status, NIS, NISN, kelas, usia, jenis kelamin. Tab: Ringkasan, Orang Tua/Wali, Keterangan Lain, Data Tambahan, Buku Induk, Dokumen, Keuangan, Riwayat Kelas, Surat. Tab dengan isian wajib kosong diberi angka merah.

### C2. Mengubah data murid [done]

1. Di profil **Aisyah Putri Contoh** tekan Ubah.
2. ❌ Kosongkan nama, simpan. → Ditolak di isian Nama.
3. ❌ NIK `321500000000001` (15 angka), lalu NIK milik murid lain `3215000000000002` (Bima). → Ditolak atau diperingatkan.
4. ✅ Ubah Nama Panggilan menjadi `Ais`, simpan. → Tersimpan dan tercatat di log. Kembalikan ke nama panggilan semula.

### C3. Daftar murid, saringan, dan unduh 💻 [done]

1. ❌ Masuk `guru`, buka Murid, lalu buka saringan Kelas. → Menu unduh memuat "Unduh data lengkap (N baris)" yang hanya berisi murid A1, hanya murid A1 yang tampil, dan pilihan saringan Kelas hanya berisi A1 (kelas yang diajarnya). Hal yang sama berlaku di saringan Kelas halaman Saldo Tabungan dan Pengajuan Izin.
2. Masuk `operator`, buka Murid.
3. ✅ Cari `Aisyah` (hanya Aisyah Putri Contoh yang tampil), hapus pencarian, saring kelas `A1`, urutkan Nama dari A ke Z, sembunyikan kolom NIK lewat tombol kolom, buka halaman 2. → Hasilnya benar, bilah atas tetap satu baris.
4. ✅ Unduh: "Unduh tabel ini", "Unduh data lengkap", "Ekspor EMIS". → Berkas terbuka, isinya sesuai saringan, NIK tidak berubah jadi angka ilmiah.
5. ✅ Masih sebagai `operator`, buka profil Aisyah Putri Contoh, lalu tekan Unduh Biodata (di kartu kepala profil atau menu ⋯). → PDF `biodata-aisyah-putri-contoh.pdf` terunduh: dua halaman berjudul "LEMBAR BIODATA PESERTA DIDIK", tanpa kotak NO. URUT dan tanpa lembar rapor. Log Aktivitas mencatat "mengunduh Biodata Aisyah Putri Contoh". Masuk `guru`: tombol yang sama ada di profil murid A1, dan alamat biodata murid kelas lain memberi halaman 404.

### C4. Pendaftaran PPDB: memeriksa dan menerima 💻 [done]

1. Buka PPDB, Pendaftaran.
2. ❌ Buka **Alif Firmansyah Lesmana** (biaya pendaftaran belum dibayar), tab Dokumen. → Dokumen belum dapat diperiksa, dan Minta Perbaikan hanya berisi catatan.
3. ❌ Buka **Fitri Handayani Wibowo** (lunas), tekan Tolak tanpa alasan, lalu batal. → Ditolak, alasan wajib.
4. ✅ Pada Fitri, terima ketiga dokumen. → Otomatis Diterima.
5. ✅ Buka **Raka Aditya Susanto**, Minta Perbaikan: catatan `Foto buram`, centang Kartu Keluarga. → Perlu perbaikan, KK menjadi Ditolak, wali dikabari.
6. ✅ Minta Perbaikan lagi: tambah `Betulkan nama ibu`, centang Foto Anak. → Catatan lama sudah terisi, wali dikabari lagi.
7. ✅ Buka **Naura Anindita Permana** (Ditolak), Ubah Keputusan, alasan `Keliru menolak`. → Kembali ke status sebelumnya, wali dapat notifikasi dan email.
8. ✅ Buka **Naufal Hakim Effendi** (dua dokumen sudah Diterima), terima yang terakhir. → Diterima, muncul empat tagihan penerimaan.

### C5. Isi landing page 💻 [done]

1. Buka Isi Halaman.
2. ❌ Unggah `palsu.jpg` dan `besar.jpg` sebagai foto pembuka. → Ditolak dengan pesan jelas.
3. ✅ Ubah judul pembuka menjadi `Judul Uji Coba` **tanpa menyimpan**. → Pratinjau berubah bertanda "Belum disimpan", landing page belum berubah.
4. ✅ Simpan, buka landing page. → Sudah berubah.
5. ✅ Unggah `foto.jpg`, lalu Hapus Foto. → Berhasil.
6. ✅ Kosongkan satu daftar (misalnya Fasilitas), simpan. → Bagiannya hilang dari landing page tanpa ruang kosong. Kembalikan.
7. ✅ Isi Halaman, Pembiasaan Islami: ubah satu kartu ke Foto sendiri dan unggah `foto.jpg`, biarkan kartu lain Ilustrasi bawaan, simpan. → Kartu berfoto tampil dengan fotonya, kartu lain tetap berilustrasi; Pratinjau menampilkan foto sebelum disimpan. Kembalikan kartu itu ke Ilustrasi bawaan dan simpan. → Foto hilang dari kartu.
8. ✅ Isi Halaman, Fasilitas: buat hanya 2 kartu, lalu hanya 5. → Dua kartu terpusat tanpa melebar, dan baris kedua dari lima kartu terpusat.

### C6. Pegawai yang juga wali murid 💻 [done]

1. Masuk `operator`, buka Pegawai, cari **Penjaga Contoh**, Buat Akun Wali.
2. ❌ Email kosong, lalu `penjaga.mail.test` (tanpa @). → Ditolak.
3. ❌ Email `guru@contoh.test`. → Ditolak, akun sudah terhubung, tidak ada akun tertinggal.
4. ✅ Email `penjaga@contoh.test`, pilih satu anak. → Pegawai Terhubung, akun Belum aktif, peran Wali, anak tertaut.
5. ✅ Ulangi pada **Ratmini** tanpa memilih anak. → Akun tanpa peran (calon wali).
6. ❌ Masuk `bendahara`, ketik `/staf/pegawai`. → Ditolak (403).

### C7. Wali menunggak dan formulir PPDB 💻 [done]

1. Masuk `wali03` (tunggakan Rp960.000), PPDB, Daftarkan Anak. Nama Lengkap `Ayyash Hidayat`, Nama Panggilan `Ayyash`, Jenis Kelamin `Laki-laki`, Tanggal Lahir `10-02-2023`, NIK `3215010101230003`; isian lain dan tiga dokumen sesuai **Isian baku formulir anak**.
2. ❌ Kirim. → Ditolak dengan jumlah Rp960.000 tanpa nama anak, draf tetap tersimpan.
3. Masuk `operator`, PPDB, Izinkan Wali Menunggak, pilih `Rina Hidayat`.
4. ❌ Alasan kosong. → Ditolak.
5. ✅ Alasan `Disetujui Kepala RA, janji lunas akhir bulan`. → Tersimpan, wali diberi notifikasi.
6. ✅ Masuk `wali03`, kirim. → Berhasil.

### C8. Menambah pegawai tanpa akun 💻 [done]

1. Masuk `operator`, Pegawai, Tambah Pegawai.
2. ❌ Simpan kosong. → Pesan di setiap isian wajib.
3. ❌ NIK `12345`, NUPTK `123`, Nomor HP `1234`. → Ditolak di isiannya. Tanggal lahir di masa depan tidak dapat dipilih.
4. ✅ Isi: Nama `Pegawai Uji`, Gelar kosong, Jenis Kelamin `Laki-laki`, NIK `3201010101010001`, NUPTK kosong, Tempat Lahir `Karawang`, Tanggal Lahir `01/01/1990`, Nomor HP `081234567890`, Alamat `Jalan Mawar No. 5, Karawang`, Jabatan `Tenaga Honor`, Fungsi `Tenaga Kependidikan`, Status Kepegawaian `GTT/PTT (Guru/Pegawai Tidak Tetap)`, Mulai Mengajar kosong, Pendidikan Terakhir `SMA/Sederajat`, Jurusan kosong, Sudah Sertifikasi Pendidik mati. → Tersimpan, lencana "Tanpa akun".
5. ❌ Tambah pegawai lain dengan NIK yang sama. → Ditolak.

### C9. Mengubah pegawai: nama akun ikut berubah 💻 [done]

1. ❌ Ubah **Guru Contoh**, kosongkan Nama. → Ditolak, nama akun tidak berubah.
2. ❌ Ubah NIK Guru Contoh menjadi `3201010101010001`. → Ditolak, sudah dipakai.
3. ✅ Ganti `Pegawai Uji` menjadi `Pegawai Uji Satu`, gelar `S.Pd.`. → Tersimpan.
4. ✅ Ganti nama Guru Contoh menjadi `Guru Contoh Baru`. → Nama akun `guru` ikut berubah.
5. ✅ Sebagai `admin` kembalikan nama akun `guru` menjadi `Guru Contoh`. → Nama pegawai ikut kembali.

### C10. Menghubungkan pegawai ke akun 💻 [done]

1. Masuk `operator`, Pegawai, Hubungkan Akun pada **Pegawai Uji Satu**.
2. ❌ Cari `guru`. → Tidak muncul, sudah terhubung. Guru Contoh juga tidak punya tombol Hubungkan Akun.
3. ✅ Pilih `guru2`. → Terhubung, nama akun `guru2` menjadi "Pegawai Uji Satu".
4. ✅ Hubungkan `wali20` (Gita Rahmat) ke **Mulyani**. → Boleh. Akun tetap Wali, anaknya tertaut, tidak wajib absen.
5. ✅ Hubungkan `calonwali6` ke **Anwar Sanusi**. → Berhasil, akun tetap tanpa peran.

### C11. Halaman rincian pegawai 💻 📱 [done]

1. ✅ Lihat **Suharto**, telusuri tab Ringkasan, Identitas, Akun dan Absensi. → Isian kosong "-", tab akun menerangkan belum punya akun.
2. ✅ Muat ulang di tab Identitas. → Tab yang sama terbuka.
3. ✅ Lihat **Guru Contoh**. → Ada email, username, peran, Wajib Absen; tombol Buat Akun tidak tampil.
4. ✅ Ulangi di 360 px dan mode gelap. → Tidak ada tulisan keluar kartu.

### C11a. Foto pegawai dan username terkunci 💻

1. ❌ Pada **Suharto**, Unggah Foto `palsu.jpg`, lalu `besar.jpg`. → Ditolak.
2. ✅ Unggah `foto.jpg`. → Tampil di rincian dan daftar; ada Ganti Foto dan Hapus Foto.
3. ✅ Masuk `gurua2`, Profil, Unggah Foto. → Berhasil.
4. ✅ Sebagai `admin`, Ubah akun `gurua2`. → Username terkunci.

### C12. Pegawai tanpa akun: tampil di mana 💻 [done]

1. ✅ `operator`, Pegawai, unduh Excel Daftar GTK dan Excel Papan Data. → Pegawai tanpa akun ikut.
2. `admin`, Surat, Jenis Surat, Tambah: Nama `Surat Keterangan Pegawai`, Kode di Nomor Surat `SKP`, Sumber Data `Data pegawai`, Aktif menyala, Template Word `surat-pegawai.docx`. Simpan.
3. ✅ `operator`, Surat, buat surat jenis itu untuk **Suharto**, lalu Unduh Word. → Berkas Draf berisi nama dan jabatan Suharto; `${nomor}` masih tertulis apa adanya.
4. ❌ Absensi Pegawai, cari `Suharto` di Kehadiran Harian; lalu sebagai `kepala` di Rekap Bulanan. → Tidak ada.

### C13. Membuat akun dari baris pegawai 💻 [done]

1. `admin`, Pegawai, Buat Akun pada **Dwi Astuti**.
2. ❌ Email `operator@contoh.test`. → Ditolak, pegawai tetap tanpa akun.
3. ❌ Email kosong atau peran tidak dipilih. → Ditolak.
4. ✅ Email `tata.usaha@mail.test`, peran Operator. → Akun Belum aktif, pegawai Terhubung, tautan di log.
5. ❌ Sebagai `operator`, lihat baris pegawai tanpa akun. → Tombol Buat Akun tidak ada (hanya Admin).

### C14. Izin halaman Pegawai [done]

1. ❌ Sebagai `bendahara`, `guru`, lalu `kepala`, ketik `/staf/pegawai`. → 403, menu Kepegawaian tidak ada.
2. ✅ Sebagai `operator` dan `admin`. → Dapat dibuka.

### C15. Tahun ajaran, kelas, penugasan guru 💻 [done]

Jangan menekan **Aktifkan** di sini (itu di M).

1. ❌ Tahun Ajaran, **Tambah Tahun Ajaran**, tiga kali. Tiap kali **semua** isian wajib diisi (tanggal boleh diketik `dd/mm/yyyy` atau dipilih dari kalender), simpan, lalu tutup jendela bila sudah ditolak:
   - a. Nama Tahun Ajaran `2026/2027`; Tahun Ajaran: Mulai `08/07/2028`, Selesai `20/06/2029`; Semester Ganjil: Mulai `08/07/2028`, Selesai `19/12/2028`; Semester Genap: Mulai `12/01/2029`, Selesai `20/06/2029`. → "Nama tahun ajaran sudah dipakai."
   - b. Nama `2028/2029`; Tahun Ajaran: Mulai `08/07/2028`, Selesai `07/07/2028` (sehari sebelum mulai); Ganjil `08/07/2028` sampai `19/12/2028`; Genap `12/01/2029` sampai `20/06/2029`. → "Tanggal selesai tahun ajaran harus setelah tanggal mulainya." (boleh disertai pesan semester di luar rentang).
   - c. Nama `2028/2029`; Tahun Ajaran `08/07/2028` sampai `20/06/2029`; Ganjil `08/07/2028` sampai `19/12/2028`; Genap: Mulai `01/12/2028` (sebelum Ganjil selesai), Selesai `20/06/2029`. → "Semester Genap harus dimulai setelah semester Ganjil selesai."
2. ✅ Tekan **Buat Tahun Ajaran Berikutnya**. → Isian terisi usulan: Nama `2028/2029`; Tahun Ajaran `08/07/2028` sampai `20/06/2029`; Ganjil `08/07/2028` sampai `19/12/2028`; Genap `12/01/2029` sampai `20/06/2029`. Biarkan semuanya, biarkan **Salin Struktur Kelas Tahun Sebelumnya** tetap menyala, tekan Simpan. → Muncul di daftar berstatus Disiapkan, pemberitahuan "2 kelas disalin." (A1 dan B1 dari 2027/2028).
3. ❌ Kelas, **Tambah Kelas**: Tahun Ajaran `2027/2028`, Tingkat `Kelompok A`, Nama Kelas `A1`, simpan. → "Nama kelas sudah dipakai di tahun ajaran 2027/2028." Lalu Tahun Ajaran `2027/2028`, Tingkat `Kelompok A`, Nama Kelas dikosongkan. → Ditolak di isian Nama.
4. ✅ Tambah Kelas: Tahun Ajaran `2026/2027`, Tingkat `Kelompok A`, Nama Kelas `A3`, simpan. Ubah namanya menjadi `A4`, simpan. Lalu hapus kelas `A4`.
5. ❌ Hapus kelas `A1` 2026/2027. → Ditolak, sudah berisi murid.
6. ❌ Penugasan Guru, **Tambah**: Kelas `A1 (2026/2027)`, Guru `Rahma Fitriani`, Jenis Penugasan `Wali kelas`, Tanggal Mulai biarkan hari ini, Tanggal Selesai kosong, simpan. → "Kelas A1 sudah punya wali kelas pada tanggal tersebut. Akhiri dulu penugasan wali kelas yang lama."
7. ✅ Penugasan Guru, Tambah: Kelas `A1 (2026/2027)`, Guru `Rahma Fitriani`, Jenis Penugasan `Guru pendamping`, Guru Qiraati dibiarkan mati, Tanggal Mulai hari ini, Tanggal Selesai kosong, simpan. Masuk sebagai `gurua2`: murid A1 tampil. Kembali sebagai `operator`, hapus penugasan itu; `gurua2` tidak lagi melihat murid A1.

### C16. Tambah murid 💻 [done]

1. ❌ Murid, Tambah Murid, simpan kosong. → Pesan di setiap isian wajib, layar pindah ke yang pertama.
2. ❌ NIK `321501010122001` (15 angka), tanggal lahir `01-01-2030`, Nomor HP ayah `0812abc4567`. → Ditolak.
3. ✅ Isi lengkap sesuai **Isian baku formulir anak**, dengan: Nama Lengkap `hanif abdullah` (huruf kecil), Nama Panggilan `Hanif`, Jenis Kelamin `Laki-laki`, Tanggal Lahir `12/04/2022`, NIK `3215010101220011`, Tanggal Aktif biarkan hari ini. Di tab Ayah isi Nama Ayah `ahmad bin salim` dan Alamat Ayah `JALAN MELATI BLOK A12 RT 03 RW 04` (huruf kapital semua). → Tersimpan sebagai "Hanif Abdullah", "Ahmad bin Salim" ("bin" tetap huruf kecil), dan "Jalan Melati Blok A12 RT 03 RW 04" (RT dan RW tetap kapital). Status Aktif, angka merah hanya pada isian yang masih kosong.
4. ✅ Ubah nama ayah menjadi `Budi santoso` (campuran), simpan. → Tidak dirapikan, tetap "Budi santoso" (tulisan campuran dibiarkan).

### C17. Penempatan dan pindah kelas 💻 [done]

1. ❌ Pada Hanif, Tempatkan di Kelas A2 dengan tanggal `01-01-2025`. → Ditolak.
2. ✅ Tempatkan di A2 per hari ini. → Tampil di Riwayat Kelas dan di absensi A2.
3. ✅ Pindahkan ke A1. → Penempatan lama ditutup, riwayat memuat keduanya.

### C18. Status Pindah, Keluar, dan pembatalannya 💻 [done]

1. ❌ Pada Hanif, Ubah Status ke Pindah tanpa tanggal, alasan, atau sekolah tujuan. → Ditolak.
2. ✅ Tanggal hari ini, alasan `Pindah domisili`, sekolah tujuan `RA Nurul Huda`. → Status Pindah, hilang dari absensi kelas.
3. ✅ Batalkan Status. → Aktif kembali, tercatat di log.
4. ✅ Ubah status Hanif ke Keluar. → Tidak dibuatkan tagihan baru.

### C19. Foto dan dokumen murid 💻 [done]

1. ❌ Pada **Aisyah Putri Contoh**, unggah Foto `palsu.jpg`, `besar.jpg`. → Ditolak.
2. ✅ Unggah `foto.jpg`; tab Dokumen: unggah `dokumen.pdf` sebagai Kartu Keluarga dan `foto.jpg` sebagai Akta. → Dapat dilihat dan diganti.
3. ❌ Salin alamat berkasnya, buka tanpa masuk dan sebagai `wali01`. → Ditolak.
4. ❌ Masuk `guru`, buka Aisyah. → Tab Dokumen tidak ada.

### C20. Kelengkapan Data 💻

1. ✅ Masuk `operator`, buka Kelengkapan Data. → Kartu kemajuan "N dari M murid Aktif", kotak Menunggu Sekolah (hijau) dan Menunggu Wali (jingga), tabel hanya berisi murid yang belum lengkap, dan kolom Belum Terisi memisahkan baris Diisi Sekolah dan Diisi Wali. Murid yang hanya kurang NISN ada di paling bawah dengan "NISN · menunggu EMIS" jingga.
2. ✅ Pilih tab Menunggu Wali, lalu tab Menunggu Sekolah. → Jumlah baris sama dengan angka di tab dan di kotak.
3. ✅ Buka Rincian per Isian, klik baris Koordinat Rumah. → Tabel hanya berisi murid yang koordinatnya kosong, dan di atas tabel ada "Hanya murid yang isian ini kosong: Koordinat rumah" dengan tombol ×. Tekan × → tabel kembali.
4. ✅ Tekan Lengkapi pada satu murid, isi isian yang kosong, simpan, lalu kembali. → Angka lengkap bertambah satu bila isian itu satu-satunya yang kurang.
5. ✅ Masuk `guru` (wali kelas A1), buka Kelengkapan Data. → Judul "Kelengkapan Data Kelas A1", hanya murid A1, tanpa kolom dan saringan Kelas, keterangan "Dapat Anda lengkapi sendiri" dan "Ingatkan orang tua membuka portal".
6. ✅ Masih sebagai `guru`, tekan Lengkapi pada murid A1, ubah Tempat Lahir, simpan. → Tersimpan, Log Aktivitas mencatat Guru Contoh. Isian NIS tidak dapat diisi, dan di profil murid tidak ada tombol Ubah Status, Tempatkan di Kelas, ganti foto, maupun unggah dokumen.
7. ❌ Masih sebagai `guru`, ketik alamat `/staf/murid/<id murid kelas lain>/ubah`. → Halaman tidak ditemukan.
8. ✅ Masuk `operator`, Ubah Murid Bima Saputra Contoh, ubah Tanggal Aktif menjadi 14/07/2025, simpan. → Di profil Bima, NISN tertulis "Belum diisi" merah dan ikut angka merah tab Ringkasan; di Kelengkapan Data, NISN Bima tampil sebagai isian wajib merah, bukan "menunggu EMIS". Kembalikan Tanggal Aktif ke 08/07/2026 → NISN kembali "Menunggu EMIS" kuning.
8. ✅ Layar 390 px. → Baris tabel menjadi kartu dengan tombol "Lengkapi Data Murid" selebar kartu.

### C21. Impor Murid 💻 [done]

Berkas sudah disiapkan di `D:\Laravel\Telaga\pengujian\berkas-impor\` (tidak masuk git). Tahun ajaran impor: 2026/2027.

1. Masuk `operator`, Murid, Impor Murid, Unduh Template. → Berkas template terunduh (lembar Data Murid, Petunjuk).
2. ❌ Unggah `dokumen.pdf` (berkas uji bersama). → Ditolak.
3. ❌ Unggah `D:\Laravel\Telaga\pengujian\berkas-impor\impor-murid-kolom-kurang.xlsx`. → Ditolak: "Kolom "Jenis Kelamin" tidak ditemukan di baris 1. Gunakan template yang diunduh dari halaman ini."
4. ❌ Unggah `D:\Laravel\Telaga\pengujian\berkas-impor\impor-murid-campur-salah.xlsx` (lima baris). → Kesalahan per baris, tidak ada yang tersimpan: baris 2 "Nama lengkap wajib diisi."; baris 3 tanggal lahir `31/02/2022` bukan tanggal sah; baris 4 NIK `3215000000000001` sudah dipakai Aisyah Putri Contoh; baris 5 "Kelas wajib diisi."; baris 6 kelas `Z9` tidak ada di 2026/2027.
5. ✅ Unggah `D:\Laravel\Telaga\pengujian\berkas-impor\impor-murid-berhasil.xlsx` (`Impor Satu` ke A1, `Impor Dua` ke A2), lihat pratinjau, lalu batalkan. → Tidak ada murid baru.
6. ✅ Unggah lagi, Simpan Impor. → Dua murid masuk, Impor Satu di A1 dan Impor Dua di A2.
7. ❌ Impor berkas yang sama lagi. → Kesalahan NIK sudah dipakai, tidak menjadi murid ganda.

### C22. Akun Wali 💻 [done]

1. ✅ Tambah Akun Wali, ketik email `guru@contoh.test`, lalu pindah ke isian lain. → Tepat di bawah Email muncul kotak "Email ini sudah dipakai akun Guru Contoh · Aktif · Guru", isian Nama berganti nama akun itu (tidak dapat diubah), dan tombol simpan menjadi "Tautkan ke Akun Ini". Ketik `guru@contoh` (belum berformat benar). → Kotak tidak muncul. Formulir tidak punya isian Nomor HP. Tekan Batal.
2. ❌ Pada isian Anak, ketik `Aisyah`. → Aisyah Putri Contoh tidak ada di pilihan, karena sudah tertaut ke `wali`.
3. ✅ Nama `Wali Uji`, email `wali.uji@mail.test`, anak `Evi Rahmawati Contoh`. → Akun Belum aktif, username otomatis `wali.uji`.
4. ✅ Kirim Tautan, Salin Tautan, aktifkan lewat tautan dengan kata sandi `WaliUji#2026`. → Portal (masuk `wali.uji`) hanya memuat Evi.
5. ✅ Tautkan Anak `Dimas Pratama Contoh`. → Portal memuat dua anak.
6. ❌ Lepas Anak tanpa konfirmasi (tekan Batal). → Tidak berubah.
7. ✅ Lepas Dimas. → Hanya Evi.
8. ✅ Buka profil `Dimas Pratama Contoh`, tab Orang Tua/Wali. → Kartu Akun Wali paling atas berisi "Belum punya akun wali." dan tombol Tautkan Akun Wali. Tekan tombol itu, ketik email `wali.uji@mail.test`. → Kotak "Email ini sudah dipakai akun Wali Uji · Aktif · wali dari Evi Rahmawati Contoh", tombol "Tautkan ke Akun Ini". Simpan. → Kartu menampilkan Wali Uji (nama, email, username, status, terakhir masuk). Tekan Lepas di kartu, konfirmasi. → Kembali "Belum punya akun wali."
9. ✅ Akun Wali, cari `wali01`, Lepas Anak `Nadia Safitri Santoso`. Buka profil Nadia, tab Orang Tua/Wali, Tautkan Akun Wali. → Kotak "Saudaranya, Ahmad Fauzan Santoso, tertaut ke akun Siti Santoso" dengan tombol Pakai akun ini. Tekan tombol itu. → Email terisi email `wali01`, kotak akun lama muncul. Simpan dengan Tautkan ke Akun Ini. → Nadia tertaut lagi ke Siti Santoso.
10. ✅ Murid, tombol kolom, tampilkan kolom Akun Wali, lalu nyalakan saringan "Belum Punya Akun Wali". → Dimas dan Fajar Nugraha Contoh tampil, Aisyah tidak.
11. ✅ Masuk `kepala`, buka profil Aisyah, tab Orang Tua/Wali. → Kartu Akun Wali menampilkan Wali Contoh tanpa tombol. Masuk `guru`, buka profil Aisyah. → Kartu Akun Wali tidak ada.
12. ✅ Masuk `operator`, Akun Wali, Nonaktifkan Wali Uji. ❌ Masuk sebagai akun itu → ditolak. ✅ Aktifkan Kembali.

### C23. Periode PPDB dan Jenis Dokumen 💻 [done]

1. ❌ Periode, Tambah Periode, tiga kali (Dokumen Wajib biarkan tercentang semua): (a) Tahun Ajaran Tujuan `2028/2029`, Tanggal Buka `01/03/2028`, Tanggal Tutup `01/02/2028`, Kuota `20`. → "Tanggal tutup tidak boleh sebelum tanggal buka." (b) Tahun `2028/2029`, Buka `01/10/2027`, Tutup `30/06/2028`, Kuota `0`. → Ditolak di Kuota (minimal 1). (c) Buka pilihan Tahun Ajaran Tujuan. → `2027/2028` tidak ada di pilihan, karena sudah punya periode. Tutup jendela.
2. ✅ Tambah Periode: Tahun Ajaran Tujuan `2028/2029`, Tanggal Buka `01/10/2027`, Tanggal Tutup `30/06/2028`, Kuota `20`, Jatuh Tempo Biaya Penerimaan biarkan terisi sendiri, Dokumen Wajib biarkan tercentang semua. → Berstatus Draf.
3. ❌ Tekan Buka pada periode itu. → Ditolak, masih ada periode lain yang Dibuka.
4. ✅ Ubah, lalu Hapus periode 2028/2029.
5. ❌ Ubah periode 2027/2028: kuota `5`. → Ditolak, di bawah kursi terisi.
6. ✅ Jenis Dokumen: tambah `Kartu Imunisasi`, nonaktifkan, aktifkan, hapus.

Jangan menutup periode 2027/2028 di sini, karena daftar tunggunya masih dipakai C24 dan H2.

### C24. Kuota penuh dan daftar tunggu 💻 [done]

1. Ubah kuota 2027/2028 dari 60 menjadi `28` (kursi terisi saat ini; bila kolom Kursi Terisi di daftar periode menunjukkan angka lain, pakai angka itu).
2. ✅ Buka `/ppdb/daftar` dan formulir. → Ada peringatan kuota penuh.
3. ❌ Pada **Dimas Pratama Contoh** (daftar tunggu), Pilih dari Daftar Tunggu selagi penuh. → Ditolak.
4. ✅ Naikkan kuota ke 60, lalu pilih Dimas. → Menjadi Dikirim dan dibuat tagihan biaya pendaftaran.

### C25. Betulkan isian pendaftaran 💻 [done]

1. Buka **Zahra Aulia Anggraini** (Dikirim), Betulkan Isian.
2. ❌ Simpan tanpa mengubah apa pun. → Ditolak.
3. ❌ Ubah nama ibu menjadi `Siti Rohmah`, alasan dikosongkan. → Ditolak.
4. ✅ Nama ibu `Siti Rohmah` dengan alasan `Salah ketik`. → Tersimpan, wali `calonwali8` dapat notifikasi berisi nama isian tanpa nilainya.

### C26. Formulir kertas dan murid pindahan 💻 [done]

1. PPDB, Buat Pendaftaran, jenis pindahan.
2. ❌ Pilih jenis `Pindahan`: Nama Orang Tua `Yusuf Alfarisi`, Email Orang Tua `salman@mail.test`, Nama Lengkap Anak `Salman Alfarisi`, Tanggal Lahir `05/05/2022`, Tingkat Tujuan `Kelompok A`, Jatuh Tempo Biaya Penerimaan `31/01/2027`, simpan selagi tahun ajaran 2026/2027 belum punya periode PPDB. → Ditolak atau tidak dapat dipilih, dengan penjelasan.
3. Periode, Tambah Periode: Tahun Ajaran Tujuan `2026/2027`, Tanggal Buka `01/10/2025`, Tanggal Tutup `30/06/2026`, Kuota `10`, isian lain bawaan, simpan (Draf). Tekan **Tutup** pada barisnya dan setujui. → Berstatus Ditutup.
4. ❌ Buat Pendaftaran, jenis `Pindahan`: Nama Orang Tua `Hasan Farhan`, Email Orang Tua `zidane@mail.test`, Nama Lengkap Anak `Zidane Farhan`, Tanggal Lahir `01/02/2021`, Tingkat Tujuan `Kelompok B`, Jatuh Tempo Biaya Penerimaan `31/01/2027` (hari ini sudah lewat batas 7 September). → Ditolak.
5. ✅ Buat Pendaftaran, jenis `Pindahan`: Nama Orang Tua `Yusuf Alfarisi`, Email Orang Tua `salman@mail.test`, Nama Lengkap Anak `Salman Alfarisi`, Tanggal Lahir `05/05/2022`, Tingkat Tujuan `Kelompok A`, Jatuh Tempo Biaya Penerimaan `31/01/2027`. → Terbuat, akun wali dibuat.
6. ✅ Buat Pendaftaran, jenis `Formulir Kertas`: Nama Orang Tua `Nabil Hartono`, Email Orang Tua `hafshah@mail.test`, Nama Lengkap Anak `Hafshah Nabila`, Tanggal Lahir `20/08/2022`, Periode `2027/2028`. → Langsung memegang kursi, tagihan pendaftaran dibuat tanpa email tagihan. Lalu **Isi Formulir** sampai terkirim (dipakai D16): Jenis Kelamin `Perempuan`, Nama Panggilan `Hafshah`, NIK `3215010101220006`, isian lain sesuai **Isian baku formulir anak**.

### C27. Pengunduran diri 💻 [done]

1. Buka **Khansa Azzahra Pratama** (Diterima), Pengunduran Diri.
2. ❌ Tanpa alasan. → Ditolak.
3. ✅ Alasan `Pindah domisili`. → Dibatalkan, murid Keluar, uang pangkal menjadi Rp875.000, tiga tagihan lain dibatalkan.
4. ❌ Cari tombol Ubah Keputusan pada Khansa (sudah dibatalkan). → Tidak tersedia untuk pengunduran diri.

### C28. NIS dan menjadi murid aktif 💻 [done]

Kerjakan sesudah C24 sampai C27, karena periodenya ditutup di sini.

1. ❌ PPDB, Calon Murid, Buat NIS selagi periode 2027/2028 masih Dibuka. → Ditolak.
2. Tutup periode 2027/2028. → Pendaftar daftar tunggu yang tersisa (`calonwali4`, `26`, `27` yang belum dipilih) menjadi Ditolak dengan alasan kuota penuh.
3. ❌ Buka `/ppdb/daftar` tanpa masuk. → Pendaftaran belum dibuka.
4. ❌ Buat NIS selagi NSM di Pengaturan kosong. → Ditolak, diminta mengisi NSM. (Jika NSM sudah terisi, kosongkan dulu.)
5. Di Pengaturan, tab yang memuat Nama Sekolah, isi NSM `123456789012` (12 digit), simpan.
6. ❌ Beri Dispensasi pada **Aqila Zahira Nugraha** tanpa alasan. → Ditolak.
7. ✅ Beri Dispensasi dengan alasan `Menunggu pelunasan minggu depan`, lalu Buat NIS. → Hanya yang memenuhi syarat atau berdispensasi yang mendapat NIS, urut abjad.
8. ✅ Cabut Dispensasi pada calon yang belum dijadikan Aktif. → Berhasil.
9. ✅ Buka Kembali periode 2027/2028 (dibutuhkan H1).

### C29. Hari libur 💻 [done]

1. ❌ Tambah Hari Libur: mulai `10-12-2026`, selesai `05-12-2026`, keterangan `Libur Uji`; lalu mulai dan selesai `10-12-2026` dengan keterangan kosong. → Ditolak.
2. ✅ Tambah libur: Keterangan `Libur Uji`, Tanggal Mulai `01/12/2026`, Tanggal Selesai `01/12/2026`, Pegawai Tetap Masuk mati, Hapus Catatan Absensi pada Tanggal Ini dinyalakan (hari itu A1 sudah diabsen). → Muncul konfirmasi bahwa absensinya dihapus. Tekan Batal dulu → tidak berubah. Ulangi dan setujui.
3. ❌ Masuk `guru`, isi absensi tanggal itu. → Ditolak, bukan hari efektif.
4. ✅ Hapus hari libur itu.
5. ✅ Sebagai `operator`, isi lagi absensi kelas A1 untuk 1 Desember 2026. → Tersimpan. (Wajib, agar rapor di E1 tidak dianggap belum lengkap.)

### C30. Absensi semua kelas, Belum Diisi, dan Rekap 💻 [done]

1. ✅ `operator`, Belum Diisi. → Kelas yang memang belum diisi tampil.
2. ✅ Absensi Kelas, Kelas `B1`, Tanggal `30/10/2026`, tandai semua murid Hadir, simpan. → Hilang dari Belum Diisi.
3. ✅ Rekap Absensi, unduh Excel dan PDF. → Angkanya sama dengan layar; hitung satu murid secara manual.

### C31. Pengumuman 💻 [done]

1. ❌ Buat Pengumuman tanpa judul atau isi; pilih Per kelas tanpa memilih kelas. → Ditolak.
2. ❌ Lampirkan `palsu.jpg` atau `besar.jpg`. → Ditolak.
3. ✅ Buat Pengumuman: Judul `Libur Semester`, Isi `Sekolah libur mulai 21 Desember 2026 sampai 3 Januari 2027.`, Penerima `Semua wali`, Kirim Juga Lewat Email mati, lampiran `dokumen.pdf`, simpan Draf. ❌ Masuk `wali` → belum tampil.
4. ✅ Terbitkan. → Tampil di beranda `wali`; Pembaca menunjukkan siapa yang sudah membaca.
5. ✅ Ubah isinya: tambahkan kalimat `Libur mulai 21 Desember.` → Wali melihat tanda Diperbarui.
6. ✅ Tarik. → Hilang dari portal, tetap tersimpan.
7. ✅ Buat Pengumuman lagi: Judul `Bekal Kelas A1`, Isi `Besok anak membawa bekal.`, Penerima `Per kelas`, Kelas `A1`, terbitkan. ❌ Masuk `wali07` (anak di B1) → tidak tampil.

### C32. Surat dari Word 💻

Kerjakan sesudah B6 langkah 4 dan B7.

1. ❌ `admin`, Surat, Jenis Surat, Tambah: Nama `Surat Uji`, Kode `SU`, Sumber Data `Tanpa data`, Template Word `surat-tanpa-nomor.docx`, simpan. → Ditolak: "Berkas Word wajib memuat penanda ${nomor}…".
2. ❌ Ganti Template Word dengan `surat-makro.docm`. → Ditolak: hanya .docx.
3. ❌ Nama `Surat Keterangan Aktif`, Kode `SKA`, Sumber Data `Data murid`, Template Word `surat-penanda-salah.docx`, simpan. → Ditolak dan pesannya menyebut `${nama_siswa}`.
4. ✅ Template Word `surat-murid.docx`, Aktif menyala, simpan. → Tersimpan. Di kanan isian ada kartu Penanda; klik ikon salin di `${nama_murid}` → ikon berubah menjadi centang sesaat dan teksnya tersalin. Unduh Contoh Template → berkas `contoh-template-surat-murid.docx` terunduh.
5. ✅ `operator`, Surat Keluar, Buat Surat: jenis `Surat Keterangan Aktif`, murid `Aisyah Putri Contoh`. → Langsung ke halaman surat berstatus Draf; kartu Penanda di Berkas menyebut `${nomor}` dan `${ttd}` "Diisi saat terbit". Unduh Word → nama Aisyah dan kelasnya sudah terisi, `${nomor}` belum.
6. ✅ Buka berkas Draf itu di Word, tambah kalimat `Surat ini berlaku tiga bulan.`, simpan, lalu Ganti Berkas dengan berkas itu. → Tersimpan; Unduh Word memuat kalimat baru.
7. ✅ Terbitkan. → Bernomor `001/RA.10.15.027/SKA/…`; Unduh Word memuat nomor, tanggal hari ini, nama Kepala RA, serta gambar tanda tangan yang ditimpa stempel di tempat `${ttd}`.
8. ❌ Coba ganti berkas atau hapus surat Terbit. → Tidak tersedia.
9. ❌ Batalkan Surat tanpa alasan. → Ditolak. ✅ Dengan alasan `Salah tulis` → status Dibatalkan, Unduh Word tetap memberi berkas yang terbit.
10. ✅ Buat surat baru untuk Aisyah dan terbitkan. → Nomor berikutnya, nomor lama tidak dipakai ulang.
11. ✅ Unggah Scan Surat (`dokumen.pdf`), Lihat. → Surat juga tampil di profil Aisyah.
12. ✅ Jenis Surat, Tambah: Nama `Undangan Rapat`, Kode `UND`, Sumber Data `Tanpa data`, tanpa Template Word, simpan. Sebagai `operator`, Buat Surat jenis itu. ❌ Tanpa berkas → ditolak "Unggah berkas Word…". ❌ Dengan `surat-murid.docx` → ditolak karena memuat penanda murid. ✅ Klik Unduh Contoh Template di kartu Penanda, lalu unggah berkas itu → Draf dibuat.
13. ❌ Jenis Surat: hapus `Surat Keterangan Aktif` yang sudah dipakai. → Ditolak.

### C33. Berita 💻 [done]

1. ❌ Tambah Berita: simpan tanpa judul atau isi; lalu Judul `Uji Sampul`, Isi `Isi uji.`, Foto Sampul `palsu.jpg`. → Ditolak.
2. ✅ Tambah Berita: Judul `Kegiatan Manasik`, Isi `Anak-anak mengikuti manasik haji di halaman sekolah.`, Foto Sampul kosong, simpan sebagai Draf. ❌ Buka alamatnya tanpa masuk → tidak dapat dibuka.
3. ✅ Terbitkan. → Tampil di `/berita`, paling atas.
4. ✅ Isi teks berisi `<script>alert(1)</script>`, simpan. → Tampil sebagai teks, tidak ada jendela peringatan.
5. ✅ Jadikan Draf, lalu Hapus.

### C34. Galeri dan karya anak 💻 [done]

1. ❌ Unggah Foto galeri tanpa nama kegiatan; lalu `palsu.jpg`. → Ditolak.
2. ✅ Unggah `foto.jpg` tiga kali dengan nama kegiatan `Pentas Seni`. → Tampil di landing page, foto terbaru paling depan; penampil foto bisa ditutup dan digeser. Form unggah tidak memiliki isian tanggal, dan tabel Galeri memuat kolom Diunggah.
3. ✅ Hapus salah satunya.
4. ❌ Isi Halaman, karya anak: unggah gambar kelima. → Paling banyak 4.

### C35. Koreksi absensi pegawai 💻 [done]

1. `operator`, Absensi Pegawai, Kehadiran Harian.
2. ❌ Koreksi `Guru Contoh`: Hadir, Datang Tepat waktu, Pulang Sesuai jam pulang, alasan kosong. → Ditolak. Lalu Datang **Terlambat** jam `07:10` dengan alasan `Lupa tap kartu`. → Ditolak karena masih dalam toleransi 15 menit.
3. ✅ Datang Tepat waktu, Pulang Sesuai jam pulang, alasan `Lupa tap kartu`. → Tersimpan dengan jam resmi, tercatat di log. Tidak ada kotak jam kecuali untuk Terlambat dan Pulang cepat. Bila tanggalnya hari ini dan jam pulang resmi belum lewat, Sesuai jam pulang tidak dapat dipilih.
3a. ✅ Koreksi lagi: Datang Terlambat jam `07:20`. → Kolom Tanda menampilkan "Terlambat 20 menit".
3b. ✅ Centang `Hendro Prabowo` dan satu pegawai lain yang belum absen, **Tandai Hadir** dengan alasan `Listrik mati`. → Keduanya Hadir dengan jam resmi, log mencatat dua baris. Pegawai yang tercatat Sakit dan akun `operator` sendiri tidak dapat dicentang.
3c. ✅ Absensi Pegawai, Jam Kerja: Toleransi `10`, Simpan. → Tersimpan; tanda Terlambat pada catatan yang lama tidak berubah.
4. ✅ Catat Ketidakhadiran untuk `Hendro Prabowo`, jenis `Sakit`, pada hari kerja minggu lalu. → Muncul di rekap.
5. ❌ Cari `Operator Contoh`. → Bila tampil, koreksi atas dirinya sendiri ditolak.

### C36. Mendaftarkan kartu absen pegawai 💻 [done]

Dikerjakan setelah B10. Bagian ini memakai cara mengetik nomor kartu, jadi hanya perlu laptop. Cara menempelkan kartu asli di HP absensi ada di F10. Nomor di bawah hanya karangan; F10 menimpanya dengan kartu asli.

1. Masuk `operator`, buka Pegawai, cari **Hendro Prabowo**. Kolom **Kartu Absen** (nyalakan lewat tombol kolom bila tidak tampil). → "Belum ada".
2. Tekan **Daftarkan Kartu** di barisnya. → Jendela "Kartu Absen Hendro Prabowo". Perangkat belum membuka layarnya, jadi tertulis "Tidak ada HP absensi dengan layar terbuka…" dan tombol **Mulai Menunggu Kartu** tidak dapat ditekan.
3. Tekan **Ketik nomor kartu secara manual**.
4. ❌ Nomor `123`, tekan **Simpan Kartu**. → Peramban menahan: "Minimal 8 karakter." ❌ Nomor `04ZZ11223344AA`. → Ditolak: "Nomor kartu berisi 8 sampai 32 karakter angka 0-9 atau huruf A-F."
5. ✅ Nomor `04:A1:B2:C3:D4:E5:F6`, **Simpan Kartu**. → "Kartu terdaftar", pesan "Kartu …E5F6 sekarang milik Hendro Prabowo."
6. ✅ Tutup jendela. → Kolom Kartu Absen "Terdaftar (…E5F6)". Nomor utuh tidak tampil di daftar maupun rincian.
7. ❌ **Lestari Ningsih**, Daftarkan Kartu, ketik `04a1b2c3d4e5f6` (nomor yang sama, huruf kecil). → Ditolak: "Kartu ini sudah terdaftar atas nama Hendro Prabowo. Hapus kartu itu lebih dulu atau pakai kartu lain."
8. ✅ Lestari Ningsih, nomor `04 A1 B2 C3 D4 E5 F7` (dengan spasi). → Terdaftar (…E5F7).
9. ✅ Hendro Prabowo, **Ganti atau Hapus Kartu**, ketik `04A1B2C3D4E5F8`. → Terdaftar (…E5F8); nomor lama tidak berlaku lagi.
10. ✅ Hendro Prabowo, Ganti atau Hapus Kartu, **Hapus Kartu**, setujui pertanyaan konfirmasi. → "Kartu dihapus", kolom kembali "Belum ada". Daftarkan lagi `04A1B2C3D4E5F6`.
11. ❌ **Suharto** (pegawai tanpa akun), Daftarkan Kartu, ketik `04A1B2C3D4E5F9`. → Ditolak: "Pegawai ini belum punya akun, jadi belum dapat diabsen dengan kartu. Hubungkan ke akun lebih dulu."
12. ✅ Buka rincian Hendro Prabowo, kartu Absensi. → "Kartu Absen: Terdaftar (…E5F6)".
13. ❌ Masuk `guru`, ketik `/staf/pegawai`. → Ditolak (403). Hal yang sama untuk `bendahara`.
14. ✅ Masuk `kepala`, buka Pegawai. → Tombol Daftarkan Kartu ada (Kepala RA ikut memegang izin kelola pegawai).
15. ✅ Masuk `admin`, Log Aktivitas, saring jenis kejadian **Atur kartu absen pegawai**. → Ada satu entri untuk tiap perubahan di atas ("mendaftarkan", "mengganti", "menghapus kartu absen …"), nilainya hanya empat karakter terakhir (misalnya `E5F6`), tidak pernah nomor utuh.
16. ✅ Masuk `operator`, unduh Excel Daftar GTK. → Tidak ada nomor kartu di dalamnya.

---

## D. Bendahara: keuangan

Kata sandi semua akun di bagian ini `password`.

### D1. Memverifikasi bukti transfer 💻 [done]

Yang menunggu: `wali` (Rp50.000, Outbound Aisyah), serta `wali04` (Zahra), `wali10` (Syifa), `wali18` (Qonita), dan `wali26` (Nabila), masing-masing Rp320.000.

1. Masuk `bendahara`, buka bukti `wali18`.
2. ❌ Tolak tanpa alasan. → Ditolak.
3. ❌ Masuk `guru`, ketik `/staf/pembayaran`. → Ditolak.
4. ✅ Sahkan bukti `wali04`. → SPP November dan Desember Zahra Lunas, ada kuitansi, wali dikabari.
5. ✅ Tolak bukti `wali10` dengan alasan `Nominal tidak sesuai mutasi`. → Ditolak, SPP tetap belum dibayar.
6. ✅ Masuk `wali10`, Tagihan. → Alasan penolakan terlihat.
7. Buka bukti `wali26` di dua jendela (`bendahara` dan `admin`).
8. ✅ Sahkan di jendela pertama. ❌ Klik Sahkan di jendela kedua (halamannya masih menampilkan tombol) → muncul pesan "Pembayaran ini sudah diproses" beserta status terbarunya, halaman tersegarkan; kas tidak bertambah dua kali.

### D2. Tagihan dan pembatalan [done]

1. Buka Tagihan, `Maryam Husna Halim`, "Buku Kegiatan Kelompok B".
2. ❌ Batalkan tanpa alasan. → Ditolak.
3. ❌ `Bima Saputra Contoh`, batalkan "Outbound Contoh" (sudah dibayar). → Ditolak.
4. ✅ Batalkan tagihan Maryam, alasan `Buku sudah dibeli sendiri`. → Dibatalkan, tidak terhapus.
5. ✅ Tab Tunggakan. → Hanya yang lewat jatuh tempo, dengan "lewat … hari".

### D3. Kas dan unduhan 💻 [done]

1. Kas, catat uang masuk.
2. ❌ Simpan kosong, nominal `0`, tanggal besok, tanggal `31-10-2026` (sebelum tanggal mulai). → Ditolak.
3. ✅ Hari ini, Kas Tunai, Infak, `200000`, `Infak Jumat`. → Muncul di daftar, saldo bertambah.
4. ✅ Unduh daftar Pembayaran. → Ada "Unduh data lengkap".

### D4. Keringanan per murid dan tunggakan 💻 [done]

1. Masuk `bendahara`, buka `Naura Anindita Setiawan`, tab Keuangan, bagian Keringanan, Ajukan Keringanan.
2. ❌ Isi Berlaku Untuk `SPP`, Kategori `Yatim`, Mulai Berlaku `Desember 2026`, Alasan `Ayah meninggal dunia`, lalu Persen `0`; lalu Persen `100`; lalu Persen `50` dengan Alasan dikosongkan. → Ditolak.
3. ✅ SPP 50%, Yatim, `Ayah meninggal dunia`, mulai Desember 2026. → Menunggu persetujuan, tagihan belum berubah, tombol Setujui tidak ada.
4. ❌ Ajukan lagi keringanan SPP untuk Naura. → Ditolak.
5. Buka `Fitri Handayani Kusuma` (7 tagihan, Rp1.010.000), Ringankan Tunggakan.
6. ❌ Sisa `0`, lalu sisa `2000000`. → Ditolak.
7. ❌ Sisa `800000`, lalu ubah satu angka pembagian menjadi Rp1.000 lebih besar dari usulan. → Ditolak.
8. ✅ Sisa `800000`, pembagian usulan dibiarkan (total pengurangan Rp210.000). → Tagihan terbaru dikurangi dulu, kas tidak berubah.
9. ❌ Masuk `guru`, buka murid. → Tab Keuangan tidak ada.

### D5. Jenis tagihan 💻 [done]

1. ❌ Tambah Jenis Tagihan: Nama `SPP`, Sifat `Bulanan`, Nominal Bawaan `160000`; lalu Nama `Uji Minus`, Sifat `Sekali`, Nominal Bawaan `-5000`. → Ditolak.
2. ✅ Tambah Jenis Tagihan: Nama `Seragam Olahraga`, Sifat `Sekali`, Nominal Bawaan `120000`. Ubah Nominal Bawaan menjadi `130000`. → Tagihan lama tidak berubah.
3. ✅ Nonaktifkan. → Tidak muncul saat membuat tagihan. Aktifkan Kembali, lalu Hapus.
4. ❌ Hapus `SPP`. → Ditolak atau tombolnya tidak ada.

### D6. Membuat tagihan 💻 [done]

1. ❌ Buat Tagihan Massal: Jenis Tagihan `Biaya Kegiatan`, Ditagihkan Kepada `Per kelas`, Kelas `A2`. Coba: Nama kosong (Nominal `75000`, Jatuh Tempo `31/12/2026`); lalu Nama `Manasik Haji` dengan Nominal `0`; lalu Nominal `75000` dengan Jatuh Tempo kosong. → Ditolak.
2. ✅ Buat Tagihan Massal: Jenis Tagihan `Biaya Kegiatan`, Nama Tagihan Massal `Manasik Haji`, Nominal per Murid `75000`, Jatuh Tempo `31/12/2026`, Ditagihkan Kepada `Per kelas`, Kelas `A2`. → Jumlah tagihan sama dengan jumlah murid A2, wali dikabari.
3. ✅ Tekan **Buat SPP**, Bulan biarkan bulan ini (`Desember 2026`), tekan Buat SPP; ulangi sekali lagi. → Murid yang sudah punya SPP bulan itu tidak ditagih lagi.
4. ✅ Tambah Tagihan satuan untuk `Citra Lestari Contoh`: nama `Seragam Batik`, nominal `95000`, jatuh tempo `31-12-2026`.
5. ❌ Keringanan pada tagihan `Manasik Haji` (Rp75.000) salah satu murid A2: nominal baru `100000`; lalu `50000` tanpa alasan. → Ditolak. ✅ `50000` dengan alasan `Keringanan khusus` → berubah.

### D7. Catat pembayaran tunai dan kuitansi 💻 [done]

1. Catat Pembayaran: Murid `Najwa Salma Lesmana`, Metode `Tunai`, Tanggal Bayar hari ini (bawaan), Keterangan kosong. Centang tagihan dan isi Jumlah sesuai tiap langkah di bawah.
2. ❌ Pilih SPP Agustus 2026 (Rp160.000), jumlah `200000`. → Ditolak.
3. ❌ Bayar SPP sebagian (`50000`). → Ditolak: "SPP … tidak boleh dicicil, jadi jumlah bayarnya harus Rp160.000." (nominal sesuai sisa tagihan).
4. ❌ Tanggal besok. → Ditolak.
5. ❌ Untuk `Aisyah Putri Contoh`, pilih tagihan yang buktinya masih menunggu (Outbound). → Tidak dapat dicatat.
6. ✅ Bayar penuh SPP Agustus 2026 Najwa (`160000`, Tunai). → Lunas, Kuitansi `KW-2026-…` dapat diunduh.
7. ✅ Satu pembayaran `480000` untuk SPP September, Oktober, dan November 2026 Najwa. → Dibagi dari yang paling lama (September dulu), ketiganya Lunas.

### D8. Batalkan pembayaran dan pengembalian 💻 [done]

1. ❌ Batalkan pembayaran D7 tanpa alasan. → Ditolak. Judul jendelanya "Batalkan Pembayaran KW-2026-…?"; untuk pembayaran lama (tanpa kuitansi, D16) judulnya cukup "Batalkan Pembayaran?".
2. ✅ Dengan alasan. → Dibatalkan, baris pembalik di kas, tagihan terbuka lagi, data asli tetap ada.
3. ❌ Batalkan lagi. → Tidak tersedia.
4. Pembayaran, Pengembalian, Catat Pengembalian: Tagihan `SPP November 2026` milik `Zahra Aulia Ramadhan` (disahkan di D1; cari namanya), Tanggal hari ini, Akun Kas `Kas Tunai`, Penerima `Wali Zahra`. Jumlah dan Alasan diisi di langkah berikutnya.
5. ❌ Jumlah `200000` (melebihi yang dibayar, Rp160.000), lalu tanpa alasan. → Ditolak.
6. ✅ Jumlah `160000`, Alasan `Salah transfer`. → Tercatat uang keluar "Pengembalian Uang", tagihan terbuka lagi.
7. ✅ Batalkan pengembalian itu (❌ tanpa alasan dulu). → Tagihan Lunas lagi.

### D9. Akun kas dan kategori 💻 [done]

1. ❌ Akun Kas, Tambah: Nama `Rekening Uji`, Jenis `Bank`, Nama Bank `Bank BCA`, Nomor Rekening kosong, Atas Nama `RA Al Kautsar`, Saldo Awal `0`, Tanggal Saldo Awal `01/11/2026`, simpan; lalu isi Nomor Rekening `9876543210` dengan Saldo Awal `-1000`. → Ditolak.
2. ✅ Tambah: Nama `Kas Kecil`, Jenis `Tunai`, Saldo Awal `0`, Tanggal Saldo Awal `01/11/2026`.
3. ❌ Nonaktifkan `Kas Tunai` (bersaldo dan bawaan). → Ditolak.
4. ✅ Nonaktifkan `Kas Kecil`, aktifkan lagi.
5. ❌ Kategori, Tambah: Nama `Infak`, Arah `Masuk`; lalu hapus kategori `SPP`. → Ditolak.
6. ✅ Tambah kategori: Nama `Fotokopi`, Arah `Keluar`; ubah namanya menjadi `Fotokopi dan Cetak`, lalu hapus.

### D10. Uang keluar, pindah dana, pembatalan 💻 [done]

1. ❌ Uang keluar `999999999` dari Kas Tunai. → Ditolak.
2. ✅ Catat Uang Keluar: Tanggal hari ini, Akun Kas `Kas Tunai`, Kategori `ATK`, Nominal `50000`, Keterangan `Beli kertas`, Foto Nota `foto.jpg`. → Tersimpan, Nota dapat dibuka.
3. ❌ Pindah Dana dari Kas Tunai ke Kas Tunai `10000`; lalu dari Kas Tunai ke `Kas Kecil` `999999999`. → Ditolak.
4. ✅ Pindah `100000` ke `Kas Kecil`. → Dua saldo bergerak, total tetap.
5. ✅ Batalkan dengan alasan. → Saldo kembali.

### D11. Menerima setoran tabungan 💻 [done]

Sudah ada setoran berstatus Dicatat dari kelas A1, A2, B1, dan B2.

1. Tabungan, Setoran, Terima Setoran pada setoran B1.
2. ❌ Ubah nominal anak pertama menjadi `5000`, keterangan dikosongkan. → Ditolak.
3. ✅ Nominal anak pertama `5000`, keterangan `Koreksi hitung`, pilih Kas Tunai. → Diterima, saldo anak bertambah sebesar yang diterima.
4. ✅ Batalkan setoran A2 yang Dicatat, dengan alasan. → Saldo tidak berubah.

### D12. Saldo tabungan 💻 [done]

Pakai `Zidan Alfarizi Ramadhan` (saldo Rp257.000).

1. ❌ Setoran Langsung: Murid `Zidan Alfarizi Ramadhan`, Tanggal hari ini, Akun Kas bawaan, Nominal `0`, Keterangan kosong. → Ditolak.
2. ✅ Setoran Langsung: Nominal `10000`, Keterangan `Setoran tunai`, isian lain sama. → Saldo naik.
3. ❌ Pada Zidan, Tarik Tunai: Tanggal hari ini, Akun Kas bawaan, Nominal `1000000`, Penerima pilih nama pertama di daftar. → Ditolak.
4. ❌ Tarik Tunai: Nominal `20000`, Penerima nama pertama, Keterangan dikosongkan (di luar bulan pembagian). → Ditolak, ada peringatan.
5. ✅ Tarik Tunai: Nominal `20000`, Penerima nama pertama, Keterangan `Keperluan keluarga`. → Saldo turun. Batalkan Penarikan (alasan `Salah catat`) → kembali.
6. ✅ Bayar Tagihan pada `Fitri Handayani Kusuma` (saldo Rp6.000): Tanggal hari ini, Akun Kas bawaan, centang satu SPP. → SPP itu berstatus Sebagian dengan terbayar Rp6.000, saldo tabungan Rp0. Membayar sisanya di Catat Pembayaran dengan jumlah kurang dari sisa tetap ditolak (SPP tidak boleh dicicil).
7. ✅ Bayar Tagihan pada Zidan: Tanggal hari ini, Akun Kas bawaan, centang "Buku Kegiatan Kelompok B". → Lunas, saldo turun, ada kuitansi.
8. ✅ Mutasi. → Saldo berjalan benar baris demi baris.

### D13. Impor tunggakan dan saldo awal 💻 [done]

Berkas dibuat oleh Claude dengan `php artisan telaga:siapkan-uji N9` (lihat N9), setelah C21. Folder: `D:\Laravel\Telaga\pengujian\berkas-impor\`.

1. ❌ Masuk `bendahara`, Impor Tunggakan: unggah `dokumen.pdf`; lalu `impor-tunggakan-salah.xlsx`. → Ditolak per baris: nominal `abc` tidak sah, dan SPP Desember 2026 ditolak karena bukan sebelum tanggal mulai pembukuan.
2. ✅ Unggah `impor-tunggakan-berhasil.xlsx` (SPP 10/2026 sisa Rp160.000 untuk `Impor Satu`), Simpan. → Masuk tanpa email ke wali.
3. ✅ Impor Saldo Awal Tabungan: `impor-saldo-awal-berhasil.xlsx` (`25000` untuk `Impor Satu`). → Saldonya Rp25.000, saldo akun kas tidak berubah.
4. ❌ Unggah `impor-saldo-awal-berhasil.xlsx` sekali lagi. → Ditolak, sudah punya saldo awal.
5. ✅ Saldo Tabungan, Batalkan Saldo Awal (❌ tanpa alasan dulu). → Saldo kembali nol.

### D14. Laporan keuangan 💻 [done]

1. ✅ Rekap Tunggakan: saring, Rincian, unduh Excel dan PDF. → Hitung manual `wali03` dan `wali08`, angkanya sama.
2. ✅ Laporan Kas bulan ini per akun dan semua akun. → Saldo awal + masuk − keluar ± titipan = saldo akhir, dan sama dengan saldo di Akun Kas.
3. ✅ Laporan Tabungan. → Total sama dengan jumlah Saldo Tabungan.
4. ✅ Rekap Keringanan. → Memuat keringanan dari D4 dan E3.

### D15. Tanggal catatan dan laporan per periode 💻

Kerjakan sesudah D1 sampai D14. Tutup buku sudah ditiadakan (Task 14.8).

1. ✅ Sebagai `bendahara`, buka menu Kas. → Tidak ada tab Tutup Buku, dan Beranda tidak punya butir tutup buku.
2. ✅ Catat uang masuk `10000` (Kas Tunai, Infak) bertanggal `15-11-2026`. → Tersimpan bertanggal 15/11/2026 dan tampil paling atas di Catatan Kas (urut waktu dicatat).
3. ✅ Batalkan catatan itu. → Koreksinya bertanggal 15/11/2026, dan Laporan Kas November 2026 tidak lagi memuat Rp10.000 itu.
4. ❌ Catat uang masuk bertanggal besok. → Ditolak.
5. ✅ Laporan Kas: Periode Tahun, pilihan `2026`. → Angkanya sama dengan jumlah laporan bulanan tahun itu; unduh Excel berkolom per bulan dan Total.
6. ✅ Laporan Tabungan: Periode Semester, pilih Semester Ganjil 2026/2027. → Rekap Juli sampai Desember 2026.

### D14a. Ringkasan dan Mutasi Akun 💻

Kerjakan sesudah D14. Memakai akun `bendahara`, lalu `kepala`, dan terakhir `operator`.

1. ✅ Masuk `bendahara`, buka Keuangan → Kas. → Tab pertama Ringkasan, lalu Catatan Kas, Mutasi Akun, Akun Kas, dan Kategori.
2. ✅ Ringkasan, periode Bulan ini. → Lima kartu menyatu: Uang Milik Sekolah, Tabungan Murid, Uang Masuk (hijau, +), Uang Keluar (merah, −), dan Arus Kas Bersih. Uang Milik Sekolah sama dengan baris terakhir Laporan Kas Semua akun, dan Uang Masuk serta Uang Keluar sama dengan Total di Laporan Kas bulan yang sama.
3. ✅ Ganti Periode ke Semester, lalu Tahun. → Angka mengikuti pilihan, dan saldo dibaca pada akhir periode, bukan hari ini.
4. ✅ Kartu Saldo per Akun Kas: klik `Kas Tunai`. → Mutasi Akun terbuka dengan akun itu terpilih.
5. ✅ Perlu Ditindaklanjuti. → Ada butir bukti transfer menunggu verifikasi, tunggakan lewat jatuh tempo, setoran tabungan belum diterima, dan SPP belum ditagih (atau "Lengkap"); tiap butir membuka halaman yang sesuai.
6. ✅ Catatan Kas: pilih filter Akun `Kas Tunai` dan Bulan ini. → Strip empat kartu (Saldo Akhir, Uang Masuk, Uang Keluar, Selisih) ikut berubah, dan Saldo Akhir sama dengan saldo `Kas Tunai` di Akun Kas.
7. ✅ Mutasi Akun, akun `Kas Tunai`, Dari awal bulan ini, Sampai hari ini. → Baris Saldo awal di atas tabel, saldo berjalan di tiap baris menurut tanggal naik, baris Saldo akhir di bawah, dan Saldo Akhir pada kartu sama dengan saldo akun di Akun Kas.
8. ✅ Pindah Dana `Kas Tunai` → `Kas Kecil` Rp`50000`, lalu buka Mutasi Akun kedua akun. → Di `Kas Tunai` tampil biru di kolom Keluar, di `Kas Kecil` tampil biru di kolom Masuk, dan kartu Pindah Dana Bersih berubah (−Rp50.000 dan +Rp50.000) tanpa mengubah Uang Masuk atau Uang Keluar.
9. ✅ Batalkan catatan manual di Catatan Kas, lalu lihat Mutasi Akun. → Baris koreksi tampil sendiri (tanda −, kuning, keterangan "Koreksi"), baris asal dicoret, dan saldo akhir tetap benar.
10. ✅ Mutasi Akun: tombol unduh (ikon) → Unduh Excel dan Unduh PDF. → Berkas memuat semua baris periode (bukan hanya satu halaman tabel), ada baris total, dan saldo akhirnya sama dengan di layar. Unduhan tercatat di Log Aktivitas sebagai Ekspor.
11. ❌ Masuk `kepala`: Ringkasan dan Mutasi Akun terbuka, tetapi butir bukti transfer dan setoran tabungan tidak tampil. Masuk `operator` dan `guru`: kedua alamat `/staf/kas/ringkasan` dan `/staf/kas/mutasi-akun` → 403.
12. ✅ Mode gelap pada empat halaman (Ringkasan, Catatan Kas, Mutasi Akun, Laporan Kas). → Tulisan kartu dan nominal tetap terbaca jelas.

### D16. Pembayaran lama 💻 [done]

Memakai pendaftaran formulir kertas `Hafshah Nabila` dari C26.

1. ❌ Catat Pembayaran Lama dengan tanggal `01-12-2026` (sesudah tanggal mulai pembukuan). → Ditolak: "Tanggal bayar harus sebelum tanggal mulai pembukuan, … Pembayaran sejak tanggal itu dicatat lewat Catat Pembayaran." Tanggal besok → "Tanggal bayar tidak boleh setelah hari ini."
2. ✅ Biaya pendaftaran, tanggal `15-10-2026`. → Sah tanpa nomor kuitansi, kas tidak berubah, wali tidak dikirimi email.

### D17. Pilihan bank di akun kas dan pembayaran 💻 📱 [done]

Nama bank dipilih dari daftar yang dapat dicari, bukan diketik bebas. Ada tiga tempat: Nama Bank di akun kas, Bank Asal saat Bendahara mencatat transfer, dan Bank Asal saat wali mengunggah bukti (G2).

1. Masuk `bendahara`, Kas, Akun Kas, tambah akun. Jenis **Bank**. → Muncul Nama Bank, Nomor Rekening, dan Atas Nama. Pilih jenis **Tunai**: ketiganya hilang.
2. Jenis **Bank** lagi. Buka **Nama Bank**, ketik `bca`. → Daftar menyempit ke nama yang memuat "bca" (Bank BCA, Bank BCA Syariah, blu by BCA Digital), dikelompokkan Bank, Bank digital, dan Bank syariah. Tanpa mengetik, semua kelompok tampil.
3. Hapus ketikan, lalu ketik `gopay`. → Tidak ada yang cocok: dompet digital hanya untuk Bank Asal pembayaran. Tertulis "Tidak ada yang cocok. Hapus ketikan, lalu pilih Lainnya (ketik sendiri)." Hapus ketikannya, ketik `lain`: **Lainnya (ketik sendiri)** muncul.
4. ❌ Pilih **Lainnya**, biarkan **Nama Bank (Ketik Sendiri)** kosong, isi nomor rekening dan atas nama, simpan. → Ditolak: isian wajib.
5. ✅ Nama `Rekening BCA Uji`, pilih **Bank BCA**, Nomor Rekening `1234567890`, Atas Nama `RA Al Kautsar`, Tampil ke Wali menyala, Saldo Awal `0`, Tanggal Saldo Awal `01-11-2026`. → Tersimpan; daftar akun memuat "Bank BCA" dan nomor rekening.
6. ✅ Ubah akun itu, pilih **Lainnya**, ketik `Bank Lokal Karawang`. → Tersimpan. Buka Ubah lagi: pilihan otomatis tertulis Lainnya dengan teks itu. Kembalikan ke **Bank BCA**.
7. Pembayaran, Catat Pembayaran: **Murid atau Pendaftar** `Gibran Wijaya Hartono`, **Tagihan** Buku Kegiatan Kelompok B (Rp85.000), **Metode** Transfer, **Rekening Tujuan** `Rekening BCA Uji · Bank BCA 1234567890 a.n. RA Al Kautsar`, tanggal hari ini. → Isian **Bank Asal** muncul (hanya untuk Transfer; pilih Tunai dan ia hilang).
8. ✅ Bank Asal: ketik `gopay`, pilih **GoPay**, simpan. → Lunas; rincian pembayaran memuat Bank Asal `GoPay`, dan kuitansi menyebut "dari GoPay".
9. Masuk `wali19`, Tagihan, Unggah Bukti, centang **Rekreasi Akhir Semester** (Rp125.000). Jumlah Transfer `125000`, Tanggal Transfer hari ini, Rekening Tujuan `Bank BCA 1234567890 a.n. RA Al Kautsar`, Foto Bukti Transfer `foto.jpg`.
10. ❌ Pada **Bank Asal** ketik `xyz`. → "Tidak ada yang cocok. Pilih Lainnya untuk mengetik sendiri." Pilih **Lainnya (ketik sendiri)**, ketik `Bank Lokal Karawang`, lalu hapus semua hurufnya dan kirim. → Ditolak: "Wajib diisi."
11. ✅ Ketuk **Pilih dari daftar** (atau hapus isinya), ketik `mandiri`. → Muncul Bank Mandiri dan Bank Mandiri Taspen. Tekan panah bawah lalu Enter di papan ketik (atau ketuk **Bank Mandiri** di ponsel). → Terisi `Bank Mandiri`. Kirim → menunggu verifikasi. Di 360 px daftar pilihan muat di layar dan dapat digulir.
12. ✅ `bendahara` mengesahkan bukti itu. → Rincian memuat Bank Asal `Bank Mandiri`.

---

## E. Kepala RA

Kata sandi semua akun di bagian ini `password`.

### E1. Menyetujui rapor 💻

Persiapan sekaligus uji penolakan. Kerjakan berurutan.

1. Masuk `guru`, Pengisian Rapor A1, ajukan rapor `Bima Saputra Contoh` dan `Citra Lestari Contoh`.
2. ❌ Masuk `kepala`, Persetujuan Rapor, Setujui rapor Bima selagi Jadwal Rapor kosong (atau penanda tangan belum diisi). → Ditolak dengan alasannya.
3. Masuk `operator`, Jadwal Rapor: Tahun Ajaran `2026/2027`, Semester `Ganjil`.
4. ❌ Batas Tanggal Kehadiran `01-01-2027`. → Ditolak.
5. ❌ Tanggal Pembagian Rapor `01-07-2026` (sebelum semester mulai), lalu `01-03-2027` (lebih dari 60 hari sesudah semester selesai 19 Desember 2026). → Ditolak: "Tanggal pembagian rapor harus antara 08/07/2026 dan 17/02/2027…". Bantuan di bawah isiannya menyebut batas 60 hari.
6. ✅ Batas Tanggal Kehadiran `11-12-2026` (absensi data uji terisi sampai tanggal itu; bila data uji disiapkan ulang di hari lain, pakai tanggal absensi terakhir yang tampil di Absensi Kelas), Tanggal Pembagian Rapor **hari ini**. Pastikan penanda tangan sudah diisi (B6 langkah 4).
7. Masuk `kepala`, Persetujuan Rapor, kelas A1.
8. ❌ Kembalikan rapor Citra tanpa catatan. → Ditolak.
9. ✅ Kembalikan Citra, catatan `Refleksi guru perlu diperpanjang`. → `guru` dapat notifikasi.
10. ✅ Setujui Bima. → Terbit, wali dapat melihat (G4).
11. ❌ Masuk `guru`, ubah rapor Bima. → Tidak dapat diubah.
12. ❌ Masuk `guru`, ketik `/staf/persetujuan-rapor`. → Ditolak.

### E2. Melihat laporan dan tunggakan

1. ✅ `kepala`, Laporan Keuangan, pilih periode November 2026, unduh. → Tampil.
2. ❌ Buka Kas, Pembayaran, Tagihan. → Hanya melihat, tidak ada tombol mencatat.

### E3. Menyetujui keringanan 💻

1. Masuk `kepala`, buka butir keringanan di Beranda (pengajuan Naura dari D4 dan `Eka Ramadhan Contoh` 25%).
2. ❌ Tolak pengajuan Eka tanpa catatan. → Ditolak.
3. ✅ Tolak Eka, catatan `Berkas pendukung belum ada`.
4. ✅ Setujui Naura. → Jendela menampilkan tagihan yang diubah dan dilewati; sesudah disetujui nominalnya turun.
5. ✅ Masuk `wali08`, Tagihan. → "Keringanan 50% · dari Rp…", tanpa kategori dan alasan.
6. ✅ `bendahara` Ajukan Pencabutan pada Naura (❌ tanpa alasan dulu → ditolak; ✅ alasan `Ayah sudah bekerja kembali`), lalu `kepala` Tolak Pencabutan (❌ tanpa catatan dulu; ✅ catatan `Belum waktunya dicabut`).

### E4. Beranda dan grafik 💻 📱

1. ✅ Di Beranda `kepala`, `bendahara`, `operator`, `admin`: klik setiap butir. → Menuju halaman yang benar, angkanya sama.
2. ✅ Di setiap grafik ubah saringan, sorot titiknya, buka Lihat Angka, coba mode gelap dan 360 px. → Terbaca.

### E5. Persetujuan rapor hafalan 💻

Kerjakan sesudah F7.

1. ❌ Kembalikan tanpa catatan. → Ditolak.
2. ✅ Setujui. → Terbit, dan wali melihatnya.

### E6. Buka revisi rapor 💻

1. ❌ Pada rapor Bima yang Terbit, Buka Revisi tanpa alasan. → Ditolak.
2. ✅ Dengan alasan `Salah nilai refleksi`. → Draf versi baru; ✅ masuk `wali`: masih melihat versi lama.
3. `guru` mengubah refleksi (tambahkan kalimat `Sudah diperbaiki.`), mengajukan, lalu `kepala` menyetujui. → Wali melihat versi baru.

---

## F. Guru

Kata sandi semua akun di bagian ini `password`.

### F1. Absen masuk dan pulang 📱

Kerjakan pada hari kerja. Di hari Sabtu atau Minggu, Absen Saya menolak (itu benar).

Absen dari ponsel pribadi **mati secara bawaan** sejak ada absensi kartu (F10), jadi nyalakan dulu untuk skenario ini dan matikan lagi di akhir.

1. Masuk `guru` dari ponsel, Absen Saya.
2. ❌ Selagi pengaturan masih mati. → Tidak ada tombol Masuk dan Pulang. Tertulis "Absen memakai kartu di HP absensi sekolah. Tempelkan kartu Anda di HP itu saat datang dan saat pulang." Rekap bulanan dan tombol Pengajuan Ketidakhadiran tetap ada.
3. Sebagai `admin`, buka Pengaturan, tab **Absensi Kartu Pegawai**, nyalakan **Absen dari Ponsel Pribadi**, simpan. Muat ulang Absen Saya di ponsel. → Tombol Masuk dan Pulang muncul.
4. ❌ Tekan Masuk lalu **tolak** izin lokasi. → Tidak diproses, ada penjelasan.
5. ❌ Izinkan lokasi, tekan Masuk selagi Anda jauh dari sekolah. → Ditolak, di luar area.
6. Sebagai `admin`, tambah titik `Lokasi Uji` di posisi Anda, radius 100 m.
7. ❌ Tekan Pulang sebelum Masuk. → Tidak tersedia.
8. ✅ Tekan Masuk. → Tercatat dengan jam server.
9. ❌ Masuk lagi. → Tidak tersedia.
10. ✅ Tekan Pulang. Hapus `Lokasi Uji` sesudahnya. Di Kehadiran Harian (`operator`), baris `guru` bertuliskan "dari ponsel".

**Pengingat lupa pulang:**

Tanpa menunggu jam pulang sungguhan, pengingat ini diuji di N2 dan N3 (data disiapkan dengan satu perintah).

Setelah F1 selesai, sebagai `admin` matikan lagi **Absen dari Ponsel Pribadi** di Pengaturan, tab Absensi Kartu Pegawai (F10 mengandalkan pengaturan itu mati).

### F2. Mengisi absensi kelas 📱

1. Masuk `guru`, Absensi Kelas.
2. ❌ Pilih tanggal besok, hari Minggu, lalu ketik alamat kelas A2 atau B1. → Ditolak.
3. ✅ Pilih hari sekolah terakhir, tandai Aisyah Sakit, Bima Izin, Citra Alpa, simpan. → Muncul lagi saat dibuka ulang.

Memakai hari yang sama dengan rapor yang sudah diajukan tidak mengubah angka rapor yang sudah Terbit.

### F3. Mengisi rapor

1. Masuk `guru`, Pengisian Rapor A1, `Aisyah Putri Contoh` (masih kosong).
2. ❌ Ajukan ke Kepala RA selagi kosong. → Ditolak dengan daftar yang belum terisi.
3. Pada Bagian A pilih **BSH** untuk tiga butir pertama, isi Refleksi Guru `Aisyah aktif mengikuti kegiatan.`, tekan Pratinjau. → Tersimpan lalu PDF terbuka.
4. ❌ Lengkapi: pilih **BSH** untuk semua butir di semua bagian; Capaian Kokurikuler `Anak antusias membuat kolase daun.`; tiap aspek Panca Cinta pilih predikat pertama dan deskripsi `Anak menunjukkan sikap baik.`; tiap dimensi 8 Dimensi, Capaian Pembelajaran `Anak berani bercerita.`; Simpan Draf. Pengukuran Aisyah belum dicatat, lalu Ajukan. → Ditolak.
5. ✅ Pengukuran, Kelas `A1`, Bulan bulan ini, Catat pada Aisyah: Tanggal Ukur hari ini, Tinggi Badan `105`, Berat Badan `17`, Lingkar Kepala `49.5`, tiga Keterangan dibiarkan "Ikuti hitungan sistem", Simpan. Kembali ke Pengisian Rapor, lalu Ajukan. → Menunggu persetujuan.
6. ❌ Coba ubah isiannya. → Terkunci.

### F4. Mengajukan ketidakhadiran sendiri

1. Masuk `guru`, Pengajuan Ketidakhadiran.
2. ❌ Pengajuan Ketidakhadiran, Ajukan, dengan Jenis `Izin` dan Keterangan `Keperluan keluarga`: Tanggal Mulai `10/12/2026`, Selesai `09/12/2026`; lalu Mulai `01/12/2026` (lebih dari 7 hari lalu). → Ditolak.
3. ❌ Jenis `Sakit`, Tanggal Mulai `15/12/2026`, Selesai `18/12/2026` (4 hari kerja), Keterangan `Demam`, tanpa lampiran surat dokter. → Ditolak.
4. ✅ Jenis `Sakit`, Tanggal Mulai dan Selesai `14/12/2026`, Keterangan `Demam`, tanpa lampiran. → Menunggu Kepala RA.
5. ❌ Ajukan lagi tanggal yang sama. → Ditolak, bertumpuk.
6. ✅ Ajukan Izin `17-12-2026`, alasan `Keperluan keluarga`, lalu Batalkan.
7. Masuk `kepala`: ❌ Tolak tanpa alasan → ditolak. ✅ Terima pengajuan langkah 4.

### F5. Mendaftarkan anak sendiri ke RA 💻

1. Masuk `gurub1`, menu avatar, Daftarkan Anak ke RA.
2. ❌ Kirim dengan isian wajib kosong. → Ditolak di isiannya.
3. ❌ Tanggal lahir `01-01-2021`. → Ditolak, di luar batas usia.
4. ✅ Nama Lengkap `Rafi Hidayatullah`, Nama Panggilan `Rafi`, Jenis Kelamin `Laki-laki`, Tanggal Lahir `20-05-2022`, NIK `3215010101220002`; isian lain dan tiga dokumen sesuai **Isian baku formulir anak**; kirim.
5. ✅ `bendahara` mencatat biaya pendaftaran tunai, `operator` menerima ketiga dokumen.
6. ✅ Masuk `gurub1`. → Menu avatar berisi Portal Wali, anaknya tampil, panel staf tetap bisa dibuka.

### F6. Mencatat setoran kelas 📱

1. Masuk `guru`, Catat Setoran Kelas.
2. ❌ Simpan tanpa mengisi nominal; lalu isi `abc` pada nominal anak pertama. → Ditolak.
3. ✅ Isi tiga anak pertama: `5000`, `10000`, `7500`, simpan. → Status Dicatat, saldo belum bertambah.
4. ✅ Ubah nominal anak pertama menjadi `12000` sebelum diterima.
5. ❌ Masuk `guru2`, buka alamat yang sama. → Ditolak, hanya wali kelas.

### F7. Rapor hafalan 💻

1. ❌ Masuk `guru`, buka Rapor Hafalan kelas A1. → Tidak dapat mengisi (hanya Guru Qiraati).
2. Masuk `guru2`, Rapor Hafalan, `Bima Saputra Contoh`.
3. ❌ Ajukan sebelum semua butir, baris Qiraati, dan catatan terisi. → Ditolak.
4. ✅ Pilih predikat pertama untuk semua butir, Qiraati `Jilid 2. Hal 8.`, Catatan Guru `Hafalan Bima berkembang baik.`, Pratinjau, Ajukan.

### F8. Pendukung rapor 💻

1. ❌ Pengukuran, Kelas `A1`, Bulan bulan ini, Catat pada `Citra Lestari Contoh`: Tanggal Ukur hari ini, Tinggi Badan `900`, Berat Badan `17`, Lingkar Kepala `49.5`; lalu Tinggi `105` dengan Berat `0`. → Ditolak.
2. ✅ Pada Citra: Tinggi Badan `105`, Berat Badan `17`, Lingkar Kepala `49.5`, Tanggal Ukur hari ini, Simpan; lihat Riwayat. → Keterangan (misalnya Normal) terhitung.
3. ✅ Pemeriksaan Kesehatan, Kelas `A1`, Semester `Ganjil`, Isi pada Citra: Mata `Baik`, Telinga / Pendengaran `Baik`, Mulut `Baik`, Gigi / Geligi `Kurang`, Hidung / Penciuman `Baik`, Kulit `Baik`, Anggota Badan `Baik`, Golongan Darah `O`, Catatan Khusus `Kontrol ke dokter gigi`. → Tersimpan.
4. ❌ Kokurikuler Kelas, Kelas `A1`, Semester `Ganjil`: simpan uraian kosong. → Ditolak. ✅ Uraian `Anak-anak membuat kolase daun`, simpan.
5. ❌ Foto Kegiatan, Kelas `A1`, Semester `Ganjil`: unggah `palsu.jpg`, `besar.jpg`, Keterangan `Kolase daun`. → Ditolak. ✅ Unggah `foto.jpg`, lalu pakai di satu dimensi rapor Aisyah atau Citra (isian Foto pada 8 Dimensi).
6. ❌ Hapus foto yang dipakai rapor Terbit. → Ditolak.

### F9. Pengumuman kelas 📱

1. ✅ Masuk `guru`, Pengumuman, buat untuk A1: judul `Pengumuman Kelas A1`, isi `Besok anak membawa bekal.` → Terbit dan tampil di `wali`.
2. ❌ Pilih sasaran semua wali atau kelas lain. → Tidak tersedia.

### F10. Absen dengan kartu NFC di HP absensi 📱

Satu-satunya skenario yang butuh perangkat asli. Siapkan: HP Android dengan Chrome dan NFC (HP absensi), **dua kartu atau stiker NTAG213** (sebut **kartu A** dan **kartu B**), dan laptop. Syarat lain: B10 dan C36 sudah dikerjakan, hari ini hari kerja, `gurub1` (**Hendro Prabowo**) dan `gurub2` (**Lestari Ningsih**) belum absen hari ini, serta **Absen dari Ponsel Pribadi** mati (matikan sesudah F1). Web NFC hanya jalan di alamat HTTPS, jadi pakai tunnel: nyalakan akses jaringan lokal (`scripts\akses-lan.bat aktif`, lalu Stop dan Start Apache), jalankan `scripts\tunnel-cloudflare.bat`, dan catat alamat `https://….trycloudflare.com` yang muncul. Alamat itu berganti tiap tunnel dijalankan. Tutup tunnel setelah selesai.

**Akses layar**

1. Di laptop, buka `http://telaga.test/login` dan masuk `hp.absensi` (kata sandi `PerangkatAbsen#2026`). → Langsung ke **Layar absen kartu**: tanpa sidebar, hanya logo, jam, dan satu tombol **Mulai Membaca Kartu**.
2. Tekan tombol itu. → "Peramban belum mendukung NFC" (laptop memang tidak punya NFC). Tekan **Keluar**, lalu **Ya, keluar**.
3. ❌ Masuk `admin`, ketik `/staf/layar-absen-kartu`. → Ditolak (403). Hal yang sama untuk `gurub1`.
4. Di HP, buka alamat tunnel, masuk `hp.absensi`. Nyalakan NFC di pengaturan HP. Tekan **Mulai Membaca Kartu**, izinkan NFC bila Chrome bertanya. → "Tempelkan kartu Anda", jam server, "x dari y pegawai sudah Masuk", chip "Layar dijaga menyala", "Layar penuh: ketuk", dan "Suara menyala". Di 360 px semuanya muat tanpa gulir ke samping.
5. Ketuk **Layar penuh: ketuk**. → Layar penuh, tulisan berubah "Keluar layar penuh". Ketuk lagi untuk keluar.

**Mendaftarkan kartu lewat HP**

6. Di laptop, masuk `operator`, Pegawai, **Hendro Prabowo**, **Ganti atau Hapus Kartu**. → Jendela memilih `HP absensi pintu depan` (Gedung Contoh, "Layar siap"). Tekan **Mulai Menunggu Kartu**. → Jendela "Menunggu kartu ditempelkan" dengan hitung mundur 90 detik. HP berubah jingga "Mode pendaftaran kartu", "Tempelkan kartu Pak Hendro", dan mengucapkannya.
7. Tekan **Batalkan** di laptop. → HP kembali ke "Tempelkan kartu Anda" dalam beberapa detik. Mulai lagi seperti langkah 6.
8. ✅ Tempelkan **kartu A** di bagian belakang HP. → HP hijau "Kartu terdaftar", "Kartu …" dan empat karakter terakhir nomornya. Jendela laptop berubah "Kartu terdaftar: Kartu …XXXX sekarang milik Hendro Prabowo." (menimpa nomor karangan dari C36).
9. ❌ Tempelkan **kartu B** (belum terdaftar) di HP. → Merah "Absen ditolak", "Kartu tidak dikenal.", tanpa nama dan foto, nada rendah panjang.
10. ✅ Daftarkan **kartu B** untuk **Lestari Ningsih** dengan cara yang sama (langkah 6 dan 8).
11. ❌ Di laptop, Hendro Prabowo, Ganti atau Hapus Kartu, Mulai Menunggu Kartu, lalu tempelkan **kartu B**. → HP merah dengan tulisan "Pendaftaran gagal" (bukan "Absen ditolak"). Laptop: "Kartu ini sudah terdaftar atas nama Lestari Ningsih. Hapus kartu itu lebih dulu atau pakai kartu lain." Kartu Hendro tetap kartu A.

**Absen Masuk dan Pulang**

12. ✅ Tempelkan **kartu A**. → Hijau "Masuk berhasil": foto atau inisial, nama, jabatan "Guru Kelompok B", jam server besar, lencana "Tepat waktu" atau "Terlambat N menit". Terdengar bip dua nada naik lalu suara perempuan berbahasa Indonesia: "Selamat pagi (atau siang), Pak Hendro. Absen masuk berhasil." Bar di bawah menghitung mundur 5 detik, lalu layar kembali "Tempelkan kartu Anda" dan hitungan "x dari y" naik satu.
13. ❌ Jangan angkat kartu A dari HP. → Tidak muncul penolakan beruntun (kartu yang sama diabaikan selama profil tampil dan 3 detik sesudahnya).
14. ❌ Angkat, tunggu profil hilang, tempelkan kartu A lagi. → Merah "Sudah absen Masuk pukul …", dengan keterangan kapan Pulang boleh dicatat. Suara: "Maaf Pak Hendro, Anda sudah absen masuk."
15. ✅ Tempelkan **kartu B** selagi profil Hendro masih tampil. → Profil langsung diganti Lestari Ningsih, hijau "Masuk berhasil", suara "… Bu Lestari …".
16. ✅ Lihat ringkasan di layar siap. → "x dari y pegawai sudah Masuk" sudah naik dua dibanding langkah 4.
17. Sebagai `admin`, Pengaturan, tab Absensi Kartu Pegawai, **Jeda Tap Kartu** `1`, simpan. Tunggu dua menit sejak Masuk Hendro. ✅ Tempelkan **kartu A**. → Biru "Pulang berhasil", lencana "Lama bekerja …" (dan "Pulang cepat N menit" bila sebelum jam pulang resmi). Suara: "Terima kasih, Pak Hendro. Absen pulang berhasil. Hati-hati di jalan."
18. ❌ Tempelkan kartu A lagi. → Merah "Sudah absen Pulang pukul …".
19. Kembalikan **Jeda Tap Kartu** ke `30`.

**Hasil di sistem**

20. ✅ Masuk `operator`, Absensi Pegawai, Kehadiran Harian. → Hendro Prabowo punya jam masuk dan pulang bertuliskan "lewat kartu". Sebagai `admin`, Perangkat Absensi: kolom Layar "Terbuka" selagi HP menyala.
21. ✅ Masuk `gurub1` di laptop, Absen Saya. → Jam masuk dan pulang hari ini tampil, "masuk lewat kartu", tanpa tombol Masuk dan Pulang, dengan kalimat "Absen memakai kartu di HP absensi sekolah…". Rekap bulanan dan Pengajuan Ketidakhadiran tetap ada.
22. ✅ `admin`, Log Aktivitas. → Ada "absen masuk Hendro Prabowo … lewat kartu di HP absensi pintu depan". Tidak ada entri untuk kartu yang ditolak.

**Ketahanan layar**

23. ✅ Biarkan layar absen kartu terbuka di HP tanpa disentuh 10 menit. → Layar HP tidak mati. Berpindah ke aplikasi lain lalu kembali: chip tetap "Layar dijaga menyala" dan kartu masih terbaca.
24. ❌ Matikan data seluler dan Wi-Fi HP, tempelkan kartu A. → Merah "Kartu tidak dapat diproses. Coba lagi sebentar.", tidak ada absen tersimpan. Nyalakan jaringan lagi dan tempel ulang: berfungsi.
25. ✅ Tombol **Suara menyala** diketuk. → Berganti "Suara mati" dan hanya bip, tanpa kalimat. Ketuk lagi untuk menyalakan. Bila HP tidak punya suara Indonesia, hanya bip terdengar: catat merek HP-nya di `docs/notes.md`.
26. ✅ Sebagai `admin`, Perangkat Absensi, Ubah `HP absensi pintu depan`, matikan Aktif. Di HP tempelkan kartu. → Muncul jendela "Akses ditolak" (Galat 403) dan tidak ada absen tercatat. Nyalakan lagi.
27. Biarkan HP di tempatnya sepanjang hari kerja (colok pengisi daya, layar absen kartu terbuka). Di akhir hari, tempelkan sebuah kartu. → Masih berfungsi tanpa masuk ulang. Bila HP sempat keluar sendiri, ia masuk lagi tanpa kata sandi (masuk tahan lama 365 hari); catat bila tidak.
28. Tutup tunnel Cloudflare (Ctrl+C di jendelanya).

---

## G. Wali (portal)

Kata sandi semua akun di bagian ini `password`.

### G1. Beranda dan perpindahan anak 📱

1. ✅ Masuk `wali`, telusuri menu bawah, pindah anak lewat chip anak di pojok kanan atas. → Data ikut anak yang dipilih; angka pada menu Tagihan merah.
2. ✅ `wali01` (dua anak) dan `wali09` (satu anak, chip tetap ada dengan satu anak di daftarnya). → Tidak ada tulisan terpotong.
3. ✅ `wali02` (satu anak sudah Pindah). → Riwayat tetap terlihat.

### G2. Mengunggah bukti transfer 📱

1. Masuk `wali07`, Tagihan, Unggah Bukti, centang SPP Oktober dan November 2026 (Rp320.000).
2. ❌ Kirim tanpa foto. → Ditolak.
3. ❌ Foto `palsu.jpg`, lalu `besar.jpg`. → Ditolak.
4. ❌ Jumlah `0`; lalu `400000` (melebihi Rp320.000); lalu tanggal besok. → Ditolak.
5. ❌ Kosongkan **Bank Asal**, lalu kirim. → Ditolak: "Wajib diisi." di isian Bank Asal.
6. ✅ Bank Asal: ketik `bca`, pilih **Bank BCA** dari daftar. Foto `foto.jpg`, kirim. → Menunggu verifikasi, `bendahara` dapat notifikasi. (Cara memakai pilihan bank ada di D17.)
7. ❌ Unggah bukti lagi untuk SPP yang sama. → Tidak dapat dipilih.
8. ✅ `bendahara` mengesahkan. → Kedua SPP Lunas, SPP Desember tetap belum dibayar, kuitansi dapat diunduh wali. Rincian pembayaran memuat Bank Asal `Bank BCA`.

### G3. Mengajukan izin atau sakit anak

1. Masuk `wali`, Absensi, ajukan untuk Aisyah.
2. ❌ Pilih Anak `Aisyah Putri Contoh`, Jenis `Izin`, Keterangan `Keperluan keluarga`: Tanggal Mulai `10-12-2026`, selesai `09-12-2026`; lalu mulai `01-12-2026` (lebih dari 7 hari lalu); lalu lampiran `palsu.jpg`. → Ditolak.
3. ✅ Anak `Aisyah Putri Contoh`, Jenis `Sakit`, Tanggal Mulai dan Selesai `14-12-2026` (atau hari sekolah berikutnya), Keterangan `Demam`, tanpa lampiran. → Diajukan.
4. ❌ Ajukan lagi tanggal yang sama. → Ditolak, bertumpuk.
5. ✅ Ajukan Izin `15-12-2026`, alasan `Keperluan keluarga`, lalu batalkan.
6. Masuk `guru`: ❌ Tolak tanpa alasan → ditolak. ✅ Terima. → Wali melihat status dan mendapat notifikasi; absensi hari itu terpilih Sakit.

### G4. Mengunduh rapor

Kerjakan sesudah E1.

1. ❌ Sebelum E1 atau untuk Aisyah yang belum Terbit, buka Rapor. → Tidak tampil.
2. ✅ Masuk `wali`, pilih Bima, unduh. → PDF terbuka.
3. ❌ Salin alamat unduhannya, buka sebagai `wali09`. → Ditolak.

### G5. Wali tidak dapat masuk panel staf

1. ❌ Sebagai `wali`, ketik `/staf`. → 403.

### G6. Data tambahan anak 📱

1. Masuk `wali`, Beranda, Data Tambahan Anak untuk **Aisyah Putri Contoh**. → Tertulis "Belum lengkap" dan sembilan isian masih perlu diisi (yang membiayai sekolah, status tempat tinggal, transportasi ke sekolah, jarak ke sekolah, waktu tempuh, koordinat rumah, nama kepala keluarga, cita-cita, hobi).
2. ❌ Unggah KK `palsu.jpg`. → Ditolak.
3. ✅ Isi Yang Membiayai Sekolah `Orang Tua`, Transportasi ke Sekolah `Sepeda Motor`, Nama Kepala Keluarga `Budi Contoh`, simpan. → Boleh, banner pengingat masih ada, dan tulisan "Masih perlu diisi" tinggal enam isian.
4. ✅ Gunakan Lokasi Saya atau geser pin, Hitung Jarak. → Terisi, atau pesan jelas. Bila tidak terbaca, isi manual Lintang `-6.3629569` dan Bujur `107.3782270`, simpan.
5. ✅ Isi lima sisanya: Status Tempat Tinggal `Tinggal dengan Ayah Kandung`, Jarak ke Sekolah `Kurang dari 5 km`, Waktu Tempuh `10-19 menit`, Cita-cita `Dokter`, Hobi `Membaca`, simpan. → Tertulis "Data tambahan lengkap", banner hilang; `operator` melihat datanya di tab Data Tambahan.

### G7. Pengumuman dan notifikasi 📱

1. ✅ Buka pengumuman dari Beranda. → Tanda belum dibaca hilang.
2. ✅ Lonceng: buka satu, lalu Tandai Semua. → Menuju halaman yang benar, angka hilang.

### G8. Tabungan 📱

1. ✅ Beranda, kartu saldo, pindah anak. → Saldo dan mutasi per anak sama dengan yang dilihat `bendahara`.

### G9. Akun wali 📱

1. Masuk `wali05`, Akun.
2. ❌ Username `admin`. → Ditolak, sudah dipakai, panel tetap terbuka.
3. ❌ Kata sandi lama `salahsandi`; lalu lama `password` dengan baru `abc12`. → Ditolak.
4. ❌ Email baru `guru@contoh.test`. → Ditolak.
5. ✅ Email baru `yuni.baru@mail.test`. → Email lama tetap dipakai sampai tautan konfirmasi dibuka.
6. ✅ Ganti username menjadi `yuni.wali`, lalu kata sandi dari `password` menjadi `WaliYuni#2026` (sejak ini itu kata sandinya). ✅ Keluar dari Perangkat Lain.

### G10. Kerangka portal, pemilih anak, dan Keluar 📱💻

1. ✅ Masuk `wali` di ponsel (lebar di bawah 1024 px). → Bilah atas: logo, lalu di kanan mode gelap, lonceng, dan chip `AP Aisyah ▾`. Menu bawah enam butir. Beranda dibuka kartu sambutan pendek "Selamat pagi, Wali" (atau siang, sore, malam) dengan tanggal tanpa jam, dan kartu tagihan terlihat tanpa menggulir. Footer pendek (tahun dan nama sekolah) di atas menu bawah.
2. ✅ Ketuk chip anak. → Lembar dari bawah "Pilih Anak": Aisyah Putri Contoh bertanda "sedang dilihat", Bima Saputra Contoh di bawahnya. Lembar tertutup dengan ✕, Esc, atau mengetuk latar.
3. ✅ Buka Tagihan, ketuk chip, pilih **Bima Saputra Contoh**. → Tetap di Tagihan, isinya berganti ke Bima, chip menjadi `BS Bima`. Buka Absensi. → Masih Bima.
4. ✅ Buka PC (lebar 1024 px ke atas). → Sidebar kiri: Beranda, Tagihan (angka merah), Absensi, Rapor, Tabungan, Pengumuman, garis, PPDB, Akun, dan Keluar merah di paling bawah. Isi di dalam kartu putih membulat, bilah atas kartu berisi remah roti (misalnya "Tagihan › Unggah Bukti Transfer" di halaman unggah), chip `BS Bima · A1`, dan footer panjang. Kartu sambutan penuh dengan jam berdetak. Menu bawah tidak tampil.
5. ✅ PC: klik chip. → Menu kecil di bawah chip, "Anak Anda", dua anak. Klik di luar menutupnya.
6. ✅ PC: Keluar di sidebar. → Jendela di tengah "Keluar dari TELAGA?" dengan Batal dan Keluar. Batal menutupnya. Bilah atas tidak punya tombol Keluar.
7. ✅ Ponsel: Akun, gulir ke paling bawah, Keluar. → Lembar dari bawah dengan pertanyaan yang sama. Keluar. → Kembali ke halaman masuk.
8. ✅ Masuk `calonwali3` (calon wali tanpa anak terdaftar). → Menu bawah tiga butir (Beranda, PPDB, Akun), sidebar PC juga tiga butir, chip anak tidak tampil.
9. ✅ Masuk `guru` lalu buka alamat `/portal`. → Tautan Panel Staf ada di dasar sidebar PC dan di halaman Akun ponsel, di atas Keluar.

---

## H. Calon wali: mendaftar PPDB

Kata sandi semua akun di bagian ini `password`.

### H1. Mendaftar akun dan mengisi formulir 📱

1. Dari landing page tekan Daftar PPDB.
2. ❌ Kirim kosong; email `salah`. → Ditolak.
3. ❌ Email `calonwali6@mail.test`. → "Email ini sudah punya akun. Silakan masuk."
4. ✅ Nama `Dewi Anggraini`, email `dewi.baru@mail.test`. → "Silakan cek email Anda".
5. ✅ Aktifkan lewat tautan di log, kata sandi `DewiAnggr#2026` di kedua kolom. → Hanya menu Beranda, PPDB, Akun.
6. ❌ Di formulir, tanggal lahir `31-05-2021`, lalu `01-07-2023`. → Ditolak.
7. ❌ Kirim dengan isian wajib kosong. → Ditolak di isiannya.
8. ✅ Simpan Draf, keluar, masuk lagi, lanjutkan. → Isian tidak hilang.
9. ✅ Nama Lengkap `Alesha Putri Anggraini`, Nama Panggilan `Alesha`, Jenis Kelamin `Perempuan`, Tanggal Lahir `15-03-2022`, NIK `3215010101220004`; isian lain dan tiga dokumen sesuai **Isian baku formulir anak**; kirim. → Terkirim, mendapat nomor pendaftaran dan tagihan biaya pendaftaran.
10. ❌ Ubah formulir yang sudah Dikirim. → Hanya bisa dilihat.

### H2. Tampilan tiap status 📱

1. Masuk berturut-turut: `calonwali7` (draf), `calonwali1` (dikirim), `calonwali3` (perlu perbaikan), `calonwali26` (daftar tunggu, atau Ditolak "kuota penuh" bila periodenya sudah pernah ditutup di C28), `calonwali5` (diterima), `calonwali34` (ditolak), `calonwali35` (dibatalkan).
2. → Tiap akun tahu apa yang terjadi dan langkah berikutnya, tanpa tombol yang tidak berlaku.

### H3. Memperbaiki dan menghapus draf 📱

1. Masuk `calonwali23`.
2. ❌ Kirim ulang dengan dokumen yang ditolak belum diganti. → Ditolak.
3. ✅ Ganti dokumennya, kirim. → Kembali Dikirim.
4. ✅ Masuk `calonwali7`, hapus draf. → Terhapus sesudah konfirmasi.

---

## I. Landing page dan halaman publik

Kata sandi semua akun di bagian ini `password`.

### I1. Landing page 💻 📱

1. ✅ Tanpa masuk, buka alamat utama, gulir sampai bawah. → Rapi, gambar muncul, animasi halus, footer beberapa kolom.
2. ✅ Tekan semua tombol, menu, peta, dan WhatsApp. → Menuju tempat yang benar.
3. ✅ Mode gelap. → Terbaca.

### I2. Berita

1. ✅ Buka daftar berita, satu berita, lalu Kembali ke Beranda.

### I3. Halaman tidak ada

1. ❌ Ketik `/halaman-ngawur`. → Halaman galat berbahasa Indonesia dengan tautan kembali.

### I4. Info PPDB

1. ✅ Saat periode Dibuka: tahun ajaran, tanggal tutup, syarat usia, dokumen, biaya, tombol formulir.
2. ✅ `operator` menutup periode, muat ulang. → "belum dibuka". Buka Kembali.

---

## J. Tampilan, kenyamanan, dan keamanan dasar

Kata sandi semua akun di bagian ini `password`.

### J1. Mode gelap dan terang 💻 📱

1. ✅ Tekan tombol matahari atau bulan, buka Beranda, Murid, Tagihan. → Terbaca di kedua mode.

### J2. Sidebar dan menu 💻 📱

1. ✅ Ciutkan dan buka sidebar; di ponsel buka laci. → Tooltip saat diciutkan; nama aplikasi hilang saat ciut.

### J2a. Footer dan judul tab 💻 📱

1. ✅ Buka halaman pendek dan panjang di panel dan portal. → Footer di dasar, tidak tertutup menu bawah; judul tab "Nama halaman · TELAGA RA Al Kautsar".

### J2b. Lencana tahun ajaran 💻 📱

1. ✅ Laptop: "TA 2026/2027 · Ganjil". Ponsel: "2026/2027". Diklik tidak mengubah data.

### J2c. Tombol halaman di ponsel 📱

1. ✅ `operator`, rincian murid dan pendaftaran. → Tombol menempel di bawah, menu ⋯ tertutup bila diketuk di luar.

### J3. Tabel kosong dan pemuatan

1. ✅ Cari kata yang tidak ada di Murid. → Keadaan kosong yang ramah.
2. ✅ Pindah halaman beberapa kali dan muat ulang. → Ikon pemuatan tidak tertinggal, halaman tidak tampil berantakan.

### J4. Kolom unggah berkas

1. ✅ Buka beberapa kolom unggah. → Memakai ikon, bukan hanya tulisan.

### J5. Menebak alamat 💻

1. ❌ Sebagai `wali01`, ganti angka pada alamat kuitansi, rapor, pendaftaran, pengumuman, dan `/berkas/…` milik orang lain. → Semua ditolak.
2. ❌ Sebagai `gurub1`, buka alamat murid, rapor, dan absensi kelas A1. → Ditolak.
3. ❌ Keluar, buka salah satu alamat `/unduh/…`. → Diminta masuk.

### J6. Sesi habis dan putus jaringan 💻 📱

1. ❌ Matikan jaringan, tekan Simpan. → Ada pesan yang dipahami, data tidak tersimpan setengah.
2. ❌ Keluar di jendela lain, lalu tekan Simpan di jendela pertama. → Diarahkan ke halaman masuk dengan tulisan "Sesi Anda telah berakhir. Silakan masuk kembali.", tanpa dialog bawaan peramban berbahasa Inggris.
3. ✅ Tekan Simpan dua kali cepat saat menambah data. → Hanya satu yang jadi.

---

## K. Alamat landing page dan sistem (setelah pemasangan)

Hanya untuk produksi atau situs uji dengan dua alamat: alamat utama untuk landing page, `telaga.` untuk sistem.

### K1. Alamat yang benar 💻

1. ✅ Di alamat utama, tombol Masuk dan Daftar PPDB menuju `telaga.`.
2. ✅ Di `telaga.`, logo pada kartu masuk membawa ke landing page.

### K2. Alamat yang salah dialihkan

1. ✅ `<domain>/login` dialihkan ke `telaga.<domain>/login`.
2. ✅ `telaga.<domain>/berita` dialihkan ke `<domain>/berita`.
3. ✅ `telaga.<domain>` membuka halaman masuk, atau Beranda bila sudah masuk.

### K3. Sesi tidak bocor ke landing page

1. ✅ Masuk di `telaga.`, buka alamat utama di tab lain. → Tampil seperti pengunjung biasa.

---

## L. Alur utuh lintas modul

Kata sandi semua akun di bagian ini `password`.

Siapkan ulang data uji bila sudah terlalu berantakan.

### L1. Anak baru dari daftar sampai rapor 💻 📱

1. ✅ Daftar akun baru di ponsel: nama `Rina Setiawati`, email `rina.baru@mail.test`, aktivasi dengan kata sandi `RinaSetia#2026`; anak: Nama Lengkap `Kenzo Pratama Setiawan`, Nama Panggilan `Kenzo`, Jenis Kelamin `Laki-laki`, Tanggal Lahir `10-06-2022`, NIK `3215010101220005`, isian lain dan tiga dokumen sesuai **Isian baku formulir anak**; kirim.
2. ✅ Wali mengunggah bukti biaya pendaftaran, `bendahara` mengesahkan.
3. ✅ `operator` menerima ketiga dokumen.
4. ✅ Wali membayar salah satu biaya penerimaan, `operator` menjadikan Aktif, menempatkan di kelas.
5. ✅ Guru mengabsen dan mengisi rapornya.
6. → Tidak ada langkah buntu, dan setiap perubahan terlihat di sisi wali beserta notifikasi dan emailnya.

### L2. Satu bulan keuangan satu anak 💻

Pakai **Daffa Nugroho Anggraini** (akun `wali15`, saldo tabungan Rp257.000). Tagihan yang belum dibayar: SPP Oktober, November, dan Desember 2026 (masing-masing Rp160.000), Buku Kegiatan Kelompok B Rp85.000, Rekreasi Akhir Semester Rp125.000. Belum punya keringanan.

1. ✅ Masuk `bendahara`, buka Daffa, tab Keuangan, bagian Keringanan, Ajukan Keringanan: SPP 25%, kategori Yatim, alasan `Ayah meninggal dunia`, mulai Desember 2026. → Menunggu persetujuan.
2. ✅ Masuk `kepala`, setujui keringanan itu. → SPP Desember Daffa turun dari Rp160.000 menjadi Rp120.000.
3. ✅ Masuk `wali15`, Tagihan, Unggah Bukti: SPP Oktober dan November (Rp320.000), Bank Asal `Bank BCA`, Foto `foto.jpg`, tanggal hari ini. `bendahara` mengesahkan. → Kedua SPP Lunas.
4. ✅ `bendahara`, Catat Pembayaran untuk Daffa: SPP Desember, Tunai, `120000`. → Lunas, ada kuitansi.
5. ✅ `bendahara`, Saldo Tabungan, Bayar Tagihan Daffa: Buku Kegiatan Kelompok B. → Lunas, saldo tabungan Rp172.000.
6. ✅ Batalkan pembayaran tunai SPP Desember, alasan `Salah catat`. → SPP Desember terbuka lagi, kas tunai kembali. Catat Pembayaran lagi: SPP Desember, Tunai, `120000`. → Lunas dengan kuitansi baru.
7. → Sisa tagihan Daffa Rp125.000 (hanya Rekreasi Akhir Semester). Angka yang sama di Tagihan, Kas (tunai +Rp120.000, bank +Rp320.000), Saldo Tabungan (Rp172.000), Laporan Kas, Laporan Tabungan, Beranda `bendahara`, dan portal `wali15`.

### L3. Pegawai yang juga wali murid 💻

1. Aktifkan akun Penjaga Contoh dari C6 (email `penjaga@contoh.test`, username otomatis `penjaga`): buka tautan aktivasinya di log, isi kata sandi `Penjaga#2026`.
2. ✅ Masuk `penjaga` (kata sandi `Penjaga#2026`), portal, bayar tagihan anaknya.
3. ❌ Buka `/staf`. → Ditolak.

---

## N. Uji dengan manipulasi database (kerjakan sebelum M)

Bagian ini untuk hal yang bergantung pada waktu atau keadaan data sehingga tidak bisa dicoba dengan klik biasa, misalnya "kemarin tidak absen" atau "tanggal pembagian rapor belum tiba". Tiap butir punya dua bagian:

- **Langkah Claude**: satu perintah yang menyiapkan datanya. Minta Claude menjalankannya, atau salin sendiri ke terminal di folder projek. Perintah ini menolak berjalan di produksi dan di database selain `telaga` atau `telaga_test`.
- **Langkah Anda**: yang dicoba di peramban, lengkap dengan akun dan hasilnya.

Semua akun memakai kata sandi `password`, kecuali `gurub2` dan `wali.ibu` (A3, A5). Daftar butir: `php artisan telaga:siapkan-uji`. Pastikan pekerja antrean menyala (Menyiapkan data uji, langkah 3), karena email dan notifikasi lewat antrean.

### N1. Pegawai tidak absen sama sekali (Tanpa keterangan) 💻

Langkah Claude: `php artisan telaga:siapkan-uji N1`. Perintah menampilkan tanggalnya (hari kerja terakhir sebelum hari ini), menghapus catatan absen **Hendro Prabowo** (`gurub1`) pada hari itu, dan menandai Hendro wajib absen sejak hari itu.

Langkah Anda:

1. Masuk `operator`, Absensi Pegawai, Kehadiran Harian, pilih tanggal yang disebut perintah. → Baris **Hendro Prabowo** berstatus **Tanpa keterangan** (merah), tanpa jam masuk dan pulang.
2. ❌ Pilih hari kerja **sebelum** tanggal itu. → Hendro tidak tampil di daftar, karena ia baru wajib absen sejak tanggal tadi.
3. ✅ Rekap Bulanan (`operator`), bulan tanggal tadi. → Hari itu dihitung **Tanpa keterangan** satu hari untuk Hendro, hari sebelumnya tidak dihitung.

### N2. Pengingat lupa absen pulang: belum waktunya 📱

Langkah Claude: `php artisan telaga:siapkan-uji N2`. Perintah membuat catatan hari ini untuk `gurua2` (Rahma Fitriani): Masuk 06:55, belum Pulang, jam pulang resmi 30 menit dari sekarang, lalu menjalankan pengingat.

Langkah Anda:

1. ❌ Masuk `gurua2`, buka Notifikasi. → Tidak ada notifikasi "Anda belum absen pulang" (keluaran perintah: "terkirim ke 0 pegawai").
2. ✅ Buka Absen Saya. → Jam masuk 06:55 tampil, belum ada jam pulang.

### N3. Pengingat lupa absen pulang: sudah waktunya 📱

Langkah Claude: `php artisan telaga:siapkan-uji N3`. Jam pulang resmi `gurua2` menjadi 90 menit yang lalu, lalu pengingat dijalankan (keluaran: "terkirim ke 1 pegawai").

Langkah Anda:

1. ✅ Masuk `gurua2`, buka Notifikasi. → Tepat satu notifikasi **Anda belum absen pulang**, memuat jam pulang resmi, tautannya membuka Absen Saya.
2. ❌ Minta Claude menjalankan `php artisan telaga:ingatkan-absen-pulang` sekali lagi. → Keluaran "terkirim ke 0 pegawai", notifikasi tetap satu.

### N4. Tanggal pembagian rapor belum tiba 💻

Kerjakan sesudah E1 (rapor Bima dan Aisyah sudah Terbit). Langkah Claude: `php artisan telaga:siapkan-uji N4`. Tanggal Pembagian Rapor semester berjalan menjadi **besok**, tanda "sudah dikabari" rapor Terbit dikosongkan, dan notifikasi rapor lama wali dihapus.

Langkah Anda:

1. ❌ Masuk `wali` (wali Aisyah dan Bima), buka Rapor, pilih Bima. → "Belum ada rapor. Rapor Bima … tampil di sini mulai tanggal pembagian rapor." Notifikasi tidak memuat rapor.
2. ✅ Masuk `kepala`, Persetujuan Rapor. → Rapor masih berstatus Terbit (status tidak berubah, hanya wali yang menunggu tanggal).

### N5. Tanggal pembagian rapor tiba, wali dikabari 💻

Langkah Claude: `php artisan telaga:siapkan-uji N5`. Tanggal Pembagian Rapor menjadi **hari ini**, lalu `telaga:kabari-rapor` dijalankan (keluaran memuat "Dijalankan: telaga:kabari-rapor").

Langkah Anda:

1. ✅ Masuk `wali`, Notifikasi. → Muncul "Rapor … sudah dapat dilihat" untuk Aisyah dan Bima, tautannya membuka menu Rapor anak itu.
2. ✅ Buka Rapor Bima, unduh PDF. → Terbuka dan isinya sama dengan yang disetujui.
3. ✅ Email rapor ada di `storage/logs/laravel.log`, satu per rapor.
4. ❌ Minta Claude menjalankan `php artisan telaga:kabari-rapor` lagi. → Tidak ada notifikasi atau email kedua.

### N6. Pengingat aktivasi tahun ajaran, 14 hari sebelum mulai 💻

Langkah Claude: `php artisan telaga:siapkan-uji N6`. Tanggal mulai tahun ajaran 2027/2028 menjadi **14 hari dari hari ini** (tanggal aslinya disimpan), lalu pengingat dijalankan.

Langkah Anda:

1. ✅ Masuk `operator`, Notifikasi. → Satu notifikasi "Tahun ajaran 2027/2028 belum diaktifkan": "… mulai dd/mm/yyyy. Atur kenaikan kelas, lalu aktifkan di halaman Tahun Ajaran." Tautannya membuka Tahun Ajaran.
2. ❌ Minta Claude menjalankan `php artisan telaga:ingatkan-aktivasi-tahun-ajaran` lagi. → Tidak ada notifikasi kedua hari ini.
3. ✅ Di Tahun Ajaran, tekan Aktifkan pada 2027/2028, baca peringatannya, lalu **Batal**. → Tanggal mulai yang tertulis di peringatan adalah tanggal tadi. Tidak ada yang berubah.

### N7. Pengingat aktivasi tahun ajaran yang sudah lewat tanggal mulai 💻

Langkah Claude: `php artisan telaga:siapkan-uji N7`. Tanggal mulai 2027/2028 menjadi **3 hari yang lalu**, lalu pengingat dijalankan (notifikasi N6 hari ini dihapus lebih dulu).

Langkah Anda:

1. ✅ Masuk `operator`, Notifikasi. → "Tahun ajaran 2027/2028 sudah mulai dd/mm/yyyy tetapi belum diaktifkan."
2. ✅ Tahun Ajaran, Aktifkan, baca peringatan, **Batal**. → Peringatan memuat kalimat bahwa tahun ajaran baru mulai pada tanggal itu dan murid yang naik baru berpindah pada tanggal itu. Jangan menekan Aktifkan (itu M4).

Sesudah N6 dan N7, Claude menjalankan `php artisan telaga:siapkan-uji N6 --pulihkan` agar tanggal mulai 2027/2028 kembali ke aslinya sebelum M.

### N8. Periode PPDB lewat tanggal tutup 💻

Langkah Claude: `php artisan telaga:siapkan-uji N8`. Tanggal tutup periode PPDB 2027/2028 yang Dibuka menjadi **kemarin**, lalu `telaga:tutup-periode-ppdb` dijalankan.

Langkah Anda:

1. ✅ Masuk `operator`, PPDB, Periode. → Periode 2027/2028 berstatus **Ditutup**, pendaftar daftar tunggu yang tersisa Ditolak dengan alasan kuota penuh (seperti C28 langkah 2).
2. ❌ Buka `/ppdb/daftar` tanpa masuk. → Pendaftaran belum dibuka.
3. ✅ Claude menjalankan `php artisan telaga:siapkan-uji N8 --pulihkan`, lalu Anda tekan **Buka Kembali** pada periode itu. → Dibuka lagi dengan tanggal tutup semula (dibutuhkan H1).

### N9. Berkas impor tunggakan dan saldo awal (untuk D13) 💻

Kerjakan sesudah C21 (murid `Impor Satu` sudah ada). Langkah Claude: `php artisan telaga:siapkan-uji N9`. Perintah menulis tiga berkas di `D:\Laravel\Telaga\pengujian\berkas-impor\`, berisi teks pilihan murid yang memuat nomor murid `Impor Satu` yang sebenarnya:

- `impor-tunggakan-berhasil.xlsx`: SPP 10/2026 sisa 160000.
- `impor-tunggakan-salah.xlsx`: satu baris sisa `abc`, satu baris SPP 12/2026.
- `impor-saldo-awal-berhasil.xlsx`: saldo awal 25000.

Langkah Anda: pakai berkas itu di D13 (langkah 1 sampai 3).

---

## M. Akhir tahun (paling akhir)

Kata sandi semua akun di bagian ini `password`.

### M1. Daftar ulang 💻

1. ❌ Penagihan, Buat Tagihan Massal: Jenis Tagihan `Daftar Ulang` (Nama dan Nominal `800000` terisi sendiri), Jatuh Tempo `09/07/2027`. → Ditolak.
2. ✅ Jenis Tagihan `Daftar Ulang`, Jatuh Tempo `30/06/2027`, simpan. → Hanya murid Kelompok A yang ditagih Rp800.000.
3. ❌ Ulangi. → Tidak ada tagihan ganda.

### M2. Pembagian tabungan 💻

1. ❌ Saldo Tabungan, pada `Najwa Salma Lesmana` (saldo Rp25.000), Tarik Tunai: Tanggal hari ini, Akun Kas bawaan, Nominal `5000`, Penerima nama pertama, Keterangan dikosongkan (bulan pembagian bawaan Mei, sekarang Desember). → Ditolak, ada peringatan.
2. Masuk `admin`, Pengaturan, isian **Bulan Pembagian Tabungan** diubah menjadi `Desember`, simpan. Masuk `bendahara`.
3. ✅ Buka menu **Pembagian Akhir Tahun**. → Tidak ada peringatan "Sekarang bukan bulan pembagian" (di bulan lain peringatan itu muncul). Saring Kelas `B2`.
   - a. Baris `Naura Anindita Setiawan`: Saldo Rp256.000, Potongan Rp160.000 (SPP Agustus 2026), Diterima Orang Tua Rp96.000.
   - b. Tekan **Atur Potongan** pada Naura, centang juga `SPP September 2026`, tekan Simpan Potongan. → Potongan menjadi Rp256.000: SPP Agustus 2026 Rp160.000 dan SPP September 2026 sebagian Rp96.000, Diterima Orang Tua Rp0. Buka lagi Atur Potongan, hapus centang SPP September 2026, simpan. → Potongan kembali Rp160.000.
   - c. Tekan **Cetak Tanda Terima** (tombol di atas tabel). → Tab baru berisi tanda terima kelas B2, Naura dengan potongan Rp160.000 dan diterima Rp96.000.
   - d. Tekan **Serahkan** pada Naura: Akun Kas `Kas Tunai`, Penerima `Rudi Setiawan`, tekan Sudah Diserahkan. → "Tabungan Naura Anindita Setiawan diserahkan. Diterima orang tua Rp96.000." Barisnya hilang dari daftar.
   - e. Centang `Najwa Salma Lesmana` (Rp25.000) dan `Maryam Husna Halim` (Rp5.000), tekan **Serahkan** di bilah atas: Akun Kas `Kas Tunai`, Penerima biarkan pilihan pertama di tiap baris, Sudah Diserahkan. → "2 anak diserahkan."
   - → Tunggakan SPP Agustus 2026 Naura Lunas; saldo tabungan ketiganya Rp0 (cek di Saldo Tabungan dan di portal `wali08`, wali Naura); Kas Tunai berkurang Rp96.000 + Rp25.000 + Rp5.000 = Rp126.000; Laporan Kas dan Laporan Tabungan cocok.
4. ❌ Cari `Naura Anindita Setiawan` di Pembagian Akhir Tahun. → Tidak ada, karena saldonya sudah nol, jadi tidak dapat diserahkan lagi.

### M3. Kenaikan kelas 💻

1. ✅ Kenaikan Kelas, Atur Kenaikan: kelas `A1` (Kelompok A): Kelas Tujuan untuk Semua `A1`, lalu murid pertama Hasil `Tinggal kelas` dengan Kelas Tujuan `A1`, simpan. Kelas `B1` (Kelompok B): biarkan usulan `Lulus` untuk semua, lalu murid pertama Hasil `Tinggal kelas` dengan Kelas Tujuan `B1`, simpan. → Belum berlaku; murid tetap di kelas lama.
2. ❌ Coba jadikan murid Kelompok A lulus. → Tidak tersedia.

### M4. Aktifkan tahun ajaran 2027/2028 💻

1. ✅ Tekan Aktifkan, baca semua peringatan, lalu **Batal**. → Tidak ada yang berubah. Peringatan memuat, antara lain, "… rapor tahun ajaran 2026/2027 belum terbit dan akan dikunci: …" bila masih ada rapor yang belum Terbit (nama murid disebut).
2. ✅ Aktifkan. → 2026/2027 Selesai, hanya satu tahun Aktif.
3. ❌ Ubah kelas, penugasan, absensi, atau rapor tahun 2026/2027. → Terkunci.
4. ✅ Bayar tunggakan lama, buka rapor lama, buka semua menu tiap peran. → Terbaca, tidak ada galat.

---

## Setelah selesai

1. Tulis semua temuan di `docs/notes.md` dengan format di atas.
2. Pemeriksaan akhir oleh Kepala RA dan 1–2 orang lain dilakukan di situs uji (Task P.6), memakai skenario yang sama.
