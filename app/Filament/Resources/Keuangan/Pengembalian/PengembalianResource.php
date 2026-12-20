<?php

namespace App\Filament\Resources\Keuangan\Pengembalian;

use App\Actions\Keuangan\BatalkanPengembalian;
use App\Enums\Keuangan\StatusPengembalian;
use App\Enums\Keuangan\StatusTagihan;
use App\Filament\Clusters\MenuPembayaran;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\Pengembalian\Pages\ManagePengembalian;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pengembalian;
use App\Models\Keuangan\Tagihan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Pengembalian (alur 6, Koreksi dan pengembalian): uang yang dikembalikan ke wali dari satu tagihan,
 * Catat Pengembalian, dan pembatalannya.
 */
class PengembalianResource extends Resource
{
    protected static ?string $model = Pengembalian::class;

    protected static ?string $cluster = MenuPembayaran::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-undo-2';

    protected static ?string $modelLabel = 'pengembalian';

    protected static ?string $pluralModelLabel = 'Pengembalian';

    protected static ?string $navigationLabel = 'Pengembalian';

    protected static ?string $slug = 'pengembalian';

    protected static ?int $navigationSort = 2;

    /**
     * Isian Catat Pengembalian: tagihan yang sudah dibayar, jumlah, tanggal, akun kas, penerima, dan alasan.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Select::make('tagihan_id')
                ->label('Tagihan')
                ->required()
                ->searchable()
                ->options(fn (): array => self::cariTagihan(''))
                ->getSearchResultsUsing(fn (string $search): array => self::cariTagihan($search))
                ->getOptionLabelUsing(fn (mixed $value): ?string => ($t = Tagihan::query()->with(['murid', 'pendaftaran'])->find($value)) ? self::labelTagihan($t) : null)
                ->helperText('Cari nama tagihan atau nama murid. Hanya tagihan yang sudah ada pembayarannya.'),
            TextInput::make('jumlah')->label('Jumlah')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(1)->required()->extraInputAttributes(ValidasiPeramban::atribut()),
            DatePicker::make('tanggal')
                ->label('Tanggal')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default(fn (): string => today()->toDateString())
                ->maxDate(fn (): string => today()->toDateString())
                ->required(),
            Select::make('akun_kas_id')
                ->label('Akun Kas')
                ->options(fn (): array => AkunKas::query()->aktif()->orderBy('nama')->get()->mapWithKeys(fn (AkunKas $a): array => [$a->id => $a->labelPilihan()])->all())
                ->required()
                ->helperText('Akun tempat uang dikeluarkan.'),
            TextInput::make('penerima')->label('Penerima')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Daftar pengembalian: tanggal, murid, tagihan, jumlah, akun kas, penerima, alasan, dan status.
     */
    public static function table(Table $table): Table
    {
        $namaAnak = UrutKolom::menurutSubkueri(fn () => DB::table('tagihan')
            ->leftJoin('murid', 'murid.id', '=', 'tagihan.murid_id')
            ->leftJoin('pendaftaran', 'pendaftaran.id', '=', 'tagihan.pendaftaran_id')
            ->whereColumn('tagihan.id', 'pengembalian.tagihan_id')
            ->selectRaw('COALESCE(murid.nama_lengkap, pendaftaran.nama_lengkap)'));

        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean paling lama di atas, status akhir menurut waktunya, Semua menurut waktu dibuat (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'sah' => ['created_at', 'desc'],
                    'dibatalkan' => ['dibatalkan_pada', 'desc'],
                ], $namaAnak))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['tagihan.murid', 'tagihan.pendaftaran', 'akunKas']))
                ->columns([
                    TextColumn::make('tanggal')->label('Tanggal')->date('d/m/Y')->sortable(),
                    TextColumn::make('anak')
                        ->label('Murid')
                        ->weight('bold')
                        ->state(fn (Pengembalian $record): string => $record->tagihan->namaAnak())
                        ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('tagihan', fn (Builder $t) => $t
                            ->whereHas('murid', fn (Builder $m) => $m->where('nama_lengkap', 'like', "%{$search}%"))
                            ->orWhereHas('pendaftaran', fn (Builder $p) => $p->where('nama_lengkap', 'like', "%{$search}%"))))
                        ->sortable(query: $namaAnak),
                    TextColumn::make('tagihan.nama')->label('Tagihan')->sortable(),
                    TagihanResource::kolomRupiah('jumlah', 'Jumlah'),
                    // Kolom pelengkap disembunyikan bawaan agar Status dan Aksi muat di 1366 px (temuan gerbang 4.7 T5).
                    TextColumn::make('akunKas.nama')->label('Akun Kas')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    TextColumn::make('penerima')->label('Penerima')->toggleable(isToggledHiddenByDefault: true)->searchable()->sortable(),
                    UrutanTab::kolomWaktu('created_at', 'Dicatat'),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                    TextColumn::make('alasan')->label('Alasan')->limit(40)->tooltip(fn (Pengembalian $record): string => $record->alasan)->sortable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPengembalian $state): string => $state->label())
                        ->color(fn (StatusPengembalian $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusPengembalian::class)),
                ]),
            [
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('lucide-ban')
                    ->color('danger')
                    ->visible(fn (Pengembalian $record): bool => Gate::allows('batalkan', $record))
                    ->modalHeading('Batalkan Pengembalian?')
                    ->modalDescription(fn (Pengembalian $record): string => 'Pengembalian '.Rupiah::format($record->jumlah).' tidak dihapus, tetapi berstatus Dibatalkan, dan terbayar tagihannya bertambah lagi.')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    ])
                    ->modalCancelActionLabel('Kembali')
                    ->modalSubmitActionLabel('Batalkan Pengembalian')
                    ->action(function (Pengembalian $record, array $data): void {
                        JalankanAksi::coba(fn () => app(BatalkanPengembalian::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                        Notification::make()->success()->title('Pengembalian dibatalkan.')->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'pengembalian')
            ->emptyStateHeading('Belum ada pengembalian')
            ->emptyStateDescription('Pengembalian uang, misalnya untuk Calon yang mundur, dicatat lewat Catat Pengembalian.');
    }

    /**
     * Hanya halaman daftar. Tambah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePengembalian::route('/'),
        ];
    }

    /**
     * Tagihan yang sudah ada pembayarannya, paling banyak 50, menurut nama tagihan atau nama anak.
     *
     * @return array<int, string>
     */
    private static function cariTagihan(string $search): array
    {
        return Tagihan::query()
            ->with(['murid', 'pendaftaran'])
            ->where('terbayar', '>', 0)
            ->where('status', '<>', StatusTagihan::Dibatalkan)
            ->where(fn (Builder $q) => $q->where('nama', 'like', "%{$search}%")->orWhereHas('murid', fn (Builder $m) => $m->where('nama_lengkap', 'like', "%{$search}%"))->orWhereHas('pendaftaran', fn (Builder $m) => $m->where('nama_lengkap', 'like', "%{$search}%")))
            ->orderByDesc('jatuh_tempo')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Tagihan $t): array => [$t->id => self::labelTagihan($t)])
            ->all();
    }

    /**
     * Label pilihan tagihan: nama tagihan, nama anak, dan yang sudah terbayar.
     */
    private static function labelTagihan(Tagihan $t): string
    {
        return "{$t->nama} · {$t->namaAnak()} · terbayar ".Rupiah::format($t->terbayar);
    }
}
