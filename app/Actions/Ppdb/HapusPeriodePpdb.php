<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus periode PPDB yang salah dibuat dan belum punya pendaftaran (spec 4.1). Periode yang sudah dipakai tetap
 * tersimpan (alur 5).
 */
class HapusPeriodePpdb
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus periode beserta daftar dokumen wajibnya, lalu mencatat nilai lamanya di log.
     */
    public function handle(Akun $pelaku, PeriodePpdb $periode): void
    {
        Gate::forUser($pelaku)->authorize('ppdb.periode');

        DB::transaction(function () use ($pelaku, $periode) {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($periode->id);

            if ($periode->pendaftaran()->exists()) {
                throw ValidationException::withMessages(['periode' => "Periode {$periode->nama()} sudah punya pendaftaran, jadi tidak dapat dihapus."]);
            }

            $this->catat->handle(
                AksiLog::Hapus,
                'menghapus periode '.$periode->nama(),
                $periode,
                nilaiLama: [
                    'tahun_ajaran' => $periode->tahunAjaran->nama,
                    'status' => $periode->status->value,
                    'kuota' => $periode->kuota,
                    'dokumen_wajib' => $periode->dokumenWajib()->pluck('nama')->implode(', '),
                ],
                pelaku: $pelaku,
            );

            $periode->dokumenWajib()->detach();
            $periode->delete();
        });
    }
}
