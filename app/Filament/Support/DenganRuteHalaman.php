<?php

namespace App\Filament\Support;

use App\Filament\Pages\Beranda\Beranda;

/**
 * Rute di kanan kartu judul halaman daftar (acuan "Home / User Table" di demo shadcn): Beranda, kelompok menu,
 * lalu nama halaman. Dipakai halaman daftar resource panel staf.
 */
trait DenganRuteHalaman
{
    /**
     * Nama halaman pada rute, sama dengan label menunya (bukan kata "Daftar" bawaan Filament).
     */
    public function getBreadcrumb(): ?string
    {
        return static::getResource()::getNavigationLabel();
    }

    /**
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        // Halaman daftar bawaan Filament memuat nama resource dua kali (dari menu dan dari halaman); satu saja yang ditampilkan.
        return array_unique([Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs());
    }
}
