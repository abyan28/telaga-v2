<?php

namespace App\Filament\Resources\Absensi\TitikAbsen\Pages;

use App\Actions\Absensi\SimpanTitikAbsen;
use App\Filament\Resources\Absensi\TitikAbsen\TitikAbsenResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\TitikAbsen;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar titik lokasi dengan tombol Tambah Titik.
 */
class ManageTitikAbsen extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = TitikAbsenResource::class;

    /**
     * Tombol Tambah Titik.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Titik')
                ->modalHeading('Tambah Titik Lokasi')
                ->schema(TitikAbsenResource::formulir())
                ->using(fn (array $data): TitikAbsen => JalankanAksi::coba(fn () => app(SimpanTitikAbsen::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Titik lokasi ditambahkan.'),
        ];
    }
}
