<?php

namespace App\Support\Grafik\Staf;

use App\Models\Sistem\Akun;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\SaringanGrafik;

/**
 * Penyusun satu kartu grafik beranda panel staf (spec 7A.2). Hak membuka kartunya sudah diperiksa pemanggil lewat
 * `JenisGrafik::tampilUntuk()`; penyusun hanya membatasi data menurut akun (misalnya kelas yang diampu).
 */
interface PenyusunGrafik
{
    /**
     * Saringan beserta nilai yang dipakai.
     *
     * @param  array<string, mixed>  $diminta  nilai saringan dari peramban
     * @return list<SaringanGrafik>
     */
    public function saringan(Akun $akun, array $diminta): array;

    /**
     * Grafik untuk nilai saringan yang sudah disahkan.
     *
     * @param  array<string, string>  $nilai  nilai saringan berkunci nama saringan
     * @return list<PanelGrafik>
     */
    public function susun(Akun $akun, array $nilai): array;
}
