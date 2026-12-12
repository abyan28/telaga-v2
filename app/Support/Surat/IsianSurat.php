<?php

namespace App\Support\Surat;

use App\Enums\Surat\SumberDataSurat;

/**
 * Daftar isian otomatis surat (alur 11). Kunci disimpan di HTML template sebagai tanda isian, labelnya tampil di editor.
 */
class IsianSurat
{
    public const NOMOR = 'nomor_surat';

    public const TANGGAL = 'tanggal_surat';

    private const UMUM = [
        self::NOMOR => 'Nomor Surat',
        self::TANGGAL => 'Tanggal Surat',
        'nama_sekolah' => 'Nama Sekolah',
        'alamat_sekolah' => 'Alamat Sekolah',
        'kota' => 'Kota',
        'nama_kepala' => 'Nama Kepala RA',
        'nuptk_kepala' => 'NUPTK Kepala RA',
        'tahun_ajaran' => 'Tahun Ajaran',
    ];

    private const MURID = [
        'nama_murid' => 'Nama Murid',
        'nis' => 'NIS',
        'nisn' => 'NISN',
        'kelas' => 'Kelas',
        'jenis_kelamin' => 'Jenis Kelamin Murid',
        'tempat_lahir' => 'Tempat Lahir Murid',
        'tanggal_lahir' => 'Tanggal Lahir Murid',
        'nama_ayah' => 'Nama Ayah',
        'nama_ibu' => 'Nama Ibu',
        'alamat_murid' => 'Alamat Murid',
    ];

    private const PEGAWAI = [
        'nama_pegawai' => 'Nama Pegawai',
        'nuptk' => 'NUPTK Pegawai',
        'jabatan' => 'Jabatan',
        'tempat_lahir_pegawai' => 'Tempat Lahir Pegawai',
        'tanggal_lahir_pegawai' => 'Tanggal Lahir Pegawai',
        'pendidikan' => 'Pendidikan Terakhir',
        'status_kepegawaian' => 'Status Kepegawaian',
        'mulai_mengajar' => 'Mulai Mengajar',
        'alamat_pegawai' => 'Alamat Pegawai',
    ];

    /**
     * Isian yang tersedia untuk satu sumber data: kunci => label.
     *
     * @return array<string, string>
     */
    public static function daftar(SumberDataSurat $sumber): array
    {
        return self::UMUM + match ($sumber) {
            SumberDataSurat::Murid => self::MURID,
            SumberDataSurat::Pegawai => self::PEGAWAI,
            SumberDataSurat::Tanpa => [],
        };
    }

    /**
     * Label isian untuk pesan kesalahan, termasuk yang bukan milik sumber data jenis itu.
     */
    public static function label(string $kunci): string
    {
        return (self::UMUM + self::MURID + self::PEGAWAI)[$kunci] ?? $kunci;
    }

    /**
     * Nilai contoh untuk pratinjau template: label dalam kurung siku.
     *
     * @return array<string, string>
     */
    public static function contoh(SumberDataSurat $sumber): array
    {
        return array_map(fn (string $label): string => "[{$label}]", self::daftar($sumber));
    }
}
