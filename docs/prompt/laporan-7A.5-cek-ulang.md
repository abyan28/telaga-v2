# Laporan Pemeriksaan Browser Tahap 7A (Cek Ulang)

## Ringkasan
- Butir skenario: Lulus 3, Gagal 1, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 1, UX 1

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| U1 | Lulus | Di 390 px mode terang dan gelap, modal **Riwayat** Aisyah berada pas di dalam layar (`lebar 358 px`, `kiri 16 px`, `kanan 374 px`), tombol `X`, seluruh legenda, bulan terakhir (`Nov 26`), dan tombol `Tutup` terlihat utuh; mengganti ukuran dan rentang berjalan lancar; hanya tabel riwayat (`525 px` di dalam wadah `306 px`) yang bergulir ke samping. |
| U2 | Gagal | Di 390 px, modal `Tambah Bagian`, `Hapus Bagian`, dan `Catat Uang Keluar` tampil pas (`358 px`). Namun di 1280 px, ketiga modal tersebut melebar hingga hampir penuh selebar layar (`1248 px` dari `1280 px`, hanya menyisakan jarak 16 px di kiri dan kanan) sehingga tata letaknya tampak terlalu melebar. |
| U3 | Lulus | Di 1280 px pada kartu `Kehadiran Murid`, sorot titik paling kanan (`Des 26`), lalu diamkan mouse dan tekan `Shift+Tab` ke `Nov 26`, kemudian gerakkan mouse ke `Sep 26`: selalu hanya satu kotak angka yang tampil, mengikuti tindakan terakhir (`Des 26` → `Nov 26` → `Sep 26`). |
| U4 | Lulus | Di Beranda `kepala`, seluruh dropdown Tahun Ajaran menempatkan tahun ajaran aktif `2026/2027` paling atas (`['2026/2027', '2027/2028']`) dan terpilih sejak awal. Pada `Kemajuan Pengisian Rapor`, kedua semester `2026/2027` berada di atas `2027/2028` dengan `Ganjil 2026/2027` terpilih sejak awal. |

## Temuan

### T1 · Tampilan · Sedang · Jendela modal formulir pada lebar 1280 px melebar hampir penuh selebar layar (1248 px)
- Halaman dan peran: `/staf/template-rapor` (`operator`), `/staf/kas` (`admin`), lebar 1280 px.
- Langkah:
  1. Buka **Template Rapor** (`/staf/template-rapor`) sebagai `operator` di lebar 1280 px, lalu tekan **Tambah Bagian** atau **Hapus Bagian**.
  2. Buka **Kas** (`/staf/kas`) sebagai `admin` di lebar 1280 px, lalu tekan **Catat Uang Keluar**.
  3. Tutup setiap jendela dengan tombol **Batal**.
- Harapan: Lebar dan tata letak jendela modal pada layar desktop (1280 px) proporsional dan wajar di tengah layar, tidak melebar memenuhi layar.
- Yang terjadi: Semua jendela modal formulir yang dibuka (`Tambah Bagian Capaian`, `Hapus Bagian Capaian`, `Catat Uang Keluar`) merentang selebar `1248 px` pada layar `1280 px` (dari posisi kiri `16 px` hingga kanan `1264 px`), sehingga kolom isian dan tombol tampak terlalu panjang dan melebar.
- Tangkapan layar: `pengujian/tahap-7a-ulang/U2_template_tambah_1280.png`, `pengujian/tahap-7a-ulang/U2_kas_keluar_1280.png`.
- Saran dari sisi pengguna (boleh kosong): Kembalikan batas lebar maksimum jendela modal di layar desktop agar tetap berukuran sedang di tengah layar, sementara pada layar ponsel (390 px) tetap dibatasi selebar layar.

### T2 · UX · Ringan · Pada dropdown Semester kartu Kemajuan Pengisian Rapor, "Genap 2026/2027" berada di atas semester aktif "Ganjil 2026/2027"
- Halaman dan peran: `/staf` (`kepala`, kartu `Kemajuan Pengisian Rapor`).
- Langkah: Buka Beranda sebagai `kepala`, lalu buka daftar pilihan Semester pada kartu `Kemajuan Pengisian Rapor`.
- Harapan: Semester yang sedang berjalan (`Ganjil 2026/2027`) berada di posisi paling atas daftar pilihan.
- Yang terjadi: Pilihan awal sudah tepat pada `Ganjil 2026/2027` dan kedua semester tahun ajaran aktif `2026/2027` sudah berada di atas `2027/2028`, tetapi urutan di dalam tahun ajaran aktif menampilkan `Genap 2026/2027` di posisi pertama, di atas `Ganjil 2026/2027` (`['Genap 2026/2027', 'Ganjil 2026/2027', 'Genap 2027/2028', 'Ganjil 2027/2028']`).
- Tangkapan layar: `pengujian/tahap-7a-ulang/U4_kepala_grafik.png`.
- Saran dari sisi pengguna (boleh kosong): Taruh semester yang sedang berjalan (`Ganjil 2026/2027`) pada urutan pertama di daftar pilihan.

## Tidak dapat dicek
(Tidak ada.)
