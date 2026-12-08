<?php

namespace App\Support\Grafik;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Models\Kesiswaan\TahunAjaran;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Tahun ajaran dan bulan untuk saringan grafik (ui 7: bawaannya tahun ajaran yang Aktif).
 */
final class PeriodeGrafik
{
    /**
     * Semua tahun ajaran, terbaru dulu.
     *
     * @return Collection<int, TahunAjaran>
     */
    public static function tahunAjaran(): Collection
    {
        return TahunAjaran::query()->orderByDesc('tanggal_mulai')->get()->keyBy('id');
    }

    /**
     * Saringan tahun ajaran dengan bawaan tahun yang Aktif, yang juga ditaruh paling atas.
     *
     * @param  Collection<int, TahunAjaran>  $tahun
     * @param  array<string, mixed>  $diminta
     */
    public static function saringan(Collection $tahun, array $diminta): SaringanGrafik
    {
        return SaringanGrafik::buat(
            'tahun',
            'Tahun Ajaran',
            $tahun->sortBy(fn (TahunAjaran $t): bool => $t->status !== StatusTahunAjaran::Aktif)
                ->mapWithKeys(fn (TahunAjaran $t): array => [$t->id => $t->nama])->all(),
            $diminta,
            $tahun->first(fn (TahunAjaran $t): bool => $t->status === StatusTahunAjaran::Aktif)?->id,
        );
    }

    /**
     * Awal setiap bulan dalam tahun ajaran sampai bulan berjalan. `$sejak` membuang bulan sebelum bulan tanggal itu.
     *
     * @return list<Carbon>
     */
    public static function bulan(TahunAjaran $tahun, ?CarbonInterface $sejak = null): array
    {
        $bulan = $tahun->tanggal_mulai->copy()->startOfMonth();
        $akhir = $tahun->tanggal_selesai->copy()->startOfMonth()->min(today()->startOfMonth());
        $awal = $sejak === null ? null : Carbon::parse($sejak)->startOfMonth();
        $hasil = [];

        for (; $bulan->lte($akhir); $bulan = $bulan->copy()->addMonthNoOverflow()) {
            if ($awal === null || $bulan->gte($awal)) {
                $hasil[] = $bulan->copy();
            }
        }

        return $hasil;
    }

    /**
     * Label bulan pendek untuk sumbu, misalnya "Jul 27".
     */
    public static function label(CarbonInterface $bulan): string
    {
        return Carbon::parse($bulan)->locale('id')->translatedFormat('M y');
    }
}
