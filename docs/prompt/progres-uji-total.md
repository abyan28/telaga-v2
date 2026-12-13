# Progres Uji Total

Terakhir diperbarui: 2026-12-13 09:49 · Sesi ke-1

## Titik berhenti
**SELURUH UJI TOTAL SELESAI (A1–P2).** Pekerja antrean sudah dihentikan, Hari Sekolah sudah dikembalikan ke Senin–Jumat, dan `git status` bersih (hanya menambah `docs/prompt/laporan-uji-total.md` dan `docs/prompt/progres-uji-total.md`).

## Persiapan yang sudah dikerjakan
- [x] Membaca acuan kebenaran (`docs/alur-dan-aturan.md`, `docs/ui-ux.md`, `docs/prd.md`, `docs/diskusi-temuan.md`)
- [x] Membuat folder `pengujian/uji-total/alat`, `layar`, `unduhan/tampil`
- [x] Membuat berkas uji (`foto.jpg`, `besar.jpg`, `dokumen.pdf`, `palsu.jpg`, `ttd.png`, `stempel.png`)
- [x] Menjalankan cadangan, `migrate:fresh --seed`, muat wilayah, seeder uji, `storage:link`, `cache:clear`, `npm run build`
- [x] Menjalankan pekerja antrean (`$env:MAIL_MAILER='log'; php artisan queue:listen ...`) selama pengujian dan menghentikannya setelah selesai
- [x] Memasang Playwright, `@axe-core/playwright`, Lighthouse, serta peramban Chromium, Firefox, dan WebKit

## Status per butir

| Kode | Status | Hasil | Catatan |
|---|---|---|---|
| A1 | Selesai | Lulus | Masuk username & email semua peran, throttle gagal masuk (#11), Belum aktif & Nonaktif manual ditolak, Lupa Kata Sandi (terdaftar, tidak terdaftar, batas 5x/email), aktivasi `wali.ibu` & reset `wali01` via log, tautan ganda ditolak, keluar staf & portal. Temuan: T1, T2. |
| A2 | Selesai | Lulus | Ganti kata sandi, ganti email (konfirmasi log + tolak pakai ulang), foto pegawai (`foto.jpg`), profil pegawai tanpa NIK/NUPTK, Keluar dari Semua Perangkat (2 jendela staf & portal), mobile 390 px (`Kelola Akun`), portal Akun. Temuan: T3. |
| A3 | Selesai | Lulus | Tambah & ubah akun staf (HP wajib, auto-kapital, username terkunci), nonaktifkan akun aktif langsung keluar, peran baru `Pengamat Murid` (200/403), cabut izin saat dipakai langsung 403, Log Aktivitas & Email Gagal bersih. |
| B1 | Selesai | Lulus | 7 tab Pengaturan (K1.15 & K1.16 cocok), pengaruh Nama Sekolah di judul/sidebar/landing, Penanda Tangan Kepala RA diset, unggah `ttd.png` & `stempel.png` berhasil. Temuan: T4, T5. |
| B2 | Selesai | Lulus | Isi Halaman 10 tab + Pratinjau live tanpa simpan (K1.17), Berita + Pratinjau live, Galeri, landing 1366/390 px, `/berita`, detail berita, halaman 404 bahasa Indonesia. |
| C1 | Selesai | Lulus | Daftar akun PPDB (email baru & Aktif), aktivasi + auto-kapital, batas tanggal lahir tepat di tepi (31/05/2021 tolak, 01/06/2021 terima, 30/06/2023 terima, 01/07/2023 tolak), NIK ganda tanpa bocor nama, simpan draf & lanjutkan, tolak `palsu.jpg` & `besar.jpg`, kirim lengkap (`2027-0036`). Temuan: T6. |
| C2 | Selesai | Lulus | Wali menunggak diblokir tanpa nama anak, Bendahara dapat Izinkan Wali Menunggak, Terima/Tolak per dokumen, Minta Perbaikan (centang dokumen), Betulkan Isian (K1.3), Terima Pendaftaran (K2), Tolak (K1.1/K4), Batalkan (K1.2/K4), Ubah Keputusan (K2 + email). |
| C3 | Selesai | Lulus | Periode (K1.4), Jenis Dokumen, Buat Pendaftaran memakai "Formulir Kertas" (bukan "Peralihan"), Calon Murid memakai "dispensasi" (bukan "pengecualian"), dialog Buat NIS. |
| D1 | Selesai | Lulus | Jenis Tagihan lengkap, `telaga:buat-spp` 2x idempoten, Tagihan Massal + Daftar Ulang (K1.8), tab Tunggakan ("lewat 135 hari"). |
| D2 | Selesai | Lulus | Daftar Keringanan, Ringankan Tunggakan (K1.5 & K4 4 poin), Rekap Keringanan. |
| D3 | Selesai | Lulus | Daftar Pembayaran (tanpa "Sebelum Tanggal Mulai"), Verifikasi transfer -> Sahkan, Pengembalian (K1.6), Kuitansi PDF (`N5-kuitansi-staf.pdf`). |
| D4 | Selesai | Lulus | Akun Kas, Kategori, Catat Uang Masuk dengan `=HYPERLINK(...)` tetap teks (`data_type=s`) di Excel `N8-catatan-kas`, Tutup Buku. |
| D5 | Selesai | Lulus | Setoran Kelas (`guru`) nyaman di 360 px, Setoran memakai "Diterima" (bukan "Diposting"), Saldo, Pembagian Akhir Tahun + PDF Tanda Terima (`N5`). |
| D6 | Selesai | Lulus | Impor Tunggakan & Saldo Awal, pencocokan angka Kas/Tabungan (`Rp2.877.000`)/Tunggakan (`Rp9.440.000`) cocok tepat, PDF Laporan (`N6`). |
| E1 | Selesai | Lulus | Tolak Minggu sebelum dicentang, aktivasi sementara Minggu + simpan Absensi Kelas 360 px, Belum Diisi, Hari Libur, Pengajuan Izin wali via portal, Rekap Absensi, lalu dipulihkan ke Senin–Jumat. |
| E2 | Selesai | Lulus | Buat draf & terbitkan pengumuman (K1.14 & K4 3 poin), tampil & dibaca di portal wali. |
| F1 | Selesai | Lulus | Template Rapor, Daftar Isian, Butir Hafalan, Latar dan Logo Rapor (K3), Jadwal Rapor (K1.12), Kokurikuler Kelas, Contoh Rapor & Hafalan PDF (`N3`). |
| F2 | Selesai | Lulus | Foto Kegiatan, Pengukuran, Pemeriksaan Kesehatan, Pengisian/Isi Rapor + Pratinjau PDF (`N1`), Rapor Hafalan (`guru2`). |
| F3 | Selesai | Lulus | Persetujuan Rapor & Hafalan (`kepala`), Buku Induk (40 murid berurut NIS), portal Rapor wali. |
| G1 | Selesai | Lulus | Daftar & rincian Pegawai, Fungsi & NUPTK (tanpa NIP/PNS), pegawai tanpa akun, menu "Daftarkan Anak ke RA". Temuan: T7 (`Misalnya S. Pd.`). |
| G2 | Selesai | Lulus | Tolak Minggu sebelum dicentang, Jam Kerja Minggu, Absen Saya 360 px, Kehadiran, Jenis Ketidakhadiran, Titik Lokasi, Pengajuan Ketidakhadiran, Rekap Pegawai; dipulihkan ke Senin–Jumat. |
| G3 | Selesai | Lulus | Jenis Surat SKA + pratinjau PDF (`N4`), Buat & Terbit Surat (`001/RA.10.15.027/SKA/XII/2026`), "Unggah Scan Surat" (K3), unduh PDF & Word (`N4`). |
| H1 | Selesai | Lulus | Tahun Ajaran, Kelas, Penugasan Guru, Profil Murid (`KerangkaProfil`, tab Dokumen & Surat), Ubah Status (K1.9), Tempatkan di Kelas (K1.10). |
| H2 | Selesai | Lulus | Impor Murid, Kelengkapan Data, Akun Wali, Portal Data Tambahan (pengingat isian wajib). |
| I1 | Selesai | Lulus | Beranda semua peran tampil bersih tanpa galat konsol/jaringan. |
| I2 | Selesai | Lulus | Notifikasi staf & portal, penanda menu bawah, pratinjau desain HTML email 1366 & 390 px rapi. |
| I3 | Selesai | Lulus | Semua berkas PDF (N1, N3, N4, N5, N6), Word (N4), dan Excel (N8) terbuka utuh, bebas rumus ilegal, angka cocok, tata letak rapi. |
| J1 | Selesai | Lulus | Menu dan aksi setiap peran sesuai matriks izin. |
| J2 | Selesai | Lulus | 35 URL lintas 5 peran seluruhnya ditolak HTTP 403. |
| J3 | Selesai | Lulus | 13 uji guest & `wali01` (`/staf`, IDOR, unduhan ilegal) seluruhnya diblokir. |
| J4 | Selesai | Lulus | `gurub1` tidak melihat & ditolak (404/403) pada data kelas A1. |
| K1 | Selesai | Lulus | Kalimat pengganti K1.1–K1.17 yang diuji (Tolak, Batalkan, Betulkan Isian, Tanggal Buka periode, Ringankan Tunggakan, Pengembalian, Batalkan catatan kas, Penerima Daftar Ulang, Ubah status murid, Tempatkan di Kelas, Jadwal Rapor, Terbitkan pengumuman, Pengaturan isian kosong, Batas Email Massal, Isi Halaman) sesuai acuan. |
| K2 | Selesai | Lulus | Penjelasan Ubah Keputusan & Terima Pendaftaran beserta jalur pemberitahuan ke wali sesuai persis. |
| K3 | Selesai | Lulus | Istilah lama (`Peralihan`, `NIP`, `PNS`, `Tampilan Rapor`, `Posting`/`Diposting`, `Sebelum Tanggal Mulai`, `pengecualian`, `pindaian surat`, `tanggal akhir hitung`) tidak ditemukan. |
| K4 | Selesai | Lulus | Dialog konfirmasi berpenjelasan banyak kalimat (Tolak, Batalkan, Ringankan Tunggakan, Terbitkan Pengumuman, Aktivasi Tahun Ajaran) tersusun sebagai poin rata kiri (`<ul><li>`). |
| K5 | Selesai | Lulus | Teks bantuan di bawah isian ringkas (maksimal 1–2 baris di PC). |
| K6 | Selesai | Gagal | Ditemukan penyimpangan Title Case ringan: `"Aktifkan akun"` (T1) dan label dialog `"Kata sandi lama/baru"` di `/staf/profil` (T3). |
| K7 | Selesai | Gagal | Ditemukan sisa bahasa Inggris & salah ketik ringan: `"Login"` (T1), `"dashboard"` (T4), dan `"Misalnya S. Pd."` (T7). |
| U1-U7 | Selesai | Gagal | Mayoritas halaman bersih di 320–1920 px dan resize tanpa muat ulang; ditemukan overflow +12 px di `/portal/tagihan` pada 320 px (T9) dan tooltip bawaan peramban pada formulir PPDB (T6). |
| V1 | Selesai | Lulus | Chromium, Firefox, dan WebKit tampil konsisten tanpa galat konsol dan 0 overflow di `/` dan `/staf/murid`. |
| V2 | Selesai | Gagal | Perataan judul halaman autentikasi belum seragam (T2) dan breadcrumb Pengaturan tanpa `"Beranda /"` (T5). |
| V3 | Selesai | Lulus | Ikon Lucide, format tanggal `dd/mm/yyyy`, Rupiah `tabular-nums`, jam 24 jam, dan lencana status konsisten. |
| V4 | Selesai | Lulus | Mode gelap dan terang pada landing, login, portal, dan panel staf terbaca jelas tanpa blok putih janggal. |
| V5 | Selesai | Gagal | `axe-core` menemukan kontras warna di bawah 4,5:1 pada 1 elemen `/staf/murid` (`.telaga-dt-pil-jumlah`, 4,17:1) dan 5 elemen `/` (T8). |
| V6 | Selesai | Lulus | Animasi halus, tidak patah atau berkedip. |
| V7 | Selesai | Lulus | Alur jelas bagi orang awam; 3 usulan UX dicatat di laporan. |
| V8 | Selesai | Lulus | Lighthouse desktop & mobile pada `/`, `/berita`, `/login` mencatat A11y 100 di semua halaman. |
| Z1 | Selesai | Lulus | Bulan Pembagian Tabungan diubah ke Desember dan halaman Pembagian Akhir Tahun tampil siap serah. |
| Z2 | Selesai | Lulus | Dialog peringatan aktivasi 2027/2028 tampil berpoin (4 poin), aktivasi berjalan tanpa galat. |
| Z3 | Selesai | Lulus | Seluruh halaman staf & portal wali pasca-aktivasi 2027/2028 terbuka HTTP 200 tanpa galat konsol/jaringan. |
| P1 | Selesai | Lulus | Seluruh 8 perintah terjadwal `telaga:*` dijalankan 2x tanpa galat dan idempoten. |
| P2 | Selesai | Lulus | `queue:failed` kosong, `laravel.log` bersih (0 `ERROR`/`CRITICAL`/`LazyLoadingViolation`), halaman Email Gagal kosong. |

## Catatan untuk yang melanjutkan
- Tidak ada butir yang tersisa.
- Catatan lingkungan: `MAIL_MAILER` bawaan Laragon mengarah ke `smtp` (Brevo), sehingga pekerja antrean dijalankan dengan `$env:MAIL_MAILER='log'` agar pengujian email tercatat di `storage/logs/laravel.log` tanpa mengirim ke server SMTP luar.
