<?php

namespace Tests\Support;

use App\Enums\Beranda\JenisGrafik;
use App\Models\Sistem\Akun;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\SaringanGrafik;

/**
 * Pembantu tes grafik beranda: menyusun kartu langsung lewat penyusunnya.
 */
trait DataGrafikUji
{
    /**
     * Panel satu kartu untuk akun dan saringan itu.
     *
     * @param  array<string, mixed>  $saringan
     * @return list<PanelGrafik>
     */
    protected function panel(JenisGrafik $jenis, Akun $akun, array $saringan = []): array
    {
        $penyusun = $jenis->penyusun();
        $nilai = collect($penyusun->saringan($akun, $saringan))->mapWithKeys(fn (SaringanGrafik $s): array => [$s->kunci => $s->nilai])->all();

        return $penyusun->susun($akun, $nilai);
    }

    /**
     * Nilai grafik pertama sebagai pasangan nama seri dan daftar nilai.
     *
     * @param  array<string, mixed>  $saringan
     * @return array<string, list<int|float|null>>
     */
    protected function nilaiSeri(JenisGrafik $jenis, Akun $akun, array $saringan = []): array
    {
        return collect($this->panel($jenis, $akun, $saringan)[0]->grafik->seri)->mapWithKeys(fn ($s): array => [$s->nama => $s->nilai])->all();
    }

    /**
     * Panel berjudul itu, dalam bentuk pasangan label dan nilai seri pertama.
     *
     * @param  list<PanelGrafik>  $panel
     * @return array<string, int|float|null>
     */
    protected function isiPanel(array $panel, string $judul): array
    {
        $grafik = collect($panel)->firstOrFail(fn (PanelGrafik $p): bool => $p->judul === $judul)->grafik;

        return $grafik->kategori === [] ? [] : array_combine($grafik->kategori, $grafik->seri[0]->nilai);
    }
}
