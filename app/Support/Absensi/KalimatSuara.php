<?php

namespace App\Support\Absensi;

use App\Enums\Kesiswaan\JenisKelamin;
use App\Models\Sistem\Pegawai;
use Carbon\CarbonInterface;

/**
 * Kalimat yang diucapkan layar absen kartu (alur 10, Suara). Disusun di server agar teksnya sama dengan yang tampil
 * di layar. Sapaan Pak atau Bu mengikuti jenis kelamin, gelar tidak dibacakan, dan salam mengikuti jam server.
 */
class KalimatSuara
{
    /**
     * Sapaan dan nama panggilan, misalnya "Bu Siti". Tanpa jenis kelamin hanya nama panggilannya.
     */
    public static function sebut(Pegawai $pegawai): string
    {
        $panggilan = trim(explode(' ', trim($pegawai->nama))[0]);
        $sapaan = match ($pegawai->jenis_kelamin) {
            JenisKelamin::LakiLaki => 'Pak',
            JenisKelamin::Perempuan => 'Bu',
            default => '',
        };

        return trim("{$sapaan} {$panggilan}");
    }

    /**
     * Salam menurut jam: pagi, siang, sore, atau malam.
     */
    public static function salam(CarbonInterface $waktu): string
    {
        return match (true) {
            $waktu->hour < 11 => 'Selamat pagi',
            $waktu->hour < 15 => 'Selamat siang',
            $waktu->hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };
    }

    /**
     * Kalimat setelah Masuk berhasil. `$terlambat` adalah menit keterlambatan, atau 0 bila tepat waktu.
     */
    public static function masuk(Pegawai $pegawai, CarbonInterface $waktu, int $terlambat): string
    {
        $kalimat = self::salam($waktu).', '.self::sebut($pegawai).'. Absen masuk berhasil.';

        return $terlambat > 0 ? "{$kalimat} Anda terlambat {$terlambat} menit." : $kalimat;
    }

    /**
     * Kalimat setelah Pulang berhasil.
     */
    public static function pulang(Pegawai $pegawai): string
    {
        return 'Terima kasih, '.self::sebut($pegawai).'. Absen pulang berhasil. Hati-hati di jalan.';
    }

    /**
     * Kalimat penolakan. Nama hanya disebut bila kartunya dikenal (`$pegawai` tidak kosong).
     */
    public static function tolak(string $ringkasan, ?Pegawai $pegawai = null): string
    {
        return $pegawai === null ? "Maaf, {$ringkasan}" : 'Maaf '.self::sebut($pegawai).", {$ringkasan}";
    }

    /**
     * Kalimat saat mode pendaftaran dimulai.
     */
    public static function mulaiPendaftaran(Pegawai $pegawai): string
    {
        return 'Mode pendaftaran kartu. Tempelkan kartu '.self::sebut($pegawai).'.';
    }

    /**
     * Kalimat setelah kartu berhasil didaftarkan.
     */
    public static function kartuTerdaftar(Pegawai $pegawai): string
    {
        return 'Kartu '.self::sebut($pegawai).' berhasil didaftarkan.';
    }
}
