<?php

namespace App\Support\Grafik;

use App\Enums\Rapor\IndeksAntropometri;
use App\Models\Kesiswaan\Murid;
use App\Models\Rapor\Pengukuran;
use App\Models\Rapor\StandarAntropometri;
use Illuminate\Support\Collection;

/**
 * Grafik tren tinggi badan, berat badan, dan lingkar kepala seorang anak dengan garis acuan standar antropometri
 * (ui 7, Grafik beranda; spec 7A.1). Acuan setiap titik diambil pada umur anak saat diukur: median serta batas bawah
 * dan atas kategori Normal. Umur di luar tabel standar tidak punya acuan. Pemanggil sudah memeriksa hak melihat anak.
 */
class GrafikTumbuhKembang
{
    /** Pilihan rentang waktu, dihitung mundur dari pengukuran terakhir. */
    public const RENTANG = ['6' => '6 Bulan', '12' => '12 Bulan', 'semua' => 'Semua'];

    public const RENTANG_BAWAAN = '12';

    /**
     * Grafik setiap ukuran untuk setiap rentang, atau larik kosong jika anak belum pernah diukur.
     *
     * @return array<string, array<int|string, Grafik>> kunci ukuran (`tb`, `bb`, `lk`) lalu kunci rentang
     */
    public function susun(Murid $murid): array
    {
        $catatan = Pengukuran::query()->where('murid_id', $murid->id)->orderBy('bulan')->get();

        if ($catatan->isEmpty()) {
            return [];
        }

        $standar = StandarAntropometri::query()
            ->where('jenis_kelamin', $murid->jenis_kelamin->value)
            ->whereIn('umur_bulan', $catatan->pluck('umur_bulan')->unique()->all())
            ->get()
            ->keyBy(fn (StandarAntropometri $b): string => $b->indeks.'|'.$b->umur_bulan);
        $terakhir = $catatan->last()->bulan;
        $hasil = [];

        foreach (IndeksAntropometri::cases() as $indeks) {
            foreach (array_keys(self::RENTANG) as $rentang) {
                $dipakai = $rentang === 'semua'
                    ? $catatan
                    : $catatan->filter(fn (Pengukuran $p): bool => $p->bulan->gt($terakhir->copy()->subMonthsNoOverflow((int) $rentang)))->values();

                $hasil[$indeks->kunci()][$rentang] = $this->satu($indeks, $dipakai, $standar);
            }
        }

        return $hasil;
    }

    /**
     * Satu grafik garis: ukuran anak di atas tiga garis acuan.
     *
     * @param  Collection<int, Pengukuran>  $catatan
     * @param  Collection<string, StandarAntropometri>  $standar
     */
    private function satu(IndeksAntropometri $indeks, Collection $catatan, Collection $standar): Grafik
    {
        [$bawah, $atas] = $indeks->kolomBatasNormal();

        $acuan = fn (string $kolom): array => $catatan->map(function (Pengukuran $p) use ($indeks, $standar, $kolom): ?float {
            $baris = $standar->get($indeks->value.'|'.$p->umur_bulan);

            return $baris === null ? null : (float) $baris->getAttribute($kolom);
        })->values()->all();

        $seri = [
            new SeriGrafik($indeks->label(), $catatan->map(fn (Pengukuran $p): float => $p->ukuran($indeks))->values()->all()),
            new SeriGrafik('Batas atas normal', $acuan($atas), acuan: true, putus: true),
            new SeriGrafik('Median standar', $acuan('median'), acuan: true),
            new SeriGrafik('Batas bawah normal', $acuan($bawah), acuan: true, putus: true),
        ];

        $tanpaAcuan = in_array(null, $seri[2]->nilai, true);

        return new Grafik(
            Grafik::GARIS,
            $catatan->map(fn (Pengukuran $p): string => $p->bulan->locale('id')->translatedFormat('M y'))->values()->all(),
            $seri,
            satuan: $indeks === IndeksAntropometri::BeratBadan ? Grafik::KG : Grafik::CM,
            dariNol: false,
            catatan: $tanpaAcuan ? 'Garis acuan tidak tersedia untuk sebagian umur, misalnya lingkar kepala di atas 60 bulan.' : null,
        );
    }
}
