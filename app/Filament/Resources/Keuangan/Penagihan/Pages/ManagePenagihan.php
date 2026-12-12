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
                ->modalDescription('SPP biasanya dibuat otomatis pada tanggal di pengaturan. Tombol ini membuatnya sekarang untuk murid yang belum punya SPP bulan itu.')
                ->modalSubmitActionLabel('Buat SPP')
                ->schema([
                    TextInput::make('bulan')
                        ->label('Bulan')
                        ->type('month')
                        ->required()
                        ->default(fn (): string => now()->format('Y-m'))
                        ->extraInputAttributes(['max' => now()->format('Y-m')]),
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
