<?php

namespace App\Actions\Rapor;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\RaporCapaian;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus butir capaian yang belum pernah dinilai di rapor mana pun (alur 9, Butir capaian dan daftar isian; db
 * butir_capaian). Butir yang sudah dinilai tidak dihapus, hanya dinonaktifkan lewat SimpanButirCapaian.
 */
class HapusButirCapaian
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus butir dan mencatatnya di log beserta nilai lamanya. Tahun ajaran yang Selesai terkunci.
     */
    public function handle(Akun $pelaku, ButirCapaian $butir): void
    {
        Gate::forUser($pelaku)->authorize('rapor.atur');

        DB::transaction(function () use ($pelaku, $butir): void {
            $butir = ButirCapaian::query()->with('bagian.tahunAjaran')->lockForUpdate()->findOrFail($butir->id);

            if ($butir->bagian->tahunAjaran->terkunci()) {
                throw ValidationException::withMessages(['teks' => "Tahun ajaran {$butir->bagian->tahunAjaran->nama} sudah Selesai dan datanya dikunci."]);
            }

            if (RaporCapaian::query()->where('butir_capaian_id', $butir->id)->exists()) {
                throw ValidationException::withMessages(['teks' => 'Butir ini sudah dinilai di rapor, jadi tidak dapat dihapus. Nonaktifkan saja.']);
            }

            $this->catat->handle(
                AksiLog::ButirCapaianHapus,
                "menghapus butir capaian bagian {$butir->bagian->kode} rapor {$butir->bagian->tahunAjaran->nama}",
                $butir,
                nilaiLama: ['teks' => $butir->teks, 'urutan' => $butir->urutan, 'aktif' => $butir->aktif],
                pelaku: $pelaku,
            );

            $butir->delete();
        });
    }
}
