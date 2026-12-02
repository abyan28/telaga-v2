<?php

namespace App\Actions\Kesiswaan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengaktifkan tahun ajaran (alur 4): tahun yang sedang Aktif menjadi Selesai dan tahun ini menjadi Aktif,
 * dalam satu transaksi agar tidak pernah ada dua tahun Aktif.
 */
class AktifkanTahunAjaran
{
    public function __construct(private CatatLog $catat, private PeringatanAktivasi $peringatan) {}

    /**
     * Mengaktifkan tahun yang Disiapkan. Mengembalikan peringatan yang berlaku saat aktivasi (tidak memblokir).
     *
     * @return list<string>
     */
    public function handle(Akun $pelaku, TahunAjaran $tahun): array
    {
        Gate::forUser($pelaku)->authorize('akademik.kelola');

        return DB::transaction(function () use ($pelaku, $tahun) {
            // Semua baris dikunci agar dua aktivasi yang berjalan bersamaan saling menunggu.
            $semua = TahunAjaran::query()->lockForUpdate()->get();
            $target = $semua->firstWhere('id', $tahun->id);

            if ($target === null || $target->status !== StatusTahunAjaran::Disiapkan) {
                throw ValidationException::withMessages(['status' => 'Hanya tahun ajaran yang berstatus Disiapkan yang dapat diaktifkan.']);
            }

            $peringatan = $this->peringatan->untuk($target);
            $lama = $semua->firstWhere('status', StatusTahunAjaran::Aktif);

            $lama?->update(['status' => StatusTahunAjaran::Selesai]);
            $target->update(['status' => StatusTahunAjaran::Aktif]);

            $this->catat->handle(
                AksiLog::TahunAjaranAktifkan,
                $lama === null
                    ? "mengaktifkan tahun ajaran {$target->nama}"
                    : "mengaktifkan tahun ajaran {$target->nama} dan menyelesaikan tahun ajaran {$lama->nama}",
                $target,
                nilaiLama: ['status' => StatusTahunAjaran::Disiapkan->value],
                nilaiBaru: ['status' => StatusTahunAjaran::Aktif->value],
                dataTambahan: ['tahun_selesai' => $lama?->nama, 'peringatan' => $peringatan],
                pelaku: $pelaku,
            );

            $tahun->setRawAttributes($target->getAttributes(), true);

            return $peringatan;
        });
    }
}
