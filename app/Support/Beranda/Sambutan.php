<?php

namespace App\Support\Beranda;

use Carbon\CarbonInterface;

/**
 * Salam kartu sambutan di beranda panel staf dan portal wali: pagi, siang, sore, atau malam menurut jam di zona waktu aplikasi.
 * Aturan jamnya hanya ada di sini; tampilan memakainya juga untuk jam yang berdetak di peramban.
 */
class Sambutan
{
    /**
     * Daftar waktu beserta jam mulainya (0 sampai 23), ikon Lucide, salam, dan pesan pendamping.
     * Malam mulai 18.00 dan berlanjut hingga sebelum 04.00 hari berikutnya.
     *
     * @var array<string, array{mulai: int, ikon: string, salam: string, pesan: string}>
     */
    public const WAKTU = [
        'pagi' => ['mulai' => 4, 'ikon' => 'lucide-sunrise', 'salam' => 'Selamat pagi', 'pesan' => 'Semoga hari Anda menyenangkan. Berikut pekerjaan yang menunggu hari ini.'],
        'siang' => ['mulai' => 11, 'ikon' => 'lucide-sun', 'salam' => 'Selamat siang', 'pesan' => 'Tetap semangat. Berikut pekerjaan yang masih menunggu.'],
        'sore' => ['mulai' => 15, 'ikon' => 'lucide-sunset', 'salam' => 'Selamat sore', 'pesan' => 'Hari hampir usai. Periksa pekerjaan yang belum selesai.'],
        'malam' => ['mulai' => 18, 'ikon' => 'lucide-moon-star', 'salam' => 'Selamat malam', 'pesan' => 'Terima kasih atas kerja keras hari ini. Berikut ringkasannya.'],
    ];

    /**
     * Kunci waktu (pagi, siang, sore, malam) untuk jam tertentu.
     */
    public static function kunciUntukJam(int $jam): string
    {
        $kunci = 'malam';

        foreach (self::WAKTU as $nama => $waktu) {
            if ($jam >= $waktu['mulai']) {
                $kunci = $nama;
            }
        }

        return $kunci;
    }

    /**
     * Kunci waktu untuk saat tertentu.
     */
    public static function kunciUntuk(CarbonInterface $saat): string
    {
        return self::kunciUntukJam((int) $saat->format('G'));
    }
}
