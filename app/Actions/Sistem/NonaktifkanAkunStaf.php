<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Admin menonaktifkan akun guru atau staf, misalnya karena guru berhenti (alur 3, Nonaktif manual).
 * Akun tidak dihapus agar data dan log tetap utuh.
 */
class NonaktifkanAkunStaf
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah akun Aktif atau Belum aktif menjadi Nonaktif manual dan mengeluarkannya dari semua perangkat.
     * Ditolak untuk akun sendiri (Keputusan 1 spec 1.8) dan untuk satu-satunya Admin aktif.
     */
    public function handle(Akun $pelaku, Akun $akun): void
    {
        Gate::forUser($pelaku)->authorize('update', $akun);

        if ($pelaku->is($akun)) {
            throw ValidationException::withMessages(['akun' => 'Anda tidak dapat menonaktifkan akun Anda sendiri. Minta Admin lain melakukannya.']);
        }

        DB::transaction(function () use ($pelaku, $akun) {
            // Baris peran Admin dikunci lebih dulu agar dua Admin yang saling menonaktifkan tidak menghabiskan semua Admin.
            $admin = Peran::query()->whereKey(Peran::bawaan(PeranBawaan::Admin)->id)->lockForUpdate()->firstOrFail();
            $akun = Akun::query()->lockForUpdate()->findOrFail($akun->id);

            if (! in_array($akun->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)) {
                throw ValidationException::withMessages(['akun' => 'Hanya akun Aktif atau Belum aktif yang dapat dinonaktifkan.']);
            }

            if ($akun->status === Akun::STATUS_AKTIF && $akun->adalahAdmin() && ! $admin->adaAkunAktifSelain($akun)) {
                throw ValidationException::withMessages(['akun' => 'Akun ini satu-satunya Admin aktif. Berikan peran Admin ke akun lain dulu.']);
            }

            $statusLama = $akun->status;

            $akun->forceFill([
                'status' => Akun::STATUS_NONAKTIF,
                'nonaktif_karena' => Akun::NONAKTIF_MANUAL,
                'dinonaktifkan_oleh_id' => $pelaku->id,
                'dinonaktifkan_pada' => now(),
            ])->save();

            $akun->keluarkanDariSesiLain();

            $this->catat->handle(
                AksiLog::AkunNonaktifkan,
                "menonaktifkan akun {$akun->nama}",
                $akun,
                nilaiLama: ['status' => $statusLama],
                nilaiBaru: ['status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_MANUAL],
                pelaku: $pelaku,
            );
        });
    }
}
