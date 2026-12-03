<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus penempatan yang salah (koreksi). Penempatan sebelumnya yang ditutup tepat sehari sebelum
 * tanggal mulainya dibuka lagi, supaya murid tidak kehilangan kelas.
 */
class HapusPenempatan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus penempatan di tahun ajaran yang belum Selesai, dan mencatatnya di log.
     */
    public function handle(Akun $pelaku, PenempatanKelas $penempatan): void
    {
        Gate::forUser($pelaku)->authorize('murid.ubah');

        DB::transaction(function () use ($pelaku, $penempatan) {
            $penempatan = PenempatanKelas::query()->with(['murid', 'kelas.tahunAjaran'])->lockForUpdate()->findOrFail($penempatan->id);
            $kelas = $penempatan->kelas;

            if ($kelas->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['penempatan' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $dibuka = null;
            $sebelumnya = PenempatanKelas::query()
                ->with('kelas.tahunAjaran')
                ->where('murid_id', $penempatan->murid_id)
                ->where('tanggal_selesai', $penempatan->tanggal_mulai->copy()->subDay()->toDateString())
                ->first();

            if ($sebelumnya !== null && ! $sebelumnya->kelas->tahunAjaran->terkunci()) {
                $sebelumnya->update(['tanggal_selesai' => null]);
                $dibuka = $sebelumnya->kelas->nama;
            }

            $this->catat->handle(
                AksiLog::Hapus,
                "menghapus penempatan murid {$penempatan->murid->nama_lengkap} di kelas {$kelas->nama}",
                $penempatan->murid,
                nilaiLama: [
                    'kelas' => $kelas->nama,
                    'tanggal_mulai' => $penempatan->tanggal_mulai->toDateString(),
                    'tanggal_selesai' => $penempatan->tanggal_selesai?->toDateString(),
                ],
                dataTambahan: $dibuka === null ? null : ['penempatan_dibuka_lagi' => $dibuka],
                pelaku: $pelaku,
            );

            $penempatan->delete();
        });
    }
}
