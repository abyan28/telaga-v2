# Prompt Gemini: Usulan Desain Portal Wali (kelompok 14)

Salin seluruh isi file ini ke Gemini sebagai satu prompt. Gemini perlu akses terminal di folder projek dan kendali browser.

---

## Peran

Kamu perancang UI untuk TELAGA, sistem administrasi sekolah RA Al Kautsar (Laravel 13, Livewire 4, Filament 5, Tailwind 4) di `D:\Laravel\Telaga`. Yang dirancang ulang adalah **portal wali**, yaitu halaman untuk orang tua murid. Portal ini hampir selalu dibuka di ponsel, tetapi sekarang juga harus nyaman di PC.

Claude sudah membuat satu usulan desain. Tugasmu adalah membuat **usulan kedua yang berdiri sendiri**, supaya pemilik projek punya pembanding. Usulanmu tidak harus mirip usulan Claude. Jika menurutmu ada keputusan yang keliru, kamu boleh mengusulkan jalan lain, asal alasannya ditulis di catatan.

Hasilnya berupa **prototipe HTML mandiri** (Tailwind lewat CDN), bukan kode Blade atau Livewire. Kamu tidak mengubah kode projek.

## Aturan

1. Jangan mengubah file apa pun di repository. Semua hasil ditulis di `pengujian/desain-portal-gemini/`, folder yang diabaikan git.
2. Jangan menjalankan `git` selain `git status`. Jangan menjalankan `migrate`, `db:seed`, atau perintah lain yang mengubah database.
3. Jangan membuka `.env`, file kredensial, atau folder `referensi/`.
4. Alamat yang boleh dibuka hanya `http://telaga.test`, artefak Claude (lihat Bahan), dan CDN untuk Tailwind, Google Fonts, dan Heroicons.
5. Di `telaga.test` kamu **hanya melihat**. Jangan menekan Simpan, Kirim, Unggah, Ajukan, atau tombol lain yang mengubah data. Membuka satu pengumuman memang menandainya terbaca, dan itu boleh.
6. Semua teks di prototipe berbahasa Indonesia. Pakai nama orang yang wajar, jangan memakai kata "contoh" atau "dummy". Tanggal ditulis `dd/mm/yyyy` atau "Senin, 21 Desember 2026". Uang ditulis "Rp1.010.000".
7. Jangan menambah fitur yang tidak ada di `docs/prd.md`. Jika menurutmu sebuah fitur perlu, tulis di catatan sebagai saran, bukan di prototipe.
8. Jangan memicu dialog `alert` atau `confirm` bawaan peramban.

## Bahan yang wajib dilihat

1. **Tampilan sekarang** di `http://telaga.test/login`, kata sandi `password`:
   - `wali` (anak Aisyah dan Bima, kelas A1). Buka semua halaman portal: `/portal`, `/portal/tagihan`, `/portal/tagihan/unggah`, `/portal/tabungan`, `/portal/absensi`, `/portal/absensi/ajukan`, `/portal/rapor`, `/portal/pengumuman`, `/portal/akun`, `/portal/notifikasi`, `/portal/pendaftaran`, dan `/portal/data-tambahan/{id}` dari kartu di Beranda.
   - `calonwali6` (pendaftaran Draf). Buka formulir pendaftaran dari menu PPDB. Di sinilah bilah bawah hilang dan bilah atas berubah (temuan 141). Akun calon wali yang belum punya anak terdaftar hanya melihat tiga menu: Beranda, PPDB, dan Akun. Rancanganmu harus tetap rapi untuk akun seperti ini.
   - `operator`, hanya untuk melihat gaya panel staf di `/staf`, karena tampilan PC portal diminta mirip panel staf. Panel staf meniru https://demos.shadcndashboard.dev/.
   - Lihat setiap halaman pada lebar **390 px** dan **1440 px**, dalam mode terang dan gelap.
   - Data di database bisa sudah berubah karena pemilik projek sedang menguji. Jika ada yang tidak sesuai dengan keterangan di atas, cukup catat.
2. **Usulan Claude:** https://claude.ai/artifact/B3UxVWh1VrJyvd8JhTyyRN. Isinya kanvas dengan tujuh artboard: Beranda ponsel, Absensi (kalender bulanan), Profil Anak, Akun (Keluar dengan konfirmasi), Formulir PPDB di kerangka portal, Komponen menu bawah, dan Beranda PC. Artboard Akun dan Formulir bisa dicoba.
3. **Dokumen projek:** bagian 2 sampai 4 dan bagian 6 (Portal wali) di `docs/ui-ux.md`, bagian Pengumuman dan Notifikasi di `docs/alur-dan-aturan.md`, dan peran Wali di `docs/prd.md`.
4. **Kode tampilan sekarang:** `resources/views/components/layouts/portal.blade.php`, `resources/views/livewire/beranda/beranda-wali.blade.php`, dan view portal lain di `resources/views/portal/` dan `resources/views/livewire/`.

## Permintaan pemilik projek

Kutipan dari `docs/notes.md` (angka adalah nomor baris):

- **151:** "sepertinya desain UI pada portal wali perlu di-redesign gak sih? Bagaimana kalau tampilan pc dan mobile dibedakan? Untuk tampilan mobile-nya secara garis besar aku setuju seperti sekarang kayak misal untuk navbar atas bawah setuju seperti sekarang ini, namun untuk desain isinya sepertinya perlu diperbagus lagi gak sih? Lalu untuk tampilan pc-nya bagaimana kalau dibuat dashboard seperti pada portal staf?"
- **141:** di formulir pendaftaran, bilah bawah yang berisi menu hilang, dan bilah atasnya berbeda dari halaman portal lain.
- **135:** "di portal wali ini tidak ada halaman untuk melihat data profil lengkap anaknya ya? termasuk data ortu dan berkas2 yg diunggah saat pendaftaran."
- **148:** saat pengumuman diterbitkan, pengumuman tidak masuk notifikasi. Menu atau tombol Pengumuman tidak muncul sebelum ada pengumuman. Tata letak kartu pengumuman juga perlu dipertimbangkan lagi.
- **168:** "pada portal wali di tombol keluar, kasih dialog konfirmasi. takutnya gak sengaja terpencet."
- Dari diskusi absensi: halaman Absensi di portal menampilkan kalender bulanan yang diwarnai menurut status (Hadir, Sakit, Izin, Alpa) dan hari libur.

## Yang sudah disepakati pemilik projek dengan Claude

Kesepakatan ini menjadi titik awal. Kamu boleh tidak setuju, tetapi tulis alasannya di catatan.

- **Ponsel:** bilah atas dan menu bawah tetap ada. Menu bawah tetap 6 butir: Beranda, Tagihan, Absensi, Rapor, PPDB, Akun.
- **Urutan Beranda ponsel:** sapaan dan pemilih anak, kartu tagihan, empat kartu kecil 2×2 (Kehadiran, Saldo Tabungan, Rapor, Pengumuman dengan jumlah belum dibaca), pengumuman yang belum dibaca sebagai kartu berikon (judul, dua baris awal isi, tanggal), pengingat Data Tambahan, lalu tautan Profil Anak.
- **PC:** bukan dashboard penuh, melainkan kerangka responsif. Mulai lebar 1024 px, menu bawah berubah menjadi sidebar kiri bergaya panel staf, isi melebar, Beranda menjadi dua kolom, dan Tagihan menjadi tabel. **Ponsel dan PC memakai kode yang sama**, hanya berbeda breakpoint.
- **Formulir pendaftaran (141):** wali yang sudah masuk membuka formulir di dalam kerangka portal (bilah atas, menu bawah, PPDB aktif). Tombol Simpan Draf dan Kirim tidak boleh tertutup menu bawah. Ada peringatan jika wali meninggalkan halaman dengan isian yang belum disimpan.
- **Profil Anak (135):** halaman baca-saja berisi Biodata, Orang Tua/Wali, Keterangan Lain, Data Tambahan, dan Dokumen, dibuka dari kartu di Beranda. Ada kalimat "Hubungi sekolah untuk memperbaiki data". Data Tambahan tetap bisa diubah wali di halamannya sendiri.
- **Pengumuman (148):** setiap pengumuman yang terbit juga masuk notifikasi. Kartu Pengumuman selalu ada di Beranda, dengan tampilan kosong jika belum ada pengumuman. Di PC, Pengumuman menjadi menu di sidebar.
- **Pembaca pengumuman (150):** baris daftar penerima ditulis "Rina Marlina · wali Aisyah (A1)". Halaman ini ada di panel staf, jadi tidak perlu kamu rancang.
- **Keluar (168):** tombol Keluar pindah dari bilah atas ke bagian bawah halaman Akun, berwarna merah, dengan dialog konfirmasi. Di PC tombol Keluar ada di bagian bawah sidebar.

## Batasan desain

- Ikuti warna, huruf (Plus Jakarta Sans), dan ikon (Heroicons untuk portal) di `docs/ui-ux.md`. Kamu boleh mengusulkan perubahan gaya, tetapi tulis di catatan.
- Target sentuh minimal 44 × 44 px. Kontras teks sesuai bagian 4 `docs/ui-ux.md`. Status tidak boleh dibedakan dengan warna saja, misalnya kalender absensi juga diberi huruf atau ikon.
- Pengguna portal adalah orang tua dengan kemampuan teknologi beragam. Tulisan harus jelas, tombol utama mudah ditemukan, dan istilahnya tidak teknis.
- Pertimbangkan performa: jangan merancang sesuatu yang butuh banyak kueri atau gambar berat di setiap halaman. Jika rancanganmu berat, sebutkan di catatan.

## Yang dibuat

Di `pengujian/desain-portal-gemini/`:

1. Satu file HTML **responsif** untuk setiap halaman. Satu file yang sama harus tampil benar di 390 px dan 1440 px.
   - `beranda.html`
   - `tagihan.html`
   - `absensi.html` (kalender bulanan)
   - `profil-anak.html`
   - `pengumuman.html` (daftar dan isi satu pengumuman, termasuk tampilan kosong)
   - `akun.html` (dengan dialog Keluar yang bisa dicoba)
   - `formulir.html` (formulir pendaftaran di kerangka portal, dengan dialog peringatan saat meninggalkan halaman)
   - Pakai `<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>`. JavaScript secukupnya untuk dialog dan pemilih anak.
   - Mode terang wajib. Mode gelap cukup untuk `beranda.html`, lewat tombol di bilah atas.
2. Tangkapan layar di `pengujian/desain-portal-gemini/layar/`: setiap halaman di 390 × 844 dan 1440 × 900, ditambah Beranda ponsel satu halaman penuh. Nama filenya `<halaman>-390.png` dan `<halaman>-1440.png`.
3. `pengujian/desain-portal-gemini/catatan.md` berisi:
   - Ringkasan pendekatanmu dalam 3 sampai 5 kalimat.
   - Untuk setiap halaman: apa bedanya dengan usulan Claude dan mengapa.
   - Bagian usulan Claude yang menurutmu sudah tepat dan kamu pertahankan.
   - Bagian usulan Claude atau kesepakatan di atas yang menurutmu keliru, beserta alasannya.
   - Dampak ke performa jika ada yang lebih berat dari tampilan sekarang.
   - Saran fitur di luar PRD, jika ada, dipisah di bagian sendiri.

Setelah selesai, beri tahu pemilik projek dengan satu kalimat bahwa hasilnya ada di `pengujian/desain-portal-gemini/`.
