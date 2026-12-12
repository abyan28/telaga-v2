<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\SimpanMurid;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Biodata murid: tambah, ubah, aturan isian, NIK ganda, izin, dan log (spec 2.2).
 */
class MuridTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private function operator(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    public function test_murid_ditambah_sebagai_aktif_dengan_tanggal_aktif_dan_tercatat(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid(['nama_lengkap' => '  Budi Santoso ']));

        $this->assertSame('Budi Santoso', $murid->nama_lengkap);
        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
        $this->assertSame('2026-07-12', $murid->fresh()->tanggal_aktif->toDateString());

        $log = LogAktivitas::query()->where('aksi', 'tambah')->sole();
        $this->assertSame('murid', $log->subjek_tipe);
        $this->assertSame('Budi Santoso', $log->nilai_baru['nama_lengkap']);
    }

    public function test_semua_kelompok_isian_tersimpan_dan_pekerjaan_lainnya_hanya_jika_lainnya(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMuridLengkap())->fresh();

        $this->assertSame('3215010101200001', $murid->nik);
        $this->assertSame('Petani', $murid->ayah_pekerjaan_lainnya);
        $this->assertNull($murid->ibu_pekerjaan_lainnya, 'Pekerjaan lainnya dibuang jika pekerjaannya bukan Lainnya.');
        $this->assertSame('1985-05-05', $murid->ayah_tanggal_lahir->toDateString());
        $this->assertTrue($murid->sudah_mengaji);
        $this->assertSame('2_5jt_3_5jt', $murid->ayah_penghasilan->value);
        $this->assertSame(4, (int) $murid->tanggal_lahir->diffInYears('2025-03-04'));
    }

    public function test_menambah_murid_mewajibkan_isian_formulir_ppdb_tetapi_bukan_data_tambahan_dan_nisn(): void
    {
        $murid = app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid());
        $this->assertNull($murid->nisn);
        $this->assertNull($murid->transportasi);

        try {
            app(SimpanMurid::class)->handle($this->operator(), ['nama_lengkap' => 'Budi', 'jenis_kelamin' => 'L', 'tanggal_aktif' => '2026-07-12', 'sudah_mengaji' => true]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            foreach (['nik', 'no_kk', 'alamat_rt', 'alamat_rw', 'ayah_status', 'ibu_status', 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji'] as $kolom) {
                $this->assertArrayHasKey($kolom, $e->errors(), "{$kolom} seharusnya wajib.");
            }

            foreach (['nisn', 'nis', 'kode_pos', 'riwayat_penyakit', 'transportasi', 'tempat_belajar'] as $kolom) {
                $this->assertArrayNotHasKey($kolom, $e->errors(), "{$kolom} seharusnya tidak wajib.");
            }
        }
    }

    public function test_mengubah_murid_menolak_pengosongan_isian_wajib_dan_membiarkan_yang_memang_kosong(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Lama', 'no_kk' => '3215010101220099', 'hobi' => 'olahraga']);

        // Isian wajib lain masih kosong dan tidak menghalangi simpan.
        app(SimpanMurid::class)->handle($this->operator(), ['tempat_lahir' => 'Karawang'], $murid);
        $this->assertSame('Karawang', $murid->fresh()->tempat_lahir);

        try {
            app(SimpanMurid::class)->handle($this->operator(), ['no_kk' => '', 'hobi' => '', 'tempat_lahir' => ''], $murid->fresh());
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing(['no_kk', 'hobi', 'tempat_lahir'], array_keys($e->errors()));
        }
    }

    public function test_tanggal_aktif_wajib_saat_menambah(): void
    {
        $this->expectException(ValidationException::class);

        app(SimpanMurid::class)->handle($this->operator(), ['nama_lengkap' => 'Budi', 'jenis_kelamin' => 'L']);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'nama kosong' => [['nama_lengkap' => ''], 'nama_lengkap'],
            'jenis kelamin di luar pilihan' => [['jenis_kelamin' => 'X'], 'jenis_kelamin'],
            'NIK bukan 16 angka' => [['nik' => '12345'], 'nik'],
            'NIK berisi huruf' => [['nik' => '32150101012000AB'], 'nik'],
            'Nomor KK bukan 16 angka' => [['no_kk' => '12345'], 'no_kk'],
            'NISN bukan 10 angka' => [['nisn' => '12345'], 'nisn'],
            'NIK ayah salah' => [['ayah_nik' => '1'], 'ayah_nik'],
            'nomor HP ibu terlalu pendek' => [['ibu_no_hp' => '0812'], 'ibu_no_hp'],
            'kode pos bukan 5 angka' => [['kode_pos' => '123'], 'kode_pos'],
            'tanggal lahir di masa depan' => [['tanggal_lahir' => '2999-01-01'], 'tanggal_lahir'],
            'agama di luar pilihan' => [['agama' => 'lain'], 'agama'],
            'pendidikan ayah di luar pilihan' => [['ayah_pendidikan' => 'profesor'], 'ayah_pendidikan'],
            'desa tidak ada di data wilayah' => [['kode_wilayah' => '99.99.99.9999'], 'kode_wilayah'],
            'anak ke nol' => [['anak_ke' => 0], 'anak_ke'],
            'ukuran baju di luar pilihan' => [['ukuran_baju' => 'XXXL'], 'ukuran_baju'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak(array $ubah, string $kolom): void
    {
        try {
            app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid($ubah));
            $this->fail('Isian tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolom, $e->errors());
        }

        $this->assertSame(0, Murid::query()->count());
    }

    public function test_nik_ganda_ditolak_dengan_menyebut_murid_pemakainya(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Siti Aminah', 'nik' => '3215010101200001']);

        try {
            app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid(['nik' => '3215010101200001']));
            $this->fail('NIK ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Siti Aminah', $e->errors()['nik'][0]);
        }

        $this->assertSame(1, Murid::query()->count());
    }

    public function test_nik_ganda_ditolak_saat_mengubah_tetapi_nik_sendiri_boleh(): void
    {
        $pertama = $this->buatMurid(['nik' => '3215010101200001']);
        $kedua = $this->buatMurid(['nik' => '3215010101200002']);

        // NIK milik sendiri tidak dianggap ganda.
        app(SimpanMurid::class)->handle($this->operator(), ['nik' => '3215010101200001', 'nama_panggilan' => 'Ani'], $pertama);
        $this->assertSame('Ani', $pertama->fresh()->nama_panggilan);

        $this->expectException(ValidationException::class);
        app(SimpanMurid::class)->handle($this->operator(), ['nik' => '3215010101200001'], $kedua);
    }

    public function test_nik_kosong_boleh_berulang_dan_nisn_nis_ganda_ditolak(): void
    {
        // Murid lama atau hasil impor boleh tanpa NIK, dan menyimpannya lagi tidak dipaksa mengisinya.
        foreach (['A', 'B'] as $nama) {
            app(SimpanMurid::class)->handle($this->operator(), ['nik' => ''], $this->buatMurid(['nama_lengkap' => $nama]));
        }

        $this->assertSame(2, Murid::query()->whereNull('nik')->count());

        app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid(['nama_lengkap' => 'C', 'nisn' => '0123456789', 'nis' => 'NIS-1']));

        foreach ([['nisn' => '0123456789'], ['nis' => 'NIS-1']] as $ganda) {
            try {
                app(SimpanMurid::class)->handle($this->operator(), $this->isianMurid(['nama_lengkap' => 'D'] + $ganda));
                $this->fail('Nilai ganda seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey(array_key_first($ganda), $e->errors());
            }
        }
    }

    public function test_data_lama_yang_formatnya_belum_sah_tetap_dapat_diubah_selama_tidak_disentuh(): void
    {
        $murid = $this->buatMurid(['nik' => '12345', 'ayah_no_hp' => '0812']);

        // Isian lain berubah, NIK dan nomor HP lama tidak disentuh.
        app(SimpanMurid::class)->handle($this->operator(), ['nama_panggilan' => 'Dodi'], $murid);
        $this->assertSame('Dodi', $murid->fresh()->nama_panggilan);
        $this->assertSame('12345', $murid->fresh()->nik);

        // Begitu NIK diubah, formatnya diperiksa.
        $this->expectException(ValidationException::class);
        app(SimpanMurid::class)->handle($this->operator(), ['nik' => '999'], $murid);
    }

    public function test_perubahan_tidak_mengubah_status_dan_tercatat_dengan_nilai_lama_dan_baru(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi', 'tempat_lahir' => 'Bekasi']);

        app(SimpanMurid::class)->handle($this->operator(), ['tempat_lahir' => 'Karawang', 'status' => 'keluar'], $murid);

        $this->assertSame(StatusMurid::Aktif, $murid->fresh()->status);
        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['tempat_lahir' => 'Bekasi'], $log->nilai_lama);
        $this->assertSame(['tempat_lahir' => 'Karawang'], $log->nilai_baru);
    }

    public function test_tanpa_perubahan_tidak_mencatat_log(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Budi']);

        app(SimpanMurid::class)->handle($this->operator(), ['nama_lengkap' => 'Budi'], $murid);

        $this->assertSame(0, LogAktivitas::query()->where('aksi', 'ubah')->count());
    }

    public function test_nis_yang_sudah_terbit_tidak_berubah(): void
    {
        $murid = $this->buatMurid(['nis' => '1012332150027001']);

        // Dikosongkan atau tidak dikirim: NIS tetap.
        app(SimpanMurid::class)->handle($this->operator(), ['nis' => '', 'nama_panggilan' => 'X'], $murid);
        $this->assertSame('1012332150027001', $murid->fresh()->nis);

        $this->expectException(ValidationException::class);
        app(SimpanMurid::class)->handle($this->operator(), ['nis' => '999'], $murid);
    }

    public function test_nis_yang_masih_kosong_boleh_diisi(): void
    {
        $murid = $this->buatMurid();

        app(SimpanMurid::class)->handle($this->operator(), ['nis' => '1012332150027002'], $murid);

        $this->assertSame('1012332150027002', $murid->fresh()->nis);
    }

    public function test_murid_yang_sudah_keluar_tetap_dapat_diperbaiki_biodatanya(): void
    {
        $murid = Murid::factory()->sudahKeluar()->create();

        app(SimpanMurid::class)->handle($this->operator(), ['nama_panggilan' => 'Koreksi'], $murid);

        $this->assertSame('Koreksi', $murid->fresh()->nama_panggilan);
        $this->assertSame(StatusMurid::Keluar, $murid->fresh()->status);
    }

    public function test_hanya_pemegang_izin_ubah_yang_boleh_menyimpan(): void
    {
        $murid = $this->buatMurid();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            try {
                app(SimpanMurid::class)->handle($akun, $this->isianMurid());
                $this->fail("{$peran->value} seharusnya ditolak saat menambah.");
            } catch (AuthorizationException) {
                $this->assertSame(1, Murid::query()->count());
            }

            try {
                app(SimpanMurid::class)->handle($akun, ['nama_panggilan' => 'X'], $murid);
                $this->fail("{$peran->value} seharusnya ditolak saat mengubah.");
            } catch (AuthorizationException) {
                $this->assertNull($murid->fresh()->nama_panggilan);
            }
        }

        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->assertSame('Budi Santoso', app(SimpanMurid::class)->handle($admin, $this->isianMurid())->nama_lengkap);
    }

    public function test_usia_dan_alamat_lengkap(): void
    {
        $murid = $this->buatMurid([
            'tanggal_lahir' => '2021-08-01',
            'alamat_jalan' => 'Jl. Melati 5',
            'alamat_rt' => '04',
            'alamat_rw' => '12',
            'kode_pos' => '41371',
        ]);

        $this->assertSame(5, $murid->usiaPada(now()->setDate(2026, 12, 3)));
        $this->assertSame(4, $murid->usiaPada(now()->setDate(2026, 7, 1)));
        $this->assertSame('Jl. Melati 5, RT 04 RW 12, 41371', $murid->alamatLengkap());
        $this->assertNull($this->buatMurid(['tanggal_lahir' => null])->usiaPada());
        $this->assertNull($this->buatMurid()->alamatLengkap());
    }
}
