<?php

namespace App\Filament\Resources\Keuangan\Penagihan\Pages;

use App\Actions\Keuangan\BuatPenagihan;
use App\Actions\Keuangan\BuatSppBulanan;
use App\Filament\Resources\Keuangan\Penagihan\PenagihanResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Penagihan;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar penagihan dengan tombol Buat SPP dan Buat Penagihan.
 */
class ManagePenagihan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PenagihanResource::class;

    /**
     * Penanda untuk membuka jendela dari tautan (`?action=buatSpp&actionArguments[bulan]=2027-04`), dipakai butir "SPP
     * belum ditagih" di Beranda Bendahara (Task 14.10). Filament membukanya sekali setelah halaman dimuat.
     */
    public function getDefaultActionUrlIdentifier(): ?string
    {
        return 'penagihan';
    }

    /**
     * Halaman ini satu-satunya sasaran tautan aksi, jadi sasarannya sama dengan penandanya.
     */
    protected function getDefaultActionUrlTarget(): mixed
    {
        return 'penagihan';
    }

    /**
     * Tombol Buat SPP (cadangan proses terjadwal) dan Buat Penagihan (massal). Tampilannya dipindah ke bilah alat
     * kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buatSpp')
                ->label('Buat SPP')
                ->icon('lucide-calendar-plus')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', Penagihan::class))
                ->modalHeading('Buat SPP Bulanan')
                ->modalDescription('Tombol ini hanya membuat tagihan SPP untuk murid yang belum memiliki tagihan SPP pada bulan yang dipilih.')
                ->modalSubmitActionLabel('Buat SPP')
                ->fillForm(fn (array $arguments): array => ['bulan' => is_string($arguments['bulan'] ?? null) ? $arguments['bulan'] : now()->format('Y-m')])
                ->schema([
                    TextInput::make('bulan')
                        ->label('Bulan')
                        ->type('month')
                        ->required()
                        ->live()
                        ->extraInputAttributes(['max' => now()->format('Y-m')]),
                    View::make('filament.keuangan.daftar-spp-ditagih')
                        ->viewData(fn (Get $get): array => ['ringkasan' => app(BuatSppBulanan::class)->ringkasan($get('bulan'))]),
                ])
                ->action(function (array $data): void {
                    $jumlah = JalankanAksi::coba(fn (): int => app(BuatSppBulanan::class)->handle(JalankanAksi::pelaku(), $data['bulan'] ?? null));
                    $nama = 'SPP '.Carbon::parse("{$data['bulan']}-01")->locale('id')->translatedFormat('F Y');

                    $jumlah > 0
                        ? Notification::make()->success()->title("{$nama} dibuat untuk {$jumlah} murid.")->send()
                        : Notification::make()->info()->title("Semua murid wajib SPP sudah punya {$nama}.")->send();
                }),
            CreateAction::make()
                ->label('Buat Tagihan Massal')
                ->modalHeading('Buat Tagihan Massal')
                ->modalDescription('Satu tagihan untuk setiap murid Aktif yang dipilih. Wali setiap murid dikabari lewat notifikasi portal dan email.')
                ->schema(PenagihanResource::formulir())
                ->using(function (array $data): Penagihan {
                    $penagihan = JalankanAksi::coba(fn () => app(BuatPenagihan::class)->handle(JalankanAksi::pelaku(), $data));
                    Notification::make()->success()->title("Tagihan massal dibuat untuk {$penagihan->tagihan()->count()} murid.")->send();

                    return $penagihan;
                })
                ->successNotification(null),
        ];
    }
}
