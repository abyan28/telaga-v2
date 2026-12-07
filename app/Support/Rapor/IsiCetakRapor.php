<?php

namespace App\Support\Rapor;

use App\Enums\Rapor\StatusRapor;
use App\Models\Rapor\Rapor;

/**
 * Isi satu rapor yang siap dicetak (spec 7.5). Rapor Terbit memakai salinan `isi_terbit` sehingga tidak ikut berubah
 * saat data sumber berubah. Rapor yang belum Terbit disusun dari data saat ini dan diberi tanda pratinjau, agar tidak
 * tertukar dengan rapor resmi.
 */
class IsiCetakRapor
{
    /** Tanda yang dicetak di setiap halaman rapor yang belum Terbit. */
    public const TANDA_PRATINJAU = 'PRATINJAU - BELUM TERBIT';

    public function __construct(private SusunIsiRapor $susun) {}

    /**
     * Bentuk `$isi` spec 7.1 beserta foto dan logo, siap diberikan ke `RaporPdf::buat()`.
     *
     * @return array<string, mixed>
     */
    public function untuk(Rapor $rapor): array
    {
        if ($rapor->status === StatusRapor::Terbit && is_array($rapor->isi_terbit)) {
            return $this->susun->siapCetak($rapor->isi_terbit);
        }

        return [...$this->susun->siapCetak($this->susun->dari($rapor)), 'tanda' => self::TANDA_PRATINJAU];
    }
}
