<?php

namespace App\Filament\Resources\Beranda\Berita\Pages;

use App\Filament\Resources\Beranda\Berita\BeritaResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar berita dengan tombol Tambah Berita.
 */
class DaftarBerita extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = BeritaResource::class;

    /**
     * Tombol Tambah Berita.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Berita')];
    }
}
