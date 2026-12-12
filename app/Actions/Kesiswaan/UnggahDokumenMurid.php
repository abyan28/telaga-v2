<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Kesiswaan\DokumenMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Kesiswaan\BerkasIdentitasMurid;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengunggah Kartu Keluarga atau akta kelahiran murid (Task 12.14). Pemegang izin mengunggah dokumen boleh mengganti
 * kapan saja. Wali hanya untuk anaknya sendiri dan hanya selama dokumen itu belum ada sama sekali.
 */
class UnggahDokumenMurid
{
    public function __construct(private CatatLog $catat, private SimpanBerkas $simpan) {}

    /**
     * Menyimpan berkas privat menggantikan unggahan susulan sebelumnya. Berkas lama dihapus setelah tersimpan.
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Murid $murid, KodeJenisDokumen $jenis, UploadedFile $berkas): DokumenMurid
    {
        abort_unless(in_array($jenis, BerkasIdentitasMurid::JENIS, true), 404);
        $sekolah = Gate::forUser($pelaku)->allows('unggahDokumen', $murid);

        if (! $sekolah) {
            Gate::forUser($pelaku)->authorize('isiDataTambahan', $murid);
            $this->pastikanKosong($murid, $jenis);
        }

        $lama = DokumenMurid::query()->where('murid_id', $murid->id)->where('jenis', $jenis)->value('berkas');

        return $this->simpan->handle($berkas, JenisBerkas::DokumenPpdb, function (BerkasTersimpan $baru) use ($pelaku, $murid, $jenis, $sekolah): DokumenMurid {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);

            if (! $sekolah) {
                $this->pastikanKosong($murid, $jenis);
            }

            $dokumen = DokumenMurid::query()->updateOrCreate(
                ['murid_id' => $murid->id, 'jenis' => $jenis],
                ['berkas' => $baru->lokasi, 'nama_berkas_asli' => $baru->namaAsli, 'ukuran' => $baru->ukuran, 'diunggah_oleh_id' => $pelaku->id],
            );

            $this->catat->handle(
                AksiLog::MuridDokumen,
                "mengunggah {$jenis->nama()} murid {$murid->nama_lengkap}",
                $murid,
                nilaiBaru: ['nama_berkas_asli' => $baru->namaAsli],
                pelaku: $pelaku,
            );

            return $dokumen;
        }, is_string($lama) ? $lama : null);
    }

    /**
     * Wali tidak boleh menimpa dokumen yang sudah ada.
     *
     * @throws ValidationException
     */
    private function pastikanKosong(Murid $murid, KodeJenisDokumen $jenis): void
    {
        if (BerkasIdentitasMurid::berlaku($murid, $jenis) !== null) {
            throw ValidationException::withMessages(['berkas' => "{$jenis->nama()} sudah ada. Hubungi sekolah jika perlu diganti."]);
        }
    }
}
