<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Surat\StatusSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use App\Support\Surat\BerkasWord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus surat Draf beserta berkas Word-nya. Surat yang pernah terbit hanya dapat dibatalkan. Izin `surat.kelola`.
 */
class HapusDrafSurat
{
    public function __construct(private CatatLog $catat, private BerkasWord $word) {}

    /**
     * Menghapus satu Draf.
     */
    public function handle(Akun $pelaku, Surat $surat): void
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        DB::transaction(function () use ($pelaku, $surat): void {
            $surat = Surat::query()->with(['jenis', 'murid', 'pegawai'])->lockForUpdate()->findOrFail($surat->id);

            if ($surat->status !== StatusSurat::Draf) {
                throw ValidationException::withMessages(['status' => 'Surat yang pernah terbit hanya dapat dibatalkan.']);
            }

            $this->catat->handle(AksiLog::SuratHapus, 'menghapus '.mb_lcfirst($surat->sebutan()), $surat, pelaku: $pelaku);
            $surat->delete();
            $berkas = $surat->berkas;
            DB::afterCommit(fn () => $this->word->hapus($berkas));
        });
    }
}
