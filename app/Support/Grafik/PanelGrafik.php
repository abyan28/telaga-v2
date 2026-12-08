<?php

namespace App\Support\Grafik;

/**
 * Satu grafik di dalam kartu beranda. Kartu berisi banyak grafik (misalnya PPDB per periode) mengelompokkannya
 * dengan `kelompok`, yang tampil sebagai pil pilihan.
 */
final readonly class PanelGrafik
{
    public function __construct(
        public Grafik $grafik,
        public ?string $judul = null,
        public ?string $keterangan = null,
        public ?string $kelompok = null,
    ) {}
}
