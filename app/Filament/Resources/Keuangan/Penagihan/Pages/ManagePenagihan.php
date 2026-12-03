<?php

namespace App\Filament\Resources\Keuangan\Penagihan\Pages;

use App\Actions\Keuangan\BuatPenagihan;
use App\Filament\Resources\Keuangan\Penagihan\PenagihanResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Penagihan;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar penagihan dengan tombol Buat Penagihan.
 */
class ManagePenagihan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PenagihanResource::class;

    /**
     * Tombol Buat Penagihan (massal). Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Buat Penagihan')
                ->modalHeading('Buat Penagihan')
                ->modalDescription('Satu tagihan untuk setiap murid Aktif di sasaran. Wali setiap murid dikabari lewat notifikasi dan email.')
                ->schema(PenagihanResource::formulir())
                ->using(function (array $data): Penagihan {
                    $penagihan = JalankanAksi::coba(fn () => app(BuatPenagihan::class)->handle(JalankanAksi::pelaku(), $data));
                    Notification::make()->success()->title("Penagihan dibuat untuk {$penagihan->tagihan()->count()} murid.")->send();

                    return $penagihan;
                })
                ->successNotification(null),
        ];
    }
}
