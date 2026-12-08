<?php

namespace App\Filament\Resources\Surat\JenisSurat\Pages;

use App\Filament\Resources\Surat\JenisSurat\JenisSuratResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar jenis surat dengan tombol Tambah Jenis Surat.
 */
class DaftarJenisSurat extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = JenisSuratResource::class;

    /**
     * Tombol Tambah Jenis Surat.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Jenis Surat')];
    }
}
