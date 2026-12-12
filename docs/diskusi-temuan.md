# Diskusi temuan pengujian

Pengelompokan temuan di `docs/notes.md` yang belum bertanda `[done]`, dibuat 2026-12-12 setelah pemilik projek menguji sampai poin C di `docs/skenario-uji.md`. Semua temuan terbuka untuk didiskusikan dulu sebelum dibuat rencananya. Angka dalam kurung adalah nomor baris di `docs/notes.md` (sebelum ada baris baru ditambahkan di atasnya).

Cara pakai: bahas satu kelompok per sesi sesuai urutan, catat keputusan di bagian Keputusan kelompok, lalu ubah Status. Semua kelompok sudah menjadi task di Tahap 12 `docs/tasks.md` (2026-12-12).

Saat dikerjakan: setiap task wajib ikut memperbarui dokumen yang terdampak, walau tidak disebut di keputusannya, yaitu `docs/alur-dan-aturan.md`, `docs/database.md`, `docs/ui-ux.md`, dan `docs/skenario-uji.md`, serta `docs/prd.md` dan `docs/arsitektur.md` jika terkait. Aturan lama diganti, bukan ditambah di sampingnya. Daftar dokumen yang diubah ditulis di spec task.

## Urutan, model, dan effort

| Urutan | Kelompok | Model dan effort | Alasan | Status |
|---|---|---|---|---|
| 1 | 6. Data dan kewajiban isian | Opus high | Berdampak ke banyak form, tabel, dan impor EMIS | Selesai dibahas 2026-12-12 |
| 2 | 8. Keamanan, email, koreksi skenario | Opus high untuk poin 43, Sonnet high untuk sisanya | Poin 43 menukar kemudahan dengan risiko enumerasi akun | Selesai dibahas 2026-12-12 (poin 43, 47, 76, 77) |
| 3 | 5. Alur PPDB dan portal wali | Opus high | Aturan bisnis, status, dan celah alur yang saling terkait | Selesai dibahas 2026-12-12 |
| 4 | 7. Preview dokumen dan keuangan | Sonnet high, Opus high untuk pola preview | Pola preview perlu desain yang menyeluruh | Selesai dibahas 2026-12-12 (57, 60, 62, 67, 78, 79) |
| 5 | 4. Diksi dan bahasa | Sonnet high | Menyisir teks dan menyusun usulan, keputusan di pemilik projek | Selesai dibahas 2026-12-12 (53, 54, 65, 83) |
| 6 | 3. Toolbar datatable | Sonnet high | Diskusi desain yang sempit | Selesai dibahas 2026-12-12 (50, 82) |
| 7 | 1 dan 2. Bug tampilan dan mobile | Sonnet medium atau high | Eksekusi, bukan diskusi. Dikerjakan setelah keputusan lain jelas | Menjadi task di Tahap 12 |

## Isi tiap kelompok

### 6. Data dan kewajiban isian
- Isian wajib di semua form, termasuk form tambah pegawai yang hanya mewajibkan nama (68) dan NIK ayah dan ibu yang tidak wajib (65). Perlu analisis seluruh form lalu usulan per field.
- Penyimpanan otomatis dengan capitalize each word (tempat lahir dan sejenisnya), dan field mana saja yang cocok (49).
- Hapus semua atribut NIP dan opsi PNS, pakai NUPTK saja (72). Perlu dicek di mana saja NIP muncul.
- Foto pegawai (73).
- Admin tidak bisa mengubah username di Manajemen Akun, sengaja atau tidak (71).
- Skenario C1: tab dengan angka merah belum menyebut isian wajib mana yang kosong (48).

### 8. Keamanan, email, dan koreksi skenario uji
- Sistem memberi tahu email terdaftar atau tidak di Lupa Kata Sandi (43). Bertentangan dengan skenario A3 dan pilihan keamanan sebelumnya.
- Desain email notifikasi: logo, tata letak (47).
- Unduhan GTK: tujuannya apa, dan Bendahara tidak ikut di lembar Tenaga Kependidikan. Bandingkan dengan `referensi/bug/daftar-gtk-2026-12-12.xlsx` dan pernyataan skenario C12 (76).
- Skenario C12 langkah 3 menyuruh operator membuka Jenis Surat dan rekap bulanan, padahal operator tidak punya akses. Yang salah skenarionya atau izinnya (77).

### 5. Alur PPDB dan portal wali
- Pendaftaran yang dibuka kembali atau diubah keputusannya tidak mengirim notifikasi ke akun orang tua. Cek dulu apakah bug atau masih di antrean (55).
- Dokumen berstatus Diterima kehilangan tombol verifikasi setelah keputusan diubah, dan pada status Perlu Perbaikan dokumen Diterima tidak bisa diunggah ulang (56).
- Foto anak saat daftar sebagai foto profil awal, dan foto resmi untuk rapor atau buku induk yang bisa ditambah sekolah (51).
- Berkas KK dan akta yang diunggah saat PPDB belum tampil di profil murid (52).
- Validasi tanggal lahir pendaftaran, batas hitungan mulai 1 Juli, bukan 2 Juli (64).
- Wali yang anaknya sudah Aktif tidak punya tombol Pendaftaran. Usulan: menu Pendaftaran permanen di menu bawah semua wali (63).
- Penanda jumlah di tab bawah portal wali, misalnya tagihan belum dibayar (66).

### 7. Preview dokumen dan keuangan
- Preview saat menyusun surat (78), isian template rapor (60), dan Isi Halaman landing page yang menunjukkan bagian mana yang sedang diisi (57). Usulan: satu pola preview untuk ketiganya.
- Filter atau tab tagihan lewat jatuh tempo (62).
- Bendahara tidak bisa memberi izin wali menunggak, padahal berhak (67).
- Dropdown di buat surat menampilkan daftar langsung, sedangkan dropdown lain harus dicari dulu. Cek semua field dropdown, putuskan seragam atau ada alasan (79).

### 4. Diksi dan bahasa
- Tombol "Buka Kembali" dan penjelasannya ("Pendaftaran kembali Dikirim. Keempat tagihan biaya penerimaan dibatalkan...") membingungkan. Usulan awal pemilik projek: "Ubah Keputusan" (53).
- Kalimat di tombol "Proses Penerimaan" sulit dipahami (54).
- Nama submenu "Tampilan Rapor" tidak sesuai isinya, yang hanya mengatur latar, watermark, dan logo (83).
- Label field tidak capitalize each word (65).
- Cara kerja: sisir semua teks sistem yang ambigu bagi orang awam, sajikan daftar "sekarang menjadi usulan", putuskan bersama.

### 3. Toolbar datatable
- Toolbar tergeser jadi dua baris dan search tidak bisa diklik, kemungkinan menabrak keluar kartu. Desain dibahas dulu, jangan langsung diubah. Tangkapan layar: `referensi/bug/Screenshot 2026-12-11 194049.jpg` (50).
- Halaman daftar isian: search dan filter menyatu dengan pill tab. Di Template Rapor dan Butir, posisi kiri sudah dipahami (82).

### 1 dan 2. Bug tampilan dan mobile
Bug (tanpa diskusi panjang, cukup konfirmasi cakupan):
- Footer formulir pendaftaran anak dari akun guru, cek halaman lain (45).
- Tombol tabrakan dengan tulisan, `Screenshot 2026-12-11 221041.jpg`, cek halaman lain (58).
- Tampilan tidak rapi, `Screenshot 2026-12-11 222403.jpg` dan `222422.jpg` (61).
- Paginasi: klik angka 4 tidak memunculkan angka berikutnya, dan yang tampil hanya halaman 6, bukan 5, 6, 7. `Screenshot 2026-12-12 093821.jpg` dan `093950.jpg` (80).
- Tombol Simpan dan Batal di sisi kiri pada sebagian form, harusnya kanan. Cek semua form (70).
- "Misalnya S.Pd." menjadi "Misalnya S. Pd." (69).
- Pesan validasi masih berbahasa Inggris di dialog ganti kata sandi, cek field lain (46).
- Opsi dropdown unduhan yang terpotong tidak punya tooltip saat di-hover, cek komponen sejenis di seluruh sistem (75).
- "Galat 404" muncul di jendela di atas halaman Periksa Pendaftaran (`/staf/ppdb/pendaftaran/22`, login admin) setelah mengklik baris tabel, `Screenshot 2026-12-12 134050.jpg`. Halamannya sendiri sudah terbuka, jadi diduga ada permintaan lanjutan yang gagal. Penyebab belum diperiksa (84).
- "Lupa Kata Sandi" di-center dan kalimat "Tulis email akun Anda..." dihapus (42).
- Latar air tidak muncul di halaman masuk saat di-serve lewat Apache (44).

Catatan sebelum memeriksa 44, 46, dan kotak cari (2026-12-12): selama `public/hot` ada dan server Vite jalan, halaman di `telaga.test` tidak memuat skrip sendiri karena diblokir CORS, sehingga kotak cari ikon tidak bisa diklik. Matikan `npm run dev` atau `composer dev` dan pastikan `public/hot` hilang, lalu uji ulang. Apakah 44 dan 46 juga disebabkan ini belum diperiksa.

Mobile (satu sapuan, audit dengan Playwright dulu):
- Tombol di atas halaman berantakan, `Screenshot 2026-12-12 090759.jpg`, `090829.jpg`, `095118.jpg`. Rancang ulang posisi tombol khusus mobile (74).
- Bagian Jelajahi di footer landing tidak dibagi dua kolom seperti di PC, `Screenshot 2026-12-11 222045.jpg` (59).
- Inspeksi semua halaman di mode mobile (81).

## Keputusan kelompok

Diisi saat kelompok dibahas.

### 6. Data dan kewajiban isian (2026-12-12)

**Isian murid dan orang tua**
- Patokannya: isian disimpan hanya jika ada di EMIS, buku induk, atau formulir PPDB. Yang masuk EMIS wajib diisi, kecuali yang jawabannya memang boleh kosong.
- Hasil pencocokan dengan `referensi/emis/laporan.md`, foto buku induk, dan `Formulir PPDB.pdf`: semua isian yang ada sekarang dibutuhkan paling sedikit satu dari ketiganya, jadi tidak ada yang dihapus. NIK ayah dan ibu tidak ada di buku induk dan formulir kertas, tetapi ada di EMIS (tab Data Orang Tua), jadi dipertahankan dan menjadi wajib.
- Formulir PPDB, tambahan yang wajib saat dikirim: NIK ayah dan ibu (hanya jika masih hidup), Nomor KK, RT, RW, serta tempat mengaji, metode, jilid, dan nama PAUD atau tempat les jika jawaban sebelumnya "sudah". Tetap opsional: penyakit dan kode pos (terisi otomatis).
- Data Tambahan di portal wali, tambahan yang wajib: nama kepala keluarga, cita-cita, hobi, kewarganegaraan dan domisili ayah dan ibu (bawaan WNI dan Dalam Negeri), serta semua data wali jika bagian wali muncul. Tetap opsional: nomor KIP, KKS, PKH, imunisasi, golongan darah, saudara tiri dan angkat, dan ciri khusus. Wajib di sini berarti pengingat tampil sampai lengkap, tidak memblokir portal (aturan lama tetap).
- Tambah Murid oleh staf: daftar wajibnya sama dengan formulir PPDB, ditambah tanggal aktif. Isian Data Tambahan (koordinat rumah, transportasi, dan lainnya) tidak menghalangi simpan, cukup dihitung di angka merah, karena biasanya diisi wali.
- Jumlah saudara kandung cukup ditanyakan sekali, di formulir PPDB (`jumlah_saudara`). Isian `saudara_kandung` di Data Tambahan dihapus, dan buku induk memakai `jumlah_saudara`.
- Ubah Murid: isian wajib yang sudah terisi tidak boleh dikosongkan, dan yang masih kosong tidak menghalangi simpan.
- NISN dan NIS tidak menghalangi simpan karena anak baru belum punya. NISN yang kosong tetap dihitung di angka merah dan Kelengkapan Data.
- Impor Excel tetap longgar.

**Isian lain**
- Pegawai, wajib: nama, jenis kelamin, NIK, tempat lahir, tanggal lahir, nomor HP, alamat, jabatan, status kepegawaian, dan pendidikan terakhir. Opsional: gelar, NUPTK, jurusan, mulai mengajar, sertifikasi, dan foto. Nomor HP pegawai berakun tersimpan di akunnya, jadi nomor HP di form akun staf juga wajib.
- Pengumuman: Tingkat, Kelas, atau Periode wajib sesuai sasarannya.
- Pengaturan: nama sekolah, NSM, NPSN, alamat, dan kota wajib.
- Transaksi kas: keterangan tetap opsional. Kalimat "mencatat ... keterangan" di alur 7 diperjelas.

**Huruf kapital otomatis**
- Dirapikan server saat disimpan menjadi huruf besar di awal setiap kata, termasuk dari impor Excel. Hanya untuk teks yang seluruhnya huruf kecil atau seluruhnya kapital. Tulisan campuran dibiarkan.
- Singkatan dijaga (RA, TK, SDN, PAUD, RT, RW, DKI, dan sejenisnya), dan "bin" serta "binti" tetap huruf kecil.
- Berlaku untuk nama orang, tempat lahir, alamat, jabatan, jurusan, pekerjaan lainnya, bahasa lainnya, tempat mengaji, dan nama sekolah atau PAUD. Tidak berlaku untuk email, username, gelar, nomor, nama bank, keterangan, alasan, dan catatan.

**NIP, PNS, dan NUPTK**
- NIP dihapus dari semua halaman, ekspor, isian surat, dan database. Isian surat "NIP" diganti "NUPTK".
- NUPTK harus tepat 16 angka.
- Status kepegawaian: PNS dan PPPK dihapus. Pilihannya menjadi GTY/PTY (Guru/Pegawai Tetap Yayasan), GTT/PTT (Guru/Pegawai Tidak Tetap), dan Lainnya. PNS di pekerjaan orang tua dan cita-cita anak tetap ada.

**Foto pegawai**
- Opsional dan privat, tampil di profil dan daftar pegawai, tidak tampil di landing page. Dipasang Operator atau Admin di halaman pegawai, atau oleh pegawai sendiri di halaman Profil.

**Username**
- Tetap hanya diganti pemiliknya. Di jendela Ubah akun, username ditampilkan terkunci dengan satu baris penjelasan singkat yang tidak mengganggu tata letak.

**Angka merah di profil murid**
- Tab yang punya isian wajib kosong menampilkan satu baris ringkas "Belum diisi: ..." di atas isinya, dan isian yang kosong bertanda merah "Belum diisi". Baris itu hilang jika sudah lengkap. Tab Orang Tua ikut dihitung.
- Harus tetap rapi di PC dan ponsel, diperiksa dengan Playwright di kedua ukuran.

### 8. Keamanan, email, dan koreksi skenario uji

**Pemberitahuan email terdaftar (43, 2026-12-12)**
- Lupa Kata Sandi memberi tahu apakah email terdaftar. Risiko orang luar mengecek pemilik akun diterima karena dibatasi Turnstile dan batas permintaan, dan yang terungkap hanya terdaftar atau tidak. Ini menggantikan aturan "pesan selalu sama" di alur 3.
- Pesan di layar:
  - Terdaftar: "Petunjuk sudah dikirim ke [email yang ditulis]. Periksa juga folder spam."
  - Tidak terdaftar: "Email ini belum terdaftar. Periksa ejaannya, atau hubungi sekolah jika lupa email yang dipakai." Formulir tetap terbuka.
  - Melewati batas: "Terlalu banyak permintaan. Coba lagi dalam [sisa waktu]." Sekarang layar tetap menulis petunjuk sudah dikirim, padahal emailnya tidak dikirim.
- Status akun (Belum aktif, nonaktif) dan nama tidak disebut di layar. Penjelasannya tetap lewat isi email seperti sekarang.
- Batas permintaan tetap 5 per email dan 20 per IP setiap jam. Percobaan dengan email yang tidak terdaftar ikut dihitung.
- Pendaftaran akun PPDB ikut disesuaikan: email milik akun Aktif langsung mendapat pesan "Email ini sudah punya akun. Silakan masuk." beserta tombol Masuk dan Lupa Kata Sandi. Email baru dan status lain tetap diarahkan mengecek email. Pesan melewati batas sama dengan di atas.
- Halaman Masuk tidak berubah: "Email/username atau kata sandi salah."
- Saat dikerjakan, sesuaikan juga alur 3 (Lupa kata sandi dan Penonaktifan), skenario uji A3 dan pendaftaran akun PPDB, serta `LupaKataSandiTest` dan tes pendaftaran akun PPDB.

**Desain email notifikasi (47, 2026-12-12)**
- Satu tampilan khusus untuk semua email, menggantikan tampilan bawaan Laravel.
- Kepala: logo dan nama sekolah di tengah (hanya nama jika logo belum diunggah). Isi: kartu putih di atas latar hijau muda, tombol berwarna utama sistem, tautan cadangan dalam teks kecil. Footer: nama dan alamat sekolah dari Pengaturan, serta "Email ini dikirim otomatis oleh [nama aplikasi]. Mohon tidak membalas email ini."
- Tampilan terang saja, tanpa mode gelap. Logo memakai alamat publik dari Pengaturan, dan baru dapat diperiksa di email sungguhan saat pemasangan (Task P.6).

**Unduhan GTK (76, 2026-12-12)**
- Tujuannya membantu Operator mengisi EMIS GTK, yang tidak punya formulir tambah atau ubah manual. Kolomnya mengikuti `Daftar_GTK` EMIS.
- Isi Excel dicocokkan dengan `referensi/bug/daftar-gtk-2026-12-12.xlsx`: pernyataan skenario C12 benar, dan "Bendahara Contoh" ada di lembar Tenaga Kependidikan. Tidak ada bug.
- Kolom NIP dihapus dari Excel Daftar GTK, mengikuti keputusan kelompok 6.
- Celah: pegawai tanpa akun selalu masuk lembar Tenaga Kependidikan walau jabatannya guru. Ditutup dengan isian **Fungsi** di data pegawai (Guru atau Tenaga Kependidikan, satu pilihan, wajib):
  - Akun berperan Guru atau Kepala RA: otomatis Guru dan terkunci, apa pun peran lainnya (Operator, Bendahara, dan seterusnya). Nilainya dibaca dari peran akun, tidak disimpan ganda, sehingga ikut berubah saat peran Guru dicabut atau ditambahkan.
  - Akun tanpa peran Guru (misalnya hanya Operator atau Bendahara): bawaannya Tenaga Kependidikan, boleh dipilih manual.
  - Pegawai tanpa akun: dipilih manual.
  - Tugas rangkapan (bendahara, sekretaris, dan sejenisnya) ditulis di Jabatan, yang tampil di kolom Tugas Excel.
  - Dampak: pilihan di form Tambah dan Ubah pegawai (bagian Jabatan), kolom dan filter di tabel Pegawai, rincian dan data lengkap pegawai, serta lembar di Excel Daftar GTK. Papan Data (satu lembar) dan absensi tidak berubah. Data lama diisi dari peran akunnya (Guru dan Kepala RA menjadi Guru, sisanya Tenaga Kependidikan), dan Operator dapat mengoreksinya.
  - Guru yang mengajar sebaiknya selalu diberi peran Guru, karena peran itu juga yang membuatnya wajib absen dan dapat mengisi rapor.

**Skenario C12 langkah 3 (77, 2026-12-12)**
- Izin operator sudah benar, yang salah skenarionya. Jenis Surat hanya untuk Admin (`surat.atur`), Rekap Bulanan hanya untuk Kepala RA (`absensi_pegawai.lihat`). Skenario sudah diperbaiki di `docs/skenario-uji.md` (langkah 3 sebagai `admin`, langkah 5 dibagi `operator` dan `kepala`), statusnya tetap `[done]`.

### 5. Alur PPDB dan portal wali (2026-12-12)

**Buka Kembali mengabari wali (55)**
- Bukan masalah antrean: aksi ini memang belum pernah mengirim kabar. Sekarang wali menerima notifikasi dan email berisi status terbaru, alasan, dan keterangan bahwa tagihan biaya penerimaan dibatalkan jika ada. Jendela aksinya memberi tahu Operator bahwa alasan dikirim ke wali.
- Buka Kembali ditolak jika ada bukti transfer biaya penerimaan yang masih menunggu verifikasi. Sebelumnya hanya pembayaran Sah yang diperiksa.
- Saat dikerjakan, tambahkan ke alur 5 (Email ke wali) dan tabel kejadian alur 12. Nama tombolnya diputuskan di kelompok 4.

**Verifikasi dan unggah ulang dokumen (56)**
- Jendela Minta Perbaikan memuat daftar centang "Dokumen yang harus diunggah ulang". Dokumen yang dicentang menjadi Ditolak sehingga wali dapat menggantinya, termasuk dokumen yang sebelumnya Diterima. Dokumen yang sudah Ditolak langsung tercentang.
- Minta Perbaikan tetap dapat ditekan saat Perlu perbaikan, untuk menambah dokumen atau catatan yang terlewat. Wali dikabari lagi.
- Dokumen yang sudah Diterima hanya menampilkan tombol Tolak, dan yang Ditolak hanya menampilkan tombol Terima.
- Terima dan Tolak per dokumen tetap hanya saat Dikirim. Saat Perlu perbaikan, tab Dokumen menjelaskan "Menunggu wali memperbaiki dan mengirim ulang."

**Foto anak (51)**
- Tetap satu foto seperti sekarang: foto PPDB menjadi foto profil, dan sekolah dapat menggantinya dengan foto resmi. Tidak ada foto resmi terpisah.
- Lembar buku induk cukup satu tempat foto, berisi foto profil. Tiga kotak foto 3x4 yang kosong dihapus.

**KK dan akta di profil murid (52)**
- Profil murid mendapat tab Dokumen. Yang melihat: Admin, Operator, Kepala RA, dan Bendahara, mengikuti izin PPDB. Guru tidak melihatnya.
- Murid lama yang tidak lewat PPDB: KK dan aktanya dapat diunggah Operator di tab itu, atau oleh wali di halaman Data Tambahan portal. Untuk wali sifatnya opsional, tanpa pengingat dan tanpa pemeriksaan Operator. Wali hanya dapat mengunggah selama dokumennya masih kosong. Setelah itu hanya Operator yang dapat menggantinya.

**Menu Pendaftaran permanen (63)**
- Semua wali mendapat menu ini di menu bawah, dengan nama "PPDB". Urutannya Beranda, Tagihan, Absensi, Rapor, PPDB, Akun. Calon wali memakai nama yang sama (Beranda, PPDB, Akun).
- Harus tetap rapi di ponsel 360 px dan 320 px.

**Penanda di menu bawah (66)**
- Hanya untuk hal yang perlu ditindak wali.
- Tagihan: jumlah tagihan belum lunas dari semua anak, kecuali yang buktinya sedang menunggu verifikasi. Warnanya kuning, atau merah jika ada yang lewat jatuh tempo.
- PPDB: jumlah pendaftaran Perlu perbaikan. Untuk calon wali, tagihan yang belum dibayar ikut dihitung karena mereka tidak punya menu Tagihan.

**Tanggal lahir (64)**
- Batas usia langsung diperiksa saat tanggal lahir diisi, tidak menunggu formulir dikirim. Server tetap memeriksa ulang saat dikirim.
- Dua patokan dari Kepala RA, keduanya dihitung per 30 Juni:
  - Termuda: anak harus sudah genap 6 tahun saat lulus, sehingga saat masuk minimal genap 4 tahun.
  - Tertua untuk mendaftar: sekitar 6 tahun 1 bulan, ditetapkan menjadi lahir paling awal 1 Juni.
- Rentang lahir untuk 2027/2028: **1 Juni 2021 sampai 30 Juni 2023**. Lahir 31 Mei 2021 atau sebelumnya ditolak karena terlalu tua, lahir 1 Juli 2023 atau sesudahnya ditolak karena terlalu muda. Rentang maju satu tahun setiap periode. Ini menggantikan batas "sampai 6 tahun 11 bulan" di alur 5.
- Usulan kelompok: lahir 1 Juni 2021 sampai 30 Juni 2022 ke Kelompok B, lahir 1 Juli 2022 sampai 30 Juni 2023 ke Kelompok A.
- Batas ini hanya untuk pendaftaran baru. Murid Kelompok A yang naik ke Kelompok B tidak diperiksa.
- Operator tetap bebas mengubah kelompok karena mungkin ada alasan khusus. Jika anak dipindah ke Kelompok B padahal belum genap 6 tahun saat lulus, sistem hanya memberi peringatan.
- Murid pindahan memakai rumus yang sama. Pengaturan "Batas usia Kelompok B (bulan)" dihapus.
- Saat dikerjakan, sesuaikan alur 4 (Tingkat) dan alur 5 (syarat usia), `SyaratUsiaPpdb`, kalimat di formulir dan portal, tanya jawab di landing page beserta seedernya, grafik usia pendaftar, skenario uji, dan tesnya.

### 7. Preview dokumen dan keuangan

**Pola umum pratinjau (2026-12-12)**
- Nama dan letaknya seragam: "Pratinjau". Di laptop berupa panel di kanan isian yang ikut bergulir dan dapat disembunyikan. Di ponsel berupa tombol yang membuka pratinjau satu layar penuh.
- Pratinjau tidak menyimpan apa pun, dan bertanda "belum disimpan" jika ada perubahan. Izinnya sama dengan halaman isiannya, diperiksa di server.
- Pengumuman tidak diberi pratinjau karena hanya teks pendek.

**Surat (78)**
- Berlaku di Buat Surat, Ubah Surat, dan template Jenis Surat. Panel menampilkan lembar surat (kop, isi, tempat tanda tangan) sebagai tampilan web, diperbarui sekitar satu detik setelah berhenti mengetik. Lembarnya tetap putih di mode gelap.
- Di Buat Surat, pratinjau muncul setelah jenis dan orangnya dipilih, sebelum Draf dibuat.
- Selalu bercap (DRAF, atau PRATINJAU untuk template), tanpa gambar tanda tangan dan stempel.
- Batas halaman di panel dapat sedikit berbeda dari PDF, jadi tombol Pratinjau PDF tetap ada untuk hasil persisnya.

**Rapor (60)**
- Lewat tombol, tidak langsung berubah, karena PDF rapor butuh sekitar 2 detik di komputer pengembang (surat sekitar 0,5 detik).
- Tombol "Lihat Contoh Rapor" di Template Rapor, Daftar Isian Rapor, Tampilan Rapor, dan Butir Hafalan (contoh rapor hafalan). PDF-nya memakai butir, daftar isian, latar, dan logo yang sedang berlaku pada tahun ajaran yang dipilih, dengan anak karangan. `ContohRapor` yang ada memakai butir bawaan, jadi perlu disesuaikan.
- Isi Rapor: tombol Unduh PDF menjadi "Pratinjau", yang menyimpan draf lebih dulu lalu membuka PDF. Untuk rapor yang tidak dapat diubah, tombolnya hanya membuka PDF.

**Isi Halaman landing page (57)**
- Panel menampilkan landing page asli. Saat tab dibuka, halaman bergulir ke bagiannya dan bagian itu diberi bingkai beserta namanya.
- Teks yang diketik langsung terlihat sebelum disimpan. Pengunjung tetap melihat isi yang tersimpan.
- Bagian yang masih kosong ditandai di tempatnya: "Belum tampil karena belum diisi." Tanda ini hanya ada di pratinjau.
- Tab dari 13 menjadi 10: Foto Pembuka, Karya Anak, dan Fakta Sekolah digabung ke Pembuka. "Judul Lain" menjadi "Berita, Galeri, dan Kaki Halaman".
- Catatan teknis: pratinjau dibuka lewat alamat sistem, bukan alamat landing page, karena keduanya beda host di produksi dan `X-Frame-Options: SAMEORIGIN` menolak bingkai lintas host.

**Berita**
- Form berita memakai pola yang sama dengan Isi Halaman: panel menampilkan halaman berita seperti yang dilihat pengunjung, termasuk saat masih Draf.

**Tagihan lewat jatuh tempo (62, 2026-12-12)**
- Sakelar "Tunggakan saja" sudah ada di filter Daftar Tagihan, tetapi tidak terlihat. Gantinya tab **Tunggakan** berjumlah, tepat setelah tab Semua, berisi tagihan yang lewat jatuh tempo dan belum lunas, yang paling lama di atas. Sakelar lama dihapus.
- Di semua tab, jatuh tempo yang sudah lewat dan belum lunas ditulis merah dengan keterangan "lewat N hari".

**Izin wali menunggak (67, 2026-12-12)**
- Bendahara ikut mendapat izin mengizinkan wali yang menunggak. Operator dan Kepala RA tetap. Keputusan pemilik projek, tidak perlu ditanyakan ke Kepala RA.
- Saat dikerjakan: peran bawaan beserta migrasi untuk data yang sudah ada, matriks izin alur 2, skenario uji C7 (sekarang menyatakan tombolnya tidak tampil bagi Bendahara), dan tesnya.

**Dropdown (79, 2026-12-12)**
- Semua dropdown panel staf langsung menampilkan daftar saat diklik. Isian yang datanya banyak (murid, pembayar, tagihan, akun, wali menunggak) menampilkan paling banyak 50 pilihan, dan mengetik tetap mencari seluruh data di server. Pilihan di luar 50 pertama harus tetap diterima saat disimpan (dites).
- Pengecualian, tetap diketik dengan teks petunjuk: desa (jika kecamatan belum dipilih) dan kabupaten se-Indonesia di Pengaturan.
- Semua dropdown panel staf memakai tampilan panel yang sama, bukan tampilan bawaan peramban. Daftar pendek yang tetap tidak perlu meminta ke server saat dibuka. Portal wali tetap memakai bawaan ponsel.
- Performa: daftar diambil hanya saat dropdown diklik, bukan saat halaman dibuka, jadi tambahannya satu permintaan per klik.
- Cacat yang ikut diperbaiki: saat daftar digulir, pilihan menyembul di atas kotak "Ketik untuk mencari". Penyebabnya `padding` pada `.fi-dropdown-panel` di tema panel (`resources/css/filament/staf/theme.css`).
- Daftar yang membuka ke atas karena ruang di bawah kurang dibiarkan.

### 4. Diksi dan bahasa

**Temuan (53, 54, 65, 83, 2026-12-12)**
- Tombol "Buka Kembali" di Periksa Pendaftaran menjadi "Ubah Keputusan". "Buka Kembali" di Tutup Buku dan Periode PPDB tetap. Penjelasan jendelanya:
  - Diterima: "Penerimaan ditarik dan pendaftaran kembali menunggu diperiksa. Tagihan biaya penerimaan dibatalkan dan data muridnya berstatus Keluar. Hanya bisa jika biaya penerimaan belum dibayar sama sekali. Alasan Anda dikirim ke wali."
  - Ditolak atau Dibatalkan: "Pendaftaran kembali ke keadaan sebelum keputusan. Jika keadaan itu memakai kursi, kuota harus masih ada. Alasan Anda dikirim ke wali."
- Tombol "Proses Penerimaan" menjadi "Terima Pendaftaran". Penjelasannya: "Anak diterima jika semua dokumen wajib sudah Diterima dan biaya pendaftaran sudah Lunas. Setelah itu anak tercatat sebagai calon murid, akun orang tua ditautkan ke anak, dan tagihan biaya penerimaan dibuat."
- Menu "Tampilan Rapor" menjadi "Latar dan Logo Rapor".
- Semua label isian, termasuk di portal wali, diawali huruf besar di tiap kata. Kata di, ke, dan, atau, yang, dari, dengan, untuk, dan per tetap kecil. Kalimat penjelasan tetap seperti kalimat biasa.

**Istilah yang diganti di semua teks (2026-12-12)**

| Sekarang | Menjadi |
|---|---|
| landing page, situs web, halaman depan | situs sekolah |
| menu Penagihan | Tagihan Massal |
| Posting, Diposting (setoran tabungan) | Terima Setoran, Diterima |
| tanggal mulai (keuangan); Catat Sebelum Tanggal Mulai | tanggal mulai pembukuan; Catat Pembayaran Lama |
| tanggal akhir hitung (rapor) | batas tanggal kehadiran |
| mengampu, diampu | mengajar, kelas Anda |
| pengecualian syarat bayar | dispensasi |
| pindaian surat | scan surat |
| saringan | filter |
| "Email dikirim lewat antrean" | "Email dikirim beberapa saat lagi" |
| baris pembalik | catatan koreksi |
| bilah atas, bilah alat | bagian atas layar, tombol di atas tabel |
| Sasaran | Penerima (pengumuman), Ditagihkan Kepada (tagihan) |

Tetap seperti sekarang: Log Aktivitas, tautkan dan tertaut, Galat, EMIS di teks untuk wali, Sah, Draf, Calon, Rekap, Tutup Buku, dan Dicicil.

**Jalur pemberitahuan (2026-12-12)**
- Teks yang menyebut wali diberi tahu selalu menyebut jalurnya (email, notifikasi portal, atau keduanya) sesuai yang benar-benar dikirim. "Ubah Keputusan": "Alasan Anda dikirim ke wali lewat email dan notifikasi portal."

**Kalimat yang diganti (2026-12-12)**

| Tempat | Teks baru |
|---|---|
| Tolak pendaftaran | Kuota yang tersedia dapat diberikan kepada pendaftar lain. Tagihan biaya pendaftaran yang belum dibayar akan dibatalkan. Biaya yang sudah dibayar tidak dikembalikan. Alasan penolakan akan dikirim ke wali lewat email dan notifikasi portal. |
| Batalkan pendaftaran | Gunakan pembatalan ini jika orang tua mengundurkan diri sebelum anak diterima atau jika biaya pendaftaran tidak dibayar hingga batas waktu. Tagihan yang belum dibayar akan dibatalkan. Alasan pembatalan akan dikirim ke wali lewat email dan notifikasi portal. |
| Betulkan Isian | Perubahan langsung tersimpan tanpa mengubah dokumen dan status pendaftaran. Wali akan menerima notifikasi portal berisi bagian yang diperbaiki beserta alasannya. |
| Tanggal Buka periode | Hanya keterangan. Periode baru dibuka lewat tombol Buka. |
| Ringankan Tunggakan | Potongan akan diterapkan mulai dari tagihan terbaru. Besarnya potongan dapat disesuaikan untuk setiap tagihan. Jika sisa tagihan menjadi nol, tagihan yang belum pernah dibayar akan dibatalkan, sedangkan tagihan yang sudah dicicil akan berstatus Lunas. Jumlah pembayaran yang sudah diterima tidak berubah. |
| Pengembalian | Jumlah pembayaran yang tercatat pada tagihan akan dikurangi sebesar uang yang dikembalikan. |
| Batalkan catatan kas | Catatan ini tidak dihapus, tetapi dibatalkan dengan membuat catatan koreksi. Tanggal koreksi mengikuti tanggal catatan semula, kecuali jika bulan tersebut sudah ditutup. Dalam hal itu, tanggal yang digunakan adalah hari ini. |
| Penerima Daftar Ulang | Penerima otomatis: murid Kelompok A, dan Kelompok B yang akan tinggal kelas, kecuali yang sudah ditagih. |
| Ubah status murid | Mulai Tanggal Keluar, murid tidak lagi menerima tagihan baru. Hari Terakhir di Kelas dapat berbeda dari tanggal keluar. Isi salah satu tanggal, dan tanggal lainnya akan terisi otomatis. |
| Tempatkan di Kelas | Jika murid sudah memiliki kelas, penempatan di kelas lama akan berakhir sehari sebelum tanggal yang Anda pilih. |
| Hapus penempatan | Gunakan hanya jika penempatan kelas tercatat secara keliru. Jika murid sebelumnya dipindahkan dari kelas lain, sistem akan mengembalikannya ke kelas tersebut. Tindakan ini dicatat dalam Log Aktivitas. |
| Jadwal Rapor | Kehadiran dan kelas di rapor mengikuti tanggal ini. Jika kosong, dipakai hari terakhir semester. |
| Grafik kemajuan rapor | Jumlah murid menurut status rapornya. Rapor hafalan tidak dihitung. |
| Terbitkan pengumuman | Pengumuman dikirim kepada wali yang tercantum sebagai penerima saat diterbitkan. Wali yang baru terdaftar setelah itu tidak akan menerima pengumuman tersebut. Pengumuman yang sudah diterbitkan hanya dapat ditarik, bukan dihapus. |
| Pengaturan, isian kosong | Jika isian dikosongkan, yang dipakai adalah nilai yang tampil samar di kotaknya. |
| Batas Email Massal | Email massal di atas batas ini dikirim besok, agar email penting tetap terkirim. |
| Isi Halaman | "Tulisan {kata} di judul diganti bergantian dengan kata-kata di bawah." dan "Kotak kegiatan dengan ikon". |

**Tata letak**
- Teks baru yang lebih panjang harus tetap rapi di PC dan ponsel, diperiksa dengan Playwright di kedua ukuran.
- Jendela konfirmasi yang penjelasannya beberapa kalimat (Tolak, Batalkan, Ringankan Tunggakan, Terbitkan pengumuman) disusun sebagai poin rata kiri, satu kalimat satu poin, seperti jendela aktivasi tahun ajaran.
- Teks di bawah isian paling banyak sekitar dua baris di PC.

**Jenis pendaftaran "Peralihan" (2026-12-12)**
- Diganti "Formulir Kertas" di semua teks, misalnya "Jenis: Formulir Kertas" dan isian "Pendaftar Formulir Kertas". Nilai di database tidak perlu berubah.

### 3. Toolbar datatable (50, 82, 2026-12-12)

Contoh interaktif yang disetujui: https://claude.ai/artifact/8JoDbJZTcRaSpZJjNgWmyG (pilihan "Satu baris"). Contoh itu tiruan, lebarnya hanya perkiraan.

**Penyebab**
- Tab, ikon, dan tombol tidak muat dalam satu baris, lalu terlipat. Ikon cari turun ke tepi kiri, padahal kotaknya melebar ke kiri, sehingga keluar kartu. Terukur di Pendaftaran pada 1536 px, di tabel lain mulai 1280 px ke bawah.
- Daftar Isian Rapor memakai mode `cari-tambah`, yang tidak dirancang untuk tabel bertab.

**Susunan**
- Bilah alat selalu satu baris. Daftar Isian Rapor mengikuti susunan tabel bertab lainnya. Template Rapor dan Butir tidak berubah.
- Kotak cari tetap ikon yang melebar, tetapi menempati ruang di baris itu (tidak melayang), sehingga tidak menabrak tab atau keluar kartu. Lebarnya 160 sampai 300 px. Berlaku juga untuk tabel tanpa tab. Tombol × menutupnya.
- Jika ruang kosong cukup, hanya kotak cari yang melebar. Jika tidak, tab ikut dilipat selama mencari dan kembali setelah kotak ditutup.
- Di ponsel, kotak cari yang terbuka mengambil seluruh baris.

**Urutan pelipatan** (langkah berikutnya hanya jika sebelumnya belum cukup)
1. Tombol kedua (misalnya "Izinkan Wali Menunggak") masuk ke menu ⋯.
2. Tab yang tidak muat masuk ke dropdown "Lainnya". Jika tab aktif ada di dalamnya, tombol dropdown menampilkan nama dan jumlahnya.
3. Jika satu tab pun tidak muat, semua tab menjadi satu dropdown berisi tab aktif.
4. Unduh masuk ke menu ⋯, lalu tombol utama menjadi ikon **+**.

Saat dikerjakan: lipatan dihitung dari lebar sebenarnya di peramban, diperiksa dengan Playwright di 1920, 1536, 1366, 1280, 1024, dan 390 px, serta `docs/ui-ux.md` bagian 2 (tab saringan dan tabel mode) diganti.

### 1 dan 2. Tombol halaman di ponsel (74, 2026-12-12)

Contoh interaktif: https://claude.ai/artifact/8JoDbJZTcRaSpZJjNgWmyG (artboard "Tombol di ponsel", pilihan "Bilah bawah").

- Berlaku di ponsel (di bawah 640 px) untuk tombol di atas halaman panel staf. Laptop tidak berubah. Tombol di atas tabel mengikuti keputusan kelompok 3, dan tombol Simpan di formulir tidak termasuk.
- Tombol pindah ke bilah yang menempel di bawah layar. Isi halaman dan footer tidak boleh tertutup olehnya.
- Tiga tombol atau lebih: satu tombol utama dan tombol ⋯. Aksi lain tampil sebagai daftar dari bawah layar, dengan aksi berbahaya (misalnya Tolak, Batalkan) berwarna merah di paling bawah.
- Satu atau dua tombol: selebar bilah, berdampingan bila teksnya pendek, bertumpuk bila panjang.
- Tanpa tombol utama (Profil akun): satu tombol "Kelola Akun" yang membuka daftar.
- Tombol utama: Periksa Pendaftaran "Terima Pendaftaran", Lihat Murid "Ubah Biodata", Lihat Pegawai "Ubah Pegawai". Halaman lain ditentukan saat dikerjakan menurut langkah berikutnya di status itu.
- Di halaman rincian, kartu kosong yang hanya berisi tombol dihilangkan.

Saat dikerjakan: semua halaman panel disapu ulang di lebar ponsel, termasuk halaman rincian di setiap status, lalu yang punya tombol di atas halaman memakai susunan ini. Yang terdata pada 2026-12-12 (belum semua status terperiksa): Periksa Pendaftaran, Lihat Murid, Lihat Pegawai, Profil, Tanda Tangan, Isi Rapor, Ubah Jenis Surat, Rekap Absensi Pegawai, Laporan Kas, Laporan Tabungan, Buku Induk, Isi Halaman, dan tiga halaman impor.
