<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuLaporanKeuangan;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\RekapTunggakan as Rekap;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View as TampilanBlade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Rekap Tunggakan (alur 6 dan 7, spec 5.1): total tunggakan, rekap per kelas, dan daftar per murid dengan
 * rincian tagihannya. Hanya melihat; semua hitungan ada di App\Support\Keuangan\RekapTunggakan.
 */
class RekapTunggakan extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = MenuLaporanKeuangan::class;

    protected static ?string $title = 'Rekap Tunggakan';

    protected static ?string $navigationLabel = 'Rekap Tunggakan';

    protected static ?string $slug = 'rekap-tunggakan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-hourglass';

    protected static ?int $navigationSort = 1;

    /**
     * Terbuka untuk pemegang `laporan_keuangan.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('laporan_keuangan.lihat');
    }

    /**
     * Tombol unduh Excel dan PDF untuk pilihan yang sedang tampil (spec 5.3). Berkas dibuka di tab baru.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $alamat = fn (string $format): string => route('laporan-keuangan.unduh', ['jenis' => 'tunggakan', 'format' => $format] + array_filter(['kelas' => $this->tableFilters['kelas']['value'] ?? null], fn (mixed $n): bool => filled($n)));

        return [
            Action::make('unduhExcel')->label('Excel')->icon('lucide-file-spreadsheet')->color('gray')->url(fn (): string => $alamat('xlsx'), shouldOpenInNewTab: true),
            Action::make('unduhPdf')->label('PDF')->icon('lucide-file-text')->color('gray')->url(fn (): string => $alamat('pdf'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs();
    }

    /**
     * Isi halaman: ringkasan dan rekap per kelas, lalu tabel per murid.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.keuangan.rekap-tunggakan')->viewData(fn (): array => [
                'ringkasan' => (new Rekap)->ringkasan(),
                'perKelas' => (new Rekap)->perKelas(),
            ]),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * Daftar murid bertunggakan dengan total, jumlah tagihan, dan jatuh tempo tertua.
     */
    public function table(Table $table): Table
    {
        $rekap = new Rekap;
        $tanggal = $rekap->tanggal();
        $kelasHariIni = "COALESCE((SELECT k.nama FROM penempatan_kelas p JOIN kelas k ON k.id = p.kelas_id WHERE p.murid_id = murid.id AND p.tanggal_mulai <= ? AND (p.tanggal_selesai IS NULL OR p.tanggal_selesai >= ?) ORDER BY p.tanggal_mulai DESC LIMIT 1), '')";

        return Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => $rekap->kueriMurid())
                ->defaultSort('total_tunggakan', 'desc')
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kelas')
                        ->label('Kelas')
                        ->state(fn (Murid $record): string => $record->penempatanHariIni->kelas->nama ?? Rekap::TANPA_KELAS)
                        ->description(fn (Murid $record): ?string => $record->penempatanHariIni === null ? $record->status->label() : null)
                        ->sortable(query: UrutKolom::menurutRumus($kelasHariIni, [$tanggal, $tanggal])),
                    TextColumn::make('jumlah_tunggakan')
                        ->label('Jumlah Tagihan')
                        ->alignEnd()
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(query: UrutKolom::menurutRumus(Rekap::RUMUS_JUMLAH, [$tanggal])),
                    TextColumn::make('tunggakan_tertua')
                        ->label('Jatuh Tempo Tertua')
                        ->date('d/m/Y')
                        ->sortable(query: UrutKolom::menurutRumus(Rekap::RUMUS_TERTUA, [$tanggal])),
                    TextColumn::make('total_tunggakan')
                        ->label('Total Tunggakan')
                        ->formatStateUsing(fn (mixed $state): string => Rupiah::format((int) $state))
                        ->weight('bold')
                        ->alignEnd()
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(query: UrutKolom::menurutRumus(Rekap::RUMUS_TOTAL, [$tanggal])),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->options(fn (): array => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)->orderBy('nama')->pluck('nama', 'id')->all())
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->whereIn(
                            'murid.id',
                            PenempatanKelas::query()->berlakuPada(now())->where('kelas_id', $data['value'])->select('murid_id'),
                        )),
                ]),
            [$this->aksiRincian($rekap)],
        ), Datatable::MODE_IKON, 'rekap-tunggakan')
            ->emptyStateHeading('Tidak ada tunggakan')
            ->emptyStateDescription('Semua tagihan yang sudah jatuh tempo sudah lunas.');
    }

    /**
     * Jendela Rincian: tagihan bertunggakan satu murid dengan sisanya.
     */
    private function aksiRincian(Rekap $rekap): Action
    {
        return Action::make('rincian')
            ->label('Rincian')
            ->icon('lucide-list')
            ->color('gray')
            ->modalHeading(fn (Murid $record): string => "Tunggakan {$record->nama_lengkap}")
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalContent(fn (Murid $record): TampilanBlade => view('filament.keuangan.rincian-tunggakan', ['tagihan' => $rekap->tagihanMurid($record)]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }
}
