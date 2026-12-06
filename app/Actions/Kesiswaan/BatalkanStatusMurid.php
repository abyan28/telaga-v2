<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Membatalkan status Lulus, Pindah, atau Keluar yang salah dicatat (alur 4). Pembatalan dicatat di log.
 */
class BatalkanStatusMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Membatalkan status Lulus, Pindah, atau Keluar yang salah dicatat: murid kembali Aktif, isian keluar dikosongkan,
     * dan penempatan terakhir yang ditutup saat itu dibuka lagi (jika tahun ajarannya belum Selesai).
     * Hanya untuk murid yang pernah Aktif. Murid yang keluar sebagai Calon (pengunduran diri) dibuka lewat alur PPDB.
     */
    public function handle(Akun $pelaku, Murid $murid): Murid
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        return DB::transaction(function () use ($pelaku, $murid) {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);

            if (! $murid->status->sudahTidakBersekolah()) {
                throw ValidationException::withMessages(['status' => "Murid {$murid->nama_lengkap} berstatus {$murid->status->label()}, tidak ada status yang dapat dibatalkan."]);
            }

            if ($murid->tanggal_aktif === null) {
                throw ValidationException::withMessages(['status' => "Murid {$murid->nama_lengkap} belum pernah Aktif. Keputusan Calon dibuka kembali lewat alur PPDB."]);
            }

            $lama = ['status' => $murid->status->value, 'tanggal_keluar' => $murid->tanggal_keluar?->toDateString(), 'sekolah_tujuan' => $murid->sekolah_tujuan, 'alasan_keluar' => $murid->alasan_keluar?->value, 'keterangan_keluar' => $murid->keterangan_keluar];
            $statusLama = $murid->status;

            $dibuka = null;
            $terakhir = $murid->penempatan()->with('kelas.tahunAjaran')->latest('tanggal_mulai')->first();

            if ($terakhir !== null && $terakhir->tanggal_selesai !== null && ! $terakhir->kelas->tahunAjaran->terkunci()) {
                $terakhir->update(['tanggal_selesai' => null]);
                $dibuka = $terakhir->kelas->nama;
            }

            $murid->forceFill([
                'status' => StatusMurid::Aktif,
                'tanggal_keluar' => null,
                'sekolah_tujuan' => null,
                'alasan_keluar' => null,
                'keterangan_keluar' => null,
            ])->save();

            $this->catat->handle(
                AksiLog::MuridBatalStatus,
                "membatalkan status {$statusLama->label()} murid {$murid->nama_lengkap}",
                $murid,
                nilaiLama: $lama,
                nilaiBaru: ['status' => StatusMurid::Aktif->value],
                dataTambahan: $dibuka === null ? null : ['penempatan_dibuka_lagi' => $dibuka],
                pelaku: $pelaku,
            );

            return $murid;
        });
    }
}
