<?php

namespace App\Filament\Resources\Kesiswaan\AkunWali;

use App\Actions\Wali\AktifkanKembaliAkunWali;
use App\Actions\Wali\KirimTautanAktivasiMassal;
use App\Actions\Wali\KirimTautanAktivasiWali;
use App\Actions\Wali\LepasWali;
use App\Actions\Wali\NonaktifkanAkunWali;
use App\Actions\Wali\SalinTautanAktivasiWali;
use App\Actions\Wali\TautkanWali;
use App\Actions\Wali\UbahAkunWali;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Forms\Select;
use App\Filament\Resources\Kesiswaan\AkunWali\Pages\ManageAkunWali;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\IsianAkunLama;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\NotifikasiTautanAktivasi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use UnitEnum;

/**
 * Halaman Akun Wali (alur 3): akun wali dibuat, diubah, ditautkan ke anak, dikirimi tautan aktivasi, dinonaktifkan,
 * dan diaktifkan kembali oleh pemegang izin akun_wali.kelola (bawaan Operator dan Admin). Semua aturan ada di App\Actions\Wali.
 * Akun yang juga berperan staf tampil, tetapi hanya tautan anaknya yang dapat diubah di sini.
 */
class AkunWaliResource extends Resource
{
    protected static ?string $model = Akun::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-users-round';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?string $modelLabel = 'akun wali';

    protected static ?string $pluralModelLabel = 'Akun Wali';

    protected static ?string $navigationLabel = 'Akun Wali';

    protected static ?string $slug = 'akun-wali';

    protected static ?int $navigationSort = 3;

    /**
     * Akun yang berperan Wali, beserta anaknya.
     *
     * @return Builder<Akun>
     */
    public static function getEloquentQuery(): Builder
    {
        return static::kueriWali(Akun::query());
    }

    /**
     * Membatasi kueri pada akun berperan Wali.
     *
     * @param  Builder<Akun>  $query
     * @return Builder<Akun>
     */
    public static function kueriWali(Builder $query): Builder
    {
        return $query
            ->whereHas('peran', fn (Builder $peran) => $peran->where('peran.kode', PeranBawaan::Wali->value))
            ->with(['peran', 'anak', 'pegawai']);
    }

    /**
     * Halaman hanya untuk pemegang izin akun_wali.kelola.
     */
    public static function canViewAny(): bool
    {
        return Auth::user()?->can('akun_wali.kelola') ?? false;
    }

    /**
     * Tombol Tambah Akun Wali hanya untuk pemegang izin akun_wali.kelola.
     */
    public static function canCreate(): bool
    {
        return static::canViewAny();
    }

    /**
     * Mengubah akun hanya untuk pemegang izin, dan tidak untuk akun yang juga berperan staf.
     */
    public static function canEdit(Model $record): bool
    {
        return static::canViewAny() && $record instanceof Akun && ! $record->punyaPeranStaf();
    }

    /**
     * Akun tidak dihapus, hanya dinonaktifkan.
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Isian akun wali. Saat tambah: anak (hanya murid yang belum tertaut), saran akun saudara, Email yang dicek langsung
     * beserta kotak akun lama, lalu Nama (Task 14.13). Saat ubah: nama dan email.
     *
     * @return array<int, mixed>
     */
    public static function formulir(bool $baru): array
    {
        if ($baru) {
            return [
                self::pilihanAnak('anak', 'Anak', multiple: true)
                    ->live()
                    ->helperText('Cari dengan nama atau NIS. Hanya murid yang belum punya akun wali. Satu akun boleh untuk beberapa anak.'),
                IsianAkunLama::saranSaudara(fn (Get $get): array => array_map('intval', (array) ($get('anak') ?? []))),
                ...self::isianAkun('Simpan akan menautkan anak ke akun ini.'),
            ];
        }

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
                ->helperText('Mengganti email akun yang Aktif membuatnya Belum aktif lagi dan mengirim tautan aktivasi ke email baru.')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Email yang dicek langsung, kotak akun lama, dan Nama, untuk Tambah Akun Wali dan Tautkan Akun Wali di profil murid.
     *
     * @return array<int, mixed>
     */
    public static function isianAkun(string $akibat): array
    {
        return [
            IsianAkunLama::email('Tautan aktivasi dikirim ke email ini. Jika email sudah dipakai, anak ditautkan ke akun itu.'),
            IsianAkunLama::kotak($akibat),
            ...IsianAkunLama::nama(),
        ];
    }

    /**
     * Isian pilihan anak yang belum tertaut ke akun wali, dengan pencarian nama atau NIS.
     */
    public static function pilihanAnak(string $nama, string $label, bool $multiple = false): Select
    {
        // Daftar 50 pertama tampil saat diklik, dan mengetik mencari seluruh data (ui-ux bagian 2).
        // Satu murid satu akun wali (keputusan 137): murid yang sudah tertaut tidak ditawarkan.
        $cari = fn (string $search): array => Murid::query()
            ->whereDoesntHave('wali')
            ->where(fn (Builder $q) => $q->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nis', 'like', "{$search}%"))
            ->orderBy('nama_lengkap')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Murid $murid): array => [$murid->id => self::labelAnak($murid)])
            ->all();

        return Select::make($nama)
            ->label($label)
            ->multiple($multiple)
            ->searchable()
            ->required()
            ->options(fn (): array => $cari(''))
            ->getSearchResultsUsing($cari)
            ->getOptionLabelUsing(fn (mixed $value): ?string => ($murid = Murid::query()->find($value)) ? self::labelAnak($murid) : null)
            ->getOptionLabelsUsing(fn (array $values): array => Murid::query()->whereKey($values)->get()
                ->mapWithKeys(fn (Murid $murid): array => [$murid->id => self::labelAnak($murid)])
                ->all());
    }

    /**
     * Teks pilihan anak: nama, NIS, dan status.
     */
    private static function labelAnak(Murid $murid): string
    {
        return $murid->nama_lengkap.($murid->nis ? " · NIS {$murid->nis}" : '').' · '.$murid->status->label();
    }

    /**
     * Daftar akun wali: nama, email, anak, dan status. Dapat dicari lewat nama, email, dan nama anak.
     */
    public static function table(Table $table): Table
    {
        $punyaIzin = fn (): bool => static::canViewAny();
        $bukanStaf = fn (Akun $record): bool => ! $record->punyaPeranStaf();

        $tabel = Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->searchable()->weight('bold')->sortable(),
                    TextColumn::make('email')->label('Email')->searchable()->wrap()->toggleable()->sortable(),
                    // Akun tidak menyimpan nomor HP: dibaca dari orang tua anak yang tertaut (Task 14.14).
                    TextColumn::make('no_hp')
                        ->label('Nomor HP')
                        ->state(fn (Akun $record): ?string => $record->nomorHp())
                        ->placeholder('-')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('wali_murid')
                            ->join('murid', 'murid.id', '=', 'wali_murid.murid_id')
                            ->whereColumn('wali_murid.akun_id', 'akun.id')
                            ->selectRaw("MIN(COALESCE(NULLIF(murid.ibu_no_hp, ''), NULLIF(murid.ayah_no_hp, ''), NULLIF(murid.wali_no_hp, '')))"))),
                    TextColumn::make('anak.nama_lengkap')->label('Anak')->badge()->color('gray')->searchable()->limitList(3)->expandableLimitedList()
                        // Menurut nama anak pertama secara abjad.
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('wali_murid')
                            ->join('murid', 'murid.id', '=', 'wali_murid.murid_id')
                            ->whereColumn('wali_murid.akun_id', 'akun.id')
                            ->selectRaw('MIN(murid.nama_lengkap)'))),
                    // Penanda wali yang juga pegawai RA (Task 11.13), agar Operator tahu itu orang sekolah.
                    TextColumn::make('pegawai')
                        ->label('Pegawai')
                        ->badge()
                        ->color('info')
                        ->state(fn (Akun $record): ?string => $record->pegawai === null ? null : 'Pegawai')
                        ->placeholder('-')
                        ->toggleable()
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('pegawai')->whereColumn('pegawai.akun_id', 'akun.id')->selectRaw('COUNT(*)'))),
                    TextColumn::make('status')
                        ->label('Status')
                        ->sortable(query: UrutKolom::menurutDaftar('akun.status', Akun::URUTAN_STATUS))
                        ->badge()
                        ->formatStateUsing(fn (Akun $record): string => self::labelStatus($record))
                        ->color(fn (Akun $record): string => match ($record->status) {
                            Akun::STATUS_AKTIF => 'success',
                            Akun::STATUS_BELUM_AKTIF => 'warning',
                            default => 'gray',
                        }),
                    TextColumn::make('terakhir_login_pada')->label('Login Terakhir')->dateTime('d/m/Y H:i')->placeholder('Belum pernah')->toggleable()->sortable(),
                ]),
            [
                EditAction::make()
                    // Izinnya akun_wali.kelola, bukan AkunPolicy (yang khusus akun staf).
                    ->authorize(fn (Akun $record): bool => static::canEdit($record))
                    ->modalHeading(fn (Akun $record): string => "Ubah Akun {$record->nama}")
                    ->schema(self::formulir(baru: false))
                    ->fillForm(fn (Akun $record): array => $record->only(['nama', 'email']))
                    ->using(fn (Akun $record, array $data): Akun => JalankanAksi::coba(
                        fn () => app(UbahAkunWali::class)->handle(JalankanAksi::pelaku(), $record, $data),
                    ))
                    ->successNotificationTitle('Akun wali disimpan.'),
                Action::make('tautkanAnak')
                    ->modalSubmitActionLabel('Tautkan')
                    ->label('Tautkan Anak')
                    ->icon('lucide-link-2')
                    ->visible($punyaIzin)
                    ->modalHeading(fn (Akun $record): string => "Tautkan Anak ke {$record->nama}")
                    ->schema([self::pilihanAnak('anak', 'Anak', multiple: true)])
                    ->action(function (Akun $record, array $data): void {
                        $baru = 0;

                        foreach (Murid::query()->whereKey($data['anak'])->get() as $murid) {
                            $baru += JalankanAksi::coba(fn () => app(TautkanWali::class)->handle(JalankanAksi::pelaku(), $record, $murid)) ? 1 : 0;
                        }

                        Notification::make()->success()->title($baru > 0 ? "{$baru} anak ditautkan." : 'Anak itu sudah tertaut.')->send();
                    }),
                Action::make('lepasAnak')
                    ->modalSubmitActionLabel('Lepas')
                    ->label('Lepas Anak')
                    ->icon('lucide-unlink-2')
                    ->visible(fn (Akun $record): bool => $punyaIzin() && $record->anak->isNotEmpty())
                    ->modalHeading(fn (Akun $record): string => "Lepas Anak dari {$record->nama}")
                    ->modalDescription('Jika itu anak terakhirnya, peran Wali dicabut dan akun tidak lagi tampil di daftar ini.')
                    ->schema(fn (Akun $record): array => [
                        Select::make('murid')
                            ->label('Anak')
                            ->options($record->anak->mapWithKeys(fn (Murid $murid): array => [$murid->id => self::labelAnak($murid)])->all())
                            ->required(),
                    ])
                    ->action(function (Akun $record, array $data): void {
                        JalankanAksi::coba(fn () => app(LepasWali::class)->handle(JalankanAksi::pelaku(), $record, Murid::query()->findOrFail($data['murid'])));
                        Notification::make()->success()->title('Tautan anak dilepas.')->send();
                    }),
                Action::make('kirimTautan')
                    ->label('Kirim Tautan')
                    ->icon('lucide-mail')
                    ->visible(fn (Akun $record): bool => $punyaIzin() && $bukanStaf($record)
                        && ($record->status === Akun::STATUS_BELUM_AKTIF || $record->nonaktifOtomatis()))
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Tautan Aktivasi?')
                    ->modalDescription(fn (Akun $record): string => "Tautan baru dikirim ke {$record->email}. Tautan yang lama tidak berlaku lagi.")
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(KirimTautanAktivasiWali::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Tautan aktivasi dikirim ke email.')->send();
                    }),
                Action::make('salinTautan')
                    ->label('Salin Tautan')
                    ->icon('lucide-link')
                    ->visible(fn (Akun $record): bool => $punyaIzin() && $bukanStaf($record) && $record->status === Akun::STATUS_BELUM_AKTIF)
                    ->requiresConfirmation()
                    ->modalHeading('Buat Tautan Aktivasi untuk Disalin?')
                    ->modalDescription('Untuk dikirim manual, misalnya lewat WhatsApp. Tautan yang sudah terkirim lewat email tidak berlaku lagi, dan siapa pun yang memegang tautan baru dapat mengaktifkan akun ini.')
                    ->action(function (Akun $record): void {
                        NotifikasiTautanAktivasi::kirim(JalankanAksi::coba(fn () => app(SalinTautanAktivasiWali::class)->handle(JalankanAksi::pelaku(), $record)));
                    }),
                Action::make('nonaktifkan')
                    ->label('Nonaktifkan')
                    ->icon('lucide-user-x')
                    ->color('danger')
                    ->visible(fn (Akun $record): bool => $punyaIzin() && $bukanStaf($record)
                        && in_array($record->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true))
                    ->requiresConfirmation()
                    ->modalHeading(fn (Akun $record): string => "Nonaktifkan Akun {$record->nama}?")
                    ->modalDescription('Akun tidak dapat masuk dan langsung keluar dari semua perangkat. Datanya tetap ada, dan hanya Operator atau Admin yang dapat mengaktifkannya kembali.')
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(NonaktifkanAkunWali::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("Akun {$record->nama} dinonaktifkan.")->send();
                    }),
                Action::make('aktifkanKembali')
                    ->label('Aktifkan Kembali')
                    ->icon('lucide-circle-play')
                    ->color('success')
                    ->visible(fn (Akun $record): bool => $punyaIzin() && $bukanStaf($record)
                        && $record->status === Akun::STATUS_NONAKTIF && $record->nonaktif_karena === Akun::NONAKTIF_MANUAL)
                    ->requiresConfirmation()
                    ->modalHeading(fn (Akun $record): string => "Aktifkan Kembali Akun {$record->nama}?")
                    ->modalDescription('Akun yang sudah punya kata sandi langsung dapat masuk. Akun yang belum pernah diaktifkan menerima tautan aktivasi.')
                    ->action(function (Akun $record): void {
                        JalankanAksi::coba(fn () => app(AktifkanKembaliAkunWali::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title("Akun {$record->nama} diaktifkan kembali.")->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'akun-wali');

        return $tabel
            ->pushToolbarActions([
                BulkAction::make('kirimTautanMassal')
                    ->label('Kirim Tautan Aktivasi')
                    ->icon('lucide-mails')
                    ->visible($punyaIzin)
                    ->requiresConfirmation()
                    ->modalHeading('Kirim Tautan Aktivasi ke Wali yang Dicentang?')
                    ->modalDescription('Hanya akun Belum aktif dan nonaktif otomatis yang dikirimi. Email dikirim bertahap sesuai jatah harian, dan tautan yang lama tidak berlaku lagi.')
                    ->deselectRecordsAfterCompletion()
                    ->action(function (Collection $records): void {
                        $hasil = JalankanAksi::coba(fn () => app(KirimTautanAktivasiMassal::class)->handle(JalankanAksi::pelaku(), Akun::query()->whereKey($records->modelKeys())->get()->all()));
                        $dilewati = count($hasil['dilewati']);

                        $badan = $dilewati === 0
                            ? null
                            : 'Dilewati: '.collect($hasil['dilewati'])->map(fn (array $d): string => "{$d['nama']} ({$d['alasan']})")->implode(', ').'.';

                        Notification::make()
                            ->title("{$hasil['terkirim']} terkirim".($dilewati > 0 ? ", {$dilewati} dilewati" : '').'.')
                            ->body($badan)
                            ->when($hasil['terkirim'] > 0, fn (Notification $n) => $n->success(), fn (Notification $n) => Notifikasi::lama($n->warning()))
                            ->when($dilewati > 0, fn (Notification $n) => Notifikasi::rinci($n))
                            ->send();
                    }),
            ])
            ->emptyStateHeading('Belum ada akun wali')
            ->emptyStateDescription('Tambahkan akun wali dengan tombol Tambah Akun Wali, atau impor murid dari Excel.');
    }

    /**
     * Nama status akun yang tampil di halaman. Nonaktif dibedakan menurut penyebabnya.
     */
    public static function labelStatus(Akun $akun): string
    {
        if ($akun->status === Akun::STATUS_NONAKTIF) {
            return $akun->nonaktifOtomatis() ? 'Nonaktif (otomatis)' : 'Nonaktif (manual)';
        }

        return AkunStafResource::labelStatus($akun->status);
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageAkunWali::route('/'),
        ];
    }
}
