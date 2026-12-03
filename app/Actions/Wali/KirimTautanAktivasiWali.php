<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\KirimTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Operator mengirim ulang tautan aktivasi ke satu akun wali, misalnya email sebelumnya tidak sampai (alur 3).
 */
class KirimTautanAktivasiWali
{
    public function __construct(
        private PeriksaAkunWali $periksa,
        private KirimTautanAktivasi $kirimTautan,
        private KirimTautanAktivasiUlang $aktivasiUlang,
    ) {}

    /**
     * Akun Belum aktif mendapat tautan aktivasi, dan akun nonaktif otomatis mendapat tautan aktivasi ulang. Tautan lama batal.
     */
    public function handle(Akun $pelaku, Akun $wali): void
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        DB::transaction(function () use ($pelaku, $wali): void {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $this->periksa->handle($wali);

            if ($wali->status === Akun::STATUS_BELUM_AKTIF) {
                $this->kirimTautan->handle($wali, $pelaku);
            } elseif ($wali->nonaktifOtomatis()) {
                $this->aktivasiUlang->handle($wali);
            } else {
                throw ValidationException::withMessages(['akun' => 'Tautan aktivasi hanya untuk akun yang Belum aktif atau nonaktif otomatis.']);
            }
        });
    }
}
