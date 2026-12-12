<?php

namespace App\Actions\Ppdb;

use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Syarat usia PPDB dan usulan tingkat tujuan (alur 4 dan 5). Usia dihitung per 30 Juni tahun awal tahun ajaran tujuan.
 * Termuda genap 4 tahun pada tanggal itu, dan tertua lahir paling awal 1 Juni enam tahun sebelumnya.
 */
class SyaratUsiaPpdb
{
    /** Umur paling muda, dalam tahun. */
    public const USIA_MIN = 4;

    /** Umur genap paling tua, dalam tahun, dengan kelonggaran sampai lahir 1 Juni. */
    public const USIA_MAX = 6;

    /**
     * Tanggal acuan usia: 30 Juni tahun awal tahun ajaran tujuan.
     */
    public static function tanggalAcuan(TahunAjaran $tahun): Carbon
    {
        return Carbon::create($tahun->tanggal_mulai->year, 6, 30)->startOfDay();
    }

    /**
     * Tanggal lahir paling awal dan paling akhir yang memenuhi syarat.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function rentangLahir(TahunAjaran $tahun): array
    {
        $acuan = self::tanggalAcuan($tahun);

        return [Carbon::create($acuan->year - self::USIA_MAX, 6, 1)->startOfDay(), $acuan->copy()->subYears(self::USIA_MIN)];
    }

    /**
     * Apakah anak yang lahir pada tanggal itu memenuhi syarat usia.
     */
    public static function memenuhi(CarbonInterface $lahir, TahunAjaran $tahun): bool
    {
        [$awal, $akhir] = self::rentangLahir($tahun);

        return $lahir->betweenIncluded($awal, $akhir);
    }

    /**
     * Kalimat syarat usia untuk pesan dan halaman, misalnya "lahir 1 Juni 2021 sampai 30 Juni 2023".
     */
    public static function kalimat(TahunAjaran $tahun): string
    {
        [$awal, $akhir] = self::rentangLahir($tahun);

        return 'Anak yang dapat mendaftar lahir '.$awal->translatedFormat('j F Y').' sampai '.$akhir->translatedFormat('j F Y')
            .', sehingga sudah genap '.self::USIA_MIN.' tahun pada '.self::tanggalAcuan($tahun)->translatedFormat('j F Y').'.';
    }

    /**
     * Peringatan (bukan penolakan) saat anak ditempatkan di atas tingkat pertama padahal belum genap 6 tahun pada 30 Juni
     * saat lulus. Operator tetap bebas memilih tingkat.
     */
    public static function peringatanTingkat(Tingkat $tingkat, ?CarbonInterface $lahir, TahunAjaran $tahun): ?string
    {
        if ($lahir === null || $tingkat->is(Tingkat::query()->orderBy('urutan')->first())) {
            return null;
        }

        if ($lahir->lessThanOrEqualTo(self::batasKelompokB($tahun))) {
            return null;
        }

        $lulus = self::tanggalAcuan($tahun)->addYear();

        return "Anak belum genap 6 tahun saat lulus dari {$tingkat->nama} ({$lulus->translatedFormat('j F Y')}). Tingkat tetap dapat dipakai jika ada alasan khusus.";
    }

    /**
     * Usia anak dalam bulan genap pada tanggal acuan.
     */
    public static function usiaBulan(CarbonInterface $lahir, TahunAjaran $tahun): int
    {
        return (int) floor($lahir->diffInMonths(self::tanggalAcuan($tahun)));
    }

    /**
     * Tingkat tujuan yang diusulkan: genap 5 tahun pada 30 Juni masuk tingkat kedua (Kelompok B), sehingga genap 6 tahun
     * saat lulus. Selebihnya, dan tanggal lahir kosong, diusulkan tingkat pertama.
     */
    public static function usulanTingkat(?CarbonInterface $lahir, TahunAjaran $tahun): Tingkat
    {
        $tingkat = Tingkat::query()->orderBy('urutan')->get();
        $pertama = $tingkat->firstOrFail();

        if ($lahir === null || $lahir->greaterThan(self::batasKelompokB($tahun))) {
            return $pertama;
        }

        return $tingkat->get(1) ?? $pertama;
    }

    /**
     * Tanggal lahir paling akhir untuk Kelompok B: genap 6 tahun pada 30 Juni saat lulus.
     */
    private static function batasKelompokB(TahunAjaran $tahun): Carbon
    {
        return self::tanggalAcuan($tahun)->addYear()->subYears(self::USIA_MAX);
    }
}
