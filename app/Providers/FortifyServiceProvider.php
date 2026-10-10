<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Laravel\Fortify\Fortify;

/**
 * Rute dan alur autentikasi ditulis sendiri (OTP, tiga identitas, undangan); rute bawaan Fortify
 * dimatikan agar tidak ada jalur login/registrasi/reset ganda (DEC-100).
 */
class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        Fortify::ignoreRoutes();
    }
}
