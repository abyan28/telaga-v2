<?php

namespace App\Filament\Resources\Sistem\Pegawai\Pages;

use App\Actions\Sistem\SimpanPegawai;
use App\Filament\Resources\Sistem\Pegawai\PegawaiResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Pegawai;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar pegawai dengan tombol Tambah Pegawai. Unduhan Excel Daftar GTK dan papan data ada di menu unduh tabel
 * (lihat PegawaiResource::aksiUnduhan).
 */
class DaftarPegawai extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PegawaiResource::class;

    /**
     * Tombol Tambah Pegawai. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Pegawai')
                ->modalHeading('Tambah Pegawai')
                ->modalSubmitActionLabel('Simpan')
                ->modalWidth('3xl')
                ->schema(PegawaiResource::formulir())
                ->using(fn (array $data): Pegawai => JalankanAksi::coba(fn () => app(SimpanPegawai::class)->handle(JalankanAksi::pelaku(), null, $data)))
                ->successNotificationTitle('Pegawai ditambahkan.'),
        ];
    }
}
