# Laporan Pemeriksaan Tahap 3
Tanggal: 04/12/2026, model: Gemini

> Catatan bulan uji: **B-1** = November 2026, **B0** = Desember 2026.

## Ringkasan
- Butir skenario: Lulus 39, Gagal 2, Tidak dapat dicek 0
- Temuan: Bug 4, Tampilan 4, UX 3

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Pratinjau menampilkan 2 baris berstatus "Siap" dan 0 kesalahan. Pesan setelah simpan: "2 tunggakan lama disimpan, total Rp460.000. Tagihannya tampil di Daftar Tagihan." |
| A2 | Lulus | Pratinjau 2 murid (Citra Rp250.000, Dimas Rp120.000), pesan "Saldo awal tabungan 2 murid disimpan, total Rp370.000." Jumlah baris Catatan Kas tetap 8 (tidak berubah). |
| A3 | Lulus | Pesan setelah buat SPP B0: "SPP Desember 2026 dibuat untuk 6 murid." Baris SPP B0 tampil di Penagihan untuk 6 murid. |
| A4 | Lulus | Tagihan Aisyah menampilkan SPP Oktober 2026 (jatuh tempo 31/10/2026 berwarna merah, Belum dibayar), SPP B0 (Belum dibayar), dan Outbound Contoh (Menunggu verifikasi). |
| A5 | Lulus | Pesan "Bukti transfer terkirim. Bendahara akan memeriksanya." dan status SPP Oktober 2026 berubah menjadi Menunggu verifikasi. Catatan: isian Jumlah Transfer tampak kosong saat halaman terbuka dari "Bayar Tagihan Ini" (lihat T3). |
| A6 | Gagal | Mengklik kartu "Bukti transfer menunggu verifikasi" di Beranda Bendahara membuka bukti SPP Oktober Rp160.000 yang baru diunggah (04/12/2026 07.40), bukan bukti paling lama Outbound Rp50.000 (04/12/2026 07.34). Lihat T2. |
| A7 | Lulus | Pengesahan bukti SPP Aisyah Rp160.000 menghasilkan pesan "Pembayaran Sah dengan kuitansi KW-2026-00003." dan status Sah di Daftar Pembayaran. Pengurutan kolom Tanggal Bayar naik/turun berfungsi. |
| A8 | Lulus | Baris "Pembayaran SPP KW-2026-00003" Rp160.000 masuk di Rekening Sekolah Contoh dengan tanggal 03/12/2026 (kemarin). Pengurutan kolom Tanggal naik/turun berfungsi. |
| A9 | Lulus | Di `storage/logs/laravel.log` terdapat email berjudul "Pembayaran Rp160.000 sudah diterima" dengan nomor `KW-2026-00003` ke `wali@contoh.test` dan `wali.ibu@contoh.test`. Catatan: badan email masih mengandung teks Inggris (lihat T6). |
| A10 | Lulus | Kuitansi `/kuitansi/4` menghasilkan PDF ukuran A5 mendatar (595,28 × 419,53 pt), memuat nama Aisyah Putri Contoh, SPP Oktober 2026, Rp160.000, dan "Terbilang: Seratus enam puluh ribu rupiah". |
| A11 | Lulus | Pesan "Setoran dicatat. 2 anak. Saldo bertambah setelah Bendahara memposting." Daftar Setoran hanya menampilkan satu baris tab status (Semua, Dicatat, Diposting, Dibatalkan). |
| A12 | Lulus | Posting ditolak dengan pesan "Keterangan wajib diisi untuk Bima Saputra Contoh, karena nominal diterima berbeda dari yang dicatat." Jendela tetap terbuka. |
| A13 | Lulus | Setelah mengisi keterangan "Uang kurang 5000", pesan "Setoran diposting." muncul; baris berubah menjadi Diposting dengan Nominal Diterima Rp30.000. |
| A14 | Lulus | Pesan "1 murid dibayar dari tabungan, 5 dilewati." Murid yang dilewati tampil sebagai daftar berpoin per murid dengan nama tebal; Citra Lestari Contoh terbayar lunas. |
| A15 | Lulus | Pesan "Buku bulan November 2026 ditutup." dan B-1 langsung tampil di tabel. Tanpa muat ulang, tombol langsung berubah menjadi "Tutup Buku" nonaktif dengan petunjuk bulan B0 dapat ditutup mulai tanggal 1 bulan berikutnya. |
| A16 | Lulus | Uang keluar bertanggal 15/11/2026 (B-1) ditolak dengan pesan "Buku bulan November 2026 sudah ditutup. Pakai tanggal di bulan yang belum ditutup." Jendela ditutup dengan Batal. |
| A17 | Lulus | Saldo Akun Kas cocok dengan hitungan manual: Kas Tunai **Rp500.000** dan Rekening Sekolah Contoh **Rp5.360.000**. Pengurutan kolom Nama berfungsi. |
| A18 | Lulus | Saldo Tabungan cocok dengan hitungan manual: Aisyah Rp30.000, Bima Rp95.000, Citra Rp100.000, Dimas Rp120.000, Evi Rp0, Fajar Rp0. Pengurutan kolom Murid berfungsi. |
| B1 | Lulus | Keempat halaman tabungan (Saldo Tabungan, Setoran, Pembagian Akhir Tahun, Impor Saldo Awal) terbuka tanpa galat. Tangkapan layar disimpan di `B1-saldo.png`, `B1-setoran.png`, `B1-pembagian.png`, `B1-impor.png`. |
| B2 | Lulus | Jendela Mutasi Tabungan Aisyah Putri Contoh menampilkan riwayat setoran (Rp10.000 lalu Rp20.000) beserta saldo berjalan (Rp10.000 lalu Rp30.000). |
| B3 | Lulus | Jendela Posting untuk setoran contoh Rp15.000 tampil lebar (896 px), tabel Nama Murid / Dicatat / Diterima / Keterangan rapi tanpa terpotong. Ditutup dengan Batal. |
| B4 | Lulus | Setoran Langsung Rp50.000 untuk Evi Rahmawati Contoh berhasil ("Setoran langsung dicatat."); saldo Evi menjadi Rp50.000. |
| B5 | Lulus | Bayar Tagihan SPP B0 Dimas dari tabungan ditolak: "SPP Desember 2026 Dimas Pratama Contoh tidak boleh dicicil, dan saldo tabungan Dimas Pratama Contoh (Rp120.000) tidak cukup untuk melunasi sisanya, Rp160.000." Saldo Dimas tetap Rp120.000. |
| B6 | Gagal | Peringatan di luar bulan pembagian (Mei) tampil dan Keterangan wajib diisi, tetapi pilihan `Penerima*` yang wajib diisi tidak punya opsi sama sekali untuk Evi Rahmawati Contoh sehingga penarikan Rp10.000 tidak bisa disimpan dan saldo Evi tetap Rp50.000. Lihat T1. |
| B7 | Lulus | Pada kelas A1, memilih SPP B0 untuk Bima (saldo Rp95.000, kurang dari SPP Rp160.000) tetap menghasilkan potongan Rp0 (lihat T8). Saat menambahkan Uang Pangkal Bima (boleh dicicil), kolom Potongan berubah menjadi Rp95.000 dan Diterima Orang Tua menjadi Rp0. |
| B8 | Lulus | Halaman Cetak Tanda Terima menampilkan tabel Kelas A1 dengan kolom Nama Penerima dan Tanda Tangan serta angka yang sama dengan layar (Aisyah Rp30.000/Rp0/Rp30.000, Bima Rp95.000/Rp95.000/Rp0, Citra Rp100.000/Rp0/Rp100.000). Tangkapan layar: `B8.png`. |
| B9 | Lulus | Menyerahkan Aisyah dan Bima sekaligus berhasil ("2 anak diserahkan."); saldo keduanya menjadi Rp0, dan potongan Rp95.000 Bima tercatat di Daftar Pembayaran sebagai pembayaran Dari tabungan (`KW-2026-00005`, Sah). |
| C1 | Lulus | Batalkan Saldo Awal Dimas dengan alasan berhasil ("Saldo awal dibatalkan."); saldo Dimas menjadi Rp0. |
| C2 | Lulus | Template hasil unduh (`template-impor-saldo-tabungan.xlsx`) kembali memuat baris `Dimas Pratama Contoh · B1 · #4`. |
| C3 | Lulus | Impor ulang berkas dengan saldo Dimas 125.000 berhasil ("Saldo awal tabungan 1 murid disimpan, total Rp125.000."); saldo Dimas menjadi Rp125.000. |
| C4 | Lulus | Mengunggah ulang berkas yang sama ditolak di pratinjau: "Baris 4: Dimas Pratama Contoh sudah punya saldo awal. Batalkan dulu di halaman Saldo Tabungan jika salah." Tombol Simpan Impor nonaktif. Catatan tampilan: lencana "Kesalahan" terpotong (lihat T7). |
| C5 | Lulus | Batalkan Saldo Awal untuk Citra ditolak: "Saldo tabungan Citra Lestari Contoh hanya Rp100.000, tidak cukup untuk Rp250.000. Saldo tabungan tidak boleh kurang dari nol." Saldo Citra tetap Rp100.000. |
| D1 | Lulus | Pada layar 360 × 740 mode terang, Beranda, Tagihan, Unggah Bukti, dan Tabungan tampil rapi tanpa geser samping dan bilah menu bawah tidak menutupi tombol kirim. Tangkapan layar: `D1-beranda.png`, `D1-tagihan.png`, `D1-unggah.png`, `D1-tabungan.png`. |
| D2 | Lulus | Mode gelap lewat tombol bulan di kanan atas aktif dan bertahan di keempat halaman, seluruh teks dan kartu terbaca jelas tanpa latar putih yang tertinggal. Tangkapan layar: `D2-beranda.png`, `D2-tagihan.png`, `D2-unggah.png`, `D2-tabungan.png`. |
| D3 | Lulus | Pemilih anak mengganti tampilan Tagihan (Sisa Tagihan Rp365.000: Uang Pangkal Sebagian Rp205.000, SPP B0 Rp160.000, Outbound Lunas) dan Tabungan ke Bima Saputra Contoh. |
| D4 | Lulus | Unggah bukti cicilan Rp100.000 untuk Uang Pangkal Bima berhasil terkirim dan berstatus Menunggu verifikasi. Catatan sama seperti A5 (lihat T3). |
| D5 | Lulus | Bendahara menolak bukti Rp100.000 Bima dengan alasan "Nominal tidak cocok"; pesan "Bukti transfer ditolak dan wali dikabari." dan status menjadi Ditolak. |
| D6 | Lulus | Di Tagihan Bima (360 px), Riwayat Pembayaran menampilkan baris Rp100.000 berstatus Ditolak beserta kotak "Alasan ditolak: Nominal tidak cocok". Angka lonceng notifikasi bertambah dari 5 menjadi 6. |
| D7 | Lulus | Setelah beralih ke Aisyah, tautan Lihat Kuitansi untuk `KW-2026-00003` membuka PDF (`kuitansi-KW-2026-00003.pdf`, status 200). |
| E1 | Lulus | Pada lebar 390 px, Setoran, Catat Setoran Kelas (guru), Catatan Kas, Daftar Pembayaran, dan Tutup Buku tidak mengalami tumpang tindih pada bilah alat, dan seluruh tabel dapat digeser ke samping di dalam wadahnya. |
| E2 | Lulus | Pada layar laptop mode gelap, Beranda Bendahara, Verifikasi Pembayaran, Impor Tunggakan, Impor Saldo Awal, dan Pembagian Akhir Tahun seluruhnya terbaca jelas tanpa latar putih yang tertinggal. |

---

## Temuan

### T1 · Bug · Berat · Penarikan tunai tabungan tidak dapat dilakukan untuk murid yang belum memiliki data nama orang tua atau akun wali
- Halaman dan peran: Tabungan → Saldo Tabungan → Tarik Tunai (`bendahara`)
- Langkah:
  1. Buka Tabungan → Saldo Tabungan.
  2. Pada baris `Evi Rahmawati Contoh` (saldo Rp50.000 setelah B4), pilih aksi baris **Tarik Tunai**.
  3. Isi Nominal `10000` dan Keterangan `"Keperluan mendesak orang tua"`, lalu coba pilih **Penerima\*** dan klik **Catat Penarikan**.
- Harapan: Bendahara dapat mengisi atau memilih penerima, menyimpan penarikan Rp10.000, dan saldo Evi berkurang menjadi Rp40.000.
- Yang terjadi: Peringatan `"Bukan bulan pembagian tabungan"` muncul dan `Keterangan*` wajib diisi sebagaimana diharapkan, tetapi kolom **Penerima\*** yang bertanda wajib (`*`) berupa daftar pilih yang hanya berisi satu pilihan `"Pilih salah satu opsi"` tanpa nama siapa pun (keterangannya berbunyi `"Nama ayah, nama ibu, atau akun wali yang tertaut."`). Saat tombol **Catat Penarikan** diklik, peramban menolak dengan pesan validasi `"Please select an item in the list."` sehingga penarikan tidak pernah bisa disimpan dan saldo Evi tetap Rp50.000. Sebagai pembanding, pada Aisyah Putri Contoh daftar pilih tersebut menampilkan `"Ibu Aisyah Contoh"` dan `"Wali Contoh"`.
- Tangkapan layar: `pengujian/tahap-3/B6.png`
- Saran dari sisi pengguna: Sediakan pilihan "Lainnya" atau izinkan bendahara mengetik nama penerima secara manual ketika data ayah/ibu/wali murid belum terisi atau belum tertaut.

### T2 · Bug · Sedang · Kartu Beranda "Bukti transfer menunggu verifikasi" membuka bukti terbaru, bukan bukti yang paling lama menunggu
- Halaman dan peran: Beranda (`bendahara`) → Verifikasi Pembayaran
- Langkah:
  1. Pastikan ada dua bukti Menunggu verifikasi: Outbound Contoh Aisyah Rp50.000 (diunggah lebih dulu pada `04/12/2026 07.34`, Tanggal Transfer `04/12/2026`) dan SPP Oktober 2026 Aisyah Rp160.000 dari A5 (diunggah belakangan pada `04/12/2026 07.40`, Tanggal Transfer `03/12/2026`).
  2. Masuk sebagai `bendahara`, lalu di Beranda klik kartu **Bukti transfer menunggu verifikasi** (bertuliskan `"2"` dan `"Buka untuk memeriksa bukti yang paling lama menunggu."`).
- Harapan: Halaman Verifikasi terbuka untuk bukti yang paling lama menunggu (Outbound Contoh Rp50.000), bukan bukti yang baru saja diunggah.
- Yang terjadi: Halaman yang terbuka adalah `/staf/pembayaran/daftar-pembayaran/4/verifikasi`, yaitu bukti baru SPP Oktober 2026 Rp160.000 (Tanggal Transfer `03/12/2026`, Diunggah `04/12/2026 07.40`), bukan bukti Outbound Rp50.000 yang lebih lama menunggu sejak `04/12/2026 07.34`.
- Tangkapan layar: `pengujian/tahap-3/A6.png`
- Saran dari sisi pengguna: Pastikan tautan kartu Beranda selalu membuka bukti berdasarkan urutan waktu unggah paling awal agar bukti yang sudah lama menunggu tidak terlewat hanya karena ada bukti baru bertanggal transfer lebih lama.

### T3 · Bug · Sedang · Isian "Jumlah Transfer" kosong saat halaman Unggah Bukti dibuka lewat "Bayar Tagihan Ini"
- Halaman dan peran: Portal Wali → Tagihan → Bayar Tagihan Ini → Unggah Bukti Transfer (`wali`)
- Langkah:
  1. Buka halaman Tagihan sebagai `wali`.
  2. Klik **Bayar Tagihan Ini** pada SPP Oktober 2026 Aisyah (A5) atau pada Uang Pangkal Bima sisa Rp205.000 (D4).
  3. Perhatikan kotak centang tagihan dan isian **Jumlah Transfer\***.
- Harapan: Sesuai teks bantuan di bawah kolom (`"Terisi sesuai sisa tagihan yang dicentang. Ubah jika Anda mencicil."`), isian Jumlah Transfer menampilkan nominal tagihan yang sudah tercentang (`160.000` atau `205.000`).
- Yang terjadi: Tagihan yang dipilih sudah tercentang otomatis, tetapi kotak isian **Jumlah Transfer\*** tampil kosong (hanya menampilkan awalan `Rp`). Pada A5, pengiriman tetap berhasil dengan nominal Rp160.000 walau kotaknya tampak kosong, namun hal ini membingungkan wali karena terlihat seolah nominal belum terisi atau harus diketik ulang.
- Tangkapan layar: `pengujian/tahap-3/A5-form-terisi.png`
- Saran dari sisi pengguna: Tampilkan langsung angka nominal tagihan yang tercentang di kotak Jumlah Transfer begitu halaman terbuka agar wali bisa langsung memastikan atau mengubahnya saat mencicil.

### T4 · Tampilan · Sedang · Kolom kanan dan tombol Aksi pada beberapa tabel staf terpotong di layar laptop 1366 px
- Halaman dan peran: Daftar Pembayaran, Catatan Kas, Akun Kas, dan Setoran (`bendahara`) pada ukuran layar laptop 1366 × 820
- Langkah: Buka masing-masing halaman tersebut dengan bilah samping terbuka (tampilan bawaan).
- Harapan: Seluruh kolom utama termasuk angka nominal, status, dan tombol aksi terlihat rapi tanpa terpotong di layar laptop standar.
- Yang terjadi:
  - Di **Catatan Kas**, kolom **Masuk** terpotong di tengah angka (misalnya `Rp75.00`, `Rp3.000.00`, `Rp160.00`), sedangkan kolom **Keluar**, **Sumber**, **Status**, dan **Aksi** tersembunyi di luar batas kanan tabel.
  - Di **Daftar Pembayaran**, lencana **Status** terpotong (`Menun...`) dan kolom **Aksi** tersembunyi di kanan.
  - Di **Akun Kas**, kolom **Saldo** terpotong (`Rp5.360.00`, `Rp500.00`) dan kolom **Keadaan** serta **Aksi** tersembunyi di kanan.
  - Di **Setoran**, judul kolom **Aksi** terpotong (hanya terlihat huruf `A`) dan tombol titik tiga berada di luar batas kanan tabel.
  Pengguna harus menggeser tabel ke samping bahkan pada layar laptop untuk melihat saldo utuh atau menekan tombol Aksi.
- Tangkapan layar: `pengujian/tahap-3/A8-catatan-kas.png`, `pengujian/tahap-3/A7-daftar-pembayaran.png`, `pengujian/tahap-3/A17-akun-kas.png`, `pengujian/tahap-3/B1-setoran.png`
- Saran dari sisi pengguna: Rapatkan jarak antarkolom atau ringkas teks kolom sekunder agar nominal akhir, status, dan tombol Aksi langsung terlihat di layar laptop tanpa perlu menggeser ke kanan.

### T5 · Tampilan · Sedang · Ikon pada tombol aksi utama berwarna gelap di atas latar hijau tua sehingga kontrasnya sangat rendah
- Halaman dan peran: Hampir seluruh halaman staf yang memiliki tombol utama berikon, antara lain Impor Tunggakan (**Simpan Impor**), Impor Saldo Awal (**Simpan Impor**), Daftar Pembayaran (**Catat Pembayaran**), Catatan Kas (**Catat Uang Masuk**), Saldo Tabungan (**Setoran Langsung**), Setoran (**Catat Setoran Kelas**), Catat Setoran Kelas (**Simpan Setoran**), dan Tutup Buku (**Tutup Buku**) (`bendahara`, `guru`)
- Langkah: Buka salah satu halaman di atas dalam mode terang dan perhatikan ikon di sebelah kiri teks tombol utama berwarna hijau tua.
- Harapan: Ikon dan teks pada tombol utama sama-sama terbaca jelas dengan kontras tinggi (seperti tombol **Unggah Bukti Transfer** di portal wali yang ikon dan teksnya sama-sama putih).
- Yang terjadi: Teks tombol berwarna putih dan terbaca jelas, tetapi ikonnya berwarna hijau sangat gelap/kehitaman di atas latar hijau tua sehingga hampir menyatu dengan latar tombol.
- Tangkapan layar: `pengujian/tahap-3/A11-form-awal.png`, `pengujian/tahap-3/B1-saldo.png`
- Saran dari sisi pengguna: Samakan warna ikon dengan warna teks putih pada tombol utama agar ikon terlihat jelas.

### T6 · Bug · Ringan · Email notifikasi pembayaran sah masih memuat teks pembuka dan catatan kaki berbahasa Inggris
- Halaman dan peran: Email notifikasi pembayaran yang tercatat di `storage/logs/laravel.log` setelah pengesahan pembayaran (A7/A9)
- Langkah: Sahkan pembayaran SPP Aisyah Rp160.000, lalu baca isi email ke `wali@contoh.test` dan `wali.ibu@contoh.test` di `storage/logs/laravel.log`.
- Harapan: Tidak ada teks berbahasa Inggris yang tertinggal pada pesan untuk orang tua murid.
- Yang terjadi: Isi email masih dimulai dengan `"Hello!"` dan diakhiri dengan `"If you're having trouble clicking the \"Buka\" button, copy and paste the URL below into your web browser: ..."` serta `"© 2026 TELAGA. All rights reserved."`.
- Tangkapan layar: — (tercatat pada berkas log `storage/logs/laravel.log` pukul `2026-12-04 07:43:00` dan `07:43:02`)
- Saran dari sisi pengguna: Ganti sapaan dan catatan kaki email ke bahasa Indonesia (misalnya "Assalamu'alaikum" atau "Halo" serta teks petunjuk tautan berbahasa Indonesia).

### T7 · Tampilan · Ringan · Lencana status "Kesalahan" pada pratinjau impor terpotong menjadi "Kesala..."
- Halaman dan peran: Tabungan → Impor Saldo Awal (`bendahara`) saat ada baris ditolak di pratinjau (C4)
- Langkah: Unggah ulang `template-c2-dimas125k.xlsx` yang berisi murid yang sudah memiliki saldo awal, lalu periksa kolom **HASIL** pada tabel Pratinjau di layar laptop 1366 × 820.
- Harapan: Tulisan lencana pada kolom HASIL terbaca utuh (`Kesalahan`).
- Yang terjadi: Lencana merah pada kolom **HASIL** terpotong dan tampil sebagai `"Kesala..."`.
- Tangkapan layar: `pengujian/tahap-3/C4-ditolak-pratinjau.png`
- Saran dari sisi pengguna: Beri ruang lebar yang cukup pada kolom HASIL agar kata "Kesalahan" tidak terpotong.

### T8 · UX · Ringan · Di modal "Atur Potongan", tagihan yang tidak dapat dipotong tetap bisa dicentang tanpa penanda atau penjelasan alasan potongan Rp0
- Halaman dan peran: Tabungan → Pembagian Akhir Tahun → Atur Potongan (`bendahara`) (B7)
- Langkah:
  1. Saring kelas `A1`.
  2. Klik ikon gunting (**Atur Potongan**) pada `Bima Saputra Contoh` (saldo Rp95.000).
  3. Centang `SPP Desember 2026 Bima Saputra Contoh · jatuh tempo 31/12/2026 · sisa Rp160.000` lalu klik **Simpan Potongan**.
- Harapan: Pengguna mendapat kejelasan apakah tagihan bisa dipotong atau mengapa hasil potongan menjadi Rp0.
- Yang terjadi: Kotak centang SPP Desember 2026 dapat dicentang seperti biasa tanpa keterangan bahwa tagihan tersebut tidak boleh dicicil dan saldonya tidak mencukupi. Setelah diklik **Simpan Potongan**, muncul notifikasi hijau `"Potongan Bima Saputra Contoh menjadi Rp0."` tanpa menjelaskan bahwa SPP dilewati karena saldo kurang dan tidak boleh dicicil.
- Tangkapan layar: `pengujian/tahap-3/B7-after-uang-pangkal.png`
- Saran dari sisi pengguna: Tampilkan keterangan kecil pada daftar tagihan di modal (misalnya "tidak boleh dicicil · saldo belum cukup") atau nonaktifkan centangnya bila saldo tidak cukup, sehingga bendahara langsung paham sebelum menyimpan.

### T9 · UX · Ringan · Tombol "Simpan Impor" terpisah jauh di tajuk atas sementara tombol "Buang Berkas Ini" berada di bawah tabel pratinjau
- Halaman dan peran: Tagihan → Impor Tunggakan dan Tabungan → Impor Saldo Awal (`bendahara`) (A1, A2, C3)
- Langkah: Unggah berkas Excel impor, gulir ke bawah untuk memeriksa baris-baris pada bagian Pratinjau.
- Harapan: Setelah selesai memeriksa pratinjau, tombol untuk melanjutkan penyimpanan mudah ditemukan di dekat area pratinjau.
- Yang terjadi: Di bawah tabel Pratinjau hanya ada tombol **Buang Berkas Ini**, sedangkan tombol **Simpan Impor** berada di kartu tajuk paling atas halaman. Jika daftar pratinjau panjang, pengguna harus menggulir kembali ke atas untuk menyimpan impor.
- Tangkapan layar: `pengujian/tahap-3/A2-pratinjau.png`
- Saran dari sisi pengguna: Letakkan tombol **Simpan Impor** berdampingan dengan **Buang Berkas Ini** di bawah bagian Pratinjau (atau juga tetap di atas).

### T10 · Tampilan · Ringan · Tombol aksi pada tajuk "Impor Saldo Awal Tabungan" turun ke baris kedua saat tombol "Simpan Impor" muncul
- Halaman dan peran: Tabungan → Impor Saldo Awal (`bendahara`) (A2, C3, C4)
- Langkah: Unggah berkas Excel pada halaman Impor Saldo Awal Tabungan di layar laptop 1366 × 820.
- Harapan: Susunan tajuk halaman konsisten satu baris seperti pada halaman Impor Tunggakan.
- Yang terjadi: Sebelum unggah berkas, judul, jalur navigasi (*breadcrumb*), dan tombol **Unduh Template** berada dalam satu baris rapi (`B1-impor.png`). Begitu tombol **Simpan Impor** muncul setelah pratinjau tampil, kedua tombol turun ke baris baru rata kiri di bawah judul sehingga tajuk menjadi tinggi dan tidak sejajar dengan halaman Impor Tunggakan (`A1-pratinjau.png`).
- Tangkapan layar: `pengujian/tahap-3/A2-pratinjau.png`
- Saran dari sisi pengguna: Ringkas judul atau jalur navigasi (misalnya "Impor Saldo Awal" sesuai label tabnya) agar tombol aksi tetap muat di satu baris yang sama.

### T11 · UX · Ringan · Pengulangan frasa pada keterangan riwayat tabungan pembagian akhir tahun dan pesan daftar murid yang dilewati
- Halaman dan peran:
  1. Portal Wali → Tabungan (`wali`) (D1, D2)
  2. Tagihan → Penagihan → Bayar dari Tabungan (`bendahara`) (A14)
- Langkah:
  1. Setelah pembagian akhir tahun (B9), buka halaman Tabungan Aisyah di portal wali.
  2. Pada Penagihan SPP B0, jalankan **Bayar dari Tabungan** lalu baca isi notifikasi murid yang dilewati.
- Harapan: Teks keterangan ringkas dan tidak mengulang kata/nama yang sama secara berlebihan.
- Yang terjadi:
  1. Pada riwayat penarikan tunai Aisyah di portal wali tertulis: `"04/12/2026 · Diterima Ibu Aisyah Contoh · Pembagian akhir tahun · Pembagian tabungan akhir tahun"` (frasa "Pembagian akhir tahun" terulang dua kali berurutan).
  2. Pada notifikasi A14, nama lengkap murid diulang hingga 3 kali dalam satu baris poin: `"Aisyah Putri Contoh: SPP Desember 2026 Aisyah Putri Contoh tidak boleh dicicil, dan saldo tabungan Aisyah Putri Contoh (Rp30.000) tidak cukup untuk melunasi sisanya, Rp160.000."`
- Tangkapan layar: `pengujian/tahap-3/D1-tabungan.png`, `pengujian/tahap-3/A14-hasil.png`
- Saran dari sisi pengguna: Ringkas teks agar tidak mengulang frasa atau nama murid yang sudah disebut di awal baris (misalnya `"Aisyah Putri Contoh: saldo Rp30.000 belum cukup untuk melunasi SPP Desember 2026 Rp160.000 (tidak boleh dicicil)."`).

## Tidak dapat dicek
- Tidak ada (seluruh 41 butir skenario A1–E2 berhasil dijalankan dan diperiksa).
