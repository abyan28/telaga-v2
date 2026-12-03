<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Operator menonaktifkan akun wali secara manual (alur 3, Nonaktif manual). Akunnya hanya dapat diaktifkan kembali
 * oleh pihak yang berwenang, tidak lewat PPDB atau tautan email.
 */
class NonaktifkanAkunWali
{
    public function __construct(private CatatLog $catat, private PeriksaAkunWali $periksa) {}

    /**
     * Mengubah akun Aktif atau Belum aktif menjadi Nonaktif manual dan mengeluarkannya dari semua perangkat.
     */
    public function handle(Akun $pelaku, Akun $wali): void
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        DB::transaction(function () use ($pelaku, $wali): void {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $this->periksa->handle($wali);

            if (! in_array($wali->status, [Akun::STATUS_AKTIF, Akun::STATUS_BELUM_AKTIF], true)) {
                throw ValidationException::withMessages(['akun' => 'Hanya akun Aktif atau Belum aktif yang dapat dinonaktifkan.']);
            }

            $statusLama = $wali->status;

            $wali->forceFill([
                'status' => Akun::STATUS_NONAKTIF,
                'nonaktif_karena' => Akun::NONAKTIF_MANUAL,
                'dinonaktifkan_oleh_id' => $pelaku->id,
                'dinonaktifkan_pada' => now(),
            ])->save();

            $wali->keluarkanDariSesiLain();

            $this->catat->handle(
                AksiLog::AkunNonaktifkan,
                "menonaktifkan akun wali {$wali->nama}",
                $wali,
                nilaiLama: ['status' => $statusLama],
                nilaiBaru: ['status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_MANUAL],
                pelaku: $pelaku,
            );
        });
    }
}
