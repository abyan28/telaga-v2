<?php

namespace App\Filament\Resources\Keuangan\TransaksiKas;

use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisTransaksiKas;
use App\Filament\Clusters\MenuKas;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Catatan Kas (alur 7, Pencatatan kas): buku besar semua akun, Catat Uang Masuk, Catat Uang Keluar,
 * Pindah Dana, dan pembatalan catatan manual. Baris tidak pernah diubah atau dihapus.
 */
class TransaksiKasResource extends Resource
{
    protected static ?string $model = TransaksiKas::class;

    protected static ?string $cluster = MenuKas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-book-open';

    protected static ?string $modelLabel = 'catatan kas';

    protected static ?string $pluralModelLabel = 'Catatan Kas';

    protected static ?string $navigationLabel = 'Catatan Kas';

    protected static ?string $slug = 'catatan-kas';

    protected static ?int $navigationSort = 1;

    /** Rumus status: 1 berlaku, 2 dibatalkan, 3 pembalik. */
    private const RUMUS_STATUS = '(CASE WHEN transaksi_kas.membatalkan_id IS NOT NULL THEN 3 WHEN EXISTS (SELECT 1 FROM transaksi_kas p WHERE p.membatalkan_id = transaksi_kas.id) THEN 2 ELSE 1 END)';

    /** Rumus sumber: 1 manual, 2 pembayaran, 3 pengembalian, 4 tabungan. */
    private const RUMUS_SUMBER = '(CASE WHEN transaksi_kas.pembayaran_id IS NOT NULL THEN 2 WHEN transaksi_kas.pengembalian_id IS NOT NULL THEN 3 WHEN transaksi_kas.setoran_tabungan_id IS NOT NULL OR transaksi_kas.mutasi_tabungan_id IS NOT NULL THEN 4 ELSE 1 END)';

    /**
     * Pilihan akun kas aktif.
     *
     * @return array<int, string>
     */
    public static function pilihanAkun(): array
    {
        return AkunKas::query()->aktif()->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * Isian Catat Uang Masuk atau Catat Uang Keluar: kategori manual searah, tanpa kategori otomatis.
     *
     * @return array<int, mixed>
     */
    public static function formulirCatat(ArahKategori $arah): array
    {
        return [
            DatePicker::make('tanggal')
                ->label('Tanggal')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default(fn (): string => today()->toDateString())
                ->maxDate(fn (): string => today()->toDateString())
                ->required(),
            Select::make('akun_kas_id')->label('Akun Kas')->options(fn (): array => self::pilihanAkun())->required(),
            Select::make('kategori_kas_id')
                ->label('Kategori')
                ->options(fn (): array => KategoriKas::query()->manual()->where('arah', $arah)->orderBy('nama')->pluck('nama', 'id')->all())
                ->required()
                ->helperText('Kategori dari jenis tagihan dicatat otomatis lewat pembayaran, jadi tidak ada di sini.'),
            TextInput::make('nominal')->label('Nominal')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(1)->required()->extraInputAttributes(ValidasiPeramban::atribut()),
            Textarea::make('keterangan')->label('Keterangan')->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            FileUpload::make('nota')
                ->label('Foto Nota')
                ->helperText('Tidak wajib. JPG, PNG, WebP, atau PDF.')
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                ->maxSize(5120)
                ->storeFiles(false),
        ];
    }

    /**
     * Isian Pindah Dana: tanggal, akun asal, akun tujuan, nominal, keterangan.
     *
     * @return array<int, mixed>
     */
    public static function formulirPindah(): array
    {
        return [
            DatePicker::make('tanggal')
                ->label('Tanggal')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default(fn (): string => today()->toDateString())
                ->maxDate(fn (): string => today()->toDateString())
                ->required(),
            Select::make('akun_kas_id')->label('Dari Akun')->options(fn (): array => self::pilihanAkun())->required(),
            Select::make('akun_kas_tujuan_id')->label('Ke Akun')->options(fn (): array => self::pilihanAkun())->required()->different('akun_kas_id'),
            TextInput::make('nominal')->label('Nominal')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(1)->required()->extraInputAttributes(ValidasiPeramban::atribut()),
            Textarea::make('keterangan')->label('Keterangan')->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Sumber baris: Manual, Pembayaran (dengan nomor kuitansi), Pengembalian, atau Tabungan.
     */
    public static function sumber(TransaksiKas $baris): string
    {
        return match (true) {
            $baris->pembayaran_id !== null => trim('Pembayaran '.$baris->pembayaran?->nomor_kuitansi),
            $baris->pengembalian_id !== null => 'Pengembalian',
            $baris->setoran_tabungan_id !== null, $baris->mutasi_tabungan_id !== null => 'Tabungan',
            default => 'Manual',
        };
    }

    /**
     * Status baris: Pembalik, Dibatalkan, atau Berlaku.
     */
    public static function status(TransaksiKas $baris): string
    {
        return match (true) {
            $baris->adalahPembalik() => 'Koreksi',
            $baris->pembalik !== null => 'Dibatalkan',
            default => 'Berlaku',
        };
    }

    /**
     * Nominal di kolom Masuk atau Keluar, dengan tanda: + untuk uang masuk, − untuk uang keluar dan baris koreksi. Pindah dana
     * mengosongkan kedua kolom karena bukan uang masuk atau keluar (jumlahnya ada di keterangan).
     */
    private static function nominalKolom(TransaksiKas $baris, bool $masuk): ?string
    {
        if ($baris->jenis === JenisTransaksiKas::Pindah || ($baris->jenis->tanda() > 0) !== $masuk) {
            return null;
        }

        return ($baris->adalahPembalik() || ! $masuk ? '−' : '+').Rupiah::format($baris->nominal);
    }

    /**
     * Warna nominal: hijau untuk uang masuk, merah untuk uang keluar, abu-abu untuk titipan tabungan, dan kuning
     * untuk baris koreksi. Warna dipadukan dengan tanda + dan − supaya tidak bergantung pada warna saja. Titipan
     * tidak diberi warna Filament (abu-abu bawaannya kurang kontras), tetapi kelas `telaga-nominal-redam`.
     */
    private static function warnaNominal(TransaksiKas $baris): ?string
    {
        return match (true) {
            $baris->adalahPembalik() => 'warning',
            $baris->jenis === JenisTransaksiKas::Masuk => 'success',
            $baris->jenis === JenisTransaksiKas::Keluar => 'danger',
            default => null,
        };
    }

    /**
     * Kelas tambahan kolom nominal: titipan tabungan memakai abu-abu yang lolos kontras.
     *
     * @return array<string, string>
     */
    private static function atributNominal(TransaksiKas $baris): array
    {
        return ['class' => 'tabular-nums'.(self::warnaNominal($baris) === null ? ' telaga-nominal-redam' : '')];
    }

    /**
     * Warna lencana jenis: hijau masuk, merah keluar, biru pindah dana, abu-abu titipan.
     */
    private static function warnaJenis(JenisTransaksiKas $jenis): string
    {
        return match ($jenis) {
            JenisTransaksiKas::Masuk => 'success',
            JenisTransaksiKas::Keluar => 'danger',
            JenisTransaksiKas::Pindah => 'info',
            default => 'gray',
        };
    }

    /**
     * Ikon panah lencana jenis: turun-kiri untuk yang masuk, naik-kanan untuk yang keluar, dua arah untuk pindah dana.
     */
    private static function ikonJenis(JenisTransaksiKas $jenis): string
    {
        return match ($jenis) {
            JenisTransaksiKas::Masuk, JenisTransaksiKas::TitipanMasuk => 'lucide-arrow-down-left',
            JenisTransaksiKas::Keluar, JenisTransaksiKas::TitipanKeluar => 'lucide-arrow-up-right',
            JenisTransaksiKas::Pindah => 'lucide-arrow-left-right',
        };
    }

    /**
     * Baris kedua keterangan: untuk pindah dana, jumlahnya dan penegasan bahwa itu bukan uang masuk atau keluar.
     */
    private static function keteranganKedua(TransaksiKas $baris): ?string
    {
        return $baris->jenis === JenisTransaksiKas::Pindah
            ? Rupiah::format($baris->nominal).' · tidak dihitung masuk atau keluar'
            : null;
    }

    /**
     * Daftar catatan kas: tanggal, akun, jenis, kategori, keterangan, masuk, keluar, sumber, dan status.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                // Catatan terbaru di atas menurut waktu dicatat, supaya catatan bertanggal mundur tetap terlihat (Task 14.7).
                ->defaultSort(fn (Builder $query) => $query->orderByDesc('created_at')->orderByDesc('id'))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['akunKas', 'akunKasTujuan', 'kategori', 'pembayaran', 'pembalik']))
                // Catatan yang dibatalkan diredam supaya yang masih berlaku lebih mudah dibaca.
                ->recordClasses(fn (TransaksiKas $record): ?string => self::status($record) === 'Dibatalkan' ? 'opacity-85' : null)
                ->columns([
                    TextColumn::make('tanggal')->label('Tanggal')->date('d/m/Y')->sortable(),
                    TextColumn::make('akunKas.nama')
                        ->label('Akun')
                        ->wrap()
                        ->formatStateUsing(fn (TransaksiKas $record): string => $record->akunKasTujuan === null ? $record->akunKas->nama : "{$record->akunKas->nama} → {$record->akunKasTujuan->nama}")
                        ->sortable(),
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->badge()
                        ->icon(fn (JenisTransaksiKas $state): string => self::ikonJenis($state))
                        ->color(fn (JenisTransaksiKas $state): string => self::warnaJenis($state))
                        ->formatStateUsing(fn (JenisTransaksiKas $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('jenis', JenisTransaksiKas::class)),
                    TextColumn::make('kategori.nama')->label('Kategori')->placeholder('-')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    UrutanTab::kolomWaktu('created_at', 'Dicatat'),
                    TextColumn::make('keterangan')
                        ->label('Keterangan')
                        ->placeholder('-')
                        ->limit(30)
                        ->description(fn (TransaksiKas $record): ?string => self::keteranganKedua($record))
                        ->extraAttributes(fn (TransaksiKas $record): array => self::status($record) === 'Dibatalkan' ? ['class' => 'line-through'] : [])
                        ->tooltip(fn (TransaksiKas $record): ?string => $record->keterangan)
                        ->searchable()
                        ->sortable(),
                    TextColumn::make('masuk')
                        ->label('Masuk')
                        ->state(fn (TransaksiKas $record): ?string => self::nominalKolom($record, true))
                        ->placeholder('-')
                        ->weight('bold')
                        ->color(fn (TransaksiKas $record): ?string => self::warnaNominal($record))
                        ->alignEnd()
                        ->extraAttributes(fn (TransaksiKas $record): array => self::atributNominal($record))
                        ->sortable(query: UrutKolom::menurutRumus("(CASE WHEN transaksi_kas.jenis IN ('masuk', 'titipan_masuk') THEN transaksi_kas.nominal ELSE 0 END)")),
                    TextColumn::make('keluar')
                        ->label('Keluar')
                        ->state(fn (TransaksiKas $record): ?string => self::nominalKolom($record, false))
                        ->placeholder('-')
                        ->weight('bold')
                        ->color(fn (TransaksiKas $record): ?string => self::warnaNominal($record))
                        ->alignEnd()
                        ->extraAttributes(fn (TransaksiKas $record): array => self::atributNominal($record))
                        ->sortable(query: UrutKolom::menurutRumus("(CASE WHEN transaksi_kas.jenis IN ('masuk', 'titipan_masuk') THEN 0 ELSE transaksi_kas.nominal END)")),
                    TextColumn::make('sumber')
                        ->label('Sumber')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->state(fn (TransaksiKas $record): string => self::sumber($record))
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_SUMBER)),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        // Baris Berlaku tidak diberi lencana; lencana hanya untuk Dibatalkan dan Koreksi (keputusan 173).
                        ->state(fn (TransaksiKas $record): ?string => self::status($record) === 'Berlaku' ? null : self::status($record))
                        ->color(fn (?string $state): string => $state === 'Dibatalkan' ? 'gray' : 'warning')
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_STATUS)),
                ])
                ->filters([
                    SelectFilter::make('akun')
                        ->label('Akun')
                        ->options(fn (): array => AkunKas::query()->orderBy('nama')->pluck('nama', 'id')->all())
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                            : $query->where(fn (Builder $q) => $q->where('akun_kas_id', $data['value'])->orWhere('akun_kas_tujuan_id', $data['value']))),
                    SelectFilter::make('jenis')->label('Jenis')->options(JenisTransaksiKas::pilihan()),
                    SelectFilter::make('kategori_kas_id')->label('Kategori')->relationship('kategori', 'nama'),
                    SelectFilter::make('bulan')
                        ->label('Bulan')
                        ->options(fn (): array => self::pilihanBulan())
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                            : $query->whereBetween('tanggal', [
                                Carbon::parse($data['value'].'-01')->startOfMonth()->toDateString(),
                                Carbon::parse($data['value'].'-01')->endOfMonth()->toDateString(),
                            ])),
                ]),
            [
                Action::make('nota')
                    ->label('Nota')
                    ->icon('lucide-receipt')
                    ->visible(fn (TransaksiKas $record): bool => filled($record->nota))
                    ->url(fn (TransaksiKas $record): string => route('berkas', ['jenis' => 'nota-kas', 'id' => $record->id]))
                    ->openUrlInNewTab(),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('lucide-ban')
                    ->color('danger')
                    ->visible(fn (TransaksiKas $record): bool => Gate::allows('batalkan', $record))
                    ->modalHeading('Batalkan Catatan Kas?')
                    ->modalDescription(fn (TransaksiKas $record): string => 'Catatan '.Rupiah::format($record->nominal).' ini tidak dihapus, tetapi dibatalkan dengan membuat catatan koreksi. Tanggal koreksi mengikuti tanggal catatan semula, kecuali jika bulan tersebut sudah ditutup. Dalam hal itu, tanggal yang digunakan adalah hari ini.')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    ])
                    ->modalCancelActionLabel('Kembali')
                    ->modalSubmitActionLabel('Batalkan Catatan')
                    ->action(function (TransaksiKas $record, array $data): void {
                        JalankanAksi::coba(fn () => app(BatalkanTransaksiKas::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                        Notification::make()->success()->title('Catatan kas dibatalkan.')->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'catatan-kas')
            ->emptyStateHeading('Belum ada catatan kas')
            ->emptyStateDescription('Uang masuk dari pembayaran wali tercatat otomatis. Catatan lain ditambah lewat tombol di atas tabel.');
    }

    /**
     * Pilihan bulan yang punya catatan, terbaru lebih dulu.
     *
     * @return array<string, string>
     */
    public static function pilihanBulan(): array
    {
        return DB::table('transaksi_kas')
            ->selectRaw("DISTINCT DATE_FORMAT(tanggal, '%Y-%m') AS bulan")
            ->orderByDesc('bulan')
            ->pluck('bulan')
            ->mapWithKeys(fn (string $bulan): array => [$bulan => Carbon::parse("{$bulan}-01")->translatedFormat('F Y')])
            ->all();
    }

    /**
     * Hanya halaman daftar. Pencatatan memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageTransaksiKas::route('/'),
        ];
    }
}
