<?php

namespace App\Actions\Wali;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Operator mengaktifkan kembali akun wali yang dinonaktifkan manual (alur 3). Akun nonaktif otomatis tidak lewat sini:
 * walinya sendiri mengaktifkan lewat tautan aktivasi ulang di email.
 */
class AktifkanKembaliAkunWali
{
    public function __construct(private CatatLog $catat, private PeriksaAkunWali $periksa, private KirimTautanAktivasi $kirimTautan) {}

    /**
     * Akun yang sudah pernah punya kata sandi menjadi Aktif dan langsung dapat masuk. Akun yang belum pernah
     * punya kata sandi menjadi Belum aktif dan mendapat tautan aktivasi.
     */
    public function handle(Akun $pelaku, Akun $wali): void
    {
        Gate::forUser($pelaku)->authorize('akun_wali.kelola');

        DB::transaction(function () use ($pelaku, $wali): void {
            $wali = Akun::query()->with('peran')->lockForUpdate()->findOrFail($wali->id);
            $this->periksa->handle($wali);

            if ($wali->status !== Akun::STATUS_NONAKTIF || $wali->nonaktif_karena !== Akun::NONAKTIF_MANUAL) {
                throw ValidationException::withMessages(['akun' => 'Hanya akun yang dinonaktifkan manual yang dapat diaktifkan kembali dari sini. Akun nonaktif otomatis diaktifkan walinya sendiri lewat email.']);
            }

            $statusBaru = $wali->password === null ? Akun::STATUS_BELUM_AKTIF : Akun::STATUS_AKTIF;

            $wali->forceFill([
                'status' => $statusBaru,
                'nonaktif_karena' => null,
                'dinonaktifkan_oleh_id' => null,
                'dinonaktifkan_pada' => null,
            ])->save();

            $this->catat->handle(
                AksiLog::AkunAktifkanKembali,
                "mengaktifkan kembali akun wali {$wali->nama}",
                $wali,
                nilaiLama: ['status' => Akun::STATUS_NONAKTIF],
                nilaiBaru: ['status' => $statusBaru],
                pelaku: $pelaku,
            );

            if ($statusBaru === Akun::STATUS_BELUM_AKTIF) {
                $this->kirimTautan->handle($wali, $pelaku);
            }
        });
    }
}
