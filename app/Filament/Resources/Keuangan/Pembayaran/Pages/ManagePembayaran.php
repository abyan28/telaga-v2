<?php

namespace App\Filament\Resources\Keuangan\Pembayaran\Pages;

use App\Actions\Keuangan\CatatPembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\PembayaranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Pembayaran;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar pembayaran dengan tab status dan tombol Catat Pembayaran.
 */
class ManagePembayaran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PembayaranResource::class;

    /**
     * Tombol Catat Pembayaran (langsung Sah). Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Catat Pembayaran')
                ->icon('lucide-hand-coins')
                ->modalHeading('Catat Pembayaran')
                ->modalDescription('Untuk pembayaran tunai di sekolah atau transfer yang sudah terlihat di mutasi rekening. Pembayaran ini langsung Sah dan mendapat nomor kuitansi.')
                ->modalWidth(Width::FourExtraLarge)
                ->schema(PembayaranResource::formulir())
                ->using(fn (array $data): Pembayaran => JalankanAksi::coba(fn () => app(CatatPembayaran::class)->handle(JalankanAksi::pelaku(), [
                    ...$data,
                    'pembagian' => PembayaranResource::pembagianDariIsian($data['pembagian'] ?? null),
                ])))
                ->successNotificationTitle(fn (Pembayaran $record): string => "Pembayaran dicatat dengan kuitansi {$record->nomor_kuitansi}."),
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
     * Tab saringan status dengan jumlahnya: Semua, Menunggu Verifikasi, Sah, Ditolak, Dibatalkan.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $tab = ['semua' => Tab::make('Semua')->badge(Pembayaran::query()->count())];

        foreach (StatusPembayaran::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())
                ->badge(Pembayaran::query()->where('status', $status)->count())
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }
}
