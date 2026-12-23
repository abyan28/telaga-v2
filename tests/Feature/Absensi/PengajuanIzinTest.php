<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\AjukanIzin;
use App\Actions\Absensi\BatalkanPengajuanIzin;
use App\Actions\Absensi\HapusHariLibur;
use App\Actions\Absensi\ProsesPengajuanIzin;
use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Absensi\SimpanHariLibur;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsensiKelasHarian;
use App\Filament\Resources\Absensi\PengajuanIzin\Pages\ManagePengajuanIzin;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Absensi\PengajuanIzinBaru;
use App\Notifications\Absensi\PengajuanIzinDiproses;
use App\Support\Absensi\RekapAbsensi;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Pengajuan izin dan sakit dari wali: ajukan, batal, proses, kabar, lampiran, dan halaman staf (spec 6.3, alur 8).
 * Waktu uji: Rabu 18/08/2027, di dalam semester Ganjil 2027/2028 (berakhir 18/12/2027).
 */
class PengajuanIzinTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use GambarUji;
    use RefreshDatabase;

    private Kelas $kelas;

    private Akun $waliKelas;

    private Akun $wali;

    private Murid $aisyah;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        Storage::fake('local');
        Notification::fake();
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($tahun, 'A1');
        $this->waliKelas = $this->buatGuru('Bu Wali Kelas');
        $this->buatPenugasan($this->kelas, $this->waliKelas, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $this->wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->wali->anak()->attach($this->aisyah->id);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge(['murid_id' => $this->aisyah->id, 'jenis' => 'sakit', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-23', 'keterangan' => 'demam'], $ubah);
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    private function ajukan(array $ubah = [], ?UploadedFile $lampiran = null): PengajuanIzin
    {
        return app(AjukanIzin::class)->handle($this->wali, $this->isian($ubah), $lampiran);
    }

    public function test_wali_mengajukan_dan_wali_kelas_dikabari_tanpa_email(): void
    {
        $pengajuan = $this->ajukan();

        $this->assertSame(StatusPengajuanIzin::Diajukan, $pengajuan->status);
        $this->assertSame($this->kelas->id, $pengajuan->kelas_id);
        $this->assertSame($this->wali->id, $pengajuan->akun_id);
        Notification::assertSentTo($this->waliKelas, PengajuanIzinBaru::class, fn (PengajuanIzinBaru $n): bool => ! $n->punyaEmail() && str_contains($n->pesan(), 'Aisyah'));
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'pengajuan_izin.ajukan')->count());
    }

    public function test_kelas_tanpa_wali_kelas_mengabari_operator(): void
    {
        $lain = $this->buatKelas($this->kelas->tahunAjaran, 'B1');
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($bima, $lain, '2027-07-12');
        $this->wali->anak()->attach($bima->id);
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        app(AjukanIzin::class)->handle($this->wali, $this->isian(['murid_id' => $bima->id]));

        Notification::assertSentTo($operator, PengajuanIzinBaru::class);
        Notification::assertNotSentTo($this->waliKelas, PengajuanIzinBaru::class);
    }

    public function test_hanya_anak_sendiri_yang_aktif_boleh_diajukan(): void
    {
        $asing = $this->buatMurid(['nama_lengkap' => 'Asing']);
        $this->tempatkan($asing, $this->kelas, '2027-07-12');

        $this->expectException(AuthorizationException::class);
        $this->ajukan(['murid_id' => $asing->id]);
    }

    public function test_tanggal_awal_paling_lama_tujuh_hari_sebelum_hari_ini(): void
    {
        $this->assertSame('2027-08-11', $this->ajukan(['tanggal_mulai' => '2027-08-11', 'tanggal_selesai' => '2027-08-11'])->tanggal_mulai->toDateString());

        $this->expectException(ValidationException::class);
        $this->ajukan(['tanggal_mulai' => '2027-08-10', 'tanggal_selesai' => '2027-08-10']);
    }

    public function test_tanggal_akhir_paling_lambat_akhir_semester_berjalan(): void
    {
        $this->assertSame('2027-12-18', $this->ajukan(['tanggal_selesai' => '2027-12-18'])->tanggal_selesai->toDateString());
        $this->wali->refresh();
        PengajuanIzin::query()->delete();

        $this->expectException(ValidationException::class);
        $this->ajukan(['tanggal_selesai' => '2027-12-19']);
    }

    public function test_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->ajukan(['tanggal_selesai' => '2027-08-18']);
    }

    public function test_pengajuan_bertumpuk_ditolak_tetapi_yang_dibatalkan_atau_ditolak_tidak_dihitung(): void
    {
        $pertama = $this->ajukan();

        try {
            $this->ajukan(['tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-08-24']);
            $this->fail('Pengajuan bertumpuk seharusnya ditolak');
        } catch (ValidationException) {
            $this->assertSame(1, PengajuanIzin::query()->count());
        }

        app(BatalkanPengajuanIzin::class)->handle($this->wali, $pertama);
        $this->assertSame(StatusPengajuanIzin::Diajukan, $this->ajukan(['tanggal_mulai' => '2027-08-23', 'tanggal_selesai' => '2027-08-24'])->status);
    }

    public function test_keterangan_dan_jenis_wajib(): void
    {
        foreach ([['keterangan' => ''], ['jenis' => 'alpa']] as $ubah) {
            try {
                $this->ajukan($ubah);
                $this->fail('Isian tidak sah seharusnya ditolak');
            } catch (ValidationException) {
                $this->assertSame(0, PengajuanIzin::query()->count());
            }
        }
    }

    public function test_lampiran_disimpan_privat_dan_dibuka_lewat_rute_berizin(): void
    {
        $pengajuan = $this->ajukan(lampiran: UploadedFile::fake()->createWithContent('surat.jpg', $this->jpeg(800, 600)));

        $this->assertNotNull($pengajuan->lampiran);
        Storage::disk('local')->assertExists($pengajuan->lampiran);

        $this->actingAs($this->waliKelas)->get(route('berkas', ['jenis' => 'lampiran-izin', 'id' => $pengajuan->slug]))->assertOk();
        $this->actingAs($this->wali)->get(route('berkas', ['jenis' => 'lampiran-izin', 'id' => $pengajuan->slug]))->assertOk();
        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($lain)->get(route('berkas', ['jenis' => 'lampiran-izin', 'id' => $pengajuan->slug]))->assertForbidden();
        $guruLain = $this->buatGuru('Bu Lain');
        $this->actingAs($guruLain)->get(route('berkas', ['jenis' => 'lampiran-izin', 'id' => $pengajuan->slug]))->assertForbidden();
    }

    public function test_wali_membatalkan_sebelum_diproses_saja(): void
    {
        $pengajuan = $this->ajukan();

        $batal = app(BatalkanPengajuanIzin::class)->handle($this->wali, $pengajuan);
        $this->assertSame(StatusPengajuanIzin::Dibatalkan, $batal->status);
        $this->assertNotNull($batal->dibatalkan_pada);

        $this->expectException(ValidationException::class);
        app(BatalkanPengajuanIzin::class)->handle($this->wali, $pengajuan);
    }

    public function test_wali_lain_tidak_boleh_membatalkan(): void
    {
        $pengajuan = $this->ajukan();
        $lain = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->expectException(AuthorizationException::class);
        app(BatalkanPengajuanIzin::class)->handle($lain, $pengajuan);
    }

    public function test_pengajuan_diterima_terisi_lagi_saat_hari_libur_dihapus_atau_dipersingkat(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $pengajuan = $this->ajukan();
        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);
        $this->assertSame(3, AbsensiMurid::query()->count());

        // Libur 19 dan 20 dengan penghapusan absensi: catatan dari pengajuan ikut terhapus.
        $libur = app(SimpanHariLibur::class)->handle($operator, ['keterangan' => 'Libur', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-20'], null, true);
        $this->assertSame(['2027-08-23'], AbsensiMurid::query()->get()->map(fn (AbsensiMurid $a): string => $a->tanggal->toDateString())->all());

        // Dipersingkat menjadi 19 saja: tanggal 20 kembali Sakit dari pengajuan.
        app(SimpanHariLibur::class)->handle($operator, ['keterangan' => 'Libur', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-19'], $libur);
        $this->assertSame(['2027-08-20', '2027-08-23'], AbsensiMurid::query()->orderBy('tanggal')->get()->map(fn (AbsensiMurid $a): string => $a->tanggal->toDateString())->all());

        // Dihapus: tanggal 19 juga kembali.
        app(HapusHariLibur::class)->handle($operator, $libur->fresh());
        $catatan = AbsensiMurid::query()->whereDate('tanggal', '2027-08-19')->firstOrFail();
        $this->assertSame(StatusAbsensi::Sakit, $catatan->status);
        $this->assertSame($pengajuan->id, $catatan->pengajuan_izin_id);
        $this->assertSame(3, AbsensiMurid::query()->count());
    }

    public function test_menerapkan_ulang_pengajuan_tidak_menimpa_isian_guru(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $pengajuan = $this->ajukan(['tanggal_selesai' => '2027-08-19']);
        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);
        AbsensiMurid::query()->update(['status' => StatusAbsensi::Hadir, 'pengajuan_izin_id' => null]);

        $libur = app(SimpanHariLibur::class)->handle($operator, ['keterangan' => 'Libur', 'tanggal_mulai' => '2027-08-19', 'tanggal_selesai' => '2027-08-19'], null, true);
        AbsensiMurid::query()->create(['murid_id' => $this->aisyah->id, 'kelas_id' => $this->kelas->id, 'tanggal' => '2027-08-19', 'status' => StatusAbsensi::Hadir, 'diubah_oleh_id' => $this->waliKelas->id]);
        app(HapusHariLibur::class)->handle($operator, $libur);

        $this->assertSame(StatusAbsensi::Hadir, AbsensiMurid::query()->whereDate('tanggal', '2027-08-19')->sole()->status);
    }

    public function test_menerima_mengisi_hari_efektif_saja_dan_hari_itu_tetap_belum_diisi_untuk_kelas(): void
    {
        // 19 (Kamis), 20 (Jumat), 21-22 akhir pekan, 23 (Senin) dengan satu hari libur pada 20.
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        app(SimpanHariLibur::class)->handle($operator, ['keterangan' => 'Libur', 'tanggal_mulai' => '2027-08-20', 'tanggal_selesai' => '2027-08-20']);
        $pengajuan = $this->ajukan();

        $diterima = app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);

        $this->assertSame(StatusPengajuanIzin::Diterima, $diterima->status);
        $this->assertSame($this->waliKelas->id, $diterima->diproses_oleh_id);
        $this->assertSame(['2027-08-19', '2027-08-23'], AbsensiMurid::query()->orderBy('tanggal')->get()->map(fn (AbsensiMurid $a): string => $a->tanggal->toDateString())->all());
        $catatan = AbsensiMurid::query()->firstOrFail();
        $this->assertSame(StatusAbsensi::Sakit, $catatan->status);
        $this->assertSame('demam', $catatan->keterangan);
        $this->assertSame($pengajuan->id, $catatan->pengajuan_izin_id);
        $this->assertSame(0, AbsensiKelas::query()->count());
        Notification::assertSentTo($this->wali, PengajuanIzinDiproses::class, fn (PengajuanIzinDiproses $n): bool => $n->diterima && ! $n->punyaEmail());

        $rekap = app(RekapAbsensi::class);
        $this->assertSame(0, $rekap->perMuridSemester($this->aisyah, $this->kelas->tahunAjaran->semester->first())['sakit']);
    }

    public function test_menerima_menimpa_status_lama_dan_melaporkannya_di_log(): void
    {
        app(SimpanAbsensiKelas::class)->handle($this->waliKelas, $this->kelas->id, '2027-08-17', [['murid_id' => $this->aisyah->id, 'status' => 'alpa']]);
        $pengajuan = $this->ajukan(['tanggal_mulai' => '2027-08-17', 'tanggal_selesai' => '2027-08-17', 'jenis' => 'izin']);

        $lama = app(ProsesPengajuanIzin::class)->statusLama($pengajuan);
        $this->assertSame('Alpa', $lama[0]['status']);

        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);

        $catatan = AbsensiMurid::query()->sole();
        $this->assertSame(StatusAbsensi::Izin, $catatan->status);
        $this->assertSame($pengajuan->id, $catatan->pengajuan_izin_id);
        $log = LogAktivitas::query()->where('aksi', 'pengajuan_izin.terima')->sole();
        $this->assertSame(['2027-08-17' => 'alpa'], $log->data_tambahan['status_lama_ditimpa']);
        $this->assertSame(1, AbsensiKelas::query()->count());
    }

    public function test_pengajuan_yang_sudah_lewat_tetap_dapat_diproses(): void
    {
        $pengajuan = $this->ajukan(['tanggal_mulai' => '2027-08-12', 'tanggal_selesai' => '2027-08-13']);
        Carbon::setTestNow('2027-08-30 09:00:00');

        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);

        $this->assertSame(2, AbsensiMurid::query()->count());
    }

    public function test_menolak_wajib_beralasan_dan_wali_dikabari(): void
    {
        $pengajuan = $this->ajukan();

        try {
            app(ProsesPengajuanIzin::class)->tolak($this->waliKelas, $pengajuan, '  ');
            $this->fail('Alasan wajib');
        } catch (ValidationException) {
            $this->assertSame(StatusPengajuanIzin::Diajukan, $pengajuan->fresh()->status);
        }

        $ditolak = app(ProsesPengajuanIzin::class)->tolak($this->waliKelas, $pengajuan, 'Tanggal tidak sesuai');

        $this->assertSame('Tanggal tidak sesuai', $ditolak->alasan_tolak);
        $this->assertSame(0, AbsensiMurid::query()->count());
        Notification::assertSentTo($this->wali, PengajuanIzinDiproses::class, fn (PengajuanIzinDiproses $n): bool => ! $n->diterima && str_contains($n->pesan(), 'Tanggal tidak sesuai'));
    }

    public function test_pengajuan_yang_sudah_diproses_tidak_dapat_diproses_lagi(): void
    {
        $pengajuan = $this->ajukan();
        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);

        $this->expectException(ValidationException::class);
        app(ProsesPengajuanIzin::class)->tolak($this->waliKelas, $pengajuan, 'Salah');
    }

    public function test_siapa_yang_boleh_memproses(): void
    {
        $pengajuan = $this->ajukan();
        $pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelas, $pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');
        $guruLain = $this->buatGuru('Bu Lain');
        $kepalaRa = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();

        foreach ([$pendamping, $guruLain, $kepalaRa, $this->wali] as $akun) {
            $this->assertFalse(ProsesPengajuanIzin::boleh($akun, $pengajuan));
        }

        $this->assertTrue(ProsesPengajuanIzin::boleh($this->waliKelas, $pengajuan));
        $this->assertTrue(ProsesPengajuanIzin::boleh(Akun::factory()->berperan(PeranBawaan::Operator)->create(), $pengajuan));

        $this->expectException(AuthorizationException::class);
        app(ProsesPengajuanIzin::class)->terima($pendamping, $pengajuan);
    }

    public function test_tahun_ajaran_selesai_mengunci_penerimaan(): void
    {
        $pengajuan = $this->ajukan();
        $this->kelas->tahunAjaran->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        app(ProsesPengajuanIzin::class)->terima(Akun::factory()->berperan(PeranBawaan::Operator)->create(), $pengajuan);
    }

    public function test_halaman_hanya_menampilkan_pengajuan_kelas_wali_kelas_itu(): void
    {
        $this->ajukan();
        $lain = $this->buatKelas($this->kelas->tahunAjaran, 'B1');
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($bima, $lain, '2027-07-12');
        $waliBima = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $waliBima->anak()->attach($bima->id);
        app(AjukanIzin::class)->handle($waliBima, $this->isian(['murid_id' => $bima->id]));

        $this->actingAs($this->waliKelas);
        Livewire::test(ManagePengajuanIzin::class)->assertCanSeeTableRecords(PengajuanIzin::query()->where('murid_id', $this->aisyah->id)->get())->assertCountTableRecords(1);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(ManagePengajuanIzin::class)->assertCountTableRecords(2);
    }

    public function test_terima_dan_tolak_dari_halaman(): void
    {
        $a = $this->ajukan();
        $this->actingAs($this->waliKelas);

        Livewire::test(ManagePengajuanIzin::class)
            ->callAction(TestAction::make('terima')->table($a))
            ->assertNotified('Pengajuan diterima. Absensi sudah diisi.');

        $this->assertSame(StatusPengajuanIzin::Diterima, $a->fresh()->status);

        $b = $this->ajukan(['tanggal_mulai' => '2027-09-01', 'tanggal_selesai' => '2027-09-01']);
        Livewire::test(ManagePengajuanIzin::class)
            ->set('activeTab', 'menunggu')
            ->callAction(TestAction::make('tolak')->table($b), ['alasan' => 'Salah tanggal'])
            ->assertNotified('Pengajuan ditolak.');

        $this->assertSame(StatusPengajuanIzin::Ditolak, $b->fresh()->status);
    }

    public function test_kepala_ra_hanya_melihat_tanpa_tombol_proses(): void
    {
        $a = $this->ajukan();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());

        Livewire::test(ManagePengajuanIzin::class)
            ->assertTableActionHidden('terima', $a)
            ->assertTableActionHidden('tolak', $a)
            ->assertTableActionVisible('rincian', $a);
    }

    public function test_halaman_absensi_kelas_menandai_pengajuan_menunggu(): void
    {
        $this->ajukan();
        $this->actingAs($this->waliKelas);

        Livewire::test(AbsensiKelasHarian::class)->assertSee('1 pengajuan izin atau sakit');
    }

    public function test_halaman_absensi_menampilkan_tanda_dari_pengajuan_wali(): void
    {
        $pengajuan = $this->ajukan(['tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18']);
        app(ProsesPengajuanIzin::class)->terima($this->waliKelas, $pengajuan);
        $this->actingAs($this->waliKelas);

        Livewire::test(AbsensiKelasHarian::class)
            ->assertSet('data.baris', fn (array $b): bool => array_values($b)[0]['status'] === 'sakit' && array_values($b)[0]['dari_pengajuan'] === true);
    }
}
