<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Berkas\BerkasTersimpan;
use App\Support\Pengaturan;
use App\Support\Rapor\LatarRapor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Mengganti atau mengembalikan gambar latar PDF rapor dan logo Qiroati (alur 9, Cetak; halaman Tampilan Rapor). Hanya pemegang
 * `rapor.atur`. Gambar dikecilkan dan dibersihkan lewat SimpanBerkas, disimpan privat, dan lokasinya dicatat di
 * pengaturan `latar_rapor`, `latar_dokumentasi`, atau `logo_qiroati`. Gambar lama dihapus setelah yang baru tersimpan.
 */
class SimpanLatarRapor
{
    public function __construct(private SimpanBerkas $simpan, private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Mengganti gambar `$jenis` ('rapor', 'dokumentasi', atau 'qiroati') dengan `$berkas`, atau mengembalikannya ke gambar bawaan
     * jika `$berkas` kosong.
     *
     * @throws ValidationException jika jenis tidak dikenal atau berkas bukan gambar yang sah
     */
    public function handle(Akun $pelaku, string $jenis, ?UploadedFile $berkas): void
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        $kunci = LatarRapor::JENIS[$jenis] ?? throw ValidationException::withMessages(['jenis' => 'Jenis latar tidak dikenal.']);
        $lama = $this->pengaturan->tersimpan($kunci);
        $lama = is_string($lama) && $lama !== '' ? $lama : null;

        if ($berkas === null) {
            if ($lama === null) {
                return;
            }

            BarisPengaturan::query()->where('kunci', $kunci->value)->delete();
            $this->pengaturan->lupakan();
            Storage::disk('local')->delete($lama);
            $this->catat->handle(AksiLog::LatarRaporSimpan, 'mengembalikan '.mb_strtolower($kunci->label()).' ke gambar bawaan', nilaiLama: [$kunci->value => $lama], pelaku: $pelaku);

            return;
        }

        $this->simpan->handle($berkas, $jenis === 'qiroati' ? JenisBerkas::LogoRapor : JenisBerkas::LatarRapor, function (BerkasTersimpan $tersimpan) use ($kunci, $lama, $pelaku): void {
            $baris = BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci->value], ['nilai' => $tersimpan->lokasi]);
            $this->catat->handle(AksiLog::LatarRaporSimpan, 'mengganti '.mb_strtolower($kunci->label()), $baris, nilaiLama: [$kunci->value => $lama], nilaiBaru: [$kunci->value => $tersimpan->lokasi], pelaku: $pelaku);
        }, $lama);

        $this->pengaturan->lupakan();
    }
}
