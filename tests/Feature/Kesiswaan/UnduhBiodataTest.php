<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Profil;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Sistem\Pegawai\Pages\LihatPegawai;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Support\Rapor\SusunBukuInduk;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Unduh Biodata (PDF) murid dan pegawai (Task 14.21): izin dan batas data, isi lembar, dan log unduhan.
 */
class UnduhBiodataTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private Murid $muridA;

    private Murid $muridB;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');

        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->kelasA = $this->buatKelas($tahun, 'A1');
        $this->kelasB = $this->buatKelas($tahun, 'A2');
        $this->muridA = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $this->muridB = $this->buatMurid(['nama_lengkap' => 'Budi Santoso']);
        $this->tempatkan($this->muridA, $this->kelasA, '2026-07-12');
        $this->tempatkan($this->muridB, $this->kelasB, '2026-07-12');
    }

    public function test_operator_mengunduh_biodata_murid_sebagai_pdf_dan_tercatat_di_log(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $respons = $this->actingAs($operator)->get(route('biodata-murid.unduh', $this->muridA));

        $respons->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $respons->getContent());
        $this->assertStringContainsString('biodata-aisyah-putri.pdf', (string) $respons->headers->get('Content-Disposition'));

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame($operator->id, $log->akun_id);
        $this->assertSame('mengunduh Biodata Aisyah Putri', $log->keterangan);
        $this->assertSame('biodata_murid', $log->data_tambahan['jenis']);
    }

    public function test_semua_peran_pemegang_izin_data_lengkap_boleh_mengunduh(): void
    {
        foreach ([PeranBawaan::Admin, PeranBawaan::KepalaRa, PeranBawaan::Bendahara] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())
                ->get(route('biodata-murid.unduh', $this->muridB))->assertOk();
        }
    }

    public function test_guru_hanya_mengunduh_biodata_murid_kelas_yang_diampunya(): void
    {
        $guru = $this->buatGuru('Bu Siti');
        $this->buatPenugasan($this->kelasA, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->actingAs($guru)->get(route('biodata-murid.unduh', $this->muridA))->assertOk();
        $this->actingAs($guru)->get(route('biodata-murid.unduh', $this->muridB))->assertNotFound();
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->count());
    }

    public function test_akun_tanpa_izin_data_lengkap_ditolak_dan_tidak_ada_log(): void
    {
        $this->actingAs(Akun::factory()->create())->get(route('biodata-murid.unduh', $this->muridA))->assertNotFound();
        $this->assertSame(0, LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->count());
    }

    public function test_tamu_diarahkan_ke_halaman_masuk(): void
    {
        $this->get(route('biodata-murid.unduh', $this->muridA))->assertRedirect(route('login'));
    }

    public function test_lembar_biodata_tanpa_nomor_urut_dan_berjudul_biodata(): void
    {
        $susun = app(SusunBukuInduk::class);
        $tahun = $susun->tahunBiodata($this->muridA);

        $this->assertNotNull($tahun);
        $this->assertSame('2026/2027', $tahun->nama);

        $biodata = view('cetak.buku-induk', ['isi' => [...$susun->profil($this->muridA, $tahun, 0), 'biodata' => true]])->render();
        $bukuInduk = view('cetak.buku-induk', ['isi' => $susun->profil($this->muridA, $tahun, 7)])->render();

        $this->assertStringContainsString('LEMBAR BIODATA PESERTA DIDIK', $biodata);
        $this->assertStringNotContainsString('NO. URUT', $biodata);
        $this->assertStringContainsString('Aisyah Putri', $biodata);
        $this->assertStringContainsString('LEMBAR BUKU INDUK PESERTA DIDIK', $bukuInduk);
        $this->assertStringContainsString('NO. URUT', $bukuInduk);
    }

    public function test_tahun_biodata_murid_tanpa_kelas_memakai_tahun_aktif_dan_tanpa_tahun_ajaran_gagal_dengan_pesan(): void
    {
        $tanpaKelas = $this->buatMurid(['nama_lengkap' => 'Cici Tanpa Kelas']);
        $this->assertSame('2026/2027', app(SusunBukuInduk::class)->tahunBiodata($tanpaKelas)?->nama);

        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($operator)->get(route('biodata-murid.unduh', $tanpaKelas))->assertOk();

        DB::table('penempatan_kelas')->delete();
        DB::table('kelas')->delete();
        DB::table('semester')->delete();
        TahunAjaran::query()->delete();

        $this->actingAs($operator)->get(route('biodata-murid.unduh', $tanpaKelas))->assertStatus(422);
    }

    public function test_tombol_unduh_biodata_di_profil_murid_mengikuti_izin(): void
    {
        $guru = $this->buatGuru('Bu Siti');
        $this->buatPenugasan($this->kelasA, $guru, JenisPenugasan::WaliKelas, '2026-07-12');

        $this->actingAs($guru);
        Livewire::test(LihatMurid::class, ['record' => $this->muridA->id])->assertActionVisible('unduhBiodata');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());
        Livewire::test(LihatMurid::class, ['record' => $this->muridB->id])->assertActionVisible('unduhBiodata');
    }

    public function test_operator_mengunduh_biodata_pegawai_dan_tercatat_di_log(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $pegawai = Pegawai::query()->create(['nama' => 'Siti Aminah', 'gelar' => 'S.Pd', 'jabatan' => 'Guru Kelas', 'nik' => '3215010101900001', 'alamat' => 'Jl. Melati 1']);

        $respons = $this->actingAs($operator)->get(route('biodata-pegawai.unduh', $pegawai));

        $respons->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', (string) $respons->getContent());

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('mengunduh Biodata pegawai Siti Aminah', $log->keterangan);
        $this->assertSame('biodata_pegawai', $log->data_tambahan['jenis']);
    }

    public function test_pegawai_hanya_mengunduh_biodata_sendiri_tanpa_izin_pegawai(): void
    {
        $guru = $this->buatGuru('Bu Siti');
        $sendiri = Pegawai::query()->create(['nama' => 'Bu Siti', 'akun_id' => $guru->id]);
        $lain = Pegawai::query()->create(['nama' => 'Pak Budi']);

        $this->actingAs($guru)->get(route('biodata-pegawai.unduh', $sendiri))->assertOk();
        $this->actingAs($guru)->get(route('biodata-pegawai.unduh', $lain))->assertNotFound();
    }

    public function test_pemegang_data_lengkap_tanpa_izin_pegawai_tidak_boleh_mengunduh_biodata_pegawai_lain(): void
    {
        $pegawai = Pegawai::query()->create(['nama' => 'Pak Budi']);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create())
            ->get(route('biodata-pegawai.unduh', $pegawai))->assertNotFound();
        $this->assertSame(0, LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->count());
    }

    public function test_tombol_unduh_biodata_di_profil_pegawai_dan_profil_sendiri(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $pegawai = Pegawai::query()->create(['nama' => 'Siti Aminah']);

        $this->actingAs($operator);
        Livewire::test(LihatPegawai::class, ['record' => $pegawai->id])->assertActionVisible('unduhBiodata');

        $guru = $this->buatGuru('Bu Siti');
        Pegawai::query()->create(['nama' => 'Bu Siti', 'akun_id' => $guru->id]);
        $this->actingAs($guru);
        Livewire::test(Profil::class)->assertActionVisible('unduhBiodata');

        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($admin);
        Livewire::test(Profil::class)->assertActionHidden('unduhBiodata');
    }
}
