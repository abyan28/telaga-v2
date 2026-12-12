<?php

namespace App\Support\Surat;

use App\Enums\Surat\UkuranKertas;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DokumenPdf;
use Illuminate\Support\Facades\File;

/**
 * Menyusun PDF surat: kop, isi, dan blok tanda tangan (arsi 6).
 *
 * @phpstan-import-type Kop from KopSurat
 *
 * @phpstan-type IsiPdf array{judul: string, kop: Kop, isi: string, tanggal: string, penanda: array{nama: string, jabatan: string, nuptk?: string}|null, tanda_tangan: string|null, stempel: string|null, cap: string|null}
 */
class PdfSurat
{
    /**
     * Membuat dokumen PDF siap dikirim.
     *
     * @param  IsiPdf  $surat
     */
    public function buat(array $surat, UkuranKertas $ukuran): DokumenPdf
    {
        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        $surat['isi'] = HtmlSurat::untukCetak(HtmlSurat::bersihkan($surat['isi']));

        return Pdf::loadView('cetak.surat', ['surat' => $surat])
            ->setPaper($ukuran->kotakPdf())
            ->setOption('isFontSubsettingEnabled', true);
    }
}
