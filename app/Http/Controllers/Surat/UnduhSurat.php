<?php

namespace App\Http\Controllers\Surat;

use App\Enums\Surat\StatusSurat;
use App\Http\Controllers\Controller;
use App\Models\Surat\Surat;
use App\Support\Surat\DokumenSurat;
use App\Support\Surat\PdfSurat;
use App\Support\Surat\WordSurat;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduhan satu surat sebagai PDF atau Word (alur 11, Unduhan dan arsip). Word hanya untuk surat yang Terbit.
 */
class UnduhSurat extends Controller
{
    /**
     * Mengirim PDF. Draf dan surat Dibatalkan bercap, tanpa gambar tanda tangan.
     */
    public function pdf(Surat $surat, DokumenSurat $dokumen, PdfSurat $pdf): Response
    {
        Gate::authorize('view', $surat);

        [$isi, $ukuran] = $dokumen->susun($surat);

        return $pdf->buat($isi, $ukuran)->stream($this->namaBerkas($surat).'.pdf');
    }

    /**
     * Mengirim berkas Word, lalu menghapus berkas sementaranya.
     */
    public function word(Surat $surat, DokumenSurat $dokumen, WordSurat $word): Response
    {
        Gate::authorize('view', $surat);
        abort_unless($surat->status === StatusSurat::Terbit, 404);

        [$isi, $ukuran] = $dokumen->susun($surat);

        return response()->download($word->buat($isi, $ukuran), $this->namaBerkas($surat).'.docx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        ])->deleteFileAfterSend();
    }

    /**
     * Nama berkas tanpa garis miring, karena nomor surat memakainya.
     */
    private function namaBerkas(Surat $surat): string
    {
        return $surat->nomor === null ? 'draf-surat-'.$surat->id : 'surat-'.Str::of($surat->nomor)->replace(['/', '\\'], '-')->value();
    }
}
