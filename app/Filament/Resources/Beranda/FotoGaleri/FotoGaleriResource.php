<?php

namespace App\Filament\Resources\Beranda\FotoGaleri;

use App\Actions\Beranda\HapusFotoGaleri;
use App\Filament\Resources\Beranda\FotoGaleri\Pages\DaftarFotoGaleri;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Models\Beranda\FotoGaleri;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Menu Galeri (alur 13, spec 9.3): foto kegiatan untuk situs web. Foto hanya diunggah dan dihapus.
 */
class FotoGaleriResource extends Resource
{
    protected static ?string $model = FotoGaleri::class;

    protected static string|UnitEnum|null $navigationGroup = 'Situs Sekolah';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-images';

    protected static ?string $modelLabel = 'foto galeri';

    protected static ?string $pluralModelLabel = 'Galeri';

    protected static ?string $navigationLabel = 'Galeri';

    protected static ?string $slug = 'galeri';

    protected static ?int $navigationSort = 3;

    /**
     * Daftar foto, kegiatan terbaru di atas.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort(fn ($query) => $query->orderByDesc('tanggal_kegiatan')->orderByDesc('id'))
                ->columns([
                    ImageColumn::make('berkas')->label('Foto')->disk('public')->visibility('public')->imageHeight(56)->imageWidth(80),
                    TextColumn::make('nama_kegiatan')->label('Nama Kegiatan')->weight('bold')->wrap()->searchable()->sortable(),
                    TextColumn::make('tanggal_kegiatan')->label('Tanggal Kegiatan')->date('d/m/Y')->sortable(),
                ]),
            [
                DeleteAction::make()
                    ->visible(fn (FotoGaleri $record): bool => Gate::allows('delete', $record))
                    ->modalHeading('Hapus Foto?')
                    ->modalDescription(fn (FotoGaleri $record): string => "Foto {$record->nama_kegiatan} dihapus permanen dari situs.")
                    ->using(function (FotoGaleri $record): bool {
                        JalankanAksi::coba(fn () => app(HapusFotoGaleri::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada foto galeri')
            ->emptyStateDescription('Bagian Galeri di situs tampil setelah ada foto.');
    }

    /**
     * Hanya halaman daftar. Unggah memakai jendela.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => DaftarFotoGaleri::route('/')];
    }
}
