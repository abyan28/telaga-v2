<?php

namespace App\Filament\Resources\Rapor\ButirCapaian\Pages;

use App\Actions\Rapor\SimpanButirCapaian;
use App\Filament\Resources\Rapor\ButirCapaian\ButirCapaianResource;
use App\Filament\Support\AksiContohRapor;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Rapor\ButirCapaian;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar butir capaian dengan tombol Tambah Butir dan Ubah Bagian.
 */
class ManageButirCapaian extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = ButirCapaianResource::class;

    /**
     * Tombol Tambah Bagian, Ubah Bagian, Hapus Bagian, dan Tambah Butir.
     *
     * @return array<int, mixed>
     */
    protected function getHeaderActions(): array
    {
        return [
            AksiContohRapor::buat(),
            ButirCapaianResource::aksiTambahBagian(),
            ButirCapaianResource::aksiUbahBagian(),
            ButirCapaianResource::aksiHapusBagian(),
            CreateAction::make()
                ->label('Tambah Butir')
                ->modalHeading('Tambah Butir Capaian')
                ->schema(ButirCapaianResource::formulir(true))
                ->using(fn (array $data): ButirCapaian => JalankanAksi::coba(fn () => app(SimpanButirCapaian::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Butir capaian ditambahkan.'),
        ];
    }
}
