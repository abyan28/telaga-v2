<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menghapus akun kas yang belum pernah dipakai (spec 3.5). Akun yang sudah dipakai cukup dinonaktifkan.
 */
class HapusAkunKas
{
    public function __construct(private CatatLog $catat, private Pengaturan $pengaturan) {}

    /**
     * Menghapus akun dan mencatat nilai lamanya di log.
     */
    public function handle(Akun $pelaku, AkunKas $akun): void
    {
        Gate::forUser($pelaku)->authorize('kas.atur');

        DB::transaction(function () use ($pelaku, $akun) {
            $akun = AkunKas::query()->lockForUpdate()->findOrFail($akun->id);

            if (SimpanAkunKas::sudahDipakai($akun)) {
                throw ValidationException::withMessages(['akun' => "Akun {$akun->nama} sudah punya transaksi. Nonaktifkan saja jika tidak dipakai lagi."]);
            }

            foreach ([KunciPengaturan::AkunKasTunaiBawaanId, KunciPengaturan::AkunKasTabunganBawaanId] as $kunci) {
                if ((int) $this->pengaturan->ambil($kunci) === $akun->id) {
                    throw ValidationException::withMessages(['akun' => "Akun {$akun->nama} dipakai sebagai ".mb_strtolower($kunci->label()).' di Pengaturan. Ganti pengaturan itu lebih dulu.']);
                }
            }

            $this->catat->handle(
                AksiLog::AkunKasHapus,
                "menghapus akun kas {$akun->nama}",
                $akun,
                nilaiLama: ['nama' => $akun->nama, 'jenis' => $akun->jenis->value, 'saldo_awal' => $akun->saldo_awal],
                pelaku: $pelaku,
            );

            $akun->delete();
        });
    }
}
