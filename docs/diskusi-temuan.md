# Diskusi temuan pengujian

Pengelompokan temuan di `docs/notes.md` yang belum bertanda `[done]`. Semua temuan terbuka untuk didiskusikan dulu sebelum dibuat rencananya.
- Putaran 2 dibuat 2026-12-20 setelah pemilik projek menguji sampai D17 di `docs/skenario-uji.md`. Semua kelompoknya menjadi task di Tahap 14 `docs/tasks.md` (disusun 2026-12-21). Tinjauan daftar teks kelompok 20 masih berjalan dan dikerjakan di Task 14.32.
- Putaran 1 dibuat 2026-12-12 setelah pengujian sampai poin C. Semua kelompoknya sudah menjadi task di Tahap 12 `docs/tasks.md`.

Cara pakai: bahas satu kelompok per sesi sesuai urutan, catat keputusan di bagian Keputusan kelompok putarannya, lalu ubah Status. Sesi baru melanjutkan kelompok Putaran 2 berstatus "Belum dibahas" dengan urutan terkecil. Putaran 1 sudah selesai seluruhnya dan hanya menjadi rujukan keputusan lama.

Saat dikerjakan: setiap task wajib ikut memperbarui dokumen yang terdampak, walau tidak disebut di keputusannya, yaitu `docs/alur-dan-aturan.md`, `docs/database.md`, `docs/ui-ux.md`, dan `docs/skenario-uji.md`, serta `docs/prd.md` dan `docs/arsitektur.md` jika terkait. Aturan lama diganti, bukan ditambah di sampingnya. Daftar dokumen yang diubah ditulis di spec task.

Performa: setiap usulan, termasuk usulan pemilik projek, dinilai dampaknya ke performa sistem sebelum disetujui. Usulan yang menambah kueri, permintaan ke server, atau beban halaman secara berarti disebut terang-terangan beserta jalan keluarnya (permintaan pemilik projek, notes baris 121).

## Putaran 2 (2026-12-20)

Angka dalam kurung adalah nomor baris di `docs/notes.md` per 2026-12-20. Baris 86 sampai 88 sudah selesai di Tahap 13 dan tidak dikelompokkan. Baris 121 bukan temuan, melainkan aturan Performa di atas.

Beberapa temuan meninjau ulang keputusan putaran 1. Yang seperti itu ditandai "meninjau ulang" beserta kelompok asalnya, supaya keputusan lama diganti, bukan ditumpuk.

### Urutan, model, dan effort (putaran 2)

| Urutan | Kelompok | Model dan effort | Alasan | Status |
|---|---|---|---|---|
| 1 | 9. Keuangan: alur, tanggal, dan urutan data | Opus high | Menyentuh pembayaran Sah, catatan kas, tutup buku, dan laporan. Salah putus berarti koreksi data uang | Selesai dibahas 2026-12-20 |
| 2 | 10. Akun wali dan penautan | Opus high | Satu akun wali per murid mengubah relasi wali dan anak, impor, PPDB, dan portal | Selesai dibahas 2026-12-20 |
| 3 | 11. Aturan data murid | Opus high | Meninjau ulang keputusan kelompok 6 (isian wajib, NIS dan NISN, huruf kapital) | Selesai dibahas 2026-12-20 |
| 4 | 12. Absensi pegawai dan Guru Qiraati | Opus high untuk 102, 154, 187; Sonnet high sisanya | Aturan hitung telat dan penugasan memengaruhi rekap dan rapor | Selesai dibahas 2026-12-20 |
| 5 | 13. Tombol halaman, breadcrumb, dan toolbar | Opus high, contoh di artefak dulu | Berlaku di semua halaman, bersinggungan dengan keputusan kelompok 3 dan poin 74 | Selesai dibahas 2026-12-20 |
| 6 | 14. Portal wali dan pengumuman | Opus high, ide desain boleh minta Gemini | Rancang ulang menyeluruh, dan pemilik projek minta usulannya boleh ditolak | Selesai dibahas 2026-12-20 |
| 7 | 15. Profil murid dan pegawai | Sonnet high, Opus high untuk 110 | Sebagian besar tampilan. Poin 110 fitur baru di luar PRD | Selesai dibahas 2026-12-20 |
| 8 | 16. Ringkasan dan tampilan keuangan | Sonnet high, contoh di artefak | Tampilan, bukan aturan uang. Dibahas setelah kelompok 9 karena isinya bergantung pada keputusan urutan dan tutup buku | Selesai dibahas 2026-12-20 |
| 9 | 17. Komponen isian | Sonnet high, date picker lewat artefak | Menyisir semua form dan memilih satu pola per jenis isian | Selesai dibahas 2026-12-20 |
| 10 | 18. Situs sekolah, email, dan galeri | Sonnet high | Diskusi sempit | Selesai dibahas 2026-12-20 |
| 11 | 19. Surat dari Word | Opus high | Mengganti cara kerja fitur surat dan perlu uji kelayakan teknis. Boleh ditunda | Selesai dibahas 2026-12-21 |
| 12 | 20. Diksi dan bahasa | Sonnet high | Dimulai dari daftar semua teks, keputusan di pemilik projek. Dibahas terakhir karena kelompok lain dapat mengubah atau menambah teks | Aturan dan istilah selesai dibahas 2026-12-21. Pemilik projek masih meninjau daftar teks, hasilnya ditambahkan di bagian Keputusan kelompok 20 |
| - | 21. Bug | Sonnet high, Opus high untuk 147 | Tidak perlu diskusi, cukup konfirmasi cakupan. Boleh menjadi task kapan saja | Cakupan dan aturan notifikasi disetujui 2026-12-21. Poin 147 selesai 2026-12-21, sisanya menjadi Task 14.1 dan 14.2 |

### Isi tiap kelompok (putaran 2)

#### 9. Keuangan: alur, tanggal, dan urutan data
- Pembayaran yang dibayar lama tetapi baru diverifikasi tidak tampil di atas tab Sah atau Ditolak karena diurutkan menurut tanggal bayar. Usulan pemilik projek: kolom tanggal verifikasi, dan urutan menurut verifikasi terbaru. Pemilik projek minta usulan ini tidak langsung diiyakan (171).
- Catatan kas memakai tanggal bayar, sehingga pembayaran yang baru disahkan tidak terlihat di atas daftar. Masalahnya sama dengan 171 (172).
- Urutan bawaan Daftar Tagihan per tab: Semua dan Belum Dibayar menurut tagihan terbaru, Lunas menurut waktu lunas, Dibatalkan menurut waktu batal. Sisir dulu tabel lain yang logikanya mirip, sajikan daftarnya, lalu putuskan bersama (176).
- Tutup buku ditiadakan, karena Kepala RA tidak butuh laporan bulanan (192). Yang perlu dibahas: aturan koreksi transaksi Sah yang tanggalnya bergantung pada bulan tertutup, dan menu Buka Kembali bulan.
- Laporan keuangan per tahun, tahun ajaran, atau semester (191).
- Bayar tagihan dari tabungan diterima berapa pun saldonya, karena uangnya dipegang sekolah (185). Maksudnya perlu dipastikan dulu: boleh melebihi saldo, atau boleh membayar sebagian sebesar saldo.
- Akun kas pertama: tanggalnya terisi otomatis dengan tanggal mulai pembukuan, kalimat penjelasannya hanya tampil saat belum ada akun kas, dan tanggal akun berikutnya dibatasi di kalender dari tanggal mulai pembukuan sampai hari ini (179).
- Dugaan cacat dari Claude: mengubah akun kas paling awal bisa ditolak bila sudah ada akun lain yang tanggalnya lebih lambat, walau yang diubah hanya nama. Dibuktikan dulu dengan tes (180).
- SPP belum ditagih: kalimat tombol diganti (teks usulan di baris 175), dan petugas yang berwenang diberi tahu jika ada murid yang belum punya tagihan SPP bulan itu beserta namanya. Cek dulu apa yang sudah ada (175).
- Catat Pembayaran: setelah tagihan dicentang, Jumlah dan alokasi ke tagihan terisi otomatis sebesar tagihan yang dicentang (193).
- Tanda tangan dan logo kuitansi diunggah di mana (186). Pertanyaan, dijawab dari kode.

#### 10. Akun wali dan penautan
- Satu murid hanya tertaut ke satu akun wali, ayah atau ibu. Saat menautkan, pilihan murid hanya yang belum tertaut, dan tabel Murid punya filter murid tanpa akun wali (137).
- Penautan dapat dilakukan dari profil murid dan dari halaman akun wali (138).
- Profil murid menampilkan apakah sudah tertaut, beserta rincian akun walinya (136).
- Tambah akun wali dengan email yang sudah terdaftar langsung menautkan ke akun lama dan membuang nama serta nomor HP yang diketik. Pilihannya: email dicek langsung saat diketik seperti username, email terdaftar ditolak, atau diberi tahu dulu sebelum menautkan (133).
- Nomor HP wajib di form tambah akun, padahal menurut pemilik projek nomor HP milik data pegawai (118). Meninjau ulang keputusan kelompok 6 (nomor HP pegawai berakun tersimpan di akunnya).

#### 11. Aturan data murid
- NIS wajib untuk murid Aktif. NISN tetap dihitung, tetapi ditandai "menunggu EMIS" dengan warna lain, bukan merah, dan ada filter murid yang belum punya NISN (107). Meninjau ulang keputusan kelompok 6.
- Tambah Murid tidak memblokir simpan, sama seperti Ubah Murid, karena dipakai untuk murid lama dan sisanya dapat diisi wali (130). Meninjau ulang keputusan kelompok 6 yang menyamakan isian wajibnya dengan formulir PPDB.
- Tulisan campuran pada nama orang ("Budi santoso") ikut dirapikan, sedangkan "bin" dan "binti" tetap huruf kecil (126). Meninjau ulang keputusan kelompok 6 yang membiarkan tulisan campuran.
- Validasi "Anak Ke" terhadap "Jumlah Saudara Kandung" (144).
- Skenario C26 langkah 5: Salman Alfarisi (pindahan) tidak tampil di tabel. Diperiksa dulu sengaja atau luput (143).

#### 12. Absensi pegawai dan Guru Qiraati
- Telat dihitung jika lewat 15 menit dari jam masuk, dan pulang cepat jika lebih dari 15 menit sebelum jam pulang (102).
- Operator mencatat guru yang lupa absen tanpa mengisi jam, cukup hadir dan tepat waktu atau tidak. Kalimat di notes terpotong ("Biar isi"), perlu dilengkapi pemilik projek (154).
- Isian Urutan di jenis ketidakhadiran: apa gunanya. Usulan: dihapus, dan urutan mengikuti nama atau waktu dibuat (103).
- Peta OpenStreetMap untuk memilih koordinat titik lokasi absen, dan cek halaman lain yang butuh peta (100).
- Tampilan kalender untuk Belum Diisi dan Hari Libur, dan halaman lain yang cocok (101).
- Guru Qiraati boleh wali kelas atau guru pendamping, tetap satu orang per kelompok (187).
- Istilah "layar kartu" dibahas di kelompok 20 (105).

#### 13. Tombol halaman, breadcrumb, dan toolbar
- Tombol aksi halaman ditaruh di kartu breadcrumb. Usulannya dipindah ke kartu masing-masing atau ditata ulang, dengan contoh di artefak lebih dulu. Tangkapan layar: `Screenshot 2026-12-16 193657.jpg`, `193948.jpg`, `203227.jpg`, `2026-12-17 085602.jpg`, `085643.jpg`, `091824.jpg`, `091844.jpg` (98, 99, 108). Bersinggungan dengan keputusan poin 74 (bilah bawah di ponsel).
- Breadcrumb memuat tab asal yang dapat diklik, misalnya Beranda / PPDB / Pendaftaran / Perlu Perbaikan / nama pendaftar (161).
- Kotak cari mendorong ke kanan sehingga "Catat Pembayaran Lama" hilang, padahal menurut keputusan kelompok 3 tab yang harus dilipat. `Screenshot 2026-12-20 083124.jpg` (160).
- Kotak cari bergerak menyusut ke kanan setiap kali diketik (106).
- Keterangan "(.xlsx, Maksimal 5 MB, 500 Baris)" dipindah ke bawah tombol unggah (132).

#### 14. Portal wali dan pengumuman
- Rancang ulang portal wali. Di ponsel bilah atas dan bawah tetap, tetapi isinya diperbagus. Di PC menjadi dashboard seperti panel staf (151).
- Bilah bawah hilang dan bilah atas berubah di halaman formulir pendaftaran. `Screenshot 2026-12-18 153913.jpg`, `153932.jpg` (141).
- Halaman profil lengkap anak di portal: biodata, data orang tua, dan berkas pendaftaran (135).
- Pengumuman tidak masuk notifikasi saat terbit, menu Pengumuman tidak tampil sebelum ada pengumuman, dan tampilan kartunya perlu ditinjau. `Screenshot 2026-12-18 204008.jpg` (148).
- Daftar penerima yang sudah membaca pengumuman ikut menampilkan nama anak (150).
- Konfirmasi sebelum Keluar di portal wali (168).

#### 15. Profil murid dan pegawai
- Tab Tagihan di profil murid: riwayat tagihan dan pembayaran, untuk Admin, Operator, Bendahara, dan Kepala RA (127).
- Tabungan di profil murid: saldo dan mutasinya (183).
- Tab Dokumen diberi gambar kecil atau pratinjau (128).
- Guru hanya dapat mengunduh kolom tabel, padahal dapat membuka profil lengkap muridnya. Usulan: guru dapat mengunduh data lengkap murid yang boleh dilihatnya (109).
- Unduh profil satu murid atau satu pegawai sebagai PDF atau Word dengan tata letak mirip buku induk (110). Fitur baru, dibahas dulu terhadap `docs/prd.md`.
- Halaman Profil milik pegawai sendiri berbeda tata letak dari Lihat Pegawai. `telaga.test_staf_profil.png` (115).
- Kolom Foto disembunyikan secara bawaan di tabel Pegawai (158).
- Kelengkapan Data dirancang ulang karena informasinya terlalu banyak bagi guru. Dibahas bertahap dengan rancangan di artefak (129).

#### 16. Ringkasan dan tampilan keuangan
- Kartu ringkasan keuangan seperti `Screenshot 2026-12-20 093115.jpg`: saldo per akun, kas tunai, rekening, tabungan, uang masuk, dan uang keluar (165).
- Mutasi per akun kas, seperti mutasi rekening bank (167).
- Catatan kas sulit dibedakan antara uang masuk dan keluar karena warna hijau status Berlaku mendominasi (173).
- Total uang masuk dan keluar di Laporan Kas kurang jelas bedanya, terutama di mode gelap (189).
- Kolom "Cara" di tabel Pembayaran menjadi "Kanal" berisi Wali, Bendahara, Admin, dan seterusnya, tanpa kata "dicatat" atau "unggahan". Kolom Metode tampil secara bawaan (170).
- Ikon tabungan berbentuk babi diganti (190).

#### 17. Komponen isian
- Isian angka masih menerima huruf di peramban: Telepon, WA, NIK, Nomor KK, NISN, NIS, Nomor HP, RT, RW, dan nomor rekening. Sisir semua isian sejenis (96, 125, 166).
- Telepon dan WA yang sama: perlu tindakan apa (96).
- Pemisah ribuan di isian nominal (162), dan gulir mouse tidak mengubah nilai isian angka (177).
- Date picker di panel staf dan formulir PPDB berbeda. Pilihan bentuknya ditunjukkan dulu, lalu pemilik projek memilih. `Screenshot 2026-12-18 161032.jpg`, `161404.jpg` (119).
- Tanggal selesai tidak dapat dipilih sebelum tanggal mulai, langsung di peramban (120).
- Dropdown yang tampilannya belum seragam: panah mepet, sudut lancip, daftar keluar kotak. `Screenshot 2026-12-18 100917.jpg`, `100948.jpg` (124). Keputusan kelompok 7 (79) sudah menetapkan satu tampilan, jadi ini sisa yang belum ikut.
- Tombol × pada dropdown dihilangkan. `Screenshot 2026-12-16 193148.jpg` (97).
- Tempat lahir di formulir PPDB memakai isian ketik dengan saran, bukan dropdown biasa. `Screenshot 2026-12-18 154626.jpg` (142). Di form pegawai tidak ada saran kota sama sekali (157).

#### 18. Situs sekolah, email, dan galeri
- Bagian yang dikosongkan hilang dari situs sekolah, tetapi tata letak di sekitarnya tidak menyesuaikan (C5 langkah 6) (113).
- Daftar ilustrasi di Isi Halaman tidak dapat ditambah atau diubah. Bagaimana caranya jika ingin mengganti (114).
- Tanggal kegiatan di Galeri wajib diisi tetapi hanya tampil di tabel. Usulan: dihapus (153).
- Desain email diperbaiki dengan rancangan di artefak dulu, dan logo RA belum tampil (94). Keputusan kelompok 8 mencatat logo baru dapat diperiksa di email sungguhan saat pemasangan, jadi dicek dulu apakah itu penyebabnya.

#### 19. Surat dari Word
- Surat dibuat di Word dengan penanda untuk nomor surat serta tanda tangan dan stempel, lalu diunggah. Sistem mengisi nomor dan menempel gambar di penanda itu, lalu hanya mengurus nomor, pencatatan, dan arsip (152). Yang dibahas: kelayakan teknis (penanda di .docx, konversi ke PDF di hosting), nasib Jenis Surat dan template, serta keputusan pratinjau surat di kelompok 7.

#### 20. Diksi dan bahasa
- Daftar semua kalimat dan kata di sistem beserta tempatnya, peran yang melihatnya, dan langkah memunculkannya, agar pemilik projek dapat meninjau semuanya (182, 145).
- Koma: hapus koma sebelum "atau" dan "dan" kecuali dalam rincian tiga unsur atau lebih (93), serta koma janggal lain, misalnya "Hanya pemilik akun yang dapat menggantinya, lewat Profil." (116).
- Huruf kapital nama status di tengah kalimat (Disiapkan, Dibuka, Aktif, Diterima): perlu aturan baku yang mengacu KBBI (140, 145). "semester Ganjil" menjadi "Semester Ganjil" (122).
- Kalimat yang sudah diberi teks pengganti oleh pemilik projek: alasan kuota di Ubah Keputusan (111), ganti email akun (117), alokasi pembayaran ke tagihan (163), dan "Akun tidak boleh sama" (182).
- Kalimat yang perlu diparafrase: tempatkan kelas di impor murid (131), dan pilihan tahun ajaran di Periode PPDB (140).
- Istilah: "Selamat Datang di TELAGA" (91), "layar kartu" menjadi "absensi kartu" (105), tab "Periode" menjadi "Periode PPDB" (139), "Ubah Tingkat" menjadi "Ubah Kelompok" (146), "Ubah" di Manajemen Akun menjadi "Ubah Akun" (156), "Sifat" menjadi "Tipe" (169), "pembagian" menjadi "alokasi pembayaran" setelah semua pemakaiannya disisir (178), "Arah" menjadi "Arus Kas" (181), dan "titipan" menjadi "tabungan" (184).

#### 21. Bug
- Hitung mundur "Coba lagi dalam N detik" tidak berjalan sendiri. Cek semua hitung mundur (92).
- Notifikasi gagal tidak hilang sendiri, sedangkan notifikasi sukses hilang. Pastikan dulu apakah sengaja, lalu cek semua (95). `Screenshot 2026-12-16 182930.jpg`.
- Log aktivitas ubah akun tidak mencatat username (104).
- Tombol Pratinjau di laptop langsung membuka pratinjau satu layar penuh, padahal keputusan kelompok 7 berupa panel di kanan. Cek semua halaman berpratinjau. `Screenshot 2026-12-17 100212.jpg`, `100246.jpg` (112).
- Pilihan filter kelas di panel guru menampilkan semua kelas, bukan hanya kelas yang diajarnya. Batas datanya di server ikut diperiksa (123).
- Tombol salin tautan aktivasi tidak menyalin. Cek semua tombol salin. Dugaan awal: fitur salin peramban hanya berjalan di HTTPS atau localhost, sedangkan `telaga.test` memakai HTTP (134).
- Tooltip "Pengukuran Tumbuh Kembang" muncul di semua titik halaman sampai dimuat ulang, kadang tetap muncul di sidebar walau sudah dimuat ulang. Pernah muncul sebelumnya. `Screenshot 2026-12-18 165610.jpg` (147).
- Footer naik ke tengah halaman yang isinya pendek. `Screenshot 2026-12-18 203617.jpg`, `203632.jpg` (149).
- Tombol "Catat Ketidakhadiran" muncul dobel saat pindah tanggal. `Screenshot 2026-12-18 223223.jpg` (155).
- Pendaftaran kartu yang gagal bertuliskan "Absensi ditolak". `Screenshot 2026-12-18 225851.jpg` (159).
- Skenario D1 langkah 8: Sahkan di jendela kedua hanya memuat ulang halaman tanpa pesan penolakan. Pastikan juga kas tidak bertambah dua kali (164).
- Tooltip sakelar aktif atau nonaktif menampilkan keadaan, padahal seharusnya aksinya ("Aktifkan"). Cek semua sakelar. `Screenshot 2026-12-20 104437.jpg` (174).
- Template impor tunggakan tidak punya dropdown di sel, padahal disebut ada (188).

### Keputusan kelompok (putaran 2)

#### 9. Keuangan: alur, tanggal, dan urutan data (2026-12-20)

Rancangan tampilan 175 dan 186 yang disetujui: https://claude.ai/artifact/H4WpM1qwXWi7wUpjiWbjf7 (artboard Beranda Bendahara, Jendela Buat SPP Bulanan, dan Kuitansi elektronik). Artboard Tagihan Massal tidak dipakai.

**Urutan bawaan tabel bertab status (171, 176)**
- Aturan baku untuk semua tabel bertab status: tab antrean (Menunggu Verifikasi, Dikirim, Dicatat, Menunggu Persetujuan, dan sejenisnya) paling lama di atas. Tab status akhir (Sah, Lunas, Diterima, Ditolak, Dibatalkan, Terbit, Ditarik, dan sejenisnya) menurut waktu status itu tercapai, terbaru di atas. Tab Semua menurut waktu dibuat terbaru. Data yang waktunya sama diurutkan menurut nama.
- Tabel yang terdata 2026-12-20: Pembayaran, Daftar Tagihan, Pendaftaran PPDB, Setoran Tabungan, Pengembalian, Keringanan Murid, Pengajuan Izin wali, Pengajuan Ketidakhadiran, Surat, dan Pengumuman. Daftar lengkap tab beserta kolom waktunya disusun di spec. Tab yang sudah punya urutan khusus karena aturan bisnis (Tunggakan, Daftar Tunggu PPDB) tetap.
- Pembayaran: tanggal bayar tidak diganti, karena dipakai mencocokkan mutasi rekening. Tab Sah diurutkan menurut `sah_pada`, Ditolak menurut kolom baru `ditolak_pada`, Dibatalkan menurut `dibatalkan_pada`.
- Daftar Tagihan: Semua dan Belum Dibayar menurut waktu dibuat terbaru. Lunas menurut kolom baru `lunas_pada`, yang diisi saat hitung ulang tagihan sehingga mencakup lunas karena keringanan. Dibatalkan menurut `dibatalkan_pada`. Sebagian menurut waktu pembayaran Sah terakhir.
- Kolom waktu tambahan (misalnya Disahkan, Ditolak, Lunas, Dicatat) disembunyikan secara bawaan dan dapat dimunculkan lewat tombol kolom di atas tabel.
- Performa: setiap urutan baru diberi indeks (status, kolom waktu).

**Tanggal Catatan Kas (172)**
- Tanggal uang masuk tetap tanggal bayar, agar kas cocok dengan mutasi bank dan laporan per periode benar.
- Urutan bawaan Catatan Kas menjadi waktu dicatat terbaru, dengan kolom Dicatat (tersembunyi secara bawaan). Kolom Tanggal tetap dapat diurutkan. Urutan menurut tanggal dengan saldo berjalan menjadi tugas halaman Mutasi per Akun (kelompok 16, poin 167).

**Tutup buku dihapus (192)**
- Halaman Tutup Buku, Buka Kembali, peringatan sebelum tutup, butir tutup buku di Beranda Bendahara, izin `kas.tutup_buku`, tabel `tutup_buku`, dan semua pemeriksaan bulan tertutup di kas, tabungan, pembayaran, dan akun kas dihapus.
- Catatan baru boleh bertanggal dari tanggal mulai pembukuan sampai hari ini. Pembatalan selalu memakai tanggal catatan semula. Uang masuk dari pembayaran selalu memakai tanggal bayar.
- Pengganti fungsi pengamannya: Catatan Kas diurutkan menurut waktu dicatat sehingga catatan bertanggal mundur tetap terlihat di atas, dan semuanya tercatat di Log Aktivitas.
- Laporan per semester yang mungkin diminta Kepala RA dipenuhi lewat pilihan periode (191), tanpa tutup buku.

**Laporan per periode (191)**
- Laporan Kas dan Laporan Tabungan mendapat pilihan periode Bulan, Semester, Tahun Ajaran, dan Tahun (Januari sampai Desember). Isinya tetap: saldo awal periode, masuk dan keluar per kategori, titipan tabungan, dan saldo akhir. Untuk periode lebih dari sebulan, Excel diberi kolom per bulan.

**Bayar dari tabungan (185)**
- Tabungan boleh membayar sebagian sebesar saldo untuk semua jenis tagihan, termasuk yang tidak boleh dicicil. Sisanya dibayar wali seperti biasa (bagian dari wali tetap harus sama dengan sisa tagihan jika jenisnya tidak boleh dicicil). Saldo tabungan tetap tidak boleh kurang dari nol. Status Sebagian kini dapat terjadi pada jenis yang tidak boleh dicicil, dan aturan pembagian akhir tahun ikut memakai aturan ini.

**Akun kas (179, 180)**
- Saat belum ada akun kas, isian tanggal berupa pilihan bulan berlabel "Bulan Mulai Pembukuan" dengan penjelasan "Saldo awal dihitung per tanggal 1 bulan ini. Tanggal ini menjadi tanggal mulai pembukuan untuk semua akun." Tanggal mulai pembukuan tetap ditentukan oleh akun kas pertama, tidak disimpan di tempat lain.
- Akun berikutnya: tanggal terisi hari ini, kalender dibatasi dari tanggal mulai pembukuan sampai hari ini, tanpa kalimat penjelasan. Server menolak tanggal di masa depan.
- Cacat 180 dibuktikan dengan tes lalu diperbaiki: pemeriksaan tanggal hanya saat tanggal berubah, dan batasnya dihitung dari semua akun.

**SPP belum ditagih (175)**
- Teks jendela Buat SPP: "Tombol ini hanya membuat tagihan SPP untuk murid yang belum memiliki tagihan SPP pada bulan yang dipilih." Jendela menampilkan daftar murid yang akan ditagih setelah bulan dipilih.
- Peringatan murid yang belum punya SPP bulan ini hanya dipasang di Beranda Bendahara, menggantikan butir tutup buku, untuk akun berizin membuat tagihan. Halaman Tagihan Massal tidak diberi kotak peringatan. Butir berisi jumlah dan nama murid, dan saat diklik membuka jendela Buat SPP dengan bulan itu terpilih. Jika semua sudah ditagih, butir menampilkan "Lengkap".
- Butir dihitung setelah tanggal pembuatan SPP di Pengaturan lewat (sebelum itu yang diperiksa bulan lalu). Murid yang SPP-nya Dibatalkan dianggap sudah punya. Performa: satu kueri saat Beranda dibuka.

**Isi otomatis Catat Pembayaran (193)**
- Saat tagihan dicentang, Jumlah terisi total sisa tagihan yang dicentang dan setiap bagian terisi sebesar sisanya. Jika Jumlah dikecilkan, bagian dihitung ulang mulai dari tagihan paling lama. Berlaku juga di form unggah bukti wali dan Catat Pembayaran Lama.

**Kuitansi (186)**
- Logo kuitansi diambil dari Pengaturan → Logo Sekolah.
- Kuitansi menjadi kuitansi elektronik tanpa tanda tangan dan stempel, dan tanpa kalimat "sah tanpa tanda tangan". Ruang tanda tangan diganti kotak Pengesahan berisi nama Bendahara yang mengesahkan serta tanggal dan jam sah. Tanggal bayar dan tanggal disahkan sama-sama tercantum. Tampilannya mengikuti rancangan di artefak.

#### 10. Akun wali dan penautan (2026-12-20)

**Satu murid satu akun wali (137)**
- Satu murid hanya tertaut ke satu akun wali, ayah atau ibu. Satu akun tetap boleh tertaut ke beberapa anak. Tabel `wali_murid` diberi aturan unik pada `murid_id`. Ini menggantikan aturan "satu anak boleh tertaut ke beberapa akun wali" di alur 3.
- Akibat yang diterima: ayah dan ibu memakai satu login bersama, serta notifikasi dan email hanya sampai ke satu alamat.
- Saat menautkan, pilihan murid hanya yang belum tertaut. Tabel Murid mendapat filter "Belum punya akun wali" dan kolom Akun Wali (tersembunyi secara bawaan).
- Saran saudara: saat menautkan, sistem mencari saudara dengan Nomor KK yang sama. Jika saudaranya sudah tertaut, muncul keterangan "Saudaranya, [nama], tertaut ke akun [nama akun]" beserta tombol "Pakai akun ini". Performa: satu kueri saat jendela dibuka.
- Yang ikut disesuaikan: kalimat alur 6 tentang pembayaran wali lain dari anak yang sama, data uji yang menautkan ayah dan ibu sekaligus, skenario uji, dan tesnya.

**Akun wali di profil murid dan penautan dari dua tempat (136, 138)**
- Tab Orang Tua di profil murid diberi kartu Akun Wali di paling atas. Jika tertaut: nama, email, username, status, terakhir masuk, dan tautan ke halaman akunnya, dengan aksi Kirim Tautan Aktivasi, Salin Tautan, dan Lepas. Jika belum: "Belum punya akun wali" dan tombol Tautkan Akun Wali, yang cara kerjanya sama dengan Tambah Akun Wali.
- Isi kartu terlihat oleh pemegang izin akun wali (Operator, Admin, Kepala RA). Aksinya hanya untuk yang berizin mengelola akun wali. Guru tidak melihat kartu ini.
- Dari halaman Akun Wali, penautan tetap seperti sekarang, dengan pilihan murid yang dibatasi.

**Cek email langsung (133)**
- Berlaku di Tambah Akun Wali, Tautkan Akun Wali di profil murid, dan Tambah Akun staf. Email baru dicek setelah formatnya benar (`nama@domain.tld`), saat kotak ditinggalkan atau setelah berhenti mengetik. Format yang belum benar tidak dicek ke server.
- Jika email sudah terdaftar, kotak keterangan muncul tepat di bawah isian Email, misalnya "Email ini sudah dipakai akun Rina Marlina · Aktif · wali dari Aisyah". Isian Nama diganti data akun lama yang tidak dapat diubah di sini. Tombol simpan berubah menjadi "Tautkan ke Akun Ini" di form wali, atau "Tambahkan Peran ke Akun Ini" di form akun staf (misalnya wali murid yang menjadi guru, sesuai satu orang satu akun). Akun yang dinonaktifkan sekolah diberi tahu di kotak itu dan tidak dapat dipakai.
- Server memeriksa ulang saat simpan. Jika email baru saja dipakai akun lain, simpan ditolak dengan pesan, bukan ditautkan diam-diam.
- Performa: satu permintaan per pengecekan, hanya untuk staf berizin.

**Nomor HP tidak disimpan di akun (118)**
- Meninjau ulang keputusan kelompok 6. Kolom `akun.no_hp` dihapus, dan form akun (staf maupun wali, termasuk Admin pertama dan impor murid) tidak meminta nomor HP.
- Pegawai, berakun atau tidak: nomor HP di data pegawai dan wajib di sana. Akun staf yang belum terhubung ke data pegawai diarahkan ke Lengkapi Profil. Akun staf tanpa data pegawai (misalnya Admin teknis) tidak punya nomor HP.
- Wali: nomor HP diambil dari data orang tua murid yang tertaut (ibu, lalu ayah, lalu wali, urutan yang sudah dipakai sekarang). Kartu Akun Wali tidak menampilkan nomor HP karena sudah ada di tab Orang Tua. Calon wali yang formulirnya belum dikirim hanya dapat dihubungi lewat email, seperti sekarang.
- Yang ikut disesuaikan: aturan nomor HP di alur 3, kolom Nomor HP di tabel Akun Wali dan Manajemen Akun (dibaca dari sumber di atas), kolom Nomor HP Wali di impor murid, dan isian nomor HP saat menghubungkan akun ke pegawai.
- Impor murid: kolom Nomor HP Wali dihapus karena isinya tercakup Nomor HP Ayah dan Nomor HP Ibu, beserta aturan "baris berisi Email Wali tanpa Nomor HP Wali ditolak". Kolom Nama Wali dan Email Wali diganti judulnya menjadi Nama Akun Wali dan Email Akun Wali, agar tidak tertukar dengan data wali pengasuh.

**Nama tab Orang Tua/Wali**
- Tab "Orang Tua dan Wali" di profil murid dan di Periksa Pendaftaran PPDB diganti menjadi "Orang Tua/Wali". "Tab Orang Tua" di keputusan kelompok ini berarti tab tersebut.

#### 11. Aturan data murid (2026-12-20)

**NIS dan NISN (107)**
- Meninjau ulang keputusan kelompok 6. NIS wajib untuk murid Aktif dan dihitung merah di profil serta Kelengkapan Data. Murid Calon tidak dihitung karena NIS-nya belum terbit. NIS tetap tidak menghalangi simpan (lihat 130).
- NISN yang kosong tidak lagi merah dan tidak ikut angka merah tab. Isiannya ditandai "Menunggu EMIS" berwarna kuning.
- Filter "Belum punya NISN" ditambahkan di tabel Murid dan Kelengkapan Data.

**Tambah Murid tidak memblokir simpan (130)**
- Meninjau ulang keputusan kelompok 6 yang menyamakan isian wajib Tambah Murid dengan formulir PPDB. Isian minimum disamakan dengan impor Excel: Nama Lengkap, Jenis Kelamin, dan Tanggal Aktif. Isian wajib lain tidak menghalangi simpan dan langsung dihitung merah setelah disimpan, seperti Ubah Murid.
- Format tetap diperiksa jika diisi, misalnya NIK 16 angka dan NIK yang tidak boleh ganda.

**Huruf kapital per kata (126)**
- Meninjau ulang keputusan kelompok 6. Aturan huruf kapital otomatis berlaku per kata, bukan per teks: kata yang seluruhnya huruf kecil diberi huruf besar di awal ("Budi santoso" menjadi "Budi Santoso"), kata yang seluruhnya kapital dirapikan kecuali singkatan terdaftar, dan kata campuran ("McDonald") dibiarkan.
- Huruf setelah tanda hubung ikut besar ("al-fatih" menjadi "Al-Fatih"), huruf setelah apostrof tidak ("nur'aini" menjadi "Nur'aini"). "bin", "binti", dan "dan" tetap huruf kecil.
- Berlaku untuk semua isian di daftar huruf kapital otomatis (alur 4), termasuk dari impor. Data lama yang tidak diubah tetap tidak disentuh.

**Anak Ke dan Jumlah Saudara Kandung (144)**
- Jumlah Saudara Kandung berarti saudara tanpa menghitung anak itu. Anak Ke paling besar Jumlah Saudara Kandung + 1.
- Diperiksa langsung di peramban saat keduanya terisi dan diperiksa ulang di server, dengan pesan "Anak Ke paling besar [N], karena jumlah saudara kandung [M]." Di bawah Jumlah Saudara Kandung ditambah keterangan "Tidak termasuk anak ini."
- Berlaku di formulir PPDB, Tambah dan Ubah Murid, dan setiap form lain yang memuat kedua isian. Baris impor Excel yang bertentangan ditolak.

**Salman Alfarisi tidak tampil (143)**
- Tidak dikerjakan. Pemilik projek lupa menghapus poin ini. Penyebabnya saringan periode bawaan Pendaftaran, bukan data hilang.

#### 12. Absensi pegawai dan Guru Qiraati (2026-12-20)

**Toleransi telat dan pulang cepat (102)**
- Pengaturan Jam Kerja mendapat satu isian "Toleransi (menit)", bawaan 15, berlaku untuk telat dan pulang cepat.
- Nilainya disalin ke setiap baris `absensi_pegawai` saat baris dibuat (kolom baru), seperti jam resmi, sehingga mengubah toleransi tidak mengubah rekap bulan lalu. Baris yang sudah ada diisi 15.
- Contoh jam kerja 07.00–12.00: masuk 07.15 masih tepat waktu, 07.16 Terlambat. Pulang 11.45 tidak pulang cepat, 11.44 Pulang cepat. Perbandingan per menit.
- Jumlah menit telat dihitung dari jam resmi, bukan dari batas toleransi: masuk 07.20 tampil "Terlambat 20 menit" di layar kartu dan laporan.
- Berlaku untuk absen kartu, ponsel, dan koreksi. Performa: tanpa kueri tambahan.

**Koreksi tanpa mengetik jam (154)**
- Keadaan Hadir di jendela Koreksi diganti dua pilihan: **Datang** (Tepat waktu, bawaan, atau Terlambat) dan **Pulang** (Sesuai jam pulang, bawaan, Pulang cepat, atau Tidak absen pulang).
- Tepat waktu dan Sesuai jam pulang menyimpan jam resmi hari itu dengan metode koreksi. Kotak jam hanya muncul dan wajib untuk Terlambat dan Pulang cepat, agar Absen Saya dan laporan tidak menampilkan jam karangan.
- Jika pegawai sudah absen Masuk lewat kartu atau ponsel, jam masuk aslinya dipertahankan dan Operator cukup memilih bagian Pulang. Jika hari ini belum lewat jam pulang resmi, pilihan Sesuai jam pulang tidak tersedia (jam di masa depan tetap ditolak).
- Alasan tetap wajib, dan log tetap mencatat nilai lama dan baru.

**Koreksi massal (154)**
- Untuk kejadian yang menggagalkan absen banyak pegawai sekaligus, misalnya mati listrik, internet putus, atau HP absensi mati. Aksi "Tandai Hadir" di halaman Absensi Pegawai untuk beberapa pegawai pada satu tanggal, dengan satu alasan.
- Hasilnya sama dengan koreksi satu per satu memakai Tepat waktu dan Sesuai jam pulang. Pegawai yang sudah absen Masuk hanya dilengkapi Pulang-nya. Pegawai yang hari itu tercatat tidak hadir dengan keterangan tidak dapat dipilih.
- Pemegang izin koreksi tidak dapat memilih dirinya sendiri. Setiap pegawai dicatat terpisah di log. Performa: satu transaksi, sebanyak pegawai yang dipilih.

**Urutan jenis ketidakhadiran (103)**
- Isian dan kolom `urutan` dihapus. Kolom rekap dan pilihan dropdown mengikuti urutan dibuat: Sakit, Izin, Cuti melahirkan, Cuti kematian, lalu jenis baru di belakang.

**Peta pemilih koordinat (100)**
- Peta Leaflet dan OpenStreetMap yang sudah dipakai di Data Tambahan portal wali dipasang di:
  - Titik Absen: pin yang dapat digeser, lingkaran radius, dan tombol "Pakai Lokasi Saya".
  - Isi Halaman, lokasi peta situs sekolah: pin.
  - Tambah dan Ubah Murid di panel staf, koordinat rumah: peta yang sama dengan portal wali.
- Isian lintang dan bujur tetap ada dan ikut berubah saat pin digeser.
- Performa: skrip peta hanya dimuat di halaman itu, gambar peta diambil peramban dari OpenStreetMap, tanpa beban server.

**Tampilan kalender (101)**
- Hari Libur: kalender bulanan dengan blok libur. Klik tanggal untuk menambah libur di tanggal itu, klik blok untuk mengubahnya. Daftar tetap ada sebagai tampilan kedua (Kalender | Daftar).
- Belum Diisi: kalender bulanan berisi jumlah kelas yang belum diisi per hari. Klik tanggal menampilkan daftar kelasnya beserta tombol isi.
- Absen Saya dan rincian per pegawai di Rekap Absensi Pegawai juga memakai kalender bulanan. Absensi anak di portal wali dibahas di kelompok 14.
- Kalender dibuat sendiri dengan Blade dan Alpine, tanpa FullCalendar. Rancangannya ditunjukkan di artefak saat task dikerjakan. Performa: satu kueri per bulan yang dibuka.

**Guru Qiraati (187)**
- Tanda Guru Qiraati dapat dipasang pada wali kelas atau guru pendamping. Tetap satu Guru Qiraati per kelas pada satu tanggal, dan ia tetap tidak bertugas di kelas lain pada tahun ajaran itu.
- Tanpa perubahan database. Yang disesuaikan: `SimpanPenugasanGuru`, form Penugasan Guru, pesan "Tandai salah satu guru pendampingnya" di Pengisian Rapor hafalan, alur 9, `docs/database.md` kolom `guru_qiraati`, dan tesnya.
- Wali kelas yang sekaligus Guru Qiraati mengisi, mengajukan, dan menandatangani kedua rapor.

**Istilah "layar kartu" (105)**
- Dibahas di kelompok 20.

#### 13. Tombol halaman, breadcrumb, dan toolbar (2026-12-20)

Rancangan yang disetujui: https://claude.ai/artifact/WD8k7UxSVZtRpsJYGMq6nT (artboard A, Tanda Tangan & Stempel, dan Tab Keringanan). Artboard B dan baris "Usulan" di artboard Pembayaran tidak dipakai. Acuannya demo shadcn, yang kartu judulnya hanya berisi judul dan breadcrumb, sedangkan tombol ada di kartu isinya.

**Kartu judul tanpa tombol (98, 99, 108)**
- Di panel staf, kartu judul halaman hanya berisi judul di kiri dan breadcrumb di kanan. Tombol aksi halaman pindah ke kartu yang dikenai aksinya.
- Halaman rincian berkerangka profil (Periksa Pendaftaran, Lihat Murid, Lihat Pegawai, dan sejenisnya): tombol di kanan kartu profil. Paling banyak dua tombol terlihat, yaitu tombol utama dan satu tombol kedua yang paling sering dipakai. Sisanya di menu ⋯. Aksi berbahaya (Tolak, Batalkan, dan sejenisnya) selalu di menu ⋯, paling bawah, berwarna merah. Tombol utama mengikuti penanda `data-telaga-utama` yang sudah ada.
- Unggah Foto keluar dari deretan tombol. Foto diganti dengan mengeklik foto profil, yang menampilkan ikon kamera saat disorot.
- Judul halaman rincian muncul lagi (misalnya "Profil Murid", "Profil Pegawai", "Periksa Pendaftaran"). Breadcrumb diakhiri nama orangnya, tanpa "Lihat".
- Tanda Tangan & Stempel: tombol di kepala kartu masing-masing. Jika sudah ada gambar: Ganti dan ikon Hapus. Jika belum: tombol Unggah di tengah kartu.
- Tab Keringanan di profil murid (dan tab lain berisi tabel dengan tombol di kepala kartu): judul kartu, ikon cari, atur kolom, dan tombol digabung dalam satu baris bilah tabel. Baris yang hanya berisi kotak cari hilang.
- Halaman lain yang punya tombol di atas halaman (daftar keputusan 74: Profil, Isi Rapor, Ubah Jenis Surat, Rekap Absensi Pegawai, Laporan Kas, Laporan Tabungan, Buku Induk, Isi Halaman, tiga halaman impor) disapu, dan tombolnya dipindah ke kepala kartu yang dikenai.
- Ponsel: keputusan 74 tetap (bilah bawah). `resources/js/bilah-aksi.js` disesuaikan agar mengambil tombol dari kartu, bukan dari kepala halaman. Diperiksa dengan Playwright di PC dan ponsel.
- Bagian 2 `docs/ui-ux.md` (Kerangka profil dan Tombol halaman di ponsel) diganti.

**Urutan lipatan bilah tabel (160)**
- Tidak berubah. "Catat Pembayaran Lama" masuk ke menu ⋯ saat kotak cari dibuka sesuai urutan lipatan keputusan kelompok 3, bukan cacat.

**Breadcrumb dengan tab asal (161)**
- Halaman rincian yang dibuka dari tabel bertab memuat tab asal di breadcrumb, misalnya "Beranda / PPDB / Pendaftaran / Perlu Diperiksa / Kayla Maharani Siregar". Tab itu dapat diklik untuk kembali ke tabel dengan tab tersebut.
- Tab asal dibawa lewat tautan baris. Jika halaman dibuka dari notifikasi atau tautan langsung, tab diambil dari status datanya. Setelah aksi yang mengubah status, breadcrumb tetap menunjuk tab asal.
- Saat kembali, pencarian, filter, dan nomor halaman tabel dipulihkan seperti sebelum baris diklik.
- Berlaku untuk semua tabel bertab yang barisnya membuka halaman rincian. Performa: tanpa kueri tambahan.

**Kotak cari menyusut (106)**
- Cacat, diperbaiki langsung di task. Dugaan dari kode: saat hasil cari dimuat ulang, bilah diukur ulang dengan kotak cari dikecilkan sementara menjadi 160 px (`theme.css`, kelas `telaga-dt-ukur`), lalu beranimasi kembali ke 300 px. Dibuktikan dulu.

**Keterangan berkas impor (132)**
- "(.xlsx, maksimal 5 MB, 500 baris)" menjadi teks kecil di bawah tombol unggah di ketiga halaman impor.

#### 14. Portal wali dan pengumuman (2026-12-20)

Rancangan yang disetujui: baris "Revisi" di https://claude.ai/artifact/B3UxVWh1VrJyvd8JhTyyRN (Beranda ponsel, pemilih anak, Beranda PC), ditambah prototipe Gemini untuk halaman lain (`pengujian/desain-portal-gemini/*.html` beserta `catatan.md`, hanya di komputer pengembang karena `pengujian/` tidak masuk git; prompt: `docs/prompt/desain-portal-wali.md`). Baris pertama artefak (usulan awal Claude) tidak dipakai, kecuali yang disebut di bawah.

**Kerangka (151)**
- Ponsel dan PC memakai kode yang sama. Mulai 1024 px, menu bawah berubah menjadi sidebar kiri.
- Ponsel: bilah atas dan menu bawah tetap. Menu bawah tetap 6 butir (Beranda, Tagihan, Absensi, Rapor, PPDB, Akun), dan calon wali tetap 3 butir (Beranda, PPDB, Akun).
- PC, mengikuti Gemini: sidebar di atas latar krem, dan isi halaman di dalam kartu putih membulat seperti `/staf`. Sidebar berisi Beranda, Tagihan, Absensi, Rapor, Tabungan, Pengumuman, lalu PPDB dan Akun, dengan Keluar di paling bawah. Bilah atas isi berisi breadcrumb.
- Urutan tombol di kanan bilah atas, dari kiri ke kanan: mode gelap, lonceng notifikasi, pemilih anak di pojok paling kanan. Berlaku di ponsel dan PC. Tidak ada lencana tahun ajaran, dan tidak ada avatar wali.
- Footer tetap ada di semua halaman portal, memakai footer sistem yang sudah ada (`footer-sistem.blade.php`). PC memakai versi panjang (tahun, nama sekolah, nama dan kepanjangan aplikasi dari Pengaturan). Ponsel memakai versi pendek (tahun dan nama sekolah), letaknya di atas menu bawah dan tidak tertutup olehnya.

**Pemilih anak di bilah atas**
- Pil pemilih anak di atas halaman (Beranda, Absensi, Tagihan, Profil Anak) dihapus. Penggantinya chip anak aktif di pojok kanan atas: inisial dan nama depan di ponsel ("Aisyah ▾"), ditambah kelas di PC ("Aisyah · A1 ▾").
- Chip membuka daftar anak (inisial, nama lengkap, kelas, tanda anak aktif). Setiap baris punya tombol Profil yang membuka Profil Anak. Di ponsel berupa lembar dari bawah layar, di PC berupa menu kecil di bawah chip.
- Pindah anak tetap di halaman yang sama, dan datanya berganti ke anak yang dipilih.
- Anak aktif harus selalu terlihat. Judul halaman atau kartu yang isinya per anak menyebut nama anak, misalnya "Tagihan Aisyah" dan "Tagihan Aisyah Belum Dibayar".
- Wali dengan satu anak: chip tetap ada, menunya hanya Profil. Calon wali tanpa anak terdaftar: chip tidak tampil.
- Menu Profil Anak di sidebar PC dihapus karena sudah ada di chip.
- Performa: tanpa kueri tambahan, karena daftar anak sudah dimuat bilah atas untuk penanda menu.

**Kartu sambutan**
- Beranda wali dibuka dengan kartu sambutan beranimasi yang sama dengan panel staf (`sambutan.blade.php` dan `sambutan-ilustrasi.blade.php`). CSS-nya dipindah dari tema panel staf ke berkas yang dipakai bersama. Salam memakai nama depan wali tanpa Bu atau Pak, misalnya "Selamat pagi, Rina", ditulis seperti kalimat biasa (jenis kelamin tidak ditebak, keputusan pemilik projek 2026-12-23).
- Ponsel: versi pendek (sekitar 124 px), salam dan tanggal tanpa jam, sehingga kartu tagihan tetap terlihat tanpa menggulir. PC: ukuran penuh dengan jam berdetak.
- Mengikuti setelan kurangi gerakan. Tanpa pustaka atau kueri tambahan.

**Beranda**
- Urutan ponsel: kartu sambutan, kartu tagihan lengkung, grid 2×2 (Kehadiran, Saldo Tabungan, Rapor, Pengumuman belum dibaca), bagian Pengumuman Terbaru yang selalu tampil (dengan tampilan kosong jika belum ada pengumuman), pengingat Data Tambahan, lalu kartu Pendaftaran PPDB.
- Keterangan tunggakan di kartu tagihan berupa lencana berlatar terang, misalnya "Rp800.000 lewat jatuh tempo".
- Kartu Kehadiran menyebut hari yang belum diisi guru, misalnya "7 dari 14 hari, 1 sakit, 1 alpa, 5 belum diisi".
- PC: dua kolom. Kiri: kartu tagihan, lalu Pengumuman Terbaru. Kanan: grid 2×2, Data Tambahan, dan Pendaftaran PPDB. Tidak ada tabel tagihan di Beranda.

**Tagihan**
- Mengikuti Gemini: daftar kartu di ponsel, tabel di PC, dengan tab Semua, Belum Dibayar, Menunggu Verifikasi, dan Lunas beserta jumlahnya. Jatuh tempo yang lewat ditulis merah "lewat N hari". Ada riwayat pembayaran.
- Tidak ada tombol bayar per baris. Tetap satu tombol Unggah Bukti Transfer, dan pembayaran dialokasikan seperti sekarang.

**Absensi**
- Kalender bulanan (keputusan kelompok 12), mengikuti Gemini: warna dan huruf per status (H, S, I, A, Libur), hari belum diisi bergaris putus-putus bertanda "-", rekap lima kotak (Hadir, Sakit, Izin, Alpa, Belum). Mengetuk tanggal menyorotnya dan mengganti kartu keterangan di bawahnya.
- Riwayat pengajuan izin dan sakit beserta pembatalannya tetap ada. PC: kalender di kiri, rekap dan pengajuan di kanan.
- Performa: satu kueri absensi satu murid per bulan, ditambah hari libur bulan itu.

**Profil Anak (135)**
- Halaman baca saja dengan lima tab: Biodata, Orang Tua dan Wali, Keterangan Lain, Data Tambahan, dan Dokumen. Dibuka dari tombol Profil di pemilih anak. Ada keterangan "Hubungi sekolah untuk memperbaiki data". Data Tambahan tetap diubah wali di halamannya sendiri, lewat tombol Ubah Data Tambahan di tabnya.
- Dokumen (KK dan akta) dibuka lewat rute berkas privat, dengan pola pratinjau yang sama dengan keputusan 128 kelompok 15.
- PC: kartu Ayah dan Ibu berdampingan.

**Pengumuman (148, 150)**
- Saat pengumuman terbit, setiap wali penerima juga mendapat notifikasi "Pengumuman baru: [judul]", dikirim lewat antrean (sekitar 150 baris sekali terbit). Membuka pengumuman atau notifikasinya menandai keduanya terbaca. Ini mengganti aturan "pengumuman tanpa notifikasi" di alur 12.
- Halaman Pengumuman mengikuti Gemini: di PC daftar di kiri dan isi di kanan, di ponsel dari daftar langsung ke isi. Ada tab Semua, Belum Dibaca, dan Sudah Dibaca, tanda Baru dan Diperbarui, serta lampiran. Isi penuh diambil saat pengumuman diklik.
- Menu Pengumuman selalu ada di sidebar PC, dan kartu Pengumuman selalu ada di Beranda, walau belum ada pengumuman.
- Daftar pembaca di panel staf menampilkan anaknya: "Rina Marlina · wali Aisyah (A1)", hanya anak yang termasuk penerima pengumuman itu. Satu kueri tambahan.

**Akun dan Keluar (168)**
- Mengikuti Gemini: Data Akun (nama, email, username, nomor HP, status, dan keterangan "Nama dan nomor HP diubah oleh sekolah"), Anak Tertaut yang menaut ke Profil Anak, dan Keamanan (Ganti Username, Ubah Kata Sandi, Ganti Email, Keluar dari Semua Perangkat). PC: dua kolom.
- Tombol Keluar pindah dari bilah atas ke paling bawah halaman Akun (ponsel) dan paling bawah sidebar (PC), berwarna merah, dengan konfirmasi "Keluar dari TELAGA?": lembar dari bawah di ponsel, jendela di tengah di PC.

**Formulir PPDB di portal (141)**
- Wali yang sudah masuk membuka formulir di dalam kerangka portal. Bilah atasnya sama dengan halaman portal lain, menu PPDB aktif. Tautan "Kembali ke Daftar Pendaftaran", status Draf, dan penanda "Perubahan belum disimpan" ada di dalam isi halaman.
- Pil lompat bagian A sampai E di atas formulir.
- Bilah Simpan Draf dan Kirim Formulir menempel tepat di atas menu bawah di ponsel, dan di dasar kartu isi di PC, sehingga tidak pernah tertutup.
- Meninggalkan formulir dengan isian yang belum disimpan memunculkan dialog dengan tiga pilihan: Simpan Draf dan Lanjutkan (pilihan utama, memanggil simpan draf lalu pindah halaman), Tetap di Sini, dan Tinggalkan Tanpa Menyimpan.
- Tampilan formulir untuk Operator tidak berubah.

#### 15. Profil murid dan pegawai (2026-12-20)

**Tab Keuangan di profil murid (127, 183)**
- Satu tab baru, **Keuangan**, bukan dua tab. Isinya ringkasan (belum dibayar, lewat jatuh tempo, saldo tabungan), tabel Tagihan (jenis, periode, nominal, sisa, status), tabel Pembayaran (tanggal, kuitansi, jumlah, status), dan mutasi tabungan 20 terakhir dengan tautan "Lihat semua" ke halaman Saldo Tabungan. Tab Keringanan dipindah ke dalam tab ini jika teknisnya memungkinkan. Jika tidak, tetap tab sendiri.
- Yang melihat mengikuti izin yang ada: tagihan dan pembayaran untuk pemegang izin lihat tagihan atau pembayaran (Admin, Operator, Bendahara, Kepala RA). Tabungan untuk pemegang `tabungan.lihat`, dan wali kelas untuk murid kelasnya (`tabungan.lihat_kelas`, saldo saja sesuai labelnya). Guru tidak melihat tagihan.
- Performa: isi tab dimuat saat tab dibuka, sekitar 3 kueri, tiap tabel 10 baris per halaman. Mutasi memakai `BukuTabungan::riwayat()` yang sudah ada.

**Pratinjau dokumen (128)**
- Dokumen berupa gambar tampil sebagai gambar kecil, diklik untuk dibesarkan di jendela. PDF tampil sebagai kartu berikon PDF dengan ukurannya, dibuka di tab baru. Tidak ada gambar kecil halaman PDF, karena butuh Imagick atau Ghostscript di server.
- Gambar dimuat lazy, hanya saat tab Dokumen dibuka, lewat rute berkas privat yang sudah ada.

**Unduh data lengkap untuk guru (109)**
- Izin "Mengunduh data lengkap" (`ekspor.data_lengkap`) diberikan ke peran Guru secara bawaan. Isinya tetap terbatas pada tabel yang boleh dilihat guru, yaitu murid kelasnya. Menggantikan keputusan 2026-12-10 di matriks izin alur 1. Peran bawaan, migrasi untuk data yang sudah ada, skenario uji C3 langkah 1, dan tesnya disesuaikan.

**Unduh Biodata (110)**
- Fitur baru di luar PRD, disetujui pemilik projek. `docs/prd.md` ditambah.
- Murid: tombol **Unduh Biodata (PDF)** di profil murid. Tata letaknya memakai halaman profil buku induk (`SusunBukuInduk::profil()`), tanpa lembar rapor, dan namanya bukan "buku induk". Dibuat langsung saat diunduh, tanpa antrean.
- Pegawai: tombol yang sama di profil pegawai, dengan template baru bergaya sama, untuk berkas sekolah. Isinya identitas, kepegawaian, alamat dan kontak, serta foto.
- Tanpa versi Word.
- Yang boleh mengunduh: pemegang izin data lengkap yang boleh melihat orangnya. Pegawai juga boleh mengunduh biodatanya sendiri dari halaman Profil. Setiap unduhan dicatat di log, seperti unduhan buku induk.

**Halaman Profil milik sendiri (115)**
- Memakai kerangka profil yang sama dengan Lihat Pegawai: kepala berfoto, lalu tab Ringkasan, Identitas, serta Akun dan Absensi. Isinya baca saja, kecuali foto.
- Tombol Ganti Username, Ganti Kata Sandi, Ganti Email, dan Keluar dari Semua Perangkat pindah ke kartu Akun Masuk, mengikuti keputusan kelompok 13. Foto diganti dengan mengeklik foto.
- Akun yang belum punya data pegawai, misalnya Admin, hanya melihat tab Akun.

**Kolom Foto di tabel Pegawai (158)**
- Disembunyikan secara bawaan, tetap dapat dimunculkan lewat atur kolom.

**Kelengkapan Data (129)**
- Acuan tampilan: prototipe Gemini `pengujian/desain-portal-gemini/kelengkapan-data.html` beserta tangkapan layarnya (hanya di komputer pengembang). Artefak Claude https://claude.ai/artifact/TqBGc6PPf1FGWNwSMvDpCE tetap menjadi acuan tampilan wali kelas.
- Kartu judul mengikuti keputusan kelompok 13: judul di kiri, breadcrumb di kanan.
- Susunan dari atas: kartu kemajuan ("28 dari 37 murid Aktif" beserta bilah dan persennya, kotak Menunggu Sekolah dan Menunggu Wali), lalu daftar murid yang belum lengkap sebagai isi utama, lalu bagian lipat "Rincian per Isian". Tiga kartu angka lama dan tabel hitungan semua isian diganti.
- Di bawah kedua kotak ada satu baris kecil bahwa satu murid dapat masuk kedua kelompok, beserta jumlahnya, karena 6 + 8 tidak sama dengan 9.
- Warna: Menunggu Sekolah memakai hijau Telaga, Menunggu Wali memakai jingga. Tidak memakai biru, karena tidak ada di palet `docs/ui-ux.md`.
- Daftar murid: tab Semua, Menunggu Sekolah, dan Menunggu Wali, kotak cari, dan filter kelas (operator saja). Kolom: Murid (dengan "+N isian opsional kosong" di bawah nama), Kelas (operator saja), Isian Wajib Kosong, Belum Terisi, dan tombol Lengkapi yang membuka Ubah Murid. Diurutkan dari yang paling banyak isian wajib kosong.
- Kolom Belum Terisi memisahkan isian wajib menjadi baris "Diisi Sekolah" dan "Diisi Wali" (isian Data Tambahan yang dilengkapi wali lewat portal). Setiap baris paling banyak 3 isian, sisanya "+N lainnya" yang dapat dibuka dan diringkas lagi.
- NISN tetap dihitung sesuai keputusan kelompok 11, ditulis "NISN · menunggu EMIS" berwarna jingga, tidak merah. Murid yang hanya kurang NISN diurutkan paling bawah. Tidak ada kotak centang untuk mengecualikan NISN.
- Rincian per Isian tertutup secara bawaan, dan saat tertutup menampilkan jumlah isian yang masih kosong serta tiga isian yang paling banyak kosong. Saat dibuka, isinya hanya isian wajib yang masih kosong, dari yang paling banyak kosong, dengan kolom Isian, Kelompok, Diisi oleh, Kosong, dan Terisi. Mengklik satu baris menyaring tabel murid ke murid yang isian itu kosong (satu syarat tambahan di kueri tabel).
- Di ponsel, baris tabel menjadi kartu dengan tombol "Lengkapi Data Murid" selebar kartu.
- Wali kelas dapat membuka halaman ini untuk kelasnya sendiri: judul "Kelengkapan Data Kelas [kelas]", tanpa kolom dan filter kelas, dengan penjelasan "Dapat Anda lengkapi sendiri" dan "Ingatkan orang tua membuka portal". Guru pendamping tidak.
- **Izin baru**: wali kelas boleh mengubah biodata murid kelasnya sendiri (izin lingkup kelas, khusus wali kelas). Ubah status, NIS, penempatan kelas, foto, dan dokumen tetap hanya pemegang `murid.ubah`. Aturan isian Ubah Murid berlaku sama. Matriks izin alur 1, peran bawaan dan migrasinya, policy murid, skenario uji, dan tesnya disesuaikan.
- Performa: kueri sama dengan sekarang. Untuk wali kelas lebih ringan karena hanya satu kelas.

#### 16. Ringkasan dan tampilan keuangan (2026-12-20)

Rancangan yang disetujui: https://claude.ai/artifact/VeiLfPRXBNWhB2eFdbzWm8 (artboard Ringkasan Keuangan, Catatan Kas, Mutasi Akun, Laporan Kas, dan Kolom Kanal dan ikon tabungan). Permintaan pemilik projek atas rancangan itu: keterangan halaman hanya di kartu judul (kartu breadcrumb), dan kartu judul tidak berisi tombol apa pun, mengikuti keputusan kelompok 13.

**Kartu judul (berlaku untuk semua halaman di kelompok ini)**
- Kartu judul hanya berisi judul, keterangan singkat halaman di bawah judul, dan breadcrumb di kanan. Pilihan periode, tombol unduh, dan tombol mode pada artboard bukan bagian kartu judul. Pilihan periode dan filter berada di bilah alat kartu isinya, tombol unduh di bilah alat kartu tabel. Tombol Mode pada artboard hanya alat peraga rancangan dan tidak dibuat.
- Catatan penjelas di bawah tabel (misalnya soal lencana status) tidak dibuat di halaman. Penjelasan yang perlu dibaca pengguna ditulis sebagai keterangan di kartu judul.

**Halaman Ringkasan (165)**
- Halaman baru **Ringkasan** di cluster Kas, menjadi halaman pertama menu Keuangan, untuk pemegang izin `laporan_keuangan.lihat` (Admin, Bendahara, Kepala RA).
- Strip 5 kartu menyatu di atas, seperti demo shadcn: Uang Milik Sekolah (total saldo semua akun dikurangi saldo tabungan murid), Tabungan Murid, Uang Masuk (hijau, tanda +), Uang Keluar (merah, tanda −), dan Arus Kas Bersih (masuk dikurangi keluar). Pindah dana dan titipan tabungan tidak dihitung sebagai masuk atau keluar.
- Pilihan periode memakai pilihan yang sama dengan Laporan Kas (keputusan 191): Bulan, Semester, Tahun Ajaran, Tahun. Bawaannya bulan ini.
- Kartu Saldo per Akun Kas: tiap akun dengan ikon, jenis, bilah porsi, dan saldo. Baris akun membuka Mutasi Akun untuk akun itu. Di bawahnya tiga baris: total saldo semua akun, dikurangi saldo tabungan murid, dan uang milik sekolah.
- Kartu Perlu Ditindaklanjuti, tiap butir membuka halaman yang bersangkutan: bukti transfer menunggu verifikasi (membuka butir paling lama menunggu), tunggakan lewat jatuh tempo (jumlah murid dan nominal), setoran tabungan belum diterima, dan murid yang belum punya SPP bulan ini (butir yang sama dengan Beranda Bendahara, keputusan kelompok 9 poin 175). Setiap butir hanya tampil bagi akun yang berizin untuk halaman tujuannya. Jika semua SPP sudah ditagih, ditulis "Lengkap".
- Performa: satu kueri agregat per kartu, dihitung saat halaman dibuka, tanpa cache. Tidak ada kueri per baris.

**Strip kartu di Catatan Kas, Mutasi Akun, dan Laporan Kas (165, 167, 189)**
- Satu komponen Blade bersama untuk strip kartu menyatu. Dipakai di Ringkasan, Catatan Kas, Mutasi Akun, dan Laporan Kas.
- Catatan Kas: strip 4 kartu (Saldo Akhir, Uang Masuk, Uang Keluar, Selisih) mengikuti filter Akun dan Bulan pada tabel. Tanpa filter bulan, strip memakai seluruh catatan. Performa: satu kueri agregat yang memakai saringan tabel, tanpa memuat baris.

**Mutasi Akun (167)**
- Halaman baru di cluster Kas, setelah Catatan Kas. Filter: Akun Kas, Dari, dan Sampai (bawaan awal bulan ini sampai hari ini, tanggal dibatasi dari tanggal mulai pembukuan sampai hari ini).
- Strip 5 kartu: Saldo Awal, Uang Masuk, Uang Keluar, Pindah Dana Bersih (biru), dan Saldo Akhir. Tabel: Tanggal, Keterangan (baris kedua berisi rincian, misalnya nama murid dan nomor kuitansi), Masuk, Keluar, dan Saldo berjalan. Baris Saldo awal di atas dan Saldo akhir di bawah, dengan total masuk dan keluar periode.
- Urutan tetap tanggal naik, lalu waktu dicatat, agar saldo berjalan selalu benar. Pindah dana masuk dari akun lain tampil biru di kolom Masuk akun tujuan dan tercatat di kedua akun. Baris koreksi tampil sebagai baris tersendiri dengan tanda minus, sesuai aturan Catatan Kas.
- Tombol Unduh Excel dan Unduh PDF ada di bilah alat kartu tabel, bukan di kartu judul. Excel dan PDF memuat semua baris periode.
- Performa: saldo awal dari satu `SUM`, saldo berjalan lewat fungsi jendela SQL (`SUM() OVER`) yang dimulai dari saldo awal halaman, dan tabel dipaginasi.

**Catatan Kas: pembeda masuk dan keluar (173)**
- Penyebab: lencana hijau "Berlaku" di setiap baris. Lencana Status hanya muncul untuk **Dibatalkan** (abu-abu) dan **Koreksi** (kuning). Baris Berlaku tidak diberi lencana. Baris Dibatalkan diredam (transparan dan dicoret).
- Kolom Jenis berupa lencana berwarna dengan ikon panah: Uang masuk hijau (panah turun), Uang keluar merah (panah naik), Pindah dana biru, Titipan abu-abu.
- Kolom Masuk berteks hijau tebal dengan awalan +, Keluar berteks merah tebal dengan awalan −. Tanda dan ikon dipakai agar tidak bergantung warna saja. Titipan masuk dan keluar berwarna abu-abu dengan tanda yang sama, karena bukan uang sekolah. Baris koreksi memakai teks kuning dengan tanda minus pada kolom aslinya.
- Pindah dana: kolom Masuk dan Keluar dikosongkan, jumlahnya ditulis di baris kedua Keterangan ("Rp 3.000.000 · tidak dihitung masuk atau keluar"), dan kolom Akun berbentuk "Kas Tunai → Rekening BSI".

**Laporan Kas (189)**
- Tiga kartu di atas laporan: Uang Masuk (hijau, bergaris hijau), Uang Keluar (merah, bergaris merah), dan Selisih. Kartunya memakai komponen strip bersama.
- Baris Total uang masuk dan Total uang keluar berupa blok berlatar warna lembut (hijau dan merah), teks tebal dan lebih besar, dengan ikon panah dan tanda + atau −. Baris Saldo akhir berlatar abu-abu, berukuran paling besar.
- Kontras warna blok di mode gelap diperiksa dengan axe, karena keluhan pemilik projek ada di mode gelap. Isi dan Excel laporan tidak berubah.

**Kolom Kanal di tabel Pembayaran (170)**
- Kolom dan filter "Cara" menjadi **Kanal**. Nilainya: **Wali** (unggahan wali), **Bendahara**, **Operator**, atau **Admin** (peran pencatat, tanpa kata "dicatat" atau "unggahan"), **Tabungan** (dari tabungan), dan **Saldo Awal** (pembayaran lama). Tidak ada kolom database baru.
- Jika pencatat punya lebih dari satu peran, dipakai peran pertama dari urutan Bendahara, Operator, Admin. Kolom dapat diurutkan dan difilter.
- Kolom Metode tampil secara bawaan. Kolom Akun Kas tetap tersembunyi.
- Performa: peran pencatat dimuat sekaligus (eager load), tanpa kueri per baris. Kata "Cara" di tempat lain (ekspor, kuitansi, skenario uji) disapu saat dikerjakan.

**Ikon tabungan (190)**
- Ikon babi (`lucide-piggy-bank`) diganti **`lucide-hand-coins`** di semua tempat: cluster Tabungan, halaman Laporan Tabungan beserta tampilannya, kartu grafik dan aksi di halaman Penagihan, serta dokumen yang menyebutnya.

**Saat dikerjakan**
- Dokumen yang diperbarui: `docs/ui-ux.md` (menu Kas bertambah Ringkasan dan Mutasi Akun, komponen strip kartu, pola kartu judul), `docs/alur-dan-aturan.md` (istilah Kanal), `docs/skenario-uji.md`, dan `docs/tasks.md`.
- Menu Kas sesudah keputusan kelompok 9 menjadi Ringkasan, Catatan Kas, Mutasi Akun, Akun Kas, dan Kategori (Tutup Buku dihapus).
- Dikerjakan setelah task keuangan kelompok 9 dan perapian kartu judul kelompok 13, karena menyentuh halaman dan komponen yang sama. Tes: strip kartu (jumlah, pindah dana dan titipan tidak ikut), saldo berjalan Mutasi Akun termasuk koreksi dan pindah dana, urutan, izin, Kanal per peran pencatat, serta ikon.

#### 17. Komponen isian (2026-12-20)

Rancangan pemilih tanggal yang disetujui: https://claude.ai/artifact/DVfGeESR8sJ2G14Z6ESGaH (pilihan B, Kalender Telaga). Pilihan A (bawaan peramban) dan C (tiga pilihan hari, bulan, tahun) tidak dipakai.

**Pemilih tanggal (119, 120)**
- Satu komponen kalender Telaga untuk panel staf, portal wali, dan formulir PPDB, di mode terang dan gelap. Isian boleh diketik `dd/mm/yyyy` (garis miring muncul sendiri), ada ikon kalender, dan format yang salah ditolak dengan pesan Indonesia. Bulan dan tahun berupa pilihan, sehingga tanggal lahir lama dicapai dua ketukan. Pintasan bawah: Hari ini dan Hapus. Hari di luar batas (`minDate`, `maxDate`) diredam dan tidak dapat diklik.
- Di ponsel kalender muncul sebagai lembar dari bawah, bukan jendela mengambang.
- Isian tanggal bawaan peramban (`type="date"`) tidak dipakai lagi. Di panel staf, 27 pemakaian `DatePicker` Filament disamakan tampilannya. Cara pastinya (menyesuaikan gaya `DatePicker` Filament atau menggantinya dengan isian buatan sendiri) ditentukan saat dikerjakan, tetapi hasil akhirnya harus tampak sama di ketiga tempat.
- Tanggal selesai dibatasi dari tanggal mulai langsung di peramban, tanpa kirim data ke server: hari sebelum tanggal mulai diredam, dan jika tanggal mulai diubah melewati tanggal selesai, tanggal selesai dikosongkan. Berlaku untuk semua pasangan mulai–selesai (daftarnya disisir saat dikerjakan: hari libur, periode PPDB, tahun ajaran, ketidakhadiran, laporan per periode, dan sejenisnya). Server tetap memeriksa ulang.
- Performa: komponen dimuat sekali sebagai bagian dari skrip halaman, tanpa pustaka tambahan yang berat dan tanpa permintaan ke server saat memilih tanggal.

**Isian angka saja (96, 125, 166)**
- Untuk isian bertanda "angka saja", huruf tidak dapat diketik. Isi yang ditempel dibersihkan otomatis (`0812-3456` menjadi `08123456`), dan nol di depan dipertahankan. `inputmode="numeric"` tetap dipasang untuk papan ketik ponsel. Panjang minimum dan maksimum dari aturan yang sudah ada tetap berlaku dengan pesan Indonesia, dan server memeriksa ulang.
- Daftar awal: NIK, Nomor KK, NISN, NIS, Nomor HP, telepon dan WA, RT, RW, kode pos, dan nomor rekening. Daftar lengkap hasil sapuan semua form (panel staf, portal wali, PPDB, Pengaturan) ditulis di spec.
- Satu pola untuk dua tumpukan: komponen `x-isian` (portal dan PPDB) dan isian Filament (pembantu di `app/Filament/Support/`, seperti `ValidasiPeramban`).
- Telepon dan WA sama (96): tidak ada pemicu di sistem. Keduanya isian terpisah dan boleh sama. Tidak ada yang ditambah.

**Isian nominal rupiah (162, 177)**
- Semua isian rupiah, di panel staf, portal wali, dan PPDB, memakai kotak teks bertitik ribuan (`150.000`) tanpa tombol spinner. Nilai yang dikirim dan disimpan tetap bilangan bulat. Tampilannya sama dengan komponen `x-isian.nominal` yang sudah ada di portal wali (misalnya Unggah Bukti).
- Isian rupiah baru di portal wali wajib memakai komponen itu. Isian rupiah di panel staf (misalnya Catat Uang Masuk, Catat Pembayaran, dan isian Verifikasi Pembayaran) dipindah dari `TextInput` bertipe angka ke pembantu bersama di `app/Filament/Support/` yang memasang titik ribuan.
- Isian angka kecil lain yang masih bertipe `number` (kuota, jumlah, jam): spinner disembunyikan dan gulir mouse tidak mengubah nilainya, lewat satu aturan global (CSS dan JS). Tanpa beban tambahan.

**Dropdown seragam (97, 124)**
- Dropdown buatan sendiri di semua perangkat, termasuk ponsel, untuk komponen `x-isian.pilihan` dan `x-isian.pilihan-bank`. Tampilannya sama dengan dropdown Filament: sudut bulat, panah ada jarak dari tepi, daftar selebar kotak, membuka ke atas jika tidak muat di bawah, dan tidak keluar dari layar. Dapat dipakai dengan keyboard, dibaca pembaca layar (peran listbox), dan ada kotak cari untuk daftar panjang (bank, pekerjaan, kota).
- Tombol × dihapus di semua dropdown, di panel staf maupun portal. Isian opsional diberi baris pertama "Tidak dipilih" untuk mengosongkan pilihan.
- Semua dropdown disisir (portal, PPDB, panel staf) agar tidak ada lagi `<select>` bawaan peramban atau dropdown Filament yang tampil berbeda.

**Tempat lahir (142, 157)**
- Kotak ketik dengan saran buatan sendiri, bertampilan sama dengan dropdown lain, menggantikan `<datalist>` bawaan peramban. Mengetik menyaring kota. Kota lain (luar negeri atau kecamatan) tetap boleh diketik sendiri.
- Dipakai di semua isian Tempat Lahir: PPDB (anak dan orang tua), Data Tambahan wali, form Murid, dan form Pegawai. Ini menjawab 157: form Pegawai kini ikut memiliki saran kota.
- Performa: daftar kota diambil dari satu berkas statis yang disimpan peramban dan baru dimuat saat isian disentuh, bukan sekitar 500 `<option>` di setiap halaman PPDB seperti sekarang. Berkas dibuat dari data wilayah yang sudah ada.

**Saat dikerjakan**
- Dokumen yang diperbarui: `docs/ui-ux.md` (pola isian: tanggal, angka saja, nominal, dropdown, tempat lahir), `docs/skenario-uji.md`, dan `docs/tasks.md`. Aturan bisnis tidak berubah.
- Pemeriksaan wajib: tampilan semua isian baru di PC dan ponsel, mode terang dan gelap, dengan Playwright (Chromium, Firefox, WebKit), termasuk navigasi keyboard dan pembaca layar untuk dropdown dan kalender.
- Tes: pembersihan isian angka, pembatasan tanggal selesai, nominal bertitik tetap disimpan sebagai bilangan bulat, dan kolom opsional dapat dikosongkan.

#### 18. Situs sekolah, email, dan galeri (2026-12-20)

Rancangan email yang disetujui: https://claude.ai/artifact/5Jr9UjGvvZXJ7pNENcysYQ (versi kedua, sesudah penilaian Gemini atas versi pertama; enam catatan Gemini diperiksa terhadap kode dan dokumen, semuanya berlaku dan dimasukkan).

**Desain email notifikasi (94), meninjau ulang keputusan kelompok 8 poin 47**
- Penyebab logo tidak tampil: `Pengaturan::urlLogo()` hanya mengembalikan logo yang diunggah di Pengaturan, Logo Sekolah, dan di database lokal logo itu belum diunggah. Kop surat sudah memakai logo bawaan `public/images/logo-ra.png` sebagai cadangan, sedangkan email tidak. Perbaikannya: email memakai logo bawaan yang sama bila logo belum diunggah, lewat alamat mutlak dari `APP_URL`. Di lokal gambar baru terbuka bila `APP_URL` sama dengan alamat yang dipakai membuka situs (`telaga.test`), dan di hosting memakai alamat `https://`.
- Tata letak mengganti keputusan kelompok 8 (latar hijau muda, kepala hanya logo dan nama): kepala berupa pita hijau Telaga dengan logo di lingkaran putih, nama sekolah, dan subjudul "Sistem Administrasi Sekolah TELAGA" berwarna `#E6F2EF`. Isi berupa kartu putih. Tombol utama besar di tengah, dengan tautan cadangan di bawahnya dalam teks kecil yang dapat dipatahkan (`word-break`) agar token panjang tidak melebarkan email di ponsel.
- Warna mengikuti kertas hangat TELAGA, bukan hijau muda: latar luar `#FAF7F1`, kotak rincian `#F3EEE4`, garis `#E4DDCF`. Tampilan terang saja, tanpa mode gelap, seperti keputusan lama.
- Kotak rincian dipakai untuk email yang memuat data (misalnya Tagihan Baru dan pembayaran Sah atau Ditolak). Label di kiri, nilai di kanan dengan perataan atas, sehingga nama panjang tidak menempel ke label. Isi tiap email diatur saat dikerjakan.
- Sapaan seragam: "Assalamu'alaikum, [nama]" (sudah dipakai di kode notifikasi). Label "Username", bukan "Nama pengguna", sesuai halaman masuk. Judul memakai kapital di tiap kata sesuai `docs/ui-ux.md` bagian 4, misalnya "Tagihan Baru". Nominal ditulis `Rp250.000` tanpa spasi (`Rupiah::format`). Ini berlaku juga untuk rancangan kelompok 16, yang di artefaknya masih memakai spasi.
- Footer: nama dan alamat sekolah, satu baris bantuan "Butuh bantuan? Hubungi sekolah di WhatsApp [nomor]" dari Pengaturan (WhatsApp, atau telepon bila WhatsApp kosong, dan tanpa baris itu bila keduanya kosong), lalu "Email ini dikirim otomatis oleh TELAGA. Mohon tidak membalas email ini."
- Contoh email kedua di rancangan awal (pengingat jatuh tempo) bukan jenis email yang aktif di `docs/alur-dan-aturan.md` bagian 12, jadi diganti Tagihan Baru. Pengingat jatuh tempo tidak ditambah.
- Email baru tetap hanya dapat diperiksa di kotak surat sungguhan saat pemasangan (Task P.6). Di lokal, pemeriksaannya lewat `storage/logs/laravel.log`.

**Galeri tanpa tanggal kegiatan (153)**
- Tanggal kegiatan hanya dipakai untuk mengurutkan foto dan tampil di tabel. Landing page hanya menampilkan nama kegiatan. Kolom `tanggal_kegiatan` dihapus dari form unggah, tabel, tindakan hapus, dan database.
- Urutan galeri di landing page dan tabel menjadi waktu unggah terbaru, dan kolom tabel menjadi "Diunggah". Foto yang diunggah dalam satu kali unggahan tetap berurutan. Tanggal kegiatan foto yang sudah ada hilang, dan tidak memengaruhi apa pun yang tampil.
- Dokumen yang menyebut tanggal kegiatan (`docs/database.md`, `docs/alur-dan-aturan.md`, `docs/skenario-uji.md`) disesuaikan.

**Foto sendiri untuk kartu (114)**
- Kartu Pembiasaan Islami dan Fasilitas di Isi Halaman mendapat pilihan **Ilustrasi bawaan** atau **Foto sendiri**. Foto diunggah per kartu, dikecilkan dan dikompres saat diunggah, dengan batas ukuran dan jenis berkas seperti foto galeri, dan disimpan di folder publik situs. Kartu tanpa foto tetap memakai ilustrasi bawaan.
- Performa: gambar dimuat tertunda (`loading="lazy"`) dengan ukuran tetap supaya halaman tidak bergeser.
- Foto yang menampilkan wajah anak mengikuti kebijakan yang sama dengan Galeri (sekolah yang menentukan). Teks petunjuk di form mengingatkan hal ini.

**Kisi kartu menyesuaikan jumlah kartu (113)**
- Yang tidak menyesuaikan adalah kolom kisi kartu yang jumlahnya tetap (3 atau 4 kolom): bila kartu sedikit, kolom tersisa kosong dan kartu tidak terpusat. Gelombang pemisah dan menu atas sudah menyesuaikan sendiri.
- Perbaikan: semua bagian berkisi kartu (fakta, program kelas, kegiatan belajar, pembiasaan, fasilitas, karya murid, galeri) memakai kolom otomatis sesuai jumlah isi, dengan lebar kartu tetap dan baris yang tidak penuh terpusat. Untuk 1 atau 2 kartu, kartu tidak melebar memenuhi baris.
- Diperiksa dengan Playwright pada jumlah kartu 1, 2, 3, 4, dan jumlah maksimum di PC dan ponsel, termasuk di Pratinjau Isi Halaman.

**Saat dikerjakan**
- Dokumen yang diperbarui: `docs/ui-ux.md` (desain email dan kisi kartu landing), `docs/arsitektur.md` bagian 3 (email), `docs/database.md`, `docs/alur-dan-aturan.md`, `docs/skenario-uji.md`, dan `docs/tasks.md`.
- Tes: logo bawaan muncul di email saat logo belum diunggah, baris bantuan menurut Pengaturan, urutan galeri menurut waktu unggah, kartu dengan foto sendiri, dan batas jenis serta ukuran berkas.

#### 19. Surat dari Word (2026-12-21)

**Uji kelayakan teknis (2026-12-21)**
- Diuji dengan `TemplateProcessor` PhpWord 1.4 yang sudah terpasang (PHP murni, berjalan di shared hosting): surat uji bergaya Word dengan kop di header, nomor di tabel, dan penanda yang sengaja dipecah menjadi beberapa run seperti hasil Word. Hasilnya dirender dan dilihat sebagai gambar.
- Berhasil: penanda yang terpecah tetap terbaca, nomor terisi di isi dan header, gambar tanda tangan yang sudah digabung dengan stempel (GD) tertempel di tempat penanda, format surat lain tidak berubah, dan berkas hasil terbaca ulang.
- Batasan: format nomor mengikuti format huruf awal penanda. Berkas Word tidak dapat diubah menjadi PDF yang rapi di shared hosting tanpa LibreOffice (arsi 6). Penanda memakai bentuk `${…}` bawaan PhpWord, karena bentuk lain mudah rusak saat Word memecah teks.

**Cara kerja baru (152), hibrida**
- Jenis Surat (Admin): nama, kode jenis, sumber data (murid, pegawai, atau tanpa data), dan template Word opsional sebagai pengganti editor TipTap. Template dipakai untuk surat berulang (misalnya Surat Keterangan Aktif) dan boleh memuat penanda isian otomatis dari daftar isian yang sudah ada (`${nama_murid}`, `${nis}`, `${kelas}`, dan seterusnya). Sistem menyediakan contoh template dan daftar penanda dengan tombol salin.
- Buat Surat (Operator): jika jenisnya punya template, Operator memilih murid atau pegawai dan sistem membuat draf Word yang sudah terisi. Jika tidak, Operator mengunggah berkas Word buatannya sendiri.
- Penanda: `${nomor}` wajib. `${tanggal}` (diisi tanggal terbit, agar sesuai dengan bulan Romawi di nomor), `${ttd}` (tanda tangan dan stempel), `${nama_penanda}`, `${nuptk_penanda}`, dan `${jabatan_penanda}` (dari Pengaturan, sehingga template tidak diubah saat Kepala RA berganti) opsional. Berkas dengan penanda yang tidak dikenal, atau penanda isian murid atau pegawai yang tidak sesuai sumber data jenisnya, ditolak dengan menyebut penandanya.
- Draf: berkas dapat diunduh, diedit di Word, lalu diunggah ulang untuk menggantinya. Pratinjau lembar surat diganti daftar penanda yang ditemukan (Nomor, Tanda tangan, Tanggal, dan isian lain).
- Terbit: sistem mengisi nomor, tanggal, dan data penanda tangan, lalu menempel gambar tanda tangan Kepala RA yang digabung dengan stempel di `${ttd}` bila gambar yang cocok dengan penanda tangan sudah diunggah. Tanpa gambar yang cocok, penanda diganti ruang kosong untuk tanda tangan basah. Berkas terbit disimpan dan tidak dapat diubah.
- Unduhan dan arsip: surat diunduh sebagai Word. PDF dibuat Operator dari Word bila perlu. Scan atau PDF final tetap boleh diunggah ke arsip (tidak wajib).
- Tetap: aturan nomor surat, status Draf, Terbit, dan Dibatalkan, pembatalan beralasan, log, pencarian arsip, dan surat murid yang tampil di halaman murid.
- Dihapus: editor TipTap (`EditorSurat`), template HTML, kop dan blok tanda tangan buatan sistem untuk surat, pilihan kertas A4 atau F4 (diatur di Word), PDF surat, PDF bercap DRAF, dan pratinjau surat (keputusan kelompok 7 poin 78 untuk surat diganti). Kop dari Pengaturan tetap dipakai kuitansi, tanda terima, dan laporan.
- Tidak dipakai: layanan konversi PDF di luar (data murid keluar ke pihak ketiga dan berbiaya) dan pindah ke VPS.

**Keamanan dan performa**
- Hanya `.docx` sampai 5 MB. `.doc` dan `.docm` (bermakro) ditolak, berkas berisi `vbaProject.bin` ditolak, dan jumlah serta ukuran isi zip setelah dibuka dibatasi agar tidak membengkak. Berkas disimpan privat dan diunduh lewat aplikasi dengan pemeriksaan izin.
- Pengisian penanda berlangsung di memori, kurang dari satu detik per surat, tanpa antrean dan tanpa layanan luar.

**Saat dikerjakan**
- Task Sulit (Opus high). Spec ditunjukkan ke pemilik projek dan disetujui sebelum coding.
- Sistem belum dipakai, jadi data surat lama tidak dipindahkan. Kolom HTML template dan isi surat diganti kolom berkas.
- Dokumen yang diperbarui: `docs/alur-dan-aturan.md` bagian 11, `docs/arsitektur.md` bagian 6 (Template surat dan tabel PDF lain), `docs/database.md` (`jenis_surat`, `surat`), `docs/ui-ux.md` (halaman Jenis Surat, Buat Surat, dan pratinjau), `docs/skenario-uji.md`, dan `docs/tasks.md`.
- Tes: penanda terpecah tetap terbaca, `${nomor}` wajib, penanda tak dikenal dan penanda tak sesuai sumber data ditolak, isian otomatis terisi dari murid atau pegawai, gambar hanya tertempel saat terbit dan bila cocok dengan penanda tangan, berkas terbit tidak berubah, penolakan `.docm` dan berkas zip yang membengkak, dan izin unduhan.

#### 20. Diksi dan bahasa (2026-12-21)

Daftar semua teks sistem (7.303 baris, sekitar 5.200 teks berbeda, dengan jenis, area, menu, peran, dan `file:baris`) dibuat 2026-12-21 sebagai artefak: https://claude.ai/artifact/QKwD3NkSGQU9heLKDuFfSo. Daftar itu turunan dari kode dan tidak disimpan di git. Pemilik projek meninjaunya dan mengirim perbaikan lewat tombol Perbaiki lalu Salin semua perbaikan. Perbaikan itu ditambahkan ke bagian ini sebagai tabel "sekarang menjadi", lalu dikerjakan bersama keputusan di bawah. Skrip pembuat daftar ada di scratchpad sesi dan dapat dijalankan ulang sebelum task dikerjakan, agar daftar mengikuti kode terbaru.

**Aturan koma (93, 116)**
- Koma sebelum "atau" dan "dan" dihapus, kecuali dalam rincian tiga unsur atau lebih ("a, b, dan c"). Hasil sapuan: 53 kalimat.
- Koma dihapus sebelum frasa pendek di akhir kalimat ("…lewat Profil") dan sebelum anak kalimat di akhir yang diawali jika, bila, karena, atau agar.
- Koma tetap ada sebelum "tetapi", "sedangkan", dan "sehingga", setelah keterangan atau anak kalimat di awal, dan di antara unsur rincian.

**Huruf kapital nama status (122, 140, 145)**
- Di dalam kalimat, nama status ditulis huruf kecil sesuai KBBI: "murid aktif", "periode yang sedang dibuka" (hasil sapuan: 155 kalimat). Huruf kapital tetap dipakai untuk label, lencana status, tab, dan tombol, serta nama halaman atau menu yang disebut ("lewat Profil", "halaman Jadwal Rapor").
- Pengecualian: "Semester Ganjil" dan "Semester Genap" ditulis kapital di tengah kalimat karena dianggap nama semester resmi.

**Kalimat pengganti (111, 117, 163, 182)**
| Tempat | Teks baru |
|---|---|
| Ubah Keputusan, penjelasan jendela (111) | Jika status sebelumnya menggunakan kuota, kuota harus masih tersedia. |
| Ubah email akun, penjelasan (117) | Mengganti email akun yang sudah aktif akan membuat akun itu belum aktif kembali sampai email baru diaktivasi. Tautan aktivasi akan dikirim ke alamat email baru. |
| Verifikasi dan Catat Pembayaran, bagian alokasi (163) | Judul "Alokasi Pembayaran ke Tagihan". Penjelasan: "Sistem menyarankan alokasi pembayaran berdasarkan tagihan terlama. Anda dapat mengubah alokasi sebelum mengesahkan. Total alokasi harus sama dengan nominal transfer." |
| Pindah Dana (182) | Akun asal dan akun tujuan tidak boleh sama. Pesan aslinya bawaan Laravel (`validation.different`), jadi pesan bawaan sejenis (`same`, `confirmed`, dan lainnya) ikut disisir dan diberi kalimat Indonesia yang menyebut isiannya. |

**Kalimat yang diparafrase (131, 140)**
| Tempat | Teks baru |
|---|---|
| Impor Murid, di bawah pilihan kelas (131) | Setiap murid ditempatkan di kelas yang tertulis di berkas, berlaku sejak tanggal mulai tahun ajaran ini. Pilihan kelas di template sudah mengikuti tahun ajaran ini. |
| Periode PPDB, penjelasan pilihan Tahun Ajaran (140) | Pilihan hanya memuat tahun ajaran berstatus disiapkan atau aktif yang belum punya periode PPDB. |

**Istilah yang diganti di semua teks**
| Sekarang | Menjadi |
|---|---|
| "Selamat Datang di TELAGA RA Al Kautsar" di halaman masuk, "Selamat datang di {nama}" di beranda staf (91) | "Selamat Datang di TELAGA" (judul) dan "Selamat datang di TELAGA" (kalimat) |
| Layar Absen Kartu, layar absen kartu, nama izin dan pengaturannya (105) | Absensi Kartu (judul halaman dan menu), "halaman Absensi Kartu" di kalimat. Kolom "Layar" di tabel Perangkat Absensi tetap |
| Tab "Periode" di PPDB (139) | Periode PPDB |
| Ubah Tingkat, Ubah Tingkat Tujuan, dan semua "tingkat" di tampilan (form Kelas, Per tingkat di Tagihan Massal dan Pengumuman, Tingkat Tujuan di PPDB) (146) | Ubah Kelompok, Ubah Kelompok Tujuan, dan "kelompok" di semua tampilan (sekitar 34 teks). "Tingkat ketercapaian" (BB, MB, BSH, BSB) tetap. Nama tabel dan kode tidak berubah |
| Tombol Ubah di Manajemen Akun (label bawaan Filament) (156) | Ubah Akun |
| Sifat jenis tagihan (Bulanan atau Sekali) (169) | Frekuensi. Pesan "Sifat jenis bawaan … tidak dapat diubah" ikut berubah |
| pembagian pembayaran ke tagihan (Pembagian ke Tagihan, Jumlah Pembagian, pesan galat) (178 a) | alokasi pembayaran |
| pembagian pengurangan keringanan ke tagihan (Ringankan Tunggakan) (178 b) | alokasi keringanan |
| Pembagian Akhir Tahun, Bulan Pembagian Tabungan, Tanda Terima Pembagian Tabungan, dan kalimatnya (178 c) | Pencairan Akhir Tahun, Bulan Pencairan Tabungan, Tanda Terima Pencairan Tabungan |
| Tanggal pembagian rapor (178 d) | Tetap |
| Arah (kategori kas) dan "untuk arah yang sama" (181) | Arus Kas dan "untuk arus kas yang sama" |
| titipan (Titipan masuk dan keluar, Titipan tabungan, saldo titipan, grafik, Laporan Kas) (184) | tabungan. Kalimat "Tabungan adalah titipan: …" ditulis ulang: "Uang tabungan dipegang sekolah, tetapi bukan pemasukan sekolah." |

**Saat dikerjakan**
- Dokumen yang diperbarui: `docs/alur-dan-aturan.md` (istilah alokasi, pencairan, kelompok, tabungan, frekuensi), `docs/ui-ux.md` bagian Penulisan teks (aturan koma dan huruf kapital status), `docs/database.md` jika kolom atau enum disebut dengan istilah lama, `docs/skenario-uji.md` (nama menu dan tombol), serta `docs/tasks.md`. Aturan lama diganti, bukan ditambah.
- Teks yang ditulis kelompok lain di putaran 2 (misalnya Kanal, Mutasi per Akun, pemilih tanggal) mengikuti aturan ini.
- Tes: tes yang memeriksa teks lama (nama menu, judul, pesan galat) disesuaikan, dan satu tes memeriksa bahwa istilah lama tidak muncul lagi di teks tampilan.

#### 21. Bug (2026-12-21)

Cakupan semua butir di atas disetujui. Dikerjakan sebagai task bug di Tahap 14 (Sonnet high), kecuali poin 147 yang menjadi task terpisah (Opus high) karena butuh akar masalah. Setiap bug diperbaiki bersama tesnya. Butir yang menyentuh batas data atau kas (123, 164) wajib punya tes izin dan tes kas tidak bertambah dua kali.

**Tooltip yang muncul di mana-mana (147), selesai 2026-12-21**
- Penyebab: `resources/js/teks-terpotong.js` memakai elemen apa pun di bawah kursor bila kursor tidak berada di tombol, tautan, butir daftar, atau sel, lalu mencari teks terpotong di seluruh isinya. Kursor di sela sidebar memasang `title` label menu yang terpotong ("Pengukuran Tumbuh Kembang") pada seluruh `<nav>` sidebar. Mouseover yang sasarannya `<body>` (misalnya saat kursor masuk kembali ke jendela setelah mengunduh) memasangnya pada `<body>`, sehingga tooltip muncul di semua titik.
- Perbaikan: teks terpotong hanya dicari di pemicu itu sendiri dan isinya yang bukan milik pemicu lain. Di luar pemicu, hanya elemen di bawah kursor yang diperiksa. Dibuktikan dengan Playwright sebelum dan sesudah perbaikan: pembungkus besar tidak lagi mendapat `title`, sedangkan menu dan sel tabel yang terpotong tetap menampilkan isi lengkapnya.

**Aturan notifikasi (95)**
- Semua notifikasi hilang sendiri dan punya tombol tutup. Notifikasi gagal tampil lebih lama (10 detik). Notifikasi berisi daftar rinci (impor gagal, murid atau tagihan yang dilewati, pencairan sebagian gagal) tetap `persistent` dan punya tombol tutup.
- Satu pembantu di `app/Filament/Support/` menetapkan durasi ini, supaya setiap notifikasi baru mengikutinya. Aturannya ditulis di `docs/ui-ux.md`.

**Hitung mundur (92)**
- Pesan "Coba lagi dalam N" menjadi hitung mundur di peramban tanpa permintaan ke server. Berlaku di halaman masuk, Lupa Kata Sandi, dan ganti kata sandi (`MasukAkun`, `BatasFormulirEmail`, `PeriksaKataSandiSaatIni`). Semua hitung mundur lain disisir.

**Tombol salin (134)**
- Dugaan penyebab: fitur salin peramban hanya berjalan di HTTPS atau localhost, sedangkan `telaga.test` memakai HTTP. Tombol memakai cara cadangan yang berjalan di HTTP, dan semua tombol salin disisir.

**Template impor tunggakan (188)**
- Kode sudah memasang dropdown dari lembar tersembunyi "Pilihan" (`TemplateTunggakan.php`). Dibuktikan dulu dengan membuka berkas hasil unduhan. Penyebabnya mungkin Excel tidak membaca rujukan lembar tersembunyi atau dropdown hanya ada di baris contoh, lalu diperbaiki sesuai temuan.

**Saat dikerjakan**
- Dokumen yang diperbarui: `docs/ui-ux.md` (aturan notifikasi dan hitung mundur), `docs/skenario-uji.md`, dan `docs/tasks.md`. Aturan bisnis tidak berubah.

## Putaran 1 (selesai): urutan, model, dan effort

| Urutan | Kelompok | Model dan effort | Alasan | Status |
|---|---|---|---|---|
| 1 | 6. Data dan kewajiban isian | Opus high | Berdampak ke banyak form, tabel, dan impor EMIS | Selesai dibahas 2026-12-12 |
| 2 | 8. Keamanan, email, koreksi skenario | Opus high untuk poin 43, Sonnet high untuk sisanya | Poin 43 menukar kemudahan dengan risiko enumerasi akun | Selesai dibahas 2026-12-12 (poin 43, 47, 76, 77) |
| 3 | 5. Alur PPDB dan portal wali | Opus high | Aturan bisnis, status, dan celah alur yang saling terkait | Selesai dibahas 2026-12-12 |
| 4 | 7. Preview dokumen dan keuangan | Sonnet high, Opus high untuk pola preview | Pola preview perlu desain yang menyeluruh | Selesai dibahas 2026-12-12 (57, 60, 62, 67, 78, 79) |
| 5 | 4. Diksi dan bahasa | Sonnet high | Menyisir teks dan menyusun usulan, keputusan di pemilik projek | Selesai dibahas 2026-12-12 (53, 54, 65, 83) |
| 6 | 3. Toolbar datatable | Sonnet high | Diskusi desain yang sempit | Selesai dibahas 2026-12-12 (50, 82) |
| 7 | 1 dan 2. Bug tampilan dan mobile | Sonnet medium atau high | Eksekusi, bukan diskusi. Dikerjakan setelah keputusan lain jelas | Menjadi task di Tahap 12 |

## Putaran 1 (selesai): isi tiap kelompok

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

## Putaran 1 (selesai): keputusan kelompok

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
