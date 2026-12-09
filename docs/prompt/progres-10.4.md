# Progres Task 10.4

Terakhir diperbarui: 2026-12-09 19:05
Penguji: Gemini 4 Hydrogen (High) · Sesi ke-2

## Titik berhenti
- Butir terakhir yang selesai bersih: G3 (seluruh 45 butir A1–G3 selesai)
- Butir berikutnya yang harus dikerjakan: (semua selesai)
- Keadaan saat berhenti: `composer dev` sudah dihentikan; tidak ada isian/jendela terbuka yang menggantung; seluruh bukti ada di `pengujian/10.4/hasil/`
- Alasan berhenti: selesai

## Persiapan yang sudah dikerjakan
- [x] migrate:fresh --seed, muat-wilayah, UjiRaporContohSeeder, UjiSitusContohSeeder
- [x] npm run build
- [x] alat di pengujian/10.4/alat/ (Playwright + Firefox + WebKit, Lighthouse, axe-core)
- [x] login tersimpan per peran di pengujian/10.4/auth/
- [x] skrip sapuan di pengujian/10.4/ (`masuk.mjs`, `temukan-rute.mjs`, `halaman.mjs`, `sapu.mjs`, `axe.mjs`) — jalankan `node pengujian/10.4/sapu.mjs --browser=<chromium|edge|firefox|webkit> --widths=<360,390,...> --mode=<light|dark> --peran=<all|...>` dan `node pengujian/10.4/axe.mjs`

## Status per butir
| Kode | Status | Hasil | Berkas bukti | Catatan singkat |
|---|---|---|---|---|
| A1 | Selesai | Lulus | `pengujian/10.4/hasil/a1/` | Tampilan `/` di 1366 & 390 px konsisten di Chromium, Edge, Firefox, WebKit; snap kartu di 390 px pas; tanpa celah ombak/gambar gepeng (1 temuan ringan T1). |
| A2 | Selesai | Lulus | `pengujian/10.4/hasil/a1/hasil-a2-detail.json` | Kata berganti, bilah atas sembunyi/muncul, matahari jadwal, jeda galeri saat disorot, dan kurangi gerak berjalan di semua 4 peramban. Bagian Fakta tidak tampil karena data seeder kosong. |
| B1 | Selesai | Gagal | `pengujian/10.4/hasil/{chromium,firefox,webkit}/{360,390}/light/` | Tidak ada `scrollWidth > clientWidth` di semua peran (Chromium, Firefox 360/390, WebKit 390); halaman guru nyaman di 360 px; namun gagal karena T2 (Verifikasi Pembayaran terpotong ke kanan di 360/390 px). |
| B2 | Selesai | Gagal | `pengujian/10.4/hasil/{chromium,firefox}/{768,1024}/light/` | Sidebar berpindah dari laci (768 px) ke tetap (1024 px); tidak ada gulir ke samping halaman; namun T2 terjadi pada Verifikasi Pembayaran di 768 px (Chromium & Firefox). |
| B3 | Selesai | Lulus | `pengujian/10.4/hasil/{chromium,firefox,webkit}/{1366,1920}/light/` | Pada 1366 & 1920 px (Chromium, Firefox; 1366 WebKit), isi terbatasi lebarnya, formulir PPDB 2 kolom rapi, landing page 1 layar per bagian, overflow 0. |
| B4 | Selesai | Lulus | `pengujian/10.4/hasil/b-khusus/` | Lanskap 844×390: bilah atas/bawah menyisakan 270–334 px area isi, overflow 0 pada `/`, `/portal`, `/staf/absensi-kelas`. |
| B5 | Selesai | Lulus | `pengujian/10.4/hasil/b-khusus/` | Zoom 200% (683×384) dan teks 150% pada `/`, `/login`, `/portal`, `/staf/murid`: overflow 0, tombol tetap terjangkau. |
| B6 | Selesai | Gagal | `pengujian/10.4/hasil/b-khusus/` | Laci menutup setelah klik menu, atur kolom & modal Tambah Peran bekerja; namun T2 terjadi pada Verifikasi Pembayaran di 390 px. |
| B7 | Selesai | Lulus | `pengujian/10.4/hasil/b-khusus/hasil-b4-b7.json` | `/kuitansi/1` merespons HTTP 200 `application/pdf` (`inline; filename=kuitansi-KW-2026-00001.pdf`). |
| C1 | Selesai | Lulus | `pengujian/10.4/hasil/c-khusus/hasil-c-khusus.json` | Sakelar mode di landing, portal wali, dan panel staf menyimpan `filament:theme:mode`, bertahan saat muat ulang & tab baru tanpa kilatan putih, dan mengikuti `prefers-color-scheme`. |
| C2 | Selesai | Lulus | `pengujian/10.4/hasil/{chromium,firefox}/{390,1366}/dark/` | Seluruh 237 halaman di semua peran (Chromium & Firefox 390/1366 px) berpasangan gelap serasi, tidak ada latar putih tertinggal atau teks gelap di latar gelap, `overflow: 0`. |
| C3 | Selesai | Lulus | `pengujian/10.4/hasil/c-khusus/c3-*.png` | Grafik beranda Kepala RA & portal wali, Tiptap, FilePond, peta Leaflet, banner peringatan, ilustrasi sambutan & kosong, serta galat 403/404 tampil serasi di mode gelap (catatan: grafik yang lazy-loaded menunggu beberapa detik setelah digulir sebelum muncul). |
| C4 | Selesai | Gagal | `pengujian/10.4/hasil/axe-ringkas-{light,dark}.json` | Ditemukan pelanggaran kontras di mode terang & gelap pada `.fi-ta-placeholder`, `.text-gray-400` Kelengkapan Data, `.telaga-dt-pil-jumlah` pil aktif, dan paginasi `/berita` gelap (T4). |
| C5 | Selesai | Gagal | `pengujian/10.4/hasil/c-khusus/c5-*.png` | Isi terbaca pada `forced-colors` dan `prefers-contrast: more`, namun tombol utama (`/login` "Masuk" dan panel staf "Tambah Murid") tidak terlihat garis batas tepinya pada `forced-colors` (T3). |
| E1 | Selesai | Gagal | `pengujian/10.4/hasil/axe-ringkas-{light,dark}.json` | Ditemukan 3 aturan `serious` (`color-contrast`, `label-content-name-mismatch`, `aria-prohibited-attr`), 3 aturan `moderate` (`region`, `heading-order`, `landmark-unique`), dan 1 `minor` (`image-redundant-alt`) — T4 s.d. T8. Portal wali & calon wali 0 pelanggaran. |
| E2 | Selesai | Lulus | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json` | Skip link landing aktif saat Tab, urutan Tab logis, modal Hari Libur terbuka via Enter, fokus masuk modal, Esc menutup modal/laci & mengembalikan fokus ke pemicu. |
| E3 | Selesai | Gagal | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-interaktif.json` | Tombol ikon & gambar punya nama/alt (`namelessControls: []`, `imgsNoAlt: []`), namun `/berita` memakai `aria-label` pada `<span>` (T6) dan tombol filter berangka memicu `label-content-name-mismatch` (T5). |
| E4 | Selesai | Gagal | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json` | Semua isian berlabel, `inputmode="numeric"` aktif pada NIK/KK/NSM/NPSN, galat terhubung `aria-invalid`/`aria-describedby` + `role="alert"`; namun isian nama & alamat pada formulir PPDB belum memakai atribut `autocomplete` (T13). |
| E5 | Selesai | Gagal | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-interaktif.json` | Seluruh tombol/tautan terlihat di portal wali >= 44×44 px; namun di landing page 390 px beberapa tautan/tombol di bawah 44 px (T9). Halaman guru mengikuti tinggi kontrol bawaan Filament (36–40 px). |
| E6 | Selesai | Gagal | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json` | Satu `h1` per halaman, `lang="id"`, `aria-current="page"`, judul berubah saat pindah SPA (`Hari Libur - TELAGA` -> `Murid - TELAGA`), namun ada konten di luar landmark (T7) dan heading melompat (T8). |
| E7 | Selesai | Lulus | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json` | Pada `prefers-reduced-motion: reduce`, seluruh blok di `/`, `/login`, `/portal`, `/staf`, `/staf/murid` tetap tampil (`hiddenBlocks: 0`). |
| E8 | Selesai | Lulus | `pengujian/10.4/hasil/c-khusus/` | Badge status, grafik (dengan Lihat Angka), dan pesan galat isian selalu disertai teks penjelasan, bukan warna saja. |
| E9 | Selesai | Lulus | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-interaktif.json` | Pohon aksesibilitas pada `/login`, `/portal`, `/staf/murid` berurutan logis dengan landmark, label, judul kolom, dan status. |
| D1 | Selesai | Gagal | `pengujian/10.4/hasil/lighthouse/ringkasan-lighthouse.json` | Accessibility 94–100, SEO 92, CLS 0–0.001, Performance 94–100; namun Best Practices 81 (< 90) di seluruh 20 uji karena T10. |
| D2 | Selesai | Gagal | `pengujian/10.4/hasil/lighthouse/ringkasan-lighthouse.json` | Audit gagal: `is-on-https` (BP, T10), `meta-description` (SEO, T11), `aria-prohibited-attr` (T6), dan `heading-order` (T8). |
| D3 | Selesai | Gagal | `pengujian/10.4/hasil/lighthouse/` | Ditemukan `unsized-images` pada `/images/logo-ra.png` dan sampul berita, serta `unused-javascript` `livewire.js` (510–518 KiB) di `/` & `/berita` (T12). |
| D4 | Selesai | Gagal | `pengujian/10.4/hasil/e-aksesibilitas/hasil-e-lengkapi.json` | `lang="id"`, `viewport`, favicon terpasang, `portal` & `staf` terlindung login; namun `meta description` & tag Open Graph kosong pada `/` dan `/berita` (T11). |
| F1 | Selesai | Lulus | `pengujian/10.4/hasil/chromium/1366/light/` | Gaya tombol seragam antarhalaman (utama, kedua, bahaya, nonaktif, memuat). |
| F2 | Selesai | Lulus | `pengujian/10.4/hasil/chromium/1366/light/admin/` | Ikon menu & aksi memakai keluarga garis Lucide yang konsisten; ikon internal tabel tetap Heroicons sesuai ui-ux.md. |
| F3 | Selesai | Lulus | `pengujian/10.4/hasil/f-konsistensi/hasil-f-konsistensi.json` | 16 tabel staf memakai pola bilah alat, `AksiBaris`, status, dan paginasi seragam (catatan ringan: `Email Gagal` tetap menampilkan ikon atur kolom). |
| F4 | Selesai | Lulus | `pengujian/10.4/hasil/f-konsistensi/hasil-f-konsistensi.json` | Tidak ada tanggal ISO `yyyy-mm-dd` di layar; Rupiah tanpa desimal tanpa spasi `Rp150.000` di aplikasi (hanya `/komponen` mencontohkan `Rp 150.000`); bulan berbahasa Indonesia. |
| F5 | Selesai | Lulus | `pengujian/10.4/hasil/f-konsistensi/hasil-f-konsistensi.json` | 0 teks antarmuka berbahasa Inggris tersisa di seluruh halaman publik, portal, dan panel staf yang dipindai. |
| F6 | Selesai | Lulus | `pengujian/10.4/hasil/chromium/1366/light/admin/` | Tampilan kosong ramah (`Belum ada hari libur`, `Belum ada pengumuman`, `Tidak ada email gagal`), indikator memuat & validasi seragam. |
| F7 | Selesai | Lulus | `pengujian/10.4/hasil/f-konsistensi/f7-*.png` | Halaman 403/404 di publik, portal, dan panel staf memakai template seragam berbahasa Indonesia dengan tombol Kembali & Kembali ke halaman awal, tanpa jejak teknis. |
| F8 | Selesai | Lulus | `pengujian/10.4/hasil/chromium/1366/light/` | Kartu judul, breadcrumb, tab, radius, dan ritme jarak antarbagian seragam. |
| F9 | Selesai | Lulus | `pengujian/10.4/hasil/f-konsistensi/hasil-f-konsistensi.json` | `Plus Jakarta Sans Variable` termuat dan aktif tanpa font cadangan di Chromium, Firefox, dan WebKit pada landing, portal, dan staf. |
| F10 | Selesai | Lulus | `pengujian/10.4/hasil/f-konsistensi/hasil-f-konsistensi.json` | Durasi transisi tombol (`0.15s`), sidebar (`0.2s`), dan animasi baris (`telaga-baris`) serasi dengan ui-ux bagian 5. |
| F11 | Selesai | Gagal | `pengujian/10.4/auth/menu-per-peran.json` | Portal wali & calon wali cocok persis; namun di panel staf ada kotak `Cari` global, urutan/nama beberapa menu berbeda dengan dokumen, serta `Bendahara` & `Kepala RA` menampilkan menu Kesiswaan tambahan (T14). |
| A3 | Selesai | Lulus | `pengujian/10.4/hasil/a3-a6/hasil-a3-a6.json`, `hasil-a5-a6-detail.json` | Di Chromium, Edge, Firefox, & WebKit: pesan validasi Indonesia (`Wajib diisi.`), NIK menolak huruf (`abc123def456`→`123456`), isian tanggal & tombol memuat (`disabled`, `Memeriksa...`) bekerja sama. |
| A4 | Selesai | Lulus | `pengujian/10.4/hasil/a3-a6/hasil-a3-a6.json`, `bukti-uji.png` | Portal wali di 390 px (Chromium, Edge, Firefox, WebKit): bilah menu bawah menempel di `844 px` dengan `padding-bottom: 112 px` pada konten serta unggah & pratinjau bukti transfer berjalan. |
| A5 | Selesai | Lulus | `pengujian/10.4/hasil/a3-a6/hasil-a5-a6-detail.json`, `bell-open.png` | Panel staf 1366 px (Chromium, Edge, Firefox, WebKit): ciutkan/buka sidebar (`256→48→256 px`), popover lonceng notifikasi, cari tabel Murid (`1` baris), Tiptap & FilePond, serta unduh Excel/PDF bekerja seragam. |
| A6 | Selesai | Lulus | `pengujian/10.4/hasil/a3-a6/hasil-a5-a6-detail.json` | Grafik SVG Kepala RA (`12` elemen), Guru (`6` elemen), grafik `/portal/absensi` + tabel `Lihat Angka`, kuitansi `/kuitansi/1` (`HTTP 200 application/pdf`), dan peta Data Tambahan tampil di keempat peramban. |
| G1 | Selesai | Lulus | `pengujian/10.4/hasil/sapu-*.json` | Agregasi 180 sapuan (`4.266` kunjungan): `0` galat HTTP 500, `0` galat merah permanen dari `localhost` (10 galat berasal dari uji 404 sengaja, 19 gagal permintaan berasal dari aborsi widget Turnstile `challenges.cloudflare.com` & 3 pembatalan navigasi cepat). |
| G2 | Selesai | Lulus | `pengujian/10.4/hasil/sapu-firefox-*.json`, `sapu-webkit-*.json` | Tidak ada aset font, SVG, atau CSS yang gagal dimuat khusus di Firefox maupun WebKit dibanding Chrome. |
| G3 | Selesai | Lulus | `docs/prompt/laporan-10.4.md` | Ringkasan 14 temuan tersusun berdasarkan keparahan (3 Berat, 6 Sedang, 5 Ringan); seluruh 45 butir Selesai. |

## Temuan sejauh ini
- T1 Garis sorot emas di bawah kata berganti judul landing page lebih lebar dari kata aktif yang pendek (rinci di laporan-10.4.md)
- T2 Halaman Verifikasi Pembayaran terpotong ke kanan pada lebar ponsel 360 px dan 390 px (rinci di laporan-10.4.md)
- T3 Tombol utama di `/login` dan panel staf tidak menampilkan garis batas tepi pada mode `forced-colors` (rinci di laporan-10.4.md)
- T4 Kontras teks di bawah 4,5:1 pada placeholder tabel, Kelengkapan Data, pil aktif, dan paginasi `/berita` gelap (rinci di laporan-10.4.md)
- T5 Tombol filter berangka di 9 halaman tabel staf memicu `label-content-name-mismatch` (rinci di laporan-10.4.md)
- T6 Elemen `<span>` paginasi nonaktif di `/berita` memakai `aria-label` terlarang (rinci di laporan-10.4.md)
- T7 Konten di luar landmark `region` dan landmark `region` duplikat di `/` (rinci di laporan-10.4.md)
- T8 Urutan heading melompat dan `alt` duplikat di galeri polaroid (rinci di laporan-10.4.md)
- T9 Area sentuh di bawah 44×44 px pada landing page 390 px (rinci di laporan-10.4.md)
- T10 Aset Vite dev dimuat lewat IP LAN `192.168.100.54:5173` membuat skor Best Practices Lighthouse 81 (rinci di laporan-10.4.md)
- T11 Halaman publik & berita tidak memiliki `meta description` dan tag Open Graph (rinci di laporan-10.4.md)
- T12 Gambar logo & sampul berita tanpa `width`/`height` serta `livewire.js` dimuat di halaman statis publik (rinci di laporan-10.4.md)
- T13 Isian nama & alamat pada formulir PPDB tidak memiliki atribut `autocomplete` (rinci di laporan-10.4.md)
- T14 Kotak pencarian global tampil di sidebar panel staf serta beberapa urutan/nama menu berbeda dengan `docs/ui-ux.md` bagian 6 (rinci di laporan-10.4.md)

## Perintah penting untuk melanjutkan
- `composer dev` untuk menyalakan server (`http://localhost:8000`) dan pekerja antrean.

## Catatan untuk yang melanjutkan
- Proses `php artisan serve` lama (PID 28460 / 33944) dihentikan sebelum `migrate:fresh`.
