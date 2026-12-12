<?php

namespace Database\Seeders;

use App\Actions\Beranda\SimpanBerita;
use App\Actions\Beranda\UbahStatusBerita;
use App\Actions\Beranda\UnggahFotoGaleri;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Beranda\StatusBerita;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Beranda\Berita;
use App\Models\Beranda\FotoGaleri;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Data dummy situs web untuk pemeriksaan browser tahap 9: 10 berita terbit, 6 foto galeri bergambar polos, dan isi
 * Program Kelas, Kegiatan Belajar, jadwal sehari, Pembiasaan Islami, serta Fasilitas dari contoh desain (spec 9.5).
 * Tidak masuk DatabaseSeeder, karena pemeriksaan dimulai dari situs yang masih kosong.
 */
class UjiSitusContohSeeder extends Seeder
{
    /** Warna latar gambar dummy. */
    private const WARNA = [[46, 125, 90], [214, 160, 60], [70, 110, 170], [180, 90, 80], [120, 90, 150], [60, 140, 140]];

    /**
     * Mengisi berita dan galeri yang masih kosong, atas nama Operator contoh.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Seeder data contoh tidak boleh dijalankan di produksi.');
        }

        $operator = Akun::query()->where('username', 'operator')->firstOrFail();

        if (! Berita::query()->exists()) {
            $this->berita($operator);
        }

        if (! FotoGaleri::query()->exists()) {
            $this->galeri($operator);
        }

        $this->isiBagian($operator);
    }

    /**
     * Isi bagian landing page yang diisi Operator dari contoh desain: visi dan misi, tanya jawab PPDB, serta lima bagian
     * spec 9.5. Isian yang sudah ada dibiarkan.
     */
    private function isiBagian(Akun $operator): void
    {
        $contoh = [
            KunciPengaturan::SitusVisi->value => 'Terwujudnya anak yang beriman, berakhlak mulia, sehat, cerdas, dan mandiri.',
            KunciPengaturan::SitusMisi->value => [
                'Menumbuhkembangkan kegiatan yang bernuansa islami',
                "Menanamkan kecintaan pada Al-Qur'an",
                'Menanamkan pola hidup sehat',
                'Pembelajaran dan bimbingan yang efektif, kreatif, dan inovatif',
                'Mengembangkan kemandirian sosial dan emosional anak',
            ],
            KunciPengaturan::SitusTanyaJawabPpdb->value => [
                ['pertanyaan' => 'Berapa usia anak untuk mendaftar?', 'jawaban' => 'Anak sudah genap 4 tahun pada 30 Juni, dan lahir paling awal 1 Juni enam tahun sebelumnya. Anak yang sudah genap 5 tahun pada 30 Juni diusulkan masuk Kelompok B.'],
                ['pertanyaan' => 'Apakah bisa mendaftar tanpa datang ke sekolah?', 'jawaban' => 'Bisa. Formulir dan dokumen diisi dari ponsel atau laptop. Sekolah mengabari lewat email.'],
                ['pertanyaan' => 'Bagaimana jika kuota sudah penuh?', 'jawaban' => 'Formulir tetap dapat dikirim dan masuk daftar tunggu sesuai urutan kirim.'],
                ['pertanyaan' => 'Berapa biaya setelah anak diterima?', 'jawaban' => 'Rinciannya muncul di akun setelah anak diterima: uang pangkal, seragam, mutu pendidikan, dan SPP Juli. Boleh dicicil.'],
            ],
            KunciPengaturan::SitusProgramKelas->value => [
                ['usia' => 'Usia 4–5 tahun', 'nama' => 'Kelompok A', 'keterangan' => 'Tahun pertama: mengenal sekolah, teman, dan huruf hijaiyah.', 'poin' => ['Qiraati jilid awal', 'Doa harian dan surat pendek', 'Bermain peran dan motorik']],
                ['usia' => 'Usia 5 tahun ke atas', 'nama' => 'Kelompok B', 'keterangan' => 'Tahun akhir: bersiap masuk SD atau MI dengan percaya diri.', 'poin' => ['Membaca dan berhitung permulaan', 'Hafalan surat pendek', 'Praktik wudhu dan sholat']],
            ],
            KunciPengaturan::SitusKegiatan->value => [
                ['ikon' => 'book-open', 'judul' => 'Mengaji Qiraati', 'keterangan' => 'Mengenal huruf hijaiyah bertahap, dibimbing guru Qiraati.'],
                ['ikon' => 'music', 'judul' => 'Hafalan dan nasyid', 'keterangan' => 'Surat pendek, doa harian, dan lagu islami yang mudah diingat.'],
                ['ikon' => 'palette', 'judul' => 'Seni dan prakarya', 'keterangan' => 'Menggambar, mewarnai, menempel, dan membentuk.'],
                ['ikon' => 'puzzle', 'judul' => 'Bermain sentra', 'keterangan' => 'Balok, peran, dan bahan alam untuk berpikir dan berbicara.'],
                ['ikon' => 'footprints', 'judul' => 'Motorik dan olahraga', 'keterangan' => 'Senam pagi, lari, lompat, dan permainan di halaman.'],
                ['ikon' => 'leaf', 'judul' => 'Mengenal alam', 'keterangan' => 'Menanam, mengamati hewan, dan menjaga kebersihan.'],
            ],
            KunciPengaturan::SitusJadwalHarian->value => [
                ['jam' => '07:30', 'kegiatan' => 'Datang dan salim', 'keterangan' => 'Disambut guru di gerbang, merapikan sepatu dan tas.'],
                ['jam' => '07:45', 'kegiatan' => 'Ikrar dan doa pagi', 'keterangan' => 'Asmaul husna, doa belajar, dan hafalan surat pendek.'],
                ['jam' => '08:15', 'kegiatan' => 'Mengaji Qiraati', 'keterangan' => 'Kelompok kecil sesuai jilid masing-masing.'],
                ['jam' => '09:00', 'kegiatan' => 'Main dan belajar', 'keterangan' => 'Kegiatan inti di sentra atau di halaman.'],
                ['jam' => '09:45', 'kegiatan' => 'Makan bekal bersama', 'keterangan' => 'Cuci tangan, berdoa, dan berbagi cerita.'],
                ['jam' => '10:30', 'kegiatan' => 'Doa pulang', 'keterangan' => 'Mengulang pelajaran hari ini, lalu dijemput.'],
            ],
            KunciPengaturan::SitusPembiasaan->value => [
                ['gambar' => 'salam', 'judul' => 'Salam dan salim', 'keterangan' => 'Menyapa guru dan teman dengan salam.'],
                ['gambar' => 'doa', 'judul' => 'Berdoa', 'keterangan' => 'Sebelum dan sesudah setiap kegiatan.'],
                ['gambar' => 'wudhu', 'judul' => 'Wudhu dan sholat', 'keterangan' => 'Praktik wudhu dan sholat dhuha bersama.'],
                ['gambar' => 'kebersihan', 'judul' => 'Menjaga kebersihan', 'keterangan' => 'Membuang sampah pada tempatnya dan merapikan mainan.'],
            ],
            KunciPengaturan::SitusFasilitas->value => [
                ['gambar' => 'kelas', 'nama' => 'Ruang kelas', 'keterangan' => 'Kelas cerah dengan sudut baca dan mainan edukatif.'],
                ['gambar' => 'bermain', 'nama' => 'Area bermain', 'keterangan' => 'Perosotan dan ayunan di halaman yang teduh.'],
                ['gambar' => 'mushola', 'nama' => 'Mushola', 'keterangan' => 'Tempat belajar wudhu, sholat, dan mengaji.'],
                ['gambar' => 'kebun', 'nama' => 'Kebun kecil', 'keterangan' => 'Anak menanam dan menyiram tanamannya sendiri.'],
            ],
        ];

        $pengaturan = app(Pengaturan::class);
        $kosong = array_filter($contoh, fn (string $kunci): bool => $pengaturan->tersimpan(KunciPengaturan::from($kunci)) === null, ARRAY_FILTER_USE_KEY);

        if ($kosong !== []) {
            app(SimpanPengaturan::class)->isiSitus($operator, $kosong);
        }
    }

    /**
     * Sepuluh berita terbit. Satu tanpa foto sampul dan satu berjudul panjang untuk menguji kerapian.
     */
    private function berita(Akun $operator): void
    {
        $judul = [
            'Kegiatan Contoh Menanam Sayur',
            'Latihan Manasik Contoh di Halaman Sekolah',
            'Hari Mendongeng Contoh',
            'Kunjungan Contoh ke Perpustakaan Daerah',
            'Lomba Mewarnai Contoh',
            'Makan Sehat Bersama (Contoh)',
            'Senam Pagi Contoh Setiap Jumat',
            'Pentas Akhir Semester Contoh',
            'Pertemuan Orang Tua Contoh',
            'Contoh Berita Berjudul Sangat Panjang tentang Kegiatan Bersama Anak, Guru, dan Orang Tua di Halaman Sekolah Selama Satu Pekan Penuh',
        ];

        foreach ($judul as $ke => $satu) {
            $berita = app(SimpanBerita::class)->handle($operator, [
                'judul' => $satu,
                'isi' => '<p>Ini berita <strong>contoh</strong> untuk pemeriksaan tampilan, bukan kejadian sebenarnya.</p>'
                    .'<ul><li>Anak-anak mengikuti kegiatan dengan gembira.</li><li>Guru mendampingi setiap kelompok.</li></ul>',
                'foto_sampul' => $ke === 8 ? null : $this->gambar("BERITA {$ke}", $ke),
            ]);
            app(UbahStatusBerita::class)->handle($operator, $berita, StatusBerita::Terbit);
        }
    }

    /**
     * Enam foto galeri, berselang-seling mendatar dan tegak.
     */
    private function galeri(Akun $operator): void
    {
        foreach (range(0, 5) as $ke) {
            app(UnggahFotoGaleri::class)->handle(
                $operator,
                [$this->gambar("FOTO {$ke}", $ke, tegak: $ke % 2 === 1)],
                'Kegiatan Contoh '.($ke + 1),
                today()->subDays($ke * 7)->toDateString(),
            );
        }
    }

    /**
     * Gambar JPG polos bertulisan, sebagai pengganti foto.
     */
    private function gambar(string $tulisan, int $ke, bool $tegak = false): UploadedFile
    {
        [$lebar, $tinggi] = $tegak ? [800, 1200] : [1200, 800];
        $gambar = imagecreatetruecolor($lebar, $tinggi);
        imagefill($gambar, 0, 0, (int) imagecolorallocate($gambar, ...self::WARNA[$ke % count(self::WARNA)]));
        $putih = (int) imagecolorallocate($gambar, 255, 255, 255);
        imagefilledellipse($gambar, intdiv($lebar, 2), intdiv($tinggi, 2), 360, 360, $putih);
        imagestring($gambar, 5, intdiv($lebar, 2) - 40, intdiv($tinggi, 2), $tulisan, (int) imagecolorallocate($gambar, 0, 0, 0));

        $lokasi = (string) tempnam(sys_get_temp_dir(), 'situs');
        imagejpeg($gambar, $lokasi, 85);

        return new UploadedFile($lokasi, "contoh-{$ke}.jpg", 'image/jpeg', null, true);
    }
}
