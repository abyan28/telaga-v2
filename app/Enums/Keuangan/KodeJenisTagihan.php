<?php

namespace App\Enums\Keuangan;

/**
 * Kode tujuh jenis tagihan bawaan yang dipakai alur otomatis (alur 6, db jenis_tagihan).
 * Jenis buatan Bendahara tidak punya kode.
 */
enum KodeJenisTagihan: string
{
    case BiayaPendaftaran = 'biaya_pendaftaran';
    case UangPangkal = 'uang_pangkal';
    case BajuSeragam = 'baju_seragam';
    case MutuPendidikan = 'mutu_pendidikan';
    case DaftarUlang = 'daftar_ulang';
    case Spp = 'spp';
    case BiayaKegiatan = 'biaya_kegiatan';

    /**
     * Isi awal jenis ini: nama, sifat, nominal bawaan, dan boleh dicicil (tabel jenis bawaan alur 6).
     *
     * @return array{nama: string, sifat: SifatTagihan, nominal_bawaan: int|null, boleh_dicicil: bool}
     */
    public function bawaan(): array
    {
        return match ($this) {
            self::BiayaPendaftaran => ['nama' => 'Biaya Pendaftaran', 'sifat' => SifatTagihan::Sekali, 'nominal_bawaan' => 100_000, 'boleh_dicicil' => false],
            self::UangPangkal => ['nama' => 'Uang Pangkal', 'sifat' => SifatTagihan::Sekali, 'nominal_bawaan' => 1_300_000, 'boleh_dicicil' => true],
            self::BajuSeragam => ['nama' => 'Baju Seragam 4 Stel', 'sifat' => SifatTagihan::Sekali, 'nominal_bawaan' => 850_000, 'boleh_dicicil' => true],
            self::MutuPendidikan => ['nama' => 'Mutu Pendidikan', 'sifat' => SifatTagihan::Sekali, 'nominal_bawaan' => 840_000, 'boleh_dicicil' => true],
            self::DaftarUlang => ['nama' => 'Daftar Ulang', 'sifat' => SifatTagihan::Sekali, 'nominal_bawaan' => 800_000, 'boleh_dicicil' => false],
            self::Spp => ['nama' => 'SPP', 'sifat' => SifatTagihan::Bulanan, 'nominal_bawaan' => 160_000, 'boleh_dicicil' => false],
            self::BiayaKegiatan => ['nama' => 'Biaya Kegiatan', 'sifat' => SifatTagihan::Sekali, 'nominal_bawaan' => null, 'boleh_dicicil' => false],
        };
    }

    /**
     * Jenis yang tagihannya dibuat alur PPDB beserta pendaftarannya, sehingga tidak ditagih dari halaman tagihan.
     */
    public function dariPpdb(): bool
    {
        return in_array($this, [self::BiayaPendaftaran, self::UangPangkal, self::BajuSeragam, self::MutuPendidikan], true);
    }
}
