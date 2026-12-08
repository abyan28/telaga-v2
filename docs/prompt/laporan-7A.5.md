# Laporan Pemeriksaan Browser Tahap 7A

## Ringkasan
- Butir skenario: Lulus 26, Gagal 1, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 2, UX 1

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Beranda `admin` menampilkan tepat 9 kartu grafik yang diharapkan di bawah daftar pekerjaan (`Murid per Tahun Ajaran`, `Kelengkapan Data EMIS`, `Kehadiran Murid`, `Pemasukan dan Pengeluaran`, `Saldo Akun Kas`, `Uang Sekolah dan Titipan Tabungan`, `Tunggakan per Bulan Tagihan`, `Pendaftar PPDB per Tahun Ajaran`, `Rincian Pendaftar PPDB`). |
| A2 | Lulus | Beranda `operator` menampilkan tepat 5 kartu grafik yang diharapkan (`Murid per Tahun Ajaran`, `Kelengkapan Data EMIS`, `Kehadiran Murid`, `Pendaftar PPDB per Tahun Ajaran`, `Rincian Pendaftar PPDB`). |
| A3 | Lulus | Beranda `kepala` menampilkan tepat 9 kartu grafik seperti `admin`, tanpa `Kelengkapan Data EMIS`, ditambah `Kemajuan Pengisian Rapor`. |
| A4 | Lulus | Beranda `bendahara` menampilkan tepat 4 kartu keuangan (`Pemasukan dan Pengeluaran`, `Saldo Akun Kas`, `Uang Sekolah dan Titipan Tabungan`, `Tunggakan per Bulan Tagihan`), tanpa grafik PPDB. |
| A5 | Lulus | Beranda `guru` menampilkan tepat 2 kartu (`Kehadiran Murid` dan `Kemajuan Pengisian Rapor`). Pilihan kelas hanya `Semua Kelas Saya` dan `A1`; kelas `B1` tidak muncul. |
| B1 | Lulus | Seluruh 16 saringan di 9 kartu `admin` diubah satu per satu: grafik diperbarui tanpa galat, kartu lain tidak terpengaruh, dan halaman tidak melompat (`dy = 0`). |
| B2 | Lulus | Di `Rincian Pendaftar PPDB`, pil `Pendaftaran`, `Anak`, dan `Orang Tua` masing-masing menampilkan grafiknya dengan rapi, pil aktif tampak jelas (hijau solid), dan saringan periode/jalur bekerja. |
| B3 | Lulus | Pemasukan dan Pengeluaran Des 26 (`Rp3.450.000` / `Rp85.000`) serta Saldo Akun Kas (`Nov 26 Rp2.500.000`, `Des 26 Rp5.970.000`) sama persis dengan Laporan Kas Desember 2026; titipan tabungan (`Rp180.000` masuk, `Rp75.000` keluar) tidak dihitung sebagai pemasukan/pengeluaran. |
| B4 | Lulus | Total `Tunggakan per Bulan Tagihan` lewat Lihat Angka (`Okt 26 Rp120.000` + `Nov 26 Rp80.000` = `Rp200.000`) sama persis dengan `Total tunggakan Rp200.000` di Rekap Tunggakan. |
| B5 | Lulus | Persentase `Kelengkapan Data EMIS` untuk `A1` (`NISN 0%`, `NIK 67%`, `Tempat lahir 100%`, `Tanggal lahir 100%`, `Kewarganegaraan 100%`, `Agama 100%`, `0 dari 3 murid lengkap`) cocok dengan halaman `Kelengkapan Data`. |
| B6 | Lulus | `Kemajuan Pengisian Rapor` A1 menampilkan `3` berstatus `Draf atau dikembalikan` (`0 Terbit`, `0 Diajukan`, `0 Belum dibuat`), cocok dengan 3 murid A1 berstatus `Draf` di halaman Pengisian Rapor. |
| B7 | Lulus | Setelah mencatat uang keluar `Rp12.000` di `/staf/kas` (`Uang keluar dicatat.`), grafik Beranda langsung berubah: Pengeluaran Des 26 naik dari `Rp85.000` menjadi `Rp97.000` dan Saldo Akun Kas Des 26 turun dari `Rp5.970.000` menjadi `Rp5.958.000`. |
| C1 | Lulus | Di 1280 px, menyorot titik paling kiri (`Jul 26 · Hadir 92,6%`) dan paling kanan (`Des 26 · Hadir 100%`) memunculkan kotak angka yang tidak terpotong tepi kartu dan isinya sama dengan `Lihat Angka`. |
| C2 | Lulus | Menekan `Tab` berulang memindahkan fokus antar kolom grafik dengan bingkai fokus yang jelas dan memunculkan kotak angka kolom terfokus (`Agt 26 · Hadir 93,7%`). |
| C3 | Lulus | `Lihat Angka` pada grafik berkolom banyak menampilkan tabel rapi, rupiah berformat Indonesia (`Rp3.450.000`, `Rp97.000`), dan dapat digulir horizontal bila lebar. |
| C4 | Lulus | Label sumbu, legenda, dan warna tiap seri pada grafik beranda tidak bertumpuk atau terpotong (`0` tumpang tindih teks SVG di 1280 px) dan tiap seri terbedakan jelas. |
| D1 | Lulus | Di 390 px mode terang, beranda `admin` dan `guru` tersusun 1 kolom tanpa gulir ke samping pada halaman (`scrollWidth = 390`), label dan saringan terbaca. |
| D2 | Lulus | Di 390 px, mengetuk titik `Des 26` memunculkan kotak angka tetap di dalam layar dan hilang kembali ketika mengetuk area lain. |
| D3 | Lulus | Di mode gelap (390 px dan 1280 px), beranda `admin` beserta garis, titik/batang, teks, garis bantu, kotak angka, dan tabel `Lihat Angka` terbaca jelas. |
| E1 | Lulus | Di 1280 px, jendela **Riwayat** Aisyah menampilkan garis anak (hijau solid) dan garis acuan (Batas atas/bawah putus-putus, Median standar solid). Mengganti ukuran (`Tinggi badan`, `Berat badan`, `Lingkar kepala`) dan rentang (`6 Bulan`, `12 Bulan`, `Semua`) berjalan tanpa menutup jendela dan tanpa potongan. |
| E2 | Gagal | Di 390 px mode gelap, jendela modal **Riwayat Pengukuran** terpotong pada sisi kanan layar: tombol tutup `X`, legenda `Median standa...`, titik bulan terakhir (`Nov 26`), dan kolom kanan tabel (`Berat badan`, `Lingkar kepala`) terpotong keluar tepi kanan layar. |
| E3 | Lulus | Di `/portal/rapor` (390 px), grafik tumbuh kembang mengikuti anak yang dipilih: Aisyah (`Jul 26 101 cm` s.d. `Nov 26 103,4 cm`) berubah menjadi Bima (`Jul 26 102 cm` s.d. `Des 26 105 cm`, beserta median standar laki-laki) saat anak diganti. |
| F1 | Lulus | Di `/portal/absensi` (390 px terang/gelap & 1280 px), grafik kehadiran per bulan untuk Aisyah dan Bima (`Des 26: 100%`) cocok dengan rekap Desember 2026 di halaman yang sama (`5 Hadir`, `0 Sakit/Izin/Alpa`, `1 Belum diisi`). |
| F2 | Lulus | Di `/portal/tabungan` (dibuka dari kartu Saldo Tabungan Beranda), saldo bulan terakhir (`Des 26: Rp10.000`) pada grafik sama persis dengan `Saldo Tabungan Rp10.000` di halaman. |
| F3 | Lulus | Di `/portal/tagihan`, total `Belum dibayar` pada grafik (`Okt 26 Rp60.000` + `Nov 26 Rp40.000` + `Jan 27 Rp50.000` = `Rp150.000`) sama dengan `Sisa Tagihan Rp150.000` di halaman, dan kedua tagihan bulan sebelumnya muncul tepat pada bulan jatuh temponya (`08/10/2026` dan `08/11/2026`). |
| F4 | Lulus | Mengetuk titik/batang dan membuka `Lihat Angka` pada grafik Absensi, Tabungan, dan Tagihan terbaca jelas dan tidak tertutup bilah menu bawah (`navTop = 781`, `tblBottom = 690`). |
| F5 | Lulus | Beranda portal `wali` tidak menampilkan grafik (`0` elemen grafik, tidak ada `Lihat Angka`) dan tetap tampil seperti biasa. |

## Temuan

### T1 · Tampilan · Berat · Jendela modal Riwayat Pengukuran terpotong di sisi kanan pada lebar 390 px
- Halaman dan peran: `/staf/pengukuran` (`guru`, lebar 390 px, mode gelap).
- Langkah:
  1. Masuk sebagai `guru` dan buka **Pengukuran Tumbuh Kembang** (`/staf/pengukuran`).
  2. Tekan ikon **Riwayat** pada baris Aisyah Putri Contoh.
  3. Periksa tampilan jendela modal pada lebar layar 390 px (mode gelap).
- Harapan: Grafik dan tabel riwayat terbaca utuh di dalam layar 390 px, tidak ada yang terpotong, dan jendela dapat digulir dengan rapi.
- Yang terjadi: Lebar jendela modal melebihi lebar layar 390 px sehingga sisi kanannya terpotong: tombol tutup `X` di pojok kanan atas tidak terlihat, legenda `"Median standar"` terpotong menjadi `"Median standa"`, sumbu X dan titik bulan terakhir (`Nov 26`) keluar dari sisi kanan layar, dan kolom `Berat badan` (`"Berat badar"`, `"Norma..."`) serta `Lingkar kepala` pada tabel di bawah grafik terpotong di tepi kanan.
- Tangkapan layar: `pengujian/tahap-7a/E2_riwayat_390_dark.png`.
- Saran dari sisi pengguna (boleh kosong): Batasi lebar jendela modal Riwayat Pengukuran agar pas dengan lebar layar ponsel (390 px) serta pastikan grafik menyesuaikan lebar layar dan tabel di dalamnya memiliki gulir horizontal tersendiri.

### T2 · Tampilan · Ringan · Dua kotak angka grafik dapat tampil bersamaan saat fokus Tab dan sorotan mouse aktif di kolom berbeda
- Halaman dan peran: `/staf` (`admin`, lebar 1280 px, kartu `Kehadiran Murid`).
- Langkah:
  1. Sorot (hover) titik paling kanan (`Des 26`) pada grafik `Kehadiran Murid` hingga kotak angka muncul.
  2. Tanpa menggerakkan kursor mouse keluar dari grafik, pindahkan fokus keyboard menggunakan tombol `Tab` ke kolom lain (`Agt 26`).
- Harapan: Hanya satu kotak angka aktif yang tampil mengikuti kolom yang terakhir dipilih/difokuskan.
- Yang terjadi: Kedua kotak angka (`Agt 26 · Hadir 93,7%` dari fokus keyboard dan `Des 26 · Hadir 100%` dari sorotan mouse) tampil bersamaan di atas grafik.
- Tangkapan layar: `pengujian/tahap-7a/C2_fokus_tab.png`.
- Saran dari sisi pengguna (boleh kosong): Tampilkan hanya satu kotak angka aktif (prioritaskan interaksi terakhir antara sorot mouse atau fokus keyboard).

### T3 · UX · Ringan · Urutan pilihan tahun ajaran dan semester pada saringan grafik staf menaruh tahun ajaran mendatang di paling atas
- Halaman dan peran: `/staf` (`admin`, `operator`, `kepala`, `bendahara`), pada kartu `Kehadiran Murid`, `Kemajuan Pengisian Rapor`, `Pemasukan dan Pengeluaran`, `Saldo Akun Kas`, `Uang Sekolah dan Titipan Tabungan`, dan `Tunggakan per Bulan Tagihan`.
- Langkah: Buka dropdown pilihan Tahun Ajaran atau Semester pada kartu-kartu grafik di Beranda staf.
- Harapan: Tahun ajaran atau semester yang sedang aktif (`2026/2027` / `Ganjil 2026/2027`) mudah ditemukan di posisi paling atas daftar pilihan.
- Yang terjadi: Meski pilihan awal sudah otomatis mengarah ke `2026/2027` (dan `Ganjil 2026/2027`), urutan daftar di dalam dropdown menaruh tahun ajaran mendatang (`2027/2028`, serta `Genap 2027/2028`, `Ganjil 2027/2028`) di atas tahun ajaran aktif `2026/2027`.
- Tangkapan layar: `pengujian/tahap-7a/A1_admin_p2.png`.
- Saran dari sisi pengguna (boleh kosong): Urutkan tahun ajaran/semester aktif di posisi paling atas seperti pada perbaikan dropdown kelas di Pemeriksaan Kesehatan.

## Tidak dapat dicek
(Tidak ada.)
