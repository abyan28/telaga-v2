<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menonaktifkan atau mengaktifkan kategori kas manual. Kategori nonaktif tidak dapat dipilih untuk catatan baru,
 * tetapi catatan lama tetap memakainya. Kategori otomatis tidak dapat dinonaktifkan.
 */
class AturAktifKategoriKas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengubah status aktif kategori.
     */
    public function handle(Akun $pelaku, KategoriKas $kategori, bool $aktif): KategoriKas
    {
        Gate::forUser($pelaku)->authorize('kas.atur');

        return DB::transaction(function () use ($pelaku, $kategori, $aktif) {
            $kategori = KategoriKas::query()->lockForUpdate()->findOrFail($kategori->id);

            if ($kategori->otomatis()) {
                throw ValidationException::withMessages(['aktif' => "Kategori {$kategori->nama} dibuat otomatis oleh sistem dan tidak dapat dinonaktifkan."]);
            }

            if ($kategori->aktif === $aktif) {
                return $kategori;
            }

            $kategori->update(['aktif' => $aktif]);
            $this->catat->handle(
                AksiLog::KategoriKasAktif,
                ($aktif ? 'mengaktifkan' : 'menonaktifkan')." kategori kas {$kategori->nama}",
                $kategori,
                nilaiLama: ['aktif' => ! $aktif],
                nilaiBaru: ['aktif' => $aktif],
                pelaku: $pelaku,
            );

            return $kategori;
        });
    }
}
