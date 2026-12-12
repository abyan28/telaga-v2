<?php

use App\Http\Middleware\HeaderKeamanan;
use App\Http\Middleware\PastikanAkunAktif;
use App\Http\Middleware\PisahkanAlamatSitus;
use App\Http\SesiAkun;
use App\Models\Sistem\Akun;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Env;

// putenv() tidak aman pada Apache mod_php yang berutas: permintaan serentak sesekali gagal membaca
// .env (MissingAppKeyException, atau 404 pada alamat Livewire yang diturunkan dari APP_KEY).
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Satu halaman login untuk semua bagian (ui 1). Akun yang sudah masuk dan membuka
        // halaman tamu (misalnya /login) diarahkan ke panel staf atau portal sesuai perannya.
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user() instanceof Akun
            ? SesiAkun::halamanAwal($request->user())
            : route('portal.beranda'));

        // Header keamanan dan HTTPS untuk semua respons, termasuk panel staf dan halaman galat (spec 10.1).
        $middleware->prepend(HeaderKeamanan::class);

        // Landing page dan sistem di dua host bila LANDING_URL diisi (Task 11.10).
        $middleware->prepend(PisahkanAlamatSitus::class);

        $middleware->alias(['akun.aktif' => PastikanAkunAktif::class]);

        // Laravel mengurutkan middleware login lebih dulu. Pemeriksaan akun aktif harus
        // mendahuluinya, agar akun yang dinonaktifkan dikeluarkan ke /login, bukan
        // mendapat halaman 403 dari pemeriksaan akses panel Filament.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, PastikanAkunAktif::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
