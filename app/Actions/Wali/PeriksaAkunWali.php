<?php

namespace App\Actions\Wali;

use App\Models\Sistem\Akun;
use Illuminate\Validation\ValidationException;

/**
 * Pemeriksaan bersama untuk tindakan pada akun wali: akun harus berperan Wali dan tidak berperan staf.
 * Akun guru yang juga wali diubah Admin lewat Manajemen Akun (spec 2.4, Keputusan 3).
 */
class PeriksaAkunWali
{
    /**
     * Memastikan akun adalah akun wali murni. Dilempar sebagai kesalahan isian `akun`.
     *
     * @throws ValidationException
     */
    public function handle(Akun $akun): void
    {
        $akun->loadMissing('peran');

        if (! $akun->adalahWali()) {
            throw ValidationException::withMessages(['akun' => "{$akun->nama} bukan akun wali."]);
        }

        if ($akun->punyaPeranStaf()) {
            throw ValidationException::withMessages(['akun' => "{$akun->nama} juga berperan sebagai staf. Akunnya diubah Admin lewat Manajemen Akun."]);
        }
    }
}
