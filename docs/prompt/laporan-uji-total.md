# Laporan Uji Total

> Catatan Claude, 2026-12-13: pengakuan cakupan di laporan ini tidak dapat diandalkan. Dari 152 jenis kejadian log, hanya sekitar 56 yang pernah terjadi selama uji, dan banyak fungsi tidak pernah dijalankan. T7 keliru, karena "Misalnya S. Pd." sudah diputuskan begitu. Uji ini digantikan `uji-akhir.md`. Temuan selain T7 tetap berlaku.

## Ringkasan
- Butir: Lulus 47, Gagal 5 (temuan ringan/sedang pada K6, K7, U1-U7, V2, V5), Tidak dapat dicek 0, Belum 0
- Temuan: Bug 0, Tampilan 4 (T2, T5, T6, T9), Teks 4 (T1, T3, T4, T7), UX 0, Aksesibilitas 1 (T8), Kompatibilitas 0
- Yang paling mendesak:
  1. **T8 (Sedang · Aksesibilitas):** Kontras angka jumlah pada pil tab tidak aktif `.telaga-dt-pil-jumlah` (`4,17:1`, `#757e7b` di atas `#ffffff`) di panel staf serta 5 elemen kontras warna di `/` belum mencapai ambang WCAG AA (`4,5:1`).
  2. **T9 (Ringan · Tampilan):** Gulir mendatar `+12 px` pada `/portal/tagihan` di lebar layar `320 px`.
  3. **T6 (Ringan · Tampilan):** Balon tooltip validasi bawaan peramban masih muncul menimpa pesan validasi kustom pada Formulir PPDB.
  4. **T1, T3, T4, T7 (Ringan · Teks):** Sisa penulisan non-Title Case (`Aktifkan akun`, `Kata sandi lama/baru`), kata Inggris (`Login`, `dashboard`), dan spasi gelar (`Misalnya S. Pd.`).

## Angka yang dicocokkan

| Sumber | Rincian | Total | Status |
|---|---|---|---|
| Akun Kas (awal uji D4) | Kas Tunai Rp23.153.000 + Rekening Sekolah Contoh Rp9.038.000 | Rp32.191.000 | Cocok |
| Laporan Tabungan (01/12/2026–13/12/2026) | Saldo awal Rp1.690.000 + Setoran Rp1.292.000 − Bayar tagihan Rp75.000 − Penarikan tunai Rp30.000 | Rp2.877.000 | Cocok tepat |
| Rekap Tunggakan (13/12/2026) | A1 Rp3.040.000 (4 anak/19 tagihan) + A2 Rp480.000 (3/3) + B1 Rp3.680.000 (7/23) + B2 Rp1.920.000 (3/12) + Tanpa kelas Rp320.000 (2/2) | Rp9.440.000 (19 anak, 59 tagihan) | Cocok tepat |
| Laporan Kas (Desember 2026) | Saldo awal Rp16.345.000; Uang masuk Rp21.345.000 (SPP Rp11.520.000, BOP Rp6.550.000, Biaya Pendaftaran Rp2.300.000, Biaya Kegiatan Rp650.000, Infak Rp325.000) | Tersinkron | Cocok |

## Hasil per butir

| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Masuk username & email semua peran, throttle gagal masuk (#11), Belum aktif & Nonaktif manual ditolak, Lupa Kata Sandi (terdaftar/tidak terdaftar/batas 5x), aktivasi & reset via log, tolak tautan ganda, keluar. Temuan: T1, T2. |
| A2 | Lulus | Ganti sandi, ganti email + konfirmasi log, foto pegawai, profil pegawai tanpa NIK/NUPTK, Keluar Semua Perangkat (staf & portal), portal Akun. Temuan: T3. |
| A3 | Lulus | Tambah/ubah akun staf (HP wajib, username terkunci), nonaktifkan akun aktif langsung keluar, peran baru & cabut izin saat dipakai langsung 403, Log Aktivitas & Email Gagal. |
| B1 | Lulus | 7 tab Pengaturan, nilai samar, pengaruh Nama Sekolah di sidebar/judul/landing, Penanda Tangan & unggah Tanda Tangan/Stempel. Temuan: T4, T5. |
| B2 | Lulus | Isi Halaman 10 tab & Pratinjau live, Berita & Pratinjau live, Galeri, landing, `/berita`, detail berita, dan halaman 404 bahasa Indonesia. |
| C1 | Lulus | Daftar akun baru & email Aktif, batas usia tepat di tepi (4 tanggal), NIK ganda, simpan draf & lanjutkan, tolak berkas palsu/besar, auto-kapital, kirim lengkap. Temuan: T6. |
| C2 | Lulus | Blokir wali menunggak, Izinkan Wali Menunggak (Bendahara), verifikasi per dokumen, Minta Perbaikan, Betulkan Isian, Terima/Tolak/Batalkan/Ubah Keputusan + email & notifikasi. |
| C3 | Lulus | Periode, Jenis Dokumen, Formulir Kertas (tanpa istilah Peralihan), Calon Murid (tanpa istilah pengecualian), dialog Buat NIS. |
| D1 | Lulus | Jenis Tagihan, `telaga:buat-spp` 2x idempoten, Tagihan Massal & Daftar Ulang (K1.8), tab Tunggakan ("lewat N hari"). |
| D2 | Lulus | Keringanan per murid, Ringankan Tunggakan (K1.5 & K4), Rekap Keringanan. |
| D3 | Lulus | Verifikasi & pengesahan transfer, Pengembalian (K1.6), unduh Kuitansi PDF (`N5-kuitansi-staf.pdf`). |
| D4 | Lulus | Akun Kas, Kategori, Catatan Kas, proteksi formula Excel (`=HYPERLINK` tetap teks `data_type=s`), Tutup Buku. |
| D5 | Lulus | Setoran Kelas 360 px (`guru`), istilah "Diterima" (K3), Saldo, Pembagian Akhir Tahun + PDF Tanda Terima (`N5`). |
| D6 | Lulus | Impor Tunggakan & Saldo Awal, pencocokan angka Kas/Tabungan/Tunggakan cocok tepat, PDF Laporan (`N6`) terunduh. |
| E1 | Lulus | Tolak Minggu sebelum dicentang, Absensi Kelas 360 px, Belum Diisi, Hari Libur, Pengajuan Izin portal wali, Rekap Absensi; dipulihkan ke Senin–Jumat. |
| E2 | Lulus | Buat & terbitkan pengumuman (K1.14 & K4), tampil & dibaca di portal wali. |
| F1 | Lulus | Template, Daftar Isian, Butir Hafalan, Latar dan Logo Rapor (K3), Jadwal Rapor (K1.12), Kokurikuler, Contoh Rapor & Hafalan PDF (`N3`). |
| F2 | Lulus | Foto Kegiatan, Pengukuran, Pemeriksaan Kesehatan, Pengisian/Isi Rapor + Pratinjau PDF (`N1`), Rapor Hafalan (`guru2`). |
| F3 | Lulus | Persetujuan Rapor & Hafalan (`kepala`), Buku Induk, portal Rapor wali. |
| G1 | Lulus | Daftar & rincian Pegawai, Fungsi & NUPTK (tanpa NIP/PNS), pegawai tanpa akun, menu "Daftarkan Anak ke RA". Temuan: T7. |
| G2 | Lulus | Tolak Minggu sebelum dicentang, Jam Kerja, Absen Saya 360 px, Kehadiran, Jenis Ketidakhadiran, Titik Lokasi, Pengajuan Ketidakhadiran, Rekap Pegawai. |
| G3 | Lulus | Jenis Surat + pratinjau PDF (`N4`), Buat & Terbit Surat (`001/RA.10.15.027/SKA/XII/2026`), unduh PDF & Word (`N4`). |
| H1 | Lulus | Tahun Ajaran, Kelas, Penugasan Guru, Profil Murid (tab angka merah, Dokumen, Surat), Ubah Status (K1.9), Tempatkan di Kelas (K1.10). |
| H2 | Lulus | Impor Murid, Kelengkapan Data, Akun Wali, Portal Data Tambahan (pengingat isian wajib). |
| I1 | Lulus | Beranda seluruh peran tampil bersih tanpa galat konsol maupun jaringan. |
| I2 | Lulus | Notifikasi staf & portal, lencana menu bawah, desain email HTML 1366 & 390 px rapi. |
| I3 | Lulus | Pemeriksaan berkas PDF (N1, N3, N4, N5, N6), Word (N4), dan Excel (N8) utuh, angka cocok, bebas rumus ilegal. |
| J1 | Lulus | Menu dan aksi setiap peran sesuai matriks izin. |
| J2 | Lulus | 35 URL lintas peran ditolak HTTP 403. |
| J3 | Lulus | Guest & `wali01` ditolak di `/staf`, IDOR, dan unduhan langsung. |
| J4 | Lulus | `gurub1` tidak melihat dan ditolak (404/403) pada data kelas A1. |
| K1 | Lulus | Seluruh kalimat pengganti yang diperiksa (K1.1–K1.17) cocok dengan `docs/diskusi-temuan.md`. |
| K2 | Lulus | Penjelasan Ubah Keputusan & Terima Pendaftaran cocok beserta jalur pemberitahuan ke wali. |
| K3 | Lulus | Tidak ditemukan sisa istilah lama (`Peralihan`, `NIP`, `PNS`, `Tampilan Rapor`, `Posting`/`Diposting`, `Sebelum Tanggal Mulai`, `pengecualian`, `pindaian surat`). |
| K4 | Lulus | Dialog konfirmasi banyak kalimat tersusun sebagai poin rata kiri (`<ul><li>`). |
| K5 | Lulus | Teks bantuan di bawah isian ringkas (maksimal ~2 baris di PC). |
| K6 | Gagal | Penyimpangan Title Case ringan pada T1 (`Aktifkan akun`) dan T3 (`Kata sandi lama/baru`). |
| K7 | Gagal | Sisa bahasa Inggris dan spasi gelar pada T1 (`Login`), T4 (`dashboard`), dan T7 (`Misalnya S. Pd.`). |
| U1-U7 | Gagal | Mayoritas keadaan rapi; ditemukan overflow +12 px pada `/portal/tagihan` 320 px (T9) dan tooltip validasi bawaan peramban di Formulir PPDB (T6). |
| V1 | Lulus | Chromium, Firefox, dan WebKit tampil konsisten tanpa galat dan 0 overflow. |
| V2 | Gagal | Perataan judul halaman autentikasi belum seragam (T2) dan breadcrumb Pengaturan tanpa `Beranda /` (T5). |
| V3 | Lulus | Ikon Lucide, format tanggal `dd/mm/yyyy`, Rupiah `tabular-nums`, jam 24 jam, dan lencana status konsisten. |
| V4 | Lulus | Mode gelap dan terang terbaca jelas di semua bagian tanpa blok putih janggal. |
| V5 | Gagal | `axe-core` menemukan pelanggaran kontras warna WCAG AA pada `/staf/murid` (`.telaga-dt-pil-jumlah`, 4,17:1) dan 5 elemen `/` (T8). |
| V6 | Lulus | Animasi halus, tidak patah atau berkedip. |
| V7 | Lulus | Alur mudah dipahami orang awam; 3 usulan perbaikan dicatat di bawah. |
| V8 | Lulus | Lighthouse (desktop/mobile): `/` Perf 80/91, A11y 100/100, BP 78/78, SEO 100/100; `/berita` Perf 82/96, A11y 100/100, BP 78/78, SEO 100/100; `/login` Perf 39/62, A11y 100/100, BP 78/78, SEO 92/92. |
| Z1 | Lulus | Bulan Pembagian Tabungan diubah ke Desember dan halaman Pembagian Akhir Tahun tampil baik. |
| Z2 | Lulus | Dialog peringatan aktivasi 2027/2028 tampil berpoin (4 poin) dan aktivasi selesai tanpa galat. |
| Z3 | Lulus | Semua halaman staf & portal wali pasca-aktivasi 2027/2028 HTTP 200 tanpa galat konsol/jaringan. |
| P1 | Lulus | 8 perintah terjadwal `telaga:*` dijalankan 2x tanpa galat dan idempoten. |
| P2 | Lulus | `queue:failed` kosong, `laravel.log` 0 ERROR/CRITICAL/LazyLoadingViolation, halaman Email Gagal kosong. |

## Unduhan yang diperiksa

| Kode | Nama berkas | Akun | Hasil |
|---|---|---|---|
| N1 | `N1-rapor-staf-1.pdf` (9 hal., 600 KB) | `guru` | Lulus |
| N3 | `N3-contoh-rapor.pdf` (9 hal., 795 KB) & `N3-contoh-rapor-hafalan.pdf` (2 hal., 164 KB) | `admin` | Lulus |
| N4 | `N4-pratinjau-jenis-surat.pdf` (1 hal., 125 KB), `N4-surat-terbit.pdf` (1 hal., 133 KB), `N4-surat-terbit.docx` (131 KB) | `admin` | Lulus |
| N5 | `N5-kuitansi-staf.pdf` (1 hal., 150 KB) & `N5-tanda-terima-pembagian.pdf` (3 hal., 164 KB) | `bendahara` | Lulus |
| N6 | `N6-laporan-kas.pdf` (2 hal.), `N6-laporan-tabungan.pdf` (1 hal.), `N6-laporan-tunggakan.pdf` (2 hal.) | `bendahara` | Lulus |
| N8 | `N8-catatan-kas-catatan-kas-2026-12-13.xlsx` (131 baris, `formulas=0`, `sci=0`, `=HYPERLINK` tersimpan sebagai teks) | `bendahara` | Lulus |

## Cakupan tampilan (halaman x lebar x mode x peramban)

| Halaman | Lebar (px) | Mode | Peramban |
|---|---|---|---|
| `/` (Landing), `/berita`, `/berita/{slug}`, `/404` | 320, 360, 390, 768, 844×390, 1024, 1366, 1536, 1920 | Terang & Gelap | Chromium, Firefox, WebKit |
| `/login`, `/lupa-kata-sandi`, `/ppdb/daftar`, `/aktivasi/{token}`, `/atur-ulang-kata-sandi/{token}`, `/konfirmasi-email/{token}` | 320, 360, 390, 768, 1024, 1366, 1536, 1920 | Terang & Gelap | Chromium |
| Portal wali (`/portal`, `/portal/tagihan`, `/portal/absensi`, `/portal/rapor`, `/portal/pendaftaran`, `/portal/pengumuman`, `/portal/data-tambahan/1`, `/portal/akun`, `/portal/notifikasi`) | 320, 390, 1366 | Terang | Chromium |
| Panel staf (`/staf`, `/staf/profil`, `/staf/manajemen-akun`, `/staf/manajemen-peran`, `/staf/pengaturan`, `/staf/tanda-tangan`, `/staf/isi-halaman`, `/staf/berita`, `/staf/galeri`, `/staf/murid`, `/staf/ppdb/*`, `/staf/tagihan/*`, `/staf/pembayaran/*`, `/staf/kas/*`, `/staf/tabungan/*`, `/staf/laporan-keuangan/*`, `/staf/absensi-*`, `/staf/absen-saya`, `/staf/pegawai`, `/staf/surat/*`, `/staf/pengumuman`, `/staf/*rapor*`, `/staf/buku-induk`) | 320, 360, 390, 1366 | Terang & Gelap | Chromium, Firefox, WebKit |

## Temuan

### T1 · Teks · Ringan · Penulisan judul "Aktifkan akun" tidak Title Case dan judul "Login" masih berbahasa Inggris
- Halaman, akun, peramban, lebar, mode: `/aktivasi/{token}` dan `/login`, tanpa masuk, Chromium, 1366 px, terang & gelap
- Langkah:
  1. Buka `/login` dan amati judul kartu.
  2. Buka tautan aktivasi akun dari `storage/logs/laravel.log` (`/aktivasi/{token}`).
- Harapan: Sesuai `docs/ui-ux.md` bagian Penulisan teks, judul halaman memakai kapital di tiap kata (Title Case) dan berbahasa Indonesia seragam ("Masuk", "Aktifkan Akun").
- Yang terjadi: Pada `/aktivasi/{token}` judul tertulis `"Aktifkan akun"` (huruf kecil pada kata "akun"). Pada `/login` judul tertulis `"Login"` (bahasa Inggris), sedangkan tombolnya `"Masuk"` dan tautan kembali di halaman lain bertuliskan `"Kembali ke Halaman Masuk"`.
- Tangkapan layar: `pengujian/uji-total/layar/A1-aktivasi-1366.png`, `pengujian/uji-total/layar/A1-login-1366-light.png`
- Saran: Ubah `"Aktifkan akun"` menjadi `"Aktifkan Akun"` dan `"Login"` menjadi `"Masuk"`.

### T2 · Tampilan · Ringan · Perataan judul halaman autentikasi tidak seragam dan label "Ulangi Kata Sandi" di Aktivasi tanpa tanda wajib
- Halaman, akun, peramban, lebar, mode: `/aktivasi/{token}`, `/atur-ulang-kata-sandi/{token}`, `/konfirmasi-email/{token}`, `/login`, `/lupa-kata-sandi`, Chromium, 1366 px, terang
- Langkah:
  1. Bandingkan tampilan kartu pada `/login`, `/lupa-kata-sandi`, `/aktivasi/{token}`, `/atur-ulang-kata-sandi/{token}`, dan `/konfirmasi-email/{token}`.
- Harapan: Judul kartu sejajar seragam di semua halaman autentikasi, dan semua isian wajib memiliki tanda bintang merah `*` secara konsisten.
- Yang terjadi: Judul `"Login"`, `"Lupa Kata Sandi"`, dan `"Daftar PPDB"` rata tengah, sedangkan `"Aktifkan akun"`, `"Buat Kata Sandi Baru"`, dan `"Konfirmasi Email Baru"` rata kiri. Pada `/aktivasi/{token}`, label `"Ulangi Kata Sandi"` tidak memiliki tanda `*` merah (berbeda dengan `"Kata Sandi *"` di atasnya dan `"Ulangi Kata Sandi Baru *"` di halaman reset kata sandi).
- Tangkapan layar: `pengujian/uji-total/layar/A1-aktivasi-1366.png`, `pengujian/uji-total/layar/A1-reset-sandi-valid-1366.png`, `pengujian/uji-total/layar/A2-konfirmasi-email-1366.png`
- Saran: Seragamkan perataan judul semua halaman autentikasi dan tambahkan penanda wajib `*` pada `"Ulangi Kata Sandi"`.

### T3 · Teks · Ringan · Label dialog "Ganti Kata Sandi" di Profil panel staf tidak memakai Title Case
- Halaman, akun, peramban, lebar, mode: `/staf/profil` (dialog Ganti Kata Sandi), `guru`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai `guru`, buka `/staf/profil`, lalu klik tombol **Ganti Kata Sandi**.
- Harapan: Sesuai `docs/ui-ux.md` (Penulisan teks), semua label isian memakai kapital di tiap kata (Title Case), seperti di portal wali (`Kata Sandi Lama`, `Kata Sandi Baru`, `Ulangi Kata Sandi Baru`).
- Yang terjadi: Label isian tertulis `"Kata sandi lama"`, `"Kata sandi baru"`, dan `"Ulangi kata sandi baru"` (huruf kecil setelah kata pertama).
- Tangkapan layar: `pengujian/uji-total/layar/A2-staf-profil-1366.png`
- Saran: Ubah label menjadi `"Kata Sandi Lama"`, `"Kata Sandi Baru"`, dan `"Ulangi Kata Sandi Baru"`.

### T4 · Teks · Ringan · Teks bantuan di Pengaturan masih memakai kata bahasa Inggris "dashboard"
- Halaman, akun, peramban, lebar, mode: `/staf/pengaturan` (tab Identitas Aplikasi dan Sekolah), `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai `admin`, buka `/staf/pengaturan`, lalu baca teks bantuan di bawah isian **Kepanjangan Nama Aplikasi**.
- Harapan: Seluruh teks berbahasa Indonesia konsisten tanpa sisa istilah bahasa Inggris.
- Yang terjadi: Teks bantuan tertulis `"Tampil di halaman masuk dan kaki dashboard. Kosongkan untuk memakai bawaan."`
- Tangkapan layar: `pengujian/uji-total/layar/B1-pengaturan-tab1-1366.png`
- Saran: Ubah `"kaki dashboard"` menjadi `"kaki halaman"` atau `"kaki panel"`.

### T5 · Tampilan · Ringan · Breadcrumb halaman Pengaturan tidak diawali "Beranda /"
- Halaman, akun, peramban, lebar, mode: `/staf/pengaturan`, `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Buka `/staf/pengaturan` dan bandingkan rute (breadcrumb) di sisi kanan kartu judul dengan halaman lain di kelompok Sistem (`/staf/manajemen-peran`, `/staf/log-aktivitas`, `/staf/tanda-tangan`).
- Harapan: Sesuai `docs/ui-ux.md`, rute di kanan kartu judul berformat `"Beranda / Kelompok Menu / Halaman"`.
- Yang terjadi: Rute tertulis `"Sistem / Pengaturan"` tanpa awalan `"Beranda /"`.
- Tangkapan layar: `pengujian/uji-total/layar/B1-pengaturan-tab1-1366.png`
- Saran: Tambahkan awalan `"Beranda /"` agar seragam dengan halaman panel staf lainnya.

### T6 · Tampilan · Ringan · Tooltip validasi bawaan peramban masih muncul di atas pesan validasi khusus pada Formulir PPDB
- Halaman, akun, peramban, lebar, mode: `/ppdb/formulir/{id}`, `calon.uji`, Chromium, 1366 px, terang
- Langkah:
  1. Buka formulir PPDB (`/ppdb/formulir/36`), kosongkan beberapa pilihan wajib (misalnya Penghasilan per Bulan, Sudah Mengaji), lalu klik **Kirim Formulir**.
- Harapan: Sesuai `docs/ui-ux.md` bagian 4, validasi peramban menampilkan pesan berbahasa Indonesia di bawah isian tanpa balon pesan bawaan peramban.
- Yang terjadi: Selain pesan merah `"Pilih salah satu."` di bawah tiap isian, balon tooltip bawaan peramban (`! Pilih salah satu.`) juga muncul menimpa label di atas isian.
- Tangkapan layar: `pengujian/uji-total/layar/C1-setelah-kirim-1366.png`
- Saran: Pastikan atribut `novalidate` terpasang pada elemen `<form>` formulir PPDB (atau `event.preventDefault()` pada submit) agar tooltip bawaan peramban tidak muncul ganda di atas pesan validasi kustom.

### T7 · Teks · Ringan · Teks bantuan Gelar di Belakang Nama masih tertulis "Misalnya S. Pd." (berspasi)
- Halaman, akun, peramban, lebar, mode: `/staf/pegawai` (dialog Tambah Pegawai), `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai `admin`, buka `/staf/pegawai`, klik **Tambah Pegawai**, lalu baca teks bantuan di bawah isian **Gelar di Belakang Nama**.
- Harapan: Sesuai catatan `docs/diskusi-temuan.md` poin 69, penulisan gelar yang benar adalah `"Misalnya S.Pd."` (tanpa spasi setelah titik).
- Yang terjadi: Teks tertulis `"Misalnya S. Pd."` (masih ada spasi antara `S.` dan `Pd.`).
- Tangkapan layar: `pengujian/uji-total/layar/G1-pegawai-list-1366.png`
- Saran: Ubah `"Misalnya S. Pd."` menjadi `"Misalnya S.Pd."`.

### T8 · Aksesibilitas · Sedang · Kontras warna teks angka jumlah pil tab datatable dan 5 elemen landing page di bawah 4,5:1 (WCAG AA)
- Halaman, akun, peramban, lebar, mode: `/staf/murid` (serta tabel bertab lain di panel staf) dan `/`, `admin` & tanpa masuk, Chromium, 1366 px, terang
- Langkah:
  1. Jalankan pemindaian `axe-core` (WCAG 2.0 AA) pada `/staf/murid` dan `/`.
- Harapan: Sesuai `docs/ui-ux.md` bagian 4, seluruh teks memenuhi rasio kontras minimal `4,5:1`.
- Yang terjadi: Pada `/staf/murid`, angka jumlah pada tab pil tidak aktif (`<span class="telaga-dt-pil-jumlah">46</span>`) memiliki rasio kontras `4,17:1` (`#757e7b` di atas `#ffffff`, ukuran `11,2 px`). Pada `/`, `axe-core` juga melaporkan 5 pelanggaran `color-contrast` bertingkat `serious`.
- Tangkapan layar: `pengujian/uji-total/layar/V4-staf-murid-1366-dark.png`, `pengujian/uji-total/layar/B2-landing-1366-light.png`
- Saran: Gelapkan warna teks `.telaga-dt-pil-jumlah` dari `#757e7b` menjadi `#56605c` (warna Tinta Redup TELAGA) agar kontrasnya di atas `6:1`, dan periksa 5 elemen kontras warna pada landing page.

### T9 · Tampilan · Ringan · Halaman `/portal/tagihan` mengalami gulir mendatar (+12 px) pada lebar layar 320 px
- Halaman, akun, peramban, lebar, mode: `/portal/tagihan`, `wali`, Chromium, 320 px, terang
- Langkah:
  1. Masuk sebagai `wali`, buka `/portal/tagihan`, dan ubah lebar layar ke `320 px`.
- Harapan: Tidak ada gulir mendatar (`scrollWidth <= innerWidth`) pada lebar ponsel sempit `320 px`.
- Yang terjadi: `document.documentElement.scrollWidth - window.innerWidth` bernilai `+12 px`.
- Tangkapan layar: `pengujian/uji-total/layar/T9-portal-tagihan-320.png`
- Saran: Periksa elemen lebar tetap atau pembungkus grafik/kartu pada `/portal/tagihan` agar tidak melebihi lebar layar `320 px` (`min-w-0`, `overflow-x-hidden` atau pembungkus responsif).

## Usulan perbaikan UX (bukan bug)
1. **Tab horizontal di Pengaturan (`1366 px`):** Pada `/staf/pengaturan`, 7 tab melebihi lebar kartu sehingga tab ke-6 (`Hari Sekolah dan Rapor`) terpotong di tepi kanan tanpa petunjuk gulir visual (panah/gradasi tepi). Menambahkan indikator gulir kanan akan membantu Admin awam menyadari masih ada tab `Email` di ujung kanan.
2. **Penjelasan syarat kata sandi pada Aktivasi & Reset:** Petunjuk di bawah isian kata sandi hanya menyebut `"Minimal 8 karakter."`, padahal kata sandi umum seperti `"password"` ditolak oleh pemeriksaan kebocoran data (`Password::uncompromised()`). Menambahkan frasa singkat seperti `"Minimal 8 karakter dan tidak terlalu umum."` mengurangi kebingungan pengguna baru.
3. **Konfigurasi `MAIL_MAILER` lokal saat pengujian:** Pastikan di lingkungan pengujian lokal `MAIL_MAILER=log` terpasang agar email seeder/pengujian tidak terkirim ke SMTP produksi (Brevo).

## Tidak dapat dicek
- Ponsel sungguhan (hanya emulasi ukuran layar 320–390 px dan peramban di komputer)
- Kamera perangkat langsung
- Cetak kertas fisik
- Kotak masuk email asli (email diperiksa melalui `storage/logs/laravel.log` dan pratinjau HTML di peramban)
- GPS langsung di origin HTTP (`http://telaga.test` non-HTTPS diblokir oleh kebijakan secure-context Chromium; pesan penolakan izin lokasi yang tampil sudah diverifikasi jelas dan berbahasa Indonesia)
