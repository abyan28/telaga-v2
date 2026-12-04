<?php

namespace App\Actions\Ppdb;

use App\Actions\Sistem\CatatLog;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengubah tingkat tujuan yang diusulkan sistem dari usia anak (alur 5, Syarat usia; spec 4.3). Hanya selama
 * pendaftaran belum Ditolak atau Dibatalkan. Pindahan ke Kelompok B dibatasi tanggal di pengaturan (spec 4.4).
 */
class UbahTingkatTujuan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menyimpan tingkat baru dan mencatat nilai lama dan barunya di log.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, Pendaftaran $pendaftaran, mixed $idTingkat): Pendaftaran
    {
        Gate::forUser($pelaku)->authorize('ppdb.terima');

        $tingkat = is_numeric($idTingkat) ? Tingkat::query()->find((int) $idTingkat) : null;

        if ($tingkat === null) {
            throw ValidationException::withMessages(['tingkat_id' => 'Pilih tingkat dari daftar.']);
        }

        return DB::transaction(function () use ($pelaku, $pendaftaran, $tingkat): Pendaftaran {
            $pendaftaran = Pendaftaran::query()->with(['tingkat', 'periode.tahunAjaran'])->lockForUpdate()->findOrFail($pendaftaran->id);

            if (in_array($pendaftaran->status, [StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan], true)) {
                throw ValidationException::withMessages(['tingkat_id' => "Pendaftaran sudah {$pendaftaran->status->label()}, sehingga tingkatnya tidak dapat diubah."]);
            }

            $lama = $pendaftaran->tingkat;

            if ($lama->id === $tingkat->id) {
                return $pendaftaran;
            }

            if ($pendaftaran->jenis === JenisPendaftaran::Pindahan) {
                AturanPindahan::periksaTingkat($tingkat, $pendaftaran->periode->tahunAjaran);
            }

            $pendaftaran->update(['tingkat_id' => $tingkat->id]);

            $this->catat->handle(
                AksiLog::PpdbUbahTingkat,
                "mengubah tingkat tujuan {$pendaftaran->label()} dari {$lama->nama} menjadi {$tingkat->nama}",
                $pendaftaran,
                nilaiLama: ['tingkat' => $lama->nama],
                nilaiBaru: ['tingkat' => $tingkat->nama],
                pelaku: $pelaku,
            );

            return $pendaftaran->setRelation('tingkat', $tingkat);
        });
    }
}
