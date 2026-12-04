# Laporan Cek Ulang Tahap 3
Tanggal: 04/12/2026, model: Gemini

> Catatan bulan uji: **B-1** = November 2026, **B0** = Desember 2026. Ukuran layar staf: **1366 × 768**, portal wali ponsel (K4, K10): **390 × 844**.

## Ringkasan
- Butir skenario: Lulus 11, Gagal 0, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 2, UX 0

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| K1 | Lulus | Setoran Langsung Evi Rp20.000 berhasil. Pada Tarik Tunai Evi, isian `Penerima*` berupa kotak ketik (`Ketik nama penerima`) dengan petunjuk `"Data ayah, ibu, dan akun wali belum ada, jadi ketik nama orang yang menerima uang."` Penarikan Rp10.000 tersimpan (`"Penarikan tabungan dicatat."`), saldo menjadi Rp10.000, dan Mutasi menampilkan `"Diterima Nenek Evi · Uji"`. Tarik Tunai pada Aisyah tetap berupa daftar pilih (`Ibu Aisyah Contoh`, `Wali Contoh`). |
| K2 | Lulus | Di Pembagian Akhir Tahun dengan saringan kelas B1, aksi Serahkan pada Evi menampilkan kotak ketik `Penerima*` dengan petunjuk yang sama. Penyerahan kepada `"Paman Evi"` berhasil (`"Tabungan Evi Rahmawati Contoh diserahkan. Diterima orang tua Rp10.000."`) dan Evi hilang dari daftar karena saldonya nol. |
| K3 | Lulus | Setelah `wali` mengunggah bukti SPP Oktober Aisyah bertanggal transfer kemarin (03/12/2026), mengklik kartu `"Bukti transfer menunggu verifikasi"` (`2`) di Beranda Bendahara membuka `/staf/pembayaran/daftar-pembayaran/2/verifikasi` yaitu bukti **Outbound Contoh** Rp50.000 (diunggah lebih dulu pada `04/12/2026 09.15`), bukan bukti SPP baru. |
| K4 | Lulus | Di layar 390 × 844, mengklik **Bayar Tagihan Ini** pada SPP Desember 2026 langsung mengisi **Jumlah Transfer** dengan `160.000`. Saat mencentang Uang Pangkal Bima (Rp300.000), nilainya berubah menjadi `460.000`, dan kembali ke `160.000` saat centang dihapus. |
| K5 | Lulus | Di 1366 × 768, keempat tabel (**Catatan Kas**, **Daftar Pembayaran**, **Akun Kas**, **Setoran**) menampilkan seluruh kolom bawaan termasuk Status, Keadaan, dan Aksi tanpa terpotong (`overflow = 0 px`). Ikon **Atur Kolom** memuat kolom tersembunyi sesuai harapan (Kategori & Sumber di Catatan Kas; Metode & Akun Kas di Daftar Pembayaran; Bank dan Rekening & Tampil ke Wali di Akun Kas; Dicatat Oleh di Setoran). Saat semua kolom dimunculkan, bilah gulir samping terlihat jelas di bawah tabel (`K5-headed-scrollbar.png`). |
| K6 | Lulus | Tombol **Catat Pembayaran**, **Catat Uang Masuk**, **Setoran Langsung**, dan **Catat Setoran Kelas** (guru) memiliki warna ikon sama persis dengan warna hurufnya: putih di mode terang, dan hijau sangat tua di atas tombol hijau muda di mode gelap. |
| K7 | Lulus | Pengesahan bukti SPP dari K3 menghasilkan `KW-2026-00003`. Email terakhir di `storage/logs/laravel.log` diawali `"Assalamu'alaikum, Ibu Aisyah Contoh"` (dan `"Assalamu'alaikum, Wali Contoh"`), catatan bawah tombol `"Jika tombol \"Buka\" tidak dapat diklik, salin alamat di bawah ini lalu tempel di peramban Anda: ..."`, serta kaki email `"© 2026 TELAGA. Hak cipta dilindungi."` Tanpa teks Inggris. |
| K8 | Lulus | Di **Tabungan → Impor Saldo Awal**, judul halaman `"Impor Saldo Awal"` dan tajuk hanya berisi **Unduh Template** dalam satu baris rapi. Saat unggah berkas salah (`saldo-salah.xlsx`), lencana `"Kesalahan"` tampil utuh dan tombol **Simpan Impor** berada di bawah pratinjau di samping **Buang Berkas Ini** dalam keadaan nonaktif. Saat unggah berkas benar (`saldo-benar.xlsx`), **Simpan Impor** aktif dan impor berhasil (`"Saldo awal tabungan 2 murid disimpan, total Rp370.000."`). Halaman **Impor Murid** (`/staf/impor-murid`) juga rapi satu baris dengan tombol **Simpan Impor** di bawah pratinjau. |
| K9 | Lulus | Di Pembagian Akhir Tahun, modal **Atur Potongan** untuk Bima (saldo Rp85.000) menampilkan nama tagihan tanpa mengulang nama murid (`Uang Pangkal`, `SPP Desember 2026`) dan memberi keterangan `"Tidak boleh dicicil, dan saldo Rp85.000 belum cukup melunasinya."` pada SPP. Setelah mencentang SPP dan menyimpan, muncul pesan peringatan (ikon kuning): `"Potongan Bima Saputra Contoh menjadi Rp0. Tidak terpotong: SPP Desember 2026 (tidak boleh dicicil, dan sisa saldo belum cukup melunasinya)."` |
| K10 | Lulus | Pada **Bayar dari Tabungan** untuk SPP B0, tiap murid yang dilewati tampil rapi sebagai daftar `"Nama: alasan"` tanpa mengulang nama murid (misalnya `"Aisyah Putri Contoh: Saldo Rp10.000 belum cukup untuk melunasi SPP Desember 2026 Rp160.000 (tidak boleh dicicil)."`). Setelah Bima diserahkan di Pembagian Akhir Tahun, halaman Tabungan Bima di portal wali menampilkan `"04/12/2026 · Diterima Wali Contoh · Pembagian akhir tahun"` tanpa keterangan ganda. |
| K11 | Lulus | **Cetak Tanda Terima** membuka PDF A4 tegak (`595,28 × 841,89 pt`) di tab baru (`target="_blank"`): kop RA Al Kautsar berlogo dengan garis ganda hijau, judul `"TANDA TERIMA PEMBAGIAN TABUNGAN"`, baris `"Tahun Ajaran 2026/2027 · Kelas A1 · Wali Kelas: Guru Contoh"` (atau `"Tahun Ajaran 2026/2027 · Semua kelas"`), tabel tanpa kolom Kelas saat disaring A1 dan dengan kolom Kelas saat tanpa saringan, baris `Jumlah`, tanda tangan Kepala RA di kanan bawah, serta `"Halaman 1 dari 1"` di kaki. Tangkapan layar: `pengujian/tahap-3-cek-ulang/K11-a1.png` dan `pengujian/tahap-3-cek-ulang/K11-semua.png`. |

---

## Temuan

### U1 · Tampilan · Sedang · Kolom "Dibuat" dan "Aksi" pada tabel Penagihan tersembunyi di luar batas kanan pada layar 1366 × 768
- Halaman dan peran: Tagihan → Penagihan (`bendahara`) pada ukuran layar 1366 × 768
- Langkah: Buka Tagihan → Penagihan dengan bilah samping terbuka (tampilan bawaan).
- Harapan: Seluruh kolom utama termasuk kolom **Aksi** langsung terlihat di layar laptop 1366 × 768 (seperti keempat tabel yang sudah diperbaiki di K5), atau tersedia ikon **Atur Kolom** untuk menyembunyikan kolom sekunder.
- Yang terjadi: Tabel Penagihan melebar 173 px melebihi lebar kartu sehingga kolom **Dibuat** dan kolom **Aksi** (yang memuat menu **Bayar dari Tabungan**) tersembunyi di luar batas kanan, dan belum ada ikon **Atur Kolom** pada bilah alatnya. (Sebagai pembanding, tabel **Daftar Tagihan** di sebelah tabnya sudah muat penuh tanpa terpotong.)
- Tangkapan layar: `pengujian/tahap-3-cek-ulang/cek-penagihan.png`
- Saran dari sisi pengguna: Sembunyikan kolom sekunder seperti **Dibuat Oleh** dan **Dibuat** secara bawaan lewat tombol **Atur Kolom** (serupa dengan Setoran dan Daftar Pembayaran) agar tombol **Aksi** langsung terlihat tanpa menggeser ke samping.

### U2 · Tampilan · Ringan · Garis bawah ganda pada tempat nama penanda tangan Kepala RA di PDF Tanda Terima Pembagian Tabungan
- Halaman dan peran: Tabungan → Pembagian Akhir Tahun → Cetak Tanda Terima (`bendahara`)
- Langkah: Klik **Cetak Tanda Terima** (baik dengan saringan kelas A1 maupun tanpa saringan kelas) lalu perhatikan area tanda tangan **Kepala RA** di kanan bawah PDF.
- Harapan: Tempat penulisan nama Kepala RA tampil bersih sebagai satu baris titik-titik atau satu garis lurus saja.
- Yang terjadi: Teks `(....................................)` juga diberi garis bawah solid tepat di bawah tanda kurung dan titik-titiknya, sehingga tampak seperti garis ganda.
- Tangkapan layar: `pengujian/tahap-3-cek-ulang/K11-a1.png`, `pengujian/tahap-3-cek-ulang/K11-semua.png`
- Saran dari sisi pengguna: Jika nama Kepala RA belum diisi, tampilkan titik-titik dalam kurung tanpa garis bawah tambahan (garis bawah cukup dipakai ketika nama Kepala RA terisi).

## Tidak dapat dicek
- Tidak ada (seluruh 11 butir K1–K11 berhasil dijalankan dan diperiksa).
