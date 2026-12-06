<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SimpanProfilPegawai;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Sistem\StatusKepegawaian;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\ProfilPegawai;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Profil pegawai: pembuatan saat pertama diisi, perubahan, aturan isian, NIK unik, izin, akun wali, dan kolom lama (spec 4A.5).
 */
class ProfilPegawaiTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    private function guru(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Siti Aminah']);
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge([
            'jabatan' => 'Guru Kelompok B',
            'nip' => '198001012005012001',
            'gelar' => 'S.Pd',
            'nik' => '3215010101800001',
            'nuptk' => '1234567890123456',
            'jenis_kelamin' => 'P',
            'tempat_lahir' => 'Karawang',
            'tanggal_lahir' => '1980-01-01',
            'pendidikan_terakhir' => 'd4_s1',
            'jurusan' => 'PGRA',
            'status_kepegawaian' => 'gty',
            'mulai_mengajar' => '2010-07-12',
            'sertifikasi_pendidik' => true,
            'alamat' => 'Jl. Melati No. 3',
        ], $ubah);
    }

    public function test_profil_dibuat_saat_pertama_kali_disimpan_dan_tercatat(): void
    {
        $guru = $this->guru();
        $this->assertNull($guru->profilPegawai);

        $profil = app(SimpanProfilPegawai::class)->handle($this->operator(), $guru, $this->isian());

        $this->assertSame($guru->id, $profil->akun_id);
        $this->assertSame('Guru Kelompok B', $profil->jabatan);
        $this->assertSame(StatusKepegawaian::Gty, $profil->status_kepegawaian);
        $this->assertSame(PendidikanOrangTua::D4S1, $profil->pendidikan_terakhir);
        $this->assertTrue($profil->sertifikasi_pendidik);
        $this->assertSame('2010-07-12', $profil->mulai_mengajar->toDateString());
        $this->assertSame('Siti Aminah, S.Pd', $profil->namaDenganGelar());

        $log = LogAktivitas::query()->where('aksi', 'tambah')->sole();
        $this->assertSame('profil_pegawai', $log->subjek_tipe);
        $this->assertSame("membuat profil pegawai {$guru->nama}", $log->keterangan);
    }

    public function test_profil_yang_ada_diubah_tanpa_membuat_baris_baru_dan_hanya_perubahan_dicatat(): void
    {
        $guru = $this->guru();
        $operator = $this->operator();
        app(SimpanProfilPegawai::class)->handle($operator, $guru, $this->isian());

        app(SimpanProfilPegawai::class)->handle($operator, $guru, ['jabatan' => 'Wali Kelas B']);

        $this->assertSame(1, ProfilPegawai::query()->count());
        $profil = $guru->fresh()->profilPegawai;
        $this->assertSame('Wali Kelas B', $profil->jabatan);
        $this->assertSame('198001012005012001', $profil->nip, 'Isian yang tidak dikirim tetap.');

        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['jabatan' => 'Guru Kelompok B'], $log->nilai_lama);
        $this->assertSame(['jabatan' => 'Wali Kelas B'], $log->nilai_baru);

        // Disimpan ulang tanpa perubahan tidak menambah log.
        app(SimpanProfilPegawai::class)->handle($operator, $guru, ['jabatan' => 'Wali Kelas B']);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'ubah')->count());
    }

    public function test_semua_isian_tidak_wajib_dan_teks_kosong_menjadi_null(): void
    {
        $guru = $this->guru();

        $profil = app(SimpanProfilPegawai::class)->handle($this->operator(), $guru, ['jabatan' => '  ', 'nik' => '', 'nip' => ' 123 ']);

        $this->assertNull($profil->jabatan);
        $this->assertNull($profil->nik);
        $this->assertSame('123', $profil->nip);
    }

    public function test_isian_yang_dikosongkan_menjadi_null(): void
    {
        $guru = $this->guru();
        $operator = $this->operator();
        app(SimpanProfilPegawai::class)->handle($operator, $guru, $this->isian());

        app(SimpanProfilPegawai::class)->handle($operator, $guru, ['nik' => '', 'status_kepegawaian' => null]);

        $profil = $guru->fresh()->profilPegawai;
        $this->assertNull($profil->nik);
        $this->assertNull($profil->status_kepegawaian);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianSalah(): array
    {
        return [
            'NIK bukan 16 angka' => [['nik' => '12345'], 'nik'],
            'NIK berisi huruf' => [['nik' => '32150101018000ab'], 'nik'],
            'NUPTK berisi huruf' => [['nuptk' => '12ab'], 'nuptk'],
            'jenis kelamin tidak dikenal' => [['jenis_kelamin' => 'X'], 'jenis_kelamin'],
            'status kepegawaian tidak dikenal' => [['status_kepegawaian' => 'honorer'], 'status_kepegawaian'],
            'pendidikan tidak dikenal' => [['pendidikan_terakhir' => 'sma_dulu'], 'pendidikan_terakhir'],
            'tanggal lahir masa depan' => [['tanggal_lahir' => '2999-01-01'], 'tanggal_lahir'],
            'jabatan terlalu panjang' => [['jabatan' => str_repeat('a', 101)], 'jabatan'],
            'NIP terlalu panjang' => [['nip' => str_repeat('1', 31)], 'nip'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianSalah')]
    public function test_isian_yang_salah_ditolak(array $ubah, string $kolom): void
    {
        $this->expectException(ValidationException::class);

        try {
            app(SimpanProfilPegawai::class)->handle($this->operator(), $this->guru(), $this->isian($ubah));
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolom, $e->errors());
            $this->assertSame(0, ProfilPegawai::query()->count());

            throw $e;
        }
    }

    public function test_pesan_nik_salah_berbahasa_indonesia(): void
    {
        try {
            app(SimpanProfilPegawai::class)->handle($this->operator(), $this->guru(), ['nik' => '12345']);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['NIK harus 16 angka.'], $e->errors()['nik']);
        }
    }

    public function test_nik_tidak_boleh_sama_dengan_pegawai_lain_tetapi_boleh_pada_profilnya_sendiri(): void
    {
        $operator = $this->operator();
        $pertama = $this->guru();
        $kedua = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(SimpanProfilPegawai::class)->handle($operator, $pertama, $this->isian());

        // Menyimpan ulang NIK yang sama pada profil sendiri lolos.
        app(SimpanProfilPegawai::class)->handle($operator, $pertama, $this->isian(['jabatan' => 'Kepala RA']));

        try {
            app(SimpanProfilPegawai::class)->handle($operator, $kedua, $this->isian());
            $this->fail('NIK ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['NIK ini sudah dipakai pegawai lain.'], $e->errors()['nik']);
        }
    }

    public function test_database_menjaga_nik_dan_akun_unik(): void
    {
        $operator = $this->operator();
        $guru = $this->guru();
        app(SimpanProfilPegawai::class)->handle($operator, $guru, $this->isian());

        $this->expectException(QueryException::class);
        ProfilPegawai::query()->create(['akun_id' => $guru->id]);
    }

    public function test_akun_wali_tidak_punya_profil_pegawai(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->expectException(AuthorizationException::class);

        try {
            app(SimpanProfilPegawai::class)->handle($this->operator(), $wali, $this->isian());
        } finally {
            $this->assertSame(0, ProfilPegawai::query()->count());
        }
    }

    public function test_akun_yang_juga_berperan_staf_boleh_punya_profil(): void
    {
        $guruWali = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();

        app(SimpanProfilPegawai::class)->handle($this->operator(), $guruWali, $this->isian());

        $this->assertSame(1, ProfilPegawai::query()->count());
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanIzin(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Operator' => [PeranBawaan::Operator, true],
            'Kepala RA' => [PeranBawaan::KepalaRa, false],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
            'Wali' => [PeranBawaan::Wali, false],
        ];
    }

    #[DataProvider('peranDanIzin')]
    public function test_hanya_pemegang_izin_yang_dapat_menyimpan_profil(PeranBawaan $peran, bool $boleh): void
    {
        $pelaku = Akun::factory()->berperan($peran)->create();
        $guru = $this->guru();

        if (! $boleh) {
            $this->expectException(AuthorizationException::class);
        }

        app(SimpanProfilPegawai::class)->handle($pelaku, $guru, $this->isian());

        $this->assertSame($boleh ? 1 : 0, ProfilPegawai::query()->count());
    }

    public function test_guru_tidak_dapat_mengubah_profilnya_sendiri(): void
    {
        $guru = $this->guru();

        $this->expectException(AuthorizationException::class);

        app(SimpanProfilPegawai::class)->handle($guru, $guru, $this->isian());
    }

    public function test_kolom_nip_dan_jabatan_tidak_ada_lagi_di_akun(): void
    {
        $this->assertFalse(Schema::hasColumn('akun', 'nip'));
        $this->assertFalse(Schema::hasColumn('akun', 'jabatan'));
        $this->assertTrue(Schema::hasTable('profil_pegawai'));
        $this->assertNotContains('nip', (new Akun)->getFillable());
        $this->assertNotContains('jabatan', (new Akun)->getFillable());
    }

    public function test_menyimpan_profil_tidak_mengubah_data_akun(): void
    {
        $guru = $this->guru();
        $sebelum = DB::table('akun')->where('id', $guru->id)->first();

        app(SimpanProfilPegawai::class)->handle($this->operator(), $guru, $this->isian());

        $this->assertEquals($sebelum, DB::table('akun')->where('id', $guru->id)->first());
    }
}
