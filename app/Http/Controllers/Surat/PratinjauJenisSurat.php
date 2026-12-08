<?php

namespace App\Http\Controllers\Surat;

use App\Http\Controllers\Controller;
use App\Models\Surat\JenisSurat;
use App\Support\Surat\HtmlSurat;
use App\Support\Surat\IsianSurat;
use App\Support\Surat\KopSurat;
use App\Support\Surat\PdfSurat;
use App\Support\Surat\PenandaTangan;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pratinjau PDF template satu jenis surat (spec 8.4). Isian ditampilkan sebagai namanya, bertanda PRATINJAU, dan tidak
 * pernah memuat gambar tanda tangan atau stempel.
 */
class PratinjauJenisSurat extends Controller
{
    /**
     * Mengirim PDF pratinjau.
     */
    public function __invoke(JenisSurat $jenisSurat, KopSurat $kop, PenandaTangan $penanda, PdfSurat $pdf): Response
    {
        Gate::authorize('surat.atur');

        return $pdf->buat([
            'judul' => 'Pratinjau '.$jenisSurat->nama,
            'kop' => $kop->data(),
            'isi' => HtmlSurat::isi($jenisSurat->template, IsianSurat::contoh($jenisSurat->sumber_data)),
            'tanggal' => today()->locale('id')->translatedFormat('j F Y'),
            'penanda' => $penanda->sekarang(),
            'tanda_tangan' => null,
            'stempel' => null,
            'cap' => 'PRATINJAU',
        ], $jenisSurat->ukuran_kertas)->stream('pratinjau-'.$jenisSurat->kode.'.pdf');
    }
}
