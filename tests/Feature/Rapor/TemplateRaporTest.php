<?php

namespace Tests\Feature\Rapor;

use App\Actions\Kesiswaan\HapusTahunAjaran;
use App\Actions\Kesiswaan\SimpanTahunAjaran;
use App\Actions\Rapor\SiapkanTemplateRapor;
use App\Actions\Rapor\SimpanBagianCapaian;
use App\Actions\Rapor\SimpanButirCapaian;
use App\Actions\Rapor\SimpanDaftarRapor;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Enums\Rapor\TingkatCapaian;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Rapor\ButirCapaian\Pages\ManageButirCapaian;
use App\Filament\Resources\Rapor\DaftarRapor\Pages\ManageDaftarRapor;
use App\Models\Rapor\BagianCapaian;
use App\Models\Rapor\ButirCapaian;
use App\Models\Rapor\DaftarRapor;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Rapor\TemplateRaporBawaan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Template rapor (spec 7.2): isi bawaan, penyalinan antar tahun ajaran, action simpan beserta izin dan penguncian
 * tahun Selesai, dan halaman Template Rapor serta Daftar Isian Rapor.
 */
class TemplateRaporTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    private Akun $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
    }

    /**
     * Isian formulir tahun ajaran baru yang sah.
     *
     * @return array<string, string>
     */
    private function tahunBaru(int $awal): array
    {
        return $this->isianTahun($awal);
    }

    public function test_bawaan_sesuai_template_2026_2027(): void
    {
        $bagian = TemplateRaporBawaan::bagian();

        $this->assertSame(['A', 'B', 'C'], array_column($bagian, 'kode'));
        $this->assertSame([6, 7, 7], array_map(fn (array $b): int => count($b['butir']), $bagian));
        $this->assertSame('Nilai Agama dan Budi Pekerti', $bagian[0]['nama']);
        $this->assertSame('Jati Diri', $bagian[1]['nama']);
        $this->assertStringStartsWith('Anak mengenal dan percaya kepada Allah SWT melalui Asmaul Husna', $bagian[0]['butir'][0]);
        $this->assertStringStartsWith('Anak mengeksplorasi berbagai proses seni', $bagian[2]['butir'][6]);
        $this->assertCount(5, TemplateRaporBawaan::aspekPancaCinta());
        $this->assertSame(['Sangat Baik', 'Baik', 'Cukup Baik'], TemplateRaporBawaan::predikatPancaCinta());
        $this->assertCount(8, TemplateRaporBawaan::dimensiProfil());
    }

    public function test_tingkat_ketercapaian_tetap_empat_dengan_nama_lengkap(): void
    {
        $this->assertSame(
            ['bb' => 'Belum Berkembang', 'mb' => 'Mulai Berkembang', 'bsh' => 'Berkembang Sesuai Harapan', 'bsb' => 'Berkembang Sangat Baik'],
            TingkatCapaian::pilihan(),
        );
        $this->assertSame('BSH', TingkatCapaian::BerkembangSesuaiHarapan->singkatan());
    }

    public function test_tahun_pertama_memakai_isi_bawaan(): void
    {
        $tahun = $this->buatTahun(2026);

        $this->assertTrue(app(SiapkanTemplateRapor::class)->handle($tahun));

        $this->assertSame(3, BagianCapaian::query()->where('tahun_ajaran_id', $tahun->id)->count());
        $this->assertSame(20, ButirCapaian::query()->count());
        $this->assertSame(5, DaftarRapor::query()->where('jenis', JenisDaftarRapor::AspekPancaCinta)->count());
        $this->assertSame(3, DaftarRapor::query()->where('jenis', JenisDaftarRapor::PredikatPancaCinta)->count());
        $this->assertSame(8, DaftarRapor::query()->where('jenis', JenisDaftarRapor::DimensiProfil)->count());
    }

    public function test_template_yang_sudah_ada_tidak_ditimpa(): void
    {
        $tahun = $this->buatTahun(2026);
        $siapkan = app(SiapkanTemplateRapor::class);
        $siapkan->handle($tahun);
        ButirCapaian::query()->first()->update(['teks' => 'Diubah Admin']);

        $this->assertFalse($siapkan->handle($tahun));
        $this->assertSame(20, ButirCapaian::query()->count());
        $this->assertSame(1, ButirCapaian::query()->where('teks', 'Diubah Admin')->count());
    }

    public function test_tahun_berikutnya_menyalin_yang_aktif_dan_melewati_yang_nonaktif(): void
    {
        $lama = $this->buatTahun(2026);
        $siapkan = app(SiapkanTemplateRapor::class);
        $siapkan->handle($lama);

        $bagianLama = BagianCapaian::query()->where('tahun_ajaran_id', $lama->id)->where('kode', 'A')->firstOrFail();
        $bagianLama->update(['kalimat_capaian_umum' => 'Kalimat diubah tahun lama']);
        $bagianLama->butir()->first()->update(['aktif' => false]);
        $bagianLama->butir()->skip(1)->first()->update(['teks' => 'Butir dengan teks baru']);
        DaftarRapor::query()->where('tahun_ajaran_id', $lama->id)->where('nama', 'Baik')->update(['aktif' => false]);

        $baru = $this->buatTahun(2027);
        $this->assertTrue($siapkan->handle($baru));

        $bagianBaru = BagianCapaian::query()->where('tahun_ajaran_id', $baru->id)->where('kode', 'A')->firstOrFail();
        $this->assertSame('Kalimat diubah tahun lama', $bagianBaru->kalimat_capaian_umum);
        $this->assertSame(5, $bagianBaru->butir()->count(), 'Butir nonaktif tidak ikut disalin.');
        $this->assertTrue($bagianBaru->butir()->where('teks', 'Butir dengan teks baru')->exists());
        $this->assertSame(['Sangat Baik', 'Cukup Baik'], DaftarRapor::query()->where('tahun_ajaran_id', $baru->id)->jenis(JenisDaftarRapor::PredikatPancaCinta)->pluck('nama')->all());
        $this->assertSame(8, DaftarRapor::query()->where('tahun_ajaran_id', $baru->id)->jenis(JenisDaftarRapor::DimensiProfil)->count());
    }

    public function test_menyalin_dari_tahun_sebelumnya_bukan_tahun_setelahnya(): void
    {
        $siapkan = app(SiapkanTemplateRapor::class);
        $akhir = $this->buatTahun(2028);
        $siapkan->handle($akhir);
        BagianCapaian::query()->where('tahun_ajaran_id', $akhir->id)->where('kode', 'A')->update(['kalimat_capaian_umum' => 'Dari tahun 2028']);

        $awal = $this->buatTahun(2026);
        $siapkan->handle($awal);

        $this->assertNotSame('Dari tahun 2028', BagianCapaian::query()->where('tahun_ajaran_id', $awal->id)->where('kode', 'A')->value('kalimat_capaian_umum'));
    }

    public function test_tahun_ajaran_baru_dari_simpan_tahun_ajaran_langsung_punya_template(): void
    {
        $tahun = app(SimpanTahunAjaran::class)->handle($this->admin, $this->tahunBaru(2027));

        $this->assertSame(3, $tahun->bagianCapaian()->count());
        $this->assertSame(16, $tahun->daftarRapor()->count());

        app(SimpanTahunAjaran::class)->handle($this->admin, $this->tahunBaru(2027), $tahun);
        $this->assertSame(16, $tahun->daftarRapor()->count(), 'Mengubah tahun tidak menggandakan template.');
    }

    public function test_menghapus_tahun_ajaran_disiapkan_ikut_menghapus_template(): void
    {
        $tahun = app(SimpanTahunAjaran::class)->handle($this->admin, $this->tahunBaru(2027));

        app(HapusTahunAjaran::class)->handle($this->admin, $tahun);

        $this->assertSame(0, BagianCapaian::query()->count());
        $this->assertSame(0, ButirCapaian::query()->count());
        $this->assertSame(0, DaftarRapor::query()->count());
    }

    public function test_simpan_butir_menambah_di_akhir_mengubah_dan_mencatat_log(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $bagian = BagianCapaian::query()->where('kode', 'B')->firstOrFail();

        $baru = app(SimpanButirCapaian::class)->handle($this->admin, ['bagian_capaian_id' => $bagian->id, 'teks' => '  Butir tambahan  ']);

        $this->assertSame('Butir tambahan', $baru->teks);
        $this->assertSame(8, $baru->urutan);
        $this->assertTrue($baru->aktif);

        $ubah = app(SimpanButirCapaian::class)->handle($this->admin, ['teks' => 'Butir tambahan', 'urutan' => 2, 'aktif' => false], $baru);

        $this->assertSame(2, $ubah->urutan);
        $this->assertFalse($ubah->aktif);
        $this->assertSame($bagian->id, $ubah->bagian_capaian_id, 'Bagian tidak berpindah.');
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::TemplateRaporSimpan->value)->count());
    }

    public function test_butir_nonaktif_tidak_ikut_scope_aktif(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        ButirCapaian::query()->first()->update(['aktif' => false]);

        $this->assertSame(19, ButirCapaian::query()->aktif()->count());
    }

    public function test_simpan_butir_menolak_teks_kosong_dan_bagian_tak_ada(): void
    {
        $this->expectException(ValidationException::class);

        app(SimpanButirCapaian::class)->handle($this->admin, ['bagian_capaian_id' => 999999, 'teks' => '']);
    }

    public function test_simpan_bagian_mengubah_nama_dan_kalimat_umum(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $bagian = BagianCapaian::query()->where('kode', 'A')->firstOrFail();

        app(SimpanBagianCapaian::class)->handle($this->admin, $bagian, ['nama' => 'Agama dan Budi Pekerti', 'kalimat_capaian_umum' => 'Kalimat baru.']);

        $bagian->refresh();
        $this->assertSame('Agama dan Budi Pekerti', $bagian->nama);
        $this->assertSame('Kalimat baru.', $bagian->kalimat_capaian_umum);
        $this->assertSame('A', $bagian->kode);
    }

    public function test_simpan_daftar_menolak_nama_ganda_per_jenis_tetapi_boleh_beda_jenis(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $simpan = app(SimpanDaftarRapor::class);

        try {
            $simpan->handle($this->admin, ['tahun_ajaran_id' => $tahun->id, 'jenis' => 'dimensi_profil', 'nama' => 'Kreativitas']);
            $this->fail('Nama ganda dalam satu jenis seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('nama', $e->errors());
        }

        $beda = $simpan->handle($this->admin, ['tahun_ajaran_id' => $tahun->id, 'jenis' => 'aspek_panca_cinta', 'nama' => 'Kreativitas']);
        $this->assertSame(6, $beda->urutan);
    }

    public function test_simpan_daftar_mengubah_dan_menonaktifkan_tanpa_memindah_jenis(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $isi = DaftarRapor::query()->where('nama', 'Cukup Baik')->firstOrFail();

        $hasil = app(SimpanDaftarRapor::class)->handle($this->admin, ['nama' => 'Cukup Baik', 'aktif' => false, 'jenis' => 'dimensi_profil'], $isi);

        $this->assertFalse($hasil->aktif);
        $this->assertSame(JenisDaftarRapor::PredikatPancaCinta, $hasil->jenis);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::DaftarRaporSimpan->value)->count());
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function perananTanpaIzin(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('perananTanpaIzin')]
    public function test_peran_tanpa_izin_rapor_atur_ditolak(PeranBawaan $peran): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $pelaku = Akun::factory()->berperan($peran)->create();
        $bagian = BagianCapaian::query()->firstOrFail();

        foreach ([
            fn () => app(SimpanButirCapaian::class)->handle($pelaku, ['bagian_capaian_id' => $bagian->id, 'teks' => 'Butir']),
            fn () => app(SimpanBagianCapaian::class)->handle($pelaku, $bagian, ['nama' => 'X', 'kalimat_capaian_umum' => 'Y']),
            fn () => app(SimpanDaftarRapor::class)->handle($pelaku, ['tahun_ajaran_id' => $tahun->id, 'jenis' => 'dimensi_profil', 'nama' => 'Baru']),
        ] as $aksi) {
            try {
                $aksi();
                $this->fail("{$peran->nama()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(20, ButirCapaian::query()->count());
    }

    public function test_tahun_selesai_terkunci(): void
    {
        $tahun = $this->buatTahun(2025, StatusTahunAjaran::Selesai);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $bagian = BagianCapaian::query()->where('kode', 'A')->firstOrFail();
        $butir = $bagian->butir()->firstOrFail();
        $isi = DaftarRapor::query()->firstOrFail();

        foreach ([
            fn () => app(SimpanButirCapaian::class)->handle($this->admin, ['bagian_capaian_id' => $bagian->id, 'teks' => 'Baru']),
            fn () => app(SimpanButirCapaian::class)->handle($this->admin, ['teks' => 'Diubah', 'aktif' => false], $butir),
            fn () => app(SimpanBagianCapaian::class)->handle($this->admin, $bagian, ['nama' => 'X', 'kalimat_capaian_umum' => 'Y']),
            fn () => app(SimpanDaftarRapor::class)->handle($this->admin, ['nama' => 'Diubah'], $isi),
            fn () => app(SimpanDaftarRapor::class)->handle($this->admin, ['tahun_ajaran_id' => $tahun->id, 'jenis' => 'dimensi_profil', 'nama' => 'Baru']),
        ] as $aksi) {
            try {
                $aksi();
                $this->fail('Tahun Selesai seharusnya terkunci.');
            } catch (ValidationException $e) {
                $this->assertStringContainsString('sudah Selesai', implode(' ', $e->validator->errors()->all()));
            }
        }

        $this->assertSame(6, $bagian->butir()->count());
        $this->assertNotSame('Diubah', $butir->fresh()->teks);
    }

    public function test_halaman_template_rapor_menampilkan_butir_tahun_aktif_dan_menambah(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $bagian = BagianCapaian::query()->where('kode', 'C')->firstOrFail();

        $this->actingAs($this->admin);
        $tes = Livewire::test(ManageButirCapaian::class)
            ->assertCountTableRecords(20);

        $tes->callAction('create', ['tahun_ajaran_id' => $tahun->id, 'bagian_capaian_id' => $bagian->id, 'teks' => 'Butir dari halaman', 'aktif' => true])
            ->assertHasNoActionErrors();

        $this->assertSame(1, ButirCapaian::query()->where('teks', 'Butir dari halaman')->count());
        $tes->assertCountTableRecords(21);
    }

    public function test_halaman_template_rapor_menonaktifkan_butir_dan_mengubah_bagian(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);
        $butir = ButirCapaian::query()->orderBy('id')->firstOrFail();
        $bagian = $butir->bagian;

        $this->actingAs($this->admin);
        Livewire::test(ManageButirCapaian::class)
            ->callAction(TestAction::make('ubahAktif')->table($butir))
            ->assertHasNoActionErrors()
            ->callAction('ubahBagian', ['tahun_ajaran_id' => $tahun->id, 'bagian_capaian_id' => $bagian->id, 'nama' => 'Nama Dari Halaman', 'kalimat_capaian_umum' => 'Kalimat dari halaman.'])
            ->assertHasNoActionErrors();

        $this->assertFalse($butir->fresh()->aktif);
        $this->assertSame('Nama Dari Halaman', $bagian->fresh()->nama);
    }

    public function test_halaman_daftar_isian_rapor_menambah_dan_memfilter_dengan_tab(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        app(SiapkanTemplateRapor::class)->handle($tahun);

        $this->actingAs($this->admin);
        Livewire::test(ManageDaftarRapor::class)
            ->assertCountTableRecords(16)
            ->set('activeTab', JenisDaftarRapor::DimensiProfil->value)
            ->assertCountTableRecords(8)
            ->callAction('create', ['tahun_ajaran_id' => $tahun->id, 'jenis' => 'dimensi_profil', 'nama' => 'Dimensi Baru', 'aktif' => true])
            ->assertHasNoActionErrors()
            ->assertCountTableRecords(9);
    }
}
