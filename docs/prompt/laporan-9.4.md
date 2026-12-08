# Laporan Pemeriksaan Browser Tahap 9

## Ringkasan
- Butir skenario: Lulus 57, Gagal 0, Tidak dapat dicek 3
- Temuan: Bug 0, Tampilan 1, UX 3

Tanggal pengujian: Selasa, 8 Desember 2026 (`http://localhost:8000`, `php artisan migrate:fresh --seed`, `php artisan storage:link`, `npm run build`, lalu `php artisan db:seed --class=UjiSitusContohSeeder` pada Bagian B). Pengujian dilakukan dengan Microsoft Edge (headless berbasis Chromium via Playwright) pada 1366×768 dan 390×844. Seluruh tangkapan layar dan berkas uji tersimpan di `pengujian/tahap-9/`.

## Angka kecepatan (H1, H2, H3)
- **H1 (390 px, Slow 4G: 1,6 Mbps turun / 750 Kbps naik / latensi 150 ms, cache dimatikan):**
  - Jumlah permintaan (`localhost`): **10 permintaan**
  - Total data terkirim: **927,1 KB** (transfer jaringan **949 KB**)
  - First Contentful Paint (judul terlihat): **2,79 detik** (2.792 ms)
  - DOMContentLoaded: **6,82 detik** (6.816 ms)
  - Selesai dimuat (`load`): **6,85 detik** (6.849 ms; waktu dinding 6,86 detik)
  - 5 berkas terbesar:
    1. `595,8 KB` — `/livewire-29b98f14/livewire.js?id=eb714c1b`
    2. `139,4 KB` — `/images/logo-ra.png`
    3. `129,8 KB` — `/` (dokumen HTML)
    4. `44,6 KB` — `/storage/foto_situs/2026/12/...jpg` (foto pembuka)
    5. `4,4 KB` — `/storage/karya_anak/2026/12/...png` (karya anak)
- **H2 (Lighthouse mobile):** Tidak dapat dicek (Lighthouse CLI tidak terpasang di lingkungan terminal ini).
- **H3 (390 px, CPU 4x slowdown, gulir seluruh halaman):** Total **59 frame**, rata-rata **57 ms/frame**, maksimum **91 ms/frame**, **43 frame** melebihi 50 ms (~17–18 fps saat perlambatan CPU 4x, tanpa macet total).

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | Di 1366 px sebelum diisi, tampil bilah atas, pembuka ("Tempat anak … dengan gembira", gerbang ilustrasi sekolah, 2 maskot, 4 gambar krayon), PPDB + Langkah Mendaftar, Kontak, dan kaki halaman; tanpa bagian kosong (`A1_hero.png`, `A1_ppdb.png`, `A1_kontak.png`, `A1_footer.png`). |
| A2 | Lulus | Menu bilah atas hanya berisi **PPDB** dan **Kontak**; keduanya menggulir ke bagiannya (`scrollY` 799 dan 2022). |
| A3 | Tidak dapat dicek | Pada `migrate:fresh --seed`, `PeriodePpdbContohSeeder` sudah membuka periode PPDB 2027/2028 sehingga bagian PPDB tampil "Pendaftaran dibuka" dengan tombol formulir (`A1_ppdb.png`). Keadaan "belum dibuka" tanpa tombol formulir diverifikasi saat periode ditutup pada F5 (`F5_tutup.png`). |
| A4 | Lulus | `/berita` menampilkan tampilan kosong yang rapi ("Belum ada berita") dengan bilah atas dan kaki halaman yang sama; klik menu bilah atas membawa kembali ke `/#ppdb` (`A4.png`). |
| A5 | Lulus | Di 390 px tidak ada gulir ke samping (`scrollWidth 375`); menu desktop tersembunyi dan diganti tombol laci **Buka menu** (`A5_hero.png`, `A5_ppdb.png`). |
| B1 | Lulus | Setelah `UjiSitusContohSeeder`, seluruh 13 bagian muncul dan menu bilah atas menjadi **Profil, Program, Keseharian, PPDB, Berita, Galeri, Kontak** (`B1.png`). |
| C1 | Lulus | `/staf/isi-halaman` memuat seluruh 13 bagian (Pembuka sampai Judul Lain), tombol **Lihat Situs**, dan data dummy sudah terisi di formulir (`C1.png`). |
| C2 | Lulus | Judul `"Tempat anak {kata} dengan ceria"`, 3 kata berganti, pengantar, 3 fakta (`2002`, `8`, `4`), profil 2 paragraf, perkiraan dibuka (`Januari 2027`), telepon, WA `0812 3456 7890`, email, dan jam layanan tersimpan (`Isi halaman disimpan.`), tetap setelah muat ulang, dan tampil di `/` (`C2.png`). |
| C3 | Lulus | Judul/pengantar ubahan (Program, Galeri, ajakan) tampil di `/` setelah disimpan, dan kembali ke judul bawaan setelah dikosongkan dan disimpan lagi. |
| C4 | Lulus | Tambah, lipat/buka, pilih ilustrasi, dan hapus butir daftar berjalan halus; perubahan tercermin di `/` setelah Simpan. |
| C5 | Lulus | Jadwal `07:00` ("Penyambutan Pagi Uji C5") yang ditambahkan di urutan paling bawah tampil paling atas di `#sehari` sebelum `07.30` (`G1_sehari.png`). |
| C6 | Lulus | Seluruh isian salah ditolak dengan pesan bahasa Indonesia yang jelas: telepon `abc` (`Format telepon tidak valid.`), email `salah` (`Alamat email tidak valid. Contoh: nama@contoh.com`), lintang `200` (`Nilai tidak boleh lebih dari 90.`), lintang tanpa bujur (`Bujur Peta wajib diisi jika lintang Peta diisi.`), Instagram `abc` (`Alamat situs tidak valid. Awali dengan https://`), fakta/judul kegiatan/jam jadwal kosong (`Wajib diisi.`), kata berganti > 30 huruf (`Kata yang Berganti tidak boleh lebih dari 30 karakter.`), dan fasilitas tanpa ilustrasi (`Ilustrasi wajib diisi.`). |
| C7 | Lulus | Tombol tambah otomatis menghilang saat batas maksimal tercapai pada Fakta (3), Program Kelas (4), Kegiatan (9), Jadwal (10), Pembiasaan (8), dan Fasilitas (8). |
| C8 | Lulus | Unggah `pembuka.jpg` (diubah ukuran ke 1600×1067), ganti `pembuka-tegak.jpg`, dan unggah ulang `pembuka.jpg` berhasil (`Foto pembuka tersimpan.`). `bukan-gambar.pdf` ditolak (`Jenis berkas tidak valid`). Di `/` foto mengisi gerbang lengkung dengan `object-fit: cover` tanpa gepeng (`C8_admin.png`, `C8_site.png`). |
| C9 | Lulus | Mengunggah 4 karya anak satu per satu berhasil; setelah 4 gambar tombol **Unggah Gambar** hilang. Hapus memakai jendela konfirmasi (`Hapus Gambar Karya Anak?`), lalu tombol muncul lagi dan gambar ke-5 dapat diunggah. Di `/` karya menggantikan gambar krayon contoh (`C9_2karya.png`, `C9_4karya.png`). |
| C10 | Lulus | Halaman Isi Halaman di 390 px dan mode gelap rapi, tanpa luapan horizontal (`scrollWidth 390`), tombol Simpan terjangkau (`C10.png`). |
| D1 | Lulus | Berita "Kegiatan Manasik Haji Cilik Uji D1" dengan sampul, teks tebal, miring, daftar, dan tabel tersimpan sebagai Draf (`Berita disimpan sebagai draf.`). Toolbar editor rapi di 1366 px dan 390 px (`D1_1366.png`, `D1_390.png`). |
| D2 | Lulus | Simpan tanpa judul ditolak (`Wajib diisi.`); simpan tanpa isi ditolak (`Isi wajib diisi.`). |
| D3 | Lulus | Tanpa masuk, berita draf tidak muncul di `/berita` dan membuka `/berita/kegiatan-manasik-haji-cilik-uji-d1` mengembalikan HTTP 404. |
| D4 | Lulus | Setelah diterbitkan (`Berita diterbitkan.`), berita D1 menjadi berita utama di `/` diikuti 3 judul berikutnya (termasuk judul panjang dan tanpa sampul yang tetap rapi) dan tombol **Semua Berita** (`D4.png`). |
| D5 | Lulus | `/berita` menampilkan 9 berita per halaman (halaman 2 berisi 2 berita), terbaru di atas. Detail berita menampilkan format D1, ada tautan kembali ke `/berita`, tanpa luapan halaman di 390 px, serasi terang dan gelap (`D5_list.png`, `D5_detail_390.png`, `D5_dark.png`). |
| D6 | Lulus | Mengubah judul berita terbit tidak mengubah slug/URL (HTTP 200 dengan judul baru); menjadikan Draf berhasil (`Berita dijadikan draf.`); hapus memakai konfirmasi (`Hapus Berita?`) dan berhasil (`Data berhasil dihapus`). |
| D7 | Lulus | Tombol **Lihat di Situs** mengarah ke URL berita terbit yang benar (`/berita/kegiatan-manasik-haji-cilik-uji-d1`). |
| E1 | Lulus | Menu Galeri menampilkan 6 foto dummy beserta nama kegiatan dan tanggalnya (`E1.png`). |
| E2 | Lulus | Mengunggah `kegiatan1.jpg` sampai `kegiatan6.jpg` sekaligus berhasil (`6 foto diunggah.`), seluruhnya masuk dengan nama kegiatan dan tanggal yang sama (`E2.png`). |
| E3 | Lulus | Tanggal besok (`09/12/2026`) dinonaktifkan di pemilih tanggal (`aria-disabled="true"`); `bukan-gambar.pdf` ditolak (`Jenis berkas tidak valid`). |
| E4 | Lulus | Hapus memakai konfirmasi (`Hapus Foto?`); saat tersisa 1 foto, deretan galeri di `/` mengulang foto tersebut (16 elemen gambar) tanpa celah (`E4_1foto.png`). Unggah ulang 6 foto berhasil. |
| E5 | Lulus | Daftar galeri di 390 px dan mode gelap rapi tanpa luapan horizontal (`scrollWidth 390`) (`E5.png`). |
| F1 | Lulus | Dengan periode PPDB terbuka, `/` menampilkan judul tahun ajaran tujuan (`PPDB 2027/2028 dibuka sampai 30 Juni 2027`), syarat usia, dokumen wajib, dan tombol **Isi Formulir Pendaftaran**. |
| F2 | Lulus | Menekan **Isi Formulir Pendaftaran** membuka `/ppdb/daftar` ("Daftar PPDB") tanpa galat (`F2.png`). |
| F3 | Lulus | Mengubah Biaya Pendaftaran menjadi `Rp150.000` di Jenis Tagihan langsung memperbarui nominal menjadi `Rp150.000` baik di rincian `#ppdb` maupun di bagian **Langkah mendaftar**. |
| F4 | Lulus | Mengecilkan kuota menjadi `4` (sama dengan kursi terisi) menampilkan label `Kuota penuh` dan keterangan `Kuota sudah penuh. Formulir yang dikirim masuk daftar tunggu...` (`F4_penuh.png`). |
| F5 | Lulus | Menutup periode mengembalikan bagian PPDB ke `Belum dibuka — Pendaftaran belum dibuka.` dengan `Perkiraan dibuka: Januari 2027` tanpa tombol formulir (`F5_tutup.png`). Periode dibuka kembali untuk Bagian G–H. |
| F6 | Lulus | Keempat butir Tanya Jawab PPDB (`<details>`) membuka dan menutup halus baik dengan klik maupun tombol Enter (`open: false -> true -> false`). |
| G1 | Lulus | Di 1366 px terang, seluruh 13 bagian tampil dalam urutan yang tepat dengan tinggi sekitar satu layar (688–841 px), tanpa luapan horizontal (`scrollWidth 1351`), tanpa teks terpotong atau bertumpuk (`G1_hero.png`–`G1_footer.png`). |
| G2 | Lulus | Pembatas ombak antarbagian menyambung mulus tanpa garis atau celah di mode terang maupun gelap (`G1_berita.png`, `G1_kontak.png`, `E4_1foto.png`). |
| G3 | Lulus | Di 390 px terang, rapi tanpa gulir ke samping (`scrollWidth 375`), tombol mudah ditekan, maskot dan karya anak tidak menutupi teks (`G3_hero.png`–`G3_kontak.png`). |
| G4 | Lulus | Di 390 px mode sentuh, bagian Program, Kegiatan, Pembiasaan, dan Fasilitas memiliki kontainer geser horizontal tersendiri tanpa menggeser halaman. |
| G5 | Lulus | Laci menu di 390 px terbuka saat ditekan (`aria-expanded="true"`), menutup saat tekan Esc, menutup saat digulir ke bawah (`aria-expanded="false"`), dan memilih butir menggulir ke bagiannya (`scrollY 5840`). |
| G6 | Lulus | Mode gelap lewat sakelar matahari/bulan rapi dan terbaca di 1366 px dan 390 px; pilihan mode tetap setelah muat ulang dan saat membuka `/berita` (`G6_1366_dark.png`, `G6_390_dark.png`). |
| G7 | Lulus | Pembuka menampilkan kata judul berganti tanpa melompat, 3 angka fakta (`2002`, `8`, `4`), gerbang dengan foto, dua maskot, dan 4 karya anak (`G1_hero.png`). |
| G8 | Lulus | Setelah gulir cepat sampai bawah, tidak ada bagian atau blok animasi yang tertinggal tidak terlihat (`opacity < 0.5`: 0). |
| G9 | Lulus | Bilah atas bersembunyi saat digulir ke bawah (`bilah sembunyi`, `y: -103`) dan muncul kembali saat digulir ke atas (`bilah`, `y: 0`). |
| G10 | Lulus | Bagian Sehari di Sekolah memiliki 7 butir jadwal interaktif dengan sorotan jam aktif dan ilustrasi matahari (`G1_sehari.png`). |
| G11 | Lulus | Kartu dan tombol memiliki respons sorot/tekan yang rapi tanpa teks buram atau kartu tertinggal miring. |
| G12 | Lulus | Deretan galeri (`rel-jalan`) berjalan terus dengan animasi `situs-jalan` (`running`) tanpa celah (`E4_1foto.png`). |
| G13 | Lulus | Peta di Kontak tertutup tombol `Klik untuk menggeser peta` sebelum diklik; setelah diklik penutup hilang sehingga peta dapat digeser (`G1_kontak.png`). |
| G14 | Lulus | Tautan `tel:0267123456`, `https://wa.me/6281234567890`, `mailto:ra@alkautsar.sch.id`, `Buka Google Maps`, serta 4 tombol media sosial berurutan **WhatsApp, Instagram, Facebook, YouTube** lengkap dengan ikon SVG tampil di Kontak dan kaki halaman. |
| G15 | Lulus | Tombol `Lihat info pendaftaran` (`#ppdb`), `Datang ke sekolah` (`#kontak`), dan tautan kaki halaman mengarah ke tujuan yang benar. |
| G16 | Lulus | Dengan `prefers-reduced-motion: reduce`, seluruh bagian langsung tampil (`hidden_sections: 0`) dan animasi marquee galeri berhenti (`galeri_running_anims: 0`). |
| G17 | Lulus | Pada lebar 768 px, 1024 px, dan 1920 px tidak ada luapan horizontal dan susunan tetap rapi (`G17_768.png`, `G17_1920.png`). |
| G18 | Lulus | Menekan Tab pertama kali dari awal halaman memunculkan dan memfokuskan tautan `Lewati ke isi halaman` (`#isi`). |
| G19 | Lulus | Setelah masuk sebagai `operator`, tombol di `/` menjadi **Buka TELAGA** menuju `/staf`; sebagai `wali`, menjadi **Buka TELAGA** menuju `/portal`. |
| G20 | Tidak dapat dicek | Hanya satu peramban yang terpasang di mesin pengujian (Microsoft Edge berbasis Chromium); Firefox/Chrome terpisah tidak tersedia. |
| H1 | Lulus | Tercatat pada bagian Angka kecepatan di atas (10 permintaan, 927,1 KB, FCP 2,79 detik, selesai 6,85 detik pada Slow 4G). |
| H2 | Tidak dapat dicek | Lighthouse CLI tidak terpasang di lingkungan terminal pengujian. |
| H3 | Lulus | Tercatat pada bagian Angka kecepatan di atas (rata-rata 57 ms/frame, maks 91 ms pada CPU 4x slowdown). |
| H4 | Lulus | Tidak ada galat merah dari `localhost` di konsol pada `/`, `/berita`, maupun halaman satu berita (0 galat). |
| H5 | Lulus | Sebagai `guru`, menu Situs Web tidak ada di bilah samping, dan membuka `/staf/isi-halaman`, `/staf/berita`, maupun `/staf/galeri` langsung ditolak (HTTP 403) (`H5.png`). |
| I1 | Lulus | Setelah menghapus foto pembuka, 4 karya anak, 29 butir daftar, profil, visi, dan mengosongkan akreditasi, seluruh bagian Program, Kegiatan, Sehari, Pembiasaan, Fasilitas, Fakta, dan Tanya Jawab hilang rapi dari halaman dan menu, ilustrasi bawaan kembali tampil, tanpa luapan di 1366 px maupun 390 px (`I1_1366.png`, `I1_390.png`). |

## Temuan

### T1 · UX · Sedang · Halaman depan publik (`/`) memuat `livewire.js` sebesar 595,8 KB
- Halaman dan peran: `/` (umum / tanpa masuk, 390 px, Slow 4G).
- Langkah: Muat `/` dengan cache dimatikan dan jaringan Slow 4G, lalu periksa daftar berkas terbesar.
- Harapan: Halaman depan publik ringan agar cepat selesai dimuat di ponsel dengan koneksi lambat.
- Yang terjadi: Berkas terbesar di `/` adalah `/livewire-29b98f14/livewire.js?id=eb714c1b` sebesar `595,8 KB` (64% dari total 927,1 KB), membuat waktu selesai muat mencapai `6,85 detik` meski judul sudah tampil di `2,79 detik`.
- Tangkapan layar: —
- Saran dari sisi pengguna: Jika halaman depan publik tidak memerlukan Livewire, hindari memuat `livewire.js` di rute publik agar muatan ponsel berkurang lebih dari setengah.

### T2 · UX · Ringan · Pesan penolakan unggah PDF berbunyi "Mengharapkan image/jpeg, image/png atau image/webp"
- Halaman dan peran: `/staf/isi-halaman` (Unggah Foto Pembuka) dan `/staf/galeri` (Unggah Foto Galeri), peran `operator`.
- Langkah: Pilih berkas `bukan-gambar.pdf` pada kotak unggah foto.
- Harapan: Pesan penolakan berbahasa Indonesia yang natural seperti pada Tanda Tangan & Stempel.
- Yang terjadi: Berkas ditolak dengan pesan `Jenis berkas tidak valid` — `Mengharapkan image/jpeg, image/png atau image/webp`.
- Tangkapan layar: —
- Saran dari sisi pengguna: Samakan redaksinya menjadi kalimat yang lebih wajar, misalnya `Hanya menerima berkas JPG, PNG, atau WebP`.

### T3 · Tampilan · Ringan · Teks dalam sel tabel berita terpotong di lebar 390 px
- Halaman dan peran: `/berita/kegiatan-manasik-haji-cilik-uji-d1` (umum, 390 px).
- Langkah: Buka berita yang memuat tabel 3 kolom pada lebar 390 px.
- Harapan: Isi tabel terbaca utuh tanpa melebar keluar layar.
- Yang terjadi: Halaman tidak meluap ke samping (`scrollWidth 375`), namun teks di beberapa sel tabel terpotong di tepi sel (`Pembuka`, `08.0`).
- Tangkapan layar: `pengujian/tahap-9/D5_detail_390.png`.
- Saran dari sisi pengguna: Bungkus tabel di dalam kontainer yang dapat digulir ke samping (`overflow-x: auto`) atau izinkan pemenggalan kata di sel tabel pada layar ponsel.

### T4 · UX · Ringan · Bagian Profil tetap tampil pada I1 ketika Nama Yayasan dan NPSN masih terisi di Pengaturan
- Halaman dan peran: `/` setelah mengosongkan isi di `/staf/isi-halaman` dan mengosongkan akreditasi di `/staf/pengaturan` (I1).
- Langkah: Hapus profil, visi, misi, dan seluruh daftar di Isi Halaman, kosongkan akreditasi di Pengaturan, lalu buka `/`.
- Harapan: Bagian yang dikosongkan hilang rapi dari halaman dan menu.
- Yang terjadi: Program, Kegiatan, Sehari, Pembiasaan, Fasilitas, Fakta, dan Tanya Jawab hilang rapi, sementara bagian **Profil** tetap tampil di halaman dan menu karena isian Nama Yayasan (`Yayasan Pendidikan Al Kautsar`) dan NPSN (`69730001`) dari langkah persiapan G masih terisi di Pengaturan.
- Tangkapan layar: `pengujian/tahap-9/I1_1366.png`.
- Saran dari sisi pengguna: —

## Tidak dapat dicek
- A3: Setelah `php artisan migrate:fresh --seed`, `PeriodePpdbContohSeeder` sudah membuat periode PPDB 2027/2028 berstatus **Dibuka**, sehingga keadaan "belum dibuka" tidak tampil di awal A3 (keadaan "belum dibuka" tanpa tombol formulir sudah diverifikasi pada F5 saat periode ditutup).
- G20: Hanya satu peramban yang tersedia di mesin pengujian (Microsoft Edge berbasis Chromium); Firefox maupun Chrome terpisah tidak terpasang.
- H2: Lighthouse CLI tidak terpasang di lingkungan terminal pengujian sehingga skor Lighthouse mobile tidak dapat dijalankan.
