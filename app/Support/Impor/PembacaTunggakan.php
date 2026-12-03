<?php

namespace App\Support\Impor;

/**
 * Membaca berkas template impor tunggakan yang sudah diisi (spec 3.8). Kolom Murid, Jenis Tagihan, dan Sisa Tagihan
 * harus ada. Baris contoh dilewati.
 */
class PembacaTunggakan extends PembacaExcel
{
    /**
     * Membaca isi berkas di `$jalur`. Kunci nilai mengikuti TemplateTunggakan::KOLOM.
     *
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     *
     * @throws BerkasImporTidakSah
     */
    public function baca(string $jalur): array
    {
        return $this->bacaLembar(
            $jalur,
            TemplateTunggakan::LEMBAR_DATA,
            TemplateTunggakan::KOLOM,
            ['murid' => 'Murid', 'jenis' => 'Jenis Tagihan', 'sisa' => 'Sisa Tagihan'],
            fn (array $nilai): bool => str_starts_with((string) ($nilai['murid'] ?? ''), TemplateTunggakan::AWALAN_CONTOH),
            'template impor tunggakan',
        );
    }
}
