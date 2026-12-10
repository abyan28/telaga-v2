# Analisis EMIS, EMIS GTK, dan banner data sekolah

Tanggal: 06/12/2026. Sumber: `referensi/emis/laporan.md`, `referensi/emis-gtk/laporan.md` (peran Kepala Madrasah dan Operator Lembaga), serta foto banner data sekolah (`referensi/20261205_061112.heic`). Dokumen ini hanya usulan untuk dibahas dengan pemilik projek, bukan acuan kerja. Isinya sengaja tanpa nama atau data asli.

## 1. Kesimpulan singkat
1. Tidak ada fitur EMIS yang perlu ditiru penuh. EMIS mengurus sarpras, BOS, BAP, kurikulum, jadwal mengajar, SKBK, dan monitoring, semuanya di luar PRD TELAGA. Tidak disarankan masuk.
2. EMIS tidak punya impor Excel untuk murid. Penambahan murid baru hanya lewat pencarian NISN atau nama, tempat, dan tanggal lahir. Tujuan PRD nomor 4 (unduh Excel untuk membantu pengisian EMIS) tetap benar.
3. Selisih terbesar ada di pilihan isian (pekerjaan, pendidikan, penghasilan orang tua) dan kolom yang belum ada di `murid`. Keduanya menutup butir "dicocokkan dengan layar EMIS" untuk Task 5.4.
4. Data guru dan staf belum ada selain `nip`, `jabatan`, dan `no_hp` di `akun`. EMIS GTK dan banner sama-sama membutuhkannya.
5. Banner memuat dua tabel yang dapat dibuat otomatis oleh sistem: daftar pendidik dan rekap murid per tahun ajaran.

## 2. Pilihan isian murid: berbeda dari EMIS
Kode di `app/Enums/Kesiswaan/` sekarang:

| Isian | TELAGA | EMIS |
|---|---|---|
| Pekerjaan orang tua | 7 (PNS, karyawan swasta, wiraswasta, TNI, POLRI, guru, lainnya) | 18: Tidak Bekerja, Pensiunan, PNS, TNI/Polisi, Guru/Dosen, Pegawai Swasta, Wiraswasta, Pengacara/Jaksa/Hakim/Notaris, Seniman/Pelukis/Artis, Dokter/Bidan/Perawat, Pilot/Pramugara, Pedagang, Petani/Peternak, Nelayan, Buruh, Sopir/Masinis/Kondektur, Politikus, Lainnya |
| Pendidikan orang tua | 11 (tidak sekolah, SD, SMP, SLTA, D1–D4, S1–S3) | 11: SD, SMP, SMA, D1, D2, D3, D4/S1, S2, S3, Tidak Bersekolah, Lainnya. D4 dan S1 digabung, "Lainnya" ada |
| Penghasilan | 5 rentang (kurang 1 juta sampai lebih 8 juta) | 10 rentang: <800 rb, 0,8–1,2 jt, 1,2–1,8 jt, 1,8–2,5 jt, 2,5–3,5 jt, 3,5–4,8 jt, 4,8–6,5 jt, 6,5–10 jt, 10–20 jt, >20 jt |
| Agama | Kristen, Konghucu | Kristen Protestan, Kong hu cu (hanya nama tampilan) |
| Status orang tua | hidup, meninggal, tidak diketahui | sama |
| Yang membiayai sekolah | belum ada | Orang Tua, Wali/Orang Tua Asuh, Tanggungan Sendiri, Lainnya |

Usulan: samakan pilihan TELAGA dengan EMIS. Data belum dipakai di produksi, jadi mengganti kode aman. Rentang penghasilan EMIS lebih rinci dari formulir kertas, sehingga wali memilih dari daftar yang lebih panjang. Catatan: formulir kertas masih acuan utama, jadi daftar ini perlu disetujui pemilik projek.

## 3. Kolom murid yang belum ada
Dari 7 tab rincian siswa di EMIS dan ekspor `Daftar_Siswa`:

| Kelompok | Kolom EMIS | Saran |
|---|---|---|
| Wajib untuk ekspor | Nama wali (ekspor memuat `Nama Wali`), nomor KIP/PIP, nomor telepon siswa | **Tambah** `wali_nama`, `nomor_kip`; telepon sudah ada di orang tua |
| Data orang tua | Kewarganegaraan ayah dan ibu, "tidak punya HP" | Tambah kewarganegaraan; "tidak punya HP" cukup dengan membiarkan kosong |
| Data wali | Wali (sama dengan ayah, sama dengan ibu, lainnya) beserta NIK, lahir, pendidikan, pekerjaan | Tambah hanya jika ada murid yang diwalikan bukan orang tua. Perlu dikonfirmasi |
| Alamat siswa | Status tempat tinggal, jarak ke sekolah, transportasi, waktu tempuh, koordinat | Tambah `status_tempat_tinggal`, `jarak_ke_sekolah`, `transportasi`, `waktu_tempuh`. Koordinat tidak perlu |
| Pribadi | Cita-cita, hobi, imunisasi (6 jenis), pernah TK/RA atau PAUD | `riwayat_belajar` sudah menutup pra-sekolah. Cita-cita, hobi, imunisasi opsional |
| Bantuan | Nomor KKS, nomor PKH, penghasilan, status kepemilikan rumah | Opsional; hanya jika sekolah memang mengisinya di EMIS |
| Kartu keluarga | Nama kepala keluarga, unggah KK | Nama kepala keluarga ditambah; KK sudah ada sebagai dokumen PPDB |
| Tidak perlu | Kebutuhan khusus dan disabilitas (tidak tampil untuk RA di EMIS), Dukcapil, VervalPD, PKH, mutasi PDUM, prestasi, beasiswa, pendidikan lain | Tidak ditambahkan |

Usulan prioritas: `wali_nama`, `nomor_kip`, `status_tempat_tinggal`, `jarak_ke_sekolah`, `transportasi`, `waktu_tempuh`, `yang_membiayai`, `nama_kepala_keluarga`. Sisanya ditunda sampai Kepala RA memintanya.

## 4. Alasan pindah dan keluar
EMIS memakai 10 alasan mutasi keluar: Kendala Ekonomi, Kendala Akademik, Sakit, Menikah, Ikut Pindah Orang Tua, Pelanggaran Disiplin, Kurang Perhatian Orang Tua, Pengaruh Teman/Lingkungan, Hilang/Tidak Ada Kabar, Lainnya. Sekarang TELAGA memakai teks bebas di `keterangan_keluar`. Usulan: tambah kolom `alasan_keluar` berpilihan, teks bebas tetap sebagai keterangan tambahan. Alasan "Menikah" dan "Pelanggaran disiplin" tidak relevan untuk RA, jadi daftar boleh dipangkas.

## 5. Ekspor Excel murid (Task 5.4)
Kolom di `Daftar_Siswa` EMIS (satu sheet per rombel): No, Nama Lengkap, NISN, NIK, Tempat Lahir, Tanggal Lahir, Tingkat-Rombel, Umur, Status, Jenis Kelamin, Alamat, No Telepon, Kebutuhan Khusus, Disabilitas, Nomor KIP/PIP, Nama Ayah Kandung, Nama Ibu Kandung, Nama Wali. Ini hasil unduhan EMIS, bukan formulir isian. Karena operator mengisi EMIS lewat formulir 7 tab, ekspor TELAGA lebih berguna jika kolomnya mengikuti urutan layar tab Data Siswa, Data Orang Tua, lalu Data Alamat. Usulan: dua sheet, satu urutan formulir EMIS dan satu ringkas seperti ekspor EMIS.

## 6. Data guru dan staf
EMIS GTK menyimpan: NIK, NUPTK, NIP, jenis kelamin, tempat dan tanggal lahir, status kepegawaian, fungsi (guru atau tendik), tugas dan mata pelajaran, pendidikan (jenjang, jurusan, perguruan tinggi, tahun lulus), sertifikasi, TMT atau mulai mengajar, status perkawinan, nama ibu kandung, alamat, email, dan nomor HP. Banner sekolah memuat: nama beserta gelar, L/P, tempat dan tanggal lahir, jabatan, pendidikan terakhir beserta jurusan, status (GTY), mulai mengajar, dan keterangan.

Usulan tabel `profil_pegawai` (satu baris per akun pegawai, di luar `akun` agar akun wali tidak terbebani; sejak Task 11.12 bernama `pegawai` dan boleh tanpa akun):
`akun_id`, `gelar`, `nik`, `nuptk`, `jenis_kelamin`, `tempat_lahir`, `tanggal_lahir`, `pendidikan_terakhir`, `jurusan`, `status_kepegawaian` (GTY, GTT, PNS, PPPK), `mulai_mengajar` (tanggal), `sertifikasi_pendidik` (ya/tidak), `alamat`.

Kegunaan: ekspor `Daftar GTK` untuk membantu pengisian EMIS GTK, tabel data pendidik untuk banner, dan isian kop surat. `nip` dan `jabatan` dipindah dari `akun` ke tabel ini (keputusan 2026-12-06: `akun` dipakai semua pengguna termasuk wali, dan EMIS GTK, Odoo, serta Moodle juga memisahkan data kepegawaian dari akun login). Ini fitur baru di luar PRD, jadi perlu persetujuan pemilik projek lebih dulu.

## 7. Absensi pegawai
EMIS GTK dan EMIS meminta rekap absensi bulanan dengan kolom: No, Nama, Libur Daerah, Masuk, Izin, Cuti, Dinas Luar, Alfa. Operator mengunggah bukti rekap setiap bulan ke EMIS. Usulan: tambah ekspor Excel rekap bulanan pada modul absensi pegawai dengan kolom itu, sehingga hasil absensi TELAGA dapat langsung dipakai sebagai bukti. Perlu dicek apakah `jenis_ketidakhadiran` TELAGA memetakan ke Izin, Cuti, dan Dinas Luar (EMIS GTK memakai 12 jenis cuti, seperti Cuti Tahunan, Cuti Sakit, Dinas Luar). Perubahan kecil dan masih dalam lingkup fitur Absensi pegawai.

## 8. Banner data sekolah
Isi banner (foto 05/12/2026):
- Kepala: nama yayasan, nomor akta notaris, nama dan alamat RA, NSM, NPSN.
- Tabel A, data pendidik dan tenaga kependidikan: kolom di bagian 6.
- Tabel B, rekapitulasi murid per 5 tahun: Tahun Ajaran; Kelas A (L, P); Kelas B (L, P); Jumlah (L, P); Rombel A dan B; Keterangan (jumlah anak).
- Penutup: kota, bulan tahun, Kepala RA dan namanya.

Yang sudah ada: NSM, NPSN, nama sekolah, alamat, kota, dan penanda tangan di `pengaturan`. Kurang di `pengaturan`: `nama_yayasan`, `akta_notaris` (nomor dan tanggal). Dari EMIS, kandidat tambahan yang berguna untuk kop surat dan landing page: akreditasi (peringkat, nomor SK, berlaku sampai), nomor dan tanggal SK izin operasional, tahun berdiri.

Tabel B dapat dibuat otomatis dari `penempatan_kelas` dan `kelas` per tahun ajaran, sebagai laporan "Rekap murid per tahun ajaran" (cetak PDF). Tabel A dapat dibuat dari `profil_pegawai`. Masalahnya, tahun sebelum sistem dipakai (banner memuat 2021/2022 sampai 2025/2026) tidak ada di database. Pilihannya: (a) hanya tahun yang ada di sistem, atau (b) Operator mengetik hitungan tahun lampau di satu tabel kecil. Usulan (a) dulu, (b) jika Kepala RA ingin banner tetap lengkap.

## 9. Tidak ditambahkan, dan alasannya
| Fitur EMIS | Alasan |
|---|---|
| Sarana prasarana, perpustakaan, sanitasi | Di luar PRD, tidak ada tujuan PRD yang terbantu |
| BOS, BAP, bantuan, keuangan lembaga | Sekolah tidak menerima BOS; keuangan TELAGA terpisah |
| Kurikulum, jadwal mengajar, rombel per mapel, JTM, linearitas | Sekolah tidak memakai jadwal per mapel (RA); rapor TELAGA sudah punya aturan sendiri |
| SKBK, SKAKPT, tunjangan, sertifikasi, inpassing | Hanya diproses lewat akun guru di EMIS |
| Mutasi GTK, Non-Satminkal, persetujuan GTK baru | Alur birokrasi EMIS, bukan administrasi sekolah |
| Kenaikan kelas EMIS | TELAGA sudah punya alat kenaikan kelas (alur 4) |
| Sinkron VervalPD, PDUM, Dukcapil | Terhubung ke sistem pemerintah, tidak mungkin dari TELAGA |

## 10. Hal yang perlu diketahui dari penjelajahan
- Gemini menekan `Aksi → Registrasi` pada satu siswa di akun Operator karena tidak tampak seperti aksi ubah. Ternyata tombol itu langsung memanggil sinkronisasi registrasi ke SPL tanpa dialog konfirmasi. Status siswa sebelum dan sesudah sama (sudah teregistrasi), sehingga tidak ada data yang berubah, dan Gemini berhenti sendiri lalu melapor. Saran: tanyakan ke pemegang akun apakah kejadian itu perlu dicek di EMIS.
- EMIS sendiri sering galat (404 `Lihat Detail` siswa, 500 pada detail rombel Kepala Lembaga, 401 pada Tunjangan Non ASN). Bukan masalah TELAGA, tetapi menjelaskan keluhan staf soal EMIS.
- Pada EMIS GTK, Keaktifan Kolektif yang sudah terverifikasi mengunci hampir semua pengubahan. Jadi data guru di EMIS GTK sebaiknya benar sebelum diverifikasi, dan ekspor Daftar GTK dari TELAGA membantu pada saat itu.

## 11. Keputusan pemilik projek (06/12/2026)
Semua butir bagian 1–10 yang tidak disebut di bawah tetap berlaku sebagai usulan.

| No | Keputusan |
|---|---|
| 1 | Pilihan pekerjaan, pendidikan, penghasilan, dan agama disamakan dengan EMIS. Formulir kertas boleh mengikuti. |
| 2 | Kolom murid prioritas (bagian 3) ditambah. Wali mengisi data tambahan setelah anak diterima. |
| 3 | Kolom `kebutuhan_khusus` dan `disabilitas` (pilihan EMIS, bawaan "Tidak Ada") ada di **formulir PPDB pertama**, bukan di data tambahan. `riwayat_penyakit` (no. 10 formulir kertas, teks bebas untuk guru) tetap ada terpisah. |
| 4 | `alasan_keluar` berpilihan ditambah. |
| 5 | Ekspor rekap absensi pegawai format EMIS **dibatalkan**: sekolah tidak mengunggahnya ke EMIS. Rekap bulanan per pegawai di alur bagian 10 sudah cukup. |
| 6 | `profil_pegawai` ditambah, dengan ekspor Excel Daftar GTK untuk membantu EMIS GTK. |
| 7 | Laporan rekap murid per tahun ajaran dan data pendidik dibuat sebagai **satu berkas Excel** (dua tabel) untuk banner. Hanya tahun yang ada di sistem. Tahun lampau diketik langsung di Excel. |
| 8 | Pengaturan baru: nama yayasan, akta notaris, akreditasi, nomor SK izin operasional, tahun berdiri. |
| 9 | Panel monitoring kelengkapan data murid untuk Operator (hitungan terisi per kolom dan daftar murid yang kosong), bagian dari ekspor EMIS. |
| 10 | Cek NIK ganda dengan AJAX: di panel Operator boleh menampilkan nama anak yang bentrok. Di formulir wali hanya boleh menampilkan pesan jika NIK itu milik anak yang sudah tertaut ke akun wali itu sendiri. NIK ganda tetap hanya peringatan. Tidak ada pencarian NISN dulu. |
| 11 | Formulir PPDB wali tetap mengikuti `Formulir PPDB.pdf` (resmi 2027/2028), ditambah dua pilihan keputusan 3. Tanggal masuk dan tingkat kelas diisi Operator (sudah ada: `tanggal_aktif`, penempatan kelas). |
| 12 | Wali mengisi **data tambahan untuk EMIS** setelah status Diterima: yang membiayai sekolah, status tempat tinggal, transportasi, jarak, waktu tempuh, koordinat (tombol "Gunakan lokasi saya" dan pin peta OpenStreetMap), kewarganegaraan dan domisili orang tua. Wajib diisi: yang membiayai, status tempat tinggal, transportasi, jarak, waktu tempuh, koordinat. Opsional: KIP, KKS, PKH, cita-cita, hobi, imunisasi. Koordinat termasuk data sensitif: hanya terlihat staf berizin. |
| 13 | Penegakannya **pengingat saja**: banner di beranda wali sampai data tambahan lengkap. Bukan syarat Aktif dan tidak memblokir portal. |
| 14 | Bagian wali hanya muncul jika ayah dan ibu sama-sama berstatus meninggal atau tidak diketahui. Jika tidak, wali dianggap orang tua yang masih hidup dan ekspor EMIS mengisi Nama Wali dari orang tua itu. Kolom wali: nama, NIK, tempat dan tanggal lahir, pendidikan, pekerjaan, penghasilan, no. HP. |

## 12. Dampak ke dokumen dan usulan task
Sudah dimasukkan ke dokumen inti (2026-12-06): `docs/prd.md`, `docs/alur-dan-aturan.md` (bagian 4, 5, 10), `docs/database.md`, `docs/ui-ux.md`, `docs/arsitektur.md`, dan `docs/tasks.md` (Tahap 4A, Task 5.4–5.7). Pembagian task di bawah diganti nomor di `docs/tasks.md`: usulan 1–3 menjadi Task 4A.1–4A.3, usulan 5 menjadi 4A.4, usulan 4 menjadi 4A.5, usulan 6 menjadi 5.5, dan usulan 7 dipecah menjadi 5.4 dan 5.6.

| Dokumen | Perubahan |
|---|---|
| `docs/prd.md` | Fitur Kepegawaian ditambah data pegawai. Fitur Administrasi ditambah laporan Excel banner dan panel kelengkapan data murid. Fitur Kesiswaan ditambah data tambahan EMIS oleh wali. |
| `docs/alur-dan-aturan.md` | Bagian 5 (PPDB): langkah data tambahan setelah Diterima beserta pengingat. Bagian 4: aturan wali. Bagian 10: data pegawai. |
| `docs/database.md` | `murid` (kolom bagian 3, `kebutuhan_khusus`, `disabilitas`, `alasan_keluar`, kolom wali); tabel `profil_pegawai`; kunci `pengaturan` baru; pilihan isian disamakan dengan EMIS. |
| `docs/tasks.md` | Task baru di bawah ini. |

Usulan task, urutan menurut ketergantungan:
1. **Samakan pilihan isian dengan EMIS** `[Sedang]`: enum pekerjaan, pendidikan, penghasilan, agama, ditambah yang membiayai, status tempat tinggal, transportasi, jarak, waktu tempuh, kebutuhan khusus, disabilitas, alasan keluar. Mengubah formulir PPDB, formulir murid, tes, dan data contoh.
2. **Kolom murid dan data wali** `[Sulit]`: migrasi, `AturanIsianMurid`, formulir murid, bagian wali bersyarat.
3. **Data tambahan EMIS oleh wali** `[Sulit]`: halaman portal, peta, banner pengingat, notifikasi saat status Diterima.
4. **Profil pegawai** `[Sedang]`: tabel, halaman Operator, data akun pegawai.
5. **Pengaturan sekolah baru** `[Mudah]`.
6. **Panel kelengkapan data murid** `[Sedang]`.
7. **Ekspor EMIS murid, ekspor Daftar GTK, dan Excel banner** `[Sedang]`: melanjutkan Task 5.4.

Task 1 sampai 3 sebaiknya dikerjakan sebelum Task 5.1, karena mengubah pilihan isian yang sudah dipakai formulir PPDB.
