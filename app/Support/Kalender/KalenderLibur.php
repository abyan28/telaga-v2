<?php

namespace App\Support\Kalender;

use App\Models\Absensi\HariLibur;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Isi kalender bulanan halaman Hari Libur (Task 14.19): pita libur per rentang. Hari libur dibaca dengan satu kueri
 * untuk seluruh bulan. Tanggal tanpa libur hanya dapat diklik bila akun boleh menambah hari libur.
 */
class KalenderLibur
{
    /**
     * Hari libur yang beririsan dengan bulan itu, terurut menurut tanggal mulai.
     *
     * @return Collection<int, HariLibur>
     */
    public static function dalamBulan(Carbon $bulan): Collection
    {
        return HariLibur::query()
            ->whereDate('tanggal_mulai', '<=', $bulan->copy()->endOfMonth()->toDateString())
            ->whereDate('tanggal_selesai', '>=', $bulan->toDateString())
            ->orderBy('tanggal_mulai')->orderBy('id')->get();
    }

    /**
     * Sel dan keterangan satu bulan.
     *
     * @return array{sel: array<string, SelKalender>, ket: array<string, array{libur: HariLibur|null}>}
     */
    public function susun(Carbon $bulan, bool $bisaTambah): array
    {
        $libur = self::dalamBulan($bulan);
        $sel = [];
        $ket = [];

        for ($hari = $bulan->copy(); $hari->month === $bulan->month; $hari->addDay()) {
            $tgl = $hari->toDateString();
            $l = $libur->first(fn (HariLibur $h): bool => $h->tanggal_mulai->toDateString() <= $tgl && $h->tanggal_selesai->toDateString() >= $tgl);
            $ket[$tgl] = ['libur' => $l];

            if ($l === null) {
                $sel[$tgl] = new SelKalender(label: 'hari sekolah', klik: $bisaTambah);

                continue;
            }

            $sel[$tgl] = new SelKalender(
                label: 'libur '.$l->keterangan,
                warna: 'libur',
                pita: [
                    'nama' => $l->keterangan,
                    'mulai' => $tgl === $l->tanggal_mulai->toDateString(),
                    'selesai' => $tgl === $l->tanggal_selesai->toDateString(),
                    'pegawai' => $l->pegawai_tetap_masuk,
                    'tampil' => $tgl === $l->tanggal_mulai->toDateString() || $hari->dayOfWeekIso === 1 || $hari->day === 1,
                ],
            );
        }

        return ['sel' => $sel, 'ket' => $ket];
    }
}
