<?php

namespace App\Support\Teks;

/**
 * Merapikan huruf kapital nama dan alamat per kata (Task 12.7, diperluas di Task 14.15): kata yang seluruhnya huruf
 * kecil atau seluruhnya kapital diberi huruf besar di awal, sedangkan kata campuran (misalnya "McDonald" atau "Budi")
 * dianggap disengaja dan dibiarkan.
 */
class HurufKapital
{
    /**
     * Singkatan yang bentuknya tetap, dicocokkan per kata.
     */
    private const SINGKATAN = [
        'RA', 'TK', 'SD', 'SDN', 'SDIT', 'MI', 'MIN', 'SMP', 'SMPN', 'MTs', 'MTsN', 'SMA', 'SMAN', 'SMK', 'SMKN', 'MA', 'MAN',
        'TPA', 'TPQ', 'KB', 'BA', 'PAUD', 'PGRI', 'PGRA', 'RT', 'RW', 'DKI', 'DIY', 'NTB', 'NTT', 'PNS', 'TNI', 'POLRI',
        'BUMN', 'BUMD', 'BPJS', 'PT', 'CV', 'UD', 'BTN', 'RSUD',
        'II', 'III', 'IV', 'VI', 'VII', 'VIII', 'IX', 'XI', 'XII',
    ];

    /**
     * Kata yang tetap huruf kecil bila bukan kata pertama: "bin" dan "binti" pada nama, serta kata sambung "dan"
     * (misalnya bahasa sehari-hari "Jawa dan Sunda").
     */
    private const KATA_KECIL = ['bin', 'binti', 'dan'];

    /**
     * Teks yang sudah dirapikan kata demi kata. Pemisah kata (spasi, baris baru, tanda baca, tanda hubung) tidak diubah,
     * sehingga "al-fatih" menjadi "Al-Fatih" dan "nur'aini" menjadi "Nur'aini" (huruf setelah apostrof tetap kecil).
     * Kata campuran dibiarkan, singkatan terdaftar memakai bentuk bakunya, dan kata yang memuat angka (nomor blok atau
     * rumah) ditulis kapital.
     */
    public static function rapikan(string $teks): string
    {
        $singkatan = array_combine(array_map('mb_strtolower', self::SINGKATAN), self::SINGKATAN);
        $urut = 0;

        return preg_replace_callback("/[\p{L}\p{N}'’]+/u", function (array $cocok) use ($singkatan, &$urut): string {
            $asli = $cocok[0];
            $pertama = $urut++ === 0;
            $kata = mb_strtolower($asli);

            // Kata campuran dibiarkan: penulisnya sengaja.
            if ($asli !== $kata && $asli !== mb_strtoupper($asli)) {
                return $asli;
            }

            if (isset($singkatan[$kata])) {
                return $singkatan[$kata];
            }

            if (preg_match('/\p{N}/u', $kata) === 1) {
                return mb_strtoupper($kata);
            }

            if (! $pertama && in_array($kata, self::KATA_KECIL, true)) {
                return $kata;
            }

            return preg_replace_callback('/\p{L}/u', fn (array $huruf): string => mb_strtoupper($huruf[0]), $kata, 1) ?? $kata;
        }, $teks) ?? $teks;
    }
}
