<?php

namespace App\Support\Rapor;

use setasign\Fpdi\Fpdi;
use setasign\Fpdi\PdfParser\StreamReader;

/**
 * Menggabungkan beberapa PDF buatan dompdf menjadi satu berkas, halaman demi halaman (spec 7.5). Setiap rapor dirender
 * sendiri-sendiri agar memori tidak membengkak dan nomor halamannya mulai dari 1 di setiap murid. Jika diberi lokasi
 * tujuan, hasilnya ditulis langsung ke berkas itu (spec 7.9).
 */
class GabungPdf
{
    private Fpdi $pdf;

    private int $jumlahHalaman = 0;

    public function __construct(?string $tujuan = null)
    {
        $this->pdf = $tujuan === null ? new Fpdi('P', 'mm') : new FpdiKeBerkas($tujuan);
        $this->pdf->SetAutoPageBreak(false);
    }

    /**
     * Menambahkan semua halaman satu PDF (isi berkas, bukan lokasi) di belakang, dengan ukuran halaman aslinya.
     */
    public function tambah(string $isi): void
    {
        $this->tambahSumber(StreamReader::createByString($isi));
    }

    /**
     * Menambahkan semua halaman satu berkas PDF di disk, tanpa memuat seluruh isinya ke memori.
     */
    public function tambahBerkas(string $jalur): void
    {
        $this->tambahSumber($jalur);
    }

    /**
     * Menambahkan satu halaman A4 kosong, untuk cetak bolak-balik.
     */
    public function tambahHalamanKosong(): void
    {
        $this->pdf->AddPage('P', 'A4');
        $this->jumlahHalaman++;
    }

    /**
     * Jumlah halaman yang sudah digabung.
     */
    public function jumlahHalaman(): int
    {
        return $this->jumlahHalaman;
    }

    /**
     * Isi PDF gabungan. Hanya untuk penggabungan di memori.
     */
    public function hasil(): string
    {
        return $this->pdf->Output('S');
    }

    /**
     * Menyelesaikan berkas tujuan. Hanya untuk penggabungan yang diberi lokasi tujuan.
     */
    public function simpan(): void
    {
        assert($this->pdf instanceof FpdiKeBerkas);
        $this->pdf->selesaikan();
    }

    /**
     * Mengimpor semua halaman satu sumber.
     */
    private function tambahSumber(StreamReader|string $sumber): void
    {
        $jumlah = $this->pdf->setSourceFile($sumber);

        for ($nomor = 1; $nomor <= $jumlah; $nomor++) {
            $halaman = $this->pdf->importPage($nomor);
            $ukuran = $this->pdf->getTemplateSize($halaman);
            $this->pdf->AddPage($ukuran['orientation'], [$ukuran['width'], $ukuran['height']]);
            $this->pdf->useTemplate($halaman);
            $this->jumlahHalaman++;
        }
    }
}
