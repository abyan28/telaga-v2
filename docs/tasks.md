# Tugas Pengerjaan TELAGA

## 1. Urutan tahap

### Target
Semua modul siap dipakai pada Januari 2027. Keuangan mulai dipakai pada tanggal mulai di `docs/prd.md`, dan modul lain paling lambat 31 Januari 2027. Kode dikerjakan Claude Code, dengan pemilik projek mencoba dan menyetujui setiap tahap.

### Tenggat dari kalender sekolah

| Kebutuhan | Tenggat |
|---|---|
| Tagihan, pembayaran, kas, dan tabungan mulai dipakai bersamaan, karena saldo awal ketiganya dihitung per tanggal mulai yang sama (bagian 7 `docs/alur-dan-aturan.md`) | Tanggal mulai |
| Pendaftar PPDB 2027/2028 yang mendaftar dengan formulir kertas mengisi data lewat pendaftaran peralihan (bagian 5 `docs/alur-dan-aturan.md`), sebelum uang pangkal jatuh tempo | Januari 2027 |
| Laporan keuangan bulan pertama | Awal bulan kedua setelah tanggal mulai |
| Rapor semester 2 dibagikan akhir Juni 2027, dan guru mengisinya selama Mei–Juni | 1 Mei 2027 |
| PPDB 2028/2029 dibuka, bersama info PPDB di landing page | Oktober 2027 |

### Tahap

| # | Tahap | Target selesai |
|---|---|---|
| 0 | Persiapan: proyek Laravel baru, CI, deploy ke situs uji | Desember 2026 |
| 1 | Dasar sistem: login, akun, peran dan izin, log aktivitas, pengaturan, notifikasi, tahun ajaran, kelas, penugasan guru | Desember 2026 |
| 2 | Data murid dan wali, impor Excel, aktivasi akun wali, data wilayah | Desember 2026 |
| 3 | Keuangan: tagihan, pembayaran, kas, tabungan, impor saldo awal, dan riwayat bayar di portal wali | Sebelum tanggal mulai |
| 4 | PPDB, termasuk pendaftaran peralihan | Januari 2027 |
| 5 | Rekap tunggakan, laporan keuangan, ekspor EMIS | Januari 2027 |
| 6 | Absensi murid dan pengumuman | Januari 2027 |
| 7 | Rapor dan pengukuran tumbuh kembang | Januari 2027 |
| 8 | Absensi pegawai dan surat | Januari 2027 |
| 9 | Situs web | Januari 2027 |

- Urutan tahap sekaligus urutan prioritas. Jika waktu tidak cukup, tahap paling bawah yang digeser, dan tenggat dari kalender sekolah tetap dijaga.
- Setiap tahap langsung dipakai setelah selesai. Modul tidak menunggu semua tahap selesai.
- Tahap 1–3 diuji coba di situs uji sebelum tanggal mulai, sesuai target uji coba di `docs/prd.md`.
- PPDB dikerjakan setelah keuangan, karena memakai tagihan dan pembayaran. Halaman formulir PPDB untuk umum ikut dibuat di tahap 4. Landing page lengkap dibuat di tahap 9.
- Jika tahap 3 belum siap sebelum tanggal mulai, tanggal mulai digeser ke tanggal 1 bulan berikutnya, dan sekolah tetap memakai buku sampai saat itu. Pergeseran ini tidak mengubah rancangan, karena tanggal mulai hanya menentukan per tanggal berapa saldo awal diimpor. Tanggal baru ditulis di `docs/prd.md`.
