<?php

namespace App\Providers;

use App\Models\Pengguna;
use App\Support\Rbac\KatalogIzin;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        $this->configureIzin();
    }

    /**
     * Setiap kode permission menjadi ability Gate; lingkup record dipersempit oleh Policy.
     */
    protected function configureIzin(): void
    {
        foreach (KatalogIzin::kode() as $kode) {
            Gate::define($kode, fn (Pengguna $pengguna): bool => $pengguna->punyaIzin($kode));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): Password => app()->isProduction()
            ? Password::min(12)->uncompromised()
            : Password::min(12),
        );
    }
}
