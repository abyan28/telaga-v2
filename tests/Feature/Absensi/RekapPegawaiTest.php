<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\CatatKetidakhadiranPegawai;
use App\Actions\Absensi\HapusJenisKetidakhadiran;
use App\Actions\Absensi\KoreksiAbsensiPegawai;
use App\Actions\Absensi\SimpanJenisKetidakhadiran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Absensi\MetodeAbsen;
use App\Enums\Absensi\StatusAbsensiPegawai;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsenSaya;
use App\Filament\Pages\Absensi\KehadiranPegawai;
use App\Filament\Pages\Absensi\RekapPegawaiBulanan;
use App\Filament\Resources\Absensi\JenisKetidakhadiran\Pages\ManageJenisKetidakhadiran;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\HariLibur;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Absensi\RekapPegawai;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataPegawaiUji;
use Tests\TestCase;

/**
 * Status harian, koreksi, pencatatan ketidakhadiran, dan rekap pegawai (spec 8.2, alur 10).
 * Waktu uji: Jumat 20/08/2027 pukul 15.00. Hari kerja 16–20 Agustus adalah Senin sampai Jumat.
 */
class RekapPegawaiTest extends TestCase
{
    use DataPegawaiUji;
    use RefreshDatabase;

    private Akun $guru;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-20 15:00:00');
        $this->guru = $this->buatPegawai('Bu Guru', sejak: '2027-08-16');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create(['nama' => 'Operator']);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function jenis(string $nama): JenisKetidakhadiran
    {
        return JenisKetidakhadiran::query()->where('nama', $nama)->firstOrFail();
    }

    private function catat(string $tanggal, ?string $masuk, ?string $pulang = null): AbsensiPegawai
    {
        return AbsensiPegawai::query()->create([
            'akun_id' => $this->guru->id, 'tanggal' => $tanggal, 'jam_masuk' => $masuk, 'jam_pulang' => $pulang,
            'jam_masuk_resmi' => '07:00:00', 'jam_pulang_resmi' => '12:00:00',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function jumlahGuru(): array
    {
        return RekapPegawai::jumlah(app(RekapPegawai::class)->hari($this->guru, Carbon::parse('2027-08-01'), Carbon::parse('2027-08-31')));
    }

    public function test_jenis_bawaan_terpasang(): void
    {
        $this->assertSame(['Sakit', 'Izin', 'Cuti melahirkan', 'Cuti kematian'], array_values(JenisKetidakhadiran::pilihan()));
        $this->assertSame(3, $this->jenis('Sakit')->batas_hari_tanpa_bukti);
        $this->assertNull($this->jenis('Izin')->batas_hari_tanpa_bukti);
    }

    public function test_jenis_baru_tanpa_isian_urutan_tampil_paling_belakang(): void
    {
        $this->assertFalse(Schema::hasColumn('jenis_ketidakhadiran', 'urutan'));

        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        // Isian urutan yang masih terkirim diabaikan, tidak memindahkan jenis ke depan.
        $dinas = app(SimpanJenisKetidakhadiran::class)->handle($admin, ['nama' => 'Dinas luar', 'urutan' => 1]);
        $urutan = ['Sakit', 'Izin', 'Cuti melahirkan', 'Cuti kematian', 'Dinas luar'];

        $this->assertSame($urutan, array_values(JenisKetidakhadiran::pilihan()));
        $this->assertSame($urutan, app(RekapPegawai::class)->bulan(Carbon::parse('2027-08-01'))['jenis']->pluck('nama')->all());

        // Jenis yang dinonaktifkan hilang dari pilihan, urutan sisanya tetap.
        app(SimpanJenisKetidakhadiran::class)->handle($admin, ['nama' => 'Izin', 'aktif' => false], $this->jenis('Izin'));
        $this->assertSame(['Sakit', 'Cuti melahirkan', 'Cuti kematian', 'Dinas luar'], array_values(JenisKetidakhadiran::pilihan()));

        $this->actingAs($admin);
        Livewire::test(ManageJenisKetidakhadiran::class)->assertOk()
            ->assertCanSeeTableRecords([$this->jenis('Sakit'), $dinas], inOrder: true)
            ->assertTableColumnDoesNotExist('urutan');
    }

    public function test_tanda_dan_status_harian(): void
    {
        $terlambat = $this->catat('2027-08-16', '07:20:00', '11:44:00');
        $tepat = $this->catat('2027-08-17', '07:15:59', '11:45:00');
        $lupa = $this->catat('2027-08-18', '06:50:00');
        $hariIni = $this->catat('2027-08-20', '06:50:00');

        // Toleransi 15 menit, dibandingkan per menit; menitnya dihitung dari jam resmi (keputusan 102).
        $this->assertSame(['Terlambat 20 menit', 'Pulang cepat 16 menit'], RekapPegawai::tanda($terlambat));
        $this->assertSame([], RekapPegawai::tanda($tepat), '07.15 dan 11.45 masih dalam toleransi.');
        $this->assertSame([], RekapPegawai::tanda($this->catat('2027-08-19', '07:16:00', '12:00:00')->fill(['toleransi_menit' => 16])));
        $this->assertSame(['Terlambat 16 menit'], RekapPegawai::tanda(AbsensiPegawai::query()->whereDate('tanggal', '2027-08-19')->firstOrFail()));
        $this->assertSame([RekapPegawai::TIDAK_PULANG], RekapPegawai::tanda($lupa));
        $this->assertSame([], RekapPegawai::tanda($hariIni), 'Hari ini belum berakhir.');
        $this->assertSame(StatusAbsensiPegawai::TanpaKeterangan, RekapPegawai::status(null, Carbon::parse('2027-08-19')));
        $this->assertSame(StatusAbsensiPegawai::BelumAbsen, RekapPegawai::status(null, Carbon::parse('2027-08-20')));
    }

    public function test_rekap_menghitung_sejak_wajib_absen_dan_melewati_libur(): void
    {
        $this->catat('2027-08-16', '07:20:00', '12:00:00');
        $this->catat('2027-08-20', '06:55:00');
        HariLibur::query()->create(['tanggal_mulai' => '2027-08-17', 'tanggal_selesai' => '2027-08-17', 'keterangan' => 'HUT RI', 'dibuat_oleh_id' => $this->operator->id]);

        $jumlah = $this->jumlahGuru();

        $this->assertSame(4, $jumlah['hari_kerja'], 'Senin, Rabu, Kamis, Jumat.');
        $this->assertSame(2, $jumlah['hadir']);
        $this->assertSame(1, $jumlah['terlambat']);
        $this->assertSame(2, $jumlah['tanpa_keterangan']);
    }

    public function test_rekap_tidak_menghitung_hari_setelah_akun_dinonaktifkan(): void
    {
        $this->guru->forceFill(['status' => Akun::STATUS_NONAKTIF, 'dinonaktifkan_pada' => '2027-08-18 10:00:00'])->save();

        $this->assertSame(2, $this->jumlahGuru()['tanpa_keterangan']);
    }

    public function test_pencatatan_ketidakhadiran_menimpa_absen_dan_dicatat_di_log(): void
    {
        $this->catat('2027-08-18', '07:00:00', '12:00:00');

        $hari = app(CatatKetidakhadiranPegawai::class)->handle($this->operator, [
            'akun_id' => $this->guru->id, 'jenis_ketidakhadiran_id' => $this->jenis('Sakit')->id,
            'tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-24', 'alasan' => 'rawat inap',
        ]);

        $this->assertSame(5, $hari, 'Rabu–Jumat, Senin, Selasa.');
        $catatan = AbsensiPegawai::query()->whereDate('tanggal', '2027-08-18')->firstOrFail();
        $this->assertNull($catatan->jam_masuk);
        $this->assertSame('rawat inap', $catatan->keterangan);
        $this->assertSame($this->operator->id, $catatan->dikoreksi_oleh_id);
        $log = LogAktivitas::query()->where('aksi', 'absensi_pegawai.ketidakhadiran')->firstOrFail();
        $this->assertSame('07:00:00', $log->nilai_lama['2027-08-18']['jam_masuk']);
        $this->assertSame(3, $this->jumlahGuru()['jenis'][$this->jenis('Sakit')->id], 'Hari yang belum tiba tidak dihitung.');
    }

    public function test_koreksi_hadir_tidak_hadir_dan_hapus(): void
    {
        $koreksi = fn (array $data, string $tanggal = '2027-08-18') => app(KoreksiAbsensiPegawai::class)->handle($this->operator, $this->guru, Carbon::parse($tanggal), $data);

        // Tepat waktu dan Sesuai jam pulang menyimpan jam resmi, tanpa jam karangan (keputusan 154).
        $koreksi(['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'sesuai', 'alasan' => 'lupa absen']);
        $catatan = AbsensiPegawai::query()->firstOrFail();
        $this->assertSame(['07:00:00', '12:00:00', 15], [$catatan->jam_masuk, $catatan->jam_pulang, $catatan->toleransi_menit]);
        $this->assertSame(MetodeAbsen::Koreksi, $catatan->metode_masuk);

        $koreksi(['keadaan' => 'hadir', 'datang' => 'terlambat', 'jam_masuk' => '07:20', 'pulang' => 'pulang_cepat', 'jam_pulang' => '11:30', 'alasan' => 'jam sebenarnya']);
        $this->assertSame(['Terlambat 20 menit', 'Pulang cepat 30 menit'], RekapPegawai::tanda(AbsensiPegawai::query()->firstOrFail()));

        $koreksi(['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'tidak_absen_pulang', 'alasan' => 'belum pulang']);
        $this->assertNull(AbsensiPegawai::query()->firstOrFail()->jam_pulang);

        $koreksi(['keadaan' => 'tidak_hadir', 'jenis_ketidakhadiran_id' => $this->jenis('Izin')->id, 'alasan' => 'salah']);
        $this->assertNull(AbsensiPegawai::query()->firstOrFail()->jam_masuk);

        $koreksi(['keadaan' => 'kosong', 'alasan' => 'salah lagi']);
        $this->assertSame(0, AbsensiPegawai::query()->count());
        $this->assertSame(5, LogAktivitas::query()->where('aksi', 'absensi_pegawai.koreksi')->count());

        foreach ([
            [['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'sesuai', 'alasan' => ''], '2027-08-18', 'alasan'],
            [['keadaan' => 'hadir', 'pulang' => 'sesuai', 'alasan' => 'x'], '2027-08-18', 'datang'],
            [['keadaan' => 'hadir', 'datang' => 'terlambat', 'pulang' => 'sesuai', 'alasan' => 'x'], '2027-08-18', 'jam_masuk'],
            [['keadaan' => 'hadir', 'datang' => 'terlambat', 'jam_masuk' => '07:15', 'pulang' => 'sesuai', 'alasan' => 'x'], '2027-08-18', 'jam_masuk'],
            [['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'pulang_cepat', 'jam_pulang' => '11:45', 'alasan' => 'x'], '2027-08-18', 'jam_pulang'],
            [['keadaan' => 'hadir', 'datang' => 'terlambat', 'jam_masuk' => '09:00', 'pulang' => 'pulang_cepat', 'jam_pulang' => '08:00', 'alasan' => 'x'], '2027-08-18', 'jam_pulang'],
            [['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'sesuai', 'alasan' => 'x'], '2027-08-21', 'keadaan'],
        ] as [$data, $tanggal, $kolom]) {
            try {
                $koreksi($data, $tanggal);
                $this->fail('Seharusnya ditolak: '.json_encode($data));
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kolom, $e->errors(), json_encode($data));
                $this->assertSame(0, AbsensiPegawai::query()->count());
            }
        }
    }

    public function test_koreksi_hari_ini_mempertahankan_masuk_asli_dan_menolak_jam_pulang_yang_belum_lewat(): void
    {
        Carbon::setTestNow('2027-08-20 10:00:00');
        $this->catat('2027-08-20', '07:05:00')->update(['metode_masuk' => MetodeAbsen::Kartu->value]);
        $koreksi = fn (array $data) => app(KoreksiAbsensiPegawai::class)->handle($this->operator, $this->guru, Carbon::parse('2027-08-20'), $data);

        try {
            $koreksi(['keadaan' => 'hadir', 'pulang' => 'sesuai', 'alasan' => 'x']);
            $this->fail('Jam pulang resmi belum lewat.');
        } catch (ValidationException $e) {
            $this->assertSame(['Jam pulang resmi hari ini belum lewat.'], $e->errors()['pulang']);
        }

        // Pilihan Datang diabaikan: jam masuk dari kartu tetap.
        $koreksi(['keadaan' => 'hadir', 'datang' => 'terlambat', 'jam_masuk' => '08:00', 'pulang' => 'pulang_cepat', 'jam_pulang' => '09:30', 'alasan' => 'izin pulang']);
        $catatan = AbsensiPegawai::query()->firstOrFail();
        $this->assertSame(['07:05:00', '09:30:00'], [$catatan->jam_masuk, $catatan->jam_pulang]);
        $this->assertSame(MetodeAbsen::Kartu, $catatan->metode_masuk);

        $this->actingAs($this->operator);
        Livewire::test(KehadiranPegawai::class)
            ->mountAction(TestAction::make('koreksi')->table($this->guru))
            ->assertSchemaStateSet(['keadaan' => 'hadir', 'pulang' => 'pulang_cepat', 'jam_pulang' => '09:30']);
    }

    public function test_toleransi_disalin_ke_catatan_sehingga_mengubah_pengaturan_tidak_mengubah_rekap_lalu(): void
    {
        $lama = $this->catat('2027-08-16', '07:10:00', '12:00:00');
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        app(SimpanPengaturan::class)->jamKerja($admin, [], 5);

        app(KoreksiAbsensiPegawai::class)->handle($this->operator, $this->guru, Carbon::parse('2027-08-17'), ['keadaan' => 'hadir', 'datang' => 'terlambat', 'jam_masuk' => '07:10', 'pulang' => 'sesuai', 'alasan' => 'x']);

        $this->assertSame([], RekapPegawai::tanda($lama->fresh()));
        $this->assertSame(['Terlambat 10 menit'], RekapPegawai::tanda(AbsensiPegawai::query()->whereDate('tanggal', '2027-08-17')->firstOrFail()));

        try {
            app(SimpanPengaturan::class)->jamKerja($admin, [], 500);
            $this->fail('Toleransi di luar 0 sampai 120 ditolak.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }
    }

    public function test_tandai_hadir_massal_melewati_yang_tidak_hadir_dan_bukan_untuk_diri_sendiri(): void
    {
        $budi = $this->buatPegawai('Pak Budi', sejak: '2027-08-16');
        $sakit = $this->buatPegawai('Bu Sakit', sejak: '2027-08-16');
        $operator = $this->buatPegawai('Operator Wajib', PeranBawaan::Operator, '2027-08-16');
        $this->catat('2027-08-18', '07:03:00')->update(['metode_masuk' => MetodeAbsen::Ponsel->value]);
        AbsensiPegawai::query()->create(['akun_id' => $sakit->id, 'tanggal' => '2027-08-18', 'jenis_ketidakhadiran_id' => $this->jenis('Sakit')->id]);

        $this->actingAs($operator);
        Livewire::withQueryParams(['tanggal' => '2027-08-18'])->test(KehadiranPegawai::class)
            ->assertTableBulkActionVisible('tandaiHadir')
            ->callTableBulkAction('tandaiHadir', [$this->guru, $budi], ['alasan' => 'Listrik mati'])
            ->assertNotified('2 pegawai ditandai hadir.');

        $guru = AbsensiPegawai::query()->where('akun_id', $this->guru->id)->firstOrFail();
        $this->assertSame(['07:03:00', '12:00:00'], [$guru->jam_masuk, $guru->jam_pulang], 'Masuk asli dipertahankan, Pulang dilengkapi.');
        $this->assertSame(['jam_masuk' => '07:00:00', 'jam_pulang' => '12:00:00'], AbsensiPegawai::query()->where('akun_id', $budi->id)->firstOrFail()->only(['jam_masuk', 'jam_pulang']));
        $this->assertSame(2, LogAktivitas::query()->where('aksi', 'absensi_pegawai.koreksi')->count());

        $hasil = app(KoreksiAbsensiPegawai::class)->tandaiHadir($operator, [$sakit, $budi], Carbon::parse('2027-08-18'), 'Listrik mati');
        $this->assertSame(['ditandai' => 0, 'dilewati' => ['Bu Sakit', 'Pak Budi']], $hasil);
        $this->assertNull(AbsensiPegawai::query()->where('akun_id', $sakit->id)->firstOrFail()->jam_masuk);

        $this->expectException(AuthorizationException::class);
        app(KoreksiAbsensiPegawai::class)->tandaiHadir($operator, [$budi, $operator], Carbon::parse('2027-08-18'), 'x');
    }

    public function test_tidak_dapat_mengoreksi_diri_sendiri_atau_tanpa_izin(): void
    {
        $operator = $this->buatPegawai('Operator Wajib', PeranBawaan::Operator);
        $data = ['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'sesuai', 'alasan' => 'x'];

        foreach ([[$operator, $operator], [$this->guru, $operator]] as [$pelaku, $target]) {
            try {
                app(KoreksiAbsensiPegawai::class)->handle($pelaku, $target, Carbon::parse('2027-08-18'), $data);
                $this->fail('Seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertSame(0, AbsensiPegawai::query()->count());
            }
        }

        $this->expectException(AuthorizationException::class);
        app(CatatKetidakhadiranPegawai::class)->handle($operator, [
            'akun_id' => $operator->id, 'jenis_ketidakhadiran_id' => $this->jenis('Izin')->id,
            'tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18', 'alasan' => 'x',
        ]);
    }

    public function test_jenis_terpakai_tidak_dapat_dihapus_dan_hanya_admin_yang_mengatur(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $dinas = app(SimpanJenisKetidakhadiran::class)->handle($admin, ['nama' => 'Dinas luar']);
        app(HapusJenisKetidakhadiran::class)->handle($admin, $dinas);
        $this->assertModelMissing($dinas);

        $this->catat('2027-08-18', null)->update(['jenis_ketidakhadiran_id' => $this->jenis('Izin')->id]);

        try {
            app(HapusJenisKetidakhadiran::class)->handle($admin, $this->jenis('Izin'));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertTrue(JenisKetidakhadiran::query()->where('nama', 'Izin')->exists());
        }

        $this->expectException(AuthorizationException::class);
        app(SimpanJenisKetidakhadiran::class)->handle($this->operator, ['nama' => 'X']);
    }

    public function test_halaman_dan_unduhan_sesuai_izin(): void
    {
        $kepala = $this->buatPegawai('Kepala', PeranBawaan::KepalaRa, '2027-08-16');
        $this->catat('2027-08-18', '07:10:00', '12:00:00');

        $this->actingAs($kepala);
        Livewire::test(KehadiranPegawai::class)->assertOk()->assertSee('Bu Guru')
            ->assertActionHidden('catatKetidakhadiran')->assertActionHidden(TestAction::make('koreksi')->table($this->guru));
        Livewire::test(RekapPegawaiBulanan::class)->assertOk()->assertSee('Bu Guru')->assertSee('Cuti melahirkan');
        $this->get(route('rekap-absensi-pegawai.unduh', ['format' => 'xlsx', 'bulan' => '2027-08']))->assertOk();
        $this->get(route('rekap-absensi-pegawai.unduh', ['format' => 'pdf', 'bulan' => '2027-08']))->assertOk();
        $this->get(route('rekap-absensi-pegawai.unduh', ['format' => 'pdf', 'bulan' => 'x']))->assertNotFound();

        $this->actingAs($this->operator);
        Livewire::test(KehadiranPegawai::class)->assertOk()->assertActionVisible('catatKetidakhadiran')
            ->callAction(TestAction::make('koreksi')->table($this->guru), ['keadaan' => 'hadir', 'datang' => 'tepat_waktu', 'pulang' => 'tidak_absen_pulang', 'alasan' => 'perbaikan'])
            ->assertHasNoActionErrors();
        $this->assertSame('07:00:00', AbsensiPegawai::query()->whereDate('tanggal', today())->firstOrFail()->jam_masuk);
        $this->get(RekapPegawaiBulanan::getUrl())->assertForbidden();
        $this->get(route('rekap-absensi-pegawai.unduh', ['format' => 'xlsx', 'bulan' => '2027-08']))->assertForbidden();

        $this->actingAs($this->guru);
        $this->get(KehadiranPegawai::getUrl())->assertForbidden();
        Livewire::test(AbsenSaya::class)->assertOk()->assertSee('Absensi Saya per Bulan')->assertSee('Terlambat');
        Livewire::test(ManageJenisKetidakhadiran::class)->assertForbidden();
    }

    public function test_kehadiran_harian_dapat_dibuka_untuk_tanggal_mendatang(): void
    {
        $this->actingAs($this->operator);
        app(CatatKetidakhadiranPegawai::class)->handle($this->operator, [
            'akun_id' => $this->guru->id, 'jenis_ketidakhadiran_id' => $this->jenis('Izin')->id,
            'tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-08-23', 'alasan' => 'acara keluarga',
        ]);

        $halaman = Livewire::withQueryParams(['tanggal' => '2027-08-23'])->test(KehadiranPegawai::class);
        $halaman->assertSchemaStateSet(['tanggal' => '2027-08-23'], 'form')->assertSee('Izin');

        Livewire::withQueryParams(['tanggal' => '2027-08-24'])->test(KehadiranPegawai::class)
            ->assertSee('Belum waktunya')->assertDontSee('Belum absen');
    }

    /**
     * Pegawai yang baru ditandai wajib absen tidak muncul pada hari sebelum penandaan: hari itu bukan hari kerjanya (alur 10).
     */
    public function test_kehadiran_harian_tidak_memuat_pegawai_pada_hari_sebelum_ditandai_wajib_absen(): void
    {
        $this->actingAs($this->operator);
        $baru = $this->buatPegawai('Bu Baru', sejak: '2027-08-19');

        Livewire::withQueryParams(['tanggal' => '2027-08-18'])->test(KehadiranPegawai::class)
            ->assertSee('Bu Guru')->assertDontSee('Bu Baru');

        Livewire::withQueryParams(['tanggal' => '2027-08-19'])->test(KehadiranPegawai::class)
            ->assertSee('Bu Guru')->assertSee('Bu Baru');

        $this->assertSame(0, RekapPegawai::jumlah(app(RekapPegawai::class)->hari($baru, Carbon::parse('2027-08-16'), Carbon::parse('2027-08-18')))['tanpa_keterangan']);
    }
}
