<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\CatatLog;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\BukuKas;
use App\Support\Pengaturan;
use App\Support\Rupiah;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Menonaktifkan atau mengaktifkan akun kas (alur 7, Akun kas). Akun hanya dapat dinonaktifkan jika saldonya nol,
 * bukan akun bawaan di Pengaturan, dan tidak sedang menjadi tujuan bukti transfer yang Menunggu verifikasi.
 */
class AturAktifAkunKas
{
    public function __construct(private CatatLog $catat, private BukuKas $buku, private Pengaturan $pengaturan) {}

    /**
     * Mengubah status aktif akun.
     */
    public function handle(Akun $pelaku, AkunKas $akun, bool $aktif): AkunKas
    {
        Gate::forUser($pelaku)->authorize('kas.atur');

        return DB::transaction(function () use ($pelaku, $akun, $aktif) {
            $akun = AkunKas::query()->lockForUpdate()->findOrFail($akun->id);

            if ($akun->aktif === $aktif) {
                return $akun;
            }

            if (! $aktif) {
                $this->periksaNonaktif($akun);
            }

            $akun->update(['aktif' => $aktif]);
            $this->catat->handle(
                AksiLog::AkunKasAktif,
                ($aktif ? 'mengaktifkan' : 'menonaktifkan')." akun kas {$akun->nama}",
                $akun,
                nilaiLama: ['aktif' => ! $aktif],
                nilaiBaru: ['aktif' => $aktif],
                pelaku: $pelaku,
            );

            return $akun;
        });
    }

    /**
     * Syarat menonaktifkan akun.
     */
    private function periksaNonaktif(AkunKas $akun): void
    {
        $saldo = $this->buku->saldo($akun);

        if ($saldo !== 0) {
            throw ValidationException::withMessages(['aktif' => "Saldo akun {$akun->nama} masih ".Rupiah::format($saldo).'. Pindahkan dananya lebih dulu agar saldonya nol.']);
        }

        foreach ([KunciPengaturan::AkunKasTunaiBawaanId, KunciPengaturan::AkunKasTabunganBawaanId] as $kunci) {
            if ((int) $this->pengaturan->ambil($kunci) === $akun->id) {
                throw ValidationException::withMessages(['aktif' => "Akun {$akun->nama} dipakai sebagai ".mb_strtolower($kunci->label()).' di Pengaturan. Ganti pengaturan itu lebih dulu.']);
            }
        }

        if (Pembayaran::query()->where('akun_kas_id', $akun->id)->where('status', StatusPembayaran::MenungguVerifikasi)->exists()) {
            throw ValidationException::withMessages(['aktif' => "Masih ada bukti transfer ke akun {$akun->nama} yang Menunggu verifikasi. Periksa bukti itu lebih dulu."]);
        }
    }
}
