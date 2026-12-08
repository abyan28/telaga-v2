<?php

namespace App\Support\Grafik\Staf;

use App\Models\Sistem\Akun;
use App\Support\Grafik\Grafik;
use App\Support\Grafik\PanelGrafik;
use App\Support\Grafik\SaringanGrafik;
use App\Support\Grafik\SeriGrafik;
use App\Support\Kesiswaan\RekapMuridPerTahun;

/**
 * Jumlah murid per tahun ajaran, angkanya sama dengan tabel B papan data sekolah (`RekapMuridPerTahun`).
 */
class GrafikMurid implements PenyusunGrafik
{
    public function __construct(private RekapMuridPerTahun $rekap) {}

    /**
     * Saringan kelompok dan jenis kelamin.
     */
    public function saringan(Akun $akun, array $diminta): array
    {
        return [
            SaringanGrafik::buat('kelompok', 'Kelompok', ['semua' => 'Semua Kelompok', 'a' => 'Kelompok A', 'b' => 'Kelompok B'], $diminta),
            SaringanGrafik::buat('jk', 'Jenis Kelamin', ['semua' => 'Laki-laki dan Perempuan', 'l' => 'Laki-laki', 'p' => 'Perempuan'], $diminta),
        ];
    }

    /**
     * Satu garis jumlah murid menurut saringan.
     */
    public function susun(Akun $akun, array $nilai): array
    {
        $baris = $this->rekap->handle();
        $kolom = match (true) {
            $nilai['kelompok'] === 'semua' && $nilai['jk'] === 'semua' => ['anak'],
            $nilai['kelompok'] === 'semua' => ['jumlah_'.$nilai['jk']],
            $nilai['jk'] === 'semua' => [$nilai['kelompok'].'_l', $nilai['kelompok'].'_p'],
            default => [$nilai['kelompok'].'_'.$nilai['jk']],
        };

        return [new PanelGrafik(new Grafik(
            Grafik::GARIS,
            array_column($baris, 'tahun'),
            [new SeriGrafik('Murid', array_map(fn (array $b): int => (int) array_sum(array_intersect_key($b, array_flip($kolom))), $baris))],
            pesanKosong: 'Belum ada tahun ajaran.',
        ), keterangan: 'Murid yang pernah ditempatkan di kelas pada tahun itu.')];
    }
}
