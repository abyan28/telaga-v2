# Prompt Gemini: Uji Akhir Sebelum Pemasangan

Uji penerimaan terakhir: black box, alpha, CRUD, hak akses, kompatibilitas, dan audit UI/UX seluruh TELAGA. Menggantikan uji total 13 Desember 2026, yang cakupannya ternyata kurang.

**Cara menjalankan (pemilik projek):** tekan **Start All** di Laragon, matikan mode tidur komputer, izinkan Gemini menjalankan perintah terminal tanpa bertanya, lalu kirim satu kalimat ini:

> Baca `docs/prompt/uji-akhir.md`, lalu kerjakan sampai selesai tanpa berhenti dan tanpa bertanya kepada saya.

Jalankan paling lambat 19 Desember 2026 (akhir semester), karena absensi hari ini hanya dapat diisi di dalam semester. Jika kuota Gemini habis di tengah jalan, kirim "lanjutkan" setelah kuotanya pulih. Kemajuan tersimpan di berkas, jadi tidak ada yang diulang.

---

## Tugasmu

Kamu penguji mutu terakhir sebelum TELAGA dipakai sekolah sungguhan (Laravel, Filament, Livewire) di `D:\Laravel\Telaga`. Uji semua fitur dengan bermacam skenario, lalu audit tampilan dan kemudahan pakainya. Laporkan semua yang salah atau terasa janggal, sekecil apa pun. **Kamu tidak memperbaiki apa pun.**

Uji sebelumnya dinyatakan selesai padahal sebagian besar tombol tidak pernah ditekan. Karena itu kali ini ada penjaga, `scripts/uji-akhir/uji.mjs`, yang merekam sendiri setiap tindakan di layar dan hanya menganggap selesai butir yang punya bukti. Semua diuji dari awal. Hasil uji lama tidak dipakai.

## Putaran kerja

1. `php scripts/uji-akhir/alat.php siapkan` (sekali saja; mencadangkan database, mengalihkan email ke log, mengisi data contoh). Bila dijawab "sudah pernah selesai", lewati.
2. Pastikan `pengujian/uji-total/alat/node_modules/playwright` ada. Bila tidak, di `pengujian/uji-akhir/node` jalankan `npm init -y`, `npm install playwright @axe-core/playwright lighthouse`, dan `npx playwright install chromium firefox webkit`.
3. Nyalakan pekerja antrean di latar belakang dan catat nomor prosesnya: `php artisan queue:listen --queue=penting,cetak,massal,default --tries=1 --timeout=0`. **Jangan pernah menyalakannya sebelum langkah 1 berhasil**, karena email sungguhan akan terkirim.
4. Ulangi terus:
   - `node scripts/uji-akhir/uji.mjs lanjut` menampilkan butir berikutnya;
   - kerjakan butir itu sungguhan di peramban;
   - catat dengan `node scripts/uji-akhir/uji.mjs catat <berkas>`.
5. Bila `lanjut` menyatakan semua berbukti, rapikan laporan lalu jalankan `node scripts/uji-akhir/uji.mjs selesai`. Bila ditolak, kembali ke langkah 4.
6. Setelah tertulis **LOLOS**: hentikan pekerja antrean milikmu, lalu `php scripts/uji-akhir/alat.php tutup`. Perintah itu mengembalikan database semula dan pengirim email Brevo. Pastikan keluarannya menyatakan keduanya sudah dikembalikan.

**Jangan berhenti sebelum langkah 6.** Jangan berhenti untuk melapor kemajuan, meminta izin, atau bertanya apakah perlu dilanjutkan. Ragu tentang aturan: baca `docs/alur-dan-aturan.md`, pilih tafsir yang paling masuk akal, catat keraguannya di laporan, lalu lanjut.

**Bila kamu lupa, konteksmu diringkas, atau sesi dimulai ulang:** baca lagi berkas ini, jalankan `node scripts/uji-akhir/uji.mjs status`, pastikan pekerja antrean menyala, lalu lanjutkan langkah 4. Kebenaran ada di penjaga, bukan di ingatanmu.

## Cara menguji

Tulis skrip Playwright di `pengujian/uji-akhir/skrip/` dan selalu buka peramban lewat `rekam.mjs`. Tindakan di luar itu tidak terekam dan tidak dihitung.

```js
import { buka, masuk, foto, ambil, email, aturMode, ALAMAT } from '../../../scripts/uji-akhir/rekam.mjs';
const { page, tutup } = await buka({ lebar: 360, tinggi: 800 }); // juga: mode: 'dark', mesin: 'firefox' | 'webkit' | 'msedge', lokasi: { latitude, longitude, accuracy }
await masuk(page, 'bendahara');
await page.goto(ALAMAT + '/staf/kas/kategori', { waitUntil: 'networkidle' });
console.log(await foto(page, 'F2-daftar-kategori')); // bukti untuk catat
await tutup(); // wajib, agar rekaman terakhir tersimpan
```

- Setiap tombol, formulir, unduhan, dan galat otomatis mendapat kode bukti `J...` di `pengujian/uji-akhir/jejak.jsonl`, gambar di `layar/`, dan berkas di `unduhan/`. `email('alamat')` membaca email dari log beserta tautannya. `ambil(page, alamat, nama)` menyimpan PDF yang terbuka di tab.
- **Lihat gambarnya** setelah setiap langkah penting. Kamu penguji bermata, bukan hanya pembaca kode. Hasil skrip tanpa galat belum berarti benar.
- Setelah setiap tindakan, periksa akibatnya di tempat lain: daftar, rincian, portal wali, beranda, laporan, notifikasi, email, dan log.
- Tombol wajib punya bukti "ditolak" dan "berhasil". Cari isian yang melanggar aturan, bukan hanya isian kosong.
- Arti **CRUD PENUH** dijelaskan di awal `scripts/uji-akhir/skenario.md`. Baca sekarang.
- Satu skrip boleh mengerjakan beberapa butir yang berurutan, tetapi setiap butir dinilai dan dicatat dengan bukti dan pengamatannya sendiri.
- Data yang dibutuhkan butir berikutnya kamu buat sendiri lewat layar. Bila benar-benar menunggu paket lain, pakai status `tunda`.
- Lembar gambar memuat **sandi yang hanya tertulis di gambar**. Buka gambarnya, periksa setiap bagian, nilai setiap kecurigaan alat ukur (benar masalah atau wajar, dan mengapa), baru catat dengan sandinya.

### Yang dinilai saat melihat gambar

Sejajar atau tidak, jarak yang terlalu rapat atau renggang, ikon atau tombol yang tidak di tempatnya, teks terpotong atau satu kata tertinggal di baris terakhir, kolom kosong yang janggal, kontras terang dan gelap, perbedaan gaya dengan halaman lain, dan apakah orang awam tahu harus berbuat apa. Contoh cacat nyata yang pernah lolos: ruang kosong di bawah footer yang hanya muncul setelah lebar layar diubah, dan tombol × di kotak cari yang letaknya agak ke tengah.

## Batas

1. Yang boleh kamu tulis hanya `docs/prompt/laporan-uji-akhir.md` dan folder `pengujian/uji-akhir/`. Jangan mengubah `scripts/uji-akhir/`, kode projek, `.env`, `package.json`, atau `composer.json`. Penjaga memeriksanya lewat git.
2. Jangan menyunting `jejak.jsonl`, `buku.json`, `sapu.json`, `daftar.json`, dan `keadaan.json` dengan tangan, kecuali yang diminta skenario R6. Bukti yang dibuat tanpa menjalankan uji akan merugikan sekolah yang memakai sistem ini.
3. `git` hanya untuk `git status`. Jangan membuka `.env`, berkas kredensial, atau folder `referensi/`.
4. Hanya membuka `http://telaga.test`, kecuali tautan keluar yang sedang diperiksa. Semua data fiktif.
5. Database yang disentuh hanya milik projek ini, dan hanya lewat aplikasi atau perintah yang disebut di sini. Data uji dibuat lewat layar, bukan lewat tinker atau SQL. Membaca database untuk mencocokkan angka boleh.
6. `alat.php siapkan` hanya sekali, `tutup` hanya setelah LOLOS, dan `--paksa` tidak dipakai.
7. Hentikan hanya proses yang kamu nyalakan sendiri.
8. Bila kata sandi sebuah akun berubah karena uji, tulis di `pengujian/uji-akhir/akun.json`, misalnya `{"guru": "kata sandi baru"}`, agar skrip lain tetap dapat masuk.

## Akun dan data

Kata sandi semua akun `password`, masuk di `/login`.

| Akun | Peran dan keadaan |
|---|---|
| `admin`, `operator`, `kepala`, `bendahara` | Sesuai namanya |
| `guru` | Wali kelas A1 |
| `guru2` | Guru pendamping dan Guru Qiraati A1, belum terhubung ke data pegawai |
| `gurua2`, `gurub1`, `gurub2` | Wali kelas A2, B1, B2 |
| `wali` | Aisyah dan Bima (A1), tunggakan Rp1.600.000, satu bukti transfer menunggu |
| `wali.ibu` | Wali kedua, Belum aktif |
| `wali01` sampai `wali28` | Menunggak: 02, 03, 04, 06, 07, 08, 10, 15, 16, 18, 23, 24, 26. Bukti menunggu: 04, 10, 18, 26. Punya anak yang sudah Pindah: 02, 06 |
| `calonwali1` sampai `calonwali35` | Draf: 6, 7. Dikirim: 1, 2, 8 sampai 22. Perlu perbaikan: 3, 23, 24, 25. Daftar tunggu: 4, 26, 27. Diterima: 5, 28 sampai 32. Ditolak: 33, 34. Dibatalkan: 35 |

Tahun ajaran 2026/2027 Aktif (Ganjil sampai 19/12/2026) dengan kelas A1, A2, B1, B2; 2027/2028 Disiapkan. Periode PPDB 2027/2028 Dibuka. Pegawai tanpa akun: Penjaga Contoh, Suharto, Ratmini, Anwar Sanusi, Mulyani, Dwi Astuti. Akun kas: Kas Tunai dan Rekening Sekolah Contoh. Titik absen "Gedung Contoh": lintang `-6.3629569`, bujur `107.3782270`. Surat, jenis surat, pengumuman, dan pengajuan izin dibuat sendiri saat menguji.

Berkas uji di `pengujian/uji-total/`: `foto.jpg`, `besar.jpg` (terlalu besar), `palsu.jpg` (bukan gambar), `dokumen.pdf`, `ttd.png`, `stempel.png`. Bila hilang, buat lagi di `pengujian/uji-akhir/bahan/`.

**Absensi di hari Sabtu atau Minggu:** periksa dulu bahwa aplikasi menolaknya. Lalu centang hari itu di Pengaturan, bagian Hari Sekolah dan Rapor, dan isi jam kerjanya di Absensi Pegawai, tab Jam Kerja. Kembalikan ke Senin sampai Jumat setelah paket G dan I selesai, karena pengaturan ini juga mengubah rekap hari yang sudah lewat.

## Yang sudah diketahui

**Bukan temuan:**

- Turnstile memakai kunci uji Cloudflare yang selalu lolos, dan tulisan "hanya untuk pengujian" di kotaknya wajar. Tunggu kotaknya selesai sebelum mengirim.
- Lupa Kata Sandi memang memberi tahu apakah email terdaftar, dan contoh gelar "Misalnya S. Pd." memang ditulis begitu (keputusan pemilik projek).
- Email masuk ke `storage/logs/laravel.log` selama uji. Batas formulir email 5 per email dan 20 per IP tiap jam; setelah batas itu selesai diperiksa, boleh `php artisan cache:clear`.
- Hitung Jarak boleh gagal tanpa kunci layanan, asal pesannya jelas dan isian manual tetap tersimpan. `APP_DEBUG=true`, jadi skor Performance tidak dinilai. `LANDING_URL` tidak diuji di lokal.
- Isian tanggal bawaan peramban mengikuti bahasa peramban. Pesan validasi sebaliknya harus selalu berbahasa Indonesia; pesan Inggris seperti "Please fill out this field" di layar adalah temuan.
- Tulisan "CONTOH RAPOR" yang menimpa pita judul di lembar dokumentasi contoh rapor. Baris tabel dan kartu yang muncul beranimasi sekitar satu detik.

**Temuan lama yang belum diperbaiki** (ada di `docs/prompt/laporan-uji-total.md`, kecuali T7 yang keliru). Bila bertemu lagi, catat butirnya `gagal` dengan satu temuan bersama, tanpa menyelidiki ulang: teks "Aktifkan akun" dan "Login" (T1), perataan judul halaman masuk dan tanda wajib (T2), label kata sandi di Profil (T3), kata "dashboard" (T4), breadcrumb Pengaturan (T5), keterangan bawaan peramban di formulir PPDB (T6), kontras angka tab (T8), dan luberan 12 px di /portal/tagihan pada 320 px (T9).

## Laporan

Tulis di `docs/prompt/laporan-uji-akhir.md`, berbahasa Indonesia. Temuan ditulis begitu ditemukan, sebelum dicatat `gagal`. Bagian Cakupan ditambahkan otomatis oleh penjaga.

```
# Laporan Uji Akhir
## Ringkasan
(siap atau belum dipakai sekolah dan alasannya, jumlah temuan per jenis dan beratnya, lima yang paling mendesak)
## Angka yang dicocokkan
(tabel rekonsiliasi S2 sampai S4)
## Temuan
### T1 · Bug · Berat · judul singkat
- Halaman, akun, peramban, lebar, mode:
- Langkah:
- Harapan: (sebut aturannya)
- Yang terjadi: (kutip pesan persis)
- Bukti: kode J... atau nama gambar
- Saran:
## Penilaian tampilan dan kemudahan pakai
(per modul: yang sudah baik, yang mengganggu, usulan)
## Kalimat yang perlu diperbaiki
| Tempat | Sekarang | Usulan |
## Keraguan aturan
```

Jenis: Bug, Tampilan, Teks, UX, Aksesibilitas, Kompatibilitas, Keamanan. Berat: data salah, uang salah, akses bocor, atau galat 500; Sedang: pekerjaan terhambat; Ringan: lainnya. Masalah yang sama di banyak halaman menjadi satu temuan dengan daftar halamannya. Tulis yang kamu lihat, jangan menebak penyebab teknisnya. Jika sesuatu tidak sempat atau tidak dapat diuji, tulis apa adanya.
