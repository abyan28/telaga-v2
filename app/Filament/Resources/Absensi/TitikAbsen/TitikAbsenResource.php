<?php

namespace App\Filament\Resources\Absensi\TitikAbsen;

use App\Actions\Absensi\HapusTitikAbsen;
use App\Actions\Absensi\SimpanTitikAbsen;
use App\Filament\Clusters\MenuAbsensiPegawai;
use App\Filament\Forms\PetaKoordinat;
use App\Filament\Resources\Absensi\TitikAbsen\Pages\ManageTitikAbsen;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\TitikAbsen;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Titik Lokasi (alur 10): titik tempat pegawai boleh absen, beserta radiusnya. Aturannya ada di
 * App\Actions\Absensi\SimpanTitikAbsen dan HapusTitikAbsen.
 */
class TitikAbsenResource extends Resource
{
    protected static ?string $model = TitikAbsen::class;

    protected static ?string $cluster = MenuAbsensiPegawai::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-map-pin';

    protected static ?string $modelLabel = 'titik lokasi';

    protected static ?string $pluralModelLabel = 'Titik Lokasi';

    protected static ?string $navigationLabel = 'Titik Lokasi';

    protected static ?string $slug = 'titik-lokasi';

    protected static ?int $navigationSort = 3;

    /**
     * Isian titik lokasi. Koordinat dapat disalin dari Google Maps (angka pertama lintang, kedua bujur).
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')->label('Nama Titik')->placeholder('Gedung 1')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            PetaKoordinat::make()->isian('lintang', 'bujur', 'radius')->denganLokasiSaya()->judul('Geser pin ke titik absen', 'Peta untuk memilih titik absen', 'titik absen'),
            TextInput::make('lintang')
                ->label('Lintang')
                ->helperText('Terisi dari peta. Dapat juga disalin dari Google Maps: klik kanan titik, lalu salin angka pertama, misalnya -6.3629569.')
                ->required()
                ->numeric()
                ->minValue(-90)
                ->maxValue(90)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('bujur')
                ->label('Bujur')
                ->helperText('Terisi dari peta. Dari Google Maps, angka kedua, misalnya 107.3782270.')
                ->required()
                ->numeric()
                ->minValue(-180)
                ->maxValue(180)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('radius')
                ->label('Radius (Meter)')
                ->helperText('Lingkaran di peta mengikuti radius. Perbesar jika pegawai di dalam gedung sering ditolak.')
                ->required()
                ->integer()
                ->minValue(5)
                ->maxValue(1000)
                ->default(TitikAbsen::RADIUS_BAWAAN)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            Toggle::make('aktif')->label('Aktif')->default(true),
        ];
    }

    /**
     * Daftar titik lokasi. Titik yang sudah dipakai tidak punya aksi Hapus.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->sortable(),
                    TextColumn::make('lintang')->label('Lintang')->sortable(),
                    TextColumn::make('bujur')->label('Bujur')->sortable(),
                    TextColumn::make('radius')->label('Radius')->suffix(' m')->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (TitikAbsen $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (TitikAbsen $record): string => "Ubah Titik {$record->nama}")
                    ->schema(self::formulir())
                    ->using(fn (TitikAbsen $record, array $data): TitikAbsen => JalankanAksi::coba(fn () => app(SimpanTitikAbsen::class)->handle(JalankanAksi::pelaku(), $data, $record))),
                DeleteAction::make()
                    ->visible(fn (TitikAbsen $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (TitikAbsen $record): string => "Hapus Titik {$record->nama}?")
                    ->modalDescription('Pegawai tidak dapat absen di titik ini lagi.')
                    ->using(function (TitikAbsen $record): bool {
                        JalankanAksi::coba(fn () => app(HapusTitikAbsen::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada titik lokasi')
            ->emptyStateDescription('Tambahkan satu titik per gedung agar pegawai dapat absen.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManageTitikAbsen::route('/')];
    }
}
