<?php

namespace App\Support\Peta;

use App\Enums\Kesiswaan\JarakKeSekolah;
use App\Enums\Kesiswaan\WaktuTempuh;

/**
 * Hasil perhitungan jarak dan waktu tempuh rumah ke sekolah: usulan rentang EMIS jika berhasil, atau pesan untuk
 * pengguna jika tidak. Tidak memuat koordinat.
 */
final readonly class HasilJarak
{
    private function __construct(
        public ?JarakKeSekolah $jarak,
        public ?WaktuTempuh $waktu,
        public ?string $pesan,
    ) {}

    /**
     * Usulan yang berhasil dihitung.
     */
    public static function berhasil(JarakKeSekolah $jarak, WaktuTempuh $waktu): self
    {
        return new self($jarak, $waktu, null);
    }

    /**
     * Perhitungan yang tidak dapat dilakukan, dengan pesan untuk pengguna.
     */
    public static function gagal(string $pesan): self
    {
        return new self(null, null, $pesan);
    }

    /**
     * Apakah usulan berhasil dihitung.
     */
    public function berhasilDihitung(): bool
    {
        return $this->jarak !== null && $this->waktu !== null;
    }
}
