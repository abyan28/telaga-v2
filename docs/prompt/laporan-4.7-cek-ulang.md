# Laporan Cek Ulang Tahap 4 dan Tahap 0–2
Tanggal: 04/12/2026, model: Gemini

## Ringkasan
- Butir skenario: Lulus 19, Gagal 0, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 2, UX 0

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| K1 | Lulus | Sebagai `calonwali3` (360 × 740) pada formulir Citra Lestari Contoh (`/ppdb/formulir/3`), setelah gulir sampai bawah dan menekan `Kirim Formulir` tanpa mengubah apa pun, **tidak ada** satu pun dari 14 isian wajib yang sudah terisi (`Nama lengkap`, `Nama panggilan`, `NIK anak`, `Jenis kelamin`, `Tanggal lahir`, `Tempat lahir`, `Agama`, `Kewarganegaraan`, alamat jalan, status & nama ayah/ibu, nomor HP ibu) yang ditandai `"Wajib diisi."` atau `"Pilih salah satu."` (T1 teratasi). Formulir hanya menahan 18 isian wajib yang memang kosong pada data contoh bawaan (`Anak ke`, `Jumlah saudara kandung`, rincian data ayah/ibu, `Sudah mengaji`, `Sudah pernah belajar di`, `Ukuran baju`; `pengujian/tahap-4-cek-ulang/K1-sesudah-kirim.png`). |
| K2 | Lulus | Judul bagian di formulir pendaftaran berurutan tepat: `A. Identitas Anak`, `B. Identitas Ayah`, `C. Identitas Ibu`, `D. Keterangan Lain`, `E. Dokumen` (`pengujian/tahap-4-cek-ulang/K2-bagian-atas.png`, `pengujian/tahap-4-cek-ulang/K3-kuota60-bawah.png`). |
| K3 | Lulus | Setelah kuota PPDB-B diubah menjadi 4, halaman Daftarkan Anak (`calonwali1`, 360 × 740) menampilkan kotak peringatan kuning `"Kuota sudah penuh. Formulir yang dikirim sekarang masuk daftar tunggu dan diproses jika ada kursi yang kosong."` di atas formulir dan tombol `"Kirim ke Daftar Tunggu"` di bawah (`pengujian/tahap-4-cek-ulang/K3-kuota4-atas.png`, `pengujian/tahap-4-cek-ulang/K3-kuota4-bawah.png`). Setelah kuota dikembalikan ke 60, kotak peringatan hilang dan tombol kembali bertuliskan `"Kirim Formulir"` (`pengujian/tahap-4-cek-ulang/K3-kuota60-atas.png`, `pengujian/tahap-4-cek-ulang/K3-kuota60-bawah.png`). |
| K4 | Lulus | Sebagai `calonwali5` (360 × 740), navigasi bawah menampilkan tepat 3 menu (`Beranda`, `Pendaftaran`, `Akun`) tanpa `Tagihan`, `Absensi`, atau `Rapor`. Menu `Pendaftaran` menyala pada halaman Pendaftaran maupun rincian Eka (`pengujian/tahap-4-cek-ulang/K4-calonwali5-beranda.png`, `K4-calonwali5-pendaftaran.png`, `K4-calonwali5-rincian-eka.png`). Sebagai `wali`, navigasi bawah tetap 5 menu (`Beranda`, `Tagihan`, `Absensi`, `Rapor`, `Akun`; `pengujian/tahap-4-cek-ulang/K4-wali-beranda.png`). |
| K5 | Lulus | Setelah pengunduran diri Eka Ramadhan Contoh dengan alasan `Pindah kota` (tanpa titik), keterangan `"potongan pengunduran diri 30%"` tampil di bawah nama tagihan `Uang Pangkal` Rp875.000 pada ketiga tempat: `Tagihan → Daftar Tagihan` (`pengujian/tahap-4-cek-ulang/K5-daftar-tagihan.png`), `Periksa Pendaftaran` Eka (`pengujian/tahap-4-cek-ulang/K5-periksa-pendaftaran.png`), dan portal `calonwali5` (`pengujian/tahap-4-cek-ulang/K5-portal-eka.png`). Email pembatalan berbunyi `"... dibatalkan. Alasan: Pindah kota. Potongan pengunduran diri 30% ..."` lengkap dengan tanda titik setelah alasan. Catatan tampilan lencana status pada kartu Tagihan di Periksa Pendaftaran di `U1`. |
| K6 | Lulus | Pada rincian Dimas Pratama Contoh (Daftar tunggu) sebagai `calonwali4` (360 × 740), bagian Tagihan bertuliskan `"Biaya pendaftaran ditagih jika pendaftaran dipilih dari daftar tunggu."` (`pengujian/tahap-4-cek-ulang/K6-dimas-tagihan.png`). |
| K7 | Lulus | Email ke `wali@contoh.test` dan notifikasi lonceng sama-sama berbunyi `"Sekolah membuatkan pendaftaran untuk Hana Contoh di PPDB 2027/2028 dengan akun Anda. ..."` tanpa pengulangan `"PPDB PPDB"` (`pengujian/tahap-4-cek-ulang/K7-wali-notifikasi.png`). Pada kartu `Pendaftaran PPDB` Beranda `wali` (360 × 740), tautan `"Lihat Semua Pendaftaran"` sejajar tepi kirinya dengan judul kartu dan nama `Hana Contoh` (`pengujian/tahap-4-cek-ulang/K7-wali-kartu-ppdb.png`). |
| K8 | Lulus | Menggunakan hasil P1 dari pemilik projek, email aktivasi ke `ujimandiri@contoh.test` di log berbunyi `"Terima kasih sudah mendaftar PPDB. Tekan tombol di bawah untuk membuat kata sandi dan mengaktifkan akun Anda."` dan tidak menyebut akun dibuatkan sekolah. |
| K9 | Lulus | Di `/ppdb/daftar` (360 × 740), menekan sakelar mode gelap lalu menekan kembali ke mode terang tanpa mengetik apa pun tidak memunculkan `"Wajib diisi."`. Kotak Turnstile ikut berubah gelap pada mode gelap dan kembali terang pada mode terang (`pengujian/tahap-4-cek-ulang/K9-gelap.png`, `pengujian/tahap-4-cek-ulang/K9-terang-lagi.png`). |
| K10 | Lulus | Di 1366 × 768, kolom `Status`/`Status Murid` dan `Aksi` terlihat penuh tanpa menggeser tabel di `PPDB → Periode`, `PPDB → Calon Murid`, dan `Pembayaran → Pengembalian` (`pengujian/tahap-4-cek-ulang/K10-periode.png`, `K10-calon-murid.png`, `K10-pengembalian.png`). Ikon Atur Kolom memunculkan kolom tersembunyi `Periode` dan `Jenis` di Calon Murid serta `Akun Kas` dan `Penerima` di Pengembalian (`K10-calon-murid-atur-kolom.png`, `K10-pengembalian-atur-kolom.png`). Di `Periode`, `Dokumen Wajib` tersusun satu per baris dan judul kolom jatuh tempo pendek (`Jatuh Tempo`). Tombol `Buat NIS` di Calon Murid berada di pojok kanan bilah alat meski bilah alat terlipat dua baris. |
| K11 | Lulus | Sebagai `operator` di 1280 × 800 dengan menu samping terbuka, kolom `Aksi` tabel `Tahun Ajaran` terlihat penuh tanpa menggeser tabel. Kolom `Tanggal`, `Semester Ganjil`, dan `Semester Genap` tampil dua baris (tanggal mulai lalu `"s.d. <tanggal selesai>"`), dan pengurutan kolom bekerja (`pengujian/tahap-4-cek-ulang/K11-tahun-ajaran-1280.png`). |
| K12 | Lulus | Sebagai `guru`, kelima alamat akar klaster (`/staf/pembayaran`, `/staf/tagihan`, `/staf/kas`, `/staf/tahun-ajaran-dan-kelas`, `/staf/ppdb`) ditolak dengan status 403 `"Galat 403 / Akses ditolak"` (`pengujian/tahap-4-cek-ulang/K12-guru-pembayaran-403.png`). Sebagai `bendahara`, `/staf/pembayaran` langsung pindah ke `/staf/pembayaran/daftar-pembayaran` (`pengujian/tahap-4-cek-ulang/K12-bendahara-pembayaran.png`). |
| K13 | Lulus | Setelah `calonwali1` mengunggah bukti Rp100.000 untuk Aisyah, menekan `Tandai Semua Dibaca` di `/staf/notifikasi` sebagai `bendahara` langsung menghilangkan angka `2` pada lonceng bilah atas tanpa memuat ulang (`K13-1-sebelum-tandai-halaman.png`, `K13-2-sesudah-tandai-halaman.png`). Diuji sebaliknya setelah unggahan bukti kedua (`calonwali5`): menekan `Tandai Semua Dibaca` di dalam menu lonceng saat berada di `/staf/notifikasi` langsung mengubah daftar di halaman menjadi `"Semua notifikasi sudah dibaca."` tanpa muat ulang (`K13-4-lonceng-terbuka.png`, `K13-5-sesudah-tandai-lonceng-dropdown.png`). |
| K14 | Lulus | Di `/login`, mengklik area latar di luar kotak formulir lalu menekan sakelar mode gelap tidak memunculkan pesan `"Wajib diisi."` sebelum menekan `Masuk` (`pengujian/tahap-4-cek-ulang/K14-klik-latar.png`, `K14-klik-mode.png`). |
| K15 | Lulus | Di `Murid → Tambah Murid`, mengosongkan `Jenis Kelamin*` lalu menekan `Buat` menampilkan pesan berbahasa Indonesia `"Pilih salah satu."` (`pengujian/tahap-4-cek-ulang/K15-tambah-murid.png`). Di `Impor Murid`, tombol pemilih berkas bertuliskan `"Pilih Berkas"` (disertai `"Belum ada berkas dipilih"`), bukan `"Choose File"` (`pengujian/tahap-4-cek-ulang/K15-impor-murid.png`). |
| K16 | Lulus | Pada percobaan salah ke-11 dalam 1 menit (21:11:19), batas per menit menampilkan `"Terlalu banyak percobaan masuk. Coba lagi dalam 36 detik."` (`K16-percobaan-11.png`) dan 2 menit kemudian (21:14:12) batas per menit tersebut sudah habis (tidak tertahan di sekitar 50 detik). Saat penguncian akun 15 menit terpicu (21:17:14), pesan menyebut `"Terlalu banyak percobaan masuk. Coba lagi dalam 9 menit."` (`K16-probe-locked.png`), dan 3 menit kemudian (21:20:31) berkurang tepat menjadi `"Terlalu banyak percobaan masuk. Coba lagi dalam 6 menit."` (`K16-menit-berkurang.png`). |
| K17 | Lulus | Sebagai `admin` di 390 × 844, tepi kiri ilustrasi kartu sambutan memudar halus tanpa garis vertikal di belakang tanggal (`pengujian/tahap-4-cek-ulang/K17-admin-390-terang.png`). Secara visual ikon Mode Gelap, Notifikasi, dan avatar `AC` di bilah atas berjarak jelas. Catatan minor tumpang tindih area klik 2 px di `U2`. |
| K18 | Lulus | Halaman Profil `operator` bertuliskan persis `"Nama dan nomor HP diubah oleh Admin. Email dapat Anda ganti sendiri lewat tombol Ganti Email."` (`pengujian/tahap-4-cek-ulang/K18-profil-operator.png`). Di jendela `Ubah Peran Guru` (`admin`), judul setiap kelompok izin tampil sekali (`Sistem`, `Akun wali`, `Akademik`, `Murid`, `PPDB`, `Tagihan`, dst.) dan tidak ada tulisan `"Ppdb"` (`K18-ubah-peran-guru-atas.png`, `K18-ubah-peran-guru-ppdb.png`). |
| K19 | Lulus | Menggunakan hasil P2 dari pemilik projek, tautan atur ulang kata sandi `bendahara@contoh.test` berhasil dipakai mengganti kata sandi ke `Telaga#Uji2026` (`K19-1-formulir-reset.png`) dan kata sandi baru berhasil dipakai masuk (`K19-3-masuk-sandi-baru.png`). Setelah keluar, membuka lagi tautan yang sama untuk kedua kali **langsung** ditolak saat halaman dibuka (tanpa menampilkan formulir) dengan pesan `"Tautan atur ulang kata sandi ini tidak berlaku lagi. Minta tautan baru dari halaman \"Lupa kata sandi\"."` dan tombol `Minta Tautan Baru` (`K19-4-tautan-kedua-kali.png`). |

## Isi email yang diminta
- **K5** (Kepada: `calonwali5@contoh.test`, Subjek: `Pendaftaran Eka Ramadhan Contoh dibatalkan`):
  > Assalamu'alaikum, Orang Tua Eka
  >
  > Pendaftaran Eka Ramadhan Contoh di PPDB 2027/2028 dibatalkan. Alasan: Pindah kota. Potongan pengunduran diri 30% dari biaya penerimaan Rp3.250.000: Rp975.000. Kekurangan yang masih ditagih Rp875.000: Uang Pangkal Rp875.000.
  >
  > Buka: `http://localhost:8000/portal/pendaftaran/5`
  >
  > Salam, TELAGA
- **K7** (Kepada: `wali@contoh.test`, Subjek: `Sekolah membuatkan pendaftaran Hana Contoh`):
  > Assalamu'alaikum, Wali Contoh
  >
  > Sekolah membuatkan pendaftaran untuk Hana Contoh di PPDB 2027/2028 dengan akun Anda. Silakan masuk untuk melengkapi formulir dan dokumennya, lalu kirim formulirnya.
  >
  > Buka: `http://localhost:8000/portal/pendaftaran/6`
  >
  > Salam, TELAGA
- **K8** (Kepada: `ujimandiri@contoh.test`, Subjek: `Aktifkan akun TELAGA`):
  > Assalamu'alaikum, Uji Mandiri
  >
  > Terima kasih sudah mendaftar PPDB. Tekan tombol di bawah untuk membuat kata sandi dan mengaktifkan akun Anda.
  >
  > Aktifkan akun: `http://localhost:8000/aktivasi/hf4HJQVeXyRBSdvIbExrjImO6NTX8SXQnj4WHwbTsnnNFyp7geN8s2KjRmwnIaHp`
  >
  > Tautan ini berlaku 7 hari dan hanya dapat dipakai sekali.
  >
  > Jika Anda tidak merasa mendaftar, abaikan email ini.
  >
  > Salam, TELAGA

## Temuan

### U1 · Tampilan · Ringan · Lencana status tagihan di kartu Tagihan halaman Periksa Pendaftaran terpotong elipsis di 1366 × 768
- Halaman dan peran: `PPDB → Pendaftaran → Periksa Pendaftaran` (`/staf/ppdb/pendaftaran/5`), peran `operator` pada ukuran 1366 × 768 (K5).
- Langkah: Setelah mencatat pengunduran diri Eka Ramadhan Contoh, buka halaman `Periksa Pendaftaran` Eka lalu gulir ke kartu `Tagihan` di kolom kanan.
- Harapan: Seluruh teks lencana status tagihan (`Belum dibayar`, `Dibatalkan`, `Lunas`) terbaca utuh tanpa terpotong.
- Yang terjadi: Pada kartu `Tagihan`, lencana `Belum dibayar` terpotong menjadi `"Belum ..."` dan lencana `Dibatalkan` terpotong menjadi `"Dibatal..."`, sementara hanya lencana pendek `Lunas` yang terbaca penuh.
- Tangkapan layar: `pengujian/tahap-4-cek-ulang/K5-periksa-pendaftaran.png`
- Saran dari sisi pengguna: Beri ruang cukup untuk kolom Status pada kartu Tagihan agar lencana status tidak terpotong elipsis.

### U2 · Tampilan · Ringan · Area sentuh tombol Mode Gelap dan Notifikasi di bilah atas 390 × 844 masih sedikit bersinggungan
- Halaman dan peran: Beranda panel staf (`/staf`), peran `admin` pada ukuran 390 × 844 (K17).
- Langkah: Buka Beranda sebagai `admin` di layar 390 × 844 lalu periksa jarak tombol `Mode Gelap`, `Notifikasi`, dan avatar `AC` di bilah atas.
- Harapan: Ketiga tombol berjarak jelas baik secara tampilan maupun area sentuhnya.
- Yang terjadi: Secara visual ikon bulan, lonceng, dan avatar `AC` sudah berjarak jelas dan tepi ilustrasi kartu sambutan memudar rapi, tetapi batas area klik tombol `Mode Gelap` dan `Notifikasi` masih tumpang tindih sekitar 2 px (membaik dari 6 px sebelumnya), sementara jarak `Notifikasi` ke avatar `AC` adalah 12 px.
- Tangkapan layar: `pengujian/tahap-4-cek-ulang/K17-admin-390-terang.png`
- Saran dari sisi pengguna: Tambahkan sedikit jarak antara tombol Mode Gelap dan Notifikasi agar area sentuh keduanya terpisah sepenuhnya.

## Tidak dapat dicek
- Tidak ada (seluruh 19 butir K1–K19 berhasil diperiksa, termasuk K8 dan K19 menggunakan hasil P1 dan P2 dari pemilik projek).
