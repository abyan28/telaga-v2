<?php

namespace App\Enums\Ppdb;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;

/**
 * Status pendaftaran PPDB (alur 5, Status pendaftaran). Setiap perubahan dicatat di riwayat_pendaftaran.
 */
enum StatusPendaftaran: string implements PilihanIsian
{
    use DenganPilihan;

    case Draf = 'draf';
    case Dikirim = 'dikirim';
    case PerluPerbaikan = 'perlu_perbaikan';
    case DaftarTunggu = 'daftar_tunggu';
    case Diterima = 'diterima';
    case Ditolak = 'ditolak';
    case Dibatalkan = 'dibatalkan';

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Draf => 'Draf',
            self::Dikirim => 'Dikirim',
            self::PerluPerbaikan => 'Perlu perbaikan',
            self::DaftarTunggu => 'Daftar tunggu',
            self::Diterima => 'Diterima',
            self::Ditolak => 'Ditolak',
            self::Dibatalkan => 'Dibatalkan',
        };
    }

    /**
     * Warna label status di tabel.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Draf => 'gray',
            self::Dikirim => 'info',
            self::PerluPerbaikan, self::DaftarTunggu => 'warning',
            self::Diterima => 'success',
            self::Ditolak, self::Dibatalkan => 'danger',
        };
    }

    /**
     * Status yang sudah ditagih biaya pendaftaran dan menahan kursi (alur 5, Kuota dan daftar tunggu).
     * Pendaftaran peralihan juga menahan kursi selama masih Draf (lihat Pendaftaran::scopeMenahanKursi).
     *
     * @return list<self>
     */
    public static function menahanKursi(): array
    {
        return [self::Dikirim, self::PerluPerbaikan, self::Diterima];
    }

    /**
     * Status yang belum mendapat keputusan akhir, untuk kartu Pendaftaran PPDB di Beranda wali (spec 4.6).
     *
     * @return list<self>
     */
    public static function belumSelesai(): array
    {
        return [self::Draf, self::Dikirim, self::PerluPerbaikan, self::DaftarTunggu];
    }
}
