<?php

namespace App\Support\Impor;

/**
 * Membaca berkas template impor saldo awal tabungan yang sudah diisi (spec 3.8). Kolom Murid dan Saldo Awal harus
 * ada. Baris yang saldonya kosong atau 0 dilewati, karena template sudah berisi semua murid.
 */
class PembacaSaldoTabungan extends PembacaExcel
{
    /**
     * Membaca isi berkas di `$jalur`. Kunci nilai mengikuti TemplateSaldoTabungan::KOLOM.
     *
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     *
     * @throws BerkasImporTidakSah
     */
    public function baca(string $jalur): array
    {
        return $this->bacaLembar(
            $jalur,
            TemplateSaldoTabungan::LEMBAR_DATA,
            TemplateSaldoTabungan::KOLOM,
            ['murid' => 'Murid', 'saldo' => 'Saldo Awal'],
            fn (array $nilai): bool => in_array($nilai['saldo'] ?? null, [null, '0', '-'], true),
            'template impor saldo awal tabungan',
        );
    }
}
