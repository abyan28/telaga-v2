<?php

namespace App\Actions\Keuangan;

use App\Actions\Sistem\AmbilNomorUrut;
use App\Models\Keuangan\Pembayaran;

/**
 * Nomor kuitansi (alur 6, Kuitansi): `KW-<tahun>-<nomor urut lima digit>`. Tahun diambil dari saat pembayaran menjadi
 * Sah, dan nomor urut mulai lagi dari 00001 setiap tahun. Dipanggil di dalam transaksi yang mengesahkan pembayaran.
 */
class BeriNomorKuitansi
{
    public function __construct(private AmbilNomorUrut $nomorUrut) {}

    /**
     * Mengisi `nomor_kuitansi` dari `sah_pada` pembayaran, tanpa menyimpannya.
     */
    public function handle(Pembayaran $pembayaran): void
    {
        $tahun = ($pembayaran->sah_pada ?? now())->year;
        $nomor = $this->nomorUrut->handle("kuitansi:{$tahun}");

        $pembayaran->nomor_kuitansi = sprintf('KW-%d-%05d', $tahun, $nomor);
    }
}
