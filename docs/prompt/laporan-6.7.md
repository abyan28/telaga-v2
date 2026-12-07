# Laporan Pemeriksaan Browser Tahap 6

Tanggal pemeriksaan: Senin, 7 Desember 2026 (hari efektif, Semester Ganjil 2026/2027).  
Lingkungan uji: `http://localhost:8000` dengan data contoh hasil `php artisan migrate:fresh --seed` dan aset hasil `npm run build`, diperiksa memakai Google Chrome pada lebar layar `1280 px` (desktop) dan `390 px` (tampilan ponsel).

## Ringkasan
- Butir skenario: Lulus 37, Gagal 4, Tidak dapat dicek 0
- Temuan: Bug 2, Tampilan 4, UX 3

## Hasil per butir
| Kode | Hasil | Catatan singkat (sertakan angka yang kamu hitung dan angka di halaman) |
|---|---|---|
| A1 | Lulus | Tanggal terbalik (`18/12/2026` s.d. `16/12/2026`) ditolak dengan pesan `"Tanggal selesai tidak boleh sebelum tanggal mulai."`. Libur 1 hari (`Libur uji`, `14/12/2026`, `1 hari`) dan rentang 3 hari (`Libur rentang tiga hari`, `16/12/2026`–`18/12/2026`, `3 hari`) tampil di tabel berformat `dd/mm/yyyy`. |
| A2 | Lulus | Ubah `Libur rentang tiga hari` menjadi `Libur rentang diubah` tersimpan dengan notifikasi `"Data berhasil disimpan"`. Hapus `Libur uji` memunculkan konfirmasi **jendela di dalam halaman (modal)** berjudul `"Hapus Hari Libur Libur uji?"` (bukan dialog peramban) dengan tombol `Batal` dan `Hapus`, lalu notifikasi `"Data berhasil dihapus"`. |
| B1 | Lulus | Pada lebar `390 px`, 3 murid A1 (Aisyah, Bima, Citra) tampil satu kolom, semua terpilih `Hadir`. Pilihan `Hadir`, `Sakit`, `Izin`, `Alpa` (tinggi `36 px`) tidak terpotong dan halaman tidak melebar (`390/390 px`). Kelas B1 tidak ada di pilihan. Catatan tampilan kotak info dicatat pada T4. |
| B2 | Lulus | Citra diubah ke `Sakit` keterangan `"demam"`, klik `Simpan Absensi` menghasilkan notifikasi `"Absensi disimpan."`. Dibuka ulang pada `07/12/2026`: Citra tetap `Sakit` (`"demam"`), Aisyah & Bima `Hadir`, dan muncul penanda `"Absensi tanggal ini sudah disimpan oleh Guru Contoh. Perubahan akan dicatat di log sebagai koreksi."`. |
| B3 | Lulus | Tanggal masa depan (`08/12/2026`) dan tanggal hari libur dari A1 (`16/12/2026`, juga di masa depan) nonaktif di pemilih tanggal sehingga tidak dapat dipilih. Tanggal akhir pekan (`06/12/2026`, Minggu) menampilkan pesan `"Tanggal ini bukan hari efektif (akhir pekan, hari libur, atau di luar semester), jadi absensi tidak dapat diisi."` dan daftar murid tidak tampil. |
| B4 | Lulus | Absensi tanggal lampau `30/11/2026` (Senin seminggu lalu, 3 murid `Hadir`) berhasil disimpan dengan notifikasi `"Absensi disimpan."`. |
| B5 | Lulus | Halaman `Absensi Belum Diisi` menampilkan `107` baris hari efektif belum disimpan, urut terbaru dulu (`Jumat, 04/12/2026` paling atas), hanya kelas `A1` (tanpa `B1`). Tanggal `07/12/2026` (B2) dan `30/11/2026` (B4) tidak muncul. |
| B6 | Gagal | Angka rekap cocok dengan hitungan manual. **Desember 2026** (hitungan 5 hari efektif: 1, 2, 3, 4, 7 Des; halaman: `5 hari`): Aisyah `Hadir 1, Sakit 0, Izin 0, Alpa 0, Belum diisi 4`; Bima `1, 0, 0, 0, 4`; Citra `0, 1, 0, 0, 4`; Jumlah `2, 1, 0, 0, 12`. **Semester Ganjil 2026/2027** (hitungan: 107 belum diisi di B5 + 2 hari terisi = 109 hari; halaman: `109 hari`): Aisyah `Hadir 2, Sakit 0, Izin 0, Alpa 0, Belum diisi 107`; Bima `2, 0, 0, 0, 107`; Citra `1, 1, 0, 0, 107`; Jumlah `5, 1, 0, 0, 321`. Excel per bulan (`rekap-absensi-a1-2026-12.xlsx`, 6.764 byte) dan PDF per bulan/per semester (terbuka di tab baru) berhasil. **Namun Excel per semester gagal dengan galat HTTP 500 `Internal Server Error` (`Invalid character found in sheet title`)** — lihat T1. |
| C1 | Lulus | Portal `wali` (`390 px`): memuat pemilih anak (Aisyah dan Bima), rekap Desember 2026 berisi 5 angka (`Hadir 1, Sakit 0, Izin 0, Alpa 0, Belum diisi 4`), bagian `Pengajuan Izin dan Sakit` dengan tombol `Ajukan Izin atau Sakit`, dan menu `Absensi` menyala di bilah bawah. |
| C2 | Lulus | Pada anak Aisyah, judul berganti dari `Kehadiran Desember 2026` mundur hingga `Kehadiran Juli 2026`. Panah berikutnya nonaktif di Desember 2026; panah sebelumnya nonaktif di Juli 2026. Tampil kalimat `"Tidak ada hari tidak hadir yang tercatat bulan ini."`. |
| C3 | Lulus | Pengajuan Bima (`Sakit`, `04/12/2026`, `"flu"`, lampiran `contoh.jpg`) kembali ke `/portal/absensi` dengan notifikasi `"Pengajuan terkirim. Wali kelas akan memprosesnya."`. Tampil berstatus `Diajukan` dengan tautan `Lihat Lampiran` (`/berkas/lampiran-izin/1`) yang membuka foto (HTTP 200 `image/jpeg`). |
| C4 | Lulus | Pesan galat berbahasa Indonesia tampil di bawah isian: kosong jenis/keterangan (`"Pilih Sakit atau Izin."` dan `"Keterangan wajib diisi, misalnya \"demam\"."`, isian keterangan bergetar sekali), bertumpuk (`"Bima Saputra Contoh sudah punya pengajuan yang tanggalnya bertumpuk. Batalkan pengajuan itu dulu atau pilih tanggal lain."`), dan 10 hari lalu `27/11/2026` (`"Tanggal mulai paling lama 7 hari sebelum hari ini. Untuk yang lebih lama, hubungi sekolah."`; juga tampil pesan tambahan ganda, lihat T7). Tidak ada pengajuan baru tersimpan. |
| C5 | Lulus | Mengubah `Tanggal Mulai` ke `10/12/2026` (setelah `Tanggal Selesai` `05/12/2026`) otomatis memajukan `Tanggal Selesai` ke `10/12/2026`. |
| C6 | Lulus | Lonceng notifikasi `guru` memuat `"Pengajuan sakit baru untuk Bima Saputra Contoh"`. Menu `Pengajuan Izin` ber-lencana `1` dan pengajuan tampil di tab `Menunggu (1)`. Halaman notifikasi tidak menyebut email dan tidak ada email pengajuan di `storage/logs/laravel.log`. |
| C7 | Lulus | `Absensi Kelas` A1 pada `04/12/2026` menampilkan ringkasan `"1 pengajuan izin atau sakit dari wali menunggu diproses. Buka Pengajuan Izin"`. Modal `Terima` menampilkan status lama (`Jumat, 04/12/2026 \| Belum ada`). Setelah dikonfirmasi, notifikasi `"Pengajuan diterima. Absensi sudah diisi."`, status berubah `Diterima` dan berpindah dari tab `Menunggu`. |
| C8 | Lulus | Membuka `Absensi Kelas` A1 pada `04/12/2026`: Bima sudah terpilih `Sakit`, keterangan `"flu"`, dan penanda `"Dari pengajuan wali."`. Absensi berhasil disimpan (`"Absensi disimpan."`). |
| C9 | Lulus | Portal `wali` (Bima, Desember 2026): `Jumat, 04/12/2026` tampil di daftar tidak hadir berlabel `Sakit` keterangan `"flu"` (rekap menjadi `Hadir 1, Sakit 1, Izin 0, Alpa 0, Belum diisi 3`). Pengajuan berstatus `Diterima`, tombol `Batalkan` hilang. Lonceng memuat notifikasi `"Pengajuan sakit Bima Saputra Contoh diterima"`. |
| C10 | Lulus | `Tolak` tanpa alasan ditolak dengan pesan `"Wajib diisi."`. Setelah diisi `"tanggal ujian"`, tersimpan dengan notifikasi `"Pengajuan ditolak."`. Di portal `wali` (Aisyah), tampil label `Ditolak` dan kotak `"Alasan ditolak: tanggal ujian"`, tanpa tombol `Batalkan`. |
| C11 | Lulus | Menekan `Batalkan` memunculkan jendela di dalam halaman (bukan dialog peramban) berjudul `"Batalkan pengajuan ini?"` dengan tombol `Tidak` dan `Batalkan Pengajuan`. Setelah dibatalkan: label `Dibatalkan`, notifikasi `"Pengajuan dibatalkan."`, tombol `Batalkan` hilang. |
| C12 | Lulus | `operator` melihat seluruh pengajuan di `Absensi → Pengajuan Izin` (`4` baris di tab `Semua`) dan berhasil menerima pengajuan baru Bima (`02/12/2026`, `"kunjungan keluarga"`) dengan notifikasi `"Pengajuan diterima. Absensi sudah diisi."`. |
| C13 | Lulus | Akses `/berkas/lampiran-izin/1`: `guru` berhasil (HTTP 200 `image/jpeg`), `wali` berhasil (HTTP 200 `image/jpeg`), `calonwali1` ditolak dengan halaman `Galat 403 · Akses ditolak` (HTTP 403). |
| D1 | Lulus | `Libur Uji` (sasaran `Semua wali`, lampiran `contoh.jpg`) tersimpan sebagai `Draf` (`"Draf pengumuman disimpan."`), lalu diterbitkan dengan notifikasi `"Pengumuman diterbitkan. 3 wali menjadi penerima."`, label `Terbit`, kolom `Dibaca` `0 dari 3`, dan aksi `Tarik` muncul. |
| D2 | Gagal | Pilihan kelas tampil saat memilih sasaran `Per kelas`. `Khusus A1` berhasil diterbitkan (`"2 wali menjadi penerima."`). **Namun `Khusus B1` gagal diterbitkan** dan tetap berstatus `Draf` dengan notifikasi `"Tidak dapat diproses — Tidak ada wali yang menjadi penerima untuk sasaran ini, jadi pengumuman belum dapat diterbitkan."` (data contoh tidak memiliki akun wali di kelas B1) — lihat T5. |
| D3 | Lulus | Beranda portal `wali` (`390 px`): kartu `Pengumuman (2 belum dibaca)` menampilkan `Khusus A1` dan `Libur Uji` berlabel `Baru`, tanpa `Khusus B1`, disertai tautan `Lihat Semua Pengumuman`. |
| D4 | Lulus | Membuka `Libur Uji` menampilkan isi lengkap dan lampiran `contoh.jpg` (`/berkas/lampiran-pengumuman/1`, HTTP 200 `image/jpeg`). Kembali ke daftar: label `Baru` pada `Libur Uji` hilang. Di Beranda: judul berubah menjadi `Pengumuman (1 belum dibaca)`. |
| D5 | Lulus | Mengakses langsung `/portal/pengumuman/3` (`Khusus B1`) sebagai `wali` menampilkan `Galat 404 · Halaman tidak ditemukan` (HTTP 404). Catatan: pengumuman ini masih berstatus `Draf` karena kendala di D2. |
| D6 | Gagal | Aksi `Pembaca` pada `Libur Uji` hanya menampilkan ringkasan `"1 dari 3 penerima sudah membaca."` dan daftar `BELUM MEMBACA (2)` (`Ibu Aisyah Contoh`, `Orang Tua Eka`). **Daftar penerima yang sudah membaca (termasuk `wali`) tidak tampil sama sekali** — lihat T2. |
| D7 | Lulus | Pada formulir ubah `Libur Uji`, isian `Sasaran` terkunci (`disabled`) dengan keterangan `"Penerima sudah ditetapkan saat terbit, jadi sasaran tidak dapat diubah."`. Setelah isi diubah dan disimpan (`"Pengumuman disimpan."`), daftar portal `wali` menampilkan label `Diperbarui`. |
| D8 | Lulus | Menarik `Khusus A1` (`"Pengumuman ditarik."`) menghilangkannya dari daftar `wali` dan URL langsung `/portal/pengumuman/2` mengembalikan 404. Pengumuman `Terbit` hanya memiliki aksi `Pembaca`, `Ubah`, `Tarik` (tanpa `Hapus`); pengumuman `Ditarik` hanya `Pembaca` (tanpa `Hapus`); pengumuman `Draf` memiliki aksi `Hapus` dan berhasil dihapus (`"Data berhasil dihapus"`). |
| D9 | Lulus | Sebagai `guru`, modal `Buat Pengumuman` hanya menyediakan sasaran `Per kelas` (tanpa `Semua wali`, `Per tingkat`, `Pendaftar PPDB`) dan pilihan kelas hanya `A1 (2026/2027)` (tanpa `B1`). |
| D10 | Lulus | Portal `calonwali1` (`390 px`): bilah bawah hanya berisi `Beranda`, `Pendaftaran`, dan `Akun` (tanpa `Absensi`). Pengumuman sasaran kelas A1/B1 tidak tampil (`Belum ada pengumuman`). |
| E1 | Lulus | Beranda `operator` sebelum absensi hari ini diisi (`Senin, 07/12/2026`): tidak ada sapaan kosong; bagian `Operator` memuat 3 butir: `Pendaftaran PPDB menunggu pemeriksaan` (`1`), `Kelas belum diisi absensinya hari ini` (`2`, `"A1, B1."`), dan `Pengajuan izin murid menunggu` (`0`). Setelah A1 diisi, butir kedua menjadi `1` (`"B1."`). |
| E2 | Lulus | Ketiga butir membuka halaman tujuannya: PPDB Pendaftaran tab `Perlu Diperiksa` (`1` baris, cocok dengan `1`), `Absensi Belum Diisi` (`2` baris paling atas untuk hari ini `07/12/2026` dari total `200` baris hari efektif lampau dalam semester), dan `Pengajuan Izin` tab `Menunggu` (`0` baris, cocok dengan `0`). |
| E3 | Lulus | Beranda `guru` memuat bagian `Guru`: `Absensi kelas hari ini` (`1`, `"Belum diisi: A1."` sebelum disimpan; `0`, `"Absensi semua kelas Anda sudah diisi."` sesudahnya), `Pengajuan izin dari wali` (`0`), dan `Setoran tabungan kelas belum diposting` (`1`). Kelas `B1` tidak disebut. Klik butir absensi membuka `/staf/absensi-kelas?kelas=1` dengan kelas `A1` terpilih. |
| E4 | Lulus | Setelah `wali` mengirim pengajuan baru untuk Bima (A1), angka pengajuan di Beranda `guru` (`0 → 1`) dan `operator` (`0 → 1`) sama-sama bertambah 1. Setelah diproses, angka di kedua beranda turun kembali (`1 → 0`). |
| E5 | Lulus | Beranda portal `wali` memuat kartu `Kehadiran Desember 2026` dengan 5 angka (`2 Hadir, 0 Sakit, 0 Izin, 0 Alpa, 3 Belum` untuk Aisyah). Mengetuk kartu membuka `/portal/absensi`. |
| E6 | Lulus | Beranda `Kepala RA` masih menampilkan sapaan `"Selamat datang di TELAGA"`. Beranda `Bendahara` menampilkan 3 butir keuangannya (`Bukti transfer menunggu verifikasi 1`, `Setoran tabungan belum diposting 1`, `Tutup buku bulanan`). Tidak ada galat. |
| F1 | Lulus | Halaman `Absensi` dan `Ajukan Izin` portal pada lebar `390 px` dan `1280 px`, mode terang dan gelap: tidak ada teks terpotong atau meluber keluar layar, seluruh tombol memiliki tinggi minimal `44 px`, kontras mode gelap terbaca jelas, semua label status memuat teks. Catatan judul ganda dicatat pada T6. |
| F2 | Lulus | Lima halaman staf (`Hari Libur`, `Pengajuan Izin`, `Belum Diisi`, `Rekap Absensi`, `Pengumuman`) pada `390 px` dan `1280 px` tidak meluber keluar layar dan tabel yang lebar dapat digulir horizontal. Catatan tampilan ringan dicatat pada T8 dan T9. |
| F3 | Gagal | `Kirim Pengajuan` berubah menjadi `"Mengirim..."` + ikon putar, `Batalkan Pengajuan` menjadi `"Membatalkan..."`, serta `Terima Pengajuan`, `Tolak Pengajuan`, `Terbitkan`, dan `Tarik Pengumuman` menampilkan ikon putar + status nonaktif diikuti notifikasi. **Namun tombol panah ganti bulan di halaman Absensi portal tidak menampilkan tanda memuat sama sekali saat bekerja** — lihat T3. |
| F4 | Lulus | Semua tombol utama jendela isian baru Tahap 6 memakai kata kerja sesuai aksinya (tidak ada `"Kirim"` bawaan): Hari Libur (`Buat`, `Simpan`, `Hapus`), Pengajuan Izin (`Terima Pengajuan`, `Tolak Pengajuan`), Pengumuman (`Buat`, `Simpan`, `Terbitkan`, `Tarik Pengumuman`). |

## Temuan

### T1 · Bug · Berat · Ekspor Excel Rekap Absensi per semester gagal dengan galat 500
- Halaman dan peran: `Absensi → Rekap Absensi` (`/staf/rekap-absensi`), peran `guru` (dan berlaku pada tautan unduh Excel per semester).
- Langkah:
  1. Buka menu **Absensi → Rekap Absensi** sebagai `guru`.
  2. Pilih kelas `A1 (2026/2027)`, ubah **Periode** menjadi `Per semester` (`Semester Ganjil 2026/2027`).
  3. Tekan tombol **Excel** (`/unduh/rekap-absensi/xlsx?kelas=1&periode=semester-1`).
- Harapan: Berkas Excel rekap absensi per semester terunduh tanpa galat.
- Yang terjadi: Peramban membuka halaman galat HTTP 500 bertuliskan `"Internal Server Error"` dan `"Invalid character found in sheet title"`, sehingga berkas Excel gagal diunduh. (Sebagai pembanding, Excel per bulan dan PDF baik per bulan maupun per semester berhasil diunduh/ditampilkan.)
- Tangkapan layar: `pengujian/tahap-6/B6_excel_semester_500.png`
- Saran dari sisi pengguna (boleh kosong): Pastikan unduh Excel per semester dapat menghasilkan berkas unduhan sama seperti ekspor per bulan.

### T2 · Bug · Sedang · Jendela Pembaca pengumuman tidak menampilkan daftar wali yang sudah membaca
- Halaman dan peran: `Komunikasi → Pengumuman` (`/staf/pengumuman`), peran `operator`.
- Langkah:
  1. Terbitkan pengumuman `"Libur Uji"` sasaran `Semua wali`.
  2. Masuk sebagai `wali` dan buka pengumuman `"Libur Uji"`.
  3. Kembali sebagai `operator`, buka menu aksi baris `"Libur Uji"` lalu pilih **Pembaca**.
- Harapan: Jendela menampilkan daftar penerima beserta status sudah membaca atau belum membaca, dan `wali` tercatat sudah membaca.
- Yang terjadi: Jendela `"Pembaca Libur Uji"` hanya menampilkan ringkasan `"1 dari 3 penerima sudah membaca."` lalu daftar `"BELUM MEMBACA (2)"` (`Ibu Aisyah Contoh`, `Orang Tua Eka`). Tidak ada daftar `"SUDAH MEMBACA"` sehingga nama akun `wali` yang sudah membaca tidak terlihat di jendela.
- Tangkapan layar: `pengujian/tahap-6/D6.png`
- Saran dari sisi pengguna (boleh kosong): Tampilkan juga bagian daftar penerima yang sudah membaca (beserta nama dan waktu bacanya jika ada), bukan hanya daftar yang belum membaca.

### T3 · UX · Sedang · Tombol panah ganti bulan di halaman Absensi portal tidak memberi tanda memuat
- Halaman dan peran: Portal Wali → `Absensi` (`/portal/absensi`), peran `wali`.
- Langkah:
  1. Buka halaman **Absensi** sebagai `wali`.
  2. Tekan tombol panah kiri (`Bulan sebelumnya`) atau panah kanan (`Bulan berikutnya`), terutama pada koneksi yang agak lambat.
- Harapan: Tombol atau bagian rekap menampilkan tanda memuat saat sedang mengambil data bulan lain sehingga pengguna tahu kliknya sedang diproses.
- Yang terjadi: Saat permintaan sedang berjalan, tombol panah tetap diam seperti biasa (tidak nonaktif, tidak meredup, dan tidak menampilkan ikon memuat), sampai angka rekap tiba-tiba berubah setelah data selesai dimuat.
- Tangkapan layar: `pengujian/tahap-6/F3_panah_loading.png`
- Saran dari sisi pengguna (boleh kosong): Tampilkan ikon memuat atau redupkan tombol panah serta kotak rekap selama pergantian bulan sedang diproses agar pengguna tidak menekan berkali-kali.

### T4 · Tampilan · Sedang · Kotak pemberitahuan di halaman Absensi Kelas tidak memiliki jarak dalam
- Halaman dan peran: `Absensi → Absensi Kelas` (`/staf/absensi-kelas`), peran `guru` (lebar `390 px` dan `1280 px`).
- Langkah:
  1. Buka **Absensi Kelas** pada tanggal efektif yang belum diisi (`07/12/2026`), tanggal yang sudah disimpan (`07/12/2026` setelah simpan), tanggal non-efektif (`06/12/2026`), dan tanggal yang memiliki pengajuan izin menunggu (`04/12/2026`).
- Harapan: Kotak informasi dan peringatan tampil rapi dengan jarak dalam yang cukup sehingga teks nyaman dibaca dan tidak berimpit.
- Yang terjadi: Semua kotak pemberitahuan (`"Belum diisi. Semua murid sudah terpilih Hadir..."`, `"Absensi tanggal ini sudah disimpan oleh Guru Contoh..."`, `"Tanggal ini bukan hari efektif..."`, dan `"1 pengajuan izin atau sakit dari wali menunggu diproses."`) tidak memiliki ruang bantalan di bagian dalam bingkai sehingga huruf menempel langsung pada keempat sisi garis tepi. Saat ada dua kotak sekaligus (pada `04/12/2026`), kedua kotak juga menempel satu sama lain tanpa jarak pemisah. Selain itu, kotak status sudah disimpan memiliki garis tepi hitam tipis yang kontrasnya berbeda dari kartu lain di halaman.
- Tangkapan layar: `pengujian/tahap-6/B1.png`, `pengujian/tahap-6/B2.png`, `pengujian/tahap-6/B3_weekend.png`, `pengujian/tahap-6/C7_absensi_ringkasan.png`
- Saran dari sisi pengguna (boleh kosong): Beri jarak dalam yang lega pada kotak pemberitahuan, beri jarak antar-kotak jika tampil lebih dari satu, dan samakan gaya garis tepinya dengan tampilan kartu lain.

### T5 · UX · Sedang · Pengumuman sasaran kelas B1 tidak dapat diterbitkan dengan data contoh bawaan
- Halaman dan peran: `Komunikasi → Pengumuman` (`/staf/pengumuman`), peran `operator`.
- Langkah:
  1. Buat pengumuman `"Khusus B1"` dengan sasaran `Per kelas` → `B1`.
  2. Buka menu aksi baris lalu pilih **Terbitkan** dan konfirmasi.
- Harapan: Sesuai butir D2, pengumuman `"Khusus B1"` terbit sehingga kemudian dapat diuji isolasinya dari akun `wali` pada butir D5.
- Yang terjadi: Penerbitan ditolak dengan notifikasi `"Tidak dapat diproses — Tidak ada wali yang menjadi penerima untuk sasaran ini, jadi pengumuman belum dapat diterbitkan."`, sehingga `"Khusus B1"` tetap berstatus `Draf`. (Hal ini terjadi karena data contoh bawaan memang tidak memiliki akun wali untuk murid kelas B1.)
- Tangkapan layar: `pengujian/tahap-6/D2.png`
- Saran dari sisi pengguna (boleh kosong): Pesan penolakannya sendiri sudah jelas bagi staf sekolah, tetapi jika skenario uji membutuhkan pengumuman terbit untuk kelas B1, data contoh perlu menyertakan minimal satu akun wali untuk murid kelas B1 (atau skenario uji disesuaikan).

### T6 · Tampilan · Ringan · Judul halaman tampil ganda di portal Ajukan Izin atau Sakit dan daftar Pengumuman
- Halaman dan peran: Portal Wali → `Ajukan Izin atau Sakit` (`/portal/absensi/ajukan`) dan `Pengumuman` (`/portal/pengumuman`), peran `wali` dan `calonwali1` (lebar `390 px` dan `1280 px`, mode terang dan gelap).
- Langkah:
  1. Buka halaman `/portal/absensi/ajukan` atau `/portal/pengumuman` di portal wali.
- Harapan: Judul halaman tampil satu kali dengan hierarki yang rapi.
- Yang terjadi: Pada `/portal/absensi/ajukan`, judul `"Ajukan Izin atau Sakit"` tampil dua kali (di atas tautan `< Kembali ke Absensi` dan tepat di bawahnya). Pada `/portal/pengumuman`, judul `"Pengumuman"` juga tampil dua kali bertumpuk tepat di atas daftar pengumuman.
- Tangkapan layar: `pengujian/tahap-6/C3_form.png`, `pengujian/tahap-6/D4_daftar.png`, `pengujian/tahap-6/F1_ajukan_1280_light.png`
- Saran dari sisi pengguna (boleh kosong): Cukup tampilkan judul halaman satu kali agar bagian atas layar ponsel lebih ringkas dan isi utama cepat terlihat.

### T7 · UX · Ringan · Dua pesan galat ganda muncul untuk tanggal mulai lebih dari 7 hari lalu
- Halaman dan peran: Portal Wali → `Ajukan Izin atau Sakit` (`/portal/absensi/ajukan`), peran `wali`.
- Langkah:
  1. Isi `Tanggal Mulai` dengan tanggal 10 hari sebelum hari ini (`27/11/2026`), lalu tekan **Kirim Pengajuan**.
- Harapan: Satu pesan galat yang jelas di bawah isian `Tanggal Mulai`.
- Yang terjadi: Dua baris pesan galat berwarna merah dengan maksud serupa muncul bertumpuk sekaligus di bawah `Tanggal Mulai`: `"Tanggal tidak boleh sebelum 30/11/2026."` dan `"Tanggal mulai paling lama 7 hari sebelum hari ini. Untuk yang lebih lama, hubungi sekolah."`.
- Tangkapan layar: `pengujian/tahap-6/C4_7hari.png`
- Saran dari sisi pengguna (boleh kosong): Tampilkan satu pesan saja yang paling informatif (kalimat kedua sudah cukup jelas karena sekaligus memberi tahu apa yang harus dilakukan orang tua).

### T8 · Tampilan · Ringan · Area sentuh tautan "Isi" di halaman Absensi Belum Diisi sangat kecil di ponsel
- Halaman dan peran: `Absensi → Belum Diisi` (`/staf/absensi-belum-diisi`), peran `guru` dan `operator` (lebar `390 px`).
- Langkah:
  1. Buka **Absensi → Belum Diisi** pada layar `390 px`.
  2. Perhatikan tautan **Isi** di kolom paling kanan setiap baris.
- Harapan: Aksi di baris tabel mudah ditekan jari pada layar ponsel.
- Yang terjadi: Tautan **Isi** hanya berupa teks kecil berukuran sekitar `14 × 18 px` tanpa ruang sentuh tambahan di sekitarnya, sehingga rawan salah tekan di layar ponsel.
- Tangkapan layar: `pengujian/tahap-6/B5.png`
- Saran dari sisi pengguna (boleh kosong): Ubah tautan `"Isi"` menjadi tombol kecil atau beri ruang sentuh yang lebih lebar dan tinggi agar nyaman ditekan jari.

### T9 · Tampilan · Ringan · Bagian kepala kartu kosong pada Rekap Absensi saat kelas belum dipilih
- Halaman dan peran: `Absensi → Rekap Absensi` (`/staf/rekap-absensi`), peran `operator` (lebar `1280 px` dan `390 px`).
- Langkah:
  1. Buka **Absensi → Rekap Absensi** sebagai `operator` (saat isian `Kelas` masih `"Pilih salah satu opsi"`).
- Harapan: Keadaan kosong tampil rapi tanpa ruang kepala kartu yang kosong.
- Yang terjadi: Kartu di bawah filter menampilkan bilah kepala kartu yang hanya berisi satu ikon grafik kecil tanpa judul teks apa pun di sampingnya, lalu garis pemisah, baru tulisan `"Pilih kelas untuk melihat rekapnya."`.
- Tangkapan layar: `pengujian/tahap-6/F2_rekap_absensi_1280.png`
- Saran dari sisi pengguna (boleh kosong): Beri judul ringkas seperti `"Rekap Absensi"` pada kepala kartu, atau sembunyikan bilah kepala kartu saat kelas belum dipilih.

## Tidak dapat dicek
- Ponsel sungguhan (interaksi layar sentuh langsung pada perangkat fisik; pemeriksaan tampilan ponsel dilakukan lewat simulasi lebar layar `390 px` di Chrome).
- Kamera sungguhan untuk memotret lampiran surat sakit/izin secara langsung.
- Cetak kertas dari berkas PDF rekap absensi.
- Membuka berkas unduhan Excel (`rekap-absensi-a1-2026-12.xlsx`) pada aplikasi Microsoft Excel atau LibreOffice sungguhan.
- Pengiriman dan penerimaan email sungguhan pada kotak masuk (email pada lingkungan uji hanya dicatat di `storage/logs/laravel.log`).
