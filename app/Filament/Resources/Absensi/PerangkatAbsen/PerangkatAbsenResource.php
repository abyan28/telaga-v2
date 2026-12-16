<?php

namespace App\Filament\Resources\Absensi\PerangkatAbsen;

use App\Actions\Absensi\SimpanPerangkatAbsen;
use App\Filament\Clusters\MenuAbsensiPegawai;
use App\Filament\Resources\Absensi\PerangkatAbsen\Pages\ManagePerangkatAbsen;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use App\Support\Absensi\PendaftaranKartu;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Perangkat Absensi (alur 10): akun HP absensi kartu NFC beserta titik lokasinya. Aturannya ada di
 * App\Actions\Absensi\SimpanPerangkatAbsen. Nomor kartu pegawai didaftarkan di halaman Pegawai.
 */
class PerangkatAbsenResource extends Resource
{
    protected static ?string $model = PerangkatAbsen::class;

    protected static ?string $cluster = MenuAbsensiPegawai::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-smartphone-nfc';

    protected static ?string $modelLabel = 'perangkat absensi';

    protected static ?string $pluralModelLabel = 'Perangkat Absensi';

    protected static ?string $navigationLabel = 'Perangkat Absensi';

    protected static ?string $slug = 'perangkat-absensi';

    protected static ?int $navigationSort = 4;

    /**
     * Perangkat beserta akun dan titiknya.
     *
     * @return Builder<PerangkatAbsen>
     */
    public static function getEloquentQuery(): Builder
    {
        return PerangkatAbsen::query()->with(['akun', 'titik']);
    }

    /**
     * Isian perangkat. Pilihan akun hanya memuat akun aktif yang bukan pegawai dan tidak wajib absen; aturan lengkapnya
     * (izin peran) diperiksa server di SimpanPerangkatAbsen.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')->label('Nama Perangkat')->placeholder('HP absensi pintu depan')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            Select::make('akun_id')
                ->label('Akun Perangkat')
                ->helperText('Akun khusus yang hanya berperan memakai layar absen kartu. Buat peran dan akunnya lebih dulu di Peran dan Manajemen Akun.')
                ->required()
                ->searchable()
                ->options(fn (?PerangkatAbsen $record): array => Akun::query()
                    ->where(fn (Builder $q) => $q->where('status', Akun::STATUS_AKTIF)->whereDoesntHave('pegawai')->where('wajib_absen', false)->whereDoesntHave('perangkatAbsen'))
                    ->when($record !== null, fn (Builder $q) => $q->orWhere('id', $record?->akun_id))
                    ->orderBy('nama')->limit(100)->get()
                    ->mapWithKeys(fn (Akun $akun): array => [$akun->id => "{$akun->nama} ({$akun->username})"])->all()),
            Select::make('titik_absen_id')
                ->label('Titik Lokasi')
                ->helperText('Titik tempat HP ini diletakkan. Absen dari HP ini tercatat di titik itu.')
                ->required()
                ->options(fn (): array => TitikAbsen::query()->aktif()->orderBy('nama')->pluck('nama', 'id')->all()),
            Toggle::make('aktif')->label('Aktif')->helperText('Perangkat yang dinonaktifkan langsung menolak semua tap.')->default(true),
        ];
    }

    /**
     * Daftar perangkat. Perangkat tidak punya aksi Hapus, hanya Ubah (termasuk menonaktifkan).
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->sortable(),
                    TextColumn::make('akun.nama')->label('Akun')->description(fn (PerangkatAbsen $record): string => (string) $record->akun->username)
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('akun')->whereColumn('akun.id', 'perangkat_absen.akun_id')->select('akun.nama'))),
                    TextColumn::make('titik.nama')->label('Titik Lokasi')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('titik_absen')->whereColumn('titik_absen.id', 'perangkat_absen.titik_absen_id')->select('titik_absen.nama'))),
                    TextColumn::make('layar')->label('Layar')->badge()
                        ->state(fn (PerangkatAbsen $record): string => app(PendaftaranKartu::class)->siap($record) ? 'Terbuka' : 'Tidak terbuka')
                        ->color(fn (string $state): string => $state === 'Terbuka' ? 'success' : 'gray'),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ]),
            [
                EditAction::make()
                    ->visible(fn (PerangkatAbsen $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (PerangkatAbsen $record): string => "Ubah Perangkat {$record->nama}")
                    ->schema(self::formulir())
                    ->using(fn (PerangkatAbsen $record, array $data): PerangkatAbsen => JalankanAksi::coba(fn () => app(SimpanPerangkatAbsen::class)->handle(JalankanAksi::pelaku(), $data, $record))),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada perangkat absensi')
            ->emptyStateDescription('Tambahkan akun HP absensi agar pegawai dapat absen dengan kartu.');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManagePerangkatAbsen::route('/')];
    }
}
