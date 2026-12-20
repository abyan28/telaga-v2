<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Forms\AlamatBertingkat;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Sistem\Akun;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataWilayahUji;
use Tests\Support\FormAlamatUji;
use Tests\TestCase;

/**
 * Isian alamat bertingkat: pilihan, pengisian otomatis, dan pemeriksaan (spec 2.1).
 */
class AlamatBertingkatTest extends TestCase
{
    use DataWilayahUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->muatWilayahUji();
    }

    public function test_memilih_desa_mengisi_induk_dan_kode_pos(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU])
            ->assertSet('data.'.AlamatBertingkat::ISIAN_PROVINSI, '32')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KABUPATEN, '32.16')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KECAMATAN, '32.16.10')
            ->assertSet('data.kode_pos', '17520');
    }

    public function test_desa_tanpa_kode_pos_mengosongkan_kode_pos(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU])
            ->assertSet('data.kode_pos', '17520')
            ->set('data.kode_wilayah', self::DESA_WANASARI)
            ->assertSet('data.kode_pos', null);
    }

    public function test_mengganti_pilihan_atas_mengosongkan_yang_di_bawahnya(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU])
            ->set('data.'.AlamatBertingkat::ISIAN_KECAMATAN, '32.75.01')
            ->assertSet('data.kode_wilayah', null)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU])
            ->set('data.'.AlamatBertingkat::ISIAN_KABUPATEN, '32.75')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KECAMATAN, null)
            ->assertSet('data.kode_wilayah', null)
            ->set('data.'.AlamatBertingkat::ISIAN_PROVINSI, '11')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KABUPATEN, null);
    }

    public function test_kode_pos_yang_diubah_manual_dipertahankan_dan_ikut_tersimpan(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU])
            ->set('data.kode_pos', '99999')
            ->call('kirim')
            ->assertHasNoFormErrors()
            ->assertSet('disimpan', ['kode_wilayah' => self::DESA_SUKAMAJU, 'kode_pos' => '99999']);
    }

    public function test_isian_bantu_tidak_ikut_tersimpan(): void
    {
        $komponen = Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU, 'kode_pos' => '17520'])
            ->call('kirim');

        $disimpan = $komponen->get('disimpan');
        $this->assertSame(['kode_wilayah', 'kode_pos'], array_keys($disimpan));
    }

    public function test_formulir_ubah_terisi_dari_kode_desa_yang_tersimpan(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_BAU, 'kode_pos' => '23771'])
            ->assertSet('data.'.AlamatBertingkat::ISIAN_PROVINSI, '11')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KABUPATEN, '11.01')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KECAMATAN, '11.01.01')
            ->assertSet('data.kode_wilayah', self::DESA_BAU);
    }

    public function test_desa_wajib_diisi_dan_harus_kode_desa_yang_ada(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->call('kirim')
            ->assertHasFormErrors(['kode_wilayah' => 'required']);

        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => '32.16.10'])
            ->call('kirim')
            ->assertHasFormErrors(['kode_wilayah']);

        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => '99.99.99.9999'])
            ->call('kirim')
            ->assertHasFormErrors(['kode_wilayah']);
    }

    public function test_kode_pos_harus_lima_angka(): void
    {
        foreach (['1752', '175200', '17a20', '17 20'] as $salah) {
            Livewire::test(FormAlamatUji::class)
                ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU, 'kode_pos' => $salah])
                ->call('kirim')
                ->assertHasFormErrors(['kode_pos']);
        }

        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU, 'kode_pos' => ''])
            ->call('kirim')
            ->assertHasNoFormErrors();
    }

    public function test_alamat_lama_dengan_kode_tidak_aktif_tetap_terbaca_dan_lolos(): void
    {
        Wilayah::query()->whereKey(self::DESA_SUKAMAJU)->update(['aktif' => false]);

        Livewire::test(FormAlamatUji::class)
            ->fillForm(['kode_wilayah' => self::DESA_SUKAMAJU, 'kode_pos' => '17520'])
            ->call('kirim')
            ->assertHasNoFormErrors()
            ->assertSee('Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat');
    }

    public function test_pilihan_awal_dari_pengaturan_wilayah_sekolah(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->handle($admin, ['kode_wilayah_sekolah' => '32.16']);

        Livewire::test(FormAlamatUji::class)
            ->assertSet('data.'.AlamatBertingkat::ISIAN_PROVINSI, '32')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KABUPATEN, '32.16')
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KECAMATAN, null)
            ->assertSet('data.kode_wilayah', null);
    }

    public function test_tanpa_pengaturan_wilayah_sekolah_semua_pilihan_kosong(): void
    {
        Livewire::test(FormAlamatUji::class)
            ->assertSet('data.'.AlamatBertingkat::ISIAN_PROVINSI, null)
            ->assertSet('data.'.AlamatBertingkat::ISIAN_KABUPATEN, null);
    }

    /**
     * Isian Select pada komponen uji, untuk memeriksa pilihan dan hasil pencarian langsung.
     *
     * @param  Testable<FormAlamatUji>  $komponen
     */
    private function isian(Testable $komponen, string $nama): Select
    {
        /** @var FormAlamatUji $halaman */
        $halaman = $komponen->instance();
        $isian = $halaman->form->getComponent($nama);
        $this->assertInstanceOf(Select::class, $isian);

        return $isian;
    }

    public function test_kotak_cari_desa_membatasi_hasil_pada_pilihan_atas(): void
    {
        $komponen = Livewire::test(FormAlamatUji::class);
        $desa = fn (): Select => $this->isian($komponen, 'kode_wilayah');

        $this->assertSame(
            [self::DESA_SUKAMAJU => 'Sukamaju, Kec. Cibitung, Kab. Bekasi, Jawa Barat'],
            $desa()->getSearchResults('kamaj'),
        );

        $komponen->set('data.'.AlamatBertingkat::ISIAN_KABUPATEN, '32.75');
        $this->assertSame([], $desa()->getSearchResults('kamaj'), 'Sukamaju bukan di Kota Bekasi.');
        $this->assertSame([self::DESA_JATIBENING], array_keys($desa()->getSearchResults('jati')));

        $komponen->set('data.'.AlamatBertingkat::ISIAN_KECAMATAN, '32.75.01');
        $this->assertSame([self::DESA_JATIBENING => 'Jatibening'], $desa()->getOptions());
    }

    public function test_pilihan_bertingkat_mengikuti_induk(): void
    {
        $komponen = Livewire::test(FormAlamatUji::class);
        // Isian opsional mendapat baris kosong "Tidak dipilih" di depan (Task 14.4); yang dibandingkan hanya pilihannya.
        $pilihan = fn (string $nama): array => array_filter($this->isian($komponen, $nama)->getOptions(), fn (int|string $kunci): bool => $kunci !== '', ARRAY_FILTER_USE_KEY);

        $this->assertSame('Tidak dipilih', $this->isian($komponen, AlamatBertingkat::ISIAN_PROVINSI)->getOptions()['']);
        $this->assertSame(['11' => 'Aceh', '32' => 'Jawa Barat'], $pilihan(AlamatBertingkat::ISIAN_PROVINSI));
        $this->assertSame([], $pilihan(AlamatBertingkat::ISIAN_KABUPATEN));

        $komponen->set('data.'.AlamatBertingkat::ISIAN_PROVINSI, '32');
        $this->assertSame(['32.16' => 'Kabupaten Bekasi', '32.75' => 'Kota Bekasi'], $pilihan(AlamatBertingkat::ISIAN_KABUPATEN));

        $komponen->set('data.'.AlamatBertingkat::ISIAN_KABUPATEN, '32.16');
        $this->assertSame(['32.16.10' => 'Cibitung'], $pilihan(AlamatBertingkat::ISIAN_KECAMATAN));
    }
}
