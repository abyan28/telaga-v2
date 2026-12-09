<?php

namespace App\Filament\Resources\Sistem\ProfilPegawai;

use App\Actions\Sistem\SimpanProfilPegawai;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\StatusKepegawaian;
use App\Filament\Resources\Sistem\ProfilPegawai\Pages\ManageProfilPegawai;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Sistem\Akun;
use App\Models\Sistem\ProfilPegawai;
use App\Support\Ekspor\DataLengkap\DataLengkapPegawai;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Profil Pegawai (alur 10, spec 4A.5): data kepegawaian setiap akun guru dan staf. Dilihat dan diubah
 * pemegang izin pegawai.kelola (bawaan Operator dan Admin). Halaman ini memakai model Akun, jadi izinnya
 * diperiksa langsung di sini dan di SimpanProfilPegawai, bukan lewat AkunPolicy.
 */
class ProfilPegawaiResource extends Resource
{
    protected static ?string $model = Akun::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-id-card';

    protected static string|UnitEnum|null $navigationGroup = 'Kepegawaian';

    protected static ?string $modelLabel = 'profil pegawai';

    protected static ?string $pluralModelLabel = 'Profil Pegawai';

    protected static ?string $navigationLabel = 'Profil Pegawai';

    protected static ?string $slug = 'profil-pegawai';

    protected static ?int $navigationSort = 1;

    /**
     * Akun guru dan staf beserta profilnya.
     *
     * @return Builder<Akun>
     */
    public static function getEloquentQuery(): Builder
    {
        return Akun::query()->staf()->with(['peran', 'profilPegawai']);
    }

    /**
     * Halaman hanya untuk pemegang izin pegawai.kelola.
     */
    public static function canViewAny(): bool
    {
        return Auth::user()?->can('pegawai.kelola') ?? false;
    }

    /**
     * Tidak ada tombol tambah: profil dibuat dari baris akunnya.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Mengubah profil hanya untuk pemegang izin, pada akun guru atau staf.
     */
    public static function canEdit(Model $record): bool
    {
        return $record instanceof Akun && Gate::allows('simpan', [ProfilPegawai::class, $record]);
    }

    /**
     * Akun tidak dihapus lewat halaman ini.
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Isian profil pegawai, dipakai halaman ini dan aksi Lengkapi Profil di Manajemen Akun.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Section::make('Jabatan')->icon('lucide-briefcase')->columns(2)->schema([
                TextInput::make('jabatan')->label('Jabatan')->helperText('Misalnya Kepala RA atau Guru. Dipakai di surat.')->maxLength(100),
                TextInput::make('nip')->label('NIP')->maxLength(30),
                Select::make('status_kepegawaian')->label('Status Kepegawaian')->options(StatusKepegawaian::pilihan()),
                DatePicker::make('mulai_mengajar')->label('Mulai Mengajar')->native(false)->displayFormat('d/m/Y'),
                Toggle::make('sertifikasi_pendidik')->label('Sudah Sertifikasi Pendidik'),
                Toggle::make('wajib_absen')
                    ->label('Wajib Absen')
                    ->helperText(fn (?Akun $record): string => $record?->selaluWajibAbsen() ? 'Guru dan Kepala RA selalu wajib absen.' : 'Nyalakan agar akun ini absen lewat menu Absen Saya.')
                    ->disabled(fn (?Akun $record): bool => (bool) $record?->selaluWajibAbsen())
                    ->dehydrated(),
            ]),
            Section::make('Identitas')->icon('lucide-user-round')->columns(2)->schema([
                TextInput::make('gelar')->label('Gelar di Belakang Nama')->helperText('Misalnya S.Pd.')->maxLength(50),
                Select::make('jenis_kelamin')->label('Jenis Kelamin')->options(JenisKelamin::pilihan()),
                TextInput::make('nik')->label('NIK')->inputMode('numeric')->maxLength(16)
                    ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]{16}', 'title' => 'NIK harus 16 angka.'])),
                TextInput::make('nuptk')->label('NUPTK')->inputMode('numeric')->maxLength(20)
                    ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]{1,20}', 'title' => 'NUPTK hanya berisi angka.'])),
                TextInput::make('tempat_lahir')->label('Tempat Lahir')->maxLength(100),
                DatePicker::make('tanggal_lahir')->label('Tanggal Lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                Select::make('pendidikan_terakhir')->label('Pendidikan Terakhir')->options(PendidikanOrangTua::pilihan()),
                TextInput::make('jurusan')->label('Jurusan')->maxLength(100),
                Textarea::make('alamat')->label('Alamat')->maxLength(255)->columnSpanFull(),
            ]),
        ];
    }

    /**
     * Isian formulir dari profil yang sudah ada (hanya tanda wajib absen jika akun belum punya profil).
     *
     * @return array<string, mixed>
     */
    public static function isian(Akun $akun): array
    {
        return ($akun->profilPegawai?->ringkasan() ?? []) + ['wajib_absen' => $akun->wajib_absen || $akun->selaluWajibAbsen()];
    }

    /**
     * Aksi Lengkapi Profil atau Ubah Profil, dipasang di baris akun. Dipakai halaman ini dan Manajemen Akun.
     */
    public static function aksiProfil(): Action
    {
        return Action::make('profil')
            ->modalSubmitActionLabel('Simpan')
            ->label(fn (?Akun $record): string => $record?->profilPegawai === null ? 'Lengkapi Profil' : 'Ubah Profil')
            ->icon('lucide-id-card')
            ->visible(fn (?Akun $record): bool => $record !== null && static::canEdit($record))
            ->modalHeading(fn (?Akun $record): string => ($record?->profilPegawai === null ? 'Lengkapi' : 'Ubah').' Profil Pegawai'.($record === null ? '' : " {$record->nama}"))
            ->modalWidth('3xl')
            ->schema(self::formulir())
            ->fillForm(fn (?Akun $record): array => $record === null ? [] : self::isian($record))
            ->action(function (Akun $record, array $data): void {
                JalankanAksi::coba(fn () => app(SimpanProfilPegawai::class)->handle(JalankanAksi::pelaku(), $record, $data));
                Notification::make()->success()->title("Profil pegawai {$record->nama} disimpan.")->send();
            });
    }

    /**
     * Daftar akun guru dan staf dengan jabatan, NIP, dan kelengkapan profilnya.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->searchable()->weight('bold')->sortable(),
                    TextColumn::make('profilPegawai.jabatan')->label('Jabatan')->placeholder('-')->searchable()->sortable(),
                    TextColumn::make('profilPegawai.nip')->label('NIP')->placeholder('-')->searchable()->toggleable()->sortable(),
                    TextColumn::make('profilPegawai.status_kepegawaian')
                        ->label('Status Kepegawaian')
                        ->badge()
                        ->color('gray')
                        ->formatStateUsing(fn (mixed $state): ?string => $state instanceof StatusKepegawaian ? $state->label() : null)
                        ->placeholder('-')
                        ->toggleable()
                        ->sortable(),
                    TextColumn::make('profilPegawai.pendidikan_terakhir')
                        ->label('Pendidikan')
                        ->formatStateUsing(fn (mixed $state): ?string => $state instanceof PendidikanOrangTua ? $state->label() : null)
                        ->placeholder('-')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(),
                    TextColumn::make('profilPegawai.mulai_mengajar')->label('Mulai Mengajar')->date('d/m/Y')->placeholder('-')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    IconColumn::make('wajib_absen')->label('Wajib Absen')->boolean()->toggleable()->sortable(),
                    TextColumn::make('profil')
                        ->label('Profil')
                        ->badge()
                        ->state(fn (Akun $record): string => $record->profilPegawai === null ? 'Belum diisi' : 'Sudah diisi')
                        ->color(fn (string $state): string => $state === 'Sudah diisi' ? 'success' : 'warning')
                        ->sortable(query: fn (Builder $query, string $arah): Builder => $query
                            ->orderBy(ProfilPegawai::query()->selectRaw('COUNT(*)')->whereColumn('profil_pegawai.akun_id', 'akun.id'), $arah)),
                ])
                ->filters([
                    TernaryFilter::make('profil_ada')
                        ->label('Profil')
                        ->placeholder('Semua')
                        ->trueLabel('Sudah diisi')
                        ->falseLabel('Belum diisi')
                        ->queries(
                            true: fn (Builder $query) => $query->has('profilPegawai'),
                            false: fn (Builder $query) => $query->doesntHave('profilPegawai'),
                        ),
                ]),
            [self::aksiProfil()],
        ), Datatable::MODE_IKON, 'profil-pegawai', new DataLengkapPegawai)
            ->emptyStateHeading('Belum ada akun guru atau staf')
            ->emptyStateDescription('Akun guru dan staf dibuat Admin di Manajemen Akun.');
    }

    /**
     * Hanya halaman daftar. Isian profil memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageProfilPegawai::route('/'),
        ];
    }
}
