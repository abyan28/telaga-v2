<?php

namespace App\Filament\Resources\Ppdb\JenisDokumen\Pages;

use App\Actions\Ppdb\SimpanJenisDokumen;
use App\Filament\Resources\Ppdb\JenisDokumen\JenisDokumenResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Ppdb\JenisDokumen;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar jenis dokumen PPDB dengan tombol Tambah Jenis Dokumen.
 */
class ManageJenisDokumen extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = JenisDokumenResource::class;

    /**
     * Tombol Tambah Jenis Dokumen.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Jenis Dokumen')
                ->modalHeading('Tambah Jenis Dokumen')
                ->schema(JenisDokumenResource::formulir())
                ->using(fn (array $data): JenisDokumen => JalankanAksi::coba(
                    fn () => app(SimpanJenisDokumen::class)->handle(JalankanAksi::pelaku(), $data),
                ))
                ->successNotificationTitle('Jenis dokumen ditambahkan.'),
        ];
    }
}
