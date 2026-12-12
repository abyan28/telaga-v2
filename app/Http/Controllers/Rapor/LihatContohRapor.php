<?php

namespace App\Http\Controllers\Rapor;

use App\Http\Controllers\Controller;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Support\Pengaturan;
use App\Support\Rapor\ContohRapor;
use App\Support\Rapor\RaporPdf;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Contoh PDF rapor dan rapor hafalan menurut template satu tahun ajaran (ui 2, Pratinjau). Anaknya karangan.
 */
class LihatContohRapor extends Controller
{
    /**
     * Mengirim contoh rapor; bila tingkat diberikan, yang dikirim contoh rapor hafalan kelompok itu.
     */
    public function __invoke(Pengaturan $pengaturan, TahunAjaran $tahun, ?Tingkat $tingkat = null): Response
    {
        Gate::authorize('rapor.atur');

        $isi = $tingkat === null ? ContohRapor::untukTahun($pengaturan, $tahun) : ContohRapor::hafalan($pengaturan, $tahun, $tingkat);

        return RaporPdf::buat($isi)->stream($tingkat === null ? 'contoh-rapor.pdf' : 'contoh-rapor-hafalan.pdf');
    }
}
