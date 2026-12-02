<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Admin mengirim ulang tautan aktivasi ke akun staf yang belum aktif, misalnya email sebelumnya tidak sampai (alur 3).
 */
class KirimUlangTautanAktivasiStaf
{
    public function __construct(private KirimTautanAktivasi $kirimTautan) {}

    /**
     * Membuat tautan baru (tautan lama batal) lalu mengirimnya. Hanya untuk akun Belum aktif.
     */
    public function handle(Akun $pelaku, Akun $akun): void
    {
        Gate::forUser($pelaku)->authorize('update', $akun);

        DB::transaction(fn () => $this->kirimTautan->handle(Akun::query()->lockForUpdate()->findOrFail($akun->id), $pelaku));
    }
}
