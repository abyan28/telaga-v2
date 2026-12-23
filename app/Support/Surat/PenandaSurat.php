<?php

namespace App\Support\Surat;

use App\Enums\Surat\SumberDataSurat;

/**
 * Daftar penanda `${…}` yang dikenal di berkas Word surat (alur 11, Jenis surat dan template). Penanda terbit diisi saat
 * surat diterbitkan, penanda data diisi saat Draf dibuat atau berkasnya diganti.
 */
final class PenandaSurat
{
    public const NOMOR = 'nomor';

    public const TANGGAL = 'tanggal';

    public const TTD = 'ttd';

    /** Diisi saat terbit. */
    public const TERBIT = [
        self::NOMOR => 'Nomor surat (wajib ada)',
        self::TANGGAL => 'Tanggal terbit',
        self::TTD => 'Gambar tanda tangan dan stempel',
        'nama_penanda' => 'Nama penanda tangan',
        'jabatan_penanda' => 'Jabatan penanda tangan',
        'nuptk_penanda' => 'NUPTK penanda tangan',
    ];

    /** Data sekolah, ada di semua sumber data. */
    public const UMUM = [
        'nama_sekolah' => 'Nama sekolah',
        'alamat_sekolah' => 'Alamat sekolah',
        'kota' => 'Kota',
        'tahun_ajaran' => 'Tahun ajaran aktif',
    ];

    /** Data murid. */
    public const MURID = [
        'nama_murid' => 'Nama murid',
        'nis' => 'NIS',
        'nisn' => 'NISN',
        'kelas' => 'Kelas',
        'jenis_kelamin' => 'Jenis kelamin',
        'tempat_lahir' => 'Tempat lahir',
        'tanggal_lahir' => 'Tanggal lahir',
        'nama_ayah' => 'Nama ayah',
        'nama_ibu' => 'Nama ibu',
        'alamat_murid' => 'Alamat murid',
    ];

    /** Data pegawai. */
    public const PEGAWAI = [
        'nama_pegawai' => 'Nama pegawai',
        'nuptk' => 'NUPTK pegawai',
        'jabatan' => 'Jabatan pegawai',
        'tempat_lahir_pegawai' => 'Tempat lahir pegawai',
        'tanggal_lahir_pegawai' => 'Tanggal lahir pegawai',
        'pendidikan' => 'Pendidikan terakhir',
        'status_kepegawaian' => 'Status kepegawaian',
        'mulai_mengajar' => 'Mulai mengajar',
        'alamat_pegawai' => 'Alamat pegawai',
    ];

    /**
     * Penanda yang boleh dipakai jenis surat dengan sumber data ini, kunci => label.
     *
     * @return array<string, string>
     */
    public static function daftar(SumberDataSurat $sumber): array
    {
        return self::TERBIT + self::UMUM + match ($sumber) {
            SumberDataSurat::Murid => self::MURID,
            SumberDataSurat::Pegawai => self::PEGAWAI,
            SumberDataSurat::Tanpa => [],
        };
    }

    /**
     * Kunci penanda tanpa pengaturan ukuran gambar, misalnya `ttd:5cm:2cm` menjadi `ttd`.
     */
    public static function kunci(string $penanda): string
    {
        return str_starts_with($penanda, self::TTD.':') ? self::TTD : $penanda;
    }

    /**
     * Label penanda, atau kuncinya sendiri bila tidak dikenal.
     */
    public static function label(string $kunci): string
    {
        return (self::TERBIT + self::UMUM + self::MURID + self::PEGAWAI)[self::kunci($kunci)] ?? $kunci;
    }

    /**
     * Apakah penanda ini diisi saat terbit.
     */
    public static function saatTerbit(string $penanda): bool
    {
        return array_key_exists(self::kunci($penanda), self::TERBIT);
    }

    /**
     * Pesan penolakan untuk daftar penanda di satu berkas, atau null bila semuanya boleh dipakai.
     *
     * @param  list<string>  $penanda
     */
    public static function salah(array $penanda, SumberDataSurat $sumber): ?string
    {
        $dikenal = self::TERBIT + self::UMUM + self::MURID + self::PEGAWAI;
        $boleh = self::daftar($sumber);
        $tulis = fn (array $daftar): string => implode(', ', array_map(fn (string $kunci): string => '${'.$kunci.'}', $daftar));

        $asing = array_values(array_filter($penanda, fn (string $p): bool => ! array_key_exists(self::kunci($p), $dikenal)));
        if ($asing !== []) {
            return 'Penanda '.$tulis($asing).' tidak dikenal. Periksa ejaannya di daftar penanda.';
        }

        $lain = array_values(array_filter($penanda, fn (string $p): bool => ! array_key_exists(self::kunci($p), $boleh)));
        if ($lain !== []) {
            $surat = match ($sumber) {
                SumberDataSurat::Murid => 'surat murid',
                SumberDataSurat::Pegawai => 'surat pegawai',
                SumberDataSurat::Tanpa => 'surat tanpa data',
            };

            return 'Penanda '.$tulis($lain).' tidak dapat dipakai pada '.$surat.'.';
        }

        if (! in_array(self::NOMOR, $penanda, true)) {
            return 'Berkas Word wajib memuat penanda ${nomor}, agar surat yang terbit bernomor.';
        }

        return null;
    }
}
