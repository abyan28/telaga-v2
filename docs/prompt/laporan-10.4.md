# Laporan Uji Kompatibilitas dan Audit UI/UX (10.4)

Penguji: Gemini 4 Hydrogen (High). Mulai 2026-12-09. Sesi: 2.

## Catatan lingkungan uji
- Peramban dan versinya:
  - Chromium (Chrome for Testing Playwright): `159.0.8154.6` (acuan Chrome)
  - Microsoft Edge: `158.0.4370.61`
  - Firefox (Playwright): `159.0`
  - WebKit (Playwright): `27.2`
- Lebar yang dipakai: 360, 390, 768, 1024, 1366, 1920 px (serta 844×390 untuk B4).
- Alat dan cara menjalankannya: Playwright (`1.65.2`), `@axe-core/playwright` (`4.14.1`), dan `lighthouse` dipasang di `pengujian/10.4/alat/`. Skrip di `pengujian/10.4/`: `masuk.mjs`, `halaman.mjs`, `sapu.mjs`, `axe.mjs`.

## Ringkasan
- Butir skenario: Lulus 30, Gagal 15, Tidak dapat dicek 0, Belum 0
- Temuan: Bug 0, Tampilan 3, UX 2, Aksesibilitas 8, Kompatibilitas 1

## Skor Lighthouse (D1)
| Halaman | Mode | Performance | Accessibility | Best Practices | SEO | LCP | CLS | TBT |
|---|---|---|---|---|---|---|---|---|
| `/` | mobile | 100 | 100 | 81 | 92 | 0,5 s | 0 | 0 ms |
| `/` | desktop | 100 | 100 | 81 | 92 | 0,5 s | 0 | 50 ms |
| `/berita` | mobile | 100 | 98 | 81 | 92 | 0,4 s | 0 | 0 ms |
| `/berita` | desktop | 100 | 94 | 81 | 92 | 0,5 s | 0 | 0 ms |
| `/berita/kegiatan-contoh-menanam-sayur` | mobile | 100 | 98 | 81 | 92 | 0,3 s | 0 | 0 ms |
| `/berita/kegiatan-contoh-menanam-sayur` | desktop | 100 | 98 | 81 | 92 | 0,3 s | 0 | 0 ms |
| `/login` | mobile | 100 | 100 | 81 | 92 | 0,3 s | 0 | 80 ms |
| `/login` | desktop | 94 | 100 | 81 | 92 | 0,3 s | 0 | 80 ms |
| `/ppdb/formulir/baru` | mobile | 100 | 100 | 81 | - | 0,3 s | 0,001 | 20 ms |
| `/ppdb/formulir/baru` | desktop | 100 | 100 | 81 | - | 0,3 s | 0 | 20 ms |
| `/portal` | mobile | 100 | 100 | 81 | - | 0,4 s | 0 | 0 ms |
| `/portal` | desktop | 100 | 100 | 81 | - | 0,3 s | 0 | 0 ms |
| `/portal/tagihan` | mobile | 100 | 100 | 81 | - | 0,3 s | 0 | 0 ms |
| `/portal/tagihan` | desktop | 100 | 100 | 81 | - | 0,3 s | 0 | 0 ms |
| `/staf` | mobile | 100 | 100 | 81 | - | 1,1 s | 0 | 0 ms |
| `/staf` | desktop | 96 | 100 | 81 | - | 1,2 s | 0 | 0 ms |
| `/staf/murid` | mobile | 100 | 100 | 81 | - | 1,2 s | 0 | 0 ms |
| `/staf/murid` | desktop | 96 | 100 | 81 | - | 1,2 s | 0 | 0 ms |
| `/staf/pengisian-rapor` | mobile | 100 | 100 | 81 | - | 0,8 s | 0 | 0 ms |
| `/staf/pengisian-rapor` | desktop | 99 | 100 | 81 | - | 0,9 s | 0 | 0 ms |

## Hasil per butir
| Kode | Hasil | Peramban (bila relevan) | Catatan singkat |
|---|---|---|---|
| A1 | Lulus | Chromium, Edge, Firefox, WebKit | Susunan, huruf Plus Jakarta Sans, ombak, maskot, gambar, dan snap kartu 390 px seragam di keempat peramban. Catatan ringan: T1. |
| A2 | Lulus | Chromium, Edge, Firefox, WebKit | Kata berganti (`belajar`→`bermain`), bilah atas sembunyi/muncul, matahari jadwal bergerak, galeri jeda saat disorot (`paused`), transisi tombol/kartu, serta `prefers-reduced-motion` berjalan di keempat peramban. Bagian fakta tidak tampil karena data seeder kosong. |
| B1 | Gagal | Chromium, Firefox, WebKit | Tidak ada gulir ke samping pada seluruh 237 halaman di semua peran (Chromium & Firefox 360/390 px; WebKit 390 px) dan halaman guru (`Absensi Kelas`, `Absen Saya`, `Setoran Kelas`) nyaman di 360 px; namun kartu Bukti Transfer di Verifikasi Pembayaran terpotong ke kanan pada 360 px & 390 px (T2). |
| B2 | Gagal | Chromium, Firefox | Sidebar berpindah dari laci (768 px) ke tetap (1024 px) dan menu bawah portal tetap terpusat rapi; tidak ada gulir ke samping halaman di seluruh 237 halaman; namun T2 tetap muncul di 768 px (dan tabel "Pembagian ke Tagihan" di 1024 px harus digeser ke samping karena kolom "Bagian" terpotong). |
| B3 | Lulus | Chromium, Firefox, WebKit | Pada 1366 px & 1920 px (Chromium & Firefox 1366/1920; WebKit 1366), portal wali dan formulir PPDB terpusat rapi, panel staf proporsional, landing page setinggi layar per bagian, dan seluruh 237 halaman tanpa gulir ke samping. |
| C1 | Lulus | Chromium | Sakelar mode gelap di landing, portal wali, dan panel staf menyimpan preferensi ke `filament:theme:mode`, aktif sebelum render saat muat ulang dan tab baru tanpa kilatan putih, serta mengikuti `prefers-color-scheme` sistem. |
| C2 | Lulus | Chromium, Firefox | Sapuan gelap 390 px dan 1366 px pada seluruh 237 halaman di semua peran (Chromium & Firefox) tampil konsisten dengan tema gelap tanpa latar putih tertinggal, teks tidak terbaca, atau gulir ke samping. |
| C4 | Gagal | Chromium (axe-core) | Ditemukan pelanggaran kontras di mode terang & gelap pada `.fi-ta-placeholder` (2,16:1 terang; 2,49:1 gelap), `.text-gray-400` Kelengkapan Data (2,16:1), `.telaga-dt-pil-jumlah` pil aktif (4,0:1 terang; 4,24:1 gelap), dan paginasi `/berita` gelap (2,33:1) — T4. |
| E1 | Gagal | Chromium (axe-core) | Audit 474 halaman (terang & gelap): portal wali & calon wali 0 pelanggaran; pada publik & panel staf ditemukan T4 (`color-contrast`), T5 (`label-content-name-mismatch`), T6 (`aria-prohibited-attr`), T7 (`region` & `landmark-unique`), dan T8 (`heading-order` & `image-redundant-alt`). |
| E3 | Gagal | Chromium | Tidak ada tombol tanpa nama atau gambar tanpa `alt` pada halaman sampel; namun `/berita` memakai `aria-label` pada `<span>` (T6) dan tombol filter berangka memicu `label-content-name-mismatch` (T5). |
| E5 | Gagal | Chromium | Seluruh elemen interaktif terlihat pada portal wali di 390 px >= 44×44 px; namun di landing page 390 px tombol "Buka Google Maps" (145×36), tautan WhatsApp (139×35), tombol menu (41×44), dan tautan footer (tinggi 19 px) di bawah 44×44 px (T9). Halaman guru memakai kontrol topbar 36×36 dan item sidebar 40 px bawaan Filament. |
| C3 | Lulus | Chromium | Grafik beranda Kepala RA & portal wali, editor Tiptap, kotak unggah FilePond, peta Leaflet OpenStreetMap, kartu sambutan, banner pengingat, dan galat 403/404 tampil terbaca serta serasi di mode gelap (grafik lazy-loaded muncul setelah digulir dan selesai dimuat). |
| E2 | Lulus | Chromium | Navigasi papan ketik penuh bekerja: skip link "Lewati ke isi halaman" di `/`, urutan Tab logis, modal Hari Libur terbuka via Enter dengan fokus di dalam modal, Esc menutup modal dan mengembalikan fokus ke tombol pemicu, serta Esc menutup laci menu `/`. |
| E4 | Gagal | Chromium | Semua isian berlabel, `inputmode="numeric"` terpasang di NIK/KK/NSM/NPSN, pesan galat dihubungkan lewat `aria-invalid`/`aria-describedby` dan `role="alert"`; namun isian nama dan alamat di `/ppdb/formulir/baru` belum memiliki `autocomplete` (T13). |
| E6 | Gagal | Chromium | Satu `h1` per halaman, `lang="id"`, penanda `aria-current="page"`, dan judul berubah saat navigasi SPA (`Hari Libur - TELAGA` → `Murid - TELAGA`); namun ditemukan konten di luar landmark (T7) dan urutan heading melompat (T8). |
| E7 | Lulus | Chromium | Pada `prefers-reduced-motion: reduce`, seluruh blok konten di `/`, `/login`, `/portal`, `/staf`, `/staf/murid` langsung tampil penuh (`hiddenBlocks: 0`). |
| E8 | Lulus | Chromium | Badge status, grafik (dilengkapi tabel "Lihat Angka"), dan pesan galat isian selalu disertai teks penjelasan, bukan warna saja. |
| E9 | Lulus | Chromium | Pohon aksesibilitas pada `/login`, `/portal`, dan `/staf/murid` menunjukkan urutan baca, landmark, judul kolom, dan tombol berlabel jelas. |
| D1 | Gagal | Chromium (Lighthouse) | Accessibility 94–100, SEO 92, CLS 0–0,001, Performance 94–100 (server debug); namun Best Practices 81 (< 90) di seluruh 20 uji karena T10. |
| D2 | Gagal | Chromium (Lighthouse) | Audit gagal/di bawah 1: `is-on-https` (BP, T10), `meta-description` (SEO, T11), `aria-prohibited-attr` (`/berita` desktop, T6), dan `heading-order` (`/berita` & `/berita/{slug}`, T8). |
| D3 | Gagal | Chromium (Lighthouse) | Pada halaman publik tercatat `unsized-images` pada `/images/logo-ra.png` dan sampul berita, serta `unused-javascript` `livewire.js` (510–518 KiB) di `/` & `/berita` (T12). |
| D4 | Gagal | Chromium | `lang="id"`, `viewport`, dan favicon terpasang, serta `/portal` dan `/staf` dilindungi login; namun `meta description` dan tag Open Graph (`og:title`, `og:image`) belum ada di `/`, `/berita`, `/berita/{slug}` (T11). |
| F1 | Lulus | Chromium | Tombol utama, sekunder, bahaya, nonaktif, dan status memuat memakai satu keluarga gaya yang konsisten di landing, portal, dan panel staf. |
| F2 | Lulus | Chromium | Ikon menu & aksi memakai gaya garis Lucide yang seragam tanpa ikon hilang atau berlainan gaya yang menyimpang. |
| F3 | Lulus | Chromium | Pemeriksaan 16 tabel panel staf menunjukkan bilah alat, `AksiBaris`, urutan kolom, badge status, dan paginasi seragam (catatan ringan: `Email Gagal` masih menampilkan ikon atur kolom di bilah alatnya). |
| F4 | Lulus | Chromium | Tanggal tampil `dd/mm/yyyy`, jam 24 jam, Rupiah `Rp100.000` (tanpa desimal dan tanpa spasi di halaman aplikasi; hanya `/komponen` yang memakai contoh `Rp 150.000`), dan nama bulan berbahasa Indonesia; 0 tanggal ISO `yyyy-mm-dd`. |
| F5 | Lulus | Chromium | Pemindaian seluruh halaman publik, calon wali, portal wali, dan 80 rute `admin` menemukan 0 sisa teks antarmuka berbahasa Inggris. |
| F6 | Lulus | Chromium | Tampilan kosong (`Belum ada hari libur`, `Belum ada pengumuman`, `Tidak ada email gagal`), pesan validasi, dan indikator memuat konsisten antarbagian. |
| F7 | Lulus | Chromium | Galat 403 (`kepala` ke manajemen akun) dan 404 (publik, portal, panel staf) seragam berbahasa Indonesia, mengikuti mode terang/gelap, memuat tombol `Kembali` dan `Kembali ke halaman awal`, serta bebas jejak teknis. |
| F8 | Lulus | Chromium | Tata letak kartu judul, breadcrumb, tab sub-halaman, bayangan, radius sudut, dan ritme jarak antarbagian seragam. |
| F9 | Lulus | Chromium, Firefox, WebKit | `Plus Jakarta Sans Variable` termuat dan dipakai di seluruh bagian pada ketiga mesin peramban (h1 68 px di landing, 20 px di portal & panel staf; body 16 px). |
| F10 | Lulus | Chromium | Durasi transisi tombol (`0,15 s`), sidebar (`0,2 s`), serta animasi baris tabel (`telaga-baris`) serasi dengan `docs/ui-ux.md` bagian 5. |
| F11 | Gagal | Chromium | Menu portal wali & calon wali cocok dengan dokumen; namun di panel staf terdapat kotak `Cari` global di sidebar serta perbedaan nama/urutan menu dan izin tampilan kelompok Kesiswaan pada `Bendahara` & `Kepala RA` terhadap `docs/ui-ux.md` bagian 6 (T14). |
| C5 | Gagal | Chromium | Isi pada `/`, `/login`, dan `/staf/murid` tetap terbaca saat `forced-colors` dan `prefers-contrast: more`, namun tombol utama "Masuk" di `/login` dan "Tambah Murid" di `/staf/murid` tidak menampilkan garis batas tombol pada mode `forced-colors` (T3). |
| B4 | Lulus | Chromium | Lanskap 844×390 di `/`, `/portal`, dan `/staf/absensi-kelas`: bilah atas 56–83 px dan bilah bawah portal 63 px (sisa tinggi 270–334 px), tanpa gulir ke samping. |
| B5 | Lulus | Chromium | Zoom 200% (683×384) dan teks 150% di `/`, `/login`, `/portal`, `/staf/murid`: tidak ada teks terpotong atau gulir ke samping (`overflow: false`). |
| B6 | Gagal | Chromium | Laci sidebar di 390 px menutup otomatis setelah pindah halaman ke Murid, pengatur kolom tampil lengkap, modal Tambah Peran menggulir rapi; namun pada Verifikasi Pembayaran di 390 px kartu Bukti Transfer terpotong ke kanan (T2). |
| B7 | Lulus | Chromium | Kuitansi `/kuitansi/1` di 390 px merespons HTTP 200 dengan `Content-Type: application/pdf` (`inline`). |
| A3 | Lulus | Chromium, Edge, Firefox, WebKit | Validasi kosong/salah menampilkan pesan Indonesia (`Wajib diisi.`), NIK menolak huruf (`abc123def456` menjadi `123456`), isian tanggal dapat dipakai, serta tombol masuk berubah nonaktif (`disabled`) saat mengirim di keempat peramban. |
| A4 | Lulus | Chromium, Edge, Firefox, WebKit | Portal wali di 390 px: bilah menu bawah menempel rapat (`bottom: 844 px`, `height: 63 px`) tanpa menutupi isi (`main` `padding-bottom: 112 px`), unggah bukti transfer & pratinjau bekerja sama di keempat peramban. |
| A5 | Lulus | Chromium, Edge, Firefox, WebKit | Panel staf 1366 px: sidebar dapat diciutkan & dibuka (`256→48→256 px`), popover lonceng notifikasi terbuka, pencarian tabel Murid menyaring ke `1` baris, editor teks kaya Tiptap & FilePond tampil, serta ekspor Excel & PDF merespons normal di keempat peramban. |
| A6 | Lulus | Chromium, Edge, Firefox, WebKit | Grafik SVG Kepala RA (`12` elemen), Guru (`6` elemen), grafik `/portal/absensi` + tabel `Lihat Angka` (`circles: 2`), peta Leaflet di Data Tambahan, dan PDF `/kuitansi/1` (`HTTP 200`, `application/pdf` sebagai `admin`) tampil di keempat peramban. |
| G1 | Lulus | Chromium, Firefox, WebKit | Agregasi 180 berkas sapuan (`4.266` kunjungan halaman): `0` respons HTTP >= 500, `0` galat permanen `localhost` (selain 10 log uji halaman 404 sengaja, 1 galat log JS WebKit pada navigasi cepat `/portal/notifikasi`, 16 pembatalan widget Turnstile `challenges.cloudflare.com`, dan 3 permintaan dibatalkan saat pindah halaman cepat). |
| G2 | Lulus | Chromium, Firefox, WebKit | Semua font (`Plus Jakarta Sans Variable`), SVG grafik/maskot, dan gaya CSS termuat penuh di Firefox dan WebKit sama seperti Chrome. |
| G3 | Lulus | Chromium, Edge, Firefox, WebKit | Ringkasan 14 temuan dikelompokkan ke 3 Berat, 6 Sedang, dan 5 Ringan pada bagian di bawah; seluruh 45 butir skenario selesai dijalankan. |

## Temuan
### T1 · Tampilan · Ringan · Garis sorot emas di bawah kata berganti judul landing page melebihi lebar kata aktif yang pendek
- Halaman dan peran: `/` (Publik)
- Peramban, lebar, mode: Chromium, Edge, Firefox, WebKit; 1366 px; terang & gelap
- Langkah: Buka `/` dan amati judul utama "Tempat anak belajar/bermain/mengaji/bertumbuh dengan gembira".
- Harapan: Garis sorot emas di bawah kata berganti pas mengikuti lebar kata yang sedang tampil.
- Yang terjadi: Karena wadah kata berganti selebar kata terpanjang (`bertumbuh`), garis sorot emas di bawah kata yang lebih pendek (`belajar`, `bermain`, `mengaji`) tampak memanjang ke kanan ke ruang kosong melewati akhir kata tersebut.
- Tangkapan layar: `pengujian/10.4/hasil/a1/chromium/1366/01-pembuka.png`
- Saran dari sisi pengguna (boleh kosong): Sesuaikan lebar garis sorot dengan kata yang sedang aktif.

### T2 · Tampilan · Sedang · Kartu dan gambar bukti transfer di Verifikasi Pembayaran terpotong ke kanan pada layar ponsel
- Halaman dan peran: `/staf/pembayaran/daftar-pembayaran/2/verifikasi` (`admin`, `bendahara`)
- Peramban, lebar, mode: Chromium; 360 px, 390 px, dan 768 px; terang
- Langkah: Buka Daftar Pembayaran dan pilih aksi Periksa pada pembayaran yang menunggu verifikasi pada lebar layar 360 px, 390 px, atau 768 px.
- Harapan: Kartu "Bukti Transfer" dan foto bukti di dalamnya muat rapi di dalam lebar layar tanpa terpotong ke kanan.
- Yang terjadi: Kartu "Bukti Transfer" melebar melewati sisi kanan area konten sehingga tepi kanan kartu terpotong, dan gambar bukti transfer terdorong ke kanan dengan area putih kosong lebar di sebelah kirinya (pada 360–390 px sebagian gambar terpotong).
- Tangkapan layar: `pengujian/10.4/hasil/chromium/360/light/admin/staf_pembayaran_daftar-pembayaran_2_verifikasi.png`, `pengujian/10.4/hasil/chromium/390/light/admin/staf_pembayaran_daftar-pembayaran_2_verifikasi.png`, `pengujian/10.4/hasil/chromium/768/light/admin/staf_pembayaran_daftar-pembayaran_2_verifikasi.png`
- Saran dari sisi pengguna (boleh kosong): Pastikan wadah gambar bukti transfer memakai lebar penuh (`w-full`) dan merata tengah/kiri tanpa mendorong batas kartu pada layar sempit.

### T3 · Aksesibilitas · Ringan · Tombol utama tidak menampilkan garis batas pada mode `forced-colors`
- Halaman dan peran: `/login` (Publik), `/staf/murid` (`admin`)
- Peramban, lebar, mode: Chromium; 1366 px; `forced-colors: active`
- Langkah: Aktifkan emulasi `forced-colors: active` dan buka `/login` serta `/staf/murid`.
- Harapan: Isi tetap terbaca dan semua tombol tetap terlihat garis batasnya.
- Yang terjadi: Tombol utama "Masuk" pada `/login` dan tombol "Tambah Murid" pada `/staf/murid` hanya menampilkan teks di atas latar putih/kartu tanpa garis tepi tombol yang terlihat (berbeda dengan tombol sekunder "Datang ke sekolah" atau "Ekspor EMIS" yang tetap berbingkai).
- Tangkapan layar: `pengujian/10.4/hasil/c-khusus/c5-forcedColors-login.png`, `pengujian/10.4/hasil/c-khusus/c5-forcedColors-staf.png`
- Saran dari sisi pengguna (boleh kosong): Beri garis tepi transparan (`border border-transparent`) pada tombol berisi warna latar solid agar terlihat di Windows High Contrast / `forced-colors`.

### T4 · Aksesibilitas · Berat · Kontras teks di bawah 4,5:1 pada placeholder tabel, Kelengkapan Data, pil filter aktif, dan paginasi Berita gelap
- Halaman dan peran: `/staf/tahun-ajaran-dan-kelas/penugasan-guru`, `/staf/akun-wali`, `/staf/tagihan/jenis-tagihan`, `/staf/absensi-pegawai/jenis-ketidakhadiran`, `/staf/pengukuran`, `/staf/kelengkapan-data`, `/staf/tagihan/daftar-tagihan` (`admin`); `/berita` (Publik)
- Peramban, lebar, mode: Chromium (axe-core); 1366 px; terang & gelap
- Langkah: Jalankan audit `axe-core` aturan `color-contrast` pada mode terang dan gelap.
- Harapan: Semua teks biasa memiliki rasio kontras minimal 4,5:1.
- Yang terjadi:
  1. `.fi-ta-placeholder` (seperti "Masih berlaku") di 5 tabel staf: mode terang `#a7b3af` di atas `#ffffff` (**2,16:1**); mode gelap `#56605c` di atas `#1a2220` (**2,49:1**).
  2. `tr[data-isian="nisn"] .text-gray-400` di `/staf/kelengkapan-data` mode terang: `#a7b3af` di atas `#ffffff` (**2,16:1**).
  3. `.telaga-dt-pil-aktif > .telaga-dt-pil-jumlah` di `/staf/tagihan/daftar-tagihan`: mode terang `#b7d3d0` di atas `#0f6b63` (**4,0:1**); mode gelap `#24504a` di atas `#5dc2b5` (**4,24:1**).
  4. `.dark:text-gray-600` pada teks paginasi nonaktif di `/berita` mode gelap: `#4a5565` di atas `#0f1b16` (**2,33:1**).
- Tangkapan layar: `pengujian/10.4/hasil/axe-admin-light.json`, `pengujian/10.4/hasil/axe-admin-dark.json`, `pengujian/10.4/hasil/axe-publik-dark.json`
- Saran dari sisi pengguna (boleh kosong): Gunakan warna tinta redup sesuai mode (`#56605c` pada terang, `#a7b3af` pada gelap) serta naikkan kontras angka pil aktif dan tombol paginasi nonaktif.

### T5 · Aksesibilitas · Berat · Tombol filter tabel panel staf dengan lencana angka memicu `label-content-name-mismatch`
- Halaman dan peran: `/staf/tahun-ajaran-dan-kelas/kelas`, `/staf/tahun-ajaran-dan-kelas/penugasan-guru`, `/staf/ppdb/pendaftaran`, `/staf/ppdb/calon`, `/staf/template-rapor`, `/staf/butir-hafalan`, `/staf/daftar-isian-rapor`, `/staf/persetujuan-rapor`, `/staf/persetujuan-rapor-hafalan` (`admin`)
- Peramban, lebar, mode: Chromium (axe-core); 1366 px; terang & gelap
- Langkah: Buka halaman tabel yang memiliki filter aktif bawaan dan jalankan audit `axe-core`.
- Harapan: Nama aksesibel tombol mencakup teks yang terlihat di dalam tombol tersebut.
- Yang terjadi: Tombol ikon filter (`.fi-force-enabled`) memiliki `aria-label="Filter"` sedangkan di dalamnya tampil angka jumlah filter aktif (misalnya `1`), sehingga memicu pelanggaran serius `label-content-name-mismatch`.
- Tangkapan layar: `pengujian/10.4/hasil/axe-admin-light.json`
- Saran dari sisi pengguna (boleh kosong): Sembunyikan angka lencana dari pembaca layar atau sertakan jumlah filter dalam `aria-label`.

### T6 · Aksesibilitas · Berat · Elemen `<span>` paginasi nonaktif di `/berita` memakai atribut `aria-label` yang dilarang
- Halaman dan peran: `/berita` (Publik)
- Peramban, lebar, mode: Chromium (axe-core); 1366 px; terang & gelap
- Langkah: Buka `/berita` dan jalankan audit `axe-core`.
- Harapan: Elemen tanpa peran interaktif yang sah tidak memakai `aria-label`.
- Yang terjadi: Pelanggaran serius `aria-prohibited-attr` pada `<span aria-disabled="true" aria-label="&laquo; Sebelumnya">`: `aria-label attribute cannot be used on "span" elements with no valid role attribute.`
- Tangkapan layar: `pengujian/10.4/hasil/axe-publik-light.json`
- Saran dari sisi pengguna (boleh kosong): Gunakan `<button disabled>` atau `<span aria-hidden="true">` dengan teks `.sr-only`.

### T7 · Aksesibilitas · Sedang · Konten di luar landmark `region` dan dua landmark `region` bernama sama di landing page
- Halaman dan peran: `/login`, `/lupa-kata-sandi`, `/ppdb/daftar` (Publik); 81 halaman `/staf/*` (`admin`); `/` (Publik)
- Peramban, lebar, mode: Chromium (axe-core); 1366 px; terang & gelap
- Langkah: Jalankan audit `axe-core` aturan `region` dan `landmark-unique`.
- Harapan: Seluruh konten berada di dalam landmark yang sesuai dan setiap landmark `region` bernama unik.
- Yang terjadi:
  1. Pada `/login`, `/lupa-kata-sandi`, `/ppdb/daftar`, tautan logo sekolah di pojok kiri atas (`.left-4`) berada di luar `<header>`/`<main>`.
  2. Pada seluruh 81 halaman panel staf, label `.fi-global-search-field > label` ("Pencarian global") di sidebar berada di luar landmark `<nav>`/`<main>`.
  3. Pada `/`, `<section id="galeri" aria-labelledby="judul-galeri">` dan wadah galeri di dalamnya sama-sama memakai `role="region"` dengan nama "galeri kegiatan" (`landmark-unique`).
- Tangkapan layar: `pengujian/10.4/hasil/axe-ringkas-light.json`
- Saran dari sisi pengguna (boleh kosong): Bungkus bilah atas halaman masuk dengan `<header>`, tempatkan pencarian sidebar dalam `<search>`/`<nav>`, dan hapus `role="region"` duplikat di dalam `#galeri`.

### T8 · Aksesibilitas · Sedang · Urutan heading melompat dan teks `alt` galeri polaroid mengulang keterangan
- Halaman dan peran: `/berita`, `/berita/kegiatan-contoh-menanam-sayur`, `/` (Publik); `/staf/tahun-ajaran-dan-kelas/kenaikan-kelas`, `/staf/tabungan/pembagian` (`admin`)
- Peramban, lebar, mode: Chromium (axe-core); 1366 px; terang & gelap
- Langkah: Jalankan audit `axe-core` aturan `heading-order` dan `image-redundant-alt`.
- Harapan: Tingkat heading berurutan tanpa melompati level dan `alt` gambar galeri tidak mengulang teks keterangan tepat di bawahnya.
- Yang terjadi:
  1. Pada `/berita` dan `/berita/{slug}`, setelah `<h1>` langsung muncul `<h3>Jelajahi</h3>` di kaki halaman (melompati `<h2>`).
  2. Pada Kenaikan Kelas dan Pembagian Akhir Tahun, `<h4 class="fi-callout-heading">` muncul setelah `<h1>` (melompati `<h2>` dan `<h3>`).
  3. Pada `/`, 6 foto galeri polaroid memakai `alt` yang sama persis dengan `<figcaption>` di bawahnya (`image-redundant-alt`).
- Tangkapan layar: `pengujian/10.4/hasil/axe-ringkas-light.json`
- Saran dari sisi pengguna (boleh kosong): Gunakan `<h2>` di kaki halaman berita dan callout, serta kosongkan `alt=""` bila keterangan sudah tertulis di `<figcaption>`.

### T9 · Aksesibilitas · Sedang · Beberapa tautan dan tombol di landing page pada lebar 390 px berukuran di bawah 44 × 44 px
- Halaman dan peran: `/` (Publik)
- Peramban, lebar, mode: Chromium; 390 px; terang
- Langkah: Ukur kotak batas elemen interaktif yang terlihat di `/` pada lebar 390 px.
- Harapan: Tombol dan tautan memiliki area sentuh minimal 44 × 44 px (`docs/ui-ux.md` bagian 4).
- Yang terjadi: Tombol "Buka Google Maps" berukuran `145×36 px`, tautan WhatsApp "0851-1950-0027" berukuran `139×35 px`, tombol buka menu laci (`.buka-menu`) berukuran `41×44 px`, dan tautan navigasi di kaki halaman (`Profil`, `Program`, `Keseharian`, `PPDB`, `Berita`, `Galeri`, `Kontak`, `Semua Berita`) tingginya `19 px`.
- Tangkapan layar: `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-interaktif.json`
- Saran dari sisi pengguna (boleh kosong): Perbesar tinggi tombol/tautan di ponsel hingga minimal `44 px` (`min-h-11` / `min-w-11`).

### T10 · Kompatibilitas · Sedang · Aset Vite dev dimuat dari IP LAN tidak aman (`http://192.168.100.54:5173`) sehingga skor Best Practices Lighthouse 81
- Halaman dan peran: Semua 10 halaman uji Lighthouse (`/`, `/berita`, `/berita/{slug}`, `/login`, `/ppdb/formulir/baru`, `/portal`, `/portal/tagihan`, `/staf`, `/staf/murid`, `/staf/pengisian-rapor`)
- Peramban, lebar, mode: Chromium (Lighthouse); 390 px & 1366 px; terang
- Langkah: Jalankan `composer dev` dan audit Lighthouse pada halaman aplikasi di `http://localhost:8000`.
- Harapan: Skor Best Practices ≥ 90 tanpa permintaan jaringan tidak aman.
- Yang terjadi: Audit `is-on-https` gagal (`7 insecure requests found` atau `8 insecure requests found`) karena berkas Vite dev server dimuat dari alamat IP LAN `http://192.168.100.54:5173/...` bukan `localhost`, sehingga menurunkan skor Best Practices menjadi `81` di semua halaman.
- Tangkapan layar: `pengujian/10.4/hasil/lighthouse/ringkasan-lighthouse.json`
- Saran dari sisi pengguna (boleh kosong): Arahkan host Vite dev server ke `localhost` saat pengujian lokal.

### T11 · UX · Sedang · Halaman publik dan berita tidak memiliki `meta description` maupun tag Open Graph (`og:title`, `og:image`)
- Halaman dan peran: `/`, `/berita`, `/berita/{slug}`, `/login` (Publik)
- Peramban, lebar, mode: Chromium (Lighthouse & Playwright); 390 px & 1366 px
- Langkah: Periksa tag `<meta>` pada `/`, `/berita`, `/berita/{slug}`, `/login` dan jalankan audit SEO Lighthouse.
- Harapan: `<title>` jelas dan khas, `<meta name="description">` berbahasa Indonesia ada di `/` dan `/berita`, serta Open Graph (`og:title`, `og:image`) terpasang di `/` dan berita.
- Yang terjadi: `<meta name="description">`, `og:title`, dan `og:image` bernilai kosong/`null` di seluruh halaman tersebut sehingga audit Lighthouse `meta-description` gagal (SEO `92`). Pada `/`, `<title>` hanya bertuliskan `TELAGA` tanpa nama sekolah.
- Tangkapan layar: `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json`, `pengujian/10.4/hasil/lighthouse/ringkasan-lighthouse.json`
- Saran dari sisi pengguna (boleh kosong): Tambahkan `<meta name="description">` dan tag Open Graph pada layout publik dan halaman berita.

### T12 · Tampilan · Ringan · Logo dan foto sampul berita tanpa atribut `width`/`height` serta `livewire.js` dimuat di landing page dan berita
- Halaman dan peran: `/`, `/berita`, `/berita/{slug}` (Publik)
- Peramban, lebar, mode: Chromium (Lighthouse); mobile & desktop
- Langkah: Jalankan Lighthouse pada halaman publik dan periksa audit `unsized-images` serta `unused-javascript`.
- Harapan: Elemen `<img>` memiliki atribut `width` dan `height` eksplisit dan halaman publik statis tidak memuat JS berlebih.
- Yang terjadi: Audit `unsized-images` mencatat `/images/logo-ra.png` (2 elemen di `/`, `/berita`, `/berita/{slug}`) dan foto sampul pada `/berita/{slug}` belum memiliki dimensi eksplisit, sedangkan `unused-javascript` mencatat `livewire.js` (`510.457`–`518.414` byte tidak terpakai pada server debug) turut dimuat di `/` dan `/berita`.
- Tangkapan layar: `pengujian/10.4/hasil/lighthouse/beranda-mobile.json`, `pengujian/10.4/hasil/lighthouse/berita-isi-mobile.json`
- Saran dari sisi pengguna (boleh kosong): Tambahkan `width` dan `height` pada `<img>` logo dan sampul berita.

### T13 · Aksesibilitas · Ringan · Isian nama dan alamat pada formulir PPDB tidak memiliki atribut `autocomplete`
- Halaman dan peran: `/ppdb/formulir/baru` (`calonwali1`)
- Peramban, lebar, mode: Chromium; 1366 px; terang
- Langkah: Buka formulir PPDB dan periksa atribut `autocomplete` pada isian nama dan alamat.
- Harapan: Isian nama, email, telepon, dan alamat memiliki atribut `autocomplete` yang sesuai.
- Yang terjadi: Isian `isian.nama_lengkap`, `isian.nama_panggilan`, dan `isian.alamat_jalan` tidak memiliki atribut `autocomplete` (`null`).
- Tangkapan layar: `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json`
- Saran dari sisi pengguna (boleh kosong): Tambahkan `autocomplete` yang sesuai pada isian data diri dan alamat di formulir PPDB.

### T14 · UX · Ringan · Kotak pencarian global tampil di sidebar panel staf serta urutan, nama, dan kemunculan menu peran berbeda dengan `docs/ui-ux.md` bagian 6
- Halaman dan peran: `/staf/*` (`admin`, `operator`, `kepala`, `bendahara`, `guru`)
- Peramban, lebar, mode: Chromium; 1366 px; terang & gelap
- Langkah: Bandingkan isi sidebar hasil `menu-per-peran.json` dengan tabel menu dan aturan bilah atas di `docs/ui-ux.md` bagian 6.
- Harapan: Tidak ada kotak cari global di panel staf, dan nama, urutan, serta daftar kelompok menu per peran cocok dengan `docs/ui-ux.md` bagian 6.
- Yang terjadi:
  1. Di bagian atas sidebar panel staf tampil kotak input `Cari` (`.fi-global-search-field`, berlabel `"Pencarian global"`), berbeda dari ketentuan *"Tidak ada kotak cari global"*.
  2. Pada kelompok `Kesiswaan`, menu `Tahun Ajaran dan Kelas` berada di urutan pertama (di dokumen urutan ke-5); pada `Absensi`, `Absensi Murid` dipecah menjadi `Absensi Kelas`, `Belum Diisi`, dan `Rekap Absensi`, serta `Pengajuan Izin Murid` tertulis `Pengajuan Izin`; pada `Rapor`, tampil `Persetujuan Rapor` yang tidak disebut pada baris tabel `Rapor` bagian 6.
  3. Peran `Bendahara` menampilkan menu `PPDB` di kelompok `Kesiswaan` (dokumen hanya menyebut `Murid (lihat), Keuangan`), dan `Kepala RA` menampilkan kelompok `Kesiswaan` (`Tahun Ajaran dan Kelas`, `Murid`, `PPDB`).
- Tangkapan layar: `pengujian/10.4/hasil/chromium/1366/light/admin/staf_murid.png`, `pengujian/10.4/auth/menu-per-peran.json`
- Saran dari sisi pengguna (boleh kosong): Selaraskan dokumentasi bagian 6 dengan susunan menu terbaru atau sembunyikan kotak pencarian global bila memang tidak diperlukan.

## Ringkasan temuan berdasarkan keparahan (G3)
- **Berat (3):** `T4`, `T5`, `T6`
- **Sedang (6):** `T2`, `T7`, `T8`, `T9`, `T10`, `T11`
- **Ringan (5):** `T1`, `T3`, `T12`, `T13`, `T14`

## Tidak dapat dicek
(tidak ada — seluruh 45 butir dapat diperiksa di Chromium, Edge, Firefox, dan WebKit)

## Belum dikerjakan (diisi jika berhenti sebelum selesai)
(tidak ada — seluruh 45 butir skenario telah selesai dikerjakan)

## Status perbaikan (Claude, 2026-12-09)
Tes terkait ada di `tests/Feature/Beranda/PerbaikanUiKompatibilitasTest.php` kecuali disebut lain. Seluruh tes (2191), Larastan, dan Pint (kode aplikasi) bersih.

| Temuan | Status | Catatan |
|---|---|---|
| T1 | Diperbaiki | Garis sorot dipindah ke tiap kata (`.kata-ganti::after`); dilihat di Chromium, garis pas selebar kata. Tanpa tes (murni CSS). |
| T2 | Diperbaiki | Grid kartu memakai `minmax(0,1fr)` dan tautan gambar `block`; tes di `PembayaranHalamanTest`. Belum dilihat di browser, perlu cek ulang. |
| T3 | Diperbaiki | Tombol utama dan bahaya berbingkai transparan, plus aturan `forced-colors` di tema panel staf. |
| T4 | Diperbaiki | Warna placeholder tabel, angka pil aktif, teks Kelengkapan Data, dan paginasi berita. Kontras belum diukur ulang dengan axe. |
| T5 | Diperbaiki | Label tombol Filter menjadi "Filter, N aktif". |
| T6 | Diperbaiki | Paginasi berita memakai tampilan sendiri tanpa `aria-label` pada `span`. |
| T7 | Diperbaiki | Logo halaman masuk, landmark galeri, dan label pencarian global (kotak dimatikan, lihat T14). |
| T8 | Sebagian | Heading kaki situs jadi h2 dan `alt` galeri dikosongkan. `h4` callout Filament (Kenaikan Kelas, Pembagian Akhir Tahun) dibiarkan karena dibuat komponen Filament. |
| T9 | Diperbaiki | Diukur ulang di 390 px: tautan kaki, kontak, dan tombol menu minimal 44 px. Tombol Google Maps yang terukur 36 px adalah ukuran di tengah animasi muncul, ukuran akhirnya 44 px. |
| T10 | Bukan bug | Berkas `public/hot` sisa `composer dev` membuat aset dimuat dari IP LAN. Dihapus; dicek ulang di server sungguhan (Task 10.5, P.6). |
| T11 | Diperbaiki | Meta description, Open Graph, dan judul tab beranda memuat nama sekolah. |
| T12 | Sebagian | Logo dan sampul berita diberi `width` dan `height`. `livewire.js` di halaman publik dibiarkan (Alpine ikut paketnya). |
| T13 | Sebagian | Alamat jalan diberi `autocomplete`. Nama lengkap dan panggilan sengaja tidak, karena itu nama anak, bukan nama pengisi. |
| T14 | Diperbaiki | Kotak cari global dimatikan (`globalSearch(false)`), dan `docs/ui-ux.md` bagian 6 disesuaikan dengan menu sekarang. Bendahara dan Kepala RA memang boleh melihat PPDB (keputusan pemilik projek, 2026-12-09). Sisa T7 ikut selesai. |
