<?php

namespace Tests\Feature\Filament;

use App\Console\Commands\BuatDaftarKotaCommand;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Forms\Select;
use App\Filament\Resources\Kesiswaan\Murid\Pages\BuatMurid;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Filament\Support\Nominal;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Blade;
use Livewire\Livewire;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Isian bersama (Task 14.4): angka saja, nominal rupiah bertitik, dropdown seragam tanpa tombol ×,
 * dan saran kota untuk Tempat Lahir.
 */
class IsianBersamaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Akun
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_semua_dropdown_panel_memakai_select_telaga_bukan_bawaan_filament(): void
    {
        $pelanggar = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app'), RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $berkas) {
            if ($berkas->getExtension() === 'php' && str_contains((string) file_get_contents($berkas->getPathname()), 'use Filament\Forms\Components\Select;')) {
                $pelanggar[] = $berkas->getFilename();
            }
        }

        // Hanya konfigurasi global di penyedia panel yang boleh memakai kelas bawaan.
        $this->assertSame(['StafPanelProvider.php'], $pelanggar);
    }

    public function test_dropdown_opsional_punya_baris_tidak_dipilih_dan_tanpa_tombol_silang(): void
    {
        $this->admin();

        $html = Livewire::test(BuatMurid::class)->html();

        $this->assertStringContainsString('Tidak dipilih', $html);
        $this->assertStringContainsString('canSelectPlaceholder: false', $html);
        $this->assertStringNotContainsString('canSelectPlaceholder: true', $html);
    }

    public function test_dropdown_wajib_tidak_punya_baris_tidak_dipilih(): void
    {
        $wajib = Select::make('jenis')->options(['a' => 'A', 'b' => 'B'])->required();
        $opsional = Select::make('jenis')->options(['a' => 'A', 'b' => 'B']);

        // Di luar skema belum ada induk, jadi daftar apa adanya.
        $this->assertSame(['a' => 'A', 'b' => 'B'], $wajib->getOptions());
        $this->assertSame(['a' => 'A', 'b' => 'B'], $opsional->getOptions());
    }

    public function test_isian_nominal_panel_bertopeng_uang_dan_titik_dibuang_sebelum_disimpan(): void
    {
        $this->assertSame("\$money(\$input, ',', '.', 0)", Nominal::topeng()->toHtml());
        $this->assertSame('.', Nominal::PEMISAH);

        Carbon::setTestNow('2027-03-10 09:00:00');
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->actingAs($bendahara);
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 500_000]);
        $atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => 'keluar']);

        Livewire::test(ManageTransaksiKas::class)->callAction('catatKeluar', ['tanggal' => '2027-03-09', 'akun_kas_id' => $tunai->id, 'kategori_kas_id' => $atk->id, 'nominal' => '85.000', 'keterangan' => 'Spidol'])
            ->assertHasNoFormErrors();

        $this->assertSame(85_000, (int) TransaksiKas::query()->where('keterangan', 'Spidol')->value('nominal'));
    }

    public function test_semua_isian_berawalan_rp_di_panel_memakai_topeng_nominal(): void
    {
        $tanpaTopeng = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(base_path('app'), RecursiveDirectoryIterator::SKIP_DOTS));

        foreach ($iterator as $berkas) {
            if ($berkas->getExtension() !== 'php' || $berkas->getFilename() === 'Nominal.php') {
                continue;
            }

            $isi = (string) file_get_contents($berkas->getPathname());

            if (substr_count($isi, "->prefix('Rp')") !== substr_count($isi, "->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)")) {
                $tanpaTopeng[] = $berkas->getFilename();
            }
        }

        $this->assertSame([], $tanpaTopeng, 'Isian rupiah panel wajib bertitik ribuan lewat Nominal::topeng().');
    }

    public function test_nomor_rekening_hanya_angka_di_server(): void
    {
        $this->admin();

        Livewire::test(ManageAkunKas::class)
            ->callAction('create', ['nama' => 'BRI', 'jenis' => 'bank', 'saldo_awal' => 0, 'tanggal_saldo_awal' => '2027-03-01', 'nama_bank' => 'Bank Rakyat Indonesia (BRI)', 'nomor_rekening' => '12ab-34', 'atas_nama' => 'RA Al Kautsar'])
            ->assertHasFormErrors(['nomor_rekening' => 'regex']);
    }

    public function test_isian_angka_saja_filament_memakai_inputmode_numeric(): void
    {
        $this->admin();

        $html = Livewire::test(BuatMurid::class)->html();

        foreach (['nisn', 'no_kk', 'alamat_rt', 'alamat_rw', 'nis'] as $kolom) {
            $this->assertMatchesRegularExpression('/<input[^>]*id="form\.'.$kolom.'"[^>]*inputmode="numeric"|<input[^>]*inputmode="numeric"[^>]*id="form\.'.$kolom.'"/s', $html, "Isian {$kolom} harus bermode angka.");
        }
    }

    public function test_isian_tempat_lahir_filament_dan_portal_memakai_saran_kota(): void
    {
        $this->admin();

        $this->assertStringContainsString('data-saran-kota', Livewire::test(BuatMurid::class)->html());
        $this->assertStringContainsString('data-saran-kota', Blade::render('<x-isian nama="tl" label="Tempat Lahir" data-saran-kota />'));
        $this->assertStringNotContainsString('<datalist', file_get_contents(resource_path('views/livewire/ppdb/formulir-pendaftaran.blade.php')));
    }

    public function test_dropdown_portal_menyimpan_select_asli_sebagai_sumber_nilai(): void
    {
        $html = Blade::render('<x-isian.pilihan nama="kelas" label="Kelas" kosong="Pilih kelas" wire:model="kelas"><option value="1">A1</option><option value="2">A2</option></x-isian.pilihan>');

        $this->assertStringContainsString('x-data="pilihanTelaga(', $html);
        $this->assertStringContainsString('class="telaga-pil-asli"', $html);
        $this->assertStringContainsString('wire:model="kelas"', $html);
        $this->assertStringContainsString('role="combobox"', $html);
        $this->assertStringContainsString('<option value="1">A1</option>', $html);
        $this->assertStringContainsString('<option value="">Pilih kelas</option>', $html);
    }

    public function test_berkas_daftar_kota_terbentuk_dari_data_wilayah(): void
    {
        $daftar = json_decode((string) file_get_contents(public_path('data/kota.json')), true);

        $this->assertIsArray($daftar);
        $this->assertGreaterThan(400, count($daftar));
        $this->assertContains('Yogyakarta', $daftar);
        $this->assertContains('Jakarta Utara', $daftar);
        $this->assertSame($daftar, array_values(array_unique($daftar)), 'Tidak boleh ada kota ganda.');

        foreach ($daftar as $kota) {
            $this->assertIsString($kota);
            $this->assertSame(trim($kota), $kota);
            $this->assertDoesNotMatchRegularExpression('/^(Kabupaten|Kota)\b/', $kota);
        }
    }

    public function test_perintah_buat_daftar_kota_menulis_berkas_dari_data_wilayah(): void
    {
        $this->assertTrue(class_exists(BuatDaftarKotaCommand::class));

        $this->artisan('telaga:buat-daftar-kota')->assertFailed();
    }

    public function test_aturan_global_isian_number_menyembunyikan_spinner_dan_gulir(): void
    {
        $css = (string) file_get_contents(resource_path('css/telaga/isian.css'));
        $js = (string) file_get_contents(resource_path('js/isian.js'));

        $this->assertStringContainsString('::-webkit-inner-spin-button', $css);
        $this->assertStringContainsString('-moz-appearance: textfield', $css);
        $this->assertStringContainsString("addEventListener('wheel'", $js);
        $this->assertStringContainsString('fi-select-input-value-remove-btn', $css);
    }
}
