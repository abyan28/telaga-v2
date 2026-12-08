<?php

namespace App\Support\Grafik;

/**
 * Satu seri data grafik. `warna` memakai urutan tetap 1 sampai 3 atau `netral`. Seri acuan (misalnya garis standar
 * antropometri) digambar tipis tanpa titik, dan `putus` membuatnya bergaris putus-putus.
 */
final readonly class SeriGrafik
{
    /**
     * @param  string  $nama  nama seri di legenda, tooltip, dan tabel angka
     * @param  list<int|float|null>  $nilai  satu nilai per kategori; null berarti tidak ada data
     */
    public function __construct(
        public string $nama,
        public array $nilai,
        public int|string $warna = 1,
        public bool $acuan = false,
        public bool $putus = false,
    ) {}

    /**
     * Kelas CSS warna seri ini.
     */
    public function kelas(): string
    {
        return $this->acuan ? 'g-acuan' : 'g-'.$this->warna;
    }
}
