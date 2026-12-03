<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Jenis baris buku besar kas (db transaksi_kas).
 */
enum JenisTransaksiKas: string implements PilihanIsian
{
    use DenganPilihan;

    case Masuk = 'masuk';
    case Keluar = 'keluar';
    case TitipanMasuk = 'titipan_masuk';
    case TitipanKeluar = 'titipan_keluar';
    case Pindah = 'pindah';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Masuk => 'Uang masuk',
            self::Keluar => 'Uang keluar',
            self::TitipanMasuk => 'Titipan masuk',
            self::TitipanKeluar => 'Titipan keluar',
            self::Pindah => 'Pindah dana',
        };
    }

    /**
     * Arah kategori yang wajib dipakai jenis ini, atau null jika jenis ini tanpa kategori.
     */
    public function arahKategori(): ?ArahKategori
    {
        return match ($this) {
            self::Masuk => ArahKategori::Masuk,
            self::Keluar => ArahKategori::Keluar,
            default => null,
        };
    }

    /**
     * Tanda baris asal bagi akun utamanya (`akun_kas_id`): 1 menambah saldo, -1 mengurangi.
     */
    public function tanda(): int
    {
        return match ($this) {
            self::Masuk, self::TitipanMasuk => 1,
            self::Keluar, self::TitipanKeluar, self::Pindah => -1,
        };
    }
}
