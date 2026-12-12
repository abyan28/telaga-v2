<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\BuatAkunStaf;
use App\Actions\Sistem\HubungkanAkunPegawai;
use App\Actions\Sistem\SimpanPegawai;
use App\Actions\Sistem\UbahAkunStaf;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Sistem\FungsiPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Sistem\StatusKepegawaian;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Peran;
use App\Support\Ekspor\BukuDaftarGtk;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Pegawai (Task 11.12; spec 4A.5): penambahan dengan dan tanpa akun, perubahan termasuk nama, aturan isian, NIK unik,
 * izin, akun wali, penghubungan ke akun, dan nama yang diikuti akun.
 */
class PegawaiTest extends TestCase
{
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    private function admin(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Admin)->create();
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
            'nama' => 'Siti Aminah',
            'jabatan' => 'Guru Kelompok B',
            'fungsi' => 'tendik',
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

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpan(Akun $pelaku, Pegawai|Akun|null $sasaran, array $data): Pegawai
    {
        // Pegawai baru wajib lengkap, jadi isian yang tidak diuji diisi bawaan.
        if ($sasaran === null || ($sasaran instanceof Akun && Pegawai::query()->where('akun_id', $sasaran->id)->doesntExist())) {
            $data = IsianPegawaiUji::lengkap($data);
        }

        return app(SimpanPegawai::class)->handle($pelaku, $sasaran, $data);
    }

    public function test_pegawai_dibuat_dari_akun_saat_pertama_kali_disimpan_dan_tercatat(): void
    {
        $guru = $this->guru();
        $this->assertNull($guru->pegawai);

        $pegawai = $this->simpan($this->operator(), $guru, $this->isian());

        $this->assertSame($guru->id, $pegawai->akun_id);
        $this->assertSame('Guru Kelompok B', $pegawai->jabatan);
        $this->assertSame(StatusKepegawaian::Gty, $pegawai->status_kepegawaian);
        $this->assertSame(PendidikanOrangTua::D4S1, $pegawai->pendidikan_terakhir);
        $this->assertTrue($pegawai->sertifikasi_pendidik);
        $this->assertSame('2010-07-12', $pegawai->mulai_mengajar->toDateString());
        $this->assertSame('Siti Aminah, S.Pd', $pegawai->namaDenganGelar());

        $log = LogAktivitas::query()->where('aksi', 'tambah')->sole();
        $this->assertSame('pegawai', $log->subjek_tipe);
        $this->assertSame('menambah pegawai Siti Aminah', $log->keterangan);
    }

    public function test_pegawai_dari_akun_tanpa_nama_memakai_nama_akun(): void
    {
        $pegawai = $this->simpan($this->operator(), $this->guru(), ['jabatan' => 'Guru']);

        $this->assertSame('Siti Aminah', $pegawai->nama);
    }

    public function test_pegawai_tanpa_akun_ditambah_dengan_nama_wajib(): void
    {
        $pegawai = $this->simpan($this->operator(), null, ['fungsi' => 'tendik', 'nama' => '  Pak Penjaga ', 'jabatan' => 'Penjaga Sekolah', 'no_hp' => '081234567890']);

        $this->assertNull($pegawai->akun_id);
        $this->assertSame('Pak Penjaga', $pegawai->nama);
        $this->assertSame('081234567890', $pegawai->nomorHp());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'tambah')->count());

        try {
            $this->simpan($this->operator(), null, ['jabatan' => 'Penjaga']);
            $this->fail('Nama wajib.');
        } catch (ValidationException $e) {
            $this->assertSame(['Nama pegawai wajib diisi.'], $e->errors()['nama']);
        }

        $this->assertSame(1, Pegawai::query()->count());
    }

    public function test_pegawai_yang_ada_diubah_tanpa_membuat_baris_baru_dan_hanya_perubahan_dicatat(): void
    {
        $guru = $this->guru();
        $operator = $this->operator();
        $this->simpan($operator, $guru, $this->isian());

        $this->simpan($operator, $guru, ['jabatan' => 'Wali Kelas B']);

        $this->assertSame(1, Pegawai::query()->count());
        $pegawai = $guru->fresh()->pegawai;
        $this->assertSame('Wali Kelas B', $pegawai->jabatan);
        $this->assertSame('1234567890123456', $pegawai->nuptk, 'Isian yang tidak dikirim tetap.');

        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['jabatan' => 'Guru Kelompok B'], $log->nilai_lama);
        $this->assertSame(['jabatan' => 'Wali Kelas B'], $log->nilai_baru);

        // Disimpan ulang tanpa perubahan tidak menambah log.
        $this->simpan($operator, $guru, ['jabatan' => 'Wali Kelas B']);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'ubah')->count());
    }

    public function test_mengubah_nama_pegawai_mengubah_nama_akun_yang_terhubung(): void
    {
        $guru = $this->guru();
        $operator = $this->operator();
        $pegawai = $this->simpan($operator, $guru, $this->isian());

        $this->simpan($operator, $pegawai->fresh(), ['nama' => 'Siti Aminah Rahmawati']);

        $this->assertSame('Siti Aminah Rahmawati', $pegawai->fresh()->nama);
        $this->assertSame('Siti Aminah Rahmawati', $guru->fresh()->nama);
        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['nama' => 'Siti Aminah'], $log->nilai_lama);
    }

    public function test_mengubah_nama_akun_di_manajemen_akun_mengubah_nama_pegawai(): void
    {
        $admin = $this->admin();
        $guru = $this->guru();
        $this->simpan($admin, $guru, ['jabatan' => 'Guru']);

        app(UbahAkunStaf::class)->handle($admin, $guru, ['nama' => 'Siti Baru', 'email' => $guru->email, 'no_hp' => '081234567890', 'peran' => [Peran::bawaan(PeranBawaan::Guru)->id]]);

        $this->assertSame('Siti Baru', $guru->fresh()->pegawai->nama);
    }

    public function test_pegawai_berakun_tidak_menyimpan_nomor_hp_sendiri(): void
    {
        $guru = $this->guru();
        $guru->forceFill(['no_hp' => '081111111111'])->save();

        $pegawai = $this->simpan($this->operator(), $guru, ['no_hp' => '089999999999']);

        $this->assertNull($pegawai->no_hp);
        $this->assertSame('081111111111', $pegawai->fresh()->load('akun')->nomorHp());
    }

    public function test_isian_wajib_ditolak_saat_menambah_dan_saat_dikosongkan(): void
    {
        $operator = $this->operator();
        $wajib = ['jenis_kelamin', 'nik', 'tempat_lahir', 'tanggal_lahir', 'no_hp', 'alamat', 'jabatan', 'status_kepegawaian', 'pendidikan_terakhir'];

        try {
            app(SimpanPegawai::class)->handle($operator, null, ['nama' => 'Pak Baru', 'fungsi' => 'tendik']);
            $this->fail('Isian wajib kosong diterima.');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing($wajib, array_keys($e->errors()));
        }

        $penjaga = $this->simpan($operator, null, ['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']);

        foreach ($wajib as $kolom) {
            try {
                $this->simpan($operator, $penjaga, [$kolom => ' ']);
                $this->fail("{$kolom} dapat dikosongkan.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kolom, $e->errors());
            }
        }
    }

    public function test_isian_opsional_boleh_kosong_dan_teks_kosong_menjadi_null(): void
    {
        $guru = $this->guru();
        $operator = $this->operator();
        $this->simpan($operator, $guru, $this->isian());

        $pegawai = $this->simpan($operator, $guru->fresh()->pegawai, ['gelar' => ' M.Pd ', 'nuptk' => '', 'jurusan' => '  ', 'mulai_mengajar' => null]);

        $this->assertSame('M.Pd', $pegawai->gelar);
        $this->assertNull($pegawai->nuptk);
        $this->assertNull($pegawai->jurusan);
        $this->assertNull($pegawai->mulai_mengajar);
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
            'NUPTK 15 angka' => [['nuptk' => str_repeat('1', 15)], 'nuptk'],
            'NUPTK 17 angka' => [['nuptk' => str_repeat('1', 17)], 'nuptk'],
            'fungsi tidak dikenal' => [['fungsi' => 'penjaga'], 'fungsi'],
            'fungsi kosong pada pegawai tanpa akun' => [['fungsi' => null], 'fungsi'],
            'nama terlalu panjang' => [['nama' => str_repeat('a', 101)], 'nama'],
            'nomor HP bukan angka' => [['no_hp' => '0812abc'], 'no_hp'],
            'nomor HP terlalu pendek' => [['no_hp' => '0812'], 'no_hp'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianSalah')]
    public function test_isian_yang_salah_ditolak(array $ubah, string $kolom): void
    {
        try {
            $this->simpan($this->operator(), null, $this->isian($ubah));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolom, $e->errors());
            $this->assertSame(0, Pegawai::query()->count());
        }
    }

    public function test_pesan_nik_salah_berbahasa_indonesia(): void
    {
        try {
            $this->simpan($this->operator(), $this->guru(), ['nik' => '12345']);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['NIK harus 16 angka.'], $e->errors()['nik']);
        }
    }

    public function test_nik_tidak_boleh_sama_dengan_pegawai_lain_tetapi_boleh_pada_dirinya_sendiri(): void
    {
        $operator = $this->operator();
        $pertama = $this->simpan($operator, $this->guru(), $this->isian());

        // Menyimpan ulang NIK yang sama pada pegawai sendiri lolos.
        $this->simpan($operator, $pertama, $this->isian(['jabatan' => 'Kepala RA']));

        foreach ([null, Akun::factory()->berperan(PeranBawaan::Guru)->create()] as $sasaran) {
            try {
                $this->simpan($operator, $sasaran, $this->isian(['nama' => 'Orang Lain']));
                $this->fail('NIK ganda seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertSame(['NIK ini sudah dipakai pegawai lain.'], $e->errors()['nik']);
            }
        }

        $this->assertSame(1, Pegawai::query()->count());
    }

    public function test_database_menjaga_akun_unik_tetapi_pegawai_tanpa_akun_boleh_banyak(): void
    {
        $guru = $this->guru();
        $this->simpan($this->operator(), $guru, $this->isian());

        Pegawai::query()->create(['nama' => 'Penjaga Satu']);
        Pegawai::query()->create(['nama' => 'Penjaga Dua']);
        $this->assertSame(3, Pegawai::query()->count());

        $this->expectException(QueryException::class);
        Pegawai::query()->create(['nama' => 'Ganda', 'akun_id' => $guru->id]);
    }

    public function test_akun_wali_tidak_punya_data_pegawai(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->expectException(AuthorizationException::class);

        try {
            $this->simpan($this->operator(), $wali, $this->isian());
        } finally {
            $this->assertSame(0, Pegawai::query()->count());
        }
    }

    public function test_akun_yang_juga_berperan_staf_boleh_punya_pegawai(): void
    {
        $guruWali = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();

        $this->simpan($this->operator(), $guruWali, $this->isian());

        $this->assertSame(1, Pegawai::query()->count());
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
    public function test_hanya_pemegang_izin_yang_dapat_menambah_dan_mengubah_pegawai(PeranBawaan $peran, bool $boleh): void
    {
        $pelaku = Akun::factory()->berperan($peran)->create();
        $ada = Pegawai::query()->create(['nama' => 'Sudah Ada']);

        if (! $boleh) {
            $this->expectException(AuthorizationException::class);
        }

        $this->simpan($pelaku, null, ['fungsi' => 'tendik', 'nama' => 'Baru']);
        $this->simpan($pelaku, $ada, ['jabatan' => 'Penjaga']);

        $this->assertSame(2, Pegawai::query()->count());
        $this->assertSame('Penjaga', $ada->fresh()->jabatan);
    }

    public function test_guru_tidak_dapat_mengubah_data_pegawainya_sendiri(): void
    {
        $guru = $this->guru();
        $pegawai = Pegawai::query()->create(['akun_id' => $guru->id]);

        $this->expectException(AuthorizationException::class);

        $this->simpan($guru, $pegawai, ['jabatan' => 'Kepala RA']);
    }

    public function test_fungsi_akun_guru_dan_kepala_ra_mengikuti_perannya(): void
    {
        $operator = $this->operator();

        foreach ([PeranBawaan::Guru, PeranBawaan::KepalaRa] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();
            $pegawai = $this->simpan($operator, $akun, ['fungsi' => 'tendik']);

            $this->assertSame(FungsiPegawai::Guru, $pegawai->fresh()->fungsiBerlaku());

            // Fungsi tidak disimpan ganda, jadi pencabutan peran langsung mengubahnya.
            $akun->peran()->sync([Peran::bawaan(PeranBawaan::Operator)->id]);
            $this->assertSame(FungsiPegawai::Tendik, $pegawai->fresh()->fungsiBerlaku());
        }
    }

    public function test_fungsi_akun_bukan_guru_dan_pegawai_tanpa_akun_dipilih_manual(): void
    {
        $operator = $this->operator();
        $guru = $this->simpan($operator, $this->guru(), []);
        $bendahara = $this->simpan($operator, Akun::factory()->berperan(PeranBawaan::Bendahara)->create(), []);
        $honorer = $this->simpan($operator, null, ['nama' => 'Bu Honor', 'fungsi' => 'guru']);
        $penjaga = $this->simpan($operator, null, ['nama' => 'Pak Penjaga', 'fungsi' => 'tendik']);

        $this->assertSame(FungsiPegawai::Tendik, $bendahara->fresh()->fungsiBerlaku());
        $this->assertEqualsCanonicalizing([$guru->id, $honorer->id], Pegawai::query()->berfungsi(FungsiPegawai::Guru)->pluck('id')->all());
        $this->assertEqualsCanonicalizing([$bendahara->id, $penjaga->id], Pegawai::query()->berfungsi(FungsiPegawai::Tendik)->pluck('id')->all());
        $this->assertTrue(BukuDaftarGtk::termasukGuru($honorer->fresh()));

        $this->simpan($operator, $bendahara, ['fungsi' => 'guru']);
        $this->assertSame(FungsiPegawai::Guru, $bendahara->fresh()->fungsiBerlaku());
    }

    public function test_nip_sudah_tidak_ada_dan_jabatan_ada_di_pegawai(): void
    {
        $this->assertFalse(Schema::hasColumn('akun', 'nip'));
        $this->assertFalse(Schema::hasColumn('akun', 'jabatan'));
        $this->assertTrue(Schema::hasTable('pegawai'));
        $this->assertFalse(Schema::hasTable('profil_pegawai'));
        $this->assertTrue(Schema::hasColumns('pegawai', ['nama', 'no_hp', 'akun_id', 'jabatan', 'fungsi']));
        $this->assertFalse(Schema::hasColumn('pegawai', 'nip'));
    }

    public function test_menyimpan_data_pegawai_tidak_mengubah_data_akun_selain_nama(): void
    {
        $guru = $this->guru();
        $sebelum = DB::table('akun')->where('id', $guru->id)->first();

        $this->simpan($this->operator(), $guru, $this->isian());

        $this->assertEquals($sebelum, DB::table('akun')->where('id', $guru->id)->first());
    }

    public function test_pegawai_tanpa_akun_tidak_menjadi_wajib_absen_dan_tidak_ada_di_daftar_akun(): void
    {
        $penjaga = $this->simpan($this->operator(), null, ['fungsi' => 'tendik', 'nama' => 'Pak Penjaga', 'wajib_absen' => true]);

        $this->assertNull($penjaga->akun_id);
        $this->assertSame(0, Akun::query()->where('wajib_absen', true)->count());
    }

    public function test_pegawai_tanpa_akun_dihubungkan_ke_akun_dan_nama_akun_mengikuti(): void
    {
        $operator = $this->operator();
        $penjaga = $this->simpan($operator, null, ['fungsi' => 'tendik', 'nama' => 'Siti Aminah Lengkap', 'no_hp' => '081234567890']);
        $akun = $this->guru();

        $hasil = app(HubungkanAkunPegawai::class)->handle($operator, $penjaga, $akun);

        $this->assertSame($akun->id, $hasil->akun_id);
        $this->assertNull($hasil->no_hp, 'Nomor HP pindah ke akun.');
        $this->assertSame('Siti Aminah Lengkap', $akun->fresh()->nama);
        $this->assertSame('081234567890', $akun->fresh()->no_hp);

        $log = LogAktivitas::query()->where('aksi', 'pegawai.hubungkan')->sole();
        $this->assertSame('pegawai', $log->subjek_tipe);
        $this->assertSame(['akun_id' => null, 'nama_akun' => 'Siti Aminah'], $log->nilai_lama);
    }

    public function test_penghubungan_tidak_menimpa_nomor_hp_akun(): void
    {
        $operator = $this->operator();
        $penjaga = $this->simpan($operator, null, ['fungsi' => 'tendik', 'nama' => 'Siti', 'no_hp' => '081234567890']);
        $akun = $this->guru();
        $akun->forceFill(['no_hp' => '085555555555'])->save();

        app(HubungkanAkunPegawai::class)->handle($operator, $penjaga, $akun);

        $this->assertSame('085555555555', $akun->fresh()->no_hp);
    }

    public function test_akun_yang_sudah_terhubung_ke_pegawai_lain_ditolak(): void
    {
        $operator = $this->operator();
        $akun = $this->guru();
        $pertama = $this->simpan($operator, $akun, ['jabatan' => 'Guru']);
        $kedua = $this->simpan($operator, null, ['fungsi' => 'tendik', 'nama' => 'Pegawai Lain']);

        try {
            app(HubungkanAkunPegawai::class)->handle($operator, $kedua, $akun);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['Akun ini sudah terhubung ke pegawai lain.'], $e->errors()['akun_id']);
        }

        $this->assertNull($kedua->fresh()->akun_id);
        $this->assertSame($akun->id, $pertama->fresh()->akun_id);
    }

    public function test_pegawai_yang_sudah_punya_akun_tidak_dapat_dihubungkan_lagi(): void
    {
        $operator = $this->operator();
        $pegawai = $this->simpan($operator, $this->guru(), ['jabatan' => 'Guru']);
        $lain = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->expectException(ValidationException::class);

        app(HubungkanAkunPegawai::class)->handle($operator, $pegawai, $lain);
    }

    public function test_akun_wali_dapat_dihubungkan_ke_pegawai_karena_satu_orang_satu_akun(): void
    {
        $operator = $this->operator();
        $penjaga = $this->simpan($operator, null, ['fungsi' => 'tendik', 'nama' => 'Pak Penjaga']);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Pak Budi']);

        app(HubungkanAkunPegawai::class)->handle($operator, $penjaga, $wali);

        $this->assertSame($wali->id, $penjaga->fresh()->akun_id);
        $this->assertSame('Pak Penjaga', $wali->fresh()->nama);
    }

    public function test_yang_tidak_berizin_tidak_dapat_menghubungkan_akun(): void
    {
        $penjaga = Pegawai::query()->create(['nama' => 'Pak Penjaga']);
        $akun = $this->guru();

        $this->expectException(AuthorizationException::class);

        app(HubungkanAkunPegawai::class)->handle(Akun::factory()->berperan(PeranBawaan::Bendahara)->create(), $penjaga, $akun);
    }

    public function test_admin_membuat_akun_dari_pegawai_tanpa_akun(): void
    {
        $this->travelTo('2026-12-10 09:00');
        $admin = $this->admin();
        $penjaga = $this->simpan($admin, null, ['fungsi' => 'tendik', 'nama' => 'Pak Penjaga', 'no_hp' => '081234567890']);

        $akun = app(HubungkanAkunPegawai::class)->buatAkun($admin, $penjaga, ['email' => 'penjaga@contoh.test', 'peran' => [Peran::bawaan(PeranBawaan::Operator)->id]]);

        $this->assertSame('Pak Penjaga', $akun->nama);
        $this->assertSame('081234567890', $akun->no_hp);
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertSame($akun->id, $penjaga->fresh()->akun_id);
        $this->assertNull($penjaga->fresh()->no_hp);
    }

    public function test_operator_tidak_dapat_membuat_akun_dari_pegawai(): void
    {
        $operator = $this->operator();
        $penjaga = $this->simpan($operator, null, ['fungsi' => 'tendik', 'nama' => 'Pak Penjaga']);
        $jumlahAkun = Akun::query()->count();

        try {
            app(HubungkanAkunPegawai::class)->buatAkun($operator, $penjaga, ['email' => 'penjaga@contoh.test', 'peran' => [Peran::bawaan(PeranBawaan::Guru)->id]]);
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame($jumlahAkun, Akun::query()->count());
            $this->assertNull($penjaga->fresh()->akun_id);
        }
    }

    public function test_pembuatan_akun_yang_gagal_tidak_meninggalkan_hubungan(): void
    {
        $admin = $this->admin();
        $penjaga = $this->simpan($admin, null, ['fungsi' => 'tendik', 'nama' => 'Pak Penjaga']);
        $jumlahAkun = Akun::query()->count();

        try {
            app(HubungkanAkunPegawai::class)->buatAkun($admin, $penjaga, ['email' => $admin->email, 'peran' => [Peran::bawaan(PeranBawaan::Guru)->id]]);
            $this->fail('Email ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        $this->assertSame($jumlahAkun, Akun::query()->count());
        $this->assertNull($penjaga->fresh()->akun_id);
    }

    public function test_pegawai_yang_sudah_berakun_tidak_dapat_dibuatkan_akun_lagi(): void
    {
        $admin = $this->admin();
        $pegawai = $this->simpan($admin, $this->guru(), ['jabatan' => 'Guru']);

        $this->expectException(ValidationException::class);

        app(HubungkanAkunPegawai::class)->buatAkun($admin, $pegawai, ['email' => 'baru@contoh.test', 'peran' => [Peran::bawaan(PeranBawaan::Guru)->id]]);
    }

    public function test_akun_staf_baru_dari_manajemen_akun_belum_punya_pegawai(): void
    {
        $akun = app(BuatAkunStaf::class)->handle($this->admin(), ['nama' => 'Guru Baru', 'email' => 'baru@contoh.test', 'no_hp' => '081234567890', 'peran' => [Peran::bawaan(PeranBawaan::Guru)->id]]);

        $this->assertNull($akun->pegawai);
        $this->assertSame(0, Pegawai::query()->count());
    }
}
