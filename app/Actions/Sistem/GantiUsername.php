<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Validator;

/**
 * Pengguna mengganti username dari profil (alur 3). Username tidak boleh dikosongkan.
 */
class GantiUsername
{
    /**
     * Menyimpan username baru setelah diperiksa aturan dan ketersediaannya.
     */
    public function handle(Akun $akun, ?string $username): void
    {
        $data = Validator::make(
            ['username' => trim((string) $username)],
            ['username' => AturanIsianAkun::username($akun)],
            AturanIsianAkun::pesanUsername(),
        )->validate();

        $akun->username = $data['username'];
        $akun->save();
    }
}
