<?php

namespace Tests\Feature\Grafik;

use App\Support\Grafik\Grafik;
use App\Support\Grafik\SeriGrafik;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

/**
 * Skala, teks angka, dan tampilan komponen grafik (spec 7A.1).
 */
class KomponenGrafikTest extends TestCase
{
    /**
     * @param  list<int|float|null>  $nilai
     */
    private function grafik(array $nilai, string $satuan = Grafik::ANGKA, bool $dariNol = true, string $jenis = Grafik::GARIS): Grafik
    {
        return new Grafik($jenis, array_map(fn (int $i): string => "K{$i}", array_keys($nilai)), [new SeriGrafik('Nilai', $nilai)], $satuan, dariNol: $dariNol);
    }

    public function test_skala_dari_nol_berjarak_bulat_dan_mencakup_nilai_terbesar(): void
    {
        $skala = $this->grafik([120_000, 1_700_000], Grafik::RUPIAH)->skala();

        $this->assertSame(0.0, $skala[0]);
        $this->assertSame(2_000_000.0, $skala[count($skala) - 1]);
        $this->assertSame([0.0, 500_000.0, 1_000_000.0, 1_500_000.0, 2_000_000.0], $skala);
    }

    public function test_skala_hitungan_tidak_pernah_pecahan(): void
    {
        $this->assertSame([0.0, 1.0, 2.0], $this->grafik([1, 2])->skala());
    }

    public function test_skala_tanpa_nol_membungkus_ukuran_tubuh_dan_memuat_nilai_negatif(): void
    {
        $skala = $this->grafik([101, 108.5], Grafik::CM, dariNol: false)->skala();
        $this->assertLessThanOrEqual(101, $skala[0]);
        $this->assertGreaterThanOrEqual(108.5, $skala[count($skala) - 1]);
        $this->assertGreaterThan(0, $skala[0]);

        $negatif = $this->grafik([-300_000, 500_000], Grafik::RUPIAH);
        $this->assertLessThanOrEqual(-300_000, $negatif->skala()[0]);
        $this->assertGreaterThan(0, $negatif->posisi(0));
    }

    public function test_teks_angka_per_satuan(): void
    {
        $this->assertSame('Rp1.500.000', str_replace(' ', '', $this->grafik([1], Grafik::RUPIAH)->tulis(1_500_000)));
        $this->assertSame('1,5 jt', $this->grafik([1], Grafik::RUPIAH)->tulisSumbu(1_500_000));
        $this->assertSame('500 rb', $this->grafik([1], Grafik::RUPIAH)->tulisSumbu(500_000));
        $this->assertSame('95,5%', $this->grafik([1], Grafik::PERSEN)->tulis(95.5));
        $this->assertSame('105 cm', $this->grafik([1], Grafik::CM)->tulis(105.0));
        $this->assertSame('—', $this->grafik([1])->tulis(null));
    }

    public function test_jalur_garis_terputus_pada_nilai_kosong(): void
    {
        $grafik = $this->grafik([1, null, 2, 2]);

        $this->assertSame(2, substr_count($grafik->jalur($grafik->seri[0]), 'M'));
    }

    public function test_grafik_tanpa_nilai_menampilkan_keadaan_kosong(): void
    {
        $this->assertTrue($this->grafik([])->kosong());
        $this->assertTrue($this->grafik([null, null])->kosong());
        $this->assertFalse($this->grafik([0])->kosong());

        $html = Blade::render('<x-grafik :grafik="$g" />', ['g' => $this->grafik([null])]);

        $this->assertStringContainsString('data-grafik-kosong', $html);
        $this->assertStringNotContainsString('Lihat Angka', $html);
    }

    public function test_ketiga_jenis_menampilkan_tabel_angka(): void
    {
        foreach ([Grafik::GARIS, Grafik::BATANG, Grafik::BATANG_DATAR] as $jenis) {
            $html = Blade::render('<x-grafik :grafik="$g" judul="Uji" />', ['g' => $this->grafik([7, 12], jenis: $jenis)]);

            $this->assertStringContainsString('data-grafik="'.$jenis.'"', $html);
            $this->assertStringContainsString('Lihat Angka', $html);
            $this->assertStringContainsString('<td>12</td>', $html);
        }
    }
}
