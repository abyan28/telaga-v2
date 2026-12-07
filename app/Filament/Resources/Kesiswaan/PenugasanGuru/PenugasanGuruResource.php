<?php

namespace App\Filament\Resources\Kesiswaan\PenugasanGuru;

use App\Actions\Kesiswaan\HapusPenugasanGuru;
use App\Actions\Kesiswaan\SimpanPenugasanGuru;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Clusters\TahunAjaranDanKelas;
use App\Filament\Resources\Kesiswaan\PenugasanGuru\Pages\ManagePenugasanGuru;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Penugasan guru (alur 4): wali kelas dan guru pendamping per kelas, lengkap dengan tanggal mulai dan selesai.
 * Pemegang izin akademik.lihat hanya melihat. Semua aturan ada di App\Actions\Kesiswaan.
 */
class PenugasanGuruResource extends Resource
{
    protected static ?string $model = PenugasanGuru::class;

    protected static ?string $cluster = TahunAjaranDanKelas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-user-check';

    protected static ?string $modelLabel = 'penugasan guru';

    protected static ?string $pluralModelLabel = 'Penugasan Guru';

    protected static ?string $navigationLabel = 'Penugasan Guru';

    protected static ?string $slug = 'penugasan-guru';

    protected static ?int $navigationSort = 3;

    /**
     * Isian penugasan: kelas (terkunci setelah dibuat), guru, jenis, dan tanggal.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Select::make('kelas_id')
                ->label('Kelas')
                ->options(fn (): array => Kelas::query()
                    ->with('tahunAjaran')
                    ->whereHas('tahunAjaran', fn (Builder $q) => $q->where('status', '!=', StatusTahunAjaran::Selesai))
                    ->orderBy('nama')
                    ->get()
                    ->mapWithKeys(fn (Kelas $kelas): array => [$kelas->id => "{$kelas->nama} ({$kelas->tahunAjaran->nama})"])
                    ->all())
                ->searchable()
                ->required()
                ->disabled(fn (?PenugasanGuru $record): bool => $record !== null)
                ->dehydrated(),
            Select::make('akun_id')
                ->label('Guru')
                ->options(fn (): array => Akun::query()
                    ->where('status', Akun::STATUS_AKTIF)
                    ->whereHas('peran', fn (Builder $q) => $q->where('kode', PeranBawaan::Guru->value))
                    ->orderBy('nama')
                    ->pluck('nama', 'id')
                    ->all())
                ->searchable()
                ->required(),
            Select::make('jenis')
                ->label('Jenis Penugasan')
                ->options(collect(JenisPenugasan::cases())->mapWithKeys(fn (JenisPenugasan $jenis) => [$jenis->value => $jenis->label()])->all())
                ->default(JenisPenugasan::WaliKelas->value)
                ->required()
                ->live(),
            Toggle::make('guru_qiraati')
                ->label('Guru Qiraati')
                ->helperText('Mengisi rapor hafalan kelas ini. Satu orang per kelas, dan tidak mengajar di kelas lain.')
                ->visible(fn (Get $get): bool => in_array($get('jenis'), [JenisPenugasan::GuruPendamping->value, JenisPenugasan::GuruPendamping], true)),
            DatePicker::make('tanggal_mulai')
                ->label('Tanggal Mulai')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default(now())
                ->required(),
            DatePicker::make('tanggal_selesai')
                ->label('Tanggal Selesai')
                ->helperText('Kosongkan jika penugasan masih berlaku.')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->afterOrEqual('tanggal_mulai'),
        ];
    }

    /**
     * Daftar penugasan: bawaannya tahun ajaran Aktif, terbaru di atas, dengan keadaan hari ini.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('tanggal_mulai', 'desc')
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['kelas.tahunAjaran', 'akun']))
                ->columns([
                    TextColumn::make('kelas.nama')->label('Kelas')->weight('bold')->sortable(),
                    TextColumn::make('kelas.tahunAjaran.nama')->label('Tahun Ajaran')->toggleable()
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Kelas::query()
                            ->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'kelas.tahun_ajaran_id')
                            ->whereColumn('kelas.id', 'penugasan_guru.kelas_id')
                            ->select('tahun_ajaran.tanggal_mulai'))),
                    TextColumn::make('akun.nama')->label('Guru')->searchable()->sortable(),
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->sortable(query: UrutKolom::menurutEnum('penugasan_guru.jenis', JenisPenugasan::class))
                        ->badge()
                        ->formatStateUsing(fn (JenisPenugasan $state): string => $state->label())
                        ->color(fn (JenisPenugasan $state): string => $state === JenisPenugasan::WaliKelas ? 'primary' : 'gray'),
                    IconColumn::make('guru_qiraati')->label('Qiraati')->boolean()->sortable()->toggleable(),
                    TextColumn::make('tanggal_mulai')->label('Mulai')->date('d/m/Y')->sortable(),
                    TextColumn::make('tanggal_selesai')->label('Selesai')->toggleable()->date('d/m/Y')->placeholder('Masih berlaku')->sortable(),
                    TextColumn::make('keadaan')
                        ->label('Keadaan')
                        ->state(fn (PenugasanGuru $penugasan): string => $penugasan->keadaan())
                        // Urutan alur sama dengan PenugasanGuru::keadaan(): belum mulai, berlaku, selesai.
                        ->sortable(query: fn (Builder $query, string $direction): Builder => UrutKolom::menurutRumus(
                            'CASE WHEN penugasan_guru.tanggal_mulai > ? THEN 0 WHEN penugasan_guru.tanggal_selesai IS NOT NULL AND penugasan_guru.tanggal_selesai < ? THEN 2 ELSE 1 END',
                            [now()->toDateString(), now()->toDateString()],
                        )($query, $direction))
                        ->badge()
                        ->color(fn (string $state): string => match ($state) {
                            PenugasanGuru::BERLAKU => 'success',
                            PenugasanGuru::BELUM_MULAI => 'warning',
                            default => 'gray',
                        }),
                ])
                ->filters([
                    SelectFilter::make('tahun_ajaran_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => TahunAjaran::query()->orderByDesc('tanggal_mulai')->pluck('nama', 'id')->all())
                        ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('kelas', fn (Builder $kelas) => $kelas->where('tahun_ajaran_id', $data['value']))
                            : $query),
                    SelectFilter::make('kelas_id')
                        ->label('Kelas')
                        ->options(fn (): array => Kelas::query()->with('tahunAjaran')->orderBy('nama')->get()
                            ->mapWithKeys(fn (Kelas $kelas): array => [$kelas->id => "{$kelas->nama} ({$kelas->tahunAjaran->nama})"])
                            ->all()),
                    SelectFilter::make('jenis')
                        ->label('Jenis')
                        ->options(collect(JenisPenugasan::cases())->mapWithKeys(fn (JenisPenugasan $jenis) => [$jenis->value => $jenis->label()])->all()),
                ]),
            [
                EditAction::make()
                    ->visible(fn (PenugasanGuru $record): bool => Gate::allows('update', $record))
                    ->modalHeading('Ubah Penugasan Guru')
                    ->schema(self::formulir())
                    ->using(function (PenugasanGuru $record, array $data): PenugasanGuru {
                        return JalankanAksi::coba(fn () => app(SimpanPenugasanGuru::class)->handle(JalankanAksi::pelaku(), $data, $record));
                    }),
                DeleteAction::make()
                    ->visible(fn (PenugasanGuru $record): bool => Gate::allows('delete', $record))
                    ->modalHeading('Hapus Penugasan Ini?')
                    ->modalDescription('Gunakan hanya untuk penugasan yang salah dimasukkan. Untuk pergantian guru, ubah tanggal selesainya. Penghapusan dicatat di log aktivitas.')
                    ->using(function (PenugasanGuru $record): bool {
                        JalankanAksi::coba(fn () => app(HapusPenugasanGuru::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_IKON, 'penugasan-guru')
            ->emptyStateHeading('Belum ada penugasan guru')
            ->emptyStateDescription('Tambahkan wali kelas dan guru pendamping dengan tombol di kanan atas.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePenugasanGuru::route('/'),
        ];
    }
}
