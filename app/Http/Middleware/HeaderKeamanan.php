<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header keamanan untuk semua respons (arsi 4, Keamanan dasar; spec 10.1). Jika `APP_URL` memakai https (hosting),
 * permintaan HTTP dialihkan ke HTTPS dan respons HTTPS diberi HSTS. Di lokal (`http://`) hanya header dasar yang dipasang.
 */
class HeaderKeamanan
{
    /** HSTS satu tahun, termasuk subdomain (situs uji). */
    public const HSTS = 'max-age=31536000; includeSubDomains';

    /**
     * Mengalihkan HTTP ke HTTPS bila diwajibkan, lalu memasang header pada respons.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $httpsWajib = self::httpsWajib();

        if ($httpsWajib && ! $request->isSecure()) {
            // 308 untuk selain GET, agar metode dan isinya tidak berubah saat dialihkan.
            $kode = $request->isMethod('GET') || $request->isMethod('HEAD') ? 301 : 308;

            return redirect()->secure($request->getRequestUri(), $kode);
        }

        $respons = $next($request);

        $respons->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $respons->headers->set('X-Content-Type-Options', 'nosniff');
        // Asal situs tetap terkirim ke server peta yang mensyaratkannya, tanpa alamat lengkap yang dapat memuat token.
        $respons->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        // Header ini ditulis PHP sendiri (expose_php), bukan oleh Laravel.
        header_remove('X-Powered-By');

        if ($httpsWajib && $request->isSecure()) {
            $respons->headers->set('Strict-Transport-Security', self::HSTS);
        }

        return $respons;
    }

    /**
     * HTTPS diwajibkan jika alamat aplikasi memakai https, yaitu di hosting.
     */
    public static function httpsWajib(): bool
    {
        return str_starts_with((string) config('app.url'), 'https://');
    }
}
