<?php

namespace App\Filament\Resources\Sistem\AkunStaf;

use App\Actions\Sistem\AktifkanKembaliAkunStaf;
use App\Actions\Sistem\KirimUlangTautanAktivasiStaf;
use App\Actions\Sistem\NonaktifkanAkunStaf;
use App\Actions\Sistem\SalinTautanAktivasiStaf;
use App\Actions\Sistem\UbahAkunStaf;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Resources\Sistem\Pegawai\PegawaiResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\IsianAkunLama;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\NotifikasiTautanAktivasi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Manajemen Akun (alur 3): akun guru dan staf dibuat, diubah, dinonaktifkan, dan diaktifkan kembali Admin.
 * Hanya akun yang memegang peran selain Wali yang tampil. Semua aturan ada di App\Actions\Sistem.
 */
class AkunStafResource extends Resource
{
    protected static ?string $model = Akun::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-users';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $modelLabel = 'akun staf';

    protected static ?string $pluralModelLabel = 'Manajemen Akun';

    protected static ?string $navigationLabel = 'Manajemen Akun';

    protected static ?string $slug = 'manajemen-akun';

    protected static ?int $navigationSort = 1;

    /**
     * Membatasi daftar pada akun guru dan staf, bukan akun yang semata berperan Wali.
     *
     * @param  Builder<Akun>  $query
     * @return Builder<Akun>
     */
    public static function hanyaStaf(Builder $query): Builder
    {
        return $query->staf()->with(['peran', 'pegawai']);
    }

    /**
     * Isian akun: nama, email, dan peran. Peran hanya dapat diubah Admin (alur 1). `$baru` untuk Tambah Akun, dengan cek
     * email langsung. Dipakai juga oleh aksi Buat Akun di halaman Pegawai (tanpa cek email), yang catatannya bukan Akun.
     *
     * @return array<int, mixed>
     */
    public static function formulir(bool $baru = false): array
    {
        // Tambah Akun mengecek email langsung (Task 14.13): email terdaftar menampilkan akun lamanya, dan simpan
        // menambahkan peran ke akun itu.
        $identitas = $baru ? [
            IsianAkunLama::email('Tautan aktivasi dikirim ke email ini. Jika email sudah dipakai, peran yang dipilih ditambahkan ke akun itu.'),
            IsianAkunLama::kotak('Simpan akan menambahkan peran yang dipilih ke akun ini.'),
            ...IsianAkunLama::nama(),
        ] : [
            TextInput::make('nama')
                ->label('Nama')
                ->required()
                ->maxLength(100)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            // Hanya tampil saat mengubah akun; yang mengganti username tetap pemiliknya sendiri (Task 12.9).
            TextInput::make('username')
                ->label('Username')
                ->disabled()
                ->dehydrated(false)
                ->visible(fn (mixed $record): bool => $record instanceof Akun)
                ->helperText('Hanya pemilik akun yang dapat menggantinya, lewat Profil.'),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->disabled(fn (mixed $record): bool => $record instanceof Akun && $record->is(Auth::user()))
                ->dehydrated()
                ->helperText(fn (mixed $record): string => ! $record instanceof Akun
                    ? 'Tautan aktivasi dikirim ke email ini.'
                    : 'Mengganti email akun yang Aktif membuatnya Belum aktif lagi dan mengirim tautan aktivasi ke email baru. Email Anda sendiri diganti lewat Profil.')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];

        return [
            ...$identitas,
            CheckboxList::make('peran')
                ->label('Peran')
                ->helperText('Peran Wali diberikan otomatis saat akun ditautkan ke anak. Hanya Admin yang dapat mengubah peran.')
                ->options(fn (): array => Peran::query()
                    ->where(fn (Builder $q) => $q->whereNull('kode')->orWhere('kode', '!=', PeranBawaan::Wali->value))
                    ->orderBy('nama')
                    ->pluck('nama', 'id')
                    ->all())
                ->required()
                ->minItems(1)
                ->columns(2)
                ->disabled(fn (): bool => ! Gate::allows('berikan', Peran::class))
                ->dehydrated(),
        ];
    }

    /**
     * Isian formulir dari akun yang sudah ada, untuk dialog Ubah.
     *
     * @return array<string, mixed>
     */
    public static function isian(Akun $akun): array
    {
        return [
            'nama' => $akun->nama,
            'username' => $akun->username,
            'email' => $akun->email,
            'peran' => $akun->peran->reject(fn (Peran $peran) => $peran->adalahWali())->modelKeys(),
        ];
    }

    /**
     * Daftar akun staf: nama, peran, dan status. Dapat dicari dan disaring.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->modifyQueryUsing(self::hanyaStaf(...))
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->searchable()->weight('bold')->sortable(),
                    TextColumn::make('username')->label('Username')->searchable()->toggleable()->sortable(),
                    TextColumn::make('email')->label('Email')->searchable()->wrap()->toggleable()->sortable(),
                    TextColumn::make('pegawai.jabatan')->label('Jabatan')->placeholder('-')->toggleable()->sortable(),
                    TextColumn::make('peran.nama')->label('Peran')->badge()->color('gray')
                        // Menurut nama peran pertama secara abjad.
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('akun_peran')
                            ->join('peran', 'peran.id', '=', 'akun_peran.peran_id')
                            ->whereColumn('akun_peran.akun_id', 'akun.id')
                            ->selectRaw('MIN(peran.nama)'))),
                    TextColumn::make('status')
                        ->label('Status')
                        ->sortable(query: UrutKolom::menurutDaftar('akun.status', Akun::URUTAN_STATUS))
                        ->badge()
                        ->formatStateUsing(fn (string $state): string => self::labelStatus($state))
                        ->color(fn (string $state): string => match ($state) {
                            Akun::STATUS_AKTIF => 'success',
                            Akun::STATUS_BELUM_AKTIF => 'warning',
                            default => 'gray',
                        }),
                    TextColumn::make('terakhir_login_pada')
                        ->label('Login Terakhir')
                        ->dateTime('d/m/Y H:i')
                        ->placeholder('Belum pernah')
                        ->toggleable()
                        ->sortable(),
                ])
                ->filters([
                    // Saringan status ada di tab di atas tabel (ManageAkunStaf::getTabs).
                    SelectFilter::make('peran')
                        ->label('Peran')
                        ->relationship('peran', 'nama', fn (Builder $query) => $query->where(
                            fn (Builder $q) => $q->whereNull('peran.kode')->orWhere('peran.kode', '!=', PeranBawaan::Wali->value),
                        )),
                ]),
            [
                EditAction::make()
                    ->visible(fn (Akun $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (Akun $record): string => "Ubah Akun {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (Akun $record): array => self::isian($record))
                    ->using(fn (Akun $record, array $data): Akun => JalankanAksi::coba(
                        fn () => app(UbahAkunStaf::class)->handle(JalankanAksi::pelaku(), $record, $data),
                    ))
                    ->successNotificationTitle('Akun staf disimpan.'),
                // Lengkapi Profil muncul untuk akun yang belum punya data pegawai, Ubah Profil untuk yang sudah (alur 10).
                PegawaiResource::aksiProfil(),
                Action::make('kirimUlangTautan')
                    ->label('Kirim Ulang Tautan')
                    ->icon('lucide-mail')
                    ->visible(fn (Akun $record): bool => $record->status === Akun::STATUS_BELUM_AKTIF && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Ulang Tautan Aktivasi?')
                    ->modalDescription(fn (Akun $record): string => "Tautan baru dikirim ke {$record->email}. Tautan yang lama tidak berlaku lagi.")
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(KirimUlangTautanAktivasiStaf::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Tautan aktivasi dikirim ke email.')->send();
                    }),
                Action::make('salinTautan')
                    ->label('Salin Tautan')
                    ->icon('lucide-link')
                    ->visible(fn (Akun $record): bool => $record->status === Akun::STATUS_BELUM_AKTIF && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Buat Tautan Aktivasi untuk Disalin?')
                    ->modalDescription('Untuk dikirim manual, misalnya lewat WhatsApp. Tautan yang sudah terkirim lewat email tidak berlaku lagi, dan siapa pun yang memegang tautan baru dapat mengaktifkan akun ini.')
                    ->action(function (Akun $record): void {
                        NotifikasiTautanAktivasi::kirim(JalankanAksi::coba(fn () => app(SalinTautanAktivasiStaf::class)->handle(JalankanAksi::pelaku(), $record)));
                    }),
                Action::make('nonaktifkan')
                    ->label('Nonaktifkan')
                    ->icon('lucide-user-x')
                    ->color('danger')
                    ->visible(fn (Akun $record): bool => in_array($record->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)
                        && ! $record->is(Auth::user())
                        && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Akun $record): string => "Nonaktifkan Akun {$record->nama}?")
                    ->modalDescription('Akun tidak dapat masuk dan langsung keluar dari semua perangkat. Datanya tetap ada, dan akun dapat diaktifkan kembali oleh Admin.')
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(NonaktifkanAkunStaf::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("Akun {$record->nama} dinonaktifkan.")->send();
                    }),
                Action::make('aktifkanKembali')
                    ->label('Aktifkan Kembali')
                    ->icon('lucide-circle-play')
                    ->color('success')
                    ->visible(fn (Akun $record): bool => $record->status === Akun::STATUS_NONAKTIF
                        && $record->nonaktif_karena === Akun::NONAKTIF_MANUAL
                        && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Akun $record): string => "Aktifkan Kembali Akun {$record->nama}?")
                    ->modalDescription('Akun yang sudah punya kata sandi langsung dapat masuk. Akun yang belum pernah diaktifkan menerima tautan aktivasi.')
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(AktifkanKembaliAkunStaf::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("Akun {$record->nama} diaktifkan kembali.")->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'manajemen-akun')
            ->emptyStateHeading('Belum ada akun staf')
            ->emptyStateDescription('Tambahkan akun guru atau staf dengan tombol Tambah Akun.');
    }

    /**
     * Nama status akun yang tampil di halaman.
     */
    public static function labelStatus(string $status): string
    {
        return match ($status) {
            Akun::STATUS_AKTIF => 'Aktif',
            Akun::STATUS_BELUM_AKTIF => 'Belum aktif',
            Akun::STATUS_NONAKTIF => 'Nonaktif',
            default => $status,
        };
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageAkunStaf::route('/'),
        ];
    }
}
