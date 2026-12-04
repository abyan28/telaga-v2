<?php

namespace App\Filament\Resources\Keuangan\Pembayaran\Pages;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Keuangan\CatatPembayaranSebelumMulai;
use App\Enums\Keuangan\StatusPembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\PembayaranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Pembayaran;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar pembayaran dengan tab status, tombol Catat Pembayaran, dan Catat Sebelum Tanggal Mulai.
 */
class ManagePembayaran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PembayaranResource::class;

    /**
     * Tombol Catat Pembayaran (langsung Sah) dan Catat Sebelum Tanggal Mulai (spec 4.4). Tampilannya dipindah ke bilah
     * alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action|CreateAction>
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
            Action::make('catatSebelumMulai')
                ->label('Catat Sebelum Tanggal Mulai')
                ->icon('lucide-history')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('pembayaran.catat'))
                ->modalHeading('Catat Pembayaran Sebelum Tanggal Mulai')
                ->modalDescription('Untuk biaya pendaftaran dan cicilan anak peralihan yang sudah dibayar di luar sistem. Langsung Sah, tanpa nomor kuitansi karena wali sudah menerima kuitansi kertas, tidak dicatat di kas karena uangnya sudah termasuk saldo awal, dan wali tidak dikabari.')
                ->modalIcon('lucide-history')
                ->modalWidth(Width::FourExtraLarge)
                ->schema(PembayaranResource::formulirSebelumMulai())
                ->modalSubmitActionLabel('Catat')
                ->action(function (array $data): void {
                    JalankanAksi::coba(fn () => app(CatatPembayaranSebelumMulai::class)->handle(JalankanAksi::pelaku(), [
                        ...$data,
                        'pembagian' => PembayaranResource::pembagianDariIsian($data['pembagian'] ?? null),
                    ]));
                    Notification::make()->success()->title('Pembayaran sebelum tanggal mulai dicatat.')->send();
                }),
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
