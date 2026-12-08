<?php

namespace App\Enums\Beranda;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use App\Support\Grafik\Staf\GrafikArusKas;
use App\Support\Grafik\Staf\GrafikKehadiran;
use App\Support\Grafik\Staf\GrafikKelengkapanEmis;
use App\Support\Grafik\Staf\GrafikKemajuanRapor;
use App\Support\Grafik\Staf\GrafikMurid;
use App\Support\Grafik\Staf\GrafikPpdbPeriode;
use App\Support\Grafik\Staf\GrafikPpdbTahunan;
use App\Support\Grafik\Staf\GrafikSaldoKas;
use App\Support\Grafik\Staf\GrafikTunggakan;
use App\Support\Grafik\Staf\GrafikUangKas;
use App\Support\Grafik\Staf\PenyusunGrafik;

/**
 * Kartu grafik beranda panel staf (ui 7, Grafik beranda). Kartu tampil jika akun memegang salah satu peran pemirsanya
 * dan izin datanya, diperiksa di server setiap kali kartu dimuat. Urutan kasus adalah urutan tampil.
 */
enum JenisGrafik: string
{
    case Murid = 'murid';
    case KelengkapanEmis = 'kelengkapan-emis';
    case Kehadiran = 'kehadiran';
    case KemajuanRapor = 'kemajuan-rapor';
    case ArusKas = 'arus-kas';
    case SaldoKas = 'saldo-kas';
    case UangKas = 'uang-kas';
    case Tunggakan = 'tunggakan';
    case PpdbTahunan = 'ppdb-tahunan';
    case PpdbPeriode = 'ppdb-periode';

    /**
     * Judul kartu.
     */
    public function judul(): string
    {
        return match ($this) {
            self::Murid => 'Murid per Tahun Ajaran',
            self::KelengkapanEmis => 'Kelengkapan Data EMIS',
            self::Kehadiran => 'Kehadiran Murid',
            self::KemajuanRapor => 'Kemajuan Pengisian Rapor',
            self::ArusKas => 'Pemasukan dan Pengeluaran',
            self::SaldoKas => 'Saldo Akun Kas',
            self::UangKas => 'Uang Sekolah dan Titipan Tabungan',
            self::Tunggakan => 'Tunggakan per Bulan Tagihan',
            self::PpdbTahunan => 'Pendaftar PPDB per Tahun Ajaran',
            self::PpdbPeriode => 'Rincian Pendaftar PPDB',
        };
    }

    /**
     * Ikon Lucide di kepala kartu.
     */
    public function ikon(): string
    {
        return match ($this) {
            self::Murid => 'lucide-users',
            self::KelengkapanEmis => 'lucide-clipboard-check',
            self::Kehadiran => 'lucide-calendar-check',
            self::KemajuanRapor => 'lucide-notebook-pen',
            self::ArusKas => 'lucide-arrow-left-right',
            self::SaldoKas => 'lucide-landmark',
            self::UangKas => 'lucide-piggy-bank',
            self::Tunggakan => 'lucide-circle-alert',
            self::PpdbTahunan => 'lucide-trending-up',
            self::PpdbPeriode => 'lucide-clipboard-list',
        };
    }

    /**
     * Peran bawaan yang melihat kartu ini di berandanya (tabel ui 7).
     *
     * @return list<PeranBawaan>
     */
    public function peran(): array
    {
        return match ($this) {
            self::Murid, self::PpdbTahunan, self::PpdbPeriode => [PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa],
            self::KelengkapanEmis => [PeranBawaan::Admin, PeranBawaan::Operator],
            self::Kehadiran => [PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru],
            self::KemajuanRapor => [PeranBawaan::Guru, PeranBawaan::KepalaRa],
            self::ArusKas, self::SaldoKas, self::UangKas, self::Tunggakan => [PeranBawaan::Admin, PeranBawaan::Bendahara, PeranBawaan::KepalaRa],
        };
    }

    /**
     * Apakah akun memegang izin data kartu ini.
     */
    public function berizin(Akun $akun): bool
    {
        return match ($this) {
            self::Murid => $akun->punyaIzin(Izin::MuridLihat),
            self::KelengkapanEmis => $akun->punyaIzin(Izin::MuridUbah),
            self::KemajuanRapor => $akun->punyaIzin(Izin::RaporLihat) || $akun->punyaIzin(Izin::RaporIsiKelas),
            self::Kehadiran => $akun->punyaIzin(Izin::AbsensiLihat) || $akun->punyaIzin(Izin::AbsensiKoreksi) || $akun->punyaIzin(Izin::AbsensiCatatKelas),
            self::ArusKas, self::SaldoKas, self::UangKas, self::Tunggakan => $akun->punyaIzin(Izin::LaporanKeuanganLihat),
            self::PpdbTahunan, self::PpdbPeriode => $akun->punyaIzin(Izin::PpdbLihat),
        };
    }

    /**
     * Apakah kartu ini tampil untuk akun tersebut.
     */
    public function tampilUntuk(Akun $akun): bool
    {
        $perannya = $akun->peran->map(fn (Peran $peran) => $peran->kode)->all();

        foreach ($this->peran() as $peran) {
            if (in_array($peran, $perannya, true)) {
                return $this->berizin($akun);
            }
        }

        return false;
    }

    /**
     * Kartu yang tampil di beranda akun itu, berurutan.
     *
     * @return list<self>
     */
    public static function untuk(Akun $akun): array
    {
        return array_values(array_filter(self::cases(), fn (self $jenis): bool => $jenis->tampilUntuk($akun)));
    }

    /**
     * Kartu yang memakai lebar penuh beranda.
     */
    public function lebarPenuh(): bool
    {
        return $this === self::PpdbPeriode;
    }

    /**
     * Penyusun data kartu ini.
     */
    public function penyusun(): PenyusunGrafik
    {
        return app(match ($this) {
            self::Murid => GrafikMurid::class,
            self::KelengkapanEmis => GrafikKelengkapanEmis::class,
            self::Kehadiran => GrafikKehadiran::class,
            self::KemajuanRapor => GrafikKemajuanRapor::class,
            self::ArusKas => GrafikArusKas::class,
            self::SaldoKas => GrafikSaldoKas::class,
            self::UangKas => GrafikUangKas::class,
            self::Tunggakan => GrafikTunggakan::class,
            self::PpdbTahunan => GrafikPpdbTahunan::class,
            self::PpdbPeriode => GrafikPpdbPeriode::class,
        });
    }
}
