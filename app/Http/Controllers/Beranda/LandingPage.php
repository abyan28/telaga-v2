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
            'judul' => $situs->judulBagian(),
            'pembuka' => $situs->pembuka(),
            'fakta' => $situs->fakta(),
            'profil' => $situs->profil(),
            'program' => $situs->programKelas(),
            'kegiatan' => $situs->kegiatan(),
            'jadwal' => $situs->jadwalHarian(),
            'pembiasaan' => $situs->pembiasaan(),
            'fasilitas' => $situs->fasilitas(),
            'ppdb' => $situs->ppdb(),
            'langkah' => $situs->langkahDaftar(),
            'berita' => $situs->berita(),
            'galeri' => $situs->galeri(),
            'kontak' => $situs->kontak(),
        ]);
    }
}
