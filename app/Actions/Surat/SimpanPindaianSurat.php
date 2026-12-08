<?php

namespace App\Actions\Surat;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Surat\StatusSurat;
use App\Models\Sistem\Akun;
use App\Models\Surat\Surat;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengunggah pindaian surat terbit yang sudah ditandatangani (alur 11). Tidak wajib. Izin `surat.kelola`.
 */
class SimpanPindaianSurat
{
    public function __construct(private SimpanBerkas $simpan, private CatatLog $catat) {}

    /**
     * Menyimpan pindaian, mengganti yang lama bila ada.
     */
    public function handle(Akun $pelaku, Surat $surat, UploadedFile $berkas): void
    {
        Gate::forUser($pelaku)->authorize('surat.kelola');

        if ($surat->status !== StatusSurat::Terbit) {
            throw ValidationException::withMessages(['berkas' => 'Pindaian hanya diunggah untuk surat yang terbit.']);
        }

        $this->simpan->handle($berkas, JenisBerkas::PindaianSurat, function (BerkasTersimpan $tersimpan) use ($pelaku, $surat): void {
            $surat->update(['pindaian' => $tersimpan->lokasi]);
            $this->catat->handle(AksiLog::SuratPindaian, "mengunggah pindaian surat {$surat->nomor}", $surat, pelaku: $pelaku);
        }, $surat->pindaian);
    }
}
