<?php

namespace App\Http\Middleware;

use App\Models\Sistem\Akun;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mengeluarkan akun yang dinonaktifkan saat sedang masuk. Tanpa ini, sesi yang sudah
 * terbuka tetap berjalan sampai habis walaupun akunnya sudah dinonaktifkan.
 */
class PastikanAkunAktif
{
    /**
     * Akun yang statusnya bukan Aktif dikeluarkan dan diarahkan ke halaman login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $akun = $request->user();

        if ($akun instanceof Akun && $akun->status !== Akun::STATUS_AKTIF) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('pesan', 'Akun Anda tidak aktif lagi. Hubungi sekolah jika ini keliru.');
        }

        return $next($request);
    }
}
