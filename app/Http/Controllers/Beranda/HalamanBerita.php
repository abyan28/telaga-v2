<?php

namespace App\Http\Controllers\Beranda;

use App\Models\Beranda\Berita;
use App\Support\Beranda\IsiSitus;
use Illuminate\Contracts\View\View;

/**
 * Halaman publik daftar berita dan isi berita (alur 13). Hanya berita Terbit yang dapat dibuka, oleh siapa saja.
 */
class HalamanBerita
{
    private const PER_HALAMAN = 9;

    /**
     * Daftar berita terbit, terbaru di atas.
     */
    public function daftar(IsiSitus $situs): View
    {
        return view('beranda.berita.daftar', [
            'kerangka' => $situs->kerangka(),
            'berita' => Berita::query()->terbit()->paginate(self::PER_HALAMAN),
        ]);
    }

    /**
     * Isi satu berita. Draf dijawab 404.
     */
    public function isi(string $slug, IsiSitus $situs): View
    {
        $berita = Berita::query()->terbit()->where('slug', $slug)->firstOrFail();

        return view('beranda.berita.isi', ['kerangka' => $situs->kerangka(), 'berita' => $berita]);
    }
}
