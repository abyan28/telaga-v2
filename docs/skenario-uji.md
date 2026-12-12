# Skenario Uji TELAGA

Dokumen ini untuk dicoba sendiri oleh pemilik projek. Tidak perlu paham kode. Cukup ikuti langkahnya, lalu cocokkan dengan bagian **Seharusnya**. Jika hasilnya berbeda, catat di `docs/notes.md` dengan format:

> `[baru] <nomor skenario>: <apa yang terjadi>, <apa yang diharapkan>`

Contoh: `[baru] D2: tombol Sahkan tidak muncul, seharusnya muncul`.

---

## Sebelum mulai

**Alamat.** Di komputer pengembang: `http://telaga.test` (Laragon). Di situs uji: alamat yang diberikan saat pemasangan. Setelah pemasangan, landing page dan sistem punya dua alamat (lihat skenario K).

**Akun contoh.** Satu akun untuk setiap peran. Kata sandi semuanya `password`. Hanya berlaku untuk data contoh, bukan data asli.

| Peran | Username | Dipakai untuk |
|---|---|---|
| Admin | `admin` | Mengatur akun, peran, dan pengaturan |
| Operator | `operator` | Murid, PPDB, wali, pegawai, surat, isi landing page |
| Kepala RA | `kepala` | Menyetujui rapor, melihat laporan |
| Bendahara | `bendahara` | Tagihan, pembayaran, kas, tabungan |
| Guru | `guru` | Absensi kelas, rapor, absen sendiri |
| Wali | `wali` | Portal wali: tagihan, absensi, rapor |

**Akun tambahan dari data uji banyak.** Kata sandi semuanya `password`.

| Username | Siapa | Dipakai untuk |
|---|---|---|
| `wali01` sampai `wali28` | Wali murid (satu akun per keluarga) | Beranda, tagihan, bukti transfer, tunggakan. Tabel di C7 dan D4 menyebut yang cocok |
| `wali` | Wali Aisyah dan Bima (murid A1), tunggakan Rp1.600.000 | Wali dengan dua anak, bukti transfer yang sudah menunggu |
| `calonwali1` sampai `calonwali35` | Calon wali dengan pendaftaran PPDB di berbagai status | Memeriksa tampilan wali pada tiap status pendaftaran |
| `gurua2`, `gurub1`, `gurub2` | Wali kelas A2, B1, B2 | Absensi dan setoran kelas kelas lain |
| `guru2` | Guru Qiraati kelas A1, belum terhubung ke data pegawai | Menghubungkan akun ke pegawai (C10) |

Pegawai tanpa akun saat ini: **Suharto**, **Anwar Sanusi**, **Mulyani**, dan **Dwi Astuti**.

**Cara berpindah akun.** Keluar dulu (menu avatar di kanan atas, lalu Keluar), lalu masuk dengan akun berikutnya. Atau pakai jendela penyamaran browser agar akun tidak tercampur.

**Ukuran layar.** Tandanya di setiap skenario:

- 💻 dicoba di laptop
- 📱 dicoba di ponsel (atau jendela browser dikecilkan sampai sekitar 360 px)

**Cara membaca skenario.** Setiap skenario punya tiga bagian:

- **Langkah:** yang Anda lakukan.
- **Seharusnya:** hasil yang benar.
- **Versi gagal:** langkah yang sengaja salah, untuk memastikan sistem menolak dengan pesan yang jelas dan tidak merusak data.

---

## A. Masuk, lupa kata sandi, dan keluar (semua peran)

### A1. Masuk berhasil 💻 📱 [done]

**Langkah**
1. Buka halaman masuk.
2. Isi username `admin` dan kata sandi `password`, lalu tekan Masuk.
3. Keluar, lalu masuk lagi dengan username `wali` dan kata sandi `password`.

**Seharusnya**
- Langkah 2: Anda masuk ke Beranda panel staf dengan sapaan sesuai jam (pagi, siang, sore, atau malam).
- Langkah 3: akun `wali` masuk ke portal wali, bukan panel staf.

### A2. Masuk gagal [done]

**Langkah**
1. Isi username `admin` dengan kata sandi yang salah, lalu tekan Masuk.
2. Ulangi dengan username yang tidak ada.
3. Kosongkan semua isian lalu tekan Masuk.

**Seharusnya**
- Pesan galat berbahasa Indonesia, tidak membocorkan apakah username itu ada.
- Isian yang kosong diberi tahu sebelum dikirim.
- Akun tidak terkunci selamanya. Setelah beberapa kali salah beruntun, Anda diminta menunggu sebentar.

### A3. Lupa kata sandi [done]

**Langkah**
1. Di halaman masuk, tekan Lupa kata sandi.
2. Isi email akun contoh (misalnya `operator@contoh.test`), lalu kirim.
3. Ulangi dengan email yang tidak terdaftar.

**Seharusnya**
- Email terdaftar: muncul "Petunjuk sudah dikirim ke [email]. Periksa juga folder spam."
- Email tidak terdaftar: di bawah isian muncul "Email ini belum terdaftar. Periksa ejaannya, atau hubungi sekolah jika lupa email yang dipakai.", dan formulir tetap terbuka.
- Email hanya terkirim untuk email yang terdaftar.

### A4. Keluar [done]

**Langkah**
1. Buka menu avatar di kanan atas, lalu pilih Keluar.
2. Tekan tombol Kembali di browser.

**Seharusnya**
- Anda kembali ke halaman masuk.
- Tombol Kembali tidak membuka halaman yang butuh login. Anda diminta masuk lagi.

### A5. Mengganti kata sandi sendiri [done]

**Langkah**
1. Masuk sebagai `guru`, buka Profil, lalu ganti kata sandi.
2. Coba kata sandi baru yang kurang dari 8 karakter.
3. Coba kata sandi yang sama dengan email atau username.

**Seharusnya**
- Kata sandi yang valid tersimpan dan sesi lain akun itu dikeluarkan.
- Langkah 2 dan 3 ditolak dengan pesan yang menjelaskan alasannya.
- Kata sandi yang terlalu umum atau pernah bocor (misalnya `password`) juga ditolak, begitu pula kata sandi baru yang sama dengan yang lama. Karena itu akun `guru` tidak dapat dikembalikan ke `password`: catat kata sandi barunya, atau pakai akun contoh yang memang akan dibuang.

---

## B. Admin

### B1. Membuat akun staf baru 💻 [done]

**Langkah**
1. Masuk sebagai `admin`, buka Manajemen Akun, lalu tambah akun.
2. Isi nama, email, nomor HP (misalnya `081234567890`), dan peran (misalnya Guru), lalu simpan.

**Seharusnya**
- Akun muncul dengan status Belum aktif. Sistem mengirim tautan aktivasi ke email itu.
- Jika email tidak sampai, ada tombol untuk mengirim ulang atau menyalin tautan.
- Akun baru belum otomatis tercatat di halaman Pegawai. Di baris akun ada tombol Lengkapi Profil untuk membuat catatan pegawainya (di situ juga sakelar Wajib Absen), atau Operator dapat menghubungkan akun itu ke pegawai yang sudah ada (skenario C10). Ini rancangan yang belum Anda konfirmasi: jika menurut Anda akun staf baru harus langsung punya catatan pegawai, tulis di `docs/notes.md`.

**Versi gagal**
- Pakai email yang sudah dipakai akun lain: ditolak, karena satu email hanya untuk satu akun.
- Kosongkan nama atau email: ditolak dengan pesan di isian yang kosong.

### B2. Mengatur izin peran [done]

**Langkah**
1. Buka Manajemen Peran, pilih Bendahara, lalu lihat daftar izin.
2. Cari peran Admin dan peran Wali di daftar.

**Seharusnya**
- Izin Bendahara dapat dicentang atau dilepas.
- Peran Admin tampil dengan keterangan "Semua izin" dan tanpa tombol Ubah atau Hapus: izinnya tetap dan perannya tidak dapat dihapus.
- Peran Wali tidak ada di daftar, karena izinnya tetap dan tidak diatur dari sini.
- Peran yang masih dipegang akun tidak memiliki tombol Hapus.

### B3. Menonaktifkan akun dan melihat Log Aktivitas [done]

**Langkah**
1. Nonaktifkan satu akun guru contoh.
2. Buka Log Aktivitas.
3. Coba masuk dengan akun yang baru dinonaktifkan.

**Seharusnya**
- Log mencatat siapa menonaktifkan, kapan, dan akun mana.
- Akun nonaktif tidak dapat masuk dan mendapat pesan yang jelas.

**Versi gagal**
- Coba nonaktifkan satu-satunya akun Admin aktif: ditolak, karena minimal harus ada satu Admin aktif.

### B4. Pengaturan 💻 [done]

**Langkah**
1. Buka Pengaturan. Halaman ini dibagi menjadi tab (Identitas Aplikasi dan Sekolah, Kontak Sekolah, Surat dan Penanda Tangan, Keuangan, Kelas dan PPDB, Hari Sekolah dan Rapor, Email).
2. Ganti nama sekolah di tab Identitas Aplikasi dan Sekolah, lalu simpan.
3. Kosongkan satu isian wajib di tab yang tidak sedang terbuka, lalu tekan Simpan.

**Seharusnya**
- Nama baru tampil di bilah atas, kaki halaman, dan surat.
- Pada langkah 3, sistem otomatis membuka tab yang berisi isian bermasalah dan menandainya.
- Alamat halaman memuat nama tab (`?tab=...`), jadi tab yang sama terbuka saat halaman dimuat ulang.

---

## C. Operator: murid, pegawai, dan PPDB

### C1. Melihat profil murid 💻 📱 [done]

**Langkah**
1. Masuk sebagai `operator`, buka Murid, lalu buka satu murid.

**Seharusnya**
- Bagian atas berisi foto atau inisial, nama, status, NIS, NISN, kelas, usia, dan jenis kelamin.
- Isi dibagi menjadi tab: Ringkasan, Orang Tua dan Wali, Keterangan Lain, Data Tambahan, Buku Induk, Dokumen, Riwayat Kelas, dan Surat.
- Tab Dokumen berisi Kartu Keluarga dan Akta Kelahiran dengan tombol Unggah atau Ganti. Guru tidak melihat tab ini.
- Tab yang masih punya isian wajib kosong diberi angka merah, dan di bagian atas tab itu tertulis isian mana yang belum diisi.
- Di ponsel, tab dapat digeser dan tidak ada tulisan yang terpotong.

### C2. Mengubah data murid [done]

**Langkah**
1. Di profil murid, tekan Ubah.
2. Ganti satu isian lalu simpan.
3. Hapus isian wajib (misalnya nama), lalu simpan.

**Seharusnya**
- Halaman Ubah tidak menampilkan Riwayat Kelas dan Surat.
- Perubahan tersimpan dan tercatat di Log Aktivitas.
- Langkah 3 ditolak dengan pesan di isian yang kosong.

### C3. Daftar murid, saringan, dan unduh 💻 [done]

**Langkah**
1. Di daftar Murid, pakai kotak cari lalu saringan kelas.
2. Tekan ikon unduh.

**Seharusnya**
- Bilah atas tabel selalu satu baris. Saat ikon cari ditekan, kotak cari melebar di baris itu tanpa menimpa tab atau keluar kartu, dan tombol × menutupnya. Di layar sempit, sebagian tombol pindah ke menu ⋯ dan sebagian tab ke dropdown Lainnya.
- Menu unduh berisi "Unduh tabel ini" (sesuai saringan), "Unduh data lengkap", dan "Ekspor EMIS".
- Berkas Excel terunduh dan dapat dibuka.

**Versi gagal**
- Masuk sebagai `guru`: menu "Unduh data lengkap" tidak muncul.

### C4. Pendaftaran PPDB: memeriksa dan menerima 💻 [done]

**Langkah**
1. Buka PPDB, lalu pilih satu pendaftaran berstatus Dikirim yang biaya pendaftarannya sudah Lunas (lihat tab Tagihan; bila belum ada, buat dan sahkan pembayarannya dulu).
2. Pada tab Dokumen, terima atau tolak setiap dokumen.
3. Buka pendaftaran "Naura Anindita Effendi", tab Dokumen. Tekan Minta Perbaikan, tulis catatan "Foto buram", centang Kartu Keluarga, lalu kirim.
4. Di halaman yang sama, tekan Minta Perbaikan lagi. Tambahkan "Betulkan nama ibu" pada catatan yang sudah terisi, centang juga Foto Anak, lalu kirim.
5. Buka pendaftaran "Haikal Prasetyo Firmansyah" (Ditolak), tekan Ubah Keputusan, lalu isi alasan "Keliru menolak".

**Seharusnya**
- Halaman periksa memiliki bagian atas (nama anak, status, nomor) dan tab: Ringkasan, Dokumen, Identitas Anak, Orang Tua dan Wali, Keterangan Lain, Buku Induk, Riwayat Status, Tagihan.
- Tab Dokumen memuat angka dokumen yang menunggu pemeriksaan.
- Dokumen baru diperiksa setelah biaya pendaftaran Lunas. Jika semua dokumen Diterima, pendaftaran otomatis Diterima.
- Dokumen Diterima hanya punya tombol Tolak, dan dokumen Ditolak hanya punya tombol Terima.
- Pendaftaran yang diminta diperbaiki berstatus Perlu perbaikan dan wali melihat catatannya. Kartu Keluarga yang tadinya Diterima menjadi Ditolak, dan tab Dokumen bertuliskan "Menunggu wali memperbaiki dan mengirim ulang."
- Setelah Ubah Keputusan, pendaftaran kembali ke status sebelum ditolak. Wali mendapat notifikasi dan email berisi status terbaru dan alasannya.

**Versi gagal**
- Tolak pendaftaran tanpa mengisi alasan: ditolak, alasan wajib.
- Coba terima dokumen sebelum biaya pendaftaran Lunas: tidak dapat dilakukan. Pada "Qonita Hasna Anggraini", jendela Minta Perbaikan hanya berisi catatan, tanpa daftar dokumen.

### C5. Isi landing page 💻 [done]

**Langkah**
1. Buka Isi Halaman, lalu pindah-pindah tab sambil melihat panel Pratinjau.
2. Di tab Pembuka, ubah judul tanpa menyimpan dan perhatikan pratinjau, lalu buka landing page. Simpan, lalu buka landing page lagi.
3. Di tab Pembuka, unggah foto pembuka. Coba juga berkas yang bukan gambar.

**Seharusnya**
- Pratinjau bergulir ke bagian tab yang dibuka, memberi bingkai dan nama, dan mengikuti ketikan dengan tanda "Belum disimpan". Landing page baru berubah setelah disimpan.
- Berkas yang bukan gambar atau terlalu besar ditolak dengan pesan yang jelas.

### C6. Pegawai yang juga wali murid 💻 [done]

**Langkah**
1. Masuk sebagai `operator`, buka Pegawai, lalu cari "Penjaga Contoh" (pegawai tanpa akun).
2. Pilih Buat Akun Wali di barisnya. Isi email (misalnya `penjaga@contoh.test`), periksa Nomor HP (terisi dari data pegawai, dan wajib), pilih satu murid pada isian anak, lalu simpan.
3. Buka rincian pegawai itu, tab Akun dan Absensi.
4. Buka Akun Wali dan cari akun yang baru dibuat.
5. Ulangi langkah 1 dan 2 pada pegawai tanpa akun lain, tetapi kosongkan isian anak.

**Seharusnya**
- Pegawai kini berstatus Terhubung. Akun baru Belum aktif dan tautan aktivasi dikirim ke email itu. Nama akun sama dengan nama pegawai.
- Tab Akun dan Absensi menampilkan peran Wali dan "Wali dari" nama anak yang dipilih. Wajib absen tertulis Tidak.
- Di Akun Wali, akun itu bertanda Pegawai di kolomnya. Anaknya tertaut.
- Pada langkah 5, akun dibuat tanpa peran dan tanpa anak (calon wali). Peran Wali baru terpasang saat pendaftaran anaknya diterima.
- Pegawai ini tidak muncul di Kehadiran Pegawai dan tidak dapat membuka panel staf setelah akunnya aktif.

**Versi gagal**
- Pakai email milik akun guru yang sudah terhubung ke pegawai lain: ditolak dengan pesan akun sudah terhubung, dan tidak ada akun atau tautan yang tertinggal.
- Pakai email yang bentuknya salah, atau kosongkan email: ditolak di isian email.
- Pakai email akun wali yang sudah ada dan belum terhubung ke pegawai: akun itu yang dihubungkan, tidak lahir akun kedua.
- Masuk sebagai `bendahara` atau `guru`, lalu buka `/staf/pegawai`: ditolak (403).

### C7. Wali menunggak dan formulir PPDB 💻 [done]

**Langkah**
1. Masuk sebagai `wali03` (Rina Hidayat, anaknya Raka Aditya dan Alya Rahmania). Akun ini menunggak **Rp960.000** (6 tagihan SPP lewat jatuh tempo). Tekan menu PPDB di bawah, lalu Daftarkan Anak. Isi formulir PPDB untuk adik: nama `Ayyash Hidayat`, laki-laki, lahir `10-02-2023`, NIK `3215010101230003`. Isian lain bebas, unggah semua dokumen.
2. Tekan Kirim.
3. Masuk sebagai `operator`, buka PPDB, Pendaftaran, lalu tekan Izinkan Wali Menunggak. Pilih `Rina Hidayat` (jumlah tunggakannya tertulis di pilihan), isi alasan `Disetujui Kepala RA, janji lunas akhir bulan`, lalu simpan.
4. Masuk lagi sebagai `wali03` dan kirim formulirnya.

**Seharusnya**
- Formulir menampilkan peringatan tunggakan sebelum tombol Kirim. Langkah 2 ditolak dengan jumlah Rp960.000, tanpa nama anak, dan drafnya tetap tersimpan.
- Pilihan wali di langkah 3 hanya memuat akun yang menunggak, lengkap dengan jumlah tunggakannya. Yang menunggak saat ini antara lain `wali` (Rp1.600.000), `wali.ibu` (Rp800.000), `wali03` (Rp960.000), `wali08`, `wali16`, dan `wali24` (masing-masing Rp640.000). Wali yang dipilih menerima notifikasi.
- Langkah 4 berhasil.

**Versi gagal**
- Kosongkan alasan di langkah 3: ditolak.
- Masuk sebagai `bendahara`: tombol Izinkan Wali Menunggak juga tampil. Masuk sebagai `guru`: menu PPDB tidak ada.
- Masuk sebagai `wali05` (Yuni Pratama, tidak menunggak) dan kirim formulir PPDB lengkap untuk anak lain: langsung terkirim tanpa peringatan.

### C8. Menambah pegawai tanpa akun 💻 [done]

Pegawai dicatat terpisah dari akun masuk. Penjaga atau tenaga honor boleh tercatat tanpa akun sama sekali. Skenario C8 sampai C13 saling berkaitan: pegawai yang dibuat di sini dipakai lagi di skenario berikutnya, jadi kerjakan berurutan.

**Langkah**
1. Masuk sebagai `operator`, buka Kepegawaian, lalu Pegawai.
2. Tekan Tambah Pegawai. Isi Nama `Pegawai Uji`, Jenis Kelamin, NIK 16 angka (misalnya `3201010101010001`), Tempat Lahir `Karawang`, Tanggal Lahir, Nomor HP `081234567890`, Alamat, Jabatan `Tenaga Honor`, Fungsi `Tenaga Kependidikan`, Status Kepegawaian, dan Pendidikan Terakhir. Biarkan Gelar, NUPTK, Jurusan, dan Mulai Mengajar kosong lalu simpan.
3. Cari "Pegawai Uji" di daftar.

**Seharusnya**
- Gelar, NUPTK, Jurusan, Mulai Mengajar, dan sertifikasi boleh kosong. Isian lain bertanda wajib. Isian Nomor HP ada, tetapi sakelar Wajib Absen tidak tampil karena pegawai ini belum punya akun.
- Setelah disimpan muncul pemberitahuan "Pegawai ditambahkan." dan barisnya tampil dengan lencana abu-abu "Tanpa akun".
- Saringan Akun di daftar memuat Semua, Terhubung, dan Tanpa akun. Pilihan Tanpa akun menampilkan "Pegawai Uji", "Suharto", "Anwar Sanusi", "Mulyani", dan "Dwi Astuti". "Penjaga Contoh" dan "Ratmini" tidak ada di sana karena sudah dibuatkan akun wali di C6.
- Penambahan tercatat di Log Aktivitas.

**Versi gagal**
- Kosongkan Nama lalu simpan: ditolak di isian Nama dengan pesan wajib diisi.
- Isi NIK `12345` : ditolak, "NIK harus 16 angka."
- Tambah pegawai lain dengan NIK yang sama seperti "Pegawai Uji": ditolak, "NIK ini sudah dipakai pegawai lain."
- Isi NUPTK selain 16 angka, atau Nomor HP kurang dari 9 angka: ditolak dengan pesan di isiannya.
- Fungsi wajib dipilih untuk pegawai tanpa akun. Pegawai yang akunnya berperan Guru atau Kepala RA berfungsi Guru dan isiannya terkunci.
- Buka Tanggal Lahir: tanggal di masa depan tidak dapat dipilih.

### C9. Mengubah pegawai: nama akun ikut berubah 💻 [done]

**Langkah**
1. Di daftar Pegawai, tekan Ubah pada "Pegawai Uji". Ganti Nama menjadi `Pegawai Uji Satu`, isi Gelar `S.Pd.`, lalu simpan.
2. Tekan Ubah pada "Guru Contoh" (pegawai yang terhubung ke akun `guru`). Perhatikan keterangan di bawah isian Nama, lalu ganti namanya menjadi `Guru Contoh Baru` dan simpan.
3. Buka Manajemen Akun (sebagai `admin`) dan lihat akun `guru`.
4. Di Manajemen Akun, ganti kembali nama akun `guru` menjadi `Guru Contoh`, lalu buka lagi halaman Pegawai.
5. Pada langkah 2, perhatikan sakelar Wajib Absen di jendela Ubah milik Guru Contoh.

**Seharusnya**
- Langkah 1: nama di daftar menjadi "Pegawai Uji Satu, S.Pd.". Pegawai tanpa akun hanya mengubah catatannya sendiri.
- Langkah 2: ada keterangan "Mengubah nama juga mengubah nama akun yang terhubung." Setelah disimpan, nama akun `guru` di Manajemen Akun ikut menjadi "Guru Contoh Baru".
- Langkah 4: nama pegawai Guru Contoh ikut kembali menjadi "Guru Contoh". Kedua nama tidak pernah berbeda.
- Langkah 5: sakelar Wajib Absen tampil untuk pegawai berakun staf. Untuk Guru, sakelar menyala dan tidak dapat dimatikan dengan keterangan "Guru dan Kepala RA selalu wajib absen." Pada pegawai tanpa akun, sakelar ini tidak ada.
- Setiap perubahan tercatat di Log Aktivitas, dan perubahan yang tidak mengubah apa pun tidak membuat catatan baru.

**Versi gagal**
- Ubah NIK "Guru Contoh" menjadi NIK milik "Pegawai Uji Satu": ditolak, "NIK ini sudah dipakai pegawai lain."
- Kosongkan Nama saat mengubah: ditolak, dan nama akun tidak berubah.

### C10. Menghubungkan pegawai ke akun 💻 [done]

Akun yang dipakai: `guru2` (Guru Qiraati Contoh, peran Guru), satu-satunya akun staf yang belum terhubung ke pegawai mana pun.

**Langkah**
1. Masuk sebagai `operator`, buka Pegawai, lalu tekan Hubungkan Akun pada "Pegawai Uji Satu".
2. Ketik `guru2` di kotak pilihan, pilih akunnya, lalu tekan Hubungkan.
3. Buka rincian "Pegawai Uji Satu", tab Akun dan Absensi.
4. Buka Absensi, lalu Absensi Pegawai, Kehadiran Harian.

**Seharusnya**
- Kotak pilihan hanya mencari akun yang belum punya pegawai, dan tiap pilihan memuat nama, username, serta perannya. Akun tanpa peran bertanda "Calon wali".
- Muncul pemberitahuan bahwa pegawai terhubung ke akun itu. Lencana di daftar berubah menjadi hijau "Terhubung", dan tombol Hubungkan Akun hilang dari barisnya.
- Nama akun `guru2` kini berubah menjadi "Pegawai Uji Satu" (sama dengan nama pegawai). Nomor HP pegawai, bila ada, pindah ke akun yang belum punya nomor.
- Tab Akun dan Absensi memuat email, username, status akun, peran, dan keterangan Wajib Absen. Untuk akun Guru, Wajib Absen tertulis Ya.
- Pegawai itu kini muncul di Kehadiran Harian (bila akunnya wajib absen dan sudah aktif).
- Penghubungan tercatat di Log Aktivitas.

**Versi gagal**
- Cari akun `guru` (yang sudah terhubung ke "Guru Contoh") di kotak pilihan: akunnya tidak muncul, karena satu akun hanya untuk satu pegawai.
- Pegawai yang sudah terhubung (misalnya "Guru Contoh") tidak punya tombol Hubungkan Akun.
- Hubungkan akun wali ke pegawai: masuk sebagai `operator`, buka Pegawai, tekan Hubungkan Akun pada "Mulyani", lalu ketik `wali20` dan pilih "Gita Rahmat" (peran Wali). Hasil yang benar: berhasil (boleh), karena pegawai yang juga wali murid cukup punya satu akun. Mulyani menjadi "Terhubung", nama akun `wali20` berubah menjadi "Mulyani", akun tetap berperan Wali, anaknya (Raisa Ramadhani Rahmat) masih tertaut, Wajib Absen tertulis Tidak, dan Mulyani tidak muncul di Kehadiran Harian. Masuk sebagai `wali20` (kata sandi `password`): tetap masuk portal wali, bukan panel staf.
- Hubungkan akun tanpa peran ke pegawai: tekan Hubungkan Akun pada "Anwar Sanusi", ketik `calonwali6`, dan pilih "Budi Maulana" (bertanda "Calon wali" karena belum punya peran dan anak). Hasil yang benar: berhasil, nama akun `calonwali6` menjadi "Anwar Sanusi", dan akun tetap tanpa peran.
- Di Manajemen Akun, akun wali tidak menawarkan Lengkapi Profil. Itu hanya untuk akun guru dan staf.

### C11. Halaman rincian pegawai 💻 📱 [done]

**Langkah**
1. Di daftar Pegawai, tekan Lihat pada "Suharto" (tanpa akun), lalu telusuri tab Ringkasan, Identitas, serta Akun dan Absensi.
2. Muat ulang halaman saat berada di tab Identitas.
3. Ulangi langkah 1 untuk "Guru Contoh" (berakun).
4. Ulangi langkah 1 dan 3 di ponsel (jendela browser sekitar 360 px). Coba juga mode gelap.

**Seharusnya**
- Bagian atas berisi foto pegawai atau lingkaran inisial, nama beserta gelar, lencana "Tanpa akun" atau status akun, dan baris "jabatan · status kepegawaian". Bagian atas ini tetap terlihat di semua tab.
- Ringkasan memuat jabatan dan kepegawaian, Identitas memuat NIK, NUPTK, tempat dan tanggal lahir, alamat, serta nomor HP. Isian kosong tampil "-".
- Alamat halaman memuat `?tab=identitas` dan tab yang sama terbuka setelah dimuat ulang.
- Untuk pegawai tanpa akun, tab Akun dan Absensi berisi keterangan bahwa pegawai belum punya akun masuk. Kepala halaman menampilkan tombol Ubah Pegawai, Hubungkan Akun, Buat Akun Wali, dan (hanya bagi Admin) Buat Akun.
- Untuk pegawai berakun, tab Akun dan Absensi memuat email, username, status akun, login terakhir, peran, dan Wajib Absen. Tombol Hubungkan Akun, Buat Akun, dan Buat Akun Wali tidak tampil.
- Di ponsel, tab dapat digeser, tombol halaman menempel di bawah layar, dan tulisan tidak keluar dari kartu. Kedua mode warna terbaca jelas.

### C11a. Foto pegawai dan username terkunci 💻

**Langkah**
1. Di halaman rincian "Suharto", tekan Unggah Foto, pilih satu gambar, lalu simpan.
2. Buka daftar Pegawai, lalu masuk sebagai `guru`, buka Profil, dan tekan Unggah Foto.
3. Masuk sebagai `admin`, buka Manajemen Akun, lalu tekan Ubah pada akun `guru`.

**Seharusnya**
- Foto tampil bulat di kepala rincian, di kolom Foto daftar Pegawai, dan di Profil. Tombolnya berubah menjadi Ganti Foto dan muncul Hapus Foto.
- Username tampil terkunci dengan keterangan bahwa hanya pemiliknya yang dapat menggantinya lewat Profil.

### C12. Pegawai tanpa akun: tampil di mana, dan tidak di mana 💻 [done]

Pegawai tanpa akun tidak ikut absensi karena absen dilakukan lewat login. Tetapi ia tetap tercatat sebagai bagian sekolah.

**Langkah**
1. Masuk sebagai `operator`, buka Pegawai, tekan ikon unduh, lalu pilih Excel Daftar GTK. Buka berkasnya.
2. Pilih Excel Papan Data dari menu yang sama, lalu buka berkasnya.
3. Masuk sebagai `admin`, buka Surat, tab Jenis Surat. Jenis "Surat Keterangan Pegawai" (kode SKP, Sumber Data "Data pegawai") sudah disiapkan. Operator tidak punya akses tab ini.
4. Masuk sebagai `operator`. Di Surat, tab Surat Keluar, buat surat dengan jenis "Surat Keterangan Pegawai", lalu buka pilihan Pegawai dan pilih "Suharto". Perhatikan panel Pratinjau di kanan (di ponsel: tombol Pratinjau).
5. Masih sebagai `operator`, buka Absensi, Absensi Pegawai, tab Kehadiran Harian. Cari "Suharto". Lalu masuk sebagai `kepala`, buka tab Rekap Bulanan dan cari "Suharto". Operator tidak punya akses Rekap Bulanan.

**Seharusnya**
- Excel Daftar GTK memuat "Suharto", "Anwar Sanusi", "Mulyani", dan "Dwi Astuti" di lembar Tenaga Kependidikan. Akun yang Nonaktif tidak ikut.
- Excel Papan Data memuat keempatnya di lembar Pendidik dan Tenaga Kependidikan.
- Pilihan Pegawai di surat memuat keempat pegawai tanpa akun itu. Surat untuk "Suharto" dapat dibuat, dan isinya memuat nama serta jabatannya (Penjaga Sekolah).
- Setelah "Suharto" dipilih, Pratinjau menampilkan lembar surat bercap DRAF berisi nama dan jabatannya, sebelum Buat Draf ditekan.
- "Suharto" tidak ada di Kehadiran Harian maupun Rekap Bulanan.

**Versi gagal**
- Masuk sebagai `guru` atau `bendahara`: menu unduh Pegawai tidak dapat dicapai karena halaman Pegawai sendiri ditolak (lihat C14).

### C13. Membuat akun dari baris pegawai 💻 [done]

**Langkah**
1. Masuk sebagai `admin`, buka Pegawai, lalu tekan Buat Akun pada "Dwi Astuti" (Tenaga Administrasi, tanpa akun).
2. Isi email `dwi.astuti@mail.test`, pilih peran Operator, lalu tekan Buat Akun.
3. Buka rincian pegawai itu, tab Akun dan Absensi.
4. Masuk sebagai `operator`, buka Pegawai, dan lihat baris pegawai tanpa akun.

**Seharusnya**
- Jendela Buat Akun tidak meminta nama, karena namanya diambil dari data pegawai. Isiannya email, nomor HP, dan peran.
- Muncul pemberitahuan bahwa akun dibuat dan dihubungkan, dengan tautan aktivasi dikirim ke email itu. Akun berstatus Belum aktif, dan pegawai kini "Terhubung".
- Sebagai `operator`, baris pegawai tanpa akun menampilkan Hubungkan Akun dan Buat Akun Wali, tetapi tidak Buat Akun. Membuat akun login staf hanya hak Admin.

**Versi gagal**
- Pakai email `operator@contoh.test` (sudah dipakai akun `operator`) pada "Mulyani": ditolak dengan pesan di isian email, dan pegawai tetap Tanpa akun serta tidak ada akun yang tertinggal.
- Tidak memilih peran, atau email kosong: ditolak dengan pesan di isian itu.
- Buat Akun Wali (C6) sebagai Operator pada pegawai yang sudah berakun: tombolnya tidak tampil.

### C14. Izin halaman Pegawai [done]

**Langkah**
1. Masuk sebagai `bendahara`. Periksa menu Kepegawaian, lalu ketik alamat `/staf/pegawai` langsung.
2. Ulangi sebagai `guru`.
3. Ulangi sebagai `kepala`, lalu sebagai `operator`.

**Seharusnya**
- `bendahara` dan `guru`: menu Kepegawaian tidak ada, dan alamat langsung mengembalikan halaman "tidak diizinkan" (403).
- `kepala` juga ditolak: izin mengelola pegawai bawaannya hanya untuk Operator dan Admin.
- `operator` dan `admin` dapat membuka halaman, menambah, mengubah, menghubungkan, dan mengunduh. Jika izin pegawai Operator dicabut di Manajemen Peran (B2), halaman ditolak seperti di atas.

---

## D. Bendahara: keuangan

### D1. Memverifikasi bukti transfer 💻

**Langkah**
1. Masuk sebagai `bendahara`. Di Beranda ada daftar bukti transfer yang menunggu. Ada lima: dari `wali` (Rp50.000, Outbound Aisyah), `wali04` (Zahra Aulia Ramadhan), `wali10` (Syifa Nurhaliza Permana), `wali18` (Qonita Hasna Suryadi), dan `wali26` (Nabila Rahmadani Basuki). Empat yang terakhir masing-masing Rp320.000 untuk SPP November dan Desember.
2. Buka bukti dari `wali04` (Zahra Aulia Ramadhan). Foto bukti tampil di samping rincian.
3. Tekan Sahkan.
4. Buka bukti dari `wali10` (Syifa Nurhaliza Permana), lalu tolak dengan alasan `Nominal tidak sesuai mutasi`.
5. Masuk sebagai `wali04` dan `wali10`, lalu buka Tagihan.

**Seharusnya**
- Pembayaran Zahra berstatus Sah, SPP November dan Desember miliknya menjadi Lunas, dan `wali04` menerima notifikasi.
- Bukti Syifa berstatus Ditolak beserta alasannya, SPP-nya tetap belum dibayar, dan `wali10` melihat alasan penolakannya.
- Transaksi yang sudah Sah tidak dapat diubah atau dihapus. Kesalahan dikoreksi dengan pembatalan yang meninggalkan baris pembalik.

**Versi gagal**
- Pada bukti dari `wali18` (Qonita Hasna Suryadi), tolak tanpa alasan: ditolak, alasan wajib.
- Masuk sebagai `guru` dan coba membuka menu Pembayaran: menu tidak tampil. Jika alamatnya diketik langsung, sistem menolak.

### D2. Tagihan dan pembatalan

**Langkah**
1. Buka Tagihan, cari `Maryam Husna Halim`, lalu buka tagihan "Buku Kegiatan Kelompok B" (Rp85.000, Belum dibayar).
2. Batalkan dengan alasan `Buku sudah dibeli sendiri oleh wali`.
3. Cari `Bima Saputra Contoh`, lalu coba batalkan tagihan "Outbound Contoh" miliknya (Lunas, sudah ada pembayaran Sah).
4. Di Daftar Tagihan, buka tab Tunggakan.

**Seharusnya**
- Langkah 2 berhasil, tagihan berstatus Dibatalkan beserta alasannya, dan tidak pernah dihapus.
- Langkah 3 ditolak: tagihan yang sudah dibayar tidak dapat dibatalkan begitu saja.
- Tab Tunggakan hanya memuat tagihan yang lewat jatuh tempo dan belum lunas, dengan keterangan "lewat … hari" di bawah tanggalnya.

### D3. Kas, tabungan, dan unduhan 💻

**Langkah**
1. Buka Kas, lalu catat pemasukan: tanggal hari ini, akun Kas Tunai, kategori Infak, nominal `200000`, keterangan `Infak Jumat`.
2. Buka Tabungan dan lihat Saldo Tabungan. Cari `Ahmad Fauzan Santoso` (sudah ada setoran langsung).
3. Unduh daftar Pembayaran lewat menu unduh.

**Seharusnya**
- Catatan kas muncul di daftar. Tanggal paling awal yang bisa dipilih adalah 1 November 2026 (tanggal saldo awal akun kas).
- Menu unduh pada Pembayaran memuat "Unduh data lengkap" untuk Bendahara.

### D4. Keringanan per murid dan keringanan tunggakan 💻

**Langkah**
1. Masuk sebagai `bendahara`, buka murid `Naura Anindita Setiawan` (B2), lalu tab Keringanan. Tekan Ajukan Keringanan: SPP, 50%, kategori Yatim, alasan `Ayah meninggal dunia`, mulai bulan ini (Desember 2026).
2. Buka Tagihan, Keringanan, tab Menunggu Persetujuan. Di sana ada dua pengajuan: milik Naura, dan pengajuan lama untuk `Eka Ramadhan Contoh` (Biaya Masuk 25%, kurang mampu).
3. Buka murid `Fitri Handayani Kusuma` (B2, 7 tagihan belum lunas, total sekitar Rp1.010.000), tab Keringanan, tekan Ringankan Tunggakan. Isi sisa yang harus dibayar `800000`, ubah satu baris pembagian, lalu simpan.
4. Setelah Kepala RA menyetujui pengajuan Naura di E3, masuk sebagai `wali08` (Ratna Setiawan, ibu Naura), lalu buka Tagihan.

**Seharusnya**
- Pengajuan berstatus Menunggu persetujuan dan tagihan belum berubah. Tombol Setujui tidak tampil bagi Bendahara.
- Pada langkah 3, tagihan terbaru dikurangi lebih dulu. Tagihan yang habis dan belum dibayar menjadi Dibatalkan, yang sudah dicicil menjadi Lunas. Kas tidak berubah.
- `wali08` melihat "Keringanan 50% · dari Rp…" pada SPP Desember 2026 Naura yang dipotong, tanpa kategori dan alasan.

**Versi gagal**
- Pada pengajuan Naura: persen 0 atau 100, atau alasan kosong, ditolak.
- Ajukan lagi keringanan SPP untuk `Naura Anindita Setiawan` selama pengajuan pertama menunggu: ditolak.
- Di langkah 3, ubah pembagian sehingga jumlahnya tidak sama dengan pengurangan: ditolak.
- Masuk sebagai `guru`: tab Keringanan tidak tampil.

---

## E. Kepala RA

### E1. Menyetujui rapor 💻

**Langkah**
Data sudah disiapkan: semester Ganjil 2026/2027, rapor kelas A1 milik `Bima Saputra Contoh` dan `Citra Lestari Contoh` sudah diajukan guru. Penanda tangan Kepala RA di Pengaturan sudah diisi akun `kepala`, batas tanggal kehadiran semester diatur hari ini, dan tanggal pembagian rapor 19 Desember 2026.

**Langkah**
1. Masuk sebagai `kepala`. Di Beranda ada kartu rapor yang menunggu persetujuan (2 rapor).
2. Buka Persetujuan Rapor, pilih kelas A1, lalu Setujui rapor `Bima Saputra Contoh`.
3. Kembalikan rapor `Citra Lestari Contoh` dengan catatan `Refleksi guru perlu diperpanjang`.

**Seharusnya**
- Rapor Bima berstatus Terbit dan dapat dilihat wali (`wali`, lihat G4).
- Rapor Citra kembali ke guru dengan catatan, dan `guru` menerima notifikasinya.

**Versi gagal**
- Kembalikan tanpa catatan: ditolak.
- Masuk sebagai `guru` dan coba membuka Persetujuan Rapor: tidak tersedia.

### E2. Melihat laporan dan tunggakan

**Langkah**
1. Buka Laporan Keuangan lalu pilih periode.

**Seharusnya**
- Laporan tampil dan dapat diunduh. Kepala RA hanya melihat, tidak mengubah transaksi.

### E3. Menyetujui keringanan 💻

**Langkah**
1. Masuk sebagai `kepala`. Di Beranda ada butir keringanan yang menunggu persetujuan.
2. Buka butir itu, lalu tekan Setujui pada pengajuan `Naura Anindita Setiawan` dari D4. Perhatikan daftar tagihan di jendelanya sebelum menyimpan.
3. Tolak pengajuan `Eka Ramadhan Contoh` (Biaya Masuk 25%) dengan catatan `Berkas pendukung belum ada`.
4. Buka Laporan Keuangan, Rekap Keringanan.

**Seharusnya**
- Jendela Setujui menampilkan tagihan yang akan diubah (nominal sekarang dan baru) dan yang dilewati beserta alasannya. Setelah disetujui, tagihan itu langsung turun dan Bendahara menerima notifikasi.
- Rekap menampilkan potongan per bulan di kolom kategori yang sesuai.

**Versi gagal**
- Tolak tanpa catatan: ditolak.

---

## F. Guru

### F1. Absen masuk dan pulang 📱

**Langkah**
Titik lokasi sekolah yang tersimpan hanya satu: "Gedung Contoh" (-6.3629569, 107.3782270, radius 20 m). Agar Anda dapat absen dari tempat Anda sekarang, masuk dulu sebagai `admin`, buka Absensi, Absensi Pegawai, Titik Lokasi, lalu tambah titik baru `Lokasi Uji` di posisi Anda dengan radius 100 m. Hapus atau nonaktifkan titik itu setelah selesai.

**Langkah**
1. Masuk sebagai `guru` dari ponsel, lalu buka Absen Saya.
2. Tekan Masuk, izinkan akses lokasi di browser.
3. Nanti tekan Pulang.

**Seharusnya**
- Masuk dan Pulang masing-masing sekali per hari. Pulang hanya dapat ditekan setelah Masuk.
- Absen diterima bila Anda berada di dalam radius salah satu titik lokasi sekolah.
- Jam diambil dari server, bukan dari jam ponsel.

**Versi gagal**
- Tolak izin lokasi: absen tidak diproses dan muncul penjelasan.
- Absen dari luar area sekolah: ditolak dan tidak tersimpan.
- Tekan Masuk dua kali: kedua kalinya ditolak.

**Bila lupa absen pulang**

Pengingat ini dikirim oleh tugas terjadwal, dan `composer dev` tidak menjalankannya (hanya server, antrean, dan Vite). Buka satu terminal lagi dan jalankan `php artisan schedule:work` selama pengujian ini. Untuk memeriksa tanpa menunggu 15 menit, jalankan `php artisan telaga:ingatkan-absen-pulang` setelah lewat satu jam dari jam pulang resmi.

1. Absen Masuk pada hari kerja, lalu jangan tekan Pulang.
2. Tunggu sampai satu jam setelah jam pulang resmi hari itu (jam pulang dapat dilihat di Absensi, Absensi Pegawai, tab Jam Kerja). Pengecekannya berjalan tiap 15 menit, jadi notifikasi bisa terlambat sampai seperempat jam.
3. Lihat lonceng notifikasi.

**Seharusnya**
- Muncul satu notifikasi "Anda belum absen pulang" berisi jam pulang resmi, dan tombol Buka membawa ke Absen Saya.
- Notifikasi hanya satu kali per hari, walau Anda tetap belum absen pulang.
- Absensi Anda tidak berubah. Jika memang lupa, Operator atau Admin mengoreksinya (alasan wajib diisi).

**Versi gagal (tidak boleh ada notifikasi)**
- Anda sudah menekan Pulang sebelum satu jam lewat.
- Anda belum absen Masuk sama sekali, atau hari itu tercatat tidak hadir dengan keterangan (misalnya Izin).
- Sebelum satu jam setelah jam pulang resmi lewat.

### F2. Mengisi absensi kelas 📱

**Langkah**
1. Masuk sebagai `guru`, buka Absensi Kelas, pilih kelas A1 (11 murid), lalu tandai status setiap murid. Pakai tanggal hari efektif terakhir. Tandai `Aisyah Putri Contoh` Sakit, `Bima Saputra Contoh` Izin, dan `Citra Lestari Contoh` Alpa.
2. Simpan.

**Seharusnya**
- Daftar murid hanya dari kelas A1: Aisyah, Bima, Citra, Nadia Safitri Santoso, Alya Rahmania Hidayat, Salsabila Putri Pratama, Fathan Ramadhan Saputra, Rafa Pratama Maulana, Alif Firmansyah Gunawan, Ilham Syahputra Susanto, dan Reyhan Kurniawan Mulyadi.
- Setelah disimpan, status tampil kembali saat halaman dibuka ulang.

**Versi gagal**
- Sebagai `guru`, coba membuka kelas A2 (milik `gurua2`), B1, atau B2 lewat alamat langsung: ditolak.

### F3. Mengisi rapor

**Langkah**
1. Masuk sebagai `guru`, buka Pengisian Rapor kelas A1, lalu pilih `Aisyah Putri Contoh` (rapornya masih kosong, satu-satunya yang belum lengkap). Isi beberapa butir lalu tekan Pratinjau.
2. Coba Ajukan ke Kepala RA selagi isiannya belum lengkap.
3. Lengkapi semua butir, catat pengukuran tumbuh kembang, lalu Ajukan lagi.

**Seharusnya**
- Pratinjau menyimpan isian lebih dulu, lalu membuka PDF rapor di tab baru. Pengajuan pada langkah 2 ditolak dengan daftar bagian yang belum terisi.
- Setelah langkah 3, rapor menunggu persetujuan dan tidak dapat diedit sampai dikembalikan. Pengajuan juga ditolak bila ada hari absensi kelas yang belum diisi sampai hari ini.

### F4. Mengajukan ketidakhadiran sendiri

**Langkah**
1. Masuk sebagai `guru`, buka Pengajuan Ketidakhadiran, lalu ajukan jenis Sakit satu hari: Senin 14 Desember 2026.
2. Ajukan Sakit dari Selasa 15 sampai Jumat 18 Desember 2026 (4 hari kerja) tanpa melampirkan surat dokter.
3. Masuk sebagai `kepala`, lalu setujui pengajuan langkah 1.

**Seharusnya**
- Langkah 1 berhasil dan menunggu keputusan Kepala RA.
- Langkah 2 ditolak: sakit lebih dari 3 hari kerja wajib dilampiri surat dokter.

### F5. Mendaftarkan anak sendiri ke RA 💻

Butuh satu periode PPDB berstatus Dibuka (Operator dapat membukanya di Periode PPDB).

**Langkah**
1. Masuk sebagai `guru`, lalu buka menu avatar di kanan atas.
2. Pilih Daftarkan Anak ke RA, lalu isi formulir PPDB: nama `Rafi Hidayatullah`, laki-laki, lahir `20-05-2022`, NIK `3215010101220002`. Isian lain bebas, unggah semua dokumen, lalu kirim. Periode PPDB 2027/2028 sudah Dibuka (kuota 60, masih longgar).
3. Masuk sebagai `operator`, periksa pendaftaran `Rafi Hidayatullah` sampai diterima: sahkan biaya pendaftaran lewat `bendahara` (Catat Pembayaran, tunai), lalu terima ketiga dokumennya.
4. Masuk lagi sebagai `guru` dan buka menu avatar.

**Seharusnya**
- Pada langkah 1, menu Daftarkan Anak ke RA tampil. Jika tidak ada periode PPDB yang Dibuka, menu itu tidak tampil.
- Sebelum diterima, menu avatar tetap berisi Daftarkan Anak ke RA, dan peran Guru tidak berubah.
- Setelah diterima, menu berganti menjadi Portal Wali. Akun `guru` kini berperan Guru dan Wali, tetap dapat membuka panel staf, dan anaknya tampil di portal.

**Versi gagal**
- Saat periode PPDB ditutup, membuka alamat `/ppdb/formulir/baru` mengembalikan ke menu PPDB di portal dengan pesan bahwa PPDB belum dibuka.
- Kirim formulir dengan isian wajib kosong: ditolak dengan pesan di isian yang kosong, dan pendaftaran tidak terkirim.

---

## G. Wali (portal)

### G1. Beranda dan perpindahan anak 📱

**Langkah**
1. Masuk sebagai `wali` dari ponsel (anak: Aisyah Putri Contoh dan Bima Saputra Contoh).
2. Lihat Beranda, lalu telusuri menu bawah (Beranda, Tagihan, Absensi, Rapor, PPDB, Akun). Menu Tagihan berangka, merah jika ada yang lewat jatuh tempo. Pindah anak dari Aisyah ke Bima di bagian atas.
3. Ulangi sebagai `wali01` (anak: Ahmad Fauzan Santoso dan Nadia Safitri Santoso) dan `wali09` (satu anak: Fathan Ramadhan Saputra).

**Seharusnya**
- Beranda menampilkan tagihan, kehadiran, tabungan, rapor, dan pengumuman anak.
- `wali` dan `wali01` punya dua anak, jadi anak dipilih di bagian atas. `wali09` hanya punya satu anak, jadi tidak ada pilihan anak.
- Tidak ada tulisan yang terpotong dan tombol cukup besar untuk jari.

### G2. Mengunggah bukti transfer 📱

**Langkah**
1. Masuk sebagai `wali07` (Nurul Kurniawan, anak Kenzo Putra Kurniawan). Buka Tagihan, tekan Unggah Bukti, lalu centang SPP Oktober 2026 dan SPP November 2026 (total Rp320.000).
2. Pilih satu foto bukti (gambar apa saja), lalu kirim.
3. Masuk sebagai `bendahara`, lalu sahkan bukti itu.

**Seharusnya**
- Pembayaran muncul dengan status Menunggu verifikasi, jumlah Rp320.000.
- Setelah Bendahara mengesahkan, status berubah menjadi Sah dan kedua SPP itu menjadi Lunas. SPP Desember 2026 tetap Belum dibayar.

**Versi gagal**
- Kirim tanpa memilih foto: ditolak dengan pesan.
- Pilih berkas yang bukan gambar atau PDF: ditolak.

### G3. Mengajukan izin atau sakit anak

**Langkah**
1. Masuk sebagai `wali`, buka Absensi, lalu ajukan izin sakit untuk `Aisyah Putri Contoh` pada Senin 14 Desember 2026.
2. Masuk sebagai `operator`, buka Pengajuan Izin, lalu proses pengajuan itu.
3. Masuk sebagai `guru` (wali kelas A1), lihat lonceng notifikasi.

**Seharusnya**
- Pengajuan muncul di daftar Pengajuan Izin untuk diproses Operator, dan `guru` (wali kelas A1) menerima notifikasi. Statusnya terlihat oleh `wali`, dan berubah setelah diproses.

### G4. Mengunduh rapor

Kerjakan setelah E1 (rapor `Bima Saputra Contoh` terbit).

**Langkah**
1. Masuk sebagai `wali`, pilih anak Bima Saputra Contoh, buka Rapor, lalu unduh PDF rapor yang sudah terbit.

**Seharusnya**
- PDF terunduh dan hanya rapor anak sendiri yang dapat dibuka.

**Versi gagal**
- Sebagai `wali09` (anak Fathan Ramadhan Saputra), tempel alamat unduhan rapor Bima yang disalin dari `wali`: ditolak.
- Rapor Aisyah (masih Draf) tidak muncul di daftar Rapor `wali`.

### G5. Wali tidak dapat masuk panel staf

**Langkah**
1. Sebagai `wali`, ketik `/staf` di alamat browser.

**Seharusnya**
- Sistem menolak dengan halaman "403 Forbidden". Panel staf tidak terbuka, dan wali tidak diarahkan otomatis ke portal (kembali lewat alamat portal atau tombol kembali).

---

## H. Calon wali: mendaftar PPDB

### H1. Mendaftar akun dan mengisi formulir 📱

**Langkah**
1. Dari landing page, tekan Isi Formulir Pendaftaran atau Daftar PPDB.
2. Isi nama `Dewi Anggraini` dan email Anda sendiri yang benar-benar dapat dibuka (pengiriman email lokal memakai SMTP sungguhan selama `MAIL_MAILER=smtp`; jika diubah ke `log`, tautan aktivasi ada di `storage/logs/laravel.log`), lalu kirim.
3. Buka tautan aktivasi dari email, buat kata sandi, lalu isi formulir pendaftaran anak sampai kirim: nama `Alesha Putri Anggraini`, perempuan, lahir `15-03-2022`, NIK `3215010101220004`. Isi semua isian bertanda * (termasuk NIK ayah dan ibu, Nomor KK, RT, dan RW); nilainya bebas.

**Seharusnya**
- Setelah mendaftar muncul pesan "Silakan cek email Anda".
- Setelah aktivasi, calon wali melihat tiga menu saja: Beranda, PPDB, dan Akun.
- Formulir dapat disimpan sebagai Draf dan dilanjutkan kemudian.

**Versi gagal**
- Daftar lagi dengan `calonwali6@mail.test` (akun yang sudah aktif): muncul "Email ini sudah punya akun. Silakan masuk." beserta tombol Masuk dan Lupa Kata Sandi, dan tidak dibuat akun kedua.
- Daftar lagi dengan email sendiri sebelum akunnya diaktifkan: muncul "Silakan cek email Anda", tetap tanpa akun kedua.
- Kirim formulir dengan isian wajib kosong: ditolak dengan pesan di isian itu.
- Saat periode PPDB ditutup, tombol Daftarkan Anak tidak tersedia.

---

## I. Landing page dan halaman publik

### I1. Landing page 💻 📱

**Langkah**
1. Tanpa masuk, buka alamat utama.
2. Gulir dari atas sampai kaki halaman. Perhatikan bagian Adab, peta, dan footer.
3. Tekan Buka Google Maps.

**Seharusnya**
- Semua bagian tampil rapi, gambar muncul, dan animasinya tidak tersendat.
- Ilustrasi bagian Adab tidak ambigu.
- Tombol Buka Google Maps tidak menutup peta.
- Daftar tautan di footer tersusun dalam beberapa kolom, tidak memanjang ke bawah.
- Mode gelap dapat dinyalakan dan semua teks tetap terbaca.

### I2. Berita

**Langkah**
1. Buka daftar berita, lalu satu berita.
2. Tekan Kembali ke Beranda.

**Seharusnya**
- Hanya berita yang sudah terbit tampil, yang terbaru di atas.

### I3. Halaman tidak ada

**Langkah**
1. Ketik alamat yang tidak ada, misalnya `/halaman-ngawur`.

**Seharusnya**
- Muncul halaman galat berbahasa Indonesia dengan tautan kembali, bukan tulisan teknis.

---

## J. Tampilan dan kenyamanan (semua peran)

### J1. Mode gelap dan terang 💻 📱

**Langkah**
1. Tekan tombol matahari atau bulan di bilah atas.
2. Buka beberapa halaman (Beranda, Murid, Tagihan).

**Seharusnya**
- Warna berganti rapi. Teks, tabel, dan tombol tetap terbaca di kedua mode.

### J2. Sidebar dan menu 💻 📱

**Langkah**
1. Ciutkan dan buka sidebar. Di ponsel, buka laci menu.

**Seharusnya**
- Jarak antarmenu cukup rapat tanpa harus menggulir jauh.
- Saat diciutkan, nama menu tampil sebagai tooltip saat disorot.
- Di kepala sidebar ada nama TELAGA dengan nama sekolah di bawahnya, dan baris itu hilang saat sidebar diciutkan.

### J2a. Footer dan judul tab 💻 📱

**Langkah**
1. Buka halaman yang pendek (misalnya Pengumuman yang masih kosong) dan halaman yang panjang (misalnya Murid), di panel staf dan di portal wali.
2. Perhatikan dasar halaman dan judul di tab browser.

**Seharusnya**
- Footer ada di dasar kartu konten, tidak di sidebar, dan menempel di dasar walau halamannya pendek. Di halaman panjang, footer ada setelah isi.
- Laptop: "© (tahun ini) RA Al Kautsar · TELAGA - Teknologi Layanan Akademik & Guru Al Kautsar. All Rights Reserved." Ponsel: hanya "© (tahun ini) RA Al Kautsar. All Rights Reserved."
- Judul tab berbentuk "Nama halaman · TELAGA RA Al Kautsar".
- Di portal wali, footer tidak tertutup menu bawah.

### J2b. Lencana tahun ajaran di bilah atas 💻 📱

**Langkah**
1. Masuk ke panel staf, lalu lihat bilah atas di sebelah kiri tombol mode terang dan gelap.
2. Perkecil jendela sampai selebar ponsel.
3. Keadaan tanpa tahun Aktif tidak dapat dibuat dari layar (tombol Aktifkan hanya memindahkan tahun Aktif ke tahun lain). Lewati langkah ini, atau minta Claude menyiapkan data uji tanpa tahun Aktif.

**Seharusnya**
- Laptop: lencana bertuliskan "TA 2026/2027 · Ganjil" (tahun dan semester mengikuti tanggal hari ini). Di luar tanggal semester, hanya "TA 2026/2027".
- Ponsel: hanya "2026/2027".
- Lencana hanya penunjuk. Mengkliknya tidak mengubah data yang tampil di halaman mana pun.
- Tanpa tahun Aktif: lencana berwarna peringatan bertuliskan "Belum ada tahun aktif". Admin, Operator, dan Kepala RA dapat mengkliknya untuk membuka halaman Tahun Ajaran, sedangkan peran lain hanya melihat tulisannya.

### J2c. Tombol halaman di ponsel 📱

**Langkah**
1. Masuk sebagai `operator` dari ponsel, buka rincian satu murid, lalu pendaftaran PPDB berstatus Dikirim.
2. Ketuk ⋯, lalu ketuk di luar daftarnya. Ketuk lagi dan pilih salah satu aksi.
3. Buka Profil, lalu ketuk Kelola Akun.

**Seharusnya**
- Tombol menempel di bawah layar, dan isi paling bawah serta footer tetap dapat digulir sampai terlihat.
- Murid menampilkan Ubah Biodata dan ⋯; pendaftaran menampilkan Terima Pendaftaran dan ⋯, dengan Tolak dan Batalkan merah di paling bawah daftar.
- Ketukan di luar daftar hanya menutupnya, dan aksi yang dipilih membuka jendela yang sama seperti di laptop.

### J3. Tabel kosong dan pemuatan

**Langkah**
1. Cari kata yang pasti tidak ada di daftar Murid.
2. Pindah antarhalaman beberapa kali, lalu muat ulang halaman.

**Seharusnya**
- Keadaan kosong memakai ikon yang jelas (bukan ikon tutup) dan teks yang ramah.
- Ikon pemuatan hilang sendiri setelah halaman selesai dan tidak tertinggal berputar. Jika pernah tertinggal, catat halaman dan langkahnya di `docs/notes.md`.
- Halaman tidak sempat tampil tanpa gaya (berantakan) lalu pulih sendiri hanya setelah dimuat ulang. Jika terjadi, catat halamannya.

### J4. Kolom unggah berkas

**Langkah**
1. Buka kolom unggah berkas di mana saja (misalnya foto di Isi Halaman).

**Seharusnya**
- Kolom unggah memakai ikon, tidak hanya tulisan.

---

## K. Alamat landing page dan sistem (setelah pemasangan)

Skenario ini hanya berlaku di produksi atau situs uji yang sudah memakai dua alamat: alamat utama untuk landing page dan alamat `telaga.` untuk sistem. Jika masih satu alamat, lewati bagian ini.

### K1. Alamat yang benar 💻

**Langkah**
1. Buka alamat utama. Tombol Masuk dan Daftar PPDB harus menuju alamat `telaga.`.
2. Buka alamat `telaga.` lalu halaman masuk. Tekan logo di kartu masuk.

**Seharusnya**
- Landing page hanya di alamat utama. Tombol Masuk dan Daftar PPDB membawa ke alamat `telaga.`.
- Logo di kartu masuk membawa kembali ke landing page.

### K2. Alamat yang salah dialihkan

**Langkah**
1. Ketik alamat utama diikuti `/login`.
2. Ketik alamat `telaga.` diikuti `/berita`.
3. Buka alamat `telaga.` tanpa tambahan apa pun, setelah keluar.

**Seharusnya**
- Langkah 1 dialihkan ke `telaga.<domain>/login`.
- Langkah 2 dialihkan ke `<domain>/berita`.
- Langkah 3 membuka halaman masuk. Jika sudah masuk, langsung ke Beranda.

### K3. Sesi tidak bocor ke landing page

**Langkah**
1. Masuk sebagai `operator` di alamat `telaga.`.
2. Buka alamat utama di tab lain.

**Seharusnya**
- Landing page tampil seperti pengunjung biasa. Sesi login hanya berlaku di alamat `telaga.`.

---

## Setelah selesai

1. Tulis semua temuan di `docs/notes.md` dengan format di atas.
2. Pemeriksaan akhir oleh Kepala RA dan 1–2 orang lain dilakukan di situs uji (Task P.6), memakai skenario yang sama.
