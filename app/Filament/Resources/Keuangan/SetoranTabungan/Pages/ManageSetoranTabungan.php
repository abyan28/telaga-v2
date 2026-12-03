<?php

namespace App\Filament\Resources\Keuangan\SetoranTabungan\Pages;

use App\Enums\Keuangan\StatusSetoran;
use App\Filament\Pages\Keuangan\CatatSetoranKelas;
use App\Filament\Resources\Keuangan\SetoranTabungan\SetoranTabunganResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Models\Keuangan\SetoranTabungan;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar setoran dengan tab status dan tombol Catat Setoran Kelas untuk wali kelas.
 */
class ManageSetoranTabungan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = SetoranTabunganResource::class;

    /**
     * Tombol ke halaman Catat Setoran Kelas.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('catatSetoranKelas')
                ->label('Catat Setoran Kelas')
                ->icon('lucide-plus')
                ->visible(fn (): bool => Gate::allows('create', SetoranTabungan::class))
                ->url(CatatSetoranKelas::getUrl()),
        ];
    }

    /**
     * Isi halaman hanya tabel. Tab status tampil di bilah alat kartu tabel (App\Filament\Support\Datatable).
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
     * Tab Semua dan setiap status, dengan jumlah dalam batas data akun.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $dasar = fn (): Builder => SetoranTabunganResource::getEloquentQuery();
        $tab = ['semua' => Tab::make('Semua')->badge($dasar()->count())];

        foreach (StatusSetoran::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())
                ->badge($dasar()->where('status', $status)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }
}
