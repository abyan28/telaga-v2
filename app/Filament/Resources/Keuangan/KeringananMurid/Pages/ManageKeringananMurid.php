<?php

namespace App\Filament\Resources\Keuangan\KeringananMurid\Pages;

use App\Enums\Keuangan\StatusKeringanan;
use App\Filament\Resources\Keuangan\KeringananMurid\KeringananMuridResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Models\Keuangan\KeringananMurid;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar keringanan per murid dengan tab Menunggu Persetujuan, Berlaku, dan Semua.
 */
class ManageKeringananMurid extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = KeringananMuridResource::class;

    /**
     * Tab saringan. Menunggu Persetujuan memuat pengajuan baru dan pencabutan yang menunggu.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        return [
            'menunggu' => Tab::make('Menunggu Persetujuan')
                ->badge(KeringananMurid::query()->menungguKeputusan()->count())
                ->modifyQueryUsing(fn (Builder $query) => (new KeringananMurid)->scopeMenungguKeputusan($query)),
            'berlaku' => Tab::make('Berlaku')
                ->badge(KeringananMurid::query()->where('status', StatusKeringanan::Berlaku)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', StatusKeringanan::Berlaku)),
            'semua' => Tab::make('Semua'),
        ];
    }

    /**
     * Isi halaman hanya tabel. Tab tampil di bilah alat kartu tabel (App\Filament\Support\Datatable).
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
