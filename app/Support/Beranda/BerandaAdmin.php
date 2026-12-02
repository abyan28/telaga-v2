<?php

namespace App\Support\Beranda;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Resources\Sistem\EmailGagal\EmailGagalResource;
use App\Models\Sistem\Akun;
use App\Models\Sistem\EmailGagal;

/**
 * Beranda Admin (ui 7): email yang tetap gagal terkirim dan akun staf yang belum diaktifkan.
 */
class BerandaAdmin implements PenyediaBeranda
{
    /**
     * Beranda ini untuk peran Admin.
     */
    public function peran(): PeranBawaan
    {
        return PeranBawaan::Admin;
    }

    /**
     * Dua butir untuk Admin. Butir yang izinnya tidak dipegang akun disembunyikan.
     */
    public function bagian(Akun $akun): ?BagianBeranda
    {
        $butir = [];

        if ($akun->can('email_gagal.kelola')) {
            $butir[] = new ButirBeranda(
                'Email gagal terkirim',
                EmailGagal::query()->email()->count(),
                EmailGagalResource::getUrl(),
                'Email yang tetap gagal setelah dicoba ulang.',
            );
        }

        if ($akun->can('akun_staf.kelola')) {
            $butir[] = new ButirBeranda(
                'Akun staf belum aktif',
                Akun::query()->staf()->where('status', Akun::STATUS_BELUM_AKTIF)->count(),
                AkunStafResource::getUrl(parameters: ['filters' => ['status' => ['value' => Akun::STATUS_BELUM_AKTIF]]]),
                'Guru dan staf yang belum membuka tautan aktivasi.',
            );
        }

        return $butir === [] ? null : new BagianBeranda('Admin', $butir);
    }
}
