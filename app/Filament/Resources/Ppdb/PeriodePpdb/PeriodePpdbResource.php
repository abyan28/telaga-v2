<?php

namespace App\Filament\Resources\Ppdb\PeriodePpdb;

use App\Actions\Ppdb\BukaPeriodePpdb;
use App\Actions\Ppdb\HapusPeriodePpdb;
use App\Actions\Ppdb\SimpanPeriodePpdb;
use App\Actions\Ppdb\TutupPeriodePpdb;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Filament\Clusters\MenuPpdb;
use App\Filament\Resources\Ppdb\PeriodePpdb\Pages\ManagePeriodePpdb;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Periode PPDB (alur 5, Periode PPDB; spec 4.1): daftar, tambah, ubah, Buka, Tutup, dan hapus periode.
 * Pemegang `ppdb.lihat` hanya melihat. Semua aturan ada di App\Actions\Ppdb.
 */
class PeriodePpdbResource extends Resource
{
    protected static ?string $model = PeriodePpdb::class;

    protected static ?string $cluster = MenuPpdb::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-range';

    protected static ?string $modelLabel = 'periode PPDB';

    protected static ?string $pluralModelLabel = 'Periode';

    protected static ?string $navigationLabel = 'Periode';

    protected static ?string $slug = 'periode';

    protected static ?int $navigationSort = 3;

    /**
     * Isian periode. Tahun tujuan terkunci setelah ada pendaftaran, dan dokumen wajib terkunci setelah ada formulir
     * yang dikirim. Kuncinya sama dengan yang dibaca SimpanPeriodePpdb.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        $tanggal = fn (string $kunci, string $label): DatePicker => DatePicker::make($kunci)
            ->label($label)
            ->native(false)
            ->displayFormat('d/m/Y');

        return [
            Select::make('tahun_ajaran_id')
                ->label('Tahun Ajaran Tujuan')
                ->options(fn (?PeriodePpdb $record): array => self::pilihanTahun($record))
                ->required()
                ->live()
                ->afterStateUpdated(function (mixed $state, Set $set): void {
                    $tahun = TahunAjaran::query()->find($state);
                    $set('jatuh_tempo_uang_pangkal', $tahun === null ? null : SimpanPeriodePpdb::jatuhTempoBawaan($tahun)->toDateString());
                })
                ->disabled(fn (?PeriodePpdb $record): bool => $record !== null && $record->pendaftaran()->exists())
                ->dehydrated()
                ->helperText('Tahun ajaran yang Disiapkan atau Aktif dan belum punya periode.'),
            $tanggal('tanggal_buka', 'Tanggal Buka')
                ->helperText('Hanya keterangan. Periode baru dibuka lewat tombol Buka.'),
            $tanggal('tanggal_tutup', 'Tanggal Tutup')
                ->afterOrEqual('tanggal_buka')
                ->validationMessages(['after_or_equal' => 'Tanggal tutup tidak boleh sebelum tanggal buka.'])
                ->helperText('Periode Dibuka tertutup otomatis setelah tanggal ini lewat.'),
            TextInput::make('kuota')
                ->label('Kuota')
                ->integer()
                ->minValue(1)
                ->maxValue(999)
                ->required()
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            $tanggal('jatuh_tempo_uang_pangkal', 'Jatuh Tempo Biaya Penerimaan')
                ->helperText('Bawaannya 31 Januari sebelum tahun ajaran tujuan dimulai.'),
            CheckboxList::make('dokumen_wajib')
                ->label('Dokumen Wajib')
                ->options(fn (?PeriodePpdb $record): array => self::pilihanDokumen($record))
                ->default(fn (): array => JenisDokumen::query()
                    ->whereIn('kode', array_map(fn (KodeJenisDokumen $kode): string => $kode->value, KodeJenisDokumen::cases()))
                    ->where('aktif', true)
                    ->orderBy('id')
                    ->pluck('id')
                    ->all())
                ->required()
                ->validationMessages(['required' => 'Pilih minimal satu dokumen wajib.'])
                ->disabled(fn (?PeriodePpdb $record): bool => $record?->dokumenTerkunci() ?? false)
                ->dehydrated()
                ->helperText(fn (?PeriodePpdb $record): ?string => ($record?->dokumenTerkunci() ?? false)
                    ? 'Terkunci karena sudah ada formulir yang dikirim.'
                    : null),
        ];
    }

    /**
     * Isian formulir dari periode yang sudah ada, untuk dialog Ubah.
     *
     * @return array<string, mixed>
     */
    public static function isian(PeriodePpdb $periode): array
    {
        return [
            'tahun_ajaran_id' => $periode->tahun_ajaran_id,
            'tanggal_buka' => $periode->tanggal_buka?->toDateString(),
            'tanggal_tutup' => $periode->tanggal_tutup?->toDateString(),
            'kuota' => $periode->kuota,
            'jatuh_tempo_uang_pangkal' => $periode->jatuh_tempo_uang_pangkal->toDateString(),
            'dokumen_wajib' => $periode->dokumenWajib()->pluck('jenis_dokumen.id')->all(),
        ];
    }

    /**
     * Daftar periode: terbaru di atas, dengan status, tanggal, kuota, kursi terisi, dan dokumen wajib.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc(self::subkueriMulaiTahun()))
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->with(['tahunAjaran', 'dokumenWajib'])
                    ->withCount(['pendaftaran as kursi_terisi' => fn (Builder $q) => (new Pendaftaran)->scopeMenahanKursi($q)]))
                ->columns([
                    TextColumn::make('tahunAjaran.nama')
                        ->label('Tahun Ajaran')
                        ->weight('bold')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => self::subkueriMulaiTahun())),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPeriodePpdb $state): string => $state->label())
                        ->color(fn (StatusPeriodePpdb $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('periode_ppdb.status', StatusPeriodePpdb::class)),
                    TextColumn::make('tanggal_buka')->label('Tanggal Buka')->date('d/m/Y')->placeholder('-')->sortable(),
                    TextColumn::make('tanggal_tutup')->label('Tanggal Tutup')->date('d/m/Y')->placeholder('-')->sortable(),
                    TextColumn::make('kuota')->label('Kuota')->numeric()->sortable(),
                    TextColumn::make('kursi_terisi')
                        ->label('Kursi Terisi')
                        ->state(fn (PeriodePpdb $periode): string => ($periode->kursi_terisi ?? 0).' dari '.$periode->kuota)
                        ->color(fn (PeriodePpdb $periode): ?string => ($periode->kursi_terisi ?? 0) >= $periode->kuota ? 'danger' : null)
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(['kursi_terisi']),
                    TextColumn::make('dokumen')
                        ->label('Dokumen Wajib')
                        // Satu dokumen per baris dan label jatuh tempo pendek, agar kolom Aksi muat di 1366 px (temuan gerbang 4.7 T5).
                        ->state(fn (PeriodePpdb $periode): array => $periode->dokumenWajib->pluck('nama')->all())
                        ->listWithLineBreaks()
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('periode_dokumen')
                            ->whereColumn('periode_dokumen.periode_ppdb_id', 'periode_ppdb.id')
                            ->selectRaw('COUNT(*)'))),
                    TextColumn::make('jatuh_tempo_uang_pangkal')
                        ->label('Jatuh Tempo')
                        ->tooltip('Jatuh tempo biaya penerimaan')
                        ->date('d/m/Y')
                        ->sortable(),
                ]),
            [
                Action::make('buka')
                    ->label(fn (?PeriodePpdb $record): string => $record?->status === StatusPeriodePpdb::Ditutup ? 'Buka Kembali' : 'Buka')
                    ->icon('lucide-door-open')
                    ->color('success')
                    ->visible(fn (PeriodePpdb $record): bool => Gate::allows('open', $record))
                    ->requiresConfirmation()
                    ->modalIcon('lucide-door-open')
                    ->modalHeading(fn (PeriodePpdb $record): string => ($record->status === StatusPeriodePpdb::Ditutup ? 'Buka Kembali ' : 'Buka ').$record->nama().'?')
                    ->modalDescription('Calon wali dapat mengirim formulir selama periode Dibuka. Hanya satu periode yang dapat Dibuka.')
                    ->modalSubmitActionLabel('Buka')
                    ->action(function (PeriodePpdb $record): void {
                        JalankanAksi::coba(fn () => app(BukaPeriodePpdb::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("{$record->nama()} Dibuka.")->send();
                    }),
                Action::make('tutup')
                    ->label('Tutup')
                    ->icon('lucide-door-closed')
                    ->color('warning')
                    ->visible(fn (PeriodePpdb $record): bool => Gate::allows('close', $record))
                    ->requiresConfirmation()
                    ->modalIcon('lucide-door-closed')
                    ->modalHeading(fn (PeriodePpdb $record): string => "Tutup {$record->nama()}?")
                    ->modalDescription(fn (PeriodePpdb $record): string => self::akibatTutup($record))
                    ->modalSubmitActionLabel('Tutup')
                    ->action(function (PeriodePpdb $record): void {
                        $ditolak = JalankanAksi::coba(fn () => app(TutupPeriodePpdb::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()
                            ->success()
                            ->title("{$record->nama()} Ditutup.")
                            ->body($ditolak > 0 ? "{$ditolak} pendaftaran daftar tunggu menjadi Ditolak." : null)
                            ->send();
                    }),
                EditAction::make()
                    ->visible(fn (PeriodePpdb $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (PeriodePpdb $record): string => "Ubah {$record->nama()}")
                    ->schema(self::formulir())
                    ->fillForm(fn (PeriodePpdb $record): array => self::isian($record))
                    ->using(fn (PeriodePpdb $record, array $data): PeriodePpdb => JalankanAksi::coba(
                        fn () => app(SimpanPeriodePpdb::class)->handle(JalankanAksi::pelaku(), $data, $record),
                    )),
                DeleteAction::make()
                    ->visible(fn (PeriodePpdb $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (PeriodePpdb $record): string => "Hapus {$record->nama()}?")
                    ->modalDescription('Hanya untuk periode yang salah dibuat dan belum punya pendaftaran. Penghapusan dicatat di log aktivitas.')
                    ->using(function (PeriodePpdb $record): bool {
                        JalankanAksi::coba(fn () => app(HapusPeriodePpdb::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada periode PPDB')
            ->emptyStateDescription('Tambahkan periode untuk tahun ajaran tujuan dengan tombol di kanan atas.');
    }

    /**
     * Isi dialog Tutup: nasib formulir baru dan pendaftaran daftar tunggu.
     */
    public static function akibatTutup(PeriodePpdb $periode): string
    {
        $tunggu = $periode->pendaftaran()->where('status', StatusPendaftaran::DaftarTunggu)->count();
        $teks = 'Formulir baru tidak dapat dikirim lagi. Pendaftaran yang sudah masuk tetap diproses.';

        return $tunggu === 0 ? $teks : $teks." {$tunggu} pendaftaran daftar tunggu akan menjadi Ditolak dengan alasan kuota penuh.";
    }

    /**
     * Pilihan tahun ajaran tujuan: Disiapkan atau Aktif dan belum punya periode, ditambah tahun periode yang diubah.
     *
     * @return array<int, string>
     */
    private static function pilihanTahun(?PeriodePpdb $periode): array
    {
        return TahunAjaran::query()
            ->where(fn (Builder $q) => $q
                ->whereIn('status', [StatusTahunAjaran::Disiapkan, StatusTahunAjaran::Aktif])
                ->whereDoesntHave('periodePpdb')
                ->when($periode !== null, fn (Builder $q) => $q->orWhere('id', $periode?->tahun_ajaran_id)))
            ->orderByDesc('tanggal_mulai')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * Pilihan dokumen wajib: jenis aktif, ditambah jenis nonaktif yang sudah dipakai periode yang diubah.
     *
     * @return array<int, string>
     */
    private static function pilihanDokumen(?PeriodePpdb $periode): array
    {
        $dipakai = $periode === null ? [] : $periode->dokumenWajib()->pluck('jenis_dokumen.id')->all();

        return JenisDokumen::query()
            ->where(fn (Builder $q) => $q->where('aktif', true)->orWhereIn('id', $dipakai))
            ->orderBy('id')
            ->get()
            ->mapWithKeys(fn (JenisDokumen $jenis): array => [$jenis->id => $jenis->aktif ? $jenis->nama : "{$jenis->nama} (nonaktif)"])
            ->all();
    }

    /**
     * Subkueri tanggal mulai tahun ajaran tujuan, untuk urutan periode.
     *
     * @return Builder<TahunAjaran>
     */
    private static function subkueriMulaiTahun(): Builder
    {
        return TahunAjaran::query()->whereColumn('tahun_ajaran.id', 'periode_ppdb.tahun_ajaran_id')->select('tahun_ajaran.tanggal_mulai');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePeriodePpdb::route('/'),
        ];
    }
}
