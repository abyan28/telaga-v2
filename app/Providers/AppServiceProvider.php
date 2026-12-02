<?php

namespace App\Providers;

use App\Enums\Sistem\Izin;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->daftarkanIzin();
    }

    /**
     * Setiap izin TELAGA menjadi Gate bernama kode izinnya, sehingga dapat diperiksa
     * dengan `$akun->can('pembayaran.verifikasi')`, `@can`, atau middleware `can:`.
     * Sengaja tidak memakai Gate::before, agar Policy yang memeriksa batas data
     * tidak terlewati untuk Admin.
     */
    private function daftarkanIzin(): void
    {
        foreach (Izin::cases() as $izin) {
            Gate::define($izin->value, fn (Akun $akun) => $akun->punyaIzin($izin));
        }
    }
}
