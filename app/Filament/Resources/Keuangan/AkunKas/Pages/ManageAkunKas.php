<?php

namespace App\Filament\Resources\Keuangan\AkunKas\Pages;

use App\Actions\Keuangan\SimpanAkunKas;
use App\Filament\Resources\Keuangan\AkunKas\AkunKasResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\AkunKas;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;

/**
 * Daftar akun kas dengan tombol Tambah Akun Kas.
 */
class ManageAkunKas extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = AkunKasResource::class;

    /**
     * Tombol Tambah Akun Kas.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Akun Kas')
                ->modalHeading('Tambah Akun Kas')
                ->modalWidth(Width::Large)
                ->schema(AkunKasResource::formulir())
                ->using(fn (array $data): AkunKas => JalankanAksi::coba(
                    fn () => app(SimpanAkunKas::class)->handle(JalankanAksi::pelaku(), $data),
                ))
                ->successNotificationTitle('Akun kas ditambahkan.'),
        ];
    }
}
