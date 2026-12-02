<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus peran buatan Admin yang tidak lagi dipakai.
 */
class HapusPeran
{
    public function __construct(private CatatLog $catat) {}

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

        DB::transaction(function () use ($pelaku, $peran) {
            $izin = $peran->barisIzin()->pluck('izin')->sort()->values()->all();

            // Dicatat sebelum dihapus, supaya nilai lamanya masih terbaca. Baris izin ikut terhapus (cascade).
            $this->catat->handle(
                AksiLog::Hapus,
                "menghapus peran {$peran->nama}",
                $peran,
                nilaiLama: ['nama' => $peran->nama, 'izin' => $izin],
                pelaku: $pelaku,
            );

            $peran->delete();
        });
    }
}
