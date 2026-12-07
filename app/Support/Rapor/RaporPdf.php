<?php

namespace App\Support\Rapor;

use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDompdf;
use Illuminate\Support\Facades\File;

/**
 * Menyusun PDF rapor dari isi rapor (alur 9, Cetak; arsi 6, PDF rapor): A4 tegak, huruf Arimo, dengan kaki halaman
 * berisi nama murid dan "Halaman x dari y".
 */
class RaporPdf
{
    /**
     * Membuat PDF satu rapor dari tampilan `cetak.rapor`.
     *
     * @param  array<string, mixed>  $isi  Bentuknya dijelaskan di docs/spec/7.1-contoh-pdf-rapor.md.
     */
    public static function buat(array $isi): PdfDompdf
    {
        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        $pdf = Pdf::loadView('cetak.rapor', ['isi' => $isi])
            ->setPaper('a4', 'portrait')
            // Hanya huruf yang dipakai yang disertakan, agar PDF tetap kecil.
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();
        self::tambahKaki($pdf, (string) ($isi['murid']['nama'] ?? ''));

        return $pdf;
    }

    /**
     * Menulis kaki halaman di setiap halaman: nama murid di kiri, "Halaman x dari y" di kanan.
     */
    private static function tambahKaki(PdfDompdf $pdf, string $nama): void
    {
        $dompdf = $pdf->getDomPDF();
        $kanvas = $dompdf->getCanvas();
        $metrik = $dompdf->getFontMetrics();
        $huruf = $metrik->getFont('Arimo') ?: $metrik->getFont('helvetica');
        $ukuran = 8;
        $warna = [0.35, 0.35, 0.35];

        $mm = 72 / 25.4;
        $kiri = 25.4 * $mm;
        $kanan = $kanvas->get_width() - 20 * $mm;
        $y = $kanvas->get_height() - 15 * $mm;
        $garisY = $y - 2.5 * $mm;

        $kanvas->line($kiri, $garisY, $kanan, $garisY, [0.75, 0.75, 0.75], 0.5);
        $kanvas->page_text($kiri, $y, $nama, $huruf, $ukuran, $warna);

        // Lebar contoh teks dengan dua angka dipakai untuk meratakan kanan, karena nomor halaman berubah-ubah.
        $teks = 'Halaman {PAGE_NUM} dari {PAGE_COUNT}';
        $lebar = $metrik->getTextWidth('Halaman 00 dari 00', $huruf, $ukuran);
        $kanvas->page_text($kanan - $lebar, $y, $teks, $huruf, $ukuran, $warna);
    }
}
