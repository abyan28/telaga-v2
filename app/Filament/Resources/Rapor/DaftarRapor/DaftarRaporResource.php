<?php

namespace App\Filament\Resources\Rapor\DaftarRapor;

use App\Actions\Rapor\SimpanDaftarRapor;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Filament\Resources\Rapor\ButirCapaian\ButirCapaianResource;
use App\Filament\Resources\Rapor\DaftarRapor\Pages\ManageDaftarRapor;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\DaftarRapor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Daftar Isian Rapor (alur 9, Butir capaian dan daftar isian): aspek dan predikat Panca Cinta serta dimensi
 * profil lulusan per tahun ajaran. Hanya untuk pemegang `rapor.atur`. Isian hanya dinonaktifkan, tidak dihapus.
 */
class DaftarRaporResource extends Resource
{
    protected static ?string $model = DaftarRapor::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-list-ordered';

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $modelLabel = 'isian rapor';

    protected static ?string $pluralModelLabel = 'Daftar Isian Rapor';

    protected static ?string $navigationLabel = 'Daftar Isian Rapor';

    protected static ?string $slug = 'daftar-isian-rapor';

    protected static ?int $navigationSort = 2;

    /**
     * Isian daftar. Isian baru memilih tahun ajaran dan jenis, yang tidak dapat diubah setelah dibuat.
     *
     * @return array<int, mixed>
     */
    public static function formulir(bool $baru): array
    {
        return [
            Select::make('tahun_ajaran_id')
                ->label('Tahun Ajaran')
                ->options(fn (): array => ButirCapaianResource::pilihanTahun())
                ->default(fn (): ?int => TahunAjaran::aktif()?->id)
                ->required()
                ->visible($baru),
            Select::make('jenis')->label('Jenis')->options(JenisDaftarRapor::pilihan())->required()->visible($baru),
            TextInput::make('nama')->label('Nama')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('urutan')
                ->label('Urutan')
                ->numeric()
                ->minValue(1)
                ->maxValue(255)
                ->helperText('Kosongkan untuk menaruh di akhir daftarnya.'),
            Toggle::make('aktif')->label('Aktif')->default(true)->helperText('Isian nonaktif tidak muncul di rapor baru.'),
        ];
    }

    /**
     * Daftar isian dengan saringan tahun ajaran (bawaan tahun Aktif). Tab jenis ada di halamannya.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('urutan')
                ->columns([
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->formatStateUsing(fn (JenisDaftarRapor $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('jenis', JenisDaftarRapor::class)),
                    TextColumn::make('nama')->label('Nama')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('urutan')->label('Urutan')->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ])
                ->filters([
                    SelectFilter::make('tahun_ajaran_id')
                        ->label('Tahun Ajaran')
                        ->options(fn (): array => ButirCapaianResource::pilihanTahun())
                        ->default(fn (): ?int => TahunAjaran::aktif()?->id),
                ]),
            [
                EditAction::make()
                    ->visible(fn (DaftarRapor $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (DaftarRapor $record): string => "Ubah {$record->jenis->label()}")
                    ->schema(self::formulir(false))
                    ->using(fn (DaftarRapor $record, array $data): DaftarRapor => JalankanAksi::coba(fn () => app(SimpanDaftarRapor::class)->handle(JalankanAksi::pelaku(), $data, $record))),
                Action::make('ubahAktif')
                    ->label(fn (?DaftarRapor $record): string => ($record === null || $record->aktif) ? 'Nonaktifkan' : 'Aktifkan')
                    ->icon(fn (?DaftarRapor $record): string => ($record === null || $record->aktif) ? 'lucide-eye-off' : 'lucide-eye')
                    ->color(fn (?DaftarRapor $record): string => ($record === null || $record->aktif) ? 'warning' : 'success')
                    ->visible(fn (?DaftarRapor $record): bool => $record !== null && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (?DaftarRapor $record): string => $record === null ? 'Nonaktifkan isian ini?' : (($record->aktif ? 'Nonaktifkan ' : 'Aktifkan ')."{$record->nama}?"))
                    ->modalDescription(fn (?DaftarRapor $record): string => ($record === null || $record->aktif)
                        ? 'Isian tidak lagi muncul di rapor baru. Rapor yang sudah terbit tidak berubah.'
                        : 'Isian muncul lagi di rapor baru.')
                    ->action(function (DaftarRapor $record): void {
                        JalankanAksi::coba(fn () => app(SimpanDaftarRapor::class)->handle(JalankanAksi::pelaku(), [
                            'nama' => $record->nama,
                            'urutan' => $record->urutan,
                            'aktif' => ! $record->aktif,
                        ], $record));
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada isian')
            ->emptyStateDescription('Pilih tahun ajaran lain atau tambahkan isian.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageDaftarRapor::route('/'),
        ];
    }
}
