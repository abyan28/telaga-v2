<?php

namespace App\Filament\Resources\Keuangan\Pengembalian\Pages;

use App\Actions\Keuangan\CatatPengembalian;
use App\Enums\Keuangan\StatusPengembalian;
use App\Filament\Resources\Keuangan\Pengembalian\PengembalianResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Pengembalian;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar pengembalian dengan tab status dan tombol Catat Pengembalian.
 */
class ManagePengembalian extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PengembalianResource::class;

    /**
     * Tombol Catat Pengembalian. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat Pengembalian')
                ->icon('lucide-undo-2')
                ->modalHeading('Catat Pengembalian')
                ->modalDescription('Uang yang dikembalikan ke wali dari satu tagihan. Terbayar tagihan itu berkurang sebesar pengembaliannya.')
                ->schema(PengembalianResource::formulir())
                ->using(fn (array $data): Pengembalian => JalankanAksi::coba(fn () => app(CatatPengembalian::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Pengembalian dicatat.'),
        ];
    }

    /**
     * Isi halaman hanya tabel. Tab status tampil di bilah alat kartu tabel.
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
     * Tab saringan status: Semua, Sah, Dibatalkan.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tab = ['semua' => Tab::make('Semua')->badge(Pengembalian::query()->count())];

        foreach (StatusPengembalian::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())
                ->badge(Pengembalian::query()->where('status', $status)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }
}
