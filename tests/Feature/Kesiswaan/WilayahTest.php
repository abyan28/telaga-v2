<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\TingkatWilayah;
use App\Models\Kesiswaan\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Support\DataWilayahUji;
use Tests\TestCase;

/**
 * Model dan pencarian wilayah (spec 2.1).
 */
class WilayahTest extends TestCase
{
    use DataWilayahUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->muatWilayahUji();
    }

    public function test_tingkat_dan_induk_dihitung_dari_panjang_kode(): void
    {
        $this->assertSame(TingkatWilayah::Provinsi, TingkatWilayah::dariKode('32'));
        $this->assertSame(TingkatWilayah::Kabupaten, TingkatWilayah::dariKode('32.16'));
        $this->assertSame(TingkatWilayah::Kecamatan, TingkatWilayah::dariKode('32.16.10'));
        $this->assertSame(TingkatWilayah::Desa, TingkatWilayah::dariKode('32.16.10.2001'));
        $this->assertNull(TingkatWilayah::dariKode('3216'));

        $this->assertNull(TingkatWilayah::indukDari('32'));
        $this->assertSame('32', TingkatWilayah::indukDari('32.16'));
        $this->assertSame('32.16', TingkatWilayah::indukDari('32.16.10'));
        $this->assertSame('32.16.10', TingkatWilayah::indukDari('32.16.10.2001'));

        $this->assertSame(
            ['provinsi' => '32', 'kabupaten' => '32.16', 'kecamatan' => '32.16.10'],
            Wilayah::indukDari(self::DESA_SUKAMAJU),
        );
        $this->assertSame(
            ['provinsi' => '32', 'kabupaten' => '32.16', 'kecamatan' => null],
            Wilayah::indukDari('32.16'),
        );
        $this->assertSame(['provinsi' => null, 'kabupaten' => null, 'kecamatan' => null], Wilayah::indukDari(null));
    }

    public function test_nama_lengkap_tiap_tingkat(): void
    {
        $this->assertSame('Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat', Wilayah::namaLengkapDari(self::DESA_SUKAMAJU));
        $this->assertSame('Jatibening, Kec. Pondok Gede, Kota Bekasi, Jawa Barat', Wilayah::namaLengkapDari(self::DESA_JATIBENING));
        $this->assertSame('Kec. Cibitung, Kab. Bekasi, Jawa Barat', Wilayah::namaLengkapDari('32.16.10'));
        $this->assertSame('Kab. Bekasi, Jawa Barat', Wilayah::namaLengkapDari('32.16'));
        $this->assertSame('Jawa Barat', Wilayah::namaLengkapDari('32'));
        $this->assertSame("Pasi Kuala Ba'u, Kec. Bakongan, Kab. Aceh Selatan, Aceh", Wilayah::namaLengkapDari(self::DESA_BAU));
        $this->assertSame('Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat', Wilayah::find(self::DESA_SUKAMAJU)->namaLengkap());
        $this->assertNull(Wilayah::namaLengkapDari('99.99.99.9999'));
        $this->assertNull(Wilayah::namaLengkapDari('bukan-kode'));
        $this->assertNull(Wilayah::namaLengkapDari(null));
    }

    public function test_nama_lengkap_tetap_terbaca_untuk_kode_yang_tidak_aktif(): void
    {
        Wilayah::query()->whereKey(self::DESA_SUKAMAJU)->update(['aktif' => false]);

        $this->assertSame('Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat', Wilayah::namaLengkapDari(self::DESA_SUKAMAJU));
    }

    public function test_pilihan_per_tingkat_hanya_yang_aktif_dan_urut_nama(): void
    {
        $this->assertSame(['11' => 'Aceh', '32' => 'Jawa Barat'], Wilayah::pilihan(TingkatWilayah::Provinsi));
        $this->assertSame(
            ['32.16' => 'Kabupaten Bekasi', '32.75' => 'Kota Bekasi'],
            Wilayah::pilihan(TingkatWilayah::Kabupaten, '32'),
        );
        $this->assertSame([], Wilayah::pilihan(TingkatWilayah::Kabupaten), 'Tanpa induk, tidak ada pilihan.');
        $this->assertSame(
            [self::DESA_SUKAMAJU => 'Sukamaju', self::DESA_WANASARI => 'Wanasari'],
            Wilayah::pilihan(TingkatWilayah::Desa, '32.16.10'),
        );

        Wilayah::query()->whereKey(self::DESA_WANASARI)->update(['aktif' => false]);

        $this->assertSame([self::DESA_SUKAMAJU => 'Sukamaju'], Wilayah::pilihan(TingkatWilayah::Desa, '32.16.10'));
    }

    public function test_cari_desa_memberi_nama_lengkap(): void
    {
        $this->assertSame(
            [self::DESA_SUKAMAJU => 'Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat'],
            Wilayah::cariDesa('kamaj'),
        );
        $this->assertSame(
            [self::DESA_BAU => "Pasi Kuala Ba'u, Kec. Bakongan, Kab. Aceh Selatan, Aceh"],
            Wilayah::cariDesa("ba'u"),
        );
    }

    public function test_cari_desa_menolak_kata_pendek_dan_kosong(): void
    {
        $this->assertSame([], Wilayah::cariDesa('s'));
        $this->assertSame([], Wilayah::cariDesa(''));
        $this->assertSame([], Wilayah::cariDesa('   '));
    }

    public function test_cari_desa_dibatasi_pada_wilayah_terpilih(): void
    {
        // "a" ada di banyak nama, jadi kata dua huruf dipakai: "an" ada di Wanasari, Bakongan bukan desa.
        $this->assertSame([self::DESA_WANASARI], array_keys(Wilayah::cariDesa('an')));
        $this->assertSame([self::DESA_WANASARI], array_keys(Wilayah::cariDesa('an', '32.16.10')));
        $this->assertSame([self::DESA_WANASARI], array_keys(Wilayah::cariDesa('an', '32.16')));
        $this->assertSame([self::DESA_WANASARI], array_keys(Wilayah::cariDesa('an', '32')));
        $this->assertSame([], Wilayah::cariDesa('an', '32.75'));
        $this->assertSame([], Wilayah::cariDesa('an', '11'));
        $this->assertSame([self::DESA_JATIBENING], array_keys(Wilayah::cariDesa('ja', '32.75.01')));
    }

    public function test_cari_desa_tidak_menampilkan_kode_tidak_aktif_dan_mematuhi_batas(): void
    {
        Wilayah::query()->whereKey(self::DESA_SUKAMAJU)->update(['aktif' => false]);

        $this->assertSame([], Wilayah::cariDesa('kamaj'));
        $this->assertCount(1, Wilayah::cariDesa('an', null, 1));
    }

    public function test_karakter_khusus_like_dicari_apa_adanya(): void
    {
        $this->assertSame([], Wilayah::cariDesa('%%'));
        $this->assertSame([], Wilayah::cariDesa('__'));
        $this->assertSame([], Wilayah::cariDesa('\\\\'));
    }

    public function test_cari_desa_memakai_satu_kueri_berapa_pun_hasilnya(): void
    {
        DB::enableQueryLog();
        Wilayah::cariDesa('a');
        $sedikit = count(DB::getQueryLog());
        DB::flushQueryLog();
        Wilayah::cariDesa('an');
        $banyak = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertSame(0, $sedikit, 'Kata satu huruf ditolak tanpa kueri.');
        $this->assertSame(1, $banyak);
    }

    public function test_pilihan_kabupaten_lengkap_untuk_pengaturan(): void
    {
        $this->assertSame(
            ['32.16' => 'Kab. Bekasi, Jawa Barat', '32.75' => 'Kota Bekasi, Jawa Barat'],
            Wilayah::pilihanKabupatenLengkap('bekasi'),
        );
        $this->assertSame(['11.01' => 'Kab. Aceh Selatan, Aceh'], Wilayah::pilihanKabupatenLengkap('selatan'));
        $this->assertSame([], Wilayah::pilihanKabupatenLengkap('x'));
        $this->assertCount(3, Wilayah::pilihanKabupatenLengkap(), 'Tanpa kata cari, daftar kabupaten tampil.');
    }
}
