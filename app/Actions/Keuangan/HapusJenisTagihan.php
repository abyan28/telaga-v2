<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus permanen jenis tagihan buatan Bendahara yang belum pernah dipakai tagihan atau penagihan
 * (db Menghapus data). Jenis yang sudah dipakai cukup dinonaktifkan.
 */
class HapusJenisTagihan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus jenis tagihan dan mencatat nilai lamanya di log.
     */
    public function handle(Akun $pelaku, JenisTagihan $jenis): void
    {
        Gate::forUser($pelaku)->authorize('tagihan.kelola');

        DB::transaction(function () use ($pelaku, $jenis) {
            $jenis = JenisTagihan::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($jenis->bawaan()) {
                throw ValidationException::withMessages(['jenis' => "Jenis bawaan {$jenis->nama} tidak dapat dihapus."]);
            }

            if ($jenis->sudahDipakai()) {
                throw ValidationException::withMessages(['jenis' => "Jenis {$jenis->nama} sudah dipakai tagihan. Nonaktifkan saja agar tidak dapat dipilih lagi."]);
            }

            $this->catat->handle(
                AksiLog::Hapus,
                "menghapus jenis tagihan {$jenis->nama}",
                $jenis,
                nilaiLama: ['nama' => $jenis->nama, 'sifat' => $jenis->sifat->value, 'nominal_bawaan' => $jenis->nominal_bawaan],
                pelaku: $pelaku,
            );

            // Kategori kas otomatisnya belum pernah dipakai, karena jenis ini belum punya tagihan.
            KategoriKas::query()->where('jenis_tagihan_id', $jenis->id)->delete();
            $jenis->delete();
        });
    }
}
