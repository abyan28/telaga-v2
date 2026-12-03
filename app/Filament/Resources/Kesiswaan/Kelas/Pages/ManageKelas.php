<?php

namespace App\Filament\Resources\Kesiswaan\Kelas\Pages;

use App\Actions\Kesiswaan\SimpanKelas;
use App\Filament\Resources\Kesiswaan\Kelas\KelasResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Kelas;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar kelas dengan tombol Tambah kelas.
 */
class ManageKelas extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = KelasResource::class;

    /**
     * Tombol Tambah kelas di kanan atas.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Kelas')
                ->modalHeading('Tambah Kelas')
                ->schema(KelasResource::formulir())
                ->using(function (array $data): Kelas {
                    return JalankanAksi::coba(fn () => app(SimpanKelas::class)->handle(JalankanAksi::pelaku(), $data));
                })
                ->successNotificationTitle('Kelas ditambahkan.'),
        ];
    }
}
