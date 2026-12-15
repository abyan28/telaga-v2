<?php

namespace App\Filament\Support;

use App\Filament\Pages\Beranda\Beranda;

/**
 * Menambahkan "Beranda" di awal rute kanan kartu judul, untuk halaman yang bukan daftar resource (rincian, ubah, impor,
 * pengaturan). Halaman daftar memakai DenganRuteHalaman.
 */
trait DenganBerandaDiRute
{
    /**
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return array_unique([Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs());
    }
}
