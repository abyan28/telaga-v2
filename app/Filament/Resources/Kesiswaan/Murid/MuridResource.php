<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\Izin;
use App\Filament\Resources\Kesiswaan\Murid\Pages\BuatMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\UbahMurid;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\TabAsal;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Sistem\Akun;
use App\Support\Ekspor\DataLengkap\DataLengkapMurid;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Murid (alur 4): daftar murid, biodata lengkap, status, dan riwayat kelas. Murid yang tampil mengikuti batas data
 * akun (semua murid, atau murid kelas yang diampu). Hanya pemegang izin murid.ubah yang melihat tombol tambah dan ubah.
 * Semua aturan ada di App\Actions\Kesiswaan.
 */
class MuridResource extends Resource
{
    protected static ?string $model = Murid::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-graduation-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?string $modelLabel = 'murid';

    protected static ?string $pluralModelLabel = 'Murid';

    protected static ?string $navigationLabel = 'Murid';

    protected static ?string $slug = 'murid';

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'nama_lengkap';

    /**
     * Murid yang boleh dilihat akun yang sedang masuk (batas data, alur 1).
     *
     * @return Builder<Murid>
     */
    public static function getEloquentQuery(): Builder
    {
        $akun = Auth::user();

        $kueri = Murid::query();

        return $akun instanceof Akun ? $kueri->dapatDilihatOleh($akun) : $kueri;
    }

    /**
     * Kelas tahun ajaran Aktif yang muncul di saringan Kelas: semua bagi pemegang izin semua kelas, dan hanya kelas
     * yang pernah atau sedang diampu bagi guru (sejalan dengan batas data daftar).
     *
     * @return array<int, string>
     */
    public static function pilihanKelas(): array
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun) {
            return [];
        }

        return Kelas::query()
            ->dapatDipilihOleh($akun, Izin::MuridLihatKelas, termasukLampau: true)
            ->whereHas('tahunAjaran', fn (Builder $tahun) => $tahun->whereKey(TahunAjaran::aktif()?->id))
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * Formulir Tambah dan Ubah.
     */
    public static function form(Schema $schema): Schema
    {
        return MuridForm::skema($schema, $schema->getRecord() === null);
    }

    /**
     * Rincian di halaman Lihat.
     */
    public static function infolist(Schema $schema): Schema
    {
        return MuridInfolist::skema($schema);
    }

    /**
     * Daftar murid dengan kelas hari ini. Pencarian meliputi nama, NIS, NISN, dan NIK.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama_lengkap')
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['penempatanHariIni.kelas', ...(self::bolehLihatAkunWali() ? ['wali'] : [])]))
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Nama')->weight('bold')->searchable(['nama_lengkap', 'nis', 'nisn', 'nik'])->sortable(),
                    TextColumn::make('nis')->label('NIS')->placeholder('-')->toggleable()->sortable(),
                    TextColumn::make('kelas')
                        ->label('Kelas')
                        ->state(fn (Murid $murid): ?string => $murid->penempatanHariIni?->kelas?->nama)
                        ->placeholder('Belum ditempatkan')
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => PenempatanKelas::query()
                            ->join('kelas', 'kelas.id', '=', 'penempatan_kelas.kelas_id')
                            ->whereColumn('penempatan_kelas.murid_id', 'murid.id')
                            ->berlakuPada(now())
                            ->orderByDesc('penempatan_kelas.tanggal_mulai')
                            ->limit(1)
                            ->select('kelas.nama'))),
                    TextColumn::make('jenis_kelamin')
                        ->label('L/P')
                        ->formatStateUsing(fn (JenisKelamin $state): string => $state->value)
                        ->toggleable()
                        ->sortable(),
                    TextColumn::make('usia')
                        ->label('Usia')
                        ->state(fn (Murid $murid): ?string => $murid->usiaPada() === null ? null : $murid->usiaPada().' th')
                        ->placeholder('-')
                        ->toggleable()
                        // Usia naik = tanggal lahir turun. Murid tanpa tanggal lahir di akhir.
                        ->sortable(query: fn (Builder $query, string $direction): Builder => $query
                            ->orderByRaw('murid.tanggal_lahir IS NULL')
                            ->orderBy('murid.tanggal_lahir', $direction === 'desc' ? 'asc' : 'desc')),
                    TextColumn::make('status')
                        ->label('Status')
                        ->sortable(query: UrutKolom::menurutEnum('murid.status', StatusMurid::class))
                        ->badge()
                        ->formatStateUsing(fn (StatusMurid $state): string => $state->label())
                        ->color(fn (StatusMurid $state): string => $state->warna()),
                    // Akun wali tertaut (Task 14.13), tersembunyi bawaan dan hanya bagi pemegang izin akun wali.
                    TextColumn::make('akun_wali')
                        ->label('Akun Wali')
                        ->state(fn (Murid $murid): ?string => $murid->wali->first()?->nama)
                        ->placeholder('Belum punya')
                        ->visible(fn (): bool => self::bolehLihatAkunWali())
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Akun::query()
                            ->join('wali_murid', 'wali_murid.akun_id', '=', 'akun.id')
                            ->whereColumn('wali_murid.murid_id', 'murid.id')
                            ->limit(1)
                            ->select('akun.nama'))),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->options(fn (): array => self::pilihanKelas())
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('penempatanHariIni', fn (Builder $p) => $p->where('kelas_id', $data['value']))
                            : $query),
                    SelectFilter::make('tingkat')
                        ->label('Tingkat')
                        ->options(fn (): array => Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all())
                        ->query(fn (Builder $query, array $data): Builder => filled($data['value'] ?? null)
                            ? $query->whereHas('penempatanHariIni', fn (Builder $p) => $p->whereHas('kelas', fn (Builder $k) => $k->where('tingkat_id', $data['value'])))
                            : $query),
                    SelectFilter::make('jenis_kelamin')->label('Jenis Kelamin')->options(JenisKelamin::pilihan()),
                    Filter::make('belum_nisn')
                        ->label('Belum Punya NISN')
                        ->toggle()
                        ->query(fn (Builder $query): Builder => $query->where(fn (Builder $kosong) => $kosong->whereNull('murid.nisn')->orWhere('murid.nisn', ''))),
                    Filter::make('belum_akun_wali')
                        ->label('Belum Punya Akun Wali')
                        ->toggle()
                        ->visible(fn (): bool => self::bolehLihatAkunWali())
                        ->query(fn (Builder $query): Builder => $query->whereDoesntHave('wali')),
                ]),
            [
                ViewAction::make()->url(fn (Murid $record, Table $table): string => TabAsal::tautan(LihatMurid::getUrl(['record' => $record]), $table)),
                EditAction::make(),
            ],
        ), Datatable::MODE_IKON, 'murid', new DataLengkapMurid, [AksiEksporEmis::buat()])
            ->emptyStateHeading('Belum ada murid')
            ->emptyStateDescription('Tambahkan murid dengan tombol di kanan atas, atau impor dari Excel.');
    }

    /**
     * Apakah akun yang masuk boleh melihat akun wali murid: pemegang `akun_wali.lihat` atau `akun_wali.kelola`
     * (bawaan Operator, Kepala RA, dan Admin). Guru dan Bendahara tidak.
     */
    public static function bolehLihatAkunWali(): bool
    {
        return Gate::any(['akun_wali.lihat', 'akun_wali.kelola']);
    }

    /**
     * Tanpa relation manager bawaan: Riwayat Kelas dan Surat dipasang LihatMurid sebagai tab profil (Task 11.7),
     * dan halaman Ubah tidak menampilkannya di bawah formulir.
     *
     * @return array<int, class-string>
     */
    public static function getRelations(): array
    {
        return [];
    }

    /**
     * Halaman daftar, tambah, lihat, dan ubah.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarMurid::route('/'),
            'create' => BuatMurid::route('/tambah'),
            'view' => LihatMurid::route('/{record}'),
            'edit' => UbahMurid::route('/{record}/ubah'),
        ];
    }
}
