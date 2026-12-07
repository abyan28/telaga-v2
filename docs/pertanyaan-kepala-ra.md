# Pertanyaan untuk Kepala RA

Pertanyaan di bawah dapat dibacakan langsung ke Kepala RA. Jawabannya dapat dicatat di baris **Jawaban**.

Setelah dijawab, jawabannya ditulis sebagai aturan di `docs/alur-dan-aturan.md`, lalu pertanyaannya dihapus dari file ini. Nomor pertanyaan tidak diubah meskipun ada pertanyaan yang sudah dihapus, karena nomor itu dirujuk dari `docs/alur-dan-aturan.md`.

## Hosting dan domain
Terkait `docs/arsitektur.md` bagian 9. Jawabannya ditulis di bagian itu.

**35. Biaya hosting, nama domain, dan penyimpan kata sandi**

Pertanyaan:
- Apakah sekolah menyetujui biaya hosting dan domain sekitar Rp0,5–1,1 juta per tahun? Angka pastinya menyusul setelah paket dipilih.
- Nama domain yang diinginkan, misalnya `raalkautsar.sch.id`? Pendaftarannya memerlukan surat permohonan berkop RA yang ditandatangani Kepala RA, KTP penanggung jawab, dan izin operasional RA.
- Email sekolah mana yang dipakai untuk akun hosting, domain, dan Google Drive cadangan? Jika belum ada, dibuatkan akun Gmail khusus sekolah.
- Apakah Kepala RA bersedia menyimpan amplop tertutup berisi kata sandi hosting, domain, dan cadangan, agar sekolah tetap dapat mengakses sistem jika pengembang berhalangan?

Alasan ditanyakan: sekolah belum punya domain, dan pendaftaran `.sch.id` perlu beberapa hari kerja. Akun atas nama sekolah mencegah sistem bergantung pada satu orang.

Jawaban: Bisa diusahakan. (Belum menjawab tiap butir: biaya, nama domain, email sekolah, dan penyimpan kata sandi. Ditanyakan lagi saat tahap 10.)

## Rapor hafalan dan guru qiraati
Terkait fitur Rapor Hafalan yang belum masuk `docs/prd.md` (diusulkan pemilik projek, 2026-12-07). Jawabannya ditulis di `docs/alur-dan-aturan.md` dan fitur ditambahkan ke `docs/prd.md` setelah dijawab.

**36. Baris E (Qiraati) di rapor hafalan**

Konteks: di contoh rapor hafalan (`referensi/rapor/rapor hafalan 1-3.jpeg`), bagian A sampai D berisi butir dengan penilaian BB/MB/BSH/BSB. Bagian E Qiraati hanya berisi satu baris teks tanpa penilaian, misalnya `Jilid 2. Hal 8.`

Pertanyaan:
- Apakah baris E cukup satu teks bebas per anak per semester (contoh di atas)? Atau perlu beberapa baris, misalnya satu baris untuk jilid dan satu baris untuk hafalan, atau satu baris per bulan?
- Apakah perlu penilaian BB/MB/BSH/BSB untuk Qiraati, atau cukup teks?
- Apakah isi teks bebas itu mengikuti format tertentu (jilid, halaman) atau ditulis guru sesuka hati?

Alasan ditanyakan: menentukan apakah Qiraati berupa satu kolom teks, beberapa baris, atau butir dinamis seperti bagian A sampai D.

Jawaban:

**37. Pembagian kelompok mengaji dan guru qiraati**

Konteks: rapor hafalan diisi dan ditandatangani Guru Qiraati, bukan wali kelas, sehingga sistem perlu tahu murid mana diajar guru mana. Rancangan sementara: daftar kelompok mengaji per tahun ajaran (guru pengampu dan murid anggotanya), dan guru hanya mengisi rapor hafalan murid kelompoknya.

Pertanyaan:
- Bagaimana murid dibagi ke guru qiraati: per kelas, per tingkat bacaan (jilid), atau dibagi bebas? Apakah satu kelas bisa punya lebih dari satu guru qiraati?
- Apakah satu murid hanya masuk satu kelompok mengaji per semester, atau bisa berpindah di tengah semester (misalnya naik jilid)? Jika berpindah, rapor hafalan ditandatangani guru yang mana?
- Apakah guru qiraati juga guru kelas (wali kelas atau pendamping), atau orang tersendiri yang hanya mengajar mengaji? Jika tersendiri, apakah ia perlu akun staf?
- Siapa yang mengatur pembagian kelompok mengaji (Operator, Kepala RA, atau guru qiraati sendiri) dan kapan diatur (awal tahun ajaran, awal semester)?
- Apakah materi hafalan (surat pendek, doa harian, kalimat thoyibah, hadits) berbeda untuk Kelompok A dan Kelompok B? Siapa yang menyusunnya setiap tahun ajaran?
- Apakah rapor hafalan perlu disetujui Kepala RA sebelum dilihat wali (pemilik projek menyatakan ya), dan apakah dibagikan bersamaan dengan rapor utama?

Alasan ditanyakan: menentukan tabel relasi murid dan guru qiraati, izin akses, dan alur persetujuan rapor hafalan.

Jawaban:

## Buku induk
Terkait buku induk (profil murid digabung dengan rapor per anak) yang belum masuk `docs/prd.md`.

**38. Pencetakan buku induk dan isian yang belum ada**

Pertanyaan:
- Apakah buku induk dicetak per anak, atau satu kelas sekaligus? Kapan dicetak (akhir semester, akhir tahun, saat anak lulus atau keluar)?
- Apakah nomor urut di pojok kanan atas lembar buku induk ("NO. URUT") berarti urutan dalam buku, urutan pendaftaran, atau yang lain? Dari mana nomornya?
- Apakah nomor kode kecamatan, kabupaten/kota, dan provinsi di lembar itu cukup diambil dari alamat sekolah?
- Isian profil yang belum ada di sistem (jumlah saudara kandung, tiri, angkat, yatim/piatu; bahasa sehari-hari; imunisasi; ciri khusus) akan ditanyakan ke wali lewat formulir Data Tambahan setelah anak diterima. Apakah Kepala RA setuju, dan apakah ada isian lain di buku induk lama yang perlu ditambahkan?
- Siapa yang menentukan isian "No. Ijazah" dan "Melanjutkan ke sekolah" saat anak lulus? Apakah RA memberi ijazah atau surat tanda tamat?
- Pemeriksaan kesehatan (mata, telinga, mulut, gigi, hidung, kulit, anggota badan, berat, tinggi, catatan khusus): apakah penilaian Baik/Cukup/Kurang dilakukan oleh guru kelas sendiri atau oleh petugas kesehatan (puskesmas)? Berapa kali per semester?

Alasan ditanyakan: menentukan isian yang ditambahkan, siapa mengisi, dan kapan buku induk dicetak.

Jawaban:

## Tanda tangan dan stempel
Terkait pengesahan rapor, rapor hafalan, buku induk, dan surat. Sampai sekarang rancangan memakai tanda tangan basah di cetakan, tanpa gambar tanda tangan (`docs/alur-dan-aturan.md`, bagian rapor dan surat).

**39. Tanda tangan dan stempel di PDF**

Pertanyaan:
- Apakah tanda tangan Kepala RA, wali kelas, dan Guru Qiraati tetap dibubuhkan langsung di cetakan (tanda tangan basah, PDF hanya memuat nama)? Atau sekolah ingin gambar tanda tangan (PNG) tercetak otomatis di PDF?
- Jika gambar tanda tangan: siapa saja yang tanda tangannya dipakai (hanya Kepala RA, atau juga wali kelas dan guru), siapa yang memindai dan mengunggahnya, dan apakah orangnya setuju gambar tanda tangannya tersimpan di sistem? Gambar itu bisa disalahgunakan jika bocor, sehingga akan disimpan privat dan hanya dipakai untuk membuat PDF.
- Apakah rapor perlu stempel sekolah? Jika ya: stempel basah di cetakan, atau gambar stempel (PNG transparan) tercetak otomatis di PDF, dan di dekat tanda tangan Kepala RA saja atau di setiap halaman?
- Apakah rapor dibagikan ke wali hanya dalam bentuk cetakan bertanda tangan, atau juga sebagai PDF digital yang dianggap sah tanpa dicetak? Jika PDF digital dianggap sah, apakah Dinas atau Kemenag mensyaratkan tanda tangan elektronik tersertifikasi?

Alasan ditanyakan: menentukan apakah sistem perlu menyimpan gambar tanda tangan dan stempel, dan siapa yang mengaturnya.

Jawaban:
