<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menonaktifkan atau mengaktifkan kembali jenis tagihan (db Menghapus data: data induk dinonaktifkan).
 * Jenis nonaktif tidak dapat dipilih untuk tagihan baru. Jenis bawaan selalu aktif, karena dipakai alur otomatis.
 */
class AturAktifJenisTagihan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengatur kolom `aktif` jenis tagihan.
     */
    public function handle(Akun $pelaku, JenisTagihan $jenis, bool $aktif): JenisTagihan
    {
        Gate::forUser($pelaku)->authorize('tagihan.kelola');

        return DB::transaction(function () use ($pelaku, $jenis, $aktif) {
            $jenis = JenisTagihan::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($jenis->bawaan() && ! $aktif) {
                throw ValidationException::withMessages(['aktif' => "Jenis bawaan {$jenis->nama} tidak dapat dinonaktifkan."]);
            }

            if ($jenis->aktif === $aktif) {
                return $jenis;
            }

            $jenis->update(['aktif' => $aktif]);

            $this->catat->handle(
                AksiLog::Ubah,
                ($aktif ? 'mengaktifkan kembali' : 'menonaktifkan')." jenis tagihan {$jenis->nama}",
                $jenis,
                nilaiLama: ['aktif' => ! $aktif],
                nilaiBaru: ['aktif' => $aktif],
                pelaku: $pelaku,
            );

            return $jenis;
        });
    }
}
