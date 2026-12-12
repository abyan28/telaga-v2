<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Kesiswaan\ImporMurid;
use App\Filament\Pages\Keuangan\ImporSaldoTabungan;
use App\Filament\Pages\Keuangan\ImporTunggakan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\BerkasImporUji;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Halaman Impor Murid di panel staf: unduh template, unggah, pratinjau, simpan, dan batas akses (spec 2.5).
 */
class ImporMuridHalamanTest extends TestCase
{
    use BerkasImporUji;
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->buatKelas($this->tahun, 'A1');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
    }

    /**
     * Unggahan palsu berisi berkas impor dari baris yang diberikan.
     *
     * @param  list<array<string, string>|null>  $baris
     */
    private function unggahan(array $baris): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('murid.xlsx', (string) file_get_contents($this->tulisBerkasImpor($baris)));
    }

    public function test_pemilih_berkas_berbahasa_indonesia_di_semua_halaman_impor(): void
    {
        // Tombol bawaan input file mengikuti bahasa peramban ("Choose File"), jadi diganti tombol sendiri (laporan tahap 0-2 L7).
        Livewire::test(ImporMurid::class)
            ->assertSeeHtml('Pilih Berkas')
            ->assertSeeHtml('Belum ada berkas dipilih')
            ->assertSeeHtml('id="berkas-impor" type="file"');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        foreach ([ImporTunggakan::class, ImporSaldoTabungan::class] as $halaman) {
            Livewire::test($halaman)->assertSeeHtml('Pilih Berkas')->assertSeeHtml('Belum ada berkas dipilih');
        }
    }

    public function test_halaman_memilih_tahun_aktif_dan_mengunduh_template(): void
    {
        $this->buatTahun(2027);

        Livewire::test(ImporMurid::class)
            ->assertSet('tahunId', $this->tahun->id)
            ->assertActionVisible('unduhTemplate')
            ->assertActionHidden('simpan')
            ->callAction('unduhTemplate')
            ->assertFileDownloaded('template-impor-murid-2026-2027.xlsx');
    }

    public function test_tahun_selesai_tidak_ditawarkan(): void
    {
        $selesai = $this->buatTahun(2024, StatusTahunAjaran::Selesai);

        $nama = collect((new ImporMurid)->pilihanTahun())->pluck('nama')->all();

        $this->assertContains('2026/2027', $nama);
        $this->assertNotContains($selesai->nama, $nama);
    }

    public function test_berkas_bersih_menampilkan_pratinjau_dan_tersimpan_saat_simpan(): void
    {
        Notification::fake();

        Livewire::test(ImporMurid::class)
            ->set('berkas', $this->unggahan([
                $this->barisImpor(['wali_email' => 'ahmad@contoh.id', 'wali_nama' => 'Ahmad', 'wali_no_hp' => '081234567890']),
                $this->barisImpor(['nama_lengkap' => 'Bima', 'jenis_kelamin' => 'Laki-laki']),
            ]))
            ->assertSet('galat', null)
            ->assertCount('baris', 2)
            ->assertCount('pratinjau', 2)
            ->assertSee('Aisyah Putri')
            ->assertSee('Email wali kosong, akun wali tidak dibuat.')
            ->assertActionEnabled('simpan')
            ->callAction('simpan')
            ->assertNotified('Impor selesai.')
            ->assertSet('baris', [])
            ->assertSet('pratinjau', [])
            ->assertSee('2 murid disimpan');

        $this->assertSame(2, Murid::query()->count());
        $this->assertTrue(Akun::query()->where('email', 'ahmad@contoh.id')->exists());
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_kesalahan_ditampilkan_dan_tombol_simpan_nonaktif(): void
    {
        Livewire::test(ImporMurid::class)
            ->set('berkas', $this->unggahan([$this->barisImpor(['nik' => '123'])]))
            ->assertSee('Baris 2: NIK harus 16 angka.')
            ->assertActionVisible('simpan')
            ->assertActionDisabled('simpan');

        $this->assertSame(0, Murid::query()->count());
    }

    public function test_berkas_tidak_sah_menampilkan_pesan_dan_berkas_sementara_dihapus(): void
    {
        Livewire::test(ImporMurid::class)
            ->set('berkas', UploadedFile::fake()->createWithContent('murid.xlsx', "Nama,Jenis Kelamin\nBudi,L\n"))
            ->assertSee('harus berformat .xlsx')
            ->assertSet('baris', [])
            ->assertActionHidden('simpan');

        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_berkas_lebih_dari_5_mb_ditolak_oleh_halaman(): void
    {
        Livewire::test(ImporMurid::class)
            ->set('berkas', UploadedFile::fake()->create('besar.xlsx', 6000))
            ->assertSee('Berkas lebih dari 5 MB.')
            ->assertSet('baris', []);
    }

    public function test_mengganti_tahun_memeriksa_ulang_kelas(): void
    {
        $tahunLain = $this->buatTahun(2027);
        $this->buatKelas($tahunLain, 'C1');

        Livewire::test(ImporMurid::class)
            ->set('berkas', $this->unggahan([$this->barisImpor(['kelas' => 'C1'])]))
            ->assertSee('Kelas "C1" tidak ada di tahun ajaran 2026/2027.')
            ->set('tahunId', $tahunLain->id)
            ->assertDontSee('tidak ada di tahun ajaran')
            ->assertActionEnabled('simpan')
            ->callAction('simpan')
            ->assertNotified('Impor selesai.');

        $murid = Murid::query()->sole();
        $this->assertSame('C1', $murid->penempatan()->sole()->kelas->nama);
    }

    public function test_data_berubah_sejak_pratinjau_menampilkan_kesalahan_terbaru_dan_tidak_menyimpan(): void
    {
        $halaman = Livewire::test(ImporMurid::class)
            ->set('berkas', $this->unggahan([$this->barisImpor(['nik' => '3215010101200001'])]))
            ->assertActionEnabled('simpan');

        $this->buatMurid(['nama_lengkap' => 'Pendahulu', 'nik' => '3215010101200001']);

        $halaman->callAction('simpan')
            ->assertNotified('Impor tidak disimpan')
            ->assertSee('sudah dipakai murid Pendahulu')
            ->assertActionDisabled('simpan');

        $this->assertSame(1, Murid::query()->count());
    }

    public function test_batalkan_membuang_baris(): void
    {
        Livewire::test(ImporMurid::class)
            ->set('berkas', $this->unggahan([$this->barisImpor()]))
            ->assertCount('baris', 1)
            ->call('batalkan')
            ->assertSet('baris', [])
            ->assertActionHidden('simpan');
    }

    public function test_peran_tanpa_izin_impor_tidak_dapat_membuka_halaman(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());

            $this->get('/staf/impor-murid')->assertForbidden();
        }

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create());
        $this->get('/staf/impor-murid')->assertForbidden();
    }

    public function test_operator_dan_admin_membuka_halaman(): void
    {
        foreach ([PeranBawaan::Operator, PeranBawaan::Admin] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create());

            $this->get('/staf/impor-murid')->assertOk()->assertSee('Impor Murid');
        }
    }
}
