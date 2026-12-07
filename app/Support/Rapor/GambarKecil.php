<?php

namespace App\Support\Rapor;

/**
 * Mengecilkan gambar untuk dicetak di buku induk, agar berkas satu sekolah tidak terlalu besar (spec 7.9).
 */
class GambarKecil
{
    /**
     * Data URI JPEG dari isi gambar dengan sisi terpanjang paling banyak `$sisi` piksel, atau null jika tidak terbaca.
     * Berkas aslinya tidak diubah.
     */
    public static function uri(string $isi, int $sisi, int $mutu = 75): ?string
    {
        $gambar = @imagecreatefromstring($isi);

        if ($gambar === false) {
            return null;
        }

        $lebar = imagesx($gambar);
        $tinggi = imagesy($gambar);
        $skala = min(1, $sisi / max($lebar, $tinggi));
        $kecil = imagecreatetruecolor(max(1, (int) round($lebar * $skala)), max(1, (int) round($tinggi * $skala)));
        // Latar putih, karena JPEG tidak mengenal bagian tembus pandang.
        imagefill($kecil, 0, 0, (int) imagecolorallocate($kecil, 255, 255, 255));
        imagecopyresampled($kecil, $gambar, 0, 0, 0, 0, imagesx($kecil), imagesy($kecil), $lebar, $tinggi);

        ob_start();
        imagejpeg($kecil, null, $mutu);

        return 'data:image/jpeg;base64,'.base64_encode((string) ob_get_clean());
    }
}
