<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pegawai;
use App\Support\Berkas\BerkasTersimpan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengganti atau menghapus foto pegawai (Task 12.9), oleh pemegang izin pegawai.kelola atau oleh pegawai itu sendiri.
 * Foto disimpan privat, dan foto lama dihapus dari disk hanya setelah perubahan tersimpan.
 */
class GantiFotoPegawai
{
    public function __construct(private CatatLog $catat, private SimpanBerkas $simpan, private HapusBerkas $hapus) {}

    /**
     * Memasang foto baru menggantikan foto lama.
     */
    public function handle(Akun $pelaku, Pegawai $pegawai, UploadedFile $foto): Pegawai
    {
        Gate::forUser($pelaku)->authorize('gantiFoto', $pegawai);

        return $this->simpan->handle($foto, JenisBerkas::FotoPegawai, function (BerkasTersimpan $baru) use ($pelaku, $pegawai) {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);
            $lama = $pegawai->foto;
            $pegawai->forceFill(['foto' => $baru->lokasi])->save();
            $this->catatLog($pelaku, $pegawai, $lama, $baru->lokasi);

            return $pegawai;
        }, $pegawai->foto);
    }

    /**
     * Menghapus foto pegawai.
     */
    public function hapus(Akun $pelaku, Pegawai $pegawai): Pegawai
    {
        Gate::forUser($pelaku)->authorize('gantiFoto', $pegawai);

        return DB::transaction(function () use ($pelaku, $pegawai) {
            $pegawai = Pegawai::query()->lockForUpdate()->findOrFail($pegawai->id);
            $lama = $pegawai->foto;

            if ($lama === null) {
                return $pegawai;
            }

            $pegawai->forceFill(['foto' => null])->save();
            $this->catatLog($pelaku, $pegawai, $lama, null);
            $this->hapus->handle(JenisBerkas::FotoPegawai->disk(), $lama);

            return $pegawai;
        });
    }

    /**
     * Mencatat penggantian atau penghapusan foto.
     */
    private function catatLog(Akun $pelaku, Pegawai $pegawai, ?string $lama, ?string $baru): void
    {
        $this->catat->handle(
            AksiLog::Ubah,
            ($baru === null ? 'menghapus' : 'mengganti')." foto pegawai {$pegawai->nama}",
            $pegawai,
            nilaiLama: ['foto' => $lama],
            nilaiBaru: ['foto' => $baru],
            pelaku: $pelaku,
        );
    }
}
