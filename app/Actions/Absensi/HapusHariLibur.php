<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\HariLibur;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Menghapus hari libur secara permanen (db hari_libur). Tanggalnya kembali menjadi hari sekolah biasa.
 */
class HapusHariLibur
{
    public function __construct(private CatatLog $catat, private ProsesPengajuanIzin $pengajuanIzin) {}

    /**
     * Menghapus hari libur dan mencatatnya di log beserta nilai lamanya.
     */
    public function handle(Akun $pelaku, HariLibur $hariLibur): void
    {
        Gate::forUser($pelaku)->authorize('absensi.hari_libur');

        DB::transaction(function () use ($pelaku, $hariLibur) {
            $hariLibur = HariLibur::query()->lockForUpdate()->findOrFail($hariLibur->id);

            $this->catat->handle(
                AksiLog::HariLiburHapus,
                "menghapus hari libur {$hariLibur->keterangan}",
                $hariLibur,
                nilaiLama: [
                    'tanggal_mulai' => $hariLibur->tanggal_mulai->toDateString(),
                    'tanggal_selesai' => $hariLibur->tanggal_selesai->toDateString(),
                    'keterangan' => $hariLibur->keterangan,
                    'pegawai_tetap_masuk' => $hariLibur->pegawai_tetap_masuk,
                ],
                pelaku: $pelaku,
            );

            $hariLibur->delete();

            // Pengajuan izin yang sudah Diterima tidak boleh hilang hanya karena tanggalnya pernah libur (T13 Task 10.3).
            $this->pengajuanIzin->terapkanUlang($hariLibur->tanggal_mulai, $hariLibur->tanggal_selesai);
        });
    }
}
