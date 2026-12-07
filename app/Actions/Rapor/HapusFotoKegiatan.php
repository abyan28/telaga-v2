<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\FotoKegiatan;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus foto dari galeri kegiatan (alur 9, Foto lampiran). Foto yang dipakai rapor yang pernah Terbit tidak dapat
 * dihapus. Foto yang hanya dipakai draf boleh dihapus, dan pilihannya di draf menjadi kosong (`ON DELETE SET NULL`).
 */
class HapusFotoKegiatan
{
    public function __construct(private CatatLog $catat, private HapusBerkas $hapusBerkas) {}

    /**
     * Menghapus baris foto lalu berkasnya setelah transaksi berhasil, dan mencatatnya di log.
     */
    public function handle(Akun $pelaku, FotoKegiatan $foto): void
    {
        $foto->loadMissing(['kelas', 'semester']);
        AturanRapor::periksaMengisi($pelaku, $foto->kelas, $foto->semester);

        DB::transaction(function () use ($pelaku, $foto): void {
            $foto = FotoKegiatan::query()->lockForUpdate()->findOrFail($foto->id);

            $terbit = $foto->dipakai()->whereHas('rapor', fn ($r) => $r->where('status', StatusRapor::Terbit))->exists();

            if ($terbit) {
                throw ValidationException::withMessages(['foto' => 'Foto ini dipakai rapor yang sudah Terbit, jadi tidak dapat dihapus.']);
            }

            $this->catat->handle(AksiLog::FotoKegiatanHapus, 'menghapus foto kegiatan kelas '.$foto->kelas->nama, $foto, nilaiLama: ['ukuran' => $foto->ukuran, 'keterangan' => $foto->keterangan], pelaku: $pelaku);

            $this->hapusBerkas->handle('local', $foto->berkas);
            $foto->delete();
        });
    }
}
