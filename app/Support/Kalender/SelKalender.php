<?php

namespace App\Support\Kalender;

/**
 * Isi satu tanggal pada kalender bulanan (Task 14.19). `warna` menentukan gaya huruf atau angka: hadir, info (sakit,
 * izin, dan jenis ketidakhadiran), peringatan, bahaya, libur, belum, atau jumlah. `pita` berisi pita libur untuk tanggal itu.
 *
 * @phpstan-type Pita array{nama: string, mulai: bool, selesai: bool, pegawai: bool, tampil: bool}
 */
final readonly class SelKalender
{
    /**
     * @param  Pita|null  $pita
     */
    public function __construct(
        public string $label,
        public ?string $huruf = null,
        public ?string $warna = null,
        public bool $tanda = false,
        public ?array $pita = null,
        public bool $klik = true,
    ) {}

    /**
     * Sel kosong yang tidak dapat diklik.
     */
    public static function kosong(): self
    {
        return new self(label: '', klik: false);
    }
}
