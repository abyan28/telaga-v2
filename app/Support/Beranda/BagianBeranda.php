<?php

namespace App\Support\Beranda;

/**
 * Satu bagian beranda untuk satu peran: judul dan daftar butirnya (ui 7).
 */
final readonly class BagianBeranda
{
    /**
     * @param  string  $judul  nama bagian, biasanya nama peran
     * @param  list<ButirBeranda>  $butir
     */
    public function __construct(
        public string $judul,
        public array $butir,
    ) {}
}
