<?php

namespace Tests\Feature;

use App\Actions\Sistem\SimpanPegawai;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Support\Pengaturan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Huruf kapital dirapikan saat disimpan (Task 12.7).
 */
class HurufKapitalSimpanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use RefreshDatabase;

    public function test_nama_dan_alamat_murid_dirapikan_dan_isian_lain_dibiarkan(): void
    {
        $murid = $this->buatMurid([
            'nama_lengkap' => 'AISYAH BINTI UMAR', 'tempat_lahir' => 'karawang', 'alamat_jalan' => 'jalan mawar no 12a',
            'ayah_nama' => 'umar', 'tempat_mengaji' => 'tpq al ikhlas', 'ciri_khusus' => 'tahi lalat di pipi',
        ])->fresh();

        $this->assertSame('Aisyah binti Umar', $murid->nama_lengkap);
        $this->assertSame('Karawang', $murid->tempat_lahir);
        $this->assertSame('Jalan Mawar No 12A', $murid->alamat_jalan);
        $this->assertSame('Umar', $murid->ayah_nama);
        $this->assertSame('TPQ Al Ikhlas', $murid->tempat_mengaji);
        $this->assertSame('tahi lalat di pipi', $murid->ciri_khusus);
    }

    public function test_pegawai_dan_akunnya_dirapikan_tetapi_gelar_tidak(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'siti', 'email' => 'siti@contoh.test']);

        $pegawai = app(SimpanPegawai::class)->handle($operator, $guru, IsianPegawaiUji::lengkap([
            'nama' => 'SITI AMINAH', 'jabatan' => 'guru kelompok a', 'jurusan' => 'pendidikan guru paud', 'gelar' => 's.pd',
        ]));

        $this->assertSame('Siti Aminah', $pegawai->nama);
        $this->assertSame('Guru Kelompok A', $pegawai->jabatan);
        $this->assertSame('Pendidikan Guru PAUD', $pegawai->jurusan);
        $this->assertSame('s.pd', $pegawai->gelar);
        $this->assertSame('Siti Aminah', $guru->fresh()->nama);
        $this->assertSame('siti@contoh.test', $guru->fresh()->email);
    }

    public function test_isian_formulir_pendaftaran_dirapikan(): void
    {
        $periode = $this->buatPeriode($this->buatTahun());

        $pendaftaran = $this->buatPendaftaran($periode, ubah: [
            'nama_lengkap' => 'muhammad al fatih',
            'data_formulir' => ['tempat_lahir' => 'BANDUNG', 'ibu_nama' => 'fatimah', 'nama_panggilan' => 'fatih', 'ciri_khusus' => 'kidal'],
        ])->fresh();

        $this->assertSame('Muhammad Al Fatih', $pendaftaran->nama_lengkap);
        $this->assertSame('Bandung', $pendaftaran->data_formulir['tempat_lahir']);
        $this->assertSame('Fatimah', $pendaftaran->data_formulir['ibu_nama']);
        $this->assertSame('Fatih', $pendaftaran->data_formulir['nama_panggilan']);
        $this->assertSame('kidal', $pendaftaran->data_formulir['ciri_khusus']);
    }

    public function test_nama_dan_alamat_sekolah_di_pengaturan_dirapikan(): void
    {
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'nama_sekolah' => 'ra al kautsar', 'alamat' => 'JALAN MELATI RT 01 RW 02', 'nama_yayasan' => 'yayasan al kautsar',
        ]);

        $pengaturan = new Pengaturan;
        $this->assertSame('RA Al Kautsar', $pengaturan->namaSekolah());
        $this->assertSame('Jalan Melati RT 01 RW 02', $pengaturan->ambil(KunciPengaturan::Alamat));
        $this->assertSame('yayasan al kautsar', $pengaturan->ambil(KunciPengaturan::NamaYayasan));
    }
}
