<?php

namespace App\Filament\Resources\Keuangan\Pengembalian\Pages;

use App\Actions\Keuangan\CatatPengembalian;
use App\Actions\Ppdb\KembalikanKelebihanPengunduran;
use App\Enums\Keuangan\StatusPengembalian;
use App\Filament\Resources\Keuangan\Pengembalian\PengembalianResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\Pengembalian;
use App\Models\Ppdb\Pendaftaran;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar pengembalian dengan tab status dan tombol Catat Pengembalian.
 */
class ManagePengembalian extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PengembalianResource::class;

    /**
     * Tombol Catat Pengembalian dan Kembalikan Kelebihan pengunduran diri (spec 4.5). Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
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
            Action::make('kembalikanKelebihan')
                ->label('Kembalikan Kelebihan')
                ->icon('lucide-hand-coins')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('pembayaran.pengembalian'))
                ->modalHeading('Kembalikan Kelebihan Pengunduran Diri')
                ->modalDescription('Kelebihan bayar anak yang mengundurkan diri dikembalikan sekaligus, diambil dari SPP, mutu pendidikan, baju seragam, lalu uang pangkal. Nominal tagihannya ikut turun.')
                ->modalIcon('lucide-hand-coins')
                ->schema([
                    Select::make('pendaftaran')
                        ->label('Anak')
                        ->options(fn (): array => KembalikanKelebihanPengunduran::pilihan())
                        ->required(),
                    ...array_values(array_filter(
                        PengembalianResource::formulir(),
                        fn ($isian): bool => in_array($isian->getName(), ['tanggal', 'akun_kas_id', 'penerima'], true),
                    )),
                ])
                ->modalSubmitActionLabel('Kembalikan')
                ->action(function (array $data): void {
                    $pendaftaran = Pendaftaran::query()->findOrFail((int) ($data['pendaftaran'] ?? 0));
                    $dibuat = JalankanAksi::coba(fn () => app(KembalikanKelebihanPengunduran::class)->handle(JalankanAksi::pelaku(), $pendaftaran, $data));
                    Notification::make()->success()->title('Kelebihan '.Rupiah::format((int) $dibuat->sum('jumlah')).' dikembalikan.')->send();
                }),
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
