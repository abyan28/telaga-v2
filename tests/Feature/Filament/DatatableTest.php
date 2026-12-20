<?php

namespace Tests\Feature\Filament;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Keuangan\Penagihan\Pages\ManagePenagihan;
use App\Filament\Resources\Keuangan\Pengembalian\Pages\ManagePengembalian;
use App\Filament\Resources\Keuangan\SetoranTabungan\Pages\ManageSetoranTabungan;
use App\Filament\Resources\Keuangan\TransaksiKas\Pages\ManageTransaksiKas;
use App\Filament\Resources\Ppdb\CalonMurid\Pages\ManageCalonMurid;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Filament\Resources\Sistem\LogAktivitas\LogAktivitasResource;
use App\Filament\Resources\Sistem\LogAktivitas\Pages\ListLogAktivitas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Filament\Actions\Testing\TestAction;
use Filament\Schemas\Schema;
use Filament\Tables\Contracts\HasTable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Bilah alat kartu datatable (App\Filament\Support\Datatable), rute halaman, dan dialog rincian log (Task 1.11).
 */
class DatatableTest extends TestCase
{
    use RefreshDatabase;

    private function sebagaiAdmin(): Akun
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_manajemen_akun_memakai_mode_ikon_dengan_tab_tombol_tambah_dan_unduh_di_dalam_kartu(): void
    {
        $this->sebagaiAdmin();

        $this->get('/staf/manajemen-akun')
            ->assertOk()
            ->assertSee('data-mode="ikon"', false)
            ->assertSee('telaga-dt-pil-butir', false)
            // Task 12.18: dropdown untuk tab yang tidak muat dan menu untuk tombol yang tidak muat.
            ->assertSee('telaga-dt-lainnya', false)
            ->assertSee('telaga-dt-lebih', false)
            ->assertSee('Belum aktif')
            ->assertSee('Tambah Akun')
            ->assertSee('telaga-dt-unduh', false)
            ->assertDontSee('Tambah Akun Staf');
    }

    public function test_tab_saringan_tidak_lagi_dirender_di_atas_kartu(): void
    {
        $this->sebagaiAdmin();

        $this->get('/staf/manajemen-akun')->assertOk()->assertDontSee('fi-sc-tabs', false);
    }

    /**
     * Halaman daftar yang punya tab saringan wajib menimpa content() agar tab bawaan Filament tidak ikut tampil di atas
     * kartu, di samping tab bilah alat Datatable (temuan gerbang 3.11 di halaman Setoran).
     */
    public function test_setiap_halaman_bertab_menimpa_isi_halaman_agar_tab_tidak_ganda(): void
    {
        $tanpaTimpa = [];

        foreach (glob(app_path('Filament/Resources/*/*/Pages/*.php')) as $berkas) {
            $kelas = 'App\\'.str_replace(['/', '.php'], ['\\', ''], substr($berkas, strlen(app_path()) + 1));
            $refleksi = new \ReflectionClass($kelas);

            if ($refleksi->hasMethod('getTabs') && $refleksi->getMethod('getTabs')->class === $kelas
                && $refleksi->getMethod('content')->class !== $kelas) {
                $tanpaTimpa[] = $kelas;
            }
        }

        $this->assertSame([], $tanpaTimpa);
    }

    public function test_tab_setoran_hanya_dirender_di_bilah_alat_kartu(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        $this->get('/staf/tabungan/setoran')
            ->assertOk()
            ->assertSee('telaga-dt-pil-butir', false)
            ->assertDontSee('fi-sc-tabs', false);
    }

    /**
     * Temuan gerbang 3.11 (T4, opsi A): agar tabel keuangan muat di layar 1366 px, kolom pelengkap disembunyikan
     * bawaan dan tetap dapat dimunculkan lewat Atur Kolom.
     */
    public function test_kolom_pelengkap_tabel_keuangan_tersembunyi_bawaan_dan_dapat_dimunculkan(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        $tersembunyi = [
            ManageTransaksiKas::class => ['kategori.nama', 'sumber'],
            ManagePembayaran::class => ['akunKas.nama'],
            ManageAkunKas::class => ['nomor_rekening', 'tampil_ke_wali'],
            ManageSetoranTabungan::class => ['dicatatOleh.nama'],
            // Temuan cek ulang gerbang 3.11 (U1).
            ManagePenagihan::class => ['dibuatOleh.nama', 'created_at'],
            // Temuan gerbang 4.7 (T5).
            ManageCalonMurid::class => ['periode', 'jenis'],
            ManagePengembalian::class => ['akunKas.nama', 'penerima'],
        ];

        foreach ($tersembunyi as $halaman => $kolom) {
            $tabel = Livewire::test($halaman)->instance();
            $this->assertInstanceOf(HasTable::class, $tabel);

            foreach ($kolom as $nama) {
                $this->assertTrue($tabel->getTable()->getColumn($nama)?->isToggleable(), "{$halaman}: {$nama} dapat dimunculkan");
                $this->assertTrue($tabel->isTableColumnToggledHidden($nama), "{$halaman}: {$nama} tersembunyi bawaan");
            }
        }

        // Metode tampil bawaan sejak Task 14.12, tetap dapat disembunyikan.
        $pembayaran = Livewire::test(ManagePembayaran::class)->instance();
        $this->assertInstanceOf(HasTable::class, $pembayaran);
        $this->assertTrue($pembayaran->getTable()->getColumn('metode')?->isToggleable());
        $this->assertFalse($pembayaran->isTableColumnToggledHidden('metode'));

        $this->get('/staf/kas/akun-kas')->assertOk()->assertSee('data-mode="ikon"', false);
    }

    public function test_tahun_ajaran_dan_peran_hanya_punya_tombol_tambah(): void
    {
        $this->sebagaiAdmin();

        foreach (['/staf/tahun-ajaran-dan-kelas/tahun-ajaran', '/staf/manajemen-peran'] as $alamat) {
            $this->get($alamat)
                ->assertOk()
                ->assertSee('data-mode="tambah"', false)
                ->assertSee('telaga-dt-bilah-tambah', false)
                ->assertDontSee('fi-ta-search-field', false)
                ->assertDontSee('telaga-dt-unduh', false);
        }
    }

    public function test_kelas_memakai_ikon_tanpa_unduh_dan_log_aktivitas_tanpa_tambah(): void
    {
        $this->sebagaiAdmin();

        $this->get('/staf/tahun-ajaran-dan-kelas/kelas')
            ->assertOk()
            ->assertSee('data-mode="ikon"', false)
            ->assertDontSee('telaga-dt-unduh', false);

        $this->get('/staf/log-aktivitas')
            ->assertOk()
            ->assertSee('data-mode="ikon"', false)
            ->assertSee('telaga-dt-unduh', false)
            ->assertDontSee('telaga-dt-tambah', false);
    }

    public function test_rute_halaman_diawali_beranda_tanpa_nama_ganda(): void
    {
        $this->sebagaiAdmin();

        /** @var ListLogAktivitas $log */
        $log = Livewire::test(ListLogAktivitas::class)->instance();
        /** @var ManageAkunStaf $akun */
        $akun = Livewire::test(ManageAkunStaf::class)->instance();

        $this->assertSame(['Beranda', 'Sistem', 'Log Aktivitas'], array_values($log->getBreadcrumbs()));
        $this->assertSame(['Beranda', 'Sistem', 'Manajemen Akun'], array_values($akun->getBreadcrumbs()));
    }

    public function test_unduh_membuat_berkas_excel_dan_mencatat_log_ekspor(): void
    {
        $admin = $this->sebagaiAdmin();

        Livewire::test(ManageAkunStaf::class)
            ->callAction(TestAction::make('unduh')->table())
            ->assertFileDownloaded('manajemen-akun-'.now()->format('Y-m-d').'.xlsx');

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertStringContainsString('mengunduh data', $log->keterangan);
    }

    public function test_rincian_log_menyembunyikan_bagian_perubahan_bila_kosong(): void
    {
        $this->sebagaiAdmin();

        $polos = LogAktivitas::create(['aksi' => 'login', 'keterangan' => 'masuk ke sistem']);
        $berubah = LogAktivitas::create([
            'aksi' => 'ubah',
            'keterangan' => 'mengubah akun',
            'nilai_lama' => ['nama' => 'A'],
            'nilai_baru' => ['nama' => 'B'],
        ]);

        /** @var ListLogAktivitas $halaman */
        $halaman = Livewire::test(ListLogAktivitas::class)->instance();
        $htmlPolos = LogAktivitasResource::infolist(Schema::make($halaman)->record($polos))->toHtml();
        $htmlBerubah = LogAktivitasResource::infolist(Schema::make($halaman)->record($berubah))->toHtml();

        $this->assertStringContainsString('Teknis', $htmlPolos);
        $this->assertStringNotContainsString('Perubahan Data', $htmlPolos);
        $this->assertStringContainsString('Perubahan Data', $htmlBerubah);
        $this->assertStringContainsString('Nilai Lama', $htmlBerubah);
        $this->assertStringContainsString('Nilai Baru', $htmlBerubah);
    }

    /** Di tengah daftar, halaman di kiri dan kanan halaman aktif ikut tampil (catatan 80). */
    public function test_paginasi_menampilkan_tetangga_halaman_aktif(): void
    {
        $this->sebagaiAdmin();

        for ($i = 1; $i <= 120; $i++) {
            LogAktivitas::query()->create(['aksi' => AksiLog::Ekspor, 'keterangan' => "baris {$i}"]);
        }

        Livewire::test(ListLogAktivitas::class)
            ->set('tableRecordsPerPage', 10)
            ->call('gotoPage', 6)
            ->assertSeeHtml('gotoPage(5,')
            ->assertSeeHtml('gotoPage(7,')
            ->assertDontSeeHtml('gotoPage(9,');
    }
}
