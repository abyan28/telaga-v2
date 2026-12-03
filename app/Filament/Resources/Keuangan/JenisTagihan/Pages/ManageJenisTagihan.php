<?php

namespace App\Filament\Resources\Keuangan\JenisTagihan\Pages;

use App\Actions\Keuangan\SimpanJenisTagihan;
use App\Filament\Resources\Keuangan\JenisTagihan\JenisTagihanResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\JenisTagihan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar jenis tagihan dengan tombol Tambah Jenis Tagihan.
 */
class ManageJenisTagihan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = JenisTagihanResource::class;

    /**
     * Tombol Tambah Jenis Tagihan. Jenis baru selalu dibayar penuh (tidak boleh dicicil).
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Jenis Tagihan')
                ->modalHeading('Tambah Jenis Tagihan')
                ->modalDescription('Biaya lain harus dibayar penuh per tagihan (tidak dapat dicicil).')
                ->schema(JenisTagihanResource::formulir())
                ->using(fn (array $data): JenisTagihan => JalankanAksi::coba(
                    fn () => app(SimpanJenisTagihan::class)->handle(JalankanAksi::pelaku(), $data),
                ))
                ->successNotificationTitle('Jenis tagihan ditambahkan.'),
        ];
    }
}
