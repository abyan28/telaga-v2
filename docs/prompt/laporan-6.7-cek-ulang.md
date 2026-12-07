# Laporan Cek Ulang Gerbang Tahap 6 (Task 6.7)

Tanggal pemeriksaan: Senin, 7 Desember 2026.  
Lingkungan uji: `http://localhost:8000` dengan data segar `php artisan migrate:fresh --seed` dan aset hasil `npm run build`, diperiksa dengan Google Chrome (`390 px` dan `1280 px`). Tangkapan layar disimpan di `pengujian/tahap-6/cek-ulang/`.

## Ringkasan
- Butir cek ulang: Lulus 8, Gagal 1, Tidak dapat dicek 0
- Temuan masih ada / baru: Bug 0, Tampilan 0, UX 1

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| T1 | Lulus | Peran `guru`, `Rekap Absensi` kelas `A1` periode `Per semester`: tombol **Excel** (`/unduh/rekap-absensi/xlsx?kelas=1&periode=semester-1`) mengunduh berkas tanpa galat 500 (HTTP 200, `rekap-absensi-a1-semester-ganjil.xlsx`, `6.788` byte). Nama lembar di dalam berkas adalah `Semester Ganjil 2026-2027` (tidak memuat `/`, sudah diganti `-`). |
| T2 | Lulus | Pengumuman `"Uji Pembaca"` (Semua wali) dibuka oleh `wali`, lalu `operator` memilih **Pembaca**: jendela menampilkan `"1 dari 3 penerima sudah membaca."`, bagian **SUDAH MEMBACA (1)** berisi `Wali Contoh` dengan waktu `07/12/2026 15:31` (`dd/mm/yyyy jj:mm`), serta bagian **BELUM MEMBACA (2)** berisi `Ibu Aisyah Contoh` dan `Orang Tua Eka`. |
| T3 | Lulus | Portal `wali`, `Absensi`: saat panah `Bulan sebelumnya` ditekan dengan throttle jaringan setara Slow 3G (latensi `2000 ms`, `50 KB/dtk`), seluruh bagian rekap bulanan meredup (`opacity-60`) dan tombol tidak dapat ditekan ulang (`pointer-events-none`) sampai data bulan baru tiba (`Kehadiran November 2026`). |
| T4 | Lulus | `Absensi Kelas` (`guru`, `390 px`): kotak pemberitahuan pada tanggal belum diisi (`07/12/2026`), sudah disimpan (`07/12/2026`), bukan hari efektif (`06/12/2026`), dan ada pengajuan menunggu (`04/12/2026`) semuanya memiliki jarak dalam yang lega (`12px 16px`), dan dua kotak yang tampil bersamaan pada `04/12/2026` memiliki jarak vertikal `12px` antar-kotak. |
| T6 | Lulus | Pada lebar `390 px` dan `1280 px`, judul halaman tampil satu kali di `/portal/absensi/ajukan` (`Ajukan Izin atau Sakit`) dan satu kali di `/portal/pengumuman` (`Pengumuman`). |
| T7 | Gagal | Mengajukan izin dengan `Tanggal Mulai` 10 hari lalu (`27/11/2026`) masih menampilkan **dua** pesan galat merah bersamaan di bawah `Tanggal Mulai`: `"Tanggal tidak boleh sebelum 30/11/2026."` dan `"Tanggal mulai paling lama 7 hari sebelum hari ini. Untuk yang lebih lama, hubungi sekolah."`. Lihat temuan di bawah. |
| T8 | Lulus | `Absensi Belum Diisi` pada lebar `390 px`: tautan **Isi** berukuran area sentuh `42 × 40 px` (`padding: 10px 14px`), memenuhi tinggi minimal sekitar `40 px`. |
| T9 | Lulus | `Rekap Absensi` sebagai `operator` sebelum memilih kelas: bagian kepala kartu kini menampilkan judul **Rekap Absensi** di samping ikon grafik. |
| D2 & D5 | Lulus | Penerbitan pengumuman sasaran kelas `B1` ditolak dengan pesan jelas (`"Tidak dapat diproses — Tidak ada wali yang menjadi penerima untuk sasaran ini, jadi pengumuman belum dapat diterbitkan."`). Pengumuman sasaran kelas `A1` (`Khusus A1`, `/portal/pengumuman/3`) dapat dibuka `wali` saat terbit (HTTP 200), dan setelah ditarik mengembalikan halaman `Galat 404 · Halaman tidak ditemukan` (HTTP 404) saat diakses langsung oleh `wali`. |

## Temuan

### T7 (belum tuntas) · UX · Ringan · Dua pesan galat masih tampil bersamaan untuk tanggal mulai lebih dari 7 hari lalu
- Halaman dan peran: Portal Wali → `Ajukan Izin atau Sakit` (`/portal/absensi/ajukan`), peran `wali`.
- Langkah:
  1. Buka `/portal/absensi/ajukan` sebagai `wali`.
  2. Pilih jenis `Sakit`, isi `Tanggal Mulai` dengan tanggal 10 hari lalu (`27/11/2026`), `Tanggal Selesai` `27/11/2026`, isi `Keterangan`, lalu tekan **Kirim Pengajuan**.
- Harapan: Hanya tampil satu pesan galat di bawah `Tanggal Mulai` (`"Tanggal mulai paling lama 7 hari sebelum hari ini. Untuk yang lebih lama, hubungi sekolah."`).
- Yang terjadi: Masih muncul dua baris pesan galat berwarna merah bertumpuk di bawah `Tanggal Mulai`:
  1. `"Tanggal tidak boleh sebelum 30/11/2026."`
  2. `"Tanggal mulai paling lama 7 hari sebelum hari ini. Untuk yang lebih lama, hubungi sekolah."`
- Tangkapan layar: `pengujian/tahap-6/cek-ulang/T7_7hari.png`
- Saran dari sisi pengguna (boleh kosong): Tampilkan cukup satu pesan galat (pesan kedua yang menjelaskan batas 7 hari dan anjuran menghubungi sekolah) agar tidak membingungkan dengan dua peringatan merah untuk isian yang sama.
