<?php

namespace Tests\Support;

/**
 * Isian pegawai yang lengkap untuk tes (Task 12.6).
 */
class IsianPegawaiUji
{
    private static int $urut = 0;

    /**
     * Isian wajib pegawai dengan NIK yang selalu berbeda. Isian di `$ubah` menggantikan bawaannya.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    public static function lengkap(array $ubah = []): array
    {
        return $ubah + [
            'jenis_kelamin' => 'L',
            'nik' => '32150199'.str_pad((string) ++self::$urut, 8, '0', STR_PAD_LEFT),
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '1990-01-01',
            'no_hp' => '081234567890',
            'alamat' => 'Jalan Melati 1',
            'jabatan' => 'Guru',
            'status_kepegawaian' => 'gty',
            'pendidikan_terakhir' => 'd4_s1',
        ];
    }
}
