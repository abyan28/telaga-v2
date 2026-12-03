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
 * Menghapus kategori kas manual yang belum pernah dipakai (spec 3.5). Kategori otomatis tidak dapat dihapus.
 */
class HapusKategoriKas
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Menghapus kategori dan mencatat nilai lamanya di log.
     */
    public function handle(Akun $pelaku, KategoriKas $kategori): void
    {
        Gate::forUser($pelaku)->authorize('kas.atur');

        DB::transaction(function () use ($pelaku, $kategori) {
            $kategori = KategoriKas::query()->lockForUpdate()->findOrFail($kategori->id);

            if ($kategori->otomatis()) {
                throw ValidationException::withMessages(['kategori' => "Kategori {$kategori->nama} dibuat otomatis oleh sistem dan tidak dapat dihapus."]);
            }

            if ($kategori->transaksi()->exists()) {
                throw ValidationException::withMessages(['kategori' => "Kategori {$kategori->nama} sudah dipakai catatan kas. Nonaktifkan saja jika tidak dipakai lagi."]);
            }

            $this->catat->handle(
                AksiLog::KategoriKasHapus,
                "menghapus kategori kas {$kategori->nama}",
                $kategori,
                nilaiLama: ['nama' => $kategori->nama, 'arah' => $kategori->arah->value],
                pelaku: $pelaku,
            );

            $kategori->delete();
        });
    }
}
