<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus kelas yang belum pernah dipakai (db: kelas yang belum pernah berisi murid atau penugasan boleh dihapus).
 */
class HapusKelas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus kelas. Ditolak jika tahun ajarannya Selesai atau kelas sudah punya riwayat.
     */
    public function handle(Akun $pelaku, Kelas $kelas): void
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        DB::transaction(function () use ($pelaku, $kelas) {
            $kelas = Kelas::query()->with('tahunAjaran')->lockForUpdate()->findOrFail($kelas->id);

            if ($kelas->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['kelas' => "Tahun ajaran {$kelas->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            if ($kelas->punyaRiwayat()) {
                throw ValidationException::withMessages(['kelas' => "Kelas {$kelas->nama} sudah pernah dipakai, jadi tidak dapat dihapus."]);
            }

            $this->catat->handle(
                AksiLog::Hapus,
                "menghapus kelas {$kelas->nama} di tahun ajaran {$kelas->tahunAjaran->nama}",
                $kelas,
                nilaiLama: ['nama' => $kelas->nama, 'tingkat_id' => $kelas->tingkat_id],
                pelaku: $pelaku,
            );

            $kelas->delete();
        });
    }
}
