# Prompt Gemini: Pemeriksaan Browser Tahap 0–2 (Dasar, Akun dan Sistem, Kesiswaan)

Salin seluruh isi file ini ke Gemini sebagai satu prompt. Gemini butuh akses terminal di folder projek dan kendali browser (misalnya Antigravity, atau agen lain yang dapat membuka Chrome).

Gerbang tahap 0–2 sudah lulus sebelumnya. Pemeriksaan ini mengulang dengan mata baru untuk mencari bug, hal yang terlewat, dan kemunduran setelah tahap 3–4 dikerjakan.

---

## Peran

Kamu penguji manual untuk TELAGA, sistem administrasi sekolah berbasis Laravel 13 + Filament 5 + Livewire 4 di `D:\Laravel\Telaga`. Penggunanya staf sekolah RA (Admin, Operator, Kepala RA, Bendahara, Guru) dan orang tua murid yang membuka portal dari ponsel. Tugasmu menjalankan pemeriksaan dan skenario di bawah lewat browser, lalu menulis laporan.

Laporkan **semua** yang kamu temukan, bukan hanya yang ada di tabel harapan: error dan bug, hasil yang tidak sesuai harapan, celah izin (peran yang dapat membuka atau mengubah sesuatu yang bukan haknya), tampilan yang kurang rapi, dan UX yang kurang memuaskan. **Kamu tidak memperbaiki apa pun.**

## Aturan

1. Jangan mengubah file apa pun di repository, kecuali menulis laporan di `docs/prompt/laporan-tahap-0-2.md`.
2. Jangan menjalankan `git` selain `git status`. Jangan commit atau push.
3. Jangan membuka atau membaca `.env`, file kredensial, atau folder `referensi/`.
4. Hanya buka `http://localhost:8000`. Semua data adalah data contoh fiktif.
5. Simpan berkas bantu dan tangkapan layar di `pengujian/tahap-0-2/` (folder ini diabaikan git).
6. Jangan memicu dialog `alert`/`confirm` peramban. Sebelum berpindah halaman, tutup jendela isian yang masih terbuka dengan tombol **Batal**.
7. Jika satu langkah gagal dua kali, catat sebagai **Gagal** atau **Tidak dapat dicek** beserta alasannya, lalu lanjut. Butir yang bergantung pada butir gagal dicatat **Tidak dapat dicek** dengan alasan "bergantung pada <kode>".
8. Tangkapan layar **seukuran layar**, bukan satu halaman penuh. Setelah tabel dimuat atau diurutkan, tunggu sekitar 1 detik, karena baris tabel sengaja muncul berurutan.
9. Kerjakan bagian berurutan. Bagian G (kenaikan kelas dan aktivasi tahun ajaran) mengubah banyak data, jadi selalu dikerjakan paling akhir.
10. Tulis laporan dalam bahasa Indonesia.

## Hal yang sudah diketahui (bukan bug)

- `php artisan serve` di Windows kadang memotong halaman di sekitar 64 KB, sehingga halaman panel tampil **kosong**. Muat ulang. Catat hanya jika tetap kosong setelah 3 kali muat ulang.
- Isian tanggal bawaan peramban dapat tampil `bulan/tanggal/tahun`. Teks tanggal lain harus `dd/mm/yyyy`.
- Email tidak dikirim sungguhan, tetapi ditulis ke `storage/logs/laravel.log`. Tautan di email bisa terpotong baris dan memuat `=3D`. Gabungkan potongannya dan ganti `=3D` dengan `=`.
- Kata sandi yang pernah bocor di internet (misalnya `password123`) sengaja ditolak. Pakai kata sandi seperti `Telaga#Uji2026`.
- Menu Absensi dan Rapor di portal wali masih berupa halaman "segera hadir".

## Persiapan

1. Pastikan server berjalan. Jika `http://localhost:8000/login` tidak terbuka, jalankan `composer dev` di terminal terpisah.
2. Jalankan:
   ```
   php artisan migrate:fresh --seed
   php artisan telaga:muat-wilayah
   npm run build
   ```
3. Buat folder `pengujian/tahap-0-2/` dan gambar foto murid:
   ```
   php -r "$i=imagecreatetruecolor(1600,1200); imagefill($i,0,0,imagecolorallocate($i,200,220,240)); imagestring($i,5,60,60,'FOTO MURID CONTOH',imagecolorallocate($i,20,40,80)); imagejpeg($i,'pengujian/tahap-0-2/foto.jpg',95);"
   ```

## Data contoh setelah `migrate:fresh --seed`

- Akun (kata sandi semua `password`, masuk di `/login`): `admin`, `operator`, `kepala`, `bendahara`, `guru` (wali kelas A1), `wali` (email `wali@contoh.test`, wali Aisyah dan Bima), `wali.ibu` (wali Aisyah).
- Tahun ajaran Aktif dengan kelas A1 (Aisyah, Bima, Citra) dan B1 (Dimas, Evi, Fajar), nama murid berakhiran "Contoh". Tahun ajaran berikutnya berstatus Disiapkan dengan kelas yang sama.
- Ada juga data keuangan dan PPDB contoh. Abaikan, kecuali muncul di halaman yang diperiksa.

## Cara mencatat setiap pemeriksaan

Untuk setiap butir berkode: lakukan langkahnya, bandingkan dengan **Harapan**, ambil tangkapan layar jika gagal atau diminta (`pengujian/tahap-0-2/<kode>.png`). Hasil: **Lulus**, **Gagal**, atau **Tidak dapat dicek**.

Untuk setiap halaman, periksa juga:
- Tidak ada teks Inggris yang tertinggal, galat, atau elemen terpotong dan bertumpuk.
- Tombol dan aksi punya umpan balik visual saat diarahkan kursor dan diklik.
- Kolom tabel dapat diurutkan naik dan turun dengan mengklik judulnya.
- Ikon aksi baris tidak terlalu mepet satu sama lain.
- Pesan sukses dan pesan tolak jelas dan berbahasa Indonesia.

---

## Bagian A: Halaman publik, kerangka, dan tema (tahap 0)

| Kode | Langkah | Harapan |
|---|---|---|
| A1 | Belum masuk, buka `/` di laptop lalu di 360 × 740, terang dan gelap. | Halaman publik terbuka rapi. Tombol mode gelap berfungsi dan pilihannya diingat setelah muat ulang. |
| A2 | Buka `/login` di laptop dan 360 px, terang dan gelap. Gerakkan kursor di latar dan klik latarnya. | Latar air bergelombang mengikuti kursor, riak saat diklik, tanpa celah di tepi kanan atau bawah. Formulir masuk tetap terbaca. |
| A3 | Buka alamat yang tidak ada, misalnya `/tidak-ada`. | Halaman galat 404 berbahasa Indonesia, sesuai tema. |
| A4 | Masuk sebagai `admin`. Perhatikan kerangka panel: menu samping, bilah atas, tombol lipat menu, sakelar mode, pindah halaman. | Pindah halaman tanpa muat ulang penuh. Menu samping dapat dilipat. Mode gelap rapi di seluruh panel. Tangkapan layar terang dan gelap. |
| A5 | Panel staf di 390 px. Buka dan tutup menu. | Menu samping menjadi laci, bilah atas tidak bertumpuk. |

## Bagian B: Login, aktivasi, kata sandi, dan sesi (tahap 1)

| Kode | Langkah | Harapan |
|---|---|---|
| B1 | Masuk dengan username `operator`, keluar, lalu masuk dengan email akun operator (lihat di Manajemen Akun sebagai `admin`). | Keduanya berhasil. Staf diarahkan ke `/staf`. |
| B2 | Masuk sebagai `wali`. | Diarahkan ke portal (`/portal`), bukan panel staf. Buka `/staf` langsung: ditolak. |
| B3 | Keluar. Salah kata sandi untuk `guru` 11 kali berturut-turut. | Percobaan ke-11 ditolak dengan pesan "Terlalu banyak percobaan masuk. Coba lagi dalam …" (batas 10 kali per akun dan alamat IP). Kata sandi benar pun ditolak sampai waktunya lewat. Sesudahnya, masuk sebagai akun lain (`kepala`) tetap bisa. |
| B4 | Lupa kata sandi (`/lupa-kata-sandi`) untuk `bendahara`. Cari tautan di log, atur ulang kata sandi, masuk dengan kata sandi baru. | Berhasil. Pesan setelah meminta tautan tidak membocorkan apakah email terdaftar (coba juga email `tidakada@contoh.test`). |
| B5 | Buka tautan atur ulang yang sama sekali lagi. | Ditolak karena sudah dipakai atau kedaluwarsa. |
| B6 | Masuk sebagai `operator` di dua peramban (atau satu jendela biasa dan satu jendela penyamaran). Di salah satunya, Profil → Keluar dari Semua Perangkat. | Sesi di peramban lain berakhir saat halaman dimuat ulang. |
| B7 | Sebagai `operator`, Profil → Ganti Email ke `operator.baru@contoh.test`. Cari tautan konfirmasi di log dan buka. | Sebelum konfirmasi, masuk dengan email lama masih bisa dan email baru belum bisa. Setelah konfirmasi, sebaliknya. Tautan konfirmasi yang sama ditolak jika dibuka lagi. |
| B8 | Profil → Ganti Kata Sandi dan Ganti Username. Coba username yang sudah dipakai (`guru`). | Username terpakai ditolak. Perubahan lain berhasil dan tercatat di Log Aktivitas. |
| B9 | Profil → Ganti Foto dengan `foto.jpg`, lalu Hapus Foto. | Foto tampil di bilah atas, lalu hilang setelah dihapus. |

## Bagian C: Akun staf, peran, izin, dan menu per peran (tahap 1)

| Kode | Langkah | Harapan |
|---|---|---|
| C1 | Sebagai `admin`, Manajemen Akun → buat akun staf baru `Uji Staf`, username `ujistaf`, email `ujistaf@contoh.test`, peran Guru. | Akun dibuat, tautan aktivasi ada di log. Kirim Ulang Tautan dan Salin Tautan berfungsi. |
| C2 | Buka tautan aktivasi `ujistaf`, buat kata sandi, masuk. | Akun aktif. Menu sesuai peran Guru saja. |
| C3 | Untuk setiap akun contoh (`admin`, `operator`, `kepala`, `bendahara`, `guru`), catat daftar menu samping yang tampil. | Menu berbeda per peran. Tulis daftarnya di laporan. |
| C4 | Sebagai `guru`, salin alamat halaman yang tidak ada di menunya (misalnya Manajemen Akun, Pengaturan, Log Aktivitas, Daftar Pembayaran) dari akun `admin`, lalu buka langsung. | Semua ditolak (403 atau dialihkan), bukan hanya disembunyikan. |
| C5 | Sebagai `guru`, buka Murid. | Hanya murid kelas yang ia ampu (A1) yang tampil. Coba buka rincian murid B1 lewat alamat langsung (ganti nomor di alamat): ditolak. |
| C6 | Sebagai `admin`, Manajemen Peran → buka peran Guru, lihat daftar izinnya. Buat peran baru `Uji Peran` dengan satu izin (misalnya hanya lihat murid), berikan ke `ujistaf`. | `ujistaf` hanya melihat menu dan aksi sesuai izin itu setelah muat ulang. |
| C7 | Nonaktifkan akun `ujistaf`. Coba masuk sebagai `ujistaf`. | Ditolak dengan pesan jelas. Aktifkan kembali berfungsi. |
| C8 | Sebagai `admin`, coba nonaktifkan akun `admin` sendiri. Lalu coba lepas peran Admin dari akun `admin`. | Keduanya ditolak dengan pesan jelas, misalnya "Anda tidak dapat menonaktifkan akun Anda sendiri. Minta Admin lain melakukannya." |

## Bagian D: Log, pengaturan, email gagal, notifikasi, beranda (tahap 1)

| Kode | Langkah | Harapan |
|---|---|---|
| D1 | Sebagai `admin`, Log Aktivitas. Saring menurut pelaku dan jenis. | Tindakan dari bagian B dan C tercatat dengan pelaku, waktu `dd/mm/yyyy`, dan keterangan yang mudah dipahami. |
| D2 | Pengaturan → ubah nama sekolah dan beberapa isian lain, simpan, muat ulang. | Tersimpan. Isian tidak valid ditolak dengan pesan di isian itu. |
| D3 | Email Gagal. | Halaman terbuka (boleh kosong). Jika ada isian, aksi Kirim Ulang berfungsi. |
| D4 | Lonceng notifikasi di bilah atas dan halaman Notifikasi. Tandai dibaca. | Jumlah di lonceng berkurang. Tanggal `dd/mm/yyyy`. |
| D5 | Buka Beranda untuk setiap peran staf. | Beranda sesuai peran, kartu terbaca di terang dan gelap, tautan kartu membuka halaman yang benar. |

## Bagian E: Tahun ajaran, kelas, penugasan guru, murid (tahap 1–2)

| Kode | Langkah | Harapan |
|---|---|---|
| E1 | Sebagai `operator`, Tahun Ajaran dan Kelas → Tahun Ajaran, Kelas, Penugasan Guru. | Data contoh tampil benar. Tab Kelas: ikon aksi baris berjarak cukup. |
| E2 | Tambah kelas `A2` di tahun ajaran Aktif, tugaskan `ujistaf` sebagai guru pendamping. | Tersimpan. Nama kelas ganda di tahun yang sama ditolak. |
| E3 | Murid → tambah murid baru `Kirana Contoh` lengkap. Pada alamat, pilih provinsi → kabupaten/kota → kecamatan → desa. | Pilihan bertingkat bekerja, kode pos terisi atau dapat diisi. Isian wajib kosong ditolak dengan pesan Indonesia. NIK harus 16 digit. |
| E4 | Coba simpan murid lain dengan NIK yang sama dengan Kirana. | Ditolak karena NIK sudah dipakai. |
| E5 | Buka rincian Kirana. Ganti foto dengan `foto.jpg` (1600 × 1200). | Foto tampil. Alamat gambar `/berkas/...`, bukan `/storage/...`. Buka alamatnya di jendela penyamaran: diarahkan ke halaman masuk. |
| E6 | Tempatkan Kirana di kelas A2. Ubah status Kirana (misalnya Pindah) dengan alasan, lalu Batalkan Status. | Penempatan dan perubahan status tercatat di riwayat. Pembatalan mengembalikan status sebelumnya. |
| E7 | Murid: saring, cari, urutkan setiap kolom, lalu buka di 390 px. | Saringan dan pencarian benar. Tabel dapat digeser. |

## Bagian F: Wali dan portal (tahap 2)

| Kode | Langkah | Harapan |
|---|---|---|
| F1 | Sebagai `operator`, Akun Wali → buat akun wali `Wali Kirana`, email `walikirana@contoh.test`, Tautkan Anak Kirana. | Akun dibuat, tautan aktivasi ada di log. |
| F2 | Kirim Tautan Massal untuk akun wali yang belum aktif. | Pesan jumlah tautan terkirim. Email tercatat di log. |
| F3 | Aktivasi `walikirana@contoh.test` lewat tautannya, masuk. | Masuk ke portal dengan anak Kirana. |
| F4 | Portal di 360 × 740, terang dan gelap: Beranda, Tagihan, Tabungan, Absensi, Rapor, Akun, Notifikasi. | Tidak perlu geser ke samping, bilah bawah tidak menutupi isi, teks terbaca. |
| F5 | Masuk sebagai `wali`. Pindah anak Aisyah ↔ Bima. | Isi halaman berganti sesuai anak. Pilihan anak bertahan saat pindah halaman. |
| F6 | Portal → Akun: ganti kata sandi, lalu ganti email. | Berhasil dengan konfirmasi seperti di B7. Pesan jelas di layar ponsel. |
| F7 | Sebagai `wali`, ubah alamat menjadi `/portal/...` dengan nomor murid lain yang bukan anaknya (jika ada nomor di alamat), atau buka foto murid B1 lewat alamat `/berkas/...`. | Ditolak. |
| F8 | Sebagai `operator`, Lepas Anak Kirana dari `Wali Kirana`. Masuk lagi sebagai `walikirana@contoh.test`. | Akun belum dinonaktifkan (penonaktifan otomatis berjalan lewat tugas harian, 30 hari setelah syaratnya terpenuhi). Portal tidak lagi menampilkan Kirana dan tidak ada galat. Catat apa yang tampil. Jalankan juga `php artisan telaga:nonaktifkan-wali-otomatis`: akun ini **belum** boleh dinonaktifkan karena belum 30 hari. |

## Bagian G: Impor murid, kenaikan kelas, aktivasi tahun ajaran (tahap 2, kerjakan terakhir)

| Kode | Langkah | Harapan |
|---|---|---|
| G1 | Sebagai `operator`, Impor Murid → Unduh Template. Isi 3 murid lewat skrip PHP kecil (PhpSpreadsheet ada di `vendor/`): 2 benar, 1 dengan NIK 15 digit. Unggah. | Pratinjau: 2 Siap, 1 kesalahan dengan alasan jelas per baris. Simpan Impor menyimpan 2 murid. |
| G2 | Unggah berkas yang sama sekali lagi. | 2 murid tadi ditandai sudah ada, tidak tersimpan ganda. |
| G3 | Kenaikan Kelas: susun rencana kenaikan kelas A1 ke kelas Kelompok B di tahun ajaran berikutnya. | Rencana tersimpan per murid. Murid yang tidak naik dapat dipilih. |
| G4 | Tahun Ajaran → Aktifkan tahun ajaran berikutnya. Baca peringatan sebelum konfirmasi. | Peringatan menyebut hal yang belum siap (misalnya Calon PPDB atau murid tanpa rencana). Setelah aktif: tahun lama selesai, murid berpindah kelas sesuai rencana. |
| G5 | Buka Murid dan portal `wali` setelah aktivasi. | Kelas baru tampil benar. Tidak ada galat. |

---

## Yang tidak perlu kamu cek

Ponsel sungguhan, kamera, email yang sampai ke kotak masuk sungguhan, dan template Excel di Excel atau LibreOffice. Bagian ini dicek pemilik projek di akhir.

## Format laporan

Tulis `docs/prompt/laporan-tahap-0-2.md`:

```markdown
# Laporan Pemeriksaan Tahap 0–2
Tanggal: <tanggal>, model: <nama model Gemini>

## Ringkasan
- Butir skenario: Lulus <n>, Gagal <n>, Tidak dapat dicek <n>
- Temuan: Bug <n>, Izin <n>, Tampilan <n>, UX <n>

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Lulus | ... |

## Menu per peran (C3)
- admin: ...

## Temuan
Satu subjudul per temuan, diurutkan dari yang paling berat. Jenis: Bug, Izin (celah hak akses), Tampilan, UX.
Tingkat: Berat (menghalangi pekerjaan, data salah, atau celah izin), Sedang (mengganggu tetapi ada jalan lain), Ringan (kosmetik).

### T1 · <Jenis> · <Tingkat> · <judul singkat>
- Halaman dan peran: ...
- Langkah: ...
- Harapan: ...
- Yang terjadi: ... (kutip pesan persis)
- Tangkapan layar: pengujian/tahap-0-2/<nama>.png
- Saran dari sisi pengguna (boleh kosong): ...

## Tidak dapat dicek
- <kode>: alasan
```

Tulis hanya fakta yang kamu lihat. Saran ditulis dari sisi pengguna, bukan perubahan kode. Jangan menebak penyebab teknis.
