<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

/**
 * Pendaftar menghapus draf PPDB yang belum pernah dikirim, beserta dokumennya (spec 4.2). Draf belum menahan kursi dan
 * belum bernomor, sehingga tidak ada yang perlu dicatat selain log.
 */
class HapusDrafPendaftaran
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus baris dokumen, riwayat, dan pendaftarannya. Berkas dokumen dihapus dari disk setelah transaksi berhasil.
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran): void
    {
        Gate::forUser($pelaku)->authorize('delete', $pendaftaran);

        DB::transaction(function () use ($pelaku, $pendaftaran): void {
            $terkunci = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            Gate::forUser($pelaku)->authorize('delete', $terkunci);

            $berkas = $terkunci->dokumen()->pluck('berkas')->all();
            $terkunci->dokumen()->delete();
            $terkunci->riwayat()->delete();
            $terkunci->delete();

            $this->catat->handle(AksiLog::Hapus, "menghapus draf formulir PPDB {$terkunci->nama_lengkap}", $terkunci, pelaku: $pelaku);

            // Foto anak dan dokumen lain sama-sama di disk privat.
            DB::afterCommit(fn () => Storage::disk(JenisBerkas::DokumenPpdb->disk())->delete($berkas));
        });
    }
}
