<?php

namespace App\Actions\Absensi;

use App\Actions\Sistem\CatatLog;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\AksiLog;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Notifications\Absensi\PengajuanKetidakhadiranDiproses;
use App\Support\Absensi\KalenderSekolah;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Pemegang izin `absensi_pegawai.proses_pengajuan` menerima atau menolak pengajuan yang masih Diajukan (alur 10).
 * Menolak wajib beralasan. Pegawai dikabari.
 */
class ProsesPengajuanKetidakhadiran
{
    public function __construct(private CatatLog $catat, private KalenderSekolah $kalender, private TerimaKetidakhadiran $terima) {}

    /**
     * Status lama setiap hari kerja dalam rentang pengajuan, untuk dilihat sebelum menerima.
     *
     * @return list<array{tanggal: Carbon, status: string|null}>
     */
    public function statusLama(PengajuanKetidakhadiran $pengajuan): array
    {
        $lama = AbsensiPegawai::query()->with('jenisKetidakhadiran')->where('akun_id', $pengajuan->akun_id)
            ->whereBetween('tanggal', [$pengajuan->tanggal_mulai->toDateString(), $pengajuan->tanggal_selesai->toDateString()])
            ->get()->keyBy(fn (AbsensiPegawai $a): string => $a->tanggal->toDateString());

        return array_map(function (Carbon $tanggal) use ($lama): array {
            $catatan = $lama->get($tanggal->toDateString());
            $status = match (true) {
                $catatan === null => null,
                $catatan->jam_masuk !== null => 'Hadir '.AbsensiPegawai::jam($catatan->jam_masuk).' sampai '.AbsensiPegawai::jam($catatan->jam_pulang),
                default => $catatan->jenisKetidakhadiran?->nama,
            };

            return ['tanggal' => $tanggal, 'status' => $status];
        }, $this->kalender->hariKerjaDalam($pengajuan->tanggal_mulai, $pengajuan->tanggal_selesai));
    }

    /**
     * Menerima pengajuan dan mencatat ketidakhadirannya.
     */
    public function terima(Akun $pemroses, PengajuanKetidakhadiran $pengajuan): PengajuanKetidakhadiran
    {
        return $this->proses($pemroses, $pengajuan, null);
    }

    /**
     * Menolak pengajuan dengan alasan.
     */
    public function tolak(Akun $pemroses, PengajuanKetidakhadiran $pengajuan, string $alasan): PengajuanKetidakhadiran
    {
        $alasan = trim($alasan);

        if ($alasan === '' || mb_strlen($alasan) > 255) {
            throw ValidationException::withMessages(['alasan' => 'Alasan penolakan wajib diisi, paling banyak 255 huruf.']);
        }

        return $this->proses($pemroses, $pengajuan, $alasan);
    }

    /**
     * Pekerjaan bersama menerima dan menolak.
     */
    private function proses(Akun $pemroses, PengajuanKetidakhadiran $pengajuan, ?string $alasanTolak): PengajuanKetidakhadiran
    {
        Gate::forUser($pemroses)->authorize('absensi_pegawai.proses_pengajuan');

        return DB::transaction(function () use ($pemroses, $pengajuan, $alasanTolak): PengajuanKetidakhadiran {
            $pengajuan = PengajuanKetidakhadiran::query()->with(['pegawai', 'jenis'])->lockForUpdate()->findOrFail($pengajuan->id);

            if ($pengajuan->status !== StatusPengajuanIzin::Diajukan) {
                throw ValidationException::withMessages(['status' => "Pengajuan ini sudah {$pengajuan->status->label()} sehingga tidak dapat diproses lagi."]);
            }

            if ($alasanTolak === null) {
                $this->terima->handle($pemroses, $pengajuan);
            } else {
                $pengajuan->update(['status' => StatusPengajuanIzin::Ditolak, 'alasan_tolak' => $alasanTolak, 'diproses_oleh_id' => $pemroses->id, 'diproses_pada' => now()]);
                $this->catat->handle(AksiLog::PengajuanKetidakhadiranTolak, "menolak pengajuan {$pengajuan->jenis->nama} {$pengajuan->pegawai->nama} {$pengajuan->rentang()}", $pengajuan, nilaiBaru: ['alasan_tolak' => $alasanTolak], pelaku: $pemroses);
            }

            $pengajuan->pegawai->notify(new PengajuanKetidakhadiranDiproses($pengajuan->jenis->nama, $pengajuan->rentang(), $alasanTolak === null, $alasanTolak));

            return $pengajuan;
        });
    }
}
