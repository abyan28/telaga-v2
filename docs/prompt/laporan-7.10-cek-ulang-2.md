# Laporan Pemeriksaan Browser Tahap 7 (Cek Ulang 2)

## Ringkasan
- Butir skenario: Lulus 4, Gagal 0, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 0, UX 1

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| Q1 | Lulus | Di Beranda portal `wali` lebar 390 px, kartu **Data Anak** untuk Aisyah maupun Bima menampilkan `NIS` satu baris penuh di bawah `Nama lengkap`, tanpa teks bertumpuk dengan `Jenis kelamin` maupun kolom lain. |
| Q2 | Lulus | Setelah penanda tangan dan jadwal diatur, rapor Bima diterbitkan, dan Buku Induk dibuat (`Q2_buku_induk.pdf`, 21 halaman), judul `DOKUMENTASI KEGIATAN PEMBELAJARAN` pada halaman 12 dan 13 berada di tengah dan sejajar rapi dengan tabel di bawahnya. |
| Q3 | Lulus | Di `/staf/tampilan-rapor`, menekan **Kembalikan ke bawaan** dan **Hapus logo** memunculkan jendela konfirmasi aplikasi (`Kembalikan ke gambar bawaan?` dan `Hapus logo ini?`), tanpa dialog peramban. Menekan **Batal** tidak mengubah gambar maupun logo; mengonfirmasi mengembalikan latar ke bawaan dan menghapus logo Qiroati. |
| Q4 | Lulus | Di `/staf/foto-kegiatan` lebar 390 px, menekan **Hapus** memunculkan jendela konfirmasi aplikasi (`Hapus foto ini dari galeri?`), tanpa dialog peramban. Menekan **Batal** mempertahankan foto di galeri (tetap 1 foto); mengonfirmasi menghapus foto (`Foto dihapus.`, galeri menjadi kosong). |

## Temuan

### T1 · UX · Ringan · Notifikasi setelah menghapus logo Qiroati bertuliskan "Dikembalikan ke gambar bawaan."
- Halaman dan peran: `/staf/tampilan-rapor` (`operator`).
- Langkah:
  1. Unggah logo Qiroati pada halaman **Tampilan Rapor** lalu simpan.
  2. Klik **Hapus logo**, lalu klik **Hapus** pada jendela konfirmasi `Hapus logo ini?`.
- Harapan: Notifikasi setelah konfirmasi mencerminkan bahwa logo telah dihapus (misalnya `"Logo dihapus."`).
- Yang terjadi: Logo berhasil terhapus dan status kartu berubah menjadi `"Belum diunggah"`, namun notifikasi yang muncul berbunyi `"Dikembalikan ke gambar bawaan."` (sama dengan aksi pengembalian latar rapor).
- Tangkapan layar: `pengujian/tahap-7-ulang-2/Q3_selesai.png`.
- Saran dari sisi pengguna (boleh kosong): Bedakan teks notifikasi untuk aksi **Hapus logo** menjadi misalnya `"Logo Qiroati dihapus."` agar sesuai dengan hasil aksinya.

## Tidak dapat dicek
(Tidak ada.)
