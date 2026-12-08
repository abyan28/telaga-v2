# Laporan Pemeriksaan Browser Tahap 8

## Ringkasan
- Butir skenario: Lulus 32, Gagal 8, Tidak dapat dicek 2
- Temuan: Bug 3, Tampilan 1, UX 1

Tanggal pengujian: Selasa, 8 Desember 2026 (`http://localhost:8000`, `php artisan migrate:fresh --seed`, `npm run build`). Tangkapan layar dan berkas unduhan tersimpan di `pengujian/tahap-8/`.

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Tambah titik, validasi isian salah (`Nilai tidak boleh lebih dari 90.`, `Wajib diisi.`), ubah, nonaktifkan (`Aktif` menjadi `Tidak`), dan hapus titik berhasil dengan notifikasi. |
| A2 | Gagal | Ubah jam kerja (`07:30–12:30`), muat ulang, dan kembalikan ke `07:00–12:00` berhasil (`Jam kerja disimpan.`). Namun saat jam pulang diisi sebelum jam masuk (`12:00–07:00`), muncul dialog **500 Internal Server Error** (`A2.png`). |
| A3 | Lulus | "Dinas luar" berhasil ditambahkan (`Jenis ketidakhadiran ditambahkan.`), tampil di daftar, muncul sebagai kolom di Rekap Bulanan, dan dapat dipilih saat mengajukan ketidakhadiran. |
| B1 | Lulus | Di Beranda `guru` (390 px), kartu "Absen pegawai hari ini" menampilkan `1` dengan keterangan `Anda belum absen masuk.` dan membuka `/staf/absen-saya` (`B1.png`). |
| B2 | Gagal | Halaman `/staf/absen-saya` memunculkan galat JavaScript (`Unexpected token 'this'`, `memproses is not defined`, `pesan is not defined`); tombol Masuk tidak memiliki teks label dan saat ditekan memunculkan `absen is not defined` tanpa reaksi apa pun (`B2.png`). |
| B3 | Gagal | Sama seperti B2: tombol Masuk tidak berfungsi (`absen is not defined`), tidak ada pesan lokasi kurang akurat. |
| B4 | Gagal | Sama seperti B2: tombol Masuk tidak berfungsi (`absen is not defined`), tidak ada pesan izin lokasi ditolak. |
| B5 | Gagal | Sama seperti B2: tombol Masuk tidak berfungsi (`absen is not defined`), jam masuk tetap `-` dan tombol Pulang tetap nonaktif. |
| B6 | Gagal | Tombol Pulang tetap nonaktif karena absen masuk pada B5 gagal. |
| B7 | Tidak dapat dicek | Rincian bulanan tampil di bawahnya, tetapi hari ini tidak tercatat Hadir (karena B5/B6 gagal) dan pilihan Bulan hanya berisi `Desember 2026` sehingga tidak dapat pindah bulan (`B7.png`). |
| B8 | Gagal | Di 390 px mode gelap, teks dan tata letak terbaca tanpa luapan horizontal, tetapi kedua tombol absen tidak memiliki tulisan label (hanya ikon) (`B8.png`). |
| C1 | Tidak dapat dicek | Kehadiran Harian hari ini menampilkan `Guru Contoh` sebagai `Belum absen` (`-` / `-`), sehingga jam masuk/pulang tidak dapat dibandingkan dengan B5/B6 (`C1.png`). |
| C2 | Lulus | Koreksi `Kepala RA Contoh` menjadi Hadir `07:00–12:00` tanpa alasan ditolak (`Wajib diisi.`); dengan alasan berhasil (`Absensi Kepala RA Contoh dikoreksi.`) (`C2.png`). |
| C3 | Lulus | Catat Ketidakhadiran untuk `Guru Contoh` (14–15 Desember 2026) berhasil dengan pesan `Ketidakhadiran dicatat pada 2 hari kerja.` (`C3.png`). |
| C4 | Lulus | Unduh Excel (`rekap-absensi-pegawai-2026-12.xlsx`) dan PDF (`rekap-absensi-pegawai-2026-12.pdf`) berhasil; angka cocok dengan layar. PDF berukuran A4 mendatar (`841,89 × 595,28 pt`), 12 kolom rapi dan tidak terpotong (`C4.png`, `C4_pdf_p1.png`). |
| C5 | Lulus | `Operator Contoh` ditandai wajib absen lewat Profil Pegawai (`Profil pegawai Operator Contoh disimpan.`), dan menu **Absen Saya** muncul di bilah samping saat masuk sebagai `operator` (`C5.png`). |
| D1 | Lulus | `guru` (390 px) mengajukan Izin untuk 16/12/2026 berhasil (`Pengajuan terkirim.`) dengan status `Diajukan` (`D1.png`). |
| D2 | Lulus | Pengajuan pada tanggal sama ditolak (`Tidak dapat diproses` — `Anda sudah punya pengajuan yang tanggalnya bertumpuk.`). Tanggal 10 hari lalu (`28/11/2026`) dinonaktifkan di kalender sehingga tidak dapat dipilih (`D2_same.png`, `D2.png`). |
| D3 | Lulus | Pengajuan Sakit 5 hari kerja (`21–25/12/2026`) menampilkan keterangan `Wajib untuk Sakit lebih dari 3 hari kerja, dan boleh diunggah menyusul.`, berhasil dikirim tanpa bukti, lalu `bukti.jpg` diunggah lewat **Unggah Bukti** (`Bukti tersimpan.`) dan tautan `Buka bukti` tampil di **Rincian** (`D3.png`). |
| D4 | Lulus | Pengajuan `Dinas luar` (`17/12/2026`) dibatalkan (`Pengajuan dibatalkan.`) dan status berubah menjadi `Dibatalkan` (`D4.png`). |
| D5 | Lulus | `kepala` melihat 3 notifikasi di lonceng (`D5_notif.png`). Jendela **Terima** menampilkan daftar hari kerja beserta status sekarang (`Rabu, 16/12/2026 — Belum ada`) dan berhasil (`Pengajuan diterima. Ketidakhadiran sudah dicatat.`). **Tolak** tanpa alasan ditolak (`Wajib diisi.`); dengan alasan berhasil (`Pengajuan ditolak.`) (`D5_terima.png`, `D5.png`). |
| D6 | Gagal | Di Kehadiran Harian, seluruh tanggal setelah hari ini (`09–31 Desember 2026`) dinonaktifkan pada pemilih tanggal sehingga tanggal yang diterima (`16/12/2026`) tidak dapat dibuka (`D6.png`). |
| D7 | Lulus | Di lonceng notifikasi `guru`, tampil kabar `Pengajuan Izin diterima` (`16/12/2026`) dan `Pengajuan Sakit ditolak` (`21/12/2026 sampai 25/12/2026`) beserta alasannya (`Jadwal kegiatan penuh, mohon sesuaikan tanggal.`) (`D7.png`). |
| E1 | Lulus | Bagian "Kepala RA" menampilkan kelima butir (rapor, rapor hafalan, pengajuan pegawai, pegawai hadir, total tunggakan). Angka pengajuan pegawai turun dari `2` (sebelum D5) menjadi `0` (sesudah D5), cocok dengan daftar (`E1_before.png`, `E1_after.png`). |
| E2 | Lulus | "Pegawai hadir hari ini" menampilkan `1` (`Dari 3 pegawai: 0 tidak hadir dengan keterangan, 2 belum absen.`), cocok dengan Kehadiran Harian hari ini. |
| E3 | Lulus | "Total tunggakan" di Beranda (`Rp0`) sama persis dengan Rekap Tunggakan (`Rp0`) (`E3.png`). |
| E4 | Lulus | Kelima butir membuka halaman tujuan yang sesuai tanpa galat. |
| E5 | Lulus | Di 390 px mode gelap, seluruh kartu terbaca rapi tanpa luapan horizontal (`scrollWidth 390`) (`E5.png`). |
| F1 | Lulus | Di Pengaturan, `Kepala RA Contoh` disimpan sebagai penanda tangan (`Pengaturan disimpan.`). Di Tanda Tangan & Stempel, `ttd.png` dan `stempel.png` diterima (`Gambar tersimpan.`) dan tampil; `bukti.jpg` ditolak (`Jenis berkas tidak valid`, `Gambar PNG wajib diisi.`) (`F1.png`, `F1_jpg_rejected.png`). |
| F2 | Lulus | "Surat Keterangan Aktif" (`SKA`, data murid, F4) dibuat dengan format tebal, miring, rata tengah, daftar, tabel, dan **Sisipkan isian** (`Nomor Surat`, `Nama Murid`, `Kelas`, `Tahun Ajaran`); isian masuk di posisi kursor dan tersimpan (`Jenis surat ditambahkan.`). Toolbar rapi di 1280 px dan tidak meluap di 390 px (`F2_1280.png`, `F2_390.png`). |
| F3 | Lulus | Simpan template tanpa isian Nomor Surat ditolak dengan pesan `Tidak dapat diproses` — `Sisipkan isian Nomor Surat, agar surat yang terbit bernomor.` (`F3.png`). |
| F4 | Lulus | PDF Pratinjau berukuran F4 (`609,45 × 935,43 pt`), bertanda `PRATINJAU`, memuat kop sekolah, tanpa gambar tanda tangan dan stempel (`F4_pdf_p1.png`). |
| G1 | Lulus | Di Beranda `operator`, "Surat draf" bertambah dari `0` menjadi `1` dan saat diklik membuka `/staf/surat/keluar?tab=draf` (`G1_before.png`, `G1_after.png`). |
| G2 | Lulus | Draf untuk `Aisyah Putri Contoh` mengisi nama murid, kelas (`A1`), dan tahun ajaran (`2026/2027`); perubahan isi dan ukuran kertas (F4 ke A4) tersimpan (`Draf disimpan.`). PDF draf berukuran A4, bercap `DRAF`, tanpa gambar tanda tangan dan stempel (`G2.png`, `G2_draf_p1.png`). |
| G3 | Lulus | Surat terbit dengan nomor `001/RA.10.15.027/SKA/XII/2026`. Tombol ubah hilang dan membuka `/staf/surat/keluar/1/ubah` langsung ditolak (HTTP 403) (`G3.png`). |
| G4 | Lulus | PDF surat terbit berukuran A4 sesuai pilihan, berisi kop, nomor, tanda tangan dan stempel `CONTOH`, `Kepala RA Contoh`, `NIP. -`, tata letak rapi dan tidak terpotong (`G4_terbit_p1.png`). |
| G5 | Lulus | Unduh Word menghasilkan berkas `.docx` valid (131 KB), isi teks sama, dan di `word/media/` hanya berisi logo kop (tanpa gambar tanda tangan dan stempel). |
| G6 | Lulus | Unggah pindaian `bukti.jpg` tersimpan (`Pindaian tersimpan.`) dan berkas pindaian dapat dibuka (HTTP 200, `image/jpeg`) (`G6.png`). |
| G7 | Lulus | Surat kedua (`002/RA.10.15.027/SKA/XII/2026`) dibatalkan dengan alasan (`Surat dibatalkan.`), lalu surat ketiga mendapat nomor `003/RA.10.15.027/SKA/XII/2026` (002 tidak dipakai ulang). PDF surat dibatalkan bercap `DIBATALKAN` tanpa gambar tanda tangan dan stempel (`G7.png`, `G7_batal_p1.png`). |
| G8 | Lulus | Pencarian arsip menurut nomor (`001`) dan nama murid (`Aisyah`) menemukan surat yang sesuai; pada halaman murid `Aisyah Putri Contoh`, tab **Surat** menampilkan ketiga surat tersebut (`G8_arsip.png`, `G8_murid.png`). |
| G9 | Lulus | Pada akun `guru`, menu Surat tidak tampil di bilah samping, dan membuka `/staf/surat`, `/staf/surat/keluar`, maupun `/staf/surat/jenis` secara langsung ditolak dengan halaman `Galat 403 — Akses ditolak` (`G9.png`). |
| G10 | Lulus | Halaman Surat Keluar dan Jenis Surat di 390 px dan mode gelap rapi, terbaca, dan tanpa luapan horizontal (`scrollWidth 390`) (`G10_surat.png`, `G10_jenis.png`). |

## Temuan

### T1 · Bug · Berat · Tombol Masuk dan Pulang di halaman Absen Saya tidak berlabel dan tidak berfungsi
- Halaman dan peran: `/staf/absen-saya` (`guru`, 390 px, terang dan gelap).
- Langkah:
  1. Masuk sebagai `guru` dan buka menu **Absen Saya**.
  2. Amati dua tombol absen di bawah kartu tanggal hari ini.
  3. Tekan tombol hijau (Masuk) baik dengan lokasi jauh, akurasi 200, izin ditolak, maupun lokasi valid di titik contoh.
- Harapan: Tombol bertuliskan Masuk dan Pulang; menekan Masuk memeriksa lokasi dan menampilkan pesan penolakan atau mencatat jam masuk.
- Yang terjadi: Sejak halaman dimuat, konsol peramban mencatat galat `Unexpected token 'this'`, `memproses is not defined`, dan `pesan is not defined`. Kedua tombol hanya menampilkan ikon tanpa tulisan apa pun. Saat tombol hijau ditekan, muncul galat `absen is not defined`, tidak ada pesan yang muncul di layar, dan jam masuk tetap `-`.
- Tangkapan layar: `pengujian/tahap-8/B2.png`, `pengujian/tahap-8/B8.png`.
- Saran dari sisi pengguna: Pastikan kedua tombol menampilkan label teks yang jelas ("Masuk" dan "Pulang") dan fungsi absen berjalan saat ditekan.

### T2 · Bug · Berat · Simpan Jam Kerja dengan jam pulang lebih awal dari jam masuk memunculkan galat server 500
- Halaman dan peran: `/staf/absensi-pegawai` tab **Jam Kerja** (`admin`, 1280 px).
- Langkah:
  1. Buka tab **Jam Kerja**.
  2. Pada hari Senin, isi Jam Masuk `12:00` dan Jam Pulang `07:00`.
  3. Tekan **Simpan**.
- Harapan: Penyimpanan ditolak dengan pesan validasi bahasa Indonesia yang jelas.
- Yang terjadi: Muncul jendela galat server **500 Internal Server Error** dengan judul `Filament\Support\Exceptions\Halt` (`POST http://localhost:8000/livewire-29b98f14/update`) yang menutupi halaman sehingga halaman harus dimuat ulang untuk dapat dipakai kembali.
- Tangkapan layar: `pengujian/tahap-8/A2.png`.
- Saran dari sisi pengguna: Tampilkan pesan penolakan biasa (notifikasi atau pesan di bawah isian) tanpa memunculkan layar galat server.

### T3 · Bug · Sedang · Pemilih tanggal Kehadiran Harian menonaktifkan tanggal masa depan
- Halaman dan peran: `/staf/absensi-pegawai` tab **Kehadiran Harian** (`kepala`, 1280 px).
- Langkah:
  1. Terima pengajuan Izin `guru` untuk tanggal kerja minggu depan (`16/12/2026`).
  2. Buka **Absensi Pegawai** → tab **Kehadiran Harian**.
  3. Klik kolom **Tanggal** dan coba pilih tanggal `16` Desember 2026.
- Harapan: Tanggal `16/12/2026` dapat dipilih dan menampilkan status `Guru Contoh` telah berubah menjadi `Izin`.
- Yang terjadi: Seluruh tanggal setelah hari ini (`9` hingga `31` Desember 2026) berwarna abu-abu dan dinonaktifkan (`aria-disabled="true"`), sehingga tidak dapat diklik untuk memeriksa ketidakhadiran yang sudah disetujui atau dicatat untuk hari mendatang.
- Tangkapan layar: `pengujian/tahap-8/D6.png`.
- Saran dari sisi pengguna: Izinkan pemilihan tanggal mendatang pada Kehadiran Harian agar Kepala RA dan Admin dapat memeriksa daftar izin/ketidakhadiran yang sudah disetujui untuk minggu depan.

### T4 · UX · Ringan · Pesan validasi berkas non-PNG berbunyi "Mengharapkan atau image/png"
- Halaman dan peran: `/staf/tanda-tangan` (`admin`, 1280 px).
- Langkah:
  1. Klik **Unggah Tanda Tangan**.
  2. Pilih berkas `bukti.jpg`.
- Harapan: Pesan penolakan jelas dalam bahasa Indonesia yang wajar.
- Yang terjadi: Berkas ditolak dengan benar, namun teks di kotak unggah berbunyi `Jenis berkas tidak valid` — `Mengharapkan atau image/png`.
- Tangkapan layar: `pengujian/tahap-8/F1_jpg_rejected.png`.
- Saran dari sisi pengguna: Ubah teks bantu menjadi kalimat yang lebih natural, misalnya `Hanya menerima berkas PNG`.

### T5 · Tampilan · Ringan · Bilah alat tabel mengambang di editor Jenis Surat (390 px) sedikit menimpa tepi kiri editor
- Halaman dan peran: `/staf/surat/jenis/tambah` (`admin`, 390 px).
- Langkah:
  1. Buka pembuatan Jenis Surat pada lebar 390 px.
  2. Sisipkan tabel di editor lalu letakkan kursor di dalam tabel.
- Harapan: Bilah alat editor dan tabel berada rapi di dalam kotak editor.
- Yang terjadi: Bilah alat tabel mengambang di bagian bawah berada di tepi paling kiri layar sehingga sedikit menimpa garis batas kiri kotak editor, meski tidak menyebabkan halaman meluap ke samping.
- Tangkapan layar: `pengujian/tahap-8/F2_390.png`.
- Saran dari sisi pengguna: Beri jarak kiri yang sejajar dengan tepi kotak editor pada layar ponsel.

## Tidak dapat dicek
- B7: Rincian bulanan pada `/staf/absen-saya` tidak menampilkan catatan Hadir hari ini karena B5/B6 gagal akibat galat JavaScript (T1), dan daftar pilihan Bulan hanya memiliki satu opsi (`Desember 2026`) sehingga perpindahan bulan tidak dapat diuji.
- C1: Kesesuaian jam masuk dan jam pulang `guru` di Kehadiran Harian dengan B5/B6 tidak dapat diperiksa karena `guru` tidak dapat melakukan absen pada B5/B6 (T1); di Kehadiran Harian hari ini `Guru Contoh` tampil `Belum absen`.
