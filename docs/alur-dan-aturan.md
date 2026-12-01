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

## 4. Tahun ajaran, kelas, dan murid

Bawaannya, Admin dan Operator mengelola semua yang ada di bagian ini. Izinnya dapat dipindah ke peran lain (lihat subtopik tabel izin).

### Tahun ajaran
- Status tahun ajaran: **Disiapkan**, **Aktif**, **Selesai**. Hanya satu tahun ajaran yang boleh Aktif.
- Tombol "Buat tahun ajaran berikutnya" mengisi otomatis nama (misalnya 2027/2028), tanggal mulai dan selesai, serta pembagian semester. Semuanya dapat diubah sebelum disimpan. Struktur kelas tahun sebelumnya boleh disalin, tanpa murid dan guru.
- Tahun ajaran dapat dibuat lebih awal dengan status Disiapkan, misalnya sebagai tujuan PPDB (lihat bagian 5).
- Sebelum tahun ajaran baru diaktifkan, sistem menampilkan peringatan jika pekerjaan tahun lama belum selesai, misalnya ada murid aktif yang belum ditempatkan di kelas tahun baru atau rapor yang belum terbit. Peringatan ini tidak memblokir.
- Saat tahun ajaran baru diaktifkan, tahun lama menjadi Selesai.
- Pada tahun ajaran yang Selesai, data akademik dikunci: kelas, penempatan murid, penugasan guru, absensi, dan rapor. Keuangan tetap berjalan karena tunggakan tahun lama masih dapat dibayar.

### Kelas
- Setiap kelas terikat pada satu tahun ajaran. Datanya berisi nama kelas dan tingkat.
- Gedung tidak dicatat.

### Status murid

| Status | Keterangan |
|---|---|
| Calon | Sudah diterima lewat PPDB, belum mulai bersekolah. Menjadi Aktif saat tahun ajaran tujuan diaktifkan (lihat bagian 5). |
| Aktif | Sedang bersekolah |
| Lulus | Menyelesaikan tingkat akhir |
| Pindah | Pindah ke sekolah lain. Dicatat tanggal, sekolah tujuan, dan alasannya. |
| Keluar | Berhenti tanpa pindah sekolah, misalnya karena tidak melanjutkan atau meninggal dunia. Dicatat tanggal dan keterangannya. |

- Tidak ada status khusus untuk murid yang meninggal dunia. Murid tersebut berstatus Keluar, dan alasannya ditulis di keterangan.
- Sejak tanggal pindah atau keluar, tagihan baru tidak dibuat lagi, tetapi tunggakan tetap ada (rincian di subtopik tagihan).
- Status yang salah dicatat (misalnya salah menandai Lulus) dapat dibatalkan oleh pemegang izin. Pembatalan dicatat di log.

### Penempatan murid
- Dalam satu tahun ajaran, seorang murid hanya berada di satu kelas pada satu waktu. Riwayat kelasnya disimpan.
- Kenaikan kelas tidak terjadi otomatis. Di akhir tahun, Admin atau Operator memakai alat massal per kelas:
  1. Memilih kelas tujuan di tahun ajaran berikutnya untuk semua murid di kelas itu sekaligus.
  2. Mengubah tujuan murid tertentu, misalnya murid yang tinggal kelas.
  3. Menandai murid di tingkat akhir sebagai Lulus.
- Hasil alat ini baru berlaku saat tahun ajaran baru diaktifkan. Sebelum itu, murid tetap Aktif di kelas lamanya.
- Pindah kelas di tengah tahun memakai tanggal: penempatan lama ditutup dan penempatan baru dibuka pada tanggal itu. Absensi dan rapor mengikuti tanggal tersebut.

### Penugasan guru
- Penugasan dibuat per kelas per tahun ajaran dan punya dua jenis: **Wali kelas** (satu orang) dan **Guru pendamping** (boleh lebih dari satu atau tidak ada).
- Satu guru boleh memegang beberapa kelas.
- Penugasan punya tanggal mulai dan tanggal selesai, sehingga pergantian guru di tengah tahun tetap tercatat.
- Selama penugasan berlaku, wali kelas dan guru pendamping dapat mengakses data murid di kelasnya.
- Setelah penugasan selesai, guru masih dapat melihat (hanya baca) data kelas itu dari masa penugasannya, misalnya rapor lama.
- Tugas yang khusus untuk wali kelas ada di bagian 7 (tabungan), bagian 8 (pengumuman), dan bagian 9 (rapor).

### Menunggu konfirmasi Kepala RA
Pertanyaan 1–3 di `docs/pertanyaan-kepala-ra.md`: tingkat kelas; tahun ajaran, semester, dan rapor; murid pindahan.

## 5. PPDB

Bawaannya, Operator menjalankan PPDB. Izinnya dapat dipindah ke peran lain (lihat subtopik tabel izin). Verifikasi pembayaran, nominal biaya, dan batas waktu bayar diatur di subtopik tagihan dan pembayaran.

### Periode PPDB
- Satu periode untuk satu tahun ajaran tujuan. Tahun ajaran tujuan boleh masih berstatus Disiapkan.
- Status periode: **Draf**, **Dibuka**, **Ditutup**. Formulir baru hanya dapat dikirim saat periode Dibuka.
- Periode memuat tanggal buka dan tutup, kuota, dan daftar dokumen wajib. Dokumen wajib bawaan: Kartu Keluarga, akta kelahiran, dan foto anak.
- Periode lama tetap tersimpan.
- PPDB biasanya dibuka bulan Oktober untuk tahun ajaran berikutnya.

### Pendaftaran
- Calon wali membuat akun dengan email, lalu mengaktifkannya lewat tautan (lihat bagian 3).
- Satu pendaftaran untuk satu anak. Satu akun boleh mendaftarkan beberapa anak, masing-masing dengan status dan tagihan sendiri.
- Formulir boleh disimpan sebagai draf sebelum dikirim.
- Wali hanya dapat mengubah formulir yang berstatus Draf atau Perlu perbaikan.
- Usia anak harus 4 sampai 6 tahun pada 1 Juli tahun awal tahun ajaran tujuan. Contoh: untuk 2027/2028, usia dihitung per 1 Juli 2027. Formulir tidak dapat dikirim jika usia di luar batas.
- NIK anak yang sama dalam satu periode ditandai sebagai kemungkinan ganda. Ini peringatan untuk Operator, bukan penolakan otomatis.
- Operator dapat mengisi formulir atas nama orang tua yang datang langsung ke sekolah. Akun tetap dibuat dari email orang tua.

### Status pendaftaran

| Status | Arti |
|---|---|
| Draf | Belum dikirim |
| Dikirim | Menunggu pembayaran biaya pendaftaran dan pemeriksaan berkas |
| Perlu perbaikan | Dikembalikan ke wali dengan catatan |
| Daftar tunggu | Lolos pemeriksaan, tetapi kuota penuh |
| Diterima | |
| Ditolak | Wajib diisi alasannya |
| Dibatalkan | Ditarik wali atau dibatalkan sekolah. Wajib diisi alasannya. |

Setiap perubahan status dicatat di riwayat pendaftaran beserta pelaku dan waktunya.

### Pemeriksaan dan penerimaan
Tidak ada seleksi. Anak yang berkasnya lengkap dan terverifikasi selalu diterima selama kuota masih ada.

1. Setelah formulir dikirim, wali membayar biaya pendaftaran. Berkas baru dapat diperiksa setelah biaya pendaftaran lunas dan pembayarannya terverifikasi.
2. Operator memeriksa setiap dokumen dan menandainya diterima atau ditolak dengan catatan. Jika ada dokumen yang ditolak atau data yang perlu dibetulkan, status menjadi Perlu perbaikan. Setelah wali memperbaiki dan mengirim ulang, status kembali Dikirim.
3. Saat semua dokumen wajib diterima, sistem otomatis mengubah status menjadi Diterima, atau Daftar tunggu jika kuota penuh.

- Ditolak hanya dipakai untuk pendaftaran yang tidak dapat diterima, misalnya data tidak benar dan tidak diperbaiki.
- Biaya pendaftaran tidak dikembalikan jika pendaftaran ditolak atau dibatalkan.
- Keputusan yang salah dapat dibuka kembali oleh Operator selama belum ada pembayaran daftar ulang. Pembukaan dicatat di log.

### Kuota dan daftar tunggu
- Kuota dihitung dari pendaftaran berstatus Diterima pada periode itu.
- Jika kuota penuh, halaman PPDB dan halaman Operator menampilkan peringatan, dan pendaftaran yang lolos pemeriksaan masuk Daftar tunggu.
- Jika ada tempat kosong, misalnya karena ada yang mundur atau kuota dinaikkan, Operator memilih anak dari daftar tunggu untuk diterima. Daftar diurutkan menurut waktu lolos pemeriksaan.

### Saat diterima
Sistem otomatis menjalankan langkah berikut dalam satu proses:
- menyalin data anak ke data murid dengan status Calon;
- menautkan akun pendaftar ke anak, sehingga akun itu mendapat peran Wali (lihat bagian 3);
- membuat tagihan daftar ulang.

Proses ini tidak boleh menghasilkan data ganda jika dijalankan ulang. Data pendaftaran tetap disimpan. Pendaftar yang ditolak atau dibatalkan tidak masuk data murid.

### Daftar ulang
- Daftar ulang boleh dicicil.
- Daftar ulang yang belum lunas tidak membatalkan penerimaan, termasuk setelah anak mulai bersekolah. Sisanya menjadi tunggakan.

### Pengunduran diri
Pengunduran diri dicatat petugas atas permintaan wali, beserta alasannya.

- Sebelum diterima: pendaftaran menjadi Dibatalkan. Biaya pendaftaran tidak dikembalikan.
- Setelah diterima, selama murid masih Calon: pendaftaran menjadi Dibatalkan dan murid menjadi Keluar. Potongan = persen potongan × total daftar ulang. Pengembalian = jumlah yang sudah dibayar − potongan, jika hasilnya lebih dari nol. Jika jumlah yang sudah dibayar kurang dari potongan, termasuk belum membayar sama sekali, kekurangannya ditagih ke wali.
- Persen potongan bawaan 30% dan dapat diubah di pengaturan sistem. Persen yang dipakai disimpan bersama pembatalan, sehingga perubahan pengaturan tidak mengubah pembatalan lama.

### NIS dan menjadi murid aktif
- Operator membuat NIS secara massal setelah periode Ditutup. Syaratnya, NSM sekolah sudah diisi di pengaturan.
- Format NIS: NSM + 2 digit terakhir tahun awal tahun ajaran tujuan + 3 digit nomor urut. Calon diurutkan menurut abjad nama.
- Sebelum NIS dibuat, sistem menampilkan calon yang belum membayar daftar ulang sama sekali, agar anak yang tidak jadi masuk dapat dibatalkan lebih dulu. Apakah calon tersebut tetap mendapat NIS menunggu konfirmasi Kepala RA (pertanyaan 6 di `docs/pertanyaan-kepala-ra.md`).
- Anak yang diterima belakangan mendapat nomor lanjutan. NIS yang sudah terbit tidak berubah.
- Calon menjadi Aktif saat tahun ajaran tujuan diaktifkan. Syarat pembayaran daftar ulang untuk menjadi Aktif menunggu konfirmasi Kepala RA (pertanyaan 6 di `docs/pertanyaan-kepala-ra.md`). Penempatan kelas dilakukan terpisah, ke kelas di tahun ajaran tujuan (lihat bagian 4).

### Calon wali
- Akun yang belum punya anak diterima hanya dapat membuat dan melihat pendaftarannya sendiri.
- Ayah dan ibu yang ingin akun terpisah ditautkan ke anak oleh Operator (lihat bagian 3).

### Email ke wali
Dikirim lewat antrean saat pendaftaran perlu perbaikan, masuk daftar tunggu, diterima, atau ditolak. Kegagalan kirim email tidak membatalkan perubahan status.

### Menunggu konfirmasi Kepala RA
Pertanyaan 4–6 di `docs/pertanyaan-kepala-ra.md`: daftar tunggu yang tidak mendapat tempat; anak yang keluar setelah mulai bersekolah; calon murid yang belum membayar daftar ulang.

## 6. Tagihan dan pembayaran

Bawaannya, Bendahara mengelola semua yang ada di bagian ini, dan Kepala RA dapat melihatnya. Izinnya dapat dipindah ke peran lain (lihat subtopik tabel izin).

### Jenis tagihan
- Jenis tagihan dibuat dari dalam sistem. Setiap jenis berisi nama, sifat (**bulanan** atau **sekali**), nominal bawaan, dan keterangan boleh dicicil atau tidak.
- Jenis bawaan: Biaya pendaftaran, Daftar ulang, SPP (bulanan). Biaya lain ditambahkan sebagai jenis baru.
- Hanya Daftar ulang yang boleh dicicil. SPP, biaya pendaftaran, dan biaya lain harus dibayar penuh per tagihan.
- Tidak ada denda keterlambatan.

### Pembuatan tagihan
- **SPP** dibuat otomatis setiap bulan untuk murid berstatus Aktif, pada tanggal yang diatur di pengaturan (1–28, bawaannya tanggal 1). Ada juga tombol untuk membuatnya manual sebagai cadangan. Satu murid hanya mendapat satu tagihan SPP per bulan, meskipun prosesnya dijalankan ulang.
- **Biaya pendaftaran dan daftar ulang** dibuat otomatis oleh alur PPDB (lihat bagian 5). Jatuh temponya diisi di periode PPDB.
- **Biaya lain** dibuat Bendahara secara massal (per kelas atau per tingkat) atau untuk satu murid.
- Murid yang pindah atau keluar tidak mendapat tagihan baru sejak tanggal pindah atau keluar. Tagihan yang sudah ada tetap harus dibayar.

### Jatuh tempo dan tunggakan
- Jatuh tempo SPP adalah hari terakhir bulan tagihan. Jatuh tempo jenis lain diisi saat tagihan dibuat.
- **Tunggakan** adalah tagihan yang sudah lewat jatuh tempo dan belum lunas.

### Status tagihan

| Status | Arti |
|---|---|
| Belum dibayar | Belum ada pembayaran yang Sah |
| Sebagian | Sudah dicicil, belum lunas (khusus jenis yang boleh dicicil) |
| Lunas | Total pembayaran yang Sah sama dengan nominal tagihan |
| Dibatalkan | Tagihan salah dibuat. Wajib diisi alasannya. |

- Status Belum dibayar, Sebagian, dan Lunas dihitung sistem dari total pembayaran yang Sah, tidak diubah manual.
- Tagihan tidak pernah dihapus. Tagihan hanya dapat dibatalkan jika belum ada pembayaran yang Sah.

### Keringanan
- Tidak ada fitur diskon, beasiswa, atau potongan prorata.
- Keringanan diputuskan Kepala RA atau Operator. Keringanan dicatat dengan mengubah nominal satu tagihan selama tagihan itu belum dibayar. Alasannya wajib diisi, dan nilai lama serta nilai baru dicatat di log.
- Peran bawaan yang boleh mengubah nominal ditentukan di subtopik tabel izin.

### Pencatatan pembayaran
Ada dua cara mencatat pembayaran:

1. **Wali mengunggah bukti transfer.** Wali memilih tagihan, lalu mengisi jumlah, tanggal transfer, bank asal, dan foto bukti. Halaman ini menampilkan rekening tujuan sekolah dari pengaturan. Status pembayaran menjadi Menunggu verifikasi. Bendahara mencocokkannya dengan mutasi rekening, lalu menandainya Sah atau Ditolak.
2. **Bendahara mencatat langsung**, untuk pembayaran tunai di sekolah atau transfer yang sudah terlihat di mutasi rekening. Pembayaran ini langsung Sah.

### Status pembayaran

| Status | Arti |
|---|---|
| Menunggu verifikasi | Bukti dari wali belum diperiksa |
| Sah | Uang sudah diterima sekolah. Hanya pembayaran Sah yang mengurangi tagihan. |
| Ditolak | Bukti tidak cocok dengan mutasi rekening. Wajib diisi alasannya. |
| Dibatalkan | Pembayaran Sah yang ternyata salah catat. Wajib diisi alasannya. |

### Pembagian ke tagihan
- Satu pembayaran boleh mencakup beberapa tagihan, termasuk tagihan beberapa anak dari wali yang sama.
- Sistem membagi jumlah bayar mulai dari tagihan yang paling lama. Bendahara boleh mengubah pembagian itu sebelum menandai pembayaran Sah.
- Jumlah bayar tidak boleh melebihi total sisa tagihan yang dipilih. Tidak ada saldo titipan.
- Untuk jenis yang tidak boleh dicicil, bagian yang masuk ke satu tagihan harus sama dengan sisa tagihan itu.
- Satu tagihan hanya boleh punya satu bukti yang Menunggu verifikasi.

### Koreksi dan pengembalian
- Pembayaran yang sudah Sah tidak dapat diubah atau dihapus. Jika salah, Bendahara membatalkannya dengan alasan, lalu mencatat ulang. Status tagihan dihitung ulang otomatis.
- Pengembalian uang, misalnya untuk Calon yang mundur (lihat bagian 5), dicatat sebagai transaksi pengembalian yang tertaut ke pembayaran asalnya.
- Pembatalan dan pengembalian dicatat di log.

### Kuitansi
Setiap pembayaran Sah mendapat nomor kuitansi. Kuitansi dapat dicetak atau diunduh sebagai PDF oleh Bendahara dan wali.

### Hubungan dengan kas sekolah
Pembayaran yang Sah otomatis tercatat sebagai uang masuk di kas sekolah. Pembatalan dan pengembalian otomatis dicatat sebagai koreksinya. Rinciannya ada di bagian 7.

### Yang dilihat wali
Wali dapat melihat semua tagihan anaknya beserta statusnya, total tunggakan, riwayat pembayaran (termasuk yang Menunggu verifikasi, serta yang Ditolak beserta alasannya), dan kuitansi.

### Email ke wali
Email dikirim lewat antrean saat ada tagihan baru dan saat pembayaran Sah atau Ditolak. Email Sah dan Ditolak memuat rincian pembayaran dan sisa tunggakan. Pengingat tunggakan otomatis tidak dibuat. Kegagalan kirim email tidak membatalkan transaksi.

### Saldo awal saat sistem mulai dipakai
- Tagihan hanya dibuat oleh sistem sejak tanggal mulai (lihat bagian 7). Riwayat bayar sebelum itu tetap di buku.
- Tunggakan lama diimpor Bendahara dari Excel, satu baris per murid per tagihan. Contoh: SPP Oktober 2026 belum dibayar, atau Daftar ulang dengan sisa Rp300.000.
- Tagihan hasil impor ditandai sebagai **saldo awal** dan diperlakukan seperti tagihan biasa.

### Tanpa payment gateway
Versi pertama tidak memakai payment gateway atau virtual account. Semua pembayaran non-tunai diverifikasi manual.

### Menunggu konfirmasi Kepala RA
Pertanyaan 7–11 di `docs/pertanyaan-kepala-ra.md`: nominal biaya; jumlah bulan SPP; murid yang masuk atau keluar di tengah bulan; biaya lain; denda keterlambatan.

## 7. Kas sekolah dan tabungan

Bawaannya, Bendahara mengelola semua yang ada di bagian ini, dan Kepala RA dapat melihatnya. Wali kelas mencatat setoran tabungan di kelasnya. Izinnya dapat dipindah ke peran lain (lihat subtopik tabel izin).

### Tanggal mulai
- Saldo awal kas, tunggakan (lihat bagian 6), dan tabungan dihitung per satu tanggal mulai yang sama, yaitu tanggal 1 suatu bulan. Dengan begitu, laporan bulan pertama langsung utuh.
- Transaksi sebelum tanggal mulai tetap di buku lama dan tidak diketik ulang.
- Tanggal mulai untuk RA Al Kautsar tercantum di `docs/prd.md`.

### Akun kas
- Kas dicatat per akun, misalnya Kas tunai, Rekening Bank X, atau Rekening BOP. Daftar akun dibuat Bendahara.
- Setiap akun punya saldo awal per tanggal mulai. Saldo awal diisi dari uang yang benar-benar ada pada tanggal itu: hasil hitung kotak kas atau saldo rekening. Akun yang dibuat setelah tanggal mulai diisi saldo awal per tanggal pembuatannya.
- Saldo akun dihitung sistem dari saldo awal, ditambah uang masuk, dikurangi uang keluar. Saldo tidak diketik manual.

### Kategori
- Setiap uang masuk dan uang keluar diberi kategori. Daftar kategori diatur Bendahara.
- Uang masuk dari pembayaran wali otomatis diberi kategori sesuai jenis tagihannya.

### Pencatatan kas
- Bendahara mencatat tanggal, akun, kategori, nominal, dan keterangan. Foto nota boleh dilampirkan, tetapi tidak wajib.
- **Pindah dana** antar-akun, misalnya menyetor uang tunai ke bank, tidak dihitung sebagai uang masuk atau keluar. Pengurangan di akun asal dan penambahan di akun tujuan dicatat bersamaan.

### Pembayaran wali di kas
- Satu pembayaran Sah dicatat sebagai satu uang masuk. Uang masuk itu dapat ditelusuri ke tagihan-tagihan yang dibayarnya.
- Pembayaran tunai masuk ke akun kas tunai. Transfer masuk ke rekening tujuan yang dipilih wali saat mengunggah bukti, atau yang dipilih Bendahara saat mencatat.
- Tanggal uang masuk adalah tanggal bayar, yaitu tanggal transfer atau tanggal uang tunai diterima. Jika bulan tanggal bayar itu sudah ditutup, uang masuk dicatat dengan tanggal saat pembayaran menjadi Sah.
- Pengembalian uang (lihat bagian 6) dicatat sebagai uang keluar dari akun yang dipilih Bendahara.

### Tabungan murid
- Tabungan adalah uang titipan, bukan pendapatan sekolah. Tabungan tidak masuk kas sekolah dan tidak ikut dalam laporan kas.
- Setiap murid punya satu rekening tabungan, dibuat otomatis saat setoran pertama.
- Saldo dihitung dari setoran yang Diposting dikurangi penarikan. Saldo tidak boleh kurang dari nol.
- Saldo awal per tanggal mulai diimpor dari Excel, satu baris per murid.

### Setoran tabungan
Ada dua cara mencatat setoran.

1. **Lewat wali kelas.**
   1. Wali kelas mencatat setoran di halaman daftar murid kelasnya. Isinya tanggal dan nominal per anak. Satu catatan berisi setoran banyak anak sekaligus. Pada tahap ini saldo belum bertambah.
   2. Wali kelas menyerahkan uangnya ke Bendahara.
   3. Bendahara menghitung uangnya, lalu memposting catatan itu. Saldo baru bertambah setelah diposting.
   4. Jika uang yang diterima berbeda dari catatan, Bendahara mengubah nominal anak yang bersangkutan dan wajib mengisi keterangan. Nominal yang dicatat wali kelas dan nominal yang diterima Bendahara sama-sama disimpan.
2. **Langsung oleh Bendahara**, misalnya jika wali menyetor ke kantor. Setoran ini langsung Diposting.

Aturan tambahan:
- Hanya wali kelas yang dapat mencatat setoran di kelas, selama penugasannya berlaku. Guru pendamping tidak mencatat setoran. Jika wali kelas berhalangan, Bendahara mencatat langsung.
- Wali kelas dapat mengubah atau membatalkan catatannya selama belum diposting.

| Status catatan setoran | Arti |
|---|---|
| Dicatat | Dicatat wali kelas, uang belum diterima Bendahara. Saldo belum bertambah. |
| Diposting | Uang sudah diterima Bendahara. Saldo bertambah. |
| Dibatalkan | Wajib diisi alasannya |

### Penarikan tabungan
- Penarikan hanya dicatat Bendahara. Isinya tanggal, nominal, nama penerima uang, dan keterangan.
- Penarikan tidak boleh melebihi saldo. Pemeriksaan ini tetap berlaku meskipun dua penarikan dicatat bersamaan.
- Wali tidak dapat mengajukan penarikan dari aplikasi.

### Murid yang tidak aktif lagi
Laporan tabungan menandai murid yang sudah lulus, pindah, atau keluar, tetapi saldo tabungannya belum nol. Akun wali baru dapat dinonaktifkan otomatis setelah saldo itu nol (lihat bagian 3).

### Koreksi
- Catatan kas, setoran yang sudah Diposting, dan penarikan tidak dapat diubah atau dihapus.
- Jika salah, catatan dibatalkan dengan alasan, lalu dicatat ulang.
- Pembatalan dicatat di log.

### Tutup buku bulanan
- Bendahara menutup buku per bulan. Tutup buku berlaku untuk kas dan tabungan.
- Setelah bulan ditutup, catatan baru tidak dapat diberi tanggal di bulan itu.
- Pembatalan catatan dari bulan yang sudah ditutup tetap dapat dilakukan, tetapi dicatat dengan tanggal hari pembatalan. Dengan begitu, laporan bulan yang sudah ditutup tidak berubah.
- Sebelum menutup buku, sistem menampilkan peringatan jika masih ada bukti pembayaran yang Menunggu verifikasi atau setoran tabungan yang belum diposting di bulan itu. Peringatan ini tidak memblokir.
- Admin dapat membuka kembali bulan yang sudah ditutup. Pembukaan ini dicatat di log.

### Yang dilihat wali
Wali dapat melihat saldo tabungan setiap anak serta riwayat setoran yang sudah Diposting dan riwayat penarikan. Tidak ada email untuk setiap setoran atau penarikan.

### Laporan
- **Kas:** laporan per bulan untuk setiap akun dan untuk semua akun. Isinya saldo awal, uang masuk dan keluar per kategori, serta saldo akhir.
- **Tabungan:** saldo per murid dan per kelas, serta rekap setoran dan penarikan per periode.
- Semua laporan dapat diunduh sebagai Excel dan PDF.

### Menunggu konfirmasi Kepala RA
Pertanyaan 12–16 di `docs/pertanyaan-kepala-ra.md`: cara tabungan berjalan sekarang; penarikan tabungan; persetujuan pengeluaran; rekening dan kas; kategori uang masuk dan keluar.

## 8. Absensi murid dan pengumuman

Bawaannya, wali kelas dan guru pendamping mencatat absensi kelasnya. Admin dan Operator mengelola hari libur dan mengoreksi absensi. Operator dan Kepala RA membuat pengumuman. Izinnya dapat dipindah ke peran lain (lihat subtopik tabel izin).

### Hari sekolah dan hari libur
- Hari sekolah per minggu diatur di pengaturan sistem. Bawaannya Senin sampai Jumat.
- Admin dan Operator mengisi daftar hari libur. Isinya tanggal atau rentang tanggal, beserta keterangan, misalnya libur semester, libur Ramadan, atau libur Idulfitri. Hari libur berlaku untuk semua kelas.
- **Hari efektif** adalah hari sekolah yang bukan hari libur. Absensi hanya dapat diisi pada hari efektif.
- Jika tanggal yang sudah berisi absensi dijadikan hari libur, sistem meminta konfirmasi, lalu menghapus absensi pada tanggal itu.

### Pencatatan absensi
- Satu catatan untuk satu murid pada satu tanggal. Statusnya **Hadir**, **Sakit**, **Izin**, atau **Alpa**. Keterangan boleh diisi, misalnya "demam".
- Halaman absensi menampilkan semua murid di kelas itu, dengan pilihan status di setiap baris. Guru dapat memanggil dan menandai murid satu per satu.
- Untuk tanggal yang belum diisi, semua murid sudah terpilih Hadir saat halaman dibuka. Guru cukup mengubah murid yang tidak masuk. Absensi baru tersimpan setelah guru menekan Simpan.
- Daftar murid berisi murid Aktif yang ditempatkan di kelas itu pada tanggal tersebut (lihat bagian 4).
- Wali kelas dan guru pendamping mencatat absensi selama penugasannya berlaku. Admin dan Operator dapat mengoreksinya.
- Tanggal absensi tidak boleh di masa depan. Guru boleh mengisi atau mengoreksi tanggal lampau dalam masa penugasannya, misalnya saat memindahkan buku absen kertas seminggu sekali.
- Absensi dikunci saat tahun ajaran Selesai (lihat bagian 4). Absensi tidak dikunci setelah rapor terbit (lihat bagian 9).

### Absensi yang belum diisi
- Hari efektif yang absensinya belum disimpan ditandai **Belum diisi**. Hari itu tidak pernah dianggap Hadir.
- Wali kelas, Operator, dan Kepala RA dapat melihat daftar kelas dan tanggal yang absensinya belum diisi.

### Rekap absensi
- Rekap per kelas per bulan dan per murid per semester berisi jumlah Hadir, Sakit, Izin, Alpa, dan Belum diisi.
- Rapor mencantumkan jumlah Sakit, Izin, dan Alpa (rentang hitungnya di bagian 9).
- Rekap dapat diunduh sebagai Excel dan PDF.

### Absensi yang dilihat wali
Wali dapat melihat rekap absensi anaknya per bulan, serta tanggal anaknya tidak hadir beserta statusnya. Tidak ada email untuk setiap ketidakhadiran.

### Izin dari wali
Apakah wali dapat mengajukan izin atau sakit dari aplikasi menunggu konfirmasi Kepala RA (pertanyaan 29). Bawaan sistem: tidak ada pengajuan dari aplikasi. Wali mengabari guru, misalnya lewat WhatsApp, lalu guru mencatatnya.

### Pengumuman
Pengumuman adalah komunikasi satu arah dari sekolah ke wali. Wali tidak dapat membalas atau berkomentar.

**Sasaran**

| Sasaran | Penerima |
|---|---|
| Semua wali | Wali dari murid Aktif dan Calon |
| Per tingkat | Wali dari murid Aktif di kelas pada tingkat yang dipilih |
| Per kelas | Wali dari murid Aktif di kelas yang dipilih. Boleh lebih dari satu kelas. |
| Pendaftar PPDB | Akun yang punya pendaftaran pada periode yang dipilih, kecuali yang berstatus Draf, Ditolak, atau Dibatalkan |

- Wali yang punya beberapa anak dalam sasaran yang sama hanya menerima pengumuman satu kali.
- Tidak ada pengumuman untuk satu anak, dan tidak ada pengumuman untuk guru dan staf.

**Pembuat**
- Operator dan Kepala RA dapat mengirim ke semua sasaran.
- Wali kelas dapat mengirim hanya ke kelasnya sendiri, selama penugasannya berlaku.
- Pengumuman tidak perlu disetujui Kepala RA sebelum terbit. Kepala RA dapat melihat semua pengumuman dan menariknya.
- Pembuat dapat mengubah dan menarik pengumumannya sendiri.

**Status**

| Status | Arti |
|---|---|
| Draf | Belum terbit, hanya terlihat oleh pembuat |
| Terbit | Tampil di beranda wali penerima |
| Ditarik | Tidak lagi tampil di beranda wali, tetapi tetap tersimpan |

**Penerbitan**
- Pengumuman terbit saat tombol Terbitkan ditekan. Tidak ada penjadwalan.
- Daftar penerima ditentukan dan disimpan saat pengumuman terbit. Wali yang bergabung sesudahnya tidak menerima pengumuman itu.
- Pembuat dapat memilih untuk mengirim pengumuman juga lewat email. Email dikirim lewat antrean, dan kegagalan kirim email tidak membatalkan pengumuman.
- Lampiran boleh berupa gambar atau PDF, dengan jumlah terbatas. Batas ukuran dibahas di tahap 5.
- Pengumuman yang sudah terbit boleh diubah. Wali melihat tanda **Diperbarui**, dan email tidak dikirim ulang.
- Sistem mencatat saat wali membuka pengumuman. Pembuat dapat melihat jumlah penerima yang sudah membaca dan daftar yang belum, agar dapat ditindaklanjuti di luar sistem.

### Menunggu konfirmasi Kepala RA
Pertanyaan 17 dan 29 di `docs/pertanyaan-kepala-ra.md`: keterlambatan murid; pengajuan izin dan sakit lewat aplikasi.
