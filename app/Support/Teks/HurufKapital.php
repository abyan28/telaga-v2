<?php

namespace App\Support\Teks;

/**
 * Merapikan huruf kapital nama dan alamat (Task 12.7): huruf besar di awal setiap kata, hanya untuk teks yang
 * seluruhnya huruf kecil atau seluruhnya kapital. Tulisan campuran dianggap disengaja dan dibiarkan.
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
     * Teks yang sudah dirapikan. Pemisah kata (spasi, baris baru, tanda baca) tidak diubah. Kata yang memuat angka,
     * misalnya nomor blok, ditulis kapital.
     */
    public static function rapikan(string $teks): string
    {
        if ($teks !== mb_strtolower($teks) && $teks !== mb_strtoupper($teks)) {
            return $teks;
        }

        $singkatan = array_combine(array_map('mb_strtolower', self::SINGKATAN), self::SINGKATAN);
        $urut = 0;

        return preg_replace_callback("/[\p{L}\p{N}'’]+/u", function (array $cocok) use ($singkatan, &$urut): string {
            $kata = mb_strtolower($cocok[0]);
            $pertama = $urut++ === 0;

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
