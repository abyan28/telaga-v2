<?php

namespace App\Filament\Resources\Ppdb\JenisDokumen;

use App\Actions\Ppdb\AturAktifJenisDokumen;
use App\Actions\Ppdb\HapusJenisDokumen;
use App\Actions\Ppdb\SimpanJenisDokumen;
use App\Filament\Clusters\MenuPpdb;
use App\Filament\Resources\Ppdb\JenisDokumen\Pages\ManageJenisDokumen;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Ppdb\JenisDokumen;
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
 * Halaman Jenis Dokumen PPDB (spec 4.1): daftar, tambah, ubah nama, aktif/nonaktif, dan hapus jenis dokumen.
 * Pemegang `ppdb.lihat` hanya melihat. Semua aturan ada di App\Actions\Ppdb.
 */
class JenisDokumenResource extends Resource
{
    protected static ?string $model = JenisDokumen::class;

    protected static ?string $cluster = MenuPpdb::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-text';

    protected static ?string $modelLabel = 'jenis dokumen';

    protected static ?string $pluralModelLabel = 'Jenis Dokumen';

    protected static ?string $navigationLabel = 'Jenis Dokumen';

    protected static ?string $slug = 'jenis-dokumen';

    protected static ?int $navigationSort = 3;

    /**
     * Isian jenis dokumen: nama saja. Kodenya dibuat sistem.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')
                ->label('Nama')
                ->placeholder('KTP Orang Tua')
                ->required()
                ->maxLength(100)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Daftar jenis dokumen. Barisnya sedikit, jadi bilah alat hanya tombol tambah.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('id')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->sortable(),
                    TextColumn::make('bawaan')
                        ->label('Asal')
                        ->state(fn (JenisDokumen $jenis): string => $jenis->bawaan() ? 'Bawaan' : 'Tambahan')
                        ->sortable(query: UrutKolom::menurutRumus("kode IN ('kartu_keluarga', 'akta_kelahiran', 'foto_anak')")),
                    TextColumn::make('periode_count')
                        ->label('Dipakai Periode')
                        ->counts('periode')
                        ->numeric()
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
                    ->visible(fn (JenisDokumen $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (JenisDokumen $record): string => "Ubah Jenis Dokumen {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (JenisDokumen $record): array => ['nama' => $record->nama])
                    ->using(fn (JenisDokumen $record, array $data): JenisDokumen => JalankanAksi::coba(
                        fn () => app(SimpanJenisDokumen::class)->handle(JalankanAksi::pelaku(), $data, $record),
                    )),
                Action::make('aturAktif')
                    ->label(fn (?JenisDokumen $record): string => ($record->aktif ?? true) ? 'Nonaktifkan' : 'Aktifkan Kembali')
                    ->icon(fn (?JenisDokumen $record): string => ($record->aktif ?? true) ? 'lucide-circle-pause' : 'lucide-circle-play')
                    ->color(fn (?JenisDokumen $record): string => ($record->aktif ?? true) ? 'warning' : 'success')
                    ->visible(fn (JenisDokumen $record): bool => Gate::allows('update', $record) && ! $record->bawaan())
                    ->requiresConfirmation()
                    ->modalHeading(fn (JenisDokumen $record): string => ($record->aktif ? 'Nonaktifkan' : 'Aktifkan Kembali')." Jenis {$record->nama}?")
                    ->modalDescription(fn (JenisDokumen $record): string => $record->aktif
                        ? 'Jenis nonaktif tidak dapat dipilih untuk periode baru. Periode yang sudah memakainya tidak berubah.'
                        : 'Jenis ini dapat dipilih lagi untuk periode.')
                    ->action(function (JenisDokumen $record): void {
                        JalankanAksi::coba(fn () => app(AturAktifJenisDokumen::class)->handle(JalankanAksi::pelaku(), $record, ! $record->aktif));
                        Notification::make()->success()->title($record->fresh()?->aktif ? 'Jenis dokumen diaktifkan kembali.' : 'Jenis dokumen dinonaktifkan.')->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (JenisDokumen $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (JenisDokumen $record): string => "Hapus Jenis Dokumen {$record->nama}?")
                    ->modalDescription('Hanya untuk jenis yang belum pernah dipakai. Penghapusan dicatat di log aktivitas.')
                    ->using(function (JenisDokumen $record): bool {
                        JalankanAksi::coba(fn () => app(HapusJenisDokumen::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada jenis dokumen')
            ->emptyStateDescription('Jenis bawaan dipasang saat pemasangan. Tambahkan dokumen lain dengan tombol di kanan atas.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageJenisDokumen::route('/'),
        ];
    }
}
