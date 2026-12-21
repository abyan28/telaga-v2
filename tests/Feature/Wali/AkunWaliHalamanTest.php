<?php

namespace Tests\Feature\Wali;

use App\Actions\Wali\TautkanWali;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\AkunWali\Pages\ManageAkunWali;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Sistem\TautanAktivasi;
use App\Notifications\Sistem\TautanAktivasiMassal;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Halaman Akun Wali di panel staf: daftar, tab, pencarian, tambah, ubah, tautkan, lepas, tautan aktivasi, dan aksi massal (spec 2.4).
 */
class AkunWaliHalamanTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->actingAs($this->operator);
    }

    private function wali(string $nama, ?Murid $anak = null, string $keadaan = 'create'): Akun
    {
        $factory = Akun::factory()->berperan(PeranBawaan::Wali)->state(['nama' => $nama, 'email' => Str::slug($nama).'@contoh.test']);
        $wali = $keadaan === 'create' ? $factory->create() : $factory->{$keadaan}()->create();
        $wali->anak()->attach(($anak ?? $this->buatMurid())->id);

        return $wali;
    }

    public function test_daftar_hanya_memuat_akun_wali_dan_tab_status_menghitungnya(): void
    {
        $aktif = $this->wali('Wali Aktif');
        $belum = $this->wali('Wali Belum', null, 'belumAktif');
        $nonaktif = $this->wali('Wali Nonaktif', null, 'nonaktifManual');
        $staf = Akun::factory()->berperan(PeranBawaan::Bendahara)->create(['nama' => 'Bendahara']);

        Livewire::test(ManageAkunWali::class)
            ->assertCanSeeTableRecords([$aktif, $belum, $nonaktif])
            ->assertCanNotSeeTableRecords([$staf])
            ->set('activeTab', 'belum_aktif')
            ->assertCanSeeTableRecords([$belum])
            ->assertCanNotSeeTableRecords([$aktif, $nonaktif]);

        $tab = (new ManageAkunWali)->getTabs();
        $this->assertSame(['semua', 'aktif', 'belum_aktif', 'nonaktif'], array_keys($tab));
        $this->assertEquals([3, 1, 1, 1], array_map(fn ($t) => $t->getBadge(), array_values($tab)));
    }

    public function test_pencarian_nama_email_dan_nama_anak(): void
    {
        $budi = $this->wali('Budi Wali', $this->buatMurid(['nama_lengkap' => 'Anak Mawar']));
        $siti = $this->wali('Siti Wali', $this->buatMurid(['nama_lengkap' => 'Anak Melati']));

        foreach (['Budi', $budi->email, 'Mawar'] as $kata) {
            Livewire::test(ManageAkunWali::class)
                ->searchTable($kata)
                ->assertCanSeeTableRecords([$budi])
                ->assertCanNotSeeTableRecords([$siti]);
        }
    }

    public function test_menu_dan_halaman_hanya_untuk_pemegang_izin_akun_wali_kelola(): void
    {
        $this->get('/staf/akun-wali')->assertOk()->assertSee('Akun Wali');

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru] as $peran) {
            $this->actingAs(Akun::factory()->berperan($peran)->create())->get('/staf/akun-wali')->assertForbidden();
        }
    }

    public function test_tambah_akun_wali_baru_dengan_dua_anak(): void
    {
        Notification::fake();
        $a = $this->buatMurid(['nama_lengkap' => 'Anak A']);
        $b = $this->buatMurid(['nama_lengkap' => 'Anak B']);

        Livewire::test(ManageAkunWali::class)
            ->callAction('create', ['nama' => 'Siti Aminah', 'email' => 'siti@contoh.id', 'anak' => [$a->id, $b->id]])
            ->assertNotified('Akun wali dibuat. Tautan aktivasi dikirim ke emailnya.');

        $akun = Akun::query()->where('email', 'siti@contoh.id')->sole();
        $this->assertSame(2, $akun->anak()->count());
        Notification::assertSentTo($akun, TautanAktivasi::class);
    }

    public function test_tambah_dengan_email_terpakai_menautkan_akun_yang_ada(): void
    {
        Notification::fake();
        $lama = $this->wali('Wali Lama');
        $baru = $this->buatMurid();

        Livewire::test(ManageAkunWali::class)
            ->callAction('create', ['nama' => 'Siapa Saja', 'email' => $lama->email, 'anak' => [$baru->id]])
            ->assertNotified('Email itu sudah dipakai. Akun Wali Lama ditautkan ke anak.');

        $this->assertSame(2, $lama->anak()->count());
        $this->assertSame(1, Akun::query()->where('email', $lama->email)->count());
    }

    public function test_tambah_yang_ditolak_aturan_tampil_sebagai_pemberitahuan(): void
    {
        $manual = $this->wali('Wali Manual', null, 'nonaktifManual');
        $baru = $this->buatMurid();

        Livewire::test(ManageAkunWali::class)
            ->callAction('create', ['nama' => 'X', 'email' => $manual->email, 'anak' => [$baru->id]])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(0, $baru->wali()->count());
    }

    public function test_kolom_nomor_hp_dibaca_dari_orang_tua_anak_dan_formulir_tanpa_isian_nomor(): void
    {
        $wali = $this->wali('Wali Bernomor');
        $wali->anak()->attach($this->buatMurid(['ibu_no_hp' => '081234500009', 'ayah_no_hp' => null])->id);

        Livewire::test(ManageAkunWali::class)
            ->assertTableColumnStateSet('no_hp', '081234500009', $wali)
            ->mountAction('create')
            ->assertSchemaComponentDoesNotExist('no_hp', 'mountedActionSchema0');
    }

    public function test_ubah_akun_wali_dari_halaman(): void
    {
        $wali = $this->wali('Nama Lama');

        Livewire::test(ManageAkunWali::class)
            ->callAction(TestAction::make('edit')->table($wali), ['nama' => 'Nama Baru', 'email' => $wali->email])
            ->assertNotified('Akun wali disimpan.');

        $this->assertSame('Nama Baru', $wali->fresh()->nama);
    }

    public function test_tautkan_dan_lepas_anak_dari_halaman(): void
    {
        $wali = $this->wali('Wali', $this->buatMurid(['nama_lengkap' => 'Anak Pertama']));
        $kedua = $this->buatMurid(['nama_lengkap' => 'Anak Kedua']);

        Livewire::test(ManageAkunWali::class)
            ->callAction(TestAction::make('tautkanAnak')->table($wali), ['anak' => [$kedua->id]])
            ->assertNotified('1 anak ditautkan.');
        $this->assertSame(2, $wali->anak()->count());

        Livewire::test(ManageAkunWali::class)
            ->callAction(TestAction::make('lepasAnak')->table($wali), ['murid' => $kedua->id])
            ->assertNotified('Tautan anak dilepas.');
        $this->assertSame(1, $wali->anak()->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'wali.lepas')->count());
    }

    public function test_tombol_aksi_tampil_sesuai_status_akun(): void
    {
        $aktif = $this->wali('Aktif');
        $belum = $this->wali('Belum', null, 'belumAktif');
        $otomatis = $this->wali('Otomatis', null, 'nonaktifOtomatis');
        $manual = $this->wali('Manual', null, 'nonaktifManual');

        $halaman = Livewire::test(ManageAkunWali::class);

        $halaman
            ->assertActionVisible(TestAction::make('nonaktifkan')->table($aktif))
            ->assertActionHidden(TestAction::make('kirimTautan')->table($aktif))
            ->assertActionHidden(TestAction::make('aktifkanKembali')->table($aktif))
            ->assertActionVisible(TestAction::make('kirimTautan')->table($belum))
            ->assertActionVisible(TestAction::make('salinTautan')->table($belum))
            ->assertActionVisible(TestAction::make('kirimTautan')->table($otomatis))
            ->assertActionHidden(TestAction::make('salinTautan')->table($otomatis))
            ->assertActionHidden(TestAction::make('aktifkanKembali')->table($otomatis))
            ->assertActionVisible(TestAction::make('aktifkanKembali')->table($manual))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($manual));
    }

    public function test_nonaktifkan_dan_aktifkan_kembali_dari_halaman(): void
    {
        $wali = $this->wali('Wali');

        Livewire::test(ManageAkunWali::class)
            ->callAction(TestAction::make('nonaktifkan')->table($wali))
            ->assertNotified('Akun Wali dinonaktifkan.');
        $this->assertSame(Akun::STATUS_NONAKTIF, $wali->fresh()->status);

        Livewire::test(ManageAkunWali::class)
            ->mountAction(TestAction::make('aktifkanKembali')->table($wali->fresh()))
            ->tap(fn ($halaman) => $this->assertSame('primary', $halaman->instance()->getMountedAction()?->getModalSubmitAction()?->getColor()))
            ->callMountedAction()
            ->assertNotified('Akun Wali diaktifkan kembali.');
        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_kirim_dan_salin_tautan_dari_halaman(): void
    {
        Notification::fake();
        $belum = $this->wali('Belum', null, 'belumAktif');

        Livewire::test(ManageAkunWali::class)
            ->callAction(TestAction::make('kirimTautan')->table($belum))
            ->assertNotified('Tautan aktivasi dikirim ke email.')
            ->callAction(TestAction::make('salinTautan')->table($belum))
            ->assertNotified('Tautan aktivasi siap disalin');

        Notification::assertSentToTimes($belum, TautanAktivasi::class, 1);
    }

    public function test_tombol_salin_di_notifikasi_tidak_memutus_atribut_html(): void
    {
        $belum = $this->wali('Belum', null, 'belumAktif');

        Livewire::test(ManageAkunWali::class)->callAction(TestAction::make('salinTautan')->table($belum));

        $this->assertTombolSalinAman();
    }

    public function test_aksi_massal_mengirim_ke_yang_dicentang_dan_melaporkan_yang_dilewati(): void
    {
        Notification::fake();
        $belum = $this->wali('Belum', null, 'belumAktif');
        $aktif = $this->wali('Aktif');
        $tidakDicentang = $this->wali('Tidak Dicentang', null, 'belumAktif');

        Livewire::test(ManageAkunWali::class)
            ->selectTableRecords([$belum->id, $aktif->id])
            ->callAction(TestAction::make('kirimTautanMassal')->table()->bulk())
            ->assertNotified('1 terkirim, 1 dilewati.');

        Notification::assertSentTo($belum, TautanAktivasiMassal::class);
        Notification::assertNotSentTo($aktif, TautanAktivasiMassal::class);
        Notification::assertNotSentTo($tidakDicentang, TautanAktivasiMassal::class);
    }

    public function test_tombol_tidak_tampil_untuk_akun_wali_yang_juga_staf(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Guru Wali']);
        app(TautkanWali::class)->handle($this->operator, $guru, $this->buatMurid());

        Livewire::test(ManageAkunWali::class)
            ->assertCanSeeTableRecords([$guru])
            ->assertActionHidden(TestAction::make('edit')->table($guru))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($guru))
            ->assertActionVisible(TestAction::make('tautkanAnak')->table($guru));
    }
}
