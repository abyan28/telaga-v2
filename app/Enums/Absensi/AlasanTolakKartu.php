<?php

namespace App\Enums\Absensi;

/**
 * Alasan layar absen kartu menolak sebuah tap (alur 10, Penolakan). Tidak ada data yang berubah pada penolakan.
 */
enum AlasanTolakKartu: string
{
    case KartuTidakDikenal = 'kartu_tidak_dikenal';
    case TidakWajibAbsen = 'tidak_wajib_absen';
    case BukanHariKerja = 'bukan_hari_kerja';
    case TidakHadirKeterangan = 'tidak_hadir_keterangan';
    case SudahMasuk = 'sudah_masuk';
    case SudahPulang = 'sudah_pulang';
    case TerlaluBanyakTap = 'terlalu_banyak_tap';
    case NomorGanda = 'nomor_ganda';
    case PendaftaranGagal = 'pendaftaran_gagal';

    /**
     * Penolakan yang terjadi pada mode pendaftaran kartu, bukan saat absen. Layar menyebutnya "Pendaftaran gagal".
     */
    public function saatPendaftaran(): bool
    {
        return in_array($this, [self::NomorGanda, self::PendaftaranGagal], true);
    }
}
