<?php

namespace App\Filament\Resources\Ppdb\CalonMurid;

use App\Actions\Ppdb\BeriPengecualian;
use App\Actions\Ppdb\CabutPengecualian;
use App\Actions\Ppdb\CatatPengunduranDiri;
use App\Actions\Ppdb\JadikanAktif;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Filament\Clusters\MenuPpdb;
use App\Filament\Resources\Ppdb\CalonMurid\Pages\ManageCalonMurid;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\PeriksaPendaftaran;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\TabAsal;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Support\Ppdb\BiayaPenerimaan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Calon Murid (alur 5 NIS dan menjadi murid aktif; spec 4.5): anak yang diterima, dengan biaya penerimaan dan
 * syarat menjadi Aktif. Tombol Buat NIS, pengecualian satu per satu atau sekaligus, Jadikan Aktif, dan pengunduran
 * diri. Aturan ada di App\Actions\Ppdb dan App\Support\Ppdb\BiayaPenerimaan.
 */
class CalonMuridResource extends Resource
{
    protected static ?string $model = Pendaftaran::class;

    protected static ?string $cluster = MenuPpdb::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-user-round-check';

    protected static ?string $modelLabel = 'calon murid';

    protected static ?string $pluralModelLabel = 'Calon Murid';

    protected static ?string $navigationLabel = 'Calon Murid';

    protected static ?string $slug = 'calon';

    protected static ?int $navigationSort = 2;

    /** @var array<int, BiayaPenerimaan> Hitungan per pendaftaran selama satu permintaan. */
    private static array $hitungan = [];

    /**
     * Terbuka bagi pemegang `ppdb.lihat`, `ppdb.nis`, atau `ppdb.pengunduran_diri`.
     */
    public static function canViewAny(): bool
    {
        return Gate::any(['ppdb.lihat', 'ppdb.nis', 'ppdb.pengunduran_diri']);
    }

    /**
     * Pendaftaran Diterima yang punya data murid.
     *
     * @return Builder<Pendaftaran>
     */
    public static function getEloquentQuery(): Builder
    {
        return Pendaftaran::query()->where('pendaftaran.status', StatusPendaftaran::Diterima)->whereNotNull('pendaftaran.murid_id');
    }

    /**
     * Daftar Calon: nama, NIS, periode, jenis, tingkat, dasar, terbayar, persen, syarat, dan status murid.
     */
    public static function table(Table $table): Table
    {
        $tabel = Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama_lengkap')
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['murid', 'tingkat', 'periode.tahunAjaran']))
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Nama')->weight('bold')->searchable(['pendaftaran.nama_lengkap', 'pendaftaran.nomor'])->sortable(),
                    TextColumn::make('murid.nis')
                        ->label('NIS')
                        ->placeholder('-')
                        ->searchable()
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Murid::query()->whereColumn('murid.id', 'pendaftaran.murid_id')->select('murid.nis'))),
                    TextColumn::make('periode')
                        ->label('Periode')
                        ->state(fn (Pendaftaran $record): string => $record->periode->nama())
                        // Kolom pelengkap disembunyikan bawaan agar Status dan Aksi muat di 1366 px (temuan gerbang 4.7 T5).
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('periode_ppdb')
                            ->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'periode_ppdb.tahun_ajaran_id')
                            ->whereColumn('periode_ppdb.id', 'pendaftaran.periode_ppdb_id')
                            ->select('tahun_ajaran.tanggal_mulai'))),
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->formatStateUsing(fn (JenisPendaftaran $state): string => $state->label())
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(query: UrutKolom::menurutEnum('pendaftaran.jenis', JenisPendaftaran::class)),
                    TextColumn::make('tingkat.nama')
                        ->label('Tingkat')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Tingkat::query()->whereColumn('tingkat.id', 'pendaftaran.tingkat_id')->select('tingkat.urutan'))),
                    TextColumn::make('total_biaya_penerimaan')
                        ->label('Dasar')
                        ->formatStateUsing(fn (?int $state): string => Rupiah::format((int) $state))
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(),
                    TextColumn::make('terbayar')
                        ->label('Terbayar')
                        ->state(fn (Pendaftaran $record): string => Rupiah::format(self::hitungan($record)->terbayar()))
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(query: UrutKolom::menurutRumus(BiayaPenerimaan::sqlTerbayar())),
                    TextColumn::make('persen')
                        ->label('Persen')
                        ->state(fn (Pendaftaran $record): string => self::hitungan($record)->persen().'%')
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(query: UrutKolom::menurutRumus(BiayaPenerimaan::sqlTerbayar().' / NULLIF(pendaftaran.total_biaya_penerimaan, 0)')),
                    TextColumn::make('syarat')
                        ->label('Syarat')
                        ->badge()
                        ->state(fn (Pendaftaran $record): string => self::hitungan($record)->labelKelompok())
                        ->color(fn (Pendaftaran $record): string => match (self::hitungan($record)->kelompok()) {
                            BiayaPenerimaan::MEMENUHI => 'success',
                            BiayaPenerimaan::DIKECUALIKAN => 'info',
                            BiayaPenerimaan::SEBAGIAN => 'warning',
                            default => 'danger',
                        })
                        ->tooltip(fn (Pendaftaran $record): ?string => $record->alasan_pengecualian === null ? null : "Dispensasi: {$record->alasan_pengecualian}")
                        ->sortable(query: UrutKolom::menurutRumus(BiayaPenerimaan::sqlUrutKelompok())),
                    TextColumn::make('murid.status')
                        ->label('Status Murid')
                        ->badge()
                        ->formatStateUsing(fn (StatusMurid $state): string => $state->label())
                        ->color(fn (StatusMurid $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('murid')
                            ->whereColumn('murid.id', 'pendaftaran.murid_id')
                            ->selectRaw('FIELD(murid.status, '.implode(', ', array_map(fn (StatusMurid $s): string => "'{$s->value}'", StatusMurid::cases())).')'))),
                ])
                ->filters([
                    SelectFilter::make('periode_ppdb_id')
                        ->label('Periode')
                        ->options(fn (): array => PeriodePpdb::query()->with('tahunAjaran')->get()
                            ->sortByDesc(fn (PeriodePpdb $p): string => $p->tahunAjaran->tanggal_mulai->toDateString())
                            ->mapWithKeys(fn (PeriodePpdb $p): array => [$p->id => $p->nama()])
                            ->all())
                        ->default(fn (): ?int => PendaftaranResource::periodeTerbaru()),
                    SelectFilter::make('jenis')
                        ->label('Jenis')
                        ->options(collect(JenisPendaftaran::cases())->mapWithKeys(fn (JenisPendaftaran $j): array => [$j->value => $j->label()])->all()),
                ]),
            [
                self::aksiAlasan('beriPengecualian', 'Beri Dispensasi', 'lucide-badge-check', 'info')
                    ->visible(fn (Pendaftaran $record): bool => Gate::allows('ppdb.nis') && self::calon($record) && $record->dikecualikan_pada === null && ! self::hitungan($record)->memenuhiSyarat())
                    ->modalDescription('Calon ini boleh mendapat NIS dan menjadi Aktif walaupun syarat pembayaran belum terpenuhi. Alasan dicatat di log.')
                    ->action(fn (Pendaftaran $record, array $data) => self::jalankan(
                        fn () => app(BeriPengecualian::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null),
                        "{$record->nama_lengkap} diberi dispensasi.",
                    )),
                self::aksiAlasan('cabutPengecualian', 'Cabut Dispensasi', 'lucide-badge-x', 'gray')
                    ->visible(fn (Pendaftaran $record): bool => Gate::allows('ppdb.nis') && self::calon($record) && $record->dikecualikan_pada !== null)
                    ->modalDescription('Calon ini kembali harus memenuhi syarat pembayaran sebelum menjadi Aktif.')
                    ->action(fn (Pendaftaran $record, array $data) => self::jalankan(
                        fn () => app(CabutPengecualian::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null),
                        "Dispensasi {$record->nama_lengkap} dicabut.",
                    )),
                Action::make('jadikanAktif')
                    ->label('Jadikan Aktif')
                    ->icon('lucide-user-check')
                    ->color('success')
                    ->visible(fn (Pendaftaran $record): bool => Gate::allows('ppdb.nis') && self::calon($record)
                        && $record->periode->tahunAjaran->status === StatusTahunAjaran::Aktif && self::hitungan($record)->bolehAktif())
                    ->requiresConfirmation()
                    ->modalHeading(fn (Pendaftaran $record): string => "Jadikan {$record->nama_lengkap} Aktif?")
                    ->modalDescription('Murid mendapat NIS lanjutan bila belum punya, dan SPP mulai bulan pertama semester ini ditagihkan. Tempatkan muridnya di kelas setelah ini.')
                    ->modalSubmitActionLabel('Jadikan Aktif')
                    ->action(fn (Pendaftaran $record) => self::jalankan(
                        fn () => app(JadikanAktif::class)->handle(JalankanAksi::pelaku(), $record),
                        "{$record->nama_lengkap} menjadi murid Aktif.",
                    )),
                self::aksiAlasan('pengunduranDiri', 'Pengunduran Diri', 'lucide-user-x', 'danger')
                    ->visible(fn (Pendaftaran $record): bool => Gate::allows('ppdb.pengunduran_diri') && self::calon($record))
                    ->modalDescription(fn (Pendaftaran $record): string => PeriksaPendaftaran::penjelasanPengunduran($record))
                    ->action(fn (Pendaftaran $record, array $data) => self::jalankan(
                        fn () => app(CatatPengunduranDiri::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null),
                        'Pengunduran diri dicatat dan tagihan disesuaikan. Wali dikabari lewat email dan notifikasi portal.',
                    )),
                Action::make('periksa')
                    ->label('Periksa')
                    ->icon('lucide-scan-search')
                    ->url(fn (Pendaftaran $record, Table $table): string => TabAsal::tautan(PeriksaPendaftaran::getUrl(['record' => $record]), $table, 'calon')),
            ],
        ), Datatable::MODE_IKON, 'calon-murid')
            ->recordUrl(fn (Pendaftaran $record, Table $table): string => TabAsal::tautan(PeriksaPendaftaran::getUrl(['record' => $record]), $table, 'calon'))
            ->emptyStateHeading('Belum ada calon murid')
            ->emptyStateDescription('Anak tampil di sini setelah pendaftarannya Diterima.');

        return $tabel->pushToolbarActions([
            BulkAction::make('pengecualianMassal')
                ->label('Beri Dispensasi')
                ->icon('lucide-badge-check')
                ->visible(fn ($livewire): bool => Gate::allows('ppdb.nis') && ($livewire->activeTab ?? null) === 'sebagian')
                ->modalHeading('Beri Dispensasi ke Calon yang Dicentang?')
                ->modalDescription('Hanya Calon yang sudah membayar sebagian yang diberi dispensasi. Semuanya memakai satu alasan.')
                ->schema([
                    Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                ])
                ->modalSubmitActionLabel('Beri Dispensasi')
                ->deselectRecordsAfterCompletion()
                ->action(function (Collection $records, array $data): void {
                    $jumlah = JalankanAksi::coba(fn () => app(BeriPengecualian::class)->massal(JalankanAksi::pelaku(), $records->modelKeys(), $data['alasan'] ?? null));
                    Notification::make()->success()->title("{$jumlah} Calon diberi dispensasi.")->send();
                }),
        ]);
    }

    /**
     * Hitungan biaya penerimaan satu pendaftaran, disimpan selama permintaan agar tidak dihitung ulang per kolom.
     */
    public static function hitungan(Pendaftaran $pendaftaran): BiayaPenerimaan
    {
        return self::$hitungan[$pendaftaran->id] ??= BiayaPenerimaan::untuk($pendaftaran);
    }

    /**
     * Apakah murid pendaftaran ini masih Calon.
     */
    private static function calon(Pendaftaran $pendaftaran): bool
    {
        return $pendaftaran->murid?->status === StatusMurid::Calon;
    }

    /**
     * Aksi baris dengan satu isian alasan wajib.
     */
    private static function aksiAlasan(string $nama, string $label, string $ikon, string $warna): Action
    {
        return Action::make($nama)
            ->label($label)
            ->icon($ikon)
            ->color($warna)
            ->modalHeading(fn (Pendaftaran $record): string => "{$label} {$record->nama_lengkap}?")
            ->modalIcon($ikon)
            ->schema([
                Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->modalCancelActionLabel('Kembali')
            ->modalSubmitActionLabel($label);
    }

    /**
     * Menjalankan action, mengosongkan hitungan tersimpan, lalu menampilkan pesan berhasil.
     *
     * @param  \Closure(): mixed  $kerja
     */
    private static function jalankan(\Closure $kerja, string $pesan): void
    {
        JalankanAksi::coba($kerja);
        self::$hitungan = [];
        Notification::make()->success()->title($pesan)->send();
    }

    /**
     * Satu halaman daftar.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManageCalonMurid::route('/')];
    }
}
