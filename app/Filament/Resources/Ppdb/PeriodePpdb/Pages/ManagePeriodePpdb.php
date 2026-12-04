<?php

namespace App\Filament\Resources\Ppdb\PeriodePpdb\Pages;

use App\Actions\Ppdb\SimpanPeriodePpdb;
use App\Filament\Resources\Ppdb\PeriodePpdb\PeriodePpdbResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Ppdb\PeriodePpdb;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar periode PPDB dengan tombol Tambah Periode.
 */
class ManagePeriodePpdb extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PeriodePpdbResource::class;

    /**
     * Tombol Tambah Periode. Periode baru berstatus Draf dan dibuka dengan aksi Buka.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Periode')
                ->modalHeading('Tambah Periode PPDB')
                ->modalDescription('Periode baru berstatus Draf. Buka periode setelah isiannya siap.')
                ->schema(PeriodePpdbResource::formulir())
                ->using(fn (array $data): PeriodePpdb => JalankanAksi::coba(
                    fn () => app(SimpanPeriodePpdb::class)->handle(JalankanAksi::pelaku(), $data),
                ))
                ->successNotificationTitle('Periode PPDB ditambahkan.'),
        ];
    }
}
