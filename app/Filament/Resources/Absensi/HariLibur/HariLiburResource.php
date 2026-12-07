<?php

namespace App\Filament\Resources\Absensi\HariLibur;

use App\Actions\Absensi\HapusHariLibur;
use App\Actions\Absensi\SimpanHariLibur;
use App\Filament\Resources\Absensi\HariLibur\Pages\ManageHariLibur;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\HariLibur;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Hari Libur (alur 8): daftar, tambah, ubah, dan hapus hari libur untuk semua kelas.
 * Pemegang `absensi.lihat` hanya melihat. Semua aturan ada di App\Actions\Absensi.
 */
class HariLiburResource extends Resource
{
    protected static ?string $model = HariLibur::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-off';

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $modelLabel = 'hari libur';

    protected static ?string $pluralModelLabel = 'Hari Libur';

    protected static ?string $navigationLabel = 'Hari Libur';

    protected static ?string $slug = 'hari-libur';

    protected static ?int $navigationSort = 3;

    /**
     * Isian hari libur. Pilihan hapus absensi hanya muncul jika rentang yang dipilih sudah berisi absensi.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('keterangan')
                ->label('Keterangan')
                ->placeholder('Libur Idulfitri')
                ->required()
                ->maxLength(150)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            DatePicker::make('tanggal_mulai')->label('Tanggal mulai')->native(false)->displayFormat('d/m/Y')->required()->live(),
            DatePicker::make('tanggal_selesai')
                ->label('Tanggal selesai')
                ->helperText('Untuk libur satu hari, isi sama dengan tanggal mulai.')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->required()
                ->afterOrEqual('tanggal_mulai')
                ->validationMessages(['after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.'])
                ->live(),
            Toggle::make('pegawai_tetap_masuk')
                ->label('Pegawai tetap masuk')
                ->helperText('Libur untuk murid, tetapi pegawai tetap wajib absen (misalnya menyiapkan semester berikutnya).'),
            Toggle::make('hapus_absensi')
                ->label('Hapus catatan absensi pada tanggal ini')
                ->helperText('Sudah ada absensi pada tanggal ini. Absensinya dihapus jika dikonfirmasi.')
                ->visible(fn (Get $get): bool => self::absensiTerdampak($get('tanggal_mulai'), $get('tanggal_selesai')) > 0),
        ];
    }

    /**
     * Isian formulir dari hari libur yang sudah ada, untuk dialog Ubah.
     *
     * @return array<string, mixed>
     */
    public static function isian(HariLibur $hariLibur): array
    {
        return [
            'keterangan' => $hariLibur->keterangan,
            'tanggal_mulai' => $hariLibur->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $hariLibur->tanggal_selesai->toDateString(),
            'pegawai_tetap_masuk' => $hariLibur->pegawai_tetap_masuk,
        ];
    }

    /**
     * Banyak catatan absensi pada rentang isian. Nol bila tanggal belum lengkap.
     */
    public static function absensiTerdampak(mixed $mulai, mixed $selesai): int
    {
        if (! is_string($mulai) || ! is_string($selesai) || $mulai === '' || $selesai === '' || $selesai < $mulai) {
            return 0;
        }

        return app(SimpanHariLibur::class)->jumlahAbsensi(Carbon::parse($mulai), Carbon::parse($selesai));
    }

    /**
     * Daftar hari libur: terbaru di atas, dengan rentang, banyak hari, dan tanda pegawai tetap masuk.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('tanggal_mulai', 'desc')
                ->columns([
                    TextColumn::make('keterangan')->label('Keterangan')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('tanggal_mulai')->label('Mulai')->date('d/m/Y')->sortable(),
                    TextColumn::make('tanggal_selesai')->label('Selesai')->date('d/m/Y')->sortable(),
                    TextColumn::make('jumlah_hari')
                        ->label('Jumlah Hari')
                        ->state(fn (HariLibur $record): string => $record->jumlahHari().' hari')
                        ->sortable(query: fn (Builder $query, string $arah): Builder => $query->orderByRaw('DATEDIFF(tanggal_selesai, tanggal_mulai) '.($arah === 'desc' ? 'desc' : 'asc'))),
                    IconColumn::make('pegawai_tetap_masuk')->label('Pegawai Tetap Masuk')->boolean()->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (HariLibur $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (HariLibur $record): string => "Ubah Hari Libur {$record->keterangan}")
                    ->schema(self::formulir())
                    ->fillForm(fn (HariLibur $record): array => self::isian($record))
                    ->using(function (HariLibur $record, array $data): HariLibur {
                        $hapus = (bool) ($data['hapus_absensi'] ?? false);
                        unset($data['hapus_absensi']);

                        return JalankanAksi::coba(fn () => app(SimpanHariLibur::class)->handle(JalankanAksi::pelaku(), $data, $record, $hapus));
                    }),
                DeleteAction::make()
                    ->visible(fn (HariLibur $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (HariLibur $record): string => "Hapus Hari Libur {$record->keterangan}?")
                    ->modalDescription('Tanggalnya kembali menjadi hari sekolah biasa. Penghapusan dicatat di log aktivitas.')
                    ->using(function (HariLibur $record): bool {
                        JalankanAksi::coba(fn () => app(HapusHariLibur::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada hari libur')
            ->emptyStateDescription('Tambahkan hari libur, misalnya libur semester, libur Ramadan, atau libur Idulfitri.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageHariLibur::route('/'),
        ];
    }
}
