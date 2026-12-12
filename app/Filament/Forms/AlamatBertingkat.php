<?php

namespace App\Filament\Forms;

use App\Enums\Kesiswaan\TingkatWilayah;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Wilayah;
use App\Support\Pengaturan;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Validation\Rule;

/**
 * Isian alamat bertingkat yang dipakai formulir murid dan PPDB (docs/arsitektur.md bagian 8):
 * provinsi, kabupaten/kota, kecamatan, desa/kelurahan, dan kode pos. Yang disimpan hanya kode desa
 * dan kode pos. Tiga pilihan di atasnya hanya alat bantu memilih, diisi dari kode desa saat formulir dibuka.
 */
class AlamatBertingkat
{
    /** Nama isian bantu. Tidak disimpan, dan tidak boleh sama dengan kolom lain di formulir. */
    public const ISIAN_PROVINSI = 'alamat_provinsi';

    public const ISIAN_KABUPATEN = 'alamat_kabupaten';

    public const ISIAN_KECAMATAN = 'alamat_kecamatan';

    /**
     * Daftar isian alamat untuk disisipkan ke schema formulir.
     *
     * @param  string  $kolomKode  nama kolom penyimpan kode desa
     * @param  string  $kolomPos  nama kolom penyimpan kode pos
     * @return array<int, mixed>
     */
    public static function skema(string $kolomKode = 'kode_wilayah', string $kolomPos = 'kode_pos', bool|Closure $wajib = false): array
    {
        return [
            Select::make(self::ISIAN_PROVINSI)
                ->label('Provinsi')
                ->options(fn (): array => Wilayah::pilihan(TingkatWilayah::Provinsi))
                ->default(fn (): ?string => self::awalDariSekolah('provinsi'))
                ->searchable()
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(function (Set $set) use ($kolomKode): void {
                    $set(self::ISIAN_KABUPATEN, null);
                    $set(self::ISIAN_KECAMATAN, null);
                    $set($kolomKode, null);
                }),
            Select::make(self::ISIAN_KABUPATEN)
                ->label('Kabupaten/Kota')
                ->options(fn (Get $get): array => Wilayah::pilihan(TingkatWilayah::Kabupaten, $get(self::ISIAN_PROVINSI) ?: null))
                ->default(fn (): ?string => self::awalDariSekolah('kabupaten'))
                ->searchable()
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(function (Set $set) use ($kolomKode): void {
                    $set(self::ISIAN_KECAMATAN, null);
                    $set($kolomKode, null);
                }),
            Select::make(self::ISIAN_KECAMATAN)
                ->label('Kecamatan')
                ->options(fn (Get $get): array => Wilayah::pilihan(TingkatWilayah::Kecamatan, $get(self::ISIAN_KABUPATEN) ?: null))
                ->searchable()
                ->live()
                ->dehydrated(false)
                ->afterStateUpdated(fn (Set $set) => $set($kolomKode, null)),
            Select::make($kolomKode)
                ->label('Desa/Kelurahan')
                ->helperText('Ketik nama desa atau kelurahan untuk mencari. Pilihan di atas mempersempit hasilnya.')
                ->required($wajib)
                ->options(fn (Get $get): array => Wilayah::pilihan(TingkatWilayah::Desa, $get(self::ISIAN_KECAMATAN) ?: null))
                ->getSearchResultsUsing(fn (string $search, Get $get): array => Wilayah::cariDesa(
                    $search,
                    $get(self::ISIAN_KECAMATAN) ?: $get(self::ISIAN_KABUPATEN) ?: $get(self::ISIAN_PROVINSI) ?: null,
                ))
                // Alamat lama dengan kode yang sudah tidak aktif tetap terbaca (namaLengkapDari tidak menyaring aktif).
                ->getOptionLabelUsing(fn (?string $value): ?string => Wilayah::namaLengkapDari($value))
                ->searchable()
                ->searchPrompt('Pilih kecamatan agar daftar desa tampil, atau ketik nama desa')
                ->live()
                ->rule(Rule::exists('wilayah', 'kode')->where('tingkat', TingkatWilayah::Desa->value))
                ->afterStateHydrated(function (?string $state, Set $set): void {
                    // Data baru (desa kosong) tidak menimpa pilihan awal dari pengaturan Wilayah sekolah.
                    if ($state === null || $state === '') {
                        return;
                    }

                    $induk = Wilayah::indukDari($state);
                    $set(self::ISIAN_PROVINSI, $induk['provinsi']);
                    $set(self::ISIAN_KABUPATEN, $induk['kabupaten']);
                    $set(self::ISIAN_KECAMATAN, $induk['kecamatan']);
                })
                ->afterStateUpdated(function (?string $state, Set $set) use ($kolomPos): void {
                    $induk = Wilayah::indukDari($state);

                    if ($state !== null) {
                        $set(self::ISIAN_PROVINSI, $induk['provinsi']);
                        $set(self::ISIAN_KABUPATEN, $induk['kabupaten']);
                        $set(self::ISIAN_KECAMATAN, $induk['kecamatan']);
                        $set($kolomPos, Wilayah::query()->whereKey($state)->value('kode_pos'));
                    }
                }),
            TextInput::make($kolomPos)
                ->label('Kode Pos')
                ->helperText('Terisi otomatis saat desa dipilih, dan boleh diubah.')
                ->inputMode('numeric')
                ->length(5)
                ->rule('digits:5')
                ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                    'pattern' => '[0-9]{5}',
                    'title' => 'Kode pos berisi tepat 5 angka.',
                ])),
        ];
    }

    /**
     * Kode provinsi atau kabupaten/kota dari pengaturan Wilayah sekolah, dipakai sebagai pilihan awal data baru.
     */
    private static function awalDariSekolah(string $tingkat): ?string
    {
        $kode = app(Pengaturan::class)->tersimpan(KunciPengaturan::KodeWilayahSekolah);

        if (! is_string($kode) || $kode === '') {
            return null;
        }

        return Wilayah::indukDari($kode)[$tingkat];
    }
}
