<?php

namespace App\Filament\Resources\Keuangan\TransaksiKas\Pages;

use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\PindahDana;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Filament\Resources\Keuangan\TransaksiKas\TransaksiKasResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\TransaksiKas;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar catatan kas dengan tombol Catat Uang Masuk, Catat Uang Keluar, dan Pindah Dana.
 */
class ManageTransaksiKas extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = TransaksiKasResource::class;

    /**
     * Tiga tombol pencatatan. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->tombolCatat(JenisTransaksiKas::Masuk),
            $this->tombolCatat(JenisTransaksiKas::Keluar),
            Action::make('pindahDana')
                ->label('Pindah Dana')
                ->icon('lucide-arrow-left-right')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', TransaksiKas::class))
                ->modalHeading('Pindah Dana')
                ->modalDescription('Misalnya menyetor uang tunai ke bank. Bukan uang masuk atau keluar sekolah.')
                ->modalWidth(Width::Large)
                ->schema(TransaksiKasResource::formulirPindah())
                ->modalSubmitActionLabel('Simpan')
                ->action(function (array $data): void {
                    JalankanAksi::coba(fn () => app(PindahDana::class)->handle(JalankanAksi::pelaku(), $data));
                    Notification::make()->success()->title('Pindah dana dicatat.')->send();
                }),
        ];
    }

    /**
     * Tombol Catat Uang Masuk atau Catat Uang Keluar.
     */
    private function tombolCatat(JenisTransaksiKas $jenis): Action
    {
        $masuk = $jenis === JenisTransaksiKas::Masuk;

        return Action::make($masuk ? 'catatMasuk' : 'catatKeluar')
            ->label($masuk ? 'Catat Uang Masuk' : 'Catat Uang Keluar')
            ->icon($masuk ? 'lucide-arrow-down-to-line' : 'lucide-arrow-up-from-line')
            ->color($masuk ? 'primary' : 'gray')
            ->visible(fn (): bool => Gate::allows('create', TransaksiKas::class))
            ->modalHeading($masuk ? 'Catat Uang Masuk' : 'Catat Uang Keluar')
            ->modalWidth(Width::Large)
            ->schema(TransaksiKasResource::formulirCatat($masuk ? ArahKategori::Masuk : ArahKategori::Keluar))
            ->modalSubmitActionLabel('Simpan')
            ->action(function (array $data) use ($jenis, $masuk): void {
                $nota = $data['nota'] ?? null;
                $nota = is_array($nota) ? reset($nota) : $nota;
                unset($data['nota']);

                JalankanAksi::coba(fn () => app(CatatKas::class)->handle(
                    JalankanAksi::pelaku(),
                    [...$data, 'jenis' => $jenis->value],
                    $nota instanceof UploadedFile ? $nota : null,
                ));
                Notification::make()->success()->title($masuk ? 'Uang masuk dicatat.' : 'Uang keluar dicatat.')->send();
            });
    }
}
