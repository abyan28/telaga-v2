<?php

namespace App\Filament\Resources\Absensi\HariLibur\Pages;

use App\Actions\Absensi\SimpanHariLibur;
use App\Filament\Resources\Absensi\HariLibur\HariLiburResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\HariLibur;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar hari libur dengan tombol Tambah Hari Libur.
 */
class ManageHariLibur extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = HariLiburResource::class;

    /**
     * Tombol Tambah Hari Libur.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Hari Libur')
                ->modalHeading('Tambah Hari Libur')
                ->schema(HariLiburResource::formulir())
                ->using(function (array $data): HariLibur {
                    $hapus = (bool) ($data['hapus_absensi'] ?? false);
                    unset($data['hapus_absensi']);

                    return JalankanAksi::coba(fn () => app(SimpanHariLibur::class)->handle(JalankanAksi::pelaku(), $data, null, $hapus));
                })
                ->successNotificationTitle('Hari libur ditambahkan.'),
        ];
    }
}
