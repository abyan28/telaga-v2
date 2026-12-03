<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengganti atau menghapus foto murid (izin murid.ubah). Foto disimpan privat lewat SimpanBerkas (jenis foto anak),
 * dan foto lama dihapus dari disk hanya setelah perubahan tersimpan. Lokasi berkas dicatat di log, bukan isinya.
 */
class GantiFotoMurid
{
    public function __construct(private CatatLog $catat, private SimpanBerkas $simpan, private HapusBerkas $hapus) {}

    /**
     * Memasang foto baru menggantikan foto lama.
     */
    public function handle(Akun $pelaku, Murid $murid, UploadedFile $foto): Murid
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        $lama = $murid->foto;

        return $this->simpan->handle($foto, JenisBerkas::FotoAnak, function (BerkasTersimpan $baru) use ($pelaku, $murid) {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);
            $lokasiLama = $murid->foto;
            $murid->forceFill(['foto' => $baru->lokasi])->save();

            $this->catatLog($pelaku, $murid, $lokasiLama, $baru->lokasi);

            return $murid;
        }, $lama);
    }

    /**
     * Menghapus foto murid.
     */
    public function hapus(Akun $pelaku, Murid $murid): Murid
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        return DB::transaction(function () use ($pelaku, $murid) {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);
            $lokasiLama = $murid->foto;

            if ($lokasiLama === null) {
                return $murid;
            }

            $murid->forceFill(['foto' => null])->save();
            $this->catatLog($pelaku, $murid, $lokasiLama, null);
            $this->hapus->handle(JenisBerkas::FotoAnak->disk(), $lokasiLama);

            return $murid;
        });
    }

    /**
     * Mencatat penggantian atau penghapusan foto.
     */
    private function catatLog(Akun $pelaku, Murid $murid, ?string $lama, ?string $baru): void
    {
        $this->catat->handle(
            AksiLog::MuridFoto,
            $baru === null ? "menghapus foto murid {$murid->nama_lengkap}" : "mengganti foto murid {$murid->nama_lengkap}",
            $murid,
            nilaiLama: ['foto' => $lama],
            nilaiBaru: ['foto' => $baru],
            pelaku: $pelaku,
        );
    }
}
