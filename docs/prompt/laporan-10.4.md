# Laporan Uji Kompatibilitas dan Audit UI/UX (10.4)

Penguji: Gemini 4 Hydrogen (High). Mulai 2026-12-09. Sesi: 1.

## Catatan lingkungan uji
- Peramban dan versinya:
  - Chromium (Chrome for Testing Playwright): `159.0.8154.6` (acuan Chrome)
  - Microsoft Edge: `158.0.4370.61`
  - Firefox (Playwright): `159.0`
  - WebKit (Playwright): `27.2`
- Lebar yang dipakai: 360, 390, 768, 1024, 1366, 1920 px (serta 844×390 untuk B4).
- Alat dan cara menjalankannya: Playwright (`1.65.2`), `@axe-core/playwright` (`4.14.1`), dan `lighthouse` dipasang di `pengujian/10.4/alat/`. Skrip di `pengujian/10.4/`: `masuk.mjs`, `halaman.mjs`, `sapu.mjs`, `axe.mjs`.

## Ringkasan
- Butir skenario: Lulus 5, Gagal 1, Tidak dapat dicek 0, Belum 39
- Temuan: Bug 0, Tampilan 2, UX 0, Aksesibilitas 0, Kompatibilitas 0

## Skor Lighthouse (D1)
| Halaman | Mode | Performance | Accessibility | Best Practices | SEO | LCP | CLS | TBT |
|---|---|---|---|---|---|---|---|---|

## Hasil per butir
| Kode | Hasil | Peramban (bila relevan) | Catatan singkat |
|---|---|---|---|
| A1 | Lulus | Chromium, Edge, Firefox, WebKit | Susunan, huruf Plus Jakarta Sans, ombak, maskot, gambar, dan snap kartu 390 px seragam di keempat peramban. Catatan ringan: T1. |
| A2 | Lulus | Chromium, Edge, Firefox, WebKit | Kata berganti (`belajar`→`bermain`), bilah atas sembunyi/muncul, matahari jadwal bergerak, galeri jeda saat disorot (`paused`), transisi tombol/kartu, serta `prefers-reduced-motion` berjalan di keempat peramban. Bagian fakta tidak tampil karena data seeder kosong. |
| B4 | Lulus | Chromium | Lanskap 844×390 di `/`, `/portal`, dan `/staf/absensi-kelas`: bilah atas 56–83 px dan bilah bawah portal 63 px (sisa tinggi 270–334 px), tanpa gulir ke samping. |
| B5 | Lulus | Chromium | Zoom 200% (683×384) dan teks 150% di `/`, `/login`, `/portal`, `/staf/murid`: tidak ada teks terpotong atau gulir ke samping (`overflow: false`). |
| B6 | Gagal | Chromium | Laci sidebar di 390 px menutup otomatis setelah pindah halaman ke Murid, pengatur kolom tampil lengkap, modal Tambah Peran menggulir rapi; namun pada Verifikasi Pembayaran di 390 px kartu Bukti Transfer terpotong ke kanan (T2). |
| B7 | Lulus | Chromium | Kuitansi `/kuitansi/1` di 390 px merespons HTTP 200 dengan `Content-Type: application/pdf` (`inline`). |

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

## Tidak dapat dicek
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

## Belum dikerjakan (diisi jika berhenti sebelum selesai)
(sedang berjalan)
