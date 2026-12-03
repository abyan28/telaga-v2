<?php

namespace App\Filament\Resources\Kesiswaan\Kelas;

use App\Actions\Kesiswaan\HapusKelas;
use App\Actions\Kesiswaan\SimpanKelas;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Filament\Clusters\TahunAjaranDanKelas;
use App\Filament\Resources\Kesiswaan\Kelas\Pages\ManageKelas;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Kelas (alur 4): daftar, tambah, ubah, dan hapus kelas per tahun ajaran.
 * Pemegang izin akademik.lihat hanya melihat. Semua aturan ada di App\Actions\Kesiswaan.
 */
class KelasResource extends Resource
{
    protected static ?string $model = Kelas::class;

    protected static ?string $cluster = TahunAjaranDanKelas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-layout-grid';

    protected static ?string $modelLabel = 'kelas';

    protected static ?string $pluralModelLabel = 'Kelas';

    protected static ?string $navigationLabel = 'Kelas';

    protected static ?string $slug = 'kelas';

    protected static ?int $navigationSort = 2;

    /**
     * Isian kelas: tahun ajaran (terkunci setelah dibuat), tingkat, dan nama.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Select::make('tahun_ajaran_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => TahunAjaran::query()
                    ->where('status', '!=', StatusTahunAjaran::Selesai)
                    ->orderByDesc('tanggal_mulai')
                    ->pluck('nama', 'id')
                    ->all())
                ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                ->required()
                ->disabled(fn (?Kelas $record): bool => $record !== null)
                ->dehydrated(),
            Select::make('tingkat_id')
                ->label('Tingkat')
                ->options(fn (): array => Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all())
                ->required(),
            TextInput::make('nama')
                ->label('Nama Kelas')
                ->required()
                ->maxLength(50)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Daftar kelas: bawaannya tahun ajaran Aktif, dengan tingkat dan wali kelas yang berlaku hari ini.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['tahunAjaran', 'tingkat']))
                ->columns([
                    TextColumn::make('nama')->label('Kelas')->weight('bold')->sortable(),
                    TextColumn::make('tingkat.nama')->label('Tingkat')->sortable(query: self::urutTingkat()),
                    TextColumn::make('tahunAjaran.nama')->label('Tahun Ajaran')->sortable(),
                    TextColumn::make('wali')
                        ->label('Wali Kelas')
                        ->state(fn (Kelas $kelas): string => $kelas->waliKelasPada()->nama ?? '-')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => PenugasanGuru::query()
                            ->join('akun', 'akun.id', '=', 'penugasan_guru.akun_id')
                            ->whereColumn('penugasan_guru.kelas_id', 'kelas.id')
                            ->where('penugasan_guru.jenis', JenisPenugasan::WaliKelas)
                            ->berlakuPada(now())
                            ->limit(1)
                            ->select('akun.nama'))),
                ])
                ->filters([
                    SelectFilter::make('tahun_ajaran_id')
                        ->label('Tahun Ajaran')
                        ->relationship('tahunAjaran', 'nama')
                        ->default(fn (): ?int => TahunAjaran::aktif()?->id),
                    SelectFilter::make('tingkat_id')
                        ->label('Tingkat')
                        ->relationship('tingkat', 'nama'),
                ]),
            [
                EditAction::make()
                    ->visible(fn (Kelas $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (Kelas $record): string => "Ubah Kelas {$record->nama}")
                    ->schema(self::formulir())
                    ->using(function (Kelas $record, array $data): Kelas {
                        return JalankanAksi::coba(fn () => app(SimpanKelas::class)->handle(JalankanAksi::pelaku(), $data, $record));
                    }),
                DeleteAction::make()
                    ->visible(fn (Kelas $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (Kelas $record): string => "Hapus Kelas {$record->nama}?")
                    ->modalDescription('Hanya untuk kelas yang belum pernah dipakai. Penghapusan dicatat di log aktivitas.')
                    ->using(function (Kelas $record): bool {
                        JalankanAksi::coba(fn () => app(HapusKelas::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada kelas')
            ->emptyStateDescription('Tambahkan kelas dengan tombol di kanan atas, atau salin dari tahun ajaran sebelumnya lewat Tahun ajaran.');
    }

    /**
     * Urut kolom Tingkat menurut urutan tingkat (Kelompok A sebelum Kelompok B), bukan abjad namanya.
     * Dipakai juga tabel Kenaikan Kelas.
     */
    public static function urutTingkat(): Closure
    {
        return UrutKolom::menurutSubkueri(fn () => Tingkat::query()->whereColumn('tingkat.id', 'kelas.tingkat_id')->select('tingkat.urutan'));
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageKelas::route('/'),
        ];
    }
}
