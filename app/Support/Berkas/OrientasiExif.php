<?php

namespace App\Support\Berkas;

/**
 * Membaca tanda orientasi (1 sampai 8) dari blok EXIF berkas JPG tanpa ekstensi PHP `exif`,
 * sehingga hasilnya sama di semua server.
 */
class OrientasiExif
{
    /**
     * Orientasi dari isi berkas JPG. Mengembalikan 1 (tegak) jika tidak ada tandanya atau tandanya rusak.
     */
    public static function dari(string $isi): int
    {
        if (strlen($isi) < 4 || substr($isi, 0, 2) !== "\xFF\xD8") {
            return 1;
        }

        $posisi = 2;
        $panjang = strlen($isi);

        while ($posisi + 4 <= $panjang) {
            if ($isi[$posisi] !== "\xFF") {
                return 1;
            }

            $penanda = ord($isi[$posisi + 1]);

            // Awal data gambar atau akhir berkas: blok EXIF sudah terlewat.
            if ($penanda === 0xDA || $penanda === 0xD9) {
                return 1;
            }

            $ukuran = unpack('n', substr($isi, $posisi + 2, 2))[1];

            if ($penanda === 0xE1 && substr($isi, $posisi + 4, 6) === "Exif\0\0") {
                return self::dariTiff(substr($isi, $posisi + 10, max(0, $ukuran - 8)));
            }

            $posisi += 2 + $ukuran;
        }

        return 1;
    }

    /**
     * Membaca tanda 0x0112 di IFD pertama bagian TIFF.
     */
    private static function dariTiff(string $tiff): int
    {
        if (strlen($tiff) < 8) {
            return 1;
        }

        $urutan = substr($tiff, 0, 2);

        if ($urutan !== 'II' && $urutan !== 'MM') {
            return 1;
        }

        $kecil = $urutan === 'II';
        $short = $kecil ? 'v' : 'n';
        $long = $kecil ? 'V' : 'N';

        $awal = unpack($long, substr($tiff, 4, 4))[1];

        if ($awal + 2 > strlen($tiff)) {
            return 1;
        }

        $jumlah = unpack($short, substr($tiff, $awal, 2))[1];

        for ($i = 0; $i < $jumlah; $i++) {
            $entri = $awal + 2 + $i * 12;

            if ($entri + 12 > strlen($tiff)) {
                return 1;
            }

            if (unpack($short, substr($tiff, $entri, 2))[1] === 0x0112) {
                $nilai = unpack($short, substr($tiff, $entri + 8, 2))[1];

                return $nilai >= 1 && $nilai <= 8 ? $nilai : 1;
            }
        }

        return 1;
    }
}
