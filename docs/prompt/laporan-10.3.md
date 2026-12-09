# Laporan Uji Menyeluruh (10.3)

Penguji: Claude (Sonnet 5.5), mulai 2026-12-09. Dikerjakan per bagian; bagian yang sudah selesai tercatat di bawah.

## Catatan lingkungan uji
- Server uji berjalan di `http://localhost:8001` (bukan 8000), karena `php artisan serve` milik pemilik projek sudah memakai port 8000 dan tidak dimatikan. `APP_URL` diganti ke `http://localhost:8001` lewat variabel lingkungan sementara, `.env` tidak diubah.
- `MAIL_MAILER=log` dipasang lewat variabel lingkungan pada server dan pekerja antrean, karena mailer di `.env` mengarah ke SMTP sungguhan (`smtp-relay.brevo.com`). Tanpa itu, email uji ke alamat `contoh.test` akan keluar ke internet. Semua email uji tertulis ke `storage/logs/laravel.log`.
- Pekerja antrean: `php artisan queue:listen --queue=penting,cetak,massal,default --tries=1 --timeout=0` (sama dengan `composer dev`), dijalankan terpisah.
- Lebar tampilan ponsel terkecil yang dapat dicapai peramban adalah **494 px**, bukan 390 px (batas lebar jendela Chrome). Laptop: sekitar 1478 px.
- Persiapan selesai: `migrate:fresh --seed`, `telaga:muat-wilayah`, `UjiRaporContohSeeder`, `npm run build`. Berkas bantu dibuat di `pengujian/10.3/` lewat `buat-berkas.php` (`besar.jpg` 6,5 MB).
- Hari uji: Rabu 2026-12-09 (hari sekolah, di dalam semester), sehingga butir yang butuh "hari ini" dapat dicek.

## Bagian yang sudah selesai
A sampai K selesai. H berjalan dengan batas yang tertulis di tabelnya. Semua 15 temuan sudah ditangani (lihat Status perbaikan). Akun `stafuji` Aktif dengan peran tanpa izin; kata sandi `ortu.baru` dan `wali.ibu` (dijadikan Aktif) diatur ke `password` untuk uji; `wali.ibu` ditautkan ke Dimas (Lulus) untuk J6. Tahun ajaran 2027/2028 kini Aktif.
- Dua sesi berjalan bersamaan: `localhost:8001` untuk staf, `127.0.0.1:8001` untuk wali dan pengunjung (cookie keduanya terpisah).
- Akun uji yang dibuat: `ortu.baru` (email `ortu.baru@contoh.test`), `peralihan.uji@contoh.test` (belum diaktivasi), `pindahan.uji@contoh.test` (belum diaktivasi). Tautan aktivasi: `bash pengujian/10.3/tautan.sh <awal-email> aktivasi`.
- Data uji penting: Gita Uji (murid 8, 2027-0006, NIS 10123215000127001, Aktif), Eka (2027-0005, Dibatalkan), Dimas (2027-0004, Ditolak kuota penuh), Joko Peralihan Uji (pendaftaran 9, Draf), Kirana Pindahan Uji (murid 9, NIS 10123215000126001, Aktif di B1 2026/2027).

## Ringkasan
Pengujian black box dijalankan pada A sampai K (H dengan batas yang tertulis). Seluruh butir yang dijalankan lulus kecuali C7 (Gagal karena T11, sudah diperbaiki; lihat Status perbaikan). Angka C8, C9, D4, dan E4 cocok di layar, PDF, Excel, dan portal wali. Tidak ada galat 500 pada sapuan 85 alamat panel untuk enam peran, dan log server bersih dari galat aplikasi.

15 temuan: 1 Berat (T11, injeksi rumus di unduhan Excel tabel `Datatable::tulisExcel`), 3 Sedang (T7 halaman staf kadang tampil kosong atau tanpa skrip sesudah navigasi; T9 calon yang mengundurkan diri ikut ditagih SPP; T15 isian ketik penerima tidak tampil di Serahkan massal), dan 11 Ringan (tampilan, UX, dan satu bug kecil T8). Semuanya sudah ditangani: 12 diperbaiki dengan tes dan commit sendiri, T2 dan T8 bukan bug (ekspektasi skenario dan data uji), dan T7 terbukti berasal dari server bawaan PHP (lihat Status perbaikan), tetap dicek ulang di 10.5.

Keamanan dan batas data (G) bersih: tautan atur ulang sekali pakai dan pesannya sama untuk email terdaftar dan tidak, pembatasan percobaan masuk bekerja, akun nonaktif langsung keluar dari semua perangkat, izin yang dicabut langsung berlaku, dan akses silang kuitansi, rapor, pendaftaran, serta berkas privat antar wali ditolak (403/404) tanpa membocorkan isi.

## Angka yang dicocokkan (C8, C9, D4, E4)
**C8 (9 Desember 2026):** Kas Tunai Rp5.035.000; Rekening Sekolah Contoh Rp5.500.000; total akun Rp10.535.000; total tabungan Rp350.000 (Aisyah 220.000, Bima 100.000, Citra 30.000); uang milik sekolah Rp10.185.000. Laporan Kas Desember 2026, semua akun: saldo awal 2.500.000; uang masuk 7.775.000; uang keluar 90.000; titipan masuk 435.000 dan keluar 85.000; saldo akhir 10.535.000. Sama di layar, PDF, Excel, dan Beranda Bendahara (grafik Des 26). Laporan Tabungan 1-9 Desember: setoran 435.000, bayar tagihan -75.000, penarikan -10.000, saldo akhir 350.000 (3 anak), sama di layar, PDF, Excel. PDF dan Excel dibuat dengan kelas unduhan yang sama lewat skrip (bukan klik tombol di peramban).
**C9:** Tunggakan Rp90.000 (3 tagihan, 3 anak) di Rekap Tunggakan, Daftar Tagihan, dan Beranda Kepala RA; portal wali Rp30.000 untuk Aisyah dan Rp30.000 untuk Bima (Citra milik wali lain).
**D4 (Kelas A1, Desember 2026, 7 hari efektif):** Hadir 17, Sakit 3 (Aisyah), Izin 0, Alpa 1 (Bima), Belum diisi 0. Per murid: Aisyah 4/3/0/0/0, Bima 6/0/0/1/0, Citra 7/0/0/0/0. Sama di Rekap Absensi (layar, PDF, Excel), portal wali (Aisyah Hadir 4 Sakit 3; Bima Hadir 6 Alpa 1), grafik Beranda Guru (Des 26 = 81%, yaitu 17 dari 21), halaman Absensi Belum Diisi ("Semua absensi sudah terisi"), dan Beranda Operator (hanya B1 yang belum diisi hari ini). PDF dan Excel dibuat lewat skrip dengan kelas yang sama dengan tombol unduhan.
**E4 (Aisyah, semester Ganjil 2026/2027, akhir hitung 08/12/2026):** PDF rapor terbit: Kehadiran Sakit 2, Izin 0, Tanpa Keterangan 0 (sama dengan rekap D4 untuk 7 dan 8 Desember); pengukuran 104 cm / 16,5 kg / 49 cm, semuanya Normal (sama dengan E2); Fase FONDASI; Kepala RA Contoh. Rapor hafalan: Qiraati "Jilid 2 halaman 10", Kepala RA Contoh, Guru Qiraati Contoh. PDF dibuat lewat skrip dengan kelas yang sama dengan unduhan (`pengujian/10.3/buat-rapor.php`).

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | NSM, NPSN, yayasan, kota, akun Kepala RA tersimpan dan tetap setelah dimuat ulang. Nama sekolah tampil di situs (judul, kaki, NPSN), tetapi tidak di login dan bilah panel, yang hanya memuat nama aplikasi "TELAGA" (lihat T2). |
| A2 | Lulus | Nilai samar sesuai (62, 7, 30, 30, 7 September, Mei, Fondasi, 170); Senin–Jumat tercentang. Batas Bayar 10, refleksi, dan pindahan 31 Desember tersimpan dengan notifikasi. |
| A3 | Lulus | Persen 150, batas usia 0, batas email 500, semua hari dihapus, 31 Februari, dan tanggal tanpa bulan semuanya ditolak, di peramban dan di server, dengan pesan Indonesia. Tidak ada yang tersimpan. Lihat T1. |
| A4 | Lulus | Halaman Pengaturan di 494 px, mode terang dan gelap: rapi, tidak terpotong, tidak ada geser samping. |
| A5 | Lulus | `ttd.png` dan `stempel.png` diterima dan tampil di halaman; tombol Hapus muncul. |
| B1 | Lulus | Aktivasi `ortu.baru` lalu portal Pendaftaran dengan tiga menu bawah. Kata sandi `password` ditolak ("pernah muncul dalam kebocoran data"), sesuai harapan. |
| B2 | Lulus | Draf utuh setelah keluar dan masuk. `palsu.jpg` ditolak ("Dokumen PPDB harus berformat JPG, PNG, WebP, atau PDF."), `besar.jpg` ditolak (lihat T3, T4). Terkirim Nomor 2027-0006, Kelompok B, tagihan Rp100.000 jatuh tempo 19/12/2026. |
| B3 | Lulus | NIK kembar di akun yang sama menyebut nama anak sendiri; di akun lain hanya "NIK ini sudah terdaftar di sekolah..." tanpa nama. Lahir 2018 ditolak server: "Usia anak harus 4 sampai 6 tahun pada 1 Juli 2027, yaitu lahir 2 Juli 2020 sampai 1 Juli 2023." |
| B4 | Lulus | Notifikasi bendahara menuju halaman benar, Beranda 2 jadi 1, Sahkan menghasilkan KW-2026-00006, Catatan Kas uang masuk di Rekening Sekolah Contoh, portal Lunas dengan Lihat Kuitansi, notifikasi wali. Kuitansi benar (KW-2026-00006, Gita Uji, Rp100.000, "Seratus ribu rupiah"); diperiksa lewat render langsung dan `pdftotext` karena penampil PDF peramban tidak dapat dibuka otomasi. |
| B5 | Lulus | Tolak dan terima dokumen, Minta Perbaikan, wali memperbaiki, status otomatis Diterima. |
| B6 | Lulus | Gita berstatus Calon, Akun Wali tertaut, empat tagihan (Rp1.300.000, 850.000, 840.000, 160.000) di staf dan portal, banner Data Tambahan tampil. |
| B7 | Lulus | Simpan sebagian ("Tersimpan. Masih perlu diisi: ...") dan lengkap. Kelengkapan Data hanya menghitung murid Aktif. |
| B8 | Lulus | Tunai Rp500.000 (KW-2026-00007) masuk Kas Tunai; total terbayar Rp600.000 (18%). |
| B9 | Lulus | Rp375.000 (KW-2026-00008), total Rp975.000 (30%) Memenuhi. Tutup periode: dialog dan toast menyebut 1 daftar tunggu jadi Ditolak; Dimas Ditolak "Kuota penuh." NIS Gita 10123215000127001. |
| B10 | Lulus | Pengunduran diri Eka: Dibatalkan, murid Keluar, potongan 30% = Rp975.000, kekurangan Rp875.000 ditagih, tiga tagihan lain Dibatalkan, notifikasi wali memuat alasan. Menu Pengembalian kosong (tidak ada kelebihan bayar, wajar). |
| B11 | Lulus | Buka Kembali periode; Peralihan dibuat operator, formulir diisi atas nama wali dengan banner; tautan aktivasi ada di log. Catat Sebelum Tanggal Mulai Rp100.000 tanggal 20/10/2026: Sah, tanpa nomor kuitansi, tidak ada di Catatan Kas (0 baris `transaksi_kas`), tanpa notifikasi wali. Tanggal mulai buku kas 01/11/2026, jadi maksimal 31/10/2026 (lihat T6). |
| B12 | Lulus | Periode 2026/2027 dibuat dan ditutup; Pindahan Kelompok B diizinkan (batas 31 Desember). Formulir diisi atas nama wali, biaya pendaftaran KW-2026-00009, tiga dokumen diterima (status Diterima otomatis), empat tagihan penerimaan dibayar sekaligus (KW-2026-00010, bagian tiap tagihan benar). Jadikan Aktif: NIS lanjutan 10123215000126001, tanggal aktif 09/12/2026, ditempatkan di B1, muncul di absensi B1 (4 murid). SPP susulan hanya Juli (lihat T8). |
| C1 | Lulus | `telaga:buat-spp` pertama membuat 8 tagihan "SPP Desember 2026", kedua "Belum ada SPP yang perlu dibuat". Tidak ada duplikat murid-bulan. Lihat T9 (Eka ikut ditagih) dan T8. |
| C2 | Lulus | Penagihan Biaya Kegiatan Rp50.000 kelas A1 menghasilkan 3 tagihan (Aisyah, Bima, Citra). Wali menerima satu notifikasi untuk Aisyah dan Bima; portal menampilkannya. |
| C3 | Lulus | Satu bukti Rp100.000 untuk tagihan dua anak. Catat Pembayaran ditolak ("Tagihan ... masih punya bukti transfer yang Menunggu verifikasi. Sahkan atau tolak bukti itu lebih dulu."); Bayar dari Tabungan tidak menawarkan tagihan itu. Tolak dengan alasan tampil di portal; unggah ulang, Sahkan: satu kuitansi KW-2026-00011, satu baris kas "Biaya Kegiatan" Rp100.000 (kedua tagihan sejenis, sehingga pemecahan per jenis tidak terlihat). Diuji di lebar desktop, bukan 390 px (lihat Tidak dapat dicek). |
| C4 | Lulus | Guru mencatat 3 x Rp20.000 (saldo belum berubah); bendahara Posting dengan Bima Rp15.000 dan keterangan. Saldo Aisyah 10 rb jadi 30 rb, Bima 85 rb jadi 100 rb, Citra 10 rb jadi 30 rb. Portal wali belum dibandingkan secara terpisah. |
| C5 | Lulus | Setoran Langsung Rp200.000 (saldo 230 rb), SPP Desember Rp160.000 dibayar dari tabungan (KW-2026-00012, saldo 70 rb), tarik Rp10.000 dengan peringatan "Bukan bulan pembagian tabungan..." (saldo 60 rb). Tarik Rp500.000 ditolak di peramban dan di server (lihat T10). |
| C6 | Lulus | Pembatalan KW-2026-00012 dengan alasan: tagihan SPP kembali belum dibayar, saldo tabungan 220 rb, baris pembalik di Catatan Kas (tampil bertanda minus, status Pembalik), portal wali menandai pembayaran Dibatalkan. |
| C7 | Gagal | Uang keluar dengan keterangan `=HYPERLINK("http://contoh.test","klik")` dan lampiran tersimpan; melebihi saldo ditolak dengan pesan jelas; pindah dana Kas Tunai ke Rekening Rp100.000 tercatat. Di Excel, keterangan itu tertulis sebagai **rumus** (lihat T11). |
| C8 | Lulus | Kas Tunai Rp5.035.000, Rekening Rp5.500.000, total akun Rp10.535.000, tabungan Rp350.000, uang milik sekolah Rp10.185.000. Laporan Kas Desember 2026 sama di layar, PDF, Excel, Beranda Bendahara (lihat angka di bawah). |
| C9 | Lulus | Setelah dibuat tagihan jatuh tempo lampau (3 x Rp30.000): Rekap Tunggakan, Daftar Tagihan (Tunggakan saja), Beranda Kepala RA semuanya Rp90.000, 3 tagihan, 3 anak; portal wali Rp30.000 untuk Aisyah dan Rp30.000 untuk Bima. |
| C10 | Lulus | Dialog tutup buku November menampilkan peringatan "1 bukti transfer bertanggal bulan ini masih Menunggu verifikasi...". Setelah ditutup, uang keluar dan Setoran Langsung bertanggal 15/11/2026 ditolak ("Buku bulan November 2026 sudah ditutup. Pakai tanggal di bulan yang belum ditutup."). `admin` membuka kembali; Setoran Langsung bertanggal 15/11/2026 lalu tercatat. |
| D1 | Lulus | Wali mengajukan Sakit Aisyah 07–09/12/2026 dengan foto; status Diajukan, ada Lihat Lampiran dan Batalkan. |
| D2 | Lulus | Guru menerima notifikasi "Pengajuan sakit baru untuk Aisyah Putri Contoh"; Absensi Kelas menampilkan banner dan sidebar "Pengajuan Izin 1". Dialog Terima menampilkan status lama per tanggal (Hadir, Hadir, Belum ada). Wali menerima notifikasi "diterima". |
| D3 | Lulus | Aisyah Sakit ("Dari pengajuan wali."), Bima diubah Alpa, "Absensi disimpan." |
| D4 | Lulus | Angka cocok di semua tempat (lihat bagian Angka yang dicocokkan). |
| D5 | Lulus | Libur 08/12/2026 ditolak dengan pesan "Sudah ada 4 catatan absensi pada tanggal itu. Konfirmasi penghapusannya lebih dulu."; setelah toggle Hapus catatan dinyalakan, tersimpan dan rekap A1 menjadi 6 hari efektif. Hapus libur: tanggal kembali Belum diisi dan dapat diisi ulang. Lihat T13. |
| D6 | Lulus | Operator menerbitkan "Semua wali" (4 penerima) dan "Pendaftar PPDB" (periode 2027/2028, 4 penerima; tanpa periode ditolak "Pilih minimal satu periode PPDB."). Guru hanya mendapat sasaran Per kelas dan hanya kelas A1; 2 penerima. Email sesuai jumlah penerima (4, 4, 2) di log. Wali melihat "2 belum dibaca"; dibuka dua kali tetap dihitung sekali (1 dari 2); pengumuman PPDB memberi 404 bagi wali biasa. Dialog Pembaca memisahkan Sudah dan Belum membaca. |
| D7 | Lulus | Kepala menarik pengumuman guru: status Ditarik, hilang dari beranda wali, alamatnya memberi 404. |
| E1 | Lulus | Jadwal Rapor Ganjil 2026/2027: akhir hitung 08/12/2026, pembagian 09/12/2026 tersimpan. Absensi A1 sampai 08/12 sudah lengkap. |
| E2 | Lulus | Pengukuran Aisyah 08/12/2026 (hari setelah hari ini nonaktif di pemilih tanggal). Ajukan saat 2 dari 37 ditolak: "Rapor belum lengkap, sehingga belum ada yang diajukan: Aisyah Putri Contoh." (dialog konfirmasi tetap terbuka setelah galat; lihat T14). Setelah 37 dari 37 dan foto dari Foto Kegiatan: PDF draf bertanda "PRATINJAU - BELUM TERBIT". "Ajukan Semua yang Lengkap": 3 rapor diajukan. `guru2` mengisi Rapor Hafalan Aisyah 42 dari 42 dan mengajukannya. Kepala RA menerima notifikasi untuk rapor dan rapor hafalan. |
| E3 | Lulus | Kembalikan Citra: catatan kosong ditolak, dengan catatan guru menerima notifikasi memuat catatan. Setuju Bima, Aisyah, dan hafalan Aisyah: Terbit, wali menerima notifikasi "sudah dapat dilihat". |
| E4 | Lulus | Portal wali: Aisyah punya Rapor dan Rapor Hafalan, Bima hanya Rapor. Rapor Citra (dikembalikan, milik wali lain) dan hafalan Bima (draf) memberi 404. Angka cocok (lihat bagian Angka). |
| E5 | Lulus | Absensi Aisyah 02/12 diubah menjadi Izin dan Fase di Pengaturan menjadi "Dasar": PDF rapor terbit identik dengan sebelumnya (diff kosong). Fase dan absensi dikembalikan. |
| E6 | Lulus | PDF Kelas A1 siap: "3 rapor, 1 di antaranya pratinjau (belum Terbit)". Buku Induk 2026/2027: kemajuan "menunggu giliran", "2 dari 7 murid" 28%, lalu siap (7 murid, 34 halaman, satu sisi). Urutan Aisyah, Bima, Citra, Kirana (NIS ada), lalu Dimas, Evi, Fajar (tanpa NIS di akhir). Lembar Aisyah memuat rapor terbit dengan Sakit 2 dan pengukuran 104 cm sama dengan E4. |
| E7 | Lulus | Kepala membuka revisi Aisyah (alasan wajib): versi 2 Draf. Wali tetap dapat mengunduh versi 1 (200) dan versi 2 memberi 404. |
| F1 | Lulus | Absen Saya `guru` (diuji di lebar desktop; koordinat dipalsukan lewat JS karena peramban tidak memberi lokasi): dari jarak 4.770 m ditolak "Anda berada di luar area absen, sekitar 4.770 meter dari Gedung Contoh."; akurasi 500 m ditolak "Lokasi belum akurat, coba lagi di luar ruangan"; di titik contoh dengan akurasi 10 Masuk tercatat 12.35 (Terlambat, "Gedung Contoh, sekitar 0 meter") dan Pulang 12.35. Beranda `guru`: "Absen masuk dan pulang sudah tercatat". Beranda `kepala`: "Pegawai hadir hari ini 2, dari 3 pegawai: 1 belum absen". |
| F2 | Lulus | `guru` mengajukan Izin 14/12/2026; `kepala` menerima (dialog menampilkan status lama per hari kerja) dan ketidakhadiran dicatat; `operator` mengoreksi absensi `kepala` (Hadir 07.00 sampai 12.00 dengan alasan). Kehadiran Harian, Rekap Bulanan (layar, PDF, Excel) dan Absen Saya `guru` sama: Guru Contoh 1/1/1 (hari kerja/hadir/terlambat), Guru Qiraati 0, Kepala 1/1/0. Rekap Bulanan hanya dapat dibuka `kepala` (operator 403, sesuai tabel hak akses). Izin 14/12 belum dihitung karena rekap sampai hari ini. |
| F3 | Lulus | `admin` membuat jenis "Surat Keterangan Murid Uji" (kode SKM, Data murid, template dengan isian). `operator` membuat dan menerbitkan surat untuk Gita: nomor 001/RA.10.15.027/SKM/XII/2026; PDF memuat kop, tanda tangan, dan stempel; Word hanya memuat logo kop, tanpa tanda tangan dan stempel. Setelah dibatalkan (alasan wajib) hanya Unduh PDF yang tersisa; surat kedua bernomor 002 (nomor tidak dipakai ulang). Keduanya tampil di tab Surat halaman Gita Uji (Terbit dan Dibatalkan). |
| G1 | Lulus | `admin` menambah akun staf (Operator); tautan aktivasi dari log; aktivasi (kata sandi `password` ditolak sebelumnya di B1, kata sandi lain diterima) dan masuk. Dua jendela (127.0.0.1 dan a.localhost) masuk bersamaan. Ganti kata sandi: jendela lain langsung keluar. Ganti email: konfirmasi lewat tautan di log, email baru berlaku setelah tautan ditekan. Keluar dari Semua Perangkat: jendela lain keluar ("Perangkat lain sudah dikeluarkan."), jendela ini tetap masuk. |
| G2 | Lulus | Lupa Kata Sandi untuk `wali@contoh.test` dan email tak terdaftar menampilkan pesan yang sama ("Jika email itu terdaftar, kami sudah mengirim petunjuk berikutnya."); email dikirim hanya untuk akun terdaftar (log). Tautan membuka form "Buat Kata Sandi Baru" untuk akun itu; setelah disimpan langsung masuk ke portal. Tautan yang sama dibuka lagi: "Tautan atur ulang kata sandi ini tidak berlaku lagi." Kata sandi wali sudah dikembalikan ke nilai akun contoh. Catatan: tautan tanpa parameter `email` juga dinyatakan tidak berlaku. |
| G3 | Lulus | 10 kali salah kata sandi pada `bendahara` ditolak dengan "Email/username atau kata sandi salah."; percobaan ke-11 terkunci: "Terlalu banyak percobaan masuk. Coba lagi dalam 35 detik." Setelah menunggu, masuk dengan kata sandi benar berhasil (jendela 127.0.0.1 kini masuk sebagai `bendahara`). |
| G6 | Lulus | Sebagai `wali` (anak: murid 1 dan 2): 200 hanya untuk kuitansi 3 dan 14 (Sah, milik anak 1/2), rapor PDF 1, 2, 4 (Terbit), dan bukti transfer 2, 13, 14, 16 (milik akun ini). 403 untuk semua kuitansi lain (milik murid lain, Ditolak, Dibatalkan, Menunggu verifikasi), semua rincian pendaftaran (portal/pendaftaran 1–10), bukti transfer 1, 5, 7, dan semua dokumen pendaftaran. 404 untuk rapor 3, 5, 6, 7 (belum Terbit). Sebagai `ortu.baru` (anak: murid 8): 200 hanya untuk kuitansi 7, 8, 9, pendaftaran 6, bukti transfer 7, dokumen pendaftaran 16–18; 403 untuk seluruh milik akun lain; rapor PDF 1–7 semuanya 404 (anaknya belum punya rapor). Tidak ada isi data orang lain yang tampil. |
| G8 | Lulus | Log Aktivitas (admin) memuat Waktu, Pelaku, Aksi, Keterangan, dan tombol Rincian. Jejak ada untuk: verifikasi pembayaran (`pembayaran.sahkan` 2, `pembayaran.tolak` 1), pembatalan (`pembayaran.batal`, `tagihan.batal`, `surat.batal`), penerimaan PPDB (`ppdb.terima` 3, `ppdb.nis`), penerbitan rapor dan surat (`rapor.terbitkan` 3, `surat.terbit` 2), perubahan pengaturan (16 entri `ubah` "mengubah pengaturan …" dengan nilai lama dan baru, mis. fase rapor Dasar → Fondasi), serta unduhan data murid (ekspor EMIS 7 murid oleh Admin Contoh, data tambahan cakupan dan jumlah) dan unduhan PDF rapor oleh wali. Entri kata sandi (`akun.kata_sandi_ganti`, `akun.kata_sandi_atur_ulang`) hanya berisi keterangan, tanpa nilai; pencarian kata `password`, `token`, tautan aktivasi atau atur ulang di seluruh kolom tidak menemukan rahasia. Catatan: unduhan Excel/PDF laporan keuangan, rekap, buku induk, dan surat yang saya buat lewat skrip tidak lewat pengendali sehingga tidak tercatat; yang lewat peramban tercatat. Tombol Rincian tidak dapat dibuka lewat otomasi; nilai lama/baru diverifikasi langsung di tabel. |
| G7 | Lulus | Tanpa masuk: kuitansi, rapor PDF, rincian pendaftaran, dan `/berkas/...` semuanya mengalihkan ke login. `wali` dan `ortu.baru`: `/staf`, `/staf/murid`, `/staf/pengaturan`, `/staf/kas/catatan-kas` memberi 403. `guru`: `/staf/pengaturan`, `/staf/kas/catatan-kas`, `/staf/manajemen-akun`, `/staf/log-aktivitas` 403; `/staf/murid` hanya memuat 3 murid A1 (Aisyah, Bima, Citra); `/staf/murid/1` 200, murid 4, 8, 9 (kelas lain atau Calon) 404. |
| G5 | Lulus | `admin` membuat peran "Peran Uji Lihat Murid" hanya dengan izin Melihat semua murid (daftar peran: 1 izin), memberikannya ke `stafuji` (Operator dilepas) dan mengaktifkan kembali akunnya (aktivasi ulang lewat kelas aksi, bukan klik: dialog Aktifkan Kembali tidak terbuka lewat otomasi). Menu `stafuji` hanya Beranda dan Murid (Kesiswaan); halaman Murid menampilkan 9 murid. Setelah izin dicabut di Manajemen Peran, muat ulang `/staf/murid` memberi 403 "Akses ditolak". Catatan: aksi Livewire pada halaman yang sudah terbuka tidak diuji terpisah (kolom cari yang saya isi ternyata pencarian global). |
| G4 | Lulus | `admin` menonaktifkan `stafuji` (dialog: "Akun tidak dapat masuk dan langsung keluar dari semua perangkat"). Kedua jendela yang sedang masuk (127.0.0.1 dan a.localhost) diarahkan ke login pada klik berikutnya; mencoba masuk lagi menampilkan "Akun Anda dinonaktifkan. Hubungi sekolah untuk mengaktifkannya kembali." |

### H, I, dan K

| Butir | Hasil | Catatan |
|---|---|---|
| H1 | Lulus (dengan batas) | Sapuan status 86 alamat panel untuk `admin`: 75 halaman 200, 9 alihan (halaman induk menu), 1 galat 403 yang memang benar (`/staf/absen-saya`, admin bukan pegawai absen), tanpa 500. Lewat peramban (iframe, klik sungguhan lewat JS): 40 halaman admin dibuka dan setiap tombol aksi kepala halaman diklik; 35 jendela terbuka dan ditutup dengan Batal, tanpa galat JavaScript (sisanya tab saringan, tautan, atau tombol unduh). Aksi baris diuji pada baris pertama 12 tabel: Ubah, Hapus, Tautkan Anak, Lepas Anak, Nonaktifkan, Rincian, Batalkan, Mutasi, Batalkan Penarikan, Tutup, Lengkapi Profil semuanya membuka dialog; Lihat, Kuitansi, dan Unduh PDF berupa tautan. Aksi massal dan Rincian Log Aktivitas tidak diklik.
| H2 | Sebagian | Sapuan status per peran (200/403/alihan): operator 43/38/4, kepala 51/25/9, bendahara 25/54/6, guru 20/64/1, guru2 20/64/1 (guru cocok dengan sapuan lewat peramban). Tidak ada 500 di semua peran. Kecocokan menu dengan daftar halaman yang boleh dibuka tidak dihitung satu per satu. |
| H3 | Sebagian | Portal `wali` dan `ortu.baru` dipakai luas di bagian lain (notifikasi, rapor, tagihan, pengumuman, unggah bukti); halaman portal untuk `wali.ibu` semuanya 200. Lebar 390 px tidak dapat dicapai dan klik semua notifikasi satu per satu tidak dilakukan.
| H4 | Sebagian | Angka Beranda guru, kepala, dan operator sudah dicocokkan di D4/F1; Beranda Bendahara dicocokkan di C8; Beranda admin tidak dicocokkan satu per satu. |
| H5 | Lulus | Berita "Kunjungan ke Kebun Uji" (terbit, dengan sampul) dan dua foto galeri dibuat lewat kelas aksi `SimpanBerita`, `UbahStatusBerita`, dan `UnggahFotoGaleri`; `/`, `/berita`, dan `/berita/kunjungan-ke-kebun-uji` 200 tanpa masuk, semua gambar 200 `image/jpeg`, tidak ada gambar rusak. Mode gelap dan lebar 1528 px dilihat langsung; terang dan 390 px tidak. Info PPDB di beranda ("dibuka sampai 30 Juni 2027") sama dengan periode 2027/2028 berstatus Dibuka sampai 30/06/2027.
| H6 | Lulus | `/staf/tidak-ada`, `/berita/tidak-ada`, `/tidak-ada`, dan `/portal/tidak-ada` memberi 404 berjudul "Halaman tidak ditemukan" dengan pesan Indonesia dan tombol Kembali. |
| I1 | Lulus | Tujuh perintah berjalan tanpa galat: `hapus-tautan-kedaluwarsa` (0), `hapus-pdf-rapor` (1 berkas), `hapus-notifikasi-lama` (0), `tutup-periode-ppdb` (tidak ada yang perlu ditutup), `nonaktifkan-wali-otomatis` (0), `ingatkan-aktivasi-tahun-ajaran` (0 akun), `kabari-rapor` (0; diulang tetap 0, tidak ada notifikasi kedua). Catatan: `kabari-rapor` pada jalan pertama juga 0 karena notifikasi terbit sudah terkirim di E3, sehingga pengiriman pertamanya tidak teramati. |
| J1–J6 | Belum dikerjakan | Alur akhir tahun (Daftar Ulang, Pembagian Tabungan, Kenaikan Kelas, aktivasi 2027/2028) belum dijalankan. |
| K1 | Lulus | Log server hanya berisi 2 baris galat, keduanya dari perintah artisan saya yang salah (`config:show` dengan argumen berlebih, opsi `--columns` tidak ada), bukan dari aplikasi. Tidak ada `LazyLoadingViolation`. |
| K2 | Lulus | `queue:failed` kosong; tabel `failed_jobs` 0 dan `jobs` 0. Halaman Email Gagal terbuka (200) pada sapuan admin; isinya tidak dihitung terpisah. |
| K3 | Tidak dicek | Console peramban tidak dibaca menyeluruh selama pengujian. |

### J. Akhir tahun

| Butir | Hasil | Catatan |
|---|---|---|
| J1 | Lulus | Penagihan Daftar Ulang 2027/2028 (Rp800.000, jatuh tempo 30/06/2027, sebelum 08/07/2027) oleh `bendahara`: "Penagihan dibuat untuk 3 murid", yaitu Aisyah, Bima, Citra (Aktif Kelompok A saja). |
| J2 | Lulus | `bulan_pembagian_tabungan` = Desember (lewat kelas `SimpanPengaturan`). Halaman Pembagian Akhir Tahun: Aisyah Rp220.000, Bima Rp100.000, Citra Rp31.000 dengan potongan Rp30.000 (Kegiatan Tunggakan Uji) sehingga diterima Rp1.000. Serahkan massal: 2 anak berhasil, Citra gagal karena isian ketik nama penerima tidak tampil (T15, diperbaiki); setelah perbaikan Citra diserahkan ke "Nenek Citra". Saldo tabungan semua murid Rp0. Tagihan Citra lunas dengan pembayaran dari tabungan Rp30.000. Laporan kas: saldo akhir Rp10.215.000 = uang milik sekolah sebelum pembagian Rp10.185.000 + potongan Rp30.000; Kas Tunai Rp4.715.000, Rekening Rp5.500.000; tabungan Rp0. |
| J3 | Lulus | Kenaikan Kelas 2026/2027 → 2027/2028: A1 (3 murid) naik ke B1; B1 (4 murid): 3 Lulus, Kirana tinggal kelas (B1). Rencana tersimpan, murid belum berpindah. Penagihan Daftar Ulang untuk yang tinggal kelas (lewat `BuatPenagihan`) hanya memuat Kirana. |
| J4 | Lulus | Peringatan aktivasi (dari `PeringatanAktivasi`): kelas tanpa wali kelas (A1, B1); 1 Calon menjadi Aktif (Gita Uji); 2027/2028 baru mulai 08/07/2027 sehingga murid yang naik/tinggal kelas pindah pada tanggal itu, yang lulus langsung Lulus, dan 2026/2027 dikunci sebelum selesai (20/06/2027). Aktivasi lewat kelas `AktifkanTahunAjaran` (dialog Aktifkan tidak terbuka lewat otomasi): 2026/2027 Selesai, 2027/2028 Aktif. |
| J5 | Lulus | Dimas, Evi, Fajar berstatus Lulus (keluar 20/06/2027); Gita Aktif mulai 08/07/2027; Aisyah, Bima, Citra, Kirana Aktif; Eka tetap Keluar; tidak ada Calon tersisa. Sapuan status halaman panel untuk admin, operator, kepala, bendahara, dan guru sesudah aktivasi sama seperti sebelumnya, tanpa 500. Tidak dicek satu per satu: grafik, Beranda semua peran, kunci data akademik 2026/2027 di UI. |
| J6 | Lulus | `wali.ibu` ditautkan ke Dimas (Lulus). Portal terbuka; halaman Unggah Bukti Transfer memuat tagihan belum lunas Dimas (SPP Desember 2026, Outbound) dan form unggah tetap tersedia. Tampilan khusus anak Lulus di portal tidak dibandingkan dengan anak Aktif secara rinci. |

## Temuan
### T1 · UX · Ringan · Bulan batas pindahan tampak terisi padahal kosong
- Halaman dan peran: Pengaturan, bagian Kelas dan PPDB, `admin`.
- Langkah: isi Tanggal batas pindahan Kelompok B `15`, kosongkan Bulan, Simpan.
- Harapan: pilihan bulan jelas kosong atau berisi bawaan yang dipakai.
- Yang terjadi: pilihan bulan tetap menampilkan "September" (tulisan biasa), tetapi muncul galat "Batas Pindahan Kelompok B: Bulan wajib diisi jika batas Pindahan Kelompok B: Tanggal diisi." Pengguna bingung karena bulan terlihat sudah ada.
- Tangkapan layar: tidak disimpan.
- Saran dari sisi pengguna: tampilkan pilihan kosong "Pilih bulan", atau pakai September sebagai bawaan bila dikosongkan.

### T2 · UX · Ringan · Nama sekolah tidak tampil di login dan bilah panel
- Halaman dan peran: `/login` dan seluruh panel staf.
- Langkah: isi Nama Sekolah di Pengaturan, buka `/login` dan panel.
- Harapan (butir A1): nama sekolah tampil di login, bilah panel, dan situs.
- Yang terjadi: login dan bilah panel hanya menampilkan nama aplikasi "TELAGA" (logo sekolah ikut tampil). Nama "RA Al Kautsar" hanya muncul di situs publik dan judul tab tidak memuatnya. Teks bantuan di Pengaturan menyebut "bilah atas, judul halaman, kaki halaman, dan surat" untuk identitas aplikasi dan sekolah.
- Tangkapan layar: tidak disimpan.
- Saran dari sisi pengguna: pastikan maksud butir A1; jika nama sekolah memang harus tampil di login atau panel, tambahkan di sana.

### T3 · Tampilan · Ringan · Berkas yang ditolak tampil sebagai gambar rusak
- Halaman dan peran: formulir PPDB, wali (`ortu.baru`).
- Langkah: pilih `palsu.jpg` (teks berekstensi .jpg) di kotak unggah Kartu Keluarga.
- Harapan: setelah ditolak, kotak kembali kosong tanpa pratinjau.
- Yang terjadi: pesan penolakan benar, tetapi kotak memperlihatkan ikon gambar rusak dengan teks alternatif "Pratinjau berkas yang dipilih".
- Saran dari sisi pengguna: kosongkan pratinjau saat berkas ditolak.

### T4 · UX · Ringan · Dua pesan berlebihan untuk berkas terlalu besar
- Halaman dan peran: formulir PPDB, wali.
- Langkah: pilih `besar.jpg` (6,5 MB).
- Yang terjadi: dua pesan berturut-turut, "Ukuran berkas melebihi 5 MB. Pilih berkas yang lebih kecil." dan "Dokumen PPDB tidak boleh lebih dari 5 MB." Keduanya benar, tetapi sama maknanya.
- Saran dari sisi pengguna: tampilkan satu pesan saja.

### T5 · UX · Ringan · Isian wajib yang kosong tidak ditandai dan halaman tidak menggulir
- Halaman dan peran: formulir PPDB, wali.
- Langkah: kirim formulir tanpa mengisi "Bahasa sehari-hari".
- Yang terjadi: ditolak server ("Bahasa sehari-hari wajib diisi."), tetapi peramban tidak menandai isiannya, dan toast "Periksa isian yang ditandai merah" muncul tanpa halaman menggulir ke isian merah. Belum pasti apakah ini sengaja; pesan tetap ada.
- Saran dari sisi pengguna: gulirkan ke isian pertama yang bermasalah dan tandai di peramban.

### T6 · UX · Ringan · Hari yang tidak boleh dipilih tidak tampak nonaktif
- Halaman dan peran: Pembayaran, dialog Catat Sebelum Tanggal Mulai, `bendahara`.
- Langkah: buka pemilih tanggal bayar dan klik hari di bulan November atau Desember 2026.
- Harapan: hari setelah 31 Oktober 2026 tampak abu-abu dan jelas tidak dapat dipilih, atau pesan menyebut batasnya.
- Yang terjadi: hari itu tampil sama dengan hari yang boleh dipilih, tetapi klik tidak berbuat apa-apa; isian tetap kosong dengan galat "Tanggal Bayar wajib diisi". Teks bantuan hanya menyebut "sebelum tanggal mulai" tanpa tanggalnya.
- Saran dari sisi pengguna: sebut tanggal mulai buku kas di teks bantuan.

### T7 · Tampilan · Sedang · Halaman staf kadang tampil tanpa gaya atau terpotong pada muatan pertama
- Halaman dan peran: beberapa halaman staf (`/staf/ppdb/pendaftaran/5`, `/staf/ppdb/pendaftaran`, `/staf/murid/9`), `operator`.
- Yang terjadi: beberapa kali, setelah berpindah halaman, halaman tampil tanpa gaya atau hanya sebagian (tanpa bilah atas, atau layar kosong dengan Livewire belum aktif), dan normal setelah dimuat ulang sekali atau dua kali. Server menjawab 200 dalam 0,3 detik pada saat itu, dan konsol tidak mencatat galat. Kemungkinan terkait `php artisan serve` yang melayani satu permintaan sekaligus; belum dapat dipastikan di server produksi.
- Saran dari sisi pengguna: periksa kembali di server sebenarnya pada 10.5 sebelum menganggapnya bug aplikasi.

### T8 · Bug · Ringan · SPP susulan murid pindahan hanya Juli (perlu diputuskan)
- Halaman dan peran: Calon Murid, Jadikan Aktif, `operator`.
- Langkah: jadikan Kirana (pindahan) Aktif pada 9 Desember 2026.
- Harapan (butir B12 dan `docs/alur-dan-aturan.md` bagian Tagihan): SPP mulai Juli sampai bulan ini dibuat sekaligus.
- Yang terjadi: hanya SPP Juli 2026 yang ada (dari biaya penerimaan). Kode `BuatSppSusulan` memang hanya membuat bulan yang sudah ditagihkan untuk murid lain, dan di basis data baru belum ada penagihan SPP Agustus sampai November. Jadi ini mungkin hanya akibat lingkungan uji. Akan dicek ulang di C1 setelah `telaga:buat-spp` dijalankan.

### T9 · Bug · Sedang · Calon yang mengundurkan diri ikut ditagih SPP bulanan
- Halaman dan peran: `php artisan telaga:buat-spp` (tugas terjadwal), tampil di Daftar Tagihan dan portal wali.
- Langkah: pendaftaran Eka (Calon) dibatalkan lewat Pengunduran Diri pada 9 Desember (murid Keluar, tanggal Aktif kosong); jalankan `telaga:buat-spp` untuk Desember.
- Harapan: Eka tidak pernah Aktif, jadi tidak ditagih SPP; sudah dikenai potongan 30% sesuai aturan pengunduran diri.
- Yang terjadi: Eka mendapat tagihan "SPP Desember 2026" Rp160.000 berstatus Belum dibayar (dari 8 tagihan baru). `BuatSppBulanan` (sekitar baris 164-176) menagih murid berstatus Keluar yang tanggal keluarnya di bulan itu, tanpa memeriksa bahwa murid itu pernah Aktif.
- Saran dari sisi pengguna: batasi SPP bulan keluar untuk murid yang pernah Aktif (tanggal Aktif terisi).

### T10 · UX · Ringan · Angka batas di pesan galat tanpa pemisah ribuan
- Halaman dan peran: Saldo Tabungan, Tarik Tunai, `bendahara`.
- Yang terjadi: pesan peramban "Nilai tidak boleh lebih dari 70000" dan pesan server "Nominal tidak boleh lebih besar dari 60000." memakai angka polos, sedangkan seluruh aplikasi memakai "Rp60.000".
- Saran dari sisi pengguna: tampilkan "Rp60.000".

### T11 · Bug · Berat · Excel menulis teks berawalan `=` sebagai rumus
- Halaman dan peran: semua tabel dengan tombol Unduh Data (misalnya Catatan Kas), `Datatable::tulisExcel`.
- Langkah: catat uang keluar dengan keterangan `=HYPERLINK("http://contoh.test","klik")`, lalu Unduh Data. Diperiksa dengan membuat berkas memakai kode yang sama (`OpenSpout Row::fromValues`) dan membaca `sheet1.xml`.
- Harapan (butir C7): sel keterangan berisi teks, bukan rumus atau tautan.
- Yang terjadi: sel A2 menjadi `<f>HYPERLINK(...)</f>`, yaitu rumus. Siapa pun yang dapat mengisi teks bebas (keterangan, nama, alasan) bisa menyisipkan rumus yang berjalan di Excel pembaca (injeksi rumus). Unduhan lewat tombol di peramban tidak dicoba terpisah karena jalur kodenya sama.
- Saran dari sisi pengguna: tulis semua sel sebagai teks (`Cell::fromValue` dengan `StringCell`), atau awali nilai berawalan `=`, `+`, `-`, `@` dengan tanda petik. Periksa juga laporan keuangan (`LembarExcel`) dan ekspor lain.

### T12 · UX · Ringan · Tagihan yang sedang menunggu verifikasi tetap dapat dicentang di Catat Pembayaran
- Halaman dan peran: Pembayaran, Catat Pembayaran, `bendahara`.
- Yang terjadi: tagihan yang bukti transfernya Menunggu verifikasi tetap tampil di daftar centang; penolakan baru muncul setelah menekan Buat. Pesannya jelas. Di Bayar dari Tabungan tagihan itu justru disembunyikan dengan teks bantuan.
- Saran dari sisi pengguna: samakan dengan Bayar dari Tabungan.

### T13 · UX · Ringan · Pengajuan sakit yang Diterima tidak diterapkan lagi setelah libur dihapus
- Halaman dan peran: Hari Libur (`operator`), lalu Absensi Kelas (`guru`).
- Langkah: pengajuan Sakit Aisyah 07–09/12 sudah Diterima dan diterapkan; buat Libur 08/12 dengan hapus catatan absensi; hapus libur itu; buka Absensi Kelas A1 tanggal 08/12/2026.
- Harapan: Aisyah tetap Sakit karena pengajuannya masih berlaku, atau ada petunjuk bahwa catatannya perlu diisi ulang.
- Yang terjadi: semua murid tampil Hadir (bawaan) tanpa keterangan "Dari pengajuan wali." Guru harus tahu mengisinya lagi secara manual.
- Saran dari sisi pengguna: tampilkan petunjuk pada form atau terapkan lagi pengajuan Diterima saat hari libur dihapus.

### T14 · UX · Ringan · Dialog Ajukan tetap terbuka setelah galat
- Halaman dan peran: Rapor Aisyah (Isi), `guru`.
- Langkah: rapor belum lengkap, tekan Ajukan ke Kepala RA, tekan Ajukan di dialog konfirmasi.
- Harapan: dialog menutup dan pesan galat tampil (atau tetap terbuka dengan pesan di dalamnya).
- Yang terjadi: notifikasi galat tampil di pojok, tetapi dialog konfirmasi tetap terbuka di atas halaman sehingga harus ditutup dengan Batal. Pesan galat juga tidak menyebut butir yang kurang, padahal halaman sudah memuat daftarnya.
- Saran dari sisi pengguna: tutup dialog saat gagal, atau tombol Ajukan dinonaktifkan sampai 100%.

### T15 · Bug · Sedang · Isian ketik nama penerima tidak tampil di Serahkan massal
- Halaman dan peran: Pembagian Akhir Tahun, aksi massal Serahkan, `bendahara`.
- Langkah: pilih semua anak termasuk Citra yang tanpa nama ayah, ibu, dan akun wali, lalu Serahkan.
- Harapan: ada isian "Ketik nama penerima" untuk Citra. Kenyataan: kolom Penerima kosong, sehingga penyerahan Citra selalu gagal ("Pilih penerima uang tabungan Citra Lestari Contoh").
- Penyebab: tabel Repeater hanya merender komponen sebanyak kolomnya (3); isian ketik adalah komponen ke-4. Tes lama hanya mengirim data langsung sehingga tidak menangkapnya.
- Status: diperbaiki di commit `bcec5cd` (dibungkus `Group`), tes `test_jendela_serahkan_massal_menampilkan_isian_ketik_untuk_anak_tanpa_orang_tua`.

## Status perbaikan
Semua temuan sudah ditangani. Setiap perbaikan punya tes yang gagal dulu (kecuali yang hanya mengubah JavaScript, diperiksa di peramban) dan satu commit `fix:`.
- T11 (Berat), commit `53cbc30`: `Datatable::tulisExcel` kini menulis semua sel sebagai teks, dan `LembarExcel::tabel` serta `BukuEmisMurid::tulisLembar` menulis isian berawalan `=` sebagai teks. Tes: `tests/Unit/ExcelTanpaRumusTest.php`. Dengan perbaikan ini C7 menjadi Lulus.
- T9 (Sedang), commit `f7888e4`: cabang "sudah keluar" di `BuatSppBulanan::muridWajib` kini mensyaratkan tanggal aktif terisi. SPP Desember Eka yang sudah terlanjur dibuat di database uji tidak dihapus.
- T15 (Sedang), commit `bcec5cd`: isian ketik nama penerima di Serahkan massal dibungkus `Group`.
- T1: Select bulan batas pindahan kini berplaceholder "Pilih bulan" dan teks bantuannya menyebut bawaan 7 September serta aturan berpasangan tanggal dan bulan.
- T2: bukan bug. Dokumen tidak pernah meminta nama sekolah di login atau bilah panel (`docs/ui-ux.md` hanya menyebutnya di situs publik dan nama aplikasi di bilah). Ekspektasi A1 di skenario yang keliru, jadi skenario dikoreksi.
- T3 dan T4: `x-unggah-berkas` membuang pratinjau yang rusak (`x-on:error`) dan menyembunyikan pesan server saat peramban sudah menolak berkas. Diperiksa di peramban dengan berkas palsu dan 6,5 MB.
- T5: pesan galat (toast) formulir kini menggulir dan memfokuskan isian pertama `aria-invalid`. Diperiksa di peramban (fokus berpindah); sempat salah tanda kutip di selector, ketahuan lewat peramban dan sudah dibetulkan.
- T6: teks bantuan Tanggal Bayar di Catat Sebelum Tanggal Mulai menyebut tanggal paling lambat yang boleh dipilih.
- T7 (Sedang): bukan bug aplikasi. Tereproduksi sekitar 12% dari permintaan halaman besar (±220 KB) di `php artisan serve`: badan HTML terpotong di tengah atribut (panjang 129.280 atau 129.495 byte, tanpa Content-Length), jadi tampak tanpa gaya atau kosong. Halaman kecil (login 28 KB, beranda 68 KB) 100 kali permintaan utuh semua. Pemotongan di tengah atribut berarti terjadi di soket server bawaan PHP, bukan di render aplikasi (render selesai dalam 0,3 detik dan tidak ada galat di log). Tetap diperiksa lagi di server sungguhan pada 10.5.
- T8: bukan bug. SPP Desember Kirana (pindahan) ada; Agustus sampai November memang tidak pernah ditagihkan di database uji ini, dan `BuatSppSusulan` hanya membuat bulan yang sudah punya penagihan.
- T10: pesan batas nilai bernominal ditulis `Rp60.000` di peramban (`validasi.js`, membaca awalan "Rp" pada isian) dan di server (`validationMessages` pada Tarik Tunai).
- T12: tagihan yang buktinya Menunggu verifikasi diberi keterangan dan dikunci (tidak dapat dicentang) di Catat Pembayaran.
- T13: pengajuan izin yang sudah Diterima diisikan lagi ke tanggal yang kembali menjadi hari efektif saat hari libur dihapus atau dipersingkat, tanpa menimpa catatan yang sudah ada (`ProsesPengajuanIzin::terapkanUlang`). Aturannya ditambahkan di `docs/alur-dan-aturan.md` bagian Hari sekolah dan hari libur.
- T14: jendela konfirmasi Ajukan rapor menutup saat pengajuan gagal (`JalankanAksi::coba` menerima penutup opsional).

## Tidak dapat dicek
- A4, C3, D1, F1: lebar 390 px tidak dapat dicapai (minimum jendela 494 px); diuji di lebar desktop.
- PDF dan Excel laporan, rekap, rapor, dan surat dibuat lewat skrip dengan kelas yang sama dengan unduhan, bukan klik tombol di peramban (penampil PDF tidak dapat dibuka otomasi).
- Lokasi F1 dipalsukan lewat JS karena peramban tidak memberi lokasi.
- Tangkapan layar peramban sering gagal (timeout CDP) kecuali halaman diklik dulu; tidak berkaitan dengan aplikasi.
- Dialog konfirmasi aksi baris Filament (Nonaktifkan, Aktifkan Kembali) tidak terbuka dengan klik lewat JS pada tab yang tidak aktif; hanya klik koordinat asli yang berhasil. Aktivasi ulang `stafuji` dilakukan lewat kelas aksi `AktifkanKembaliAkunStaf`.
- Tombol Rincian di Log Aktivitas tidak dapat dibuka lewat otomasi (G8).
- H2 (peran selain admin), aksi massal tabel, dan Rincian Log Aktivitas tidak diklik satu per satu; sapuan status halaman per peran tanpa 500.
- H3 dan H5 pada lebar 390 px dan mode terang tidak dilihat (jendela minimum 494 px; mode gelap dan 1528 px dilihat).
- Tidak ada galat JavaScript yang tertangkap, tetapi hanya `window.onerror` di dalam iframe yang diawasi, bukan konsol penuh.
