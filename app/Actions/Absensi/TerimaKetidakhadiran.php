<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah pengajuan menjadi Diterima dan mencatat ketidakhadirannya pada setiap hari kerja (alur 10). Dipakai saat
 * Kepala RA menerima dan saat pengajuan pemegang izin proses langsung diterima. Dipanggil di dalam transaksi
 * pemanggilnya.
 */
class TerimaKetidakhadiran
{
    public const PESAN_BUKTI = 'Pengajuan sepanjang ini wajib dilampiri bukti, misalnya surat dokter.';

    public function __construct(private CatatLog $catat, private TulisKetidakhadiran $tulis) {}

    /**
     * Menerima pengajuan. Ditolak jika bukti yang wajib belum ada.
     */
    public function handle(Akun $pemroses, PengajuanKetidakhadiran $pengajuan): void
    {
        if ($pengajuan->wajibBukti() && $pengajuan->lampiran === null) {
            throw ValidationException::withMessages(['lampiran' => self::PESAN_BUKTI]);
        }

        $hasil = $this->tulis->handle(
            $pengajuan->pegawai,
            $pengajuan->jenis,
            $pengajuan->tanggal_mulai,
            $pengajuan->tanggal_selesai,
            $pengajuan->keterangan,
            ['pengajuan_ketidakhadiran_id' => $pengajuan->id, 'dikoreksi_oleh_id' => null],
        );

        $pengajuan->update(['status' => StatusPengajuanIzin::Diterima, 'diproses_oleh_id' => $pemroses->id, 'diproses_pada' => now()]);

        $this->catat->handle(
            AksiLog::PengajuanKetidakhadiranTerima,
            "menerima pengajuan {$pengajuan->jenis->nama} {$pengajuan->pegawai->nama} {$pengajuan->rentang()}",
            $pengajuan,
            nilaiLama: $hasil['ditimpa'] === [] ? null : $hasil['ditimpa'],
            dataTambahan: ['hari_kerja' => $hasil['hari']],
            pelaku: $pemroses,
        );
    }
}
