# Laporan Pemeriksaan Browser Tahap 8 (Cek Ulang)

## Ringkasan
- Butir skenario: Lulus 5, Gagal 1, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 1, UX 0

Tanggal pengujian: Selasa, 8 Desember 2026 (`http://localhost:8000`, `php artisan migrate:fresh --seed`, `npm run build`, cache peramban dinonaktifkan). Tangkapan layar tersimpan di `pengujian/tahap-8-ulang/`. Konsol peramban mencatat **0 galat JavaScript** di seluruh langkah U1–U6.

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| U1 | Lulus | Tombol di `/staf/absen-saya` bertuliskan **Masuk** dan **Pulang**, 0 galat di konsol. B2 ditolak (`Anda berada di luar area absen, sekitar 4.119 meter dari Gedung Contoh.`), B3 ditolak (`Lokasi belum akurat, coba lagi di luar ruangan`), B4 menampilkan pesan izin ditolak (`Izin lokasi ditolak. Izinkan akses lokasi untuk situs ini di pengaturan peramban, lalu coba lagi.`) dan tombol tetap aktif, B5 mencatat masuk `17.16` (`Gedung Contoh, sekitar 0 meter saat masuk.`), B6 mencatat pulang `17.16` dan menonaktifkan kedua tombol, B7 menampilkan `Sel, 8 Des — Hadir Terlambat — 17.16 / 17.16` (pilihan bulan hanya berisi `Desember 2026` pada data contoh baru), B8 di 390 px mode gelap rapi dan terbaca tanpa luapan horizontal (`U1_B2.png`–`U1_B8.png`). |
| U2 | Lulus | Di Kehadiran Harian (`admin`), `Guru Contoh` tampil `Hadir` dengan jam masuk `17.16`, jam pulang `17.16`, dan tanda `Terlambat` — sama persis dengan Absen Saya di U1 (`U2.png`). |
| U3 | Lulus | Di tab **Jam Kerja** (`admin`), mengisi Senin masuk `12:00` pulang `07:00` lalu Simpan memunculkan notifikasi `Tidak dapat diproses` — `Jam pulang Senin harus sesudah jam masuk.`, tanpa jendela galat 500 (`U3_invalid.png`). Halaman tetap dapat dipakai; diubah ke `07:00–12:00` lalu Simpan berhasil (`Jam kerja disimpan.`) (`U3_valid.png`). |
| U4 | Lulus | Setelah `kepala` menerima pengajuan Izin `guru` untuk `16/12/2026`, tanggal `16/12/2026` dapat dipilih di Kehadiran Harian. `Guru Contoh` tampil `Izin` (`Uji izin minggu depan U4`), sedangkan `Kepala RA Contoh` tampil `Belum waktunya` (`U4.png`). |
| U5 | Lulus | Di Tanda Tangan & Stempel (`admin`), mengunggah `bukti.jpg` ditolak dengan pesan `Jenis berkas tidak valid` — `Hanya menerima berkas PNG` (`U5_jpg.png`). Mengunggah `ttd.png` (setelah akun penanda tangan dipilih di Pengaturan) diterima (`Gambar tersimpan.`) (`U5_png.png`). |
| U6 | Gagal | Di 390 px pada Tambah Jenis Surat (`/staf/surat/jenis/tambah`), bilah alat tabel mengambang tidak lagi menempel tepi kiri layar (berjarak 8 px dari tepi layar), namun masih menimpa garis batas kiri kotak editor (`left: 8 px` vs tepi kiri kotak editor `41 px`) (`U6.png`). |

## Temuan

### T1 · Tampilan · Ringan · Bilah alat tabel mengambang di editor Jenis Surat (390 px) masih menimpa garis kiri kotak editor
- Halaman dan peran: `/staf/surat/jenis/tambah` (`admin`, 390 px).
- Langkah:
  1. Buka pembuatan Jenis Surat pada lebar 390 px.
  2. Sisipkan tabel di editor, lalu klik salah satu sel tabel.
- Harapan: Bilah alat tabel tidak menempel tepi layar dan tidak menimpa garis kiri kotak editor.
- Yang terjadi: Bilah alat tabel mengambang (`width: 292 px`) muncul pada `left: 8 px` hingga `right: 300 px`. Meskipun sudah tidak menempel tepi layar (`0 px`), sisi kirinya tetap melewati dan menimpa garis batas kiri kotak editor yang berada pada `left: 41 px` (lebar kotak editor `308 px`). Halaman tidak meluap ke samping (`scrollWidth: 390 px`).
- Tangkapan layar: `pengujian/tahap-8-ulang/U6.png`.
- Saran dari sisi pengguna: Batasi posisi kiri bilah alat tabel agar sejajar dengan bagian dalam kotak editor (tidak lebih ke kiri dari garis batas kotak editor).

## Tidak dapat dicek
Tidak ada.
