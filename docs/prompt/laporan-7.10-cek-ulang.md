# Laporan Pemeriksaan Browser Tahap 7 (Cek Ulang)

## Ringkasan
- Butir skenario: Lulus 22, Gagal 0, Tidak dapat dicek 0
- Temuan: Bug 0, Tampilan 2, UX 1

## Hasil per butir
| Kode | Hasil | Catatan singkat |
|---|---|---|
| P1 | Lulus | Di `/staf/pengaturan`, bagian **Penanda Tangan** (`Akun Kepala RA`) hanya menampilkan akun berperan Kepala RA (`Kepala RA Contoh`), tersimpan (`Pengaturan disimpan.`), dan tetap terpilih setelah muat ulang. |
| P2 | Lulus | Di `/staf/tampilan-rapor`, unggah logo Qiroati saja tersimpan (`Latar rapor disimpan.`) dan tampil di pratinjau; unggah latar rapor saja tersimpan dan pratinjau berubah; klik **Kembalikan ke bawaan** mengembalikan latar ke bawaan (`Dikembalikan ke gambar bawaan.`) sementara logo Qiroati tetap terpasang. |
| P3 | Lulus | Di `/staf/foto-kegiatan` (390 px), foto 4,78 MB (`foto_besar.jpg`) dan `foto1.jpg` berhasil terunggah (`2 foto diunggah.`) dan tampil di galeri. Tombol **Unggah Foto** berada tepat di bawah kolom **Keterangan**, di atas galeri. |
| P4 | Lulus | Tab **Buku Induk** di `/staf/murid/1/ubah` menampilkan penjelasan `"Sekolah lanjutan dan data ijazah baru tercetak di buku induk setelah status murid Lulus."`. Setelah status Aisyah diubah menjadi `Lulus`, bagian `21. Tamat belajar` di Buku Induk terisi penuh dengan tanggal tamat `20 Juni 2026` (sama dengan tanggal ijazah), nomor ijazah `IJZ-2026-001 (20 Juni 2026)`, dan sekolah lanjutan `SDN 01 Kota Contoh`. |
| P5 | Lulus | Setelah pemeriksaan kesehatan Aisyah diisi catatan khusus panjang, tabel kesehatan di halaman 2 Buku Induk berjudul `20. Data Perkembangan Kesehatan` dan keempat kolom semester tetap hampir sama lebar dengan teks catatan terbungkus rapi. |
| P6 | Lulus | Pada PDF rapor draf (`P6_draf.pdf`), tulisan `PRATINJAU - BELUM TERBIT` pada halaman Dokumentasi Kegiatan maupun halaman lainnya berada di atas spanduk judul, tidak menempel pada judul, dan tidak terpotong di tepi atas. |
| P7 | Lulus | Di Beranda portal `wali` (390 px), kartu **Data Anak** memuat tombol **Data Tambahan Anak** yang mengarah ke `/portal/data-tambahan/1` untuk Aisyah dan berubah ke `/portal/data-tambahan/2` saat anak diganti ke Bima. |
| P8 | Lulus | Di `/staf/jadwal-rapor`, setelah memilih tanggal akhir hitung (`07/12/2026`) maupun tanggal pembagian (`15/12/2026`), panel kalender menutup sendiri sehingga tombol **Simpan Jadwal** tidak tertutup. |
| P9 | Lulus | Urutan tombol atas **Template Rapor** adalah `Tambah Bagian`, `Ubah Bagian`, `Hapus Bagian`, `Tambah Butir`. Tombol konfirmasi modal bertuliskan `Tambah`, `Simpan`, dan `Hapus`; modal Catat dan Ubah di **Pengukuran** bertuliskan `Simpan`. |
| P10 | Lulus | Di **Pemeriksaan Kesehatan** akun `kepala`, kelas tahun ajaran aktif (`A1 (2026/2027)`, `B1 (2026/2027)`) berada paling atas. Di Beranda `guru` setelah semua rapor diajukan, kartu `Draf rapor: 0` menampilkan `"Tidak ada rapor yang menunggu dikerjakan. Buka Pengisian Rapor untuk melihat statusnya."`. |
| A4 | Lulus | Penggantian latar rapor dan logo Qiroati, pratinjau, pengembalian latar ke bawaan, serta umpan balik notifikasi di setiap aksi bekerja penuh dengan logo Qiroati tetap terpasang. |
| C1 | Lulus | Unggah foto JPG termasuk ukuran di atas 3 MB (`foto_besar.jpg`, 4,78 MB) di lebar 390 px berhasil dan tampil sebagai galeri. |
| C6 | Lulus | Setelah `guru` memperbaiki dan mengajukan ulang rapor Bima, `kepala` berhasil menyetujui ketiga rapor A1 (`Rapor ... terbit.`) hingga seluruhnya berstatus `Terbit`. |
| C7 | Lulus | `kepala` membuka kembali rapor Citra (`Rapor Citra Lestari Contoh dibuka kembali menjadi versi 2.`), `guru` mengubah dan mengajukan kembali, lalu `kepala` menyetujui hingga berstatus `Terbit · Versi 2`; versi 1 (`/staf/isi-rapor/3`) tetap ada dan dapat dilihat. |
| D1 | Lulus | PDF rapor Aisyah Terbit (`D1_aisyah_terbit.pdf`, 9 halaman A4) tanpa tanda pratinjau, latar hias terpasang, huruf metrik Arial/Times (`Arimo`/`Tinos`/`Carlito`) tanpa huruf kotak, kaki halaman bergaris (`Aisyah Putri Contoh` kiri, `{nomor} \| L C P A` kanan), dokumentasi tanpa kaki halaman, satuan `105 cm`/`17 kg`/`49,5 cm` (huruf kecil), kehadiran benar, serta nama wali kelas (`Guru Contoh`) dan Kepala RA (`Kepala RA Contoh`) benar. |
| E2 | Lulus | Setelah tanggal pembagian diubah ke hari ini (`08/12/2026`) dan `php artisan telaga:kabari-rapor` dijalankan (`3 rapor dikabarkan.`), `wali` menerima 3 notifikasi baru di `/portal/notifikasi` dan email masuk ke `storage/logs/laravel.log` dengan subjek `"Rapor Aisyah Putri Contoh sudah dapat dilihat"` serta isi yang wajar. |
| E3 | Lulus | Di portal `wali` (390 px, mode terang dan gelap), kartu `Rapor Terbit` tampil di Beranda, rapor Terbit Aisyah dan Bima tampil dan terunduh di `/portal/rapor`, satuan tumbuh kembang tertulis `cm` dan `kg`, serta halaman 7 PDF unduhan wali memuat catatan `"Salinan digital. Rapor resmi bertanda tangan dan berstempel dibagikan sekolah."`. |
| F2 | Lulus | Di **Persetujuan Hafalan**, `kepala` mengembalikan rapor hafalan Aisyah sekali, `guru2` memperbaiki dan mengajukan kembali, lalu `kepala` menyetujui hingga berstatus `Terbit` (`Rapor Aisyah Putri Contoh terbit.`). |
| F3 | Lulus | PDF rapor hafalan Terbit Aisyah (`F3_hafalan_aisyah_terbit.pdf`) tepat 2 halaman A4, tanpa pratinjau, kop berlogo RA di kiri dan logo Qiroati di kanan, tidak ada teks terpotong, tanpa kaki `LCPA`, dan nama `Kepala RA Contoh` serta `Guru Qiraati Contoh` tercetak benar. |
| F4 | Lulus | Di `/portal/rapor` akun `wali`, `Rapor Hafalan Semester Ganjil 2026/2027` untuk Aisyah tampil berlabel jelas di bawah `Rapor Semester Ganjil 2026/2027` dengan tombol `Unduh PDF` dan `Lihat`, serta dapat diunduh (HTTP 200). |
| G4 | Lulus | PDF Buku Induk Satu sisi (`G4_P4_P5_satu_sisi.pdf`, 41 halaman) memuat 6 murid berurut NIS: tiap anak mulai dengan lembar profil tepat 2 halaman (bagian A–E, tabel kesehatan bernomor 20), diikuti rapor dan rapor hafalan Terbit tanpa latar hias; isian G1, G2 (termasuk bagian 21 Aisyah Lulus), B3, serta tinggi `105 cm` dan berat `17 kg` tampil di tempatnya; halaman dokumentasi tetap berjudul `DOKUMENTASI KEGIATAN PEMBELAJARAN`. |
| G5 | Lulus | PDF Buku Induk Bolak-balik (`G5_bolak_balik.pdf`, 44 halaman) memulai setiap anak pada halaman ganjil (halaman 1, 15, 27, 39, 41, 43) dengan 3 halaman kosong disisipkan otomatis pada halaman 14, 26, dan 38. |

## Temuan

### T1 · Tampilan · Sedang · Teks NIS bertumpuk dengan teks Jenis kelamin pada kartu Data Anak di Beranda portal wali lebar 390 px
- Halaman dan peran: `/portal` (`wali`, lebar 390 px).
- Langkah:
  1. Masuk sebagai `wali` pada layar lebar 390 px.
  2. Gulir ke kartu **Data Anak** pada Beranda untuk melihat tombol **Data Tambahan Anak** (P7).
- Harapan: Kolom `NIS` dan `Jenis kelamin` tampil rapi dalam dua kolom tanpa teks yang saling menimpa.
- Yang terjadi: Nilai `NIS` (`100000000000260001`, 18 digit) meluber ke kanan hingga bertumpuk dengan nilai `Jenis kelamin` (`Perempuan`) di sebelahnya.
- Tangkapan layar: `pengujian/tahap-7-ulang/P7.png`.
- Saran dari sisi pengguna (boleh kosong): Tampilkan baris `NIS` satu baris penuh (seperti `Nama lengkap`) atau izinkan pembungkusan baris agar tidak menimpa kolom `Jenis kelamin` pada layar ponsel.

### T2 · Tampilan · Ringan · Judul "DOKUMENTASI KEGIATAN PEMBELAJARAN" pada lampiran rapor di PDF Buku Induk tampak bergeser ke kanan
- Halaman dan peran: PDF Buku Induk (`G4_P4_P5_satu_sisi.pdf` halaman 10–11, 23–24, 34–35).
- Langkah: Buat Buku Induk saat rapor sudah Terbit, lalu buka halaman Dokumentasi Kegiatan di dalam PDF Buku Induk.
- Harapan: Judul `DOKUMENTASI KEGIATAN PEMBELAJARAN` tampil sejajar rapi (rata tengah atau rata kiri sejajar tabel).
- Yang terjadi: Judul `DOKUMENTASI KEGIATAN PEMBELAJARAN` tercetak bergeser ke sisi kanan di atas tabel, bukan tepat di tengah maupun rata kiri tabel.
- Tangkapan layar: `pengujian/tahap-7-ulang/pdf_img/G4_satu_sisi_p10.png`.
- Saran dari sisi pengguna (boleh kosong): Rata-tengahkan judul halaman dokumentasi kegiatan agar sejajar dengan lebar tabel di bawahnya.

### T3 · UX · Ringan · Tombol "Kembalikan ke bawaan" di Tampilan Rapor memakai dialog konfirmasi bawaan peramban
- Halaman dan peran: `/staf/tampilan-rapor` (`operator`).
- Langkah:
  1. Unggah latar rapor baru lalu simpan.
  2. Klik tautan/tombol **Kembalikan ke bawaan** di bawah pratinjau latar halaman rapor.
- Harapan: Konfirmasi aksi memakai jendela modal yang seragam dengan halaman lain di aplikasi.
- Yang terjadi: Mengklik **Kembalikan ke bawaan** memunculkan dialog `confirm` bawaan peramban (`"Kembalikan ke gambar bawaan?"`), berbeda dengan konfirmasi modal aplikasi di halaman Rapor lainnya.
- Tangkapan layar: `pengujian/tahap-7-ulang/P2_setelah_kembalikan.png`.
- Saran dari sisi pengguna (boleh kosong): Ganti dialog konfirmasi bawaan peramban dengan modal konfirmasi yang seragam dengan tombol aksi lain.

## Tidak dapat dicek
(Tidak ada — seluruh butir cek ulang dapat dijalankan dan diperiksa.)
