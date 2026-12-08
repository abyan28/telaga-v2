<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus jenis ketidakhadiran yang belum pernah dipakai (db, Menghapus data). Yang sudah dipakai dinonaktifkan.
 */
class HapusJenisKetidakhadiran
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus jenis jika belum dirujuk.
     */
    public function handle(Akun $pelaku, JenisKetidakhadiran $jenis): void
    {
        Gate::forUser($pelaku)->authorize('absensi_pegawai.atur');

        DB::transaction(function () use ($pelaku, $jenis): void {
            $jenis = JenisKetidakhadiran::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($jenis->sudahDipakai()) {
                throw ValidationException::withMessages(['jenis' => 'Jenis ini sudah dipakai, jadi tidak dapat dihapus. Nonaktifkan saja.']);
            }

            $this->catat->handle(AksiLog::JenisKetidakhadiranHapus, "menghapus jenis ketidakhadiran {$jenis->nama}", $jenis, nilaiLama: ['nama' => $jenis->nama, 'batas_hari_tanpa_bukti' => $jenis->batas_hari_tanpa_bukti], pelaku: $pelaku);
            $jenis->delete();
        });
    }
}
