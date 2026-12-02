<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Validator;

/**
 * Pengguna mengganti username dari profil (alur 3). Username tidak boleh dikosongkan.
 */
class GantiUsername
{
    public function __construct(private CatatLog $catat) {}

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

        $usernameLama = $akun->username;
        $akun->username = $data['username'];
        $akun->save();

        if ($usernameLama !== $akun->username) {
            $this->catat->handle(
                AksiLog::UsernameGanti,
                'mengganti username',
                $akun,
                nilaiLama: ['username' => $usernameLama],
                nilaiBaru: ['username' => $akun->username],
                pelaku: $akun,
            );
        }
    }
}
