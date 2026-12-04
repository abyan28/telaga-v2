# Laporan Pemeriksaan Tahap 4
Tanggal: 04/12/2026, model: Gemini

## Ringkasan
- Butir skenario: Lulus 54, Gagal 6, Tidak dapat dicek 0
- Temuan: Bug 3, Tampilan 3, UX 4

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Widget Turnstile tampil dan lolos; pesan meminta membuka email untuk aktivasi (`pengujian/tahap-4/A1.png`). |
| A2 | Lulus | Kata sandi `password123` ditolak dengan pesan `"Kata sandi pernah muncul dalam kebocoran data. Pilih kata sandi yang lain."`; akun berhasil diaktifkan dengan kata sandi lain lalu langsung diarahkan ke `/portal/pendaftaran`. Catatan redaksi email aktivasi di T8. |
| A3 | Lulus | Draf Farhan Contoh tersimpan dan terbuka kembali dengan isian utuh; pilihan alamat bertingkat terisi sesuai pilihan sebelumnya dan kode pos otomatis terisi `40379`. Penomoran bagian `B.` berulang (T7). |
| A4 | Gagal | Saat draf dibuka kembali, semua 32 isian wajib yang sudah terisi tertandai `"Wajib diisi."` / `"Pilih salah satu."` sehingga `Kirim Formulir` tertahan sebelum pemeriksaan usia (T1, `pengujian/tahap-4/A4.png`). Setelah seluruh isian disentuh ulang, tanggal lahir `10/02/2019` ditolak di dekat isian tanggal lahir: `"Usia anak harus 4 sampai 6 tahun pada 1 Juli 2027, yaitu lahir 2 Juli 2020 sampai 1 Juli 2023."` |
| A5 | Lulus | Isian wajib kosong (`Nama panggilan`) ditolak dengan pesan `"Wajib diisi."`. Setelah lengkap (dengan menyentuh ulang isian karena T1) dan dikirim: status `Dikirim`, nomor `2027-0006`, tagihan `Biaya Pendaftaran PPDB 2027/2028` Rp100.000 (`Belum dibayar`) muncul. |
| A6 | Lulus | Bukti `bukti.jpg` (tanggal kemarin `03/12/2026`, bank `BRI`, jumlah Rp100.000) terkirim; tagihan berstatus `Menunggu verifikasi`. |
| A7 | Lulus | Bendahara mengesahkan pembayaran Farhan: status `Sah` dengan nomor kuitansi `KW-2026-00006`. |
| A8 | Lulus | KK dan Foto diterima, Akta ditolak (`Gambar buram`), `Minta Perbaikan` terkirim; status menjadi `Perlu perbaikan` dan Riwayat Status bertambah beserta pelaku (`Operator Contoh`) dan waktunya. |
| A9 | Lulus | Log memuat email `"Pendaftaran Farhan Contoh perlu diperbaiki"` berisi catatan `"Mohon unggah ulang akta yang jelas."` dan dokumen yang ditolak `"Akta Kelahiran (Gambar buram)"`. |
| A10 | Gagal | Rincian sebelum perbaikan menampilkan catatan dan status Akta ditolak dengan benar, tetapi saat formulir dibuka kembali, 33 isian wajib yang sudah terisi kembali tertandai `"Wajib diisi."` / `"Pilih salah satu."` (T1). Setelah isian disentuh ulang dan akta diunggah ulang, status kembali `Dikirim` sementara KK dan Foto tetap `Diterima`. |
| A11 | Lulus | Menerima Akta Kelahiran langsung mengubah status menjadi `Diterima` tanpa tombol lain; ringkasan Biaya Penerimaan (`Dasar Hitung Rp3.250.000`, `Terbayar Rp100.000 (3%)`, `Syarat Aktif Minimal Rp975.000`) dan 4 tagihan baru (Uang Pangkal Rp1.300.000, Baju Seragam 4 Stel Rp850.000, Mutu Pendidikan Rp840.000, SPP Juli 2027 Rp160.000) otomatis dibuat. |
| A12 | Lulus | Farhan muncul di Calon Murid sebagai `Calon` dengan Dasar `Rp3.250.000` dan Terbayar `Rp100.000` (`3%`, `Belum membayar`). |
| A13 | Lulus | Portal Rina menampilkan status `Diterima` dan keempat tagihan; log memuat email `"Selamat, Farhan Contoh diterima"`; angka lonceng notifikasi bertambah (6 menjadi 8). |
| A14 | Lulus | Ketiga dokumen Bima Saputra Contoh diterima → status `Diterima`, 4 tagihan dibuat, Bima muncul di Calon Murid. |
| A15 | Lulus | Kolom Kursi Terisi PPDB-B menampilkan `5 dari 60`. |
| B1 | Lulus | Ganti-ganti Jenis (`Atas nama orang tua (PPDB)`, `Pindahan`, `Peralihan`) mengubah isian sesuai jenis tanpa galat dan tanpa isian tertinggal; pilihan Periode menampilkan status dan sisa kursi (`pengujian/tahap-4/B1-ppdb.png`, `B1-pindahan.png`, `B1-peralihan.png`). |
| B2 | Lulus | Pendaftaran Peralihan Gilang Contoh tersimpan sebagai `Draf`, tampil di tab `Belum Dikirim`, dan kursi terisi PPDB-B menjadi `6 dari 60`. |
| B3 | Lulus | Log untuk `sari@contoh.test` hanya berisi 1 email aktivasi akun; tidak ada email tagihan baru biaya pendaftaran. |
| B4 | Gagal | Pembayaran biaya pendaftaran Gilang Rp100.000 tanggal sehari sebelum TM (`31/10/2026`) tersimpan berstatus `Sah`, tetapi kolom Kuitansi berisi `-` (tanpa nomor kuitansi), berbeda dari harapan skenario yang mengharapkan nomor kuitansi (T3, `pengujian/tahap-4/B4.png`, `pengujian/tahap-4/B4-hasil.png`). |
| B5 | Lulus | Tidak ada baris baru di `Kas → Catatan Kas` untuk pembayaran B4. |
| B6 | Lulus | Pada pemilih tanggal `Catat Sebelum Tanggal Mulai`, tanggal hari ini (`04/12/2026`) dan tanggal mulai (TM, `01/11/2026`) nonaktif sehingga tidak dapat dipilih, dan kotak tanggal hanya-baca (`pengujian/tahap-4/B6.png`). |
| B7 | Gagal | Saat Operator membuka `Isi Formulir` untuk Gilang, dua isian yang sudah terisi otomatis (`Nama lengkap` dan `Tanggal lahir`) ikut tertandai `"Wajib diisi."` (T1). Setelah isian disentuh ulang, dilengkapi, dan dikirim: status menjadi `Dikirim` (`2027-0007`) dan formulir tampil rapi (`pengujian/tahap-4/B7-formulir-awal.png`, `pengujian/tahap-4/B7.png`). |
| B8 | Lulus | Ketiga dokumen Gilang diterima → status `Diterima` dan 4 tagihan dibuat dengan nominal penuh (`pengujian/tahap-4/B8.png`). |
| B9 | Lulus | Uang Pangkal Gilang Rp500.000 tanggal dua hari sebelum TM (`30/10/2026`) tercatat `Sah` (kuitansi `-`) tanpa menambah baris baru di `Catatan Kas`. |
| B10 | Lulus | Pendaftaran Draf Hana Contoh dibuat untuk `wali@contoh.test`; kursi terisi PPDB-B tetap `6 dari 60`. |
| B11 | Lulus | Email ke `wali@contoh.test` memuat pemberitahuan pendaftaran buatan sekolah dan tautan ke `/portal/pendaftaran/8` (bukan tautan aktivasi). Isi email dicatat di bagian bawah. Catatan kecil redaksi `"PPDB PPDB 2027/2028"` di T9. |
| B12 | Lulus | Lonceng notifikasi `wali` bertambah (2 menjadi 3) dan Beranda menampilkan kartu `Pendaftaran PPDB` untuk Hana (`Draf`); mengkliknya membuka `/portal/pendaftaran/8` (`pengujian/tahap-4/B12.png`). |
| B13 | Lulus | Periode tahun ajaran aktif (`2026/2027`) kuota 3 tersimpan sebagai `Draf`, lalu aksi `Tutup` mengubahnya menjadi `Ditutup` (`pengujian/tahap-4/B13.png`). |
| B14 | Lulus | Tanggal lahir `01/03/2022` otomatis mengisi Tingkat Tujuan ke `Kelompok A`; diubah ke `01/03/2021` otomatis berpindah ke `Kelompok B`; isian `Jatuh Tempo Biaya Penerimaan` tampil (`pengujian/tahap-4/B14.png`). |
| B15 | Lulus | Memilih `Kelompok B` ditolak dengan pesan: `"Pindahan ke Kelompok B hanya dapat dibuat sampai 07/09/2026. Pilih tingkat pertama."` (`pengujian/tahap-4/B15.png`). |
| B16 | Lulus | Diubah ke `Kelompok A` dengan jatuh tempo `31/01/2027`: pendaftaran Pindahan Joko Contoh dibuat pada periode `PPDB 2026/2027` (`Draf`, biaya pendaftaran belum ditagih, kursi terisi `0 dari 3` sampai biaya pendaftaran ditagih; `pengujian/tahap-4/B16.png`). |
| C1 | Lulus | Mengubah kuota PPDB-B menjadi 5 ditolak: `"Kuota tidak boleh di bawah kursi terisi (6)."` (`pengujian/tahap-4/C1.png`). |
| C2 | Lulus | Kuota PPDB-B menjadi 6 tersimpan; kolom Kursi Terisi tampil `6 dari 6` berwarna merah (`pengujian/tahap-4/C2.png`). |
| C3 | Lulus | Membuat Peralihan untuk PPDB-B ditolak: `"Kuota PPDB 2027/2028 sudah penuh. Naikkan kuota periode lebih dulu; Peralihan tidak punya daftar tunggu."` (`pengujian/tahap-4/C3.png`). |
| C4 | Gagal | Peringatan kuota penuh tampil di halaman `/portal/pendaftaran`, tetapi **tidak** tampil di halaman formulir pendaftaran sebelum menekan tombol `Kirim Formulir` (T4, `pengujian/tahap-4/C4-formulir-sebelum-kirim.png`). Membuka kembali draf Intan juga kembali terkena T1. |
| C5 | Lulus | Setelah dikirim, Intan berstatus `Daftar tunggu` (`2027-0008`), tanpa tagihan biaya pendaftaran, dan log berisi email `"Pendaftaran Intan Contoh masuk daftar tunggu"` untuk `rina@contoh.test`. Catatan redaksi kartu Tagihan di T9. |
| C6 | Lulus | Tab `Daftar Tunggu` menampilkan Dimas (`02/12/2026`) di atas Intan (`04/12/2026`). Aksi `Pilih dari Daftar Tunggu` ditolak: `"Kuota masih penuh. Pilih dari daftar tunggu setelah ada kursi kosong."` (`pengujian/tahap-4/C6.png`). |
| C7 | Lulus | Pembatalan Aisyah dengan alasan `"Tidak membayar biaya pendaftaran"` mengubah status menjadi `Dibatalkan`, tagihan biaya pendaftaran `Dibatalkan`, kursi terisi menjadi `5 dari 6`, dan email pembatalan memuat alasannya (`pengujian/tahap-4/C7.png`). |
| C8 | Lulus | Dimas dipilih dari daftar tunggu: status `Dikirim`, tagihan biaya pendaftaran Rp100.000 (`Belum dibayar`) dibuat, kursi terisi kembali `6 dari 6`, dan email `"Pendaftaran Dimas Pratama Contoh dipilih dari daftar tunggu"` tercatat di log (`pengujian/tahap-4/C8.png`). |
| D1 | Lulus | Tab `Belum Membayar` memuat Bima, Eka, Farhan; tab `Sudah Membayar Sebagian` memuat Gilang (`Rp600.000`, `18%`); tab `Memenuhi Syarat` kosong (`pengujian/tahap-4/D1.png`). |
| D2 | Lulus | Pembayaran tunai Uang Pangkal Bima Rp1.300.000 tercatat `Sah` (`KW-2026-00007`) dan `Catatan Kas` bertambah `Uang masuk Rp1.300.000`. |
| D3 | Lulus | Bima tampil di tab `Memenuhi Syarat` (`Rp1.400.000` dari dasar `Rp3.250.000`, `43%`; `pengujian/tahap-4/D3.png`). |
| D4 | Lulus | Aksi massal `Beri Pengecualian` pada Gilang memindahkannya ke `Memenuhi Syarat` dengan lencana `Dikecualikan`; mengarahkan kursor menampilkan `"Pengecualian: Sudah membayar sebagian"` (`pengujian/tahap-4/D4.png`). |
| D5 | Lulus | Aksi baris `Cabut Pengecualian` mengembalikan Gilang ke tab `Sudah Membayar Sebagian` (`pengujian/tahap-4/D5.png`). |
| D6 | Lulus | Jendela `Pengunduran Diri` Eka menjelaskan potongan 30% dari Rp3.250.000 = `Rp975.000`, sudah dibayar `Rp100.000`, kekurangan `Rp875.000` ditagih ke wali; setelah konfirmasi (`"Pindah kota"`), Eka hilang dari Calon Murid (`pengujian/tahap-4/D6-modal.png`, `D6-setelah.png`). |
| D7 | Lulus | Pendaftaran Eka `Dibatalkan`, Biaya Pendaftaran tetap `Rp100.000` (`Lunas`), Uang Pangkal menjadi `Rp875.000` (`Belum dibayar`), Baju Seragam / Mutu Pendidikan / SPP Juli `Dibatalkan`, dan `Buka Kembali` ditolak (`"Pengunduran diri setelah diterima tidak dapat dibuka kembali. Anak perlu mendaftar lagi."`). Catatan: keterangan potongan 30% tidak tampak pada baris tagihan (T6). |
| D8 | Lulus | Email pembatalan ke `calonwali5@contoh.test` memuat alasan, potongan `Rp975.000`, dan kekurangan ditagih `Rp875.000`. Isi email dicatat di bagian bawah. |
| D9 | Lulus | Jendela `Pengunduran Diri` Bima menampilkan sudah dibayar `Rp1.400.000` dan kelebihan `Rp425.000` dikembalikan Bendahara. Rincian setiap tagihan Bima setelah pengunduran diri (sebelum D11): Biaya Pendaftaran PPDB 2027/2028 `Rp100.000` (terbayar `Rp100.000`, Lunas), Uang Pangkal `Rp1.300.000` (terbayar `Rp1.300.000`, Lunas), Baju Seragam 4 Stel `Rp850.000` (Dibatalkan), Mutu Pendidikan `Rp840.000` (Dibatalkan), SPP Juli 2027 `Rp160.000` (Dibatalkan). Setelah pengembalian kelebihan di D11, Uang Pangkal turun menjadi `Rp875.000` (terbayar `Rp875.000`, Lunas). |
| D10 | Lulus | Jendela `Kembalikan Kelebihan Pengunduran Diri` menampilkan `Bima Saputra Contoh (2027-0002) · kelebihan Rp425.000` (`pengujian/tahap-4/D10.png`). |
| D11 | Lulus | Pengembalian tercatat `Rp425.000` (`Sah`), bersih dibayar Bima menjadi `Rp975.000` (`30%`), Bima tidak lagi muncul di pilihan `Kembalikan Kelebihan`, dan `Catatan Kas` memuat `Uang keluar Rp425.000` (`pengujian/tahap-4/D11-pengembalian.png`, `D11-kas.png`). |
| E1 | Lulus | Semua halaman staf terbuka tanpa galat, tanpa teks Inggris, dan pengurutan kolom berfungsi. Catatan tampilan: kolom kanan pada tabel `Periode`, `Calon Murid`, dan `Pengembalian` terpotong di lebar 1366 px (T5; tangkapan layar di `pengujian/tahap-4/E1-*.png`). |
| E2 | Lulus | Semua halaman terbaca jelas pada mode gelap; teks, lencana status, dan kartu kontras baik tanpa latar putih tertinggal (`pengujian/tahap-4/E2-*.png`). |
| E3 | Lulus | Pada lebar 390 px, tabel dapat digeser, tombol kepala halaman dan bilah alat tidak bertumpuk, dan gambar dokumen di `Periksa Pendaftaran` tidak meluber (`pengujian/tahap-4/E3-*.png`). |
| E4 | Lulus | Jenis dokumen `Surat Pindah` tersimpan dan berhasil dinonaktifkan (`Nonaktif`). Pada `Ubah PPDB 2027/2028`, semua pilihan `Dokumen Wajib` terkunci dengan pesan `"Terkunci karena sudah ada formulir yang dikirim."` (`pengujian/tahap-4/E4-dokumen.png`, `E4-periode-terkunci.png`). |
| E5 | Lulus | Gambar dokumen memakai alamat terlindungi `/berkas/dokumen-pendaftaran/16?v=...` (bukan `/storage/...`), dan membukanya di jendela tanpa masuk diarahkan ke `/login`. |
| F1 | Lulus | Halaman `/ppdb/daftar` di 360 × 740 utuh tanpa geser samping pada mode terang dan gelap (`pengujian/tahap-4/F1-terang.png`, `F1-gelap.png`). Catatan visual minor di T10. |
| F2 | Gagal | Status, catatan, berkas, dan tagihan terbaca baik di 360 px (terang & gelap) tanpa tombol tertutup navigasi bawah, tetapi navigasi bawah akun `rina@contoh.test` memuat 5 menu wali aktif (`Beranda`, `Tagihan`, `Absensi`, `Rapor`, `Akun`) dan tidak memuat menu `Pendaftaran` meskipun anaknya baru berstatus `Calon` (T2, `pengujian/tahap-4/F2-daftar-terang.png`, `F2-farhan-gelap.png`). |
| F3 | Lulus | Formulir baru di 360 px (terang & gelap) nyaman dipakai tanpa geser samping, alamat bertingkat mengisi kode pos `40379`, dan `Simpan Draf` berhasil memunculkan isian unggah dokumen (`pengujian/tahap-4/F3-bawah-terang.png`, `F3-bawah-gelap.png`, `F3-draf-tersimpan.png`). |
| F4 | Lulus | Sebagai `calonwali4` di 360 px, bukti transfer Rp100.000 (`bukti.jpg`) untuk Dimas terkirim dan status tagihan menjadi `Menunggu verifikasi` (`pengujian/tahap-4/F4-1-rincian.png`, `F4-2-form-unggah.png`, `F4-3-terisi.png`, `F4-4-hasil.png`). |
| F5 | Lulus | Di 360 px, Beranda `wali` menampilkan kartu `Pendaftaran PPDB` Hana dengan rapi, pemilih anak (`Aisyah Putri Contoh`, `Bima Saputra Contoh`) dan 5 menu bawah anak aktif tetap tersedia (`pengujian/tahap-4/F5-terang.png`, `F5-gelap.png`, `F5-pilih-anak.png`). |

## Isi email yang diminta
- **B11** (Kepada: `wali@contoh.test`, Subjek: `Sekolah membuatkan pendaftaran Hana Contoh`):
  > Assalamu'alaikum, Wali Contoh
  >
  > Sekolah membuatkan pendaftaran PPDB PPDB 2027/2028 untuk Hana Contoh dengan akun Anda. Silakan masuk untuk melengkapi formulir dan dokumennya, lalu kirim formulirnya.
  >
  > Buka: `http://localhost:8000/portal/pendaftaran/8`
  >
  > Salam, TELAGA
- **D8** (Kepada: `calonwali5@contoh.test`, Subjek: `Pendaftaran Eka Ramadhan Contoh dibatalkan`):
  > Assalamu'alaikum, Orang Tua Eka
  >
  > Pendaftaran Eka Ramadhan Contoh di PPDB 2027/2028 dibatalkan. Alasan: Pindah kota Potongan pengunduran diri 30% dari biaya penerimaan Rp3.250.000: Rp975.000. Kekurangan yang masih ditagih Rp875.000: Uang Pangkal Rp875.000.
  >
  > Buka: `http://localhost:8000/portal/pendaftaran/5`
  >
  > Salam, TELAGA

## Temuan

### T1 · Bug · Berat · Isian wajib yang sudah terisi dianggap kosong saat formulir PPDB dibuka kembali
- Halaman dan peran: Formulir Pendaftaran (`/ppdb/formulir/{id}`), dialami oleh calon wali (`rina@contoh.test`) dan Operator (`operator`).
- Langkah:
  1. Simpan formulir sebagai draf (A3, C4), atau buka formulir berstatus `Perlu perbaikan` (A10), atau klik `Isi Formulir` pada pendaftaran buatan sekolah yang sudah berisi nama dan tanggal lahir anak (B7).
  2. Ubah satu isian atau unggah dokumen, lalu tekan `Kirim Formulir`.
- Harapan: Isian yang sudah terisi dianggap sah dan formulir langsung diperiksa oleh sistem (atau langsung terkirim jika lengkap).
- Yang terjadi: Semua isian wajib yang sudah memiliki nilai (32 isian pada A4, 33 isian pada A10 & C4, serta 2 isian bawaan `Nama lengkap` dan `Tanggal lahir` pada B7) langsung tampil merah dengan pesan `"Wajib diisi."` atau `"Pilih salah satu."` serta balon peringatan peramban `"Wajib diisi."` sehingga tombol `Kirim Formulir` tidak dapat mengirim formulir sebelum pengguna menyentuh/mengisi ulang satu per satu semua isian tersebut.
- Tangkapan layar: `pengujian/tahap-4/A4.png`
- Saran dari sisi pengguna: Isian yang sudah terisi saat draf atau formulir dibuka kembali seharusnya langsung diakui sudah terisi tanpa perlu diketik atau dipilih ulang.

### T2 · Bug · Sedang · Navigasi bawah calon wali langsung berubah menjadi 5 menu wali aktif dan kehilangan menu Pendaftaran saat anak berstatus Calon
- Halaman dan peran: Portal wali (`/portal/pendaftaran`, `/portal/pendaftaran/6`, `/portal/pendaftaran/10`), peran calon wali (`rina@contoh.test`) di ukuran ponsel 360 × 740 (F2).
- Langkah:
  1. Setelah Farhan Contoh diterima (status murid masih `Calon`, belum `Aktif`) dan anak kedua Intan Contoh masuk `Daftar tunggu`, masuk sebagai `rina@contoh.test` di layar 360 × 740.
  2. Buka halaman Pendaftaran, rincian Farhan, dan rincian Intan, lalu periksa bilah navigasi bawah.
- Harapan: Navigasi bawah memuat 3 menu untuk calon wali (`Beranda`, `Pendaftaran`, `Akun`) karena belum ada anak yang berstatus `Aktif` bersekolah.
- Yang terjadi: Bilah navigasi bawah menampilkan 5 menu wali aktif (`Beranda`, `Tagihan`, `Absensi`, `Rapor`, `Akun`) dan tidak memuat menu `Pendaftaran`. Saat berada di `/portal/pendaftaran`, tidak ada satu pun menu bawah yang aktif disorot. (Sebagai perbandingan, akun `calonwali4` yang anaknya belum diterima masih menampilkan 3 menu: `Beranda`, `Pendaftaran`, `Akun`.)
- Tangkapan layar: `pengujian/tahap-4/F2-daftar-terang.png`, `pengujian/tahap-4/F2-farhan-gelap.png`
- Saran dari sisi pengguna: Selama orang tua belum memiliki anak berstatus `Aktif`, navigasi bawah sebaiknya tetap menampilkan 3 menu calon wali (`Beranda`, `Pendaftaran`, `Akun`) agar akses ke daftar pendaftaran tetap mudah dan menu `Absensi`/`Rapor` yang belum relevan tidak muncul terlalu dini.

### T3 · Bug · Sedang · Pembayaran sebelum tanggal mulai tidak memiliki nomor kuitansi (berbeda dengan harapan B4)
- Halaman dan peran: Pembayaran → Daftar Pembayaran (`/staf/pembayaran/daftar-pembayaran`), peran `bendahara` (B4, B9).
- Langkah: Buka `Catat Sebelum Tanggal Mulai`, pilih pendaftaran Peralihan Gilang Contoh, centang tagihan biaya pendaftaran Rp100.000, isi jumlah `100000`, metode `Tunai`, tanggal sehari sebelum TM (`31/10/2026`), lalu tekan `Catat`.
- Harapan: Sesuai skenario B4, pembayaran berstatus `Sah` dengan nomor kuitansi.
- Yang terjadi: Notifikasi menampilkan `"Pembayaran sebelum tanggal mulai dicatat."` dan baris pembayaran berstatus `Sah`, tetapi kolom `Kuitansi` menampilkan `-` (kosong). Di bagian atas jendela isian memang tertera penjelasan: `"Langsung Sah, tanpa nomor kuitansi karena wali sudah menerima kuitansi kertas, tidak dicatat di kas karena uangnya sudah termasuk saldo awal, dan wali tidak dikabari."`
- Tangkapan layar: `pengujian/tahap-4/B4.png`, `pengujian/tahap-4/B4-hasil.png`
- Saran dari sisi pengguna: Perlu dipastikan apakah pembayaran sebelum tanggal mulai memang sengaja tanpa nomor kuitansi (seperti penjelasan di jendela) atau tetap perlu nomor kuitansi agar selaras dengan skenario pemeriksaan.

### T4 · UX · Sedang · Peringatan kuota penuh dan daftar tunggu tidak tampil di halaman formulir pendaftaran sebelum dikirim
- Halaman dan peran: Formulir Pendaftaran (`/ppdb/formulir/baru` dan `/ppdb/formulir/10`), peran calon wali (`rina@contoh.test`) saat kuota PPDB-B penuh 6 dari 6 (C4).
- Langkah: Dalam keadaan kuota PPDB-B penuh, klik `Daftarkan Anak` untuk Intan Contoh, lengkapi formulir dan unggah ketiga dokumen, lalu periksa halaman formulir sebelum menekan `Kirim Formulir`.
- Harapan: Sebelum mengirim formulir, tampil peringatan bahwa kuota penuh dan pendaftaran akan masuk daftar tunggu.
- Yang terjadi: Peringatan `"Kuota sudah penuh. Formulir yang dikirim sekarang masuk daftar tunggu dan diproses jika ada kursi yang kosong."` hanya tampil di halaman daftar `/portal/pendaftaran`, tidak muncul lagi di bagian atas maupun di dekat tombol `Kirim Formulir` pada halaman formulir, dan saat `Kirim Formulir` ditekan tidak ada jendela konfirmasi tambahan sebelum masuk daftar tunggu.
- Tangkapan layar: `pengujian/tahap-4/C4-formulir-sebelum-kirim.png`
- Saran dari sisi pengguna: Tampilkan kotak peringatan kuota penuh di bagian atas formulir dan/atau di atas tombol `Kirim Formulir` (misalnya juga mengubah label tombol menjadi `"Kirim ke Daftar Tunggu"`), agar orang tua yang langsung membuka draf dari email atau tautan tetap mengetahuinya sebelum mengirim.

### T5 · Tampilan · Sedang · Kolom Status dan Aksi pada tabel Periode, Calon Murid, dan Pengembalian terpotong di lebar laptop 1366 × 768
- Halaman dan peran: `PPDB → Periode`, `PPDB → Calon Murid` (`operator`), dan `Pembayaran → Pengembalian` (`bendahara`) di 1366 × 768 (E1, E2).
- Langkah: Buka ketiga halaman tersebut pada ukuran layar 1366 × 768 tanpa menggeser tabel ke samping.
- Harapan: Kolom penting termasuk `Status` dan `Aksi` terlihat penuh tanpa perlu menggeser ke samping.
- Yang terjadi: Di `Periode`, kolom `Aksi` berada di luar layar kanan. Di `Calon Murid`, kolom `Status` terpotong (`S...`) dan kolom `Aksi` berada di luar layar kanan. Di `Pengembalian`, kolom `Status` dan `Aksi` berada di luar layar kanan. Ketiga halaman ini juga tidak menyediakan ikon Atur Kolom.
- Tangkapan layar: `pengujian/tahap-4/E1-calon-murid.png`, `pengujian/tahap-4/E2-pengembalian.png`, `pengujian/tahap-4/B16.png`
- Saran dari sisi pengguna: Rapatkan lebar kolom atau sembunyikan beberapa kolom pelengkap secara bawaan (disertai ikon Atur Kolom) sehingga kolom `Status` dan `Aksi` langsung terlihat di layar 1366 × 768.

### T6 · UX · Ringan · Keterangan potongan pengunduran diri 30% tidak tampak pada baris tagihan Uang Pangkal di Daftar Tagihan
- Halaman dan peran: `Tagihan → Daftar Tagihan` (`bendahara`) dan bagian Tagihan di `Periksa Pendaftaran` Eka (`operator`) (D7).
- Langkah: Setelah mencatat pengunduran diri Eka Ramadhan Contoh (D6), buka `Tagihan → Daftar Tagihan` lalu cari `Eka`, dan periksa juga tabel Tagihan di `/staf/ppdb/pendaftaran/5`.
- Harapan: Tagihan Uang Pangkal Rp875.000 menampilkan keterangan potongan pengunduran diri 30%.
- Yang terjadi: Baris tagihan Uang Pangkal hanya menampilkan `Eka Ramadhan Contoh | Uang Pangkal | Uang Pangkal | Rp875.000 | Rp0 | 31/01/2027 | Belum dibayar`, dan menu aksinya hanya berisi `Keringanan` dan `Batalkan` tanpa tampilan keterangan/rincian tagihan. Informasi `Potongan Rp975.000 (30%)` hanya tampil di blok `Biaya Penerimaan` pada halaman pendaftaran Eka.
- Tangkapan layar: `pengujian/tahap-4/D7-tagihan.png`
- Saran dari sisi pengguna: Tampilkan catatan potongan pengunduran diri 30% di bawah nama tagihan Uang Pangkal (atau sediakan kolom/rincian Keterangan pada Daftar Tagihan) agar Bendahara langsung memahami alasan perubahan nominal dari Rp1.300.000 menjadi Rp875.000.

### T7 · Tampilan · Ringan · Penomoran bagian formulir pendaftaran mengulang huruf "B." dua kali
- Halaman dan peran: Formulir Pendaftaran (`/ppdb/formulir/baru` dan `/ppdb/formulir/{id}`), peran calon wali dan Operator (A3, B7, C4).
- Langkah: Buka formulir pendaftaran PPDB dan gulir melewati seluruh bagian formulir.
- Harapan: Urutan huruf bagian konsisten (`A.`, `B.`, `C.`, `D.`, `E.`).
- Yang terjadi: Judul bagian berurutan sebagai `A. Identitas Anak`, **`B. Identitas Ayah`**, **`B. Identitas Ibu`**, `C. Keterangan Lain`, dan `D. Dokumen`.
- Tangkapan layar: `pengujian/tahap-4/F3-bawah-terang.png`
- Saran dari sisi pengguna: Gunakan urutan huruf berlanjut (`A.` sampai `E.`) atau gabungkan Identitas Ayah dan Ibu di bawah satu bagian `B. Identitas Orang Tua`.

### T8 · UX · Ringan · Email aktivasi pendaftar online mandiri tetap menyebut akun dibuatkan sekolah
- Halaman dan peran: Email aktivasi dari `/ppdb/daftar` untuk `rina@contoh.test` (A2).
- Langkah: Daftar akun baru secara mandiri di `/ppdb/daftar`, lalu baca email aktivasi yang tercatat di `storage/logs/laravel.log`.
- Harapan: Isi email sesuai dengan tindakan orang tua yang mendaftar sendiri secara daring.
- Yang terjadi: Email bertuliskan `"Akun Anda sudah dibuatkan oleh sekolah. Tekan tombol di bawah untuk membuat kata sandi dan mengaktifkan akun."` padahal orang tua mendaftarkan dirinya sendiri.
- Tangkapan layar: - (isi email dari `storage/logs/laravel.log`)
- Saran dari sisi pengguna: Bedakan kalimat email aktivasi untuk pendaftar mandiri (misalnya `"Terima kasih telah mendaftar PPDB. Tekan tombol di bawah untuk membuat kata sandi dan mengaktifkan akun Anda."`).

### T9 · UX · Ringan · Beberapa ketidakkonsistenan kecil pada redaksi teks email, notifikasi, dan halaman rincian
- Halaman dan peran: Email & notifikasi `wali` (B11, B12), email pembatalan `calonwali5` (D8), dan rincian pendaftaran Intan berstatus `Daftar tunggu` (C5).
- Langkah: Baca teks email B11, notifikasi lonceng B12, email D8, dan kartu Tagihan pada rincian pendaftaran Intan (`/portal/pendaftaran/10`).
- Harapan: Redaksi teks rapi, tanpa kata ganda, tanda baca lengkap, dan sesuai status pendaftaran.
- Yang terjadi:
  1. Pada email B11 dan notifikasi lonceng B12 tertulis `"Sekolah membuatkan pendaftaran PPDB PPDB 2027/2028..."` (kata `PPDB` diulang dua kali).
  2. Pada email D8 tertulis `"Alasan: Pindah kota Potongan pengunduran diri 30%..."` tanpa tanda titik pemisah setelah alasan.
  3. Pada rincian pendaftaran Intan yang sudah berstatus `Daftar tunggu`, kartu Tagihan masih bertuliskan `"Biaya pendaftaran ditagih setelah formulir dikirim."` padahal formulir sudah dikirim.
- Tangkapan layar: `pengujian/tahap-4/C5.png`
- Saran dari sisi pengguna: Hapus pengulangan kata `PPDB`, tambahkan tanda titik otomatis setelah alasan pengunduran diri, dan ubah pesan kartu Tagihan untuk status daftar tunggu menjadi `"Biaya pendaftaran ditagih jika pendaftaran dipilih dari daftar tunggu."`

### T10 · Tampilan · Ringan · Detail visual minor pada kartu PPDB Beranda wali, halaman daftar mode gelap 360 px, dan bilah alat Calon Murid
- Halaman dan peran: Beranda `wali` (`/portal`, B12 & F5), `/ppdb/daftar` mode gelap 360 × 740 (F1), dan `PPDB → Calon Murid` 1366 × 768 (E1).
- Langkah: Amati kartu `Pendaftaran PPDB` di Beranda wali, klik tombol ganti tema gelap di `/ppdb/daftar` 360 px, dan lihat baris tombol di atas tabel `Calon Murid` 1366 px.
- Harapan: Perataan tautan sejajar, mode gelap serasi tanpa peringatan validasi sebelum kirim, dan tombol utama sejajar dengan bilah alat.
- Yang terjadi:
  1. Pada kartu `Pendaftaran PPDB` di Beranda wali, tautan `"Lihat Semua Pendaftaran"` sedikit menjorok ke kanan dibanding judul `Pendaftaran PPDB` dan nama `Hana Contoh`.
  2. Pada `/ppdb/daftar` 360 px, saat tombol mode gelap diklik sebelum mengetik apa pun, pesan merah `"Wajib diisi."` langsung muncul di bawah `Nama lengkap orang tua *`, dan kotak Turnstile tetap tampil berlatar putih cerah di dalam kartu gelap.
  3. Pada `Calon Murid` 1366 px, tombol `Buat NIS` turun ke baris kedua di bawah tab `Semua Calon` sehingga terlihat sedikit menjorok.
- Tangkapan layar: `pengujian/tahap-4/F5-terang.png`, `pengujian/tahap-4/F1-gelap.png`, `pengujian/tahap-4/E1-calon-murid.png`
- Saran dari sisi pengguna: Sejajarkan tepi kiri tautan `"Lihat Semua Pendaftaran"` dengan teks di atasnya, jangan tampilkan pesan `"Wajib diisi."` hanya karena pengguna menekan tombol ganti tema (dan sesuaikan tema kotak Turnstile saat mode gelap jika memungkinkan), serta sejajarkan tombol `Buat NIS` dengan bilah alat kanan.

## Tidak dapat dicek
- Tidak ada (seluruh 60 butir A1–F5 berhasil diperiksa).
