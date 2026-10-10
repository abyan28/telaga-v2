<?php

namespace Tests\Feature\Rbac;

use App\Models\Pengguna;
use App\Models\RiwayatPenempatanSiswa;
use App\Models\Siswa;
use App\Support\Rbac\LingkupData;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\Concerns\MembuatDataAkademik;
use Tests\TestCase;

class LingkupDataTest extends TestCase
{
    use MembuatDataAkademik, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacSeeder::class);
        $this->travelTo('2026-10-12');
    }

    private function guru(): Pengguna
    {
        return Pengguna::factory()->denganRole(RoleBawaan::GURU)->create();
    }

    private function wali(): Pengguna
    {
        return Pengguna::factory()->denganRole(RoleBawaan::WALI_MURID)->create();
    }

    private function bisaLihat(Pengguna $p, Siswa $s): bool
    {
        return Gate::forUser($p)->allows('view', $s);
    }

    public function test_guru_hanya_melihat_siswa_di_kelas_yang_diampu(): void
    {
        $kelasA = $this->buatKelas('Kelompok A');
        $kelasB = $this->buatKelas('Kelompok B');
        $guruA = $this->guru();
        $this->tugaskanGuru($guruA, $kelasA);
        $siswaA = $this->buatSiswa($kelasA);
        $siswaB = $this->buatSiswa($kelasB);

        $this->assertTrue($this->bisaLihat($guruA, $siswaA));
        $this->assertFalse($this->bisaLihat($guruA, $siswaB), 'akses lintas kelas ditolak');
        $this->assertSame([$siswaA->id_siswa], app(LingkupData::class)->kueriSiswa($guruA, 'siswa.siswa.lihat')->pluck('id_siswa')->all());
    }

    public function test_guru_pendamping_juga_mengakses_kelasnya_tetapi_bukan_wali_kelas(): void
    {
        $kelas = $this->buatKelas('Kelompok A');
        $pendamping = $this->guru();
        $this->tugaskanGuru($pendamping, $kelas, 'guru_pendamping');
        $siswa = $this->buatSiswa($kelas);

        $this->assertTrue($this->bisaLihat($pendamping, $siswa));
        $this->assertFalse(app(LingkupData::class)->adalahWaliKelas($pendamping, $kelas->id_kelas));

        $wali = $this->guru();
        $this->tugaskanGuru($wali, $kelas, 'wali_kelas');
        $this->assertTrue(app(LingkupData::class)->adalahWaliKelas($wali, $kelas->id_kelas));
    }

    public function test_penugasan_berakhir_atau_belum_mulai_tidak_memberi_akses(): void
    {
        $kelas = $this->buatKelas('Kelompok A');
        $siswa = $this->buatSiswa($kelas);

        $berakhir = $this->guru();
        $this->tugaskanGuru($berakhir, $kelas, 'wali_kelas', '2026-07-01', '2026-09-30');
        $belumMulai = $this->guru();
        $this->tugaskanGuru($belumMulai, $kelas, 'wali_kelas', '2026-11-01');
        $tanpaPenugasan = $this->guru();

        $this->assertFalse($this->bisaLihat($berakhir, $siswa));
        $this->assertFalse($this->bisaLihat($belumMulai, $siswa));
        $this->assertFalse($this->bisaLihat($tanpaPenugasan, $siswa));
    }

    public function test_siswa_yang_sudah_pindah_kelas_tidak_terlihat_oleh_guru_kelas_lama(): void
    {
        $kelasA = $this->buatKelas('Kelompok A');
        $kelasB = $this->buatKelas('Kelompok B');
        $guruA = $this->guru();
        $this->tugaskanGuru($guruA, $kelasA);
        $siswa = $this->buatSiswa($kelasA);

        RiwayatPenempatanSiswa::query()->where('id_siswa', $siswa->id_siswa)->update(['status' => 'selesai', 'tanggal_selesai' => '2026-10-01']);
        RiwayatPenempatanSiswa::query()->create(['id_siswa' => $siswa->id_siswa, 'id_kelas' => $kelasB->id_kelas, 'tanggal_mulai' => '2026-10-02', 'status' => 'aktif']);

        $this->assertFalse($this->bisaLihat($guruA, $siswa));
    }

    public function test_wali_hanya_melihat_anak_dengan_hubungan_terverifikasi(): void
    {
        $wali = $this->wali();
        $anakSah = $this->buatSiswa();
        $anakMenunggu = $this->buatSiswa();
        $anakOrangLain = $this->buatSiswa();
        $this->hubungkanWali($wali, $anakSah);
        $this->hubungkanWali($wali, $anakMenunggu, 'menunggu');
        $this->hubungkanWali($this->wali(), $anakOrangLain);

        $this->assertTrue($this->bisaLihat($wali, $anakSah));
        $this->assertFalse($this->bisaLihat($wali, $anakMenunggu), 'hubungan belum terverifikasi tidak sah');
        $this->assertFalse($this->bisaLihat($wali, $anakOrangLain), 'menebak ID anak lain ditolak');
    }

    public function test_admin_sekolah_melihat_semua_dan_wali_tidak_boleh_mengubah(): void
    {
        $admin = Pengguna::factory()->denganRole(RoleBawaan::ADMIN_SEKOLAH)->create();
        $wali = $this->wali();
        $siswa = $this->buatSiswa($this->buatKelas('Kelompok A'));
        $this->hubungkanWali($wali, $siswa);

        $this->assertTrue($this->bisaLihat($admin, $siswa));
        $this->assertTrue(Gate::forUser($admin)->allows('update', $siswa));
        $this->assertFalse(Gate::forUser($wali)->allows('update', $siswa));
        $this->assertFalse(Gate::forUser($wali)->allows('create', Siswa::class));
        $this->assertTrue(Gate::forUser($admin)->allows('create', Siswa::class));
    }

    public function test_guru_hanya_mengubah_kesehatan_di_kelasnya_dan_wali_hanya_melihat(): void
    {
        $kelas = $this->buatKelas('Kelompok A');
        $guru = $this->guru();
        $this->tugaskanGuru($guru, $kelas);
        $dalam = $this->buatSiswa($kelas);
        $luar = $this->buatSiswa($this->buatKelas('Kelompok B'));
        $wali = $this->wali();
        $this->hubungkanWali($wali, $dalam);

        $this->assertTrue(Gate::forUser($guru)->allows('ubahKesehatan', $dalam));
        $this->assertFalse(Gate::forUser($guru)->allows('ubahKesehatan', $luar));
        $this->assertTrue(Gate::forUser($wali)->allows('lihatKesehatan', $dalam));
        $this->assertFalse(Gate::forUser($wali)->allows('ubahKesehatan', $dalam));
    }

    public function test_akun_ditangguhkan_kehilangan_lingkup(): void
    {
        $kelas = $this->buatKelas('Kelompok A');
        $guru = Pengguna::factory()->status('ditangguhkan')->denganRole(RoleBawaan::GURU)->create();
        $this->tugaskanGuru($guru, $kelas);
        $siswa = $this->buatSiswa($kelas);

        $this->assertFalse($this->bisaLihat($guru, $siswa));
    }

    public function test_pengguna_tanpa_role_tidak_punya_akses(): void
    {
        $tanpa = Pengguna::factory()->create();

        $this->assertFalse($this->bisaLihat($tanpa, $this->buatSiswa()));
        $this->assertSame([], app(LingkupData::class)->kueriSiswa($tanpa, 'siswa.siswa.lihat')->pluck('id_siswa')->all());
    }
}
