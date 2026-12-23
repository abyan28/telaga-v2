<?php

namespace Tests\Feature\Wali;

use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Portal\PemilihAnak;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Portal\AnakWali;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Beranda portal wali: anak yang tertaut, pemilih anak, dan batas data (spec 2.7).
 */
class PortalBerandaTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Ibu Siti']);
    }

    /**
     * Murid tertaut ke akun wali ini, dengan penempatan di kelas bila diberikan.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function anak(string $nama, ?string $kelas = null, array $ubah = [], ?Akun $wali = null): Murid
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama] + $ubah);
        ($wali ?? $this->wali)->anak()->attach($murid->id);

        if ($kelas !== null) {
            $tahun = TahunAjaran::query()->first() ?? $this->buatTahun(2026, StatusTahunAjaran::Aktif);
            $kelasModel = Kelas::query()->where('nama', $kelas)->first() ?? $this->buatKelas($tahun, $kelas);
            $this->tempatkan($murid, $kelasModel, '2026-07-12');
        }

        return $murid;
    }

    /** Id anak yang sedang terpilih untuk wali uji, dibaca ulang setiap kali dipanggil. */
    private function idTerpilih(): ?int
    {
        return app(AnakWali::class)->terpilih($this->wali)['id'] ?? null;
    }

    public function test_daftar_hanya_anak_yang_tertaut_berurutan_nama_dengan_kelas_atau_status(): void
    {
        $this->anak('Zahra', 'A1');
        $this->anak('Bima', null, ['status' => StatusMurid::Lulus]);
        $this->buatMurid(['nama_lengkap' => 'Anak Orang Lain']);

        $daftar = app(AnakWali::class)->daftar($this->wali);

        $this->assertSame(['Bima', 'Zahra'], array_column($daftar, 'nama'));
        $this->assertSame(['Lulus', 'A1'], array_column($daftar, 'kelas'));
    }

    public function test_terpilih_jatuh_ke_anak_pertama_jika_sesi_kosong_atau_berisi_anak_orang_lain(): void
    {
        $this->anak('Zahra');
        $bima = $this->anak('Bima');
        $orangLain = $this->buatMurid();

        $this->assertSame($bima->id, $this->idTerpilih());

        session([AnakWali::KUNCI_SESI => $orangLain->id]);
        $this->assertEquals($bima->id, $this->idTerpilih());

        $this->assertNull(app(AnakWali::class)->terpilih(Akun::factory()->berperan(PeranBawaan::Wali)->create()));
    }

    public function test_pilih_menyimpan_di_sesi_dan_menolak_anak_akun_lain(): void
    {
        $this->anak('Bima');
        $zahra = $this->anak('Zahra');
        $orangLain = $this->buatMurid();

        app(AnakWali::class)->pilih($this->wali, $zahra->id);
        $this->assertSame($zahra->id, session(AnakWali::KUNCI_SESI));
        $this->assertSame($zahra->id, app(AnakWali::class)->terpilih($this->wali)['id']);

        try {
            app(AnakWali::class)->pilih($this->wali, $orangLain->id);
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame($zahra->id, session(AnakWali::KUNCI_SESI));
        }
    }

    public function test_wali_satu_anak_melihat_beranda_anak_itu_tanpa_kartu_data_anak(): void
    {
        $this->anak('Aisyah Putri', 'A1', ['nama_panggilan' => 'Aisyah', 'nis' => '2026001']);
        $this->actingAs($this->wali);

        // Biodata anak pindah ke Profil Anak (Task 14.26); Beranda hanya memuat ringkasan dengan nama depan anak.
        Livewire::test(BerandaWali::class)
            ->assertSee('Semua tagihan Aisyah lunas')
            ->assertDontSee('Data Anak')
            ->assertDontSee('2026001')
            ->assertDontSee('aria-haspopup="listbox"', false);
    }

    public function test_wali_dua_anak_berpindah_anak_dan_pilihan_bertahan(): void
    {
        $this->anak('Bima Santoso', 'A1');
        $this->anak('Zahra Santoso', 'B1');
        $this->actingAs($this->wali);
        $zahra = $this->wali->anak()->where('nama_lengkap', 'Zahra Santoso')->value('murid.id');

        Livewire::test(BerandaWali::class)->assertSee('Semua tagihan Bima lunas');

        // Chip anak di bilah atas memilih anak lalu memuat ulang halaman yang sama (Task 14.24).
        Livewire::test(PemilihAnak::class)
            ->assertSee('Bima Santoso')
            ->assertSee('Zahra Santoso')
            ->call('pilih', $zahra)
            ->assertRedirect();
        Livewire::test(BerandaWali::class)->assertSee('Semua tagihan Zahra lunas');

        // Muat ulang halaman memakai anak yang sama.
        $this->get('/portal')->assertOk()->assertSee('Semua tagihan Zahra lunas');
    }

    public function test_id_anak_orang_lain_ditolak_dan_tidak_mengubah_pilihan(): void
    {
        $bima = $this->anak('Bima Santoso');
        $orangLain = $this->buatMurid(['nama_lengkap' => 'Rahasia Orang Lain']);
        $this->actingAs($this->wali);

        Livewire::test(PemilihAnak::class)
            ->call('pilih', $orangLain->id)
            ->assertForbidden();
        Livewire::test(BerandaWali::class)->assertDontSee('Rahasia Orang Lain');

        $this->assertNull(session(AnakWali::KUNCI_SESI));
        $this->assertSame($bima->id, app(AnakWali::class)->terpilih($this->wali)['id']);
    }

    public function test_akun_tanpa_anak_aktif_melihat_beranda_calon_wali(): void
    {
        $this->actingAs($this->wali);

        $this->get('/portal')->assertOk()
            ->assertSee('Belum ada pendaftaran')
            ->assertSee(route('portal.pendaftaran'), false)
            ->assertDontSee(route('portal.tagihan'), false);
    }

    public function test_data_sensitif_anak_tidak_tampil_di_beranda(): void
    {
        $this->anak('Aisyah Putri', 'A1', ['nik' => '3215010101200001', 'alamat_jalan' => 'Jl. Rahasia 99', 'ayah_nama' => 'Nama Ayah Rahasia']);
        $this->actingAs($this->wali);

        $this->get('/portal')->assertOk()
            ->assertSee('Aisyah Putri')
            ->assertDontSee('3215010101200001')
            ->assertDontSee('Jl. Rahasia 99')
            ->assertDontSee('Nama Ayah Rahasia');
    }

    public function test_tamu_diarahkan_ke_login_dan_akun_staf_yang_juga_wali_dapat_membuka(): void
    {
        $this->get('/portal')->assertRedirect(route('login'));

        $guruWali = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();
        $this->anak('Anak Guru', null, [], $guruWali);

        $this->actingAs($guruWali)->get('/portal')->assertOk()->assertSee('Anak Guru');
    }

    public function test_wali_hanya_melihat_anak_miliknya(): void
    {
        $this->anak('Anak Bersama');
        $ibu = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->anak('Anak Ibu', null, [], $ibu);
        $this->anak('Anak Ayah', null, [], $this->wali);

        $this->assertSame(['Anak Ibu'], array_column(app(AnakWali::class)->daftar($ibu), 'nama'));
        $this->assertSame(['Anak Ayah', 'Anak Bersama'], array_column(app(AnakWali::class)->daftar($this->wali), 'nama'));
    }
}
