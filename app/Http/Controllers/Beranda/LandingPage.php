<?php

namespace App\Http\Controllers\Beranda;

use App\Support\Beranda\IsiSitus;
use Illuminate\Contracts\View\View;

/**
 * Landing page sekolah (alur 13, ui 9), terbuka tanpa masuk.
 */
class LandingPage
{
    /**
     * Menampilkan setiap bagian yang ada isinya.
     */
    public function __invoke(IsiSitus $situs): View
    {
        return view('beranda.landing', [
            'kerangka' => $situs->kerangka(),
            'pembuka' => $situs->pembuka(),
            'fakta' => $situs->fakta(),
            'profil' => $situs->profil(),
            'ppdb' => $situs->ppdb(),
            'berita' => $situs->berita(),
            'galeri' => $situs->galeri(),
            'kontak' => $situs->kontak(),
        ]);
    }
}
