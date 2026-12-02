<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\PenugasanGuru;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus penugasan guru yang salah dimasukkan, selama tahun ajarannya belum Selesai.
 * Untuk pergantian guru yang sah, cukup beri tanggal selesai.
 */
class HapusPenugasanGuru
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus penugasan dan mencatat nilai lamanya di log.
     */
    public function handle(Akun $pelaku, PenugasanGuru $penugasan): void
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        DB::transaction(function () use ($pelaku, $penugasan) {
            $penugasan = PenugasanGuru::query()->with(['kelas.tahunAjaran', 'akun'])->lockForUpdate()->findOrFail($penugasan->id);
            $kelas = $penugasan->kelas;

            if ($kelas->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['penugasan' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            $this->catat->handle(
                AksiLog::Hapus,
                "menghapus penugasan {$penugasan->akun->nama} sebagai {$penugasan->jenis->label()} kelas {$kelas->nama} ({$kelas->tahunAjaran->nama})",
                $penugasan,
                nilaiLama: [
                    'akun_id' => $penugasan->akun_id,
                    'jenis' => $penugasan->jenis->value,
                    'tanggal_mulai' => $penugasan->tanggal_mulai->toDateString(),
                    'tanggal_selesai' => $penugasan->tanggal_selesai?->toDateString(),
                ],
                pelaku: $pelaku,
            );

            $penugasan->delete();
        });
    }
}
