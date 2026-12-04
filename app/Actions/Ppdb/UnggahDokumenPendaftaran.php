<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengunggah atau mengganti satu dokumen wajib pendaftaran (alur 5; db dokumen_pendaftaran; arsi 5). Foto anak memakai
 * profil berkas foto anak, dokumen lain profil dokumen PPDB.
 */
class UnggahDokumenPendaftaran
{
    public function __construct(private SimpanBerkas $simpanBerkas, private CatatLog $catat) {}

    /**
     * Hanya saat pendaftaran Draf atau Perlu perbaikan, dan hanya untuk jenis yang diwajibkan periodenya. Dokumen yang
     * sudah Diterima tidak dapat diganti. Penggantian mengembalikan status ke Menunggu, menghapus hasil pemeriksaan lama,
     * dan menghapus berkas lama setelah transaksi berhasil.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, JenisDokumen $jenis, UploadedFile $berkas): DokumenPendaftaran
    {
        Gate::forUser($pelaku)->authorize('update', $pendaftaran);

        if (! $pendaftaran->periode->dokumenWajib()->whereKey($jenis->id)->exists()) {
            throw ValidationException::withMessages(['berkas' => "{$jenis->nama} tidak diwajibkan pada periode ini."]);
        }

        $lama = $this->dokumen($pendaftaran, $jenis);
        $this->pastikanDapatDiganti($lama, $jenis);

        $jenisBerkas = $jenis->kodeBawaan() === KodeJenisDokumen::FotoAnak ? JenisBerkas::FotoAnak : JenisBerkas::DokumenPpdb;

        return $this->simpanBerkas->handle($berkas, $jenisBerkas, function (BerkasTersimpan $tersimpan) use ($pelaku, $pendaftaran, $jenis): DokumenPendaftaran {
            $terkunci = Pendaftaran::query()->lockForUpdate()->findOrFail($pendaftaran->id);
            Gate::forUser($pelaku)->authorize('update', $terkunci);

            $lama = $this->dokumen($terkunci, $jenis);
            $this->pastikanDapatDiganti($lama, $jenis);

            $dokumen = DokumenPendaftaran::query()->updateOrCreate(
                ['pendaftaran_id' => $terkunci->id, 'jenis_dokumen_id' => $jenis->id],
                [
                    'berkas' => $tersimpan->lokasi,
                    'nama_berkas_asli' => $tersimpan->namaAsli,
                    'ukuran' => $tersimpan->ukuran,
                    'status' => StatusDokumen::Menunggu,
                    'catatan' => null,
                    'diperiksa_oleh_id' => null,
                    'diperiksa_pada' => null,
                ],
            );

            $this->catat->handle(
                AksiLog::PpdbDokumenUnggah,
                ($lama === null ? 'mengunggah' : 'mengganti')." {$jenis->nama} pada formulir PPDB {$terkunci->nama_lengkap}",
                $dokumen,
                $lama === null ? null : ['nama_berkas_asli' => $lama->nama_berkas_asli, 'status' => $lama->status->value],
                ['nama_berkas_asli' => $dokumen->nama_berkas_asli, 'status' => $dokumen->status->value],
                pelaku: $pelaku,
            );

            return $dokumen;
        }, $lama?->berkas);
    }

    /**
     * Dokumen jenis itu yang sudah diunggah pada pendaftaran, jika ada.
     */
    private function dokumen(Pendaftaran $pendaftaran, JenisDokumen $jenis): ?DokumenPendaftaran
    {
        return DokumenPendaftaran::query()->where('pendaftaran_id', $pendaftaran->id)->where('jenis_dokumen_id', $jenis->id)->first();
    }

    /**
     * Dokumen yang sudah Diterima tidak dapat diganti.
     */
    private function pastikanDapatDiganti(?DokumenPendaftaran $dokumen, JenisDokumen $jenis): void
    {
        if ($dokumen?->status === StatusDokumen::Diterima) {
            throw ValidationException::withMessages(['berkas' => "{$jenis->nama} sudah diterima sekolah dan tidak dapat diganti."]);
        }
    }
}
