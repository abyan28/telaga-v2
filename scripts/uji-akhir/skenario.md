# Skenario Uji Akhir

Dibaca oleh `alat.php daftar` dan ditampilkan bertahap oleh `uji.mjs lanjut`. Satu baris satu skenario: kode (huruf paket lalu nomor), langkah, harapan. "alur" berarti `docs/alur-dan-aturan.md`.

**CRUD PENUH** berarti semua langkah ini untuk data yang disebut, satu per satu, lalu dilihat di layar:

1. **Tambah:** kirim kosong (semua isian wajib menampilkan pesan Indonesia di bawah isiannya), kirim dengan satu isian salah format, kirim benar, lalu tombol simpan ditekan dua kali cepat (hanya satu data yang jadi).
2. **Batas:** nama sangat panjang (300 huruf), nama berisi `Ibnu's "Aulia" <b>tes</b> & é`, spasi di awal dan akhir, angka nol, minus, dan sangat besar di isian angka, tanggal mustahil atau terbalik.
3. **Ganda:** tambah lagi dengan nama atau kunci yang sama.
4. **Baca:** muncul di daftar, ditemukan lewat cari, filter, tab, urutan, dan halaman berikutnya; rinciannya sama dengan yang diisi.
5. **Ubah:** ubah setiap isian, simpan, muat ulang, dan periksa perubahannya di tempat lain yang memakai data itu. Buka ubah lalu Batal: tidak ada yang berubah.
6. **Hapus atau nonaktifkan:** yang belum dipakai bisa dihapus setelah konfirmasi; yang sudah dipakai ditolak dengan alasan jelas; yang nonaktif tidak lagi muncul di pilihan tetapi data lamanya tetap utuh.
7. **Bersamaan:** buka data yang sama di dua jendela, hapus atau ubah di jendela pertama, lalu simpan di jendela kedua: tidak ada galat 500 dan tidak ada data rusak.

## A. Akun, masuk, peran, dan log

| Kode | Langkah | Harapan |
|---|---|---|
| A1 | Masuk dengan username lalu dengan email sebagai `admin`, `operator`, `kepala`, `bendahara`, `guru`, `guru2`, `gurua2`, `gurub1`, `gurub2`, `wali`, `wali01`, `calonwali5`. Coba juga huruf besar dan spasi di ujung. | Staf ke /staf, wali ke /portal, calon wali ke halaman pendaftarannya. Tidak ada yang salah tujuan. |
| A2 | Masuk dengan kata sandi salah 6 kali berturut-turut sebagai `gurub2`, lalu dengan yang benar saat diminta menunggu, lalu sesudah waktunya habis. | Pesan tidak membocorkan apakah akun ada; diminta menunggu dengan lama yang jelas; sesudahnya dapat masuk. |
| A3 | Masuk sebagai `wali.ibu` (Belum aktif). Nonaktifkan satu akun staf lewat admin lalu coba masuk dengannya. | Keduanya ditolak dengan pesan yang menjelaskan sebab dan langkah berikutnya. |
| A4 | Kirim ulang tautan aktivasi `wali.ibu`, ambil tautannya dari log email, buka, aktifkan (kata sandi pendek, tidak sama, lalu benar), masuk, lalu pakai tautan yang sama lagi. Kirim dua tautan berturut-turut dan buka yang lama. | Aktivasi berhasil sekali; tautan bekas dan tautan lama ditolak dengan jalan keluar yang jelas. |
| A5 | Lupa Kata Sandi untuk email terdaftar, tidak terdaftar, dan salah format. Pakai tautannya, masuk dengan yang baru, coba yang lama. Catat kata sandi baru di akun.json. | Sesuai alur bagian Lupa kata sandi; kata sandi lama tidak berlaku lagi. |
| A6 | Kirim Lupa Kata Sandi untuk email yang sama sampai melewati batas. | Ditolak dengan pesan menunggu, bukan galat. |
| A7 | Ganti username, kata sandi (yang lama salah, baru terlalu pendek, sama dengan lama, benar), dan email (tautan konfirmasi dari log, dipakai dua kali) di /staf/profil sebagai `gurua2` dan di /portal/akun sebagai `wali01`. | Email lama tetap berlaku sampai dikonfirmasi; perubahan langsung dipakai untuk masuk. |
| A8 | Masuk sebagai `gurub1` di dua jendela, tekan Keluar dari Semua Perangkat di satu jendela, lalu klik sesuatu di jendela lain. Ulangi di portal sebagai `wali02`. | Jendela lain diminta masuk lagi tanpa galat dan tanpa data yang tertinggal di layar. |
| A9 | Keluar, lalu tekan tombol Kembali peramban dan muat ulang. Buka halaman staf yang sedang terbuka setelah sesinya habis (hapus kuki), lalu tekan tombol simpan. | Tidak ada data yang terbuka; diarahkan masuk dengan pesan yang jelas, bukan jendela galat. |
| A10 | CRUD PENUH Akun Staf di /staf/manajemen-akun, termasuk email dan username yang sudah dipakai, nomor HP salah, dua peran sekaligus, lalu aktivasi akun baru itu dari log email. | Sesuai alur bagian 3; akun baru dapat masuk dengan menu sesuai perannya. |
| A11 | Nonaktifkan akun staf yang sedang masuk di jendela lain. Coba nonaktifkan diri sendiri dan admin terakhir. | Yang nonaktif langsung tidak dapat bekerja; diri sendiri dan admin terakhir ditolak. |
| A12 | CRUD PENUH Peran. Buat peran "Petugas Arsip" berisi izin lihat murid dan lihat surat saja, pasang ke akun baru, masuk, dan buka semua menunya. | Hanya menu dan tombol yang diizinkan; peran Admin dan peran yang dipakai tidak dapat dihapus. |
| A13 | Saat akun "Petugas Arsip" membuka halaman Murid, cabut izin lihat murid lewat admin, lalu klik baris, cari, dan unduh di jendela itu. Centang izin yang butuh izin lain. | Tindakannya ditolak server; ketergantungan izin mengikuti alur bagian Aturan peran dan izin. |
| A14 | Log Aktivitas: cari, setiap filter, rentang tanggal, buka rincian lima kejadian berbeda (tambah, ubah, hapus, unduh, masuk), unduh tabelnya. | Pelaku, waktu, nilai lama dan baru benar; kata sandi, token, dan data rahasia tidak pernah tampil. |

## B. Pengaturan dan situs sekolah

| Kode | Langkah | Harapan |
|---|---|---|
| B1 | Buka setiap tab Pengaturan. Di tiap tab: kosongkan isian wajib, isi format salah, ubah setiap isian ke nilai baru, simpan, muat ulang, lalu kembalikan. | Semua tersimpan dan terbaca lagi; yang salah ditolak di isiannya; simpan di satu tab tidak mengubah tab lain. |
| B2 | Ubah nama sekolah, alamat, kepala RA, kontak, batas hari bayar, dan rekening. Periksa pengaruhnya di landing, header, email, kuitansi, surat, rapor, dan portal tagihan. Kembalikan. | Nilai baru muncul di semua tempat yang memakainya; dokumen yang sudah terbit tidak berubah. |
| B3 | Centang Minggu sebagai hari sekolah lalu batalkan; matikan semua hari; isi semester dengan tanggal terbalik atau bertumpuk. | Sesuai alur bagian Hari sekolah; isian mustahil ditolak. |
| B4 | Tanda Tangan dan Stempel: unggah `ttd.png`, `stempel.png`, `palsu.jpg`, `besar.jpg`, dan PDF; ganti; hapus; lihat di surat dan rapor. | Hanya gambar yang sah diterima; berkasnya tidak dapat dibuka tanpa izin. |
| B5 | Isi Halaman: di setiap tab ubah setiap isian sambil melihat panel Pratinjau, tanpa menyimpan, lalu simpan dan buka `/`. Kosongkan bagian yang boleh kosong. | Pratinjau mengikuti ketikan; landing berubah hanya setelah disimpan; bagian kosong tidak meninggalkan judul atau ruang kosong. |
| B6 | Isi Halaman: tambah, susun ulang, dan hapus program, fasilitas, guru, testimoni, dan karya anak. Unggah foto tegak, mendatar, sangat kecil, `palsu.jpg`, dan `besar.jpg`. | Urutan sama di landing; foto tidak gepeng; berkas salah ditolak dengan alasan. |
| B7 | CRUD PENUH Berita: draf, terbit, jadikan draf lagi, pratinjau, editor (tebal, daftar, tautan, gambar, judul), judul kembar, isi sangat panjang. Tempelkan teks dari Word dan `<script>alert(1)</script>`. | Draf tidak dapat dibuka publik; alamat berita unik; skrip tidak berjalan; tampilan isi rapi di ponsel. |
| B8 | CRUD PENUH Galeri: unggah satu dan banyak foto, keterangan, hapus. Buka penampil foto di landing dengan klik, papan ketik (panah, Esc), dan geser. | Foto tampil di landing, penampilnya dapat ditutup dengan semua cara. |
| B9 | Di `/`, `/berita`, dan satu isi berita: tekan semua tombol, menu, tautan, peta, WhatsApp, dan tautan footer. Buka alamat yang tidak ada. | Semua menuju tempat yang benar; 404 rapi dan punya jalan kembali. |
| B10 | Foto dan karya anak di halaman publik: coba tampilkan yang belum berizin sesuai alur bagian 13. | Yang belum berizin tidak pernah tampil. |

## C. Kesiswaan

| Kode | Langkah | Harapan |
|---|---|---|
| C1 | CRUD PENUH Tahun Ajaran (buat 2028/2029), termasuk tanggal bertumpuk, semester terbalik, nama kembar, dan hapus yang sudah berisi data. | Sesuai alur bagian Tahun ajaran; hanya satu yang Aktif. |
| C2 | CRUD PENUH Kelas di tahun 2027/2028: nama kembar, kapasitas 0 dan minus, hapus kelas berisi murid. | Sesuai alur bagian Kelas. |
| C3 | CRUD PENUH Penugasan Guru: wali kelas ganda di satu kelas, guru yang sama di dua kelas, guru pendamping, Guru Qiraati, lalu masuk sebagai guru itu. | Batas data guru langsung mengikuti penugasan; yang dilarang alur ditolak. |
| C4 | CRUD PENUH Murid lewat Tambah Murid: semua bagian biodata, NIK 15, 16, dan 17 angka, NIK dan NISN kembar, tanggal lahir di masa depan, huruf kecil di isian yang dikapitalkan, nomor HP berawalan +62 dan 08. | Sesuai alur bagian Isian wajib dan Huruf kapital otomatis; profil menampilkan semua yang diisi. |
| C5 | Profil murid Aisyah dan satu murid baru: buka setiap tab dan bandingkan baris per baris dengan sumbernya (tagihan, absensi, rapor, tabungan, surat, dokumen). | Angka di tab sama dengan halaman asalnya; yang kosong tertulis "Belum diisi" dengan rapi. |
| C6 | Tempatkan murid baru di kelas, pindahkan ke kelas lain di tengah semester, batalkan penempatan, tempatkan ke kelas penuh dan kelas beda tingkat. | Sesuai alur bagian Penempatan murid; absensi dan rapor mengikuti kelas yang benar. |
| C7 | Ubah status satu murid ke Pindah dan satu ke Keluar (tanggal di masa depan, sebelum masuk, dan wajar), dengan dan tanpa tunggakan, lalu batalkan salah satunya. | Sesuai alur bagian Status murid; tagihan berikutnya, kelas, akun wali, dan tabungannya mengikuti. |
| C8 | Foto dan dokumen murid (KK, akta, foto): unggah, lihat, ganti, hapus, dengan `foto.jpg`, `dokumen.pdf`, `palsu.jpg`, `besar.jpg`. | Yang salah ditolak; berkas lama tidak lagi berlaku; hanya yang berhak yang dapat membukanya. |
| C9 | Hitung Jarak dari titik peta dan isi manual; geser penanda peta, cari alamat. | Jarak tersimpan; bila layanan gagal, pesannya jelas dan isian manual tetap dapat disimpan. |
| C10 | Impor Murid: unduh template, isi 5 baris benar, 1 NIK ganda, 1 tanggal salah, 1 kosong, 1 kelas tidak ada. Pratinjau, batalkan, perbaiki, impor, lalu impor berkas yang sama lagi. Coba juga `dokumen.pdf` dan Excel tanpa judul kolom. | Kesalahan ditunjukkan per baris; tidak ada yang tersimpan sebelum disetujui; tidak ada murid ganda. |
| C11 | Kelengkapan Data: buka setiap tab dan filter, klik yang kurang, lengkapi, lalu lihat angkanya turun. | Hitungannya sama dengan jumlah sebenarnya. |
| C12 | CRUD PENUH Akun Wali: buat untuk murid baru, email yang sudah dipakai staf, tautkan anak kedua, lepas anak, nonaktifkan, aktifkan kembali, salin tautan, kirim tautan massal. | Sesuai alur bagian Wali dan anak; wali hanya melihat anaknya sendiri begitu ditautkan atau dilepas. |
| C13 | Data Tambahan sebagai `wali` di ponsel untuk Aisyah lalu Bima: isi semua, kirim kosong, simpan, unggah KK dan akta. Lihat sebagai operator. | Tersimpan untuk anak yang benar dan tampil di profil murid serta ekspor EMIS. |
| C14 | Tabel Murid: gabungkan tab, pencarian, dua filter, urutan, kolom disembunyikan, 25 per halaman, halaman 2; lalu buka satu murid dan tekan Kembali. | Hasil gabungan benar, angka di tab benar, keadaan tabel tidak hilang saat kembali. |

## D. PPDB

| Kode | Langkah | Harapan |
|---|---|---|
| D1 | CRUD PENUH Periode PPDB: tanggal terbalik, bertumpuk, kuota 0, dua periode dibuka bersamaan, tutup, buka kembali, hapus yang sudah berpendaftar. Lihat akibatnya di landing dan /ppdb/daftar. | Sesuai alur bagian Periode PPDB; saat ditutup pendaftaran benar-benar tidak dapat dikirim. |
| D2 | CRUD PENUH Jenis Dokumen: wajib dan tidak wajib, nonaktifkan, hapus yang sudah dipakai. Lihat di formulir. | Formulir mengikuti; dokumen lama tetap dapat dibuka. |
| D3 | Daftar akun baru di /ppdb/daftar di ponsel: kosong, email salah, email `wali`, email calon wali lama, nomor HP salah, lalu benar dua kali cepat. Aktifkan dari log email. | Satu akun saja; email yang sudah punya akun diarahkan sesuai alur. |
| D4 | Isi formulir pendaftaran penuh di 360 px: setiap langkah dikirim kosong dulu, simpan draf, keluar, masuk lagi, lanjutkan, kembali ke langkah sebelumnya, ubah, lalu kirim. Tekan Kirim dua kali cepat. | Tidak ada isian yang hilang; langkah yang salah ditunjukkan; hanya satu pendaftaran terkirim beserta emailnya. |
| D5 | Tanggal lahir 31/05/2021, 01/06/2021, 30/06/2023, 01/07/2023; NIK anak yang sama dengan pendaftaran lain dan dengan murid aktif; NIK ayah sama dengan ibu. | 01/06/2021 dan 30/06/2023 diterima, dua lainnya ditolak; NIK ganda ditangani sesuai alur. |
| D6 | Unggah dokumen: JPG, PNG, PDF, `palsu.jpg`, `besar.jpg`, ganti, hapus, dan matikan jaringan saat mengunggah. | Yang salah ditolak sebelum dikirim; pesan jelas; unggahan yang gagal dapat diulang tanpa mengisi ulang formulir. |
| D7 | Hapus draf `calonwali6`, lanjutkan draf `calonwali7` sampai terkirim. | Draf terhapus setelah konfirmasi; yang lain terkirim. |
| D8 | Periksa pendaftaran `calonwali8`: terima dua dokumen, tolak satu dengan alasan, Minta Perbaikan. Sebagai wali unggah ulang dan kirim lagi. Operator menerima. | Status, email, notifikasi, dan riwayat berubah di kedua sisi pada tiap langkah. |
| D9 | Terima Pendaftaran `calonwali9`. Periksa tagihan penerimaan (pendaftaran 100.000, uang pangkal 1.300.000, seragam 850.000, mutu 840.000, SPP pertama 160.000), email, portal, halaman Calon Murid. | Total 3.250.000 dan batas bayarnya sesuai alur; wali melihat angka yang sama. |
| D10 | Tolak `calonwali10` dan batalkan `calonwali11` dengan dan tanpa alasan, lalu Ubah Keputusan keduanya. Coba Ubah Keputusan saat ada bukti transfer menunggu. | Alasan wajib; wali dikabari; yang berbukti menunggu ditolak. |
| D11 | Kecilkan kuota sampai penuh, terima satu pendaftaran lagi, pilih dari daftar tunggu, ubah tingkatnya. | Sesuai alur bagian Kuota dan daftar tunggu. |
| D12 | Wali menunggak: daftarkan adik sebagai `wali02`, coba kirim, lalu izinkan lewat `bendahara`, kirim lagi. | Diblokir dengan penjelasan, lalu terbuka setelah diizinkan. |
| D13 | Betulkan Isian pendaftaran yang sudah dikirim (operator dan wali), termasuk isian wajib yang dikosongkan. | Perubahan tercatat dan tampil di kedua sisi. |
| D14 | Pendaftar Formulir Kertas: buat baru tanpa email, dengan email baru, dan murid pindahan. | Sesuai alur bagian Pendaftaran formulir kertas dan Murid pindahan. |
| D15 | Calon Murid: bayar kurang dari 30% (975.000), tepat, dan lunas; beri dan cabut dispensasi; Buat NIS; Jadikan Aktif satu dan massal. | Syaratnya sesuai alur; NIS urut dan tidak ganda; murid Aktif baru muncul di Murid dan kelasnya. |
| D16 | Pengunduran diri sebelum bayar, sesudah bayar sebagian, dan sesudah lunas. | Potongan dan pengembaliannya sesuai alur bagian Pengunduran diri; angkanya sama di kas dan portal. |
| D17 | Masuk sebagai calon wali untuk setiap status: `calonwali6`, `1`, `3`, `4`, `5`, `33`, `35`. Baca halaman status, tombol yang tersedia, dan email terakhirnya. | Wali tahu apa yang terjadi dan apa langkah berikutnya; tidak ada tombol yang tidak berlaku. |

## E. Tagihan dan pembayaran

| Kode | Langkah | Harapan |
|---|---|---|
| E1 | CRUD PENUH Jenis Tagihan: nominal 0, minus, 1 miliar, berbeda per tingkat, nonaktifkan, hapus yang dipakai. | Tagihan lama tidak berubah nominalnya; tagihan baru memakai yang baru. |
| E2 | Tagihan Massal: pratinjau, satu kelas, satu tingkat, beberapa murid, jenis yang sama dua kali, lalu `php artisan telaga:buat-spp` dua kali. | Tidak ada tagihan ganda; jumlah yang dibuat sama dengan pratinjau. |
| E3 | Tagihan satu murid: buat, beri keringanan (melebihi tagihan, 0, wajar), batalkan yang belum dan yang sudah dibayar. | Sesuai alur bagian Status tagihan; sisa dihitung benar. |
| E4 | CRUD PENUH Keringanan Murid: bendahara mengajukan (persen 0, 100, 101; nominal melebihi), kepala menyetujui dan menolak, pengaju menarik, ajukan pencabutan, setujui dan tolak pencabutan. | Baru berlaku setelah disetujui; SPP berikutnya dan portal wali mengikuti; pengaju tidak dapat menyetujui sendiri bila alur melarang. |
| E5 | Ringankan Tunggakan satu murid: melebihi tunggakan, sebagian, semua. | Tunggakan di Rekap, profil, beranda, dan portal turun dengan angka yang sama. |
| E6 | Sebagai `wali03` di ponsel kirim bukti transfer: kosong, nominal 0, `palsu.jpg`, `besar.jpg`, tanggal di masa depan, lalu benar untuk dua tagihan. Kirim bukti kedua selagi yang pertama menunggu. | Sesuai alur; tagihan menampilkan keadaan menunggu; staf mendapat notifikasi. |
| E7 | Sahkan bukti `wali04` dengan nominal pas, kurang, dan lebih (pakai wali menunggak lain); tolak bukti `wali10` dengan alasan; wali mengunggah ulang. | Pembagian ke tagihan sesuai alur; wali dikabari; kuitansi hanya ada bila Sah. |
| E8 | Dua jendela: `bendahara` dan `admin` membuka bukti `wali18` yang sama, keduanya menekan Sahkan. Ulangi dengan satu Sahkan dan satu Tolak pada `wali26`. | Hanya satu yang berlaku; yang kedua mendapat pesan; kas tidak bertambah dua kali. |
| E9 | Catat pembayaran tunai: satu tagihan, beberapa tagihan, cicilan, uang lebih, dua anak sekaligus, tanggal di bulan yang sudah ditutup. | Sisa, status, kas, dan kuitansi benar; tanggal terlarang ditolak. |
| E10 | Catat Pembayaran Lama (sebelum mulai). | Sesuai alur bagian Saldo awal; tidak masuk kas bila alur menyatakan begitu. |
| E11 | Batalkan pembayaran Sah dengan dan tanpa alasan; coba batalkan dua kali; periksa kuitansinya. | Dibuat baris pembalik, data asli tetap ada; tagihan kembali terbuka; saldo kas kembali. |
| E12 | CRUD PENUH Pengembalian: melebihi kelebihan bayar, melebihi saldo kas, batalkan. | Sesuai alur bagian Koreksi dan pengembalian; kas cocok. |
| E13 | Bayar tagihan dari tabungan: saldo kurang, pas, lebih. | Saldo tabungan dan tagihan turun bersamaan; tidak pernah minus. |
| E14 | Impor Tunggakan: baris benar, NIS tidak dikenal, nominal teks, ganda; batalkan; impor; impor ulang. | Seperti C10; angkanya masuk ke tunggakan murid yang benar. |
| E15 | Rekap Tunggakan dan tab Tunggakan: filter, urutan, rincian, "lewat N hari". Hitung manual tiga murid dari tagihannya. | Hitungan sama persis dengan hitungan manual. |

## F. Kas dan tabungan

| Kode | Langkah | Harapan |
|---|---|---|
| F1 | CRUD PENUH Akun Kas: saldo awal, nonaktifkan yang bersaldo, hapus yang dipakai. | Sesuai alur bagian Akun kas. |
| F2 | CRUD PENUH Kategori Kas: kategori bawaan, arah masuk dan keluar, hapus yang dipakai. | Kategori bawaan terlindung; arah kategori yang dipakai tidak dapat diubah bila alur melarang. |
| F3 | CRUD PENUH Catatan Kas: uang masuk, uang keluar, dengan dan tanpa nota, melebihi saldo, tanggal di masa depan, keterangan `=HYPERLINK("http://contoh.test","klik")`, lalu batalkan. | Transaksi Sah tidak dapat diubah; pembatalan memakai baris pembalik; di Excel keterangannya tetap teks. |
| F4 | Pindah Dana: akun yang sama, melebihi saldo, benar, batalkan. | Dua sisi bergerak bersama; total seluruh kas tetap. |
| F5 | Dua jendela mencatat uang keluar dari Kas Tunai pada saat yang sama, keduanya hampir sebesar saldo. | Hanya satu yang diterima; saldo tidak pernah minus. |
| F6 | Setoran Kelas sebagai `guru` di 360 px: kosong, sebagian murid, angka 0, angka huruf, simpan dua kali, lalu ubah sebelum diterima. | Nyaman diisi satu tangan; total benar; tidak ganda. |
| F7 | Bendahara menerima setoran (jumlah sama dan berbeda), mengubah, dan membatalkan; catat setoran kelas lain sebagai bendahara. | Saldo murid hanya bertambah setelah diterima; alur bagian Setoran tabungan terpenuhi. |
| F8 | Saldo Tabungan: setoran langsung, tarik (lebih dari saldo, pas, sebagian), bayar tagihan, batalkan penarikan, lihat mutasi. | Saldo berjalan di mutasi benar baris demi baris dan sama di portal wali. |
| F9 | Impor Saldo Awal Tabungan: seperti C10, lalu batalkan saldo awal satu murid. | Saldo dan kas tabungan cocok. |
| F10 | Catat dan batalkan transaksi bertanggal bulan lalu, lalu buka Laporan Kas per Bulan, Semester, Tahun Ajaran, dan Tahun. | Tidak ada tutup buku; pembatalan bertanggal catatan semula; laporan periode menjumlah semua bulannya, Excel berkolom per bulan. |
| F11 | Portal tabungan sebagai `wali`: pindah antara Aisyah dan Bima. | Saldo dan mutasi per anak benar. |
| F12 | Laporan Kas dan Laporan Tabungan: setiap filter periode, akun, kategori; bulan kosong. | Saldo awal + masuk - keluar = saldo akhir; bulan kosong tetap rapi. |

## G. Absensi murid dan pengumuman

| Kode | Langkah | Harapan |
|---|---|---|
| G1 | Absensi Kelas sebagai `guru` di 360 px: isi hari ini, simpan, ubah satu murid, coba hari besok, hari libur, Sabtu, di luar semester, dan kelas lain. | Hanya hari dan kelas yang boleh; total hadir langsung benar. |
| G2 | Dua jendela (`guru` dan `admin`) mengisi absensi kelas yang sama. | Tidak ada baris ganda; hasil akhirnya jelas siapa yang terakhir. |
| G3 | CRUD PENUH Hari Libur: satu hari, rentang, terbalik, di tanggal yang sudah berabsensi, hapus. | Sesuai alur; rekap dan Belum Diisi langsung mengikuti. |
| G4 | Absensi Belum Diisi: cocokkan daftarnya dengan kelas yang memang belum diisi pada lima hari terakhir. | Tepat, dan hilang setelah diisi. |
| G5 | Pengajuan izin sebagai `wali` di ponsel: sakit dan izin, tanggal lampau, terbalik, bertumpuk, dengan lampiran benar dan salah, batalkan. Guru menerima satu dan menolak satu. | Absensi terisi otomatis sesuai alur; wali dikabari; yang sudah diputuskan tidak dapat dibatalkan. |
| G6 | Rekap Absensi: setiap kelas, bulan, dan semester. Hitung manual satu murid satu bulan. | Persentase dan jumlahnya sama dengan hitungan manual, layar, PDF, Excel, rapor, dan portal. |
| G7 | CRUD PENUH Pengumuman untuk setiap jenis penerima (semua, kelas, tingkat, wali tertentu, dan lainnya), dengan lampiran, terbitkan, tarik, hapus draf. | Jumlah penerima benar; yang bukan penerima tidak dapat membukanya walau tahu alamatnya. |
| G8 | Buka pengumuman sebagai `wali` dan `wali01`, lalu lihat daftar pembaca sebagai operator. Ubah pengumuman yang sudah terbit. | Angka sudah membaca benar; aturan ubah setelah terbit sesuai alur. |

## H. Rapor

| Kode | Langkah | Harapan |
|---|---|---|
| H1 | CRUD PENUH Butir Capaian beserta bagiannya: tambah, ubah, urutkan, nonaktifkan, hapus yang dipakai. | Rapor lama tidak berubah; rapor baru mengikuti. |
| H2 | CRUD PENUH Butir Hafalan beserta bagiannya untuk Kelompok A dan B. | Tampil di isian rapor hafalan kelompok yang benar saja. |
| H3 | CRUD PENUH Daftar Isian Rapor dan Jadwal Rapor (tanggal terbalik, di luar semester). | Sesuai alur. |
| H4 | Latar dan Logo Rapor: ganti setiap gambar, kembalikan, lalu Lihat Contoh Rapor dan contoh hafalan. | Contoh PDF langsung memakai gambar baru; tata letak tidak bergeser. |
| H5 | CRUD PENUH Foto Kegiatan: banyak foto sekaligus, per murid dan per kelas, `palsu.jpg`, hapus yang dipakai di rapor. | Sesuai alur bagian Foto lampiran. |
| H6 | Pengukuran Tumbuh Kembang satu kelas: kosong, di luar batas wajar, koma dan titik, ubah, riwayat, grafik. | Nilai mustahil ditolak; grafik dan rapor memakai angka yang sama. |
| H7 | Pemeriksaan Kesehatan satu kelas dan Kokurikuler Kelas, termasuk salin dari semester lain. | Tersimpan per murid dan masuk ke rapor. |
| H8 | Isi rapor satu murid dari kosong sampai lengkap sebagai `guru`: setiap tab, simpan per tab, teks sangat panjang, pindah tab tanpa menyimpan, Pratinjau, Ajukan saat belum lengkap, lalu lengkap. | Yang belum lengkap ditolak dengan daftar kekurangannya; tidak ada tulisan hilang tanpa peringatan. |
| H9 | Rapor hafalan sebagai `guru2` untuk kelas A1; coba sebagai `guru`, dan coba kelas A2. | Hanya Guru Qiraati kelas itu yang dapat mengisi, sesuai alur. |
| H10 | Kepala mengembalikan satu rapor dengan alasan, guru memperbaiki dan mengajukan lagi, kepala menyetujui. Setujui banyak sekaligus. Ajukan semua. | Status, notifikasi, dan penguncian isian sesuai alur di tiap langkah. |
| H11 | Wali membuka rapor yang belum terbit, lalu yang sudah Terbit, berpindah anak, dan mengunduh. Coba dengan tunggakan bila alur mengaturnya. | Hanya yang Terbit yang terlihat; PDF sama dengan yang dibuka staf. |
| H12 | Setelah Terbit: ubah nama murid, kepala RA, dan template; buka PDF lama; lalu Buka Revisi, ubah, terbitkan lagi. | PDF terbit tidak berubah; revisi tercatat dan menggantikan sesuai alur. |
| H13 | Pindahkan satu murid ke kelas lain di tengah semester, lalu lihat siapa yang mengisi rapornya. | Sesuai alur bagian Murid pindah kelas. |
| H14 | Buat PDF satu kelas dan Buku Induk lewat antrean, buka halaman lain selagi menunggu, unduh. | Kemajuan terlihat, notifikasi selesai muncul, urutan dan jumlah lembarnya benar. |

## I. Pegawai dan absensi pegawai

| Kode | Langkah | Harapan |
|---|---|---|
| I1 | CRUD PENUH Pegawai: setiap bagian, NUPTK 15, 16, dan 17 angka, NIK ganda, dua fungsi, foto, lalu profilnya di setiap tab. | Sesuai alur; pegawai yang punya riwayat tidak terhapus. |
| I2 | Hubungkan `guru2` ke pegawai, Buat Akun untuk Suharto, Buat Akun Wali untuk satu pegawai, lalu masuk dengan akun-akun itu. | Satu akun satu pegawai; pegawai yang juga wali dapat berpindah ke portal. |
| I3 | CRUD PENUH Titik Absen: koordinat mustahil, radius 0, peta, nonaktif. | Absen memakai titik yang aktif saja. |
| I4 | CRUD PENUH Jenis Ketidakhadiran dan simpan Jam Kerja (jam pulang sebelum masuk, hari libur). | Sesuai alur bagian Hari dan jam kerja. |
| I5 | Absen Saya sebagai `guru` di 360 px dengan lokasi tiruan: izin lokasi ditolak, akurasi 500 meter, 2 km dari titik, tepat di titik; masuk dua kali; pulang sebelum masuk; pulang. | Ditolak dengan alasan yang dipahami orang awam; jam dan status benar. |
| I6 | CRUD PENUH Pengajuan Ketidakhadiran: cuti bertumpuk, terbalik, tanpa bukti yang wajib, batalkan; admin atau kepala menerima satu dan menolak satu. | Kehadiran dan rekap mengikuti; yang diputuskan terkunci. |
| I7 | Kehadiran Pegawai: koreksi jam, catat ketidakhadiran untuk pegawai tanpa akun, tanggal lampau dan mendatang. | Koreksi mencatat siapa dan alasannya. |
| I8 | Rekap Pegawai: hitung manual satu pegawai satu bulan, bandingkan layar, PDF, Excel, dan profil pegawai. | Sama semua. |
| I9 | Jalankan `php artisan telaga:ingatkan-absen-pulang` dua kali untuk pegawai yang belum absen pulang (atur jam kerjanya agar sudah lewat). | Pengingat dikirim sekali saja. |

## J. Surat

| Kode | Langkah | Harapan |
|---|---|---|
| J1 | CRUD PENUH Jenis Surat: setiap isian, kolom isian sendiri, kode kembar, isi panjang dua halaman, pratinjau di layar dan PDF, hapus yang dipakai. | Pratinjau sama dengan surat jadinya. |
| J2 | CRUD PENUH Surat untuk murid, pegawai, dan umum: pratinjau sebelum simpan, draf, ubah, hapus draf. | Isian otomatis benar; draf tidak bernomor. |
| J3 | Terbitkan dua surat pada saat yang sama dari dua jendela. Terbitkan surat di bulan dan tahun berbeda. | Nomornya urut dan tidak kembar, sesuai alur bagian Nomor surat. |
| J4 | Batalkan surat Terbit, lalu terbitkan surat baru. Coba ubah dan hapus surat Terbit. | Nomor lama tidak dipakai ulang; surat Terbit tidak berubah; PDF bercap DIBATALKAN. |
| J5 | Unggah pindaian (benar, `palsu.jpg`, `besar.jpg`), lihat, ganti. Lihat surat itu di profil murid atau pegawainya. | Tampil di arsip dan di profil. |

## K. Alur utuh lintas modul

| Kode | Langkah | Harapan |
|---|---|---|
| K1 | Anak baru dari awal sampai rapor: calon wali baru daftar di ponsel, isi formulir, operator menerima, wali bayar, bendahara mengesahkan, operator membuat NIS. Bandingkan setiap langkah di layar wali dan staf. | Tidak ada langkah buntu; setiap langkah terlihat di sisi lain, lengkap dengan notifikasi dan emailnya. |
| K2 | Satu bulan keuangan satu anak: SPP dibuat, keringanan disetujui, wali mencicil lewat transfer, sisanya dari tabungan, satu pembayaran dibatalkan, lalu lunas. | Di tiap langkah angka di tagihan, kas, tabungan, laporan, beranda, dan portal sama. |
| K3 | Satu hari guru di ponsel: absen masuk, absensi kelas, terima pengajuan izin, setoran kelas, unggah foto kegiatan, isi dua rapor, absen pulang. | Semuanya dapat selesai tanpa PC; catat jumlah ketukan dan bagian yang melelahkan. |
| K4 | Satu hari bendahara: lima bukti transfer, dua pembayaran tunai, satu setoran, dua uang keluar, cocokkan laci Kas Tunai, cetak laporan. | Saldo di layar sama dengan hitungan manual dari awal. |
| K5 | Murid pindah sekolah di tengah semester: surat pindah, rapor, tunggakan, saldo tabungan, akun wali, kursi kelas. | Semua sisi selesai sesuai alur dan tidak ada tagihan baru sesudahnya. |
| K6 | Keluarga dengan dua anak (`wali`): semua halaman portal untuk anak pertama lalu kedua, dan bukti transfer untuk keduanya. | Tidak ada data anak yang tertukar. |
| K7 | Pegawai yang juga wali murid: bekerja di panel staf, pindah ke portal, bayar tagihan anaknya, lalu mencoba mengesahkan pembayarannya sendiri. | Perpindahan jelas; benturan peran ditangani sesuai alur. |

## L. Beranda, notifikasi, email

| Kode | Langkah | Harapan |
|---|---|---|
| L1 | Beranda staf untuk `admin`, `operator`, `kepala`, `bendahara`, `guru`, `guru2`: cocokkan setiap angka dengan halaman asalnya dan klik setiap butirnya. | Angka sama; tujuan benar; tidak ada kartu yang tidak berizin. |
| L2 | Setiap grafik di beranda: setiap filter, arahkan tetikus, mode gelap, 360 px, data kosong. | Angka grafik sama dengan laporannya dan labelnya terbaca. |
| L3 | Beranda wali untuk wali menunggak, lunas, dua anak, dan anak sudah Pindah. | Isinya menyesuaikan dan jelas apa yang harus dilakukan. |
| L4 | Lonceng staf dan portal: buka satu, tandai semua, angka di ikon, lebih dari 10 notifikasi, klik notifikasi yang datanya sudah dihapus. | Tiap notifikasi membuka halaman yang tepat; yang datanya hilang tidak menghasilkan galat. |
| L5 | Baca setiap jenis email di log (pakai fungsi email() di rekam.mjs), simpan bagian HTML-nya ke `pengujian/uji-akhir/bahan/`, buka di 1366 px dan 390 px, dan klik tautannya. | Nama, angka, dan tanggal benar; tombolnya menuju halaman yang tepat; desain rapi. |
| L6 | Buat satu email gagal (hentikan pekerja antrean, ubah data penerimanya menjadi alamat salah, atau cara lain yang wajar), lihat Email Gagal, kirim ulang. | Kegagalan terlihat dan dapat dikirim ulang. |

## M. Hak akses dan keamanan

| Kode | Langkah | Harapan |
|---|---|---|
| M1 | Guru kelas lain: sebagai `gurub1` buka lewat alamat langsung murid, rapor, pengukuran, absensi, dan setoran kelas A1; ubah id di permintaan Livewire bila perlu. | Semua ditolak tanpa memperlihatkan nama atau data. |
| M2 | Sebagai `wali01` dan tanpa masuk: ganti angka di alamat kuitansi, rapor, pendaftaran, pengumuman, data tambahan, `/unduh/...`, dan `/berkas/...` (semua jenis) dengan milik orang lain. | Semua ditolak. |
| M3 | Wali mencoba mengirim tindakan untuk anak orang lain: ganti nilai id anak atau tagihan di permintaan Livewire pada unggah bukti, pengajuan izin, dan data tambahan. | Ditolak server; tidak ada data yang berubah. |
| M4 | Isi `<script>alert(1)</script>`, `<img src=x onerror=alert(1)>`, dan `' OR 1=1 --` di nama murid, alasan, pengumuman, berita, keterangan kas, dan kotak cari; lihat di layar, PDF, Excel, dan email. | Tampil sebagai teks biasa di mana pun. |
| M5 | Unggah berkas `.php`, `.html`, `.svg` berisi skrip, dan gambar berekstensi ganda di setiap tempat unggah. | Semua ditolak; tidak ada yang dapat dibuka sebagai halaman. |
| M6 | Kirim formulir dengan melewati pemeriksaan peramban (`form.noValidate = true`) di masuk, formulir PPDB, bukti transfer, pembayaran tunai, uang keluar, dan Tambah Murid. | Server menolak isian yang sama dengan pesan Indonesia. |
| M7 | Periksa header dan kuki: kuki sesi HttpOnly dan SameSite; halaman privat tidak disimpan cache; sesi berganti setelah masuk. | Sesuai `docs/arsitektur.md` bagian keamanan. |

## N. Unduhan dan cetakan

| Kode | Langkah | Harapan |
|---|---|---|
| N1 | Di lima tabel berbeda: pasang tab, pencarian, dua filter, urutan, dan sembunyikan satu kolom, lalu Unduh tabel ini. Bandingkan jumlah dan urutan barisnya. | Isi berkas persis seperti layar. |
| N2 | Coba unduh saat hasilnya kosong, dan saat datanya sangat banyak. | Pesan yang jelas; tidak ada berkas kosong atau galat. |
| N3 | Setiap alamat unduhan dibuka oleh peran yang tidak berizin dan tanpa masuk; lalu cari catatan unduhan di Log Aktivitas. | Ditolak semua; unduhan data pribadi tercatat dengan pelakunya. |
| N4 | Buka setiap Excel dan cari NIK, NISN, NIS, nomor HP, dan rekening. | Utuh sebagai teks, angka 0 di depan tidak hilang, tidak ada `###` atau `E+15`. |
| N5 | Unduh dari portal di 360 px: rapor, kuitansi, lampiran pengumuman. | Berkas terbuka dan namanya mudah dikenali orang tua. |

## O. Kalimat dan istilah

| Kode | Langkah | Harapan |
|---|---|---|
| O1 | Baca semua teks di lembar dan tangkapan layar semua halaman staf: judul, label, bantuan, tombol, pesan kosong. | Tidak ada salah ketik, bahasa Inggris, istilah berbeda untuk hal yang sama, atau kalimat yang sulit dipahami guru dan orang tua. |
| O2 | Baca semua pesan sukses, gagal, dan validasi yang terekam di `pengujian/uji-akhir/jejak.jsonl` (kolom pesan dan kesalahan). | Setiap pesan menjelaskan apa yang salah dan cara memperbaikinya, dalam bahasa Indonesia. |
| O3 | Baca semua penjelasan jendela konfirmasi dan bandingkan dengan yang benar-benar terjadi. | Tidak ada janji yang tidak terjadi (misalnya menyebut email padahal tidak dikirim). |
| O4 | Cari di kode tampilan (`app/Filament`, `resources/views`, `lang`) kata yang salah eja, lalu pastikan tempat munculnya di layar. | Semua temuan dicatat dengan letak layarnya. |
| O5 | Periksa kapital judul, menu, label, dan tombol terhadap bagian Penulisan teks di `docs/ui-ux.md`. | Seragam di staf, portal, formulir PPDB, email, PDF, dan Excel. |

## P. Tampilan semua halaman

| Kode | Langkah | Harapan |
|---|---|---|
| P1 | Isi panjang: ubah satu murid menjadi nama 60 huruf, alamat 200 huruf, wali bernama panjang, tagihan 1.500.000.000, lalu lihat di tabel, profil, portal, kuitansi, rapor, dan kartu beranda pada 360 px dan 1366 px. | Tidak ada yang keluar kotak, menimpa, atau mendorong tombol keluar layar. |
| P2 | Keadaan kosong: buka setiap tabel dengan pencarian yang tidak ada hasilnya, dan halaman yang belum punya data di tahun 2027/2028. | Pesan kosong rapi, membantu, dan tidak ada ruang janggal. |
| P3 | Keadaan memuat dan gagal: lambatkan jaringan lalu tekan simpan, cari, dan pindah tab; putuskan jaringan lalu tekan simpan. | Tombol menunjukkan sedang diproses dan tidak dapat ditekan lagi; saat putus ada pesan yang dipahami. |
| P4 | Ciutkan dan buka sidebar di 1366 px, buka menu geser di 360 px, dan gulir menu panjang di tinggi 600 px. | Isi halaman ikut menyesuaikan; semua menu terjangkau. |
| P5 | Bandingkan semua lembar sekaligus: letak tombol utama, jarak kartu, gaya tabel, lencana status, dan judul halaman. | Seragam; yang berbeda sendiri dicatat sebagai temuan. |
| P6 | Pesan validasi: kirim kosong setiap formulir panjang (Tambah Murid, formulir PPDB, Pegawai, Pengaturan) di 360 px. | Layar berpindah ke isian salah pertama dan pesannya tidak merusak tata letak. |
| P7 | Paritas antarperamban: buka halaman utama setiap peran di Chromium, Firefox, dan WebKit pada 390 px dan 1366 px, lalu bandingkan daftar tombol yang terlihat. Periksa juga gulir mendatar dan elemen yang keluar layar. | Daftar tombol sama di ketiga peramban; tidak ada gulir mendatar dan tidak ada elemen di luar layar. Yang berbeda dicatat sebagai temuan. |

## Q. Aksesibilitas, papan ketik, kemudahan pakai

| Kode | Langkah | Harapan |
|---|---|---|
| Q1 | Hanya dengan papan ketik: masuk, buka menu, tambah kategori kas, pilih dropdown, batal dengan Esc, keluar. Ulangi di portal untuk mengirim bukti transfer. | Fokus selalu terlihat dan berurutan; fokus kembali ke tombol pembukanya setelah jendela ditutup. |
| Q2 | Kurangi gerakan: buka landing, portal, staf, jendela, dan tabel dengan `prefers-reduced-motion`. Tanpa itu, amati animasinya. | Tidak ada gerakan besar saat dikurangi; animasi biasa halus dan tidak menghambat. |
| Q3 | Nilai sebagai guru yang jarang memakai komputer: absensi, setoran, rapor. Hitung ketukan dan catat setiap saat harus menebak. | Langkah berikutnya selalu jelas. |
| Q4 | Nilai sebagai orang tua dengan ponsel murah (360 x 640, jaringan lambat): cari tahu berapa yang harus dibayar, bayar, dan lihat rapor. | Dapat dilakukan tanpa bantuan; teks cukup besar. |
| Q5 | Nilai sebagai bendahara dan operator di PC: pekerjaan yang berulang setiap hari. | Tidak ada langkah yang mubazir; usulan ditulis di laporan. |
| Q6 | Lighthouse mobile dan desktop untuk `/`, `/berita`, `/login`, `/ppdb/daftar`, `/portal`, `/staf`, `/staf/murid`. | Aksesibilitas dan Praktik Terbaik dicatat; setiap butir gagal menjadi temuan. |
| Q7 | Tombol Kembali dan Maju peramban, muat ulang, dan buka di tab baru pada 15 halaman bertab dan berfilter. | Tab dan filter tidak hilang tanpa alasan; tidak mengirim ulang data. |

## R. Akhir tahun

| Kode | Langkah | Harapan |
|---|---|---|
| R1 | Penagihan Daftar Ulang 800.000 untuk tahun depan. | Yang ditagih hanya yang semestinya menurut alur. |
| R2 | Ubah bulan pembagian tabungan ke bulan ini, atur potongan, serahkan satu dan massal, cetak tanda terima. | Potongan tunggakan benar, saldo nol, kas dan portal cocok. |
| R3 | Kenaikan Kelas: naik, tinggal kelas, lulus, belum diputuskan; ubah sebelum tahun baru aktif. | Rencana baru berlaku saat tahun ajaran diaktifkan. |
| R4 | Aktifkan 2027/2028: baca semua peringatan, batalkan, lalu lanjutkan. | Peringatannya benar; hanya satu tahun Aktif; kelas, murid, dan calon murid berpindah sesuai alur. |
| R5 | Sesudahnya buka semua menu sebagai setiap peran, data tahun lama, murid Lulus dan walinya, pembayaran tunggakan lama, rapor lama, dan PPDB. | Data lama terkunci tetapi terbaca; tunggakan tetap dapat dibayar; tidak ada galat. |
| R6 | Jalankan lagi `node scripts/uji-akhir/sapu.mjs tampilan --hanya <alamat>` untuk /staf, /staf/murid, /staf/absensi-kelas, /portal setelah menghapusnya dari sapu.json bagian selesai, lalu lihat gambarnya. | Tampilan tetap rapi dengan data tahun baru. |

## S. Jadwal otomatis, log, rekonsiliasi

| Kode | Langkah | Harapan |
|---|---|---|
| S1 | Jalankan setiap perintah terjadwal dua kali: telaga:hapus-tautan-kedaluwarsa, hapus-pdf-rapor, hapus-notifikasi-lama, tutup-periode-ppdb, buat-spp, nonaktifkan-wali-otomatis, ingatkan-aktivasi-tahun-ajaran, kabari-rapor, ingatkan-absen-pulang. Periksa akibatnya di layar. | Bekerja sesuai alur, dan jalan kedua tidak mengirim atau membuat ganda. |
| S2 | Rekonsiliasi keuangan seluruh uji: saldo tiap akun kas dihitung ulang dari semua transaksi, dibandingkan dengan Akun Kas, Laporan Kas (layar, PDF, Excel), dan Beranda. Tulis tabel angkanya di laporan. | Sama sampai rupiah terakhir. |
| S3 | Rekonsiliasi tabungan: jumlah saldo semua murid dibandingkan dengan Saldo Tabungan, Laporan Tabungan, kas tabungan, dan tiga portal wali. | Sama. |
| S4 | Rekonsiliasi tagihan: total tagihan, terbayar, keringanan, dan sisa untuk lima murid dan seluruh sekolah dibandingkan di Tagihan, Rekap Tunggakan, Beranda, portal, PDF, dan Excel. | Sama. |
| S5 | Periksa `storage/logs/laravel.log` untuk ERROR, CRITICAL, dan LazyLoadingViolation, serta `php artisan queue:failed`. | Setiap baris galat dijelaskan asalnya dan menjadi temuan. |
