<?php

namespace App\Filament\Resources\Sistem\Peran;

use App\Actions\Sistem\HapusPeran;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\Peran\Pages\ManagePeran;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Sistem\Peran;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Halaman Manajemen Peran (alur 1): hanya Admin. Peran dibuat, diubah izinnya dengan kotak centang per modul,
 * dan dihapus. Admin tampil sebagai peran dikunci. Wali tidak tampil karena izinnya tetap.
 */
class PeranResource extends Resource
{
    protected static ?string $model = Peran::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-shield-check';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $modelLabel = 'peran';

    protected static ?string $pluralModelLabel = 'Manajemen Peran';

    protected static ?string $navigationLabel = 'Manajemen Peran';

    protected static ?string $slug = 'manajemen-peran';

    protected static ?int $navigationSort = 2;

    /**
     * Membatasi daftar pada semua peran kecuali Wali, dengan jumlah akun dan jumlah izin.
     *
     * @param  Builder<Peran>  $query
     * @return Builder<Peran>
     */
    public static function tanpaWali(Builder $query): Builder
    {
        return $query
            ->where(fn (Builder $q) => $q->whereNull('kode')->orWhere('kode', '!=', PeranBawaan::Wali->value))
            ->withCount(['akun', 'barisIzin']);
    }

    /**
     * Isian peran: nama, lalu kotak centang izin per modul. Kuncinya `izin.<modul>` agar setiap modul punya daftarnya sendiri.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        $bagianIzin = [];

        foreach (Izin::perModul() as $modul => $daftar) {
            $bagianIzin[] = Section::make($modul)
                ->icon('lucide-shield-check')
                ->collapsible()
                ->schema([
                    // Label tersembunyi tetap dibaca pembaca layar, jadi ditulis sendiri agar tidak menjadi "Ppdb".
                    CheckboxList::make('izin.'.self::kunciModul($modul))
                        ->label("Izin {$modul}")
                        ->hiddenLabel()
                        ->options(collect($daftar)->mapWithKeys(fn (Izin $izin): array => [$izin->value => self::labelIzin($izin)])->all())
                        ->bulkToggleable(),
                ]);
        }

        return [
            TextInput::make('nama')
                ->label('Nama Peran')
                ->required()
                ->maxLength(50)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            // Bagian modul berjajar dua kolom agar jendela lebar terisi dan tingginya kira-kira separuh.
            Grid::make(['default' => 1, 'md' => 2])->schema($bagianIzin),
        ];
    }

    /**
     * Isian formulir dari peran yang sudah ada: izinnya dikelompokkan per modul.
     *
     * @return array<string, mixed>
     */
    public static function isian(Peran $peran): array
    {
        $izin = [];

        foreach ($peran->daftarIzin() as $item) {
            $izin[self::kunciModul($item->modul())][] = $item->value;
        }

        return ['nama' => $peran->nama, 'izin' => $izin];
    }

    /**
     * Mengubah isian formulir menjadi daftar kode izin yang rata, untuk SimpanPeran.
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function daftarIzin(array $data): array
    {
        return array_values(array_unique(Arr::flatten($data['izin'] ?? [])));
    }

    /**
     * Penjelasan izin dengan keterangan batas datanya (alur 1, Batas data).
     */
    public static function labelIzin(Izin $izin): string
    {
        $label = $izin->label();

        if ($izin->khususWaliKelas()) {
            return "{$label} (hanya kelas Anda, khusus wali kelas)";
        }

        return $izin->lingkupKelas() ? "{$label} (hanya kelas Anda)" : $label;
    }

    /**
     * Daftar peran: jenis, jumlah akun, dan jumlah izin.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->modifyQueryUsing(self::tanpaWali(...))
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Peran')->weight('bold')->sortable(),
                    TextColumn::make('dikunci')
                        ->label('Jenis')
                        ->sortable()
                        ->badge()
                        ->formatStateUsing(fn (bool $state): string => $state ? 'Dikunci' : 'Dapat diubah')
                        ->color(fn (bool $state): string => $state ? 'gray' : 'primary'),
                    TextColumn::make('akun_count')->label('Jumlah Akun')->numeric()->sortable(),
                    TextColumn::make('izin')
                        ->label('Izin')
                        ->state(fn (Peran $peran): string => $peran->dikunci ? 'Semua izin' : $peran->baris_izin_count.' izin')
                        // Menurut jumlah izin, lalu nama bila jumlahnya sama. Peran terkunci ("Semua izin") dianggap paling banyak.
                        ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                            ->orderBy('peran.dikunci', $direction)
                            ->orderBy('baris_izin_count', $direction)
                            ->orderBy('peran.nama', $direction)),
                ]),
            [
                EditAction::make()
                    ->visible(fn (Peran $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (Peran $record): string => "Ubah Peran {$record->nama}")
                    ->modalWidth(Width::FourExtraLarge)
                    ->schema(self::formulir())
                    ->fillForm(fn (Peran $record): array => self::isian($record->load('barisIzin')))
                    ->using(fn (Peran $record, array $data): Peran => JalankanAksi::coba(
                        fn () => app(SimpanPeran::class)->handle(JalankanAksi::pelaku(), $record, $data['nama'], self::daftarIzin($data)),
                    ))
                    ->successNotificationTitle('Peran disimpan.'),
                DeleteAction::make()
                    ->visible(fn (Peran $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (Peran $record): string => "Hapus Peran {$record->nama}?")
                    ->modalDescription('Hanya peran yang tidak dipegang akun mana pun yang dapat dihapus. Penghapusan dicatat di log aktivitas.')
                    ->using(function (Peran $record): bool {
                        JalankanAksi::coba(fn () => app(HapusPeran::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada peran');
    }

    /**
     * Nama modul menjadi kunci isian yang aman, misalnya "Absensi murid" menjadi "absensi_murid".
     */
    private static function kunciModul(string $modul): string
    {
        return Str::slug($modul, '_');
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePeran::route('/'),
        ];
    }
}
