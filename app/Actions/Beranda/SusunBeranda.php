<?php

namespace App\Actions\Beranda;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use App\Support\Beranda\BagianBeranda;
use App\Support\Beranda\BerandaAdmin;
use App\Support\Beranda\BerandaBendahara;
use App\Support\Beranda\BerandaGuru;
use App\Support\Beranda\BerandaKepalaRa;
use App\Support\Beranda\BerandaOperator;
use App\Support\Beranda\PenyediaBeranda;

/**
 * Menyusun beranda panel staf untuk satu akun (ui 7): satu bagian dari penyedia setiap peran yang dipegangnya.
 * Akun berperan ganda mendapat bagian dari semua perannya.
 */
class SusunBeranda
{
    /**
     * Penyedia beranda yang terdaftar, berurutan seperti tampilannya: Admin, Operator, Kepala RA, Bendahara, Guru.
     * Task modul menambah penyedia perannya di sini.
     *
     * @var list<class-string<PenyediaBeranda>>
     */
    public const PENYEDIA = [
        BerandaAdmin::class,
        BerandaOperator::class,
        BerandaKepalaRa::class,
        BerandaBendahara::class,
        BerandaGuru::class,
    ];

    /**
     * Bagian beranda akun ini. Kosong jika perannya belum punya penyedia.
     *
     * @return list<BagianBeranda>
     */
    public function handle(Akun $akun): array
    {
        $perannya = $akun->peran->map(fn (Peran $peran) => $peran->kode)->filter()->all();
        $hasil = [];

        foreach (self::PENYEDIA as $kelas) {
            $penyedia = app($kelas);

            if (! in_array($penyedia->peran(), $perannya, true)) {
                continue;
            }

            $bagian = $penyedia->bagian($akun);

            if ($bagian !== null && $bagian->butir !== []) {
                $hasil[] = $bagian;
            }
        }

        return $hasil;
    }
}
