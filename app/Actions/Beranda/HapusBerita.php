<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Beranda\Berita;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus berita secara permanen, juga yang sudah terbit, beserta foto sampulnya (db berita). Izin `situs.kelola`.
 */
class HapusBerita
{
    public function __construct(private HapusBerkas $hapus, private CatatLog $catat) {}

    /**
     * Menghapus baris dan berkas sampulnya.
     */
    public function handle(Akun $pelaku, Berita $berita): void
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        DB::transaction(function () use ($pelaku, $berita): void {
            $berita = Berita::query()->lockForUpdate()->findOrFail($berita->id);

            $this->catat->handle(AksiLog::BeritaHapus, "menghapus berita {$berita->judul}", $berita, nilaiLama: [
                'judul' => $berita->judul,
                'status' => $berita->status->value,
                'terbit_pada' => $berita->terbit_pada?->toDateTimeString(),
            ], pelaku: $pelaku);
            $this->hapus->handle(JenisBerkas::FotoSitus->disk(), $berita->foto_sampul);
            $berita->delete();
        });
    }
}
