<?php

namespace App\Filament\Resources\Surat\JenisSurat;

use App\Actions\Surat\HapusJenisSurat;
use App\Enums\Surat\SumberDataSurat;
use App\Enums\Surat\UkuranKertas;
use App\Filament\Clusters\MenuSurat;
use App\Filament\Forms\Select;
use App\Filament\Resources\Surat\JenisSurat\Pages\BuatJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\Pages\DaftarJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\Pages\UbahJenisSurat;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\Datatable;
use App\Filament\Support\EditorSurat;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Surat\JenisSurat;
use App\Support\Surat\IsianSurat;
use App\Support\Surat\PratinjauSurat;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Jenis Surat (alur 11): template diketik di editor. Aturannya ada di SimpanJenisSurat dan HapusJenisSurat.
 */
class JenisSuratResource extends Resource
{
    protected static ?string $model = JenisSurat::class;

    protected static ?string $cluster = MenuSurat::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-cog';

    protected static ?string $modelLabel = 'jenis surat';

    protected static ?string $pluralModelLabel = 'Jenis Surat';

    protected static ?string $navigationLabel = 'Jenis Surat';

    protected static ?string $slug = 'jenis';

    protected static ?int $navigationSort = 2;

    /**
     * Formulir tambah dan ubah jenis surat.
     */
    public static function form(Schema $schema): Schema
    {
        // Isian di kiri, panel Pratinjau di kanan (ui 2).
        return $schema->columns(1)->components([
            Grid::make(1)->extraAttributes(['class' => 'telaga-berpratinjau'])->schema([
                Group::make([
                    Section::make('Jenis Surat')->icon('lucide-file-cog')->columns(2)->schema([
                        TextInput::make('nama')->label('Nama')->placeholder('Surat Keterangan Aktif')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
                        TextInput::make('kode')->label('Kode di Nomor Surat')->placeholder('SKA')->required()->maxLength(10)
                            ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[A-Za-z0-9.\-]+', 'title' => 'Huruf, angka, titik, dan tanda hubung.', 'autocapitalize' => 'characters'])),
                        Select::make('sumber_data')->label('Sumber Data')->options(SumberDataSurat::pilihan())->default(SumberDataSurat::Murid->value)->required()->selectablePlaceholder(false)->live()
                            ->helperText('Menentukan isian yang dapat disisipkan, dan apakah murid atau pegawai dipilih saat surat dibuat.'),
                        Select::make('ukuran_kertas')->label('Ukuran Kertas Bawaan')->options(UkuranKertas::pilihan())->default(UkuranKertas::A4->value)->required()->selectablePlaceholder(false)->live(),
                        Toggle::make('aktif')->label('Aktif')->default(true)->helperText('Jenis yang tidak aktif tidak dapat dipilih untuk surat baru.'),
                    ]),
                    Section::make('Template')->icon('lucide-file-text')->afterHeader([AksiKartu::bilah()])
                        ->description('Kop surat dan blok tanda tangan dibuat sistem, jadi tidak perlu diketik. Tabel dengan baris judul dicetak bergaris, tanpa baris judul dicetak tanpa garis.')
                        ->schema([
                            EditorSurat::make('template', fn (Get $get): array => IsianSurat::daftar(SumberDataSurat::tryFrom((string) $get('sumber_data')) ?? SumberDataSurat::Tanpa))
                                ->hiddenLabel()->live(debounce: 1000),
                        ]),
                ]),
                View::make('filament.surat.lembar-pratinjau')->viewData(fn (Get $get, ?JenisSurat $record): array => [
                    'lembar' => app(PratinjauSurat::class)->template($record, $get('sumber_data'), $get('template'), $get('ukuran_kertas')),
                ]),
            ]),
        ]);
    }

    /**
     * Daftar jenis surat.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable()->sortable(),
                    TextColumn::make('sumber_data')->label('Sumber Data')->formatStateUsing(fn (SumberDataSurat $state): string => $state->label())->sortable(),
                    TextColumn::make('ukuran_kertas')->label('Kertas')->formatStateUsing(fn (UkuranKertas $state): string => $state->label())->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ]),
            [
                Action::make('pratinjau')
                    ->label('Pratinjau')
                    ->icon('lucide-eye')
                    ->visible(fn (JenisSurat $record): bool => Gate::allows('update', $record))
                    ->url(fn (JenisSurat $record): string => route('jenis-surat.pratinjau', $record), shouldOpenInNewTab: true),
                EditAction::make()
                    ->visible(fn (JenisSurat $record): bool => Gate::allows('update', $record))
                    ->url(fn (JenisSurat $record): string => self::getUrl('edit', ['record' => $record])),
                DeleteAction::make()
                    ->visible(fn (JenisSurat $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (JenisSurat $record): string => "Hapus {$record->nama}?")
                    ->modalDescription('Templatenya ikut terhapus.')
                    ->using(function (JenisSurat $record): bool {
                        JalankanAksi::coba(fn () => app(HapusJenisSurat::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada jenis surat')
            ->emptyStateDescription('Tambahkan jenis surat beserta templatenya sebelum membuat surat.');
    }

    /**
     * Daftar, tambah, dan ubah.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarJenisSurat::route('/'),
            'create' => BuatJenisSurat::route('/tambah'),
            'edit' => UbahJenisSurat::route('/{record}/ubah'),
        ];
    }
}
