# Laporan Pemeriksaan Browser Tahap 7A (Cek Ulang 2)

- Tanggal pengujian: 8 Desember 2026
- Lingkungan: Windows, `http://localhost:8000` (`composer dev`), aset dibangun ulang dengan `npm run build` sebelum pengujian
- Peramban: Google Chrome (headless via Playwright), viewport 1280×800 dan 390×844
- Tangkapan layar: `pengujian/tahap-7a-ulang-2/`

## Ringkasan

- Total butir diperiksa: **3** (V1, V2, V3)
- **Lulus:** 3 (V1, V2, V3)
- **Gagal:** 0
- **Tidak dapat dicek:** 0
- **Temuan:** 1 catatan ringan (urutan semester untuk tahun ajaran tidak aktif `2027/2028` menampilkan `Genap 2027/2028` di atas `Ganjil 2027/2028`).

Seluruh perbaikan yang diperiksa pada Cek Ulang 2 Tahap 7A (ukuran dan posisi jendela modal pada 1280 px dan 390 px, serta urutan dan nilai awal pilihan Semester pada kartu Kemajuan Pengisian Rapor) sudah sesuai harapan.

## Hasil per butir

| Kode | Status | Catatan |
|---|---|---|
| V1 | **Lulus** | Di 1280 px, keempat jendela modal tampil berukuran sedang dan tepat di tengah layar tanpa luapan horizontal: **Tambah Bagian Capaian** (`operator`, Template Rapor) lebar 512 px (posisi kiri 384 px – kanan 896 px), **Hapus Bagian Capaian** (`operator`, Template Rapor) lebar 512 px (384–896 px), **Catat Uang Keluar** (`admin`, Kas) lebar 512 px (384–896 px), dan **Riwayat Pengukuran Aisyah Putri Contoh** (`guru`, Pengukuran Tumbuh Kembang) lebar 672 px (304–976 px). Semua jendela ditutup dengan **Batal** atau **Tutup**. |
| V2 | **Lulus** | Di 390 px, keempat jendela modal yang sama tampil selebar 358 px (margin 16 px di kiri dan kanan), berada sepenuhnya di dalam layar, tidak terpotong, dan tanpa luapan horizontal halaman (`scrollWidth <= innerWidth`). Pada **Riwayat Pengukuran Aisyah Putri Contoh**, tombol tutup (X), tombol pilihan ukuran dan rentang, keempat label legenda, sumbu grafik hingga `Nov 26`, dan tabel berada rapi di dalam layar. |
| V3 | **Lulus** | Akun `kepala` di Beranda, kartu **Kemajuan Pengisian Rapor**: pilihan **Semester** menempatkan `Ganjil 2026/2027` di posisi paling atas dan terpilih sejak awal. Daftar opsi berurutan: `Ganjil 2026/2027`, `Genap 2026/2027`, `Genap 2027/2028`, `Ganjil 2027/2028`. |

## Temuan

### T1 — Urutan opsi semester tahun ajaran tidak aktif tidak konsisten (Ringan)
- **Halaman / Peran:** Beranda staf (`/staf`) — kartu **Kemajuan Pengisian Rapor**, peran `kepala`.
- **Pengamatan:** Pada daftar pilihan **Semester**, tahun ajaran aktif (`2026/2027`) berurutan dari `Ganjil 2026/2027` lalu `Genap 2026/2027`, tetapi pada tahun ajaran tidak aktif (`2027/2028`) yang muncul lebih dulu adalah `Genap 2027/2028` baru kemudian `Ganjil 2027/2028`.
- **Dampak:** Tidak menghalangi butir V3 karena `Ganjil 2026/2027` sudah berada paling atas dan terpilih sejak awal, namun urutan `Genap` sebelum `Ganjil` untuk tahun ajaran `2027/2028` terasa terbalik dibandingkan `2026/2027`.

## Tidak dapat dicek

Tidak ada. Semua butir (V1, V2, V3) dapat diperiksa seluruhnya.
