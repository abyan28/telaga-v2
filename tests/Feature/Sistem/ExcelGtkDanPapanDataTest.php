<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\EksporDaftarGtk;
use App\Actions\Sistem\EksporPapanData;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\PendidikanOrangTua;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Enums\Sistem\StatusKepegawaian;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Ekspor\BukuDaftarGtk;
use App\Support\Ekspor\BukuPapanData;
use App\Support\Kesiswaan\RekapMuridPerTahun;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Excel Daftar GTK dan Excel papan data sekolah (spec 5.6): kolom sama dengan `Daftar_GTK` EMIS tanpa Password Awal, isi
 * dari profil pegawai, rekap murid per tahun ajaran cocok dengan hitungan manual, dan hanya pemegang `pegawai.kelola`
 * yang dapat mengunduh.
 */
class ExcelGtkDanPapanDataTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-20 09:00:00');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create(['nama' => 'Operator Uji']);
    }

    /**
     * Membaca isi berkas hasil ekspor sebagai buku kerja.
     */
    private function baca(string $isi): Spreadsheet
    {
        $jalur = tempnam(sys_get_temp_dir(), 'ujigtk');
        file_put_contents($jalur, $isi);
        $buku = IOFactory::load($jalur);
        @unlink($jalur);

        return $buku;
    }

    /**
     * Membuat profil pegawai untuk akun.
     *
     * @param  array<string, mixed>  $profil
     */
    private function beriProfil(Akun $akun, array $profil = []): Pegawai
    {
        return Pegawai::query()->create(['akun_id' => $akun->id] + $profil);
    }

    /**
     * Pegawai uji: dua guru (satu Kepala RA), satu operator, dan tiga akun yang tidak boleh ikut (tanpa profil, Nonaktif, wali).
     */
    private function buatPegawai(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.test', 'no_hp' => '081234567890']);
        $this->beriProfil($siti, [
            'nip' => '198503122010012001', 'jabatan' => 'Guru Kelompok A', 'gelar' => 'S.Pd', 'nik' => '3215015203850001', 'nuptk' => '1234567890123456',
            'jenis_kelamin' => JenisKelamin::Perempuan, 'tempat_lahir' => 'Karawang', 'tanggal_lahir' => '1985-03-12',
            'pendidikan_terakhir' => PendidikanOrangTua::D4S1, 'jurusan' => 'PAUD', 'status_kepegawaian' => StatusKepegawaian::Gty,
            'mulai_mengajar' => '2015-07-13', 'sertifikasi_pendidik' => true, 'alamat' => 'Jl. Uji No. 5',
        ]);

        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(['nama' => 'Erni Uji']);
        $this->beriProfil($kepala, ['jabatan' => 'Kepala RA', 'jenis_kelamin' => JenisKelamin::Perempuan, 'status_kepegawaian' => StatusKepegawaian::Pns]);

        $this->beriProfil($this->operator, ['jabatan' => 'Operator Sekolah', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'nik' => '3215011203900002']);

        Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['nama' => 'Tanpa Profil']);
        $nonaktif = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Guru Nonaktif', 'status' => Akun::STATUS_NONAKTIF]);
        $this->beriProfil($nonaktif, ['jabatan' => 'Guru']);
        Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Wali Uji']);
    }

    /**
     * Nilai satu lembar sebagai larik baris, dimulai dari baris tertentu.
     *
     * @return list<list<mixed>>
     */
    private function baris(Spreadsheet $buku, string $lembar, int $mulai = 1): array
    {
        $hasil = [];

        foreach ($buku->getSheetByName($lembar)?->toArray(null, true, false, false) ?? [] as $i => $baris) {
            if ($i + 1 >= $mulai) {
                $hasil[] = $baris;
            }
        }

        return $hasil;
    }

    public function test_judul_daftar_gtk_cocok_dengan_kolom_emis_tanpa_password_awal(): void
    {
        $this->buatPegawai();
        $buku = $this->baca(app(EksporDaftarGtk::class)->handle($this->operator)['isi']);

        $this->assertSame([BukuDaftarGtk::LEMBAR_GURU, BukuDaftarGtk::LEMBAR_TENDIK], $buku->getSheetNames());
        // Baris judul `Daftar_GTK.xlsx` EMIS yang disimpan TELAGA, berurutan (disalin sebagai daftar tetap tanpa data pegawai).
        $this->assertSame(['Nama Lengkap', 'NIK', 'NUPTK', 'Status Kepegawaian', 'NIP', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 'Nomor Handphone', 'Email', 'Tugas'], BukuDaftarGtk::KOLOM_EMIS);

        foreach ([BukuDaftarGtk::LEMBAR_GURU, BukuDaftarGtk::LEMBAR_TENDIK] as $lembar) {
            $judul = array_values(array_filter($this->baris($buku, $lembar)[0], fn ($sel) => $sel !== null));

            $this->assertSame(BukuDaftarGtk::judul(), $judul);
            $this->assertNotContains('Password Awal', $judul);
            $this->assertSame(BukuDaftarGtk::KOLOM_EMIS, array_slice($judul, 0, 11));
        }
    }

    public function test_isi_daftar_gtk_dari_profil_dan_pembagian_guru_dan_tendik(): void
    {
        $this->buatPegawai();
        $hasil = app(EksporDaftarGtk::class)->handle($this->operator);
        $buku = $this->baca($hasil['isi']);

        // Hanya tiga pegawai: tanpa profil, Nonaktif, dan wali tidak ikut.
        $this->assertSame(3, $hasil['jumlah']);

        $guru = $this->baris($buku, BukuDaftarGtk::LEMBAR_GURU, 2);
        $this->assertCount(2, $guru);
        // Berurutan menurut nama: Erni (Kepala RA) lalu Siti.
        $this->assertSame('Erni Uji', $guru[0][0]);
        $this->assertSame('PNS', $guru[0][3]);

        $siti = $guru[1];
        $this->assertSame('Siti Aminah, S.Pd', $siti[0]);
        $this->assertSame('3215015203850001', (string) $siti[1]);
        $this->assertSame('1234567890123456', (string) $siti[2]);
        $this->assertSame(StatusKepegawaian::Gty->label(), $siti[3]);
        $this->assertSame('198503122010012001', (string) $siti[4]);
        $this->assertSame('Perempuan', $siti[5]);
        $this->assertSame('Karawang', $siti[6]);
        $this->assertSame('081234567890', (string) $siti[8]);
        $this->assertSame('siti@contoh.test', $siti[9]);
        $this->assertSame('Guru Kelompok A', $siti[10]);
        $this->assertSame('D4/S1', $siti[11]);
        $this->assertSame('PAUD', $siti[12]);
        $this->assertSame('Sudah', $siti[14]);
        $this->assertSame('Jl. Uji No. 5', $siti[15]);

        $lembarGuru = $buku->getSheetByName(BukuDaftarGtk::LEMBAR_GURU);
        $this->assertSame('s', $lembarGuru->getCell('B3')->getDataType());
        $this->assertSame('1985-03-12', Carbon::instance(Date::excelToDateTimeObject($lembarGuru->getCell('H3')->getValue()))->toDateString());
        $this->assertSame('dd/mm/yyyy', $lembarGuru->getCell('H3')->getStyle()->getNumberFormat()->getFormatCode());

        $tendik = $this->baris($buku, BukuDaftarGtk::LEMBAR_TENDIK, 2);
        $this->assertCount(1, $tendik);
        $this->assertSame('Operator Uji', $tendik[0][0]);
        $this->assertSame('Laki-laki', $tendik[0][5]);
        $this->assertSame('Operator Sekolah', $tendik[0][10]);
    }

    /**
     * Murid dan penempatan untuk rekap: dua tahun ajaran dengan kelompok A dan B.
     */
    private function siapkanRekap(): void
    {
        $t25 = $this->buatTahun(2025, StatusTahunAjaran::Selesai);
        $t26 = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $a25 = $this->buatKelas($t25, 'A1 2025', 'A');
        $b25 = $this->buatKelas($t25, 'B1 2025', 'B');
        $a26 = $this->buatKelas($t26, 'A1', 'A');
        $b26 = $this->buatKelas($t26, 'B1', 'B');
        $b26b = $this->buatKelas($t26, 'B2', 'B');

        $m1 = $this->buatMurid(['nama_lengkap' => 'Satu', 'jenis_kelamin' => JenisKelamin::LakiLaki]);
        $m2 = $this->buatMurid(['nama_lengkap' => 'Dua', 'jenis_kelamin' => JenisKelamin::Perempuan]);
        $m3 = $this->buatMurid(['nama_lengkap' => 'Tiga', 'jenis_kelamin' => JenisKelamin::LakiLaki]);
        $m4 = $this->buatMurid(['nama_lengkap' => 'Empat', 'jenis_kelamin' => JenisKelamin::Perempuan]);
        $m5 = $this->buatMurid(['nama_lengkap' => 'Lima', 'jenis_kelamin' => JenisKelamin::LakiLaki, 'status' => StatusMurid::Lulus]);

        $this->tempatkan($m1, $a25, '2025-07-14', '2026-06-19');
        $this->tempatkan($m1, $b26, '2026-07-12');
        $this->tempatkan($m2, $a25, '2025-07-14', '2026-06-19');
        $this->tempatkan($m2, $b26b, '2026-07-12');
        $this->tempatkan($m3, $a26, '2026-07-12');
        // M4 pindah dari B1 ke B2 dalam tahun yang sama: dihitung sekali.
        $this->tempatkan($m4, $b26, '2026-07-12', '2026-10-31');
        $this->tempatkan($m4, $b26b, '2026-11-01');
        $this->tempatkan($m5, $b25, '2025-07-14', '2026-06-19');
    }

    public function test_rekap_murid_per_tahun_ajaran_sama_dengan_hitungan_manual(): void
    {
        $this->siapkanRekap();

        $this->assertSame([
            // 2025/2026: A: Satu (L), Dua (P); B: Lima (L). Jumlah L = Satu + Lima, P = Dua. Rombel A1 B1. Anak 3.
            ['tahun' => '2025/2026', 'a_l' => 1, 'a_p' => 1, 'b_l' => 1, 'b_p' => 0, 'jumlah_l' => 2, 'jumlah_p' => 1, 'rombel_a' => 1, 'rombel_b' => 1, 'anak' => 3],
            // 2026/2027: A: Tiga (L); B: Satu (L), Dua dan Empat (P, Empat sekali saja). Rombel A1 B2. Anak 4.
            ['tahun' => '2026/2027', 'a_l' => 1, 'a_p' => 0, 'b_l' => 1, 'b_p' => 2, 'jumlah_l' => 2, 'jumlah_p' => 2, 'rombel_a' => 1, 'rombel_b' => 2, 'anak' => 4],
        ], (new RekapMuridPerTahun)->handle());
    }

    public function test_papan_data_memuat_kepala_tabel_pendidik_dan_rekap_murid(): void
    {
        $this->buatPegawai();
        $this->siapkanRekap();

        foreach (['nama_yayasan' => 'Yayasan Uji', 'akta_notaris' => 'No. 12, 3 Maret 2002', 'nama_sekolah' => 'RA Uji', 'nsm' => '101232150027', 'npsn' => '69995131'] as $kunci => $nilai) {
            BarisPengaturan::query()->updateOrCreate(['kunci' => $kunci], ['nilai' => $nilai]);
        }

        app(Pengaturan::class)->lupakan();

        $hasil = app(EksporPapanData::class)->handle($this->operator);
        $buku = $this->baca($hasil['isi']);

        $this->assertSame([BukuPapanData::LEMBAR_PENDIDIK, BukuPapanData::LEMBAR_REKAP], $buku->getSheetNames());
        $this->assertSame(3, $hasil['pegawai']);
        $this->assertSame(2, $hasil['tahun']);

        foreach ([BukuPapanData::LEMBAR_PENDIDIK, BukuPapanData::LEMBAR_REKAP] as $lembar) {
            $sel = $buku->getSheetByName($lembar);
            $this->assertSame('Yayasan: Yayasan Uji', $sel->getCell('A1')->getValue());
            $this->assertSame('Akta Notaris: No. 12, 3 Maret 2002', $sel->getCell('A2')->getValue());
            $this->assertSame('Nama RA: RA Uji', $sel->getCell('A3')->getValue());
            $this->assertSame('NSM: 101232150027', $sel->getCell('A4')->getValue());
            $this->assertSame('NPSN: 69995131', $sel->getCell('A5')->getValue());
            $this->assertSame('Diunduh 20/05/2027 09:00', $sel->getCell('A8')->getValue());
        }

        // Tabel pendidik: judul di baris 11, data mulai baris 12, berurutan menurut nama.
        $pendidik = $this->baris($buku, BukuPapanData::LEMBAR_PENDIDIK, 11);
        $this->assertSame(BukuPapanData::judulPendidik(), array_slice($pendidik[0], 0, 9));
        $this->assertCount(4, $pendidik);
        $this->assertSame([1, 'Erni Uji', 'P', '-', 'Kepala RA', '-', 'PNS'], array_slice($pendidik[1], 0, 7));
        $this->assertSame([2, 'Operator Uji', 'L'], array_slice($pendidik[2], 0, 3));
        $this->assertSame(3, $pendidik[3][0]);
        $this->assertSame('Siti Aminah, S.Pd', $pendidik[3][1]);
        $this->assertSame('Karawang, 12/03/1985', $pendidik[3][3]);
        $this->assertSame('D4/S1 PAUD', $pendidik[3][5]);
        $this->assertSame('GTY', $pendidik[3][6]);
        $this->assertSame('Bersertifikat pendidik', $pendidik[3][8]);

        // Tabel rekap murid sama dengan hitungan manual.
        $rekap = $this->baris($buku, BukuPapanData::LEMBAR_REKAP, 11);
        $this->assertSame(BukuPapanData::judulRekap(), array_slice($rekap[0], 0, 10));
        $this->assertSame(['2025/2026', 1, 1, 1, 0, 2, 1, 1, 1, 3], array_slice($rekap[1], 0, 10));
        $this->assertSame(['2026/2027', 1, 0, 1, 2, 2, 2, 1, 2, 4], array_slice($rekap[2], 0, 10));
    }

    public function test_papan_data_tanpa_pengaturan_menulis_strip(): void
    {
        $buku = $this->baca(app(EksporPapanData::class)->handle($this->operator)['isi']);
        $sel = $buku->getSheetByName(BukuPapanData::LEMBAR_REKAP);

        $this->assertSame('Yayasan: -', $sel->getCell('A1')->getValue());
        $this->assertSame('NPSN: -', $sel->getCell('A5')->getValue());
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peran(): array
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

    #[DataProvider('peran')]
    public function test_hanya_pemegang_izin_pegawai_kelola_yang_boleh_mengunduh(PeranBawaan $peran, bool $boleh): void
    {
        $this->buatPegawai();
        $akun = Akun::factory()->berperan($peran)->create();

        foreach ([EksporDaftarGtk::class, EksporPapanData::class] as $kelas) {
            if (! $boleh) {
                $this->expectException(AuthorizationException::class);
            }

            $hasil = app($kelas)->handle($akun);

            $this->assertNotSame('', $hasil['isi']);
        }
    }

    public function test_setiap_unduhan_tercatat_di_log_tanpa_data_pribadi(): void
    {
        $this->buatPegawai();

        app(EksporDaftarGtk::class)->handle($this->operator);
        app(EksporPapanData::class)->handle($this->operator);

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->orderBy('id')->get();

        $this->assertCount(2, $log);
        $this->assertStringContainsString('Daftar GTK', $log[0]->keterangan);
        $this->assertStringContainsString('papan data sekolah', $log[1]->keterangan);
        $this->assertSame($this->operator->id, $log[0]->akun_id);
        $this->assertStringNotContainsString('3215015203850001', json_encode($log->toArray()));
    }

    public function test_tombol_di_halaman_pegawai_mengunduh_bagi_operator(): void
    {
        $this->buatPegawai();
        $this->actingAs($this->operator);

        Livewire::test(DaftarPegawai::class)
            ->assertActionVisible(TestAction::make('eksporGtk')->table())
            ->assertActionVisible(TestAction::make('eksporPapanData')->table())
            ->callAction(TestAction::make('eksporGtk')->table())
            ->assertFileDownloaded('daftar-gtk-'.now()->format('Y-m-d').'.xlsx');

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('eksporPapanData')->table())
            ->assertFileDownloaded('papan-data-sekolah-'.now()->format('Y-m-d').'.xlsx');
    }

    public function test_tombol_tidak_terlihat_bagi_yang_tidak_berizin(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        $this->get('/staf/pegawai')->assertForbidden();
    }
}
