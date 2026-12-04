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
 * Menghapus permanen jenis dokumen buatan Operator yang belum pernah dipakai periode atau pendaftaran
 * (db Menghapus data). Jenis yang sudah dipakai cukup dinonaktifkan.
 */
class HapusJenisDokumen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus jenis dokumen dan mencatat nilai lamanya di log.
     */
    public function handle(Akun $pelaku, JenisDokumen $jenis): void
    {
        Gate::forUser($pelaku)->authorize('ppdb.periode');

        DB::transaction(function () use ($pelaku, $jenis) {
            $jenis = JenisDokumen::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($jenis->bawaan()) {
                throw ValidationException::withMessages(['jenis' => "Jenis bawaan {$jenis->nama} tidak dapat dihapus."]);
            }

            if ($jenis->sudahDipakai()) {
                throw ValidationException::withMessages(['jenis' => "Jenis {$jenis->nama} sudah dipakai periode atau pendaftaran. Nonaktifkan saja agar tidak dapat dipilih lagi."]);
            }

            $this->catat->handle(AksiLog::Hapus, "menghapus jenis dokumen PPDB {$jenis->nama}", $jenis, nilaiLama: ['nama' => $jenis->nama, 'kode' => $jenis->kode], pelaku: $pelaku);
            $jenis->delete();
        });
    }
}
