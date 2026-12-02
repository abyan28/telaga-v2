<?php

namespace App\Filament\Resources\Sistem\AkunStaf;

use App\Actions\Sistem\AktifkanKembaliAkunStaf;
use App\Actions\Sistem\KirimUlangTautanAktivasiStaf;
use App\Actions\Sistem\NonaktifkanAkunStaf;
use App\Actions\Sistem\SalinTautanAktivasiStaf;
use App\Actions\Sistem\UbahAkunStaf;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Support\JalankanAksi;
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
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Akun staf (alur 3): akun guru dan staf dibuat, diubah, dinonaktifkan, dan diaktifkan kembali Admin.
 * Hanya akun yang memegang peran selain Wali yang tampil. Semua aturan ada di App\Actions\Sistem.
 */
class AkunStafResource extends Resource
{
    protected static ?string $model = Akun::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?string $modelLabel = 'akun staf';

    protected static ?string $pluralModelLabel = 'Akun staf';

    protected static ?string $navigationLabel = 'Akun staf';

    protected static ?string $slug = 'akun-staf';

    protected static ?int $navigationSort = 1;

    /**
     * Membatasi daftar pada akun guru dan staf, bukan akun yang semata berperan Wali.
     *
     * @param  Builder<Akun>  $query
     * @return Builder<Akun>
     */
    public static function hanyaStaf(Builder $query): Builder
    {
        return $query->staf()->with('peran');
    }

    /**
     * Isian akun: nama, email, nomor HP, dan peran. Peran hanya dapat diubah Admin (alur 1).
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            TextInput::make('nama')
                ->label('Nama')
                ->required()
                ->maxLength(100)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('email')
                ->label('Email')
                ->email()
                ->required()
                ->maxLength(255)
                ->disabled(fn (?Akun $record): bool => $record !== null && $record->is(Auth::user()))
                ->dehydrated()
                ->helperText(fn (?Akun $record): string => $record === null
                    ? 'Tautan aktivasi dikirim ke email ini.'
                    : 'Mengganti email akun yang Aktif membuatnya Belum aktif lagi dan mengirim tautan aktivasi ke email baru. Email Anda sendiri diganti lewat Profil.')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('no_hp')
                ->label('Nomor HP')
                ->helperText('Boleh kosong. Hanya angka, 9 sampai 14 digit.')
                ->tel()
                ->inputMode('numeric')
                ->maxLength(14)
                ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                    'pattern' => '[0-9]{9,14}',
                    'title' => 'Nomor HP hanya berisi angka, 9 sampai 14 digit.',
                ])),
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
            'email' => $akun->email,
            'no_hp' => $akun->no_hp,
            'peran' => $akun->peran->reject(fn (Peran $peran) => $peran->adalahWali())->modelKeys(),
        ];
    }

    /**
     * Daftar akun staf: nama, peran, dan status. Dapat dicari dan disaring.
     */
    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(self::hanyaStaf(...))
            ->defaultSort('nama')
            ->columns([
                TextColumn::make('nama')->label('Nama')->searchable()->weight('bold'),
                TextColumn::make('username')->label('Username')->searchable(),
                TextColumn::make('email')->label('Email')->searchable()->wrap(),
                TextColumn::make('peran.nama')->label('Peran')->badge()->color('gray'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => self::labelStatus($state))
                    ->color(fn (string $state): string => match ($state) {
                        Akun::STATUS_AKTIF => 'success',
                        Akun::STATUS_BELUM_AKTIF => 'warning',
                        default => 'gray',
                    }),
                TextColumn::make('terakhir_login_pada')
                    ->label('Login terakhir')
                    ->dateTime('d/m/Y H:i')
                    ->placeholder('Belum pernah'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Akun::STATUS_BELUM_AKTIF => 'Belum aktif',
                        Akun::STATUS_AKTIF => 'Aktif',
                        Akun::STATUS_NONAKTIF => 'Nonaktif',
                    ]),
                SelectFilter::make('peran')
                    ->label('Peran')
                    ->relationship('peran', 'nama', fn (Builder $query) => $query->where(
                        fn (Builder $q) => $q->whereNull('peran.kode')->orWhere('peran.kode', '!=', PeranBawaan::Wali->value),
                    )),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Akun $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (Akun $record): string => "Ubah akun {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (Akun $record): array => self::isian($record))
                    ->using(fn (Akun $record, array $data): Akun => JalankanAksi::coba(
                        fn () => app(UbahAkunStaf::class)->handle(JalankanAksi::pelaku(), $record, $data),
                    ))
                    ->successNotificationTitle('Akun staf disimpan.'),
                Action::make('kirimUlangTautan')
                    ->label('Kirim ulang tautan')
                    ->icon(Heroicon::OutlinedEnvelope)
                    ->visible(fn (Akun $record): bool => $record->status === Akun::STATUS_BELUM_AKTIF && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Kirim ulang tautan aktivasi?')
                    ->modalDescription(fn (Akun $record): string => "Tautan baru dikirim ke {$record->email}. Tautan yang lama tidak berlaku lagi.")
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(KirimUlangTautanAktivasiStaf::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Tautan aktivasi dikirim ke email.')->send();
                    }),
                Action::make('salinTautan')
                    ->label('Salin tautan')
                    ->icon(Heroicon::OutlinedLink)
                    ->visible(fn (Akun $record): bool => $record->status === Akun::STATUS_BELUM_AKTIF && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Buat tautan aktivasi untuk disalin?')
                    ->modalDescription('Untuk dikirim manual, misalnya lewat WhatsApp. Tautan yang sudah terkirim lewat email tidak berlaku lagi, dan siapa pun yang memegang tautan baru dapat mengaktifkan akun ini.')
                    ->action(function (Akun $record): void {
                        $url = JalankanAksi::coba(fn () => app(SalinTautanAktivasiStaf::class)->handle(JalankanAksi::pelaku(), $record));

                        Notification::make()
                            ->success()
                            ->title('Tautan aktivasi siap disalin')
                            ->body($url)
                            ->persistent()
                            ->actions([
                                Action::make('salin')
                                    ->label('Salin tautan')
                                    ->button()
                                    ->alpineClickHandler('window.navigator.clipboard.writeText('.json_encode($url).')'),
                            ])
                            ->send();
                    }),
                Action::make('nonaktifkan')
                    ->label('Nonaktifkan')
                    ->icon(Heroicon::OutlinedNoSymbol)
                    ->color('danger')
                    ->visible(fn (Akun $record): bool => in_array($record->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)
                        && ! $record->is(Auth::user())
                        && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Akun $record): string => "Nonaktifkan akun {$record->nama}?")
                    ->modalDescription('Akun tidak dapat masuk dan langsung keluar dari semua perangkat. Datanya tetap ada, dan akun dapat diaktifkan kembali oleh Admin.')
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(NonaktifkanAkunStaf::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("Akun {$record->nama} dinonaktifkan.")->send();
                    }),
                Action::make('aktifkanKembali')
                    ->label('Aktifkan kembali')
                    ->icon(Heroicon::OutlinedPlayCircle)
                    ->color('success')
                    ->visible(fn (Akun $record): bool => $record->status === Akun::STATUS_NONAKTIF
                        && $record->nonaktif_karena === Akun::NONAKTIF_MANUAL
                        && Gate::allows('update', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Akun $record): string => "Aktifkan kembali akun {$record->nama}?")
                    ->modalDescription('Akun yang sudah punya kata sandi langsung dapat masuk. Akun yang belum pernah diaktifkan menerima tautan aktivasi.')
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(AktifkanKembaliAkunStaf::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("Akun {$record->nama} diaktifkan kembali.")->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada akun staf')
            ->emptyStateDescription('Tambahkan akun guru atau staf dengan tombol di kanan atas.');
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
