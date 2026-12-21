<?php

namespace Tests\Feature\Wali;

use App\Actions\Wali\TautkanWali;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\AkunWali\AkunWaliResource;
use App\Filament\Resources\Kesiswaan\AkunWali\Pages\ManageAkunWali;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Sistem\TautanAktivasi;
use App\Notifications\Sistem\TautanAktivasiMassal;
use App\Support\Sistem\EmailAkun;
use Filament\Actions\Testing\TestAction;
use Filament\Pages\BasePage;
use Filament\Schemas\Schema;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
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

    /**
     * Halaman Filament di balik pengujian Livewire, untuk membaca jendela yang sedang terbuka.
     *
     * @param  Testable<covariant Component>  $uji
     */
    private function halamanDari(Testable $uji): BasePage
    {
        $halaman = $uji->instance();
        $this->assertInstanceOf(BasePage::class, $halaman);

        return $halaman;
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

    /**
     * Cek email langsung (Task 14.13, keputusan 133): email terdaftar menampilkan kotak keterangan, Nama berganti nama
     * akun lama, dan tombol simpan menjadi "Tautkan ke Akun Ini" yang membawa id akun lama.
     */
    public function test_tambah_dengan_email_terpakai_menampilkan_akun_lama_lalu_menautkan(): void
    {
        Notification::fake();
        $lama = $this->wali('Wali Lama', $this->buatMurid(['nama_lengkap' => 'Kakak Lama']));
        $baru = $this->buatMurid();

        $halaman = Livewire::test(ManageAkunWali::class)
            ->mountAction('create')
            ->fillForm(['email' => mb_strtoupper($lama->email), 'anak' => [$baru->id]]);

        $isi = Schema::make($this->halamanDari($halaman))->statePath('mountedActions.0.data')->components(AkunWaliResource::formulir(baru: true))->toHtml();
        $this->assertStringContainsString('Email ini sudah dipakai akun Wali Lama · Aktif · wali dari Kakak Lama', $isi);
        $this->assertStringContainsString('Nama akun lama, tidak dapat diubah di sini.', $isi);
        $this->assertSame('Tautkan ke Akun Ini', $this->halamanDari($halaman)->getMountedAction()->getModalSubmitAction()->getLabel());

        // Simpan biasa (tanpa konfirmasi akun lama) ditolak, bukan ditautkan diam-diam.
        $halaman->callMountedAction()->assertNotified('Tidak dapat diproses');
        $this->assertSame(1, $lama->anak()->count());

        $halaman->callMountedAction(['akun_lama_id' => $lama->id])->assertNotified("Anak ditautkan ke akun {$lama->nama}.");
        $this->assertSame(2, $lama->anak()->count());
        $this->assertSame(1, Akun::query()->where('email', $lama->email)->count());
    }

    public function test_email_baru_dan_format_belum_benar_tidak_menampilkan_kotak(): void
    {
        $halaman = Livewire::test(ManageAkunWali::class)->mountAction('create');

        foreach (['baru@contoh.id', 'wali-lama@contoh', 'wali-lama'] as $email) {
            $halaman->fillForm(['email' => $email]);
            $isi = Schema::make($this->halamanDari($halaman))->statePath('mountedActions.0.data')->components(AkunWaliResource::formulir(baru: true))->toHtml();
            $this->assertStringNotContainsString('Email ini sudah dipakai', $isi);
            $this->assertSame('Buat', $this->halamanDari($halaman)->getMountedAction()->getModalSubmitAction()->getLabel());
        }
    }

    public function test_akun_lama_yang_baru_saja_memakai_email_ditolak_saat_simpan(): void
    {
        $baru = $this->buatMurid();

        // Form menampilkan email belum terpakai, lalu akun lain memakainya sebelum disimpan.
        $halaman = Livewire::test(ManageAkunWali::class)
            ->mountAction('create')
            ->fillForm(['nama' => 'Siti', 'email' => 'rebutan@contoh.id', 'anak' => [$baru->id]]);
        $lain = $this->wali('Rebutan');
        $lain->update(['email' => 'rebutan@contoh.id']);

        $halaman->callMountedAction()->assertNotified('Tidak dapat diproses');
        $this->assertSame(0, $baru->wali()->count());

        // Id akun lama yang tidak cocok lagi juga ditolak.
        $halaman->callMountedAction(['akun_lama_id' => $lain->id + 999])->assertNotified('Tidak dapat diproses');
        $this->assertFalse($baru->wali()->exists());
    }

    public function test_akun_nonaktif_manual_ditampilkan_tetapi_tidak_dapat_dipakai(): void
    {
        $manual = $this->wali('Wali Manual', null, 'nonaktifManual');

        $halaman = Livewire::test(ManageAkunWali::class)->mountAction('create')->fillForm(['email' => $manual->email]);
        $isi = Schema::make($this->halamanDari($halaman))->statePath('mountedActions.0.data')->components(AkunWaliResource::formulir(baru: true))->toHtml();

        $this->assertStringContainsString('Nonaktif (manual)', $isi);
        $this->assertStringContainsString('Akun ini dinonaktifkan sekolah, jadi tidak dapat dipakai di sini.', $isi);
        $this->assertTrue($this->halamanDari($halaman)->getMountedAction()->getModalSubmitAction()->isDisabled());
    }

    /**
     * Saran saudara (keputusan 137): murid yang Nomor KK-nya sama dengan saudara yang sudah tertaut menampilkan akun
     * saudara itu, dan "Pakai akun ini" mengisi Email dengan email akun itu.
     */
    public function test_saran_akun_saudara_lewat_nomor_kk(): void
    {
        $kakak = $this->buatMurid(['nama_lengkap' => 'Kakak Sekeluarga', 'no_kk' => '3215010101010001']);
        $adik = $this->buatMurid(['nama_lengkap' => 'Adik Sekeluarga', 'no_kk' => '3215010101010001']);
        $lain = $this->buatMurid(['nama_lengkap' => 'Anak Lain', 'no_kk' => '3215010101010002']);
        $ibu = $this->wali('Ibu Sekeluarga', $kakak);

        $this->assertNull(EmailAkun::saranSaudara([$lain->id]));
        $saran = EmailAkun::saranSaudara([$adik->id]);
        $this->assertTrue($saran['akun']->is($ibu));
        $this->assertTrue($saran['saudara']->is($kakak));

        $halaman = Livewire::test(ManageAkunWali::class)->mountAction('create')->fillForm(['anak' => [$adik->id]]);
        $isi = Schema::make($this->halamanDari($halaman))->statePath('mountedActions.0.data')->components(AkunWaliResource::formulir(baru: true))->toHtml();
        $this->assertStringContainsString('Saudaranya, Kakak Sekeluarga, tertaut ke akun Ibu Sekeluarga', $isi);
    }

    public function test_pilihan_anak_hanya_murid_yang_belum_tertaut_dan_tautan_kedua_ditolak(): void
    {
        $tertaut = $this->buatMurid(['nama_lengkap' => 'Sudah Tertaut']);
        $bebas = $this->buatMurid(['nama_lengkap' => 'Belum Tertaut']);
        $ayah = $this->wali('Ayah', $tertaut);
        $ibu = $this->wali('Ibu');

        $pilihan = AkunWaliResource::pilihanAnak('anak', 'Anak')->getOptions();
        $this->assertArrayHasKey($bebas->id, $pilihan);
        $this->assertArrayNotHasKey($tertaut->id, $pilihan);

        // Menautkan murid yang sudah tertaut ke akun lain ditolak; ke akun yang sama tidak menggandakan.
        $this->assertDitolakDenganPesan(fn () => app(TautkanWali::class)->handle($this->operator, $ibu, $tertaut), "Sudah Tertaut sudah tertaut ke akun wali {$ayah->nama}");
        $this->assertFalse(app(TautkanWali::class)->handle($this->operator, $ayah, $tertaut));
        $this->assertSame(1, $tertaut->wali()->count());

        // Pengaman terakhir di database: aturan unik wali_murid.murid_id.
        $this->expectException(UniqueConstraintViolationException::class);
        $ibu->anak()->attach($tertaut->id);
    }

    /**
     * Menjalankan pekerjaan yang harus ditolak dengan pesan yang memuat `$pesan`.
     */
    private function assertDitolakDenganPesan(\Closure $kerja, string $pesan): void
    {
        try {
            $kerja();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString($pesan, implode(' ', $e->validator->errors()->all()));
        }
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
            ->tap(fn ($halaman) => $this->assertSame('primary', $this->halamanDari($halaman)->getMountedAction()?->getModalSubmitAction()?->getColor()))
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
