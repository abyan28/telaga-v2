<?php

namespace App\Support\Impor;

/**
 * Membaca berkas template impor murid yang sudah diisi (spec 2.5) lewat pembaca bersama PembacaExcel. Kolom Nama
 * Lengkap, Jenis Kelamin, dan Kelas harus ada. Baris contoh dilewati.
 */
class PembacaMurid extends PembacaExcel
{
    /**
     * Membaca isi berkas di `$jalur`. Kunci nilai mengikuti KolomImporMurid.
     *
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     *
     * @throws BerkasImporTidakSah
     */
    public function baca(string $jalur): array
    {
        $kolom = [];

        foreach (KolomImporMurid::semua() as $satu) {
            $kolom[$satu['judul']] = $satu['kunci'];
        }

        return $this->bacaLembar(
            $jalur,
            TemplateMurid::LEMBAR_DATA,
            $kolom,
            ['nama_lengkap' => 'Nama Lengkap', 'jenis_kelamin' => 'Jenis Kelamin', KolomImporMurid::KELAS => 'Kelas'],
            fn (array $nilai): bool => ($nilai['nama_lengkap'] ?? null) === TemplateMurid::NAMA_CONTOH,
            'template impor murid',
        );
    }
}
