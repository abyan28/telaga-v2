<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Validator;

/**
 * Pengguna membuat, mengganti, atau mengosongkan username dari profil (alur 3).
 */
class GantiUsername
{
    /**
     * Menyimpan username baru. Kosong berarti akun hanya masuk dengan email.
     */
    public function handle(Akun $akun, ?string $username): void
    {
        $data = Validator::make(
            ['username' => blank($username) ? null : trim($username)],
            ['username' => AturanIsianAkun::username($akun)],
            AturanIsianAkun::pesanUsername(),
        )->validate();

        $akun->username = $data['username'];
        $akun->save();
    }
}
