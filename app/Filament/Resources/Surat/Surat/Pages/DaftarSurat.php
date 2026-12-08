<?php

namespace App\Filament\Resources\Surat\Surat\Pages;

use App\Enums\Surat\StatusSurat;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Arsip surat keluar dengan tab status dan tombol Buat Surat.
 */
class DaftarSurat extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = SuratResource::class;

    /**
     * Tab Semua dan satu tab per status.
     */
    public function getTabs(): array
    {
        $tab = ['semua' => Tab::make('Semua')];

        foreach (StatusSurat::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }

    /**
     * Tab status hanya tampil di bilah alat kartu, tidak ditulis lagi di atas tabel.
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
     * Tombol Buat Surat, hanya untuk pengelola surat.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Buat Surat')];
    }
}
