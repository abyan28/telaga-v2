<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Enums\Beranda\StatusBerita;
use App\Enums\Sistem\AksiLog;
use App\Models\Beranda\Berita;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menerbitkan berita atau menjadikannya Draf lagi (alur 13). Izin `situs.kelola`. `terbit_pada` diisi saat pertama
 * kali terbit dan tidak berubah sesudahnya. Tidak ada email atau notifikasi.
 */
class UbahStatusBerita
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah status. Berita yang sudah berstatus itu dibiarkan.
     */
    public function handle(Akun $pelaku, Berita $berita, StatusBerita $status): Berita
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        return DB::transaction(function () use ($pelaku, $berita, $status): Berita {
            $berita = Berita::query()->lockForUpdate()->findOrFail($berita->id);

            if ($berita->status === $status) {
                return $berita;
            }

            $lama = $berita->status;
            $berita->update([
                'status' => $status,
                'terbit_pada' => $status === StatusBerita::Terbit ? ($berita->terbit_pada ?? now()) : $berita->terbit_pada,
            ]);

            $this->catat->handle(
                $status === StatusBerita::Terbit ? AksiLog::BeritaTerbit : AksiLog::BeritaDraf,
                ($status === StatusBerita::Terbit ? 'menerbitkan berita ' : 'menjadikan draf berita ').$berita->judul,
                $berita,
                ['status' => $lama->value],
                ['status' => $status->value],
                pelaku: $pelaku,
            );

            return $berita;
        });
    }
}
