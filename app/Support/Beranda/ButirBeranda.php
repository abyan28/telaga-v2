<?php

namespace App\Support\Beranda;

/**
 * Satu butir pekerjaan di beranda panel staf (ui 7), misalnya "Email gagal" dengan jumlahnya dan tautan ke halamannya.
 */
final readonly class ButirBeranda
{
    /**
     * @param  string  $label  nama butir
     * @param  int|null  $jumlah  angka yang tampil besar, atau null jika butir tidak berupa hitungan
     * @param  string|null  $url  halaman tujuan saat butir diklik
     * @param  string|null  $keterangan  kalimat pendek di bawah label
     * @param  string|null  $nilai  teks yang tampil besar jika butir bukan hitungan, misalnya nominal rupiah
     */
    public function __construct(
        public string $label,
        public ?int $jumlah = null,
        public ?string $url = null,
        public ?string $keterangan = null,
        public ?string $nilai = null,
    ) {}
}
