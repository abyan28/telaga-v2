<?php

namespace App\Filament\Resources\Keuangan\Tagihan\Pages;

use App\Actions\Keuangan\BuatTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Tagihan;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar tagihan dengan tab status dan tombol Tambah Tagihan.
 */
class ManageTagihan extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = TagihanResource::class;

    /**
     * Tombol Tambah Tagihan (satuan). Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Tagihan')
                ->modalHeading('Tambah Tagihan')
                ->modalDescription('Tagihan untuk satu murid Aktif. Untuk satu kelas atau tingkat, pakai Tagihan Massal.')
                ->schema(TagihanResource::formulir())
                ->using(fn (array $data): Tagihan => JalankanAksi::coba(
                    fn () => app(BuatTagihan::class)->handle(JalankanAksi::pelaku(), $data),
                ))
                ->successNotificationTitle('Tagihan ditambahkan. Wali dikabari lewat notifikasi portal dan email.'),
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
     * Tab saringan: Semua, Tunggakan (lewat jatuh tempo dan belum lunas, yang paling lama di atas), lalu per status,
     * masing-masing dengan jumlahnya.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tab = [
            'semua' => Tab::make('Semua')->badge(Tagihan::query()->count()),
            'tunggakan' => Tab::make('Tunggakan')
                ->badge(Tagihan::query()->tunggakan()->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->scopes(['tunggakan'])),
        ];

        foreach (StatusTagihan::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())
                ->badge(Tagihan::query()->where('status', $status)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }
}
