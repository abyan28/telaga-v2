<?php

namespace App\Support\Sistem;

/**
 * Menampilkan nomor telepon yang disimpan sebagai angka saja dengan tanda baca yang enak dibaca (Task 14.21 lanjutan).
 * Penyimpanan tetap angka murni; tanda baca hanya dibubuhkan saat tampil.
 */
class FormatNomorTelepon
{
    /**
     * `085119500027` menjadi `0851-1950-0027`, dan `6285119500027` menjadi `+62 851-1950-0027`.
     * Isi yang bukan angka dibuang lebih dulu; hasil kosong jika tidak ada angka.
     */
    public static function tampil(?string $nomor): string
    {
        $angka = (string) preg_replace('/\D/', '', (string) $nomor);

        if ($angka === '') {
            return '';
        }

        if (str_starts_with($angka, '62') && strlen($angka) > 9) {
            return '+62 '.self::kelompok(substr($angka, 2), 3);
        }

        return self::kelompok($angka, 4);
    }

    /**
     * Memotong angka per empat digit (kelompok pertama sepanjang $awal), sisa satu atau dua digit digabung ke kelompok sebelumnya.
     */
    private static function kelompok(string $angka, int $awal): string
    {
        $bagian = [substr($angka, 0, $awal)];

        foreach (str_split(substr($angka, $awal), 4) as $sisa) {
            $bagian[] = $sisa;
        }

        if (count($bagian) > 1 && strlen((string) end($bagian)) <= 2) {
            $akhir = array_pop($bagian);
            $bagian[count($bagian) - 1] .= $akhir;
        }

        return implode('-', $bagian);
    }
}
