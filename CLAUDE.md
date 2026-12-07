# TELAGA

Sistem administrasi sekolah berbasis web untuk RA Al Kautsar. Pemilik projek menulis dalam bahasa Indonesia, jadi jawaban dan dokumen juga berbahasa Indonesia.

## Awal setiap sesi
1. Baca Titik lanjut di `docs/tasks.md`.
2. Cocokkan model dan effort yang sedang dipakai dengan label task (`Model: ...`). Jika modelnya tidak sesuai, berhenti tanpa mengubah apa pun, lalu minta pemilik projek mengganti model dan effort lewat `/model`. Jika model sesuai, sebutkan effort yang dibutuhkan agar pemilik projek dapat memastikannya.
3. Ikuti Cara kerja per task di `docs/tasks.md`.

## Dokumen

| File | Isi |
|---|---|
| `docs/prd.md` | Tujuan, peran pengguna, fitur, batasan |
| `docs/alur-dan-aturan.md` | Alur kerja, status, aturan bisnis, hak akses |
| `docs/database.md` | Konvensi, tabel, relasi, Peta antarmodul |
| `docs/arsitektur.md` | Stack, struktur kode, email, keamanan, berkas, PDF dan Excel, pemasangan, cadangan |
| `docs/ui-ux.md` | Pembagian tampilan, gaya visual, menu, daftar halaman, landing page |
| `docs/tasks.md` | Tahap, task, progres, cara kerja per task |
| `docs/spec/` | Satu spec per task |
| `docs/prompt/` | Prompt pemeriksaan browser untuk Gemini dan laporannya (lihat `docs/tasks.md`) |
| `docs/pertanyaan-kepala-ra.md` | Pertanyaan yang menunggu jawaban Kepala RA |
| `docs/aturan-diskusi.md` | Catatan diskusi perancangan, bukan acuan kerja |

## Aturan kerja
- Satu fakta hanya ditulis di satu file. Dokumen lain cukup merujuknya.
- Aturan bisnis tidak ditebak. Jika dokumen kurang jelas atau bertentangan, tanyakan ke pemilik projek, lalu catat jawabannya (lihat `docs/tasks.md`).
- File baru dibuat hanya saat benar-benar dibutuhkan.
- Commit dan push dilakukan setelah tes lulus, tanpa bertanya lebih dulu. Formatnya ada di `docs/tasks.md`.

## Stack dan perintah
- Laravel 13, PHP 8.4, Livewire 4, Filament 5, Tailwind CSS 4, MariaDB. Rinciannya ada di bagian 1 `docs/arsitektur.md`.
- Perintah tes, format, analisis statis, dan build dilengkapi di sini pada Task 0.6.

## Konvensi kode
Rinciannya ada di bagian 2 `docs/arsitektur.md` dan bagian Konvensi `docs/database.md`.
- Nama domain berbahasa Indonesia, mengikuti nama tabel. Istilah teknis Laravel tetap berbahasa Inggris.
- Aturan bisnis ditulis di `app/Actions/<Modul>/`, tidak di komponen Livewire atau halaman Filament.
- Panel staf meniru dashboard shadcn (`https://demos.shadcndashboard.dev/`): setiap tombol atau aksi baru yang mungkin dianimasikan wajib dianimasikan, ikonnya Lucide, dan aksi baris tabel dipasang lewat `App\Filament\Support\AksiBaris::pada()`, dan bilah alat kartu tabel dipasang lewat `App\Filament\Support\Datatable::pada()` dengan mode sesuai kebutuhan tabel. Rinciannya di bagian 2 dan 5 `docs/ui-ux.md`.
- Setiap fungsi dan method yang ditulis sendiri diberi penjelasan singkat berbahasa Indonesia di atasnya.
- Tes memakai PHPUnit dengan database MariaDB. Setiap aturan bisnis, izin, dan batas data dites.

## Larangan
- Menyimpan secret, kata sandi, atau data anak asli di repository. Data asli juga tidak dimasukkan ke komputer pengembang.
- Mengubah atau menghapus transaksi keuangan yang sudah Sah. Koreksi memakai pembatalan dan baris pembalik.
- Menganggap menu yang disembunyikan sebagai pemeriksaan izin. Izin dan batas data selalu diperiksa di server.
- Membuka berkas privat lewat URL publik.
- Menambah fitur di luar `docs/prd.md` tanpa dibahas dulu dengan pemilik projek.
- Memakai soft delete, paket Spatie Permission, atau `nwidart/laravel-modules`.
- Menjalankan `migrate:rollback` di produksi.

## Referensi lokal
Folder `referensi/` hanya ada di komputer pengembang dan tidak masuk git.
- `referensi/Formulir PPDB.pdf` adalah acuan utama isian formulir PPDB dan biodata murid.
- Template rapor, lampiran 8 Dimensi, ATP, serta visi dan misi sekolah juga ada di `referensi/`.
- Pengecualian larangan data asli: `referensi/emis/` dan `referensi/emis-gtk/` boleh berisi tangkapan layar dan ekspor EMIS tanpa disamarkan (keputusan pemilik projek, 2026-12-06). Isinya hanya dibaca untuk mencocokkan struktur, tidak disalin ke kode, tes, seeder, atau dokumen di git.
- Pengecualian yang sama, dengan syarat yang sama, berlaku hanya untuk foto contoh `referensi/rapor/rapor hafalan 1.jpeg` sampai `3.jpeg` serta `referensi/ppdb/profil buku induk 1.jpeg` dan `2.jpeg`, bukan file lain di kedua folder itu (keputusan pemilik projek, 2026-12-08).

Projek lain di bawah ini hanya pembanding, bukan acuan keputusan. Cukup dibaca, jangan diubah, dan jangan membuka `.env`, `password.md`, kredensial, atau data pribadi di dalamnya.

| Folder | Yang dapat dilihat |
|---|---|
| `D:\Laravel\Al Kautsar` | Sistem sekolah lama. Formulir pendaftaran: `app/Http/Requests/StoreRegistrationRequest.php`, `app/Models/RegistrationForm.php`. PPDB dan NIS: `app/Http/Controllers/Admin/RegistrationController.php`. Pembayaran: `app/Services/PaymentVerificationService.php`, `app/Console/Commands/GenerateSppBills.php`. |
| `D:\TEP\sim transmigrasi` | RBAC fleksibel dan struktur per modul |

Kode TELAGA versi sebelumnya ada di branch `arsip/v2-awal`, juga hanya sebagai pembanding.
