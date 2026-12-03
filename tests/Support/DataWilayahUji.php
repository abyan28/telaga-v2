<?php

namespace Tests\Support;

use App\Actions\Kesiswaan\MuatWilayah;

/**
 * Data wilayah kecil untuk tes: dua provinsi, tiga kabupaten/kota, dan beberapa desa. Kode dan nama
 * dibuat sendiri (bukan data resmi) supaya tes tidak memuat 91 ribu baris. Dimuat lewat CSV
 * seperti pemasangan sebenarnya.
 */
trait DataWilayahUji
{
    /** Desa contoh. Kode pos Wanasari sengaja kosong. */
    protected const DESA_SUKAMAJU = '32.16.10.2001';

    protected const DESA_WANASARI = '32.16.10.2002';

    protected const DESA_JATIBENING = '32.75.01.1001';

    protected const DESA_BAU = '11.01.01.2001';

    /**
     * Isi baris CSV contoh.
     *
     * @return array<int, array<int, string>>
     */
    protected function barisWilayahUji(): array
    {
        return [
            ['11', '', 'Aceh', 'provinsi', ''],
            ['11.01', '11', 'Kabupaten Aceh Selatan', 'kabupaten', ''],
            ['11.01.01', '11.01', 'Bakongan', 'kecamatan', ''],
            [self::DESA_BAU, '11.01.01', "Pasi Kuala Ba'u", 'desa', '23771'],
            ['32', '', 'Jawa Barat', 'provinsi', ''],
            ['32.16', '32', 'Kabupaten Bekasi', 'kabupaten', ''],
            ['32.16.10', '32.16', 'Cibitung', 'kecamatan', ''],
            [self::DESA_SUKAMAJU, '32.16.10', 'Sukamaju', 'desa', '17520'],
            [self::DESA_WANASARI, '32.16.10', 'Wanasari', 'desa', ''],
            ['32.75', '32', 'Kota Bekasi', 'kabupaten', ''],
            ['32.75.01', '32.75', 'Pondok Gede', 'kecamatan', ''],
            [self::DESA_JATIBENING, '32.75.01', 'Jatibening', 'desa', '17412'],
        ];
    }

    /**
     * Menulis CSV ke berkas sementara dan mengembalikan jalurnya.
     *
     * @param  array<int, array<int, string>>|null  $baris
     */
    protected function tulisCsvWilayahUji(?array $baris = null): string
    {
        $jalur = tempnam(sys_get_temp_dir(), 'wilayah');
        $berkas = fopen($jalur, 'w');
        fputcsv($berkas, MuatWilayah::KOLOM, escape: '');

        foreach ($baris ?? $this->barisWilayahUji() as $satu) {
            fputcsv($berkas, $satu, escape: '');
        }

        fclose($berkas);

        return $jalur;
    }

    /**
     * Memuat data wilayah contoh ke database tes.
     */
    protected function muatWilayahUji(): void
    {
        $jalur = $this->tulisCsvWilayahUji();
        app(MuatWilayah::class)->handle($jalur);
        unlink($jalur);
    }
}
