<?php

namespace Tests\Feature\Sistem;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\PeriksaDokumen;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Sistem\HubungkanAkunPegawai;
use App\Actions\Sistem\SimpanPegawai;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\AkunWali\Pages\ManageAkunWali;
use App\Filament\Resources\Sistem\Pegawai\Pages\DaftarPegawai;
use App\Filament\Resources\Sistem\Pegawai\Pages\LihatPegawai;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pegawai;
use App\Notifications\Sistem\TautanAktivasi;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\IsianPegawaiUji;
use Tests\TestCase;

/**
 * Pegawai yang juga wali murid (Task 11.13, spec 11.13): menghubungkan akun wali ke pegawai, membuat akun wali dari
 * baris pegawai (dengan dan tanpa anak), pegawai berakun wali tidak ikut absensi, menu Daftarkan Anak ke RA bagi akun
 * staf, dan peran Wali yang terpasang saat pendaftaran guru diterima.
 */
class PegawaiWaliTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private Akun $operator;

    private Akun $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
    }

    /**
     * Pegawai tanpa akun.
     */
    private function penjaga(string $nama = 'Pak Penjaga', ?string $noHp = null): Pegawai
    {
        return app(SimpanPegawai::class)->handle($this->operator, null, IsianPegawaiUji::lengkap(['fungsi' => 'tendik', 'nama' => $nama] + ($noHp === null ? [] : ['no_hp' => $noHp])));
    }

    /**
     * Membuat akun wali dari pegawai lewat action.
     *
     * @param  array<string, mixed>  $data
     * @param  list<Murid>  $anak
     */
    private function buatAkunWali(Akun $pelaku, Pegawai $pegawai, array $data = [], array $anak = []): Akun
    {
        return app(HubungkanAkunPegawai::class)->buatAkunWali($pelaku, $pegawai, $data + ['email' => 'penjaga@contoh.test'], $anak);
    }

    // --- Hubungkan Akun untuk akun hanya-Wali ---

    public function test_akun_hanya_wali_dapat_dihubungkan_ke_pegawai_tanpa_akun_dan_namanya_mengikuti_pegawai(): void
    {
        $penjaga = $this->penjaga('Budi Santoso Lengkap');
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Budi']);

        $hasil = app(HubungkanAkunPegawai::class)->handle($this->operator, $penjaga, $wali);

        $this->assertSame($wali->id, $hasil->akun_id);
        $this->assertSame('Budi Santoso Lengkap', $wali->fresh()->nama);
        $this->assertTrue($wali->fresh()->adalahWali());
    }

    public function test_calon_wali_tanpa_peran_dapat_dihubungkan_ke_pegawai(): void
    {
        $penjaga = $this->penjaga();
        $calon = Akun::factory()->create();

        app(HubungkanAkunPegawai::class)->handle($this->operator, $penjaga, $calon);

        $this->assertSame($calon->id, $penjaga->fresh()->akun_id);
    }

    public function test_akun_wali_yang_sudah_terhubung_ke_pegawai_lain_tetap_ditolak(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $pertama = $this->penjaga('Pegawai Satu');
        $kedua = $this->penjaga('Pegawai Dua');
        app(HubungkanAkunPegawai::class)->handle($this->operator, $pertama, $wali);

        try {
            app(HubungkanAkunPegawai::class)->handle($this->operator, $kedua, $wali);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['Akun ini sudah terhubung ke pegawai lain.'], $e->errors()['akun_id']);
        }

        $this->assertNull($kedua->fresh()->akun_id);
    }

    public function test_lengkapi_profil_dari_akun_wali_tetap_ditolak(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $this->expectException(AuthorizationException::class);

        app(SimpanPegawai::class)->handle($this->operator, $wali, IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));
    }

    // --- Buat Akun Wali dari baris pegawai ---

    public function test_buat_akun_wali_dengan_anak_memasang_peran_tautan_dan_mengirim_tautan_aktivasi(): void
    {
        $penjaga = $this->penjaga('Pak Penjaga', '081234567890');
        $anak = $this->buatMurid();
        $log = LogAktivitas::query()->count();

        $akun = $this->buatAkunWali($this->operator, $penjaga, [], [$anak]);

        $this->assertSame('Pak Penjaga', $akun->nama);
        $this->assertSame('penjaga@contoh.test', $akun->email);
        $this->assertSame('081234567890', $akun->fresh()->nomorHp());
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertTrue($akun->fresh()->adalahWali());
        $this->assertTrue($akun->anak()->whereKey($anak->id)->exists());
        $this->assertSame($akun->id, $penjaga->fresh()->akun_id);
        $this->assertSame('081234567890', $penjaga->fresh()->no_hp, 'Nomor HP tetap di data pegawai.');
        Notification::assertSentToTimes($akun, TautanAktivasi::class, 1);
        $this->assertGreaterThan($log, LogAktivitas::query()->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'pegawai.hubungkan')->count());
    }

    public function test_buat_akun_wali_tanpa_anak_membuat_calon_wali_tanpa_peran(): void
    {
        $akun = $this->buatAkunWali($this->operator, $this->penjaga());

        $this->assertSame(0, $akun->fresh()->peran()->count());
        $this->assertFalse($akun->fresh()->adalahWali());
        $this->assertSame(0, $akun->anak()->count());
        $this->assertSame($akun->id, Pegawai::query()->sole()->akun_id);
        Notification::assertSentToTimes($akun, TautanAktivasi::class, 1);
    }

    public function test_buat_akun_wali_oleh_admin_juga_boleh(): void
    {
        $akun = $this->buatAkunWali($this->admin, $this->penjaga());

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
    }

    public function test_email_yang_sudah_dipakai_akun_lain_menautkan_akun_itu_tanpa_akun_kedua(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti', 'email' => 'siti@contoh.test']);
        $penjaga = $this->penjaga('Siti Aminah Lengkap');
        $jumlahAkun = Akun::query()->count();
        $anak = $this->buatMurid();

        $akun = $this->buatAkunWali($this->operator, $penjaga, ['email' => 'siti@contoh.test'], [$anak]);

        $this->assertSame($guru->id, $akun->id);
        $this->assertSame($jumlahAkun, Akun::query()->count());
        $this->assertSame('Siti Aminah Lengkap', $guru->fresh()->nama);
        $this->assertTrue($guru->fresh()->adalahWali());
        $this->assertTrue($guru->fresh()->punyaPeranStaf(), 'Peran Guru tidak hilang.');
        Notification::assertNotSentTo($guru, TautanAktivasi::class);
    }

    public function test_email_milik_akun_yang_terhubung_ke_pegawai_lain_ditolak_tanpa_sisa(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['email' => 'siti@contoh.test']);
        app(SimpanPegawai::class)->handle($this->operator, $guru, IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));
        $penjaga = $this->penjaga();
        $anak = $this->buatMurid();

        try {
            $this->buatAkunWali($this->operator, $penjaga, ['email' => 'siti@contoh.test'], [$anak]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('akun_id', $e->errors());
        }

        $this->assertNull($penjaga->fresh()->akun_id);
        $this->assertSame(0, $guru->anak()->count(), 'Tautan anak ikut dibatalkan.');
        $this->assertFalse($guru->fresh()->adalahWali());
        Notification::assertNothingSent();
    }

    public function test_buat_akun_wali_yang_gagal_tidak_meninggalkan_akun_atau_hubungan(): void
    {
        $penjaga = $this->penjaga();
        $jumlahAkun = Akun::query()->count();

        foreach (['', 'bukan-email'] as $email) {
            try {
                $this->buatAkunWali($this->operator, $penjaga, ['email' => $email]);
                $this->fail('Seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertNotEmpty($e->errors());
            }
        }

        $this->assertSame($jumlahAkun, Akun::query()->count());
        $this->assertNull($penjaga->fresh()->akun_id);
        Notification::assertNothingSent();
    }

    public function test_akun_wali_yang_dinonaktifkan_manual_tidak_dapat_dihubungkan_lewat_email(): void
    {
        $penjaga = $this->penjaga();
        Akun::factory()->nonaktifManual()->create(['email' => 'penjaga@contoh.test']);

        $this->expectException(ValidationException::class);

        $this->buatAkunWali($this->operator, $penjaga);
    }

    public function test_pegawai_yang_sudah_berakun_tidak_dapat_dibuatkan_akun_wali(): void
    {
        $pegawai = app(SimpanPegawai::class)->handle($this->operator, Akun::factory()->berperan(PeranBawaan::Guru)->create(), IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));

        $this->expectException(ValidationException::class);

        $this->buatAkunWali($this->operator, $pegawai);
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function peranTanpaIzin(): array
    {
        return [
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('peranTanpaIzin')]
    public function test_peran_tanpa_izin_tidak_dapat_membuat_akun_wali_dari_pegawai(PeranBawaan $peran): void
    {
        $penjaga = $this->penjaga();
        $jumlahAkun = Akun::query()->count();

        try {
            $this->buatAkunWali(Akun::factory()->berperan($peran)->create(), $penjaga);
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame($jumlahAkun + 1, Akun::query()->count(), 'Hanya akun pelaku yang bertambah.');
            $this->assertNull($penjaga->fresh()->akun_id);
        }
    }

    // --- Halaman Pegawai ---

    public function test_aksi_buat_akun_wali_tampil_bagi_operator_dan_admin_pada_pegawai_tanpa_akun(): void
    {
        $penjaga = $this->penjaga();
        $berakun = app(SimpanPegawai::class)->handle($this->operator, Akun::factory()->berperan(PeranBawaan::Guru)->create(), IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));

        foreach ([$this->operator, $this->admin] as $pelaku) {
            $this->actingAs($pelaku);

            Livewire::test(DaftarPegawai::class)
                ->assertActionVisible(TestAction::make('buatAkunWali')->table($penjaga))
                ->assertActionHidden(TestAction::make('buatAkunWali')->table($berakun));
        }
    }

    public function test_buat_akun_wali_dari_baris_pegawai_dengan_anak(): void
    {
        $this->actingAs($this->operator);
        $penjaga = $this->penjaga('Pak Penjaga', '081234567890');
        $anak = $this->buatMurid();

        // Isian Nomor HP tidak ada: nomornya sudah di data pegawai.
        Livewire::test(DaftarPegawai::class)
            ->mountAction(TestAction::make('buatAkunWali')->table($penjaga))
            ->assertSchemaComponentDoesNotExist('no_hp', 'mountedActionSchema0');

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('buatAkunWali')->table($penjaga), ['email' => 'penjaga@contoh.test', 'anak' => [$anak->id]])
            ->assertHasNoFormErrors();

        $akun = Akun::query()->where('email', 'penjaga@contoh.test')->sole();
        $this->assertSame($akun->id, $penjaga->fresh()->akun_id);
        $this->assertTrue($akun->adalahWali());
        $this->assertSame([$anak->id], $akun->anak()->pluck('murid.id')->all());
    }

    public function test_buat_akun_wali_dari_halaman_rincian_tanpa_anak(): void
    {
        $this->actingAs($this->operator);
        $penjaga = $this->penjaga();

        Livewire::test(LihatPegawai::class, ['record' => $penjaga->id])
            ->assertActionVisible('buatAkunWali')
            ->callAction('buatAkunWali', ['email' => 'penjaga@contoh.test'])
            ->assertHasNoFormErrors();

        $this->assertNotNull($penjaga->fresh()->akun_id);
        $this->assertFalse($penjaga->fresh()->akun->adalahWali());
    }

    public function test_email_wajib_dan_harus_email_di_formulir_buat_akun_wali(): void
    {
        $this->actingAs($this->operator);
        $penjaga = $this->penjaga();

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('buatAkunWali')->table($penjaga), ['email' => ''])
            ->assertHasFormErrors(['email' => 'required']);

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('buatAkunWali')->table($penjaga), ['email' => 'bukan-email'])
            ->assertHasFormErrors(['email' => 'email']);
    }

    public function test_pilihan_hubungkan_akun_memuat_akun_wali_dan_menyembunyikan_yang_sudah_terhubung(): void
    {
        $this->actingAs($this->operator);
        $penjaga = $this->penjaga();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Pak Budi Wali']);
        $terpakai = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Terpakai']);
        app(SimpanPegawai::class)->handle($this->operator, $terpakai, IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('hubungkan')->table($penjaga), ['akun_id' => $terpakai->id])
            ->assertNotified('Tidak dapat diproses');

        $this->assertNull($penjaga->fresh()->akun_id);

        Livewire::test(DaftarPegawai::class)
            ->callAction(TestAction::make('hubungkan')->table($penjaga), ['akun_id' => $wali->id])
            ->assertHasNoFormErrors();

        $this->assertSame($wali->id, $penjaga->fresh()->akun_id);
        $this->assertSame('Pak Penjaga', $wali->fresh()->nama);
    }

    public function test_halaman_rincian_menampilkan_wali_dari_nama_anak(): void
    {
        $this->actingAs($this->operator);
        $anak = $this->buatMurid(['nama_lengkap' => 'Ananda Rizky']);
        $penjaga = $this->penjaga();
        $akun = $this->buatAkunWali($this->operator, $penjaga, [], [$anak]);

        $this->get("/staf/pegawai/{$penjaga->id}")
            ->assertOk()
            ->assertSee('Wali dari')
            ->assertSee('Ananda Rizky');

        $this->assertSame($akun->id, $penjaga->fresh()->akun_id);
    }

    public function test_halaman_rincian_pegawai_tanpa_anak_tidak_menampilkan_nama_anak(): void
    {
        $this->actingAs($this->operator);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $pegawai = app(SimpanPegawai::class)->handle($this->operator, $guru, IsianPegawaiUji::lengkap(['jabatan' => 'Guru']));
        $this->buatMurid(['nama_lengkap' => 'Anak Orang Lain']);

        $this->get("/staf/pegawai/{$pegawai->id}")->assertOk()->assertDontSee('Anak Orang Lain');
    }

    public function test_daftar_akun_wali_menandai_wali_yang_juga_pegawai_dan_urutannya_berjalan(): void
    {
        $this->actingAs($this->operator);
        $anak = $this->buatMurid();
        $akun = $this->buatAkunWali($this->operator, $this->penjaga(), [], [$anak]);
        $biasa = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        Livewire::test(ManageAkunWali::class)
            ->assertCanSeeTableRecords([$akun, $biasa])
            ->assertTableColumnStateSet('pegawai', 'Pegawai', $akun)
            ->assertTableColumnStateSet('pegawai', null, $biasa)
            ->sortTable('pegawai')->assertOk()
            ->sortTable('pegawai', 'desc')->assertOk();
    }

    // --- Pegawai berakun wali tidak ikut absensi ---

    public function test_pegawai_berakun_hanya_wali_tidak_wajib_absen_dan_tidak_membuka_panel_staf(): void
    {
        $anak = $this->buatMurid();
        $akun = $this->buatAkunWali($this->operator, $this->penjaga(), [], [$anak]);
        $akun->forceFill(['status' => Akun::STATUS_AKTIF])->save();

        // Sakelar Wajib Absen yang terkirim dari formulir diabaikan untuk akun tanpa peran staf.
        app(SimpanPegawai::class)->handle($this->operator, Pegawai::query()->sole(), ['wajib_absen' => true]);

        $this->assertFalse($akun->fresh()->wajib_absen);
        $this->assertSame(0, Akun::query()->where('wajib_absen', true)->count());
        $this->assertFalse($akun->fresh()->canAccessPanel(filament()->getPanel('staf')));

        $this->actingAs($akun->fresh())->get('/staf')->assertForbidden();
    }

    public function test_sakelar_wajib_absen_tidak_tampil_di_formulir_pegawai_berakun_wali(): void
    {
        $this->actingAs($this->operator);
        $anak = $this->buatMurid();
        $this->buatAkunWali($this->operator, $this->penjaga(), [], [$anak]);
        $berstaf = app(SimpanPegawai::class)->handle($this->operator, Akun::factory()->berperan(PeranBawaan::Operator)->create(), IsianPegawaiUji::lengkap(['jabatan' => 'Staf']));
        $wali = Pegawai::query()->whereNot('id', $berstaf->id)->sole();

        Livewire::test(DaftarPegawai::class)
            ->mountAction(TestAction::make('edit')->table($wali))
            ->assertSchemaComponentHidden('wajib_absen')
            ->unmountAction()
            ->mountAction(TestAction::make('edit')->table($berstaf))
            ->assertSchemaComponentVisible('wajib_absen');
    }

    // --- Menu Daftarkan Anak ke RA ---

    public function test_menu_daftarkan_anak_tampil_bagi_akun_staf_peran_apa_pun_saat_periode_dibuka(): void
    {
        $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);

        foreach ([PeranBawaan::Guru, PeranBawaan::Operator, PeranBawaan::Bendahara, PeranBawaan::KepalaRa, PeranBawaan::Admin] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())
                ->get('/staf')
                ->assertOk()
                ->assertSee('Daftarkan Anak ke RA')
                ->assertSee(route('ppdb.formulir.baru'), false);
        }
    }

    public function test_menu_daftarkan_anak_tersembunyi_tanpa_periode_dibuka(): void
    {
        $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Ditutup);

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())
            ->get('/staf')
            ->assertOk()
            ->assertDontSee('Daftarkan Anak ke RA');
    }

    public function test_akun_staf_yang_sudah_berperan_wali_melihat_portal_wali_bukan_daftarkan_anak(): void
    {
        $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $guruWali = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();

        $this->actingAs($guruWali)
            ->get('/staf')
            ->assertOk()
            ->assertSee('Portal Wali')
            ->assertDontSee('Daftarkan Anak ke RA');
    }

    public function test_guru_membuka_formulir_ppdb_baru_saat_periode_dibuka_dan_ditolak_halus_saat_tutup(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $this->actingAs($guru)->get(route('ppdb.formulir.baru'))->assertRedirect(route('portal.pendaftaran'));

        $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);

        $this->actingAs($guru)->get(route('ppdb.formulir.baru'))->assertOk();
    }

    // --- Peran Wali setelah pendaftaran diterima ---

    public function test_guru_yang_mendaftarkan_anak_menjadi_wali_setelah_diterima_tanpa_kehilangan_peran_guru(): void
    {
        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->buatWilayahUji();
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2026-01-01']);
        app(SimpanPengaturan::class)->handle($this->admin, ['akun_kas_tunai_bawaan_id' => $tunai->id]);

        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($guru, $this->isianFormulirLengkap());
        $this->unggahSemuaDokumen($pendaftaran);
        $pendaftaran = app(KirimPendaftaran::class)->handle($guru, $pendaftaran->refresh())->refresh();

        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);
        $this->assertFalse($guru->fresh()->adalahWali(), 'Peran Wali belum terpasang saat pendaftaran baru dikirim.');

        app(CatatPembayaran::class)->handle($bendahara, [
            'tagihan' => [$pendaftaran->tagihanBiayaPendaftaran()->id],
            'jumlah' => 100_000,
            'metode' => 'tunai',
            'tanggal_bayar' => '2026-10-05',
        ]);

        foreach ($pendaftaran->refresh()->dokumen()->get() as $dokumen) {
            app(PeriksaDokumen::class)->handle($this->operator, $dokumen, StatusDokumen::Diterima->value);
        }

        $pendaftaran = Pendaftaran::query()->findOrFail($pendaftaran->id);
        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->status);

        $guru = $guru->fresh();
        $this->assertTrue($guru->adalahWali());
        $this->assertTrue($guru->punyaPeranStaf());
        $this->assertTrue($guru->selaluWajibAbsen(), 'Peran Guru tetap, jadi tetap wajib absen.');
        $this->assertTrue($guru->anak()->whereKey($pendaftaran->murid_id)->exists());
        $this->assertInstanceOf(PeriodePpdb::class, $periode);
    }
}
