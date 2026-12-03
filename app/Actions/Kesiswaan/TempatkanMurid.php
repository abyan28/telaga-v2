<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Sistem\Akun;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menempatkan murid di kelas pada satu tanggal, termasuk pindah kelas di tengah tahun (alur 4): penempatan
 * lama ditutup sehari sebelum tanggal pindah, dan penempatan baru dibuka mulai tanggal pindah.
 */
class TempatkanMurid
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menempatkan murid Calon atau Aktif di kelas. Ditolak jika tahun ajaran kelas sudah Selesai, tanggal di luar
     * tahun ajaran kelas itu, atau tanggal bertabrakan dengan penempatan yang sudah ada.
     * `$kodeKelompok` menyatukan log satu tindakan massal (impor).
     */
    public function handle(Akun $pelaku, Murid $murid, Kelas $kelas, CarbonInterface $tanggal, ?string $kodeKelompok = null): PenempatanKelas
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        return DB::transaction(function () use ($pelaku, $murid, $kelas, $tanggal, $kodeKelompok) {
            $murid = Murid::query()->lockForUpdate()->findOrFail($murid->id);
            $kelas = Kelas::query()->with('tahunAjaran')->findOrFail($kelas->id);
            $tahun = $kelas->tahunAjaran;

            if (! in_array($murid->status, [StatusMurid::Calon, StatusMurid::Aktif], true)) {
                throw ValidationException::withMessages(['murid' => "Murid {$murid->nama_lengkap} berstatus {$murid->status->label()}, hanya Calon dan Aktif yang dapat ditempatkan."]);
            }

            if ($tahun->terkunci()) {
                throw ValidationException::withMessages(['kelas' => "Tahun ajaran {$tahun->nama} sudah Selesai dan datanya dikunci."]);
            }

            if ($tanggal->toDateString() < $tahun->tanggal_mulai->toDateString() || $tanggal->toDateString() > $tahun->tanggal_selesai->toDateString()) {
                throw ValidationException::withMessages(['tanggal_mulai' => "Tanggal penempatan harus di dalam tahun ajaran {$tahun->nama} ({$tahun->tanggal_mulai->format('d-m-Y')} sampai {$tahun->tanggal_selesai->format('d-m-Y')})."]);
            }

            $berjalan = $murid->penempatan()->berlakuPada($tanggal)->with('kelas.tahunAjaran')->get();
            $laterDiTahunSama = $murid->penempatan()
                ->whereHas('kelas', fn ($k) => $k->where('tahun_ajaran_id', $tahun->id))
                ->where('tanggal_mulai', '>', $tanggal->toDateString())
                ->exists();

            if ($laterDiTahunSama) {
                throw ValidationException::withMessages(['tanggal_mulai' => "Murid {$murid->nama_lengkap} sudah punya penempatan setelah tanggal itu di tahun ajaran {$tahun->nama}. Hapus penempatan yang salah lebih dulu."]);
            }

            foreach ($berjalan as $lama) {
                if ($lama->tanggal_mulai->toDateString() >= $tanggal->toDateString()) {
                    $sama = $lama->kelas_id === $kelas->id ? "sudah ditempatkan di kelas {$kelas->nama}" : "sudah punya penempatan di kelas {$lama->kelas->nama}";

                    throw ValidationException::withMessages(['tanggal_mulai' => "Murid {$murid->nama_lengkap} {$sama} sejak tanggal itu. Pilih tanggal setelahnya, atau hapus penempatan yang salah."]);
                }
            }

            $ditutup = [];

            foreach ($berjalan as $lama) {
                $lama->update(['tanggal_selesai' => $tanggal->copy()->subDay()->toDateString()]);
                $ditutup[] = ['kelas' => $lama->kelas->nama, 'tanggal_selesai' => $tanggal->copy()->subDay()->toDateString()];
            }

            $baru = PenempatanKelas::query()->create([
                'murid_id' => $murid->id,
                'kelas_id' => $kelas->id,
                'tanggal_mulai' => $tanggal->toDateString(),
            ]);

            $this->catat->handle(
                AksiLog::MuridTempatkan,
                "menempatkan murid {$murid->nama_lengkap} di kelas {$kelas->nama} ({$tahun->nama}) mulai {$tanggal->format('d-m-Y')}",
                $murid,
                nilaiBaru: ['kelas_id' => $kelas->id, 'kelas' => $kelas->nama, 'tanggal_mulai' => $tanggal->toDateString()],
                dataTambahan: $ditutup === [] ? null : ['penempatan_ditutup' => $ditutup],
                pelaku: $pelaku,
                kodeKelompok: $kodeKelompok,
            );

            return $baru;
        });
    }
}
