<?php

namespace App\Filament\Resources\Kesiswaan\Murid\Pages;

use App\Enums\Kesiswaan\StatusMurid;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar murid dengan tab status dan tombol Tambah Murid.
 */
class DaftarMurid extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = MuridResource::class;

    /**
     * Tombol Tambah Murid. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable. Ekspor EMIS ada di menu unduh
     * tabel (lihat AksiEksporEmis).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Tambah Murid')];
    }

    /**
     * Isi halaman hanya tabel. Tab status ada di bilah alat kartu tabel (lihat App\Filament\Support\Datatable).
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * Tab status: Semua, Calon, Aktif, Lulus, Pindah, dan Keluar, masing-masing dengan jumlahnya
     * (hanya murid yang boleh dilihat akun).
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $jumlah = fn (?StatusMurid $status): int => MuridResource::getEloquentQuery()
            ->when($status !== null, fn (Builder $kueri) => $kueri->where('status', $status))
            ->count();

        $tab = ['semua' => Tab::make('Semua')->badge($jumlah(null))];

        foreach (StatusMurid::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())
                ->badge($jumlah($status))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }

    /**
     * Tab awal: murid Aktif, karena itulah yang paling sering dicari.
     */
    public function getDefaultActiveTab(): string|int|null
    {
        return StatusMurid::Aktif->value;
    }
}
