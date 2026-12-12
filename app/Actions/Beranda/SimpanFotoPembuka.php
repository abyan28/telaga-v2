<?php

namespace App\Actions\Beranda;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\HapusBerkas;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Pengaturan;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Mengganti atau menghapus foto pembuka landing page (alur 13). Izin `situs.kelola`. Fotonya disimpan di disk publik
 * karena tampil untuk siapa saja (arsi 5).
 */
class SimpanFotoPembuka
{
    public function __construct(private SimpanBerkas $simpan, private HapusBerkas $hapus, private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Mengganti foto dengan `$berkas`, atau menghapusnya jika `$berkas` kosong. Foto lama ikut dihapus dari disk.
     */
    public function handle(Akun $pelaku, ?UploadedFile $berkas): void
    {
        Gate::forUser($pelaku)->authorize('situs.kelola');

        $kunci = KunciPengaturan::SitusFotoPembuka;
        $lama = $this->pengaturan->tersimpan($kunci);
        $lama = is_string($lama) && $lama !== '' ? $lama : null;

        if ($berkas === null) {
            if ($lama === null) {
                return;
            }

            DB::transaction(function () use ($pelaku, $kunci, $lama): void {
                BarisPengaturan::query()->where('kunci', $kunci->value)->delete();
                $this->hapus->handle(JenisBerkas::FotoSitus->disk(), $lama);
                $this->catat->handle(AksiLog::Hapus, 'menghapus foto pembuka situs sekolah', pelaku: $pelaku);
            });
        } else {
            $this->simpan->handle($berkas, JenisBerkas::FotoSitus, function (BerkasTersimpan $tersimpan) use ($pelaku, $kunci): void {
                $baris = BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $tersimpan->lokasi]);
                $this->catat->handle(AksiLog::Ubah, 'mengganti foto pembuka situs sekolah', $baris, pelaku: $pelaku);
            }, $lama);
        }

        $this->pengaturan->lupakan();
    }
}
