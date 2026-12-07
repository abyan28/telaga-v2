# Laporan Pemeriksaan Browser Tahap 5

## Ringkasan
- Butir skenario: Lulus 45, Gagal 4, Tidak dapat dicek 0
- Temuan: Bug 4, Tampilan 1, UX 5

## Hasil per butir
| Kode | Hasil | Catatan singkat (sertakan angka yang kamu hitung dan angka di halaman) |
|---|---|---|
| A1 | Lulus | Menu **Laporan Keuangan** tampil di sidebar `bendahara`, `kepala`, dan `admin`; tidak tampil untuk `operator`, `guru`, dan `wali`. Akses langsung `/staf/laporan-keuangan/rekap-tunggakan` oleh `operator`, `guru`, dan `wali` ditolak dengan HTTP 403 berbahasa Indonesia ("Galat 403 · Akses ditolak"). |
| A2 | Lulus | Tiga tagihan jatuh tempo 07/11/2026 dibuat lewat tombol tambah (`SPP Uji 1` Rp160.000 & `SPP Uji 2` Rp300.000 untuk Aisyah; `SPP Uji 3` Rp160.000 untuk Dimas). Pembayaran sebagian Rp100.000 pada `SPP Uji 2` ditolak aturan tidak boleh dicicil (lihat T6), sehingga ketiganya berstatus Belum dibayar. Hitungan manual: Rp160.000 + Rp300.000 + Rp160.000 = Rp620.000 (3 tagihan, 2 anak). Kartu halaman: Total tunggakan **Rp620.000**, Tagihan bertunggakan **3**, Anak bertunggakan **2** (cocok). |
| A3 | Lulus | Tabel **Rekap per Kelas**: A1 (1 anak, 2 tagihan, Rp460.000), B1 (1 anak, 1 tagihan, Rp160.000), Jumlah (2 anak, 3 tagihan, Rp620.000 — sama dengan kartu). Daftar murid: Aisyah Putri Contoh (A1, 2 tagihan, 07/11/2026, Rp460.000) dan Dimas Pratama Contoh (B1, 1 tagihan, 07/11/2026, Rp160.000). Nilai Aisyah Rp460.000 sesuai data setelah persiapan (pembayaran sebagian tidak dapat dicatat, lihat T6). |
| A4 | Lulus | Saringan Kelas `A1` membatasi daftar menjadi 1 murid (Aisyah). Kelima kolom (`Murid`, `Kelas`, `Jumlah Tagihan`, `Jatuh Tempo Tertua`, `Total Tunggakan`) dapat diurutkan naik dan turun. Jendela **Rincian** Aisyah memuat `SPP Uji 1` (Rp160.000 / Rp0 / Rp160.000) dan `SPP Uji 2` (Rp300.000 / Rp0 / Rp300.000), Total Rp460.000, dan dapat ditutup dengan tombol Tutup. |
| A5 | Lulus | Laporan Kas Desember 2026 semua akun cocok dengan **Catatan Kas** (11 transaksi) dan **Akun Kas**: Saldo awal Rp2.500.000 (Kas Tunai Rp500.000 + Bank Rp2.000.000); Uang Masuk Biaya Kegiatan Rp150.000 + Biaya Pendaftaran Rp300.000 + BOP Rp3.000.000 = Rp3.450.000; Uang Keluar ATK Rp85.000; Titipan tabungan masuk Rp180.000, keluar Rp75.000; Saldo akhir Rp5.970.000 = jumlah saldo di Akun Kas (Rp770.000 + Rp5.200.000). Pindah dana Rp200.000 tidak menambah/mengurangi total masuk atau keluar. |
| A6 | Lulus | Memilih `Rekening Sekolah Contoh` memperbarui laporan tanpa muat ulang penuh dan memunculkan bagian Pindah Dana (`Pindah dana masuk Rp200.000`, `Pindah dana keluar Rp0`, Saldo awal Rp2.000.000, BOP Rp3.000.000, Saldo akhir Rp5.200.000). Mengganti bulan ke `November 2026` tanpa muat ulang penuh menampilkan Saldo awal Rp2.000.000 dan Saldo akhir Rp2.000.000, sama dengan Saldo awal Desember 2026. |
| A7 | Lulus | Bagian **Saldo Akhir per Akun**: Kas Tunai Rp770.000 + Rekening Sekolah Contoh Rp5.200.000 = Total saldo semua akun Rp5.970.000; Total saldo tabungan semua murid Rp105.000 (sama dengan jumlah di **Saldo Tabungan**: Aisyah Rp10.000 + Bima Rp85.000 + Citra Rp10.000 = Rp105.000); Uang milik sekolah Rp5.865.000 (Rp5.970.000 − Rp105.000). |
| A8 | Lulus | Periode `01/12/2026` sampai `07/12/2026`: Saldo awal periode Rp0, Setoran Rp180.000, Bayar tagihan -Rp75.000, Penarikan tunai Rp0, Saldo akhir periode Rp105.000. Saldo per Kelas: A1 (3 anak) Rp105.000, Jumlah Rp105.000 (cocok dengan Saldo Tabungan). Periode terbalik (`07/12/2026` sampai `01/12/2026`) tidak memunculkan error dan rekap kembali ke bawaan `01/12/2026 sampai 07/12/2026` (lihat catatan UX T7). |
| A9 | Lulus | Tombol **Excel** dan **PDF** pada Rekap Tunggakan (tersaring Kelas A1 maupun semua), Laporan Kas (Rekening Sekolah Contoh maupun semua akun), dan Laporan Tabungan mengunduh/membuka berkas dengan HTTP 200 tanpa error dan isinya mengikuti saringan halaman. |
| A10 | Gagal | Struktur lembar, judul, saringan, "Diunduh dd/mm/yyyy hh:mm", tipe angka rupiah (`"Rp" #,##0`), tipe tanggal (`dd/mm/yyyy`), dan `freeze_panes` sudah tepat. Namun ada dua ketidaksesuaian isi dengan halaman: lembar `Ringkasan` pada Excel Rekap Tunggakan tidak memuat baris **Total tunggakan** (Rp620.000) [T3], dan lembar `Rekap Periode` pada Excel Laporan Tabungan memiliki dua baris berlabel **"Saldo awal"** [T4]. |
| A11 | Gagal | PDF tampil rapi di penampil PDF Chrome dengan kop sekolah RA Al Kautsar, judul, saringan, angka rata kanan berformat Rp, tanpa teks terpotong, dan kaki halaman `Dicetak dari TELAGA pada 07/12/2026 ...`. Namun masalah isi yang sama dengan Excel juga muncul di PDF: bagian Ringkasan pada PDF Rekap Tunggakan tidak memuat **Total tunggakan** [T3], dan PDF Laporan Tabungan menampilkan dua baris berlabel **"Saldo awal"** berturut-turut [T4]. Tangkapan layar: `pengujian/tahap-5/A11_pdf_rekap_tunggakan.png`, `pengujian/tahap-5/A11_pdf_laporan_kas.png`, `pengujian/tahap-5/A11_pdf_laporan_tabungan.png`. |
| A12 | Lulus | Pada mode gelap dan lebar ponsel 390 px, Rekap Tunggakan dan Laporan Tabungan terbaca jelas, tabel murid dapat digulir mendatar, dan tombol Excel/PDF tetap terjangkau (lihat catatan letak tombol T8). |
| B1 | Lulus | Tombol **Ekspor EMIS** tampil hanya untuk `operator` dan `admin`; tidak tampil untuk `bendahara`, `kepala`, dan `guru`. |
| B2 | Lulus | Jendela berjudul "Ekspor EMIS Murid" menampilkan pilihan "Murid yang Diekspor" (`Murid Aktif`, `Murid Aktif dan Calon`, `Semua murid (termasuk Lulus, Pindah, Keluar)`), "Kelas" (`Semua kelas`, `A1`, `B1`), keterangan tentang NIK dan pencatatan log, serta tombol **Unduh Excel** dan **Batal**. |
| B3 | Lulus | Unduhan dengan pilihan Murid Aktif dan Semua kelas menghasilkan berkas `ekspor-emis-murid-2026-12-07.xlsx` (10.571 bita) dan jendela menutup tanpa error. |
| B4 | Lulus | Berkas berisi dua lembar **Layar EMIS** dan **Daftar Siswa**. Lembar `Daftar Siswa` memiliki 18 judul kolom persis sesuai urutan harapan dan memuat 6 murid Aktif. |
| B5 | Lulus | Lembar `Layar EMIS` baris 1 memuat 7 nama kelompok berurutan persis (`Data Siswa`, `Data Orang Tua - Ayah Kandung`, `Data Orang Tua - Ibu Kandung`, `Data Orang Tua - Wali`, `Data Alamat - Ayah Kandung`, `Data Alamat - Ibu Kandung`, `Data Alamat - Siswa`). Baris 2 adalah 74 judul kolom dimulai `Nama Lengkap`, dibekukan (`freeze_panes = A3`). |
| B6 | Lulus | Perbandingan Aisyah (ber-NIK) dan Citra (tanpa NIK) dengan halaman rincian cocok: NIK Aisyah tersimpan sebagai teks 16 angka utuh (`'3215000000000001'`, format `@`), NIK Citra berupa sel kosong (`None`), tanggal lahir berformat tanggal (`dd/mm/yyyy`), `Kelompok A - A1`, jenis kelamin `Perempuan`, umur `'4 th, 9 bln'` dan `'4 th, 2 bln'`. |
| B7 | Lulus | Setelah Bima Saputra Contoh diubah (keadaan ayah `Meninggal dunia`, HP ayah kosong, keadaan ibu `Masih hidup`, nama ibu `Siti Aminah Contoh`, HP ibu `081234567890`) dan diekspor ulang, kolom `Nama Wali` di `Daftar Siswa` terisi `Siti Aminah Contoh` dan `No Telepon` terisi `081234567890`. |
| B8 | Lulus | Ekspor dengan saringan kelas `B1` hanya memuat 3 murid B1 (Dimas, Evi, Fajar). Data contoh tidak memiliki kelas tanpa murid Aktif (hanya A1 dan B1 yang masing-masing berisi 3 murid Aktif), sehingga kondisi kelas kosong tidak terpicu. |
| B9 | Lulus | Di **Log Aktivitas** sebagai `admin`, setiap ekspor tercatat sebagai `Ekspor data` dengan keterangan `mengekspor data murid untuk EMIS (6 murid)` dan `mengekspor data murid untuk EMIS (3 murid)`. Rincian log hanya memuat `cakupan`, `kelas_id`, dan `jumlah`, tanpa NIK atau koordinat. |
| C1 | Lulus | Urutan menu kelompok Kesiswaan untuk `operator`: Tahun Ajaran dan Kelas, Murid, **Kelengkapan Data**, Akun Wali, Impor Murid, PPDB. Hanya `operator` dan `admin` yang melihat dan dapat membuka `/staf/kelengkapan-data`; `kepala`, `bendahara`, dan `guru` ditolak (403). |
| C2 | Lulus | Tiga kartu tampil: Murid Aktif (**6**), Isian wajib sudah lengkap (**0**), Semua isian sudah lengkap (**0**). Bagian "Isian Terisi per Isian EMIS" terkelompok ke Data Siswa, Data Orang Tua, Data Wali, dan Data Alamat dengan lencana merah **Wajib** dan abu **Opsional**. |
| C3 | Lulus | Hitungan sesuai data contoh: NIK `4 / 6` (kosong 2, 67%), NISN `0 / 6` (0%), Tempat lahir `6 / 6` (100%), Tanggal lahir `6 / 6` (100%), Agama `6 / 6` (100%), Kewarganegaraan `6 / 6` (100%). |
| C4 | Gagal | Citra tampil dengan Wajib Kosong `8`, Opsional Kosong `26`, dan lencana merah `NIK (wajib)`. Namun klik **"Tampilkan 30 lainnya"** hanya mengubah tulisan menjadi **"Sembunyikan 30 lainnya"** tanpa menampilkan 30 isian kosong lainnya [T1]. Selain itu, lencana pada kolom `Yang Masih Kosong` terpotong di tepi kanan dan mendorong kolom `Aksi` keluar layar 1280 px [T5]. |
| C5 | Lulus | Saringan `Kelas = A1` mengubah hitungan menjadi 3 murid Aktif dan NIK `2 / 3` (kosong 1, 67%), serta daftar hanya menampilkan 3 murid A1 (Aisyah, Bima, Citra). Saringan `Hanya yang isian wajibnya kosong` juga berfungsi. |
| C6 | Lulus | Kelima kolom (`Murid`, `Kelas`, `Wajib Kosong`, `Opsional Kosong`, `Yang Masih Kosong`) dapat diurutkan naik dan turun. |
| C7 | Lulus | Klik aksi **Buka** pada Citra membuka halaman Ubah Murid. Setelah NIK diisi `3215000000000003` dan disimpan ("Biodata murid disimpan."), hitungan NIK di Kelengkapan Data berubah menjadi `5 / 6` (kosong 1, 83%), Wajib Kosong Citra turun dari 8 menjadi 7, dan `NIK (wajib)` hilang dari baris Citra. |
| C8 | Lulus | Tidak ada tombol ubah, hapus, atau simpan di halaman Kelengkapan Data; hanya tersedia aksi Buka, saringan, pencarian, dan Unduh Data. |
| C9 | Lulus | Pada mode gelap dan lebar ponsel 390 px, kartu dan tabel hitungan per isian EMIS terbaca jelas dan tidak terpotong. |
| D1 | Lulus | `operator` dapat membuka **Kepegawaian → Profil Pegawai** dan melihat tombol **Excel Daftar GTK** serta **Excel Papan Data** (di bilah atas tabel). `bendahara` ditolak (403) saat membuka `/staf/profil-pegawai`. |
| D2 | Lulus | Jendela **Lengkapi Profil** rapi dan terbaca. Validasi NIK 16 angka bekerja (input `12345` ditolak dengan pesan `"NIK harus 16 angka."`). Penyimpanan profil `Guru Contoh`, `Kepala RA Contoh`, dan `Operator Contoh` memunculkan notifikasi `"Profil pegawai ... disimpan."` dan kolom Profil berubah menjadi `"Sudah diisi"`. (Lihat catatan UX T9 terkait label tombol `"Kirim"`.) |
| D3 | Lulus | Unduhan menghasilkan `daftar-gtk-2026-12-07.xlsx` dengan dua lembar **Guru** dan **Tenaga Kependidikan**. Urutan 16 judul kolom persis sesuai harapan dan tidak ada kolom `Password Awal`. |
| D4 | Lulus | Lembar `Guru` memuat `Guru Contoh, S.Pd` dan `Kepala RA Contoh, S.Pd.I` (urut nama); lembar `Tenaga Kependidikan` memuat `Operator Contoh`. NIK, NUPTK, dan NIP tersimpan utuh sebagai teks (`@`), tanggal lahir dan mulai mengajar sebagai tanggal (`dd/mm/yyyy`). Akun tanpa profil (`admin`, `bendahara`) tidak ikut. |
| D5 | Lulus | Di **Pengaturan** (`admin`), Nama RA = `RA Al Kautsar`, sedangkan Yayasan, Akta Notaris, NSM, dan NPSN belum diisi. Berkas `papan-data-sekolah-2026-12-07.xlsx` berisi dua lembar **Pendidik dan Tendik** dan **Rekap Murid**; tiap lembar diawali 5 baris (`Yayasan: -`, `Akta Notaris: -`, `Nama RA: RA Al Kautsar`, `NSM: -`, `NPSN: -`), lalu judul tabel dan `Diunduh 07/12/2026 08:08`. |
| D6 | Lulus | Lembar `Pendidik dan Tendik` memuat 9 kolom sesuai harapan dan 3 baris pegawai berprofil. Guru berstatus `GTY` dengan keterangan `Bersertifikat pendidik`; isian kosong pada Operator tertulis `-`. |
| D7 | Lulus | Lembar `Rekap Murid` cocok dengan halaman Tahun Ajaran (2 tahun ajaran: `2026/2027` dan `2027/2028`): pada `2026/2027` terisi Kelompok A (L) `1`, Kelompok A (P) `2`, Kelompok B (L) `2`, Kelompok B (P) `1`, Jumlah (L) `3`, Jumlah (P) `3`, Rombel A `1`, Rombel B `1`, Keterangan `6` (semua berupa angka `int`). Tahun `2027/2028` tanpa murid bernilai `0` pada seluruh jumlah murid (Rombel A `1`, Rombel B `1`). |
| D8 | Lulus | Di **Log Aktivitas** (`admin`), tercatat dua entri Ekspor data: `mengunduh Excel Daftar GTK (3 pegawai)` dan `mengunduh Excel papan data sekolah (3 pegawai, 2 tahun ajaran)`, rincian hanya berisi angka jumlah tanpa NIK. |
| E1 | Lulus | Semua dropdown EMIS di formulir PPDB (`/ppdb/formulir/baru`), formulir Murid → Tambah, dan lembar `Pilihan` pada `template-impor-murid-2026-2027.xlsx` berbahasa Indonesia tanpa kode mentah dan selaras. (Lihat catatan UX ringan T10 pada urutan opsi Transportasi.) |
| E2 | Gagal | Di formulir **Murid → Tambah**, mengisi NIK `3215000000000001` lalu meninggalkan kolom langsung menampilkan `"NIK ini sudah dipakai murid Aisyah Putri Contoh (Aktif). Periksa apakah NIK salah ketik atau anak yang sama."` tanpa menghalangi mengetik isian lain, dan NIK 5 digit ditolak dengan `"NIK harus 16 angka."`. Namun di formulir **PPDB** (`/ppdb/formulir/baru`), mengisi NIK `3215000000000001` maupun `3215000000000002` lalu meninggalkan kolom **tidak memunculkan peringatan NIK sudah dipakai sama sekali** (pesan format `"Harus tepat 16 digit."` bekerja) [T2]. |
| E3 | Lulus | Pada Ubah Murid, tab **Data Tambahan** memuat isian wajib dan opsional. Tab **Wali** tidak tampil saat awal maupun ketika hanya status ayah yang `Meninggal dunia`, baru muncul ketika ayah `Meninggal dunia` dan ibu `Tidak diketahui`, lalu hilang lagi saat ibu diubah menjadi `Masih hidup`. |
| E4 | Lulus | Jendela **Ubah Status** memuat isian wajib `Alasan Keluar*` untuk Keluar serta `Sekolah Tujuan*` dan `Alasan Pindah*` untuk Pindah. Pengiriman kosong menampilkan pesan bahasa Indonesia `"Wajib diisi."` dan semua pilihan tanpa kode mentah. |
| E5 | Lulus | Masuk `calonwali5`, beranda `/portal` menampilkan banner `"Lengkapi data tambahan Eka Ramadhan Contoh"` dengan tombol **Lengkapi Data**. Masuk `wali`, tidak ada banner. |
| E6 | Lulus | Peta OpenStreetMap beserta atribusi tampil berpusat di sekolah. Mengetuk peta mengisi koordinat (`-6.3623448`, `107.3801458`), menggeser pin memperbarui koordinat (`-6.3631978`, `107.3788691`), dan mengetik `-6.305000` / `107.305000` memindahkan pin serta pusat peta. Koordinat di luar Indonesia (`51.5074`, `-0.1278`) ditolak dengan pesan `"Lintang harus di wilayah Indonesia (-11 sampai 6)."` dan `"Bujur harus di wilayah Indonesia (95 sampai 141)."`. Tombol **Gunakan Lokasi Saya** tersedia (tidak diklik sesuai aturan). |
| E7 | Lulus | Simpan sebagian (2 dari 6 isian wajib) diizinkan dengan pesan `"Tersimpan. Masih perlu diisi: transportasi ke sekolah, jarak ke sekolah, waktu tempuh, koordinat rumah."`. Setelah 6 isian wajib diisi dan disimpan, status menjadi `"Data tambahan lengkap"` dan banner di `/portal` hilang. Pada lebar ponsel 390 px tampilan rapi tanpa meluap dan tombol terjangkau. |
| E8 | Lulus | Email ajakan ditemukan di `storage/logs/laravel.log` untuk `calonwali5@contoh.test` berbahasa Indonesia dengan tautan yang tepat ke `/portal/data-tambahan/7`. Isi email disalin di bawah. |
| E9 | Lulus | Halaman `/staf/profil` sebagai `guru` menampilkan bagian **Data Kepegawaian** (Jabatan `Guru Kelompok A`, NIP `198505102010012001`, Gelar `S.Pd`, Status `GTY (Guru Tetap Yayasan)`, Pendidikan Terakhir `D4/S1, Pendidikan Anak Usia Dini`, Mulai Mengajar `01/07/2018`) **tanpa NIK dan tanpa NUPTK**. Tampilan pada lebar ponsel 390 px rapi. |
| F1 | Lulus | Seluruh halaman/jendela baru (Rekap Tunggakan, Laporan Kas, Laporan Tabungan, Kelengkapan Data, jendela Ekspor EMIS, Profil Pegawai) tampil dengan warna terbaca pada mode terang dan gelap, ikon Lucide tampil, tombol beranimasi halus (`0.15s`), tanpa tulisan terpotong kecuali kolom lencana di tabel Kelengkapan Data (lihat T5). |
| F2 | Lulus | Tidak ada error JavaScript maupun permintaan gagal di konsol peramban saat berpindah antar semua halaman baru. |

## Isi email yang diminta
- E8:
  - **Kepada:** `calonwali5@contoh.test`
  - **Subjek:** `Lengkapi data tambahan Eka Ramadhan Contoh`
  - **Isi teks email:**
    > Assalamu'alaikum, Orang Tua Eka
    >
    > Sekolah meminta data tambahan untuk Eka Ramadhan Contoh, misalnya tempat tinggal, transportasi ke sekolah, dan titik rumah di peta. Data ini dipakai untuk pelaporan ke EMIS dan bukan syarat menjadi murid aktif.
    >
    > Buka: `http://localhost:8000/portal/data-tambahan/7`
    >
    > Salam, TELAGA
    >
    > Jika tombol "Buka" tidak dapat diklik, salin alamat di bawah ini lalu tempel di peramban Anda: `http://localhost:8000/portal/data-tambahan/7`

## Temuan

### T1 · Bug · Sedang · Tombol "Tampilkan lainnya" pada Kelengkapan Data tidak menampilkan sisa isian yang kosong
- Halaman dan peran: `/staf/kelengkapan-data` sebagai `operator` (butir C4)
- Langkah: Buka **Kesiswaan → Kelengkapan Data**, gulir ke daftar murid, lalu klik tautan **Tampilkan 30 lainnya** pada baris Citra Lestari Contoh.
- Harapan: Daftar lencana isian yang masih kosong melebar/terbuka penuh sehingga seluruh 34 isian kosong milik Citra dapat dilihat.
- Yang terjadi: Tulisan tautan berubah dari `"Tampilkan 30 lainnya"` menjadi `"Sembunyikan 30 lainnya"`, tetapi jumlah lencana yang tampil di baris tersebut tidak bertambah sama sekali (tetap hanya 4 lencana pertama: `NISN (wajib)`, `NIK (wajib)`, `Yang membiayai sekolah (wajib)`, `Status tempat tinggal (wajib)`).
- Tangkapan layar: pengujian/tahap-5/C4_citra_expanded.png
- Saran dari sisi pengguna: Saat "Tampilkan ... lainnya" diklik, tampilkan seluruh daftar isian kosong (misalnya meluas ke bawah di dalam sel atau lewat jendela rincian) agar operator bisa melihat apa saja yang belum lengkap tanpa harus membuka halaman ubah satu per satu.

### T2 · Bug · Sedang · Peringatan NIK sudah dipakai tidak muncul di formulir PPDB
- Halaman dan peran: `/ppdb/formulir/baru` sebagai `calonwali1` (butir E2)
- Langkah: Masuk sebagai `calonwali1`, buka **Daftarkan Anak** (`/ppdb/formulir/baru`), ketik NIK yang sudah dipakai murid lain (`3215000000000001` maupun `3215000000000002`) pada kolom **NIK anak**, lalu tinggalkan kolom (tekan Tab / klik kolom lain).
- Harapan: Muncul peringatan setelah kolom ditinggalkan bahwa NIK sudah dipakai (menyebut nama pemakainya atau memberi tahu bahwa NIK sudah terdaftar) tanpa menghalangi mengetik isian lain.
- Yang terjadi: Tidak muncul pesan peringatan apa pun di bawah kolom NIK anak maupun di bagian lain formulir; hanya teks petunjuk standar `"Tepat 16 digit angka, sesuai kartu keluarga atau akta kelahiran."` yang tetap tampil. (Sebagai pembanding, pada formulir Murid → Tambah di panel staf, peringatan `"NIK ini sudah dipakai murid Aisyah Putri Contoh (Aktif)..."` langsung muncul.)
- Tangkapan layar: pengujian/tahap-5/E2_ppdb_dup_nik_recheck.png
- Saran dari sisi pengguna: Tampilkan peringatan segera setelah kolom NIK anak ditinggalkan di formulir PPDB jika NIK tersebut sudah dipakai, agar orang tua atau petugas langsung menyadari salah ketik atau pendaftaran ganda sebelum mengisi formulir sampai selesai.

### T3 · Bug · Sedang · Baris "Total tunggakan" tidak ada di bagian Ringkasan Excel dan PDF Rekap Tunggakan
- Halaman dan peran: `/staf/laporan-keuangan/rekap-tunggakan` (unduhan Excel dan PDF) sebagai `bendahara` (butir A10, A11)
- Langkah: Buka **Laporan Keuangan → Rekap Tunggakan**, klik tombol **Excel** dan **PDF**, lalu periksa bagian/lembar **Ringkasan** pada kedua berkas.
- Harapan: Bagian Ringkasan memuat nilai yang sama dengan tiga kartu di halaman: Total tunggakan (`Rp620.000`), Tagihan bertunggakan (`3`), dan Anak bertunggakan (`2`).
- Yang terjadi: Bagian/lembar **Ringkasan** pada Excel maupun PDF hanya memuat dua baris: `Tagihan bertunggakan` (`3`) dan `Anak bertunggakan` (`2`). Baris `Total tunggakan` (`Rp620.000`) tidak muncul di Ringkasan (hanya muncul pada baris Jumlah di tabel Rekap per Kelas dan Murid Bertunggakan).
- Tangkapan layar: pengujian/tahap-5/A11_pdf_rekap_tunggakan.png
- Saran dari sisi pengguna: Sertakan baris "Total tunggakan" di paling atas tabel Ringkasan pada berkas Excel dan PDF agar selaras dengan tiga kartu ringkasan di layar.

### T4 · Bug · Ringan · Label "Saldo awal" muncul dua kali pada Excel dan PDF Laporan Tabungan
- Halaman dan peran: `/staf/laporan-keuangan/laporan-tabungan` (unduhan Excel dan PDF) sebagai `bendahara` (butir A10, A11)
- Langkah: Buka **Laporan Keuangan → Laporan Tabungan**, klik **Excel** dan **PDF**, lalu periksa bagian/lembar **Rekap Periode**.
- Harapan: Setiap baris memiliki label yang jelas dan sama dengan halaman (`Saldo awal periode` untuk saldo sebelum periode, dibedakan dari baris mutasi saldo awal impor).
- Yang terjadi: Dua baris pertama pada Excel dan PDF sama-sama bertuliskan `"Saldo awal"` (`Saldo awal | Rp0` lalu tepat di bawahnya `Saldo awal | Rp0`), tanpa pembeda antara saldo awal periode dan mutasi saldo awal.
- Tangkapan layar: pengujian/tahap-5/A11_pdf_laporan_tabungan.png
- Saran dari sisi pengguna: Samakan label baris pertama menjadi `"Saldo awal periode"` (seperti di layar) dan beri label yang jelas untuk baris kedua (misalnya `"Impor saldo awal"`) agar tidak terlihat seperti baris ganda saat dicetak.

### T5 · Tampilan · Sedang · Lencana kolom "Yang Masih Kosong" terpotong di kanan dan mendorong kolom Aksi keluar layar pada Kelengkapan Data
- Halaman dan peran: `/staf/kelengkapan-data` sebagai `operator` pada layar desktop 1280×800 px (butir C4, F1)
- Langkah: Buka **Kesiswaan → Kelengkapan Data** di layar desktop 1280 px, lalu gulir ke tabel daftar murid di bagian bawah.
- Harapan: Daftar lencana pada kolom `Yang Masih Kosong` tertata rapi tanpa terpotong dan kolom `Aksi` (`Buka`) langsung terlihat tanpa perlu menggulir mendatar.
- Yang terjadi: Lencana di kolom `Yang Masih Kosong` berjajar dalam satu baris mendatar sehingga lencana ke-4 (`Status tempat tinggal (wajib)`) terpotong di tepi kanan kartu tabel, dan kolom `Aksi` terdorong keluar area pandang sehingga pengguna harus menggulir tabel ke kanan untuk menekan tombol **Buka**.
- Tangkapan layar: pengujian/tahap-5/C4_citra_expanded.png
- Saran dari sisi pengguna: Biarkan lencana di kolom "Yang Masih Kosong" turun ke baris berikutnya agar seluruh lencana terbaca utuh dan kolom Aksi tetap terlihat di layar desktop.

### T6 · UX · Sedang · Tidak ada jenis tagihan yang dapat dicicil di formulir Tambah Tagihan
- Halaman dan peran: `/staf/tagihan/daftar-tagihan`, `/staf/tagihan/jenis-tagihan`, dan `/staf/pembayaran/daftar-pembayaran` sebagai `bendahara` (Persiapan A)
- Langkah: Di **Daftar Tagihan**, klik **Tambah Tagihan** untuk membuat tagihan uji yang dapat dibayar sebagian (Rp100.000 dari Rp300.000), lalu coba juga membuat jenis tagihan baru di **Jenis Tagihan**.
- Harapan: Bendahara dapat membuat tagihan yang boleh dibayar sebagian (status `Sebagian`), atau ada petunjuk jelas jenis mana yang bisa dicicil.
- Yang terjadi: Pilihan di formulir **Tambah Tagihan** hanya menyediakan `Daftar Ulang`, `SPP`, dan `Biaya Kegiatan` yang ketiganya `Boleh Dicicil = Tidak` (sementara tiga jenis bawaan yang `Boleh Dicicil = Ya`—Uang Pangkal, Baju Seragam 4 Stel, Mutu Pendidikan—tidak muncul di pilihan). Pada **Tambah Jenis Tagihan** pun muncul keterangan `"Biaya lain harus dibayar penuh per tagihan (tidak dapat dicicil)."`. Saat mencoba membayar Rp100.000 pada tagihan Rp300.000 di **Catat Pembayaran**, kolom Bagian otomatis terisi `0` dan saat dikirim muncul notifikasi `"Tidak dapat diproses: Pembagian belum diisi."` (jika diisi manual 100.000 muncul `"SPP Uji 2 Aisyah Putri Contoh tidak boleh dicicil, jadi bagiannya harus Rp300.000."`).
- Tangkapan layar: pengujian/tahap-5/A_prep_pay_rejected.png
- Saran dari sisi pengguna: Jika memang hanya biaya tertentu yang boleh dicicil, jelaskan di halaman Catat Pembayaran mengapa kolom Bagian otomatis bernilai 0 saat jumlah bayar lebih kecil dari tagihan yang harus dibayar penuh; atau izinkan memilih jenis tagihan yang dapat dicicil pada Tambah Tagihan jika memang dibutuhkan bendahara.

### T7 · UX · Ringan · Periode terbalik di Laporan Tabungan kembali ke bawaan tanpa memberi tahu pengguna atau menyesuaikan isian tanggal
- Halaman dan peran: `/staf/laporan-keuangan/laporan-tabungan` sebagai `bendahara` (butir A8)
- Langkah: Di **Laporan Tabungan**, ubah tanggal **Dari** menjadi `07/12/2026` dan tanggal **Sampai** menjadi `01/12/2026`.
- Harapan: Tidak menimbulkan error dan kembali ke periode bawaan secara jelas bagi pengguna.
- Yang terjadi: Laporan memang tidak error dan isi tabel kembali ke `"Rekap 01/12/2026 sampai 07/12/2026"`, tetapi tidak ada pesan pemberitahuan apa pun, kedua kotak isian tanggal tetap menampilkan `07/12/2026` dan `01/12/2026`, serta tautan tombol Excel dan PDF tetap membawa parameter tanggal terbalik (`?dari=2026-12-07&sampai=2026-12-01`).
- Tangkapan layar: pengujian/tahap-5/A8_reversed_period.png
- Saran dari sisi pengguna: Saat tanggal Dari melebihi Sampai, tampilkan pesan singkat ("Tanggal Sampai harus sesudah Dari") atau otomatis kembalikan isi kotak tanggal ke periode yang dipakai agar kotak isian, tabel, dan tautan unduhan selalu konsisten.

### T8 · UX · Ringan · Letak tombol Excel dan PDF pada Rekap Tunggakan berbeda dari Laporan Kas dan Laporan Tabungan
- Halaman dan peran: `/staf/laporan-keuangan/rekap-tunggakan` dibandingkan `/staf/laporan-keuangan/laporan-kas` dan `/staf/laporan-keuangan/laporan-tabungan` sebagai `bendahara` (butir A9, A12)
- Langkah: Buka ketiga halaman di menu **Laporan Keuangan** pada desktop maupun ponsel 390 px.
- Harapan: Letak tombol **Excel** dan **PDF** konsisten di ketiga halaman laporan keuangan agar mudah ditemukan.
- Yang terjadi: Pada Laporan Kas dan Laporan Tabungan, tombol **Excel** dan **PDF** berada di kotak judul bagian atas halaman. Pada Rekap Tunggakan, tombol **Excel** dan **PDF** berada jauh di bawah (di bilah alat tabel murid, di bawah tiga kartu ringkasan dan kartu Rekap per Kelas), sehingga di layar ponsel tidak langsung terlihat sebelum menggulir ke bawah.
- Tangkapan layar: pengujian/tahap-5/F1_rekap_tunggakan_dark.png
- Saran dari sisi pengguna: Samakan letak tombol Excel dan PDF Rekap Tunggakan di bagian kepala halaman (atas), sejalan dengan Laporan Kas dan Laporan Tabungan.

### T9 · UX · Ringan · Tombol simpan pada jendela Lengkapi Profil Pegawai berlabel "Kirim"
- Halaman dan peran: `/staf/profil-pegawai` sebagai `operator` (butir D2)
- Langkah: Klik aksi **Lengkapi Profil** pada salah satu pegawai dan lihat tombol aksi utama di bagian bawah jendela.
- Harapan: Tombol utama berlabel jelas sesuai aksinya ("Simpan"), sejalan dengan notifikasi `"Profil pegawai ... disimpan."`.
- Yang terjadi: Tombol utama pada jendela berlabel `"Kirim"`, padahal aksinya menyimpan data profil pegawai (bukan mengirim formulir ke pihak lain). Hal serupa juga terlihat pada jendela **Ubah Status** murid (E4).
- Tangkapan layar: pengujian/tahap-5/D2_lengkapi_profil_modal.png
- Saran dari sisi pengguna: Ubah label tombol menjadi `"Simpan"` agar terasa lebih alami dan konsisten dengan pesan suksesnya.

### T10 · UX · Ringan · Pilihan "Lainnya" pada dropdown Transportasi ke Sekolah berada di tengah daftar
- Halaman dan peran: Formulir Murid (`/staf/murid`, tab Data Tambahan) dan portal Data Tambahan (`/portal/data-tambahan/7`) (butir E1)
- Langkah: Buka dropdown **Transportasi ke Sekolah** pada formulir murid atau portal wali.
- Harapan: Pilihan bahasa Indonesia dengan urutan wajar (pilihan `"Lainnya"` lazimnya berada di paling bawah).
- Yang terjadi: Pilihan `"Lainnya"` muncul di urutan ke-8 dari 12 (di antara `"Perahu/Sampan"` dan `"Kendaraan Pribadi"`, diikuti `"Kereta Api"`, `"Ojek"`, `"Andong/Bendi/Sado/Dokar/Delman/Becak"`).
- Tangkapan layar: pengujian/tahap-5/E3_data_tambahan_tab.png
- Saran dari sisi pengguna: Pindahkan pilihan `"Lainnya"` ke urutan paling bawah seperti pada dropdown lain (Pendidikan, Pekerjaan, Cita-cita, Hobi) agar pengguna yang mencari "Ojek" atau "Kereta Api" tidak mengira daftar sudah selesai.

## Tidak dapat dicek
- E6 (tombol **Gunakan Lokasi Saya**): memerlukan izin lokasi peramban dan perangkat sungguhan; tombol dipastikan tampil, tidak diklik sesuai aturan.
- A10, B4, D3, D5 (tampilan berkas Excel di Microsoft Excel / LibreOffice sungguhan): berkas sudah diverifikasi struktur, nilai, tipe sel, format angka/tanggal, dan `freeze_panes`-nya memakai Python `openpyxl`; pemeriksaan tampilan visual di Excel/LibreOffice sungguhan dikerjakan pemilik projek.
- A11 (cetak kertas fisik): tampilan PDF sudah diperiksa di penampil PDF Chrome; cetak kertas dikerjakan pemilik projek.
- E8 (pengiriman email sungguhan): email diverifikasi melalui `storage/logs/laravel.log`; pengiriman kotak masuk sungguhan dikerjakan pemilik projek.
- A12, C9, E7, E9 (ponsel fisik sungguhan): sudah diperiksa pada lebar jendela 390×844 px di peramban; uji pada ponsel fisik dikerjakan pemilik projek.
- B8 (ekspor EMIS untuk kelas tanpa murid Aktif): pada data contoh setelah `migrate:fresh --seed`, seluruh kelas di tahun ajaran Aktif (`A1` dan `B1`) masing-masing memiliki 3 murid Aktif sehingga skenario kelas kosong tidak terpicu.
