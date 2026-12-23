<?php

namespace App\Enums\Sistem;

/**
 * Enam peran bawaan (alur 1). Nilai enum sama dengan kolom `peran.kode`,
 * yang dipakai sistem untuk menemukan Admin dan Wali walaupun namanya diubah.
 */
enum PeranBawaan: string
{
    case Admin = 'admin';
    case Operator = 'operator';
    case KepalaRa = 'kepala_ra';
    case Bendahara = 'bendahara';
    case Guru = 'guru';
    case Wali = 'wali';

    /**
     * Nama awal peran yang tampil di aplikasi.
     */
    public function nama(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::Operator => 'Operator',
            self::KepalaRa => 'Kepala RA',
            self::Bendahara => 'Bendahara',
            self::Guru => 'Guru',
            self::Wali => 'Wali',
        };
    }

    /**
     * Admin dan Wali dikunci: tidak dapat dihapus, diubah namanya, atau diatur izinnya.
     */
    public function dikunci(): bool
    {
        return $this === self::Admin || $this === self::Wali;
    }

    /**
     * Isi awal izin peran ini, sesuai tabel Izin bawaan per peran di alur 1.
     * Admin selalu memegang semua izin dan Wali tidak memakai izin staf,
     * sehingga keduanya kosong di sini.
     *
     * @return list<Izin>
     */
    public function izinBawaan(): array
    {
        return match ($this) {
            self::Admin, self::Wali => [],
            self::Operator => [
                Izin::AkunWaliLihat,
                Izin::AkunWaliKelola,
                Izin::AkademikLihat,
                Izin::AkademikKelola,
                Izin::MuridLihat,
                Izin::MuridUbah,
                Izin::MuridImpor,
                Izin::MuridEkspor,
                Izin::PpdbLihat,
                Izin::PpdbPeriode,
                Izin::PpdbTerima,
                Izin::PpdbDaftarkan,
                Izin::PpdbPengunduranDiri,
                Izin::PpdbNis,
                Izin::PpdbPengecualianTunggakan,
                Izin::TagihanKeringanan,
                Izin::KeringananAjukan,
                Izin::AbsensiLihat,
                Izin::AbsensiKoreksi,
                Izin::AbsensiProsesIzin,
                Izin::AbsensiHariLibur,
                Izin::PengumumanKirim,
                Izin::RaporJadwal,
                Izin::RaporLihat,
                Izin::RaporAtur,
                Izin::RaporBukuInduk,
                Izin::PengukuranLihat,
                Izin::AbsensiPegawaiKoreksi,
                Izin::SuratLihat,
                Izin::SuratKelola,
                Izin::PegawaiKelola,
                Izin::SitusKelola,
                Izin::EksporDataLengkap,
            ],
            self::KepalaRa => [
                Izin::LogAktivitasLihat,
                Izin::AkunWaliLihat,
                Izin::AkademikLihat,
                Izin::MuridLihat,
                Izin::PpdbLihat,
                Izin::PpdbPengecualianTunggakan,
                Izin::TagihanLihat,
                Izin::TagihanKeringanan,
                Izin::KeringananSetujui,
                Izin::PembayaranLihat,
                Izin::KasLihat,
                Izin::TabunganLihat,
                Izin::LaporanKeuanganLihat,
                Izin::AbsensiLihat,
                Izin::PengumumanKirim,
                Izin::PengumumanTarik,
                Izin::RaporSetujui,
                Izin::RaporLihat,
                Izin::RaporAtur,
                Izin::RaporBukuInduk,
                Izin::PengukuranLihat,
                Izin::AbsensiPegawaiLihat,
                Izin::AbsensiPegawaiProsesPengajuan,
                Izin::SuratLihat,
                Izin::PegawaiKelola,
                Izin::EksporDataLengkap,
            ],
            self::Bendahara => [
                Izin::MuridLihat,
                Izin::PpdbLihat,
                Izin::PpdbPengecualianTunggakan,
                Izin::TagihanLihat,
                Izin::TagihanKelola,
                Izin::TagihanKeringanan,
                Izin::TagihanImporSaldoAwal,
                Izin::KeringananAjukan,
                Izin::PembayaranLihat,
                Izin::PembayaranCatat,
                Izin::PembayaranVerifikasi,
                Izin::PembayaranBatal,
                Izin::PembayaranPengembalian,
                Izin::KasLihat,
                Izin::KasAtur,
                Izin::KasCatat,
                Izin::KasBatal,
                Izin::TabunganLihat,
                Izin::TabunganPosting,
                Izin::TabunganTransaksi,
                Izin::TabunganPembagian,
                Izin::TabunganBatal,
                Izin::TabunganImporSaldoAwal,
                Izin::LaporanKeuanganLihat,
                Izin::EksporDataLengkap,
            ],
            self::Guru => [
                Izin::MuridLihatKelas,
                Izin::MuridUbahKelas,
                Izin::TabunganLihatKelas,
                Izin::TabunganSetorKelas,
                Izin::AbsensiCatatKelas,
                Izin::AbsensiProsesIzinKelas,
                Izin::PengumumanKirimKelas,
                Izin::RaporIsiKelas,
                Izin::PengukuranCatatKelas,
                Izin::EksporDataLengkap,
            ],
        };
    }
}
