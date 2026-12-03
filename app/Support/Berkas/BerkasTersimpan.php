<?php

namespace App\Support\Berkas;

use App\Enums\Sistem\JenisBerkas;

/**
 * Hasil penyimpanan satu berkas: lokasi di disk (acak), nama asli yang sudah dibersihkan, ukuran akhir, dan jenis isi.
 * Pemanggil menyimpannya di baris database.
 */
final readonly class BerkasTersimpan
{
    public function __construct(
        public JenisBerkas $jenis,
        public string $disk,
        public string $lokasi,
        public string $namaAsli,
        public int $ukuran,
        public string $jenisIsi,
    ) {}
}
