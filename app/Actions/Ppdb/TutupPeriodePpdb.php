<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Ppdb\RiwayatPendaftaran;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\StatusPendaftaranBerubah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menutup periode PPDB yang Draf atau Dibuka, oleh Operator atau otomatis setelah tanggal tutup lewat (alur 5;
 * spec 4.1). Pendaftaran yang masih Daftar tunggu menjadi Ditolak dengan alasan "Kuota penuh.".
 */
class TutupPeriodePpdb
{
    public const ALASAN_DAFTAR_TUNGGU = 'Kuota penuh.';

    public function __construct(private CatatLog $catat, private KabariPendaftaran $kabari) {}

    /**
     * Menutup periode. `$pelaku` kosong berarti penutupan otomatis oleh sistem. Hasilnya jumlah pendaftaran
     * Daftar tunggu yang menjadi Ditolak.
     */
    public function handle(?Akun $pelaku, PeriodePpdb $periode): int
    {
        if ($pelaku !== null) {
            Gate::forUser($pelaku)->authorize('ppdb.periode');
        }

        return DB::transaction(function () use ($pelaku, $periode) {
            $periode = PeriodePpdb::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($periode->id);
            $lama = $periode->status;

            if ($lama === StatusPeriodePpdb::Ditutup) {
                throw ValidationException::withMessages(['periode' => "Periode {$periode->nama()} sudah Ditutup."]);
            }

            $periode->update(['status' => StatusPeriodePpdb::Ditutup]);
            $ditolak = $this->tolakDaftarTunggu($periode, $pelaku);

            $this->catat->handle(
                AksiLog::PpdbPeriodeTutup,
                ($pelaku === null ? 'menutup otomatis periode ' : 'menutup periode ').$periode->nama(),
                $periode,
                nilaiLama: ['status' => $lama->value],
                nilaiBaru: ['status' => StatusPeriodePpdb::Ditutup->value],
                dataTambahan: $ditolak === 0 ? null : ['daftar_tunggu_ditolak' => $ditolak],
                pelaku: $pelaku,
            );

            return $ditolak;
        });
    }

    /**
     * Mengubah semua pendaftaran Daftar tunggu menjadi Ditolak beserta riwayatnya. Tidak ada uang yang dikembalikan,
     * karena Daftar tunggu belum ditagih biaya pendaftaran. Wali dikabari alasannya (spec 4.3).
     */
    private function tolakDaftarTunggu(PeriodePpdb $periode, ?Akun $pelaku): int
    {
        $daftar = Pendaftaran::query()
            ->where('periode_ppdb_id', $periode->id)
            ->where('status', StatusPendaftaran::DaftarTunggu)
            ->lockForUpdate()
            ->get();

        foreach ($daftar as $pendaftaran) {
            $pendaftaran->update(['status' => StatusPendaftaran::Ditolak]);
            RiwayatPendaftaran::query()->create([
                'pendaftaran_id' => $pendaftaran->id,
                'status_lama' => StatusPendaftaran::DaftarTunggu,
                'status_baru' => StatusPendaftaran::Ditolak,
                'catatan' => self::ALASAN_DAFTAR_TUNGGU,
                'oleh_id' => $pelaku?->id,
            ]);
            $pendaftaran->setRelation('periode', $periode);
            $this->kabari->wali($pendaftaran, StatusPendaftaranBerubah::DITOLAK, self::ALASAN_DAFTAR_TUNGGU);
        }

        return $daftar->count();
    }
}
