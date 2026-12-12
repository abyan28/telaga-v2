<?php

namespace App\Filament\Resources\Beranda\Berita;

use App\Actions\Beranda\HapusBerita;
use App\Actions\Beranda\UbahStatusBerita;
use App\Enums\Beranda\StatusBerita;
use App\Filament\Resources\Beranda\Berita\Pages\BuatBerita;
use App\Filament\Resources\Beranda\Berita\Pages\DaftarBerita;
use App\Filament\Resources\Beranda\Berita\Pages\UbahBerita;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\EditorSurat;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Beranda\Berita;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Menu Berita (alur 13, spec 9.3). Aturannya ada di SimpanBerita, UbahStatusBerita, dan HapusBerita.
 */
class BeritaResource extends Resource
{
    protected static ?string $model = Berita::class;

    protected static string|UnitEnum|null $navigationGroup = 'Situs Sekolah';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-newspaper';

    protected static ?string $modelLabel = 'berita';

    protected static ?string $pluralModelLabel = 'Berita';

    protected static ?string $navigationLabel = 'Berita';

    protected static ?string $slug = 'berita';

    protected static ?int $navigationSort = 2;

    /**
     * Formulir tambah dan ubah berita.
     */
    public static function form(Schema $schema): Schema
    {
        // Isian di kiri, panel Pratinjau di kanan (ui 2).
        return $schema->columns(1)->components([
            Grid::make(1)->extraAttributes(['class' => 'telaga-berpratinjau'])->schema([
                Section::make('Berita')->icon('lucide-newspaper')
                    ->description('Berita yang diterbitkan dapat dilihat siapa saja.')
                    ->schema([
                        TextInput::make('judul')->label('Judul')->required()->maxLength(150)->extraInputAttributes(ValidasiPeramban::atribut()),
                        FileUpload::make('foto_sampul')->label('Foto Sampul')
                            ->helperText('Tidak wajib. JPG, PNG, atau WebP, paling besar 10 MB.')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                            ->maxSize(10240)
                            ->disk('public')
                            ->visibility('public')
                            ->storeFiles(false),
                        EditorSurat::make('isi')->label('Isi'),
                    ]),
                View::make('filament.situs.lembar-pratinjau'),
            ]),
        ]);
    }

    /**
     * Daftar berita, terbaru dibuat di atas.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('id', 'desc')
                ->columns([
                    TextColumn::make('judul')->label('Judul')->weight('bold')->wrap()->searchable()->sortable(),
                    TextColumn::make('status')->label('Status')->badge()
                        ->formatStateUsing(fn (StatusBerita $state): string => $state->label())
                        ->color(fn (StatusBerita $state): string => $state === StatusBerita::Terbit ? 'success' : 'gray')
                        ->sortable(),
                    TextColumn::make('terbit_pada')->label('Terbit Pada')->date('d/m/Y')->placeholder('-')->sortable(),
                ]),
            [
                Action::make('lihat')
                    ->label('Lihat di Situs')
                    ->icon('lucide-external-link')
                    ->visible(fn (Berita $record): bool => $record->status === StatusBerita::Terbit)
                    ->url(fn (Berita $record): string => route('berita.isi', $record->slug), shouldOpenInNewTab: true),
                self::aksiStatus('terbitkan', 'Terbitkan', 'lucide-send', StatusBerita::Terbit, 'Berita akan tampil di situs dan dapat dilihat siapa saja.'),
                self::aksiStatus('jadikanDraf', 'Jadikan Draf', 'lucide-eye-off', StatusBerita::Draf, 'Berita tidak lagi tampil di situs.'),
                EditAction::make()
                    ->visible(fn (Berita $record): bool => Gate::allows('update', $record)),
                DeleteAction::make()
                    ->visible(fn (Berita $record): bool => Gate::allows('delete', $record))
                    ->modalHeading('Hapus Berita?')
                    ->modalDescription(fn (Berita $record): string => "\"{$record->judul}\" dan foto sampulnya dihapus permanen.")
                    ->using(function (Berita $record): bool {
                        JalankanAksi::coba(fn () => app(HapusBerita::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada berita')
            ->emptyStateDescription('Bagian Berita di situs tampil setelah ada berita yang terbit.');
    }

    /**
     * Tombol Terbitkan atau Jadikan Draf, hanya tampil pada berita yang belum berstatus itu.
     */
    private static function aksiStatus(string $nama, string $label, string $ikon, StatusBerita $status, string $keterangan): Action
    {
        return Action::make($nama)
            ->label($label)
            ->icon($ikon)
            ->visible(fn (Berita $record): bool => $record->status !== $status && Gate::allows('update', $record))
            ->requiresConfirmation()
            ->modalHeading($label.' Berita?')
            ->modalDescription($keterangan)
            ->action(function (Berita $record) use ($status): void {
                JalankanAksi::coba(fn () => app(UbahStatusBerita::class)->handle(JalankanAksi::pelaku(), $record, $status));
                Notification::make()->success()->title($status === StatusBerita::Terbit ? 'Berita diterbitkan.' : 'Berita dijadikan draf.')->send();
            });
    }

    /**
     * Daftar, tambah, dan ubah.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarBerita::route('/'),
            'create' => BuatBerita::route('/tambah'),
            'edit' => UbahBerita::route('/{record}/ubah'),
        ];
    }
}
