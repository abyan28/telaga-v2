<?php

namespace App\Support\Absensi;

use App\Enums\Sistem\KunciPengaturan;
use App\Models\Absensi\HariLibur;
use App\Models\Kesiswaan\Semester;
use App\Support\Pengaturan;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Pembaca kalender sekolah (alur 8, Hari sekolah dan hari libur). Hari efektif adalah hari sekolah di dalam tanggal
 * semester yang bukan hari libur. Absensi murid hanya dapat diisi pada hari efektif.
 */
class KalenderSekolah
{
    /** Jam kerja untuk hari yang belum diisi di pengaturan `jam_kerja` (alur 10). */
    public const JAM_BAWAAN = ['masuk' => '07:00', 'pulang' => '12:00'];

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

    /**
     * Apakah tanggal itu hari kerja pegawai (alur 10): hari sekolah per minggu yang tidak diliputi hari libur,
     * kecuali liburnya bertanda pegawai tetap masuk. Tanggal semester tidak berpengaruh.
     */
    public function hariKerja(CarbonInterface $tanggal): bool
    {
        return $this->hariSekolah($tanggal)
            && ! HariLibur::query()->mencakup($tanggal)->where('pegawai_tetap_masuk', false)->exists();
    }

    /**
     * Semua hari kerja pegawai dalam rentang tanggal (termasuk ujungnya), berurutan. Hari libur dibaca sekali.
     *
     * @return list<Carbon>
     */
    public function hariKerjaDalam(CarbonInterface $mulai, CarbonInterface $selesai): array
    {
        $libur = HariLibur::query()->where('pegawai_tetap_masuk', false)
            ->whereDate('tanggal_mulai', '<=', $selesai->toDateString())
            ->whereDate('tanggal_selesai', '>=', $mulai->toDateString())
            ->get();
        $hasil = [];

        for ($hari = Carbon::parse($mulai->toDateString()); $hari->toDateString() <= $selesai->toDateString(); $hari = $hari->copy()->addDay()) {
            $diliburkan = $libur->contains(fn (HariLibur $l): bool => $l->tanggal_mulai->toDateString() <= $hari->toDateString() && $l->tanggal_selesai->toDateString() >= $hari->toDateString());

            if ($this->hariSekolah($hari) && ! $diliburkan) {
                $hasil[] = $hari;
            }
        }

        return $hasil;
    }

    /**
     * Salinan jam resmi dan toleransi untuk catatan absensi pegawai baru pada tanggal itu (alur 10). Disalin agar
     * mengubah pengaturan tidak mengubah rekap yang lalu.
     *
     * @return array{jam_masuk_resmi: string, jam_pulang_resmi: string, toleransi_menit: int}
     */
    public function salinanResmi(CarbonInterface $tanggal): array
    {
        $jam = $this->jamKerja($tanggal);

        return [
            'jam_masuk_resmi' => $jam['masuk'].':00',
            'jam_pulang_resmi' => $jam['pulang'].':00',
            'toleransi_menit' => (int) $this->pengaturan->ambil(KunciPengaturan::ToleransiTelat),
        ];
    }

    /**
     * Jam masuk dan pulang resmi pada tanggal itu, dalam bentuk "HH:MM".
     *
     * @return array{masuk: string, pulang: string}
     */
    public function jamKerja(CarbonInterface $tanggal): array
    {
        $hari = KunciPengaturan::HARI[$tanggal->dayOfWeekIso - 1];
        $jam = $this->pengaturan->ambil(KunciPengaturan::JamKerja)[$hari] ?? [];

        return ['masuk' => $jam['masuk'] ?? self::JAM_BAWAAN['masuk'], 'pulang' => $jam['pulang'] ?? self::JAM_BAWAAN['pulang']];
    }
}
