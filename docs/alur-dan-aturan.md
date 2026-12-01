# Alur dan Aturan TELAGA

Tugas tiap peran ada di `docs/prd.md`. File ini berisi aturan yang mengikat cara sistem bekerja.

## 1. Hak akses

### Peran bawaan

| Peran | Sifat |
|---|---|
| Admin | Dikunci. Selalu memegang semua izin, tidak dapat dihapus atau diubah namanya. Minimal satu akun aktif harus memegang peran ini. |
| Operator | Dapat diubah izinnya |
| Kepala RA | Dapat diubah izinnya |
| Bendahara | Dapat diubah izinnya |
| Guru | Dapat diubah izinnya |
| Wali | Dikunci. Izinnya tetap dan tidak tampil di halaman pengaturan izin. Data yang dapat diakses ditentukan oleh hubungannya dengan anak. |

### Aturan peran dan izin
- Peran baru dibuat dari dalam sistem.
- Hanya Admin yang dapat membuat peran, mengatur izin peran, dan memberikan peran ke akun. Pengecualian: peran Wali diberikan otomatis oleh sistem (lihat bagian 3).
- Satu akun boleh memegang beberapa peran. Aksesnya adalah gabungan izin dari semua perannya.
- Daftar izin ditulis di kode dan dikelompokkan per modul. Izin dinamai menurut tindakan nyata dalam alur kerja, bukan tambah/lihat/ubah/hapus per tabel. Contoh: `pembayaran.catat`, `pembayaran.verifikasi`, `ppdb.terima`.
- Izin tiap peran diatur dengan centang, dikelompokkan per modul.
- Sistem memeriksa izin, bukan nama peran.
- Menu yang tidak berhak diakses tidak ditampilkan. Setiap tindakan tetap diperiksa di server, karena menyembunyikan menu tidak cukup untuk mengamankan akses.

### Batas data
Ditulis di kode dan tidak dapat diubah lewat pengaturan izin.

- Guru hanya mengakses data murid di kelas yang ditugaskan kepadanya (lihat bagian 4).
- Wali hanya mengakses data anak yang tertaut ke akunnya (lihat bagian 3). Calon wali hanya mengakses pendaftarannya sendiri (lihat bagian 5).

## 2. Log aktivitas

### Yang dicatat
- Login, logout, dan login yang gagal
- Setiap penambahan, perubahan, dan penghapusan data, beserta nilai lama dan nilai baru. Contoh: "Bendahara A mengubah nominal tagihan SPP Budi dari 150.000 menjadi 175.000".
- Tindakan penting, seperti verifikasi pembayaran, penerimaan PPDB, dan perubahan peran atau izin
- Unduhan dan ekspor data murid, termasuk Excel untuk EMIS

### Yang tidak dicatat
- Sekadar membuka halaman
- Kata sandi dan kode rahasia dalam bentuk apa pun

### Aturan
- Log tidak dapat diubah atau dihapus dari dalam sistem, termasuk oleh Admin.
- Log disimpan tanpa batas waktu. Masa simpan dapat dibahas ulang nanti.
- Halaman log dapat dibuka oleh Admin dan Kepala RA. Kepala RA hanya dapat melihat.
