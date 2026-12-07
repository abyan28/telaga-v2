<?php

namespace App\Filament\Resources\Rapor\ButirHafalan;

use App\Actions\Rapor\HapusBagianHafalan;
use App\Actions\Rapor\HapusButirHafalan;
use App\Actions\Rapor\SimpanBagianHafalan;
use App\Actions\Rapor\SimpanButirHafalan;
use App\Filament\Resources\Rapor\ButirHafalan\Pages\ManageButirHafalan;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\ButirHafalan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Butir Hafalan (alur 9, Rapor hafalan): butir per kelompok dan tahun ajaran, beserta bagiannya. Hanya untuk
 * pemegang `rapor.atur`. Aturannya ada di App\Actions\Rapor. Butir yang sudah dinilai hanya dinonaktifkan.
 */
class ButirHafalanResource extends Resource
{
    protected static ?string $model = ButirHafalan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-book-marked';

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $modelLabel = 'butir hafalan';

    protected static ?string $pluralModelLabel = 'Butir Hafalan';

    protected static ?string $navigationLabel = 'Butir Hafalan';

    protected static ?string $slug = 'butir-hafalan';

    protected static ?int $navigationSort = 2;

    /**
     * Pilihan tahun ajaran: terbaru di atas.
     *
     * @return array<int, string>
     */
    public static function pilihanTahun(): array
    {
        return TahunAjaran::query()->orderByDesc('tanggal_mulai')->pluck('nama', 'id')->all();
    }

    /**
     * Pilihan kelompok menurut urutannya.
     *
     * @return array<int, string>
     */
    public static function pilihanKelompok(): array
    {
        return Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all();
    }

    /**
     * Pilihan bagian pada satu tahun ajaran dan kelompok: "A. Nama Bagian".
     *
     * @return array<int, string>
     */
    public static function pilihanBagian(mixed $tahunId, mixed $tingkatId): array
    {
        if (! is_numeric($tahunId) || ! is_numeric($tingkatId)) {
            return [];
        }

        return BagianHafalan::query()->where('tahun_ajaran_id', (int) $tahunId)->where('tingkat_id', (int) $tingkatId)->orderBy('urutan')->get()
            ->mapWithKeys(fn (BagianHafalan $b): array => [$b->id => "{$b->kode}. {$b->nama}"])->all();
    }

    /**
     * Isian pemilih tahun ajaran dan kelompok yang dipakai jendela isian.
     *
     * @return array<int, Select>
     */
    public static function isianTahunKelompok(): array
    {
        return [
            Select::make('tahun_ajaran_id')->label('Tahun Ajaran')->options(fn (): array => self::pilihanTahun())
                ->default(fn (): ?int => TahunAjaran::aktif()?->id)->required()->live(),
            Select::make('tingkat_id')->label('Kelompok')->options(fn (): array => self::pilihanKelompok())->required()->live(),
        ];
    }

    /**
     * Isian butir. Butir baru memilih tahun, kelompok, dan bagian, yang tidak dapat dipindah setelah dibuat.
     *
     * @return array<int, mixed>
     */
    public static function formulir(bool $baru): array
    {
        return [
            ...($baru ? [
                ...self::isianTahunKelompok(),
                Select::make('bagian_hafalan_id')->label('Bagian')
                    ->options(fn (Get $get): array => self::pilihanBagian($get('tahun_ajaran_id'), $get('tingkat_id')))
                    ->required(),
            ] : []),
            TextInput::make('teks')->label('Teks Butir')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('urutan')->label('Urutan')->numeric()->minValue(1)->maxValue(65535)->helperText('Kosongkan untuk menaruh di akhir bagian.'),
            Toggle::make('aktif')->label('Aktif')->default(true)->helperText('Butir nonaktif tidak muncul di rapor hafalan baru.'),
        ];
    }

    /**
     * Daftar butir menurut kelompok, bagian, lalu urutan, dengan saringan tahun ajaran (bawaan Aktif) dan kelompok.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->modifyQueryUsing(fn (Builder $query) => $query->with('bagian.tingkat'))
                ->defaultSort(fn (Builder $query): Builder => $query
                    ->orderBy(BagianHafalan::query()->select('tingkat_id')->whereColumn('bagian_hafalan.id', 'butir_hafalan.bagian_hafalan_id'))
                    ->orderBy(BagianHafalan::query()->select('urutan')->whereColumn('bagian_hafalan.id', 'butir_hafalan.bagian_hafalan_id'))
                    ->orderBy('urutan')
                    ->orderBy('id'))
                ->columns([
                    TextColumn::make('kelompok')->label('Kelompok')
                        ->state(fn (ButirHafalan $record): string => $record->bagian->tingkat->nama)
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => BagianHafalan::query()->select('tingkat_id')->whereColumn('bagian_hafalan.id', 'butir_hafalan.bagian_hafalan_id'))),
                    TextColumn::make('bagian.kode')->label('Bagian')
                        ->state(fn (ButirHafalan $record): string => "{$record->bagian->kode}. {$record->bagian->nama}")
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => BagianHafalan::query()->select('kode')->whereColumn('bagian_hafalan.id', 'butir_hafalan.bagian_hafalan_id'))),
                    TextColumn::make('teks')->label('Butir Hafalan')->searchable()->sortable()->wrap(),
                    TextColumn::make('urutan')->label('Urutan')->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ])
                ->filters([
                    SelectFilter::make('tahun_ajaran_id')->label('Tahun Ajaran')
                        ->options(fn (): array => self::pilihanTahun())
                        ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('bagian', fn (Builder $b) => $b->where('tahun_ajaran_id', (int) $data['value']))
                            : $query),
                    SelectFilter::make('tingkat_id')->label('Kelompok')
                        ->options(fn (): array => self::pilihanKelompok())
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('bagian', fn (Builder $b) => $b->where('tingkat_id', (int) $data['value']))
                            : $query),
                ]),
            [
                EditAction::make()
                    ->visible(fn (ButirHafalan $record): bool => Gate::allows('update', $record))
                    ->modalHeading('Ubah Butir Hafalan')
                    ->schema(self::formulir(false))
                    ->using(fn (ButirHafalan $record, array $data): ButirHafalan => JalankanAksi::coba(fn () => app(SimpanButirHafalan::class)->handle(JalankanAksi::pelaku(), $data, $record))),
                Action::make('ubahAktif')
                    ->label(fn (?ButirHafalan $record): string => ($record === null || $record->aktif) ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (?ButirHafalan $record): string => ($record === null || $record->aktif) ? 'lucide-eye-off' : 'lucide-eye')
                    ->color(fn (?ButirHafalan $record): string => ($record === null || $record->aktif) ? 'warning' : 'success')
                    ->visible(fn (?ButirHafalan $record): bool => $record !== null && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (?ButirHafalan $record): string => ($record === null || $record->aktif) ? 'Nonaktifkan butir ini?' : 'Aktifkan butir ini?')
                    ->modalDescription(fn (?ButirHafalan $record): string => ($record === null || $record->aktif)
                        ? 'Butir tidak lagi muncul di rapor hafalan baru. Rapor yang sudah terbit tidak berubah.'
                        : 'Butir muncul lagi di rapor hafalan baru.')
                    ->action(function (ButirHafalan $record): void {
                        JalankanAksi::coba(fn () => app(SimpanButirHafalan::class)->handle(JalankanAksi::pelaku(), ['teks' => $record->teks, 'urutan' => $record->urutan, 'aktif' => ! $record->aktif], $record));
                    }),
                Action::make('hapus')
                    ->label('Hapus')
                    ->icon('lucide-trash-2')
                    ->color('danger')
                    ->visible(fn (?ButirHafalan $record): bool => $record !== null && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Hapus butir ini?')
                    ->modalDescription('Hanya butir yang belum pernah dinilai yang dapat dihapus. Butir yang sudah dinilai cukup dinonaktifkan.')
                    ->action(function (ButirHafalan $record): void {
                        JalankanAksi::coba(fn () => app(HapusButirHafalan::class)->handle(JalankanAksi::pelaku(), $record));
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada butir hafalan')
            ->emptyStateDescription('Butir hafalan tahun ajaran ini kosong. Pilih tahun ajaran lain atau tambahkan butir.');
    }

    /**
     * Aksi kepala halaman: tambah bagian, ganti nama bagian, dan hapus bagian.
     *
     * @return list<Action>
     */
    public static function aksiBagian(): array
    {
        $pilihBagian = fn (): array => [
            ...self::isianTahunKelompok(),
            Select::make('bagian_hafalan_id')->label('Bagian')
                ->options(fn (Get $get): array => self::pilihanBagian($get('tahun_ajaran_id'), $get('tingkat_id')))
                ->required(),
        ];
        $nama = fn (): TextInput => TextInput::make('nama')->label('Nama Bagian')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut());

        return [
            Action::make('tambahBagian')
                ->label('Tambah Bagian')
                ->icon('lucide-plus')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', ButirHafalan::class))
                ->modalHeading('Tambah Bagian Hafalan')
                ->schema([...self::isianTahunKelompok(), $nama()])
                ->action(function (array $data): void {
                    JalankanAksi::coba(fn () => app(SimpanBagianHafalan::class)->handle(JalankanAksi::pelaku(), $data));
                })
                ->successNotificationTitle('Bagian ditambahkan.'),
            Action::make('ubahBagian')
                ->label('Ubah Bagian')
                ->icon('lucide-pencil')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('create', ButirHafalan::class))
                ->modalHeading('Ganti Nama Bagian Hafalan')
                ->schema([...$pilihBagian(), $nama()])
                ->action(function (array $data): void {
                    $bagian = BagianHafalan::query()->findOrFail($data['bagian_hafalan_id']);
                    JalankanAksi::coba(fn () => app(SimpanBagianHafalan::class)->handle(JalankanAksi::pelaku(), $data, $bagian));
                })
                ->successNotificationTitle('Bagian disimpan.'),
            Action::make('hapusBagian')
                ->label('Hapus Bagian')
                ->icon('lucide-trash-2')
                ->color('danger')
                ->visible(fn (): bool => Gate::allows('create', ButirHafalan::class))
                ->modalHeading('Hapus Bagian Hafalan')
                ->modalDescription('Hanya bagian yang sudah tidak punya butir yang dapat dihapus. Kode bagian lain dirapikan otomatis.')
                ->schema($pilihBagian())
                ->action(function (array $data): void {
                    $bagian = BagianHafalan::query()->findOrFail($data['bagian_hafalan_id']);
                    JalankanAksi::coba(fn () => app(HapusBagianHafalan::class)->handle(JalankanAksi::pelaku(), $bagian));
                })
                ->successNotificationTitle('Bagian dihapus.'),
        ];
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManageButirHafalan::route('/')];
    }
}
