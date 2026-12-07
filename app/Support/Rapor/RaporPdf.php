<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\JenisRapor;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as PdfDompdf;
use Dompdf\Canvas;
use Dompdf\FontMetrics;
use Illuminate\Support\Facades\File;

/**
 * Menyusun PDF rapor dari isi rapor (alur 9, Cetak; arsi 6, PDF rapor): A4 tegak, huruf Arimo (padanan Arial), dengan
 * kaki halaman mengikuti template Word: garis tipis, nama murid di kiri, dan "{nomor} | LCPA" di kanan (Carlito,
 * padanan Calibri 11 pt). Halaman lampiran dokumentasi kegiatan memakai latar sendiri dan tidak diberi kaki halaman.
 */
class RaporPdf
{
    /** Jumlah dimensi lampiran dalam satu halaman. */
    public const DIMENSI_PER_HALAMAN = 4;

    /**
     * Membuat PDF satu rapor dari tampilan `cetak.rapor`.
     *
     * @param  array<string, mixed>  $isi  Bentuknya dijelaskan di docs/spec/7.1-contoh-pdf-rapor.md.
     */
    public static function buat(array $isi): PdfDompdf
    {
        // Cache huruf dompdf ditulis ke storage/fonts, yang belum tentu ada di pemasangan baru.
        File::ensureDirectoryExists(storage_path('fonts'));

        $hafalan = ($isi['jenis'] ?? null) === JenisRapor::Hafalan->value;

        $pdf = Pdf::loadView($hafalan ? 'cetak.rapor-hafalan' : 'cetak.rapor', ['isi' => $isi])
            ->setPaper('a4', 'portrait')
            // Hanya huruf yang dipakai yang disertakan, agar PDF tetap kecil.
            ->setOption('isFontSubsettingEnabled', true);

        $pdf->render();

        // Kaki "LCPA" hanya milik rapor utama.
        if (! $hafalan) {
            $halamanLampiran = (int) ceil(count((array) ($isi['lampiran'] ?? [])) / self::DIMENSI_PER_HALAMAN);
            self::tambahKaki($pdf, (string) ($isi['murid']['nama'] ?? ''), $halamanLampiran);
        }

        self::tambahTanda($pdf, (string) ($isi['tanda'] ?? ''));

        return $pdf;
    }

    /**
     * Menulis tanda (misalnya pratinjau rapor yang belum Terbit) dengan huruf merah di tepi atas setiap halaman,
     * termasuk halaman lampiran.
     */
    private static function tambahTanda(PdfDompdf $pdf, string $tanda): void
    {
        if ($tanda === '') {
            return;
        }

        $dompdf = $pdf->getDomPDF();
        $metrik = $dompdf->getFontMetrics();
        $huruf = $metrik->getFont('Arimo', 'bold') ?: $metrik->getFont('helvetica', 'bold');

        $dompdf->getCanvas()->page_script(function (int $nomor, int $jumlah, Canvas $kanvas) use ($tanda, $huruf, $metrik): void {
            $lebar = $metrik->getTextWidth($tanda, $huruf, 11);
            $kanvas->text(($kanvas->get_width() - $lebar) / 2, 14.0, $tanda, $huruf, 11, [0.8, 0.1, 0.1]);
        });
    }

    /**
     * Menulis kaki halaman di setiap halaman selain halaman lampiran (yang berada di akhir berkas): garis tipis, nama
     * murid di kiri, dan "{nomor} |" lalu "LCPA" berjarak huruf di kanan, rata kanan pada tepi kanan margin.
     */
    private static function tambahKaki(PdfDompdf $pdf, string $nama, int $halamanLampiran): void
    {
        $dompdf = $pdf->getDomPDF();
        $kanvas = $dompdf->getCanvas();
        $metrik = $dompdf->getFontMetrics();
        $arimo = $metrik->getFont('Arimo') ?: $metrik->getFont('helvetica');
        $carlito = $metrik->getFont('Carlito') ?: $arimo;

        $mm = 72 / 25.4;
        $kiri = 25.4 * $mm;
        $kanan = $kanvas->get_width() - 20 * $mm;
        $tinggi = $kanvas->get_height();

        $kanvas->page_script(function (int $nomor, int $jumlah, Canvas $kanvas, FontMetrics $metrik) use ($nama, $halamanLampiran, $arimo, $carlito, $kiri, $kanan, $tinggi): void {
            if ($nomor > $jumlah - $halamanLampiran) {
                return;
            }

            // Garis kaki: setebal 1 pt, abu-abu muda (template Word).
            $garisY = $tinggi - 64.0;
            $kanvas->line($kiri, $garisY, $kanan, $garisY, [0.85, 0.85, 0.85], 1);

            $y = $tinggi - 60.0;
            $kanvas->text($kiri, $y, $nama, $arimo, 8, [0.35, 0.35, 0.35]);

            // "LCPA" berjarak 2 pt antarhuruf, abu-abu; nomor dan garis tegak hitam di sebelah kirinya.
            $ukuran = 11;
            $lcpa = 'LCPA';
            $jarak = 2.0;
            $lebarLcpa = $metrik->getTextWidth($lcpa, $carlito, $ukuran) + $jarak * strlen($lcpa);
            $kanvas->text($kanan - $lebarLcpa, $y, $lcpa, $carlito, $ukuran, [0.5, 0.5, 0.5], 0, $jarak);

            $awal = $kanan - $lebarLcpa;
            $nomorTeks = $nomor.' |';
            $kanvas->text($awal - $metrik->getTextWidth($nomorTeks.' ', $carlito, $ukuran), $y, $nomorTeks, $carlito, $ukuran, [0, 0, 0]);
        });
    }
}
