# PRD TELAGA

TELAGA adalah sistem administrasi sekolah berbasis web. TELAGA adalah nama bawaan aplikasi. Nama dan kepanjangannya diisi di pengaturan sistem, sehingga dapat disesuaikan dengan sekolah pemakai.

## Latar belakang
- Sekolah pertama: RA Al Kautsar. Sekitar 200 orang (murid, guru, staf), lebih dari 5 kelas yang tersebar di 6 gedung.
- Saat ini administrasi memakai kertas, Excel, dan grup WhatsApp.
- Sistem yang pernah dibuat sebelumnya tidak dipakai karena banyak kesalahan.

## Masalah
1. Hampir semua administrasi dikerjakan manual atau dengan Excel yang rumit.
2. Data keuangan dan data sekolah dicocokkan secara manual.
3. Riwayat pembayaran hanya tercatat di satu buku, sehingga wali sulit melihatnya.
4. Data murid diketik ulang ke EMIS. EMIS tidak menyediakan template impor.

## Tujuan
1. Wali dapat melihat sendiri riwayat bayar dan tunggakan anaknya dari ponsel.
2. Bendahara tidak lagi menyalin catatan buku ke Excel.
3. Rekap tunggakan dan laporan keuangan dibuat sistem, tanpa hitung manual.
4. Data murid diisi sekali (oleh wali saat pendaftaran) dan dapat diunduh sebagai Excel untuk membantu pengisian EMIS.
5. Administrasi yang kini tersebar di kertas, Excel, dan WhatsApp dikerjakan dalam satu sistem.

## Pengguna

| Peran | Tugas |
|---|---|
| Admin | Pengaturan sistem, akun, peran dan izin. Dipegang pemilik projek. |
| Operator | Data murid dan wali, PPDB, surat, isi situs web. Dipegang staf yang ditunjuk. |
| Kepala RA | Memantau, menyetujui, melihat laporan. |
| Bendahara | Tagihan, pembayaran, kas, tabungan. |
| Guru | Kelas yang diajarnya. Semua guru punya akun. |
| Wali murid | Data anak sendiri, termasuk calon wali yang sedang mendaftar. |

- Tidak ada staf TU khusus. Pekerjaan TU dirangkap guru dan kadang Kepala RA.
- Satu orang dapat memegang beberapa peran karena staf terbatas.
- Staf terbiasa mengisi sistem pemerintah (EMIS). Wali terbiasa memakai aplikasi.

## Fitur
Semua fitur di bawah masuk versi pertama. Tidak ada yang ditunda.

| Kelompok | Fitur |
|---|---|
| Dasar sistem | Login, akun dan peran, pengaturan sekolah, tahun ajaran, kelas, notifikasi di sistem |
| Kesiswaan | PPDB; data murid dan wali (biodata, pindah kelas, impor data murid lama dari Excel); data tambahan untuk EMIS yang dilengkapi wali setelah anak diterima; absensi murid; rapor dan rapor hafalan; buku induk |
| Keuangan | Tagihan SPP dan biaya lain; pencatatan pembayaran dan pencocokan dengan transfer; riwayat bayar dan tunggakan yang dapat dilihat wali; rekap tunggakan dan laporan keuangan; kas sekolah (uang masuk/keluar di luar SPP); tabungan siswa |
| Kepegawaian | Profil pegawai (untuk Excel EMIS GTK dan papan data sekolah); absensi pegawai (lewat kartu NFC di satu HP sekolah, atau dari ponsel pegawai dengan cek lokasi) |
| Administrasi | Surat-menyurat; pengumuman ke wali; ekspor data murid ke Excel untuk EMIS; Biodata murid dan pegawai (PDF, satu lembar per orang untuk berkas sekolah); panel kelengkapan data murid; Excel papan data sekolah (data pendidik dan rekap murid per tahun ajaran) |
| Dashboard | Ringkasan per peran, termasuk wali, berupa kartu angka dan grafik yang dapat disaring, misalnya tren tumbuh kembang anak, jumlah murid, dan keuangan per tahun ajaran |
| Situs web | Landing page sekolah untuk umum: profil, visi dan misi, info PPDB, berita, galeri kegiatan, kontak, media sosial sekolah, dan peta lokasi. Isinya diatur Operator dari dalam sistem. |

Fitur di luar daftar ini belum direncanakan. Usulan fitur baru dibahas dulu sebelum masuk.

## Pengambil keputusan
- Aturan sekolah, termasuk biaya, diputuskan Kepala RA (sekaligus pemilik yayasan).
- Pemilik projek (pengembang) meneruskan konfirmasi aturan dari Kepala RA.

## Batasan
- Satu sekolah per instalasi. Nama aplikasi beserta kepanjangannya dan identitas sekolah (nama, NSM, logo, alamat) disimpan sebagai pengaturan agar dapat dipasang di sekolah lain. Banyak sekolah dalam satu instalasi ditunda.
- Aplikasi berbasis web dan nyaman di ponsel. Aplikasi mobile dibahas setelah sistem web jadi.
- Uji coba oleh pemilik projek dan 1–2 orang, di komputer pengembang selama pengembangan, lalu di hosting sebelum sistem dipakai. Hosting dibeli setelah sistem siap di komputer pengembang. Urutan dan targetnya ada di `docs/tasks.md`.
- Tanggal mulai di RA Al Kautsar: 1 Januari 2027. Saldo awal kas, tunggakan, dan tabungan dihitung per tanggal ini. Sistem mulai dipakai pada Januari 2027, walaupun tidak tepat tanggal 1.
