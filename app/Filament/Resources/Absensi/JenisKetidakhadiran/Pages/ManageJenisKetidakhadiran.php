<?php

namespace App\Filament\Resources\Absensi\JenisKetidakhadiran\Pages;

use App\Actions\Absensi\SimpanJenisKetidakhadiran;
use App\Filament\Resources\Absensi\JenisKetidakhadiran\JenisKetidakhadiranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Absensi\JenisKetidakhadiran;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar jenis ketidakhadiran dengan tombol Tambah Jenis.
 */
class ManageJenisKetidakhadiran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = JenisKetidakhadiranResource::class;

    /**
     * Tombol Tambah Jenis.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Jenis')
                ->modalHeading('Tambah Jenis Ketidakhadiran')
                ->schema(JenisKetidakhadiranResource::formulir())
                ->using(fn (array $data): JenisKetidakhadiran => JalankanAksi::coba(fn () => app(SimpanJenisKetidakhadiran::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Jenis ketidakhadiran ditambahkan.'),
        ];
    }
}
