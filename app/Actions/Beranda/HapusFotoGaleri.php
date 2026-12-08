<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Beranda\FotoGaleri;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus foto galeri secara permanen beserta berkasnya (db foto_galeri). Izin `situs.kelola`.
 */
class HapusFotoGaleri
{
    public function __construct(private HapusBerkas $hapus, private CatatLog $catat) {}

    /**
     * Menghapus baris dan berkasnya.
     */
    public function handle(Akun $pelaku, FotoGaleri $foto): void
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        DB::transaction(function () use ($pelaku, $foto): void {
            $foto = FotoGaleri::query()->lockForUpdate()->findOrFail($foto->id);

            $this->catat->handle(AksiLog::GaleriHapus, "menghapus foto galeri {$foto->nama_kegiatan}", $foto, nilaiLama: [
                'nama_kegiatan' => $foto->nama_kegiatan,
                'tanggal_kegiatan' => $foto->tanggal_kegiatan->toDateString(),
            ], pelaku: $pelaku);
            $this->hapus->handle(JenisBerkas::FotoSitus->disk(), $foto->berkas);
            $foto->delete();
        });
    }
}
