<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Melepas tautan akun wali dari anak. Jika itu tautan terakhir, peran Wali dicabut dari akun (peran lain tetap),
 * karena akun tanpa anak tidak punya data yang dapat diakses.
 */
class LepasWali
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Melepas tautan dan mencatatnya di log.
     */
    public function handle(Akun $pelaku, Akun $wali, Murid $murid): void
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        DB::transaction(function () use ($pelaku, $wali, $murid): void {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $murid = Murid::query()->findOrFail($murid->id);

            if (! $wali->anak()->whereKey($murid->id)->exists()) {
                throw ValidationException::withMessages(['murid' => "{$wali->nama} bukan wali dari {$murid->nama_lengkap}."]);
            }

            $wali->anak()->detach($murid->id);

            $peranDicabut = $wali->anak()->doesntExist() && $wali->adalahWali();

            if ($peranDicabut) {
                $wali->peran()->detach(Peran::bawaan(PeranBawaan::Wali)->id);
                $wali->lupakanIzin();
            }

            $this->catat->handle(
                AksiLog::WaliLepas,
                "melepas {$wali->nama} dari anak {$murid->nama_lengkap}",
                $wali,
                nilaiLama: ['murid_id' => $murid->id, 'murid' => $murid->nama_lengkap],
                dataTambahan: $peranDicabut ? ['peran_wali_dicabut' => true] : null,
                pelaku: $pelaku,
            );
        });
    }
}
