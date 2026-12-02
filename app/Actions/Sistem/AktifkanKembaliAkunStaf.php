<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Admin mengaktifkan kembali akun guru atau staf yang dinonaktifkan manual (alur 3).
 * Akun nonaktif otomatis hanya untuk wali dan diaktifkan wali sendiri lewat email.
 */
class AktifkanKembaliAkunStaf
{
    public function __construct(private CatatLog $catat, private KirimTautanAktivasi $kirimTautan) {}

    /**
     * Akun yang sudah pernah punya kata sandi menjadi Aktif dan langsung dapat masuk. Akun yang belum pernah
     * punya kata sandi menjadi Belum aktif dan mendapat tautan aktivasi (Keputusan 3 spec 1.8).
     */
    public function handle(Akun $pelaku, Akun $akun): void
    {
        Gate::forUser($pelaku)->authorize('update', $akun);

        DB::transaction(function () use ($pelaku, $akun) {
            $akun = Akun::query()->lockForUpdate()->findOrFail($akun->id);

            if ($akun->status !== Akun::STATUS_NONAKTIF || $akun->nonaktif_karena !== Akun::NONAKTIF_MANUAL) {
                throw ValidationException::withMessages(['akun' => 'Hanya akun yang dinonaktifkan manual yang dapat diaktifkan kembali dari sini.']);
            }

            $statusBaru = $akun->password === null ? Akun::STATUS_BELUM_AKTIF : Akun::STATUS_AKTIF;

            $akun->forceFill([
                'status' => $statusBaru,
                'nonaktif_karena' => null,
                'dinonaktifkan_oleh_id' => null,
                'dinonaktifkan_pada' => null,
            ])->save();

            $this->catat->handle(
                AksiLog::AkunAktifkanKembali,
                "mengaktifkan kembali akun {$akun->nama}",
                $akun,
                nilaiLama: ['status' => Akun::STATUS_NONAKTIF],
                nilaiBaru: ['status' => $statusBaru],
                pelaku: $pelaku,
            );

            if ($statusBaru === Akun::STATUS_BELUM_AKTIF) {
                $this->kirimTautan->handle($akun, $pelaku);
            }
        });
    }
}
