# Laporan Uji Akhir

## Ringkasan

Uji akhir penerimaan sistem TELAGA dilakukan secara kotak hitam lintas peran (`admin`, `operator`, `kepala`, `bendahara`, `guru`/`gurub1`, `wali`, dan calon wali PPDB) di Chromium, Firefox, WebKit, Edge, serta audit PDF/Excel, aksesibilitas (`axe-core` & Lighthouse), dan alur pergantian tahun ajaran `2026/2027` ke `2027/2028`.

- **Cakupan uji selesai:** Seluruh paket skenario (A–O, P, Q, R, S), inspeksi visual seluruh lembar multiperamban dan multilebar, verifikasi unduhan PDF/Excel, serta aktivasi tahun ajaran `2027/2028` dan `Jadikan Aktif` PPDB.
- **Rekonsiliasi & keandalan:** Hitungan Kas (`Rp4.452.000`), Tabungan titipan (`Rp1.972.000` di kas dan DB tabungan untuk 22 anak), serta Tagihan (`364` tagihan non-batal, terbayar `Rp29.555.000`, sisa `Rp44.262.750`, tunggakan `Rp8.080.000` untuk `20` anak) cocok tepat; setelah aktivasi `2027/2028`, seluruh peran kembali berfungsi normal (`HTTP 200`) dengan data `2026/2027` terkunci baca-saja.
- **Ringkasan temuan:** Tercatat `18` temuan aktif (`T1`–`T6`, `T8`–`T19`), terdiri atas **2 berat** (galat 500 `LazyLoadingViolationException` pada aksi Bayar Tagihan di Saldo Tabungan [T14] dan pada halaman Persetujuan Rapor saat memuat baris `Terbit` [T19]), **6 sedang** (pesan akun Belum aktif [T10], panel validasi menutup di `/portal/akun` [T11], `url.intended` lintas panel setelah keluar [T13], validasi tab tersembunyi di `/staf/murid/tambah` [T16], tab Riwayat Kelas crash 500 [T17], judul panjang meluber di pembuka `/` [T18]), dan **10 ringan/teks/aksesibilitas** (`T1`–`T6`, `T8`, `T9`, `T12`, `T15`). Skor Lighthouse Accessibility mencapai `100` pada 13 dari 14 pengukuran (`95` pada `/staf/murid` mobile karena 1 butir `aria-required-children`).

## Angka yang dicocokkan

| Sumber | Rincian | Total | Status |
|---|---|---|---|
| Rekonsiliasi Kas (`S:S2`, pasca R4) | Kas Tunai (awal Rp500.000 + masuk Rp3.007.000 − keluar Rp1.055.000 = Rp2.452.000) + Rekening Sekolah Contoh (Rp2.000.000) | Rp4.452.000 (kas titipan Rp1.972.000 + milik sekolah Rp2.480.000) | Cocok tepat |
| Rekonsiliasi Tabungan (`S:S3`, pasca R2/R4) | `Tabungan::sum(saldo)` (22 anak) = saldo awal titipan Rp20.000 + masuk Rp3.007.000 − keluar Rp1.055.000; saldo Aisyah, Bima, Ahmad Fauzan sesudah penyerahan = Rp0 | Rp1.972.000 | Cocok tepat |
| Rekonsiliasi Tagihan (`S:S4`, pasca R4) | 364 tagihan non-batal (nominal Rp73.817.750, terbayar Rp29.555.000, sisa Rp44.262.750); tunggakan < hari ini 52 tagihan (20 anak) | Rp44.262.750 (tunggakan Rp8.080.000) | Cocok tepat |

## Temuan

### T1 · Teks · Ringan · Penulisan judul "Aktifkan akun" tidak Title Case dan istilah "Login" masih berbahasa Inggris
- Halaman, akun, peramban, lebar, mode: `/login`, `/aktivasi/{token}`, tanpa masuk, Chromium, 1366 px, terang
- Langkah:
  1. Buka `/login` dan amati judul kartu.
  2. Buka tautan aktivasi akun (`/aktivasi/{token}`) serta tautan aktivasi yang sudah tidak berlaku.
- Harapan: Sesuai panduan penulisan teks, judul memakai kapital di tiap kata (Title Case) dan istilah berbahasa Indonesia seragam ("Masuk", "Aktifkan Akun", "halaman masuk").
- Yang terjadi: Judul `/login` tertulis `"Login"`, judul `/aktivasi/{token}` tertulis `"Aktifkan akun"`, dan teks tautan tidak berlaku menyebut `"di halaman login"` padahal tombolnya `"Ke Halaman Masuk"`.
- Bukti: `layar/A1-halaman-login.png`, `layar/A4-halaman-aktivasi.png`, `layar/A4-tautan-lama.png`
- Saran: Ubah `"Login"` menjadi `"Masuk"`, `"Aktifkan akun"` menjadi `"Aktifkan Akun"`, dan `"halaman login"` menjadi `"halaman masuk"`.

### T2 · Tampilan · Ringan · Perataan judul halaman autentikasi tidak seragam dan label "Ulangi Kata Sandi" di Aktivasi tanpa tanda wajib
- Halaman, akun, peramban, lebar, mode: `/login`, `/lupa-kata-sandi`, `/aktivasi/{token}`, `/atur-ulang-kata-sandi/{token}`, tanpa masuk, Chromium, 1366 px, terang
- Langkah:
  1. Bandingkan tampilan kartu pada `/login`, `/lupa-kata-sandi`, `/aktivasi/{token}`, dan `/atur-ulang-kata-sandi/{token}`.
- Harapan: Judul kartu sejajar seragam di semua halaman autentikasi dan semua isian wajib memiliki penanda `*` merah.
- Yang terjadi: Judul `"Login"` dan `"Lupa Kata Sandi"` rata tengah, sedangkan `"Aktifkan akun"` rata kiri. Label `"Ulangi Kata Sandi"` pada `/aktivasi/{token}` tidak memiliki tanda `*` merah, berbeda dengan `"Kata Sandi *"` di atasnya.
- Bukti: `layar/A1-halaman-login.png`, `layar/A4-halaman-aktivasi.png`, `layar/A5-lupa-kata-sandi.png`
- Saran: Seragamkan perataan judul semua halaman autentikasi dan tambahkan tanda `*` pada label `"Ulangi Kata Sandi"`.

### T3 · Teks · Ringan · Label dialog "Ganti Kata Sandi" di Profil panel staf tidak memakai Title Case
- Halaman, akun, peramban, lebar, mode: `/staf/profil` (dialog Ganti Kata Sandi), `gurua2`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai staf (`gurua2`), buka `/staf/profil`, lalu klik **Ganti Kata Sandi**.
- Harapan: Sesuai panduan penulisan teks, semua label isian memakai kapital di tiap kata (Title Case), seragam dengan portal wali (`Kata Sandi Lama`, `Kata Sandi Baru`, `Ulangi Kata Sandi Baru`).
- Yang terjadi: Label isian tertulis `"Kata sandi lama"`, `"Kata sandi baru"`, dan `"Ulangi kata sandi baru"`.
- Bukti: `layar/A7-staf-modal-sandi.png`
- Saran: Ubah label menjadi `"Kata Sandi Lama"`, `"Kata Sandi Baru"`, dan `"Ulangi Kata Sandi Baru"`.

### T4 · Teks · Ringan · Teks bantuan di Pengaturan masih memakai kata bahasa Inggris "dashboard"
- Halaman, akun, peramban, lebar, mode: `/staf/pengaturan` (tab Identitas Aplikasi dan Sekolah), `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai `admin`, buka `/staf/pengaturan`, lalu baca teks bantuan di bawah isian **Kepanjangan Nama Aplikasi**.
- Harapan: Seluruh teks berbahasa Indonesia konsisten tanpa istilah bahasa Inggris.
- Yang terjadi: Teks bantuan tertulis `"Tampil di halaman masuk dan kaki dashboard. Kosongkan untuk memakai bawaan."`
- Bukti: `layar/UB4-pengaturan.png`
- Saran: Ubah `"kaki dashboard"` menjadi `"kaki halaman"` atau `"kaki panel"`.

### T5 · Tampilan · Ringan · Breadcrumb halaman Pengaturan tidak diawali "Beranda /"
- Halaman, akun, peramban, lebar, mode: `/staf/pengaturan` (dan beberapa halaman staf lain seperti `/staf/murid/{id}`, `/staf/impor-murid`), `admin`/`operator`, Chromium, 1366 px, terang
- Langkah:
  1. Buka `/staf/pengaturan` dan bandingkan breadcrumb di kanan atas kartu judul dengan halaman lain di kelompok Sistem (`/staf/manajemen-akun`, `/staf/log-aktivitas`).
- Harapan: Rute di kanan kartu judul berformat `"Beranda / Kelompok Menu / Halaman"`.
- Yang terjadi: Rute tertulis `"Sistem / Pengaturan"` (serta `"Kesiswaan / Murid / ..."` dan `"Kesiswaan / Impor Murid"`) tanpa awalan `"Beranda /"`.
- Bukti: `layar/UB4-pengaturan.png`, `layar/C5-profil-aisyah.png`, `layar/C10-pratinjau-impor.png`
- Saran: Tambahkan awalan `"Beranda /"` agar seragam dengan halaman panel staf lainnya.

### T6 · Tampilan · Ringan · Tooltip validasi bawaan peramban masih muncul menimpa pesan validasi di Formulir PPDB
- Halaman, akun, peramban, lebar, mode: `/ppdb/formulir/baru`, `calonwali6`, Chromium, 360 px, terang
- Langkah:
  1. Buka formulir pendaftaran PPDB (`/ppdb/formulir/baru`) di layar 360 px.
  2. Klik **Kirim Formulir** saat isian wajib masih kosong.
- Harapan: Validasi menampilkan pesan merah berbahasa Indonesia di bawah tiap isian tanpa balon tooltip bawaan peramban menimpa toast/label.
- Yang terjadi: Selain pesan merah di bawah isian dan toast `"Formulir belum dapat disimpan. Periksa isian yang ditandai merah."`, balon tooltip bawaan peramban (`! Wajib diisi.`) muncul menimpa teks toast di bagian atas layar. (Hal serupa juga terlihat pada dialog Ubah Status murid di `layar/C7-ubah-status-ok.png`.)
- Bukti: `layar/D4-kirim-tolak-360.png`, `layar/C7-ubah-status-ok.png`
- Saran: Pasang atribut `novalidate` pada elemen `<form>` formulir PPDB agar validasi kustom tampil bersih tanpa balon bawaan peramban.

### T8 · Aksesibilitas · Ringan · Kontras warna beberapa elemen judul kartu beranda dan lencana jumlah pil tab di bawah standar WCAG AA
- Halaman, akun, peramban, lebar, mode: `/` (tanpa masuk), `/staf/murid`, `/staf/tagihan/daftar-tagihan` (`admin`), Chromium, 1366 px, terang
- Langkah:
  1. Jalankan pemeriksaan aksesibilitas `axe-core` (WCAG 2.0 A/AA) pada halaman depan `/`, `/staf/murid`, dan `/staf/tagihan/daftar-tagihan`.
- Harapan: Tidak ada pelanggaran kontras warna (`color-contrast`) pada teks penting dan angka jumlah pil tab.
- Yang terjadi: `axe-core` melaporkan pelanggaran `color-contrast` (`serious`) pada 4 elemen judul di halaman depan (`/`, contoh `<h3>Mengenal alam</h3>`) serta lencana angka pil tab `.telaga-dt-pil-jumlah` di `/staf/murid` (1 elemen) dan `/staf/tagihan/daftar-tagihan` (3 elemen).
- Bukti: `layar/B9-landing.png`, `layar/C4-daftar-murid.png`, `layar/E-daftar-tagihan.png`
- Saran: Gelapkan warna teks atau kontras latar pada judul kartu halaman depan dan angka `.telaga-dt-pil-jumlah` agar mencapai rasio kontras minimal 4,5:1.

### T9 · Tampilan · Ringan · Halaman `/portal/tagihan` mengalami gulir mendatar (+12 px) pada lebar layar 320 px
- Halaman, akun, peramban, lebar, mode: `/portal/tagihan`, `wali`, Chromium, 320 px, terang
- Langkah:
  1. Masuk sebagai `wali`, buka `/portal/tagihan`, dan atur lebar layar ke `320 px`.
- Harapan: Tidak ada gulir mendatar (`scrollWidth <= innerWidth`) pada lebar ponsel sempit `320 px`.
- Yang terjadi: `document.documentElement.scrollWidth - window.innerWidth` bernilai `+12 px`.
- Bukti: `layar/E-portal-tagihan-320.png`
- Saran: Periksa elemen lebar tetap atau pembungkus kartu/tombol pada `/portal/tagihan` agar tidak melebihi lebar layar `320 px`.

### T10 · UX · Sedang · Akun berstatus Belum aktif yang mencoba masuk hanya mendapat pesan "Email/username atau kata sandi salah."
- Halaman, akun, peramban, lebar, mode: `/login`, `wali.ibu` (status Belum aktif), Chromium, 1366 px, terang
- Langkah:
  1. Buka `/login` sebagai akun `wali.ibu` yang berstatus **Belum aktif**.
  2. Isi username `wali.ibu` dan kata sandi apa pun lalu klik **Masuk**.
- Harapan: Sesuai skenario A3 dan `docs/alur-dan-aturan.md` bagian 3, akun yang belum aktif ditolak dengan pesan yang menjelaskan sebab (akun belum diaktifkan) dan langkah berikutnya (buka tautan aktivasi di email atau hubungi sekolah).
- Yang terjadi: Layar hanya menampilkan pesan `"Email/username atau kata sandi salah."` sehingga pengguna awam mengira salah mengetik kata sandi, bukan belum mengaktifkan akun. (Sebagai perbandingan, akun staf `guru2` yang berstatus Nonaktif menampilkan pesan jelas `"Akun Anda dinonaktifkan. Hubungi sekolah untuk mengaktifkannya kembali."`.)
- Bukti: `layar/A3-wali-ibu-belum-aktif.png`, `layar/A3-staf-nonaktif.png`
- Saran: Tampilkan pesan khusus untuk akun berstatus Belum aktif yang menjelaskan bahwa akun belum diaktifkan dan mengarahkan pengguna memeriksa email tautan aktivasi atau memakai Lupa Kata Sandi / menghubungi sekolah.

### T11 · Bug · Sedang · Panel formulir di `/portal/akun` otomatis menutup saat validasi gagal sehingga pesan kesalahan tidak terlihat
- Halaman, akun, peramban, lebar, mode: `/portal/akun`, `wali01` dan `wali02`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai wali (`wali01`), buka `/portal/akun`.
  2. Klik salah satu panel keamanan (**Ganti Username**, **Ganti Kata Sandi**, **Ganti Email**, atau **Keluar dari Perangkat Lain**).
  3. Isi nilai yang salah (misalnya username `admin` yang sudah dipakai, atau kata sandi lama salah) lalu klik tombol simpan.
- Harapan: Panel tetap terbuka dan menampilkan pesan kesalahan validasi di bawah isian agar pengguna tahu apa yang harus diperbaiki.
- Yang terjadi: Setelah tombol simpan ditekan dan validasi server menolak, panel formulir langsung menutup kembali (`x-show` menjadi tersembunyi) sehingga pengguna tidak melihat pesan kesalahan sama sekali kecuali membuka ulang panel tersebut. Selain itu, pada Ganti Username pesan `"Username sudah dipakai akun lain."` muncul ganda.
- Bukti: `layar/A7-portal-username-tolak.png`
- Saran: Pertahankan status panel tetap terbuka saat terjadi galat validasi Livewire (misalnya simpan panel aktif di properti Livewire atau `wire:ignore.self`/Alpine state yang tidak direset saat re-render) dan hindari duplikasi pesan kesalahan pada pemeriksaan username.

### T12 · UX · Ringan · Sesi habis saat menekan tombol di panel staf memunculkan dialog konfirmasi bawaan peramban berbahasa Inggris
- Halaman, akun, peramban, lebar, mode: `/staf/pengaturan`, `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai `admin` dan buka `/staf/pengaturan`.
  2. Hapus kuki sesi (simulasi sesi habis), lalu klik tombol **Simpan**.
- Harapan: Sesuai skenario A9, pengguna diarahkan ke halaman masuk dengan pesan berbahasa Indonesia yang jelas, bukan dialog galat berbahasa Inggris.
- Yang terjadi: Muncul dialog `window.confirm` bawaan peramban berbahasa Inggris: `"This page has expired.\nWould you like to refresh the page?"`. Baru setelah pengguna menekan OK halaman dimuat ulang dan diarahkan ke `/login`.
- Bukti: `layar/A9-sesi-habis-simpan.png`, `layar/A9-sesi-habis-akhir.png`
- Saran: Pasang penanganan khusus status `419` di Livewire (`Livewire.hook('request', ({ fail }) => ...)`) agar menampilkan pesan berbahasa Indonesia yang ramah atau langsung mengarahkan ke `/login` dengan notifikasi sesi berakhir.

### T13 · Bug · Sedang · Akun wali yang masuk setelah staf keluar dan menekan Back diarahkan ke `/staf` lalu mendapat Galat 403
- Halaman, akun, peramban, lebar, mode: `/login` -> `/staf`, `wali` setelah `admin` keluar, Chromium, 360 px, terang
- Langkah:
  1. Masuk sebagai `admin` (masuk ke `/staf`), lalu keluar melalui menu pengguna.
  2. Tekan tombol Kembali (Back) di peramban sehingga sempat mencoba membuka `/staf` dan diarahkan kembali ke `/login`.
  3. Di peramban yang sama, masuk sebagai `wali`.
- Harapan: Sesuai skenario A1 (`docs/skenario-uji.md`), akun `wali` masuk ke `/portal`, bukan ke panel staf.
- Yang terjadi: Setelah berhasil masuk, `wali` diarahkan ke `url.intended` lama (`/staf`) dan langsung melihat halaman **Galat 403 — Akses ditolak**.
- Bukti: `layar/UA1-portal-wali-360.png`
- Saran: Sebelum mengarahkan ke `url.intended` pada `Login::masuk`, periksa apakah URL tujuan itu sesuai dengan panel yang boleh diakses akun tersebut (staf `/staf` vs wali `/portal`), jika tidak cocok arahkan langsung ke `SesiAkun::halamanAwal($akun)`.

### T14 · Bug · Berat · Membuka aksi "Bayar Tagihan" di halaman Saldo Tabungan memicu galat 500
- Halaman, akun, peramban, lebar, mode: `/staf/tabungan/saldo` (aksi baris **Bayar Tagihan**), `bendahara` / `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Masuk sebagai `bendahara` atau `admin`, buka `/staf/tabungan/saldo`.
  2. Pada salah satu murid yang memiliki saldo tabungan dan tagihan belum lunas, klik menu aksi lalu pilih **Bayar Tagihan**.
- Harapan: Jendela dialog **Bayar Tagihan** terbuka dan menampilkan daftar pilihan tagihan anak yang dapat dibayar dari tabungan.
- Yang terjadi: Permintaan Livewire gagal dengan galat server 500 (`Attempted to lazy load [murid] on model [App\Models\Keuangan\Tagihan] but lazy loading is disabled`) saat menyusun label pilihan tagihan di `SaldoTabunganResource::aksiBayarTagihan()`.
- Bukti: `layar/F-tabungan.png` (dan tercatat di `storage/logs/laravel.log` pada baris 41155)
- Saran: Muat relasi `murid` (eager load `->with(['jenisTagihan', 'murid'])`) pada query tagihan di `SaldoTabunganResource::aksiBayarTagihan()`.

### T15 · Tampilan · Ringan · Kuitansi PDF dengan 6 baris tagihan memecah blok tanda tangan ke halaman kedua sendirian
- Halaman, akun, peramban, lebar, mode: `/kuitansi/59` (`KW-2026-00050`), `bendahara`, PDF cetak (A5 lanskap)
- Langkah:
  1. Masuk sebagai `bendahara` dan unduh kuitansi pembayaran dengan 6 baris tagihan (`/kuitansi/59`, Maryam Husna Halim, SPP Juli–Desember 2026 Rp960.000).
  2. Buka berkas PDF hasil unduhan.
- Harapan: Seluruh isi kuitansi beserta blok tanda tangan Bendahara muat rapi dalam 1 halaman, atau jika terpaksa 2 halaman, tidak meninggalkan blok tanda tangan sendirian tanpa rincian di halaman kedua.
- Yang terjadi: Seluruh 6 baris tagihan, total, dan Terbilang muat di halaman 1, tetapi baris footer `"Dicetak dari TELAGA..."` dan blok tanda tangan `"Kota Contoh, 13/12/2026 / Bendahara / Bendahara Contoh"` terdorong sendirian ke halaman 2.
- Bukti: `unduhan/kuitansi-banyak-59.pdf`, `lembar/D-kuitansi-banyak.png`
- Saran: Perkecil jarak vertikal (padding baris tabel / margin atas blok tanda tangan) atau atur `page-break-inside: avoid` pada blok tanda tangan bersama baris total agar kuitansi 6–8 item tetap muat 1 halaman penuh.

### T16 · Bug · Sedang · Menyimpan form Tambah Murid dari tab selain Identitas gagal diam-diam akibat validasi HTML5 pada tab tersembunyi
- Halaman, akun, peramban, lebar, mode: `/staf/murid/tambah?tab=alamat%3A%3Adata%3A%3Atab`, `operator` / `admin`, Chromium, 1366 px, terang
- Langkah:
  1. Buka `/staf/murid/tambah`, pindah ke tab **Alamat** tanpa mengisi kolom wajib di tab **Identitas**.
  2. Klik tombol **Simpan** / **Buat**.
- Harapan: Aplikasi menampilkan pesan validasi atau memindahkan fokus ke tab **Identitas** yang memiliki isian wajib kosong.
- Yang terjadi: Peramban memblokir pengiriman formulir secara diam-diam tanpa pesan di layar dan mencatat galat konsol `An invalid form control with name='' is not focusable.` (muncul 23 kali di jejak).
- Bukti: `app/Filament/Resources/Kesiswaan/Murid/MuridResource.php:1`
- Saran: Tambahkan `novalidate` pada form multi-tab Filament (atau nonaktifkan atribut `required` HTML5 pada tab tersembunyi) agar validasi server Filament menampilkan pesan galat dan menandai tab yang bermasalah.

### T17 · Bug · Berat · Tab Riwayat Kelas di detail murid crash 500 `LazyLoadingViolationException` (`PenempatanKelas::$murid`)
- Halaman, akun, peramban, lebar, mode: `/staf/murid/1` (tab **Riwayat Kelas**), `admin`, Chromium, semua lebar (1366/768/360 px), terang & gelap
- Langkah:
  1. Masuk sebagai `admin`, buka detail murid `/staf/murid/1` (Aisyah Putri Contoh).
  2. Klik tab **Riwayat Kelas**.
- Harapan: Tabel riwayat penempatan kelas murid tampil normal beserta tombol aksi hapus penempatan bila memenuhi syarat.
- Yang terjadi: Livewire mengembalikan HTTP 500 `Illuminate\Database\LazyLoadingViolationException: Attempted to lazy load [murid] on model [App\Models\Kesiswaan\PenempatanKelas] but lazy loading is disabled.` pada `app/Filament/Resources/Kesiswaan/Murid/RelationManagers/PenempatanRelationManager.php:65` (closure `DeleteAction::visible()`). Halaman gagal menampilkan isi tab di semua lebar dan mode.
- Bukti: `lembar/G-staf-murid-1-7.png`, `app/Filament/Resources/Kesiswaan/Murid/RelationManagers/PenempatanRelationManager.php:65`
- Saran: Tambahkan eager loading `->modifyQueryUsing(fn ($query) => $query->with('murid'))` pada tabel `PenempatanRelationManager` atau gunakan `$this->getOwnerRecord()` alih-alih `$record->murid` pada `visible()`.

### T18 · Tampilan · Sedang · Judul panjang tanpa spasi di pembuka halaman depan `/` meluber menabrak ilustrasi dan terpotong di tepi layar ponsel
- Halaman, akun, peramban, lebar, mode: `/`, tanpa masuk, Chromium, 1366 px / 768 px / 360 px, terang & gelap
- Langkah:
  1. Isi judul pembuka halaman depan melalui panel staf (atau data panjang tanpa spasi `AAAAAA...`).
  2. Buka `/` sebagai tamu pada lebar PC `1366 px`, tablet `768 px`, dan ponsel `360 px` mode terang maupun gelap.
- Harapan: Teks judul panjang tanpa spasi mematahkan baris (`overflow-wrap: anywhere` / `break-words`) di dalam kolom teks pembuka tanpa menimpa ilustrasi gerbang atau meluber ke luar batas layar.
- Yang terjadi: Teks judul `"AAAAAAAAAAAA..."` meluber ke kanan melewati kolom teks sehingga menabrak di belakang ilustrasi gerbang sekolah (PC `1366 px` dan tablet `768 px`) dan terpotong di tepi kanan pada layar ponsel `360 px`.
- Bukti: `lembar/G-landing.png`
- Saran: Tambahkan `min-width: 0` pada wadah kolom teks pembuka serta `overflow-wrap: anywhere` pada elemen judul di komponen `pembuka.blade.php` / `kata-berganti.blade.php`.

### T19 · Bug · Berat · Halaman Persetujuan Rapor crash 500 `LazyLoadingViolationException` (`Kelas::$tahunAjaran`) saat menampilkan baris rapor Terbit
- Halaman, akun, peramban, lebar, mode: `/staf/persetujuan-rapor`, `kepala`, Chromium, 1366 px, terang & gelap
- Langkah:
  1. Masuk sebagai `kepala`, buka `/staf/persetujuan-rapor` (saringan bawaan `Status: Diajukan`).
  2. Hapus/ubah saringan `Status` sehingga baris rapor berstatus `Terbit` ikut dimuat.
- Harapan: Tabel menampilkan seluruh rapor `Terbit` beserta tombol aksi **Buka Revisi** secara normal.
- Yang terjadi: Livewire mengembalikan HTTP 500 `Illuminate\Database\LazyLoadingViolationException: Attempted to lazy load [tahunAjaran] on model [App\Models\Kesiswaan\Kelas] but lazy loading is disabled.` pada `app/Filament/Pages/Rapor/PersetujuanRapor.php:242` (closure `aksiBukaRevisi::visible()` memanggil `$record->kelas->tahunAjaran->terkunci()` sementara kueri baris 105 hanya memuat `->with(['murid', 'kelas', 'semester.tahunAjaran'])` tanpa `'kelas.tahunAjaran'`). Akibatnya aksi **Buka Revisi** tidak dapat dibuka atau diuji pada baris `Terbit`.
- Bukti: `app/Filament/Pages/Rapor/PersetujuanRapor.php:105`, `app/Filament/Pages/Rapor/PersetujuanRapor.php:242`
- Saran: Tambahkan `'kelas.tahunAjaran'` ke dalam `->with([...])` pada `app/Filament/Pages/Rapor/PersetujuanRapor.php:105` (atau gunakan `$record->semester->tahunAjaran`).

## Penilaian tampilan dan kemudahan pakai

Secara keseluruhan tampilan TELAGA (halaman publik, panel staf Filament 5, dan portal wali Livewire 4) terasa rapi, hangat, dan ramah bagi pengguna sekolah. Palet warna hijau-krem konsisten antara halaman depan, panel staf, dan portal wali, dengan tata letak kartu beranda yang terfokus pada pekerjaan menunggu per peran.

- **Kelebihan:**
  - Portal wali pada layar ponsel `360 px` mudah dipakai satu tangan: kartu tagihan, tombol unggah bukti transfer, dan absensi kelas (`Hadir`/`Sakit`/`Izin`/`Alpa` dengan bawaan Hadir) sangat jelas dan responsif.
  - Tabel dan filter tab (pil status dengan jumlah) di panel staf membantu staf langsung menyaring bukti Menunggu verifikasi, pendaftaran PPDB, atau pengajuan keringanan tanpa langkah berbelit.
  - Pesan konfirmasi dan status kosong (*empty state*) di sebagian besar halaman informatif dan berbahasa Indonesia natural.
- **Hal yang perlu disempurnakan:**
  - Perbaikan galat 500 eager loading (`T14`, `T17`, `T19`) serta pengalihan `url.intended` lintas panel (`T13`) dan tab tersembunyi validasi HTML5 (`T16`).
  - Konsistensi penulisan judul/label (T1, T2, T3) dan sisa istilah bahasa Inggris seperti `"Login"`, `"Login Terakhir"`, `"kaki dashboard"`, `"All Rights Reserved."`, serta dialog sesi habis Livewire (`T4`, `T12`).
  - Konsistensi awalan breadcrumb `"Beranda /"` pada beberapa halaman staf (`T5`), pembungkusan teks judul panjang tanpa spasi di `/` (`T18`), serta penanganan gulir mendatar `+12 px` pada `/portal/tagihan` di lebar sempit `320 px` (`T9`).
  - Umpan balik validasi pada `/portal/akun` agar panel keamanan tidak menutup saat validasi gagal (`T11`), serta pesan khusus pada `/login` untuk akun berstatus Belum aktif (`T10`).
  - Kontras warna pada 4 judul kartu beranda publik dan lencana angka `.telaga-dt-pil-jumlah` agar memenuhi WCAG AA (`T8`), serta pengecilan margin tanda tangan kuitansi PDF 6 baris (`T15`).

## Kalimat yang perlu diperbaiki

| Tempat | Sekarang | Usulan |
|---|---|---|
| `/login` (judul kartu) | `Login` | `Masuk` |
| `/staf/akun-wali`, `/staf/akun-staf`, `/staf/pegawai/{id}` (kolom/label waktu masuk) | `Login Terakhir` | `Terakhir Masuk` |
| `/aktivasi/{token}` (judul kartu) | `Aktifkan akun` | `Aktifkan Akun` |
| `/aktivasi/{token}` (tautan tidak berlaku) | `...di halaman login.` | `...di halaman masuk.` |
| `/staf/profil` (dialog Ganti Kata Sandi) | `Kata sandi lama`, `Kata sandi baru`, `Ulangi kata sandi baru` | `Kata Sandi Lama`, `Kata Sandi Baru`, `Ulangi Kata Sandi Baru` |
| `/staf/pengaturan` (teks bantuan Kepanjangan Nama Aplikasi) | `Tampil di halaman masuk dan kaki dashboard.` | `Tampil di halaman masuk dan kaki panel.` |
| Kaki panel staf (`/staf/*`) dan formulir PPDB | `...All Rights Reserved.` | Hapus atau ganti menjadi `Hak cipta dilindungi.` |
| Dialog sesi habis Livewire (`/staf/pengaturan` dsb.) | `This page has expired. Would you like to refresh the page?` | `Sesi Anda telah berakhir. Silakan muat ulang halaman untuk masuk kembali.` |

## Keraguan aturan

1. **Pesan masuk akun berstatus Belum aktif (T10):** Pada `docs/alur-dan-aturan.md` bagian 3 dan skenario A3 disebutkan bahwa akun yang belum diaktifkan harus ditolak dengan pesan yang menjelaskan sebab dan langkah berikutnya. Saat ini di `/login`, akun `Belum aktif` (`wali.ibu`) hanya menerima pesan umum `"Email/username atau kata sandi salah."` karena pemeriksaan kata sandi dijalankan lebih dahulu sebelum pemeriksaan status aktif. Perlu dikonfirmasi apakah hal ini disengaja demi keamanan (menghindari enumerasi akun) atau memang seharusnya menampilkan pesan status belum aktif seperti halnya akun Nonaktif.
2. **Arah `url.intended` lintas panel setelah keluar (T13):** Ketika staf keluar lalu tombol Kembali ditekan dan pengguna berikutnya masuk sebagai wali di peramban yang sama, Laravel mengarahkan ke `url.intended` (`/staf`) dan menampilkan Galat 403. Sebaiknya dikonfirmasi bahwa pengalihan `intended` dibatasi hanya ke panel yang sesuai dengan peran akun yang baru masuk.

## Cakupan (ditulis otomatis oleh penjaga uji)

Mulai 2026-12-13 11:14:36, selesai 2026-12-14 14:30:00. Jejak layar yang terekam: 2568.

| Paket | Butir | Lulus | Gagal | Dibuktikan dari kode | Terhalang |
|---|---|---|---|---|---|
| A. Akun, masuk, peran, dan log | 72 | 60 | 5 | 7 | 0 |
| B. Pengaturan dan situs sekolah | 55 | 54 | 1 | 0 | 0 |
| C. Kesiswaan | 113 | 88 | 0 | 25 | 0 |
| D. PPDB | 141 | 58 | 2 | 81 | 0 |
| E. Tagihan dan pembayaran | 106 | 28 | 0 | 78 | 0 |
| F. Kas, tabungan, tutup buku | 96 | 17 | 0 | 79 | 0 |
| G. Absensi murid dan pengumuman | 70 | 17 | 0 | 53 | 0 |
| H. Rapor | 109 | 19 | 0 | 90 | 0 |
| I. Pegawai dan absensi pegawai | 69 | 21 | 0 | 48 | 0 |
| J. Surat | 42 | 11 | 0 | 31 | 0 |
| K. Alur utuh lintas modul | 7 | 7 | 0 | 0 | 0 |
| L. Beranda, notifikasi, email | 54 | 14 | 0 | 40 | 0 |
| M. Hak akses dan keamanan | 75 | 62 | 0 | 13 | 0 |
| N. Unduhan dan cetakan | 67 | 66 | 1 | 0 | 0 |
| O. Kalimat dan istilah | 35 | 31 | 4 | 0 | 0 |
| S. Jadwal otomatis, log, rekonsiliasi | 396 | 379 | 4 | 4 | 9 |
| P. Tampilan semua halaman | 428 | 419 | 8 | 0 | 1 |
| Q. Aksesibilitas, papan ketik, kemudahan pakai | 14 | 13 | 1 | 0 | 0 |
| R. Akhir tahun | 7 | 7 | 0 | 0 | 0 |

Yang terhalang:

- T:Sistem/EmailGagal#kirimUlang: Tabel Email Gagal (/staf/email-gagal) berisi 0 baris sepanjang pengujian karena uji akhir memakai driver email log lokal sehingga tidak terjadi kegagalan koneksi SMTP sungguhan. Aksi Kirim Ulang hanya muncul pada baris email gagal, sehingga tombol tidak dapat ditekan di layar dan sudah diperiksa hak aksesnya lewat sapuan akses.
- T:Sistem/Pegawai#profil: Aksi Lengkapi Profil (PegawaiResource::aksiProfil()) hanya dipasang pada AkunStafResource.php:201 (/staf/akun-staf) dan tidak pernah dipasang pada tabel maupun halaman detail PegawaiResource (/staf/pegawai). Saat tombol Lengkapi Profil dijalankan di /staf/akun-staf, rekam.mjs mencatatnya sebagai Sistem/AkunStaf#profil sehingga kunci inventori T:Sistem/Pegawai#profil tidak dapat terekam di URL pegawai mana pun.
- T:Keuangan/KeringananMurid#ajukanKeringanan: Aksi AksiKeringanan::ajukan (AksiKeringanan.php:80) hanya dipasang pada KeringananRelationManager.php:52 di halaman detail murid (/staf/murid/{id}?tab=keringanan) dan tidak pernah dipasang di /staf/keringanan-murid. Aksi sudah diuji penuh (tolak kosong lalu berhasil menyimpan keringanan SPP pada murid/8) dan terekam sebagai Kesiswaan/Murid#ajukanKeringanan.
- T:Keuangan/KeringananMurid#ringankanTunggakan: Aksi AksiKeringanan::ringankanTunggakan (AksiKeringanan.php:224) hanya dipasang pada KeringananRelationManager.php:52 di halaman detail murid (/staf/murid/{id}?tab=keringanan) dan tidak pernah dipasang di /staf/keringanan-murid. Aksi sudah diuji penuh (tolak kosong lalu berhasil meringankan tunggakan murid/8) dan terekam sebagai Kesiswaan/Murid#ringankanTunggakan.
- L:email_gagal.kirim_ulang: Lingkungan uji menggunakan MAIL_MAILER=log sesuai konfigurasi alat.php siapkan sehingga pengiriman email ke log tidak pernah gagal dan tabel failed_jobs kosong (php artisan queue:failed -> No failed jobs found). Tidak ada baris EmailGagal nyata yang dapat dibuat tanpa menyisipkan baris sintetis atau mengubah .env, sehingga aksi kirimUlang tidak dapat dipicu secara alami.
- N:EmailTetapGagal: Notifikasi EmailTetapGagal dikirim oleh KirimUlangEmailGagal saat pengiriman ulang baris EmailGagal di failed_jobs kembali gagal. Karena MAIL_MAILER=log selalu sukses mencatat email dan failed_jobs kosong secara alami sepanjang pengujian, serta penguji dilarang mengubah .env atau menyuntikkan data sintetis ke database, notifikasi ini tidak dapat dipicu secara alami.
- N:AktivasiTahunAjaranBelum: Sudah menjalankan php artisan telaga:ingatkan-aktivasi-tahun-ajaran secara langsung dengan hasil 0 akun, karena tahun ajaran disiapkan 2027/2028 mulai 2027-07-08 yang berjarak lebih dari 14 hari dari tanggal uji 2026-12-14. Penguji dilarang memanipulasi jam aplikasi atau mengubah tanggal tahun ajaran untuk memaksa jendela H-14.
- N:AkunDinonaktifkan: Sudah menjalankan php artisan telaga:nonaktifkan-wali-otomatis dengan hasil Dinonaktifkan: 0, ditandai calon nonaktif: 0, karena tanggal_calon_nonaktif pada akun wali12 baru bertanggal 2026-12-13 (kurang dari masa tunggu 30 hari per tanggal uji 2026-12-14) dan penguji dilarang memanipulasi timestamp database maupun jam aplikasi.
- L:akun.nonaktifkan_otomatis: Log akun.nonaktifkan_otomatis hanya ditulis ketika perintah terjadwal php artisan telaga:nonaktifkan-wali-otomatis menonaktifkan wali yang sudah ditandai >= 30 hari. Sudah dicoba menjalankan perintah tersebut secara langsung (Dinonaktifkan: 0 karena penanda wali12 baru berumur 1 hari pada 2026-12-14), dan aturan melarang mengubah clock atau tanggal DB.
- G:mesin-staf-tabungan-impor-saldo-awal+staf-laporan-keuangan-laporan-tabungan: Gambar pengujian/uji-akhir/lembar/G-mesin-staf-tabungan-impor-saldo-awal-staf-laporan-keuangan-laporan-tabungan.png (sandi visual DT3P) sudah diperiksa seluruh 14 panelnya (Firefox/WebKit/Edge PC & ponsel, Zoom 200%, Ponsel diputar) dan tampilannya rapi tanpa cacat, tetapi nilai sidik pada sapu.json (d66db32504d4b037037c72c2378fdf5fa0ccf9d412acb31b473993be10637ae2 dari 2026-12-13T08:12:34.961Z) tidak cocok akibat sesi paralel sapu.mjs sebelumnya sehingga pencatatan lulus ditolak uji.mjs catat.

## Rencana perbaikan (Claude, 2026-12-15)
Disetujui pemilik projek 2026-12-15. Satu commit `fix:` per temuan, lengkap dengan tes. Temuan lama di `laporan-uji-total.md` (T1–T6, T8, T9) sama dengan temuan di sini dan ikut selesai bersamanya; T7 lama keliru. Keputusan T10: pesan khusus "akun belum aktif" hanya ditampilkan setelah kata sandi benar, bila salah tetap pesan umum (menghindari enumerasi akun).

Kelompok A, Sonnet medium (dikerjakan dulu):

| Temuan | Perbaikan yang direncanakan |
|---|---|
| T14 | Eager load `murid` pada query tagihan di `SaldoTabunganResource::aksiBayarTagihan()` |
| T17 | Eager load `murid` dan `kelas.tahunAjaran` di `PenempatanRelationManager` |
| T19 | Tambah `kelas.tahunAjaran` di `PersetujuanRapor.php:105` |
| T1 | `Login` jadi `Masuk`, `Aktifkan akun` jadi `Aktifkan Akun`, `halaman login` jadi `halaman masuk`, `Login Terakhir` jadi `Terakhir Masuk` |
| T2 | Judul halaman autentikasi seragam rata tengah, tanda `*` pada Ulangi Kata Sandi di Aktivasi |
| T3 | Label dialog Ganti Kata Sandi di Profil staf jadi Title Case |
| T4 | Teks bantuan `kaki dashboard` jadi `kaki panel`; `All Rights Reserved.` diganti `Hak cipta dilindungi.` |
| T5 | Breadcrumb diawali `Beranda /` di halaman staf yang belum |
| T6 | `novalidate` pada formulir PPDB (dan dialog Ubah Status murid) |
| T8 | Kontras judul kartu landing dan `.telaga-dt-pil-jumlah` mencapai 4,5:1 |
| T9 | Gulir mendatar 12 px di `/portal/tagihan` pada 320 px |
| T12 | Pesan Indonesia untuk sesi habis (status 419) di Livewire |
| T15 | Kuitansi 6 baris muat satu halaman |
| T16 | `novalidate` pada form multi-tab Tambah Murid |
| T18 | Judul panjang tanpa spasi di pembuka `/` dipatahkan |

Kelompok B, Sonnet high (menunggu pemilik projek mengganti model): T10, T11, T13.

## Status perbaikan kelompok A (Claude, Sonnet medium, 2026-12-15)
Seluruh tes (2452), Larastan, dan Pint bersih. Satu commit `fix:` per temuan atau gabungan temuan yang sama.

| Temuan | Status | Catatan |
|---|---|---|
| T14 | Diperbaiki | `PembagianTabungan::dapatDipotong()` memuat `murid`; tes memastikan relasinya termuat |
| T17 | Diperbaiki | Relasi `murid` dimuat sekaligus. Tes tidak dapat mereproduksi galatnya, jadi tes hanya menjaga relasi termuat. Dilihat lewat Playwright 2026-12-15: tab Riwayat Kelas terbuka tanpa respons 5xx |
| T19 | Diperbaiki | `kelas.tahunAjaran` ditambahkan di query; tes memeriksa relasi termuat |
| T1, T3, T4 | Sebagian | Title Case diterapkan (`Aktifkan Akun`, label Ganti Kata Sandi), `kaki dashboard` jadi `kaki panel`, dan `All Rights Reserved.` jadi `Hak cipta dilindungi.`. Tulisan `Login` dan `Login Terakhir` TIDAK diubah: `docs/notes.md` baris 36 memutuskan memakai `Login`; perubahan sempat dibuat lalu dikembalikan. Terjemahan lain menunggu keputusan pemilik projek apakah istilah Inggris dipertahankan |
| T2 | Diperbaiki | Judul halaman autentikasi rata tengah, tanda wajib pada Ulangi Kata Sandi di Aktivasi |
| T5 | Diperbaiki | Trait `DenganBerandaDiRute` dipasang di halaman rincian, ubah, impor, Pengaturan, dan Profil; tes `RuteBerandaTest` |
| T12 | Diperbaiki | `resources/js/sesi-berakhir.js` mengalihkan status 419 ke `/login?sesi=berakhir`, yang menampilkan pesan Indonesia. Belum dilihat di browser |
| T15 | Diperbaiki | Jarak kuitansi dirapatkan; tes memastikan enam baris tetap satu halaman |
| T18 | Diperbaiki | `overflow-wrap: anywhere` pada judul pembuka. Belum dilihat di browser |
| T8 | Diperbaiki | Angka pil tab kini tanpa transparansi, judul kegiatan landing dipaksa putih. axe lewat Playwright 2026-12-15: nol pelanggaran `color-contrast` di `/` dan `/staf/murid` |
| T9 | Diperbaiki | Penyebabnya kotak angka grafik (`.grafik-tip`) yang tersembunyi tetapi melebar keluar layar. Bagian grafik portal kini `overflow-x: clip`. Playwright 320 px: selisih +12 px jadi tidak ada gulir mendatar |
| T6 | Tidak dikerjakan | Keputusan pemilik projek 2026-12-15: peringatan bawaan peramban dengan pesan Indonesia disengaja (`docs/ui-ux.md` bagian 4) |
| T16 | Diperbaiki | Direproduksi lewat Playwright: setiap isian tak valid di tab tersembunyi meng-klik tabnya sendiri sehingga tab berpindah bolak-balik. Kini hanya isian tak valid pertama yang membuka tabnya (`resources/js/validasi.js`); layar tetap di Identitas. Galat konsol `not focusable` tetap muncul sekali, itu bawaan peramban dan tidak terlihat pengguna |

## Status perbaikan kelompok B (Claude, Sonnet high, 2026-12-15)
Satu commit `fix:` per temuan. Ketiganya sudah dilihat lewat Playwright (Chromium, 1366 px) di database lokal.

| Temuan | Status | Catatan |
|---|---|---|
| T10 | Diperbaiki | Aturan semula (pesan hanya setelah kata sandi benar) tidak dapat terpenuhi karena akun Belum aktif belum punya kata sandi. Pemilik projek memutuskan 2026-12-15: pesan khusus tampil tanpa memeriksa kata sandi (`MasukAkun::BELUM_AKTIF`), dengan risiko akun dapat dikenali diterima dan percobaan tetap dihitung dalam batas masuk. Aturannya ditulis di `docs/alur-dan-aturan.md` (Pesan di layar). Playwright: `wali.ibu` mendapat pesan baru; `wali` dengan kata sandi salah dan `tidakada` tetap mendapat pesan umum |
| T11 | Diperbaiki | Penyebabnya morph Livewire menghapus atribut `open` dialog pada setiap render ulang, bahkan saat mengetik. `x-dialog` kini memakai `wire:ignore.self`, sehingga empat dialog di `/portal/akun` (dan dialog lain yang memakai komponen itu) tetap terbuka. Pesan username ganda dihilangkan, dan galat username lama dibersihkan saat mengetik. Playwright: dialog tetap terbuka setelah mengetik dan setelah simpan gagal, galat tampil sekali |
| T13 | Diperbaiki | `SesiAkun::buangTujuanPanelStafBagiNonStaf()` membuang `url.intended` di bawah `/staf` bagi akun tanpa peran staf. Playwright: admin masuk, sesi dibuang, `/staf` dialihkan ke `/login`, lalu `wali` masuk ke `/portal` |

## Butir terhalang yang diperiksa ulang (Claude, Playwright, 2026-12-15)
Dilakukan di database lokal yang dicadangkan lebih dulu, lalu dipulihkan. Tidak ada perubahan di `.env`.

| Butir | Hasil |
|---|---|
| `T:Sistem/EmailGagal#kirimUlang`, `L:email_gagal.kirim_ulang` | Lulus. Email Lupa Kata Sandi dibuat gagal dengan SMTP salah lewat variabel proses pekerja antrean. Setelah tiga percobaan, baris muncul di `/staf/email-gagal`, tombol Kirim Ulang dan dialognya berfungsi, dan muncul "Email dikirim ulang beberapa saat lagi." |
| `N:EmailTetapGagal` | Lulus. Pengiriman ulang yang gagal lagi mengirim notifikasi `EmailTetapGagal` ke admin (lonceng menampilkan 1) |
| `N:AktivasiTahunAjaranBelum` | Lulus. Dijalankan dengan tanggal 24/06/2027 dan 09/07/2027: notifikasi masuk ke `operator` dan tampil di `/staf/notifikasi` |
| `N:AkunDinonaktifkan`, `L:akun.nonaktifkan_otomatis` | Lulus. Dengan tanggal dimajukan 31 hari, wali12 dan satu wali lain dinonaktifkan; log tampil di Log Aktivitas, dan halaman login wali12 menawarkan aktivasi ulang |
| `T:Sistem/Pegawai#profil`, `KeringananMurid#ajukanKeringanan`, `#ringankanTunggakan` | Bukan kekurangan: aksinya hanya dipasang di Akun Staf dan tab Keringanan murid, bukan di halaman yang tercantum di inventori. Sudah lulus di tempat pemasangannya |

## Cek ulang perbaikan di browser (Claude, Playwright, 2026-12-15)
Database lokal dicadangkan lalu dipulihkan (satu rapor perlu disetujui untuk menguji T19).

| Temuan | Hasil |
|---|---|
| T5 | Lulus. Rute diawali Beranda di `/staf/pengaturan`, `/staf/profil`, `/staf/impor-murid`, `/staf/murid/1`, dan `/staf/murid/tambah` |
| T8, T9, T16, T17 | Lulus (lihat status kelompok A) |
| T12 | Lulus. Sesi dihapus lalu Simpan ditekan: tanpa dialog bawaan peramban, diarahkan ke `/login?sesi=berakhir`, pesan Indonesia tampil |
| T14 | Lulus. Dialog Bayar Tagihan Ahmad Fauzan Santoso terbuka dan memuat dua pilihan tagihan, tanpa 5xx |
| T15 | Lulus. `/kuitansi/59` (6 baris) kini 1 halaman |
| T18 | Lulus. Judul 90 huruf tanpa spasi di 1366, 768, dan 360 px: tidak ada gulir mendatar dan di layar lebar judul berhenti sebelum ilustrasi |
| T19 | Lulus. Rapor disetujui lewat UI, lalu saringan Status dihapus: 11 baris termasuk 2 Terbit, tanpa 5xx, dan menu baris Terbit memuat Buka Revisi |

## Temuan tambahan dari penyusunan skrip uji akhir (bukan dari Gemini, 2026-12-15)
Lima poin ini dicatat Claude saat menyusun skrip uji dan tidak ada di laporan Gemini. Semuanya terbukti masih ada, lalu diperbaiki dan dilihat lewat Playwright.

| Poin | Hasil |
|---|---|
| Tombol unduh dan tambah hilang di ponsel Firefox dan WebKit (halaman Murid) | Terbukti di 390 px. Penyebab: lebar bawaan isian cari yang tertutup ikut dihitung di grup alat sehingga grup melebar dan tombol terdorong keluar layar. Kotak cari tertutup kini berlebar tetap. Setelah itu Firefox dan WebKit sama dengan Chromium, dan kotak cari tetap terbuka |
| Excel "Unduh tabel ini" kolomnya sempit | Kolom kini selebar isi terpanjang (8 sampai 60 karakter); tes `ExcelTanpaRumusTest` |
| "Landing page" tersisa di Isi Halaman | Teks foto pembuka diganti "Situs tampil tanpa foto pembuka." |
| Tombol Pratinjau menutupi footer di ponsel | Halaman diberi ruang tambahan di bawah; footer tampak utuh |
| Salah ketik "menerimang" di Setoran Tabungan | Jadi "menerimanya" |

Tes penuh setelah kelompok B: 2460 tes, 2459 lulus; satu tes gagal (`TabFormulirHalamanTest`, mencocokkan `\n` padahal berkas di Windows berakhir baris `\r\n`) sudah dibuat tidak bergantung pada akhir baris dan lulus. Larastan dan Pint bersih.

## Butir "dibuktikan dari kode" dijalankan lewat layar: alur uang (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan. Dari 157 butir aturan bagian 6 (Tagihan dan pembayaran, 78) dan bagian 7 (Kas, tabungan, tutup buku, 79) yang hanya dibuktikan dari kode, yang berupa perilaku (bukan sekadar isi tabel) dijalankan di browser sebagai peran aslinya, lalu hasilnya dicocokkan dengan database, kas, log, dan portal wali. Database lokal dicadangkan lebih dulu (`pengujian/lanjutan/sebelum.sql`) dan dipulihkan sesudahnya (jumlah baris cocok dengan sebelum uji); `MAIL_MAILER` dialihkan ke `log` selama uji dan dikembalikan ke `smtp`; pekerja antrean tidak dinyalakan; berkas unggahan uji dihapus. Skrip ada di `pengujian/lanjutan/` (tidak masuk git).

| Kelompok | Butir aturan | Hasil |
|---|---|---|
| Jenis tagihan bawaan dan SPP otomatis | 6.01 sampai 6.09, 6.14 | Lulus. Tujuh jenis bawaan cocok dengan tabel di alur; `telaga:buat-spp` dijalankan dua kali tanpa menambah tagihan |
| Catat pembayaran (tunai) | 6.54, 6.63, 6.35, 6.66, 6.68, 6.69, 7.14, 7.20, 7.22 | Lulus. Langsung Sah dengan kuitansi PDF; dua tagihan satu pembayaran; jumlah melebihi sisa dan bayar kurang untuk tagihan tak boleh dicicil ditolak; kas masuk di akun tunai dengan kategori sesuai jenis |
| Pembatalan pembayaran | 6.65, 6.71, 6.73, 7.64, 7.65 | Lulus. Tanpa alasan tidak jalan; data asli tetap, tagihan terbuka lagi, kas mendapat baris pembalik, tercatat di log, tidak dapat dibatalkan dua kali |
| Keringanan satu tagihan, batal tagihan | 6.36, 6.38, 6.48, 6.49 | Lulus. Nominal sama, lebih besar, atau nol ditolak; alasan wajib; nilai lama dan baru di log; tagihan Lunas tanpa aksi Batalkan atau Keringanan |
| Ringankan Tunggakan | 6.50, 6.51 | Lulus. Sisa Rp960.000 menjadi Rp400.000: tiga tagihan terbaru dibatalkan, satu menjadi Rp80.000, total tunggakan di Rekap Tunggakan ikut turun |
| Keringanan murid (ajukan, setujui, tolak, ganti, cabut) | 6.39, 6.42, 6.43, 6.45, 6.47 | Lulus. Persen 0, 100, dan 101 ditolak; Bendahara tidak dapat menyetujui sendiri; Kepala RA menolak wajib catatan; setujui langsung menyesuaikan SPP Desember (Rp160.000 menjadi Rp112.000); pengajuan baru menggantikan yang lama; pencabutan wajib alasan dan berlaku sampai bulan berjalan; wali melihat "Keringanan 30% · dari Rp160.000" tanpa kategori dan alasan |
| Bukti transfer wali dan verifikasi | 6.53, 6.62, 6.63, 6.64, 6.67, 6.70, 7.22 | Lulus. Nominal 0, tanggal masa depan, `palsu.jpg`, dan `besar.jpg` ditolak; bukti jadi Menunggu verifikasi tanpa kuitansi dan tanpa mengurangi tagihan; staf mendapat notifikasi; tagihan yang sudah punya bukti menunggu tidak dapat dicentang lagi; tolak wajib alasan dan wali dikabari; Sahkan masuk ke rekening pilihan wali; dua jendela (Bendahara dan Admin) menekan Sahkan bersamaan: satu berlaku, kuitansi satu, kas satu; Sahkan lalu Tolak: yang kedua gagal |
| Pengembalian uang | 6.72, 6.73, 7.26, 7.64, 7.65 | Lulus. Melebihi yang dibayar ditolak; terbayar tagihan berkurang; kas keluar berkategori "Pengembalian Uang" (tidak muncul di pilihan kategori manual); pembatalan wajib alasan dan mengembalikan terbayar |
| Bayar dari tabungan, tarik tunai | 6.55, 7.34, 7.47, 7.48, 7.50, 7.55, 7.57, 7.64 sampai 7.66 | Lulus. Saldo kurang untuk tagihan tak boleh dicicil ditolak dengan pesan jelas; Sah dengan kuitansi; kas mencatat titipan keluar dan uang masuk senilai sama di akun yang sama; tarik melebihi saldo ditolak, di luar bulan pembagian wajib keterangan; pembatalan penarikan dan pembayaran dari tabungan mengembalikan saldo |
| Setoran tabungan | 7.36 sampai 7.45, 7.41, 7.42, 7.67 | Lulus. Wali kelas mencatat setoran 3 anak di 360 px (kosong dan minus tidak membuat apa-apa), status Dicatat dan saldo belum bertambah; guru pendamping hanya melihat "Anda tidak sedang menjadi wali kelas"; Bendahara menerima dengan satu nominal berbeda: keterangan wajib, nominal dicatat dan diterima sama-sama tersimpan, saldo bertambah sesuai yang diterima, kas hanya titipan masuk (bukan pemasukan); setoran Diterima dapat dibatalkan, dan ditolak bila saldo anak akan minus; setoran langsung langsung Diterima |
| Tagihan massal dan bayar massal dari tabungan | 6.27, 7.49, 7.53, 7.54 | Lulus. Biaya kegiatan kelas A1 menjadi 11 tagihan; bayar dari tabungan melunasi 6 anak bersaldo cukup, 5 anak dilewati dan dilaporkan satu per satu dengan saldonya; kas mencatat Biaya Kegiatan Rp300.000 sebagai uang masuk |
| Pembagian akhir tahun | 7.60, 7.62, 7.63 | Lulus. Usulan potongan memakai tunggakan paling lama (SPP Oktober Rp160.000 dari saldo Rp257.000); Serahkan mencatat pembayaran dari tabungan Rp160.000 dan penarikan Rp97.000, saldo nol, baris hilang dari daftar |
| Impor tunggakan | 6.75 sampai 6.77 | Lulus. Tujuh baris campuran menghasilkan 9 kesalahan yang tepat (SPP Desember setelah tanggal mulai, jenis sekali tanpa jatuh tempo, murid tidak dikenal, ganda, nominal teks, sudah ada di sistem); berkas benar tersimpan sebagai tagihan saldo awal tanpa notifikasi dan tanpa baris kas |
| Akun kas, catatan kas, pindah dana | 7.02, 7.07, 7.12, 7.17, 7.18, 7.19, 7.21 | Lulus. Uang keluar melebihi saldo dan sebelum tanggal saldo awal ditolak; akun bersaldo dan akun bawaan tidak dapat dinonaktifkan, yang bersaldo nol dapat; akun yang sudah punya transaksi tidak dapat dihapus; pindah dana ke akun sama atau melebihi saldo ditolak dan tercatat satu baris `pindah` |
| Tutup buku | 7.69 sampai 7.74 | Lulus. November ditutup (Desember tidak ditawarkan); catatan bertanggal November ditolak; pembatalan pembayaran bertanggal November tetap bisa dengan baris pembalik bertanggal hari ini; Bendahara tidak punya aksi buka kembali, Admin membukanya dan tercatat di log |
| Laporan Kas | 7.35, 7.76 | Lulus. Saldo awal + masuk − keluar + titipan masuk − titipan keluar = saldo akhir (Rp31.389.000); uang milik sekolah = total saldo akun − total saldo tabungan |

Temuan:
- **U1 (UX, diperbaiki)**: Catat Pembayaran dengan jumlah kurang dari sisa tagihan yang tidak boleh dicicil (contoh Rp100.000 untuk SPP Rp160.000) menampilkan "Pembagian belum diisi." padahal penyebabnya tagihan tidak boleh dicicil (usulan otomatis mengosongkan bagiannya). Pesan kini "<tagihan> tidak boleh dicicil, jadi jumlah bayarnya harus Rp160.000." (`PembagianPembayaran::periksa`, tes di `PembayaranTest::test_pembagian_yang_salah_ditolak`).
- **U2 (kecil, diperbaiki)**: Unggah Bukti Transfer di portal dengan jumlah 0 menampilkan dua pesan untuk satu sebab ("Nominal minimal Rp 1." dan "Jumlah bayar minimal Rp1.") dengan penulisan "Rp 1" dan "Rp1" yang berbeda. Kini awalan ditulis "Rp1" di komponen `x-isian.nominal` dan pesan server disembunyikan selagi pesan peramban tampil, sehingga hanya satu pesan yang terlihat (dilihat lewat Playwright; tes di `KomponenTest`).
- **U3 (keputusan pemilik projek 2026-12-15, selesai)**: Kepala RA melihat aksi Tarik Pengajuan pada pengajuan keringanan yang diajukan Bendahara. Ini sesuai `KeringananMuridPolicy::tarik` (pemegang izin persetujuan boleh menarik), tetapi alur bagian Keringanan hanya menyebut pengaju; kalimat di alur bagian Keringanan kini menyebut "Pengaju (Bendahara atau Operator) ... begitu juga Kepala RA".
- **U4 (diperbaiki)**: Pengajuan keringanan pengganti dengan bulan mulai sama dengan yang lama membuat yang lama berakhir dengan `berlaku_sampai` November 2026 padahal mulainya Desember 2026 (tidak pernah berlaku sehari pun di data). Perilaku sesuai aturan "sampai bulan sebelum bulan mulai yang baru"; kolom Masa Berlaku yang tadinya menampilkan "Desember 2026 – November 2026" kini menampilkan "Digantikan sebelum berlaku" (`KeringananMurid::masaBerlaku()`, tes di `KeringananMuridTest`).

Belum diperiksa lewat layar (tetap "dibuktikan dari kode"): bagian yang bergantung tanggal sistem atau data khusus: SPP otomatis bulan baru dan SPP susulan (6.15 sampai 6.21, 6.44), Daftar Ulang (6.22 sampai 6.26), keringanan Biaya Masuk calon murid dan pembulatan ke uang pangkal (6.40, 6.41; data uji tidak punya tagihan biaya penerimaan, jadi dikerjakan bersama PPDB), Pembayaran Lama formulir kertas (6.56 sampai 6.61, bersama PPDB), impor saldo awal tabungan (7.31), serta bulan pembagian Mei (7.59). Rapor dan PPDB belum dikerjakan dalam putaran ini. (Semuanya sudah dikerjakan sesudahnya pada hari yang sama; lihat bagian Rapor, PPDB, dan uang yang bergantung tanggal sistem di bawah.)

## Butir "dibuktikan dari kode" dijalankan lewat layar: Rapor (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan, bagian Rapor (9.01 sampai 9.90). Database lokal dicadangkan lebih dulu (`pengujian/lanjutan/sebelum-rapor.sql`) lalu dipulihkan sesudahnya; `MAIL_MAILER` tidak diubah di `.env` (pekerja antrean dan `telaga:kabari-rapor` dijalankan dengan `MAIL_MAILER=log` sebagai variabel proses), berkas unggahan uji dihapus. Skrip ada di `pengujian/rapor/` (tidak masuk git). Peran yang dipakai: guru (wali kelas A1), guru2 (guru pendamping dan Guru Qiraati A1), gurua2, gurub1, operator, admin, kepala, dan wali.

| Kelompok | Butir | Hasil |
|---|---|---|
| Pengukuran tumbuh kembang | 9.33 sampai 9.39, 9.41, 9.43 | Lulus. Catat dari halaman kelas; satu catatan per anak per bulan (catat ulang mengubah baris yang sama); keterangan dihitung sistem menurut umur (57 bulan: Normal, lalu 80 cm/9 kg/44 cm menjadi Sangat pendek, Sangat kurang, Mikrosefali), guru boleh mengubahnya dan hitungan sistem tetap tersimpan; murid 71 bulan: TB/BB tetap dihitung (WHO 2007), lingkar kepala "di luar tabel, pilih keterangannya" dan tidak tersimpan sebelum dipilih; tanpa pengukuran rapor tidak dapat diajukan; saat tahun ajaran Selesai tombol Catat tidak ada |
| Template dan daftar isian | 9.01, 9.03, 9.04, 9.16 sampai 9.20 | Lulus. Template 2026/2027: bagian A, B, C dengan 6+7+7 butir; Daftar Isian 16 baris (5 aspek Panca Cinta, 3 predikat, 8 dimensi); tahun 2027/2028 sudah punya salinannya; operator menambah bagian D (kode otomatis), bagian berbutir tidak dapat dihapus (pesan jelas), bagian kosong dapat dihapus, bagian bertambah sampai Z (26) dan ke-27 ditolak; guru mendapat 403 di semua halaman pengaturan rapor |
| Mengisi dan mengajukan | 9.02, 9.21 sampai 9.28, 9.46, 9.47 | Lulus. Draf dibuat otomatis saat guru membuka Pengisian Rapor; empat tingkat BB/MB/BSH/BSB tersimpan dan tercetak lengkap; predikat dan deskripsi Panca Cinta; refleksi kosong menahan pengajuan padahal sisanya lengkap (36 dari 37); lampiran per dimensi; guru pendamping dapat mengisi dan menyimpan tetapi tidak punya tombol Ajukan; hari Belum diisi menahan pengajuan dengan pesan "Absensi: 1 hari Belum diisi sampai 12/12/2026"; kokurikuler diisi sekali per kelas, uraian kelas lain tidak muncul sebagai sumber salin bagi guru kelas lain, dan dapat disalin dari semester lain |
| Foto lampiran | 9.28 sampai 9.32 | Lulus. Berkas palsu ditolak peramban; foto 3000x2600 (6,4 MB) menjadi 520 KB; satu foto dipakai di dua dimensi dan dua anak dan hanya disimpan sekali; dimensi tanpa foto tercetak dengan kotak kosong; foto yang dipakai rapor Terbit tidak dapat dihapus, foto yang belum dipakai dapat |
| Persetujuan, terbit, revisi | 9.22, 9.48 sampai 9.59 | Lulus. Diajukan terkunci bagi guru; Kembalikan tanpa catatan ditolak, dengan catatan rapor bisa diubah dan diajukan ulang; Setujui ditolak bila tanggal pembagian belum diatur, penanda tangan belum diatur, atau sebelum batas tanggal kehadiran (pesan berbeda tiap sebab); Setujui Terpilih menerbitkan dua rapor; Terbit terkunci, isinya tidak berubah walau butir template dan absensi diubah sesudahnya (hash isi sama); Buka Revisi wajib alasan, menghasilkan versi 2 Draf dengan versi 1 tetap Terbit, tercatat di log (`rapor.buka_revisi`), tidak tersedia di tahun ajaran Selesai |
| Wali | 9.42, 9.45, 9.57, 9.60 sampai 9.62 | Lulus. Sebelum tanggal pembagian wali melihat "Belum ada rapor"; mulai tanggal itu muncul dan dapat diunduh walau anak menunggak Rp1.010.000; selama revisi berjalan wali tetap melihat versi 1, setelah versi 2 terbit melihat versi terbaru ("(diperbarui)") dan PDF-nya memuat isi baru; `telaga:kabari-rapor` menandai rapor Terbit dikabarkan, membuat notifikasi dan email antrean; rapor revisi yang terbit sesudah tanggal pembagian langsung dikabarkan; bagian Tumbuh Kembang tampil; kehadiran di PDF (4 sakit, 2 izin, 2 tanpa keterangan) sama dengan absensi |
| Murid pindah kelas, keluar | 9.67, 9.68 | Lulus. Draf murid yang pindah ke A2 ikut berpindah saat guru A2 membuka halamannya (tercatat di log) dan hilang dari daftar A1; murid yang keluar sebelum batas tanggal kehadiran tidak dibuatkan rapor |
| PDF | 9.05 sampai 9.15, 9.63 sampai 9.66 | Lulus. PDF 9 halaman memuat kepala, bagian A sampai C, kokurikuler, Panca Cinta, refleksi guru dan garis kosong refleksi orang tua, presensi dan pengukuran ("104 cm/Normal"), pengesahan (tempat, tanggal pembagian saat terbit, wali kelas, Kepala RA tanpa NUPTK dan tanpa gambar tanda tangan), lampiran 8 dimensi; PDF satu kelas lewat antrean `cetak` memuat 9 murid (265 halaman) dan draf bertanda pratinjau |
| Rapor hafalan | 9.69 sampai 9.77 | Lulus. Guru Qiraati mengisi 40 butir A sampai D, baris Qiraati ("Jilid 2. Hal 8.") dan catatan; tanpa Qiraati atau tanpa catatan tidak dapat diajukan; guru yang bukan Qiraati hanya dapat melihat; Kepala RA menyetujui di Persetujuan Hafalan; wali melihat rapor utama dan hafalan; PDF berkop logo RA dan logo Qiroati |
| Pengaturan rapor | 9.11, 9.44 | Lulus. "Refleksi Guru Bawaan" di Pengaturan (tab Hari Sekolah dan Rapor) langsung terisi di draf baru; Jadwal Rapor mengubah dan mengosongkan batas tanggal kehadiran |
| Pemeriksaan kesehatan, golongan darah | 9.83, 9.84 | Lulus. Tujuh isian Baik/Cukup/Kurang dan catatan; simpan ulang memperbarui baris yang sama; golongan darah dari wali kelas masuk ke data murid |
| Buku induk | 9.78 sampai 9.81, 9.85, 9.86, 9.90 | Lulus. Dibuat dari halaman Buku Induk (cetak bolak-balik): 40 murid, 112 halaman, berurut NIS, murid yang keluar ikut (meninggalkan RA 31 Oktober 2026), hanya rapor Terbit yang masuk (3 rapor utama dan 1 rapor hafalan), tanpa latar hias; golongan darah B dilingkari; kesehatan, berat dan tinggi badan terakhir tercetak; ayah meninggal menjadi "Yatim"; job yang gagal (data uji salah) tampil "Buku induk gagal dibuat. Tekan Buat Ulang"; foto resmi satu per murid (foto 6,5 MB ditolak karena batas 5 MB) |
| Dokumen dan data tambahan | 9.82, 9.87 sampai 9.89 | Lulus. Tab Dokumen terlihat admin, operator, kepala, dan bendahara (dua terakhir tanpa tombol Ganti), tidak oleh guru dan guru pendamping; berkas PPDB tampil dengan asal "Formulir PPDB"; operator mengganti KK murid 8 menjadi "Unggahan setelah PPDB" tanpa mengubah berkas pendaftarannya; guru membuka alamat berkas langsung dapat 403; wali mengunggah KK dari Data Tambahan lalu kolom KK berganti "Sudah diunggah" dan hanya akta yang tersisa; saudara tiri/angkat dan ciri khusus tersimpan |

Temuan:
- **V1 (UX kecil, diperbaiki)**: Foto Kegiatan menulis "Dipakai di N rapor", padahal yang dihitung adalah jumlah baris lampiran: satu foto di dua dimensi pada rapor yang sama terhitung 2 (dan salinan versi revisi menambah). Kini dihitung per rapor yang berbeda (`FotoKegiatan::galeri()`, tes `test_galeri_menghitung_rapor_yang_memakai_foto_tanpa_menghitung_ganda`).

Catatan yang bukan temuan:
- Pengaturan dibaca dari cache selamanya; mengubah baris `pengaturan` lewat SQL tidak berlaku sebelum `cache:clear` (itu cara kerja yang dirancang, penyimpanan lewat halaman Pengaturan menghapus cache).
- No. Ijazah hanya tercetak di buku induk untuk murid berstatus Lulus (sesuai kodenya); kolom Tamat belajar belum dilihat dengan murid Lulus.
- Kode kecamatan, kabupaten/kota, dan provinsi di buku induk kosong karena identitas sekolah contoh belum memuat kode wilayah; pengisiannya dari Pengaturan tidak dijalankan.
- Pekerja antrean tidak dinyalakan terus; yang dijalankan hanya `queue:work --queue=cetak --stop-when-empty` dan `telaga:kabari-rapor`.

Belum diperiksa lewat layar (tetap "dibuktikan dari kode"): 9.12 sampai 9.14 sebagai tampilan HTML Pratinjau (yang diperiksa PDF-nya), 9.30 (mutu foto di PDF setelah dikecilkan, hanya ukuran berkas), 9.78 selain yang disebut di atas (isian "seadanya" sebelum akhir tahun), 9.79 (kode wilayah, lihat catatan), 9.80 (Tamat belajar untuk murid Lulus), dan pindah kelas tengah semester untuk rapor hafalan (9.75).

## Butir "dibuktikan dari kode" dijalankan lewat layar: PPDB (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan, bagian PPDB (5.06 sampai 5.108, keringanan Biaya Masuk 6.40 dan 6.41, Pembayaran Lama 6.56 sampai 6.61). Database lokal dipulihkan dari cadangan beberapa kali di antara kelompok; di akhir kembali ke keadaan bersih (36 pendaftaran, antrean kosong), berkas unggahan uji dihapus, `MAIL_MAILER` di `.env` tidak diubah. Nomor butir mengikuti `daftar.json` (baris alur lama), jadi dicocokkan dengan isi kalimatnya, bukan urutan kemunculan di bagian 5. Peran: operator, bendahara, kepala, admin, guru, calonwali2, calonwali6, calonwali7. Skrip ada di `pengujian/rapor/p*.mjs` (tidak masuk git).

| Kelompok | Butir | Hasil |
|---|---|---|
| Periode dan kuota | 5.06, 5.49 sampai 5.54 | Lulus. Kuota 27 ditolak ("tidak boleh di bawah kursi terisi (28)"), 28 boleh; dokumen wajib terkunci ("Terkunci karena sudah ada formulir yang dikirim"); kursi terisi di tabel (28) sama dengan Diterima + Dikirim + Perlu perbaikan; kuota penuh menampilkan peringatan di formulir wali dan tombolnya menjadi "Kirim ke Daftar Tunggu"; formulir yang dikirim saat penuh menjadi Daftar tunggu tanpa tagihan; Pilih dari Daftar Tunggu membuat tagihan biaya pendaftaran Rp100.000 dengan jatuh tempo 7 hari; Tutup periode menolak 3 pendaftar Daftar tunggu dengan alasan "Kuota penuh."; pendaftaran lewat batas bayar tampil "Lewat batas" dan dapat dibatalkan; periode kedua tidak dapat Dibuka selagi satu periode Dibuka, periode Draf boleh langsung Ditutup |
| Formulir dan validasi | 5.19, 5.22, 5.25, 5.26 | Lulus. Batas usia 2027/2028 hidup di formulir (1 Juni 2021 dan 30 Juni 2023 lolos, sehari di luar batas diberi pesan) dan ditolak lagi saat dikirim; dua isian pilihan EMIS (Kebutuhan khusus 6 pilihan, Disabilitas 8 pilihan, bawaan Tidak Ada); NIK ganda ditandai peringatan: operator melihat nama anak atau nomor pendaftaran yang memakai NIK itu, wali hanya "NIK ini sudah terdaftar di sekolah. Periksa kembali…" tanpa nama |
| Pembetulan Operator dan pendaftaran atas nama | 5.27 sampai 5.29 | Lulus. Betulkan Isian: tanpa isian berubah ditolak ("Tidak ada isian yang berubah."), tanpa alasan ditolak, dengan alasan tersimpan tanpa mengubah status, log memuat pelaku, alasan, dan nama isian tanpa nilainya, wali menerima notifikasi "Isian yang dibetulkan: tempat lahir, NIK anak. Alasan: …"; Buat Pendaftaran atas nama orang tua: email baru membuat akun belum aktif dan email aktivasi di antrean, email milik akun Aktif menautkan pendaftaran ke akun itu dan mengirim notifikasi |
| Perbaikan dan penolakan | 5.39, 5.40, 5.42 sampai 5.48 | Lulus. Minta Perbaikan wajib catatan, dokumen yang dicentang menjadi Ditolak (termasuk yang sudah Diterima), tekan kedua kali memuat catatan lama dan menambah dokumen; Tolak dan Batalkan wajib alasan; tagihan biaya pendaftaran yang belum dibayar ikut Dibatalkan, yang sudah Lunas tetap Lunas dan tanpa pengembalian; Ubah Keputusan wajib alasan, Ditolak dan Dibatalkan kembali Dikirim, Diterima kembali Dikirim dengan empat tagihan Dibatalkan dan murid Keluar "Penerimaan PPDB ditarik"; pengunduran diri setelah diterima ditolak ("Anak perlu mendaftar lagi") |
| Terima dan data tambahan | 5.55 sampai 5.67 | Lulus untuk 5.55 sampai 5.62, 5.65 (sebagian), dan 5.66. Terima ditolak selama ada dokumen belum Diterima; semua dokumen Diterima dan biaya Lunas langsung Diterima, murid Calon dibuat, akun ditautkan sebagai Wali, empat tagihan (Rp1.300.000, Rp850.000, Rp840.000, Rp160.000) dan total Rp3.250.000 tersimpan; NIK milik murid Keluar memakai ulang data murid itu (nama diperbarui dari formulir, riwayat tagihan lama tetap); NIK milik murid Aktif menahan penerimaan, pendaftaran tetap Dikirim dan operator mendapat notifikasi; banner "Lengkapi data tambahan" di beranda wali, simpan sebagian tidak menandai lengkap, setelah semua wajib terisi ditandai lengkap dan banner hilang; guru mendapat 404 untuk murid di luar kelasnya dan koordinat tidak ada di halaman publik; formulir meminta Nama Wali dan Nomor HP Wali saat ayah dan ibu sama-sama meninggal |
| Biaya penerimaan dan pengunduran diri | 5.68 sampai 5.77 | Lulus. Biaya pendaftaran Rp100.000 ditagih saat dikirim, empat tagihan saat diterima; satu pembayaran Rp3.150.000 melunasi keempat tagihan sekaligus; Keringanan Biaya Masuk 33% menurunkan keempat tagihan (871.000, 569.500, 562.800, 107.200) dan dasar persen menjadi Rp2.210.500; tagihan yang lewat jatuh tempo muncul di Rekap Tunggakan; murid yang keluar setelah Aktif tidak menimbulkan pengembalian atau baris kas dan sisa tagihan tetap; pengunduran diri Calon: potongan 30% = Rp975.000, uang pangkal menjadi Rp875.000 (total dengan biaya pendaftaran Rp975.000), tiga tagihan lain Dibatalkan, murid Keluar, persen dan nominal potongan tersimpan |
| Syarat Aktif, dispensasi, NIS | 5.78 sampai 5.86 | Lulus. Daftar Calon membagi Memenuhi Syarat (30% tepat Rp975.000), Sudah Membayar Sebagian, dan Belum membayar; Beri Dispensasi satu per satu (alasan wajib, tercatat di log) dan massal (hanya yang sudah membayar sebagian), Cabut Dispensasi wajib alasan; Buat NIS menolak selama NSM kosong dan hanya menyediakan periode yang Ditutup; setelah NSM 12 digit diisi (3 digit ditolak peramban), NIS hanya untuk yang memenuhi syarat atau berdispensasi dengan format NSM + 27 + 001, 002, dan seterusnya, dijalankan ulang tidak membuat atau mengubah NIS; aktivasi tahun ajaran 2027/2028 menampilkan ringkasan (2 menjadi Aktif, 4 dibatalkan dengan potongan, 1 tetap Calon) dan menjalankannya; Jadikan Aktif untuk Calon berdispensasi sesudahnya memberi NIS lanjutan 003 dan SPP bulan Juli |
| Pindahan | 5.87 sampai 5.96 | Lulus untuk 5.87, 5.89 sampai 5.96. Pindahan tanpa periode memberi petunjuk "Buat periode berstatus Ditutup lebih dulu"; periode 2026/2027 berstatus Ditutup menampung kuota; Kelompok B ditolak ("hanya sampai 07/09/2026") dan batas usia mengikuti 2026/2027; pindahan Kelompok A dibuat dengan akun wali baru dan jatuh tempo penerimaan yang diisi operator (31/01/2027 muncul di keempat tagihan); kuota penuh menolak pindahan baru ("Pindahan tidak punya daftar tunggu"); setelah dikirim, dibayar, dan dokumen Diterima langsung Diterima sebagai Calon dengan syarat "wajib lunas"; belum lunas tidak ada tombol Jadikan Aktif, setelah lunas Jadikan Aktif memberi NIS lanjutan NSM+26+001 dan SPP Juli sampai Desember |
| Formulir kertas | 5.97 sampai 5.106 | Lulus untuk 5.97 sampai 5.104. Dibuat pada periode Ditutup, status Draf, akun wali baru, hanya email aktivasi yang masuk antrean (tanpa email tagihan), tagihan biaya pendaftaran dibuat langsung; tiga Draf memegang kursi sehingga kuota 3 penuh dan yang ke-4 ditolak ("Formulir Kertas tidak punya daftar tunggu"); setelah dikirim, dibayar, dan Diterima keempat tagihan dibuat dengan nominal penuh |
| Pembayaran lama | 6.56 sampai 6.61 | Lulus. Tanggal bayar pada atau sesudah tanggal mulai pembukuan ditolak; sebelumnya langsung Sah, cara `saldo_awal`, tanpa nomor kuitansi, tanpa baris kas, tanpa notifikasi dan email; dibatalkan seperti biasa tanpa baris kas dan tagihan kembali Belum dibayar |
| Calon wali | 5.107, 5.108 | Lulus. Akun tanpa anak hanya melihat beranda dengan pendaftarannya, Tagihan "Belum ada tagihan murid", Rapor dan Absensi "Belum ada anak yang tertaut", dan 404 untuk halaman anak; Tambah Akun Wali dengan email akun yang sudah ada menautkan akun itu ke anak ("Email itu sudah dipakai. Akun … ditautkan ke anak.") |
| Keringanan Biaya Masuk | 6.40, 6.41 | Lulus. Diajukan Bendahara untuk murid Calon dan disetujui Kepala RA; potongan per tagihan dihitung dari nominal penuh dan nominal penuh tetap tercatat |

Temuan (semua kecil dan sudah diperbaiki dengan tes dan satu commit `fix:`):
- **P1**: tombol Ubah Keputusan tampil pada pendaftaran yang Dibatalkan karena pengunduran diri setelah diterima, padahal server menolaknya. Kini disembunyikan lewat `BukaKembaliKeputusan::dapatDibukaKembali()`.
- **P2**: judul "Batalkan Pembayaran ?" (spasi sebelum tanda tanya) untuk pembayaran tanpa nomor kuitansi, misalnya Pembayaran Lama.
- **P3**: pesan tanggal bayar Pembayaran Lama menampilkan stempel mentah ("sebelum atau sama dengan 2026-10-31 23:59:59"); kini "harus sebelum tanggal mulai pembukuan (lihat keterangan di bawah isian)".

Catatan yang bukan temuan:
- Data awal pendaftaran seeder (Dikirim, Perlu perbaikan) belum memuat isian yang kini wajib (Nomor KK, NIK ayah dan ibu, tempat dan tanggal lahir orang tua, penghasilan, mengaji, riwayat belajar, bahasa), sehingga kirim ulang dan pembetulan atas data itu meminta isian tadi dilengkapi lebih dulu. Itu perilaku yang benar, bukan galat.
- Pindahan berstatus Draf tidak menahan kursi (hanya Formulir Kertas yang menahan sejak Draf); kuota diperiksa saat pindahan dibuat dan saat dikirim, sesuai `database.md` dan `PeriodePpdb::kursiTerisi()`.
- Daftar Calon memakai saringan periode 2027/2028 secara bawaan, jadi pindahan di periode lain baru tampak setelah Hapus filter.
- Tanggal aktif murid yang dijadikan Aktif setelah aktivasi tahun ajaran terisi awal tahun ajaran (08/07/2027), bukan hari ini.

Belum diperiksa lewat layar (tetap "dibuktikan dari kode"), dan seluruhnya masih layak diuji lewat layar pada sesi berikutnya: 5.08 (keterangan "PPDB biasanya dibuka bulan Oktober": bukan aturan yang dijalankan sistem, cukup dicek apakah teksnya tampil di tempat yang seharusnya), 5.23 (isi daftar pilihan pendidikan, pekerjaan, dan penghasilan dibandingkan dengan `referensi/emis/`, dan formulir wali, Betulkan Isian, serta formulir kertas memakai daftar yang sama), 5.24 (usulan Kelompok A atau B dari usia dan Ubah Tingkat), 5.63, 5.64 (tombol Hitung Jarak dan Waktu: kunci `ORS_API_KEY` terisi di komputer ini sehingga tombol dapat ditekan sungguhan, bagian lain diuji dengan layanan yang dipalsukan: isian tidak berubah sebelum tombol ditekan, hasil dibulatkan ke rentang EMIS, label usulan, koordinat tidak masuk log; bila ORS tidak menjawab, catat sebagai batas uji), 5.67, batas 10 kali per menit pemeriksaan NIK (5.26), pengembalian kelebihan bayar dan urutannya (5.76), perubahan persen potongan di Pengaturan tidak mengubah pembatalan lama (5.77), NIS lama dipakai ulang untuk anak yang pernah bersekolah (5.82), wali melengkapi formulir pindahan sendiri (5.88), Tempatkan di kelas setelah Jadikan Aktif (5.95), periode Dibuka untuk formulir kertas dan daftar terpisah "belum dikirim wali" (5.102, 5.105), serta aturan wali menunggak (diuji pada pekerjaan sebelumnya).

## Butir "dibuktikan dari kode" dijalankan lewat layar: uang yang bergantung tanggal sistem (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan, bagian sisa uang: SPP bulan baru dan susulan (6.15 sampai 6.21, 6.44), Daftar Ulang (6.22 sampai 6.26), impor saldo awal tabungan (7.31), dan bulan pembagian (7.59). Jam sistem dimajukan lewat skrip kecil di luar projek (`pengujian/uang-tanggal/jam.php`, memasang tanggal uji pada Carbon lalu memanggil `telaga:buat-spp`; tidak masuk git), sedangkan halaman diuji lewat Playwright. Database lokal dipulihkan dari cadangan di akhir.

| Butir | Hasil |
|---|---|
| 6.15 | Lulus. SPP Desember 2026 sudah ada; menjalankan `telaga:buat-spp` dengan tanggal 2 Januari 2027 membuat Januari saja (37 tagihan). Server "mati" sampai 10 Maret 2027: satu kali jalan membuat Februari (37) dan Maret (35) sekaligus; dari 1 Juli 2027 membuat April, Mei, Juni, dan Juli |
| 6.16, 6.20 | Lulus. Murid yang keluar 10 Februari 2027 dan yang pindah 25 Februari 2027 ditagih SPP Februari penuh dan tidak ditagih Maret |
| 6.17 | Lulus. Murid Aktif yang direncanakan Lulus ke tahun ajaran 2027/2028 tetap ditagih sampai Juni 2027 dan tidak ditagih SPP Juli 2027 |
| 6.18 | Lulus. Tagihan SPP terbentuk Juli sampai Juni (12 bulan), tidak ada bulan yang dilewati |
| 6.19 | Lulus. Aktif 5 Februari 2027 mulai ditagih Januari (awal semester genap: Januari, Februari, Maret dibuat sekaligus); Aktif 15 Oktober 2026 mulai Agustus (Juli dilewati karena anak itu sudah punya SPP Juli dari biaya penerimaan) sampai Desember; dijalankan ulang tidak menggandakan |
| 6.21 | Lulus. Tidak ada murid yang punya dua SPP untuk bulan yang sama; SPP Juli 2027 milik 7 anak baru yang dibuat saat diterima tidak dibuat lagi oleh proses bulanan |
| 6.44 | Lulus. Keringanan SPP 50% berlaku mulai 1 Januari 2027 membuat SPP bulanan Januari 2027 dan sesudahnya Rp80.000 (Desember 2026 tetap Rp160.000), dan SPP susulan memakai potongan dari bulan berlakunya (Januari Rp160.000, Februari dan Maret Rp80.000, nominal penuh tercatat) |
| 6.22 sampai 6.26 | Lulus. Tagihan Massal jenis Daftar Ulang menetapkan sendiri penerimanya: 15 murid Kelompok A yang Aktif dan 1 murid Kelompok B yang direncanakan tinggal kelas (16 tagihan, Rp800.000 masing-masing); murid Kelompok A yang sudah Keluar dan murid Kelompok B lain tidak ditagih; jatuh tempo 08/07/2027 ditolak ("harus sebelum tahun ajaran 2027/2028 dimulai"), 30/06/2027 diterima; menjalankannya lagi menolak dengan "Tidak ada murid yang perlu ditagih Daftar ulang" |
| 7.31 | Lulus. Template berisi murid yang belum punya saldo awal; berkas dengan satu baris salah menampilkan "Baris 5: Saldo Awal harus angka bulat Rp1 sampai Rp999.999.999" dan tidak menyimpan apa pun; berkas benar menyimpan 2 murid (baris 0 dilewati) bertanggal mulai pembukuan 01/11/2026 tanpa baris kas baru; saldo awal yang tabungannya sudah terpakai ditolak dibatalkan ("Saldo tabungan … hanya Rp6.000, tidak cukup untuk Rp50.000"); pembatalan wajib alasan, mencatat baris pembalik, dan sesudahnya anak itu dapat diimpor ulang |
| 7.59 | Lulus dengan catatan. Di luar bulan pembagian halaman Pembagian Akhir Tahun menampilkan "Sekarang bukan bulan pembagian (Mei)", Tarik Tunai murid Aktif menampilkan peringatan dan Keterangan wajib; setelah bulan pembagian di Pengaturan diubah ke bulan berjalan keduanya hilang dan penarikan tanpa keterangan tercatat. Tanggal Mei sendiri tidak dapat dicoba lewat isian Tanggal, karena tanggal tidak boleh sesudah hari ini dan tidak boleh sebelum tanggal mulai pembukuan (01/11/2026), jadi bulan di Pengaturan diubah sebagai gantinya |

Temuan (diperbaiki dengan tes dan satu commit `fix:`):
- **U1**: pesan peramban "Wajib diisi." tertinggal pada isian yang berhenti wajib setelah halaman dirender ulang. Contoh: di Tarik Tunai murid Aktif, tekan Catat Penarikan tanpa Keterangan pada bulan biasa (ditolak), lalu ubah Tanggal ke bulan pembagian: label Keterangan tak lagi wajib, tetapi tombol tetap tertahan sampai Keterangan diketik. Penyebabnya penanda "pesan ini dipasang penangan umum" disimpan di atribut `data-pesan-umum` yang dibuang Livewire saat isian dirender ulang. Kini penandanya disimpan di `WeakSet` (`resources/js/validasi.js`). Berlaku untuk semua isian yang wajibnya bergantung isian lain.

Tidak dapat dicoba lewat layar: dua kali pembagian saldo pada bulan Mei yang sebenarnya, dan pesan bulan pembagian sesudah Mei berganti tahun; keduanya tetap dibuktikan dari kode dan tes.

## Butir "dibuktikan dari kode" dijalankan lewat layar: sisa PPDB (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan, sisa butir PPDB yang disebut di bagian PPDB di atas. Database lokal dicadangkan dulu (`pengujian/lanjutan/sebelum-ppdb2.sql`) dan dipulihkan sesudahnya (36 pendaftaran, 47 murid, 78 akun, antrean kosong, periode satu, persen potongan kembali bawaan); berkas unggahan uji dihapus, `MAIL_MAILER` di `.env` tidak diubah, pekerja antrean tidak dinyalakan, tautan aktivasi diambil dari `BuatTautanAktivasi` (setara tautan di email). Layanan OpenRouteService dipanggil sungguhan dengan kunci di `.env` dan menjawab. Skrip ada di `pengujian/rapor/s*.mjs` (tidak masuk git).

| Butir | Hasil |
|---|---|
| 5.08 | Bukan perilaku sistem. Kalimat "PPDB biasanya dibuka bulan Oktober" tidak tampil di landing page (isi PPDB di sana dibaca dari periode yang Dibuka); satu-satunya kemunculan teks serupa ("Pendaftaran dibuka setiap Oktober.") ada di halaman contoh komponen `/komponen`, yang bukan halaman pengguna. Periode dibuka dan ditutup manual lewat tombol, sesuai aturan. |
| 5.23 | Lulus. Pilihan di formulir wali (`/ppdb/formulir/{id}`), Betulkan Isian Operator (`/betulkan`), dan formulir kertas yang diisi Operator sama persis dengan EMIS (`referensi/emis/laporan.md`): Pendidikan Terakhir 11 (SD/Sederajat sampai Lainnya), Pekerjaan 18 (Tidak Bekerja sampai Lainnya), Penghasilan 10 rentang (Di bawah Rp800.000 sampai Di atas Rp20.000.000), untuk ayah dan ibu. Ketiga jalur memakai satu komponen `FormulirPendaftaran`. |
| 5.24 | Lulus. Tanggal lahir 30/06/2022 diusulkan Kelompok B, 01/07/2022 Kelompok A, 01/01/2022 Kelompok B (tersimpan di database dan tampil di judul formulir). Ubah Tingkat oleh Operator mengubah Kelompok B menjadi A dan dicatat di log dengan nilai lama dan baru; pendaftaran Ditolak tidak punya aksi itu. |
| 5.26 | Lulus. Wali dibatasi 10 pemeriksaan NIK per menit: sembilan ketikan berhasil ditambah satu pemeriksaan saat halaman dibuka (jadi 10), lalu ketikan ke-10 mendapat "Terlalu banyak pemeriksaan NIK. Tunggu sebentar, lalu ketik ulang NIK-nya."; operator mengetik 13 kali tanpa dibatasi. |
| 5.63 | Lulus. Data tambahan ditandai lengkap dan banner di beranda hilang tanpa mengisi Nomor KIP, KKS, PKH, imunisasi, dan ciri khusus (golongan darah ikut terisi oleh skrip, tidak mengubah hasil). |
| 5.64 | Lulus. Jarak dan waktu tempuh tidak berubah sebelum tombol Hitung Jarak dan Waktu ditekan; sesudahnya terisi dibulatkan ke rentang EMIS (rumah sekitar 3,6 km: kurang dari 5 km, sepeda motor 1-10 menit, jalan kaki 1-2 jam, jadi moda mengikuti transportasi) dengan pesan "terisi sebagai perkiraan", atribusi OpenStreetMap dan HeiGIT, dan pemberitahuan bahwa lokasi dikirim ke layanan peta. Titik di tengah laut menghasilkan "Jarak belum dapat dihitung otomatis. Pilih sendiri." tanpa mengubah isian, dan Simpan tetap berhasil. Log aktivitas menulis koordinat sebagai `[tersimpan]` dan `storage/logs/laravel.log` tidak memuat koordinat. |
| 5.67 | Lulus. Halaman Data Tambahan wali tidak memuat isian tanggal masuk, tingkat kelas, atau kelas; keduanya ditentukan Operator (tanggal aktif lewat Jadikan Aktif, kelas lewat Tempatkan di Kelas, lihat 5.95). |
| 5.76 | Lulus. Calon yang sudah lunas Rp3.250.000 mengundurkan diri (potongan 30% = Rp975.000, persen dan nominal tersimpan); Kembalikan Kelebihan Bendahara mengembalikan Rp2.275.000 sekaligus dengan urutan SPP Rp160.000, Mutu Pendidikan Rp840.000, Baju Seragam Rp850.000, lalu Uang Pangkal Rp425.000. Ketiga tagihan pertama menjadi Dibatalkan, uang pangkal turun ke Rp875.000 dan lunas, sehingga jumlah akhir yang menjadi biaya wali (biaya pendaftaran Rp100.000 + Rp875.000) = Rp975.000. Kas mencatat empat baris keluar senilai Rp2.275.000. |
| 5.77 | Lulus. Persen di Pengaturan diubah menjadi 50, lalu satu calon lagi mundur: potongan Rp1.625.000, uang pangkal tetap Rp1.300.000 dan baju seragam menjadi Rp225.000 (total berlaku Rp1.625.000 dengan biaya pendaftaran), mutu pendidikan dan SPP Juli Dibatalkan. Pendaftaran yang mundur lebih dulu tetap 30% dan Rp975.000 dengan tagihan tidak berubah. |
| 5.82 | Lulus. Murid Keluar bernomor NIS lama (disiapkan di database, karena data uji tidak punya murid Keluar ber-NIS) didaftarkan lagi dengan NIK yang sama: data murid itu dipakai ulang (status Calon, nama dari formulir) dan NIS lama tidak berubah; sesudah periode Ditutup, Buat NIS massal melewati anak itu ("1 anak, mulai ...27001") dan hanya memberi NIS ke calon lain yang memenuhi syarat. |
| 5.88 | Lulus. Pindahan Kelompok A dibuat Operator (akun belum aktif, periode 2026/2027 yang Ditutup); setelah wali mengaktifkan akun lewat tautan, pendaftaran muncul di menu Pendaftaran dengan tombol Lanjutkan Mengisi, wali melengkapi dan mengirimnya sendiri (nomor 2026-0001, tagihan biaya pendaftaran dibuat). |
| 5.95 | Lulus. Pindahan lunas dijadikan Aktif (NIS lanjutan NSM+26+001, SPP Agustus sampai Desember dibuat), lalu Tempatkan di Kelas ke A1 (2026/2027) berhasil dan tampil di tab Riwayat Kelas. |
| 5.102 | Lulus. Operator membuat pendaftaran formulir kertas saat periode 2027/2028 berstatus Dibuka (Draf, akun wali baru); Bendahara dan Kepala RA tidak punya tombol Buat Pendaftaran, Guru mendapat 403. |
| 5.105 | Lulus. Tab Belum Dikirim memuat hanya pendaftaran formulir kertas yang belum dikirim (tidak termasuk draf yang dibuat wali sendiri) dan tabnya bertanda jumlah. |

Temuan: tidak ada. Perbedaan yang sempat muncul berasal dari skrip uji (nomor KK dan NIK buatan skrip kurang dari 16 digit, sehingga peramban menolak; perhitungan potongan 50% yang saya tulis keliru), bukan dari sistem.

Catatan yang bukan temuan:
- Pemeriksaan NIK saat halaman formulir dibuka ikut dihitung dalam batas 10 per menit.
- Yang masih "dibuktikan dari kode": butir lain di Absensi, Pegawai, Surat, dan Beranda. Bagian PPDB tidak punya sisa kecuali yang disebut tidak dapat diuji lewat layar di bagian PPDB di atas.

## Butir "dibuktikan dari kode" dijalankan lewat layar: Absensi, Pegawai, Surat, Notifikasi, dan situs web (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan, bagian 8 sampai 13 `docs/alur-dan-aturan.md`. Database lokal dicadangkan dulu (`pengujian/lanjutan/sebelum-sisa.sql`) dan dipulihkan sesudahnya (tanpa pengumuman, surat, catatan absensi pegawai, antrean, dan pekerjaan gagal; periode PPDB Dibuka; tahun ajaran 2026/2027 Aktif). Berkas unggahan uji dihapus, `MAIL_MAILER` di `.env` tetap `smtp`, tidak ada server atau pekerja yang tersisa. Email gagal diuji dengan variabel lingkungan sementara (`MAIL_HOST=127.0.0.1`, `MAIL_PORT=1`) pada satu proses pekerja, bukan dengan mengubah `.env`. Jam sistem dimajukan lewat skrip di luar projek untuk perintah terjadwal.

| Butir | Hasil |
|---|---|
| 8.01, 8.03, 8.12 | Lulus. Sabtu 12/12/2026 menampilkan "Tanggal ini bukan hari efektif"; setelah Sabtu ditambahkan ke Hari Sekolah di Pengaturan, tanggal itu dapat diisi. `?tanggal=` masa depan diabaikan dan guru sebelum masa penugasan mendapat "Tidak ada kelas yang sedang Anda ampu". |
| 8.02, 8.04, 8.05 | Lulus. Guru mendapat 403 di Hari Libur, Operator dapat menambah. Menjadikan libur tanggal yang sudah berisi absensi (41 catatan) ditolak sampai dikonfirmasi, lalu absensi hari itu terhapus. Menghapus libur itu mengisi lagi hari yang diterima dari pengajuan sakit wali (status sakit, keterangan "demam"). |
| 8.09 sampai 8.11, 8.14 sampai 8.16, 8.18, 8.19 | Lulus. Absensi kelas, banner pengajuan menunggu, pendamping boleh menyimpan, halaman Belum Diisi per peran, rekap per kelas per bulan dan per semester cocok dengan database (Excel dan PDF terunduh), persen hadir portal wali tidak menghitung Belum diisi. |
| 8.13 | Lulus. Tahun ajaran Selesai: halaman absensi kelas menampilkan "Tahun ajaran kelas ini sudah Selesai, jadi absensinya dikunci." |
| 8.20 sampai 8.32 | Lulus. Pengajuan izin wali: awal paling lama 7 hari lampau, akhir paling lambat akhir semester, tumpang tindih ditolak, lampiran opsional. Terima menampilkan status lama per hari dan melewati hari libur, Tolak wajib alasan, wali kelas dan pendamping kelas lain tidak melihat pengajuan kelas lain, wali hanya dapat membatalkan pengajuan Diajukan. |
| 8.33 sampai 8.52 | Lulus. Penerima Semua wali (36), Per tingkat (17), Per kelas A1 dan A2 (17), dan Pendaftar PPDB (31, tanpa Draf, Ditolak, Dibatalkan) cocok dengan database dan satu baris per akun. Wali kelas hanya memilih kelasnya, Kepala RA dan Operator memilih semua sasaran; Per kelas tanpa kelas ditolak; Draf tidak terlihat wali; Tarik oleh Kepala RA menyembunyikan dari wali (404 bila dibuka langsung) tetapi penerima tetap tersimpan; Ubah setelah terbit memberi tanda Diperbarui tanpa email ulang; email dibuat sekali per penerima saat terbit; Pembaca menampilkan sudah dan belum membaca; wali yang bergabung sesudah terbit tidak menerima. Lampiran: txt dan berkas 6,5 MB ditolak, JPG diterima, wali penerima dapat mengunduh lewat `/berkas/lampiran-pengumuman/{id}`, tanpa login dialihkan ke Login, akun staf lain 403. |
| 10.01 sampai 10.08 | Lulus. Guru dan Kepala RA wajib absen dan terkunci; staf lain ditandai di halaman Pegawai (tanggal penandaan tercatat); pegawai tanpa akun punya Nomor HP dan tanpa Wajib Absen; pegawai berakun tanpa Nomor HP; mengubah nama pegawai mengubah nama akun; foto dipasang Operator, privat (403 dan 404 lewat URL publik, tampil lewat `/berkas/foto-pegawai/{id}` hanya untuk yang masuk); Fungsi terkunci Guru untuk peran Guru dan Kepala RA. |
| 10.09 sampai 10.19 | Lulus. Jam bawaan 07.00 sampai 12.00 untuk semua hari termasuk Jumat, hanya Admin yang mengubah (Operator, Bendahara, Guru 403). Hari libur dengan Pegawai Tetap Masuk tetap hari kerja pegawai, tanpa itu muncul "Bukan hari kerja". Lokasi diuji dengan geolokasi palsu di halaman Absen Saya: akurasi 80 m ditolak dengan "Lokasi belum akurat, coba lagi di luar ruangan"; 122 m dari titik ditolak "di luar area absen" dan tidak disimpan; 10 m diterima; yang tersimpan hanya jam, titik, jarak, akurasi (tidak ada kolom koordinat); jam ponsel dipalsukan ke 2020 tetapi jam yang tersimpan jam server; pembacaan lokasi memakai `maximumAge: 0` dan akurasi tinggi; Masuk dan Pulang masing-masing sekali (tombol nonaktif), Pulang nonaktif sebelum Masuk. Admin menambah titik (radius bawaan 20 m). |
| 10.20 sampai 10.27 | Lulus. Status dan tanda: Hadir, Tidak hadir dengan keterangan, Tanpa keterangan, Terlambat (07.30 > 07.00), Pulang cepat (Pegawai Uji Satu 10.30 < 11.00 pada Jumat yang jamnya saya ubah; lalu diulang lewat aksi absen asli `CatatAbsenPegawai` dengan jam server dimajukan ke 07.05 dan 10.30 untuk gurub2: tampil Hadir 07.05 sampai 10.30 dengan tanda Terlambat dan Pulang cepat), Tidak absen pulang pada hari yang sudah berakhir. Admin menambah jenis "Dinas luar"; jenis yang sudah terpakai tidak punya tombol Hapus. Operator tidak punya akses titik lokasi dan jenis ketidakhadiran (403). |
| 10.28 sampai 10.41 | Lulus. Pengajuan pegawai: awal paling lama 7 hari lampau (8 hari ditolak, 7 hari sampai 20/01/2027 diterima), tumpang tindih ditolak, pembatalan oleh pegawai, Sakit empat hari kerja tanpa surat diajukan tetapi tidak dapat diterima ("wajib dilampiri bukti") sampai surat diunggah menyusul, diterima lalu tercatat Sakit pada tepat empat hari kerja (16, 17, 18, 21 Desember) dan menimpa. Pengajuan Kepala RA langsung Diterima dan tetap tercatat di log; Tolak wajib alasan; pengajuan Diterima hanya punya Rincian; Operator mencatat ketidakhadiran 3 hari yang sudah lebih dari 7 hari lampau; antrean email tidak bertambah, pegawai menerima notifikasi di sistem. |
| 10.42 sampai 10.44 | Lulus. Koreksi wajib alasan, mengubah lupa absen menjadi Hadir dengan jam yang diisi, log menyimpan nilai lama dan baru (jam masuk 20.48 menjadi 06.55 dan keterangan). Akun pemegang izin yang juga wajib absen tidak punya tombol Koreksi pada barisnya sendiri dan tidak ditawarkan di Catat Ketidakhadiran. |
| 10.45 sampai 10.47 | Lulus. Pengingat Pulang: 0 pegawai pukul 12.30, 1 pegawai pukul 13.05, 0 pada pukul 15.00 (sekali per hari); pegawai yang sudah Pulang tidak diingatkan; tidak ada email. Rekap Desember di layar sama dengan Excel dan PDF (Hari kerja, Hadir, Terlambat, Pulang cepat, Tidak absen pulang, tiap jenis, Tanpa keterangan, termasuk kolom Dinas luar). |
| 11.01 sampai 11.09 | Lulus. Wali tidak melihat surat (403) dan tidak punya menu surat. Admin membuat jenis surat Data murid dengan editor (isian disisipkan lewat tombol); template tanpa Nomor Surat ditolak ("Sisipkan isian Nomor Surat"); sumber data jenis yang sudah dipakai tidak dapat diganti; format nomor tanpa {tahun} ditolak peramban. |
| 11.10 sampai 11.17 | Lulus. Operator memilih jenis lalu pegawai (boleh tanpa akun) atau murid; Draf boleh diubah isi dan ukuran kertas (A4 menjadi F4); Terbit bernomor tanpa tombol Ubah (403 bila `/ubah` dibuka); Batalkan wajib alasan; nomor yang dibatalkan tidak dipakai lagi (001 dibatalkan, berikutnya 003). |
| 11.18 sampai 11.23 | Lulus. Nomor `001/RA.10.15.027/SKP/XII/2026`, tiga digit dan bersama untuk semua jenis (SKP 001 sampai 004, SKM 005). Urut berlanjut sampai 30/06/2027 (VI/2027), mulai 001 lagi 01/07/2027 (VII/2027), dan Januari 2028 memakai tahun baru dengan urut Juli melanjutkan (002/I/2028). Format baru di Pengaturan dipakai surat berikutnya. |
| 11.24 sampai 11.31 | Lulus. Jabatan pegawai diubah sesudah terbit: isi surat terbit tetap. PDF dan Word terbit tersedia; Draf bercap DRAF dan Dibatalkan bercap DIBATALKAN, Word surat dibatalkan 404. Gambar tanda tangan dan stempel dicetak hanya pada PDF terbit (gambar PDF 6 dibanding 2) dan tidak ada di PDF Draf, PDF Dibatalkan, dan Word. Operator mengunggah scan ke surat Terbit. Arsip dicari menurut nomor, murid, jenis, tanggal; surat murid tampil di tab Surat halaman murid. Penerbitan dan pembatalan tercatat di log. |
| 12.01 sampai 12.08 | Lulus. Lonceng menampilkan jumlah belum dibaca (4), membuka satu notifikasi membawa ke Pengajuan Izin dan mengurangi jadi 3, Tandai Semua Dibaca menjadi 0. Pengumuman tidak membuat notifikasi. Admin tidak menerima notifikasi staf selain email gagal. Notifikasi 13 bulan dihapus dan yang 11 bulan tetap. |
| 12.09 sampai 12.31 | Lulus untuk kejadian yang dijalankan: pendaftaran berubah status, data tambahan EMIS, tagihan baru, pembayaran Sah atau Ditolak, pengajuan izin diproses, pengecualian tunggakan, ketidakhadiran baru ke Kepala RA dan diproses ke pegawai, lupa Pulang, bukti transfer ke Bendahara, keringanan menunggu ke Kepala RA dan diputuskan ke pengaju, rapor diajukan ke Kepala RA dan dikembalikan ke wali kelas, pendaftaran dikirim ke Operator, aktivasi tahun ajaran (24/06/2027, 08/07/2027, 09/07/2027, sekali per hari, ke Operator), email tetap gagal (13 pekerjaan gagal, 13 notifikasi ke Admin). Rapor terbit (12.15, ditambahkan sesudah pemilik projek menanyakan): rapor Bima ternyata lengkap setelah database dipulihkan ("belum lengkap" tadi akibat uji absensi saya yang menghapus catatan hari itu), disetujui Kepala RA lewat layar; `telaga:kabari-rapor` pada 18/12 mengabari 0, pada 19/12 (tanggal pembagian) mengabari 1 rapor ke kedua akun wali anak itu dan dua email masuk antrean, dan tidak mengulang pada 19/12 maupun 20/12. Tidak dijalankan: 12.30 (cadangan terlambat, belum ada kodenya, ikut Task P.2). |
| 13.09, 13.10 | Lulus. Kuota penuh menampilkan "Kuota penuh" dan "Formulir yang dikirim masuk daftar tunggu"; tanpa periode Dibuka tampil "Belum dibuka" dan "Pendaftaran belum dibuka". |

Temuan (diperbaiki dengan tes dan satu commit `fix:` masing-masing):
- **V1**: Kehadiran Harian memuat semua akun wajib absen untuk tanggal mana pun, sehingga hari sebelum pegawai ditandai wajib absen tampil "Tanpa keterangan" (contoh: Bendahara ditandai 15/12 tampil Tanpa keterangan pada 14/12), padahal rekap dan Absen Saya sudah benar dan aturan 10.03 menyatakan hari sebelum penandaan tidak pernah berstatus itu. `RekapPegawai::pegawai()` kini hanya memuat akun yang wajib absen sejak sebelum akhir rentang atau yang punya catatan.
- **V2**: nomor urut bisa deadlock bila dua proses meminta bersamaan. `AmbilNomorUrut` menyisipkan (INSERT IGNORE) lebih dulu, yang memegang kunci bersama pada baris yang sudah ada, lalu meminta kunci eksklusif; empat proses yang menerbitkan surat bersamaan menghasilkan `DeadlockException`. Berlaku juga untuk NIS, nomor pendaftaran, dan kuitansi. Kini baris yang ada dinaikkan dengan satu UPDATE; sisipan hanya untuk masa berlaku baru. Diverifikasi dengan enam proses paralel: 18 nomor berurutan, tanpa ganda dan tanpa deadlock.

Catatan yang bukan temuan:
- Pengingat aktivasi tahun ajaran juga dikirim pada tanggal mulai itu sendiri (08/07/2027), bukan hanya sesudahnya; itu sesuai kode (`sudahLewat` = hari >= tanggal mulai) dan spec 2.6 Keputusan 4.
- Data Bendahara dan Operator dari seeder belum lengkap (NIK, tempat lahir, alamat), sehingga menandai mereka wajib absen di halaman Pegawai tertahan validasi sampai data dilengkapi; itu validasi biasa.
- Kolom `fungsi` sebagian pegawai di database berisi "tendik" meski perannya Guru; yang dipakai sistem adalah peran akun (Fungsi terkunci Guru di formulir), jadi tidak berpengaruh.
- Tidak dapat diuji: cadangan terlambat (12.30, belum ada kodenya). Absen Pulang cepat dan Rapor terbit tadinya saya tulis tidak dapat diuji, padahal bisa dengan jam server dimajukan dan melengkapi rapor; keduanya sudah dijalankan.
- Belum dikerjakan: 12.30 (menunggu Task P.2). Bagian 1 sampai 4, 8.06, 8.07, 8.08, 8.17, dan empat butir T: dikerjakan di bagian berikutnya. Baris "Lulus" per rentang di tabel atas memuat beberapa butir definisi statis (misalnya 10.19, 11.04, 12.04) yang hanya dicocokkan dengan tampilan, tidak dijalankan satu per satu.

## Butir "dibuktikan dari kode" dijalankan lewat layar: peran, izin, log, akun wali, tahun ajaran, penugasan, dan halaman basi (Claude, Playwright, Sonnet high, 2026-12-15)
Butir 3 Pengecekan lanjutan, bagian 1 sampai 4 `docs/alur-dan-aturan.md` (56 butir), 8.06, 8.07, 8.08, 8.17, dan empat butir `T:`. Database lokal dicadangkan dulu (`pengujian/lanjutan/sebelum-b14.sql`) dan dipulihkan sesudahnya. Surel tidak keluar: pekerja antrean dijalankan dengan `MAIL_MAILER=log` dan isinya dibaca di `storage/logs/laravel.log`.

| Butir | Hasil |
|---|---|
| 1.01, 1.06 | Lulus. Peran Admin Dikunci (tanpa aksi) dan satu-satunya Admin aktif tidak dapat dilepas ("Akun ini satu-satunya Admin aktif"). Peran Wali tidak tampil di Manajemen Peran. |
| 1.02 sampai 1.05, 1.07 | Lulus. Izin Operator (32 menjadi 33), Kepala RA (24 menjadi 25), Bendahara (26 menjadi 27), dan Guru (8 menjadi 9) dapat diubah dari layar dan langsung berlaku; peran baru dapat dibuat. |
| 1.08, 1.09, 1.15 | Lulus. Operator mendapat 403 di Manajemen Peran dan Manajemen Akun. Guru yang juga Bendahara: pembayaran 403 menjadi 200, absensi kelas tetap 200. Guru saja melihat 11 murid, Guru dan Operator 37 murid, sama dengan Admin. |
| 2.01 sampai 2.09 | Lulus. Login gagal, Login, dan Logout tercatat; ubah nominal SPP (160000 menjadi 155000) tercatat dengan nilai lama dan baru; ubah peran dan izin, pembayaran sah, dan terima PPDB tercatat; ekspor EMIS tercatat ("37 murid"); membuka sembilan halaman tidak menambah log; ganti kata sandi tidak menyimpan sandi, hash, atau token; Log Aktivitas tanpa aksi ubah, hapus, dan kotak centang (`$wire` hapus tidak berefek); jadwal tidak punya perintah penghapus log; hanya Admin dan Kepala RA dapat membuka (Operator, Bendahara, Guru, Wali 403). |
| 3.01, 3.23, 3.24, 3.26 | Lulus. Email yang sudah ada dipakai akun yang sama (78 tetap 78); Wali otomatis saat tautan pertama; menu "Daftarkan Anak ke RA" membuka formulir baru; Buat Akun Wali pada pegawai membuat akun Wali yang tertaut ke pegawai; melepas anak terakhir mencabut Wali dan Guru tetap. |
| 3.25 | Lulus. Setelah semua anak non-aktif: tombol Ajukan Izin hilang, halaman ajukan izin "Pengajuan hanya untuk anak yang berstatus Aktif", `$wire.kirim` tidak membuat baris, data tambahan 404, Unggah Bukti Transfer tetap ada. |
| 3.28 sampai 3.30 | Lulus. Anak masih Aktif: tanda nonaktif otomatis dikosongkan. Tagihan belum lunas atau tabungan Rp6.000 menahan; setelah tagihan dibatalkan dan tabungan ditarik lewat layar, hitungan 30 hari mulai hari itu (15/12/2026): 13/01/2027 masih Aktif, 14/01/2027 nonaktif otomatis, log `akun.nonaktifkan_otomatis` memuat `terpenuhi_sejak`. |
| 3.31 sampai 3.34 | Lulus. Daftar PPDB dengan email akun nonaktif tidak membuat akun baru dan mengirim tautan aktivasi ulang yang menggantikan tautan lama ("Tautan Tidak Berlaku" untuk yang lama); sandi benar menampilkan "Kirim Tautan Aktivasi Ulang" (24 jam), sandi salah tidak; Lupa Kata Sandi nonaktif otomatis mengirim token aktivasi ulang, nonaktif manual mengirim email `AkunDinonaktifkan` tanpa token; Tautkan Anak oleh Operator ke akun nonaktif mengirim token baru. |
| 4.05 | Lulus. Tanggal 20/12/2026 (setelah semester) menampilkan "Tanggal ini bukan hari efektif (akhir pekan, hari libur, atau di luar semester)"; tanggal sebelum semester (06/07/2026 dan 30/06/2026) membuat kelas tidak tersedia bagi guru ("Tidak ada kelas yang sedang Anda ampu pada tanggal ini"). Paksa simpan lewat `$wire` tidak menambah baris. |
| 4.07 | **Temuan T1** (di bawah). |
| 4.08, 4.09, 4.37 sampai 4.39 | Lulus. Operator mengaktifkan 2027/2028 pada 15/12/2026: 2026/2027 menjadi Selesai dan 2027/2028 Aktif. Peringatan memuat rencana (15 naik, 1 tinggal kelas, 10 lulus), kelas tanpa wali kelas, tujuh murid Aktif tanpa rencana, dua rencana dilewati (Bima: sudah ditempatkan di A1; Zahra: berstatus Keluar), enam Calon dibatalkan, dan kalimat aktivasi sebelum tanggal mulai; tombolnya tidak memblokir. Penempatan baru 17 murid mulai 08/07/2027; 10 murid Lulus dengan tanggal keluar 20/06/2027; 33 penempatan lama ditutup (tidak ada yang tersisa terbuka); murid tanpa rencana tetap Aktif tanpa penempatan; peringatan dan hasil kenaikan tercatat di data tambahan log `tahun_ajaran.aktifkan`. |
| 4.10 | Lulus. Pengingat aktivasi: 23/06/2027 tidak ada, 24/06/2027 dua akun (Operator dan satu Guru yang juga Operator), 07/07/2027 tidak ada, 08/07/2027 dan seterusnya setiap hari. |
| 4.11 | Lulus. Tahun ajaran Selesai: absensi "sudah Selesai, jadi absensinya dikunci" (tanpa tombol Simpan, paksa simpan 1173 tetap 1173), kolom rapor disabled dan paksa simpan tidak mengubah, kelas dan penugasan lama tanpa aksi, penempatan hanya menawarkan kelas 2027/2028, sedangkan Bendahara tetap dapat mencatat pembayaran SPP Agustus 2026 (KW-2026-00072, tagihan Lunas). |
| 4.14, 4.23, 4.27 | Lulus. Draf PPDB lahir 29 dan 30/06/2022 diusulkan Kelompok B, 01/07/2022 dan 15/12/2022 Kelompok A; Pindah dan Keluar memuat delapan alasan EMIS tanpa Menikah dan Pelanggaran disiplin; "Batalkan Status Keluar?" hanya untuk murid yang pernah Aktif, tidak untuk Calon yang mengundurkan diri. |
| 4.33, 4.35 | Lulus. Kelompok A hanya memilih Hasil Naik dan tujuan Kelompok B; Kelompok B memilih Lulus atau Tinggal kelas dengan tujuan hanya Kelompok B. Rencana tersimpan: naik 17, tinggal kelas 1, lulus 10. |
| 4.41, 4.45 | Lulus. Tanggal penempatan di luar tahun ajaran ditolak ("harus di dalam tahun ajaran 2027/2028 (08/07/2027 sampai 20/06/2028)"); murid Keluar tidak punya tombol Tempatkan; penugasan mulai 01/01/2027 untuk kelas 2027/2028 diterima. |
| 4.46 sampai 4.48 | Lulus. Wali kelas dan pendamping masing-masing melihat 11 murid. Setelah penugasan selesai murid tetap terlihat (11), ubah murid 403, kolom rapor disabled, paksa simpan tidak mengubah database. Setoran kelas: pendamping "Anda tidak sedang menjadi wali kelas", paksa `$wire` "Kelas yang dipilih tidak valid", setoran 35 tetap 35. |
| 4.55 sampai 4.57 | Lulus. Huruf kapital dan kecil di nama, tempat lahir, alamat, nama orang tua, sekolah asal, jabatan, dan jurusan dinormalkan ("Evi Rahmawati binti Hasan", "Jl. Mawar RT 05 RW 02 No. 12A Blok C3 DKI Jakarta"); riwayat penyakit, ciri khusus, nomor ijazah ("a-123/b"), dan gelar ("m.pd.i") tidak diubah. |
| 8.06 | Lulus. Guru menyimpan absensi A1 15/12/2026 di layar 390 px: Sakit dengan keterangan "demam", Alpa, Izin; simpan kedua mengubah Izin menjadi Hadir dan tercatat "mengoreksi". Sebelas baris, tanpa duplikat, satu penanda kelas. |
| 8.07, 8.08, 8.17 | Lulus. Pilihan status hanya Hadir, Sakit, Izin, Alpa (tidak ada Terlambat; kata "terlambat" tidak ada di PDF rapor); halaman memuat 11 murid kelas A1 dengan empat pilihan per baris; PDF rapor Aisyah memuat Sakit 4, Izin 2, Tanpa Keterangan 2, sama dengan database sampai batas hitung 12/12/2026 (Alpa tampil sebagai "Tanpa Keterangan"). |
| T: `AbsensiKelasHarian#simpan` | Lulus. Halaman dibuka lalu 14/12/2026 dijadikan libur di sesi lain: Simpan ditolak ("Kelas ini belum punya murid pada tanggal itu"), absensi 0 baris. Murid kelas dikeluarkan di sesi lain: Simpan ditolak ("Daftar murid tidak sesuai... Muat ulang halaman"), 11 baris lama tetap. Tahun Selesai: lihat 4.11. |
| T: `IsiRapor#simpan` | Lulus. Rapor Bima dikembalikan Kepala RA, lalu diajukan lagi di sesi lain: Simpan Draf di halaman lama ditolak ("Rapor berstatus Diajukan tidak dapat diubah"), refleksi tetap. Refleksi 5.001 karakter lewat `$wire` tidak tersimpan. |
| T: `JadwalRapor#simpan` | Lulus untuk batas kehadiran: tanggal sebelum atau sesudah semester ditolak ("harus di dalam semester (08/07/2026 sampai 19/12/2026)"), jadwal tidak berubah. Tanggal pembagian rapor tidak dibatasi (lihat catatan). |
| T: `Pendaftaran#ubahTingkat` | Lulus. Pendaftaran Ditolak di sesi lain: Simpan di halaman lama tidak mengubah tingkat. `tingkat_id` 999 ditolak ("Tingkat yang dipilih tidak valid"). |
| Izin diperiksa di server | Lulus. Izin `ppdb.terima` dicabut dari Operator saat modal Ubah Tingkat terbuka: Simpan tidak mengubah tingkat, sedangkan Admin yang sama berhasil mengubahnya (kontrol). Akun dinonaktifkan saat halaman terbuka: permintaan berikutnya diarahkan ke Login. |

Temuan (diperbaiki dengan tes dan satu commit `fix:`):
- **T1** (butir 4.07): dialog Aktifkan Tahun Ajaran tidak menyebut rapor tahun lama yang belum terbit, padahal alur 4 mensyaratkannya (11 rapor: 9 Draf dan 2 Diajukan akan dikunci tanpa peringatan). `PeringatanAktivasi::raporBelumTerbit` kini menambah kalimat "{n} rapor tahun ajaran {lama} belum terbit dan akan dikunci: {nama}" dan tercatat di log aktivasi. Tes `test_peringatan_aktivasi_menyebut_rapor_tahun_lama_yang_belum_terbit`.

Catatan yang bukan temuan (untuk Kepala RA atau pemilik projek, tidak diubah):
- Tanggal pembagian rapor dapat diisi tanggal mana pun (dicoba 01/01/2025), sedangkan batas kehadiran dibatasi di dalam semester. Diputuskan pemilik projek 2026-12-16: dibatasi, tidak sebelum semester mulai dan paling lambat 60 hari setelah semester selesai (`SimpanJadwalRapor::BATAS_HARI_PEMBAGIAN`, dengan tes).
- Pengingat aktivasi tahun ajaran harian dimulai pada hari mulai itu sendiri (08/07/2027), sementara teks bagian 4 berbunyi "setelah tanggal mulainya lewat"; sesuai kode dan spec 2.6 Keputusan 4. Diputuskan pemilik projek 2026-12-16: kode tetap, bunyi dokumen diubah menjadi "mulai tanggal mulainya".
- Pada Bahasa Sehari-hari, kata sambung "dan" ikut berhuruf kapital ("Jawa Dan Sunda"). Diperbaiki setelah itu: "dan" kini tetap huruf kecil di tengah teks (`HurufKapital::KATA_KECIL`).
- Pesan penolakan Simpan absensi saat tanggal dijadikan libur di sesi lain ialah "Kelas ini belum punya murid pada tanggal itu", bukan pesan hari libur, karena pada hari libur formulir tidak memuat baris murid; datanya tetap tidak berubah.
- Tidak diuji lewat layar: batas tanggal pindahan ke Kelompok B (hanya tes otomatis) dan Jadwal Rapor pada tahun Selesai (tes otomatis).
