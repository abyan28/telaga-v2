<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Validation\ValidationException;

/**
 * Menyalakan atau mematikan tanda wajib absen satu akun (alur 10). Guru dan Kepala RA selalu wajib absen. Tanggal tanda
 * dinyalakan disimpan di `wajib_absen_sejak`, sebagai awal hitungan hari kerja di rekap. Izinnya diperiksa pemanggil
 * (peran akun atau profil pegawai).
 */
class AturWajibAbsen
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan tanda wajib absen. Tidak berbuat apa-apa jika keadaannya sudah sama.
     */
    public function handle(Akun $akun, bool $wajib, ?Akun $pelaku = null): void
    {
        $wajib = $wajib || $akun->selaluWajibAbsen();

        if ($wajib && $akun->perangkatAbsen()->exists()) {
            throw ValidationException::withMessages(['wajib_absen' => 'Akun ini dipakai sebagai perangkat absensi, jadi tidak dapat ditandai wajib absen.']);
        }

        if ($akun->wajib_absen === $wajib && ($akun->wajib_absen_sejak !== null) === $wajib) {
            return;
        }

        $lama = $akun->wajib_absen;
        $akun->forceFill(['wajib_absen' => $wajib, 'wajib_absen_sejak' => $wajib ? today()->toDateString() : null])->save();

        if ($lama !== $wajib) {
            $this->catat->handle(
                AksiLog::WajibAbsenAtur,
                ($wajib ? 'menandai' : 'mencabut tanda')." wajib absen akun {$akun->nama}",
                $akun,
                nilaiLama: ['wajib_absen' => $lama],
                nilaiBaru: ['wajib_absen' => $wajib],
                pelaku: $pelaku,
            );
        }
    }

    /**
     * Menyalakan tanda jika peran akun mewajibkannya, setelah peran diubah. Tanda yang sudah ada tidak dimatikan.
     */
    public function sinkron(Akun $akun, ?Akun $pelaku = null): void
    {
        if ($akun->selaluWajibAbsen()) {
            $this->handle($akun, true, $pelaku);
        }
    }
}
