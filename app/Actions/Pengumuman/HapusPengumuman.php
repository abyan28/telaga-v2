<?php

namespace App\Actions\Pengumuman;

use App\Actions\Sistem\CatatLog;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Enums\Sistem\AksiLog;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus draf pengumuman beserta berkas lampirannya (alur 8, db pengumuman). Yang pernah terbit hanya dapat ditarik.
 */
class HapusPengumuman
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus draf milik pelaku.
     */
    public function handle(Akun $pelaku, Pengumuman $pengumuman): void
    {
        DB::transaction(function () use ($pelaku, $pengumuman): void {
            $pengumuman = Pengumuman::query()->with('lampiran')->lockForUpdate()->findOrFail($pengumuman->id);

            if ($pengumuman->dibuat_oleh_id !== $pelaku->id) {
                throw new AuthorizationException('Hanya pembuat yang dapat menghapus draf ini.');
            }

            if ($pengumuman->status !== StatusPengumuman::Draf) {
                throw ValidationException::withMessages(['status' => 'Pengumuman yang pernah terbit tidak dapat dihapus, hanya ditarik.']);
            }

            $berkas = $pengumuman->lampiran->pluck('berkas')->all();
            $judul = $pengumuman->judul;
            $this->catat->handle(AksiLog::PengumumanHapus, "menghapus draf pengumuman {$judul}", $pengumuman, pelaku: $pelaku);
            $pengumuman->delete();
            DB::afterCommit(fn () => Storage::disk('local')->delete($berkas));
        });
    }
}
