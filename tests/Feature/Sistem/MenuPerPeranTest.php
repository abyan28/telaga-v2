<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Menu panel staf dan halaman yang diketik langsung mengikuti izin yang sama, per peran bawaan (spec 1.8, alur 1).
 *
 * Daftar HALAMAN adalah matriks halaman × peran. Setiap task yang menambah halaman panel staf menambah barisnya
 * di sini, sehingga menu tersembunyi dan alamat yang diketik langsung terbukti sama-sama menolak peran tanpa izin.
 */
class MenuPerPeranTest extends TestCase
{
    use RefreshDatabase;

    private const SEMUA_STAF = [PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru];

    /**
     * Alamat halaman panel staf => peran bawaan yang boleh membukanya. Wali tidak pernah boleh membuka panel staf.
     * `menu` bernilai true jika halaman punya butir di menu samping.
     *
     * @return array<string, array{list<PeranBawaan>, bool}>
     */
    private static function halaman(): array
    {
        $akademik = [PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa];
        $tagihan = [PeranBawaan::Admin, PeranBawaan::KepalaRa, PeranBawaan::Bendahara];
        // Operator memegang tagihan.keringanan dan keringanan.ajukan (spec 11.14), sehingga ikut membuka menu Tagihan.
        $menuTagihan = [...$tagihan, PeranBawaan::Operator];
        $tabungan = [PeranBawaan::Admin, PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru];
        $ppdb = [PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Bendahara];

        return [
            '/staf' => [self::SEMUA_STAF, false],
            '/staf/profil' => [self::SEMUA_STAF, false],
            '/staf/notifikasi' => [self::SEMUA_STAF, false],
            '/staf/manajemen-akun' => [[PeranBawaan::Admin], true],
            '/staf/manajemen-peran' => [[PeranBawaan::Admin], true],
            '/staf/pengaturan' => [[PeranBawaan::Admin], true],
            '/staf/log-aktivitas' => [[PeranBawaan::Admin, PeranBawaan::KepalaRa], true],
            '/staf/email-gagal' => [[PeranBawaan::Admin], true],
            '/staf/murid' => [self::SEMUA_STAF, true],
            '/staf/murid/tambah' => [[PeranBawaan::Admin, PeranBawaan::Operator], false],
            '/staf/akun-wali' => [[PeranBawaan::Admin, PeranBawaan::Operator], true],
            '/staf/kelengkapan-data' => [[PeranBawaan::Admin, PeranBawaan::Operator], true],
            '/staf/impor-murid' => [[PeranBawaan::Admin, PeranBawaan::Operator], true],
            '/staf/tahun-ajaran-dan-kelas/tahun-ajaran' => [$akademik, false],
            '/staf/tahun-ajaran-dan-kelas/kelas' => [$akademik, false],
            '/staf/tahun-ajaran-dan-kelas/penugasan-guru' => [$akademik, false],
            '/staf/tahun-ajaran-dan-kelas/kenaikan-kelas' => [$akademik, false],
            // Butir menu Tahun ajaran dan kelas menuju halaman pertamanya di dalam kelompok.
            '/staf/tahun-ajaran-dan-kelas' => [$akademik, true],
            '/staf/tagihan/daftar-tagihan' => [$menuTagihan, false],
            '/staf/tagihan/penagihan' => [$menuTagihan, false],
            '/staf/tagihan/jenis-tagihan' => [$menuTagihan, false],
            '/staf/tagihan/keringanan' => [$menuTagihan, false],
            '/staf/tagihan/impor-tunggakan' => [[PeranBawaan::Admin, PeranBawaan::Bendahara], false],
            '/staf/tagihan' => [$menuTagihan, true],
            '/staf/pembayaran/daftar-pembayaran' => [$tagihan, false],
            '/staf/pembayaran/pengembalian' => [$tagihan, false],
            '/staf/pembayaran' => [$tagihan, true],
            '/staf/kas/ringkasan' => [$tagihan, false],
            '/staf/kas/catatan-kas' => [$tagihan, false],
            '/staf/kas/mutasi-akun' => [$tagihan, false],
            '/staf/kas/akun-kas' => [$tagihan, false],
            '/staf/kas/kategori' => [$tagihan, false],
            '/staf/kas' => [$tagihan, true],
            '/staf/tabungan/saldo' => [$tabungan, false],
            '/staf/tabungan/setoran' => [$tabungan, false],
            '/staf/tabungan/setoran-kelas' => [[PeranBawaan::Admin, PeranBawaan::Guru], false],
            '/staf/tabungan/pembagian' => [[PeranBawaan::Admin, PeranBawaan::Bendahara], false],
            '/staf/tabungan/impor-saldo-awal' => [[PeranBawaan::Admin, PeranBawaan::Bendahara], false],
            '/staf/tabungan' => [$tabungan, true],
            '/staf/laporan-keuangan/rekap-tunggakan' => [$tagihan, false],
            '/staf/laporan-keuangan/laporan-kas' => [$tagihan, false],
            '/staf/laporan-keuangan/laporan-tabungan' => [$tagihan, false],
            '/staf/laporan-keuangan/rekap-keringanan' => [$tagihan, false],
            '/staf/laporan-keuangan' => [$tagihan, true],
            '/staf/ppdb/pendaftaran' => [$ppdb, false],
            '/staf/ppdb/calon' => [$ppdb, false],
            '/staf/ppdb/periode' => [$ppdb, false],
            '/staf/ppdb/jenis-dokumen' => [$ppdb, false],
            '/staf/ppdb' => [$ppdb, true],
            '/staf/pegawai' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            '/staf/hari-libur' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            '/staf/absensi-kelas' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::Guru], true],
            '/staf/absensi-belum-diisi' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/rekap-absensi' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/pengajuan-izin' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/pengumuman' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/template-rapor' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            '/staf/butir-hafalan' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            '/staf/rapor-hafalan' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/persetujuan-rapor-hafalan' => [[PeranBawaan::Admin, PeranBawaan::KepalaRa], true],
            '/staf/daftar-isian-rapor' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            '/staf/tampilan-rapor' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            '/staf/pengisian-rapor' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/kokurikuler-kelas' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/foto-kegiatan' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/jadwal-rapor' => [[PeranBawaan::Admin, PeranBawaan::Operator], true],
            '/staf/persetujuan-rapor' => [[PeranBawaan::Admin, PeranBawaan::KepalaRa], true],
            '/staf/pengukuran' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/pemeriksaan-kesehatan' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Guru], true],
            '/staf/buku-induk' => [[PeranBawaan::Admin, PeranBawaan::Operator, PeranBawaan::KepalaRa], true],
            // Absen Saya hanya untuk akun yang ditandai wajib absen, bukan menurut peran.
            '/staf/absen-saya' => [[], false],
            '/staf/absensi-pegawai/kehadiran' => [$akademik, false],
            '/staf/absensi-pegawai/rekap' => [[PeranBawaan::Admin, PeranBawaan::KepalaRa], false],
            '/staf/absensi-pegawai/titik-lokasi' => [[PeranBawaan::Admin], false],
            '/staf/absensi-pegawai/perangkat-absensi' => [[PeranBawaan::Admin], false],
            '/staf/absensi-pegawai/jam-kerja' => [[PeranBawaan::Admin], false],
            '/staf/absensi-pegawai/jenis-ketidakhadiran' => [[PeranBawaan::Admin], false],
            '/staf/absensi-pegawai' => [$akademik, true],
            '/staf/pengajuan-ketidakhadiran' => [[PeranBawaan::Admin, PeranBawaan::KepalaRa], true],
            '/staf/surat/keluar' => [$akademik, false],
            '/staf/surat/keluar/buat' => [[PeranBawaan::Admin, PeranBawaan::Operator], false],
            '/staf/surat/jenis' => [[PeranBawaan::Admin], false],
            '/staf/surat' => [$akademik, true],
            '/staf/tanda-tangan' => [$akademik, true],
        ];
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function semuaPeran(): array
    {
        $hasil = [];

        foreach ([...self::SEMUA_STAF, PeranBawaan::Wali] as $peran) {
            $hasil[$peran->nama()] = [$peran];
        }

        return $hasil;
    }

    #[DataProvider('semuaPeran')]
    public function test_alamat_yang_diketik_langsung_mengikuti_izin_peran(PeranBawaan $peran): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        foreach (self::halaman() as $alamat => [$boleh]) {
            if (in_array($alamat, ['/staf/tahun-ajaran-dan-kelas', '/staf/tagihan', '/staf/pembayaran', '/staf/kas', '/staf/tabungan', '/staf/laporan-keuangan', '/staf/ppdb', '/staf/absensi-pegawai', '/staf/surat'], true)) {
                continue;
            }

            $respons = $this->get($alamat);

            $this->assertSame(
                in_array($peran, $boleh, true) ? 200 : 403,
                $respons->getStatusCode(),
                "{$peran->nama()} di {$alamat}",
            );
        }
    }

    #[DataProvider('semuaPeran')]
    public function test_akar_kelompok_menu_dialihkan_atau_ditolak_sesuai_izin(PeranBawaan $peran): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        foreach (['/staf/tahun-ajaran-dan-kelas', '/staf/tagihan', '/staf/pembayaran', '/staf/kas', '/staf/tabungan', '/staf/laporan-keuangan', '/staf/ppdb', '/staf/absensi-pegawai', '/staf/surat'] as $alamat) {
            $boleh = in_array($peran, self::halaman()[$alamat][0], true);

            $this->assertSame($boleh ? 302 : 403, $this->get($alamat)->getStatusCode(), "{$peran->nama()} di {$alamat}");
        }
    }

    public function test_tamu_diarahkan_ke_login_di_setiap_halaman(): void
    {
        foreach (array_keys(self::halaman()) as $alamat) {
            $this->get($alamat)->assertRedirect('/login');
        }
    }

    #[DataProvider('semuaPeran')]
    public function test_menu_hanya_memuat_halaman_yang_boleh_dibuka_peran(PeranBawaan $peran): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        // Wali tidak dapat membuka panel staf, jadi tidak ada menu yang dapat diperiksa.
        if ($peran === PeranBawaan::Wali) {
            $this->get('/staf')->assertForbidden();

            return;
        }

        $respons = $this->get('/staf')->assertOk();

        foreach (self::halaman() as $alamat => [$boleh, $adaDiMenu]) {
            if (! $adaDiMenu) {
                continue;
            }

            $tautan = 'href="'.url($alamat).'"';

            in_array($peran, $boleh, true)
                ? $respons->assertSee($tautan, false)
                : $respons->assertDontSee($tautan, false);
        }
    }

    public function test_urutan_kelompok_dan_isi_menu_sistem_mengikuti_ui_ux(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        $html = $this->get('/staf')->assertOk()->getContent();
        $posisi = fn (string $alamat): int|false => strpos((string) $html, 'href="'.url($alamat).'"');

        // Kesiswaan di atas Sistem, dan isi Sistem berurutan: Manajemen Akun, Manajemen Peran, Pengaturan, Log aktivitas, Email gagal.
        $urutan = array_map($posisi, ['/staf/tahun-ajaran-dan-kelas', '/staf/manajemen-akun', '/staf/manajemen-peran', '/staf/pengaturan', '/staf/log-aktivitas', '/staf/email-gagal']);

        $this->assertNotContains(false, $urutan);
        $diurutkan = $urutan;
        sort($diurutkan);
        $this->assertSame($diurutkan, $urutan);
    }

    public function test_peran_buatan_admin_mendapat_menu_sesuai_izin_yang_dicentang(): void
    {
        $peran = Peran::query()->create(['nama' => 'Pengelola akun', 'dikunci' => false]);
        DB::table('peran_izin')->insert(['peran_id' => $peran->id, 'izin' => 'akun_staf.kelola']);
        $akun = Akun::factory()->create();
        $akun->peran()->attach($peran->id);
        $this->actingAs($akun);

        $this->get('/staf')->assertOk()
            ->assertSee('href="'.url('/staf/manajemen-akun').'"', false)
            ->assertDontSee('href="'.url('/staf/manajemen-peran').'"', false)
            ->assertDontSee('href="'.url('/staf/pengaturan').'"', false);

        $this->get('/staf/manajemen-akun')->assertOk();
        $this->get('/staf/manajemen-peran')->assertForbidden();
    }
}
