# Aturan Diskusi Perancangan TELAGA

> **Catatan.** Perancangan selesai pada 2 Desember 2026. File ini disimpan sebagai catatan jalannya diskusi dan bukan acuan kerja. Acuan kerja sekarang `CLAUDE.md` dan `docs/tasks.md`. Dokumen lama di `referensi/dokumen-lama/` sudah dihapus.

## Model AI
- Opus high: diskusi perancangan, terutama aturan bisnis, database, dan hak akses.
- Sonnet medium: tanya-jawab ringan, agar kuota tidak cepat habis.

## Cara Diskusi
Bertahap. Satu topik dibahas sampai sepakat, baru ditulis ke file.

1. Masalah, tujuan, dan pengguna
2. Fitur: masuk versi pertama atau ditunda
3. Alur kerja, aturan bisnis, dan hak akses
4. Struktur data
5. Teknologi, keamanan, dan tampilan
6. Urutan pengerjaan

## Aturan
- Kebutuhan nyata dari pemilik projek adalah acuan utama.
- Dokumen di `referensi/dokumen-lama/` hanya pembanding, belum terverifikasi. Baca per topik, jangan sekaligus.
- Aturan bisnis dikonfirmasi ke pemilik projek, tidak diasumsikan.
- Satu fakta hanya ditulis di satu file.
- File baru dibuat hanya saat benar-benar dibutuhkan.
- Tidak ada coding sebelum rancangan disepakati.
- Dokumen lama baru dihapus setelah dokumen baru selesai.
- Setelah satu topik selesai ditulis, jalankan `/clear`.

## Dokumen Output

| File | Isi |
|---|---|
| `CLAUDE.md` | Instruksi singkat untuk AI: stack, perintah, konvensi, larangan, penunjuk ke dokumen lain |
| `docs/spec/` | Satu spec per task saat coding (lihat `docs/tasks.md`) |
| `docs/prd.md` | Tujuan, peran pengguna, fitur, batasan ruang lingkup |
| `docs/alur-dan-aturan.md` | Alur kerja, status, aturan bisnis, hak akses |
| `docs/pertanyaan-kepala-ra.md` | Pertanyaan yang menunggu jawaban Kepala RA. Dihapus per pertanyaan setelah jawabannya menjadi aturan. |
| `docs/database.md` | ERD, tabel, relasi |
| `docs/arsitektur.md` | Struktur kode, keamanan, penyimpanan file, deployment |
| `docs/ui-ux.md` | Daftar halaman, gaya visual, komponen |
| `docs/tasks.md` | Tahapan, daftar tugas, kriteria selesai |

**Catatan:** daftar ini titik awal, bukan keputusan final. Dokumen boleh diubah, digabung, dipecah, atau ditambah jika menurut Opus high perlu (misalnya spesifikasi template rapor). Opus menjelaskan alasannya dan meminta persetujuan pemilik projek lebih dulu, lalu tabel ini diperbarui.

## Projek Referensi
Hanya bahan pembanding. Tidak ada yang disalin sebagai keputusan sebelum didiskusikan ulang.

- Cukup dibaca, jangan diubah.
- Baca hanya bagian yang sedang dibahas.
- Jangan membuka atau menyalin `.env`, `password.md`, kredensial, atau data pribadi dari projek referensi.

| Folder | Keterangan | Yang bisa dilihat | Tahap |
|---|---|---|---|
| `D:\Laravel\Al Kautsar` | Sistem sekolah lama (Laravel 13) | Field formulir pendaftaran, mekanisme PPDB, pembuatan NIS, pembayaran sekolah | 2, 3, 4 |
| `D:\TEP\sim transmigrasi` | Projek yang dibuat untuk orang lain | RBAC fleksibel, struktur per modul, sistem dokumen `.md` | 3, 5, 6 |

Titik awal di `Al Kautsar`:
- Formulir pendaftaran: `app/Http/Requests/StoreRegistrationRequest.php`, `app/Models/RegistrationForm.php`, migration `create_registration_forms_table`
- PPDB dan NIS: `app/Http/Controllers/Admin/RegistrationController.php` (method `generateNis`), `app/Http/Controllers/Wali/RegistrationController.php`
- Pembayaran: `app/Services/PaymentVerificationService.php`, `app/Console/Commands/GenerateSppBills.php`, model `PaymentTransaction`, `MonthlySppBill`, `ReRegistrationPayment`

## Bahan Diskusi Tahap 3
Dipecah menjadi subtopik. Hasilnya ditulis ke `docs/alur-dan-aturan.md`.

1. [x] Model hak akses (RBAC) dan log aktivitas. RBAC meniru `D:\TEP\sim transmigrasi` dengan tambahan batas data dan peran yang dikunci.
2. [x] Akun dan login. Semua akun berbasis email: aktivasi dan lupa kata sandi lewat tautan email, login dengan email atau username.
3. [x] Tahun ajaran, kelas, dan perpindahan murid (naik kelas, pindah, lulus, keluar), termasuk penugasan guru ke kelas. Tiga hal menunggu konfirmasi Kepala RA.
4. [x] PPDB. Tanpa seleksi: berkas terverifikasi berarti diterima, kecuali kuota penuh (masuk daftar tunggu). Tiga hal menunggu konfirmasi Kepala RA.
5. [x] Tagihan dan pembayaran. Hanya uang pangkal yang boleh dicicil, dan semua pembayaran transfer diverifikasi manual. Tunggakan lama diimpor sebagai saldo awal. Lima hal menunggu konfirmasi Kepala RA.
6. [x] Kas sekolah dan tabungan. Kas dicatat per akun dengan tutup buku bulanan. Tabungan tersimpan di akun kas sebagai titipan, bukan pemasukan. Setorannya dicatat wali kelas lalu diposting Bendahara, tagihan boleh dibayar dari tabungan, dan sisa saldo dibagikan setiap Mei. Lima hal menunggu konfirmasi Kepala RA.
7. [x] Absensi murid dan pengumuman. Absensi harian Senin–Jumat dengan daftar hari libur, dan hari yang belum diisi tidak dianggap hadir. Pengumuman satu arah tanpa persetujuan, dan wali kelas boleh mengirim ke kelasnya. Wali boleh mengajukan izin dan sakit lewat aplikasi, lalu wali kelas memprosesnya. Satu hal menunggu konfirmasi Kepala RA.
8. [x] Rapor. Mengikuti rapor 2026/2027 beserta lampiran 8 Dimensi Profil Lulusan. Disusun wali kelas dan guru pendamping, diajukan wali kelas, disetujui Kepala RA per kelas, lalu terbit sebagai salinan tetap. Revisi menjadi versi baru, dan wali melihat rapor mulai tanggal pembagian. Pengukuran tumbuh kembang dicatat setiap bulan, dan keterangannya dihitung dari standar antropometri. Tujuh hal menunggu konfirmasi Kepala RA.
9. [x] Absensi pegawai dan surat. Pegawai absen dari ponsel dengan cek lokasi di beberapa titik, dan rekapnya untuk memantau kehadiran, tidak memengaruhi honor. Izin, sakit, dan cuti diajukan pegawai lewat aplikasi lalu diproses Kepala RA. Surat keluar dibuat dari template dengan nomor otomatis, lalu diunduh sebagai PDF dan Word. Surat masuk tidak dicatat. Delapan hal menunggu konfirmasi Kepala RA, termasuk pengajuan izin pegawai dan murid lewat aplikasi.
10. [x] Tabel izin per peran. Izin murid dibagi menjadi lingkup kelas dan semua kelas, dan beberapa izin lingkup kelas khusus wali kelas. Keringanan dicatat Bendahara, wali kelas melihat saldo tabungan kelasnya, Operator melihat rapor semua kelas, dan Kepala RA melihat hampir semua modul.

Hal yang perlu disetujui Kepala RA ditanyakan di subtopik masing-masing, tidak ditebak di depan. Pertanyaannya ditulis di `docs/pertanyaan-kepala-ra.md` dengan nomor lanjutan. Di `docs/alur-dan-aturan.md` cukup ditulis rujukan ke nomor pertanyaan tersebut.

## Bahan Diskusi Tahap 4
Dipecah menjadi subtopik. Hasilnya ditulis ke `docs/database.md`.

1. [x] Konvensi umum. Nama tabel dan kolom berbahasa Indonesia dalam bentuk tunggal, tabel bawaan Laravel tetap kecuali `users` menjadi `akun`, ID berupa angka berurutan, uang berupa bilangan bulat rupiah, dan tanpa soft delete. Database MySQL atau MariaDB.
2. [x] Akun, peran, izin, log aktivitas, dan pengaturan (bagian 1–3). Peran, izin, dan log dibuat sendiri tanpa paket Spatie. Izin per peran disimpan sebagai kode izin tanpa tabel izin. Pengaturan disimpan sebagai kunci dan nilai.
3. [x] Tahun ajaran, kelas, penugasan guru, murid, dan wali (bagian 4). Biodata orang tua disimpan per murid. Alamat memakai pilihan wilayah resmi. Kolom EMIS (NIK anak, NISN, Nomor KK, NIK orang tua) ditambahkan, tetapi daftar kolom dan pilihannya masih harus dicocokkan dengan layar isian siswa di EMIS.
4. [x] PPDB (bagian 5). Isi formulir disimpan sebagai kolom inti ditambah JSON. Setiap pendaftaran mendapat nomor, dan wali dikirimi email untuk setiap pembatalan.
5. [x] Tagihan dan pembayaran (bagian 6). Tagihan massal dikelompokkan sebagai penagihan. Total terbayar dan status tagihan disimpan dan dihitung ulang setiap ada transaksi. Potongan pengunduran diri mengubah nominal uang pangkal. Nomor kuitansi `KW-2027-00001`. Selisih nominal biaya dengan formulir PPDB menjadi pertanyaan 33 untuk Kepala RA.
6. [x] Kas dan tabungan (bagian 7). Kas dan tabungan masing-masing punya satu buku besar yang hanya ditambah. Pembatalan memakai baris pembalik. Saldo tabungan disimpan per murid dan dijaga tidak kurang dari nol.
7. [x] Absensi murid, pengajuan izin, dan pengumuman (bagian 8). Absensi kelas yang sudah disimpan ditandai per kelas per tanggal, sehingga hari tanpa tanda itu berstatus Belum diisi. Penerima pengumuman disimpan per akun wali beserta waktu dibaca.
8. [x] Rapor dan pengukuran tumbuh kembang (bagian 9). Setiap versi rapor menjadi satu baris, dan isi rapor yang terbit disalin ke JSON. Wali dikirimi email pada tanggal pembagian rapor. Standar antropometri memakai Permenkes 2/2020 sampai 60 bulan dan WHO 2007 di atasnya.
9. [x] Absensi pegawai dan surat (bagian 10–11). Absensi pegawai satu baris per pegawai per tanggal, dengan jam resmi ikut disimpan. Surat menyimpan salinan isi saat terbit, dan nomornya memakai penghitung per tahun ajaran.
10. [x] Pemeriksaan silang: ERD utuh, indeks, serta pembagian aturan yang dijaga database dan yang dijaga aplikasi. Hasilnya berupa Peta antarmodul, aturan penjagaan dan indeks di Konvensi, serta perbaikan nama dan kunci yang tidak konsisten.

Catatan untuk subtopik di atas:
- Field formulir PPDB mengikuti formulir RA yang sudah dibuat di `D:\Laravel\Al Kautsar` (lihat titik awal di atas). EMIS tidak punya template impor.
- Jika logika formulir lama kurang tepat, Opus mengusulkan perbaikan dan mendiskusikannya dengan pemilik projek.
- Formulir asli RA ada di `referensi/Formulir PPDB.pdf` dan menjadi acuan utama. Sistem lama hanya pembanding.

## Bahan Diskusi Tahap 5
Dipecah menjadi subtopik. Subtopik 9 ditulis ke `docs/ui-ux.md`, sisanya ke `docs/arsitektur.md`.

1. [x] Hosting dan stack dasar (bagian 1). Laravel 13, PHP 8.4 (minimal rilis 8.4.28, karena celah keamanan kritis 2026), Livewire 4, dan Tailwind CSS 4, di shared hosting yang dibayar sekolah. Paket hosting belum dipilih, dan syarat minimumnya sudah ditulis.
2. [x] Struktur kode (bagian 2). Struktur bawaan Laravel yang dikelompokkan ke 9 modul, tanpa `nwidart/laravel-modules` karena tidak cocok dengan Livewire 4 dan modul TELAGA saling terkait erat. Aturan bisnis ditulis di `app/Actions/`. Tes memakai PHPUnit dengan database MariaDB.
3. [x] Email, notifikasi, antrean, dan tugas terjadwal (bagian 3). Mailjet gratis (200/hari) dengan email hosting sebagai cadangan. Antrean dijalankan cron setiap menit, dibagi antrean penting dan massal. Admin melihat dan mengirim ulang email yang gagal. Fitur baru: notifikasi di sistem untuk wali, pegawai, dan staf, ditulis di bagian 12 `docs/alur-dan-aturan.md`.
4. [x] Keamanan akun dan data (bagian 4). Tautan aktivasi 7 hari dan atur ulang kata sandi 60 menit. Kata sandi minimal 8 karakter dan kata sandi yang pernah bocor ditolak. Batas login dinaikkan atas permintaan pemilik projek. Cloudflare Turnstile di formulir publik. "Ingat saya" 90 hari untuk wali dan 14 hari untuk staf. Verifikasi dua langkah ditunda. Hak database pada tabel log tidak dicabut karena tidak didukung shared hosting.
5. [x] Penyimpanan berkas (bagian 5). Berkas disimpan di disk hosting dalam folder privat dan dibuka lewat aplikasi, kecuali logo. Batas unggah 5 MB, dan 10 MB untuk foto kegiatan. Gambar dikecilkan, data GPS dihapus, dan berkas asli tidak disimpan. Perkiraan disk sekitar 1 GB per tahun, sehingga hosting 10 GB cukup.
6. [x] PDF, Word, dan Excel (bagian 6). dompdf, PhpWord, dan PhpSpreadsheet. Template surat diketik di editor di sistem, dengan kertas A4 atau F4 yang dipilih Operator per surat. PDF rapor A4 dengan huruf pengganti Arial, dan PDF satu kelas dibuat di antrean. Kuitansi A5 mendatar. Impor Excel memakai template, pratinjau kesalahan per baris, lalu disimpan semua atau tidak sama sekali.
7. [x] Metode absensi pegawai (bagian 7). Tetap cek lokasi GPS, karena rekap tidak memengaruhi honor. Lokasi harus segar dengan akurasi paling buruk 50 meter. Radius bawaan diubah menjadi 20 meter atas permintaan pemilik projek. Foto selfie dapat ditambahkan nanti jika perlu.
8. [x] Data wilayah (bagian 8). Kepmendagri 300.2.2-2430 Tahun 2025 dari repositori `cahyadsn/wilayah`. Kode yang hilang di versi baru ditandai tidak aktif, bukan dihapus. Formulir punya kotak cari desa, kabupaten/kota sekolah terpilih otomatis, dan kode pos terisi otomatis tetapi dapat diubah.
9. [x] Tampilan dashboard dan landing page (`docs/ui-ux.md`). Panel staf memakai Filament 5. Portal wali dan landing page dibuat sendiri dengan Blade dan Livewire, dan dipindah ke Filament jika hasilnya kurang bagus. Warna TELAGA hijau telaga di atas latar kertas hangat, landing page memakai warna logo baru, huruf Plus Jakarta Sans, mode gelap di semua bagian. Landing page punya delapan momen khas, termasuk pintu lengkung, karya anak, dan galeri polaroid yang bergeser terus. Fitur baru: Situs web (isi landing page, berita, galeri) yang diatur Operator, ditulis di bagian 13 `docs/alur-dan-aturan.md`. Izin wali untuk foto anak menjadi pertanyaan 34.
10. [x] Pemasangan dan cadangan (bagian 9). Deploy dari GitHub Actions lewat SSH dengan folder rilis dan tautan `current`: otomatis ke situs uji `uji.<domain>` setiap push, manual ke produksi. Cadangan database harian dan berkas bertahap, dienkripsi rclone ke Google Drive sekolah, dipantau, dan diuji pemulihannya setiap 6 bulan. Perkiraan biaya Rp0,5–1,1 juta per tahun. Sekolah belum punya domain, diusulkan `.sch.id`. Biaya, nama domain, dan penyimpan kata sandi menjadi pertanyaan 35. Versi PHP lengkap dan syarat lain dicek lewat daftar pertanyaan untuk penyedia hosting.

## Bahan Diskusi Tahap 6
Urutan pengerjaan diserahkan ke Opus (keputusan pemilik projek, 1 Desember 2026). Dipecah menjadi subtopik. Hasilnya ditulis ke `docs/tasks.md`, kecuali subtopik 4.

1. [x] Tanggal mulai dan urutan tahap (bagian 1). Semua modul siap Januari 2027, dengan keuangan mulai 1 Januari 2027. Sepuluh tahap: persiapan, dasar sistem, data murid, keuangan, PPDB, laporan, absensi murid dan pengumuman, rapor, absensi pegawai dan surat, lalu situs web. Urutan tahap sekaligus urutan prioritas jika waktu tidak cukup. Kas dan tabungan digabung ke tahap keuangan karena saldo awalnya per tanggal yang sama. PPDB naik ke tahap 4, karena pendaftar PPDB 2027/2028 yang memakai formulir kertas mengisi data ke sistem lewat pendaftaran peralihan. Aturan baru ini ditulis di bagian 5 dan 6 `docs/alur-dan-aturan.md`.
2. [x] Isi dan kriteria selesai setiap tahap. `docs/tasks.md` memakai format progres seperti `tasklist.md` lama: 11 tahap, 82 task, 163 poin, Titik lanjut, dan gerbang di akhir setiap tahap. Hosting baru dibeli setelah tahap 0–9 siap di komputer pengembang, sehingga ada tahap 10 untuk pemasangan. Tanggal mulai tetap 1 Januari 2027, dan transaksi sampai sistem dipakai diketik susulan (bagian 7 `docs/alur-dan-aturan.md`). Setiap fungsi di kode diberi penjelasan (bagian 2 `docs/arsitektur.md`).
3. [x] Cara kerja saat coding (bagian Cara kerja per task di `docs/tasks.md`). Satu spec per task di `docs/spec/`, yang merujuk dokumen tanpa menyalinnya, sehingga model tiga file dari sim transmigrasi tidak dipakai. Spec task Sulit atau yang punya pertanyaan disetujui pemilik projek sebelum coding. Bekerja langsung di `main`, satu commit per task, dan Claude boleh commit serta push tanpa bertanya. Satu sesi Claude Code per task. Sonnet menjadi model utama karena paket Claude Pro, dan Opus dipakai untuk spec task Sulit. Laravel Boost dipasang.
4. [x] Penutup perancangan. `CLAUDE.md` dibuat, berisi langkah awal sesi, peta dokumen, aturan kerja, konvensi, larangan, dan referensi lokal. Pemeriksaan silang menemukan rujukan EMIS ke file ini yang dipindah ke `docs/tasks.md`, dan tenggat pencocokan kolom EMIS yang dimajukan ke sebelum tahap 2. `README.md` diperbarui. `referensi/dokumen-lama/` dihapus permanen, dan file ini dipertahankan sebagai catatan.

Bahan subtopik 3 yang sudah dibahas, ide dari projek `D:\TEP\sim transmigrasi`:

- Saat coding, satu file ringkas per fitur, misalnya `docs/spec/<fitur>.md`.
- Tiga file terpisah (kebutuhan, rancangan, tugas) hanya untuk fitur rumit.
- Memakai tabel keputusan (pertanyaan, jawaban, tanggal konfirmasi) dan bagian *Outcome* (hasil, hasil tes, yang belum dicek).
