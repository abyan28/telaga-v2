<?php

namespace App\Http\Middleware;

use App\Models\Pengguna;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Akun yang ditangguhkan/dinonaktifkan kehilangan akses pada permintaan berikutnya, apa pun driver sesinya
 * (BR-AUTH-014). Pencabutan sesi di database dilakukan terpisah oleh AkunService saat status diubah.
 */
class PastikanAkunAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Pengguna|null $pengguna */
        $pengguna = $request->user();

        if ($pengguna !== null && ! $pengguna->aktif()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('galat', 'Akun Anda tidak dapat digunakan. Hubungi pihak sekolah.');
        }

        return $next($request);
    }
}
