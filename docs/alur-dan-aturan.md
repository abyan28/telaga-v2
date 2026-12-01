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

## 3. Akun dan login

### Aturan umum
- Satu orang satu akun. Guru yang anaknya bersekolah di RA memakai satu akun dengan peran Guru dan Wali.
- Setiap akun wajib punya email. Email tidak boleh dipakai dua akun.
- Username boleh dibuat pengguna saat aktivasi atau di profil, dan boleh dikosongkan. Username tidak boleh dipakai dua akun dan tidak boleh berisi `@`.
- Login memakai email atau username, ditambah kata sandi. Semua peran login dari halaman yang sama.
- Status akun: **Belum aktif** (tautan aktivasi belum dipakai), **Aktif**, **Nonaktif**. Akun yang belum aktif atau nonaktif tidak dapat login.
- Akun tidak dihapus, hanya dinonaktifkan, agar data dan log tetap utuh.
- Operator di bagian ini berarti peran bawaan yang memegang izin mengelola akun wali. Izin ini dapat dipindah ke peran lain (lihat subtopik tabel izin).

### Pembuatan akun

| Akun | Dibuat oleh | Cara |
|---|---|---|
| Guru dan staf | Admin | Admin mengisi nama, email, dan peran. Sistem mengirim tautan aktivasi. |
| Wali murid yang sudah bersekolah | Operator | Satu per satu, atau massal (saat impor Excel murid, atau mencentang beberapa wali dari daftar). Sistem mengirim tautan aktivasi. |
| Calon wali | Mendaftar sendiri saat PPDB, atau dibantu Operator | Lihat bagian 5. |

### Tautan aktivasi
- Dikirim ke email akun. Hanya dapat dipakai sekali dan masa berlakunya terbatas. Tautan baru membatalkan tautan lama.
- Pengguna membuka tautan, membuat kata sandi, dan boleh membuat username. Setelah itu akun menjadi Aktif. Membuka tautan sekaligus membuktikan bahwa email itu milik pengguna.
- Pada pembuatan massal, email dikirim bertahap lewat antrean. Baris tanpa email dilewati dan dilaporkan. Email yang sama pada beberapa baris menjadi satu akun yang tertaut ke semua anak tersebut.
- Jika email tidak sampai, Admin atau Operator dapat mengirim ulang tautan, atau menyalinnya untuk dikirim manual (misalnya lewat WhatsApp).

### Lupa kata sandi dan ganti email
- Dari halaman login, pengguna meminta tautan atur ulang kata sandi ke emailnya sendiri. Tautan hanya dapat dipakai sekali dan masa berlakunya singkat.
- Setelah kata sandi diganti, semua sesi lain akun tersebut dikeluarkan.
- Pengguna dapat mengganti email di profil. Email baru berlaku setelah dikonfirmasi lewat tautan yang dikirim ke email baru.
- Jika pengguna tidak dapat lagi membuka emailnya, Operator (untuk wali) atau Admin (untuk guru dan staf) mengganti email akun lalu mengirim tautan aktivasi ke email baru.

### Wali dan anak
- Satu anak boleh tertaut ke beberapa akun wali (misalnya ayah dan ibu). Satu akun wali boleh tertaut ke beberapa anak.
- Tautan dibuat oleh Operator, atau otomatis saat pendaftaran PPDB diterima (lihat bagian 5). Memasang dan melepas tautan dicatat di log.
- Peran Wali diberikan otomatis saat akun tertaut ke anak pertama.
- Jika semua anak yang tertaut sudah lulus, pindah, atau keluar, akun wali hanya dapat melihat, misalnya riwayat bayar, tunggakan, dan rapor.

### Penonaktifan
Ada dua jenis penonaktifan.

**Nonaktif otomatis** (khusus akun wali). Akun dinonaktifkan sistem jika semua syarat ini terpenuhi:
1. Semua anak yang tertaut sudah lulus, pindah, atau keluar.
2. Tidak ada tunggakan dan saldo tabungan semua anak tersebut nol.
3. Sudah lewat 30 hari sejak syarat 1 dan 2 terpenuhi. Jika tunggakan baru lunas atau tabungan baru dicairkan belakangan, 30 hari dihitung dari saat itu.

Akun yang nonaktif otomatis dapat diaktifkan kembali oleh wali sendiri lewat tautan aktivasi ulang yang dikirim ke emailnya. Tautan dikirim jika wali:
- mendaftar PPDB dengan email yang sama (tidak dibuat akun kedua);
- login dengan kata sandi yang benar, lalu meminta tautan aktivasi ulang;
- memakai "Lupa kata sandi"; atau
- ditautkan Operator ke anak baru.

Setelah aktif kembali, riwayat anak sebelumnya tetap dapat dilihat.

**Nonaktif manual.** Akun dinonaktifkan oleh Admin (guru dan staf) atau Operator (wali), misalnya karena guru berhenti. Akun ini hanya dapat diaktifkan kembali oleh pihak yang berwenang menonaktifkannya, tidak bisa lewat PPDB atau tautan email.

Halaman pendaftaran PPDB dan "Lupa kata sandi" selalu menampilkan pesan yang sama ("Silakan cek email Anda"), agar tidak membocorkan apakah sebuah email sudah terdaftar. Yang berbeda hanya isi emailnya.
