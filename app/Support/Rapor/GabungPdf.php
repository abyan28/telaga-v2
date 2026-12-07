<?php

namespace App\Support\Rapor;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Menggabungkan beberapa PDF buatan dompdf menjadi satu berkas, halaman demi halaman (spec 7.5). Setiap rapor dirender
 * sendiri-sendiri agar memori tidak membengkak dan nomor halamannya mulai dari 1 di setiap murid.
 */
class GabungPdf
{
    private Fpdi $pdf;

    private int $jumlahHalaman = 0;

    public function __construct()
    {
        $this->pdf = new Fpdi('P', 'mm');
        $this->pdf->SetAutoPageBreak(false);
    }

    /**
     * Menambahkan semua halaman satu PDF (isi berkas, bukan lokasi) di belakang, dengan ukuran halaman aslinya.
     */
    public function tambah(string $isi): void
    {
        $jumlah = $this->pdf->setSourceFile(StreamReader::createByString($isi));

        for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
            $halaman = $this->pdf->importPage($nomor);
            $ukuran = $this->pdf->getTemplateSize($halaman);
            $this->pdf->AddPage($ukuran['orientation'], [$ukuran['width'], $ukuran['height']]);
            $this->pdf->useTemplate($halaman);
            $this->jumlahHalaman++;
        }
    }

    /**
     * Jumlah halaman yang sudah digabung.
     */
    public function jumlahHalaman(): int
    {
        return $this->jumlahHalaman;
    }

    /**
     * Isi PDF gabungan.
     */
    public function hasil(): string
    {
        return $this->pdf->Output('S');
    }
}
