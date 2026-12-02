<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Tombol "Keluar dari semua perangkat" di profil (arsi 4, Sesi), misalnya saat ponsel hilang.
 */
class KeluarDariPerangkatLain
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Meminta kata sandi saat ini (Keputusan 3 spec 1.3), lalu mengeluarkan akun dari
     * semua perangkat selain $sesiSaatIni.
     */
    public function handle(Akun $akun, string $kataSandi, ?string $sesiSaatIni): void
    {
        if (! Hash::check($kataSandi, (string) $akun->password)) {
            throw ValidationException::withMessages(['kata_sandi' => 'Kata sandi salah.']);
        }

        $akun->keluarkanDariSesiLain($sesiSaatIni);

        $this->catat->handle(AksiLog::KeluarSemuaPerangkat, 'mengeluarkan akunnya dari semua perangkat lain', $akun, pelaku: $akun);
    }
}
