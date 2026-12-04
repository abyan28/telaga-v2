<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menonaktifkan atau mengaktifkan kembali jenis dokumen buatan Operator (spec 4.1). Jenis nonaktif tidak dapat
 * dipilih untuk periode, tetapi tetap berlaku di periode yang sudah memakainya.
 */
class AturAktifJenisDokumen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah keadaan aktif jenis dokumen dan mencatatnya di log.
     */
    public function handle(Akun $pelaku, JenisDokumen $jenis, bool $aktif): JenisDokumen
    {
        Gate::forUser($pelaku)->authorize('ppdb.periode');

        if ($jenis->bawaan()) {
            throw ValidationException::withMessages(['jenis' => "Jenis bawaan {$jenis->nama} tidak dapat dinonaktifkan."]);
        }

        return DB::transaction(function () use ($pelaku, $jenis, $aktif) {
            if ($jenis->aktif === $aktif) {
                return $jenis;
            }

            $jenis->update(['aktif' => $aktif]);
            $this->catat->handle(
                AksiLog::Ubah,
                ($aktif ? 'mengaktifkan kembali' : 'menonaktifkan')." jenis dokumen PPDB {$jenis->nama}",
                $jenis,
                ['aktif' => ! $aktif],
                ['aktif' => $aktif],
                pelaku: $pelaku,
            );

            return $jenis;
        });
    }
}
