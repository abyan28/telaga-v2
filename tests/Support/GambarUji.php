<?php

namespace Tests\Support;

use GdImage;

/**
 * Pembantu tes untuk membuat gambar dan PDF kecil dengan GD, termasuk JPG berlabel orientasi dan berisi lokasi GPS.
 */
trait GambarUji
{
    /** Teks rahasia yang disisipkan ke blok EXIF, dan tidak boleh ada di berkas hasil. */
    protected const TEKS_EXIF_RAHASIA = 'LOKASI-RAHASIA-123';

    /**
     * Gambar polos dengan kotak merah di pojok kiri atas (setengah lebar dan tinggi).
     */
    protected function gambarGd(int $lebar, int $tinggi, bool $transparan = false): GdImage
    {
        $gd = imagecreatetruecolor($lebar, $tinggi);

        if ($transparan) {
            imagealphablending($gd, false);
            imagesavealpha($gd, true);
            imagefill($gd, 0, 0, imagecolorallocatealpha($gd, 0, 0, 0, 127));

            return $gd;
        }

        imagefill($gd, 0, 0, imagecolorallocate($gd, 255, 255, 255));
        imagefilledrectangle($gd, 0, 0, intdiv($lebar, 2) - 1, intdiv($tinggi, 2) - 1, imagecolorallocate($gd, 255, 0, 0));

        return $gd;
    }

    /**
     * Isi berkas JPG.
     */
    protected function jpeg(int $lebar = 200, int $tinggi = 100): string
    {
        ob_start();
        imagejpeg($this->gambarGd($lebar, $tinggi), null, 95);

        return (string) ob_get_clean();
    }

    /**
     * Isi berkas PNG.
     */
    protected function png(int $lebar = 200, int $tinggi = 100, bool $transparan = false): string
    {
        ob_start();
        imagepng($this->gambarGd($lebar, $tinggi, $transparan));

        return (string) ob_get_clean();
    }

    /**
     * Isi berkas WebP.
     */
    protected function webp(int $lebar = 200, int $tinggi = 100): string
    {
        ob_start();
        imagewebp($this->gambarGd($lebar, $tinggi), null, 90);

        return (string) ob_get_clean();
    }

    /**
     * Isi PDF sederhana, dengan ukuran tambahan bila diminta.
     */
    protected function pdf(int $tambahanBait = 0): string
    {
        return "%PDF-1.4\n1 0 obj<</Type/Catalog>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n".str_repeat('x', $tambahanBait);
    }

    /**
     * Menyisipkan blok EXIF ke JPG: tanda orientasi, teks deskripsi rahasia, dan blok GPS.
     */
    protected function denganExif(string $jpeg, int $orientasi = 1): string
    {
        $deskripsi = self::TEKS_EXIF_RAHASIA."\0";
        $awalIfd = 8;
        $akhirIfd = $awalIfd + 2 + 3 * 12 + 4;
        $awalGps = $akhirIfd + strlen($deskripsi);

        $tiff = 'II'.pack('v', 42).pack('V', $awalIfd);
        $tiff .= pack('v', 3);
        $tiff .= pack('vvVV', 0x010E, 2, strlen($deskripsi), $akhirIfd);
        $tiff .= pack('vvV', 0x0112, 3, 1).pack('v', $orientasi)."\0\0";
        $tiff .= pack('vvVV', 0x8825, 4, 1, $awalGps);
        $tiff .= pack('V', 0);
        $tiff .= $deskripsi;
        $tiff .= pack('v', 1).pack('vvV', 1, 2, 2)."S\0\0\0".pack('V', 0);

        $isi = "Exif\0\0".$tiff;
        $app1 = "\xFF\xE1".pack('n', strlen($isi) + 2).$isi;

        return substr($jpeg, 0, 2).$app1.substr($jpeg, 2);
    }

    /**
     * Membaca lebar, tinggi, dan warna satu piksel dari isi gambar hasil.
     *
     * @return array{lebar: int, tinggi: int, piksel: callable(int, int): array{0: int, 1: int, 2: int}}
     */
    protected function bacaGambar(string $isi): array
    {
        $gd = imagecreatefromstring($isi);
        $this->assertInstanceOf(GdImage::class, $gd);

        return [
            'lebar' => imagesx($gd),
            'tinggi' => imagesy($gd),
            'piksel' => function (int $x, int $y) use ($gd): array {
                $warna = imagecolorat($gd, $x, $y);

                return [($warna >> 16) & 0xFF, ($warna >> 8) & 0xFF, $warna & 0xFF];
            },
        ];
    }
}
