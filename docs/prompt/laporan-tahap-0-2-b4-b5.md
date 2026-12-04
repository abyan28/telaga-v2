# Laporan Susulan B4–B5 Tahap 0–2
Tanggal: 04/12/2026, model: Gemini 4

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| B4a-cek | Lulus | Kedua pesan hasil pengiriman `tidakada@contoh.test` dan `bendahara@contoh.test` dari pemilik projek sama persis (`"Lupa Kata Sandi / Silakan cek email Anda. / Jika email itu terdaftar, kami sudah mengirim petunjuk berikutnya. Periksa juga folder spam. / Kembali ke Halaman Masuk"`) dan tidak membocorkan apakah email terdaftar. |
| B4b-cek | Lulus | Di `storage/logs/laravel.log` terdapat 1 email `Subject: Atur ulang kata sandi TELAGA` ke `bendahara@contoh.test` berisi tautan atur ulang, dan 0 email ke `tidakada@contoh.test`. |
| B4c | Lulus | Tautan atur ulang membuka formulir `Buat Kata Sandi Baru` untuk `bendahara@contoh.test`; setelah mengisi `Telaga#Uji2026` dan konfirmasinya lalu menekan **Simpan dan Masuk**, proses berhasil dan langsung masuk ke `/staf` (`Beranda - TELAGA`). |
| B4d | Lulus | Masuk sebagai `bendahara` dengan kata sandi baru `Telaga#Uji2026` berhasil ke `/staf`; setelah keluar, percobaan masuk dengan kata sandi lama `password` ditolak dengan pesan `"Email/username atau kata sandi salah."`. |
| B5 | Lulus | Saat tautan yang sama dibuka lagi dalam keadaan keluar lalu dikirim, sistem menolak tanpa galat dengan pesan jelas berbahasa Indonesia: `"Tautan atur ulang kata sandi ini tidak berlaku lagi. Minta tautan baru dari halaman \"Lupa kata sandi\"."` beserta tombol `Minta Tautan Baru`. Lihat T1 karena penolakan baru muncul setelah formulir dikirim, bukan saat halaman dibuka. |
| B6 | Lulus | Halaman `/lupa-kata-sandi` pada lebar 360 × 740 tampil utuh tanpa geser samping (`scrollWidth = 360`, `clientWidth = 360`) di mode terang maupun gelap. Lihat T2 (kotak Turnstile tetap berlatar putih di mode gelap) dan T3 (pesan `"Wajib diisi."` muncul saat menekan tombol mode gelap). |

## Temuan

### T1 · UX · Ringan · Tautan atur ulang kata sandi yang sudah dipakai masih menampilkan formulir dan baru ditolak setelah dikirim
- Langkah: Setelah berhasil mengatur ulang kata sandi di B4c lalu keluar, buka kembali tautan atur ulang kata sandi yang sama di peramban.
- Harapan: Begitu tautan dibuka, halaman langsung memberi tahu bahwa tautan sudah dipakai atau tidak berlaku, tanpa meminta pengguna mengisi formulir kata sandi baru dulu.
- Yang terjadi: Saat dibuka, halaman masih menampilkan formulir penuh `Buat Kata Sandi Baru` (`Kata Sandi Baru *`, `Ulangi Kata Sandi Baru *`, dan tombol `Simpan dan Masuk`). Penolakan baru tampil setelah pengguna mengisi kedua kolom kata sandi dan menekan **Simpan dan Masuk**, dengan pesan `"Tautan atur ulang kata sandi ini tidak berlaku lagi. Minta tautan baru dari halaman \"Lupa kata sandi\"."` dan tombol `Minta Tautan Baru`.
- Tangkapan layar: pengujian/tahap-0-2/susulan-B5-ditolak.png dan pengujian/tahap-0-2/susulan-B5-submit-ulang.png

### T2 · Tampilan · Ringan · Kotak widget Turnstile di `/lupa-kata-sandi` tetap berlatar putih pada mode gelap
- Langkah: Buka `/lupa-kata-sandi` pada lebar 360 × 740 dalam mode terang, ganti ke mode gelap lewat tombol di kanan atas, lalu muat ulang halaman dalam kondisi mode gelap aktif.
- Harapan: Tampilan seluruh formulir termasuk kotak widget Turnstile menyatu rapi dengan tema gelap.
- Yang terjadi: Kartu formulir dan latar berubah ke tema gelap, tetapi kotak widget Cloudflare Turnstile tetap berlatar putih terang — baik setelah mengklik sakelar mode gelap maupun setelah halaman dimuat ulang dalam mode gelap.
- Tangkapan layar: pengujian/tahap-0-2/susulan-B6-gelap.png dan pengujian/tahap-0-2/susulan-B6-gelap-muat-ulang.png

### T3 · UX · Ringan · Menekan tombol mode gelap di `/lupa-kata-sandi` langsung memunculkan pesan merah "Wajib diisi." pada kolom Email
- Langkah: Buka `/lupa-kata-sandi` pada 360 × 740 (kursor otomatis berada di kolom `Email *`), lalu langsung tekan tombol mode gelap di pojok kanan atas tanpa mengisi formulir.
- Harapan: Tema berpindah ke mode gelap tanpa menampilkan pesan kesalahan validasi karena pengguna belum menekan tombol **Kirim Tautan**.
- Yang terjadi: Begitu tombol mode gelap ditekan, di bawah kolom `Email *` langsung muncul teks merah `"Wajib diisi."`.
- Tangkapan layar: pengujian/tahap-0-2/susulan-B6-gelap.png
