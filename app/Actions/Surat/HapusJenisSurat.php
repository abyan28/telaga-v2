<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Surat\JenisSurat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus jenis surat (db, Menghapus data). Izin `surat.atur`.
 */
class HapusJenisSurat
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus jenis surat.
     */
    public function handle(Akun $pelaku, JenisSurat $jenis): void
    {
        Gate::forUser($pelaku)->authorize('surat.atur');

        DB::transaction(function () use ($pelaku, $jenis): void {
            $jenis = JenisSurat::query()->lockForUpdate()->findOrFail($jenis->id);
            $this->catat->handle(AksiLog::JenisSuratHapus, "menghapus jenis surat {$jenis->nama}", $jenis, nilaiLama: ['nama' => $jenis->nama, 'kode' => $jenis->kode], pelaku: $pelaku);
            $jenis->delete();
        });
    }
}
