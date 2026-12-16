<?php

namespace App\Filament\Resources\Absensi\PerangkatAbsen\Pages;

use App\Actions\Absensi\SimpanPerangkatAbsen;
use App\Filament\Resources\Absensi\PerangkatAbsen\PerangkatAbsenResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\PerangkatAbsen;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar perangkat absensi dengan tombol Tambah Perangkat.
 */
class ManagePerangkatAbsen extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PerangkatAbsenResource::class;

    /**
     * Tombol Tambah Perangkat.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Perangkat')
                ->modalHeading('Tambah Perangkat Absensi')
                ->schema(PerangkatAbsenResource::formulir())
                ->using(fn (array $data): PerangkatAbsen => JalankanAksi::coba(fn () => app(SimpanPerangkatAbsen::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Perangkat absensi ditambahkan.'),
        ];
    }
}
