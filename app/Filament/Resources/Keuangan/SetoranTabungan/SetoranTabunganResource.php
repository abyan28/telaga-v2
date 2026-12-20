<?php

namespace App\Filament\Resources\Keuangan\SetoranTabungan;

use App\Actions\Keuangan\BatalkanSetoran;
use App\Actions\Keuangan\PostingSetoran;
use App\Actions\Keuangan\SimpanSetoranKelas;
use App\Enums\Keuangan\CaraSetoran;
use App\Enums\Keuangan\StatusSetoran;
use App\Filament\Clusters\MenuTabungan;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Pages\Keuangan\CatatSetoranKelas;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Filament\Resources\Keuangan\SetoranTabungan\Pages\ManageSetoranTabungan;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\SetoranTabunganRincian;
use App\Models\Sistem\Akun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Setoran tabungan (spec 3.7): catatan setoran kelas dan setoran langsung, dengan aksi Posting untuk Bendahara
 * serta Ubah dan Batalkan untuk pencatat selama masih Dicatat. Wali kelas hanya melihat setoran kelasnya.
 */
class SetoranTabunganResource extends Resource
{
    protected static ?string $model = SetoranTabungan::class;

    protected static ?string $cluster = MenuTabungan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-coins';

    protected static ?string $modelLabel = 'setoran';

    protected static ?string $pluralModelLabel = 'Setoran';

    protected static ?string $navigationLabel = 'Setoran';

    protected static ?string $slug = 'setoran';

    protected static ?int $navigationSort = 2;

    /** Rumus kolom Kelas atau Cara untuk urut: nama kelas, atau kosong untuk setoran langsung. */
    private const RUMUS_KELAS = "COALESCE((SELECT k.nama FROM kelas k WHERE k.id = setoran_tabungan.kelas_id), '')";

    /**
     * Setoran dalam batas data akun, beserta jumlah anak dan total nominal.
     *
     * @return Builder<SetoranTabungan>
     */
    public static function getEloquentQuery(): Builder
    {
        $akun = Auth::user();

        return SetoranTabungan::query()
            ->when($akun instanceof Akun, fn (Builder $q) => $q->dapatDilihatOleh($akun), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->with(['kelas', 'dicatatOleh', 'rincian.murid'])
            ->withCount('rincian')
            ->withSum('rincian as total_dicatat', 'nominal_dicatat')
            ->withSum('rincian as total_diterima', 'nominal_diterima');
    }

    /**
     * Daftar setoran, terbaru di atas.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean paling lama di atas, status akhir menurut waktunya, Semua menurut waktu dibuat (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'dicatat' => ['created_at', 'asc'],
                    'diposting' => ['tanggal_diposting', 'desc'],
                    'dibatalkan' => ['dibatalkan_pada', 'desc'],
                ]))
                ->columns([
                    TextColumn::make('tanggal')->label('Tanggal')->date('d/m/Y')->sortable(),
                    TextColumn::make('kelas.nama')
                        ->label('Kelas atau Cara')
                        ->state(fn (SetoranTabungan $record): string => $record->cara === CaraSetoran::LewatWaliKelas
                            ? 'Kelas '.($record->kelas->nama ?? '-')
                            : 'Langsung · '.($record->rincian->first()?->murid->nama_lengkap ?? '-'))
                        ->weight('bold')
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_KELAS)),
                    TextColumn::make('rincian_count')->label('Jumlah Anak')->alignEnd()->sortable(),
                    TagihanResource::kolomRupiah('total_dicatat', 'Nominal Dicatat'),
                    TagihanResource::kolomRupiah('total_diterima', 'Nominal Diterima')->placeholder('-'),
                    TextColumn::make('dicatatOleh.nama')->label('Dicatat Oleh')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    UrutanTab::kolomWaktu('created_at', 'Dicatat'),
                    TextColumn::make('tanggal_diposting')->label('Diposting')->date('d/m/Y')->placeholder('-')->sortable()->toggleable(isToggledHiddenByDefault: true),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusSetoran $state): string => $state->label())
                        ->color(fn (StatusSetoran $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusSetoran::class)),
                ]),
            [
                self::aksiPosting(),
                self::aksiUbah(),
                self::aksiBatalkan(),
            ],
        ), Datatable::MODE_IKON, 'setoran-tabungan')
            ->emptyStateHeading('Belum ada setoran')
            ->emptyStateDescription('Wali kelas mencatat setoran di halaman Catat Setoran Kelas, lalu Bendahara menerimanya setelah menerima uangnya.');
    }

    /**
     * Jendela Posting: tanggal, akun kas, dan nominal diterima per anak (bawaan sama dengan yang dicatat).
     */
    private static function aksiPosting(): Action
    {
        return Action::make('posting')
            ->label('Terima Setoran')
            ->icon('lucide-check-check')
            ->color('success')
            ->visible(fn (SetoranTabungan $record): bool => Gate::allows('posting', $record))
            ->modalHeading(fn (SetoranTabungan $record): string => 'Terima '.ucfirst($record->label()))
            ->modalDescription('Ubah nominal diterima jika uang yang diterima berbeda dari catatan wali kelas, dan isi keterangannya. Nominal 0 berarti anak itu tidak menyetor.')
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel('Terima Setoran')
            ->schema([
                DatePicker::make('tanggal_diposting')->label('Tanggal Diterima')->native(false)->displayFormat('d/m/Y')->default(today())->maxDate(today())->required(),
                Select::make('akun_kas_id')->label('Akun Kas')->options(SaldoTabunganResource::pilihanAkun())->default(SaldoTabunganResource::akunBawaan())->required(),
                Repeater::make('rincian')
                    ->hiddenLabel()
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->table([
                        TableColumn::make('Nama Murid'),
                        TableColumn::make('Dicatat'),
                        TableColumn::make('Diterima'),
                        TableColumn::make('Keterangan'),
                    ])
                    ->schema([
                        Hidden::make('id'),
                        TextInput::make('nama')->hiddenLabel()->disabled()->dehydrated(false),
                        TextInput::make('dicatat')->hiddenLabel()->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->disabled()->dehydrated(false),
                        TextInput::make('nominal_diterima')->hiddenLabel()->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(0)->required(),
                        TextInput::make('keterangan')->hiddenLabel()->maxLength(255),
                    ]),
            ])
            ->fillForm(fn (SetoranTabungan $record): array => [
                'tanggal_diposting' => today()->toDateString(),
                'akun_kas_id' => SaldoTabunganResource::akunBawaan(),
                'rincian' => $record->rincian()->with('murid')->get()->sortBy(fn (SetoranTabunganRincian $r): string => (string) $r->murid?->nama_lengkap)
                    ->map(fn (SetoranTabunganRincian $r): array => ['id' => $r->id, 'nama' => $r->murid?->nama_lengkap, 'dicatat' => $r->nominal_dicatat, 'nominal_diterima' => $r->nominal_dicatat, 'keterangan' => null])
                    ->values()->all(),
            ])
            ->action(function (SetoranTabungan $record, array $data): void {
                JalankanAksi::coba(fn () => app(PostingSetoran::class)->handle(JalankanAksi::pelaku(), $record, $data));
                Notification::make()->success()->title('Setoran diterima.')->send();
            });
    }

    /**
     * Jendela Ubah untuk pencatat selama setoran masih Dicatat: tanggal dan nominal setiap anak di kelas itu.
     */
    private static function aksiUbah(): Action
    {
        return Action::make('ubah')
            ->label('Ubah')
            ->icon('lucide-pencil')
            ->visible(fn (SetoranTabungan $record): bool => Gate::allows('update', $record))
            ->modalHeading(fn (SetoranTabungan $record): string => 'Ubah '.ucfirst($record->label()))
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitActionLabel('Simpan')
            ->schema(CatatSetoranKelas::isianRincian())
            ->fillForm(fn (SetoranTabungan $record): array => [
                'tanggal' => $record->tanggal->toDateString(),
                'rincian' => CatatSetoranKelas::barisMurid($record->kelas_id, $record->tanggal, $record->rincian->pluck('nominal_dicatat', 'murid_id')->all()),
            ])
            ->action(function (SetoranTabungan $record, array $data): void {
                JalankanAksi::coba(fn () => app(SimpanSetoranKelas::class)->handle(JalankanAksi::pelaku(), $data, $record));
                Notification::make()->success()->title('Setoran diubah.')->send();
            });
    }

    /**
     * Jendela Batalkan dengan alasan. Setoran Diposting dibalik di kedua buku besar.
     */
    private static function aksiBatalkan(): Action
    {
        return Action::make('batalkan')
            ->label('Batalkan')
            ->icon('lucide-ban')
            ->color('danger')
            ->visible(fn (SetoranTabungan $record): bool => Gate::allows('batalkan', $record))
            ->modalHeading(fn (SetoranTabungan $record): string => 'Batalkan '.ucfirst($record->label()).'?')
            ->modalDescription(fn (SetoranTabungan $record): string => $record->status === StatusSetoran::Diposting
                ? 'Saldo setiap anak dan saldo akun kas dikurangi kembali. Ditolak jika saldo salah satu anak sudah terpakai.'
                : 'Setoran ini belum diterima, jadi saldo tidak berubah.')
            ->modalSubmitActionLabel('Batalkan Setoran')
            ->schema([Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->rows(2)])
            ->action(function (SetoranTabungan $record, array $data): void {
                JalankanAksi::coba(fn () => app(BatalkanSetoran::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                Notification::make()->success()->title('Setoran dibatalkan.')->send();
            });
    }

    /**
     * Hanya halaman daftar.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageSetoranTabungan::route('/'),
        ];
    }
}
