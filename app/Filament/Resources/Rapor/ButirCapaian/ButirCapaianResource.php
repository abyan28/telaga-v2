<?php

namespace App\Filament\Resources\Rapor\ButirCapaian;

use App\Actions\Rapor\HapusBagianCapaian;
use App\Actions\Rapor\HapusButirCapaian;
use App\Actions\Rapor\SimpanBagianCapaian;
use App\Actions\Rapor\SimpanButirCapaian;
use App\Actions\Rapor\TambahBagianCapaian;
use App\Filament\Resources\Rapor\ButirCapaian\Pages\ManageButirCapaian;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\ButirCapaian;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
 * Halaman Template Rapor (alur 9, Butir capaian dan daftar isian): butir capaian bagian (A, B, C, dan seterusnya) per tahun ajaran,
 * beserta nama dan kalimat capaian umum tiap bagian. Hanya untuk pemegang `rapor.atur`. Aturannya ada di
 * App\Actions\Rapor. Butir hanya dinonaktifkan, tidak dihapus.
 */
class ButirCapaianResource extends Resource
{
    protected static ?string $model = ButirCapaian::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-list-checks';

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $modelLabel = 'butir capaian';

    protected static ?string $pluralModelLabel = 'Template Rapor';

    protected static ?string $navigationLabel = 'Template Rapor';

    protected static ?string $slug = 'template-rapor';

    protected static ?int $navigationSort = 1;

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
     * Pilihan bagian pada satu tahun ajaran: "A. Nama Bagian".
     *
     * @return array<int, string>
     */
    public static function pilihanBagian(mixed $tahunId): array
    {
        if (! is_numeric($tahunId)) {
            return [];
        }

        return BagianCapaian::query()->where('tahun_ajaran_id', (int) $tahunId)->orderBy('urutan')->get()
            ->mapWithKeys(fn (BagianCapaian $b): array => [$b->id => "{$b->kode}. {$b->nama}"])->all();
    }

    /**
     * Isian butir. Butir baru memilih tahun dan bagian, yang tidak dapat dipindah setelah dibuat.
     *
     * @return array<int, mixed>
     */
    public static function formulir(bool $baru): array
    {
        return [
            Select::make('tahun_ajaran_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => self::pilihanTahun())
                ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                ->required()
                ->live()
                ->visible($baru)
                ->dehydrated(false)
                ->afterStateUpdated(fn (Select $komponen) => $komponen->getContainer()->getComponent('bagian_capaian_id')?->state(null)),
            Select::make('bagian_capaian_id')
                ->label('Bagian')
                ->options(fn (Get $get): array => self::pilihanBagian($get('tahun_ajaran_id')))
                ->required()
                ->visible($baru),
            Textarea::make('teks')->label('Teks Butir')->required()->rows(3)->maxLength(1000)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('urutan')
                ->label('Urutan')
                ->numeric()
                ->minValue(1)
                ->maxValue(65535)
                ->helperText('Kosongkan untuk menaruh di akhir bagian.'),
            Toggle::make('aktif')->label('Aktif')->default(true)->helperText('Butir nonaktif tidak muncul di rapor baru.'),
        ];
    }

    /**
     * Isian formulir bagian: nama dan kalimat capaian umum.
     *
     * @return array<int, mixed>
     */
    public static function formulirBagian(): array
    {
        return [
            Select::make('tahun_ajaran_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => self::pilihanTahun())
                ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                ->required()
                ->live()
                ->dehydrated(false),
            Select::make('bagian_capaian_id')
                ->label('Bagian')
                ->options(fn (Get $get): array => self::pilihanBagian($get('tahun_ajaran_id')))
                ->required()
                ->live()
                ->afterStateUpdated(function (mixed $state, Select $komponen): void {
                    $bagian = is_numeric($state) ? BagianCapaian::query()->find((int) $state) : null;
                    $komponen->getContainer()->getComponent('nama')?->state($bagian?->nama);
                    $komponen->getContainer()->getComponent('kalimat_capaian_umum')?->state($bagian?->kalimat_capaian_umum);
                }),
            TextInput::make('nama')->label('Nama Bagian')->required()->maxLength(150)->extraInputAttributes(ValidasiPeramban::atribut()),
            Textarea::make('kalimat_capaian_umum')->label('Kalimat Capaian Umum')->required()->rows(4)->maxLength(2000)->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Daftar butir: menurut bagian lalu urutan, dengan saringan tahun ajaran (bawaan tahun Aktif) dan bagian.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->modifyQueryUsing(fn (Builder $query) => $query->with('bagian'))
                ->defaultSort(fn (Builder $query): Builder => $query
                    ->orderBy(BagianCapaian::query()->select('urutan')->whereColumn('bagian_capaian.id', 'butir_capaian.bagian_capaian_id'))
                    ->orderBy('urutan')
                    ->orderBy('id'))
                ->columns([
                    TextColumn::make('bagian.kode')
                        ->label('Bagian')
                        ->state(fn (ButirCapaian $record): string => "{$record->bagian->kode}. {$record->bagian->nama}")
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => BagianCapaian::query()->select('kode')->whereColumn('bagian_capaian.id', 'butir_capaian.bagian_capaian_id'))),
                    TextColumn::make('teks')->label('Butir Capaian')->searchable()->sortable()->wrap(),
                    TextColumn::make('urutan')->label('Urutan')->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ])
                ->filters([
                    SelectFilter::make('tahun_ajaran_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => self::pilihanTahun())
                        ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('bagian', fn (Builder $b) => $b->where('tahun_ajaran_id', (int) $data['value']))
                            : $query),
                    SelectFilter::make('kode_bagian')
                        ->label('Bagian')
                        ->options(fn (): array => BagianCapaian::query()->orderBy('kode')->distinct()->pluck('kode', 'kode')->all())
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('bagian', fn (Builder $b) => $b->where('kode', $data['value']))
                            : $query),
                ]),
            [
                EditAction::make()
                    ->visible(fn (ButirCapaian $record): bool => Gate::allows('update', $record))
                    ->modalHeading('Ubah Butir Capaian')
                    ->schema(self::formulir(false))
                    ->using(fn (ButirCapaian $record, array $data): ButirCapaian => JalankanAksi::coba(fn () => app(SimpanButirCapaian::class)->handle(JalankanAksi::pelaku(), $data, $record))),
                Action::make('ubahAktif')
                    ->label(fn (?ButirCapaian $record): string => ($record === null || $record->aktif) ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (?ButirCapaian $record): string => ($record === null || $record->aktif) ? 'lucide-eye-off' : 'lucide-eye')
                    ->color(fn (?ButirCapaian $record): string => ($record === null || $record->aktif) ? 'warning' : 'success')
                    ->visible(fn (?ButirCapaian $record): bool => $record !== null && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (?ButirCapaian $record): string => ($record === null || $record->aktif) ? 'Nonaktifkan butir ini?' : 'Aktifkan butir ini?')
                    ->modalDescription(fn (?ButirCapaian $record): string => ($record === null || $record->aktif)
                        ? 'Butir tidak lagi muncul di rapor baru. Rapor yang sudah terbit tidak berubah.'
                        : 'Butir muncul lagi di rapor baru.')
                    ->action(function (ButirCapaian $record): void {
                        JalankanAksi::coba(fn () => app(SimpanButirCapaian::class)->handle(JalankanAksi::pelaku(), [
                            'teks' => $record->teks,
                            'urutan' => $record->urutan,
                            'aktif' => ! $record->aktif,
                        ], $record));
                    }),
                Action::make('hapus')
                    ->label('Hapus')
                    ->icon('lucide-trash-2')
                    ->color('danger')
                    ->visible(fn (?ButirCapaian $record): bool => $record !== null && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Hapus butir ini?')
                    ->modalDescription('Hanya butir yang belum pernah dinilai di rapor mana pun yang dapat dihapus. Butir yang sudah dinilai cukup dinonaktifkan.')
                    ->action(function (ButirCapaian $record): void {
                        JalankanAksi::coba(fn () => app(HapusButirCapaian::class)->handle(JalankanAksi::pelaku(), $record));
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada butir capaian')
            ->emptyStateDescription('Template rapor tahun ajaran ini kosong. Pilih tahun ajaran lain atau tambahkan butir.');
    }

    /**
     * Aksi Tambah Bagian untuk kepala halaman: bagian baru (D, E, dan seterusnya) di akhir template tahun ajaran.
     */
    public static function aksiTambahBagian(): Action
    {
        return Action::make('tambahBagian')
            ->label('Tambah Bagian')
            ->icon('lucide-plus')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('create', ButirCapaian::class))
            ->modalHeading('Tambah Bagian Capaian')
            ->modalSubmitActionLabel('Tambah')
            ->modalDescription('Bagian baru ditaruh di akhir dan dicetak satu halaman di rapor. Butirnya ditambahkan sesudahnya lewat Tambah Butir.')
            ->schema([
                Select::make('tahun_ajaran_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => self::pilihanTahun())
                    ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                    ->required(),
                TextInput::make('nama')->label('Nama Bagian')->required()->maxLength(150)->extraInputAttributes(ValidasiPeramban::atribut()),
                Textarea::make('kalimat_capaian_umum')->label('Kalimat Capaian Umum')->required()->rows(4)->maxLength(2000)->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->action(function (array $data): void {
                JalankanAksi::coba(fn () => app(TambahBagianCapaian::class)->handle(JalankanAksi::pelaku(), $data));
            })
            ->successNotificationTitle('Bagian ditambahkan.');
    }

    /**
     * Aksi Hapus Bagian untuk kepala halaman: hanya bagian yang sudah tidak punya butir.
     */
    public static function aksiHapusBagian(): Action
    {
        return Action::make('hapusBagian')
            ->label('Hapus Bagian')
            ->icon('lucide-trash-2')
            ->color('danger')
            ->visible(fn (): bool => Gate::allows('create', ButirCapaian::class))
            ->modalHeading('Hapus Bagian Capaian')
            ->modalSubmitActionLabel('Hapus')
            ->modalDescription('Hanya bagian yang sudah tidak punya butir yang dapat dihapus. Kode bagian lain dirapikan otomatis.')
            ->schema([
                Select::make('tahun_ajaran_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => self::pilihanTahun())
                    ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                    ->required()
                    ->live()
                    ->dehydrated(false),
                Select::make('bagian_capaian_id')
                    ->label('Bagian')
                    ->options(fn (Get $get): array => self::pilihanBagian($get('tahun_ajaran_id')))
                    ->required(),
            ])
            ->action(function (array $data): void {
                $bagian = BagianCapaian::query()->findOrFail($data['bagian_capaian_id']);
                JalankanAksi::coba(fn () => app(HapusBagianCapaian::class)->handle(JalankanAksi::pelaku(), $bagian));
            })
            ->successNotificationTitle('Bagian dihapus.');
    }

    /**
     * Aksi Ubah Bagian untuk kepala halaman.
     */
    public static function aksiUbahBagian(): Action
    {
        return Action::make('ubahBagian')
            ->label('Ubah Bagian')
            ->icon('lucide-pencil')
            ->color('gray')
            ->visible(fn (): bool => Gate::allows('create', ButirCapaian::class))
            ->modalHeading('Ubah Nama dan Kalimat Capaian Umum Bagian')
            ->modalSubmitActionLabel('Simpan')
            ->schema(self::formulirBagian())
            ->action(function (array $data): void {
                $bagian = BagianCapaian::query()->findOrFail($data['bagian_capaian_id']);
                JalankanAksi::coba(fn () => app(SimpanBagianCapaian::class)->handle(JalankanAksi::pelaku(), $bagian, $data));
            })
            ->successNotificationTitle('Bagian disimpan.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageButirCapaian::route('/'),
        ];
    }
}
