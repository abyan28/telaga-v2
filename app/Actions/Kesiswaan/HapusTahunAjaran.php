<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Rapor\BagianHafalan;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\ButirHafalan;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus tahun ajaran yang salah dibuat: hanya yang Disiapkan dan belum punya kelas.
 */
class HapusTahunAjaran
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus tahun ajaran beserta semesternya. Dicatat di log dengan nilai lamanya.
     */
    public function handle(Akun $pelaku, TahunAjaran $tahun): void
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        DB::transaction(function () use ($pelaku, $tahun) {
            $tahun = TahunAjaran::query()->lockForUpdate()->findOrFail($tahun->id);

            if ($tahun->status !== StatusTahunAjaran::Disiapkan) {
                throw ValidationException::withMessages(['status' => 'Hanya tahun ajaran yang berstatus Disiapkan yang dapat dihapus.']);
            }

            if ($tahun->kelas()->exists()) {
                throw ValidationException::withMessages(['kelas' => 'Tahun ajaran ini sudah punya kelas, jadi tidak dapat dihapus.']);
            }

            $tahun->load('semester');

            $this->catat->handle(
                AksiLog::Hapus,
                "menghapus tahun ajaran {$tahun->nama}",
                $tahun,
                nilaiLama: [
                    'nama' => $tahun->nama,
                    'tanggal_mulai' => $tahun->tanggal_mulai->toDateString(),
                    'tanggal_selesai' => $tahun->tanggal_selesai->toDateString(),
                ],
                pelaku: $pelaku,
            );

            // Template rapor tahun ini ikut dihapus: tahun tanpa kelas pasti belum punya rapor.
            ButirCapaian::query()->whereIn('bagian_capaian_id', $tahun->bagianCapaian()->select('id'))->delete();
            $tahun->bagianCapaian()->delete();
            $tahun->daftarRapor()->delete();
            $bagianHafalan = BagianHafalan::query()->where('tahun_ajaran_id', $tahun->id);
            ButirHafalan::query()->whereIn('bagian_hafalan_id', (clone $bagianHafalan)->select('id'))->delete();
            $bagianHafalan->delete();
            $tahun->semester()->delete();
            $tahun->delete();
        });
    }
}
