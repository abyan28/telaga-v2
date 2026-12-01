# Aturan Diskusi Perancangan TELAGA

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
| `docs/prd.md` | Tujuan, peran pengguna, fitur, batasan ruang lingkup |
| `docs/alur-dan-aturan.md` | Alur kerja, status, aturan bisnis, hak akses |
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

## Bahan Diskusi Tahap 2
Dari diskusi Tahap 1. Pemilik projek menilai semua pekerjaan berikut berat dan ingin semuanya ditangani sistem. Tahap 2 menentukan urutannya: mana yang masuk versi pertama, mana yang menyusul.

- Mencatat pembayaran SPP dan biaya lain, lalu mencocokkannya dengan transfer
- Rekap tunggakan dan laporan keuangan
- Kas sekolah (uang masuk/keluar di luar SPP)
- Tabungan siswa
- Pendaftaran murid baru (PPDB)
- Data murid dan wali (biodata, pindah kelas)
- Absensi murid
- Absensi pegawai
- Rapor
- Surat-menyurat
- Pengumuman ke wali (sekarang lewat WhatsApp)
- Ekspor data murid ke Excel untuk EMIS

Pembanding: `referensi/dokumen-lama/agents/docs/00-fondasi/feature-catalog.md`.

## Bahan Diskusi Tahap 3
- Pemilik projek bertanya apakah RBAC bisa meniru `D:\TEP\sim transmigrasi`: peran dibuat dan diatur dari dalam sistem. Opus membaca implementasinya, membandingkan, dan memberi rekomendasi.

## Bahan Diskusi Tahap 4
- Field formulir PPDB mengikuti formulir RA yang sudah dibuat di `D:\Laravel\Al Kautsar` (lihat titik awal di atas). EMIS tidak punya template impor.
- Jika logika formulir lama kurang tepat, Opus mengusulkan perbaikan dan mendiskusikannya dengan pemilik projek.
- Pemilik projek akan menaruh foto formulir asli RA di `referensi/`. Foto itu menjadi acuan utama, sistem lama hanya pembanding.

## Bahan Diskusi Tahap 5
Belum diputuskan, dibahas bersama Opus high.

- Apakah kode TELAGA dibuat per modul (folder `Modules/`, paket `nwidart/laravel-modules`, seperti di `D:\TEP\sim transmigrasi`) atau memakai struktur bawaan Laravel (`app/`)?
- Opus membandingkan kelebihan dan kekurangannya untuk skala TELAGA, memberi rekomendasi, dan mengecek kecocokan paket dengan versi Laravel yang dipilih.

## Bahan Diskusi Tahap 6
Belum diputuskan, dibahas bersama Opus high. Ide diambil dari projek `D:\TEP\sim transmigrasi`.

- Saat coding, satu file ringkas per fitur, misalnya `docs/spec/<fitur>.md`.
- Tiga file terpisah (kebutuhan, rancangan, tugas) hanya untuk fitur rumit.
- Memakai tabel keputusan (pertanyaan, jawaban, tanggal konfirmasi) dan bagian *Outcome* (hasil, hasil tes, yang belum dicek).
