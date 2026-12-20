<?php

namespace App\Filament\Resources\Keuangan\Tagihan;

use App\Actions\Keuangan\BatalkanTagihan;
use App\Actions\Keuangan\BeriKeringanan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\SifatTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Filament\Clusters\MenuTagihan;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\Tagihan\Pages\ManageTagihan;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Daftar Tagihan (alur 6): semua tagihan murid, tambah tagihan satuan, keringanan, dan pembatalan.
 * Pemegang `tagihan.lihat` hanya melihat. Semua aturan ada di App\Actions\Keuangan.
 */
class TagihanResource extends Resource
{
    protected static ?string $model = Tagihan::class;

    protected static ?string $cluster = MenuTagihan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-receipt-text';

    protected static ?string $modelLabel = 'tagihan';

    protected static ?string $pluralModelLabel = 'Tagihan';

    protected static ?string $navigationLabel = 'Daftar Tagihan';

    protected static ?string $slug = 'daftar-tagihan';

    protected static ?int $navigationSort = 1;

    /**
     * Isian tagihan satuan: murid Aktif, jenis, lalu bulan (jenis bulanan) atau nama dan jatuh tempo (jenis sekali).
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            self::pilihanMurid('murid_id', 'Murid')->required(),
            Select::make('jenis_tagihan_id')
                ->label('Jenis Tagihan')
                ->options(fn (): array => JenisTagihan::query()->dapatDitagih()->orderBy('id')->pluck('nama', 'id')->all())
                ->required()
                ->live()
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    $jenis = JenisTagihan::query()->find($state);
                    $set('nominal', $jenis?->nominal_bawaan);
                    $set('nama', $jenis?->nama);
                }),
            TextInput::make('bulan')
                ->label('Bulan')
                ->type('month')
                ->required()
                ->visible(fn (Get $get): bool => self::bulanan($get('jenis_tagihan_id')))
                ->helperText('Nama tagihan dan jatuh tempo (hari terakhir bulan itu) diisi otomatis.'),
            TextInput::make('nama')
                ->label('Nama Tagihan')
                ->required()
                ->maxLength(150)
                ->visible(fn (Get $get): bool => ! self::bulanan($get('jenis_tagihan_id')))
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('nominal')
                ->label('Nominal')
                ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                ->integer()
                ->minValue(1)
                ->required()
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            DatePicker::make('jatuh_tempo')
                ->label('Jatuh Tempo')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->required()
                ->visible(fn (Get $get): bool => ! self::bulanan($get('jenis_tagihan_id'))),
            TextInput::make('keterangan')
                ->label('Keterangan')
                ->maxLength(255)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Apakah jenis yang dipilih bersifat bulanan.
     */
    private static function bulanan(mixed $idJenis): bool
    {
        return JenisTagihan::query()->find($idJenis)?->sifat === SifatTagihan::Bulanan;
    }

    /**
     * Isian pilihan murid Aktif dengan pencarian nama atau NIS.
     */
    public static function pilihanMurid(string $nama, string $label, bool $multiple = false): Select
    {
        $labelMurid = fn (Murid $murid): string => $murid->nama_lengkap.($murid->nis ? " · NIS {$murid->nis}" : '');

        // Daftar 50 pertama tampil saat diklik, dan mengetik mencari seluruh data (ui-ux bagian 2).
        $cari = fn (string $search): array => Murid::query()
            ->where('status', StatusMurid::Aktif)
            ->where(fn (Builder $q) => $q->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nis', 'like', "{$search}%"))
            ->orderBy('nama_lengkap')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Murid $murid): array => [$murid->id => $labelMurid($murid)])
            ->all();

        return Select::make($nama)
            ->label($label)
            ->multiple($multiple)
            ->searchable()
            ->options(fn (): array => $cari(''))
            ->getSearchResultsUsing($cari)
            ->getOptionLabelUsing(fn (mixed $value): ?string => ($murid = Murid::query()->find($value)) ? $labelMurid($murid) : null)
            ->getOptionLabelsUsing(fn (array $values): array => Murid::query()->whereKey($values)->get()
                ->mapWithKeys(fn (Murid $murid): array => [$murid->id => $labelMurid($murid)])
                ->all());
    }

    /**
     * Kolom nominal rupiah dengan angka sama lebar.
     */
    public static function kolomRupiah(string $nama, string $label): TextColumn
    {
        return TextColumn::make($nama)
            ->label($label)
            ->formatStateUsing(fn (?int $state): string => Rupiah::format($state))
            ->extraAttributes(['class' => 'tabular-nums'])
            ->alignEnd()
            ->sortable();
    }

    /**
     * Daftar tagihan: murid, nama, jenis, nominal, terbayar, jatuh tempo, dan status. Dapat dicari lewat nama murid
     * dan nama tagihan, disaring per jenis, penagihan, dan tagihan massal.
     */
    public static function table(Table $table): Table
    {
        $namaMurid = UrutKolom::menurutSubkueri(fn () => DB::table('tagihan AS t')
            ->leftJoin('murid', 'murid.id', '=', 't.murid_id')
            ->leftJoin('pendaftaran', 'pendaftaran.id', '=', 't.pendaftaran_id')
            ->whereColumn('t.id', 'tagihan.id')
            ->selectRaw('COALESCE(murid.nama_lengkap, pendaftaran.nama_lengkap)'));

        return Datatable::pada(AksiBaris::pada(
            $table
                // Semua dan Belum Dibayar menurut waktu dibuat, Lunas menurut waktu lunas, Dibatalkan menurut waktu batal,
                // Sebagian menurut pembayaran Sah terakhir, Tunggakan menurut jatuh tempo terlama (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'tunggakan' => ['jatuh_tempo', 'asc'],
                    'sebagian' => [DB::raw("(SELECT MAX(p.sah_pada) FROM pembayaran_tagihan pt JOIN pembayaran p ON p.id = pt.pembayaran_id WHERE pt.tagihan_id = tagihan.id AND p.status = 'sah')"), 'desc'],
                    'lunas' => ['lunas_pada', 'desc'],
                    'dibatalkan' => ['dibatalkan_pada', 'desc'],
                ], $namaMurid))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['murid', 'pendaftaran', 'jenis'])->scopes('denganPunyaPembayaranSah'))
                ->columns([
                    TextColumn::make('anak')
                        ->label('Murid')
                        ->weight('bold')
                        ->state(fn (Tagihan $record): string => $record->namaAnak())
                        ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $q) => $q
                            ->whereHas('murid', fn (Builder $m) => $m->where('nama_lengkap', 'like', "%{$search}%"))
                            ->orWhereHas('pendaftaran', fn (Builder $p) => $p->where('nama_lengkap', 'like', "%{$search}%"))))
                        ->sortable(query: $namaMurid),
                    TextColumn::make('nama')->label('Tagihan')->description(fn (Tagihan $record): ?string => $record->keterangan)->searchable()->sortable(),
                    TextColumn::make('jenis.nama')->label('Jenis')->sortable(),
                    self::kolomRupiah('nominal', 'Nominal'),
                    self::kolomRupiah('terbayar', 'Terbayar'),
                    TextColumn::make('jatuh_tempo')
                        ->label('Jatuh Tempo')
                        ->date('d/m/Y')
                        ->color(fn (Tagihan $record): ?string => $record->hariLewat() > 0 ? 'danger' : null)
                        ->description(fn (Tagihan $record): ?string => $record->hariLewat() > 0 ? "lewat {$record->hariLewat()} hari" : null)
                        ->sortable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusTagihan $state): string => $state->label())
                        ->color(fn (StatusTagihan $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusTagihan::class)),
                    UrutanTab::kolomWaktu('created_at', 'Dibuat'),
                    UrutanTab::kolomWaktu('lunas_pada', 'Lunas'),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                ])
                ->filters([
                    SelectFilter::make('jenis_tagihan_id')->label('Jenis')->relationship('jenis', 'nama'),
                    SelectFilter::make('penagihan_id')->label('Tagihan Massal')->relationship('penagihan', 'nama')->searchable()->preload(),
                ]),
            [
                Action::make('keringanan')
                    ->label('Keringanan')
                    ->icon('lucide-badge-percent')
                    ->visible(fn (Tagihan $record): bool => Gate::allows('keringanan', $record))
                    ->modalHeading(fn (Tagihan $record): string => "Keringanan {$record->nama}")
                    ->modalDescription(fn (Tagihan $record): string => 'Nominal sekarang '.Rupiah::format($record->nominal).' untuk '.$record->namaAnak()
                        .($record->terbayar > 0 ? ', sudah dibayar '.Rupiah::format($record->terbayar) : '').'. Keringanan dicatat di log.')
                    ->schema([
                        TextInput::make('nominal')
                            ->label('Nominal Baru')
                            ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                            ->integer()
                            ->minValue(fn (?Tagihan $record): int => max(1, (int) $record?->terbayar))
                            ->maxValue(fn (?Tagihan $record): ?int => $record === null ? null : $record->nominal - 1)
                            ->helperText(fn (?Tagihan $record): string => $record !== null && $record->terbayar > 0
                                ? 'Harus lebih kecil dari nominal sekarang dan tidak di bawah yang sudah dibayar. Jika sama dengan yang sudah dibayar, tagihan menjadi Lunas.'
                                : 'Harus lebih kecil dari nominal sekarang, paling kecil Rp1.')
                            ->required()
                            ->extraInputAttributes(ValidasiPeramban::atribut()),
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    ])
                    ->modalSubmitActionLabel('Simpan Keringanan')
                    ->action(function (Tagihan $record, array $data): void {
                        JalankanAksi::coba(fn () => app(BeriKeringanan::class)->handle(JalankanAksi::pelaku(), $record, $data['nominal'] ?? null, $data['alasan'] ?? null));
                        Notification::make()->success()->title('Nominal tagihan diubah.')->send();
                    }),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('lucide-ban')
                    ->color('danger')
                    ->visible(fn (Tagihan $record): bool => Gate::allows('batalkan', $record))
                    ->modalHeading(fn (Tagihan $record): string => "Batalkan Tagihan {$record->nama}?")
                    ->modalDescription(fn (Tagihan $record): string => "Tagihan {$record->namaAnak()} tidak dihapus, tetapi berstatus Dibatalkan. Pembatalan tidak dapat diurungkan.")
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    ])
                    // "Batal" di samping "Batalkan Tagihan" mudah tertukar.
                    ->modalCancelActionLabel('Kembali')
                    ->modalSubmitActionLabel('Batalkan Tagihan')
                    ->action(function (Tagihan $record, array $data): void {
                        JalankanAksi::coba(fn () => app(BatalkanTagihan::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                        Notification::make()->success()->title('Tagihan dibatalkan.')->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'tagihan')
            ->emptyStateHeading('Belum ada tagihan')
            ->emptyStateDescription('Tagihan SPP dibuat otomatis setiap bulan. Tagihan lain dibuat lewat Tambah Tagihan atau Tagihan Massal.');
    }

    /**
     * Hanya halaman daftar. Tambah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageTagihan::route('/'),
        ];
    }
}
