<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Wali membatalkan pengajuan anaknya sebelum diproses (alur 8). Tanpa alasan. Pengajuan yang sudah Diterima tidak
 * dibatalkan; absensinya dikoreksi langsung oleh guru atau Operator.
 */
class BatalkanPengajuanIzin
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Membatalkan pengajuan yang masih Diajukan, hanya oleh wali yang tertaut ke anak itu.
     */
    public function handle(Akun $wali, PengajuanIzin $pengajuan): PengajuanIzin
    {
        if (! $wali->anak()->whereKey($pengajuan->murid_id)->exists()) {
            throw new AuthorizationException('Pengajuan ini bukan untuk anak Anda.');
        }

        return DB::transaction(function () use ($wali, $pengajuan): PengajuanIzin {
            $pengajuan = PengajuanIzin::query()->with('murid')->lockForUpdate()->findOrFail($pengajuan->id);

            if ($pengajuan->status !== StatusPengajuanIzin::Diajukan) {
                throw ValidationException::withMessages(['status' => "Pengajuan ini sudah {$pengajuan->status->label()}, jadi tidak dapat dibatalkan."]);
            }

            $pengajuan->update(['status' => StatusPengajuanIzin::Dibatalkan, 'dibatalkan_pada' => now()]);
            $this->catat->handle(AksiLog::PengajuanIzinBatal, "membatalkan pengajuan {$pengajuan->jenis->value} {$pengajuan->murid->nama_lengkap} ".KabariPengajuanIzin::rentang($pengajuan), $pengajuan, pelaku: $wali);

            return $pengajuan;
        });
    }
}
