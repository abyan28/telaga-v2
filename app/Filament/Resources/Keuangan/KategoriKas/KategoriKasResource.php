<?php

namespace App\Filament\Resources\Keuangan\KategoriKas;

use App\Actions\Keuangan\AturAktifKategoriKas;
use App\Actions\Keuangan\HapusKategoriKas;
use App\Actions\Keuangan\SimpanKategoriKas;
use App\Enums\Keuangan\ArahKategori;
use App\Filament\Clusters\MenuKas;
use App\Filament\Resources\Keuangan\KategoriKas\Pages\ManageKategoriKas;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Keuangan\KategoriKas;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Kategori kas (alur 7, Kategori): kategori uang masuk dan keluar. Kategori otomatis dari jenis tagihan dan
 * "Pengembalian Uang" tampil, tetapi tidak dapat diubah, dinonaktifkan, atau dihapus.
 */
class KategoriKasResource extends Resource
{
    protected static ?string $model = KategoriKas::class;

    protected static ?string $cluster = MenuKas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-tag';

    protected static ?string $modelLabel = 'kategori';

    protected static ?string $pluralModelLabel = 'Kategori';

    protected static ?string $navigationLabel = 'Kategori';

    protected static ?string $slug = 'kategori';

    protected static ?int $navigationSort = 3;

    /** Rumus kolom Otomatis untuk urut: nama jenis tagihan, "Pengembalian", atau kosong. */
    private const RUMUS_OTOMATIS = "COALESCE((SELECT jt.nama FROM jenis_tagihan jt WHERE jt.id = kategori_kas.jenis_tagihan_id), CASE WHEN kategori_kas.kode IS NOT NULL THEN 'Pengembalian' END, '')";

    /**
     * Isian kategori: nama dan arah.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')->label('Nama')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            Radio::make('arah')->label('Arah')->options(ArahKategori::pilihan())->default(ArahKategori::Keluar->value)->inline()->required(),
        ];
    }

    /**
     * Daftar kategori: nama, arah, sumber otomatis, dan keadaan. Dapat dicari lewat nama.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort(fn (Builder $query) => $query->orderBy('arah')->orderBy('nama'))
                ->modifyQueryUsing(fn (Builder $query) => $query->with('jenisTagihan'))
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('arah')
                        ->label('Arah')
                        ->badge()
                        ->formatStateUsing(fn (ArahKategori $state): string => $state->label())
                        ->color(fn (ArahKategori $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('arah', ArahKategori::class)),
                    TextColumn::make('otomatis')
                        ->label('Otomatis')
                        ->state(fn (KategoriKas $record): ?string => match (true) {
                            $record->jenis_tagihan_id !== null => 'Jenis tagihan '.$record->jenisTagihan?->nama,
                            $record->kode !== null => 'Pengembalian uang',
                            default => null,
                        })
                        ->placeholder('-')
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_OTOMATIS)),
                    TextColumn::make('aktif')
                        ->label('Keadaan')
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                        ->color(fn (bool $state): string => $state ? 'success' : 'gray')
                        ->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (KategoriKas $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (KategoriKas $record): string => "Ubah Kategori {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (KategoriKas $record): array => ['nama' => $record->nama, 'arah' => $record->arah->value])
                    ->using(fn (KategoriKas $record, array $data): KategoriKas => JalankanAksi::coba(
                        fn () => app(SimpanKategoriKas::class)->handle(JalankanAksi::pelaku(), $data, $record),
                    )),
                Action::make('aturAktif')
                    ->label(fn (?KategoriKas $record): string => ($record->aktif ?? true) ? 'Nonaktifkan' : 'Aktifkan Kembali')
                    ->icon(fn (?KategoriKas $record): string => ($record->aktif ?? true) ? 'lucide-circle-pause' : 'lucide-circle-play')
                    ->color(fn (?KategoriKas $record): string => ($record->aktif ?? true) ? 'warning' : 'success')
                    ->visible(fn (KategoriKas $record): bool => Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (KategoriKas $record): string => ($record->aktif ? 'Nonaktifkan' : 'Aktifkan Kembali')." Kategori {$record->nama}?")
                    ->modalDescription(fn (KategoriKas $record): string => $record->aktif
                        ? 'Kategori nonaktif tidak dapat dipilih untuk catatan baru. Catatan lama tetap memakainya.'
                        : 'Kategori ini dapat dipilih lagi untuk catatan baru.')
                    ->action(function (KategoriKas $record): void {
                        JalankanAksi::coba(fn () => app(AturAktifKategoriKas::class)->handle(JalankanAksi::pelaku(), $record, ! $record->aktif));
                        Notification::make()->success()->title($record->fresh()?->aktif ? 'Kategori diaktifkan kembali.' : 'Kategori dinonaktifkan.')->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (KategoriKas $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (KategoriKas $record): string => "Hapus Kategori {$record->nama}?")
                    ->modalDescription('Hanya untuk kategori yang belum pernah dipakai. Penghapusan dicatat di log aktivitas.')
                    ->using(function (KategoriKas $record): bool {
                        JalankanAksi::coba(fn () => app(HapusKategoriKas::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada kategori')
            ->emptyStateDescription('Tambahkan kategori uang masuk (misalnya BOP, Infak) dan uang keluar (misalnya Honor Guru, ATK).');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageKategoriKas::route('/'),
        ];
    }
}
