<?php

namespace Database\Seeders;

use App\Models\PengaturanSistem;
use App\Models\ProfilSekolah;
use Illuminate\Database\Seeder;

/**
 * Kunci pengaturan awal (data-dictionary.md §1). Hanya menambah kunci yang belum ada;
 * nilai yang sudah diubah admin tidak ditimpa.
 */
class PengaturanSeeder extends Seeder
{
    /**
     * @return array<string, array{0: string, 1: string|null, 2: string}> kunci => [tipe, nilai, deskripsi]
     */
    public static function bawaan(): array
    {
        return [
            'spp_nominal_bawaan' => ['desimal', '250000', 'Nominal SPP bawaan per bulan (rupiah)'],
            'persen_ditahan' => ['desimal', '30', 'Persentase denda dari total daftar ulang saat pengunduran diri'],
            'spp_tanggal_terbit' => ['integer', '1', 'Tanggal terbit tagihan SPP tiap bulan (1-28)'],
            'otp_ttl_menit' => ['integer', '10', 'Masa berlaku OTP (menit)'],
            'otp_maks_percobaan' => ['integer', '5', 'Percobaan maksimum per kode OTP'],
            'otp_jeda_kirim_ulang_detik' => ['integer', '60', 'Jeda sebelum meminta kode baru (detik)'],
            'otp_reset_maks_per_jam' => ['integer', '5', 'Permintaan OTP/reset maksimum per email per jam'],
            'undangan_ttl_jam' => ['integer', '48', 'Masa berlaku undangan akun staf (jam)'],
            'reset_token_ttl_menit' => ['integer', '30', 'Masa berlaku token reset kata sandi (menit)'],
            'login_maks_gagal' => ['integer', '5', 'Percobaan login gagal maksimum per akun+IP per 5 menit'],
            'sesi_idle_menit' => ['integer', '120', 'Sesi idle sebelum kedaluwarsa (menit)'],
            'unggah_maks_dokumen_mb' => ['integer', '5', 'Batas ukuran dokumen (PDF/JPG/PNG) dalam MB'],
            'unggah_maks_gambar_mb' => ['integer', '2', 'Batas ukuran gambar (JPG/PNG/WebP) dalam MB'],
            'zona_waktu' => ['string', 'Asia/Jakarta', 'Zona waktu operasi (informasi; nilai efektif di config/app.php)'],
            'sekolah_latitude' => ['desimal', null, 'Latitude sekolah untuk absensi pegawai'],
            'sekolah_longitude' => ['desimal', null, 'Longitude sekolah untuk absensi pegawai'],
            'absensi_radius_meter' => ['integer', '10', 'Radius absensi pegawai dari titik sekolah (meter)'],
            'absensi_jam_masuk' => ['string', '07:00', 'Jam masuk resmi pegawai (WIB)'],
            'absensi_hari_kerja' => ['string', 'senin,selasa,rabu,kamis,jumat', 'Hari kerja pegawai'],
            'ppdb_dibuka' => ['boolean', '0', 'Status PPDB dibuka'],
            'ta_target_ppdb' => ['integer', null, 'Tahun ajaran target PPDB (id)'],
            'kuota_pendaftaran' => ['integer', null, 'Kuota penerimaan PPDB'],
            'nsm_sekolah' => ['string', null, 'NSM sekolah (12 digit) untuk membentuk NIS'],
            'bank_sekolah' => ['string', null, 'Bank rekening tujuan sekolah'],
            'rekening_sekolah' => ['string', null, 'Nomor rekening sekolah'],
            'atas_nama_rekening' => ['string', null, 'Atas nama rekening sekolah'],
        ];
    }

    public function run(): void
    {
        foreach (self::bawaan() as $kunci => [$tipe, $nilai, $deskripsi]) {
            PengaturanSistem::query()->firstOrCreate(
                ['kunci' => $kunci],
                ['tipe' => $tipe, 'nilai' => $nilai, 'deskripsi' => $deskripsi],
            );
        }

        if (ProfilSekolah::query()->doesntExist()) {
            ProfilSekolah::query()->create(['nama_sekolah' => 'RA Al Kautsar']);
        }
    }
}
