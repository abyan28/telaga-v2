<?php

namespace App\Filament\Resources\Sistem\Pegawai\Pages;

use App\Actions\Sistem\EksporDaftarGtk;
use App\Actions\Sistem\EksporPapanData;
use App\Actions\Sistem\SimpanPegawai;
use App\Filament\Resources\Sistem\Pegawai\PegawaiResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Pegawai;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar pegawai dengan tombol Tambah Pegawai. Di kepala halaman ada dua unduhan Excel (spec 5.6): Daftar GTK untuk
 * membantu mengisi EMIS GTK, dan papan data sekolah.
 */
class DaftarPegawai extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PegawaiResource::class;

    /**
     * Tombol Tambah Pegawai, Excel Daftar GTK, dan Excel Papan Data. Ketiganya terlihat hanya bagi pemegang `pegawai.kelola`.
     * Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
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
            Action::make('eksporGtk')
                ->label('Excel Daftar GTK')
                ->icon('lucide-file-spreadsheet')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('pegawai.kelola'))
                ->action(fn (): StreamedResponse => $this->unduh(JalankanAksi::coba(fn (): array => app(EksporDaftarGtk::class)->handle(JalankanAksi::pelaku())))),
            Action::make('eksporPapanData')
                ->label('Excel Papan Data')
                ->icon('lucide-table')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('pegawai.kelola'))
                ->action(fn (): StreamedResponse => $this->unduh(JalankanAksi::coba(fn (): array => app(EksporPapanData::class)->handle(JalankanAksi::pelaku())))),
        ];
    }

    /**
     * Mengirim isi berkas hasil ekspor sebagai unduhan .xlsx.
     *
     * @param  array{berkas: string, isi: string}  $hasil
     */
    private function unduh(array $hasil): StreamedResponse
    {
        return response()->streamDownload(function () use ($hasil): void {
            echo $hasil['isi'];
        }, $hasil['berkas'], ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }
}
