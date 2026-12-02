<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus peran buatan Admin yang tidak lagi dipakai.
 */
class HapusPeran
{
    /**
     * Menghapus peran beserta izinnya. Peran yang dikunci tidak dapat dihapus sama sekali,
     * dan peran yang masih dipegang akun harus dilepas dulu dari akun-akun itu.
     */
    public function handle(Akun $pelaku, Peran $peran): void
    {
        Gate::forUser($pelaku)->authorize('viewAny', Peran::class);

        if ($peran->dikunci) {
            throw ValidationException::withMessages(['peran' => "Peran {$peran->nama} dikunci dan tidak dapat dihapus."]);
        }

        if ($peran->akun()->exists()) {
            throw ValidationException::withMessages(['peran' => "Peran {$peran->nama} masih dipegang akun. Lepaskan dulu dari akun tersebut."]);
        }

        $peran->delete();
    }
}
