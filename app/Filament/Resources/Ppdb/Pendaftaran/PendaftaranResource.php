<?php

namespace App\Filament\Resources\Ppdb\Pendaftaran;

use App\Actions\Ppdb\TerimaPendaftaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Filament\Clusters\MenuPpdb;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\PeriksaPendaftaran;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\TabAsal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Support\Ekspor\DataLengkap\DataLengkapPendaftaran;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Pendaftaran (alur 5, Pemeriksaan dan penerimaan; spec 4.3): daftar pendaftaran dengan tab status, lalu halaman
 * Periksa untuk dokumen dan keputusan. Draf PPDB yang diisi wali sendiri tidak tampil. Aturan ada di App\Actions\Ppdb.
 */
class PendaftaranResource extends Resource
{
    protected static ?string $model = Pendaftaran::class;

    protected static ?string $cluster = MenuPpdb::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-clipboard-list';

    protected static ?string $modelLabel = 'pendaftaran';

    protected static ?string $pluralModelLabel = 'Pendaftaran';

    protected static ?string $navigationLabel = 'Pendaftaran';

    protected static ?string $slug = 'pendaftaran';

    protected static ?int $navigationSort = 1;

    /**
     * Pendaftaran yang tampil di panel staf: semua kecuali draf PPDB yang diisi wali sendiri. Draf yang dibuat sekolah
     * tampil (spec 4.4).
     *
     * @return Builder<Pendaftaran>
     */
    public static function getEloquentQuery(): Builder
    {
        return Pendaftaran::query()->where(fn (Builder $q) => $q
            ->where('status', '<>', StatusPendaftaran::Draf)
            ->orWhere(fn (Builder $draf) => (new Pendaftaran)->scopeDibuatSekolah($draf)));
    }

    /**
     * Ekspresi waktu terakhir pendaftaran mencapai sebuah status, dari riwayat status (urutan tab status akhir).
     */
    private static function waktuStatus(StatusPendaftaran $status): Expression
    {
        return DB::raw("(SELECT MAX(r.created_at) FROM riwayat_pendaftaran r WHERE r.pendaftaran_id = pendaftaran.id AND r.status_baru = '{$status->value}')");
    }

    /**
     * Daftar pendaftaran: nomor, nama anak (dengan tanda NIK ganda), jenis, tingkat, status, biaya pendaftaran,
     * dokumen yang Diterima, dan waktu kirim.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean dan Daftar Tunggu menurut waktu kirim terlama, status akhir menurut waktu status itu tercapai
                // (riwayat status), Belum Dikirim menurut waktu dibuat terlama, Semua menurut waktu dibuat terbaru (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'perlu_diperiksa' => ['dikirim_pada', 'asc'],
                    'menunggu_bayar' => ['dikirim_pada', 'asc'],
                    'perlu_perbaikan' => ['dikirim_pada', 'asc'],
                    'daftar_tunggu' => ['dikirim_pada', 'asc'],
                    'diterima' => [self::waktuStatus(StatusPendaftaran::Diterima), 'desc'],
                    'ditolak' => [self::waktuStatus(StatusPendaftaran::Ditolak), 'desc'],
                    'dibatalkan' => [self::waktuStatus(StatusPendaftaran::Dibatalkan), 'desc'],
                    'belum_dikirim' => ['created_at', 'asc'],
                ], fn (Builder $query): Builder => $query->orderBy('nama_lengkap')))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['tingkat', 'periode.dokumenWajib', 'dokumen']))
                ->columns([
                    TextColumn::make('nomor')->label('Nomor')->placeholder('-')->searchable()->sortable(),
                    TextColumn::make('nama_lengkap')
                        ->label('Nama Anak')
                        ->weight('bold')
                        ->icon(fn (Pendaftaran $record): ?string => self::nikGanda($record) === null ? null : 'lucide-triangle-alert')
                        ->iconColor('warning')
                        ->iconPosition('after')
                        ->tooltip(fn (Pendaftaran $record): ?string => self::nikGanda($record))
                        ->searchable(['nama_lengkap', 'nik'])
                        ->sortable(),
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->formatStateUsing(fn (JenisPendaftaran $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('pendaftaran.jenis', JenisPendaftaran::class)),
                    TextColumn::make('tingkat.nama')
                        ->label('Tingkat')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Tingkat::query()->whereColumn('tingkat.id', 'pendaftaran.tingkat_id')->select('tingkat.urutan'))),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPendaftaran $state): string => $state->label())
                        ->color(fn (StatusPendaftaran $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('pendaftaran.status', StatusPendaftaran::class)),
                    TextColumn::make('biaya')
                        ->label('Biaya Pendaftaran')
                        ->state(fn (Pendaftaran $record): ?string => $record->keadaanBiayaPendaftaran())
                        ->badge()
                        ->color(fn (?string $state): string => match ($state) {
                            'Lunas' => 'success',
                            'Menunggu verifikasi' => 'info',
                            'Lewat batas' => 'danger',
                            default => 'gray',
                        })
                        ->placeholder('-')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('tagihan')
                            ->join('jenis_tagihan', 'jenis_tagihan.id', '=', 'tagihan.jenis_tagihan_id')
                            ->whereColumn('tagihan.pendaftaran_id', 'pendaftaran.id')
                            ->where('jenis_tagihan.kode', KodeJenisTagihan::BiayaPendaftaran->value)
                            ->where('tagihan.status', '<>', StatusTagihan::Dibatalkan->value)
                            ->selectRaw('MAX(tagihan.terbayar)'))),
                    TextColumn::make('dokumen_diterima')
                        ->label('Dokumen')
                        ->state(fn (Pendaftaran $record): string => self::ringkasDokumen($record))
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('dokumen_pendaftaran')
                            ->whereColumn('dokumen_pendaftaran.pendaftaran_id', 'pendaftaran.id')
                            ->where('dokumen_pendaftaran.status', StatusDokumen::Diterima->value)
                            ->selectRaw('COUNT(*)'))),
                    TextColumn::make('dikirim_pada')->label('Dikirim')->date('d/m/Y')->placeholder('-')->sortable(),
                    UrutanTab::kolomWaktu('created_at', 'Dibuat'),
                ])
                ->filters([
                    SelectFilter::make('periode_ppdb_id')
                        ->label('Periode')
                        ->options(fn (): array => PeriodePpdb::query()->with('tahunAjaran')->get()
                            ->sortByDesc(fn (PeriodePpdb $p): string => $p->tahunAjaran->tanggal_mulai->toDateString())
                            ->mapWithKeys(fn (PeriodePpdb $p): array => [$p->id => $p->nama()])
                            ->all())
                        ->default(fn (): ?int => self::periodeTerbaru()),
                    SelectFilter::make('jenis')
                        ->label('Jenis')
                        ->options(collect(JenisPendaftaran::cases())->mapWithKeys(fn (JenisPendaftaran $j): array => [$j->value => $j->label()])->all()),
                    SelectFilter::make('tingkat_id')
                        ->label('Tingkat')
                        ->relationship('tingkat', 'nama'),
                    Filter::make('lewat_batas')
                        ->label('Lewat Batas Bayar')
                        ->query(fn (Builder $query): Builder => (new Pendaftaran)->scopeLewatBatasBayar($query)),
                ]),
            [
                Action::make('periksa')
                    ->label('Periksa')
                    ->icon('lucide-scan-search')
                    ->url(fn (Pendaftaran $record, Table $table): string => TabAsal::tautan(PeriksaPendaftaran::getUrl(['record' => $record]), $table)),
            ],
        ), Datatable::MODE_IKON, 'pendaftaran-ppdb', new DataLengkapPendaftaran)
            ->recordUrl(fn (Pendaftaran $record, Table $table): string => TabAsal::tautan(PeriksaPendaftaran::getUrl(['record' => $record]), $table))
            ->emptyStateHeading('Belum ada pendaftaran')
            ->emptyStateDescription('Pendaftaran tampil di sini setelah calon wali mengirim formulir, atau setelah sekolah membuatnya lewat Buat Pendaftaran.');
    }

    /**
     * Jumlah dokumen wajib yang Diterima, misalnya "2/3 diterima".
     */
    public static function ringkasDokumen(Pendaftaran $pendaftaran): string
    {
        $wajib = $pendaftaran->periode->dokumenWajib->pluck('id')->all();
        $diterima = $pendaftaran->dokumen
            ->filter(fn ($d): bool => $d->status === StatusDokumen::Diterima && in_array($d->jenis_dokumen_id, $wajib, false))
            ->count();

        return $diterima.'/'.count($wajib).' diterima';
    }

    /**
     * Peringatan NIK ganda: NIK sama dengan pendaftaran lain yang masih berjalan di periode yang sama, atau dengan murid
     * Calon atau Aktif. Null jika tidak ada.
     */
    public static function nikGanda(Pendaftaran $pendaftaran): ?string
    {
        if (blank($pendaftaran->nik) || in_array($pendaftaran->status, [StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan], true)) {
            return null;
        }

        $murid = TerimaPendaftaran::muridBerNikSama($pendaftaran);

        if ($murid !== null) {
            return "NIK sama dengan murid {$murid->nama_lengkap} ({$murid->status->label()}).";
        }

        $lain = Pendaftaran::query()
            ->where('periode_ppdb_id', $pendaftaran->periode_ppdb_id)
            ->where('nik', $pendaftaran->nik)
            ->whereKeyNot($pendaftaran->id)
            ->whereNotIn('status', [StatusPendaftaran::Draf, StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan])
            ->first();

        return $lain === null ? null : "NIK sama dengan pendaftaran {$lain->label()} di periode ini.";
    }

    /**
     * Periode dengan tahun ajaran tujuan terbaru, untuk saringan bawaan.
     */
    public static function periodeTerbaru(): ?int
    {
        return PeriodePpdb::query()
            ->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'periode_ppdb.tahun_ajaran_id')
            ->orderByDesc('tahun_ajaran.tanggal_mulai')
            ->value('periode_ppdb.id');
    }

    /**
     * Halaman daftar dan halaman Periksa.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePendaftaran::route('/'),
            'periksa' => PeriksaPendaftaran::route('/{record}'),
        ];
    }
}
