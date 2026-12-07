<?php

namespace App\Support\Rapor;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Rapor\IndeksAntropometri;
use App\Models\Rapor\StandarAntropometri;
use Carbon\CarbonInterface;

/**
 * Hitungan keterangan pengukuran tumbuh kembang dari tabel standar antropometri (alur 9, Pengukuran tumbuh kembang;
 * db standar_antropometri; spec 7.6). Umur dihitung dalam bulan penuh pada tanggal ukur.
 */
class Antropometri
{
    /**
     * Umur dalam bulan penuh pada tanggal ukur, sesuai Lampiran Permenkes 2/2020: 2 bulan 29 hari dihitung 2 bulan.
     * Satu bulan genap tercapai pada tanggal yang sama dengan tanggal lahir; untuk anak yang lahir tanggal 29 sampai
     * 31, bulan yang lebih pendek dianggap genap pada hari terakhirnya.
     */
    public static function umurBulan(CarbonInterface $lahir, CarbonInterface $tanggal): int
    {
        $bulan = ($tanggal->year - $lahir->year) * 12 + ($tanggal->month - $lahir->month);

        if ($tanggal->day < $lahir->day && $tanggal->day !== $tanggal->daysInMonth) {
            $bulan--;
        }

        return max(0, $bulan);
    }

    /**
     * Keterangan satu ukuran, atau null jika umur di luar jangkauan tabel (misalnya lingkar kepala di atas 60 bulan).
     */
    public static function keterangan(IndeksAntropometri $indeks, JenisKelamin $jenisKelamin, int $umurBulan, float $ukuran): ?string
    {
        $baris = StandarAntropometri::query()
            ->where('indeks', $indeks->value)
            ->where('jenis_kelamin', $jenisKelamin->value)
            ->where('umur_bulan', $umurBulan)
            ->first();

        return $baris === null ? null : $indeks->golongkan($ukuran, $baris);
    }

    /**
     * Keterangan ketiga ukuran sekaligus, dengan kunci `tb`, `bb`, dan `lk`.
     *
     * @param  array{tb: float, bb: float, lk: float}  $ukuran
     * @return array{tb: string|null, bb: string|null, lk: string|null}
     */
    public static function semua(JenisKelamin $jenisKelamin, int $umurBulan, array $ukuran): array
    {
        return [
            'tb' => self::keterangan(IndeksAntropometri::TinggiBadan, $jenisKelamin, $umurBulan, $ukuran['tb']),
            'bb' => self::keterangan(IndeksAntropometri::BeratBadan, $jenisKelamin, $umurBulan, $ukuran['bb']),
            'lk' => self::keterangan(IndeksAntropometri::LingkarKepala, $jenisKelamin, $umurBulan, $ukuran['lk']),
        ];
    }
}
