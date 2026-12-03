<?php

namespace App\Filament\Resources\Kesiswaan\Murid;

use App\Enums\Contracts\PilihanIsian;
use App\Enums\Kesiswaan\Agama;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\Kewarganegaraan;
use App\Enums\Kesiswaan\PekerjaanOrangTua;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\PenghasilanOrangTua;
use App\Enums\Kesiswaan\RiwayatBelajar;
use App\Enums\Kesiswaan\StatusOrangTua;
use App\Enums\Kesiswaan\UkuranBaju;
use App\Filament\Forms\AlamatBertingkat;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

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
            ]),
        ]);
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
                TextInput::make('nama_panggilan')->label('Nama Panggilan')->maxLength(50),
                self::pilih('jenis_kelamin', 'Jenis Kelamin', JenisKelamin::class)->required(),
                self::pilih('agama', 'Agama', Agama::class),
                TextInput::make('tempat_lahir')->label('Tempat Lahir')->maxLength(100),
                DatePicker::make('tanggal_lahir')->label('Tanggal Lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                TextInput::make('anak_ke')->label('Anak Ke')->numeric()->minValue(1)->maxValue(30),
                TextInput::make('jumlah_saudara')->label('Jumlah Saudara')->numeric()->minValue(0)->maxValue(30),
                self::pilih('kewarganegaraan', 'Kewarganegaraan', Kewarganegaraan::class),
                TextInput::make('bahasa_sehari_hari')->label('Bahasa Sehari-hari')->maxLength(100),
                Textarea::make('riwayat_penyakit')->label('Kelainan Jasmani atau Penyakit yang Pernah Dialami')->maxLength(255)->columnSpanFull(),
            ]),
            Section::make('Nomor Identitas')->icon('lucide-hash')->columns(2)->schema([
                self::nomor('nik', 'NIK', '[0-9]{16}', 'NIK harus 16 angka.', 16),
                self::nomor('no_kk', 'Nomor KK', '[0-9]{16}', 'Nomor KK harus 16 angka.', 16),
                self::nomor('nisn', 'NISN', '[0-9]{10}', 'NISN harus 10 angka.', 10),
                TextInput::make('nis')
                    ->label('NIS')
                    ->maxLength(20)
                    ->disabled(fn (?Murid $record): bool => filled($record?->nis))
                    ->helperText('NIS yang sudah terbit tidak dapat diubah. Calon baru mendapat NIS dari PPDB.'),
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
                TextInput::make('alamat_jalan')->label('Jalan, Blok, dan Nomor Rumah')->maxLength(255)->columnSpanFull(),
                self::nomor('alamat_rt', 'RT', '[0-9]{1,3}', 'RT hanya berisi angka, paling banyak 3 digit.', 3),
                self::nomor('alamat_rw', 'RW', '[0-9]{1,3}', 'RW hanya berisi angka, paling banyak 3 digit.', 3),
                ...AlamatBertingkat::skema(),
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
                self::pilih("{$awalan}_status", "Keadaan {$nama}", StatusOrangTua::class),
                TextInput::make("{$awalan}_nama")->label("Nama {$nama}")->maxLength(100),
                self::nomor("{$awalan}_nik", "NIK {$nama}", '[0-9]{16}', 'NIK harus 16 angka.', 16),
                TextInput::make("{$awalan}_tempat_lahir")->label('Tempat Lahir')->maxLength(100),
                DatePicker::make("{$awalan}_tanggal_lahir")->label('Tanggal Lahir')->native(false)->displayFormat('d/m/Y')->maxDate(now()),
                self::pilih("{$awalan}_agama", 'Agama', Agama::class),
                self::pilih("{$awalan}_pendidikan", 'Pendidikan Akhir', PendidikanOrangTua::class),
                self::pilih("{$awalan}_pekerjaan", 'Pekerjaan', PekerjaanOrangTua::class)->live(),
                TextInput::make("{$awalan}_pekerjaan_lainnya")
                    ->label('Pekerjaan Lainnya')
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => $get("{$awalan}_pekerjaan") === PekerjaanOrangTua::Lainnya->value),
                self::pilih("{$awalan}_penghasilan", 'Penghasilan per Bulan', PenghasilanOrangTua::class),
                self::nomor("{$awalan}_no_hp", 'Nomor HP', '[0-9]{9,14}', 'Nomor HP hanya berisi angka, 9 sampai 14 digit.', 14),
                Textarea::make("{$awalan}_alamat")
                    ->label('Alamat')
                    ->helperText('Kosongkan jika sama dengan alamat anak.')
                    ->maxLength(255)
                    ->columnSpanFull(),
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
                TextInput::make('tempat_mengaji')->label('Tempat Mengaji')->maxLength(100)->visible(fn (Get $get): bool => (bool) $get('sudah_mengaji')),
                TextInput::make('metode_mengaji')->label('Metode')->maxLength(100)->visible(fn (Get $get): bool => (bool) $get('sudah_mengaji')),
                TextInput::make('jilid_mengaji')->label('Jilid')->maxLength(20)->visible(fn (Get $get): bool => (bool) $get('sudah_mengaji')),
                self::pilih('riwayat_belajar', 'Pernah Belajar di', RiwayatBelajar::class)->live(),
                TextInput::make('tempat_belajar')
                    ->label('Nama PAUD atau Tempat Les')
                    ->maxLength(100)
                    ->visible(fn (Get $get): bool => in_array($get('riwayat_belajar'), [RiwayatBelajar::Paud->value, RiwayatBelajar::Les->value], true)),
                self::pilih('ukuran_baju', 'Ukuran Baju', UkuranBaju::class),
            ]),
        ];
    }
}
