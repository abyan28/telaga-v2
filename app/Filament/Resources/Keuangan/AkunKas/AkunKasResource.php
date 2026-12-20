<?php

namespace App\Filament\Resources\Keuangan\AkunKas;

use App\Actions\Keuangan\AturAktifAkunKas;
use App\Actions\Keuangan\HapusAkunKas;
use App\Actions\Keuangan\SimpanAkunKas;
use App\Enums\Keuangan\JenisAkunKas;
use App\Filament\Clusters\MenuKas;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\PilihanBank;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Keuangan\AkunKas;
use App\Support\Keuangan\BukuKas;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Akun Kas (alur 7, Akun kas): daftar akun dengan saldo terkini, tambah, ubah, aktif/nonaktif, dan hapus.
 * Semua aturan ada di App\Actions\Keuangan.
 */
class AkunKasResource extends Resource
{
    protected static ?string $model = AkunKas::class;

    protected static ?string $cluster = MenuKas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-wallet-cards';

    protected static ?string $modelLabel = 'akun kas';

    protected static ?string $pluralModelLabel = 'Akun Kas';

    protected static ?string $navigationLabel = 'Akun Kas';

    protected static ?string $slug = 'akun-kas';

    protected static ?int $navigationSort = 2;

    /**
     * Isian akun kas. Isian bank tampil untuk akun bank. Saldo awal, tanggalnya, dan jenis terkunci setelah akun
     * dipakai.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        $terkunci = fn (?AkunKas $record): bool => $record !== null && SimpanAkunKas::sudahDipakai($record);
        $bank = fn (Get $get): bool => $get('jenis') === JenisAkunKas::Bank->value;

        return [
            TextInput::make('nama')->label('Nama')->required()->maxLength(100)->placeholder('Misalnya Kas Tunai')->extraInputAttributes(ValidasiPeramban::atribut()),
            Radio::make('jenis')
                ->label('Jenis')
                ->options(JenisAkunKas::pilihan())
                ->default(JenisAkunKas::Tunai->value)
                ->inline()
                ->required()
                ->live()
                ->disabled($terkunci)
                ->dehydrated(),
            ...PilihanBank::isian('nama_bank', 'Nama Bank', wajib: $bank, tampil: $bank),
            TextInput::make('nomor_rekening')->label('Nomor Rekening')->inputMode('numeric')->regex('/^[0-9]+$/')->validationMessages(['regex' => 'Nomor rekening hanya berisi angka.'])->maxLength(30)->required($bank)->visible($bank)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('atas_nama')->label('Atas Nama')->maxLength(100)->required($bank)->visible($bank)->extraInputAttributes(ValidasiPeramban::atribut()),
            Toggle::make('tampil_ke_wali')
                ->label('Tampil ke Wali')
                ->helperText('Menjadi pilihan rekening tujuan saat wali mengunggah bukti transfer.')
                ->visible($bank),
            TextInput::make('saldo_awal')
                ->label('Saldo Awal')
                ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                ->integer()
                ->minValue(0)
                ->default(0)
                ->required()
                ->disabled($terkunci)
                ->dehydrated()
                ->helperText('Uang yang benar-benar ada pada tanggal saldo awal, termasuk uang tabungan di dalamnya.')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            // Akun pertama (atau akun paling awal) memilih bulan mulai pembukuan; akun berikutnya memilih tanggal dari
            // tanggal mulai sampai hari ini (Task 14.10, catatan 179).
            Select::make('tanggal_saldo_awal')
                ->label('Bulan Mulai Pembukuan')
                ->options(fn (?AkunKas $record): array => self::pilihanBulanMulai($record))
                ->formatStateUsing(fn (mixed $state): ?string => filled($state) ? Carbon::parse($state)->toDateString() : null)
                ->required()
                ->visible(fn (?AkunKas $record): bool => self::akunPertama($record))
                ->disabled($terkunci)
                ->dehydrated()
                ->helperText('Saldo awal dihitung per tanggal 1 bulan ini. Tanggal ini menjadi tanggal mulai pembukuan untuk semua akun.'),
            DatePicker::make('tanggal_saldo_awal')
                ->label('Tanggal Saldo Awal')
                ->default(fn (): string => today()->toDateString())
                ->minDate(fn (): ?Carbon => app(BukuKas::class)->tanggalMulai())
                ->maxDate(today())
                ->required()
                ->visible(fn (?AkunKas $record): bool => ! self::akunPertama($record))
                ->disabled($terkunci)
                ->dehydrated(),
        ];
    }

    /**
     * Apakah akun ini yang menentukan tanggal mulai pembukuan: akun baru saat belum ada akun, atau akun yang tanggalnya
     * paling awal (juga bila satu-satunya).
     */
    public static function akunPertama(?AkunKas $record): bool
    {
        if ($record === null) {
            return ! AkunKas::query()->exists();
        }

        $lain = AkunKas::query()->whereKeyNot($record->id)->min('tanggal_saldo_awal');

        return $lain === null || $record->tanggal_saldo_awal->lte(Carbon::parse($lain));
    }

    /**
     * Pilihan bulan mulai pembukuan: tanggal 1 dari tiga tahun terakhir sampai satu tahun ke depan, tidak melewati akun
     * lain yang lebih lambat. Bulan akun yang sedang diubah selalu ada.
     *
     * @return array<string, string>
     */
    public static function pilihanBulanMulai(?AkunKas $record): array
    {
        $lain = AkunKas::query()->when($record !== null, fn (Builder $q) => $q->whereKeyNot($record->id))->min('tanggal_saldo_awal');
        $akhir = $lain === null ? today()->startOfMonth()->addYear() : Carbon::parse($lain)->startOfMonth();
        $pilihan = [];

        for ($bulan = today()->startOfMonth()->subYears(3); $bulan->lte($akhir); $bulan = $bulan->copy()->addMonth()) {
            $pilihan[$bulan->toDateString()] = $bulan->translatedFormat('F Y');
        }

        if ($record !== null) {
            $pilihan[$record->tanggal_saldo_awal->toDateString()] ??= $record->tanggal_saldo_awal->translatedFormat('F Y');
        }

        return $pilihan;
    }

    /**
     * Daftar akun kas. Barisnya sedikit, jadi bilah alat hanya tombol tambah.
     */
    public static function table(Table $table): Table
    {
        $saldo = 'akun_kas.saldo_awal + '.BukuKas::rumusMutasi();

        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->modifyQueryUsing(fn (Builder $query) => $query->select('akun_kas.*')->selectRaw("({$saldo}) AS saldo_kini"))
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->sortable(),
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->formatStateUsing(fn (JenisAkunKas $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('jenis', JenisAkunKas::class)),
                    TextColumn::make('nomor_rekening')
                        ->label('Bank dan Rekening')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->state(fn (AkunKas $record): ?string => $record->jenis === JenisAkunKas::Bank ? "{$record->nama_bank} {$record->nomor_rekening} a.n. {$record->atas_nama}" : null)
                        ->placeholder('-')
                        ->sortable(query: UrutKolom::menurutRumus("CONCAT(COALESCE(akun_kas.nama_bank, ''), ' ', COALESCE(akun_kas.nomor_rekening, ''))")),
                    TextColumn::make('tampil_ke_wali')
                        ->label('Tampil ke Wali')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Ya' : 'Tidak')
                        ->sortable(),
                    TagihanResource::kolomRupiah('saldo_awal', 'Saldo Awal'),
                    TextColumn::make('tanggal_saldo_awal')->label('Per Tanggal')->date('d/m/Y')->sortable(),
                    TextColumn::make('saldo_kini')
                        ->label('Saldo')
                        ->formatStateUsing(fn (mixed $state): string => Rupiah::format((int) $state))
                        ->weight('bold')
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus("({$saldo})")),
                    TextColumn::make('aktif')
                        ->label('Keadaan')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                        ->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (AkunKas $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (AkunKas $record): string => "Ubah Akun Kas {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (AkunKas $record): array => [
                        'nama' => $record->nama,
                        'jenis' => $record->jenis->value,
                        'nama_bank' => $record->nama_bank,
                        'nomor_rekening' => $record->nomor_rekening,
                        'atas_nama' => $record->atas_nama,
                        'tampil_ke_wali' => $record->tampil_ke_wali,
                        'saldo_awal' => $record->saldo_awal,
                        'tanggal_saldo_awal' => $record->tanggal_saldo_awal->toDateString(),
                    ])
                    ->using(fn (AkunKas $record, array $data): AkunKas => JalankanAksi::coba(
                        fn () => app(SimpanAkunKas::class)->handle(JalankanAksi::pelaku(), $data, $record),
                    )),
                Action::make('aturAktif')
                    ->label(fn (?AkunKas $record): string => ($record->aktif ?? true) ? 'Nonaktifkan' : 'Aktifkan Kembali')
                    ->icon(fn (?AkunKas $record): string => ($record->aktif ?? true) ? 'lucide-circle-pause' : 'lucide-circle-play')
                    ->color(fn (?AkunKas $record): string => ($record->aktif ?? true) ? 'warning' : 'success')
                    ->visible(fn (AkunKas $record): bool => Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (AkunKas $record): string => ($record->aktif ? 'Nonaktifkan' : 'Aktifkan Kembali')." Akun {$record->nama}?")
                    ->modalDescription(fn (AkunKas $record): string => $record->aktif
                        ? 'Hanya akun bersaldo nol yang dapat dinonaktifkan. Akun nonaktif tidak dapat dipilih untuk catatan baru.'
                        : 'Akun ini dapat dipilih lagi untuk catatan baru.')
                    ->action(function (AkunKas $record): void {
                        JalankanAksi::coba(fn () => app(AturAktifAkunKas::class)->handle(JalankanAksi::pelaku(), $record, ! $record->aktif));
                        Notification::make()->success()->title($record->fresh()?->aktif ? 'Akun kas diaktifkan kembali.' : 'Akun kas dinonaktifkan.')->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (AkunKas $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (AkunKas $record): string => "Hapus Akun Kas {$record->nama}?")
                    ->modalDescription('Hanya untuk akun yang belum pernah dipakai. Penghapusan dicatat di log aktivitas.')
                    ->using(function (AkunKas $record): bool {
                        JalankanAksi::coba(fn () => app(HapusAkunKas::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada akun kas')
            ->emptyStateDescription('Buat kas tunai dan rekening sekolah dengan saldo awal per tanggal mulai pembukuan.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageAkunKas::route('/'),
        ];
    }
}
