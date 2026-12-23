<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Surat\JenisSurat;
use App\Support\Surat\BerkasWord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus jenis surat yang belum pernah dipakai beserta template Word-nya (db, Menghapus data). Izin `surat.atur`.
 */
class HapusJenisSurat
{
    public function __construct(private CatatLog $catat, private BerkasWord $word) {}

    /**
     * Menghapus jenis surat.
     */
    public function handle(Akun $pelaku, JenisSurat $jenis): void
    {
        Gate::forUser($pelaku)->authorize('surat.atur');

        DB::transaction(function () use ($pelaku, $jenis): void {
            $jenis = JenisSurat::query()->lockForUpdate()->findOrFail($jenis->id);

            if ($jenis->sudahDipakai()) {
                throw ValidationException::withMessages(['jenis' => 'Jenis surat ini sudah dipakai. Nonaktifkan saja agar tidak dapat dipilih lagi.']);
            }

            $this->catat->handle(AksiLog::JenisSuratHapus, "menghapus jenis surat {$jenis->nama}", $jenis, nilaiLama: ['nama' => $jenis->nama, 'kode' => $jenis->kode], pelaku: $pelaku);
            $jenis->delete();
            $template = $jenis->template;
            DB::afterCommit(fn () => $this->word->hapus($template));
        });
    }
}
