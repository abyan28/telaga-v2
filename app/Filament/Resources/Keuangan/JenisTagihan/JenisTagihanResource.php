<?php

namespace App\Filament\Resources\Keuangan\JenisTagihan;

use App\Actions\Keuangan\AturAktifJenisTagihan;
use App\Actions\Keuangan\HapusJenisTagihan;
use App\Actions\Keuangan\SimpanJenisTagihan;
use App\Enums\Keuangan\SifatTagihan;
use App\Filament\Clusters\MenuTagihan;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\JenisTagihan\Pages\ManageJenisTagihan;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Keuangan\JenisTagihan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Jenis Tagihan (alur 6): daftar, tambah, ubah, aktif/nonaktif, dan hapus jenis tagihan.
 * Pemegang `tagihan.lihat` hanya melihat. Semua aturan ada di App\Actions\Keuangan.
 */
class JenisTagihanResource extends Resource
{
    protected static ?string $model = JenisTagihan::class;

    protected static ?string $cluster = MenuTagihan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-tags';

    protected static ?string $modelLabel = 'jenis tagihan';

    protected static ?string $pluralModelLabel = 'Jenis Tagihan';

    protected static ?string $navigationLabel = 'Jenis Tagihan';

    protected static ?string $slug = 'jenis-tagihan';

    protected static ?int $navigationSort = 3;

    /**
     * Isian jenis tagihan: nama, sifat (terkunci untuk jenis bawaan atau yang sudah bertagihan), dan nominal bawaan.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')
                ->label('Nama')
                ->required()
                ->maxLength(100)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            Select::make('sifat')
                ->label('Sifat')
                ->options(SifatTagihan::pilihan())
                ->default(SifatTagihan::Sekali->value)
                ->required()
                ->selectablePlaceholder(false)
                ->disabled(fn (?JenisTagihan $record): bool => $record !== null && ($record->bawaan() || $record->tagihan()->exists()))
                ->dehydrated(),
            TextInput::make('nominal_bawaan')
                ->label('Nominal Bawaan')
                ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                ->integer()
                ->minValue(1)
                ->helperText('Kosongkan jika nominal diisi setiap kali menagih, misalnya biaya kegiatan.')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Daftar jenis tagihan. Barisnya sedikit, jadi bilah alat hanya tombol tambah.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('id')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->sortable(),
                    TextColumn::make('sifat')
                        ->label('Sifat')
                        ->formatStateUsing(fn (SifatTagihan $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('sifat', SifatTagihan::class)),
                    TextColumn::make('nominal_bawaan')
                        ->label('Nominal Bawaan')
                        ->formatStateUsing(fn (?int $state): string => $state === null ? 'Diisi per tagihan' : Rupiah::format($state))
                        ->placeholder('Diisi per tagihan')
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->sortable(),
                    TextColumn::make('boleh_dicicil')
                        ->label('Boleh Dicicil')
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Ya' : 'Tidak')
                        ->sortable(),
                    TextColumn::make('aktif')
                        ->label('Keadaan')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                        ->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (JenisTagihan $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (JenisTagihan $record): string => "Ubah Jenis Tagihan {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (JenisTagihan $record): array => [
                        'nama' => $record->nama,
                        'sifat' => $record->sifat->value,
                        'nominal_bawaan' => $record->nominal_bawaan,
                    ])
                    ->using(fn (JenisTagihan $record, array $data): JenisTagihan => JalankanAksi::coba(
                        fn () => app(SimpanJenisTagihan::class)->handle(JalankanAksi::pelaku(), $data, $record),
                    )),
                Action::make('aturAktif')
                    ->label(fn (?JenisTagihan $record): string => ($record->aktif ?? true) ? 'Nonaktifkan' : 'Aktifkan Kembali')
                    ->icon(fn (?JenisTagihan $record): string => ($record->aktif ?? true) ? 'lucide-circle-pause' : 'lucide-circle-play')
                    ->color(fn (?JenisTagihan $record): string => ($record->aktif ?? true) ? 'warning' : 'success')
                    ->visible(fn (JenisTagihan $record): bool => Gate::allows('update', $record) && ! $record->bawaan())
                    ->requiresConfirmation()
                    ->modalHeading(fn (JenisTagihan $record): string => ($record->aktif ? 'Nonaktifkan' : 'Aktifkan Kembali')." Jenis {$record->nama}?")
                    ->modalDescription(fn (JenisTagihan $record): string => $record->aktif
                        ? 'Jenis nonaktif tidak dapat dipilih untuk tagihan baru. Tagihan yang sudah ada tetap berlaku.'
                        : 'Jenis ini dapat dipilih lagi untuk tagihan baru.')
                    ->action(function (JenisTagihan $record): void {
                        JalankanAksi::coba(fn () => app(AturAktifJenisTagihan::class)->handle(JalankanAksi::pelaku(), $record, ! $record->aktif));
                        Notification::make()->success()->title($record->fresh()?->aktif ? 'Jenis tagihan diaktifkan kembali.' : 'Jenis tagihan dinonaktifkan.')->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (JenisTagihan $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (JenisTagihan $record): string => "Hapus Jenis Tagihan {$record->nama}?")
                    ->modalDescription('Hanya untuk jenis yang belum pernah dipakai. Penghapusan dicatat di log aktivitas.')
                    ->using(function (JenisTagihan $record): bool {
                        JalankanAksi::coba(fn () => app(HapusJenisTagihan::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada jenis tagihan')
            ->emptyStateDescription('Jenis bawaan dipasang saat pemasangan. Tambahkan biaya lain dengan tombol di kanan atas.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageJenisTagihan::route('/'),
        ];
    }
}
