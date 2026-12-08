<?php

namespace Database\Seeders;

use App\Actions\Beranda\SimpanBerita;
use App\Actions\Beranda\UbahStatusBerita;
use App\Actions\Beranda\UnggahFotoGaleri;
use App\Enums\Beranda\StatusBerita;
use App\Models\Beranda\Berita;
use App\Models\Beranda\FotoGaleri;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;

/**
 * Data dummy situs web untuk pemeriksaan browser tahap 9: 10 berita terbit dan 6 foto galeri bergambar polos.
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
