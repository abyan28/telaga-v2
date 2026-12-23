<?php

namespace App\Providers;

use App\Enums\Sistem\Izin;
use App\Http\Responses\KeluarFilament;
use App\Models\Sistem\Akun;
use App\Support\PaginatorBertetangga;
use App\Support\Pengaturan;
use App\Support\Portal\AnakWali;
use App\Support\Wali\SyaratKeuanganWali;
use App\Support\Wali\SyaratKeuanganWaliKeuangan;
use Filament\Auth\Http\Responses\Contracts\LogoutResponse;
use Filament\Support\Exceptions\Halt;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\DevCommands;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Throwable;

use function Livewire\on;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Keluar dari panel staf kembali ke halaman login bersama /login.
        $this->app->bind(LogoutResponse::class, KeluarFilament::class);

        // Paginasi semua tabel menampilkan halaman di kiri dan kanan halaman aktif (catatan 80).
        $this->app->bind(LengthAwarePaginator::class, PaginatorBertetangga::class);

        // Satu pembaca pengaturan per permintaan, agar cache tidak dibaca berulang kali.
        $this->app->singleton(Pengaturan::class);
        $this->app->scoped(AnakWali::class);

        // Syarat keuangan penonaktifan otomatis wali: tagihan dan saldo tabungan (Task 3.1 dan 3.7).
        $this->app->bind(SyaratKeuanganWali::class, SyaratKeuanganWaliKeuangan::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->daftarkanIzin();

        // Relasi yang dimuat satu per satu di dalam daftar (N+1) menjadi galat di lokal dan tes (arsi 2).
        // Di hosting dimatikan, agar halaman tetap terbuka jika ada yang terlewat.
        Model::preventLazyLoading(! $this->app->isProduction());

        // `Halt` dari JalankanAksi di method Livewire biasa (bukan aksi Filament) cukup menghentikan method itu.
        // Tanpa ini, penolakan aturan tampil sebagai galat server 500.
        on('exception', function (mixed $komponen, Throwable $e, callable $hentikan): void {
            if ($e instanceof Halt) {
                $hentikan();
            }
        });

        // Identitas sekolah (nama aplikasi, nama sekolah, logo) tersedia di semua tampilan sebagai $pengaturan.
        View::share('pengaturan', $this->app->make(Pengaturan::class));

        // `composer dev` di lokal: server dibuka ke jaringan lokal, agar bisa diuji dari HP.
        DevCommands::artisan('serve --host=0.0.0.0', 'server');

        // `composer dev` di lokal: pekerja antrean membaca antrean penting lebih dulu (arsi 3).
        DevCommands::artisan('queue:listen --queue=penting,cetak,massal,default --tries=1 --timeout=0', 'queue');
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
