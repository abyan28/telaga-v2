<?php

namespace App\Filament\Resources\Absensi\JenisKetidakhadiran;

use App\Actions\Absensi\HapusJenisKetidakhadiran;
use App\Actions\Absensi\SimpanJenisKetidakhadiran;
use App\Filament\Clusters\MenuAbsensiPegawai;
use App\Filament\Resources\Absensi\JenisKetidakhadiran\Pages\ManageJenisKetidakhadiran;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\JenisKetidakhadiran;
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
 * Tab Jenis Ketidakhadiran (alur 10). Aturannya ada di SimpanJenisKetidakhadiran dan HapusJenisKetidakhadiran.
 */
class JenisKetidakhadiranResource extends Resource
{
    protected static ?string $model = JenisKetidakhadiran::class;

    protected static ?string $cluster = MenuAbsensiPegawai::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-tags';

    protected static ?string $modelLabel = 'jenis ketidakhadiran';

    protected static ?string $pluralModelLabel = 'Jenis Ketidakhadiran';

    protected static ?string $navigationLabel = 'Jenis Ketidakhadiran';

    protected static ?string $slug = 'jenis-ketidakhadiran';

    protected static ?int $navigationSort = 5;

    /**
     * Isian jenis ketidakhadiran.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')->label('Nama')->placeholder('Dinas luar')->required()->maxLength(50)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('batas_hari_tanpa_bukti')
                ->label('Batas Hari Tanpa Bukti')
                ->helperText('Pengajuan lebih panjang dari jumlah hari kerja ini wajib dilampiri bukti. Kosongkan jika bukti tidak pernah wajib.')
                ->integer()
                ->minValue(0)
                ->maxValue(255)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('urutan')
                ->label('Urutan di Rekap')
                ->required()
                ->integer()
                ->minValue(1)
                ->maxValue(255)
                ->default(fn (): int => (int) JenisKetidakhadiran::query()->max('urutan') + 1)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            Toggle::make('aktif')->label('Aktif')->default(true),
        ];
    }

    /**
     * Daftar jenis. Jenis yang sudah dipakai tidak punya aksi Hapus.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('urutan')
                ->columns([
                    TextColumn::make('urutan')->label('Urutan')->sortable(),
                    TextColumn::make('nama')->label('Nama')->weight('bold')->sortable(),
                    TextColumn::make('batas_hari_tanpa_bukti')->label('Batas Tanpa Bukti')->suffix(' hari kerja')->placeholder('Tidak wajib')->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (JenisKetidakhadiran $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (JenisKetidakhadiran $record): string => "Ubah Jenis {$record->nama}")
                    ->schema(self::formulir())
                    ->using(fn (JenisKetidakhadiran $record, array $data): JenisKetidakhadiran => JalankanAksi::coba(fn () => app(SimpanJenisKetidakhadiran::class)->handle(JalankanAksi::pelaku(), $data, $record))),
                DeleteAction::make()
                    ->visible(fn (JenisKetidakhadiran $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (JenisKetidakhadiran $record): string => "Hapus Jenis {$record->nama}?")
                    ->modalDescription('Jenis ini tidak dapat dipilih lagi.')
                    ->using(function (JenisKetidakhadiran $record): bool {
                        JalankanAksi::coba(fn () => app(HapusJenisKetidakhadiran::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada jenis ketidakhadiran');
    }

    /**
     * Hanya halaman daftar.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManageJenisKetidakhadiran::route('/')];
    }
}
