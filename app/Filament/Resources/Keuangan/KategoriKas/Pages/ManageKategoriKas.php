<?php

namespace App\Filament\Resources\Keuangan\KategoriKas\Pages;

use App\Actions\Keuangan\SimpanKategoriKas;
use App\Filament\Resources\Keuangan\KategoriKas\KategoriKasResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\KategoriKas;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar kategori kas dengan tombol Tambah Kategori.
 */
class ManageKategoriKas extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = KategoriKasResource::class;

    /**
     * Tombol Tambah Kategori.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Kategori')
                ->modalHeading('Tambah Kategori')
                ->schema(KategoriKasResource::formulir())
                ->using(fn (array $data): KategoriKas => JalankanAksi::coba(
                    fn () => app(SimpanKategoriKas::class)->handle(JalankanAksi::pelaku(), $data),
                ))
                ->successNotificationTitle('Kategori ditambahkan.'),
        ];
    }
}
