<?php

namespace Tests\Support;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;

/**
 * Pembantu tes untuk data pegawai yang wajib absen.
 */
trait DataPegawaiUji
{
    /**
     * Membuat akun aktif yang wajib absen sejak tanggal `$sejak` (bawaan 1 Juli 2027).
     */
    protected function buatPegawai(string $nama = 'Pegawai', PeranBawaan $peran = PeranBawaan::Guru, string $sejak = '2027-07-01'): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create(['nama' => $nama, 'wajib_absen' => true]);
        $akun->forceFill(['wajib_absen_sejak' => $sejak])->save();

        return $akun;
    }
}
