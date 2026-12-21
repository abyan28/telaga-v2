<?php

namespace App\Filament\Resources\Sistem\Pegawai;

use App\Actions\Sistem\EksporDaftarGtk;
use App\Actions\Sistem\EksporPapanData;
use App\Actions\Sistem\GantiFotoPegawai;
use App\Actions\Sistem\HubungkanAkunPegawai;
use App\Actions\Sistem\SimpanPegawai;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\FungsiPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Sistem\StatusKepegawaian;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Kesiswaan\AkunWali\AkunWaliResource;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Filament\Resources\Sistem\Pegawai\Pages\LihatPegawai;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Ekspor\DataLengkap\DataLengkapPegawai;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

/**
 * Halaman Pegawai (alur 10, Task 11.12): daftar guru, staf, dan tenaga honor, termasuk yang tidak punya akun masuk.
 * Dilihat dan diubah pemegang izin pegawai.kelola (bawaan Operator dan Admin) lewat PegawaiPolicy. Tambah dan ubah
 * memakai jendela isian, sedangkan rincian memakai halaman profil bertab (LihatPegawai).
 */
class PegawaiResource extends Resource
{
    protected static ?string $model = Pegawai::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-id-card';

    protected static string|UnitEnum|null $navigationGroup = 'Kepegawaian';

    protected static ?string $modelLabel = 'pegawai';

    protected static ?string $pluralModelLabel = 'Pegawai';

    protected static ?string $navigationLabel = 'Pegawai';

    protected static ?string $slug = 'pegawai';

    protected static ?int $navigationSort = 1;

    /**
     * Semua pegawai beserta akun dan perannya.
     *
     * @return Builder<Pegawai>
     */
    public static function getEloquentQuery(): Builder
    {
        return Pegawai::query()->with('akun.peran');
    }

    /**
     * Pegawai tidak dihapus lewat halaman ini.
     */
    public static function canDelete(Model $record): bool
    {
        return false;
    }

    /**
     * Akun yang terhubung ke catatan: catatannya sendiri bila akun (Manajemen Akun), atau akun milik pegawai.
     */
    public static function akunDari(mixed $record): ?Akun
    {
        return $record instanceof Akun ? $record : ($record instanceof Pegawai ? $record->akun : null);
    }

    /**
     * Warna lencana untuk status akun.
     */
    public static function warnaStatusAkun(string $status): string
    {
        return match ($status) {
            Akun::STATUS_AKTIF => 'success',
            Akun::STATUS_BELUM_AKTIF => 'warning',
            default => 'gray',
        };
    }

    /**
     * Isian pegawai, dipakai jendela Tambah dan Ubah di halaman ini serta aksi Lengkapi Profil di Manajemen Akun. Nomor HP
     * hanya untuk pegawai tanpa akun, dan Wajib Absen hanya untuk pegawai berakun.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Section::make('Identitas')->icon('lucide-user-round')->columns(2)->schema([
                TextInput::make('nama')->label('Nama')->required()->maxLength(100)
                    ->helperText(fn (mixed $record): ?string => self::akunDari($record) === null ? null : 'Mengubah nama juga mengubah nama akun yang terhubung.')
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
                TextInput::make('gelar')->label('Gelar di Belakang Nama')->helperText('Misalnya S. Pd.')->maxLength(50),
                Select::make('jenis_kelamin')->label('Jenis Kelamin')->options(JenisKelamin::pilihan())->required(),
                TextInput::make('nik')->label('NIK')->required()->inputMode('numeric')->maxLength(16)
                    ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]{16}', 'title' => 'NIK harus 16 angka.'])),
                TextInput::make('nuptk')->label('NUPTK')->inputMode('numeric')->maxLength(16)
                    ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]{16}', 'title' => 'NUPTK harus 16 angka.'])),
                TextInput::make('tempat_lahir')->label('Tempat Lahir')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut() + ['data-saran-kota' => '', 'autocomplete' => 'off']),
                DatePicker::make('tanggal_lahir')->label('Tanggal Lahir')->required()->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                TextInput::make('no_hp')->label('Nomor HP')
                    ->required()
                    ->helperText('Hanya angka, 9 sampai 14 digit.')
                    ->tel()->inputMode('numeric')->maxLength(14)
                    ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[0-9]{9,14}', 'title' => 'Nomor HP hanya berisi angka, 9 sampai 14 digit.'])),
                Textarea::make('alamat')->label('Alamat')->required()->maxLength(255)->columnSpanFull()->extraInputAttributes(ValidasiPeramban::atribut()),
            ]),
            Section::make('Jabatan')->icon('lucide-briefcase')->columns(2)->schema([
                TextInput::make('jabatan')->label('Jabatan')->required()->helperText('Misalnya Kepala RA atau Guru. Dipakai di surat.')->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
                Select::make('fungsi')->label('Fungsi')->options(FungsiPegawai::pilihan())->required()
                    ->disabled(fn (mixed $record): bool => Pegawai::akunSelaluGuru(self::akunDari($record)))
                    ->helperText(fn (mixed $record): string => Pegawai::akunSelaluGuru(self::akunDari($record))
                        ? 'Akun berperan Guru atau Kepala RA selalu Guru.'
                        : 'Menentukan lembar di Excel Daftar GTK. Tugas rangkapan ditulis di Jabatan.'),
                Select::make('status_kepegawaian')->label('Status Kepegawaian')->options(StatusKepegawaian::pilihan())->required(),
                DatePicker::make('mulai_mengajar')->label('Mulai Mengajar')->native(false)->displayFormat('d/m/Y'),
                Select::make('pendidikan_terakhir')->label('Pendidikan Terakhir')->options(PendidikanOrangTua::pilihan())->required(),
                TextInput::make('jurusan')->label('Jurusan')->maxLength(100),
                Toggle::make('sertifikasi_pendidik')->label('Sudah Sertifikasi Pendidik'),
                Toggle::make('wajib_absen')
                    ->label('Wajib Absen')
                    ->helperText(fn (mixed $record): string => self::akunDari($record)?->selaluWajibAbsen() ? 'Guru dan Kepala RA selalu wajib absen.' : 'Nyalakan agar akun ini absen lewat menu Absen Saya.')
                    ->visible(fn (mixed $record): bool => self::akunDari($record)?->loadMissing('peran')->punyaPeranStaf() ?? false)
                    ->disabled(fn (mixed $record): bool => (bool) self::akunDari($record)?->selaluWajibAbsen())
                    ->dehydrated(),
            ]),
        ];
    }

    /**
     * Isian formulir dari pegawai atau akun yang sudah ada. Akun yang belum punya pegawai mulai dari namanya.
     *
     * @return array<string, mixed>
     */
    public static function isian(Pegawai|Akun $sumber): array
    {
        $akun = self::akunDari($sumber);
        $pegawai = $sumber instanceof Pegawai ? $sumber : $sumber->pegawai;

        $isian = ($pegawai?->ringkasan() ?? ['nama' => $akun?->nama])
            + ($akun === null ? [] : ['wajib_absen' => PegawaiInfolist::wajibAbsen($akun), 'fungsi' => FungsiPegawai::Tendik->value]);

        if (Pegawai::akunSelaluGuru($akun)) {
            $isian['fungsi'] = FungsiPegawai::Guru->value;
        }

        return $isian;
    }

    /**
     * Aksi Lengkapi Profil atau Ubah Profil di baris akun Manajemen Akun: membuat pegawai dari akun itu, atau mengubahnya.
     */
    public static function aksiProfil(): Action
    {
        return Action::make('profil')
            ->modalSubmitActionLabel('Simpan')
            ->label(fn (?Akun $record): string => $record?->pegawai === null ? 'Lengkapi Profil' : 'Ubah Profil')
            ->icon('lucide-id-card')
            ->visible(fn (?Akun $record): bool => $record !== null && Gate::allows('lengkapiProfil', [Pegawai::class, $record]))
            ->modalHeading(fn (?Akun $record): string => ($record?->pegawai === null ? 'Lengkapi' : 'Ubah').' Profil Pegawai'.($record === null ? '' : " {$record->nama}"))
            ->modalWidth('3xl')
            ->schema(self::formulir())
            ->fillForm(fn (?Akun $record): array => $record === null ? [] : self::isian($record))
            ->action(function (Akun $record, array $data): void {
                JalankanAksi::coba(fn () => app(SimpanPegawai::class)->handle(JalankanAksi::pelaku(), $record, $data));
                Notification::make()->success()->title("Profil pegawai {$record->nama} disimpan.")->send();
            });
    }

    /**
     * Aksi Ubah dengan jendela isian, dipakai di baris tabel dan di kepala halaman rincian.
     */
    public static function aksiUbah(): EditAction
    {
        return EditAction::make()
            ->label('Ubah')
            ->modalSubmitActionLabel('Simpan')
            ->modalHeading(fn (Pegawai $record): string => "Ubah Pegawai {$record->nama}")
            ->modalWidth('3xl')
            ->visible(fn (Pegawai $record): bool => Gate::allows('update', $record))
            ->schema(self::formulir())
            ->fillForm(fn (Pegawai $record): array => self::isian($record))
            ->using(fn (Pegawai $record, array $data): Pegawai => JalankanAksi::coba(
                fn () => app(SimpanPegawai::class)->handle(JalankanAksi::pelaku(), $record, $data),
            ))
            ->successNotificationTitle('Data pegawai disimpan.');
    }

    /**
     * Aksi Unggah atau Ganti Foto (Task 12.9), dipakai di halaman rincian pegawai dan halaman Profil.
     *
     * @param  Closure(): ?Pegawai  $pegawai
     */
    public static function aksiGantiFoto(Closure $pegawai): Action
    {
        return Action::make('gantiFoto')
            ->label(fn (): string => filled($pegawai()?->foto) ? 'Ganti Foto' : 'Unggah Foto')
            ->icon('lucide-camera')
            ->color('gray')
            ->modalSubmitActionLabel('Simpan')
            ->visible(fn (): bool => $pegawai() !== null && Gate::allows('gantiFoto', $pegawai()))
            ->modalHeading(fn (): string => "Foto {$pegawai()?->nama}")
            ->modalDescription('Format JPG, PNG, atau WebP, maksimal 5 MB. Foto dikecilkan otomatis dan data lokasinya dibuang.')
            ->schema([
                FileUpload::make('foto')
                    ->label('Foto')
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data) use ($pegawai): void {
                $foto = $data['foto'];
                $foto = is_array($foto) ? reset($foto) : $foto;

                JalankanAksi::coba(fn () => app(GantiFotoPegawai::class)->handle(JalankanAksi::pelaku(), $pegawai(), $foto));

                $pegawai()->refresh();
                Notification::make()->success()->title('Foto disimpan.')->send();
            });
    }

    /**
     * Aksi Hapus Foto pegawai.
     *
     * @param  Closure(): ?Pegawai  $pegawai
     */
    public static function aksiHapusFoto(Closure $pegawai): Action
    {
        return Action::make('hapusFoto')
            ->label('Hapus Foto')
            ->icon('lucide-image-off')
            ->color('gray')
            ->visible(fn (): bool => filled($pegawai()?->foto) && Gate::allows('gantiFoto', $pegawai()))
            ->requiresConfirmation()
            ->modalHeading('Hapus foto?')
            ->modalDescription('Berkas fotonya ikut dihapus dari penyimpanan.')
            ->action(function () use ($pegawai): void {
                JalankanAksi::coba(fn () => app(GantiFotoPegawai::class)->hapus(JalankanAksi::pelaku(), $pegawai()));

                $pegawai()->refresh();
                Notification::make()->success()->title('Foto dihapus.')->send();
            });
    }

    /**
     * Aksi Unduh Biodata (PDF) pegawai (Task 14.21), dipakai di halaman rincian pegawai dan halaman Profil. Terlihat bagi
     * pemegang izin data lengkap yang boleh melihat pegawai itu, dan bagi pegawai itu sendiri (`PegawaiPolicy::unduhBiodata`).
     *
     * @param  Closure(): ?Pegawai  $pegawai
     */
    public static function aksiUnduhBiodata(Closure $pegawai): Action
    {
        return Action::make('unduhBiodata')
            ->label('Unduh Biodata')
            ->icon('lucide-file-down')
            ->color('gray')
            ->visible(fn (): bool => $pegawai() !== null && Gate::allows('unduhBiodata', $pegawai()))
            ->url(fn (): ?string => $pegawai() === null ? null : route('biodata-pegawai.unduh', ['pegawai' => $pegawai()->id]), shouldOpenInNewTab: true);
    }

    /**
     * Aksi Kartu Absen (Task 13.2): mendaftarkan, mengganti, atau menghapus kartu NFC pegawai. Jalur utamanya lewat HP
     * absensi (kartu ditempel di HP itu), cadangannya mengetik nomor. Hanya untuk pegawai yang sudah punya akun.
     */
    public static function aksiKartu(): Action
    {
        return Action::make('kartu')
            ->label(fn (Pegawai $record): string => $record->kartu_nfc === null ? 'Daftarkan Kartu' : 'Ganti atau Hapus Kartu')
            ->icon('lucide-nfc')
            ->color('gray')
            ->visible(fn (Pegawai $record): bool => $record->akun_id !== null && Gate::allows('update', $record))
            ->modalHeading(fn (Pegawai $record): string => "Kartu Absen {$record->nama}")
            ->modalWidth('lg')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->after(fn (Pegawai $record) => $record->refresh())
            ->modalContent(fn (Pegawai $record) => view('filament.pegawai.daftarkan-kartu', ['pegawaiId' => $record->id]));
    }

    /**
     * Aksi Hubungkan Akun: memilih akun guru atau staf yang belum punya pegawai.
     */
    public static function aksiHubungkan(): Action
    {
        return Action::make('hubungkan')
            ->label('Hubungkan Akun')
            ->icon('lucide-link')
            ->modalSubmitActionLabel('Hubungkan')
            ->visible(fn (Pegawai $record): bool => $record->akun_id === null && Gate::allows('update', $record))
            ->modalHeading(fn (Pegawai $record): string => "Hubungkan {$record->nama} ke Akun")
            ->modalDescription('Nama akun akan mengikuti nama pegawai. Akun guru dan staf membuat pegawai absen lewat akun ini. Akun wali dipakai pegawai yang juga wali murid, dan tidak ikut absensi.')
            ->schema([
                Select::make('akun_id')
                    ->label('Akun')
                    ->searchable()
                    ->required()
                    ->options(fn (): array => self::cariAkun(''))
                    ->getSearchResultsUsing(fn (string $search): array => self::cariAkun($search))
                    ->getOptionLabelUsing(fn (mixed $value): ?string => ($akun = Akun::query()->with('peran')->find($value)) ? self::labelAkun($akun) : null)
                    ->helperText('Cari dengan nama, username, atau email. Hanya akun yang belum terhubung ke pegawai lain.'),
            ])
            ->action(function (Pegawai $record, array $data): void {
                $akun = Akun::query()->findOrFail((int) $data['akun_id']);

                JalankanAksi::coba(fn () => app(HubungkanAkunPegawai::class)->handle(JalankanAksi::pelaku(), $record, $akun));
                Notification::make()->success()->title("{$record->nama} terhubung ke akun {$akun->username}.")->send();
            });
    }

    /**
     * Aksi Buat Akun: membuat akun login baru dari pegawai tanpa akun (hanya pemegang izin membuat akun).
     */
    public static function aksiBuatAkun(): Action
    {
        return Action::make('buatAkun')
            ->label('Buat Akun')
            ->icon('lucide-user-plus')
            ->modalSubmitActionLabel('Buat Akun')
            ->visible(fn (Pegawai $record): bool => $record->akun_id === null && Gate::allows('update', $record) && Gate::allows('create', Akun::class))
            ->modalHeading(fn (Pegawai $record): string => "Buat Akun untuk {$record->nama}")
            ->modalDescription('Namanya diambil dari data pegawai. Tautan aktivasi dikirim ke email yang diisi.')
            ->schema(array_values(array_filter(AkunStafResource::formulir(), fn (mixed $isian): bool => $isian->getName() !== 'nama')))
            ->action(function (Pegawai $record, array $data): void {
                JalankanAksi::coba(fn () => app(HubungkanAkunPegawai::class)->buatAkun(JalankanAksi::pelaku(), $record, $data));
                Notification::make()->success()->title('Akun dibuat dan dihubungkan. Tautan aktivasi dikirim ke emailnya.')->send();
            });
    }

    /**
     * Aksi Buat Akun Wali (Task 11.13): membuat akun wali dari pegawai tanpa akun, untuk pegawai yang punya anak di RA atau
     * mau mendaftarkan anaknya. Hanya untuk pemegang izin pegawai.kelola dan akun_wali.kelola (Operator dan Admin).
     */
    public static function aksiBuatAkunWali(): Action
    {
        return Action::make('buatAkunWali')
            ->label('Buat Akun Wali')
            ->icon('lucide-baby')
            ->modalSubmitActionLabel('Buat Akun Wali')
            ->visible(fn (Pegawai $record): bool => $record->akun_id === null && Gate::allows('update', $record) && Gate::allows('akun_wali.kelola'))
            ->modalHeading(fn (Pegawai $record): string => "Buat Akun Wali untuk {$record->nama}")
            ->modalDescription('Untuk pegawai yang punya anak di RA atau mau mendaftarkan anaknya, tanpa membuat akun kedua. Namanya diambil dari data pegawai, dan tautan aktivasi dikirim ke email yang diisi. Jika email itu sudah dipakai akun lain, akun itu yang dihubungkan.')
            ->schema([
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
                AkunWaliResource::pilihanAnak('anak', 'Anak yang Sudah Bersekolah', multiple: true)
                    ->required(false)
                    ->helperText('Kosongkan bila anaknya belum terdaftar. Pegawai itu nanti mendaftarkan anaknya lewat portal, dan peran Wali terpasang setelah pendaftarannya diterima.'),
            ])
            ->action(function (Pegawai $record, array $data): void {
                $anak = Murid::query()->whereKey($data['anak'] ?? [])->get()->all();

                JalankanAksi::coba(fn () => app(HubungkanAkunPegawai::class)->buatAkunWali(JalankanAksi::pelaku(), $record, $data, $anak));
                Notification::make()->success()->title('Akun wali dibuat dan dihubungkan. Tautan aktivasi dikirim ke emailnya.')->send();
            });
    }

    /**
     * Teks pilihan akun di aksi Hubungkan Akun: nama, username, dan perannya (akun tanpa peran adalah calon wali).
     */
    private static function labelAkun(Akun $akun): string
    {
        $peran = $akun->peran->pluck('nama')->join(', ');

        return "{$akun->nama} ({$akun->username}) · ".($peran === '' ? 'Calon wali' : $peran);
    }

    /**
     * Daftar pegawai dengan jabatan, fungsi, status kepegawaian, dan keadaan akunnya.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    ImageColumn::make('foto')->label('Foto')
                        ->state(fn (Pegawai $record): ?string => $record->urlFoto())
                        ->circular()->imageSize(36)->placeholder('-')->toggleable(isToggledHiddenByDefault: true)
                        // Foto tidak punya urutan isi, jadi yang diurutkan ada atau tidaknya.
                        ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw('pegawai.foto IS NULL '.($direction === 'desc' ? 'desc' : 'asc'))),
                    TextColumn::make('nama')
                        ->label('Nama')
                        ->state(fn (Pegawai $record): string => $record->namaDenganGelar())
                        ->searchable()
                        ->weight('bold')
                        ->sortable(),
                    TextColumn::make('jabatan')->label('Jabatan')->placeholder('-')->searchable()->sortable(),
                    TextColumn::make('fungsi')
                        ->label('Fungsi')
                        ->badge()
                        ->color('gray')
                        ->state(fn (Pegawai $record): string => $record->fungsiBerlaku()->label())
                        ->toggleable()
                        ->sortable(query: fn (Builder $query, string $arah): Builder => $query->orderByRaw(
                            'CASE WHEN pegawai.fungsi = ? OR EXISTS (SELECT 1 FROM akun_peran JOIN peran ON peran.id = akun_peran.peran_id WHERE akun_peran.akun_id = pegawai.akun_id AND peran.kode IN (?, ?)) THEN 0 ELSE 1 END '.(strtolower($arah) === 'desc' ? 'desc' : 'asc'),
                            [FungsiPegawai::Guru->value, PeranBawaan::Guru->value, PeranBawaan::KepalaRa->value],
                        )),
                    TextColumn::make('status_kepegawaian')
                        ->label('Status Kepegawaian')
                        ->badge()
                        ->color('gray')
                        ->formatStateUsing(fn (mixed $state): ?string => $state instanceof StatusKepegawaian ? $state->label() : null)
                        ->placeholder('-')
                        ->toggleable()
                        ->sortable(),
                    TextColumn::make('pendidikan_terakhir')
                        ->label('Pendidikan')
                        ->formatStateUsing(fn (mixed $state): ?string => $state instanceof PendidikanOrangTua ? $state->label() : null)
                        ->placeholder('-')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(),
                    TextColumn::make('mulai_mengajar')->label('Mulai Mengajar')->date('d/m/Y')->placeholder('-')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    TextColumn::make('kartu_nfc')
                        ->label('Kartu Absen')
                        ->badge()
                        ->state(fn (Pegawai $record): string => $record->kartuRingkas())
                        ->color(fn (string $state): string => $state === 'Belum ada' ? 'gray' : 'success')
                        ->toggleable()
                        ->sortable(query: fn (Builder $query, string $arah): Builder => $query->orderByRaw('pegawai.kartu_nfc IS NULL '.(strtolower($arah) === 'desc' ? 'desc' : 'asc'))),
                    TextColumn::make('akun_id')
                        ->label('Akun')
                        ->badge()
                        ->state(fn (Pegawai $record): string => $record->akun_id === null ? 'Tanpa akun' : 'Terhubung')
                        ->color(fn (string $state): string => $state === 'Terhubung' ? 'success' : 'gray')
                        ->sortable(query: fn (Builder $query, string $arah): Builder => $query->orderByRaw('pegawai.akun_id IS NULL '.(strtolower($arah) === 'desc' ? 'desc' : 'asc'))),
                    IconColumn::make('wajib_absen')
                        ->label('Wajib Absen')
                        ->boolean()
                        ->state(fn (Pegawai $record): ?bool => $record->akun === null ? null : PegawaiInfolist::wajibAbsen($record->akun))
                        ->toggleable()
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => DB::table('akun')->whereColumn('akun.id', 'pegawai.akun_id')->select('akun.wajib_absen'))),
                ])
                ->filters([
                    SelectFilter::make('fungsi')
                        ->label('Fungsi')
                        ->options(FungsiPegawai::pilihan())
                        ->query(fn (Builder $query, array $data): Builder => ($fungsi = FungsiPegawai::tryFrom((string) ($data['value'] ?? ''))) === null ? $query : $query->whereIn('pegawai.id', Pegawai::query()->berfungsi($fungsi)->select('id'))),
                    TernaryFilter::make('akun_ada')
                        ->label('Akun')
                        ->placeholder('Semua')
                        ->trueLabel('Terhubung')
                        ->falseLabel('Tanpa akun')
                        ->queries(
                            true: fn (Builder $query) => $query->whereNotNull('akun_id'),
                            false: fn (Builder $query) => $query->whereNull('akun_id'),
                        ),
                ]),
            [
                ViewAction::make()->label('Lihat'),
                self::aksiUbah(),
                self::aksiKartu(),
                self::aksiHubungkan(),
                self::aksiBuatAkun(),
                self::aksiBuatAkunWali(),
            ],
        ), Datatable::MODE_IKON, 'pegawai', new DataLengkapPegawai, self::aksiUnduhan())
            ->emptyStateHeading('Belum ada pegawai')
            ->emptyStateDescription('Tambahkan pegawai dengan tombol Tambah Pegawai. Pegawai boleh tanpa akun masuk.');
    }

    /**
     * Butir di menu unduh tabel (spec 5.6): Excel Daftar GTK untuk membantu mengisi EMIS GTK, dan Excel papan data
     * sekolah. Keduanya hanya terlihat bagi pemegang `pegawai.kelola`.
     *
     * @return array<int, Action>
     */
    private static function aksiUnduhan(): array
    {
        return [
            Action::make('eksporGtk')
                ->label('Excel Daftar GTK')
                ->icon('lucide-file-spreadsheet')
                ->visible(fn (): bool => Gate::allows('pegawai.kelola'))
                ->action(fn (): StreamedResponse => self::kirimExcel(JalankanAksi::coba(fn (): array => app(EksporDaftarGtk::class)->handle(JalankanAksi::pelaku())))),
            Action::make('eksporPapanData')
                ->label('Excel Papan Data')
                ->icon('lucide-table')
                ->visible(fn (): bool => Gate::allows('pegawai.kelola'))
                ->action(fn (): StreamedResponse => self::kirimExcel(JalankanAksi::coba(fn (): array => app(EksporPapanData::class)->handle(JalankanAksi::pelaku())))),
        ];
    }

    /**
     * Mengirim isi berkas hasil ekspor sebagai unduhan .xlsx.
     *
     * @param  array{berkas: string, isi: string}  $hasil
     */
    private static function kirimExcel(array $hasil): StreamedResponse
    {
        return response()->streamDownload(function () use ($hasil): void {
            echo $hasil['isi'];
        }, $hasil['berkas'], ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    /**
     * Halaman daftar dan rincian. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarPegawai::route('/'),
            'view' => LihatPegawai::route('/{record}'),
        ];
    }

    /**
     * Akun yang belum terhubung ke pegawai, paling banyak 50, menurut nama, username, atau email.
     *
     * @return array<int, string>
     */
    private static function cariAkun(string $search): array
    {
        return Akun::query()
            ->whereDoesntHave('pegawai')
            ->where(fn (Builder $q) => $q->where('nama', 'like', "%{$search}%")->orWhere('username', 'like', "{$search}%")->orWhere('email', 'like', "{$search}%"))
            ->with('peran')
            ->orderBy('nama')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Akun $akun): array => [$akun->id => self::labelAkun($akun)])
            ->all();
    }
}
