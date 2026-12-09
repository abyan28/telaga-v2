# Tugas Pengerjaan TELAGA

**Progress: 94%** (208 dari 221 poin selesai)
**Terakhir diperbarui:** 2026-12-10

## Titik lanjut
- **Task berikutnya:** Task 11.1 dan 11.9 (Sonnet medium), lalu skenario uji untuk keduanya ditambahkan ke `docs/skenario-uji.md` dan Task 11.11 dicentang. Task 11.2–11.8 dan 11.10 sudah selesai (2026-12-10); draf `docs/skenario-uji.md` sudah ada. Pemisahan alamat (11.10) aktif bila `LANDING_URL` diisi. Konteks awal Tahap 11: Tahap 11 Perbaikan putaran 1 ditambahkan 2026-12-09 dari catatan pemilik projek (`docs/notes.md`, poin bertanda `[planned]`), mulai Task 11.1 (Sonnet medium); urutan boleh mengikuti nomor. Tahap 11 masuk hitungan Progress (11 task, 21 poin), jadi Progress turun dari 100% ke 90%. Pemasangan (P.1 dan seterusnya) baru dikerjakan setelah Tahap 11 selesai. Keputusan yang melandasi Tahap 11 dibahas dan disetujui pemilik projek 2026-12-09 dan ditulis di tiap task. Aturan pengingat absen pulang ada di `docs/alur-dan-aturan.md`, dan rencana alamat landing dan sistem di `docs/arsitektur.md`. Bug CSS hilang di panel (`referensi/bug/localhost_8000_staf_murid*.png`) diduga berasal dari server bawaan PHP lokal atau perpindahan SPA, belum terbukti (lihat Task 11.4). Tahap 10 selesai (Task 10.5 selesai 2026-12-09). Task 10.4 selesai pada 2026-12-09: Gemini menguji 45 butir (`docs/prompt/laporan-10.4.md`, 14 temuan) dan Claude memperbaikinya dengan tes dan satu commit `fix:` masing-masing; status tiap temuan ada di bagian Status perbaikan laporan itu. T10 bukan bug (berkas `public/hot` sisa `composer dev`), dan keputusan T14 (2026-12-09): kotak cari global panel staf dimatikan, `docs/ui-ux.md` bagian 6 disesuaikan, Bendahara dan Kepala RA memang boleh melihat PPDB. Yang belum dilihat di browser dan dicek ulang di Task 10.5: T2 (Verifikasi Pembayaran di layar sempit), T3 (mode warna paksa), T4 (kontras dengan axe), serta Lighthouse di server sungguhan. Perbaikan CSS (T1, T9) baru dilihat di Chromium, belum di Firefox dan WebKit. Contoh surat sekolah (`referensi/surat/`) diterima dan dicocokkan 2026-12-09: format nomor tetap mengikuti sistem, NSM wajib tepat 12 digit, jabatan penanda tangan dari pengaturan baru `jabatan_penanda_surat`, dan blok tanda tangan tanpa baris NIP dan tanpa garis bawah nama (PDF dan Word). PDF dan Word contoh sudah dilihat sebagai gambar (kop "NSM :" dan "Alamat :", kolom label tetap), serta halaman Pengaturan dicek lewat Playwright. Task 10.3 selesai pada 2026-12-09: Claude menguji skenario A sampai K di lokal (`docs/prompt/laporan-10.3.md`) dan 15 temuan sudah ditangani. Dua belas diperbaiki dengan tes dan satu commit `fix:` masing-masing (T1, T3 sampai T6, T9 sampai T15), T2 dan T8 bukan bug (ekspektasi skenario dan data uji), dan T7 (halaman besar terpotong) berasal dari server bawaan PHP lokal, jadi tetap dicek ulang di Task 10.5 dan P.6 pada server sungguhan. Batas uji yang tertulis di laporan: lebar 390 px tidak dapat dicapai (minimum jendela 494 px), PDF dan Excel dibuat lewat kelas unduhan, bukan klik tombol, dan klik per aksi hanya untuk admin (peran lain disapu statusnya). Task 10.2 selesai pada 2026-12-09: lazy loading dilarang di luar produksi, hitungan per baris dibuat sekaligus (`KelengkapanRapor::kemajuanBanyak()`, `RekapAbsensi::banyakMuridSemester()`), dan data besar untuk mengukur dibuat `UkurPerformaContohSeeder`; sisa yang dibiarkan di `docs/spec/10.2-optimasi-performa.md`. Task 10.1 selesai pada 2026-12-09: header keamanan dan HTTPS lewat middleware global `HeaderKeamanan` (HTTPS, HSTS, dan cookie `Secure` menyala jika `APP_URL` berawalan `https://`), Excel baru wajib dibuat lewat `PengikatNilaiAman::bukuBaru()`, dan kata sandi saat ini diperiksa lewat `PeriksaKataSandiSaatIni`; sisa risiko di `docs/spec/10.1-audit-keamanan.md`. Tahap 10 diubah menjadi pengujian pada 2026-12-09; pemasangan dipindah ke bagian tersendiri di luar Progress. Gerbang tahap 9 (Task 9.4) selesai pada 2026-12-08, sehingga Tahap 9 selesai. Task 9.5 selesai pada 2026-12-08: landing page dirombak mengikuti contoh desain, isi bagian baru lewat `SimpanPengaturan::isiSitus()` dan dibaca `IsiSitus`, maskot dan ilustrasi di `components/landing/`, gerak di `resources/js/landing.js`. Task 9.2 selesai pada 2026-12-08: situs sekolah memakai `layouts.situs` dengan satu komponen per bagian di `components/landing/` dan gaya di `resources/css/telaga/landing.css`. Task 9.3 selesai pada 2026-12-08 (dikerjakan sebelum 9.2): berita dan galeri lewat `app/Actions/Beranda/`, halaman publik `/berita`. Task 9.1 selesai pada 2026-12-08: isi landing page lewat `SimpanPengaturan::isiSitus()`, dibaca `App\Support\Beranda\IsiSitus`. Gerbang tahap 8 (Task 8.7) selesai pada 2026-12-08, sehingga Tahap 8 selesai. Task 8.6 selesai pada 2026-12-08: beranda Kepala RA dari `BerandaKepalaRa`. Task 8.5 selesai pada 2026-12-08: surat dibuat lewat `BuatDrafSurat`, diterbitkan lewat `TerbitkanSurat`, isi cetak PDF dan Word dari `DokumenSurat`. Task 8.4 selesai pada 2026-12-08: HTML surat lewat `HtmlSurat`, isian lewat `IsianSurat`, PDF lewat `PdfSurat`, gambar tanda tangan dan stempel lewat `SimpanGambarSurat`. Task 8.3 selesai pada 2026-12-08: pengajuan pegawai lewat `AjukanKetidakhadiran`, penerimaan lewat `TerimaKetidakhadiran`. Task 8.2 selesai pada 2026-12-08: status dan rekap lewat `RekapPegawai`, ketidakhadiran per hari kerja ditulis `TulisKetidakhadiran`. Task 8.1 selesai pada 2026-12-08: absen lewat `CatatAbsenPegawai`, hari kerja pegawai lewat `KalenderSekolah::hariKerja()`, tanda wajib absen lewat `AturWajibAbsen`. Gerbang tahap 7A (Task 7A.5) selesai pada 2026-12-08, sehingga Tahap 7A selesai. Task 7A.4 selesai pada 2026-12-08: grafik wali ada di menu Absensi, Tagihan, dan halaman Tabungan. Task 7A.3 selesai pada 2026-12-08. Task 7A.2 selesai pada 2026-12-08: kartu grafik beranda adalah kasus `JenisGrafik` dengan penyusun `PenyusunGrafik`. Task 7A.1 selesai pada 2026-12-08: grafik disusun sebagai `App\Support\Grafik\Grafik` dan ditampilkan `<x-grafik>`. Sebelumnya: Task 7A.1 Komponen grafik dan grafik tumbuh kembang (Sonnet high). Gerbang tahap 7 (Task 7.10) selesai pada 2026-12-08, sehingga Tahap 7 selesai. Task 7.9 selesai pada 2026-12-08: buku induk lewat `MintaBukuInduk` dan job bertahap `BuatBukuInduk`; berkas antrean yang ditunggu pengguna memakai `KeadaanBerkas` dan `filament/kemajuan-berkas`. Task 7.8 selesai pada 2026-12-08: rapor hafalan memakai tabel `rapor` dengan `jenis` (`JenisRapor`, scope `Rapor::jenis()`), diisi dan diajukan Guru Qiraati (`penugasan_guru.guru_qiraati`, `AturanRapor::mengisi()` dan `mengajukan()`). Task 7.7 selesai pada 2026-12-07: wali membaca rapor lewat scope `Rapor::dilihatWali()` (halaman `RaporWali`, unduhan `portal.rapor.pdf`), kabar lewat `KabariRaporTerbit`. Task 7.5 selesai pada 2026-12-07: PDF satu rapor lewat `route('rapor.unduh')` (isi dari `IsiCetakRapor`, draf bertanda pratinjau), PDF satu kelas lewat `MintaPdfRaporKelas` pada antrean `cetak` (keadaan di `PdfKelas`, gabungan lewat `GabungPdf`). Task 7.4 selesai pada 2026-12-07: rapor diajukan lewat `AjukanRapor` (hanya wali kelas, `AturanRapor::waliKelas()`), dikembalikan lewat `KembalikanRapor`, disetujui dan diterbitkan lewat `SetujuiRapor` (mulai tanggal akhir hitung, tanggal pembagian dan penanda tangan wajib), dibuka kembali lewat `BukaRevisiRapor`; isi rapor disusun `SusunIsiRapor::dari()` dan disiapkan untuk PDF lewat `siapCetak()`; versi terbaru lewat scope `Rapor::versiTerbaru()`. (Riwayat sebelumnya: Task 7.6 selesai pada 2026-12-07 dan dikerjakan lebih dulu agar 7.4 dapat memakai pengukuran: catatan dibaca lewat `Pengukuran::untukRapor()` dan `teksRapor()`, riwayat lewat scope `Pengukuran::riwayat()`, dicatat lewat `SimpanPengukuran`, keterangan dihitung `Antropometri` dari tabel `standar_antropometri`; Task 7.8 Rapor hafalan dan 7.9 Buku induk ditambah 2026-12-07, gerbang pindah ke 7.10; Kepala RA sudah menjawab pertanyaan 36 sampai 39 (2026-12-07), aturannya ditulis di bagian Rapor hafalan dan Buku induk `docs/alur-dan-aturan.md`; task rapor hafalan, buku induk, dan gambar tanda tangan serta stempel surat belum disusun di daftar ini; revisi tampilan PDF rapor 7.1 selesai 2026-12-07: latar diganti lewat `LatarRapor`, bagian capaian dinamis, izin `rapor.atur` untuk Operator dan Kepala RA; Rapor Hafalan dan buku induk menunggu jawaban Kepala RA, pertanyaan 36 sampai 39 di `docs/pertanyaan-kepala-ra.md`; 7.5 dan 7.7 Sonnet high bergantung padanya, 7.6 Opus high, 7.8 Sonnet medium). Task 7.3 selesai pada 2026-12-07: draf dibuat lewat `BuatDrafRapor` (kelas murid dari penempatan pada `AturanRapor::akhirHitung()`), diisi lewat `SimpanIsiRapor` (hanya wali kelas dan guru pendamping yang mengampu, lewat `AturanRapor::periksaMengisi()`), kelengkapan dibaca lewat `KelengkapanRapor::kekurangan()` dan `kemajuan()` (7.4 memakainya untuk menolak pengajuan, ditambah kehadiran dan pengukuran), status lewat enum `StatusRapor` (`Rapor::dapatDiubah()`), foto lewat `FotoKegiatanBerkas` pada rute berkas `foto-kegiatan`. Task 7.2 selesai pada 2026-12-07: template rapor tersimpan per tahun ajaran (`BagianCapaian`, `ButirCapaian`, `DaftarRapor`), isi bawaan di `TemplateRaporBawaan`, tahun baru langsung mendapat template lewat `SiapkanTemplateRapor` (dipanggil `SimpanTahunAjaran`), dibaca lewat `BagianCapaian::butir()->aktif()` dan `DaftarRapor::aktif()->jenis(...)`; spec 7.2 dan 7.3 sudah disetujui pemilik projek. Task 7.1 selesai dikerjakan pada 2026-12-07 tetapi belum dicentang: contoh PDF rapor dibuat dengan `php artisan telaga:contoh-rapor` (tampilan `cetak/rapor`, `RaporPdf::buat()`, bentuk `$isi` di `docs/spec/7.1-contoh-pdf-rapor.md`), dan menunggu persetujuan pemilik projek dan Kepala RA. Gerbang tahap 6 (Task 6.7) selesai pada 2026-12-07 (laporan `docs/prompt/laporan-6.7.md` dan `laporan-6.7-cek-ulang.md`). Task 6.6 selesai pada 2026-12-07: beranda staf dibuat lewat penyedia `BerandaOperator` dan `BerandaGuru` (kelas belum diisi hari ini dibaca lewat `RekapAbsensi::kelasBelumDiisiPada()`); butir surat draf, absen pegawai, dan draf rapor ditambahkan task modulnya ke penyedia yang sama. Task 6.4 selesai pada 2026-12-07: halaman Absensi portal wali (`AbsensiWali`, rekap bulanan lewat `RekapAbsensi::perMuridBulan()`) dan formulir `AjukanIzinWali`. Task 6.5 selesai pada 2026-12-07: pengumuman dibuat dan diterbitkan lewat `SimpanPengumuman` dan `TerbitkanPengumuman`, dibaca wali lewat `PengumumanWali` dan `BacaPengumuman`, halaman `PengumumanResource`. Task 6.3 selesai pada 2026-12-07: pengajuan diproses lewat `ProsesPengajuanIzin` (batas data `::boleh()`), diajukan lewat `AjukanIzin`, halaman `PengajuanIzinResource`. Task 6.2 selesai pada 2026-12-07: absensi disimpan lewat `SimpanAbsensiKelas`, batas data kelas lewat `RekapAbsensi::kelasUntuk()`, kolom `absensi_murid.pengajuan_izin_id` belum berkunci asing (Task 6.3 menambahkannya, dan menampilkan pengajuan yang belum diproses di halaman `AbsensiKelasHarian`). Task 6.1 selesai pada 2026-12-07: hari efektif dibaca lewat `AppSupportAbsensiKalenderSekolah` (`hariEfektif`, `libur`), hari libur dikelola lewat `SimpanHariLibur` dan `HapusHariLibur`, dan halaman Hari Libur ada di `HariLiburResource`. Task 6.4, 6.6, dan 6.7 (Sonnet medium) menunggu Task 6.2, 6.3, dan 6.5 karena memakai data absensi, pengajuan izin, dan pengumuman. Task 5.7 Gerbang tahap 5 selesai (cek ulang 3 bersih, Tahap 5 selesai); riwayatnya:  Laporan Gemini awal sudah diperbaiki (`docs/prompt/5.7-cek-ulang.md`), dan butir 5.8, 5.9, serta audit tombol sudah ditambahkan sebagai bagian G dan H di prompt. Cek ulang 2 sudah dijalankan (`docs/prompt/laporan-5.7-cek-ulang-2.md`: 10 lulus, 3 gagal, 6 temuan) dan temuannya diperbaiki. Langkah berikutnya: pemilik projek menjalankan `docs/prompt/5.7-cek-ulang-3.md` di Gemini (memuat cek ulang pertama yang belum pernah dijalankan dan verifikasi perbaikan cek ulang 2), lalu laporannya `docs/prompt/laporan-5.7-cek-ulang-3.md` dibaca. Task 5.7 dicentang setelah laporan bersih. Task 5.9 (jarak otomatis lewat tombol: `HitungJarakSekolah`, `HasilJarak`, konfigurasi `services.openrouteservice`, kunci `ORS_API_KEY` di `.env`; host `api.heigit.org`), Task 5.8 (Operator membetulkan isian pendaftaran: `BetulkanIsianPendaftaran`, `PendaftaranPolicy::betulkan`, rute `ppdb.formulir.betulkan`; pesan NIK wali dan pembatasan di `PeriksaNikAnak`), Task 5.3 (unduhan Excel dan PDF laporan keuangan: `BentukLaporan`, `BukuLaporan`, `UnduhLaporanKeuangan`), 5.1 (rekap tunggakan: `App\Support\Keuangan\RekapTunggakan`, cluster `MenuLaporanKeuangan`), 5.2 (laporan kas dan tabungan: `LaporanKas`, `LaporanTabungan`), 5.4 (ekspor EMIS murid: `BukuEmisMurid`, `EksporEmisMurid`), 5.5 (panel Kelengkapan Data: `KelengkapanMurid`, daftar isian dan wajib di `KelengkapanMurid::isian()`), dan 5.6 (Excel Daftar GTK dan papan data: `LembarExcel`, `BukuDaftarGtk`, `BukuPapanData`, `RekapMuridPerTahun`) sudah selesai; serah terimanya ada di Outcome spec masing-masing. Task 4A.1 (pilihan isian EMIS di enum `app/Enums/Kesiswaan/`), 4A.2 (kolom murid untuk EMIS: `KelengkapanDataTambahan`, `PeriksaNikAnak`, `AturanIsianMurid::perluWali()`, alasan keluar di `UbahStatusMurid`), 4A.3 (halaman Data Tambahan wali `portal.data-tambahan`, `SimpanDataTambahanMurid`, banner di `BerandaWali`, notifikasi `DataTambahanDiminta`, peta di `resources/js/peta-lokasi.js`), 4A.4 (identitas sekolah tambahan di Pengaturan), dan 4A.5 (profil pegawai, `SimpanProfilPegawai`, izin `pegawai.kelola`) sudah selesai, jadi Tahap 4A selesai (keputusan pemilik projek 2026-12-06, lihat `docs/analisis-emis.md`). Tahap 4 selesai. Pendaftaran buatan sekolah (PPDB atas nama wali, pindahan, peralihan) dibuat lewat `BuatPendaftaranSekolah` dan dikenali lewat `Pendaftaran::dibuatSekolah()` (spec 4.4). Menu Pendaftaran portal ada di `/portal/pendaftaran` (rincian `portal.pendaftaran.rincian`), dan daftar tagihan serta riwayat bayar portal memakai komponen `x-portal.daftar-tagihan` dan `x-portal.riwayat-bayar` (spec 4.6). Hitungan biaya penerimaan dan syarat Aktif dibaca lewat `App\Support\Ppdb\BiayaPenerimaan`; pindahan yang memenuhi syarat dijadikan Aktif lewat `JadikanAktif` (NIS lanjutan dan SPP susulan `BuatSppSusulan` sudah termasuk); lihat Outcome `docs/spec/4.5-calon-menjadi-aktif.md`. Formulir PPDB calon wali ada di `app/Livewire/Ppdb/` dan action `KirimPendaftaran`; serah terima ada di Outcome `docs/spec/4.2-formulir-ppdb.md` dan `docs/spec/4.3-pemeriksaan-ppdb.md` (tagihan biaya pendaftaran lewat `BuatTagihanPendaftaran`, penerimaan lewat `TerimaPendaftaran`, status dan riwayat lewat `UbahStatusPendaftaran`, kabar lewat `KabariPendaftaran`, halaman `PeriksaPendaftaran`). Tagihan boleh tanpa murid (biaya pendaftaran sebelum diterima): nama anak dibaca lewat `Tagihan::namaAnak()` dan penerima kabar lewat `akunPenerimaKabar()`. Data PPDB dibaca lewat model `app/Models/Ppdb/`: kursi lewat `PeriodePpdb::kursiTerisi()`, `kuotaPenuh()`, dan scope `Pendaftaran::menahanKursi()`, periode yang menerima formulir lewat `PeriodePpdb::dibuka()` (spec 4.1). Beranda peran baru ditambah sebagai penyedia `App\Support\Beranda\PenyediaBeranda` yang didaftarkan di `SusunBeranda::PENYEDIA` (contoh: `BerandaBendahara`). Data keuangan wali dibaca lewat `App\Support\Portal\KeuanganWali` dan riwayat tabungan lewat `BukuTabungan::riwayat()` (spec 3.9). Halaman portal baru memakai pola rute `Route::view` + komponen Livewire, dan pesan setelah pindah halaman dikirim lewat `session()->flash('toast', ...)`. Bulan yang menunggu ditutup dibaca lewat `TutupBukuBulanan::bulanDapatDitutup()` (spec 3.6). Kuitansi PDF dibuka lewat `route('kuitansi', $pembayaran)` dengan izin `Gate::allows('kuitansi', ...)` (spec 3.4). Kas ditulis hanya lewat `App\Support\Keuangan\BukuKas`, dan tabungan hanya lewat `App\Support\Keuangan\BukuTabungan`. Halaman tagihan ada di cluster `MenuTagihan`, halaman pembayaran di `MenuPembayaran`, halaman kas di `MenuKas`, halaman tabungan di `MenuTabungan`. Serah terima untuk 3.4, 3.6, 3.8, 3.9, 5.2, dan PPDB ada di Outcome `docs/spec/3.1-tagihan.md`, `docs/spec/3.2-spp-otomatis.md`, `docs/spec/3.3-pembayaran.md`, `docs/spec/3.5-kas.md`, dan `docs/spec/3.7-tabungan.md`. Tampilan cetak baru memakai pola rute `routes/modul/keuangan.php` dengan middleware `can:`. Tes yang butuh pembayaran Sah memakai `DataTagihanUji::bayarUji()`. Kolom tabel baru wajib dapat diurutkan (ui 2, Urutan kolom; tambahkan tabel baru ke `UrutKolomTabelTest`). Tanggal yang dibaca pengguna ditulis `dd/mm/yyyy` (`format('d/m/Y')`), dan halaman galat sudah berbahasa Indonesia. Rencana kenaikan dibaca lewat `RencanaKenaikan`, peringatan aktivasi baru ditambah di `PeringatanAktivasi::untuk`, dan tahun berikutnya dicari lewat `TahunAjaran::berikutnya()`. Impor Excel baru membaca lewat turunan `App\Support\Impor\PembacaExcel`, menyusun template lewat `TemplateExcel`, memilih murid lewat `PilihanMuridImpor`, memeriksa lalu menyimpan lewat dua action terpisah, dan halaman keuangan menurunkan `HalamanImporSaldoAwal` (spec 3.8). Pemasangan baru dan lingkungan lain memuat data wilayah dengan `php artisan telaga:muat-wilayah` (seeder tidak memuatnya). Formulir yang butuh alamat menyisipkan `AlamatBertingkat::skema()` dan menyimpan kolom `kode_wilayah` dan `kode_pos`. Panel staf kini berkerangka inset dan berjalan dalam mode SPA: setiap tombol atau aksi baru wajib dianimasikan mengacu demo shadcn (`docs/ui-ux.md` bagian 5), aksi baris tabel dipasang lewat `App\Filament\Support\AksiBaris::pada()` dengan ikon Lucide (`lucide-*`), dan bilah atas ada di `resources/views/filament/bilah-atas.blade.php`. Halaman masuk baru memakai kerangka `components.layouts.masuk`, saringan status cepat di daftar Filament memakai tab (`getTabs()`, alamat `?tab=`), dan tombol sakelar mode di panel ada di `resources/views/filament/sakelar-mode.blade.php`. Tindakan baru dicatat lewat `CatatLog`, pengaturan dibaca lewat `App\Support\Pengaturan`, nomor berurutan diambil lewat `AmbilNomorUrut`, dan halaman panel staf baru menambah barisnya di matriks `tests/Feature/Sistem/MenuPerPeranTest.php`.
- **Catatan serah-terima:** MariaDB lokal 11.4.3 berjalan sebagai layanan Windows `MariaDB114` di port 3307 (terpisah dari XAMPP), dengan database `telaga` dan `telaga_test`. Kata sandi root hanya ada di `.env` lokal. Tabel `akun` sudah menggantikan `users` (Task 0.2). Panel staf hanya untuk akun aktif yang punya peran selain Wali. Setiap tes berdatabase sudah berisi peran bawaan (`tests/TestCase.php`), dan layanan luar dipalsukan dengan `palsukanLayananLuar()`. Login bersama di `/login` (akun contoh di README). Email lokal ditulis ke `storage/logs/laravel.log`, dan `composer dev` menjalankan pekerja antrean `penting,default`. Mode gelap memakai kunci `localStorage` `filament:theme:mode`. Aset JS Filament di `public/js/filament` dibuat oleh `composer install` (`filament:assets`). Jalankan `npm run build` sebelum membuka halaman atau menjalankan tes. `php artisan serve` di Windows kadang memotong respons HTML di sekitar 64 KB (diuji 2026-12-04, PHP 8.5.8), sehingga halaman panel tampil kosong; muat ulang halamannya. Ini sifat server bawaan PHP, bukan kode TELAGA, dan tidak terjadi di hosting. `php artisan boost:install` menimpa `CLAUDE.md` walau tanpa `--guidelines`, jadi setelah menjalankannya, pulihkan dengan `git checkout -- CLAUDE.md`.

## Cara kerja per task

### Urutan
1. Baca Titik lanjut di file ini, lalu cocokkan model dengan label task (lihat Claude Code di bawah). Jika cocok, baca hanya bagian dokumen yang dirujuk task itu.
2. Tulis spec task di `docs/spec/<nomor>-<nama>.md`, misalnya `docs/spec/3.3-pembayaran.md`, berisi Cakupan, Rancangan, dan Tes. Task Mudah dan task Gerbang tidak memakai spec. Hasilnya dicatat di file ini.
3. Spec task Sulit, atau spec yang punya pertanyaan, ditunjukkan ke pemilik projek dan disetujui sebelum coding. Spec task lain langsung dikerjakan.
4. Jika ada aturan yang kurang jelas atau bertentangan, berhenti dan tanyakan ke pemilik projek, jangan menebak. Jawabannya dicatat di tabel Keputusan spec. Jika jawabannya berupa aturan bisnis, aturan itu juga ditulis ke `docs/alur-dan-aturan.md`. Jika perlu jawaban Kepala RA, pertanyaannya ditambahkan ke `docs/pertanyaan-kepala-ra.md`, lalu bagian lain dikerjakan selama menunggu.
5. Tulis kode beserta tesnya. Jalankan tes, Pint, dan Larastan sampai bersih.
6. Isi Outcome di spec, perbarui file ini, lalu commit dan push.
7. Laporkan ke pemilik projek: apa yang dibuat, hasil tes, yang belum dicek, dan apa yang sebaiknya dicoba.

### Pemeriksaan browser oleh Gemini
Untuk menghemat kuota Claude, pemeriksaan browser yang belum dicek dan skenario uji gerbang biasanya dijalankan Gemini. Pemilik projek boleh memilih Claude sebagai penguji untuk gerbang atau cek ulang tertentu; aturan di bawah tetap berlaku.
- Di gerbang tahap, Claude menulis prompt di `docs/prompt/<nomor>-<nama>.md` (contoh: `docs/prompt/3.11-gerbang-tahap-3.md`). Isinya peran dan larangan, persiapan data, butir pemeriksaan berkode dengan harapannya, dan format laporan. Butir "Belum dicek" dari task-task tahap itu ikut dimasukkan.
- Gemini menulis laporannya di `docs/prompt/laporan-<nomor>.md`, berisi semua bug, tampilan kurang rapi, dan UX kurang nyaman yang ditemukan.
- Prompt meminta tangkapan layar seukuran layar, bukan satu halaman penuh, karena bilah atas dan bilah menu bawah portal menempel di layar. Prompt juga meminta jeda sekitar 1 detik setelah tabel dimuat atau diurutkan, karena baris tabel sengaja muncul berurutan.
- Claude membaca laporan itu, lalu memperbaiki temuannya dengan aturan Perbaikan bug.
- Setelah temuan diperbaiki, Claude menulis prompt cek ulang singkat (`docs/prompt/<nomor>-cek-ulang.md`) untuk perbaikan yang hanya dapat dipastikan di browser. Perbaikan dan cek ulang diulang sampai Gemini tidak menemukan apa-apa lagi, lalu gerbang dicentang.
- Pemilik projek dan Kepala RA tidak menguji di setiap gerbang, tetapi sekali di akhir (Task P.6), termasuk hal yang tidak dapat diuji Gemini: ponsel sungguhan, kamera, cetak kertas, Excel atau LibreOffice, dan email sungguhan (keputusan pemilik projek, 2026-12-04).

### Isi spec
Spec merujuk `docs/alur-dan-aturan.md` dan `docs/database.md`, tidak menyalinnya. Spec hanya berisi hal yang belum tertulis di sana.

```markdown
# 3.3 Pembayaran
Status: Rancangan | Disetujui | Selesai
Rujukan: alur 6; db pembayaran, pembayaran_tagihan

## Cakupan
Yang dikerjakan, dan yang sengaja tidak termasuk.

## Rancangan
File yang dibuat (model, action, halaman, route), isi halaman dan tombol,
serta keputusan teknis yang tidak ada di dokumen.

## Tes
Daftar tes: aturan bisnis, izin (boleh dan ditolak), batas data.

## Keputusan
| # | Pertanyaan | Jawaban | Tanggal |
|---|---|---|---|

## Outcome
- Hasil: yang benar-benar dibuat
- Hasil tes: perintah dan jumlah yang lulus
- Belum dicek: misalnya tampilan di iPhone
```

### Git
- Bekerja langsung di `main`, tanpa branch dan pull request. Pemeriksaan oleh pemilik projek dilakukan sekali di akhir (Task P.6).
- Satu commit untuk satu task, dibuat setelah tes lulus, lalu langsung di-push agar CI ikut memeriksa. Claude boleh commit dan push tanpa bertanya lebih dulu.
- Pesan commit: awalan berbahasa Inggris, isi berbahasa Indonesia. Contoh: `feat: 3.3 pembayaran`, `fix: sisa tagihan setelah pembatalan`, `docs: ...`, `test: ...`, `chore: ...`.
- Task yang bermasalah dibatalkan dengan `git revert` pada commit-nya.

### Perbaikan bug
Untuk bug yang ditemukan setelah task-nya selesai.
1. Tulis dulu tes yang gagal karena bug itu, lalu perbaiki sampai tes itu lulus bersama semua tes lain, Pint, dan Larastan.
2. Jika bug berasal dari aturan dokumen yang keliru atau kurang, dokumennya ikut diperbaiki setelah ditanyakan ke pemilik projek.
3. Satu commit `fix: ...` untuk satu bug, lalu push. Progress tidak berubah.

### Claude Code
- Satu sesi untuk satu task. Setelah task selesai, jalankan `/clear`, lalu ketik "lanjut task".
- Paket langganan Claude Pro, sehingga kuota terbatas. Setiap task diberi label model dan effort:

  | Label | Dipakai untuk |
  |---|---|
  | Opus high | Task Sulit yang menyangkut uang, izin, atau keutuhan data: 1.1, 1.3, 2.6, 3.3, 3.5, 3.7, 4.3, 4.5, 7.4, 7.6, 10.1 |
  | Sonnet high | Task Sedang dan task Sulit lainnya, yang berisi aturan bisnis dan tes |
  | Sonnet medium | Task Mudah dan sebagian besar gerbang tahap |

- Model dan effort diganti dengan `/model`. Jika Sonnet tidak dapat memecahkan masalah setelah dua kali mencoba, Claude menyarankan pindah ke Opus high untuk masalah itu saja.
- **Pemeriksaan di awal task:** sebelum mengerjakan task, Claude mencocokkan model yang sedang dipakai dengan label task. Jika modelnya tidak sesuai, Claude berhenti tanpa mengubah apa pun dan meminta pemilik projek mengganti model dan effort lebih dulu. Claude tidak selalu dapat melihat effort yang sedang dipakai, sehingga Claude menyebutkan effort yang dibutuhkan agar pemilik projek memastikannya.
- Laravel Boost dipasang sebagai paket pengembangan (Task 0.1), agar Claude membaca dokumentasi Laravel, Livewire, dan Filament sesuai versi yang terpasang.

### Tanda dan pembaruan
- `[ ]` belum dikerjakan · `[~]` terhenti di tengah, kondisinya dicatat · `[✓] ✅` selesai.
- Bobot: `[Mudah]` = 1, `[Sedang]` = 2, `[Sulit]` = 3. Progress = bobot task selesai ÷ bobot semua task × 100%. Task yang dibatalkan atau digabung tidak dihitung.
- Task baru dicentang jika tes yang relevan sudah dijalankan dan lulus. Jika tes tidak dapat dijalankan, hal itu dicatat apa adanya.
- File ini diperbarui setiap satu task selesai, sebelum melapor ke pemilik projek: centang task, catat file yang dibuat atau diubah di bawahnya, hitung ulang Progress, dan isi Titik lanjut. Contoh:
  ```markdown
  - [✓] ✅ Task 1.2 - Log aktivitas `[Sedang]` (Selesai)
    - Membuat `app/Models/Sistem/LogAktivitas.php`
  ```
- Jika sesi akan berhenti, task yang sedang dikerjakan diselesaikan atau dikembalikan ke keadaan stabil, lalu Titik lanjut diperbarui.
- Rujukan ditulis singkat: `alur 6` berarti bagian 6 `docs/alur-dan-aturan.md`, `arsi` berarti `docs/arsitektur.md`, `ui` berarti `docs/ui-ux.md`, dan `db` berarti `docs/database.md`.

## Target dan urutan
- Semua tahap dikerjakan dan diuji di komputer pengembang. Hosting dan domain baru dipakai saat pemasangan, setelah tahap 0–11 siap.
- Target: tahap 0–10 siap pertengahan Januari 2027, lalu sistem dipakai pada Januari 2027.
- Tanggal mulai keuangan tetap 1 Januari 2027 (lihat `docs/prd.md`). Transaksi sejak tanggal itu sampai sistem dipakai diketik susulan (alur 7).
- Urutan tahap sekaligus urutan prioritas. Jika sampai akhir Januari 2027 belum semua tahap siap, pemilik projek memutuskan apakah hosting dibeli dengan tahap yang sudah siap.
- Kode dikerjakan Claude Code. Skenario uji setiap gerbang tahap dijalankan Gemini atau Claude (lihat Pemeriksaan browser oleh Gemini). Pemilik projek dan Kepala RA menguji sekali di akhir (Task P.6).

Tenggat dari kalender sekolah:

| Kebutuhan | Tenggat |
|---|---|
| Tagihan, pembayaran, kas, dan tabungan dipakai bersamaan, karena saldo awalnya per tanggal yang sama | Januari 2027 |
| Pendaftar PPDB 2027/2028 berformulir kertas mengisi data lewat pendaftaran peralihan (alur 5) | Januari–Februari 2027 |
| Rapor semester 2 dibagikan akhir Juni 2027, dan diisi guru selama Mei–Juni | 1 Mei 2027 |
| PPDB 2028/2029 dibuka, bersama info PPDB di landing page | Oktober 2027 |

## Kriteria selesai umum
Berlaku untuk setiap gerbang tahap:
1. Semua aturan di bagian rujukan tahap itu sudah dikerjakan. Aturan yang belum dikerjakan dicatat dan disetujui pemilik projek.
2. Tes wajib (arsi 2) lulus di CI, serta Pint dan Larastan bersih.
3. Gemini atau Claude menjalankan skenario uji tahap itu di lokal dengan data contoh, dan cek ulangnya tidak menemukan apa-apa lagi.
4. Setiap halaman terbuka tanpa error di ponsel dan laptop, dalam mode terang dan gelap.
5. Dokumen diperbarui jika ada aturan yang berubah saat coding.

---

## Tahap 0 — Persiapan lokal

- [✓] ✅ Task 0.1 - Pasang Laravel 13, Livewire 4, Filament 5, dan Tailwind 4 dengan MariaDB lokal `[Sedang]` · Rujukan: arsi 1 · Model: Sonnet high
  - Selesai bila: aplikasi berjalan di lokal, build Vite berhasil, versi PHP dikunci di `config.platform.php`, dukungan Filament 5 untuk Laravel 13 dipastikan dari Composer, dan Laravel Boost terpasang sebagai paket pengembangan tanpa menimpa isi `CLAUDE.md` yang sudah ada.
  - Terpasang: Laravel 13.45.0, Livewire 4.4.10, Filament 5.12.4, Boost 2.11.1, Tailwind 4 dengan Vite 8. `composer.json`: `require.php` `^8.4`, `config.platform.php` `8.4.28` (hosting belum dipilih; 8.4.28 memenuhi syarat 8.4 dan 8.5).
  - Mengubah: `.env.example`, `.gitignore` (`/.codex`), `phpunit.xml` (tes memakai MariaDB `telaga_test`).
  - Menambah: skeleton Laravel (`app/`, `config/`, `routes/`, `resources/`, `tests/`, dst.), `composer.json`, `package.json`, `vite.config.js`. Boost menulis `.mcp.json`, `.agents/`, `.claude/skills`, `boost.json`, semuanya di-ignore git.
  - Di luar repo: `C:\xampp\phpMyAdmin\config.inc.php` ditambah server "MariaDB TELAGA (3307)".
  - Hasil: `php artisan test` 2 lulus, Pint bersih, `npm run build` berhasil, `php artisan serve` menjawab HTTP 200. Panel Filament belum dibuat (Task 0.4). Larastan dipasang di Task 0.3.
- [✓] ✅ Task 0.2 - Konvensi dasar: tabel `akun` pengganti `users`, zona waktu Asia/Jakarta, bahasa Indonesia, susunan folder per modul `[Sedang]` · Rujukan: arsi 2, db Konvensi · Model: Sonnet high
  - Selesai bila: login bawaan berjalan dengan tabel `akun`, dan susunan folder sesuai arsi 2.
  - Spec: `docs/spec/0.2-konvensi-dasar.md`. Laravel 13 tidak membawa halaman login, jadi login dites lewat guard `web` (`Auth::attempt`). Halaman login dibuat di 0.4 (panel Filament) dan 1.3.
  - Mengubah: `database/migrations/..._create_akun_table.php` (ganti `create_users_table`), `config/auth.php` (provider dan broker `akun`), `config/app.php` (zona waktu, bahasa), `.env.example`, `routes/web.php`, `database/seeders/DatabaseSeeder.php`.
  - Menambah: `app/Models/Sistem/Akun.php`, `database/factories/Sistem/AkunFactory.php`, `lang/id/*`, folder 9 modul (`.gitkeep`), `routes/modul/`, `tests/Feature/Sistem/AkunTest.php`, `tests/Feature/KonvensiDasarTest.php`. Menghapus `User` dan `UserFactory`.
  - Hasil: `php artisan test` 17 lulus, Pint bersih.
- [✓] ✅ Task 0.3 - CI GitHub: tes dengan MariaDB, Pint, Larastan, `composer audit`, Dependabot `[Sedang]` · Rujukan: arsi 2, 4 · Model: Sonnet high
  - Selesai bila: setiap push ke `main` menjalankan semuanya, dan hasilnya hijau.
  - Spec: `docs/spec/0.3-ci-github.md`. Perintah lokal dan CI sama: `composer ci:check` (Pint, Larastan level 6, `composer audit`, tes). Script lain: `composer lint`, `format`, `analyse`.
  - Mengubah: `.github/workflows/tests.yml`, `.github/dependabot.yml`, `composer.json` (script dan `larastan/larastan` dev). Menambah: `phpstan.neon.dist`. Menghapus: `tests/Unit/ExampleTest.php`.
  - Hasil: run GitHub Actions hijau.
- [✓] ✅ Task 0.4 - Gaya visual dan kerangka tampilan: warna, huruf, mode gelap, tema Filament, kerangka panel staf, portal wali, dan halaman publik `[Sedang]` · Rujukan: ui 1–5 · Model: Sonnet high
  - Selesai bila: ketiga kerangka terbuka di ponsel dan laptop dalam mode terang dan gelap.
  - Spec: `docs/spec/0.4-gaya-visual-dan-kerangka.md`. Panel staf di `/staf`, portal wali di `/portal`, landing sementara di `/`.
  - Menambah: `resources/css/telaga/token.css`, `resources/css/filament/staf/theme.css`, `app/Providers/Filament/StafPanelProvider.php`, `app/Filament/Pages/Beranda/Beranda.php`, `resources/views/components/` (layout dasar, publik, portal, sakelar mode gelap, navigasi bawah, logo), `resources/views/portal/`, `resources/views/beranda/`, `routes/modul/beranda.php`, `tests/Feature/Beranda/KerangkaTampilanTest.php`.
  - Mengubah: `resources/css/app.css`, `vite.config.js` (huruf Bunny diganti paket npm lokal), `bootstrap/app.php`, `app/Models/Sistem/Akun.php` (`FilamentUser`), `composer.json` (publikasi aset Filament), `.gitignore`. Menghapus `welcome.blade.php`.
  - Hasil: `composer ci:check` bersih, 29 tes lulus. Dicek di browser terang dan gelap. Belum dicek di ponsel sungguhan.
- [✓] ✅ Task 0.5 - Komponen buatan sendiri untuk portal wali dan halaman publik `[Sedang]` · Rujukan: ui 4, 10 · Model: Sonnet high
  - Selesai bila: semua komponen di ui 10 tersedia, termasuk keadaan memuat, kosong, dan galat.
  - Spec: `docs/spec/0.5-komponen-buatan-sendiri.md`. Contoh semua komponen ada di `/komponen` (hanya selain di produksi).
  - Menambah: komponen Blade di `resources/views/components/` (tombol, isian, pilihan, nominal, unggah berkas, label status, kartu, kartu lengkung, daftar baris, dialog, toast, lonceng notifikasi, pemilih anak, tanya jawab, keadaan kosong, galat, dan memuat, serta empat komponen landing), `resources/views/beranda/komponen.blade.php`, `tests/Feature/Beranda/KomponenTest.php`.
  - Mengubah: `resources/css/telaga/token.css` dan `resources/css/app.css` (warna status, galeri), layout dasar (toast), `routes/modul/beranda.php`.
  - Hasil: `composer ci:check` bersih, 55 tes lulus. Dicek di browser terang dan gelap. Belum dicoba dengan komponen Livewire sungguhan.
- [✓] ✅ Task 0.6 - Petunjuk menjalankan proyek di lokal dan seeder data contoh dasar `[Mudah]` · Model: Sonnet medium
  - Selesai bila: proyek dapat dijalankan dari awal hanya dengan mengikuti petunjuk.
  - Akun contoh untuk setiap peran belum dibuat di sini, karena tabel peran baru ada di Task 1.1.
  - Mengubah: `README.md` (bagian Menjalankan di lokal), `database/seeders/DatabaseSeeder.php` (menolak berjalan di produksi, isi data contoh menyusul per modul). Menambah: `tests/Feature/SeederTest.php`.
  - Hasil: `composer ci:check` bersih, 57 tes lulus.
- [✓] ✅ Task 0.7 - Gerbang tahap 0 `[Mudah]` · Model: Sonnet medium
  - Selesai bila: aplikasi kosong berjalan, CI hijau, dan pemilik projek melihat kerangka tampilan.
  - Hasil: CI hijau, pemilik projek sudah melihat kerangka tampilan dan menyetujuinya (2026-12-02).

## Tahap 1 — Dasar sistem

- [✓] ✅ Task 1.1 - Akun, peran, izin, batas data, dan Policy `[Sulit]` · Rujukan: alur 1, db · Model: Opus high
  - Selesai bila: izin bawaan per peran terpasang, peran terkunci tidak dapat diubah, dan setiap izin dites untuk peran yang boleh dan yang ditolak.
  - Termasuk: seeder data contoh membuat satu akun untuk setiap peran bawaan, agar hak akses antarperan dapat dicoba langsung. Penugasan wali kelas dan guru pendamping, serta wali dengan dua anak, ditambahkan ke data contoh saat tabelnya dibuat di tahap 2.
  - Spec: `docs/spec/1.1-akun-peran-izin.md`. Mengatur peran, izin, dan peran akun khusus Admin (alur 1 diperbarui). Daftar kelas yang ditugaskan untuk izin lingkup kelas dibuat di 1.7.
  - Menambah: migrasi `create_peran_tables`, `app/Enums/Sistem/` (`Izin`, `PeranBawaan`, `LingkupData`), `app/Models/Sistem/` (`Peran`, `PeranIzin`), `app/Actions/Sistem/` (`PasangPeranBawaan`, `SimpanPeran`, `HapusPeran`, `AturPeranAkun`, `AturanIsianAkun`), `app/Policies/Sistem/PeranPolicy.php`, `app/Console/Commands/BuatAdmin.php`, `database/seeders/` (`PeranBawaanSeeder`, `AkunContohSeeder`), tes di `tests/Feature/Sistem/` (`IzinPeranTest`, `PeranBawaanTest`, `LingkupIzinTest`, `PeranTest`, `PeranAkunTest`, `AksesPanelTest`, `BuatAdminTest`).
  - Mengubah: `Akun` (peran, izin, `canAccessPanel`), `AkunFactory` (`berperan()`), `AppServiceProvider` (Gate per izin), `DatabaseSeeder`, `tests/TestCase.php` (peran bawaan di setiap tes, pemalsu layanan luar), `README.md`, alur 1, arsi 9.
  - Hasil: `composer ci:check` bersih, 116 tes lulus.
- [✓] ✅ Task 1.2 - Log aktivitas `[Sedang]` · Rujukan: alur 2 · Model: Sonnet high
  - Selesai bila: perubahan yang wajib dicatat masuk log, dan log tidak dapat diubah dari aplikasi.
  - Dikerjakan setelah 1.1 dan 1.3. Tindakan dari kedua task itu sudah disambungkan ke log (daftar lengkap di spec).
  - Spec: `docs/spec/1.2-log-aktivitas.md`. Task berikutnya yang menulis log memanggil `App\Actions\Sistem\CatatLog` di dalam transaksi action-nya dan menambah kode aksi baru ke `AksiLog` jika perlu labelnya.
  - Menambah: migrasi `create_log_aktivitas_table`, `app/Enums/Sistem/AksiLog.php`, `app/Models/Sistem/LogAktivitas.php` (tidak dapat diubah atau dihapus), `app/Actions/Sistem/CatatLog.php`, `app/Listeners/Sistem/CatatLogMasuk.php` (login, logout, login gagal), `app/Policies/Sistem/LogAktivitasPolicy.php`, `app/Filament/Resources/Sistem/LogAktivitas/` (halaman Log aktivitas, hanya baca), tes di `tests/Feature/Sistem/` (`CatatLogTest`, `LogTindakanTest`, `LogAktivitasHalamanTest`).
  - Mengubah: `SimpanPeran`, `HapusPeran`, `AturPeranAkun`, `KirimTautanAktivasi`, `KirimTautanAktivasiUlang`, `AktifkanAkun`, `AturUlangKataSandi`, `GantiKataSandi`, `MintaGantiEmail`, `KonfirmasiGantiEmail`, `GantiUsername`, `KeluarDariPerangkatLain`, `BuatAdmin` (semuanya kini mencatat log).
  - Hasil: `composer ci:check` bersih, 254 tes lulus.
- [✓] ✅ Task 1.3 - Login dengan email atau username, aktivasi, lupa kata sandi, ganti email, sesi, batas percobaan `[Sulit]` · Rujukan: alur 3, arsi 4 · Model: Opus high
  - Selesai bila: semua alur di alur 3 berjalan, dan masa berlaku tautan serta batas percobaan sesuai arsi 4.
  - Termasuk: satu halaman login bersama di `/login` untuk staf dan wali (ui 1), dengan tombol Masuk di landing mengarah ke sana. Login Filament sementara di `/staf/login` dan `/portal/login` dihapus atau dialihkan ke `/login`.
  - Spec: `docs/spec/1.3-login-dan-akun.md`. Isi email lupa kata sandi per status akun diputuskan pemilik projek (alur 3 diperbarui). Dikerjakan sebelum 1.2; pencatatan log dititipkan ke 1.2. Halaman Akun portal (2.7) dan tombol kirim ulang atau salin tautan (1.8, 2.4) memakai action dari task ini.
  - Menambah: migrasi `create_token_akun_table`, `JenisToken`, `TokenAkun`, `app/Actions/Sistem/` (`MasukAkun`, `BatasFormulirEmail`, `BuatTautanAktivasi`, `KirimTautanAktivasi`, `KirimTautanAktivasiUlang`, `AktifkanAkun`, `MintaAturUlangKataSandi`, `AturUlangKataSandi`, `GantiKataSandi`, `GantiUsername`, `MintaGantiEmail`, `KonfirmasiGantiEmail`, `KeluarDariPerangkatLain`), `app/Notifications/Sistem/` (4 email), `app/Livewire/Sistem/` (5 halaman) dan view-nya, `app/Filament/Pages/Sistem/Profil.php`, `app/Rules/Turnstile.php`, `x-turnstile`, `app/Http/` (`SesiAkun`, `Middleware/PastikanAkunAktif`, `Controllers/Sistem/KeluarController`, `Responses/KeluarFilament`), `app/Console/Commands/HapusTautanKedaluwarsa.php`, `routes/modul/sistem.php`, tes di `tests/Feature/Sistem/` (`LoginTest`, `BatasPercobaanTest`, `AktivasiTest`, `LupaKataSandiTest`, `GantiEmailTest`, `ProfilTest`, `SesiTest`).
  - Mengubah: `Akun`, `AkunFactory`, `StafPanelProvider` (tanpa login Filament, menu Profil dan Portal wali), `bootstrap/app.php`, `AppServiceProvider`, `routes/console.php`, `routes/modul/beranda.php`, layout publik dan portal, `config/services.php`, `.env.example`, `phpunit.xml`, `README.md`, `KerangkaTampilanTest`, alur 3.
  - Tambahan setelah selesai: username wajib dan dibuat otomatis dari email (`UsernameAkun`, migrasi `wajibkan_username_akun`), cek username langsung di aktivasi dan Profil, serta validasi isian di peramban berbahasa Indonesia (`resources/js/validasi.js`, `x-isian` dengan `x-isian.nik` dan `x-isian.no-hp`, `ValidasiPeramban` untuk Filament). Aturannya ada di bagian 4 `docs/ui-ux.md`.
  - Hasil: `composer ci:check` bersih, 211 tes lulus. Belum dicek di ponsel.
- [✓] ✅ Task 1.4 - Pengaturan sekolah dan nomor urut `[Sedang]` · Rujukan: db Nomor urut, db pengaturan · Model: Sonnet high
  - Selesai bila: identitas sekolah tampil dari pengaturan, dan nomor urut tidak ganda saat diminta bersamaan.
  - Spec: `docs/spec/1.4-pengaturan-dan-nomor-urut.md`. Task yang membutuhkan pengaturan membaca lewat `App\Support\Pengaturan` (`ambil(KunciPengaturan::...)`), dan menambah isiannya ke halaman Pengaturan. Task yang membutuhkan nomor berurutan memanggil `App\Actions\Sistem\AmbilNomorUrut` di dalam transaksi action-nya.
  - Menambah: migrasi `create_pengaturan_dan_nomor_urut_tables`, `KunciPengaturan` (40 kunci beserta bawaan dan aturan isian), model `Pengaturan` dan `NomorUrut`, `app/Support/Pengaturan.php` (pembaca dengan cache), `SimpanPengaturan` (izin, validasi, log per kunci, hapus cache, hapus logo lama setelah transaksi), `AmbilNomorUrut` (baris dikunci), halaman `app/Filament/Pages/Sistem/Pengaturan.php` (identitas dan kontak sekolah, logo PNG atau JPG paling besar 1 MB di disk publik), `PengaturanContohSeeder`, tes `PengaturanTest`, `NomorUrutTest`, `NomorUrutBersamaanTest` (dua koneksi database).
  - Mengubah: `AppServiceProvider` (pembaca dibagikan ke semua tampilan sebagai `$pengaturan`), `StafPanelProvider` (nama dan logo merek dari pengaturan), layout dasar, publik, portal, beranda staf, komponen `x-logo`, `DatabaseSeeder`.
  - Belum ada isiannya di halaman Pengaturan: pengaturan PPDB, SPP, kas, rapor, jam kerja, nomor surat, dan situs web (kuncinya sudah ada). Pilihan `kode_wilayah_sekolah` sudah ada (Task 2.1). Akun penanda tangan dan akun kas menunggu data yang dirujuk.
  - Hasil: `composer ci:check` bersih, 298 tes lulus.
- [✓] ✅ Task 1.5 - Email, antrean penting dan massal, daftar email gagal, tugas terjadwal dasar `[Sedang]` · Rujukan: arsi 3 · Model: Sonnet high
  - Selesai bila: email terkirim lewat antrean, batas harian berlaku, dan Admin dapat mengirim ulang email gagal.
  - Spec: `docs/spec/1.5-email-antrean-dan-tugas-terjadwal.md`. Email baru memakai trait `EmailPenting` atau `EmailMassal` (di `app/Notifications/Sistem/Concerns/`), memanggil `sebagaiEmailPenting()` atau `sebagaiEmailMassal()` di konstruktor, dan mendefinisikan `labelJenis()` untuk daftar email gagal. Contohnya ada di `tests/Support/`.
  - Menambah: trait `EmailPenting` dan `EmailMassal`, `App\Support\JatahEmailMassal` (jatah harian di cache, kelebihan ditunda ke pukul 00.05 hari berikutnya yang masih punya jatah), pengaturan `batas_email_massal_harian` (bawaan 170), model `EmailGagal` (tabel `failed_jobs`, hanya email), `EmailGagalPolicy`, `KirimUlangEmailGagal` (`queue:retry` di dalam transaksi, dicatat di log), `EmailGagalResource` (halaman Email gagal), mailer `mailjet` dan `hosting` dengan `failover` di `config/mail.php`, contoh `.env`, penjadwal `queue:work` setiap menit di `routes/console.php`, tes `EmailAntreanTest` dan `EmailGagalTest`.
  - Mengubah: keempat notifikasi akun (antrean penting, tiga percobaan, jeda 1 menit, 10 menit, 1 jam, nama aplikasi dari pengaturan), `AksiLog`, `KunciPengaturan`, `docs/database.md` (kunci pengaturan baru), `composer dev` (antrean `penting,massal,default`).
  - Diserahkan ke Task 1.6: notifikasi di sistem untuk Admin saat email tetap gagal (tabel notifikasi baru dibuat di sana). Bisa memakai event `Illuminate\Queue\Events\JobFailed` untuk pekerjaan `SendQueuedNotifications`. Task P.3: memasang cron `* * * * * php artisan schedule:run` di hosting dan mengisi kunci Mailjet di `.env` server.
  - Hasil: `composer ci:check` bersih, 339 tes lulus. Belum dicek: pengiriman nyata lewat Mailjet dan email hosting, dan tampilan halaman Email gagal di browser.
- [✓] ✅ Task 1.6 - Notifikasi di sistem `[Sedang]` · Rujukan: alur 12 · Model: Sonnet high
  - Selesai bila: lonceng, daftar notifikasi, tanda dibaca, dan penghapusan setelah 12 bulan berjalan.
  - Spec: `docs/spec/1.6-notifikasi-di-sistem.md`. Notifikasi baru di task modul: turunkan `App\Notifications\Sistem\NotifikasiSistem` (isi `judul()`, `pesan()`, `url()`, dan `punyaEmail()` true jika kolom Email di tabel kejadian alur 12 "Ya"), lalu kirim ke `App\Support\PenerimaNotifikasi` (`admin()`, `pemegangIzin()`) atau ke akun wali yang dituju. Contohnya `tests/Support/NotifikasiUji.php`.
  - Menambah: migrasi `create_notifications_table`, `NotifikasiSistem`, `EmailTetapGagal`, `PenerimaNotifikasi`, `PekerjaanEmail`, `KelolaNotifikasiAkun`, Livewire `LoncengNotifikasi` dan `DaftarNotifikasi` (beserta tampilannya), halaman Filament `Notifikasi` dan rute portal `/portal/notifikasi`, listener `NotifikasiEmailTetapGagal`, perintah `telaga:hapus-notifikasi-lama` (harian), tes `NotifikasiTest`, `NotifikasiHalamanTest`, `NotifikasiLamaDanGagalTest`.
  - Mengubah: `EmailGagal` (membaca isi lewat `PekerjaanEmail`), komponen `x-lonceng-notifikasi` (notifikasi berisi `id` dibuka lewat Livewire), layout portal, `StafPanelProvider` (lonceng di bilah atas), `routes/console.php`, `docs/database.md`.
  - Hasil: `composer ci:check` bersih, 387 tes lulus. Belum dicek di browser: lonceng di panel staf (terang, gelap, ponsel) dan penyegaran otomatis 60 detik.
- [✓] ✅ Task 1.7 - Tahun ajaran, tingkat, kelas, penugasan guru `[Sedang]` · Rujukan: alur 4 · Model: Sonnet high
  - Selesai bila: status tahun ajaran dan penugasan guru mengikuti alur 4.
  - Spec: `docs/spec/1.7-tahun-ajaran-kelas-penugasan-guru.md`. Task berikutnya memakai `Kelas::diampuOleh($akun, $tanggal, $hanyaWaliKelas)` dan `Kelas::pernahDiampuOleh($akun)` untuk batas data "kelas sendiri", `TahunAjaran::aktif()` dan `terkunci()` untuk tahun berjalan dan penguncian, serta menambah peringatan aktivasi di `App\Actions\Kesiswaan\PeringatanAktivasi` (murid aktif belum ditempatkan, Calon yang dibatalkan, rapor belum terbit) dan syarat hapus kelas di `Kelas::punyaRiwayat()` (penempatan murid). Pembantu tes data akademik: `tests/Support/DataAkademikUji.php`. Pasang data bawaan di produksi dengan `DataBawaanSeeder`.
  - Menambah: migrasi `create_tahun_ajaran_dan_kelas_tables`, enum `StatusTahunAjaran`, `JenisSemester`, `JenisPenugasan`, model `TahunAjaran`, `Semester`, `Tingkat`, `Kelas`, `PenugasanGuru`, action `SimpanTahunAjaran`, `UsulanTahunAjaranBerikutnya`, `SalinStrukturKelas`, `PeringatanAktivasi`, `AktifkanTahunAjaran`, `HapusTahunAjaran`, `SimpanKelas`, `HapusKelas`, `SimpanPenugasanGuru`, `HapusPenugasanGuru` (di `app/Actions/Kesiswaan`), policy `TahunAjaranPolicy`, `KelasPolicy`, `PenugasanGuruPolicy`, cluster `TahunAjaranDanKelas` dengan tiga resource (Tahun ajaran, Kelas, Penugasan guru), `JalankanAksi`, seeder `TingkatBawaanSeeder`, `DataBawaanSeeder`, `TahunAjaranContohSeeder`, tes `TahunAjaranTest`, `KelasTest`, `PenugasanGuruTest`, `AkademikHalamanTest`.
  - Mengubah: `AksiLog` (kode `tahun_ajaran.aktifkan`), `StafPanelProvider` (menemukan cluster), `DatabaseSeeder`, `tests/TestCase.php` (tingkat ikut terpasang), `docs/arsitektur.md` (langkah pemasangan), `docs/database.md` (`semester.jenis` menjadi `VARCHAR(6)`, karena `ganjil` enam huruf).
  - Hasil: `composer ci:check` bersih, 483 tes lulus. Belum dicek di browser: tiga halaman beserta jendela isian, dialog Aktifkan (peringatan), dan tombol "Buat tahun ajaran berikutnya" (terang, gelap, ponsel). Aktivasi dua tahun yang berjalan bersamaan dijaga kunci baris, tetapi belum dites dengan dua koneksi.
- [✓] ✅ Task 1.8 - Akun staf, halaman peran dan izin, menu per peran, kerangka beranda `[Sedang]` · Rujukan: alur 1, ui 6–7 · Model: Sonnet high
  - Selesai bila: menu yang tampil sesuai izin, dan halaman tanpa izin ditolak walaupun URL diketik langsung.
  - Spec: `docs/spec/1.8-akun-staf-peran-menu-beranda.md`. Beranda peran lain: buat kelas penyedia turunan `App\Support\Beranda\PenyediaBeranda` (contohnya `BerandaAdmin`) lalu daftarkan di `SusunBeranda::PENYEDIA`. Halaman panel staf baru: tambahkan barisnya di `MenuPerPeranTest::halaman()`, dan tentukan urutan menunya lewat `navigationGroup` dan `navigationSort` (kelompok diatur di `StafPanelProvider`). Profil pegawai (NIP, jabatan, wajib absen) ditambahkan di task absensi pegawai, dan akun wali di Task 2.4.
  - Menambah: policy `AkunPolicy`, action `BuatAkunStaf`, `UbahAkunStaf`, `NonaktifkanAkunStaf`, `AktifkanKembaliAkunStaf`, `KirimUlangTautanAktivasiStaf`, `SalinTautanAktivasiStaf` (di `app/Actions/Sistem`), `SusunBeranda`, `ButirBeranda`, `BagianBeranda`, `PenyediaBeranda`, `BerandaAdmin`, resource `AkunStafResource` dan `PeranResource` (halaman `ManageAkunStaf`, `ManagePeran`), tes `AkunStafTest`, `AkunStafHalamanTest`, `PeranHalamanTest`, `MenuPerPeranTest`, `BerandaTest`.
  - Mengubah: `Akun` (`scopeStaf`), `Peran` (`adaAkunAktifSelain`), `AturPeranAkun`, `KirimTautanAktivasi` (mencatat pelaku), `AksiLog` (nonaktifkan, aktifkan kembali, salin tautan), halaman Beranda beserta tampilannya, urutan menu Pengaturan, Log aktivitas, dan Email gagal, `StafPanelProvider` (urutan kelompok menu), `JalankanAksi` (judul pemberitahuan "Tidak dapat diproses"), formulir tahun ajaran dan kelas (validasi peramban).
  - Hasil: `composer ci:check` bersih, 584 tes lulus. Belum dicek di browser: halaman Akun staf, Peran dan izin, beranda Admin, dan urutan menu (terang, gelap, ponsel); tombol "Salin tautan"; pengiriman nyata email aktivasi lewat Mailjet.
- [✓] ✅ Task 1.9 - Gerbang tahap 1 `[Mudah]` · Model: Sonnet medium
  - Skenario uji: Admin membuat akun staf, staf mengaktifkannya lewat email lalu login dengan username, lupa kata sandi berjalan, peran tanpa izin ditolak, serta tahun ajaran, kelas, dan penugasan guru dibuat dan tercatat di log.
  - Hasil: CI hijau (584 tes), Pint dan Larastan bersih. Pemilik projek sudah menjalankan semua skenario uji di lokal (2026-12-03). Tes flaky pembagian halaman notifikasi (1.6) diperbaiki di commit terpisah.
- [✓] ✅ Task 1.10 - Gaya dan animasi panel staf dan halaman masuk `[Sedang]` · Rujukan: ui 2–6, 8 · Model: Sonnet high
  - Selesai bila: panel staf dan halaman masuk tampil dan bergerak seperti rancangan yang disetujui, mode terang dan gelap berjalan, dan semua tes tetap lulus.
  - Acuan: artefak rancangan `https://claude.ai/artifact/KXm7E8uVkYvF76EJbS3Ye2` (sudah disetujui pemilik projek 2026-12-03). Demo shadcn dashboard dan feralui.dev/gradients hanya acuan gaya, tanpa menyalin kode atau aset.
  - Keputusan pemilik projek: palet krem dan hijau TELAGA tetap. Sidebar tetap berlabel, bisa diciutkan ke ikon, dan tooltip muncul saat di-hover atau difokus. Jendela mengambang tetap untuk tambah, ubah, dan lihat data yang sedikit. Landing page tetap di Task 9.2 dan portal wali tidak diubah.
  - Cakupan: (1) tema CSS panel staf yang lebih minimalis (garis tipis, jarak lega, huruf, bayangan) dengan token warna yang sama; (2) animasi dasar: halaman memudar masuk, baris tabel muncul berurutan dan hover baris, jendela mengambang masuk dan keluar, hover tombol dan menu, ikon menu digambar ulang saat hover (hanya ikon varian garis); (3) transisi ganti mode terang dan gelap berbentuk lingkaran membesar dari tombol (View Transitions API, cadangan tanpa animasi); (4) sidebar yang bisa diciutkan dengan tooltip, laci di ponsel; (5) bilah atas (tombol sidebar, sakelar mode, lonceng, avatar) dan judul halaman dalam kartu dengan breadcrumb; (6) sub-halaman kelompok (Tahun Ajaran, Kelas, Penugasan Guru) menjadi tab di bawah judul, bukan sidebar kedua, supaya tabel melebar penuh; (7) tab saringan cepat di tabel Akun Staf (Semua, Aktif, Belum aktif, Nonaktif); (8) halaman masuk dan sejenisnya (Masuk, Lupa Kata Sandi, Buat Kata Sandi Baru, Aktivasi Akun, Konfirmasi Email) berlatar gradien WebGL yang mengalir, bereaksi pada kursor dan klik, dengan cadangan gradien CSS bila WebGL tidak ada; (9) semua animasi dimatikan atau dikurangi saat pengguna memilih "kurangi gerakan"; (10) bagian 2, 5, 6, dan 8 `docs/ui-ux.md` disesuaikan, dan tes yang mencocokkan teks atau struktur ikut diperbarui.
  - Tidak termasuk: kotak cari global di bilah atas (fitur baru, dibahas dulu), grafik dan kartu angka di beranda (menyentuh `docs/prd.md`), halaman pendaftaran calon wali (Task 4.2, memakai latar yang sama), landing page (Task 9.2).
  - Catatan: Task 1.9 sudah lulus sebelum task ini ditambahkan. Pemilik projek memeriksa tampilan baru di browser (ponsel dan laptop, terang dan gelap) setelah task ini selesai.
  - Spec: `docs/spec/1.10-gaya-dan-animasi.md`.
  - Menambah: `resources/css/telaga/gerak.css` (animasi bersama dan "kurangi gerakan"), `resources/css/telaga/tailwind.css` (token Tailwind bersama, dipindah dari `app.css` agar panel staf ikut memakainya), `resources/js/tema.js` (transisi lingkaran ganti mode), `resources/js/gradien.js` (latar WebGL), `resources/views/components/layouts/masuk.blade.php`, `resources/views/filament/sakelar-mode.blade.php`, tes `TampilanMasukDanPanelTest`.
  - Mengubah: tema panel `resources/css/filament/staf/theme.css`, `StafPanelProvider` (sakelar mode menggantikan tiga pilihan di menu akun, breadcrumb berjenjang, sub-halaman di atas), `ManageAkunStaf` (tab saringan) dan `AkunStafResource` (saringan status dihapus), `BerandaAdmin` (tautan ke tab), lima halaman Livewire masuk dan sejenisnya, `x-sakelar-mode-gelap`, `vite.config.js`, `docs/ui-ux.md` bagian 2, 5, 6, 8. Memperbaiki komentar ganda di `app.css` yang membuat aturan "kurangi gerakan" tidak terbaca.
  - Hasil: Pint dan Larastan bersih, 593 tes lulus. Dicek di browser lokal (laptop): halaman masuk berlatar WebGL, Akun Staf dengan tab saringan, sub-halaman Tahun Ajaran dan Kelas bertab, sidebar terbuka dan diciutkan, jendela Tambah Akun Staf, mode terang dan gelap. Belum dicek: tampilan ponsel (laci sidebar, halaman masuk), animasi gambar ulang ikon dan transisi lingkaran dengan mata, setelan "kurangi gerakan", dan halaman lain dengan tema baru (Peran dan Izin, Pengaturan, Log Aktivitas, Email Gagal, Beranda, Profil, Notifikasi).
- [✓] ✅ Task 1.11 - Meniru template shadcn dashboard di panel staf `[Sedang]` · Rujukan: ui 2, 5, 6 · Model: Sonnet high
  - Selesai bila: panel staf berkerangka inset, ikon Lucide, kolom aksi berjudul dan beranimasi, navigasi tanpa muat ulang dengan bilah progres, dan semua tes lulus.
  - Acuan: `https://demos.shadcndashboard.dev/` (diukur langsung). Hanya gaya dan gerak yang ditiru, tanpa menyalin kode atau aset. Keputusan 1.10 tetap berlaku (palet TELAGA, jendela mengambang, tanpa kotak cari global, tanpa grafik).
  - Keputusan pemilik projek: kerjakan bagian A (ukuran, ikon, aksi), B (SPA, progres, gerak halaman), dan C (kerangka inset). Aksi baris masuk menu tiga titik bila lebih dari 3 aksi, atau tabel lebar (6 kolom tampil atau lebih) dengan lebih dari satu aksi. Lucide hanya untuk panel staf; bila portal wali tampil jelek, seluruh portal beralih ke gaya panel staf. Setiap tombol atau aksi yang mungkin dianimasikan wajib dianimasikan mengacu pada demo shadcn.
  - Spec: `docs/spec/1.11-meniru-template-shadcn.md`.
  - Menambah: paket `mallardduck/blade-lucide-icons`, `app/Filament/Support/AksiBaris.php`, `resources/views/filament/bilah-atas.blade.php`, tes `AksiBarisTest`.
  - Mengubah: `StafPanelProvider` (`topbar(false)`, menu akun di sidebar, lebar sidebar 16 rem dan 3 rem, `spa()`, bilah atas di `CONTENT_BEFORE`), tema `theme.css` dan `gerak.css`, tujuh resource (aksi lewat `AksiBaris`), ikon menu dan aksi diganti Lucide, `phpunit.xml` (batas memori 1G karena ribuan komponen ikon), `TampilanMasukDanPanelTest`, `docs/ui-ux.md`, `CLAUDE.md`.
  - Tambahan setelah pemeriksaan pemilik projek: kartu sambutan beranda (salam, ikon, warna, hari, tanggal, jam menurut waktu; `App\Support\Beranda\Sambutan`, tes `SambutanTest`), menu akun dikembalikan ke bilah atas di samping lonceng, dan sidebar ciut diperbaiki (ikon di tengah, butir 40 px). Setelah itu: sorotan menu aktif meluncur dari butir sebelumnya, spinner pindah halaman, ilustrasi SVG bergerak di kartu sambutan, dan kepala kartu bagian berikon.
  - Tambahan 3 Des 2026 (permintaan pemilik projek): menu Akun Staf menjadi Manajemen Akun (alamat `/staf/manajemen-akun`, tombol Tambah Akun) dan Peran dan Izin menjadi Manajemen Peran (`/staf/manajemen-peran`); kartu judul halaman berjudul di kiri dan rute "Beranda / Kelompok / Halaman" di kanan (`DenganRuteHalaman`); kartu datatable berbilah alat per mode (`App\Filament\Support\Datatable`: tab pil, ikon cari, filter, atur kolom, unduh Excel, tombol tambah; penilaian per tabel di `docs/ui-ux.md` bagian 2); dialog rincian log aktivitas dirapikan (tes `DatatableTest`).
  - Tambahan berikutnya: logo RA sementara (`public/images/logo-ra.png`, favicon, ikon sidebar ciut, halaman masuk), sorotan menu sidebar yang meluncur, spinner NProgress, dan perbandingan dengan kode template (lihat spec). Logo sistem final menggantikan logo RA bila sudah jadi.
  - Hasil: lihat spec. Dicek di browser lokal: kerangka inset (terang dan gelap), sidebar ciut, navigasi SPA tanpa muat ulang, kebab dan ikon aksi dengan tooltip dan warna hover. Belum dicek: tampilan ponsel (laci sidebar), setelan "kurangi gerakan", dan bilah progres dengan mata.

## Tahap 2 — Data murid dan wali

- [✓] ✅ Task 2.1 - Data wilayah dan pilihan alamat bertingkat `[Sedang]` · Rujukan: arsi 8 · Model: Sonnet high (Selesai)
  - Selesai bila: data Kepmendagri 2025 termuat, kotak cari desa berjalan, dan kode pos terisi otomatis.
  - Spec: `docs/spec/2.1-data-wilayah.md`.
  - Membuat tabel `wilayah` (migrasi), model `Wilayah` (nama lengkap, pilihan per tingkat, pencarian desa) dan enum `TingkatWilayah`.
  - Membuat `MuatWilayah` (action, upsert per 1.000 baris, kode hilang ditandai tidak aktif) dengan perintah `telaga:muat-wilayah` dan `telaga:buat-csv-wilayah`, serta data `database/data/wilayah-kepmendagri-2025.csv` (38 provinsi, 514 kabupaten/kota, 7.285 kecamatan, 83.762 desa/kelurahan).
  - Membuat `App\Filament\Forms\AlamatBertingkat::skema()`: provinsi, kabupaten/kota, kecamatan, desa yang dapat dicari dengan nama lengkap, dan kode pos otomatis. Task 2.2 dan formulir PPDB memakainya.
  - Menambah isian Wilayah Sekolah di Pengaturan (`kode_wilayah_sekolah`, hanya kabupaten/kota yang ada) dan aksi log `wilayah.muat`.
- [✓] ✅ Task 2.2 - Data murid: biodata, kolom EMIS, status, penempatan kelas `[Sulit]` · Rujukan: alur 4, db · Model: Sonnet high (Selesai)
  - Selesai bila: perubahan status dan penempatan mengikuti alur 4, dan NIK ganda ditolak.
  - Spec: `docs/spec/2.2-data-murid.md`. Task berikutnya memakai `Murid::scopeDapatDilihatOleh($akun)` untuk batas data murid, `Murid::kelasSaatIni()` dan `penempatanHariIni()` untuk kelas hari ini, `AturanIsianMurid` untuk aturan isian biodata (juga untuk impor), `TempatkanMurid` untuk menempatkan murid, dan enum pilihan di `app/Enums/Kesiswaan/` (dengan `pilihan()` dan `dariTeks()`). Calon dibuat PPDB (4.3), bukan dari halaman Murid.
  - Menambah: migrasi `create_murid_dan_penempatan_kelas_tables`, model `Murid` dan `PenempatanKelas`, `MuridFactory`, sepuluh enum pilihan di `app/Enums/Kesiswaan/` (dengan `app/Enums/Concerns/DenganPilihan` dan `app/Enums/Contracts/PilihanIsian`), action `AturanIsianMurid`, `SimpanMurid`, `UbahStatusMurid`, `BatalkanStatusMurid`, `TempatkanMurid`, `HapusPenempatan` (di `app/Actions/Kesiswaan`), `MuridPolicy`, `app/Filament/Resources/Kesiswaan/Murid/` (resource, formulir bertab, rincian, empat halaman, riwayat kelas), `MuridContohSeeder`, `tests/Support/DataMuridUji.php`, tes `MuridTest`, `StatusMuridTest`, `PenempatanMuridTest`, `MuridBatasDataTest`, `MuridHalamanTest`.
  - Mengubah: `Kelas::punyaRiwayat()` (penempatan murid ikut dihitung), `PeringatanAktivasi` (murid Aktif yang belum ditempatkan), `AksiLog` (`murid.status`, `murid.batal_status`, `murid.tempatkan`), `DatabaseSeeder`, `SeederTest`, `MenuPerPeranTest` (baris Murid), alur 4 (tanggal keluar dan hari terakhir di kelas, murid lama, pembatalan status, tanggal penempatan), ui 2 (penilaian tabel Murid).
  - Hasil: Pint dan Larastan bersih, 762 tes lulus. Belum dicek di browser: halaman Murid (terang, gelap, ponsel). Pilihan pendidikan, pekerjaan, dan penghasilan orang tua belum dicocokkan dengan layar EMIS.
- [✓] ✅ Task 2.3 - Penyimpanan berkas privat dan pengecilan gambar `[Sedang]` · Rujukan: arsi 5 · Model: Sonnet high (Selesai)
  - Selesai bila: berkas privat hanya terbuka untuk yang berhak, gambar dikecilkan, dan data GPS di foto dihapus.
  - Spec: `docs/spec/2.3-penyimpanan-berkas-privat.md`. Task berikutnya yang menyimpan berkas memakai `SimpanBerkas::handle($unggahan, JenisBerkas::..., fn (BerkasTersimpan $b) => /* simpan baris */, $lokasiLama)` (jangan menulis ke `Storage` langsung), `HapusBerkas` saat data yang merujuk berkas dihapus, dan mendaftarkan `PemeriksaBerkas` jenisnya di `config/berkas.php` agar dapat dibuka lewat `route('berkas', ['jenis' => ..., 'id' => ...])` (jangan memakai `Storage::url` untuk berkas privat). Wali yang tertaut ke anak dapat membuka foto anaknya, karena `FotoMuridBerkas::bolehDibuka` memakai `Murid::dapatDilihatOleh` (diperluas di Task 2.4).
  - Menambah: `intervention/image` 3 di `composer.json`, `app/Enums/Sistem/JenisBerkas.php`, `app/Actions/Sistem/SimpanBerkas.php` dan `HapusBerkas.php`, `app/Actions/Kesiswaan/GantiFotoMurid.php`, `app/Support/Berkas/` (`OrientasiExif`, `BerkasTersimpan`, `BerkasDitemukan`, `PemeriksaBerkas`, `FotoMuridBerkas`), `app/Http/Controllers/Sistem/BerkasController.php`, `config/berkas.php`, rute `berkas` di `routes/modul/sistem.php`, tombol foto di `LihatMurid`, tes `SimpanBerkasTest`, `FotoMuridTest`, dan `tests/Support/GambarUji.php`.
  - Mengubah: `AksiLog` (`murid.foto`), `MuridInfolist` (foto).
  - Hasil: Pint dan Larastan bersih. Belum dicek di browser: tombol dan jendela unggah foto, dan foto ponsel sungguhan.
- [✓] ✅ Task 2.4 - Wali–anak, akun wali, aktivasi massal, penonaktifan otomatis `[Sedang]` · Rujukan: alur 3 · Model: Sonnet high (Selesai)
  - Selesai bila: wali hanya melihat anaknya sendiri, dan aktivasi massal memakai antrean massal.
  - Spec: `docs/spec/2.4-wali-anak-dan-akun-wali.md`. Task berikutnya membuat akun wali lewat `App\Actions\Wali\BuatAkunWali` (tidak langsung `Akun::create`), menautkan lewat `TautkanWali`, dan memakai `Akun::anak()` dan `Murid::wali()`. Batas data wali sudah ada di `Murid::scopeDapatDilihatOleh` (wali melihat anak yang tertaut, termasuk yang sudah keluar). Task 3.1 dan 3.7 wajib mengganti `App\Support\Wali\SyaratKeuanganSementara` (diikat di `AppServiceProvider`) dengan pembacaan tunggakan dan saldo tabungan yang sebenarnya, lalu menambah tes tanggal terpenuhinya.
  - Menambah: migrasi `create_wali_murid_table`, `app/Actions/Wali/` (sembilan action, `PeriksaAkunWali`, `NonaktifkanWaliOtomatis`), `app/Notifications/Sistem/TautanAktivasiMassal.php`, `app/Console/Commands/NonaktifkanWaliOtomatis.php` (terjadwal harian di `routes/console.php`), `app/Support/Wali/` (`SyaratKeuanganWali`, `SyaratKeuanganSementara`), `app/Filament/Resources/Kesiswaan/AkunWali/`, tes di `tests/Feature/Wali/` (`AkunWaliTest`, `NonaktifkanWaliOtomatisTest`, `BatasDataWaliTest`, `AkunWaliHalamanTest`).
  - Mengubah: `Akun` (relasi `anak()`), `Murid` (relasi `wali()` dan batas data wali), `AksiLog` (`wali.tautkan`, `wali.lepas`, `akun.nonaktifkan_otomatis`, `akun.tautan_aktivasi_massal`), `MuridContohSeeder` dan `SeederTest` (wali contoh), `MenuPerPeranTest` (baris Akun Wali), `FotoMuridTest` (wali membuka foto anak), alur 3 (peran Wali dicabut, pembagian tugas Operator dan Admin), ui 2 (penilaian tabel Akun Wali).
  - Hasil: Pint dan Larastan bersih, 861 tes lulus. Belum dicek di browser: halaman Akun Wali (terang, gelap, ponsel).
- [✓] ✅ Task 2.5 - Impor Excel data murid `[Sulit]` · Rujukan: arsi 6, arsi 8 · Model: Sonnet high (Selesai)
  - Selesai bila: template dapat diunduh, kesalahan tampil per baris, dan penyimpanan berhasil semua atau tidak sama sekali.
  - Spec: `docs/spec/2.5-impor-excel-murid.md`. Impor hanya menambah murid Aktif (NIK, NISN, NIS terpakai menjadi kesalahan), tanpa mengirim email aktivasi (dikirim dari Akun Wali). Kolom Kelas wajib. Nama kolom template didefinisikan sekali di `KolomImporMurid`.
  - Menambah: `app/Support/Impor/` (`KolomImporMurid`, `TemplateMurid`, `PembacaMurid`, `BerkasImporTidakSah`), `app/Actions/Kesiswaan/PeriksaImporMurid.php` dan `ImporMurid.php`, `app/Filament/Pages/Kesiswaan/ImporMurid.php` dengan `resources/views/filament/pages/kesiswaan/impor-murid.blade.php`, tes `ImporMuridBerkasTest`, `ImporMuridTest`, `ImporMuridHalamanTest`, dan `tests/Support/BerkasImporUji.php`.
  - Mengubah: `SimpanMurid` (method `buat()` dipakai bersama), `BuatAkunWali`, `TautkanWali`, `TempatkanMurid` (parameter `kodeKelompok`), `AksiLog` (`murid.impor`), `MenuPerPeranTest` (baris Impor Murid), ui 2 (menu Kesiswaan).
  - Hasil: Pint dan Larastan bersih, 902 tes lulus. Belum dicek di browser dan di Excel sungguhan: halaman Impor Murid, dropdown dan format teks template.
- [✓] ✅ Task 2.6 - Kenaikan kelas dan aktivasi tahun ajaran `[Sulit]` · Rujukan: alur 4 · Model: Opus high (Selesai)
  - Selesai bila: peringatan sebelum aktivasi tampil, dan murid berpindah sesuai alur 4.
  - Spec: `docs/spec/2.6-kenaikan-kelas.md`. Keputusan pemilik projek: murid Lulus bertanggal keluar = tanggal selesai tahun lama; penempatan tahun lama yang masih berjalan ditutup saat aktivasi (murid tanpa rencana tetap Aktif tanpa kelas); rencana yang tidak dapat diterapkan dilewati dan dicatat; aktivasi tetap manual dengan pengingat notifikasi ke Operator (alur 4 dan 12 diperbarui). Task berikutnya membaca rencana lewat `RencanaKenaikan` (Daftar ulang Kelompok B tinggal kelas di Task 3.1) dan menambah peringatan aktivasi di `PeringatanAktivasi::untuk`.
  - Menambah: migrasi `create_rencana_kenaikan_table`, enum `HasilKenaikan`, model `RencanaKenaikan`, action `DaftarKenaikanKelas`, `SimpanRencanaKenaikan`, `TerapkanRencanaKenaikan`, `IngatkanAktivasiTahunAjaran` (di `app/Actions/Kesiswaan`), notifikasi `app/Notifications/Kesiswaan/AktivasiTahunAjaranBelum.php`, perintah `telaga:ingatkan-aktivasi-tahun-ajaran` (harian 07.00), halaman `app/Filament/Pages/Kesiswaan/KenaikanKelas.php`, tes `KenaikanKelasTest`, `TerapkanKenaikanTest`, `PengingatAktivasiTest`, `KenaikanKelasHalamanTest`.
  - Mengubah: `AktifkanTahunAjaran` (menerapkan rencana dan menutup penempatan tahun lama, satu kode kelompok log), `PeringatanAktivasi` (murid berencana tidak dihitung, rencana yang dilewati), `TahunAjaranResource` (dialog Aktifkan berisi ringkasan dan daftar peringatan), `TahunAjaran` (`berikutnya()`, `tujuanKenaikan()`), `Tingkat` (`berikutnya()`), `Murid` (`rencanaKenaikan()`), `AksiLog` (`kenaikan.simpan`), cluster `TahunAjaranDanKelas`, `TahunAjaranContohSeeder` (tahun berikutnya Disiapkan), `routes/console.php`, `MenuPerPeranTest`, `SeederTest`, alur 4 dan 12, ui 2.
  - Hasil: Pint dan Larastan bersih, 983 tes lulus. Belum dicek di browser: halaman Kenaikan Kelas, jendela Atur Kenaikan, dialog Aktifkan, dan lonceng pengingat (terang, gelap, ponsel).
- [✓] ✅ Task 2.7 - Kerangka portal wali: pilih anak, profil, ganti kata sandi `[Sedang]` · Rujukan: ui 6, 8 · Model: Sonnet high (Selesai)
  - Selesai bila: wali dengan beberapa anak dapat berpindah anak, dan menu Akun berjalan.
  - Spec: `docs/spec/2.7-kerangka-portal-wali.md`. Halaman portal berikutnya (Tagihan, Absensi, Rapor, Tabungan) memakai `App\Support\Portal\AnakWali::terpilih($akun)` (atau `murid($akun)`) untuk mengetahui anak yang sedang dipilih, dan menampilkan pemilih anak dengan `<x-pemilih-anak>` dan aksi `pilihAnak` seperti `BerandaWali`. Anak selalu dibaca lewat `Akun::anak()`, tidak pernah dari id dari permintaan.
  - Menambah: `app/Support/Portal/AnakWali.php`, `app/Livewire/Beranda/BerandaWali.php`, `app/Livewire/Sistem/AkunPortal.php`, `resources/views/livewire/beranda/beranda-wali.blade.php`, `resources/views/livewire/sistem/akun-portal.blade.php`, `resources/views/portal/beranda.blade.php`, `resources/views/portal/akun.blade.php`, tes `tests/Feature/Wali/PortalBerandaTest.php` dan `PortalAkunTest.php`.
  - Mengubah: `routes/modul/beranda.php` (rute `portal.beranda` dan `portal.akun`).
  - Hasil: Pint dan Larastan bersih, 924 tes lulus. Belum dicek di browser: Beranda dan Akun portal pada layar ponsel (terang, gelap).
- [✓] ✅ Task 2.8 - Gerbang tahap 2 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Skenario uji: Excel berformat sekolah diimpor dan baris yang salah tampil di pratinjau, aktivasi akun wali dikirim massal, wali hanya melihat anaknya, dan guru hanya melihat kelasnya.
  - Hasil: Pint dan Larastan bersih, 986 tes lulus, CI hijau. Atas permintaan pemilik projek, skenario uji dijalankan Claude di browser lokal (laptop, mode terang) pada data contoh baru (2026-12-03): impor berkas berisi 6 baris salah ditolak dengan pesan per baris dan Simpan Impor nonaktif, berkas bersih menyimpan 3 murid dan 3 akun wali; Kirim Tautan Aktivasi untuk 4 wali menulis 4 email, tautan aktivasi menolak kata sandi bocor lalu membawa wali ke portal dengan anaknya saja; `wali` berpindah antara Aisyah dan Bima dan ditolak di `/staf`; `guru` hanya melihat 4 murid A1 dan murid B1 memberi 404; rencana kenaikan (4 naik, 1 tinggal kelas, 4 lulus) diterapkan saat aktivasi 2027/2028 dengan penempatan dan tanggal keluar sesuai alur 4.
  - Mengubah: `composer.json` (`process-timeout` 1200 detik, karena tes lengkap kini lebih dari 300 detik).
  - Temuan kecil, sudah diperbaiki dengan commit `fix:` terpisah: tombol Konfirmasi aksi berwarna `success` kini hijau telaga (`StafPanelProvider::boot`); tanggal di pesan, peringatan, notifikasi, dan log ditulis `dd/mm/yyyy` (ui 3); halaman galat berbahasa Indonesia (`resources/views/errors/minimal.blade.php`, `lang/id.json`, tes `HalamanGalatTest`); pilihan tidak dikenal di impor cukup satu pesan.
  - Belum dicek: tampilan ponsel dan mode gelap halaman tahap 2.

### Perbaikan sebelum Task 3.1
Temuan pemilik projek setelah gerbang 2.8 (`docs/notes.md`). Dikerjakan dengan aturan Perbaikan bug, tanpa bobot dan tanpa mengubah Progress.
- [✓] ✅ Temuan 1 - Jarak ikon aksi baris terlalu mepet (tab Kelas dan tabel lain) · Model: Sonnet medium
  - Penyebab: tombol ikon Filament bermargin -6 px, sehingga dengan jarak 4 px tombol berjajar saling tumpang 8 px. `.telaga-aksi` kini bermargin 0 (tombol 32 px berjarak 4 px), dijaga tes `AksiBarisTest`. Dicek di semua tabel panel staf.
- [✓] ✅ Temuan 3 - Celah di tepi kanan latar gradien halaman masuk · Model: Sonnet medium
  - Penyebab: `scrollbar-gutter: stable` di html menyisakan ruang bilah gulir walau halaman masuk tidak digulir. Halaman berlatar `latar-masuk` kini memakai `scrollbar-gutter: auto`, dijaga tes `TampilanMasukDanPanelTest`.
- [✓] ✅ Temuan 2 - Semua kolom tabel yang layak dapat diurutkan (naik dan turun), termasuk kolom hitungan dan relasi dengan kueri urut khusus · Model: Sonnet high
  - Semua kolom di 10 tabel panel staf dan Riwayat Kelas murid kini dapat diurutkan, dengan kueri urut khusus lewat `App\Filament\Support\UrutKolom`. Aturan urutnya dan kolom yang sengaja tanpa urut dicatat di ui 2 (Urutan kolom), dijaga tes `UrutKolomTabelTest`.
- [✓] ✅ Temuan 4 - Latar halaman masuk menjadi animasi air (bergelombang mengikuti kursor, riak saat diklik). Mengubah rancangan 1.10, jadi dibahas dan dibuat contoh rancangan dulu sebelum coding · Model: Sonnet high
  - Dari tiga contoh (latar lama, A permukaan telaga, B cahaya dasar air), pemilik projek memilih A. `resources/js/gradien.js` kini menyimulasikan permukaan air di kisi kecil dan membiaskan gradien lama lewat permukaan itu, dengan gerimis otomatis. Rinciannya di ui 5 (Halaman masuk dan sejenisnya). Dicek di browser lokal (riak klik, jejak kursor, mode gelap). Belum dicek: ponsel sungguhan dan setelan "kurangi gerakan".

### Pemeriksaan browser sebelum Task 3.3
Atas permintaan pemilik projek (2026-12-03), Claude memeriksa di browser lokal semua butir "Belum dicek" Task 0.4 sampai 3.2 yang dapat dicek di komputer pengembang. Temuannya dikerjakan dengan aturan Perbaikan bug, tanpa mengubah Progress.
- Dicek: beranda Admin, Akun staf (semua aksi, termasuk Salin Tautan), Peran dan izin, Log aktivitas, Email gagal, Notifikasi, Tahun ajaran dan kelas (buat tahun berikutnya, dialog Aktifkan, Hapus), Penugasan, Murid (tambah, Lihat, Tempatkan, unggah foto, Ubah Status, Ubah Biodata dengan alamat bertingkat), Akun Wali (kirim massal, tambah), Pengaturan (logo, tanggal SPP), Profil, portal wali (Beranda, pemilih anak, lonceng, Notifikasi, Akun dengan keempat dialog: fokus, Esc, tutup setelah simpan), mode gelap, dan tampilan selebar ponsel 390 px (bingkai di browser) untuk halaman masuk, landing page, portal, dan panel staf (laci sidebar, tabel, lonceng). Atur Kenaikan dan Impor sudah dicek di gerbang 2.8.
- Diperbaiki: `b25a89a` Salin Tautan aktivasi, `226686a` tanda isian wajib, `abe0dee` huruf kapital pesan validasi, `0c64397` tautan `public/storage` (logo), `f8f85b4` halaman Notifikasi panel tanpa gaya (tes `SumberTemaPanelTest` menjaga `@source` tema), `6a3c560` ikon tombol portal, `dd09375` dialog Akun portal tidak pernah terbuka, `2afe72a` panel lonceng terpotong di ponsel, `762b35c` kontrol peramban gelap di halaman terang, `234647a` waktu di halaman Notifikasi.
- Temuan pemilik projek sesudahnya, juga sudah diperbaiki: `80b96e1` ikon putar tombol memuat naik ke atas tulisan, `c8fda34` bilah gulir sidebar tipis dan menyatu seperti SimpleBar di demo shadcn, `0b60eec` matahari dan bulan kartu sambutan terpotong (matahari sore kini terbenam di kiri masjid), `03229f5` lebar jendela mengambang mengikuti isi (ui 2). Tanggal penugasan guru boleh di luar rentang tahun ajaran (alur 2, Penugasan guru).
- Belum dicek: ponsel sungguhan, setelan "kurangi gerakan", pengiriman nyata lewat Mailjet, template Excel di Excel atau LibreOffice, pilihan EMIS, kode wilayah terhadap PDF Kepmendagri, dan kunci baris dengan dua koneksi bersamaan.

## Tahap 3 — Keuangan

- [✓] ✅ Task 3.1 - Jenis tagihan, tagihan satuan, penagihan massal, keringanan `[Sedang]` · Rujukan: alur 6 · Model: Sonnet high (Selesai)
  - Selesai bila: aturan cicilan per jenis berlaku, dan keringanan tercatat di log.
  - Spec: `docs/spec/3.1-tagihan.md`. Keputusan pemilik projek: semua tagihan Belum dibayar atau Sebagian menahan penonaktifan otomatis wali (alur 3); nominal keringanan harus lebih kecil, minimal Rp1 (alur 6).
  - Menambah: migrasi `create_tagihan_tables`, enum `app/Enums/Keuangan/` (`SifatTagihan`, `StatusTagihan`, `KodeJenisTagihan`), model `app/Models/Keuangan/` (`JenisTagihan`, `Penagihan`, `Tagihan`), action `app/Actions/Keuangan/` (`SimpanJenisTagihan`, `AturAktifJenisTagihan`, `HapusJenisTagihan`, `BuatTagihan`, `BuatPenagihan`, `DaftarUlang`, `BatalkanTagihan`, `BeriKeringanan`, `KabariTagihanBaru`), notifikasi `TagihanBaru`, `app/Policies/Keuangan/`, cluster `MenuTagihan` dan resource `Tagihan`, `Penagihan`, `JenisTagihan`, `App\Support\Rupiah`, `App\Support\Wali\SyaratKeuanganTagihan`, seeder `JenisTagihanBawaanSeeder` dan `TagihanContohSeeder`, `tests/Support/DataTagihanUji.php`, tes `JenisTagihanTest`, `TagihanTest`, `PenagihanTest`, `TagihanBaruTest`, `TagihanHalamanTest`.
  - Mengubah: `Murid` (`tagihan()`), `AksiLog` (`tagihan.penagihan`, `tagihan.batal`, `tagihan.keringanan`), `AppServiceProvider` (ikatan syarat keuangan wali), `SyaratKeuanganWali`, `DataBawaanSeeder`, `DatabaseSeeder`, `MenuPerPeranTest`, `UrutKolomTabelTest`, `SeederTest`, `NonaktifkanWaliOtomatisTest`, alur 3 dan 6, ui 2 dan 6, db `tagihan`. Menghapus `SyaratKeuanganSementara`.
  - Hasil: Pint dan Larastan bersih, 1060 tes lulus. Dicek di browser lokal (terang dan gelap) setelahnya, temuannya diperbaiki dengan commit `fix:` (lihat Outcome spec). Belum dicek: tampilan ponsel dan email Tagihan baru.
- [✓] ✅ Task 3.2 - SPP otomatis bulanan `[Sedang]` · Rujukan: alur 6, arsi 3 · Model: Sonnet high (Selesai)
  - Selesai bila: SPP terbit pada tanggal di pengaturan, tetap dibuat jika server sempat mati, dan tidak ganda saat dijalankan ulang.
  - Catatan dari 2.6: tahun ajaran baru biasanya diaktifkan pekan ke-2 Juli, setelah SPP Juli terbit. Pada 1 Juli murid yang direncanakan Lulus (`rencana_kenaikan` hasil `lulus` ke tahun ajaran bulan itu) masih Aktif, jadi tanyakan ke pemilik projek apakah mereka dilewati, lalu tes.
  - Spec: `docs/spec/3.2-spp-otomatis.md`. Keputusan pemilik projek: murid yang direncanakan Lulus ke tahun ajaran yang mulai di bulan SPP dilewati (alur 6). Task 4.4 dan 4.5 membuat SPP susulan sendiri (lihat Outcome spec), dan Task 3.8 mengisi `bulan` pada SPP lama yang diimpor.
  - Menambah: action `app/Actions/Keuangan/BuatSppBulanan.php`, perintah `app/Console/Commands/BuatSpp.php` (`telaga:buat-spp`, harian 00.30), tes `SppBulananTest`.
  - Mengubah: `ManagePenagihan` (tombol Buat SPP), halaman `Pengaturan` (bagian Keuangan, Tanggal Pembuatan SPP), `AksiLog` (`tagihan.spp`), `routes/console.php`, alur 6, ui 2.
  - Hasil: Pint dan Larastan bersih, 1075 tes lulus. Jendela Buat SPP dicek di browser lokal (SPP Desember 2026 terbuat). Bagian Keuangan di Pengaturan juga dicek (angka di luar 1–28 ditolak peramban). Belum dicek: tampilan ponsel.
- [✓] ✅ Task 3.3 - Pembayaran dengan empat cara, pembagian ke tagihan, verifikasi, pembatalan, pengembalian `[Sulit]` · Rujukan: alur 6 · Model: Opus high (Selesai)
  - Selesai bila: status tagihan dihitung ulang setiap ada transaksi, dan semua aturan pembayaran di alur 6 dites.
  - Spec: `docs/spec/3.3-pembayaran.md`. Keputusan pemilik projek: tagihan yang masih punya bukti Menunggu verifikasi tidak dapat dicatat langsung atau dibayar dari tabungan, dengan batas per tagihan (alur 6).
  - Menambah: migrasi `create_akun_kas_dan_pembayaran_tables`, enum `JenisAkunKas`, `CaraPembayaran`, `MetodePembayaran`, `StatusPembayaran`, `StatusPengembalian`, model `AkunKas`, `Pembayaran`, `PembayaranTagihan`, `Pengembalian`, `app/Support/Keuangan/` (`PembagianPembayaran`, `AturanPembayaran`), action `UnggahBuktiPembayaran`, `CatatPembayaran`, `SahkanPembayaran`, `TolakPembayaran`, `BatalkanPembayaran`, `CatatPengembalian`, `BatalkanPengembalian`, `HitungUlangTagihan`, `BeriNomorKuitansi`, `KabariPembayaran`, notifikasi `PembayaranSah`, `PembayaranDitolak`, `BuktiTransferBaru`, `BuktiTransferBerkas`, policy `PembayaranPolicy` dan `PengembalianPolicy`, cluster `MenuPembayaran` dengan resource `Pembayaran` (Daftar dan Verifikasi) dan `Pengembalian`, tampilan `resources/views/filament/keuangan/`, `AkunKasFactory`, seeder `AkunKasContohSeeder` dan `PembayaranContohSeeder`, tes `PembayaranTest` dan `PembayaranHalamanTest`.
  - Mengubah: `Tagihan` (relasi pembayaran, `punyaPembayaranSah()`, `bolehDicicil()`), `SyaratKeuanganTagihan` (tanggal Lunas dari pembayaran dan pengembalian), `AksiLog`, `config/berkas.php`, `DatabaseSeeder`, `DataTagihanUji` (`bayarUji`), tes tagihan lama, `MenuPerPeranTest`, `UrutKolomTabelTest`, `SeederTest`, `AkunStafHalamanTest`, alur 6 dan 7, db (`kategori_kas.kode`, rekening tabungan), ui 2 dan 6.
  - Hasil: Pint dan Larastan bersih, 1132 tes lulus. Belum dicek di browser (lihat Outcome spec).
- [✓] ✅ Task 3.4 - Kuitansi PDF `[Sedang]` · Rujukan: alur 6, arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: kuitansi A5 mendatar dapat diunduh Bendahara dan wali, dengan nomor yang tidak ganda.
  - Spec: `docs/spec/3.4-kuitansi-pdf.md`. Staf membuka kuitansi Sah dan Dibatalkan (bercap DIBATALKAN), wali hanya kuitansi Sah anaknya. PDF baru memakai pola `UnduhKuitansi::buat()` (dompdf, huruf Arimo dari `resources/fonts/arimo/`, subset huruf aktif).
  - Menambah: paket `barryvdh/laravel-dompdf`, `resources/fonts/arimo/` (Arimo Regular, Bold, OFL), `App\Support\Terbilang`, `app/Http/Controllers/Keuangan/UnduhKuitansi.php`, rute `kuitansi` di `routes/modul/keuangan.php`, `resources/views/cetak/kuitansi.blade.php`, `storage/fonts/.gitignore`, tes `KuitansiTest`.
  - Mengubah: `PembayaranPolicy` (`kuitansi()`), `PembayaranResource` (aksi baris Kuitansi), ui 2.
  - Hasil: Pint dan Larastan bersih, 1210 tes lulus. Belum dicek: PDF di ponsel wali dan cetak A5 sungguhan.
- [✓] ✅ Task 3.5 - Akun kas, kategori, pencatatan, pindah dana, uang masuk dari pembayaran `[Sulit]` · Rujukan: alur 7 · Model: Opus high (Selesai)
  - Selesai bila: saldo akun selalu sama dengan saldo awal ditambah semua baris buku besar, dan pembatalan memakai baris pembalik.
  - Spec: `docs/spec/3.5-kas.md`. Keputusan pemilik projek: pengembalian memakai kategori otomatis "Pengembalian Uang" (`kategori_kas.kode`); saldo akun kas tidak boleh kurang dari nol (alur 7).
  - Menambah: migrasi `create_kas_tables`, enum `ArahKategori` dan `JenisTransaksiKas`, model `KategoriKas`, `TransaksiKas`, `TutupBuku`, `App\Support\Keuangan\BukuKas`, action `CatatKas`, `PindahDana`, `BatalkanTransaksiKas`, `CatatKasPembayaran`, `SimpanAkunKas`, `AturAktifAkunKas`, `HapusAkunKas`, `SimpanKategoriKas`, `AturAktifKategoriKas`, `HapusKategoriKas`, `NotaKasBerkas`, policy `AkunKasPolicy`, `KategoriKasPolicy`, `TransaksiKasPolicy`, cluster `MenuKas` dengan resource `TransaksiKas`, `AkunKas`, `KategoriKas`, seeder `KategoriKasBawaanSeeder` dan `KasContohSeeder`, tes `KasTest` dan `KasHalamanTest`.
  - Mengubah: action pembayaran dan pengembalian (baris kas otomatis), `SimpanJenisTagihan` dan `HapusJenisTagihan` (kategori otomatis), `JenisTagihan`, `KunciPengaturan` dan halaman Pengaturan (akun bawaan), `AksiLog`, `config/berkas.php`, `DataBawaanSeeder`, `DatabaseSeeder`, `DataTagihanUji`, `MenuPerPeranTest`, `UrutKolomTabelTest`, `SeederTest`, alur 7, ui 2 dan 6.
  - Hasil: Pint dan Larastan bersih, 1167 tes lulus. Belum dicek di browser (lihat Outcome spec). Larangan saldo minus juga berlaku untuk pembatalan uang masuk (dikonfirmasi pemilik projek 2026-12-04, spec Keputusan 3).
- [✓] ✅ Task 3.6 - Tutup buku bulanan `[Sedang]` · Rujukan: alur 7 · Model: Sonnet high (Selesai)
  - Selesai bila: bulan yang ditutup tidak dapat diubah, dan pemeriksaan sebelum tutup buku berjalan.
  - Spec: `docs/spec/3.6-tutup-buku.md`. Keputusan pemilik projek: bulan ditutup berurutan mulai bulan tanggal mulai, hanya bulan yang sudah berakhir, dan dibuka kembali mulai dari bulan terakhir yang ditutup (alur 7). Urutan dibaca lewat `App\Support\Keuangan\TutupBukuBulanan`.
  - Menambah: `TutupBukuBulanan`, action `TutupBulan` dan `BukaBulan`, `TutupBukuPolicy`, `app/Filament/Resources/Keuangan/TutupBuku/` (halaman Tutup Buku di menu Kas), tes `TutupBukuTest`.
  - Mengubah: `SimpanAkunKas` (saldo awal tidak di bulan ditutup), `AksiLog` (`kas.tutup_buku`, `kas.buka_bulan`), `MenuKas`, `MenuPerPeranTest`, `UrutKolomTabelTest`, alur 7, ui 2 dan 6.
  - Hasil: Pint dan Larastan bersih, 1220 tes lulus. Belum dicek di browser: halaman Tutup Buku (terang, gelap, ponsel).
- [✓] ✅ Task 3.7 - Tabungan: setoran kelas, posting, setoran langsung, bayar tagihan, penarikan, pembagian akhir tahun `[Sulit]` · Rujukan: alur 7 · Model: Opus high (Selesai)
  - Selesai bila: saldo tabungan tidak pernah kurang dari nol meskipun dua penggunaan dicatat bersamaan, dan setiap uang tabungan tercatat sebagai titipan di akun kas tempatnya.
  - Spec: `docs/spec/3.7-tabungan.md`. Keputusan pemilik projek: rekening tabungan dibuat saat pertama dibutuhkan; penarikan yang membuat saldo akun kas kurang dari nol ditolak.
  - Menambah: migrasi `create_tabungan_tables`, enum `CaraSetoran`, `StatusSetoran`, `JenisMutasiTabungan`, model `Tabungan`, `SetoranTabungan`, `SetoranTabunganRincian`, `MutasiTabungan`, `App\Support\Keuangan\BukuTabungan` dan `PembagianTabungan`, action `SimpanSetoranKelas`, `PostingSetoran`, `SetoranLangsung`, `BatalkanSetoran`, `BayarDariTabungan`, `BayarPenagihanDariTabungan`, `TarikTabungan`, `BatalkanPenarikan`, `SerahkanTabungan`, policy `TabunganPolicy` dan `SetoranTabunganPolicy`, cluster `MenuTabungan` dengan resource `SaldoTabungan` dan `SetoranTabungan`, halaman `CatatSetoranKelas` dan `PembagianAkhirTahun`, controller `CetakPembagianTabungan` dengan `routes/modul/keuangan.php` dan tampilan `cetak/pembagian-tabungan`, seeder `TabunganContohSeeder`, tes `TabunganTest`, `TabunganBersamaanTest`, `TabunganHalamanTest`.
  - Mengubah: `SyaratKeuanganTagihan` menjadi `SyaratKeuanganWaliKeuangan` (ikut saldo tabungan) dan ikatannya di `AppServiceProvider`, `BatalkanPembayaran` (membalik mutasi tabungan), `SimpanAkunKas::sudahDipakai()`, `AturanPembayaran::akunTabungan()`, `Murid` (rekening, saldo, penerima, batas data), `AksiLog`, `PenagihanResource` (Bayar dari Tabungan), `DatabaseSeeder`, `PembayaranTest`, `MenuPerPeranTest`, `UrutKolomTabelTest`, `SeederTest`, alur 7, ui 2 dan 6.
  - Hasil: Pint dan Larastan bersih, 1202 tes lulus. Belum dicek di browser (lihat Outcome spec).
  - Selesai bila: saldo tabungan tidak pernah kurang dari nol, termasuk saat dua penggunaan dicatat bersamaan.
- [✓] ✅ Task 3.8 - Impor saldo awal: tunggakan, saldo tabungan, saldo awal akun kas `[Sedang]` · Rujukan: alur 6–7, arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: tagihan saldo awal dan saldo tabungan terimpor, tanpa baris kas tambahan.
  - Spec: `docs/spec/3.8-impor-saldo-awal.md`. Keputusan pemilik projek: wali tidak dikabari saat tunggakan lama diimpor (alur 6); saldo awal tabungan yang salah dibatalkan Bendahara dengan alasan lalu diimpor ulang (alur 7). Saldo awal akun kas tetap diisi di formulir Akun Kas.
  - Menambah: `App\Support\Impor\PembacaExcel`, `TemplateExcel`, `PilihanMuridImpor`, `TemplateTunggakan`, `PembacaTunggakan`, `TemplateSaldoTabungan`, `PembacaSaldoTabungan`, action `PeriksaImporTunggakan`, `ImporTunggakan`, `PeriksaImporSaldoTabungan`, `ImporSaldoTabungan`, `BatalkanSaldoAwalTabungan`, halaman `HalamanImporSaldoAwal`, `ImporTunggakan`, `ImporSaldoTabungan` dengan tampilan `filament/pages/keuangan/impor-saldo-awal`, tes `ImporSaldoAwalTest`.
  - Mengubah: `PembacaMurid` (memakai `PembacaExcel`), `SaldoTabunganResource` (aksi Batalkan Saldo Awal), `AksiLog`, `MenuPerPeranTest`, alur 6 dan 7, ui 2 dan 6.
  - Hasil: Pint dan Larastan bersih, 1232 tes lulus. Belum dicek di browser: kedua halaman impor dan template di Excel atau LibreOffice.
- [✓] ✅ Task 3.9 - Portal wali: tagihan, unggah bukti, riwayat, kuitansi, tabungan `[Sedang]` · Rujukan: alur 6–7, ui 8 · Model: Sonnet high (Selesai)
  - Selesai bila: wali dapat mengunggah bukti dari ponsel, lalu menerima email dan notifikasi saat pembayaran Sah atau Ditolak.
  - Spec: `docs/spec/3.9-portal-wali-keuangan.md`. Keputusan pemilik projek: wali yang semua anaknya sudah tidak aktif tetap dapat mengunggah bukti untuk melunasi tunggakan (alur 3).
  - Menambah: `App\Support\Portal\KeuanganWali`, Livewire `Keuangan\TagihanWali`, `Keuangan\UnggahBuktiWali`, `Keuangan\TabunganWali` dengan tampilannya, halaman `portal/tagihan`, `portal/unggah-bukti`, `portal/tabungan`, tes `PortalKeuanganTest`.
  - Mengubah: `routes/modul/beranda.php` (rute `portal.tagihan`, `portal.tagihan.unggah`, `portal.tabungan`), `BerandaWali` dan tampilannya (kartu tagihan dan tabungan), `BukuTabungan` (`riwayat()` dipindah dari `SaldoTabunganResource`), komponen toast (pesan dari sesi), tujuan notifikasi `TagihanBaru`, `PembayaranSah`, `PembayaranDitolak`, alur 3 dan 6, ui 8.
  - Hasil: Pint dan Larastan bersih, 1244 tes lulus. Belum dicek di ponsel: ketiga halaman, unggah foto dari kamera, dan email yang sampai ke wali.
- [✓] ✅ Task 3.10 - Beranda Bendahara `[Mudah]` · Rujukan: ui 7 · Model: Sonnet medium (Selesai)
  - Selesai bila: pekerjaan yang menunggu Bendahara tampil di beranda.
  - Membuat `app/Support/Beranda/BerandaBendahara.php` (bukti menunggu verifikasi yang langsung membuka panel periksa bukti terlama, setoran belum diposting, keadaan tutup buku) dan `tests/Feature/Beranda/BerandaBendaharaTest.php`
  - Mengubah `app/Actions/Beranda/SusunBeranda.php` dan `tests/Feature/Beranda/BerandaTest.php`
  - Tes: `php artisan test` 1251 lulus, Pint dan Larastan bersih.
- [✓] ✅ Task 3.11 - Gerbang tahap 3 `[Sedang]` · Model: Sonnet high (Selesai)
  - Skenario uji: saldo awal diimpor, SPP terbit, wali mengunggah bukti, Bendahara mengesahkannya, kas bertambah dan kuitansi dapat diunduh, setoran kelas diposting, tagihan dibayar dari tabungan, bulan ditutup, dan saldo setiap akun cocok dengan hitungan manual. Pengujian oleh pemilik projek dan Kepala RA dipindah ke Task P.6.
  - Atas permintaan pemilik projek, Claude menjalankan skenario lebih dulu di browser lokal pada data contoh baru (2026-12-04, tanggal mulai contoh 01/11/2026): impor 2 tunggakan (Rp460.000) dan 2 saldo awal tabungan (Rp370.000) tanpa baris kas; SPP Desember 2026 terbit untuk 6 murid; wali mengunggah bukti SPP Oktober, Bendahara mengesahkannya menjadi KW-2026-00003, Rekening bertambah Rp160.000 bertanggal transfer, email Sah sampai ke kedua wali, dan kuitansi PDF terbuka untuk Bendahara dan wali (guru 403); guru mencatat setoran kelas, Bendahara memposting dengan selisih (ditolak tanpa keterangan); Bayar dari Tabungan massal melunasi 1 murid dan melewati 5 beserta alasannya; November ditutup dan catatan kas bertanggal November ditolak. Saldo Kas Tunai Rp500.000, Rekening Rp5.360.000, dan saldo tabungan setiap murid cocok dengan hitungan manual dari buku besar. Halaman staf tahap 3 dicek di mode gelap dan 390 px, halaman portal keuangan di 390 px terang dan gelap.
  - Temuan, sudah diperbaiki dengan commit `fix:` terpisah: tab status halaman Setoran tampil ganda (`ManageSetoranTabungan::content()`, dijaga tes `DatatableTest`); tombol Tutup Buku tetap berlabel bulan yang baru ditutup sampai halaman dimuat ulang (`ManageTutupBuku`, tes `TutupBukuTest`).
  - Saran pemilik projek sesudahnya: murid yang dilewati Bayar dari Tabungan kini tampil sebagai daftar per murid (`PenagihanResource::daftarDilewati`).
  - Pemeriksaan Gemini (`docs/prompt/laporan-3.11.md`): 39 butir lulus, 2 gagal, 11 temuan. Semuanya diperbaiki dengan commit `fix:` terpisah:
    - T1: penerima tabungan dapat diketik untuk murid tanpa data ayah, ibu, dan akun wali (keputusan pemilik projek, dicatat di alur 7).
    - T2: kartu bukti menunggu membuka bukti yang paling awal diunggah.
    - T3: isian nominal mengikuti nilai Livewire.
    - T4: kolom pelengkap tabel keuangan tersembunyi bawaan, dan bilah gulir tabel selalu terlihat (ui 2, Kolom pelengkap).
    - T5: ikon tombol utama sewarna hurufnya.
    - T6: sapaan dan kaki email berbahasa Indonesia.
    - T7, T9, T10: lencana pratinjau impor utuh, Simpan Impor di samping Buang Berkas Ini, judul "Impor Saldo Awal".
    - T8: Atur Potongan menjelaskan tagihan yang tidak terpotong.
    - T11: alasan Bayar dari Tabungan lebih ringkas, riwayat pembagian tanpa keterangan ganda.
  - Bottom bar melayang dan baris tabel buram di tangkapan Gemini bukan bug: akibat tangkapan halaman penuh dan animasi baris tabel.
  - Keputusan pemilik projek sesudahnya: tanda terima pembagian tabungan menjadi PDF A4 tegak berkop dengan tanda tangan Kepala RA saja (alur 7, arsi 6). Bentuknya sudah dicek Claude dari PDF yang dirender ke gambar.
  - Cek ulang Gemini (`docs/prompt/laporan-3.11-cek-ulang.md`): 11 butir lulus, 2 temuan tampilan kecil, diperbaiki dengan commit `fix:` terpisah: kolom Dibuat Oleh dan Dibuat di Penagihan tersembunyi bawaan (U1, mekanisme sama dengan K5 yang lulus, dijaga `DatatableTest`), dan tempat nama Kepala RA yang kosong tanpa garis bawah ganda (U2, dicek Claude dari PDF yang dirender). Karena keduanya kecil dan teruji, gerbang dicentang tanpa putaran Gemini ketiga; keduanya ikut diperiksa di Task P.6.
  - Hasil: Pint dan Larastan bersih, 1268 tes lulus.
  - Belum: ponsel sungguhan, cetak A5 dan A4 sungguhan, dan template Excel di Excel atau LibreOffice diuji di Task P.6.

## Tahap 4 — PPDB

- [✓] ✅ Task 4.1 - Periode PPDB, dokumen wajib, kuota `[Sedang]` · Rujukan: alur 5 · Model: Sonnet high (Selesai)
  - Selesai bila: status periode dan kursi terisi dihitung sesuai alur 5.
  - Spec: `docs/spec/4.1-periode-ppdb.md`. Keputusan pemilik projek: periode dibuka dengan tombol dan tertutup otomatis setelah tanggal tutup lewat; periode Ditutup boleh dibuka kembali; hanya satu periode Dibuka; dokumen wajib terkunci setelah ada formulir dikirim, kuota tidak di bawah kursi terisi (alur 5).
  - Menambah: migrasi `create_ppdb_tables`, enum `app/Enums/Ppdb/` (`StatusPeriodePpdb`, `StatusPendaftaran`, `JenisPendaftaran`, `StatusDokumen`, `KodeJenisDokumen`), model `app/Models/Ppdb/` (`PeriodePpdb`, `JenisDokumen`, `Pendaftaran`, `DokumenPendaftaran`, `RiwayatPendaftaran`), action `app/Actions/Ppdb/` (`SimpanPeriodePpdb`, `BukaPeriodePpdb`, `TutupPeriodePpdb`, `HapusPeriodePpdb`, `TutupPeriodeLewatTanggal`, `SimpanJenisDokumen`, `AturAktifJenisDokumen`, `HapusJenisDokumen`), perintah `TutupPeriodePpdbLewat` (`telaga:tutup-periode-ppdb`), `app/Policies/Ppdb/`, cluster `MenuPpdb` dengan resource `PeriodePpdb` dan `JenisDokumen`, seeder `JenisDokumenBawaanSeeder` dan `PeriodePpdbContohSeeder`, `tests/Support/DataPpdbUji.php`, tes `PeriodePpdbTest` dan `PeriodePpdbHalamanTest`.
  - Mengubah: `TahunAjaran` (`periodePpdb()`), `AksiLog`, `routes/console.php`, `DataBawaanSeeder`, `DatabaseSeeder`, `MenuPerPeranTest`, `UrutKolomTabelTest`, `SeederTest`, `PembayaranTest`, alur 5, db `jenis_dokumen`.
  - Hasil: Pint dan Larastan bersih, 1296 tes lulus. Belum dicek di browser: halaman Periode dan Jenis Dokumen.
- [✓] ✅ Task 4.2 - Akun calon wali dan formulir PPDB publik dengan Turnstile `[Sulit]` · Rujukan: alur 3, 5, arsi 4 · Model: Sonnet high (Selesai)
  - Selesai bila: formulir dapat disimpan sebagai draf, syarat usia diperiksa, dan dokumen terunggah sebagai berkas privat.
  - Spec: `docs/spec/4.2-formulir-ppdb.md`. Keputusan pemilik projek: `tagihan.murid_id` boleh kosong untuk biaya pendaftaran dan tagihannya dibuat di 4.3 (db `tagihan`); semua baris formulir kertas wajib saat dikirim, dengan pilihan sebanyak mungkin; usia 4 tahun 0 bulan sampai 6 tahun 11 bulan per 1 Juli; email yang sudah milik akun Aktif mendapat pemberitahuan dan tautan masuk (alur 3 dan 5).
  - Menambah: action `AturanFormulirPpdb`, `SyaratUsiaPpdb`, `DaftarAkunCalonWali`, `SimpanFormulirPendaftaran`, `UnggahDokumenPendaftaran`, `HapusDrafPendaftaran`, `KirimPendaftaran`, `PendaftaranPolicy`, `DokumenPendaftaranBerkas`, `app/Notifications/Ppdb/AkunSudahAda.php`, Livewire `DaftarAkunPpdb`, `PendaftaranSaya`, `FormulirPendaftaran` dan tampilannya di `resources/views/livewire/ppdb/`, `routes/modul/ppdb.php`, tes `AkunCalonWaliTest`, `FormulirPpdbTest`, `FormulirPpdbHalamanTest`.
  - Mengubah: `SesiAkun::halamanAwal()`, `AksiLog`, `AkunDinonaktifkan`, `config/berkas.php`, `components/layouts/publik.blade.php`, `DataPpdbUji`, `LoginTest`, `EmailAntreanTest`, alur 3 dan 5, db `tagihan`.
  - Hasil: Pint dan Larastan bersih, 1337 tes lulus. Belum dicek di browser: halaman daftar akun, daftar pendaftaran, dan formulir PPDB.
- [✓] ✅ Task 4.3 - Pemeriksaan berkas, status, riwayat, daftar tunggu, penerimaan otomatis `[Sulit]` · Rujukan: alur 5 · Model: Opus high (Selesai)
  - Selesai bila: anak yang diterima tersalin ke data murid berstatus Calon tanpa data ganda, dan keempat tagihan biaya penerimaan dibuat.
  - Spec: `docs/spec/4.3-pemeriksaan-ppdb.md`. Keputusan pemilik projek: tombol Minta Perbaikan dengan catatan; keputusan Diterima yang dibuka kembali membatalkan empat tagihan dan murid menjadi Keluar; dasar hitung persen disimpan di `pendaftaran.total_biaya_penerimaan` (alur 5, db `pendaftaran` dan `tagihan`).
  - Menambah: migrasi `ppdb_pemeriksaan`, action `app/Actions/Ppdb/` (`BuatTagihanPendaftaran`, `BuatTagihanPenerimaan`, `TerimaPendaftaran`, `PeriksaDokumen`, `MintaPerbaikan`, `TolakPendaftaran`, `BatalkanPendaftaran`, `PilihDariDaftarTunggu`, `BukaKembaliKeputusan`, `UbahTingkatTujuan`, `UbahStatusPendaftaran`, `KabariPendaftaran`), notifikasi `StatusPendaftaranBerubah`, `PendaftaranDikirim`, `NikSudahDipakai`, resource `PendaftaranResource` dengan `ManagePendaftaran` dan `PeriksaPendaftaran` (`resources/views/filament/ppdb/periksa-pendaftaran.blade.php`), seeder `PendaftaranContohSeeder`, tes `PemeriksaanPpdbTest` dan `PendaftaranHalamanTest`.
  - Mengubah: model `Tagihan`, `Pembayaran`, `Pendaftaran`; action `KirimPendaftaran`, `TutupPeriodePpdb`, `BatalkanTagihan`, `TautkanWali`, `BatalkanPembayaran`, `BatalkanPengembalian`, `BeriKeringanan`, `CatatKasPembayaran`, `KabariPembayaran`, `KabariTagihanBaru`, `UnggahBuktiPembayaran`; `AturanPembayaran`, `PembagianPembayaran`, `PembayaranPolicy`, `PendaftaranPolicy`, `BuktiTransferBerkas`, `DokumenPendaftaranBerkas`, `AksiLog`, `MuridInfolist`, `TagihanResource`, `PembayaranResource`, `VerifikasiPembayaran`, `PengembalianResource`, `UnduhKuitansi`, tampilan kuitansi, rincian dan verifikasi pembayaran, `DatabaseSeeder`, `SeederTest`, `MenuPerPeranTest`, `UrutKolomTabelTest`, alur 5, db `pendaftaran` dan `tagihan`, ui 2, 6, dan 8.
  - Hasil: Pint dan Larastan bersih, 1360 tes lulus. Belum dicek di browser: halaman Daftar Pendaftaran dan Periksa Pendaftaran, dan isi email status pendaftaran.
- [✓] ✅ Task 4.4 - Pendaftaran pindahan dan peralihan, pembayaran sebelum tanggal mulai `[Sedang]` · Rujukan: alur 5–6 · Model: Sonnet high (Selesai)
  - Selesai bila: pendaftaran peralihan memegang kursi sejak dibuat, dan pembayaran sebelum tanggal mulai tidak membuat baris kas.
  - Spec: `docs/spec/4.4-pindahan-dan-peralihan.md`. Keputusan pemilik projek: akun wali Aktif yang dibuatkan pendaftaran mendapat email dan notifikasi; biaya pendaftaran peralihan tanpa email tagihan baru; batas pindahan Kelompok B diperiksa saat dibuat dan saat tingkat diubah (alur 5 dan 12).
  - Menambah: migrasi `ppdb_pindahan`, action `BuatPendaftaranSekolah`, `AturanPindahan`, `CatatPembayaranSebelumMulai`, notifikasi `PendaftaranDibuatSekolah`, tes `PindahanPeralihanTest`.
  - Mengubah: model `Pendaftaran`, action `SimpanFormulirPendaftaran`, `KirimPendaftaran`, `UbahTingkatTujuan`, `BuatTagihanPenerimaan`, `BukaKembaliKeputusan`, `BatalkanPendaftaran`, `CatatPembayaran`, `AksiLog`, `PendaftaranResource`, `ManagePendaftaran`, `PeriksaPendaftaran` dan tampilannya, `PembayaranResource`, `ManagePembayaran`, Livewire `FormulirPendaftaran` dan tampilannya, alur 5 dan 12, db `pendaftaran`, ui 2 dan 8.
  - Hasil: Pint dan Larastan bersih, 1395 tes lulus. Belum dicek di browser: jendela Buat Pendaftaran, formulir yang diisi Operator, jendela Catat Sebelum Tanggal Mulai, dan isi email pendaftaran dibuat sekolah.
- [✓] ✅ Task 4.5 - Biaya penerimaan, pengunduran diri, NIS massal, Calon menjadi Aktif `[Sulit]` · Rujukan: alur 5 · Model: Opus high (Selesai)
  - Selesai bila: potongan pengunduran diri dan format NIS sesuai alur 5.
  - Spec: `docs/spec/4.5-calon-menjadi-aktif.md`. Keputusan pemilik projek: biaya pendaftaran tetap, sisa potongan menempel pada uang pangkal lalu seragam, mutu, dan SPP Juli, kelebihan dikembalikan mulai SPP Juli; Calon yang Aktif saat aktivasi langsung mendapat NIS lanjutan (alur 5).
  - Menambah: migrasi `ppdb_calon_aktif`, `app/Support/Ppdb/BiayaPenerimaan.php`, action `app/Actions/Ppdb/` (`BeriPengecualian`, `CabutPengecualian`, `CatatPengunduranDiri`, `SesuaikanTagihanPenerimaan`, `KembalikanKelebihanPengunduran`, `BeriNis`, `BuatNisMassal`, `JadikanAktif`, `BuatSppSusulan`, `TerapkanCalonPpdb`), resource `CalonMuridResource` dengan `ManageCalonMurid`, tes `CalonAktifTest` dan `CalonMuridHalamanTest`.
  - Mengubah: `AktifkanTahunAjaran`, `PeringatanAktivasi`, `CatatPengembalian`, `BatalkanPengembalian`, model `Pengembalian`, `AksiLog`, `Izin`, `PeriksaPendaftaran` dan tampilannya, `ManagePengembalian`, urutan menu `PeriodePpdbResource` dan `JenisDokumenResource`, `MenuPpdb`, `MenuPerPeranTest`, `UrutKolomTabelTest`, db `pengembalian`, ui 2, 6, dan 8.
  - Hasil: Pint dan Larastan bersih, 1379 tes lulus. Belum dicek di browser: halaman Calon Murid, ringkasan biaya penerimaan di Periksa Pendaftaran, tombol Kembalikan Kelebihan, dan isi email pembatalan.
- [✓] ✅ Task 4.6 - Menu Pendaftaran untuk calon wali di portal `[Sedang]` · Rujukan: ui 6, 8 · Model: Sonnet high (Selesai)
  - Selesai bila: calon wali melihat status, catatan perbaikan, berkas, dan tagihan biaya pendaftaran.
  - Spec: `docs/spec/4.6-pendaftaran-portal.md`. Keputusan pemilik projek: wali yang mendaftarkan adik melihat kartu Pendaftaran PPDB di Beranda selama pendaftarannya belum selesai (ui 6 dan 7).
  - Menambah: Livewire `RincianPendaftaran` dan tampilannya, komponen `resources/views/components/portal/daftar-tagihan.blade.php` dan `riwayat-bayar.blade.php`, tes `PendaftaranPortalTest`.
  - Mengubah: `routes/modul/ppdb.php`, `SesiAkun`, `StatusPendaftaran`, `KeuanganWali`, Livewire `PendaftaranSaya`, `FormulirPendaftaran`, `DaftarAkunPpdb`, `BerandaWali`, `TagihanWali`, `UnggahBuktiWali` dan tampilannya, notifikasi `StatusPendaftaranBerubah` dan `PendaftaranDibuatSekolah`, `components/layouts/portal.blade.php`, `navigasi-bawah.blade.php`, tes `AkunCalonWaliTest`, `FormulirPpdbHalamanTest`, `LoginTest`, `KerangkaTampilanTest`, ui 6, 7, dan 8.
  - Hasil: Pint dan Larastan bersih, 1403 tes lulus. Belum dicek di browser: menu Pendaftaran dan rinciannya, navigasi tiga menu, kartu Pendaftaran di Beranda, dan unggah bukti biaya pendaftaran.
- [✓] ✅ Task 4.7 - Gerbang tahap 4 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Skenario uji: pendaftaran online berjalan sampai Diterima, pendaftaran peralihan dibuat beserta pembayaran sebelum tanggal mulai, kuota penuh membuat pendaftar baru masuk daftar tunggu, dan pengunduran diri menghitung potongan dengan benar.
  - Prompt pemeriksaan browser: `docs/prompt/4.7-gerbang-tahap-4.md` (skenario A–D, tampilan staf E, publik dan portal ponsel F, termasuk butir Belum dicek dari 4.1–4.6). Menunggu laporan `docs/prompt/laporan-4.7.md`.
  - Laporan Gemini (`docs/prompt/laporan-4.7.md`): 54 lulus, 6 gagal, 10 temuan. Rencana perbaikan (commit `fix:` per temuan):
    - Sonnet high: T1 isian formulir PPDB yang sudah terisi dianggap kosong oleh validasi peramban saat draf, Perlu perbaikan, atau Isi Formulir dibuka.
    - Sonnet medium: T4 peringatan kuota penuh di formulir dan tombol Kirim; T5 kolom pelengkap tersembunyi bawaan di Periode, Calon Murid, Pengembalian; T6 keterangan potongan pengunduran diri di baris tagihan; T7 huruf bagian formulir; T8 email aktivasi pendaftar mandiri; T9 redaksi "PPDB PPDB", titik setelah alasan, kartu tagihan Daftar tunggu; T10 perataan kartu Beranda, sakelar mode memicu validasi di `/ppdb/daftar`, tema Turnstile gelap, tombol Buat NIS.
    - Bukan bug: T3 (pembayaran sebelum tanggal mulai memang tanpa kuitansi, spec 4.4). T2 diputuskan pemilik projek (opsi b): wali tanpa anak Aktif tetap melihat tiga menu calon wali (ui 6), dikerjakan bersama perbaikan Sonnet medium.
  - Prompt pemeriksaan ulang tahap 0–2: `docs/prompt/tahap-0-2-pemeriksaan.md`. Laporan Gemini (`docs/prompt/laporan-tahap-0-2.md`): 42 lulus, 3 gagal, 2 tidak dapat dicek, 10 temuan (kode di bawah memakai awalan L, misalnya L3 = T3 laporan itu). Rencana perbaikan digabung dengan 4.7:
    - [✓] Sesi 1, Sonnet high: 4.7-T1, L6 (klik latar halaman masuk memunculkan "Wajib diisi"), L7 (pesan peramban Inggris pada pilihan wajib dan "Choose File"), satu keluarga dengan validasi peramban; L3 (sisa waktu batas percobaan masuk tidak sesuai, akun terkunci sekitar 15 menit tetapi pesan menyebut detik).
      - Selesai 2026-12-04. `77abf81` 4.7-T1: pemeriksaan awal isian Blade berjalan sebelum `wire:model` mengisi nilai; kini ditunda (`$nextTick`) dan setiap isian diperiksa ulang tepat sebelum peramban memeriksa formulir (peristiwa `periksa-ulang` di `resources/js/validasi.js`). `7ba6403` L6, juga S3 dan 4.7-T10 butir 2 (sakelar mode di `/ppdb/daftar`): pesan tampil setelah isian diubah lalu ditinggalkan, atau saat dikirim (ui 4). `dbeaeea` L7: isian yang ditolak tanpa pesan sendiri mendapat pesan Indonesia dari `validasi.js`, dan halaman impor memakai tombol Pilih Berkas (`resources/views/filament/berkas-impor.blade.php`). `7a40293` L3: pesan menyebut tunggu terlama saat batas per IP dan per akun sama-sama aktif. `cdbe0cd` S1: tautan atur ulang yang tidak berlaku ditolak saat dibuka.
      - Dicek di browser lokal: draf Perlu perbaikan tidak lagi ditandai kosong, latar dan sakelar mode di `/login` tidak memunculkan pesan, pilihan wajib Tambah Murid berpesan "Pilih salah satu.", tombol Pilih Berkas di Impor Murid (mode gelap). Belum dicek: Turnstile di mode gelap (4.7-T10, sesi 2).
    - [✓] Sesi 2, Sonnet medium: 4.7-T2, T4–T10; L2 (akar cluster `/staf/pembayaran`, `/staf/tagihan`, `/staf/kas`, `/staf/tahun-ajaran-dan-kelas`, `/staf/ppdb` terbuka kosong bagi peran tanpa izin), L5 (lonceng tidak berkurang setelah Tandai Semua Dibaca), L8 (kolom Aksi Tahun Ajaran di 1280 px), L9 (tepi ilustrasi kartu sambutan dan jarak tombol bilah atas di 390 px), L10 (teks Data Akun di Profil, judul grup izin ganda).
      - Selesai 2026-12-04. T2: portal memakai `Akun::adalahCalonWali()` (tanpa anak Aktif) untuk menu dan Beranda. T4: formulir yang belum pernah dikirim memperingatkan kuota penuh dan tombolnya menjadi Kirim ke Daftar Tunggu. T5 dan L8: kolom pelengkap Calon Murid dan Pengembalian tersembunyi bawaan, kolom Periode dan Tahun Ajaran dipadatkan menjadi dua baris. T6: `tagihan.keterangan` tampil di bawah nama tagihan (Daftar Tagihan, Periksa Pendaftaran, portal). T7: huruf bagian A–E. T8: `TautanAktivasi` bermode `mandiri` untuk pendaftar PPDB. T9: `NotifikasiSistem::kalimat()` memberi titik setelah alasan dan catatan, tanpa "PPDB PPDB", kartu tagihan Daftar tunggu berkalimat sendiri. T10: tautan kartu Beranda sejajar, Turnstile mengikuti mode gelap aplikasi, tombol tambah bilah alat tetap di kanan saat terlipat. L2: trait `App\Filament\Support\ClusterBerizin` di semua cluster. L5: peristiwa `DaftarNotifikasi::PERISTIWA_DIBACA` antara lonceng dan halaman notifikasi. L9: tepi ilustrasi memudar dan jarak tombol bilah atas di ponsel. L10: teks Profil dan label kelompok izin "Izin <modul>". Pint dan Larastan bersih, 1422 tes lulus. Belum dicek di browser: semua butir di `docs/prompt/4.7-cek-ulang.md`.
    - Bukan bug: L1 (foto profil staf tidak ada di PRD, harapan prompt keliru), L4 (impor hanya dapat disimpan jika tanpa kesalahan, arsi 6). B4–B5 (lupa kata sandi) diulang lewat `docs/prompt/tahap-0-2-b4-b5.md`, dengan langkah Turnstile dikerjakan pemilik projek karena Gemini menolak berinteraksi dengan Turnstile. Laporannya (`docs/prompt/laporan-tahap-0-2-b4-b5.md`): 6 lulus. Temuan S2 (Turnstile putih di mode gelap) dan S3 (sakelar mode memunculkan "Wajib diisi") sama dengan 4.7-T10 dan L6. Temuan baru S1 (tautan atur ulang yang sudah dipakai baru ditolak setelah formulir dikirim, sebaiknya langsung saat dibuka) masuk sesi 1.
  - Cek ulang pertama (`docs/prompt/4.7-cek-ulang.md`, laporan `docs/prompt/laporan-4.7-cek-ulang.md`): 19 lulus, dua temuan tampilan ringan. `3bdc58f` U1: lencana status kartu Tagihan Periksa Pendaftaran tidak terpotong. `57c1681` U2: tombol ikon sisi kanan bilah atas tanpa margin negatif bawaan Filament. Cek ulang kedua (`docs/prompt/4.7-cek-ulang-2.md`, laporan `docs/prompt/laporan-4.7-cek-ulang-2.md`): 2 lulus, tanpa temuan. Selesai 2026-12-04.
  - Prompt gerbang berikutnya: langkah yang mengirim formulir ber-Turnstile ditulis sebagai langkah pemilik projek.

## Tahap 4A — Penyesuaian EMIS

Keputusan pemilik projek 2026-12-06 setelah penjelajahan EMIS dan EMIS GTK (`docs/analisis-emis.md`). Dikerjakan sebelum Tahap 5, karena mengubah pilihan isian yang sudah dipakai formulir PPDB. Pemeriksaan browser tahap ini ikut dalam gerbang tahap 5 (Task 5.7).

- [✓] ✅ Task 4A.1 - Samakan pilihan isian dengan EMIS `[Sedang]` · Rujukan: db (murid), alur 4–5 · Model: Sonnet high (Selesai)
  - Mengganti pilihan agama, pendidikan, pekerjaan, dan penghasilan orang tua dengan pilihan EMIS (db, tabel `murid`), serta menambah enum pilihan baru untuk Task 4A.2 dan 4A.3: yang membiayai, status tempat tinggal, transportasi, jarak, waktu tempuh, kebutuhan khusus, disabilitas, cita-cita, hobi, dan alasan keluar. Formulir PPDB, formulir murid, impor murid, tes, dan data contoh disesuaikan.
  - Selesai bila: semua pilihan sama dengan daftar di `referensi/emis/laporan.md`, dan formulir PPDB, formulir murid, serta impor murid memakainya.
  - Spec: `docs/spec/4A.1-pilihan-emis.md`. Keputusan pemilik projek: pilihan disamakan dengan EMIS (analisis EMIS bagian 11, no. 1).
  - Menambah: enum `app/Enums/Kesiswaan/` `YangMembiayai`, `StatusTempatTinggal`, `Transportasi`, `JarakKeSekolah`, `WaktuTempuh`, `KebutuhanKhusus`, `Disabilitas`, `CitaCita`, `Hobi`, `AlasanKeluar`, dan tes `tests/Unit/PilihanEmisTest.php`.
  - Mengubah: enum `Agama`, `PendidikanOrangTua`, `PekerjaanOrangTua`, `PenghasilanOrangTua` (kode dan nama sama dengan EMIS), `DataMuridUji`, `DataPpdbUji`, `MuridTest`, `MuridHalamanTest`.
  - Hasil: Pint dan Larastan bersih, 497 tes Unit, Kesiswaan, dan PPDB lulus. Belum dicek di browser: dropdown formulir PPDB, formulir murid, dan template impor (ikut Task 5.7).
- [✓] ✅ Task 4A.2 - Kolom murid, kebutuhan khusus dan disabilitas, wali, dan alasan keluar `[Sulit]` · Rujukan: alur 4–5, db · Model: Sonnet high (Selesai)
  - Kolom baru di `murid` (db): kebutuhan khusus dan disabilitas di formulir PPDB pertama, kolom data tambahan, kewarganegaraan dan domisili orang tua, kolom wali, dan `alasan_keluar` di aksi Pindah dan Keluar. Bagian wali hanya muncul jika ayah dan ibu sama-sama meninggal atau tidak diketahui. Pemeriksaan NIK lewat AJAX mengikuti aturan alur 5 (tidak membocorkan anak orang lain ke wali).
  - Selesai bila: formulir PPDB menyimpan dan menyalin kebutuhan khusus dan disabilitas ke murid, bagian wali muncul dan tersembunyi sesuai status orang tua, dan AJAX NIK tidak menampilkan anak yang bukan milik akun wali.
  - Spec: `docs/spec/4A.2-kolom-murid-emis.md`. Keputusan: keterangan keluar wajib hanya jika alasan Lainnya, impor Excel hanya menambah Kebutuhan Khusus dan Disabilitas, Operator mengisi data tambahan lewat tab di formulir murid.
  - Menambah: migrasi `murid_data_emis`, enum `DomisiliOrangTua` dan `JenisImunisasi`, `App\Support\Kesiswaan\KelengkapanDataTambahan`, action `PeriksaNikAnak`, tes `MuridDataEmisTest`.
  - Mengubah: model `Murid`, `AturanIsianMurid`, `SimpanMurid`, `UbahStatusMurid`, `BatalkanStatusMurid`, `TerapkanRencanaKenaikan`, `TerimaPendaftaran`, `MuridForm`, `MuridInfolist`, `LihatMurid`, `FormulirPendaftaran` (Livewire dan tampilan), `KolomImporMurid`, `PeriksaImporMurid`, dan tes terkait.
  - Hasil: Pint dan Larastan bersih, 1500 tes lulus. Belum dicek di browser: tab Data Tambahan dan Wali di formulir murid, jendela Ubah Status, peringatan NIK di formulir PPDB, dan template impor (ikut Task 5.7).
- [✓] ✅ Task 4A.3 - Data tambahan EMIS oleh wali `[Sulit]` · Rujukan: alur 5, ui 6–7 · Model: Sonnet high (Selesai)
  - Halaman Data Tambahan di portal wali dengan peta pemilih koordinat (Leaflet dan OpenStreetMap), banner pengingat di Beranda sampai lengkap, notifikasi saat pendaftaran Diterima, dan pengisian atas nama wali oleh Operator. Bukan syarat Aktif dan tidak memblokir portal.
  - Selesai bila: banner tampil setelah Diterima, hilang setelah isian wajib terisi, wali tidak dapat membuka data murid lain, dan koordinat tidak terlihat peran tanpa izin.
  - Spec: `docs/spec/4A.3-data-tambahan-wali.md`. Keputusan: banner hanya untuk murid yang diterima lewat PPDB, Leaflet dibundel lewat Vite dengan ubin OpenStreetMap, Operator mengisi lewat tab di formulir murid (4A.2). Izin berupa `MuridPolicy::isiDataTambahan()`.
  - Menambah: Livewire `App\Livewire\Wali\DataTambahanMurid`, action `SimpanDataTambahanMurid`, notifikasi `DataTambahanDiminta`, `resources/js/peta-lokasi.js` (paket npm `leaflet`), relasi `Murid::pendaftaran()`, tes `DataTambahanMuridTest`.
  - Mengubah: `BerandaWali` (banner), `KabariPendaftaran`, `TerimaPendaftaran`, `MuridPolicy`, `KelengkapanDataTambahan`, `SimpanMurid`, rute portal, `vite.config.js`, alur 12.
  - Hasil: Pint dan Larastan bersih, 1519 tes lulus. Belum dicek di browser: peta dan geolokasi, banner Beranda, dan email ajakan (ikut Task 5.7).
- [✓] ✅ Task 4A.4 - Pengaturan identitas sekolah tambahan `[Mudah]` · Rujukan: db (pengaturan) · Model: Sonnet medium (Selesai)
  - Kunci baru: `nama_yayasan`, `akta_notaris`, `akreditasi`, `sk_izin_operasional`, `tahun_berdiri`, beserta isiannya di halaman Pengaturan.
  - Selesai bila: kunci dapat diubah Admin, dicatat di log aktivitas, dan terbaca lewat `App\Support\Pengaturan`.
  - Menambah lima kunci di `KunciPengaturan` (`NamaYayasan`, `AktaNotaris`, `Akreditasi`, `SkIzinOperasional`, `TahunBerdiri` 1900 sampai tahun ini) dan isiannya di bagian Identitas halaman Pengaturan. Tes baru di `PengaturanTest`. Belum dicek di browser: tampilan isian baru.
- [✓] ✅ Task 4A.5 - Profil pegawai `[Sedang]` · Rujukan: alur 10, db · Model: Sonnet high (Selesai)
  - Tabel `profil_pegawai` memuat `nip` dan `jabatan` (dipindah dari `akun`: migrasi baru menghapus kedua kolom dari `akun`, dan `$fillable` model `Akun` serta catatan di `UbahAkunStaf` disesuaikan; belum ada halaman yang memakainya). Halaman Profil Pegawai untuk Operator dan Admin, tombol Lengkapi Profil di rincian akun pegawai yang belum punya profil, dan tampil di rincian akun pegawai.
  - Selesai bila: profil dapat dibuat dan diubah oleh pemegang izin, NIK unik, akun wali tidak punya profil pegawai, dan kolom `nip` dan `jabatan` tidak ada lagi di `akun`.
  - Spec: `docs/spec/4A.5-profil-pegawai.md`. Keputusan: izin baru `pegawai.kelola` (bawaan Operator dan Admin), kelompok menu Kepegawaian, pegawai melihat profilnya sendiri di halaman Profil tanpa NIK dan NUPTK.
  - Menambah: migrasi `create_profil_pegawai_table` (menyalin lalu menghapus `akun.nip` dan `akun.jabatan`), model `app/Models/Sistem/ProfilPegawai.php`, enum `StatusKepegawaian`, `ProfilPegawaiPolicy`, action `SimpanProfilPegawai`, resource `ProfilPegawaiResource` dengan `ManageProfilPegawai` (aksi `ProfilPegawaiResource::aksiProfil()` dipakai juga di Manajemen Akun), tes `ProfilPegawaiTest` dan `ProfilPegawaiHalamanTest`.
  - Mengubah: model `Akun` (`profilPegawai()`, `$fillable`), `Izin`, `PeranBawaan`, `AkunStafResource` (kolom Jabatan dan NIP, aksi profil), `UbahAkunStaf` (catatan), `StafPanelProvider` (kelompok Kepegawaian), tampilan halaman Profil, `IzinPeranTest`, `MenuPerPeranTest`, `UrutKolomTabelTest`, alur 1 dan 10, ui (menu).
  - Hasil: Pint dan Larastan bersih, 1476 tes lulus. Belum dicek di browser: halaman Profil Pegawai, jendela Lengkapi Profil, dan bagian Data Kepegawaian di halaman Profil (ikut Task 5.7).

## Tahap 5 — Laporan dan EMIS

- [✓] ✅ Task 5.1 - Rekap tunggakan `[Sedang]` · Rujukan: alur 6–7 · Model: Sonnet high (Selesai)
  - Selesai bila: angka rekap sama dengan jumlah sisa tagihan per murid dan per kelas.
  - Spec: `docs/spec/5.1-rekap-tunggakan.md`. Keputusan: menu Laporan Keuangan berupa cluster baru di kelompok Keuangan, dan tagihan pendaftar yang belum menjadi murid ikut total dan rekap per kelas sebagai baris tersendiri.
  - Menambah: cluster `app/Filament/Clusters/MenuLaporanKeuangan.php`, `App\Support\Keuangan\RekapTunggakan`, halaman `App\Filament\Pages\Keuangan\RekapTunggakan`, tampilan `resources/views/filament/keuangan/rekap-tunggakan.blade.php` dan `rincian-tunggakan.blade.php`, tes `RekapTunggakanTest`.
  - Mengubah: `MenuPerPeranTest` dan `UrutKolomTabelTest`.
  - Hasil: Pint dan Larastan bersih. Belum dicek di browser: kartu ringkasan, rekap per kelas, dan jendela Rincian (ikut Task 5.7).
- [✓] ✅ Task 5.2 - Laporan keuangan `[Sedang]` · Rujukan: alur 7 · Model: Sonnet high (Selesai)
  - Selesai bila: laporan bulanan per akun dan semua akun sesuai isi yang tertulis di alur 7.
  - Spec: `docs/spec/5.2-laporan-keuangan.md`. Keputusan: laporan tabungan berisi rekap periode dan saldo per kelas (saldo per murid dan pembagian akhir tahun sudah ada di menu Tabungan), dan PDF laporan tidak dikerjakan karena tidak ada task Tahap 5 yang memuatnya (ditanyakan ke pemilik projek).
  - Menambah: `App\Support\Keuangan\LaporanKas`, `LaporanTabungan`, halaman `App\Filament\Pages\Keuangan\LaporanKas` dan `LaporanTabungan`, tampilan `resources/views/filament/keuangan/laporan-kas.blade.php` dan `laporan-tabungan.blade.php`, tes `LaporanKasTest` dan `LaporanTabunganTest`.
  - Mengubah: `MenuPerPeranTest`.
  - Hasil: Pint dan Larastan bersih. Belum dicek di browser: kedua halaman laporan (ikut Task 5.7).
- [✓] ✅ Task 5.3 - Ekspor Excel laporan `[Mudah]` · Rujukan: arsi 6 · Model: Sonnet medium (Selesai)
  - Selesai bila: angka tersimpan sebagai angka, dan judul serta saringan tertulis di atas tabel.
  - Atas permintaan pemilik projek (2026-12-07), PDF laporan (A4, berkop, arsi 6 "PDF lain") ikut dikerjakan di task ini, karena tidak ada task lain yang memuatnya.
  - Menambah: `App\Support\Keuangan\BentukLaporan`, `App\Support\Ekspor\BukuLaporan`, `App\Http\Controllers\Keuangan\UnduhLaporanKeuangan` (rute `laporan-keuangan.unduh`, izin `laporan_keuangan.lihat`), tampilan `resources/views/cetak/laporan-keuangan.blade.php`, tes `UnduhLaporanKeuanganTest`.
  - Mengubah: `LembarExcel` (format angka dan baris Jumlah), halaman `LaporanKas`, `LaporanTabungan`, dan `RekapTunggakan` (tombol Excel dan PDF mengikuti pilihan di halaman).
  - Hasil: Pint dan Larastan bersih. Belum dicek di browser dan di Excel: tombol, tampilan PDF, dan isi berkas (ikut Task 5.7).
- [✓] ✅ Task 5.4 - Ekspor EMIS murid `[Sedang]` · Rujukan: arsi 6, arsi 8 · Model: Sonnet high (Selesai)
  - Dua lembar: urutan layar isian EMIS dan ringkas seperti ekspor daftar siswa EMIS (arsi 6).
  - Selesai bila: urutan dan nama kolom sama dengan layar isian EMIS dan ekspor daftar siswa EMIS (`referensi/emis/laporan.md`), dan kolom wali terisi dari orang tua jika wali tidak dicatat.
  - Spec: `docs/spec/5.4-ekspor-emis-murid.md`. Keputusan: isian EMIS yang tidak disimpan TELAGA tidak dibuat kolom kosong, tombol ada di halaman Murid dengan pilihan cakupan status dan kelas, nomor telepon anak diambil dari ayah, ibu, lalu wali.
  - Menambah: `App\Support\Ekspor\BukuEmisMurid`, `App\Actions\Kesiswaan\EksporEmisMurid`, tes `EksporEmisMuridTest`.
  - Mengubah: `DaftarMurid` (tombol Ekspor EMIS).
  - Hasil: Pint dan Larastan bersih. Belum dicek di browser dan di Excel: jendela Ekspor EMIS dan isi berkas dibandingkan dengan layar EMIS (ikut Task 5.7).
- [✓] ✅ Task 5.5 - Panel Kelengkapan Data murid `[Sedang]` · Rujukan: alur 4, ui 7 · Model: Sonnet high (Selesai)
  - Selesai bila: hitungan terisi per isian sama dengan hitungan manual dari data contoh, murid yang kosong dapat dibuka dari daftar, dan panel tidak mengubah data.
  - Spec: `docs/spec/5.5-panel-kelengkapan-data.md`. Keputusan: isian wajib mengikuti kolom Wajib di rincian siswa EMIS ditambah isian wajib data tambahan TELAGA; isian orang tua yang meninggal dan wali yang tidak diperlukan tidak dihitung kosong; izin `murid.ubah`.
  - Menambah: `App\Support\Kesiswaan\KelengkapanMurid`, halaman `App\Filament\Pages\Kesiswaan\KelengkapanData`, tampilan `resources/views/filament/pages/kesiswaan/kelengkapan-data.blade.php`, tes `KelengkapanDataTest`.
  - Mengubah: urutan menu `AkunWaliResource` dan `ImporMurid` (mengikuti ui 6), `MenuPerPeranTest`, `UrutKolomTabelTest`.
  - Hasil: Pint dan Larastan bersih. Belum dicek di browser: tampilan panel (ikut Task 5.7).
- [✓] ✅ Task 5.6 - Excel Daftar GTK dan Excel papan data sekolah `[Sedang]` · Rujukan: alur 4, alur 10, arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: Daftar GTK memuat kolom `Daftar_GTK` EMIS dari profil pegawai, dan Excel papan data memuat tabel pendidik dan rekap murid per tahun ajaran yang cocok dengan hitungan manual.
  - Spec: `docs/spec/5.6-excel-gtk-dan-papan-data.md`. Keputusan: Guru dan Kepala RA masuk lembar Guru, lainnya Tenaga Kependidikan; Password Awal tidak diekspor; papan data dua lembar; kolom Keterangan tabel pendidik berisi status sertifikasi.
  - Menambah: `App\Support\Ekspor\LembarExcel`, `BukuDaftarGtk`, `BukuPapanData`, `App\Support\Kesiswaan\RekapMuridPerTahun`, `App\Actions\Sistem\EksporDaftarGtk`, `EksporPapanData`, tes `ExcelGtkDanPapanDataTest`.
  - Mengubah: `ManageProfilPegawai` (dua tombol unduh).
  - Hasil: Pint dan Larastan bersih. Belum dicek di Excel dan di browser (ikut Task 5.7).
- [✓] ✅ Task 5.8 - Operator membetulkan isian pendaftaran dan peringatan NIK untuk wali `[Sedang]` · Rujukan: alur 5 · Model: Sonnet high (Selesai)
  - Keputusan pemilik projek 2026-12-07 (lihat alur 5): Operator (`ppdb.daftarkan`) mengubah isian formulir pendaftaran langsung saat Dikirim atau Perlu perbaikan, dengan alasan wajib, log nama isian (tanpa nilai), dan notifikasi ke wali. Wali mendapat pesan umum tanpa nama jika NIK sudah dipakai anak lain, dengan pembatasan 10 pemeriksaan per menit per akun (`PeriksaNikAnak`, `FormulirPendaftaran`).
  - Selesai bila: tes menutup izin, status yang boleh, log tanpa nilai, notifikasi, pesan wali (milik sendiri, milik orang lain, tanpa kebocoran nama), dan pembatasan.
  - Spec: `docs/spec/5.8-betulkan-isian-pendaftaran.md`. Keputusan: pembatasan 10 per menit hanya untuk akun wali (formulir murid staf memanggil pemeriksaan di setiap render); notifikasi wali tanpa email.
  - Menambah: `BetulkanIsianPendaftaran`, `IsianPendaftaranDibetulkan`, `AksiLog::PpdbBetulkanIsian`, rute `ppdb.formulir.betulkan`, tes `BetulkanIsianPendaftaranTest`.
  - Mengubah: `PeriksaNikAnak`, `PendaftaranPolicy`, `KabariPendaftaran`, `SimpanFormulirPendaftaran::isi()` (public), `FormulirPendaftaran` (mode `betulkan`) dan tampilannya, `PeriksaPendaftaran` (tombol Betulkan Isian), tes lama pesan NIK wali.
  - Hasil: 15 tes baru, seluruh suite 1625 tes lulus, Pint dan Larastan bersih. Belum dicek di browser: mode pembetulan dan tombol Betulkan Isian (ikut Task 5.7).
- [✓] ✅ Task 5.9 - Jarak dan waktu tempuh otomatis lewat OpenRouteService `[Sedang]` · Rujukan: alur 5 (Data tambahan untuk EMIS), arsi 3-4 · Model: Sonnet high (Selesai)
  - Keputusan pemilik projek 2026-12-07 (lihat alur 5). Spec ditulis lebih dulu, termasuk pengecekan kuota dan syarat gratis OpenRouteService yang berlaku, lalu disetujui sebelum coding. Dipakai di halaman Data Tambahan wali dan tab Data Tambahan formulir murid.
  - Selesai bila: usulan jarak dan waktu tempuh muncul setelah koordinat terisi dan dapat diubah, layanan dipalsukan di tes (tanpa panggilan sungguhan), kegagalan layanan tidak menghalangi simpan, koordinat tidak masuk log, dan kunci hanya di `.env`.
  - Spec: `docs/spec/5.9-jarak-otomatis-openrouteservice.md`. Keputusan: lewat tombol (bukan otomatis), host `api.heigit.org`, kuota akun 2.000 per hari dan 40 per menit, batas sendiri 20 per jam per akun dan 600 per hari sistem.
  - Menambah: `App/Support/Peta/HitungJarakSekolah`, `HasilJarak`, tes `JarakSekolahOtomatisTest` (22).
  - Mengubah: `config/services.php`, `.env.example`, `DataTambahanMurid` dan tampilannya, `MuridForm` (aksi Hitung Otomatis), alur 5, arsi 4.
  - Hasil: 22 tes baru, seluruh suite 1647 tes lulus, Pint dan Larastan bersih. Belum dicek di browser dengan panggilan sungguhan, dan syarat atribusi resmi HeiGIT (ikut Task 5.7).
- [✓] ✅ Task 5.7 - Gerbang tahap 5 `[Mudah]` · Model: Sonnet medium (dikerjakan setelah Task 5.8 dan 5.9; prompt ditambah butir keduanya dan butir kata kerja tombol yang belum diaudit)
  - Prompt pemeriksaan browser: `docs/prompt/5.7-gerbang-tahap-5.md` (laporan keuangan A, ekspor EMIS B, Kelengkapan Data C, Excel GTK dan papan data D, butir Tahap 4A E, tampilan umum F). Cek ulang 3 bersih (`docs/prompt/laporan-5.7-cek-ulang-3.md`: 9 lulus, 0 gagal; satu temuan tampilan ringan, kotak peringatan NIK, sudah dipindah di bawah baris NIK anak). Tersisa untuk pemilik projek di Task P.6: Excel/LibreOffice sungguhan, cetak kertas, dan tombol Gunakan Lokasi Saya.
  - Skenario uji: laporan bulan contoh cocok dengan hitungan manual dari data contoh, dan ekspor EMIS dibandingkan dengan layar EMIS. Pemeriksaan browser Tahap 4A ikut di sini: dropdown pilihan EMIS di formulir PPDB, formulir murid, dan template impor; peringatan NIK di formulir PPDB dan formulir murid (muncul setelah kolom NIK ditinggalkan); tab Data Tambahan dan tab Wali bersyarat di formulir murid (tab Wali muncul saat status ayah dan ibu diubah); jendela Ubah Status dengan alasan keluar; halaman Data Tambahan wali (peta OpenStreetMap berpusat di sekolah, ketuk dan geser pin, Gunakan Lokasi Saya termasuk pesan izin ditolak, pin mengikuti isian lintang dan bujur, tampilan ponsel); banner di Beranda wali; email ajakan melengkapi data tambahan; Profil Pegawai, jendela Lengkapi Profil, dan bagian Data Kepegawaian di halaman Profil. Tombol lokasi meminta izin peramban, jadi langkah itu dikerjakan pemilik projek.

## Tahap 6 — Absensi murid dan pengumuman

- [✓] ✅ Task 6.1 - Hari sekolah dan hari libur `[Mudah]` · Rujukan: alur 8 · Model: Sonnet medium (Selesai)
  - Selesai bila: hari libur tidak dihitung sebagai hari sekolah.
  - Menambah: migrasi `hari_libur`, `App\Models\Absensi\HariLibur`, `App\Support\Absensi\KalenderSekolah`, action `SimpanHariLibur` dan `HapusHariLibur`, `HariLiburPolicy`, halaman Hari Libur (`HariLiburResource`, menu Absensi, izin `absensi.hari_libur`), kode log `hari_libur.simpan` dan `hari_libur.hapus`, tes `HariLiburTest`.
  - Mengubah: `MenuPerPeranTest` dan `UrutKolomTabelTest` (baris Hari Libur).
  - Belum dikerjakan: penghapusan absensi saat tanggal dijadikan libur (tabel absensi dibuat Task 6.2; kerangkanya sudah ada, termasuk pilihan konfirmasi di formulir). Belum dicek di browser (ikut Task 6.7).
  - Hasil: 1664 tes lulus, Pint dan Larastan bersih.
- [✓] ✅ Task 6.2 - Absensi kelas harian dan rekap `[Sedang]` · Rujukan: alur 8 · Model: Sonnet high (Selesai)
  - Selesai bila: absensi diisi dari ponsel, dan hari yang belum diisi berstatus Belum diisi.
  - Menambah: migrasi `absensi_kelas` dan `absensi_murid`, `StatusAbsensi`, model `AbsensiKelas` dan `AbsensiMurid`, action `SimpanAbsensiKelas`, `App\Support\Absensi\RekapAbsensi` dan `BentukRekapAbsensi`, halaman `AbsensiKelasHarian`, `AbsensiBelumDiisi`, `RekapAbsensiKelas`, unduhan `UnduhRekapAbsensi` (`routes/modul/absensi.php`), kode log `absensi.simpan`, tes `AbsensiKelasTest`. Spec: `docs/spec/6.2-absensi-kelas.md`.
  - Mengubah: `SimpanHariLibur` (penghapusan absensi saat tanggal dijadikan libur), `MenuPerPeranTest`.
  - Belum dicek di browser (ikut Task 6.7).
- [✓] ✅ Task 6.3 - Pengajuan izin dan sakit dari wali `[Sedang]` · Rujukan: alur 8 · Model: Sonnet high (Selesai)
  - Selesai bila: pengajuan yang diterima wali kelas mengisi absensi sesuai alur 8.
  - Menambah: migrasi `pengajuan_izin` (plus kunci asing `absensi_murid.pengajuan_izin_id`), `JenisPengajuanIzin`, `StatusPengajuanIzin`, model `PengajuanIzin`, action `AjukanIzin`, `BatalkanPengajuanIzin`, `ProsesPengajuanIzin`, `KabariPengajuanIzin`, notifikasi `PengajuanIzinBaru` dan `PengajuanIzinDiproses`, `PengajuanIzinPolicy`, `PengajuanIzinResource` (halaman Pengajuan Izin), `LampiranIzinBerkas`, kode log `pengajuan_izin.*`, tes `PengajuanIzinTest`. Spec: `docs/spec/6.3-pengajuan-izin.md`.
  - Mengubah: `AbsensiKelasHarian` (ringkasan pengajuan menunggu), `RekapAbsensi::hariEfektif` (opsi tanpa batas hari ini), `config/berkas.php`, `MenuPerPeranTest`, `UrutKolomTabelTest`.
  - Untuk Task 6.4: wali mengajukan lewat `AjukanIzin::handle($wali, $data, $lampiran)` dan membatalkan lewat `BatalkanPengajuanIzin`; status dan alasan tolak dibaca dari `PengajuanIzin` (`akun_id`/`murid_id`), lampiran dibuka lewat `route('berkas', ['jenis' => 'lampiran-izin', 'id' => ...])`, dan rute `portal.absensi` sudah ada sebagai placeholder.
  - Belum dicek di browser (ikut Task 6.7).
- [✓] ✅ Task 6.4 - Absensi di portal wali `[Mudah]` · Rujukan: alur 8, ui 8 · Model: Sonnet medium (Selesai)
  - Selesai bila: wali melihat rekap per bulan dan dapat mengajukan izin atau sakit.
  - Menambah: `RekapAbsensi::perMuridBulan()`, Livewire `AbsensiWali` (rekap bulanan anak terpilih, tanggal tidak hadir, daftar pengajuan dengan status, alasan tolak, lampiran, dan Batalkan lewat dialog) dan `AjukanIzinWali` (formulir pengajuan, meneruskan ke `AjukanIzin`), rute `portal.absensi` dan `portal.absensi.ajukan`, kartu Kehadiran di `BerandaWali`, tes `AbsensiWaliTest` (15).
  - Mengubah: `routes/modul/beranda.php`, menu bawah portal (`portal.absensi*`), `BerandaWali`.
  - Belum dicek di browser (ikut Task 6.7).
- [✓] ✅ Task 6.5 - Pengumuman `[Sedang]` · Rujukan: alur 8 · Model: Sonnet high (Selesai)
  - Selesai bila: penerima, lampiran, tanda dibaca, dan email sesuai alur 8.
  - Menambah: migrasi `pengumuman`, `lampiran_pengumuman`, `penerima_pengumuman`, `StatusPengumuman`, `SasaranPengumuman`, model `Pengumuman` dan `LampiranPengumuman`, `PenentuPenerima`, `PengumumanWali`, action `SimpanPengumuman`, `TerbitkanPengumuman`, `TarikPengumuman`, `HapusPengumuman`, `BacaPengumuman`, `AturanPengumuman`, notifikasi `PengumumanBaru`, `PengumumanPolicy`, `PengumumanResource` (halaman Pengumuman), Livewire `DaftarPengumumanWali` dan `IsiPengumumanWali`, `LampiranPengumumanBerkas`, kode log `pengumuman.*`, tes `PengumumanTest`. Spec: `docs/spec/6.5-pengumuman.md`.
  - Mengubah: `BerandaWali` dan view-nya (kartu Pengumuman), `routes/modul/beranda.php`, `config/berkas.php`, `AksiLog`, `MenuPerPeranTest`, `UrutKolomTabelTest`.
  - Untuk Task 6.6: pengumuman milik pembuat dibaca lewat `PengumumanResource::getEloquentQuery()`; jumlah belum dibaca wali lewat `PengumumanWali::belumDibaca($akun)`.
  - Belum dicek di browser (ikut Task 6.7).
- [✓] ✅ Task 6.6 - Beranda Operator dan Guru `[Mudah]` · Rujukan: ui 7 · Model: Sonnet medium (Selesai)
  - Selesai bila: pekerjaan yang menunggu kedua peran tampil di beranda.
  - Menambah: `BerandaOperator` (pendaftaran PPDB perlu diperiksa, kelas belum diisi hari ini, pengajuan izin menunggu) dan `BerandaGuru` (absensi kelas hari ini, pengajuan izin dari wali, setoran tabungan kelas belum diposting), `RekapAbsensi::kelasBelumDiisiPada()`, didaftarkan di `SusunBeranda::PENYEDIA`, tes `BerandaOperatorGuruTest` (12).
  - Belum ada (menunggu modulnya): butir surat draf Operator (Tahap 9), absen pegawai Guru (Tahap 8), dan draf rapor Guru (Tahap 7). Penyedia Kepala RA juga belum ada.
  - Mengubah: `BerandaTest` dan `KerangkaTampilanTest` (sapaan kini hanya untuk Kepala RA).
- [✓] ✅ Task 6.7 - Gerbang tahap 6 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Prompt pemeriksaan browser: `docs/prompt/6.7-gerbang-tahap-6.md` (hari libur A, absensi dari ponsel B, pengajuan sakit diproses wali kelas C, pengumuman D, beranda Operator dan Guru E, tampilan umum F; memuat butir "Belum dicek" Task 6.1 sampai 6.6). Laporan awal sudah diperbaiki. Langkah berikutnya: pemilik projek menjalankan `docs/prompt/6.7-cek-ulang.md` di Gemini, laporannya dibaca, lalu Task 6.7 dicentang setelah bersih.
  - Skenario uji: guru mengisi absensi dari ponsel, wali mengajukan sakit lalu wali kelas memprosesnya, dan pengumuman kelas hanya sampai ke wali kelas itu.

## Tahap 7 — Rapor

- [✓] ✅ Task 7.1 - Contoh PDF rapor dari data contoh, dicocokkan dengan template sebelum coding fitur `[Sedang]` · Rujukan: arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: pemilik projek dan Kepala RA menyetujui tata letak contoh PDF. Pemilik projek sudah menyetujui pada 2026-12-07 setelah gambar maskot di kaki halaman dihapus dan kepala rapor digeser ke kiri; Kepala RA ikut melihat saat gerbang 7.8.
  - Kondisi 2026-12-07: contoh sudah dibuat (9 halaman, urutan bagian sama dengan template), tinggal menunggu persetujuan. Spec: `docs/spec/7.1-contoh-pdf-rapor.md`. Dibuat ulang dengan `php artisan telaga:contoh-rapor` (bawaan ke `storage/app/contoh/rapor-contoh.pdf`).
  - Menambah: `resources/views/cetak/rapor.blade.php`, `App\Support\Rapor\{RaporPdf, KotakFoto, ContohRapor}`, perintah `telaga:contoh-rapor`, `tests/Feature/Rapor/ContohRaporTest.php` (5). Latar bergambar template sengaja tidak dipakai (keputusan teknis di spec).
  - Revisi 2026-12-07 (permintaan pemilik projek): tampilan mengikuti template Word (font Arimo/Tinos/Carlito, kaki halaman `{nomor} | LCPA`, latar dan maskot, latar Dokumentasi Kegiatan sendiri). Latar dapat diganti Operator dan Kepala RA di halaman Tampilan Rapor (`LatarRapor`, `SimpanLatarRapor`, `TampilanRapor`), bagian capaian dinamis A sampai Z (`TambahBagianCapaian`, `HapusBagianCapaian`), dan izin `rapor.atur` kini dipegang Admin, Operator, Kepala RA (migrasi `2026_12_08_000003`). Tes: `TampilanDanBagianRaporTest` (20).
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1868 lulus.
- [✓] ✅ Task 7.2 - Template, butir capaian, daftar isian `[Sulit]` · Rujukan: alur 9 · Model: Sonnet high (Selesai)
  - Selesai bila: isi rapor mengikuti template 2026/2027 beserta lampiran 8 Dimensi.
  - Spec: `docs/spec/7.2-template-rapor.md`. Migrasi `2026_12_08_000001_create_template_rapor_tables`.
  - Menambah: model `BagianCapaian`, `ButirCapaian`, `DaftarRapor`; enum `JenisDaftarRapor`, `TingkatCapaian`; `TemplateRaporBawaan`; action `SiapkanTemplateRapor`, `SimpanBagianCapaian`, `SimpanButirCapaian`, `SimpanDaftarRapor`; `TemplateRaporBawaanSeeder`; kebijakan `ButirCapaianPolicy`, `DaftarRaporPolicy`; halaman Template Rapor dan Daftar Isian Rapor (kelompok Rapor, Admin); `TemplateRaporTest` (23).
  - Mengubah: `SimpanTahunAjaran` (menyiapkan template), `HapusTahunAjaran` (ikut menghapus template), `TahunAjaran` (relasi), `DataBawaanSeeder`, `AksiLog`, `ContohRapor` (memakai bawaan), `MenuPerPeranTest`, `UrutKolomTabelTest`, `docs/ui-ux.md`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1801 lulus. Hapus butir ditunda ke 7.3.
- [✓] ✅ Task 7.3 - Pengisian rapor dan foto lampiran `[Sulit]` · Rujukan: alur 9, arsi 5 · Model: Sonnet high (Selesai)
  - Selesai bila: wali kelas dan guru pendamping dapat mengisi rapor dari laptop dan ponsel.
  - Spec: `docs/spec/7.3-pengisian-rapor.md`. Migrasi `2026_12_08_000002_create_rapor_tables` (6 tabel).
  - Menambah: enum `StatusRapor`; model `Rapor`, `RaporCapaian`, `RaporPancaCinta`, `RaporLampiran`, `FotoKegiatan`, `KokurikulerKelas`; `AturanRapor`, `KelengkapanRapor`, `FotoKegiatanBerkas`; action `BuatDrafRapor`, `SimpanIsiRapor`, `SimpanKokurikulerKelas`, `SalinKokurikulerKelas`, `UnggahFotoKegiatan`, `HapusFotoKegiatan`, `SimpanJadwalRapor`, `HapusButirCapaian`; trait `PilihanKelasRapor`; halaman Pengisian Rapor, Isi Rapor, Kokurikuler Kelas, Foto Kegiatan, Jadwal Rapor; `PengisianRaporTest` (50), tombol Hapus di halaman Template Rapor.
  - Mengubah: `config/berkas.php`, `AksiLog`, `TingkatCapaian` (`pilihanSingkat`), `BerandaGuru` (butir Draf rapor), `MenuPerPeranTest`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1850 lulus.
  - Belum: pengajuan dan persetujuan (7.4), kehadiran dan pengukuran di kelengkapan (7.4, 7.6).
- [✓] ✅ Task 7.4 - Pengajuan, persetujuan per kelas, terbit, revisi `[Sulit]` · Rujukan: alur 9 · Model: Opus high (Selesai)
  - Selesai bila: rapor terbit menjadi salinan tetap, dan revisi menjadi versi baru.
  - Spec: `docs/spec/7.4-pengajuan-dan-penerbitan-rapor.md`. Aturan waktu persetujuan dan syarat terbit dicatat di alur 9 (keputusan pemilik projek 2026-12-07).
  - Menambah: action `AjukanRapor`, `KembalikanRapor`, `SetujuiRapor`, `BukaRevisiRapor`; `SusunIsiRapor`; notifikasi `RaporDiajukan`, `RaporDikembalikan`; halaman Persetujuan Rapor (`PersetujuanRapor`); `PengajuanRaporTest` (28).
  - Mengubah: `AturanRapor`, `KelengkapanRapor` (absensi dan pengukuran), `RekapAbsensi::perMuridSemester()`, `ContohRapor`, model `Rapor` (scope versi terbaru), halaman `IsiRapor` dan `PengisianRapor`, tampilan `filament/rapor/kelengkapan`, `PengisianRaporTest`, `MenuPerPeranTest`, `UrutKolomTabelTest`, `docs/alur-dan-aturan.md` (alur 9).
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1955 lulus.
- [✓] ✅ Task 7.5 - PDF rapor per murid, dan per kelas lewat antrean `[Sedang]` · Rujukan: arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: PDF satu kelas siap diunduh lalu terhapus setelah 24 jam.
  - Spec: `docs/spec/7.5-pdf-rapor.md`. Paket baru `setasign/fpdi` dengan `setasign/fpdf`.
  - Menambah: `IsiCetakRapor`, `GabungPdf`, `PdfKelas`, `MintaPdfRaporKelas`, `BuatPdfRaporKelas`, `UnduhRapor`, `UnduhRaporKelas`, `routes/modul/rapor.php`, `telaga:hapus-pdf-rapor`, `PdfRaporTest` (16), trait `DataRaporUji`.
  - Mengubah: `RaporPdf` (tanda pratinjau), tampilan `cetak/rapor` dan `daftar-murid`, halaman Pengisian, Isi, dan Persetujuan Rapor, `routes/console.php` (antrean `cetak`), `config/queue.php` (`retry_after` 660), `AppServiceProvider`, `PengajuanRaporTest`, `EmailAntreanTest`, `docs/arsitektur.md`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1971 lulus.
- [✓] ✅ Task 7.6 - Pengukuran tumbuh kembang dan standar antropometri `[Sulit]` · Rujukan: alur 9, db · Model: Opus high (Selesai)
  - Selesai bila: keterangan dihitung dari Permenkes 2/2020 dan WHO 2007, dan dites dengan contoh dari tabel standar.
  - Spec: `docs/spec/7.6-pengukuran-tumbuh-kembang.md`. Migrasi `2026_12_09_000001_create_pengukuran_tables`; isi standar di `database/data/standar-antropometri.csv` (822 baris, dari Excel resmi WHO; angka 0–60 bulan sama dengan Permenkes 2/2020).
  - Menambah: model `Pengukuran`, `StandarAntropometri`; enum `IndeksAntropometri` (nama kategori singkat, keputusan pemilik projek 2026-12-07); `Antropometri`, `AturanPengukuran`; action `SimpanPengukuran`; halaman Pengukuran Tumbuh Kembang (`PengukuranKelas`) dan tampilan `filament/rapor/riwayat-pengukuran`; `PengukuranTest` (57).
  - Mengubah: `AksiLog` (kode log pengukuran dan rapor 7.4), `MenuPerPeranTest`, `UrutKolomTabelTest`, `docs/database.md` (nama kategori).
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1926 lulus.
- [✓] ✅ Task 7.7 - Rapor di portal wali dan email pada tanggal pembagian `[Sedang]` · Rujukan: alur 9, arsi 3 · Model: Sonnet high (Selesai)
  - Selesai bila: wali baru melihat rapor mulai tanggal pembagian.
  - Spec: `docs/spec/7.7-rapor-portal-wali.md`.
  - Menambah: `RaporWali` dan tampilannya, `UnduhRaporWali`, `KabariRaporTerbit`, notifikasi `RaporTerbit`, `telaga:kabari-rapor`, `RaporPortalTest` (10).
  - Mengubah: model `Rapor` (`dilihatWali`), `SetujuiRapor`, `BerandaWali` dan tampilannya, tampilan `cetak/rapor`, `routes/modul/beranda.php`, `routes/console.php`; menghapus `portal/segera`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 1981 lulus.
- [✓] ✅ Task 7.8 - Rapor hafalan `[Sulit]` · Rujukan: alur 9 (Rapor hafalan) · Model: Sonnet high (Selesai)
  - Selesai bila: Guru Qiraati kelas mengisi butir A sampai D dan baris Qiraati (jilid dan halaman), Kepala RA menyetujui, dan PDF berkop logo RA dan logo Qiroati terbit bersamaan dengan rapor utama.
  - Termasuk: butir hafalan per tahun ajaran untuk Kelompok A dan B (disusun Kepala RA dan Operator), penanda Guru Qiraati pada penugasan kelas (satu per kelas), unggah logo Qiroati lewat sistem. Contoh: `referensi/rapor/rapor hafalan 1-3.jpeg`. Bentuk PDF dicocokkan dengan contoh seperti Task 7.1.
  - Spec: `docs/spec/7.8-rapor-hafalan.md`.
  - Menambah: migrasi rapor hafalan, model `BagianHafalan`, `ButirHafalan`, `RaporHafalanNilai`, enum `JenisRapor`, action butir dan isian hafalan, halaman Butir Hafalan, Rapor Hafalan, dan Persetujuan Hafalan, `cetak/rapor-hafalan`, `RaporHafalanTest` (10).
  - Mengubah: alur rapor (ajukan, setujui, kembalikan, revisi, kabar, PDF, portal) agar mengenal jenis, penugasan guru (Guru Qiraati), Tampilan Rapor (logo Qiroati).
  - Hasil: `composer ci:check` lulus (1991 tes).
- [✓] ✅ Task 7.9 - Buku induk `[Sulit]` · Rujukan: alur 9 (Buku induk) · Model: Sonnet high (Selesai)
  - Selesai bila: buku induk satu tahun ajaran dapat dibuat kapan saja, berurut NIS, berisi per anak: profil, rapor utama beserta dokumentasi kegiatan 8 dimensi, dan rapor hafalan.
  - Termasuk: dua pilihan cetak, satu sisi atau bolak-balik (bolak-balik: tiap anak mulai di halaman depan, diberi halaman kosong bila halamannya ganjil); isian Data Tambahan baru (rincian saudara dan ciri khusus); No. Ijazah dan tanggal ijazah; yatim/piatu otomatis; pemeriksaan kesehatan dari pengukuran (7.6); PDF dibuat di antrean seperti PDF satu kelas (7.5). Contoh: `referensi/ppdb/`.
  - Spec: `docs/spec/7.9-buku-induk.md`.
  - Menambah: migrasi (kolom murid, `pemeriksaan_kesehatan`, izin `rapor.buku_induk`), halaman Buku Induk dan Pemeriksaan Kesehatan, job `BuatBukuInduk`, `cetak/buku-induk`, bilah kemajuan berkas antrean, `BukuIndukTest` (11).
  - Mengubah: data murid dan Data Tambahan wali (isian buku induk), `PdfKelas` (memakai `KeadaanBerkas`), `GabungPdf` (dapat menulis ke berkas).
  - Hasil: lihat Outcome di spec.
- [✓] ✅ Task 7.10 - Gerbang tahap 7 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Skenario uji (tambahan): rapor hafalan dari isi sampai terbit, buku induk satu sisi dan bolak-balik, dan butir cek tampilan PDF rapor (font, kaki halaman `{nomor} | LCPA`, latar, halaman Tampilan Rapor, tambah dan hapus bagian, izin Operator dan Kepala RA). Kepala RA ikut melihat tata letak PDF.
  - Skenario uji: satu kelas berjalan dari isi, ajukan, kembalikan, setujui, sampai terbit, dan wali melihat rapor mulai tanggal pembagian.
  - Prompt: `docs/prompt/7.10-gerbang-tahap-7.md` (memuat semua butir Belum dicek tahap 7), data bantu `UjiRaporContohSeeder`. Laporan `docs/prompt/laporan-7.10.md` sudah diperbaiki (2026-12-08). Cek ulang pertama lulus 22 butir dengan 3 temuan tampilan yang sudah diperbaiki. Cek ulang 2 (`docs/prompt/laporan-7.10-cek-ulang-2.md`) lulus 4 butir; satu temuan teks notifikasi diperbaiki dan dipastikan lewat tes.
  - Tata letak PDF dilihat Kepala RA saat pemeriksaan akhir (Task P.6).

## Tahap 7A — Dashboard dan grafik
Ditambah 2026-12-08. Daftar grafik, pemirsa, dan saringannya ada di bagian Grafik beranda `docs/ui-ux.md`.

- [✓] ✅ Task 7A.1 - Komponen grafik dan grafik tumbuh kembang di panel dan portal `[Sedang]` · Rujukan: ui-ux 7 (Grafik beranda), alur 9 (Pengukuran tumbuh kembang) · Model: Sonnet high (Selesai)
  - Selesai bila: tren tinggi, berat, dan lingkar kepala seorang anak tampil dengan garis acuan, untuk staf yang berhak dan walinya.
  - Spec: `docs/spec/7A.1-komponen-grafik-tumbuh-kembang.md`.
  - Menambah: `Grafik`, `SeriGrafik`, `GrafikTumbuhKembang`, komponen `grafik` dan `grafik-tumbuh-kembang`, `resources/css/telaga/grafik.css`, `KomponenGrafikTest`, `GrafikTumbuhKembangTest`.
  - Mengubah: jendela Riwayat Pengukuran, menu Rapor portal wali, `IndeksAntropometri`, `app.css`, tema panel, `docs/ui-ux.md`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2017 lulus.
- [✓] ✅ Task 7A.2 - Dashboard Kepala RA dan Admin: murid, kehadiran, keuangan, tunggakan, PPDB `[Sulit]` · Rujukan: ui-ux 7 · Model: Sonnet high (Selesai)
  - Selesai bila: setiap grafik dapat disaring dan angkanya sama dengan laporan yang sudah ada.
  - Spec: `docs/spec/7A.2-dashboard-kepala-ra-dan-admin.md`.
  - File: `app/Enums/Beranda/JenisGrafik.php`, `app/Livewire/Beranda/GrafikBeranda.php`, `app/Support/Grafik/` (`SaringanGrafik`, `PanelGrafik`, `PeriodeGrafik`, `Staf/`), `app/Support/Absensi/RekapAbsensi.php`, `app/Filament/Pages/Beranda/Beranda.php`, view `beranda` dan `livewire/beranda/grafik-*`, `tests/Feature/Grafik/GrafikBerandaTest.php`.
  - Tes: 2030 tes; satu tes lama yang kadang gagal (email acak di pencarian Akun Wali) diperbaiki terpisah. Pint dan Larastan bersih.
- [✓] ✅ Task 7A.3 - Dashboard Bendahara, Operator, dan Guru `[Sedang]` · Rujukan: ui-ux 7 · Model: Sonnet high (Selesai)
  - Selesai bila: tiap peran hanya melihat data yang memang boleh dilihatnya.
  - Spec: `docs/spec/7A.3-dashboard-bendahara-operator-guru.md`.
  - File: `JenisGrafik`, `app/Support/Grafik/Staf/GrafikKelengkapanEmis.php` dan `GrafikKemajuanRapor.php`, `tests/Feature/Grafik/GrafikBerandaTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2034 lulus.
- [✓] ✅ Task 7A.4 - Grafik portal wali: kehadiran, tabungan, tagihan `[Sedang]` · Rujukan: ui-ux 7 · Model: Sonnet high (Selesai)
  - Selesai bila: wali hanya melihat data anaknya, dan grafik terbaca di ponsel.
  - Spec: `docs/spec/7A.4-grafik-portal-wali.md`.
  - File: `app/Support/Grafik/GrafikWali.php`, `app/Livewire/Concerns/PilihTahunGrafik.php`, komponen `portal/grafik-tahunan`, halaman Absensi, Tabungan, dan Tagihan portal, `RekapAbsensi::persenHadir()`, `tests/Feature/Grafik/GrafikWaliTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2040 lulus.
- [✓] ✅ Task 7A.5 - Gerbang tahap 7A `[Mudah]` · Model: Sonnet medium (Selesai)
  - Skenario uji: setiap peran membuka berandanya di ponsel dan laptop, terang dan gelap, lalu mengubah saringan.
  - Prompt: `docs/prompt/7A.5-gerbang-tahap-7a.md`, data bantu `UjiGrafikContohSeeder`. Tiga temuan `docs/prompt/laporan-7A.5.md` sudah diperbaiki (2026-12-08). Cek ulang pertama menemukan 2 hal yang sudah diperbaiki. Cek ulang 2 (`docs/prompt/laporan-7A.5-cek-ulang-2.md`) lulus 3 butir; satu temuan ringan urutan semester diperbaiki dan dipastikan lewat tes.

## Tahap 8 — Absensi pegawai dan surat

- [✓] ✅ Task 8.1 - Titik lokasi, jam kerja, absen dari ponsel dengan GPS `[Sedang]` · Rujukan: alur 10, arsi 7 · Model: Sonnet high (Selesai)
  - Selesai bila: jarak dihitung di server, dan lokasi yang kurang akurat ditolak dengan pesan yang tertulis di arsi 7.
  - Spec: `docs/spec/8.1-absen-pegawai-gps.md`.
  - File: `app/Actions/Absensi/CatatAbsenPegawai.php`, `SimpanTitikAbsen.php`, `HapusTitikAbsen.php`, `app/Actions/Sistem/AturWajibAbsen.php`, halaman `AbsenSaya` dan `JamKerjaPegawai`, resource `TitikAbsen`, cluster `MenuAbsensiPegawai`, `tests/Feature/Absensi/AbsenPegawaiTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2054 lulus.
- [✓] ✅ Task 8.2 - Status harian, koreksi, rekap `[Sedang]` · Rujukan: alur 10 · Model: Sonnet high (Selesai)
  - Selesai bila: status harian dan rekap sesuai alur 10.
  - Spec: `docs/spec/8.2-status-koreksi-rekap-pegawai.md`.
  - File: `app/Support/Absensi/RekapPegawai.php`, `app/Actions/Absensi/KoreksiAbsensiPegawai.php`, `CatatKetidakhadiranPegawai.php`, `TulisKetidakhadiran.php`, halaman `KehadiranPegawai` dan `RekapPegawaiBulanan`, resource `JenisKetidakhadiran`, `tests/Feature/Absensi/RekapPegawaiTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2063 lulus.
- [✓] ✅ Task 8.3 - Pengajuan ketidakhadiran pegawai `[Sedang]` · Rujukan: alur 10 · Model: Sonnet high (Selesai)
  - Selesai bila: pengajuan diproses Kepala RA dan mengubah status harian pegawai.
  - Spec: `docs/spec/8.3-pengajuan-ketidakhadiran.md`.
  - File: `app/Actions/Absensi/AjukanKetidakhadiran.php`, `ProsesPengajuanKetidakhadiran.php`, `TerimaKetidakhadiran.php`, `UbahPengajuanKetidakhadiran.php`, resource `PengajuanKetidakhadiran`, `tests/Feature/Absensi/PengajuanKetidakhadiranTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2069 lulus.
- [✓] ✅ Task 8.4 - Template surat dengan editor TipTap dan isian otomatis `[Sulit]` · Rujukan: alur 11, arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: isian disisipkan lewat tombol, dan kop serta tanda tangan dibuat dari pengaturan.
  - Termasuk (keputusan Kepala RA, 2026-12-07): gambar tanda tangan Kepala RA dan gambar stempel (PNG) diunggah di Pengaturan, disimpan privat, dan tercetak otomatis di PDF surat. Rapor dan buku induk tetap tanda tangan dan stempel basah.
  - Spec: `docs/spec/8.4-template-surat.md`.
  - File: `app/Support/Surat/`, `app/Actions/Surat/SimpanJenisSurat.php`, `SimpanGambarSurat.php`, resource `JenisSurat`, halaman `TandaTanganStempel`, `resources/views/cetak/surat.blade.php`, `tests/Feature/Surat/TemplateSuratTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2075 lulus.
- [✓] ✅ Task 8.5 - Surat keluar: nomor otomatis, terbit, batal, PDF dan Word `[Sulit]` · Rujukan: alur 11, arsi 6 · Model: Sonnet high (Selesai)
  - Selesai bila: nomor surat tidak ganda, dan PDF A4 atau F4 serta Word dapat diunduh.
  - Spec: `docs/spec/8.5-surat-keluar.md`.
  - File: `app/Actions/Surat/`, `app/Support/Surat/`, resource `Surat`, `app/Http/Controllers/Surat/UnduhSurat.php`, `tests/Feature/Surat/SuratKeluarTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2093 lulus.
- [✓] ✅ Task 8.6 - Beranda Kepala RA `[Mudah]` · Rujukan: ui 7 · Model: Sonnet medium (Selesai)
  - Selesai bila: pekerjaan yang menunggu Kepala RA dan total tunggakan tampil di beranda.
  - File: `app/Support/Beranda/BerandaKepalaRa.php`, `ButirBeranda.php` (isian `nilai` untuk nominal), `tests/Feature/Beranda/BerandaKepalaRaTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2099 lulus. Tampilan di browser diperiksa di Task 8.7.
- [✓] ✅ Task 8.7 - Gerbang tahap 8 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Skenario uji: absen dicoba di lokal dengan lokasi tiruan, pengajuan ketidakhadiran diproses, dan surat terbit lalu diunduh sebagai PDF dan Word. Uji GPS sungguhan di sekolah ada di Task P.5.
  - Prompt: `docs/prompt/8.7-gerbang-tahap-8.md` (2026-12-08). Lima temuan `docs/prompt/laporan-8.7.md` sudah diperbaiki (2026-12-08). Cek ulang (`docs/prompt/laporan-8.7-cek-ulang.md`) lulus 5 butir. Satu temuan ringan bilah alat tabel diperbaiki dan dipastikan Claude lewat Playwright di lebar 390 px.

## Tahap 9 — Situs web

- [✓] ✅ Task 9.1 - Isi landing page yang diatur Operator `[Sedang]` · Rujukan: alur 13 · Model: Sonnet high (Selesai)
  - Selesai bila: setiap bagian dapat diisi, dan bagian yang kosong tidak tampil.
  - Spec: `docs/spec/9.1-isi-landing-page.md`.
  - File: halaman `IsiHalaman`, `app/Actions/Beranda/SimpanFotoPembuka.php`, `app/Support/Beranda/IsiSitus.php`, `LandingPage`, `resources/views/beranda/landing.blade.php`, `tests/Feature/Beranda/IsiSitusTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2114 lulus.
- [✓] ✅ Task 9.2 - Landing page dengan momen khas `[Sulit]` · Rujukan: ui 9 · Model: Sonnet high (Selesai)
  - Selesai bila: semua bagian di ui 9 tampil rapi di ponsel dan laptop, dan animasi mengikuti ui 5.
  - Spec: `docs/spec/9.2-landing-page-momen-khas.md`.
  - File: `components/layouts/situs.blade.php`, `components/landing/`, `resources/css/telaga/landing.css`, `sakelar-mode-gelap`, `IsiSitus::kerangka()`, halaman berita, `tests/Feature/Beranda/LandingPageTest.php`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2133 lulus.
- [✓] ✅ Task 9.3 - Berita, galeri, karya anak `[Sedang]` · Rujukan: alur 13 · Model: Sonnet high (Selesai)
  - Selesai bila: berita terbit tampil berurutan, dan galeri bergeser terus.
  - Spec: `docs/spec/9.3-berita-galeri-karya-anak.md`. Dikerjakan sebelum 9.2.
  - File: `app/Actions/Beranda/`, model `Berita` dan `FotoGaleri`, resource `Berita` dan `FotoGaleri`, `HalamanBerita`, `resources/views/beranda/berita/`, `tests/Feature/Beranda/BeritaGaleriTest.php`.
  - Hasil: Pint dan Larastan bersih. `php artisan test` 2127 tes: 2126 lulus dan satu tes galeri lama disesuaikan, lalu folder `Beranda` (128 tes) lulus.
- [✓] ✅ Task 9.5 - Rombak landing page sesuai contoh desain `[Sulit]` · Rujukan: ui 9, alur 13 · Model: Opus high (Selesai)
  - Dikerjakan sebelum 9.4. Contoh desain yang disetujui: https://claude.ai/artifact/3dbZY2raaKcSKxYcueGdAs, sumbernya di `referensi/landing/` (`templat.html`, `bangun.py`, `karakter.py`; tidak di git).
  - Keputusan pemilik projek (2026-12-08): isi Program Kelas, Sehari di Al Kautsar (jadwal), Pembiasaan Islami, dan Fasilitas bisa diubah Operator dari halaman Isi Halaman, dan bagian yang kosong tidak tampil. Untuk sekarang diisi data dummy.
  - Bagian baru lain di contoh desain: Kegiatan Belajar dan Langkah Mendaftar. Tanpa guru dan testimoni.
  - Langkah awal: catat bagian baru di ui 9, alur 13, dan db `pengaturan`, lalu tulis spec `docs/spec/9.5-rombak-landing-page.md`.
  - Selesai bila: tampilan mengikuti contoh desain di ponsel dan laptop, terang dan gelap, dan keempat bagian di atas dapat diisi Operator.
  - Spec: `docs/spec/9.5-rombak-landing-page.md`.
  - File: `app/Enums/Beranda/` (`BagianSitus`, `IkonKegiatan`, `GambarPembiasaan`, `GambarFasilitas`), `KunciPengaturan`, `SimpanPengaturan`, `IsiSitus`, `IsiHalaman`, `components/layouts/situs.blade.php`, `components/landing/`, `resources/css/telaga/landing.css`, `resources/js/landing.js`, `UjiSitusContohSeeder`, `tests/Feature/Beranda/`.
  - Hasil: Pint dan Larastan bersih, `php artisan test` 2142 lulus.
- [✓] ✅ Task 9.4 - Gerbang tahap 9 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Skenario uji: Operator mengisi semua bagian landing page, halaman cepat terbuka di ponsel, dan bagian yang kosong tidak tampil.
  - Prompt: `docs/prompt/9.4-gerbang-tahap-9.md`, ditulis ulang 2026-12-08 setelah Task 9.5, memuat butir Belum dicek 9.1–9.3 dan 9.5 (kecuali ponsel sungguhan serta foto dan karya asli, ikut Task P.6). Laporan `docs/prompt/laporan-9.4.md`: 57 lulus, 0 gagal, 3 tidak dapat dicek, 4 temuan.
  - Diperbaiki: pesan tolak jenis berkas di semua kotak unggah panel (`PesanJenisBerkas`), kata di sel tabel berita tidak dipatah, dan matahari jadwal yang terpotong di tepi (temuan Claude dari tangkapan layar). Ketiganya dipastikan Claude di peramban. Pint dan Larastan bersih, 2143 tes lulus.
  - Bukan bug: ukuran `livewire.js` (595 KB hanya karena `APP_DEBUG=true`; produksi memakai versi ringkas 262 KB sebelum kompresi), dan Profil yang tetap tampil (butir Misi masih terisi).
  - Belum dicek, ikut Task 10.4: peramban selain Chromium dan skor Lighthouse. Ikut Task P.6: ponsel sungguhan, serta foto dan karya anak asli.

## Tahap 10 — Pengujian dan pengerasan

- [✓] ✅ Task 10.1 - Audit keamanan `[Sulit]` · Rujukan: arsi 4, 5 · Model: Opus high (Selesai)
  - Cakupan: SQL injection (termasuk query mentah), XSS, CSRF, izin dan IDOR, brute force, unggahan berkas berbahaya di setiap titik unggah, defacement, serta header keamanan dan HSTS (arsi 4) yang belum ada di kode.
  - Selesai bila: setiap butir diperiksa, celah diperbaiki beserta tesnya, dan sisa risiko dicatat.
  - Membuat `docs/spec/10.1-audit-keamanan.md`, `app/Http/Middleware/HeaderKeamanan.php`, `app/Support/Ekspor/PengikatNilaiAman.php`, `app/Actions/Sistem/PeriksaKataSandiSaatIni.php`, `tests/Feature/Sistem/HeaderKeamananTest.php`, `tests/Feature/Sistem/BatasKataSandiSaatIniTest.php`, `tests/Unit/PengikatNilaiAmanTest.php`
  - Mengubah `bootstrap/app.php`, `config/session.php`, `public/.htaccess`, tujuh pembuat Excel di `app/Support/Ekspor/` dan `app/Support/Impor/`, `GantiKataSandi`, `MintaGantiEmail`, `KeluarDariPerangkatLain`, `MasukAkun`, `tests/Feature/Kesiswaan/EksporEmisMuridTest.php`, `docs/arsitektur.md` (bagian 4 dan 9)
- [✓] ✅ Task 10.2 - Optimasi performa `[Sedang]` · Rujukan: arsi 2 · Model: Sonnet high (Selesai)
  - Cakupan: `preventLazyLoading` di lokal dan tes (N+1), indeks dan query lambat, pagination, chunking, dan deferred loading. Diukur dengan data contoh dalam jumlah besar; cache ditambah hanya jika hasil ukur memerlukannya.
  - Selesai bila: halaman utama setiap peran diukur sebelum dan sesudah, tanpa N+1.
  - Membuat `docs/spec/10.2-optimasi-performa.md`, `database/seeders/UkurPerformaContohSeeder.php`, `tests/Feature/Sistem/PerformaTest.php`
  - Mengubah `AppServiceProvider`, `KelengkapanRapor`, `RekapAbsensi`, `PembagianTabungan`, `BiayaPenerimaan`, `PilihanKelasRapor`, tiga action rapor, `CetakPembagianTabungan`, `MuridPolicy`, halaman Pengisian Rapor, Pengukuran, Pemeriksaan Kesehatan, Pembagian Akhir Tahun, Kelengkapan Data, Kenaikan Kelas, dan Kehadiran Pegawai, `TagihanResource`, model `Murid`, `Tagihan`, `Pengukuran`, dan `Akun`, beberapa tes, `docs/arsitektur.md` (bagian 2)
- [✓] ✅ Task 10.3 - Uji black box dan integrasi seluruh alur (alpha) `[Sedang]` · Model: Sonnet high (Selesai)
  - Claude menulis skenario lengkap seluruh sistem di `docs/prompt/10.3-uji-menyeluruh.md`. Gemini atau Claude mengujinya di lokal.
  - Selesai bila: temuan diperbaiki dan uji ulang tidak menemukan apa-apa lagi.
  - Skenario ditulis 2026-12-09 (tanpa spec, prompt itu sekaligus rancangannya). Uji dijalankan Claude 2026-12-09; laporan di `docs/prompt/laporan-10.3.md`. Semua temuan ditangani, tes penuh (2179), Pint, dan Larastan lulus.
  - Temuan Claude saat menyusun skenario, sudah diperbaiki: 10 pengaturan yang menurut `alur` dan `arsi` dapat diubah belum punya isian di halaman Pengaturan (batas usia Kelompok B, batas bayar, syarat aktif, potongan pengunduran diri, batas pindahan, bulan pembagian tabungan, hari sekolah, fase rapor, refleksi guru bawaan, batas email massal).
- [✓] ✅ Task 10.4 - Uji kompatibilitas dan audit UI/UX `[Sedang]` · Rujukan: ui · Model: Sonnet high (Selesai)
  - Cakupan: peramban selain Chromium, ukuran ponsel sampai laptop, mode terang dan gelap, skor Lighthouse, aksesibilitas, dan konsistensi tampilan.
  - Selesai bila: temuan diperbaiki atau dicatat beserta alasannya.
  - Skenario ditulis 2026-12-09 (tanpa spec, prompt itu sekaligus rancangannya): `docs/prompt/10.4-kompatibilitas-dan-ui-ux.md`, bagian A peramban (Chrome, Edge, Firefox, WebKit lewat Playwright), B ukuran layar, C terang dan gelap, D Lighthouse, E aksesibilitas, F konsistensi, G penutup. Peramban yang belum terpasang diganti Playwright di `pengujian/10.4/alat/` (di luar `package.json` projek). Skor Performance dari server debug hanya dicatat, tidak dinilai.
  - Aturan kuota: Gemini berhenti di batas antar-butir saat kuota atau token mingguan hampir habis, memperbarui `docs/prompt/progres-10.4.md` setiap satu butir selesai, dan menulis temuan ke `docs/prompt/laporan-10.4.md` sambil jalan, supaya Claude dapat melanjutkan dari butir yang belum selesai.
- [✓] ✅ Task 10.5 - Gerbang tahap 10 `[Mudah]` · Model: Sonnet medium (Selesai)
  - Selesai bila: Task 10.1–10.4 selesai, CI hijau, dan sistem siap dipasang.
  - Diperiksa 2026-12-09: Task 10.1–10.4 tercentang, 2192 tes lulus di lokal, Larastan bersih, `npm run build` berhasil, dan CI GitHub Actions hijau di commit terakhir. Pint gagal hanya pada skrip uji sementara di `pengujian/` (folder itu di-ignore git, tidak masuk CI). Cek ulang lewat Playwright (skrip di `pengujian/10.5/`, di-ignore git): T1, T2, T9 lulus di Chromium, Firefox, dan WebKit; T3 lulus di Chromium dan Firefox (WebKit tidak mendukung emulasi `forced-colors`); axe `color-contrast` bersih di semua halaman terang dan gelap kecuali dua sisa yang diperbaiki di sini (paginasi `/berita` terang memakai `opacity-70`, dan `.petunjuk-geser` di bagian hijau landing 4,04:1). Lighthouse lokal (ponsel): beranda 74/100/100/100 (performa, aksesibilitas, best practices, SEO), `/berita` 69/100/100/100, `/login` 66/100/100/92 (tanpa meta description, dibiarkan karena halaman masuk bukan target pencarian). Sisa `heading-order` pada callout Filament (Kenaikan Kelas, Pembagian Akhir Tahun) dibiarkan sesuai keputusan T8. Yang masih menunggu server sungguhan: skor performa Lighthouse, dan halaman besar terpotong (T7 10.3); keduanya dicek di Task P.6.

## Tahap 11 — Perbaikan putaran 1

Berasal dari catatan pemilik projek di `docs/notes.md`, dibahas dan disetujui 2026-12-09. Temuan dari pengujian berikutnya ditulis ke `docs/notes.md`, dibahas, lalu menjadi tahap baru (Tahap 12 dan seterusnya). Setiap task mengubah `docs/ui-ux.md` atau dokumen lain yang terkait sesuai hasilnya. Rancangan yang sudah disetujui ditulis di bawah tiap task.

- [ ] Task 11.1 - Footer dashboard dan nama sistem `[Mudah]` · Rujukan: ui 2, 6 · Model: Sonnet medium
  - Footer dashboard di dasar kartu konten (bukan di sidebar), selalu menempel di dasar walau halaman pendek: "© <tahun berjalan> RA Al Kautsar · TELAGA - Teknologi Layanan Akademik & Guru Al Kautsar. All Rights Reserved." Di layar sempit hanya bagian hak cipta. Nama sekolah dan kepanjangan dibaca dari Pengaturan (`kepanjangan_aplikasi` sudah ada tetapi belum dipakai; isi bawaannya "Teknologi Layanan Akademik & Guru Al Kautsar").
  - Judul tab: `<Nama halaman> · TELAGA <nama sekolah>`. Sidebar: baris kedua di bawah nama TELAGA berisi nama sekolah (hilang saat sidebar diciutkan).
  - Selesai bila: footer, judul tab, dan sidebar tampil benar di semua halaman panel dan portal, dengan tes.
- [✓] ✅ Task 11.2 - Kerangka halaman masuk dan Daftar PPDB `[Sedang]` · Rujukan: ui 5 · Model: Sonnet high (Selesai)
  - Berlaku untuk semua halaman berkerangka `components.layouts.masuk` (Masuk, Lupa Kata Sandi, Kata Sandi Baru, Aktivasi, Konfirmasi Email, Daftar PPDB).
  - Kepala kartu: logo (tautan ke landing), "Selamat Datang di TELAGA RA Al Kautsar" (dari pengaturan), kepanjangan dalam teks kecil, lalu judul halaman. Logo dan nama di pojok kiri atas layar dihapus.
  - Kartu Daftar PPDB: keterangan periode, kalimat pengantar, dan daftar syarat dihapus (sudah ada di landing page). Pesan status (belum dibuka, cek email) tetap.
  - Tombol sakelar mode dihapus. Mode mengikuti pengaturan sistem perangkat. Pastikan kontras dan Turnstile terbaca di kedua mode.
  - Tombol memakai gaya tombol landing page (tebal, timbul, naik saat disorot, turun saat ditekan) lewat variasi khusus halaman masuk, bukan mengubah tombol standar. Isian tidak diubah (landing page tidak punya isian).
  - Selesai bila: semua halaman masuk dan Daftar PPDB sesuai, dilihat di ponsel dan laptop, terang dan gelap.
  - Hasil (2026-12-10): kepala kartu `<x-masuk.kepala />` (logo bertaut ke landing, sapaan dan kepanjangan dari Pengaturan, `Pengaturan::kepanjanganAplikasi()` dengan bawaan), pojok kiri dan sakelar mode dihapus, mode mengikuti perangkat (`modeSistem` di `layouts.dasar`), kartu Daftar PPDB tanpa keterangan periode dan syarat, tombol bergaya landing lewat `.latar-masuk .tombol-telaga`. Dilihat lewat Playwright (Chromium, laptop dan ponsel, terang dan gelap). Tes: TampilanMasukDanPanelTest, AkunCalonWaliTest, PengaturanTest lulus.
- [✓] ✅ Task 11.3 - Landing page: bagian Adab, tombol peta, dan footer `[Sedang]` · Rujukan: ui 9 · Model: Sonnet high (Selesai)
  - Bagian Pembiasaan Islami: judul bawaan "Adab Baik yang Dibiasakan Sejak Dini". Empat ilustrasi sederhana tanpa maskot dan jelas maknanya: berdoa (dua tangan menengadah), salam dan salim (anak berjabat tangan dan mencium tangan guru), wudhu dan sholat (anak sedang sholat), kebersihan (anak membuang sampah ke tempat sampah). Pilihan `berbagi` di `GambarPembiasaan` diganti `kebersihan`; kartu yang sudah tersimpan dengan nilai `berbagi` dipetakan ke ilustrasi baru.
  - Tombol "Buka Google Maps" pindah ke baris di bawah peta (tidak lagi menutupi kontrol peta). Penutup "klik untuk menggeser peta" tetap.
  - Footer: daftar Jelajahi tanpa "Semua Berita" (tersisa Profil, Program, Keseharian, PPDB, Berita, Galeri, Kontak), dibagi dua kolom 4 dan 3, jadi empat kolom bersama brand dan Kontak. Baris hak cipta: "© <tahun> <nama instansi>. All Rights Reserved." di kiri, NPSN di kanan, garis pemisahnya selebar isi; di layar sempit bertumpuk rata tengah. Cek tombol media sosial yang tampak naik dan biru di tangkapan layar (kemungkinan hover).
  - Selesai bila: ketiganya tampil benar di ponsel dan laptop, dengan tes.
  - Hasil (2026-12-10): judul bawaan Adab Baik yang Dibiasakan Sejak Dini; empat ilustrasi anak baru (salam, doa, wudhu dan sholat, kebersihan) menggantikan `berbagi` (enum `GambarPembiasaan::Kebersihan`, `PENGGANTI_LAMA`, migrasi data, dan pemetaan di `IsiSitus::pembiasaan()`); tombol Buka Google Maps di bawah peta; footer menu Jelajahi dua kolom 4 dan 3 tanpa Semua Berita, hak cipta 'All Rights Reserved.' selebar isi dan bertumpuk di layar sempit. Tombol media sosial yang tampak biru ternyata keadaan sorot (hover) facebook, bukan bug. Dilihat lewat Playwright (laptop dan ponsel). Tes: tests/Feature/Beranda lulus.
- [✓] ✅ Task 11.4 - Perbaikan CSS hilang, ikon, dan jarak di panel staf `[Sedang]` · Rujukan: ui 2, 5 · Model: Sonnet high (Selesai)
  - Ikon loading macet dan halaman tampil tanpa sebagian CSS setelah pindah halaman (`referensi/bug/localhost_8000_staf_murid*.png`; sembuh dengan refresh, terjadi di banyak halaman). Dugaan: aturan CSS yang menyembunyikan elemen (`x-cloak`, indikator loading Livewire) hilang saat perpindahan SPA, atau server bawaan PHP lokal (satu proses, tanpa `PHP_CLI_SERVER_WORKERS`) menggagalkan permintaan aset. Reproduksi lewat Playwright dengan dan tanpa pekerja server, lalu perbaiki akarnya.
  - Jarak antar menu utama sidebar dirapatkan (bukan sub menu).
  - Ikon "x" dalam lingkaran pada tabel kosong diganti ikon yang tidak mirip tombol tutup.
  - Kotak unggah berkas diberi ikon.
  - Tata letak ikon kartu "ikon, judul, keterangan" (contoh kartu Isian Terisi per Isian EMIS di Kelengkapan Data): ikon sejajar dengan judul, keterangan rata, warna ikon tidak pudar. Dibuat satu komponen dan dipakai di semua kartu serupa.
  - Selesai bila: tiap butir diperiksa di semua halaman terkait lewat Playwright, dengan tes untuk yang dapat dites.
  - Hasil (2026-12-10): pemulihan CSS panel (`resources/js/pulih-css.js` dan penanda `--telaga-css-lengkap` di akhir tema); penyebab asli tidak berhasil direproduksi di 40 perpindahan halaman (server satu proses dan empat pekerja, build dan Vite dev), jadi ditangani lewat pemulihan otomatis dan dicek lagi di Task 11.11 dan P.6; jarak antar menu utama sidebar 0,75 rem; ikon tabel kosong lucide-inbox (semua tabel); ikon pada kotak unggah panel; kepala kartu berikon diseragamkan lewat satu aturan CSS untuk semua kartu Filament. Dilihat lewat Playwright. Tes: PerbaikanCssPanelTest, folder Filament lulus.
- [✓] ✅ Task 11.5 - Bilah alat tabel `[Sedang]` · Rujukan: ui 2 · Model: Sonnet high (Selesai)
  - Jarak toolbar datatable ke tombol aksi (Ekspor EMIS di Murid) terlalu jauh: dirapikan di semua tabel.
  - Ikon cari melebar ke kiri saat diklik, tidak mendorong tombol di sebelah kanan ke bawah. Berlaku di semua tabel mode `ikon`.
  - Selesai bila: semua tabel panel staf diperiksa lewat Playwright, dengan tes.
  - Hasil (2026-12-10): jarak tombol aksi ke ikon di bilah alat dirapatkan (`.telaga-dt-tambah` memakai margin otomatis, bukan membagi sisa ruang); ikon cari melebar ke kiri sebagai lapisan tanpa menggeser tombol (dicek di 30 halaman tabel lewat Playwright). Tes: PerbaikanCssPanelTest.
- [✓] ✅ Task 11.6 - Dropdown unduh dan unduh data lengkap `[Sedang]` · Rujukan: ui 2; arsi 6 · Model: Sonnet high (Selesai)
  - Ikon unduh di bilah alat menjadi dropdown. Pilihannya: "Unduh tabel ini (N baris)" (perilaku sekarang), "Unduh data lengkap (N baris)" (hanya di tabel yang rinciannya jauh lebih kaya), dan "Ekspor untuk EMIS" (hanya Murid, membuka jendela pilihan status dan kelas yang terisi awal dari tab dan saringan aktif). Tombol Ekspor EMIS terpisah dihapus.
  - Data lengkap berisi seluruh isi halaman rincian, kolomnya tidak mengikuti atur kolom, barisnya mengikuti cari, saringan, tab, dan urutan. Maksimal 5.000 baris dan dicatat di log sebagai Ekspor data. Data bertingkat (riwayat, rincian tagihan) berupa lembar tambahan. Izin tersendiri diperlukan karena memuat NIK dan data sensitif.
  - Tabel yang mendapat Unduh data lengkap: Murid, Pendaftaran PPDB, Pembayaran, dan Pegawai (Profil Pegawai). Tabel lain bila kebutuhannya muncul saat pengujian. Periksa halaman lain yang punya dua jenis unduhan.
  - Selesai bila: unduhan diuji (isi, saringan, izin, log), dan `docs/ui-ux.md` bagian 2 dan `docs/arsitektur.md` bagian 6 diperbarui.
  - Hasil (2026-12-10): ikon unduh menjadi menu di Murid, Pendaftaran PPDB, Pembayaran, dan Profil Pegawai (tabel lain tetap satu tombol). Izin baru `ekspor.data_lengkap` untuk Operator, Kepala RA, dan Bendahara (Admin selalu boleh), dengan migrasi untuk peran yang sudah ada. Aturan di `UnduhDataLengkap`, isi per tabel di `app/Support/Ekspor/DataLengkap/`, lembar tambahan: Riwayat Kelas, Dokumen, Riwayat Status, Tagihan, Rincian Tagihan. Ekspor EMIS pindah ke menu (`AksiEksporEmis`) dengan nilai awal dari tab dan saringan kelas. Profil Pegawai kini juga punya unduh tabel. Tes: UnduhDataLengkapTest, EksporEmisMuridTest, IzinPeranTest. Tabel lain belum diberi data lengkap (menunggu kebutuhan saat pengujian).
- [✓] ✅ Task 11.7 - Kerangka profil dan profil murid `[Sulit]` · Rujukan: ui 2 · Model: Sonnet high (Selesai)
  - Kepala profil: foto bulat, nama, lencana status, baris "NIS · NISN · Kelas · Usia · Jenis kelamin", dan tombol aksi. Tetap terlihat di semua tab.
  - Tab (diingat di alamat halaman, dapat digeser di layar sempit): Ringkasan (identitas dan alamat), Orang Tua dan Wali (Ayah dan Ibu berdampingan, Wali di bawahnya bila berlaku), Keterangan Lain, Data Tambahan, Buku Induk, Riwayat Kelas, Surat. Lencana jumlah isian wajib belum lengkap pada tab (dari `KelengkapanMurid`).
  - Isi tiap tab berupa kartu kecil bersubjudul (misalnya Kelahiran, Identitas Resmi), label kecil redup di atas nilai tebal. Isian kosong tetap tampil "-".
  - Halaman ubah murid: relation manager Riwayat Kelas dan Surat tidak lagi tampil di bawah formulir.
  - Dibuat sebagai kerangka bersama yang dipakai Task 11.8.
  - Selesai bila: profil murid sesuai, dilihat di ponsel dan laptop dalam dua mode, dengan tes izin dan batas data yang sudah ada tetap lulus.
  - Hasil (2026-12-10): kerangka bersama `KerangkaProfil` (kepala profil `filament/profil/kepala.blade.php`, tab dengan `?tab=`, kartu bersubjudul, `tabForm()`), CSS `.telaga-profil-*` di `theme.css`. Halaman Lihat Murid: kepala (foto bulat atau inisial, nama, lencana status, NIS, NISN, kelas, usia, jenis kelamin), tab Ringkasan, Orang Tua dan Wali, Keterangan Lain, Data Tambahan, Buku Induk, Riwayat Kelas, Surat; lencana merah jumlah isian wajib kosong (`KelengkapanMurid::kunciWajibKosong()`) pada Ringkasan, Orang Tua dan Wali, serta Data Tambahan. `MuridResource::getRelations()` kosong, jadi halaman Ubah tanpa relation manager. Dilihat lewat Playwright di laptop (terang dan gelap) dan ponsel 500 px. Tes: ProfilMuridTest. Foto murid sungguhan belum diuji di peramban (data contoh tanpa foto, hanya tes yang memeriksa tautan).
- [✓] ✅ Task 11.8 - Kerangka profil di halaman lain `[Sedang]` · Rujukan: ui 2 · Model: Sonnet high (Selesai)
  - Periksa semua halaman yang menyajikan banyak data, dan pakai kerangka 11.7 bila cocok: Periksa Pendaftaran (memakai `MuridInfolist` yang sama, ditambah tab pemeriksaan dan dokumen), Profil Pegawai, Pengaturan (7 bagian), Isi Halaman landing (13 bagian), dan halaman portal wali. Lihat Lihat Surat dan Isi Rapor, putuskan perlu atau tidak. Halaman yang tidak cocok dicatat beserta alasannya.
  - Selesai bila: setiap halaman yang diperiksa sudah dikerjakan atau dicatat alasannya.
  - Hasil (2026-12-10): Periksa Pendaftaran memakai kepala dan tab (infolist per bagian lewat `MuridInfolist::skemaBagian()`). Pengaturan dan Isi Halaman memakai tab per bagian, dengan pembuka tab bagi isian tak valid (`validasi.js`). Dicatat tidak cocok: Profil Pegawai (tabel dengan jendela isian, tanpa halaman rincian), Lihat Surat (dua kartu pendek), Isi Rapor dan Buku Induk rapor (isian beruntun yang disimpan sekali), serta halaman portal wali (bukan panel Filament, satu kolom di ponsel). Tes: PendaftaranHalamanTest dan TabFormulirHalamanTest.
- [ ] Task 11.9 - Pengingat absen pulang pegawai `[Mudah]` · Rujukan: alur 10, 12 · Model: Sonnet medium
  - Aturan sudah ditulis di `docs/alur-dan-aturan.md` (bagian Koreksi dan tabel Kejadian bagian 12): notifikasi di sistem satu jam setelah jam pulang resmi, sekali per hari, hanya untuk pegawai yang sudah Masuk dan belum Pulang dan hari itu tidak tercatat tidak hadir. Dijalankan lewat jadwal harian.
  - Selesai bila: pengingat dites untuk yang diingatkan, yang tidak, dan tidak terkirim dua kali.
- [✓] ✅ Task 11.10 - Pemisahan alamat landing dan sistem `[Sedang]` · Rujukan: arsi 4, 9 · Model: Sonnet high (Selesai)
  - Aturannya di `docs/arsitektur.md` bagian Alamat landing dan sistem. Rute dipisah per host lewat pengaturan lingkungan; kosong berarti satu alamat (lokal dan situs uji). Tautan lintas host, `APP_URL`, cookie, dan pengalihan alamat lama diatur.
  - Selesai bila: dites dengan dua host palsu (pengalihan, tautan, cookie tanpa domain) dan satu host.
  - Hasil (2026-12-10): `PisahkanAlamatSitus` (middleware global), `AlamatSitus`, `config/telaga.php`, variabel `LANDING_URL` di `.env.example`. Tautan Masuk dan Daftar PPDB di landing, logo di kartu masuk dan formulir PPDB, serta tombol Lihat Situs di Isi Halaman memakai alamat lintas host. Tes: PemisahanAlamatTest (dua host) dan SatuAlamatTest (satu host). Yang masih di luar kode dan dikerjakan saat pemasangan (Task P.3): subdomain `telaga.` di cPanel, `LANDING_URL` dan `APP_URL` di `.env` produksi, serta kunci Turnstile untuk kedua host.
- [ ] Task 11.11 - Gerbang tahap 11 dan skenario uji untuk pemilik projek `[Sedang]` · Model: Sonnet high
  - Claude menulis skenario uji berbahasa mudah dengan paragraf yang enak dibaca, mencakup setiap peran akun dan versi sukses serta gagal, di `docs/skenario-uji.md`. Pemilik projek mencobanya sendiri; temuannya ditulis ke `docs/notes.md`, dibahas, dan menjadi Tahap 12.
  - Selesai bila: Task 11.1–11.10 selesai, CI hijau, dan skenario diserahkan.
  - Progres (2026-12-10): `docs/skenario-uji.md` sudah ditulis (bagian A–K per peran, versi sukses dan gagal). Skenario Task 11.1 dan 11.9 ditambahkan setelah keduanya selesai (Sonnet medium); task ini baru dicentang setelah itu dan CI hijau.

---

## Pemasangan dan mulai dipakai
Dikerjakan setelah Tahap 11 selesai dan sistem siap 100%. Tidak ikut dihitung di Progress.

- [ ] Task P.1 - Workflow deploy GitHub Actions ke situs uji dan produksi `[Sedang]` · Rujukan: arsi 9 · Model: Sonnet high
  - Selesai bila: push ke `main` terpasang otomatis ke situs uji, dan tombol deploy produksi berjalan.
- [ ] Task P.2 - Skrip cadangan dan pemantauannya `[Sedang]` · Rujukan: arsi 9 · Model: Sonnet high
  - Selesai bila: cadangan database dan berkas terkirim terenkripsi ke Google Drive, dan Admin diberi tahu jika cadangan terlambat.
- [ ] Task P.3 - Pemasangan pertama di hosting `[Sedang]` · Rujukan: arsi 9 · Model: Sonnet high
  - Selesai bila: semua langkah pemasangan pertama di arsi 9 selesai, dan situs terbuka lewat HTTPS.
  - Beritahukan ke pemilik projek saat dikerjakan (permintaannya, 2026-12-08): paket PHP baru, misalnya PhpWord (Task 8.4), harus terpasang lewat `composer install`. Menurut arsi 9, langkah itu dijalankan CI saat deploy. Jika deploy dilakukan manual, jalankan `composer install --no-dev --optimize-autoloader` sebelum memaketkan.
- [ ] Task P.4 - Uji pemulihan cadangan `[Mudah]` · Rujukan: arsi 9 · Model: Sonnet medium
  - Selesai bila: cadangan dipulihkan ke situs uji, dan hasilnya dicatat.
- [ ] Task P.5 - Uji absen pegawai di setiap gedung sekolah `[Mudah]` · Rujukan: arsi 7 · Model: Sonnet medium
  - Selesai bila: absen berhasil di setiap titik dengan ponsel pegawai, dan radius disesuaikan jika perlu.
- [ ] Task P.6 - Uji penerimaan dan usability oleh pemilik projek, Kepala RA, dan 1–2 orang di situs uji `[Sedang]` · Model: Sonnet high
  - Termasuk yang tidak dapat diuji Gemini: ponsel sungguhan, kamera, cetak kertas, Excel atau LibreOffice, dan email sungguhan.
  - Selesai bila: skenario Task 10.3 dijalankan di hosting, dan masalah yang ditemukan sudah diperbaiki.
- [ ] Task P.7 - Impor data asli: akun staf, murid dan wali, saldo awal per 1 Januari 2027, lalu aktivasi akun wali `[Sedang]` · Rujukan: alur 3, 6–7 · Model: Sonnet high
  - Selesai bila: data asli terimpor tanpa kesalahan, dan email aktivasi terkirim bertahap sesuai kuota harian.
- [ ] Task P.8 - Pengetikan susulan transaksi sejak 1 Januari 2027 dan pendaftaran peralihan PPDB `[Sedang]` · Rujukan: alur 5, 7 · Model: Sonnet high
  - Selesai bila: saldo setiap akun kas di sistem sama dengan kas tunai dan saldo rekening hari itu.
- [ ] Task P.9 - Gerbang pemasangan `[Mudah]` · Model: Sonnet medium
  - Selesai bila: sekolah berhenti memakai buku, dan sistem dipakai sehari-hari.

---

## Persiapan di luar kode
Dikerjakan pemilik projek dan sekolah. Tidak diberi bobot dan tidak ikut dihitung di Progress.

| Persiapan | Untuk | Tenggat |
|---|---|---|
| [ ] Pengajuan domain `.sch.id` (pertanyaan 35) | Pemasangan | Desember 2026 |
| [✓] Kolom dan pilihan biodata murid dicocokkan dengan layar isian siswa di EMIS (db, tabel `murid`). Selesai 2026-12-06 lewat penjelajahan Gemini; hasilnya dikerjakan di Tahap 4A | Tahap 2, 4, dan 5 | Sebelum tahap 2 |
| [ ] Jenis tagihan beserta nominal dicocokkan lagi dengan Bendahara (bawaannya mengikuti formulir PPDB 2027/2028, alur 6) | Pemasangan | Sebelum pemasangan |
| [ ] Data murid dan wali di template Excel, daftar akun staf, identitas sekolah | Pemasangan | Sebelum pemasangan |
| [ ] Saldo awal per 1 Januari 2027: kas tunai, saldo rekening, tunggakan per murid, saldo tabungan per murid | Pemasangan | Awal Januari 2027 |
| [ ] Paket hosting dipilih dari jawaban penyedia (arsi 9), lalu dibeli | Pemasangan | Saat tahap 0–10 siap |
| [ ] Akun Brevo beserta DNS domain, Cloudflare Turnstile, Google Drive cadangan, UptimeRobot | Pemasangan | Saat hosting dibeli |
| [ ] Koordinat titik absen di setiap gedung | Pemasangan | Saat hosting dibeli |
| [ ] Data pendaftar PPDB berformulir kertas dan uang yang sudah dibayar | Pemasangan | Saat sistem mulai dipakai |

Data asli tidak dimasukkan ke komputer pengembang. Pengujian di lokal memakai data contoh, dan data asli langsung diimpor di hosting.
