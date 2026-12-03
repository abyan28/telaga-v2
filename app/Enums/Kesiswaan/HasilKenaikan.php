<?php

namespace App\Enums\Kesiswaan;

/**
 * Hasil alat kenaikan kelas untuk satu murid (alur 4): naik ke tingkat berikutnya, tinggal kelas di tingkat akhir,
 * atau lulus dari tingkat akhir.
 */
enum HasilKenaikan: string
{
    case Naik = 'naik';
    case TinggalKelas = 'tinggal_kelas';
    case Lulus = 'lulus';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Naik => 'Naik',
            self::TinggalKelas => 'Tinggal kelas',
            self::Lulus => 'Lulus',
        };
    }

    /**
     * Hasil ini menempatkan murid di kelas tahun tujuan (naik dan tinggal kelas), sehingga kelas tujuan wajib.
     */
    public function butuhKelas(): bool
    {
        return $this !== self::Lulus;
    }
}
