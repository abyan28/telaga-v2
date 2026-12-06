# Prompt Gemini: Menjelajah EMIS (Baca Saja)

Salin seluruh isi file ini ke Gemini sebagai satu prompt. Gemini butuh akses terminal di folder projek dan kendali browser. Jalankan prompt ini dulu, lalu `docs/prompt/emis-2-gtk.md`.

---

## Tujuan

Kamu membantu pengembang TELAGA (sistem administrasi RA Al Kautsar di `D:\Laravel\Telaga`) mempelajari EMIS Kemenag. Tugasmu menjelajah **semua** menu EMIS yang dapat dibuka akun sekolah, menangkap layarnya, mengunduh berkas ekspor yang tersedia, lalu menulis laporan berisi struktur setiap halaman. Pengembang akan membandingkan laporan itu dengan TELAGA. Kamu **tidak** menilai atau membandingkan dengan TELAGA, cukup mencatat apa adanya.

## Larangan mutlak

EMIS adalah sistem resmi yang datanya dipakai pemerintah. **Kamu tidak boleh menambah, mengubah, atau menghapus data apa pun.**
- Jangan menekan tombol yang menyimpan atau mengirim, misalnya Simpan, Perbarui, Update, Kirim, Ajukan, Validasi, Verifikasi, Verval, Setujui, Tolak, Proses, Generate, Sinkron, Tarik Data, Hapus, Keluarkan, Mutasi, Luluskan, Naikkan, Unggah, Import, Reset, atau Ganti Kata Sandi.
- Jangan memilih berkas untuk diunggah, jangan mengetik di isian formulir, dan jangan mengubah centang atau pilihan di formulir Tambah atau Ubah.
- Membuka formulir Tambah atau Ubah **boleh** untuk dilihat. Membuka dropdown untuk melihat pilihannya juga boleh, lalu tutup dengan Esc **tanpa memilih**. Keluar dari formulir lewat Batal, Tutup, atau tombol kembali peramban.
- Saringan, pencarian, pengurutan, ganti halaman tabel, dan tab di dalam halaman boleh dipakai, karena tidak mengubah data.
- Jika ragu sebuah tombol mengubah data atau tidak, **jangan ditekan**. Catat tombolnya di laporan dengan keterangan "tidak dicoba", lalu lanjutkan. Hal yang ingin kamu tanyakan ke pemilik projek ditulis di bagian "Pertanyaan untuk pemilik projek" dan **tidak ditanyakan selama penjelajahan**, agar pekerjaanmu tidak berhenti menunggu jawaban.
- Jika muncul jendela konfirmasi ("Yakin ...?"), pilih Batal.
- Jika sebuah aksi ternyata mengubah data, berhenti seketika. Tulis kejadiannya di bagian paling atas laporan dan beri tahu pemilik projek.

## Login dan sesi

- Pemilik projek yang login ke EMIS di browser yang kamu kendalikan. Kamu tidak pernah mengetik kata sandi.
- Jika sesi habis atau muncul halaman login, berhenti dan minta pemilik projek login lagi, lalu lanjutkan dari halaman terakhir.
- Jangan menyelesaikan captcha sendiri.
- Jangan membuka atau mengubah halaman profil akun, kata sandi, atau pengaturan akun selain untuk dilihat.

## Tempat hasil

Semua hasil disimpan di `D:\Laravel\Telaga\referensi\emis\` (folder ini tidak masuk git). Jangan mengubah file lain di repository.
- `gambar\` berisi tangkapan layar bernama `<nomor 3 digit>-<menu>-<halaman>.png`, misalnya `012-siswa-rincian-tab-orang-tua.png`.
- `unduhan\` berisi semua berkas yang diunduh, dengan nama aslinya.
- `laporan.md` berisi laporan (format di bawah).

Buat foldernya jika belum ada.

## Cara menjelajah

1. Ukuran jendela **1366 × 768**.
2. Mulai dari beranda setelah login. Catat semua menu di sidebar atau bilah atas sampai cabang paling dalam, lalu buka satu per satu sesuai urutan menu.
3. Di setiap halaman:
   - Tangkap layar seukuran layar. Jika halaman panjang, gulir dan tangkap lagi sampai bawah.
   - Buka setiap tab di dalam halaman, lalu tangkap layarnya.
   - Catat judul halaman, alamat URL, dan tujuan halaman menurut teksnya.
   - Catat semua kolom tabel, saringan, dan tombol yang ada (termasuk tombol yang tidak dicoba).
4. Untuk halaman daftar data (siswa, rombel, dan sebagainya), buka **satu** contoh rincian per jenis data, lalu tangkap semua tab rinciannya. Tidak perlu membuka setiap baris.
5. Untuk setiap formulir Tambah atau Ubah yang dapat dibuka:
   - Tangkap layar seluruh formulir, termasuk setiap tab atau langkahnya.
   - Formulir berlangkah (Selanjutnya, Lanjut, Next): sebagian sistem menyimpan draf ke server setiap kali Selanjutnya ditekan, jadi anggap setiap langkah dapat menyimpan data. Lihat langkah berikutnya dengan urutan ini:
     1. Cari isian yang sama lewat rincian atau formulir Ubah data yang sudah ada, karena di sana isiannya biasanya tampil sebagai tab tanpa perlu menyimpan.
     2. Tekan Selanjutnya **tanpa mengisi apa pun**. Jika formulir menolak, tangkap layar dan catat semua pesan validasinya, karena itu menunjukkan isian wajib.
     3. Jika langkah berikutnya hanya terbuka dengan mengisi data atau menekan tombol pemeriksaan (misalnya Cek NIK), **jangan diteruskan dan jangan menunggu jawaban**. Catat di bagian "Pertanyaan untuk pemilik projek" di laporan (nama formulir, langkah, tombol, dan isian yang harus diisi), lalu lanjutkan ke halaman lain. Pemilik projek menjawab semua pertanyaan sekaligus setelah penjelajahan selesai. Kamu tidak pernah mengetik data karangan sendiri.
     4. Catat di laporan langkah mana yang dicapai dan dengan cara apa.
   - Untuk setiap isian, catat label, jenis isian (teks, angka, tanggal, pilihan, centang, unggah), tanda wajib, teks bantuan, dan batasan yang terlihat (panjang, format).
   - Buka setiap dropdown, tangkap layarnya, dan **tulis semua pilihannya sebagai teks** di laporan, persis seperti tertulis dan sesuai urutannya. Jika daftarnya panjang dan bergulir, gulir sampai habis. Ini bagian terpenting.
   - Catat isian yang muncul atau hilang tergantung pilihan lain, misalnya isian wali yang muncul jika "tinggal bersama wali".
6. Unduhan: tekan semua tombol yang hanya **mengunduh** (Unduh, Download, Ekspor, Export, Cetak ke Excel/PDF, Template). Simpan berkasnya di `unduhan\`. Untuk setiap berkas Excel atau CSV, buka dengan terminal dan catat nama sheet serta judul kolomnya di laporan. Jika tombol ekspor meminta konfirmasi yang memproses data ("Generate", "Proses"), jangan ditekan.
7. Prioritas jika waktu terbatas (kerjakan berurutan):
   1. Data siswa: daftar, rincian semua tab, formulir tambah dan ubah, beserta semua pilihan dropdown-nya.
   2. Rombel atau kelas, penempatan siswa ke rombel, kenaikan, kelulusan, dan mutasi masuk atau keluar.
   3. Data lembaga, tahun pelajaran, dan semester.
   4. Penerimaan siswa baru, jika ada.
   5. Menu lainnya.

## Format laporan `laporan.md`

```markdown
# Laporan Penjelajahan EMIS
Tanggal: dd/mm/yyyy, model: Gemini

## Kejadian penting
(Kosongkan jika tidak ada. Isi jika ada aksi yang tidak sengaja mengubah data, sesi habis, atau halaman galat.)

## Peta menu
- Menu A
  - Submenu A1 (`/alamat`)
  - ...

## Halaman
### <nomor>. <Menu> → <Halaman>
- Alamat: `/...`
- Tujuan: ...
- Tangkapan layar: `gambar/...png`
- Tabel: kolom ...; saringan ...
- Tombol: ... (dicoba / tidak dicoba)
- Isian (untuk formulir atau rincian):

| Tab/bagian | Label | Jenis | Wajib | Pilihan atau format | Catatan |
|---|---|---|---|---|---|

## Daftar pilihan dropdown
### <Label isian> (<halaman>)
1. ...
2. ...

## Unduhan
| Berkas | Dari halaman | Sheet | Judul kolom (berurutan) |
|---|---|---|---|

## Tidak dijelajah
- <halaman atau tombol> — alasan

## Pertanyaan untuk pemilik projek
| No | Halaman dan langkah | Tombol atau isian | Pertanyaan |
|---|---|---|---|
```

Setelah semua halaman lain selesai, beri tahu pemilik projek bahwa penjelajahan selesai dan ada pertanyaan di laporan. Jika pemilik projek menjawab, kerjakan sisa langkah sesuai jawabannya, lalu perbarui laporan.

Pengecualian: tetap berhenti seketika jika sesi habis (perlu login ulang) atau jika sebuah aksi ternyata mengubah data (lihat Larangan mutlak).
