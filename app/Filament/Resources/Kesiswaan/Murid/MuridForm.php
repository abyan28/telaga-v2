<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Actions\Kesiswaan\AturanIsianMurid;
use App\Actions\Kesiswaan\SimpanMurid;
use App\Actions\Ppdb\PeriksaNikAnak;
use App\Enums\Contracts\PilihanIsian;
use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\CitaCita;
use App\Enums\Kesiswaan\Disabilitas;
use App\Enums\Kesiswaan\DomisiliOrangTua;
use App\Enums\Kesiswaan\GolonganDarah;
use App\Enums\Kesiswaan\Hobi;
use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\JenisImunisasi;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\KebutuhanKhusus;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\StatusTempatTinggal;
use App\Enums\Kesiswaan\Transportasi;
use App\Enums\Kesiswaan\UkuranBaju;
use App\Enums\Kesiswaan\WaktuTempuh;
use App\Enums\Kesiswaan\YangMembiayai;
use App\Filament\Forms\AlamatBertingkat;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\PetaKoordinat;
use App\Filament\Forms\Select;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Peta\HitungJarakSekolah;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Isian biodata murid untuk halaman Tambah dan Ubah (docs/database.md, tabel murid). Isiannya dikelompokkan
 * menurut Formulir PPDB: Identitas, Alamat, Ayah, Ibu, dan Keterangan lain. Kuncinya sama dengan yang dibaca SimpanMurid.
 */
class MuridForm
{
    /**
     * Susunan formulir bertab. `$baru` menambah isian tanggal aktif, khusus saat murid baru ditambah.
     */
    public static function skema(Schema $schema, bool $baru): Schema
    {
        return $schema->components([
            Tabs::make('Biodata')->columnSpanFull()->persistTabInQueryString()->tabs([
                Tab::make('Identitas')->icon('lucide-id-card')->schema(self::identitas($baru)),
                Tab::make('Alamat')->icon('lucide-map-pin')->schema(self::alamat()),
                Tab::make('Ayah')->icon('lucide-user')->schema(self::orangTua('ayah', 'Ayah')),
                Tab::make('Ibu')->icon('lucide-user-round')->schema(self::orangTua('ibu', 'Ibu')),
                Tab::make('Keterangan Lain')->icon('lucide-notebook-pen')->schema(self::keteranganLain()),
                Tab::make('Data Tambahan')->icon('lucide-clipboard-list')->schema(self::dataTambahan()),
                Tab::make('Buku Induk')->icon('lucide-book-marked')->schema(self::bukuInduk()),
                Tab::make('Wali')
                    ->icon('lucide-shield-user')
                    ->visible(fn (Get $get): bool => AturanIsianMurid::perluWali(['ayah_status' => $get('ayah_status'), 'ibu_status' => $get('ibu_status')]))
                    ->schema(self::wali()),
            ]),
        ]);
    }

    /**
     * Penanda wajib sebuah isian menurut aturan SimpanMurid, dihitung dari keadaan formulir saat ini.
     */
    private static function wajib(string $kolom): Closure
    {
        return function (Get $get, ?Murid $record) use ($kolom): bool {
            $isian = [];

            foreach (['ayah_status', 'ibu_status', 'ayah_pekerjaan', 'ibu_pekerjaan', 'sudah_mengaji', 'riwayat_belajar'] as $pemicu) {
                $isian[$pemicu] = $get($pemicu);
            }

            return in_array($kolom, SimpanMurid::wajib($record, $isian), true);
        };
    }

    /**
     * Pilihan Select dari enum pilihan.
     *
     * @param  class-string<PilihanIsian>  $enum
     */
    private static function pilih(string $kolom, string $label, string $enum): Select
    {
        return Select::make($kolom)->label($label)->options($enum::pilihan());
    }

    /**
     * Isian bernomor yang hanya berisi angka dengan panjang tertentu, diperiksa di peramban dan di server.
     */
    private static function nomor(string $kolom, string $label, string $pola, string $pesan, int $maks): TextInput
    {
        return TextInput::make($kolom)
            ->label($label)
            ->inputMode('numeric')
            ->maxLength($maks)
            ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => $pola, 'title' => $pesan]));
    }

    /**
     * @return array<int, mixed>
     */
    private static function identitas(bool $baru): array
    {
        return [
            Section::make('Identitas Anak')->icon('lucide-baby')->columns(2)->schema([
                TextInput::make('nama_lengkap')->label('Nama Lengkap')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
                TextInput::make('nama_panggilan')->required(self::wajib('nama_panggilan'))->label('Nama Panggilan')->maxLength(50),
                self::pilih('jenis_kelamin', 'Jenis Kelamin', JenisKelamin::class)->required(),
                self::pilih('agama', 'Agama', Agama::class)->required(self::wajib('agama')),
                TextInput::make('tempat_lahir')->required(self::wajib('tempat_lahir'))->label('Tempat Lahir')->maxLength(100)->extraInputAttributes(['data-saran-kota' => '', 'autocomplete' => 'off']),
                DatePicker::make('tanggal_lahir')->required(self::wajib('tanggal_lahir'))->label('Tanggal Lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                TextInput::make('anak_ke')->required(self::wajib('anak_ke'))->label('Anak Ke')->numeric()->minValue(1)->maxValue(30)
                    ->extraInputAttributes(ValidasiPeramban::batasDariIsian('jumlah_saudara', AturanIsianMurid::POLA_PESAN_ANAK_KE)),
                TextInput::make('jumlah_saudara')->required(self::wajib('jumlah_saudara'))->label('Jumlah Saudara Kandung')->numeric()->minValue(0)->maxValue(30)->helperText('Tidak termasuk anak ini.'),
                self::pilih('kewarganegaraan', 'Kewarganegaraan', Kewarganegaraan::class)->required(self::wajib('kewarganegaraan')),
                TextInput::make('bahasa_sehari_hari')->required(self::wajib('bahasa_sehari_hari'))->label('Bahasa Sehari-hari')->maxLength(100),
                Textarea::make('riwayat_penyakit')->label('Kelainan Jasmani atau Penyakit yang Pernah Dialami')->maxLength(255)->columnSpanFull(),
            ]),
            Section::make('Nomor Identitas')->icon('lucide-hash')->columns(2)->schema([
                self::nomor('nik', 'NIK', '[0-9]{16}', 'NIK harus 16 angka.', 16)->required(self::wajib('nik'))
                    ->live(onBlur: true)
                    ->helperText(fn (Get $get, ?Murid $record): ?string => Auth::user() === null ? null : app(PeriksaNikAnak::class)->handle(Auth::user(), $get('nik'), $record?->id)),
                self::nomor('no_kk', 'Nomor KK', '[0-9]{16}', 'Nomor KK harus 16 angka.', 16)->required(self::wajib('no_kk')),
                self::nomor('nisn', 'NISN', '[0-9]{10}', 'NISN harus 10 angka.', 10),
                TextInput::make('nis')
                    ->label('NIS')
                    ->inputMode('numeric')
                    ->regex('/^[0-9]+$/')
                    ->validationMessages(['regex' => 'NIS hanya berisi angka.'])
                    ->maxLength(20)
                    ->disabled(fn (?Murid $record): bool => filled($record?->nis) || ($record !== null && ! Gate::allows('kelola', $record)))
                    ->helperText(fn (?Murid $record): string => $record !== null && ! Gate::allows('kelola', $record)
                        ? 'NIS diisi oleh Operator.'
                        : 'NIS yang sudah terbit tidak dapat diubah. Calon baru mendapat NIS dari PPDB.'),
                ...($baru ? [
                    DatePicker::make('tanggal_aktif')
                        ->label('Tanggal Aktif')
                        ->helperText('Tanggal murid mulai bersekolah. Dipakai untuk menentukan bulan awal SPP.')
                        ->native(false)
                        ->displayFormat('d/m/Y')
                        ->default(now())
                        ->required(),
                ] : []),
            ]),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function alamat(): array
    {
        return [
            Section::make('Alamat Anak')->icon('lucide-house')->columns(2)->schema([
                TextInput::make('alamat_jalan')->required(self::wajib('alamat_jalan'))->label('Jalan, Blok, dan Nomor Rumah')->maxLength(255)->columnSpanFull(),
                self::nomor('alamat_rt', 'RT', '[0-9]{1,3}', 'RT hanya berisi angka, paling banyak 3 digit.', 3)->required(self::wajib('alamat_rt')),
                self::nomor('alamat_rw', 'RW', '[0-9]{1,3}', 'RW hanya berisi angka, paling banyak 3 digit.', 3)->required(self::wajib('alamat_rw')),
                ...AlamatBertingkat::skema(wajib: self::wajib('kode_wilayah')),
            ]),
        ];
    }

    /**
     * Isian ayah atau ibu, dengan awalan kolom `ayah_` atau `ibu_`.
     *
     * @return array<int, mixed>
     */
    private static function orangTua(string $awalan, string $nama): array
    {
        return [
            Section::make("Identitas {$nama}")->icon('lucide-contact')->columns(2)->schema([
                self::pilih("{$awalan}_status", "Keadaan {$nama}", StatusOrangTua::class)->required(self::wajib("{$awalan}_status"))->live(),
                TextInput::make("{$awalan}_nama")->required(self::wajib("{$awalan}_nama"))->label("Nama {$nama}")->maxLength(100),
                self::nomor("{$awalan}_nik", "NIK {$nama}", '[0-9]{16}', 'NIK harus 16 angka.', 16)->required(self::wajib("{$awalan}_nik")),
                TextInput::make("{$awalan}_tempat_lahir")->required(self::wajib("{$awalan}_tempat_lahir"))->label('Tempat Lahir')->maxLength(100)->extraInputAttributes(['data-saran-kota' => '', 'autocomplete' => 'off']),
                DatePicker::make("{$awalan}_tanggal_lahir")->required(self::wajib("{$awalan}_tanggal_lahir"))->label('Tanggal Lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                self::pilih("{$awalan}_agama", 'Agama', Agama::class)->required(self::wajib("{$awalan}_agama")),
                self::pilih("{$awalan}_kewarganegaraan", 'Kewarganegaraan', Kewarganegaraan::class)->default(Kewarganegaraan::Wni->value)->required(self::wajib("{$awalan}_kewarganegaraan")),
                self::pilih("{$awalan}_domisili", 'Domisili', DomisiliOrangTua::class)->default(DomisiliOrangTua::DalamNegeri->value)->required(self::wajib("{$awalan}_domisili")),
                self::pilih("{$awalan}_pendidikan", 'Pendidikan Akhir', PendidikanOrangTua::class)->required(self::wajib("{$awalan}_pendidikan")),
                self::pilih("{$awalan}_pekerjaan", 'Pekerjaan', PekerjaanOrangTua::class)->required(self::wajib("{$awalan}_pekerjaan"))->live(),
                TextInput::make("{$awalan}_pekerjaan_lainnya")
                    ->required(self::wajib("{$awalan}_pekerjaan_lainnya"))
                    ->label('Pekerjaan Lainnya')
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => $get("{$awalan}_pekerjaan") === PekerjaanOrangTua::Lainnya->value),
                self::pilih("{$awalan}_penghasilan", 'Penghasilan per Bulan', PenghasilanOrangTua::class)->required(self::wajib("{$awalan}_penghasilan")),
                self::nomor("{$awalan}_no_hp", 'Nomor HP', '[0-9]{9,14}', 'Nomor HP hanya berisi angka, 9 sampai 14 digit.', 14)->required(self::wajib("{$awalan}_no_hp")),
                Textarea::make("{$awalan}_alamat")
                    ->label('Alamat')
                    ->helperText('Kosongkan jika sama dengan alamat anak.')
                    ->maxLength(255)
                    ->columnSpanFull(),
            ]),
        ];
    }

    /**
     * Isian lembar buku induk (alur 9, Buku induk).
     *
     * @return array<int, mixed>
     */
    private static function bukuInduk(): array
    {
        $saudara = fn (string $kolom, string $label): TextInput => TextInput::make($kolom)->label($label)->integer()->minValue(0)->maxValue(30);

        return [
            Section::make('Keterangan Anak')->icon('lucide-baby')->columns(3)->schema([
                self::pilih('golongan_darah', 'Golongan Darah', GolonganDarah::class),
                TextInput::make('ciri_khusus')->label('Ciri-ciri Khusus')->maxLength(255)->columnSpan(2),
                $saudara('saudara_tiri', 'Saudara Tiri'),
                $saudara('saudara_angkat', 'Saudara Angkat'),
            ]),
            Section::make('Mutasi dan Kelulusan')->icon('lucide-graduation-cap')->columns(2)
                ->description('Sekolah lanjutan dan data ijazah baru tercetak di buku induk setelah status murid Lulus.')
                ->schema([
                    TextInput::make('asal_ra_tk')->label('Berasal dari RA atau TK')->maxLength(150),
                    TextInput::make('sekolah_lanjutan')->label('Melanjutkan ke Sekolah')->maxLength(150),
                    TextInput::make('no_ijazah')->label('Nomor Ijazah')->maxLength(50),
                    DatePicker::make('tanggal_ijazah')->label('Tanggal Ijazah'),
                ]),
        ];
    }

    /**
     * @return array<int, mixed>
     */
    private static function keteranganLain(): array
    {
        return [
            Section::make('Mengaji dan Riwayat Belajar')->icon('lucide-book-open')->columns(2)->schema([
                Toggle::make('sudah_mengaji')->label('Sudah Mengaji')->live()->columnSpanFull(),
                TextInput::make('tempat_mengaji')->required(self::wajib('tempat_mengaji'))->label('Tempat Mengaji')->maxLength(100)->visible(fn (Get $get): bool => (bool) $get('sudah_mengaji')),
                TextInput::make('metode_mengaji')->required(self::wajib('metode_mengaji'))->label('Metode')->maxLength(100)->visible(fn (Get $get): bool => (bool) $get('sudah_mengaji')),
                TextInput::make('jilid_mengaji')->required(self::wajib('jilid_mengaji'))->label('Jilid')->maxLength(20)->visible(fn (Get $get): bool => (bool) $get('sudah_mengaji')),
                self::pilih('riwayat_belajar', 'Pernah Belajar di', RiwayatBelajar::class)->required(self::wajib('riwayat_belajar'))->live(),
                TextInput::make('tempat_belajar')
                    ->required(self::wajib('tempat_belajar'))
                    ->label('Nama PAUD atau Tempat Les')
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => in_array($get('riwayat_belajar'), [RiwayatBelajar::Paud->value, RiwayatBelajar::Les->value], true)),
                self::pilih('ukuran_baju', 'Ukuran Baju', UkuranBaju::class)->required(self::wajib('ukuran_baju')),
            ]),
            Section::make('Kebutuhan Khusus dan Disabilitas')->icon('lucide-accessibility')->columns(2)->schema([
                self::pilih('kebutuhan_khusus', 'Kebutuhan Khusus', KebutuhanKhusus::class)->default(KebutuhanKhusus::TidakAda->value)->selectablePlaceholder(false),
                self::pilih('disabilitas', 'Disabilitas', Disabilitas::class)->default(Disabilitas::TidakAda->value)->selectablePlaceholder(false),
            ]),
        ];
    }

    /**
     * Data tambahan untuk EMIS (spec 4A.2). Wali dapat mengisinya sendiri dari portal (spec 4A.3), Operator dapat
     * mengisinya atau melengkapinya di sini. Enam isian pertama menentukan kelengkapan, selebihnya opsional.
     *
     * @return array<int, mixed>
     */
    private static function dataTambahan(): array
    {
        return [
            Section::make('Tempat Tinggal dan Pembiayaan')->icon('lucide-house')->columns(2)->schema([
                self::pilih('yang_membiayai', 'Yang Membiayai Sekolah', YangMembiayai::class)->required(self::wajib('yang_membiayai')),
                self::pilih('status_tempat_tinggal', 'Status Tempat Tinggal', StatusTempatTinggal::class)->required(self::wajib('status_tempat_tinggal')),
                self::pilih('transportasi', 'Transportasi ke Sekolah', Transportasi::class)->required(self::wajib('transportasi')),
                self::pilih('jarak_ke_sekolah', 'Jarak ke Sekolah', JarakKeSekolah::class)->required(self::wajib('jarak_ke_sekolah'))
                    ->hintAction(self::aksiHitungJarak())
                    ->helperText('Tombol Hitung Otomatis mengirim lokasi rumah ke layanan peta OpenRouteService untuk memperkirakan jarak dan waktu tempuh, boleh diubah. © openrouteservice.org by HeiGIT | Map data © OpenStreetMap contributors'),
                self::pilih('waktu_tempuh', 'Waktu Tempuh', WaktuTempuh::class)->required(self::wajib('waktu_tempuh')),
                TextInput::make('nama_kepala_keluarga')->required(self::wajib('nama_kepala_keluarga'))->label('Nama Kepala Keluarga')->maxLength(100),
                PetaKoordinat::make()->isian()->denganLokasiSaya()->hanyaIndonesia()->judul('Geser pin ke rumah anak', 'Peta untuk memilih lokasi rumah anak', 'rumah anak'),
                TextInput::make('lintang')
                    ->required(self::wajib('lintang'))
                    ->label('Lintang')
                    ->numeric()
                    ->helperText('Koordinat rumah, di wilayah Indonesia ('.AturanIsianMurid::LINTANG_MIN.' sampai '.AturanIsianMurid::LINTANG_MAKS.'). Terisi dari peta di atas, yang juga dipakai wali di portal.')
                    ->extraInputAttributes(['inputmode' => 'decimal']),
                TextInput::make('bujur')
                    ->required(self::wajib('bujur'))
                    ->label('Bujur')
                    ->numeric()
                    ->helperText('Antara '.AturanIsianMurid::BUJUR_MIN.' dan '.AturanIsianMurid::BUJUR_MAKS.'.')
                    ->extraInputAttributes(['inputmode' => 'decimal']),
            ]),
            Section::make('Bantuan Pemerintah')->icon('lucide-hand-heart')->columns(3)->schema([
                TextInput::make('nomor_kip')->label('Nomor KIP')->maxLength(30),
                TextInput::make('nomor_kks')->label('Nomor KKS')->maxLength(30),
                TextInput::make('nomor_pkh')->label('Nomor PKH')->maxLength(30),
            ]),
            Section::make('Minat dan Imunisasi')->icon('lucide-sparkles')->columns(2)->schema([
                self::pilih('cita_cita', 'Cita-cita', CitaCita::class)->required(self::wajib('cita_cita')),
                self::pilih('hobi', 'Hobi', Hobi::class)->required(self::wajib('hobi')),
                CheckboxList::make('imunisasi')->label('Imunisasi yang Sudah Didapat')->options(JenisImunisasi::pilihan())->columns(3)->columnSpanFull(),
            ]),
        ];
    }

    /**
     * Tombol Hitung Otomatis di isian jarak (spec 5.9): mengisi jarak dan waktu tempuh dari lintang, bujur, dan
     * transportasi yang sedang diisi. Tidak menyimpan apa pun, dan jika gagal pilihan tidak diubah.
     */
    private static function aksiHitungJarak(): Action
    {
        return Action::make('hitungJarak')
            ->label('Hitung Otomatis')
            ->icon('lucide-route')
            ->visible(fn (): bool => app(HitungJarakSekolah::class)->tersedia())
            ->action(function (Get $get, Set $set): void {
                $akun = Auth::user();
                assert($akun instanceof Akun);

                $hasil = app(HitungJarakSekolah::class)->usulkan($akun, $get('lintang'), $get('bujur'), Transportasi::tryFrom((string) $get('transportasi')));

                if (! $hasil->berhasilDihitung()) {
                    Notifikasi::peringatan((string) $hasil->pesan)->send();

                    return;
                }

                $set('jarak_ke_sekolah', $hasil->jarak?->value);
                $set('waktu_tempuh', $hasil->waktu?->value);
                Notification::make()->success()->title('Jarak dan waktu tempuh terisi sebagai perkiraan. Periksa, lalu simpan.')->send();
            });
    }

    /**
     * Data wali, tampil hanya jika ayah dan ibu sama-sama meninggal atau tidak diketahui (alur 5).
     *
     * @return array<int, mixed>
     */
    private static function wali(): array
    {
        return [
            Section::make('Identitas Wali')->icon('lucide-contact')->columns(2)->schema([
                TextInput::make('wali_nama')->required(self::wajib('wali_nama'))->label('Nama Wali')->maxLength(100),
                self::nomor('wali_nik', 'NIK Wali', '[0-9]{16}', 'NIK harus 16 angka.', 16)->required(self::wajib('wali_nik')),
                TextInput::make('wali_tempat_lahir')->required(self::wajib('wali_tempat_lahir'))->label('Tempat Lahir')->maxLength(100)->extraInputAttributes(['data-saran-kota' => '', 'autocomplete' => 'off']),
                DatePicker::make('wali_tanggal_lahir')->required(self::wajib('wali_tanggal_lahir'))->label('Tanggal Lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                self::pilih('wali_pendidikan', 'Pendidikan Akhir', PendidikanOrangTua::class)->required(self::wajib('wali_pendidikan')),
                self::pilih('wali_pekerjaan', 'Pekerjaan', PekerjaanOrangTua::class)->required(self::wajib('wali_pekerjaan')),
                self::pilih('wali_penghasilan', 'Penghasilan per Bulan', PenghasilanOrangTua::class)->required(self::wajib('wali_penghasilan')),
                self::nomor('wali_no_hp', 'Nomor HP', '[0-9]{9,14}', 'Nomor HP hanya berisi angka, 9 sampai 14 digit.', 14)->required(self::wajib('wali_no_hp')),
            ]),
        ];
    }
}
