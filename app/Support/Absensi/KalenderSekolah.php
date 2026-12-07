<?php

namespace App\Support\Absensi;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Absensi\HariLibur;
use App\Models\Kesiswaan\Semester;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;

/**
 * Pembaca kalender sekolah (alur 8, Hari sekolah dan hari libur). Hari efektif adalah hari sekolah di dalam tanggal
 * semester yang bukan hari libur. Absensi murid hanya dapat diisi pada hari efektif.
 */
class KalenderSekolah
{
    public function __construct(private Pengaturan $pengaturan) {}

    /**
     * Apakah tanggal itu jatuh pada hari sekolah per minggu (pengaturan `hari_sekolah`, bawaan Senin sampai Jumat).
     */
    public function hariSekolah(CarbonInterface $tanggal): bool
    {
        $hari = KunciPengaturan::HARI[$tanggal->dayOfWeekIso - 1];

        return in_array($hari, (array) $this->pengaturan->ambil(KunciPengaturan::HariSekolah), true);
    }

    /**
     * Hari libur yang mencakup tanggal itu, atau null jika bukan hari libur.
     */
    public function libur(CarbonInterface $tanggal): ?HariLibur
    {
        return HariLibur::query()->mencakup($tanggal)->first();
    }

    /**
     * Apakah tanggal itu di dalam tanggal salah satu semester.
     */
    public function dalamSemester(CarbonInterface $tanggal): bool
    {
        $hari = $tanggal->toDateString();

        return Semester::query()->whereDate('tanggal_mulai', '<=', $hari)->whereDate('tanggal_selesai', '>=', $hari)->exists();
    }

    /**
     * Apakah tanggal itu hari efektif: hari sekolah, di dalam semester, dan bukan hari libur.
     */
    public function hariEfektif(CarbonInterface $tanggal): bool
    {
        return $this->hariSekolah($tanggal) && $this->dalamSemester($tanggal) && $this->libur($tanggal) === null;
    }
}
