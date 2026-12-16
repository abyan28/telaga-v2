<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\PerangkatAbsen;
use App\Models\Absensi\TitikAbsen;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus titik lokasi absen yang belum pernah dipakai (db, Menghapus data). Titik yang sudah dipakai hanya
 * dinonaktifkan.
 */
class HapusTitikAbsen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus titik jika belum dirujuk absensi.
     */
    public function handle(Akun $pelaku, TitikAbsen $titik): void
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.atur');

        DB::transaction(function () use ($pelaku, $titik): void {
            $titik = TitikAbsen::query()->lockForUpdate()->findOrFail($titik->id);

            if ($titik->sudahDipakai()) {
                throw ValidationException::withMessages(['titik' => 'Titik ini sudah dipakai absensi, jadi tidak dapat dihapus. Nonaktifkan saja.']);
            }

            if (PerangkatAbsen::query()->where('titik_absen_id', $titik->id)->exists()) {
                throw ValidationException::withMessages(['titik' => 'Titik ini dipakai perangkat absensi, jadi tidak dapat dihapus. Pindahkan perangkatnya ke titik lain lebih dulu.']);
            }

            $this->catat->handle(AksiLog::TitikAbsenHapus, "menghapus titik absen {$titik->nama}", $titik, nilaiLama: ['nama' => $titik->nama, 'lintang' => $titik->lintang, 'bujur' => $titik->bujur, 'radius' => $titik->radius], pelaku: $pelaku);
            $titik->delete();
        });
    }
}
