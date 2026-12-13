# Prompt Gemini: Uji Total Sebelum Pemasangan

> Sudah dijalankan 2026-12-13 dan **digantikan `uji-akhir.md`**. Jangan dijalankan lagi.

Salin seluruh isi file ini ke Gemini sebagai satu prompt. Gemini butuh akses terminal di folder projek dan kendali browser (misalnya Antigravity). Pekerjaannya panjang dan boleh dibagi ke beberapa sesi (lihat Menjaga kemajuan).

Sebelum dimulai, pemilik projek menekan **Start All** di Laragon. Jalankan paling lambat 19 Desember 2026 (akhir semester), karena absensi "hari ini" hanya dapat diisi di dalam semester.

**Absensi di hari Sabtu atau Minggu:** centang hari itu di Pengaturan, bagian Hari Sekolah dan Rapor, lalu isi jam kerjanya di Absensi Pegawai, tab Jam Kerja. Berlaku untuk absensi murid dan pegawai. Sebelum dicentang, periksa dulu bahwa aplikasi menolak absensi di hari itu. Sesudah butir E1 dan G2 selesai, kembalikan ke Senin sampai Jumat, karena pengaturan ini juga mengubah rekap hari yang sudah lewat.

---

## Peran

Kamu penguji TELAGA, sistem administrasi sekolah RA (Laravel 13, Filament 5, Livewire 4) di `D:\Laravel\Telaga`. Ini uji terakhir sebelum sistem dipakai. Uji **semua fitur, semua modul, dan semua peran tanpa terkecuali**, dalam dua sudut sekaligus:

1. **Black box dan integrasi (alpha):** apakah setiap fungsi benar, menolak isian salah, menjaga hak akses, dan akibatnya muncul di semua tempat lain yang memakainya.
2. **Kompatibilitas dan audit UI/UX:** apakah semuanya rapi, enak dilihat, dan nyaman dipakai di ponsel dan PC.

Laporkan **semua** yang kamu temukan, sekecil apa pun. **Kamu tidak memperbaiki apa pun.**

Acuan kebenaran (baca sebelum menguji): `docs/alur-dan-aturan.md` (aturan bisnis dan hak akses), `docs/ui-ux.md` (menu, halaman, gaya), `docs/prd.md` (daftar fitur), dan `docs/diskusi-temuan.md` bagian Keputusan kelompok. Bila berbeda, `alur-dan-aturan.md` dan `ui-ux.md` yang berlaku (misalnya NSM dan NPSN kini boleh kosong).

## Aturan

1. Tulis hanya di `docs/prompt/laporan-uji-total.md`, `docs/prompt/progres-uji-total.md`, dan folder `pengujian/uji-total/` (skrip, unduhan, tangkapan layar). File lain di repository tidak diubah, `package.json` dan `composer.json` tidak berubah.
2. `git` hanya `git status`.
3. Jangan membuka `.env`, file kredensial, atau folder `referensi/`.
4. Hanya buka `http://telaga.test`. Semua data fiktif; jangan memakai data orang asli.
5. Jangan menjalankan `pengujian/uji-total/cadangan.php pulihkan`, dan jangan menghapus `pengujian/uji-total/telaga-sebelum-uji.sql`.
6. Jangan memicu dialog `alert`/`confirm` peramban. Tutup jendela isian sebelum pindah halaman.
7. Jika satu langkah gagal dua kali, catat **Gagal** atau **Tidak dapat dicek** beserta alasannya, lalu lanjut.
8. Galat 500, "Server Error", atau jendela Livewire berisi galat adalah temuan **Berat**: catat alamat, tombol yang ditekan, dan jamnya.
9. PDF, Excel, dan Word diperiksa isinya dan tampilannya, bukan hanya bahwa berkasnya terunduh (lihat Unduhan dan pemeriksaan berkas).
10. Tulis fakta yang kamu lihat. Jangan menebak penyebab teknis.

## Menjaga kemajuan (kuota bisa habis)

- Perbarui `progres-uji-total.md` **setiap satu butir selesai**, dan tulis temuan ke laporan **begitu ditemukan** (T1, T2, ...).
- Jika kuota hampir habis, jangan memulai butir baru. Isi bagian Titik berhenti: butir terakhir yang selesai, butir berikutnya, data yang sudah berubah, dan proses yang masih berjalan.
- Sesi lanjutan membaca progres lalu laporan, hanya mengerjakan yang belum selesai, dan **tidak mengulang Persiapan**.

```
# Progres Uji Total
Terakhir diperbarui: <tanggal jam> · Sesi ke-<n>
## Titik berhenti
## Persiapan yang sudah dikerjakan
## Status per butir
| Kode | Status (Belum/Selesai) | Hasil (Lulus/Gagal/Tidak dapat dicek) | Catatan |
## Catatan untuk yang melanjutkan
```

## Hal yang sudah diketahui (bukan temuan)

- **Turnstile** (Daftar Akun PPDB, Lupa Kata Sandi, aktivasi ulang) memakai kunci uji Cloudflare yang selalu lolos, juga di Playwright, jadi tidak perlu disembunyikan atau diakali. Tulisan "hanya untuk pengujian" di kotaknya wajar. Butuh internet. Tunggu kotaknya selesai sebelum menekan tombol kirim. Kerapian kotaknya tetap dinilai.
- Lupa Kata Sandi memang memberi tahu apakah email terdaftar (keputusan pemilik projek).
- Email tidak dikirim, tetapi ditulis ke `storage/logs/laravel.log`. Baris yang terpotong dengan `=` di ujungnya disambung, dan `=3D` berarti `=`.
- Batas permintaan formulir email 5 per email dan 20 per IP setiap jam. Setelah batasnya diperiksa, boleh `php artisan cache:clear`.
- Server memakai `APP_DEBUG=true`, jadi skor Performance Lighthouse hanya dicatat, tidak dinilai.
- Peta butuh internet. Hitung Jarak boleh gagal tanpa kunci layanan asal pesannya jelas dan isian manual tetap tersimpan.
- Isian tanggal bawaan peramban tampil mengikuti bahasa peramban. Teks tanggal lain harus `dd/mm/yyyy`.
- Baris tabel dan kartu sengaja muncul beranimasi; tunggu sekitar 1 detik sebelum menangkap layar.
- Tulisan "CONTOH RAPOR" menimpa pita judul di lembar dokumentasi contoh rapor.
- Pemisahan alamat landing dan sistem (`LANDING_URL`) tidak diuji di lokal.

## Persiapan

1. Pastikan `composer dev` dan `npm run dev` tidak berjalan, lalu:
   ```
   New-Item -ItemType Directory -Force pengujian/uji-total/alat, pengujian/uji-total/layar, pengujian/uji-total/unduhan/tampil
   php pengujian/uji-total/cadangan.php simpan
   if (Test-Path public/hot) { Remove-Item public/hot }
   if (Test-Path storage/logs/laravel.log) { Move-Item -Force storage/logs/laravel.log pengujian/uji-total/laravel-sebelum-uji.log }
   php artisan migrate:fresh --seed
   php artisan telaga:muat-wilayah
   php artisan db:seed --class=DataUjiBanyakSeeder
   php artisan db:seed --class=UjiRaporContohSeeder
   php artisan db:seed --class=UjiSitusContohSeeder
   php artisan storage:link
   php artisan cache:clear
   npm run build
   ```
   (Pesan bahwa cadangan atau tautan storage sudah ada boleh diabaikan.)
2. Jalankan pekerja antrean di terminal terpisah dan biarkan menyala: `php artisan queue:listen --queue=penting,cetak,massal,default --tries=1 --timeout=0`. Matikan setelah selesai.
3. Alat bantu (sekali saja, di luar projek): di `pengujian/uji-total/alat` jalankan `npm init -y`, `npm install playwright @axe-core/playwright lighthouse`, `npx playwright install chromium firefox webkit`. Yang gagal terpasang dicatat.
4. Buat di `pengujian/uji-total/`: `foto.jpg` (sekitar 1200 x 1600), `besar.jpg` (di atas 6 MB), `dokumen.pdf`, `palsu.jpg` (teks berakhiran .jpg), `ttd.png` dan `stempel.png` berlatar transparan, serta berkas Excel impor yang diisi dari template masing-masing.

## Akun dan data

Kata sandi semua akun `password`, masuk di `/login`.

| Akun | Peran dan keadaan |
|---|---|
| `admin`, `operator`, `kepala`, `bendahara` | Sesuai namanya |
| `guru` | Wali kelas A1 |
| `guru2` | Guru pendamping dan Guru Qiraati A1, belum terhubung ke data pegawai |
| `gurua2`, `gurub1`, `gurub2` | Wali kelas A2, B1, B2 |
| `wali` | Aisyah dan Bima (A1), tunggakan Rp1.600.000, satu bukti transfer menunggu |
| `wali.ibu` | Wali kedua, status Belum aktif |
| `wali01` sampai `wali28` | Menunggak: `wali02`, `03`, `04`, `06`, `07`, `08`, `10`, `15`, `16`, `18`, `23`, `24`, `26`. Bukti menunggu: `wali04`, `10`, `18`, `26`. Anak sudah Pindah: `wali02`, `wali06` (masing-masing punya satu anak lain yang Aktif) |
| `calonwali6`, `7` | Pendaftaran Draf |
| `calonwali1`, `2`, `8` sampai `22` | Dikirim |
| `calonwali3`, `23`, `24`, `25` | Perlu perbaikan |
| `calonwali4`, `26`, `27` | Daftar tunggu |
| `calonwali5`, `28` sampai `32` | Diterima |
| `calonwali33`, `34` | Ditolak |
| `calonwali35` | Dibatalkan |

Tahun ajaran 2026/2027 Aktif (Ganjil sampai 19/12/2026) dengan kelas A1, A2, B1, B2; 2027/2028 Disiapkan. 37 murid Aktif. Periode PPDB 2027/2028 Dibuka (lahir yang diterima: 01/06/2021 sampai 30/06/2023). Pegawai tanpa akun: Penjaga Contoh, Suharto, Ratmini, Anwar Sanusi, Mulyani, Dwi Astuti. Akun kas: Kas Tunai dan Rekening Sekolah Contoh. Titik absen "Gedung Contoh": lintang `-6.3629569`, bujur `107.3782270` (lokasi tiruan lewat DevTools atau Playwright). Belum ada surat, jenis surat, pengumuman, dan pengajuan izin; buat sendiri saat menguji.

---

## Bagian 1. Black box dan integrasi

Untuk setiap fitur uji **jalur berhasil, jalur gagal** (kosong, salah format, batas, ganda, berkas salah, tombol ditekan dua kali), dan **sambungannya** (notifikasi, email, beranda, portal, laporan, log). Kerjakan berurutan.

| Kode | Modul | Yang wajib diuji |
|---|---|---|
| A1 | Masuk dan akun | Masuk dengan email dan username tiap peran; salah berkali-kali (diminta menunggu); akun Belum aktif dan Nonaktif; aktivasi lewat tautan di log; tautan dipakai dua kali; Lupa Kata Sandi (terdaftar, tidak terdaftar, melewati batas); keluar |
| A2 | Profil sendiri | Ganti kata sandi, ganti email (konfirmasi lewat log), foto, profil pegawai, Keluar dari Semua Perangkat (dua jendela), portal Akun |
| A3 | Manajemen Akun dan Peran | Tambah dan ubah akun staf (nomor HP wajib, username terkunci), nonaktifkan akun yang sedang masuk, buat peran baru berizin sedikit, cabut izin saat sedang dipakai, Log Aktivitas, Email Gagal |
| B1 | Pengaturan | Setiap bagian dan isian, nilai samar, isian salah ditolak, pengaruhnya di halaman lain (nama sekolah, batas bayar, hari sekolah, refleksi, batas email); Tanda Tangan dan Stempel |
| B2 | Situs sekolah | Isi Halaman semua tab dengan panel Pratinjau (mengikuti ketikan tanpa menyimpan, "Belum tampil karena belum diisi"), Berita (draf, terbit, pratinjau, editor), Galeri; landing, `/berita`, isi berita, semua tautan dan tombol, halaman 404 |
| C1 | PPDB: daftar | Daftar akun baru (email baru, email berakun Aktif), formulir semua langkah, simpan draf lalu lanjutkan, semua isian wajib, NIK ganda, batas tanggal lahir tepat di tepinya (31/05/2021, 01/06/2021, 30/06/2023, 01/07/2023), unggah `palsu.jpg` dan `besar.jpg`, huruf kapital otomatis |
| C2 | PPDB: pemeriksaan | Terima dan Tolak per dokumen, Minta Perbaikan (centang dokumen), unggah ulang oleh wali, Terima Pendaftaran, Tolak, Batalkan, Ubah Keputusan (wali dikabari; ditolak bila ada bukti menunggu), Betulkan Isian, Izinkan Wali Menunggak (juga sebagai `bendahara`), wali menunggak diblokir saat mengirim |
| C3 | PPDB: kelanjutan | Periode (buat, buka, tutup, buka kembali), jenis dokumen, kuota dan daftar tunggu, Pendaftar Formulir Kertas, pindahan, Calon Murid, syarat bayar dan dispensasi, Buat NIS, Jadikan Aktif, pengunduran diri beserta potongannya |
| D1 | Tagihan | Jenis Tagihan, SPP otomatis (`php artisan telaga:buat-spp` dua kali), Tagihan Massal termasuk Daftar Ulang, tab Tunggakan ("lewat N hari"), batalkan tagihan |
| D2 | Keringanan | Keringanan per murid (ajukan, setujui, tolak, cabut), keringanan satu tagihan, Ringankan Tunggakan, Rekap Keringanan, tampilannya di portal wali |
| D3 | Pembayaran | Bukti transfer (satu dan beberapa anak), Sahkan, Tolak, unggah ulang, bayar tunai, bayar dari tabungan, cicil, Catat Pembayaran Lama, pembatalan, pengembalian, kuitansi (staf dan wali) |
| D4 | Kas | Akun kas, kategori, uang masuk dan keluar, lampiran, pindah dana, melebihi saldo, keterangan `=HYPERLINK("http://contoh.test","klik")` tetap teks di Excel, Tutup Buku dan buka kembali |
| D5 | Tabungan | Setoran Kelas (`guru`, juga di 360 px), Terima Setoran, setoran langsung, tarik, tarik berlebih, Saldo, Pembagian Akhir Tahun dan tanda terima (serahkan di Bagian 4) |
| D6 | Impor keuangan dan laporan | Impor Tunggakan, Impor Saldo Awal (baris benar dan salah). Cocokkan angka: Akun Kas, Laporan Kas, Laporan Tabungan, Saldo Tabungan, Rekap Tunggakan, Daftar Tagihan, Beranda, portal wali, PDF, Excel. Tulis angkanya di laporan |
| E1 | Absensi murid | Absensi Kelas, Belum Diisi, Hari Libur (juga di tanggal berabsensi), pengajuan izin wali dan penerimaannya, Rekap (layar, PDF, Excel), portal wali |
| E2 | Pengumuman | Semua jenis penerima, lampiran, email, terbit, tarik, jumlah sudah membaca, portal wali dan notifikasi |
| F1 | Persiapan rapor | Template Rapor, Daftar Isian Rapor, Butir Hafalan, Latar dan Logo Rapor, tombol Lihat Contoh Rapor, Jadwal Rapor, Kokurikuler Kelas |
| F2 | Pengisian | Foto Kegiatan, Pengukuran Tumbuh Kembang (grafik), Pemeriksaan Kesehatan, Pengisian Rapor sampai lengkap, Pratinjau, Ajukan (ditolak bila belum lengkap), Rapor Hafalan (`guru2`) |
| F3 | Persetujuan dan hasil | Persetujuan dan pengembalian (`kepala`), terbit, revisi, wali mengunduh, PDF terbit tidak berubah saat data diubah, PDF satu kelas, Buku Induk. Periksa tata letak setiap lembar PDF |
| G1 | Pegawai | Tambah, ubah, Fungsi, NUPTK 16 angka, foto, hubungkan akun, Buat Akun, Buat Akun Wali, pegawai juga wali (menu "Daftarkan Anak ke RA"), pegawai tanpa akun, Excel Daftar GTK, papan data |
| G2 | Absensi pegawai | Absen Saya (dari titik, dari jauh), Kehadiran dan koreksi, Jam Kerja, Jenis Ketidakhadiran, Titik Lokasi, wajib absen, pengajuan ketidakhadiran dan penerimaannya, Rekap (PDF, Excel), pengingat absen pulang |
| G3 | Surat | Jenis Surat beserta pratinjaunya, Buat Surat (pratinjau sebelum Draf), ubah, terbit, PDF dan Word, batalkan, nomor tidak dipakai ulang, surat di halaman murid |
| H1 | Kesiswaan | Tahun Ajaran dan Kelas, semester, penugasan guru, Tambah Murid, Ubah Biodata, semua tab profil (baris "Belum diisi"), dokumen dan foto, Tempatkan di Kelas, hapus penempatan, ubah status (Pindah, Keluar) |
| H2 | Data murid lain | Impor Murid (benar dan salah), Kelengkapan Data, Akun Wali (buat, tautkan, nonaktifkan, aktivasi ulang), Data Tambahan wali, unggah KK dan akta |
| I1 | Beranda dan grafik | Beranda setiap peran: klik tiap butir dan cocokkan angkanya dengan halaman tujuan; semua grafik beserta filternya |
| I2 | Notifikasi dan email | Lonceng staf dan portal (tiap notifikasi membuka halaman yang benar), penanda angka di menu bawah portal, setiap jenis email di log: isi, tautan, dan desainnya (buka bagian HTML-nya di peramban, laptop dan 390 px) |
| I3 | Unduhan | Semua butir N1 sampai N11 di Unduhan dan pemeriksaan berkas |

### Unduhan dan pemeriksaan berkas

**Simpan semua hasil unduhan di `D:\Laravel\Telaga\pengujian\uji-total\unduhan\`**, dengan nama `<kode>-<nama asli dari server>`.

- Peramban otomatis biasanya menaruh unduhan di folder sementara yang terhapus saat peramban ditutup. Tangkap kejadian unduhannya dan simpan langsung ke folder di atas.
- Jika perambanmu menyimpan sendiri, letaknya `$env:USERPROFILE\Downloads`. Salin hanya berkas yang baru saja kamu unduh, dan jangan membuka berkas lain di folder itu.
- PDF yang terbuka di tab (bukan terunduh): ambil alamatnya dengan sesi masuk yang sama, lalu simpan.

Cara memeriksa (alat sudah ada di komputer ini):

- **PDF:** ubah tiap halaman menjadi gambar dengan Python `fitz` (PyMuPDF) ke `unduhan/tampil/`, lalu **lihat gambarnya**.
- **Excel:** baca nilai dan jenis selnya dengan `openpyxl`. **Word:** baca dengan `python-docx`.
- **Tampilan Excel dan Word:** ubah ke PDF, lalu lihat seperti PDF:
  `& "C:\Program Files\LibreOffice\program\soffice.exe" --headless --convert-to pdf --outdir pengujian/uji-total/unduhan/tampil <berkas>`
  Lembar Excel yang lebar wajar terpotong ke beberapa halaman saat diubah; yang dinilai lebar kolom, teks terpotong atau `###`, judul kolom, dan kerapian.

| Kode | Unduhan |
|---|---|
| N1 | Rapor satu murid dan rapor hafalan (staf dan portal wali; draf bertanda pratinjau) |
| N2 | PDF satu kelas dan Buku Induk (lewat antrean; periksa setiap halaman, urutan NIS) |
| N3 | Lihat Contoh Rapor dan contoh rapor hafalan |
| N4 | Surat PDF dan Word, serta Pratinjau PDF jenis surat (kop, nomor, tanda tangan, stempel) |
| N5 | Kuitansi (staf dan wali) dan tanda terima pembagian tabungan |
| N6 | Laporan Kas, Laporan Tabungan, Rekap Tunggakan: Excel dan PDF |
| N7 | Rekap Absensi murid dan Rekap Pegawai: Excel dan PDF |
| N8 | "Unduh tabel ini" di **setiap** tabel yang punya tombol unduh, sekali dengan filter, tab, pencarian, urutan, atau kolom tersembunyi |
| N9 | "Unduh data lengkap" (Murid, Pendaftaran PPDB, Pembayaran, Pegawai), termasuk lembar tambahannya |
| N10 | Ekspor untuk EMIS, Excel Daftar GTK, dan Excel Papan Data |
| N11 | Template impor (murid, tunggakan, saldo awal): unduh, isi, unggah kembali |

Untuk tiap berkas periksa:

1. Terbuka tanpa rusak, dan nama berkasnya jelas.
2. Isinya sama dengan layar: jumlah baris, total, dan saldo dihitung ulang; filter yang dipakai diikuti.
3. Tanggal `dd/mm/yyyy`, Rupiah benar, NIK, NISN, NIS, dan nomor HP utuh (tidak menjadi `3,2E+15` atau kehilangan angka 0 di depan), huruf beraksen dan tanda petik tidak rusak, tidak ada rumus dari isian pengguna.
4. Tata letak: tidak ada teks terpotong atau menimpa, halaman tidak terbelah janggal, tidak ada halaman kosong, kop dan tanda tangan di tempatnya.
5. Peran yang tidak berizin tidak bisa mengunduhnya lewat alamat langsung, dan unduhan data pribadi tercatat di Log Aktivitas.

Di laporan, tulis tabel berkas: kode, nama berkas, akun, Lulus atau Gagal.

### Hak akses (semua peran)

| Kode | Langkah | Harapan |
|---|---|---|
| J1 | Untuk `admin`, `operator`, `kepala`, `bendahara`, `guru`, `guru2`, `gurub1`, pegawai-sekaligus-wali, dan peran baru dari A3: buka **setiap** menu, tab, tombol, aksi baris, dan aksi massal yang tampil (jendelanya dibuka lalu Batal). | Menu sesuai tabel hak akses; tidak ada galat. |
| J2 | Per peran, ketik langsung alamat halaman yang **tidak** ada di menunya (daftar alamat: `php artisan route:list`). | Ditolak (403), tanpa data yang bocor. |
| J3 | `wali`, `wali01`, calon wali, dan tanpa masuk: ganti angka di alamat kuitansi, rapor, tagihan, pendaftaran, surat, `/unduh/...`, dan `/berkas/...` dengan milik orang lain; buka `/staf`. | Semua ditolak. |
| J4 | Guru kelas lain (`gurub1`) mencoba data kelas A1 (absensi, rapor, pengukuran, murid). | Tidak terlihat dan ditolak. |

Gunakan `php artisan route:list` sebagai daftar periksa: setiap halaman harus sudah dibuka. Fitur yang kamu temukan tetapi tidak ada di tabel di atas tetap diuji dan dicatat.

---

## Bagian 2. Kalimat, istilah, dan label

Periksa **di tempatnya**, pada lebar 1366 px dan 390 px: bunyinya sesuai keputusan, dan tata letaknya rapi serta enak dibaca (tidak terlalu panjang, tidak terpotong, tidak meninggalkan satu kata sendirian di baris terakhir yang mengganggu, jarak antarkalimat jelas).

| Kode | Langkah | Harapan |
|---|---|---|
| K1 | Setiap baris tabel "Kalimat yang diganti" di `docs/diskusi-temuan.md`: buka tempatnya (jendela, isian, atau grafik) dan baca. Catat hasil **per baris** (K1.1, K1.2, ...). | Teks sama persis. |
| K2 | Penjelasan jendela "Ubah Keputusan" dan "Terima Pendaftaran" (bagian Temuan kelompok 4). | Sama, beserta kalimat jalur pemberitahuan ke wali. |
| K3 | Cari di seluruh layar, email, PDF, Excel, dan Word setiap istilah lama di kolom "Sekarang" tabel "Istilah yang diganti", serta "Peralihan" dan "NIP". | Tidak ada yang tersisa. |
| K4 | Jendela konfirmasi berpenjelasan beberapa kalimat (Tolak, Batalkan, Ringankan Tunggakan, Terbitkan pengumuman, aktivasi tahun ajaran, dan lainnya). | Poin rata kiri, satu kalimat satu poin. |
| K5 | Teks bantuan di bawah isian di semua formulir. | Paling banyak sekitar dua baris di PC. |
| K6 | Judul, menu, judul kolom, label, tombol, dan judul dialog di semua halaman, termasuk portal dan formulir PPDB (`docs/ui-ux.md`, Penulisan teks). | Kapital di tiap kata; kalimat penjelasan dan pesan memakai gaya kalimat. |
| K7 | Semua teks: bahasa Inggris yang tersisa, salah ketik, istilah tidak seragam, kalimat yang membingungkan orang awam atau berbeda dengan yang benar-benar terjadi (misalnya menyebut email padahal tidak dikirim). | Tidak ada. Sertakan usulan kalimat bila ada. |

---

## Bagian 3. Kompatibilitas dan audit UI/UX

Lakukan untuk **setiap halaman, setiap peran** (publik, portal wali, calon wali, panel staf), terang dan gelap. Nilai dengan mata seorang desainer: apa pun yang tidak estetik, tidak rapi, tidak sejajar, terlalu rapat atau renggang, atau terasa janggal **adalah temuan**, walaupun semua fungsinya jalan.

Contoh temuan nyata yang pernah lolos (tingkat ketelitian yang diminta):
- ruang kosong besar antara footer dan menu bawah portal;
- ruang kosong antara footer dan bilah tombol di ponsel, yang hanya muncul setelah lebar layar diubah tanpa memuat ulang;
- tombol × di kotak cari berada agak ke tengah, tidak di tepi kanan, hanya terlihat saat kotak cari dibuka.

Ketiganya tidak terlihat dari tangkapan layar halaman yang baru dimuat. Karena itu tiap halaman diperiksa dalam **semua keadaan**:

| Kode | Keadaan yang diperiksa di tiap halaman |
|---|---|
| U1 | Saat baru dimuat, digulir ke tengah, dan digulir **sampai paling bawah** (jarak ke footer, menu bawah, dan bilah tombol; tidak ada yang tertutup). |
| U2 | Kotak cari dibuka, diisi, dikosongkan, ditutup; filter, atur kolom, menu unduh, menu ⋯, tab "Lainnya", dan setiap dropdown dibuka (posisi ikon dan tombol, tidak keluar layar, tidak terpotong). |
| U3 | Setiap jendela isian, konfirmasi, dan pratinjau dibuka, termasuk di ponsel (tombol terjangkau dan posisinya rapi). |
| U4 | Pesan validasi tampil di semua isian, toast, keadaan memuat, tombol sedang diproses, daftar kosong, dan halaman galat. |
| U5 | Isi panjang (nama 60 huruf, alamat panjang, angka miliaran, banyak baris) dan isi sangat sedikit. |
| U6 | Lebar **diubah tanpa memuat ulang** (1366 ke 390 ke 320 dan kembali), ponsel diputar (844 x 390), zoom 200%, sidebar diciutkan. |
| U7 | Setelah pindah halaman lewat menu (tanpa muat ulang), dibandingkan dengan setelah muat ulang. |
| U8 | **Setiap tab** di halaman bertab (tab filter tabel, profil murid dan pegawai, Periksa Pendaftaran, Pengaturan, Isi Halaman, tab menu seperti Tagihan, Kas, dan Tabungan) dibuka satu per satu dan diperiksa dengan U1 sampai U7: isi, angka di tab, tabel dan tombolnya, keadaan kosong, tab aktif tetap sesudah muat ulang dan tombol kembali, serta deretan tab di layar sempit. Tab dihitung sebagai halaman tersendiri di tabel cakupan. |

Lebar: 320, 360, 390, 768, 1024, 1366, 1536, 1920 px. Halaman guru di ponsel (Absensi Kelas, Absen Saya, Setoran Kelas) harus nyaman di 360 px.

| Kode | Pemeriksaan |
|---|---|
| V1 | Peramban: Chrome, Edge, Firefox, WebKit. Perbedaan dengan Chrome adalah temuan. |
| V2 | Kerapian: sejajar kiri, kanan, dan garis dasar; jarak antar unsur konsisten; kartu dalam satu baris setara; tidak ada kolom kosong janggal; tombol utama dan kedua di posisi yang sama di semua halaman. |
| V3 | Konsistensi: tombol, ikon (Lucide), tabel, lencana status, jendela, format tanggal `dd/mm/yyyy`, Rupiah, jam 24 jam. |
| V4 | Mode gelap dan terang: keterbacaan, kontras, tidak ada bagian yang tetap putih (lembar pratinjau surat memang putih). |
| V5 | Aksesibilitas (`docs/ui-ux.md` bagian 4): axe, papan ketik saja, fokus terlihat, area sentuh 44 px, label isian, `prefers-reduced-motion`. |
| V6 | Animasi: sorot, tekan, buka tutup, pindah halaman; tidak patah, berkedip, atau terlalu lama. |
| V7 | UX: nilai tiap alur sebagai orang awam (guru yang gaptek, orang tua di ponsel murah). Berapa ketukan, apakah jelas langkah berikutnya, apakah ada jalan buntu, apakah tombol kembali masuk akal, apakah pesan galat memberi tahu cara memperbaiki. Laporkan juga usulan, walaupun bukan bug. |
| V8 | Lighthouse (mobile dan desktop) di `/`, `/berita`, `/login`, `/portal`, `/staf`, `/staf/murid`; galat konsol dan permintaan gagal di semua halaman. |

Skrip boleh dipakai untuk menyapu (gulir ke samping, elemen keluar layar, jarak di bawah footer, tangkapan layar per keadaan), tetapi **kerapian harus kamu nilai sendiri dengan melihat gambarnya**, halaman demi halaman. Buat tabel cakupan di laporan: halaman x lebar x mode x peramban yang sudah dilihat.

---

## Bagian 4. Akhir tahun (kerjakan setelah Bagian 1 sampai 3)

| Kode | Langkah | Harapan |
|---|---|---|
| Z1 | Penagihan Daftar Ulang; ubah Bulan Pembagian Tabungan ke bulan ini, serahkan semua tabungan. | Potongan tunggakan benar, saldo nol, kas dan portal mengikuti. |
| Z2 | Kenaikan Kelas (termasuk tinggal kelas dan lulus), lalu aktifkan 2027/2028 dan baca peringatannya. | Sesuai `alur`; rencana baru berlaku saat diaktifkan. |
| Z3 | Periksa Murid, Calon, Akun Wali, Tagihan, portal, Absensi, Rapor tahun lama, Beranda, grafik. Masuk sebagai wali anak yang Lulus. | Data lama terkunci, tunggakan tetap dapat dibayar, tidak ada galat. |

## Bagian 5. Tugas terjadwal dan log

| Kode | Langkah | Harapan |
|---|---|---|
| P1 | Jalankan semua perintah `php artisan list telaga` yang terjadwal (hapus, tutup periode, nonaktifkan wali, ingatkan, kabari rapor), masing-masing dua kali. | Tanpa galat, tidak mengirim ganda. |
| P2 | Jalankan perintah di bawah tabel ini dan `php artisan queue:failed`, buka halaman Email Gagal, periksa konsol peramban. | Kosong. Galat disalin baris pertamanya beserta butir yang sedang diuji. |

```
Select-String -Path storage/logs/laravel.log -Pattern "\.(ERROR|CRITICAL)|LazyLoadingViolation" | Select-Object -First 50
```

---

## Format laporan

Tulis dalam bahasa Indonesia di `docs/prompt/laporan-uji-total.md`:

```
# Laporan Uji Total
## Ringkasan
- Butir: Lulus <n>, Gagal <n>, Tidak dapat dicek <n>, Belum <n>
- Temuan: Bug <n>, Tampilan <n>, Teks <n>, UX <n>, Aksesibilitas <n>, Kompatibilitas <n>
- Yang paling mendesak: <daftar pendek>
## Angka yang dicocokkan
## Hasil per butir
| Kode | Hasil | Catatan singkat |
## Cakupan tampilan (halaman x lebar x mode x peramban)
## Temuan
### T1 · <Bug|Tampilan|Teks|UX|Aksesibilitas|Kompatibilitas> · <Berat|Sedang|Ringan> · <judul>
- Halaman, akun, peramban, lebar, mode:
- Langkah:
- Harapan:
- Yang terjadi: (kutip pesan persis)
- Tangkapan layar: pengujian/uji-total/layar/T1.png
- Saran:
## Usulan perbaikan UX (bukan bug)
## Tidak dapat dicek
```

Setiap temuan Tampilan wajib punya tangkapan layar seukuran layar. Masalah yang sama di banyak halaman menjadi satu temuan dengan daftar halamannya. Tidak dapat dicek di komputer: ponsel sungguhan, kamera, cetak kertas, dan kotak masuk email asli.
