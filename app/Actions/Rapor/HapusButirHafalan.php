<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\ButirHafalan;
use App\Models\Rapor\RaporHafalanNilai;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus butir hafalan yang belum pernah dinilai. Butir yang sudah dinilai cukup dinonaktifkan.
 */
class HapusButirHafalan
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus butir dan mencatat nilai lamanya.
     *
     * @throws ValidationException
     */
    public function handle(Akun $pelaku, ButirHafalan $butir): void
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        DB::transaction(function () use ($pelaku, $butir): void {
            $butir = ButirHafalan::query()->with('bagian.tahunAjaran')->lockForUpdate()->findOrFail($butir->id);

            if ($butir->bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['teks' => "Tahun ajaran {$butir->bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            if (RaporHafalanNilai::query()->where('butir_hafalan_id', $butir->id)->exists()) {
                throw ValidationException::withMessages(['teks' => 'Butir ini sudah dinilai di rapor hafalan, jadi tidak dapat dihapus. Nonaktifkan saja.']);
            }

            $this->catat->handle(AksiLog::ButirHafalanHapus, "menghapus butir hafalan bagian {$butir->bagian->kode} {$butir->bagian->tahunAjaran->nama}", $butir, nilaiLama: ['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => $butir->aktif], pelaku: $pelaku);
            $butir->delete();
        });
    }
}
