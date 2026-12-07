<?php

namespace App\Actions\Pengumuman;

use App\Actions\Sistem\CatatLog;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Enums\Sistem\AksiLog;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menarik pengumuman yang Terbit (alur 8): tidak lagi tampil di beranda wali, tetapi tetap tersimpan. Boleh oleh
 * pembuatnya, atau pemegang izin menarik pengumuman orang lain (Kepala RA).
 */
class TarikPengumuman
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menarik pengumuman.
     */
    public function handle(Akun $pelaku, Pengumuman $pengumuman): Pengumuman
    {
        return DB::transaction(function () use ($pelaku, $pengumuman): Pengumuman {
            $pengumuman = Pengumuman::query()->lockForUpdate()->findOrFail($pengumuman->id);

            if ($pengumuman->dibuat_oleh_id !== $pelaku->id && ! $pelaku->can('pengumuman.tarik')) {
                throw new AuthorizationException('Anda tidak berhak menarik pengumuman ini.');
            }

            if ($pengumuman->status !== StatusPengumuman::Terbit) {
                throw ValidationException::withMessages(['status' => 'Hanya pengumuman yang Terbit yang dapat ditarik.']);
            }

            $pengumuman->update(['status' => StatusPengumuman::Ditarik, 'ditarik_oleh_id' => $pelaku->id, 'ditarik_pada' => now()]);
            $this->catat->handle(AksiLog::PengumumanTarik, "menarik pengumuman {$pengumuman->judul}", $pengumuman, pelaku: $pelaku);

            return $pengumuman;
        });
    }
}
