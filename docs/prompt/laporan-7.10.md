# Laporan Pemeriksaan Browser Tahap 7

## Ringkasan
- Butir skenario: Lulus 25, Gagal 7, Tidak dapat dicek 5
- Temuan: Bug 4, Tampilan 4, UX 5

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| A1 | Gagal | Kolom Kota sudah terisi `Kota Contoh` dan dapat disimpan (`Pengaturan disimpan.`), namun tidak ada pilihan akun `kepala` sebagai penanda tangan di halaman Pengaturan (`/staf/pengaturan`). |
| A2 | Lulus | Tanggal akhir hitung `07/12/2026` dan tanggal pembagian `15/12/2026` tersimpan dengan notifikasi `Jadwal rapor disimpan.` dan tetap tampil setelah muat ulang. |
| A3 | Lulus | Bagian baru otomatis mendapat huruf `D.`, tidak bisa dihapus saat masih punya butir, dapat diubah namanya, dan setelah butir serta bagian dihapus daftar kembali ke 20 hasil seperti semula. |
| A4 | Gagal | Unggahan latar rapor dan logo Qiroati menunjukkan `Pengunggahan selesai`, namun saat klik **Simpan Latar** selalu muncul `Pilih gambar yang akan dipakai.` (dicoba ulang bersamaan maupun satuan, PNG maupun JPG) sehingga tidak tersimpan. |
| A5 | Lulus | `kepala` dapat membuka dan mengubah Template Rapor, Daftar Isian Rapor, Tampilan Rapor, dan Butir Hafalan. `guru` tidak melihat menunya dan mendapat `Galat 403 Akses ditolak` saat membuka alamat langsung. |
| A6 | Lulus | Tambah, ubah, dan hapus butir hafalan bekerja terpisah untuk Kelompok A dan Kelompok B; jumlah kembali 80 hasil. |
| B1 | Lulus | Keterangan hitungan sistem berubah seketika saat mengetik angka (`Hitungan sistem (umur 57 bulan): Normal.`), tersimpan (`Pengukuran Aisyah Putri Contoh disimpan.`), dan tampil di tabel (390 px). |
| B2 | Lulus | Mengubah keterangan tinggi badan Aisyah menjadi `Sangat pendek` memunculkan ikon pensil di tabel dengan tooltip `Diubah guru. Hitungan sistem: Normal`, sementara hitungan sistem tetap terlihat pada modal ubah. |
| B3 | Lulus | Menyimpan dengan satu bagian kosong ditolak dengan pesan Indonesia (`Pilih salah satu.`). Setelah lengkap disimpan (`Pemeriksaan Aisyah Putri Contoh tersimpan.`), tabel menampilkan `1 perlu perhatian` dan golongan darah `O`. |
| B4 | Lulus | `guru2` dan `kepala` (setelah memilih kelas `A1 (2026/2027)` dan semester `Ganjil`) dapat melihat Pemeriksaan Kesehatan kelas A1 tanpa tombol Isi atau Ubah. |
| C1 | Gagal | Di lebar 390 px, 2 foto JPG kecil terunggah (`2 foto diunggah.`) dan tampil di galeri, tetapi foto besar `foto_besar.jpg` (4,78 MB, masih di bawah batas tertulis 10 MB) gagal dua kali dengan status 422 (`Files.0 gagal diunggah.`) dan pesan `Kesalahan saat pengunggahan`. |
| C2 | Lulus | Isian rapor Aisyah tersimpan sebagian (`23 dari 37 isian wajib terisi`), tetap tersimpan setelah muat ulang, dan setelah dilengkapi mencapai `37 dari 37 isian wajib terisi` dengan pesan `Semua isian wajib sudah terisi.`. |
| C3 | Lulus | PDF rapor draf Aisyah (9 halaman A4) terunduh dan memuat tanda `PRATINJAU - BELUM TERBIT` di seluruh halaman 1 sampai 9. |
| C4 | Lulus | Pengajuan rapor Aisyah (`Rapor diajukan ke Kepala RA.`) dan **Ajukan Semua yang Lengkap** (`2 rapor diajukan ke Kepala RA.`) mengubah ketiga rapor A1 menjadi `Diajukan`. Bagi `guru`, seluruh isian terkunci (`Rapor ini hanya dapat dilihat.`). |
| C5 | Lulus | Mengembalikan rapor Bima tanpa catatan ditolak (`Wajib diisi.`). Setelah catatan diisi (`Rapor Bima Saputra Contoh dikembalikan ke wali kelas.`), `guru` menerima notifikasi (`Notifikasi, 1 belum dibaca`) dan melihat kotak catatan `Dikembalikan Kepala RA dengan catatan: ...` di Isi Rapor Bima. |
| C6 | Gagal | `guru` berhasil memperbaiki dan mengajukan kembali rapor Bima, namun saat `kepala` menekan **Setujui dan Terbitkan** (dicoba 2 kali), sistem menolak dengan pesan `Tidak dapat diproses` — `Penanda tangan Kepala RA belum diatur di Pengaturan.`. |
| C7 | Tidak dapat dicek | Tidak ada rapor berstatus `Terbit` akibat blokir A1 dan C6, sehingga revisi rapor Terbit Citra tidak dapat diuji. |
| D1 | Tidak dapat dicek | Tidak ada rapor Aisyah berstatus `Terbit` akibat blokir A1 dan C6. Pada pratinjau `C3_draf.pdf`, latar hias, huruf metrik Arial/Times, kaki halaman `{nomor} \| L C P A`, dokumentasi tanpa kaki halaman, pengukuran, kehadiran, dan nama wali kelas benar, tetapi nama Kepala RA kosong. |
| D2 | Lulus | Bilah kemajuan tampil (`PDF kelas menunggu giliran dibuat...`, lalu `PDF kelas sedang dibuat: 2 dari 3 rapor.`), halaman memperbarui otomatis hingga tombol **Unduh PDF Kelas** muncul. PDF 27 halaman urut nama (Aisyah, Bima, Citra) dengan nomor halaman mulai dari 1 di tiap anak (masih berlabel pratinjau karena C6). |
| E1 | Lulus | Saat tanggal pembagian masih `15/12/2026`, Beranda dan menu Rapor `wali` belum menampilkan rapor (`Belum ada rapor — Rapor Aisyah Putri Contoh tampil di sini mulai tanggal pembagian rapor.`). |
| E2 | Tidak dapat dicek | Tanggal pembagian berhasil diubah menjadi `08/12/2026`, namun `php artisan telaga:kabari-rapor` menghasilkan `0 rapor dikabarkan.` dan tidak ada email baru di log karena belum ada rapor berstatus `Terbit`. |
| E3 | Tidak dapat dicek | Belum ada rapor `Terbit` untuk Aisyah dan Bima akibat blokir A1/C6, sehingga kartu rapor Terbit, catatan tanda tangan/stempel, dan unduhan PDF di portal wali tidak dapat diperiksa. Tampilan 390 px terang dan gelap sendiri rapi. |
| E4 | Lulus | Akses `wali` ke alamat unduhan PDF rapor Citra (`/portal/rapor/3/pdf` maupun `/unduh/rapor/3`) ditolak dengan `Galat 404 Halaman tidak ditemukan`. |
| F1 | Lulus | Mengajukan rapor hafalan Aisyah yang belum lengkap ditolak (`Rapor belum lengkap, sehingga belum ada yang diajukan: Aisyah Putri Contoh.`), daftar kekurangan tampil di bagian atas halaman. Setelah 42/42 terisi, `guru2` berhasil mengajukan. `guru` melihat pesan bukan Guru Qiraati dan tidak dapat mengisi. |
| F2 | Gagal | Pengembalian oleh `kepala` dan pengajuan ulang oleh `guru2` berhasil, tetapi saat `kepala` menekan **Setujui dan Terbitkan** sistem menolak dengan pesan `Tidak dapat diproses` — `Penanda tangan Kepala RA belum diatur di Pengaturan.`. |
| F3 | Gagal | PDF rapor hafalan Aisyah tepat 2 halaman A4, tanpa kaki `LCPA`, dan tidak ada teks terpotong. Namun logo Qiroati tidak ada di kop (dampak A4), nama Kepala RA kosong (dampak A1), dan masih bertanda `PRATINJAU - BELUM TERBIT` (dampak F2). |
| F4 | Tidak dapat dicek | Rapor hafalan Aisyah belum dapat diterbitkan akibat blokir A1/F2 sehingga belum muncul di halaman Rapor portal `wali`. |
| G1 | Lulus | Kartu **Buku Induk** di `/portal/data-tambahan/1` (390 px) menyimpan golongan darah `O`, saudara kandung `2`/tiri `0`/angkat `0`, dan ciri khusus. Input saudara menyaring huruf (`abc2` menjadi `2`). |
| G2 | Lulus | Tab **Buku Induk** pada ubah murid Aisyah menyimpan asal RA/TK, sekolah lanjutan, nomor ijazah, dan tanggal ijazah (`Biodata murid disimpan.`), dan seluruhnya tampil di halaman Lihat Murid (`/staf/murid/1`). |
| G3 | Lulus | Buku Induk `2026/2027` **Satu sisi** menampilkan kemajuan naik (`0%` -> tinggalkan halaman & kembali -> `3 dari 6 murid` `50%` -> siap `6 murid, 12 halaman, cetak satu sisi`). Enam murid terurut NIS dengan 3 murid tanpa NIS di akhir. |
| G4 | Gagal | Lembar profil tepat 2 halaman per anak (bagian A–E, tabel kesehatan, tanpa latar hias, nomor urut 1–6 benar), isian G1, B3, asal RA/TK, berat `17 kg`, dan tinggi `105 cm` tampil. Namun isian G2 untuk sekolah lanjutan, nomor ijazah, dan tanggal ijazah kosong di bagian `21. Tamat belajar`; lebar kolom tabel kesehatan tidak seimbang saat catatan terisi; nomor `20.` terlewat; rapor Terbit tidak dapat dicek karena A1/C6/F2. |
| G5 | Lulus | Pembuatan ulang **Bolak-balik** berjalan dengan kemajuan (`4 dari 6 murid`, `66%`) hingga siap (`6 murid, 12 halaman, cetak bolak-balik`) dan tiap anak mulai di halaman ganjil (1, 3, 5, 7, 9, 11). Penyisipan halaman kosong untuk anak berhalaman ganjil belum terpicu karena belum ada rapor Terbit. |
| G6 | Lulus | `guru` ditolak membuka `/staf/buku-induk` (`Galat 403 Akses ditolak`) dan alamat unduhan `/unduh/buku-induk/1` (`Galat 404 Halaman tidak ditemukan`). |
| G7 | Lulus | Status Citra diubah menjadi `Pindah` dengan sekolah tujuan `RA Harapan Bangsa` (`Status murid diubah.`). Setelah buku induk dibuat ulang, Citra tetap masuk pada urutan ke-3 dengan bagian `22. Pindah sekolah` terisi (`Dari tingkat: A`, `Ke sekolah: RA Harapan Bangsa`, `Tanggal: 8 Desember 2026`). |
| H1 | Lulus | Seluruh 14 halaman menu Rapor di 390 px dan 1280 px pada mode terang dan gelap tampil tanpa overflow horizontal halaman, tabel lebar dapat digulir, dan kontras terbaca jelas. |
| H2 | Lulus | Beranda `guru`, `kepala`, dan `operator` tidak memunculkan galat; angka `Draf rapor: 0` di beranda `guru` cocok dengan kondisi 0 draf saat ketiga rapor sudah berstatus `Diajukan`. |
| H3 | Lulus | Tombol aksi baru (`Isi`, `Ajukan`, `Kembalikan`, `Setujui`, `Buat Buku Induk`, `Unduh`) menampilkan keadaan memuat, notifikasi sesudah aksi, dan label sesuai aksinya. |

## Temuan

### T1 · Bug · Berat · Pilihan penanda tangan Kepala RA tidak tersedia di Pengaturan sehingga penerbitan rapor utama dan rapor hafalan terblokir
- Halaman dan peran: `/staf/pengaturan` (`admin`), `/staf/persetujuan-rapor` (`kepala`), `/staf/persetujuan-rapor-hafalan` (`kepala`), PDF rapor & rapor hafalan.
- Langkah:
  1. Masuk sebagai `admin` dan buka **Sistem → Pengaturan** (`/staf/pengaturan`).
  2. Cari kolom pemilihan akun `kepala` sebagai penanda tangan Kepala RA di seluruh halaman Pengaturan (Identitas Aplikasi dan Sekolah, Kontak Sekolah, Keuangan).
  3. Masuk sebagai `kepala`, buka **Persetujuan Rapor** (`/staf/persetujuan-rapor`) dan **Persetujuan Hafalan** (`/staf/persetujuan-rapor-hafalan`), lalu tekan **Aksi → Setujui → Setujui dan Terbitkan** pada rapor Aisyah.
- Harapan: Di Pengaturan tersedia pilihan penanda tangan Kepala RA sehingga setelah dipilih, Kepala RA dapat menyetujui dan menerbitkan rapor utama maupun rapor hafalan, dan nama Kepala RA tercetak di PDF.
- Yang terjadi: Tidak ada kolom pemilihan penanda tangan Kepala RA di halaman `/staf/pengaturan`. Saat `kepala` menekan **Setujui dan Terbitkan** pada rapor utama (C6) maupun rapor hafalan (F2), sistem menolak dengan notifikasi merah: `"Tidak dapat diproses"` — `"Penanda tangan Kepala RA belum diatur di Pengaturan."`. Pada PDF pratinjau rapor (`C3_draf.pdf` hal. 7) dan rapor hafalan (`F3_hafalan_aisyah.pdf` hal. 2), ruang nama di bawah `Mengetahui / Kepala RA Al Kautsar` tercetak kosong.
- Tangkapan layar: `pengujian/tahap-7/A1.png`, `pengujian/tahap-7/A1_bawah.png`, `pengujian/tahap-7/C6.png`, `pengujian/tahap-7/F2_setujui.png`, `pengujian/tahap-7/pdf_img/C3_draf_p07.png`.
- Saran dari sisi pengguna (boleh kosong): Tampilkan pilihan akun penanda tangan Kepala RA di halaman Pengaturan agar staf dapat mengaturnya sebelum persetujuan rapor.

### T2 · Bug · Berat · Unggahan latar rapor dan logo Qiroati di Tampilan Rapor selalu ditolak saat disimpan
- Halaman dan peran: `/staf/tampilan-rapor` (`operator`).
- Langkah:
  1. Masuk sebagai `operator`, buka **Rapor → Tampilan Rapor**.
  2. Unggah gambar latar rapor (`latar_uji.png`) pada kolom **Latar Halaman Rapor Baru** dan `logo_qiroati.png` pada kolom **Logo Qiroati (Rapor Hafalan)** hingga keduanya menampilkan status `Pengunggahan selesai`.
  3. Klik tombol **Simpan Latar**.
  4. Ulangi percobaan secara terpisah: unggah hanya `logo_qiroati.png`, lalu hanya `foto1.jpg` pada latar rapor, tunggu hingga `Pengunggahan selesai`, lalu klik **Simpan Latar**.
- Harapan: Gambar latar dan logo Qiroati tersimpan, tampil di pratinjau bagian atas, ada umpan balik simpan berhasil, latar dapat dikembalikan ke bawaan, dan logo Qiroati tercetak di kop rapor hafalan.
- Yang terjadi: Pada semua percobaan (bersamaan maupun satu per satu, PNG maupun JPG), meski kotak unggah menampilkan `"Pengunggahan selesai"`, menekan **Simpan Latar** selalu memunculkan notifikasi peringatan kuning: `"Pilih gambar yang akan dipakai."`. Kartu atas tetap menampilkan `"Gambar bawaan"` dan `"Logo Qiroati: Belum diunggah"`, tidak muncul tombol pengembalian ke bawaan, dan logo Qiroati tidak tampil di kop PDF rapor hafalan (`F3_hafalan_aisyah.pdf`).
- Tangkapan layar: `pengujian/tahap-7/A4_setelah_unggah.png`, `pengujian/tahap-7/A4.png`, `pengujian/tahap-7/pdf_img/F3_hafalan_aisyah_p01.png`.
- Saran dari sisi pengguna (boleh kosong):

### T3 · Bug · Berat · Foto kegiatan berukuran di atas 3 MB gagal diunggah meski di bawah batas tertulis 10 MB
- Halaman dan peran: `/staf/foto-kegiatan` (`guru`, lebar 390 px).
- Langkah:
  1. Masuk sebagai `guru` dengan lebar layar 390 px dan buka **Rapor → Foto Kegiatan**.
  2. Unggah tiga berkas JPG (`foto1.jpg` 41 KB, `foto2.jpg` 36 KB, dan `foto_besar.jpg` 4,78 MB).
  3. Ulangi percobaan kedua dengan mengunggah `foto_besar.jpg` sendirian.
- Harapan: Semua foto JPG di bawah batas tertulis (`JPG, PNG, atau WebP, paling besar 10 MB per foto.`) berhasil terunggah dan tampil sebagai galeri.
- Yang terjadi: Dua foto kecil berhasil terunggah (`"2 foto diunggah."`) dan tampil di galeri. Namun `foto_besar.jpg` (tampil `4.9 MB`) gagal pada kedua percobaan dengan status HTTP 422 (`"Files.0 gagal diunggah."`) dan pesan merah pada kotak unggah: `"Kesalahan saat pengunggahan"` — `"ketuk untuk mencoba lagi"`.
- Tangkapan layar: `pengujian/tahap-7/C1.png`, `pengujian/tahap-7/C1_retry_besar.png`.
- Saran dari sisi pengguna (boleh kosong): Pastikan foto di atas 3 MB (sampai 10 MB sesuai keterangan di layar) dapat diterima oleh unggahan, atau tampilkan batas ukuran sebenarnya dengan pesan yang jelas bagi guru.

### T4 · Bug · Sedang · Isian sekolah lanjutan, nomor ijazah, dan tanggal ijazah tidak tampil di lembar Buku Induk
- Halaman dan peran: `/staf/murid/1/ubah`, `/staf/murid/1`, `/staf/buku-induk` (`operator`), PDF `G3_buku_induk_satu_sisi.pdf`.
- Langkah:
  1. Di `/staf/murid/1/ubah` tab **Buku Induk** (Aisyah), isi **Berasal dari RA atau TK** = `TK Pertiwi Contoh`, **Melanjutkan ke Sekolah** = `SDN 01 Kota Contoh`, **Nomor Ijazah** = `IJZ-2026-001`, dan **Tanggal Ijazah** = `20/06/2026`, lalu simpan.
  2. Periksa `/staf/murid/1` (semua isian tampil).
  3. Buat dan unduh PDF Buku Induk di `/staf/buku-induk`, lalu periksa halaman 1 dan 2 milik Aisyah.
- Harapan: Seluruh isian G2 muncul di tempatnya pada lembar Buku Induk Aisyah.
- Yang terjadi: Di halaman 1 Buku Induk, `Berasal dari RA / TK : TK Pertiwi Contoh` muncul. Namun di halaman 2 bagian `D. MENINGGALKAN SEKOLAH → 21. Tamat belajar`, seluruh baris (`a. Tamat belajar`, `b. Tahun tamat`, `c. No. Ijazah`, `d. Melanjutkan ke sekolah`) tercetak kosong.
- Tangkapan layar: `pengujian/tahap-7/G2_lihat_murid.png`, `pengujian/tahap-7/pdf_img/G3_buku_induk_satu_sisi_p02.png`.
- Saran dari sisi pengguna (boleh kosong): Jika bagian 21 hanya dicetak untuk murid berstatus Lulus, sebaiknya beri keterangan pada tab Buku Induk agar operator memahami kapan isian ijazah dan sekolah lanjutan akan tercetak, atau cetak nilai yang sudah diisi pada bagian 21.

### T5 · Tampilan · Sedang · Lebar kolom tabel Data Perkembangan Kesehatan di Buku Induk tidak seimbang ketika catatan khusus terisi
- Halaman dan peran: PDF Buku Induk (`G3_buku_induk_satu_sisi.pdf` halaman 2 milik Aisyah, dibandingkan dengan halaman 6 milik Citra).
- Langkah:
  1. Isi Pemeriksaan Kesehatan Aisyah dengan catatan singkat (`Gigi depan perlu lebih rajin disikat.`).
  2. Buat dan buka PDF Buku Induk halaman 2 (Aisyah).
- Harapan: Keempat kelompok kolom semester (`Kelompok A Semester I/II`, `Kelompok B Semester I/II`) memiliki lebar yang proporsional dan teks judul kolom tidak terhimpit.
- Yang terjadi: Karena teks catatan khusus di baris 10 hanya terisi di kolom `Kelompok A Semester I`, kolom tersebut melebar jauh melebihi tiga kolom semester lainnya, sehingga kolom `Semester II` dan `Kelompok B Semester I/II` menjadi sangat sempit dan label `Baik` / `Cu-kup` / `Ku-rang` hampir menyentuh garis kolom. Pada halaman 6 (Citra, tanpa catatan khusus), keempat kolom tampil seimbang.
- Tangkapan layar: `pengujian/tahap-7/pdf_img/G3_buku_induk_satu_sisi_p02.png` (bandingkan dengan `pengujian/tahap-7/pdf_img/G7_buku_induk_citra_pindah_p06.png`).
- Saran dari sisi pengguna (boleh kosong): Buat lebar keempat kolom semester tetap seragam dan bungkus teks catatan khusus sesuai lebar kolomnya.

### T6 · Tampilan · Ringan · Penomoran butir pada lembar Buku Induk melompat dari nomor 19 ke 21
- Halaman dan peran: PDF Buku Induk (`G3_buku_induk_satu_sisi.pdf` halaman 1 dan 2).
- Langkah: Buka halaman 1 dan halaman 2 lembar profil murid pada PDF Buku Induk.
- Harapan: Nomor urut butir di lembar Buku Induk berurutan tanpa ada nomor yang terlewat.
- Yang terjadi: Halaman 1 berakhir di bagian `C. MUTASI` butir `19. Diterima tanggal`, lalu halaman 2 menampilkan `Data Perkembangan Kesehatan` tanpa nomor butir dan langsung dilanjutkan ke `D. MENINGGALKAN SEKOLAH` butir `21. Tamat belajar` (nomor `20.` tidak ada).
- Tangkapan layar: `pengujian/tahap-7/pdf_img/G3_buku_induk_satu_sisi_p01.png`, `pengujian/tahap-7/pdf_img/G3_buku_induk_satu_sisi_p02.png`.
- Saran dari sisi pengguna (boleh kosong): Beri nomor `20.` pada bagian Data Perkembangan Kesehatan atau rapikan penomorannya agar berurutan.

### T7 · Tampilan · Ringan · Teks "PRATINJAU - BELUM TERBIT" menempel pada tepi atas spanduk judul halaman Dokumentasi Kegiatan
- Halaman dan peran: PDF rapor draf (`C3_draf.pdf` halaman 8 dan 9).
- Langkah: Unduh dan buka PDF rapor draf pada halaman Lampiran Dokumentasi Kegiatan 8 Dimensi Profil Lulusan.
- Harapan: Tanda pratinjau terbaca rapi dengan jarak cukup dan tidak menempel pada elemen judul.
- Yang terjadi: Tulisan merah `"PRATINJAU - BELUM TERBIT"` berada tepat di dalam tepi atas spanduk kuning `"Dokumentasi Kegiatan 8 Dimensi Profil Lulusan"`, sedikit menempel pada bagian atas huruf judul.
- Tangkapan layar: `pengujian/tahap-7/pdf_img/C3_draf_p08.png`.
- Saran dari sisi pengguna (boleh kosong):

### T8 · Tampilan · Ringan · Inkonsistensi penulisan satuan ("Cm"/"Kg" vs "cm"/"kg") dan ejaan ("Qiraati" vs "Qiroati")
- Halaman dan peran: Portal wali `/portal/rapor` (`wali`), PDF rapor (`C3_draf.pdf` hal. 7), `/staf/pengukuran` (`guru`), `/staf/isi-rapor/4` (`guru2`), `/staf/tampilan-rapor` (`operator`).
- Langkah: Bandingkan penulisan satuan ukuran dan nama program Qiraati di beberapa halaman dan PDF.
- Harapan: Penulisan istilah dan satuan konsisten di seluruh aplikasi dan cetakan.
- Yang terjadi: Di `/staf/pengukuran` dan Buku Induk satuan ditulis huruf kecil (`105 cm`, `17 kg`, `49,5 cm`), sedangkan di `/portal/rapor` dan PDF rapor ditulis kapital awal (`105 Cm`, `17 Kg`, `49,5 Cm`). Selain itu, pada halaman Rapor Hafalan dipakai ejaan `"Qiraati"` (`Qiraati (jilid dan halaman)`), sedangkan pada teks bantu di bawahnya dan halaman Tampilan Rapor dipakai `"Qiroati"` (`Perkembangan hafalan dan Qiroati anak.`, `Logo Qiroati`).
- Tangkapan layar: `pengujian/tahap-7/E3_rapor_terang_390.png`, `pengujian/tahap-7/B2.png`, `pengujian/tahap-7/A4_awal.png`.
- Saran dari sisi pengguna (boleh kosong): Samakan penulisan satuan menjadi `cm`/`kg` dan pilih satu ejaan baku (`Qiraati` atau `Qiroati`) di seluruh antarmuka dan PDF.

### T9 · UX · Sedang · Tidak ada tautan langsung menuju halaman Data Tambahan anak di Beranda maupun menu Akun portal wali
- Halaman dan peran: `/portal` dan `/portal/akun` (`wali`, 390 px dan 1280 px).
- Langkah:
  1. Masuk sebagai `wali`.
  2. Periksa seluruh kartu dan menu di Beranda (`/portal`) serta halaman Akun (`/portal/akun`) untuk membuka Data Tambahan Aisyah.
- Harapan: Wali dapat menemukan tombol atau tautan menuju Data Tambahan anak dari Beranda atau menu Akun tanpa harus mengetik alamat URL sendiri.
- Yang terjadi: Tidak ada tombol atau tautan menuju `/portal/data-tambahan/1` pada Beranda (kartu Tagihan, Saldo Tabungan, Kehadiran, Data Anak) maupun halaman Akun. Halaman Data Tambahan hanya dapat dibuka dengan mengetik alamat `/portal/data-tambahan/1` secara langsung (di halaman tersebut tampil status `"Belum lengkap"`).
- Tangkapan layar: `pengujian/tahap-7/E1_beranda_390.png`, `pengujian/tahap-7/G1_awal_390.png`.
- Saran dari sisi pengguna (boleh kosong): Tambahkan tombol atau tautan "Lengkapi Data Tambahan" pada kartu Data Anak di Beranda atau pada daftar Anak di halaman Akun.

### T10 · UX · Sedang · Tombol "Unggah Foto" di halaman Foto Kegiatan berada di bawah seluruh daftar galeri foto
- Halaman dan peran: `/staf/foto-kegiatan` (`guru`, 390 px).
- Langkah:
  1. Buka **Rapor → Foto Kegiatan** di lebar 390 px setelah sudah ada foto di galeri.
  2. Perhatikan posisi kotak unggah **Foto Baru**, kolom **Keterangan**, galeri foto, dan tombol **Unggah Foto**.
- Harapan: Tombol **Unggah Foto** berada tepat di bawah kolom **Foto Baru** dan **Keterangan** agar mudah dijangkau.
- Yang terjadi: Urutan tampilan dari atas ke bawah adalah kotak `Foto Baru` → `Keterangan` → seluruh kartu galeri foto → tombol `Unggah Foto` di bagian paling bawah. Jika galeri berisi banyak foto, guru harus menggulir panjang ke bawah setelah memilih berkas hanya untuk menekan **Unggah Foto**.
- Tangkapan layar: `pengujian/tahap-7/C1.png`.
- Saran dari sisi pengguna (boleh kosong): Letakkan tombol **Unggah Foto** tepat di bawah isian **Keterangan**, di atas galeri foto.

### T11 · UX · Ringan · Panel kalender pemilih tanggal di Jadwal Rapor tidak menutup otomatis setelah tanggal dipilih
- Halaman dan peran: `/staf/jadwal-rapor` (`operator`, 1280 px).
- Langkah:
  1. Buka **Rapor → Jadwal Rapor**.
  2. Klik kolom **Tanggal Pembagian Rapor**, lalu klik tanggal `15` pada kalender.
  3. Coba langsung klik tombol **Simpan Jadwal**.
- Harapan: Setelah tanggal diklik, kalender menutup otomatis sehingga tombol **Simpan Jadwal** dapat langsung diklik.
- Yang terjadi: Panel kalender tetap terbuka dan menutupi tombol **Simpan Jadwal** di bawahnya; pengguna harus mengklik area luar atau menekan `Escape` terlebih dahulu.
- Tangkapan layar: `pengujian/tahap-7/A2_before_save.png`.
- Saran dari sisi pengguna (boleh kosong): Tutup panel kalender secara otomatis setelah pengguna memilih tanggal.

### T12 · UX · Ringan · Label tombol konfirmasi modal memakai "Kirim" dan urutan tombol header Template Rapor tidak konsisten
- Halaman dan peran: `/staf/template-rapor` (`operator`), `/staf/pengukuran` (`guru`).
- Langkah:
  1. Buka **Template Rapor** dan perhatikan urutan tombol di atas tabel (`Tambah Bagian`, `Hapus Bagian`, `Ubah Bagian`, `Tambah Butir`) lalu buka modal **Tambah Bagian**, **Ubah Bagian**, dan **Hapus Bagian**.
  2. Buka **Pengukuran Tumbuh Kembang** lalu buka modal **Catat** / **Ubah**.
- Harapan: Label tombol konfirmasi pada setiap modal sesuai dengan aksinya (`Tambah`, `Simpan`, `Hapus`) dan urutan tombol header konsisten dengan halaman Butir Hafalan (`Tambah Bagian`, `Ubah Bagian`, `Hapus Bagian`, `Tambah Butir`).
- Yang terjadi: Modal Tambah/Ubah/Hapus Bagian di Template Rapor dan modal Catat/Ubah di Pengukuran memakai label generik `"Kirim"`. Selain itu, pada Template Rapor tombol merah `"Hapus Bagian"` diletakkan di tengah antara `"Tambah Bagian"` dan `"Ubah Bagian"`, berbeda dari Butir Hafalan yang menaruh `"Hapus Bagian"` setelah `"Ubah Bagian"`.
- Tangkapan layar: `pengujian/tahap-7/A3_awal.png`, `pengujian/tahap-7/A3_hapus_modal.png`, `pengujian/tahap-7/B2_modal.png`.
- Saran dari sisi pengguna (boleh kosong): Ganti label `"Kirim"` menjadi `"Tambah"`, `"Simpan"`, atau `"Hapus"` sesuai aksi modal, dan samakan urutan tombol header dengan halaman Butir Hafalan.

### T13 · UX · Ringan · Teks kartu "Draf rapor: 0" di Beranda guru kurang tepat saat semua rapor sudah diajukan, dan pilihan kelas Kepala RA tidak memilih tahun aktif otomatis
- Halaman dan peran: `/staf` (`guru`, `kepala`), `/staf/pemeriksaan-kesehatan` (`kepala`).
- Langkah:
  1. Setelah ketiga rapor A1 berstatus `Diajukan`, buka Beranda `/staf` sebagai `guru` dan `kepala`.
  2. Sebagai `kepala`, buka **Pemeriksaan Kesehatan** (`/staf/pemeriksaan-kesehatan`).
- Harapan: Keterangan di Beranda mencerminkan kondisi sebenarnya dan pemilih kelas memudahkan pemilihan kelas pada tahun ajaran aktif.
- Yang terjadi: Di Beranda `guru`, kartu `Draf rapor` menampilkan angka `0` dengan keterangan `"Belum ada draf rapor. Buka Pengisian Rapor untuk membuatnya."`, padahal ketiga rapor sudah dibuat dan sedang berstatus `Diajukan`. Di halaman Pemeriksaan Kesehatan akun `kepala`, kolom Kelas dan Semester tampil kosong (`Pilih salah satu opsi`), dan daftar pilihan Kelas menaruh tahun ajaran mendatang (`A1 (2027/2028)`, `B1 (2027/2028)`) di atas tahun ajaran aktif (`A1 (2026/2027)`).
- Tangkapan layar: `pengujian/tahap-7/H2_beranda_guru.png`, `pengujian/tahap-7/B4_kepala.png`.
- Saran dari sisi pengguna (boleh kosong): Sesuaikan teks kartu Draf rapor ketika tidak ada draf tetapi ada rapor yang diajukan/terbit, dan dahulukan kelas tahun ajaran aktif pada pilihan dropdown.

## Tidak dapat dicek
- C7: Tidak ada rapor Citra berstatus `Terbit` karena persetujuan rapor ditolak oleh pesan `"Penanda tangan Kepala RA belum diatur di Pengaturan."` (A1/C6), sehingga alur buka kembali (revisi) rapor Terbit dan verifikasi versi baru tidak dapat dijalankan.
- D1: Tidak ada rapor Aisyah berstatus `Terbit` akibat blokir A1/C6, sehingga PDF rapor Terbit tanpa tanda pratinjau tidak dapat diunduh dan diperiksa.
- E2: Karena belum ada rapor berstatus `Terbit` akibat blokir A1/C6, perintah `php artisan telaga:kabari-rapor` melaporkan `"0 rapor dikabarkan."`, sehingga notifikasi wali dan isi email di `storage/logs/laravel.log` tidak dapat dicek.
- E3: Karena belum ada rapor berstatus `Terbit` akibat blokir A1/C6, kartu rapor Terbit, catatan tanda tangan/stempel di cetakan, dan unduhan PDF rapor di portal `wali` tidak dapat diperiksa.
- F4: Karena rapor hafalan Aisyah belum dapat diterbitkan akibat blokir A1/F2, penampilan rapor hafalan di samping rapor utama dan unduhannya di halaman Rapor portal `wali` tidak dapat diperiksa.
