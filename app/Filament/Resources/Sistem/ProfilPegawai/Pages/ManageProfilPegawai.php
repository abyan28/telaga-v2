<?php

namespace App\Filament\Resources\Sistem\ProfilPegawai\Pages;

use App\Actions\Sistem\EksporDaftarGtk;
use App\Actions\Sistem\EksporPapanData;
use App\Filament\Resources\Sistem\ProfilPegawai\ProfilPegawaiResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Daftar profil pegawai. Tidak ada tombol tambah: profil dibuat dari aksi Lengkapi Profil di setiap baris. Di kepala
 * halaman ada dua unduhan Excel (spec 5.6): Daftar GTK untuk membantu mengisi EMIS GTK, dan papan data sekolah.
 */
class ManageProfilPegawai extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = ProfilPegawaiResource::class;

    /**
     * Tombol Excel Daftar GTK dan Excel Papan Data, terlihat hanya bagi pemegang `pegawai.kelola`.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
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
