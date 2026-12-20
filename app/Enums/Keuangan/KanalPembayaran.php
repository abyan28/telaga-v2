<?php

namespace App\Enums\Keuangan;

use App\Enums\Concerns\DenganPilihan;
use App\Enums\Contracts\PilihanIsian;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Keuangan\Pembayaran;

/**
 * Kanal pembayaran: dari mana pembayaran masuk. Diturunkan dari cara dan peran pencatat, tanpa kolom database
 * baru (Task 14.12, keputusan 170).
 */
enum KanalPembayaran: string implements PilihanIsian
{
    use DenganPilihan;

    case Wali = 'wali';
    case Bendahara = 'bendahara';
    case Operator = 'operator';
    case Admin = 'admin';
    case Tabungan = 'tabungan';
    case SaldoAwal = 'saldo_awal';

    /** Urutan peran pencatat bila seseorang memegang lebih dari satu peran. */
    private const URUTAN_PERAN = [PeranBawaan::Bendahara, PeranBawaan::Operator, PeranBawaan::Admin];

    /**
     * Nama yang tampil di halaman.
     */
    public function label(): string
    {
        return match ($this) {
            self::Wali => 'Wali',
            self::Bendahara => 'Bendahara',
            self::Operator => 'Operator',
            self::Admin => 'Admin',
            self::Tabungan => 'Tabungan',
            self::SaldoAwal => 'Saldo Awal',
        };
    }

    /**
     * Warna lencana di tabel.
     */
    public function warna(): string
    {
        return match ($this) {
            self::Wali => 'info',
            self::Bendahara => 'success',
            self::Operator, self::Admin => 'primary',
            self::Tabungan => 'warning',
            self::SaldoAwal => 'gray',
        };
    }

    /**
     * Kanal sebuah pembayaran. Peran pencatat dibaca dari relasi yang sudah dimuat (`dicatatOleh.peran`), sehingga
     * tabel tidak melakukan kueri per baris. Pencatat tanpa ketiga peran itu dianggap Bendahara.
     */
    public static function dari(Pembayaran $pembayaran): self
    {
        $kode = $pembayaran->dicatatOleh?->peran->pluck('kode')->filter()->all() ?? [];

        return match ($pembayaran->cara) {
            CaraPembayaran::UnggahWali => self::Wali,
            CaraPembayaran::DariTabungan => self::Tabungan,
            CaraPembayaran::SaldoAwal => self::SaldoAwal,
            CaraPembayaran::DicatatBendahara => self::from(
                collect(self::URUTAN_PERAN)
                    ->first(fn (PeranBawaan $peran): bool => in_array($peran, $kode, true), PeranBawaan::Bendahara)
                    ->value,
            ),
        };
    }

    /**
     * Ekspresi SQL yang menghasilkan nilai kanal tiap baris `pembayaran`, untuk urut dan saring tanpa memuat baris.
     */
    public static function rumusSql(): string
    {
        $peran = fn (PeranBawaan $p): string => "EXISTS (SELECT 1 FROM akun_peran JOIN peran ON peran.id = akun_peran.peran_id WHERE akun_peran.akun_id = pembayaran.dicatat_oleh_id AND peran.kode = '{$p->value}')";

        return "(CASE pembayaran.cara WHEN 'unggah_wali' THEN 'wali' WHEN 'dari_tabungan' THEN 'tabungan' WHEN 'saldo_awal' THEN 'saldo_awal' "
            .'ELSE (CASE WHEN '.$peran(PeranBawaan::Bendahara)." THEN 'bendahara' WHEN ".$peran(PeranBawaan::Operator)." THEN 'operator' WHEN ".$peran(PeranBawaan::Admin)." THEN 'admin' ELSE 'bendahara' END) END)";
    }
}
