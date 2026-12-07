<?php

namespace App\Support\Rapor;

use RuntimeException;
use setasign\Fpdi\Fpdi;

/**
 * FPDI yang menulis hasilnya langsung ke berkas, bukan menumpuknya di memori. Dipakai untuk buku induk, yang ukurannya
 * dapat melebihi batas memori hosting (spec 7.9).
 */
class FpdiKeBerkas extends Fpdi
{
    /** @var resource */
    private $tujuan;

    public function __construct(string $jalur)
    {
        parent::__construct('P', 'mm');

        $tujuan = fopen($jalur, 'wb');

        if ($tujuan === false) {
            throw new RuntimeException("Berkas {$jalur} tidak dapat ditulis.");
        }

        $this->tujuan = $tujuan;
    }

    /**
     * Menutup dokumen dan berkasnya.
     */
    public function selesaikan(): void
    {
        $this->Close();
        fclose($this->tujuan);
    }

    /**
     * Pengganti penampung memori milik FPDI.
     *
     * @param  string  $s
     * @param  bool  $newLine
     */
    protected function _put($s, $newLine = true): void
    {
        fwrite($this->tujuan, $newLine ? $s."\n" : $s);
    }

    /**
     * Posisi tulis saat ini, dipakai FPDF untuk daftar letak objek.
     *
     * @return int
     */
    protected function _getoffset()
    {
        return (int) ftell($this->tujuan);
    }
}
