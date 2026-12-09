<?php

namespace App\Http\Middleware;

use App\Support\AlamatSitus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Memisahkan landing page dan sistem ke dua host (Task 11.10; docs/arsitektur.md, Alamat landing dan sistem).
 * Hanya bekerja bila `LANDING_URL` diisi. Jalur landing hanya hidup di host landing, jalur sistem hanya hidup di
 * host sistem; jalur yang salah host dialihkan (GET dan HEAD) ke host yang benar beserta query-nya. Host lain
 * dibiarkan, supaya alamat sementara dari penyedia hosting tidak terkunci.
 */
class PisahkanAlamatSitus
{
    /**
     * Awalan jalur yang hidup di kedua host: pemeriksaan kesehatan dan berkas serta pembaruan Livewire, yang
     * dipanggil halaman landing dan halaman sistem.
     */
    private const DUA_HOST = ['up', 'livewire'];

    /**
     * Mengalihkan permintaan yang salah host, selain itu meneruskannya.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! AlamatSitus::terpisah() || $this->hidupDiKeduaHost($request)) {
            return $next($request);
        }

        $host = strtolower($request->getHost());
        $punyaLanding = AlamatSitus::jalurLanding($request->getPathInfo());

        if ($host === AlamatSitus::hostLanding() && ! $punyaLanding) {
            return $this->alihkan($request, (string) config('app.url'));
        }

        if ($host === AlamatSitus::hostSistem()) {
            if ($punyaLanding && $request->getPathInfo() === '/') {
                // Halaman masuk sendiri meneruskan akun yang sudah masuk ke panel atau portalnya.
                return redirect()->route('login');
            }

            if ($punyaLanding) {
                return $this->alihkan($request, (string) config('telaga.alamat_landing'));
            }
        }

        return $next($request);
    }

    /**
     * Apakah jalur ini dipakai kedua host (pemeriksaan kesehatan dan jalur Livewire).
     */
    private function hidupDiKeduaHost(Request $request): bool
    {
        $awal = strtolower((string) strtok(ltrim($request->getPathInfo(), '/'), '/'));

        foreach (self::DUA_HOST as $tanda) {
            if ($awal === $tanda || str_starts_with($awal, $tanda.'-')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Mengalihkan GET dan HEAD ke host lain dengan jalur dan query yang sama. Metode lain di host yang salah
     * ditolak, karena formulir tidak pernah dikirim ke host itu.
     */
    private function alihkan(Request $request, string $dasar): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            abort(404);
        }

        return redirect()->to(rtrim(trim($dasar), '/').$request->getRequestUri(), 301);
    }
}
