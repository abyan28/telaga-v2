<?php

namespace App\Actions\Ppdb;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Syarat usia PPDB dan usulan tingkat tujuan (alur 4 dan 5). Usia dihitung per 1 Juli tahun awal tahun ajaran tujuan.
 * Anak harus berumur genap 4, 5, atau 6 tahun pada tanggal itu, yaitu 4 tahun 0 bulan sampai 6 tahun 11 bulan.
 */
class SyaratUsiaPpdb
{
    /** Umur paling muda, dalam tahun. */
    public const USIA_MIN = 4;

    /** Umur genap paling tua, dalam tahun. Anak yang sudah 7 tahun ditolak. */
    public const USIA_MAX = 6;

    /**
     * Tanggal acuan usia: 1 Juli tahun awal tahun ajaran tujuan.
     */
    public static function tanggalAcuan(TahunAjaran $tahun): Carbon
    {
        return Carbon::create($tahun->tanggal_mulai->year, 7, 1)->startOfDay();
    }

    /**
     * Tanggal lahir paling awal dan paling akhir yang memenuhi syarat.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function rentangLahir(TahunAjaran $tahun): array
    {
        $acuan = self::tanggalAcuan($tahun);

        return [$acuan->copy()->subYears(self::USIA_MAX + 1)->addDay(), $acuan->copy()->subYears(self::USIA_MIN)];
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
     * Kalimat syarat usia untuk pesan dan halaman, misalnya "lahir 2 Juli 2020 sampai 1 Juli 2023".
     */
    public static function kalimat(TahunAjaran $tahun): string
    {
        [$awal, $akhir] = self::rentangLahir($tahun);

        return 'Usia anak harus 4 sampai 6 tahun pada '.self::tanggalAcuan($tahun)->translatedFormat('j F Y')
            .', yaitu lahir '.$awal->translatedFormat('j F Y').' sampai '.$akhir->translatedFormat('j F Y').'.';
    }

    /**
     * Usia anak dalam bulan genap pada tanggal acuan.
     */
    public static function usiaBulan(CarbonInterface $lahir, TahunAjaran $tahun): int
    {
        return (int) floor($lahir->diffInMonths(self::tanggalAcuan($tahun)));
    }

    /**
     * Tingkat tujuan yang diusulkan: di bawah batas usia Kelompok B (pengaturan, dalam bulan) masuk tingkat pertama,
     * selebihnya tingkat berikutnya. Tanggal lahir kosong diusulkan tingkat pertama.
     */
    public static function usulanTingkat(?CarbonInterface $lahir, TahunAjaran $tahun): Tingkat
    {
        $tingkat = Tingkat::query()->orderBy('urutan')->get();
        $pertama = $tingkat->firstOrFail();

        if ($lahir === null) {
            return $pertama;
        }

        $batas = (int) app(Pengaturan::class)->ambil(KunciPengaturan::BatasUsiaKelompokB);

        return self::usiaBulan($lahir, $tahun) < $batas ? $pertama : ($tingkat->get(1) ?? $pertama);
    }
}
