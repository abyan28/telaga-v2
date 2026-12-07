<?php

namespace App\Filament\Resources\Absensi\PengajuanIzin\Pages;

use App\Enums\Absensi\StatusPengajuanIzin;
use App\Filament\Resources\Absensi\PengajuanIzin\PengajuanIzinResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar pengajuan izin dan sakit dengan tab status. Yang menunggu diproses tampil lebih dulu.
 */
class ManagePengajuanIzin extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PengajuanIzinResource::class;

    /**
     * Tab Menunggu (bawaan), lalu semua status. Tab tampil di bilah alat kartu tabel.
     */
    public function getTabs(): array
    {
        $dasar = fn (): Builder => PengajuanIzinResource::getEloquentQuery();
        $tab = ['menunggu' => Tab::make('Menunggu')->badge($dasar()->menunggu()->count())->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusPengajuanIzin::Diajukan))];

        foreach ([StatusPengajuanIzin::Diterima, StatusPengajuanIzin::Ditolak, StatusPengajuanIzin::Dibatalkan] as $status) {
            $tab[$status->value] = Tab::make($status->label())->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        $tab['semua'] = Tab::make('Semua');

        return $tab;
    }

    /**
     * Isi halaman hanya tabel.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
