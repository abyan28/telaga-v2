<?php

namespace App\Filament\Resources\Rapor\ButirHafalan\Pages;

use App\Actions\Rapor\SimpanButirHafalan;
use App\Filament\Resources\Rapor\ButirHafalan\ButirHafalanResource;
use App\Filament\Support\AksiContohRapor;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Rapor\ButirHafalan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar butir hafalan dengan tombol pengelolaan bagian dan Tambah Butir.
 */
class ManageButirHafalan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = ButirHafalanResource::class;

    /**
     * Tombol bagian dan Tambah Butir.
     *
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [
            AksiContohRapor::buat(hafalan: true),
            ...ButirHafalanResource::aksiBagian(),
            CreateAction::make()
                ->label('Tambah Butir')
                ->modalHeading('Tambah Butir Hafalan')
                ->schema(ButirHafalanResource::formulir(true))
                ->using(fn (array $data): ButirHafalan => JalankanAksi::coba(fn () => app(SimpanButirHafalan::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Butir hafalan ditambahkan.'),
        ];
    }
}
