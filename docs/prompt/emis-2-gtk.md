# Prompt Gemini: Menjelajah EMIS GTK (Baca Saja)

Salin seluruh isi file ini ke Gemini sebagai satu prompt, setelah `docs/prompt/emis-1-eksplor.md` selesai. Gemini butuh akses terminal di folder projek dan kendali browser.

---

## Tujuan

Kamu membantu pengembang TELAGA (sistem administrasi RA Al Kautsar di `D:\Laravel\Telaga`) mempelajari EMIS GTK (guru dan tenaga kependidikan) Kemenag. Tugasmu menjelajah **semua** menu EMIS GTK yang dapat dibuka akun sekolah, menangkap layarnya, mengunduh berkas ekspor yang tersedia, lalu menulis laporan berisi struktur setiap halaman. Pengembang akan memakai laporan itu untuk memastikan TELAGA tidak membuat ulang fitur yang sudah ada di EMIS GTK. Kamu **tidak** menilai atau membandingkan dengan TELAGA, cukup mencatat apa adanya.

## Aturan

Ikuti bagian **Larangan mutlak**, **Login dan sesi**, **Cara menjelajah** (langkah 1–6), dan **Format laporan** di `docs/prompt/emis-1-eksplor.md`, dengan perubahan ini:
- Semua hasil disimpan di `D:\Laravel\Telaga\referensi\emis-gtk\` (subfolder `gambar\`, `unduhan\`, dan `laporan.md`). Jangan mengubah file lain di repository.
- Judul laporan: `# Laporan Penjelajahan EMIS GTK`.
- Tambahan larangan: jangan menekan tombol yang mengajukan atau memproses tunjangan, sertifikasi, inpassing, SKMT, SKBK, kinerja, presensi, atau cuti. Membuka halamannya untuk dilihat boleh.
- Untuk daftar guru dan pegawai, buka **satu** contoh rincian guru dan **satu** contoh tenaga kependidikan (jika ada), lalu tangkap semua tab rinciannya.

## Prioritas jika waktu terbatas

Kerjakan berurutan:
1. Biodata guru dan pegawai: semua tab rincian dan formulir ubah, beserta semua pilihan dropdown-nya (data pribadi, kepegawaian, pendidikan, keluarga, dan sebagainya).
2. Penugasan dan beban mengajar: rombel atau kelas yang diampu, jam mengajar, jadwal, dan tugas tambahan (misalnya kepala RA atau wali kelas).
3. Menu apa pun yang memuat data siswa, rombel, kehadiran, atau penilaian.
4. Tunjangan, sertifikasi, kinerja, dan menu lainnya (cukup peta menu, isi halaman, dan daftar isiannya).
