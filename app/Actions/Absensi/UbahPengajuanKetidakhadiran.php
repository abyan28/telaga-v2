<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\SimpanBerkas;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisBerkas;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Yang boleh dilakukan pegawai pada pengajuannya selama masih Diajukan (alur 10): mengunggah bukti menyusul atau
 * membatalkannya.
 */
class UbahPengajuanKetidakhadiran
{
    public function __construct(private CatatLog $catat, private SimpanBerkas $simpan) {}

    /**
     * Mengunggah atau mengganti bukti. Berkas lama dihapus setelah tersimpan.
     */
    public function unggahBukti(Akun $pegawai, PengajuanKetidakhadiran $pengajuan, UploadedFile $berkas): void
    {
        $this->pastikanMilik($pegawai, $pengajuan);

        $this->simpan->handle($berkas, JenisBerkas::LampiranPengajuan, function ($tersimpan) use ($pegawai, $pengajuan): void {
            $terkunci = $this->kunciYangDiajukan($pengajuan);
            $terkunci->update(['lampiran' => $tersimpan->lokasi]);
            $this->catat->handle(AksiLog::PengajuanKetidakhadiranBukti, "mengunggah bukti pengajuan {$terkunci->rentang()}", $terkunci, pelaku: $pegawai);
        }, $pengajuan->lampiran);
    }

    /**
     * Membatalkan pengajuan. Tidak perlu alasan.
     */
    public function batalkan(Akun $pegawai, PengajuanKetidakhadiran $pengajuan): void
    {
        $this->pastikanMilik($pegawai, $pengajuan);

        DB::transaction(function () use ($pegawai, $pengajuan): void {
            $terkunci = $this->kunciYangDiajukan($pengajuan);
            $terkunci->update(['status' => StatusPengajuanIzin::Dibatalkan, 'dibatalkan_pada' => now()]);
            $this->catat->handle(AksiLog::PengajuanKetidakhadiranBatal, "membatalkan pengajuan {$terkunci->rentang()}", $terkunci, pelaku: $pegawai);
        });
    }

    /**
     * Hanya pemilik pengajuan.
     */
    private function pastikanMilik(Akun $pegawai, PengajuanKetidakhadiran $pengajuan): void
    {
        if ($pengajuan->akun_id !== $pegawai->id) {
            throw new AuthorizationException('Pengajuan ini bukan milik Anda.');
        }
    }

    /**
     * Mengunci pengajuan dan memastikan masih Diajukan.
     */
    private function kunciYangDiajukan(PengajuanKetidakhadiran $pengajuan): PengajuanKetidakhadiran
    {
        $terkunci = PengajuanKetidakhadiran::query()->lockForUpdate()->findOrFail($pengajuan->id);

        if ($terkunci->status !== StatusPengajuanIzin::Diajukan) {
            throw ValidationException::withMessages(['status' => "Pengajuan ini sudah {$terkunci->status->label()}."]);
        }

        return $terkunci;
    }
}
