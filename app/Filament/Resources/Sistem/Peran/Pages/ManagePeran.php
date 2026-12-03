<?php

namespace App\Filament\Resources\Sistem\Peran\Pages;

use App\Actions\Sistem\SimpanPeran;
use App\Filament\Resources\Sistem\Peran\PeranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Peran;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;

/**
 * Daftar peran dengan tombol Tambah peran.
 */
class ManagePeran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PeranResource::class;

    /**
     * Tombol Tambah peran di kanan atas.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Peran')
                ->modalHeading('Tambah Peran')
                ->modalWidth(Width::FourExtraLarge)
                ->schema(PeranResource::formulir())
                ->using(fn (array $data): Peran => JalankanAksi::coba(
                    fn () => app(SimpanPeran::class)->handle(JalankanAksi::pelaku(), null, $data['nama'], PeranResource::daftarIzin($data)),
                ))
                ->successNotificationTitle('Peran dibuat.'),
        ];
    }
}
