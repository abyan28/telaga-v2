<?php

namespace App\Enums\Rapor;

use App\Models\Rapor\StandarAntropometri;

/**
 * Indeks pengukuran tumbuh kembang beserta kategorinya (alur 9, Pengukuran tumbuh kembang; db standar_antropometri).
 * Nama kategori ditulis singkat karena baris rapor sudah menyebut ukurannya, misalnya "17 kg/Normal" (keputusan
 * pemilik projek, 2026-12-07). Batasnya mengikuti Permenkes 2/2020 untuk TB/U dan BB/U, serta ±2 SD untuk lingkar kepala.
 */
enum IndeksAntropometri: string
{
    case TinggiBadan = 'tb_u';
    case BeratBadan = 'bb_u';
    case LingkarKepala = 'lk_u';

    /**
     * Nama ukuran yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::TinggiBadan => 'Tinggi badan',
            self::BeratBadan => 'Berat badan',
            self::LingkarKepala => 'Lingkar kepala',
        };
    }

    /**
     * Kolom ukuran di tabel pengukuran.
     */
    public function kolomUkuran(): string
    {
        return match ($this) {
            self::TinggiBadan => 'tinggi_badan',
            self::BeratBadan => 'berat_badan',
            self::LingkarKepala => 'lingkar_kepala',
        };
    }

    /**
     * Akhiran kolom keterangan di tabel pengukuran: `tb`, `bb`, atau `lk`.
     */
    public function kunci(): string
    {
        return match ($this) {
            self::TinggiBadan => 'tb',
            self::BeratBadan => 'bb',
            self::LingkarKepala => 'lk',
        };
    }

    /**
     * Satuan ukuran seperti ditulis di rapor.
     */
    public function satuan(): string
    {
        return $this === self::BeratBadan ? 'kg' : 'cm';
    }

    /**
     * Kolom tabel standar yang membatasi kategori Normal, sesuai `golongkan()`: batas bawah dan batas atas. Dipakai
     * sebagai garis acuan grafik tumbuh kembang (spec 7A.1).
     *
     * @return array{0: string, 1: string}
     */
    public function kolomBatasNormal(): array
    {
        return match ($this) {
            self::TinggiBadan => ['min_2sd', 'plus_3sd'],
            self::BeratBadan => ['min_2sd', 'plus_1sd'],
            self::LingkarKepala => ['min_2sd', 'plus_2sd'],
        };
    }

    /**
     * Semua kategori indeks ini, dari yang terendah.
     *
     * @return list<string>
     */
    public function kategori(): array
    {
        return match ($this) {
            self::TinggiBadan => ['Sangat pendek', 'Pendek', 'Normal', 'Tinggi'],
            self::BeratBadan => ['Sangat kurang', 'Kurang', 'Normal', 'Risiko lebih'],
            self::LingkarKepala => ['Mikrosefali', 'Normal', 'Makrosefali'],
        };
    }

    /**
     * Kategori untuk ukuran terhadap baris tabel umurnya. Ukuran dibandingkan langsung dengan nilai SD baris itu:
     * TB/U: < −3 SD Sangat pendek, −3 SD sampai < −2 SD Pendek, −2 SD sampai +3 SD Normal, > +3 SD Tinggi.
     * BB/U: < −3 SD Sangat kurang, −3 SD sampai < −2 SD Kurang, −2 SD sampai +1 SD Normal, > +1 SD Risiko lebih.
     * LK/U: < −2 SD Mikrosefali, −2 SD sampai +2 SD Normal, > +2 SD Makrosefali.
     */
    public function golongkan(float $ukuran, StandarAntropometri $baris): string
    {
        $min3 = (float) $baris->min_3sd;
        $min2 = (float) $baris->min_2sd;

        return match ($this) {
            self::TinggiBadan => match (true) {
                $ukuran < $min3 => 'Sangat pendek',
                $ukuran < $min2 => 'Pendek',
                $ukuran <= (float) $baris->plus_3sd => 'Normal',
                default => 'Tinggi',
            },
            self::BeratBadan => match (true) {
                $ukuran < $min3 => 'Sangat kurang',
                $ukuran < $min2 => 'Kurang',
                $ukuran <= (float) $baris->plus_1sd => 'Normal',
                default => 'Risiko lebih',
            },
            self::LingkarKepala => match (true) {
                $ukuran < $min2 => 'Mikrosefali',
                $ukuran <= (float) $baris->plus_2sd => 'Normal',
                default => 'Makrosefali',
            },
        };
    }
}
