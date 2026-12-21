<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\Peran;
use App\Notifications\Sistem\TautanAktivasi;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Filament\Pages\BasePage;
use Filament\Schemas\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Component;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Task 14.13: kartu Akun Wali di tab Orang Tua/Wali profil murid (keputusan 136, 138), kolom dan saringan Akun Wali di
 * tabel Murid (keputusan 137), dan Tambah Akun staf yang menambahkan peran ke akun lama (keputusan 133).
 */
class AkunWaliMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    private function waliDari(Murid $murid, string $nama = 'Rina Marlina', string $keadaan = 'create'): Akun
    {
        $factory = Akun::factory()->berperan(PeranBawaan::Wali)->state(['nama' => $nama, 'email' => 'rina@contoh.id', 'username' => 'rina']);
        $wali = $keadaan === 'create' ? $factory->create() : $factory->{$keadaan}()->create();
        $wali->anak()->attach($murid->id);

        return $wali;
    }

    /**
     * Isi jendela aksi yang sedang terbuka, digambar langsung dari schema-nya (isi modal tidak ikut di HTML uji Livewire).
     *
     * @param  Testable<covariant Component>  $halaman
     */
    private function isiJendela(Testable $halaman): string
    {
        $komponen = $this->halamanDari($halaman);

        return (string) $komponen->getMountedAction()?->getSchema(Schema::make($komponen)->statePath('mountedActions.0.data'))?->toHtml();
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

    private function aksi(string $nama): TestAction
    {
        return TestAction::make($nama)->schemaComponent('orang-tua.akun-wali', 'content');
    }

    public function test_kartu_menampilkan_akun_tertaut_bagi_operator_dan_kepala_ra(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->waliDari($murid);

        foreach ([PeranBawaan::Operator, PeranBawaan::KepalaRa, PeranBawaan::Admin] as $peran) {
            $this->sebagai($peran);
            $this->get("/staf/murid/{$murid->id}?tab=orang-tua")
                ->assertOk()
                ->assertSeeInOrder(['Akun Wali', 'Rina Marlina', 'rina@contoh.id', 'rina', 'Aktif', 'Terakhir Masuk', 'Ayah']);
        }
    }

    public function test_kartu_tidak_tampil_bagi_guru_dan_bendahara(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun, 'A1');
        $murid = $this->buatMurid();
        $this->tempatkan($murid, $kelas, '2026-07-12');
        $this->waliDari($murid);

        $guru = $this->sebagai(PeranBawaan::Guru);
        $this->buatPenugasan($kelas, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->get("/staf/murid/{$murid->id}?tab=orang-tua")->assertOk()->assertDontSee('rina@contoh.id');

        $this->sebagai(PeranBawaan::Bendahara);
        $this->get("/staf/murid/{$murid->id}?tab=orang-tua")->assertOk()->assertDontSee('rina@contoh.id');
    }

    public function test_aksi_kartu_hanya_untuk_pengelola_akun_wali(): void
    {
        $murid = $this->buatMurid();
        $this->waliDari($murid, keadaan: 'belumAktif');

        // Aksi kartu yang tersembunyi tidak terdaftar sama sekali, jadi diperiksa lewat HTML halaman.
        $this->sebagai(PeranBawaan::KepalaRa);
        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertSee('rina@contoh.id')
            ->assertDontSeeHtml('lepasAkunWali')
            ->assertDontSeeHtml('kirimTautanAktivasiWali')
            ->assertDontSeeHtml('tautkanAkunWali');

        $this->sebagai(PeranBawaan::Operator);
        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertActionVisible($this->aksi('lepasAkunWali'))
            ->assertActionVisible($this->aksi('kirimTautanAktivasiWali'))
            ->assertActionVisible($this->aksi('salinTautanAktivasiWali'))
            ->assertDontSeeHtml('tautkanAkunWali');
    }

    public function test_belum_punya_akun_wali_lalu_tautkan_akun_baru(): void
    {
        Notification::fake();
        $murid = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$murid->id}?tab=orang-tua")->assertOk()->assertSee('Belum punya akun wali.');

        Livewire::test(LihatMurid::class, ['record' => $murid->id])
            ->assertDontSeeHtml('lepasAkunWali')
            ->callAction($this->aksi('tautkanAkunWali'), ['nama' => 'Ibu Bima', 'email' => 'ibu.bima@contoh.id'])
            ->assertNotified('Akun wali dibuat dan ditautkan. Tautan aktivasi dikirim ke emailnya.');

        $akun = Akun::query()->where('email', 'ibu.bima@contoh.id')->sole();
        $this->assertTrue($murid->wali()->sole()->is($akun));
        Notification::assertSentTo($akun, TautanAktivasi::class);
    }

    public function test_tautkan_ke_akun_saudara_dan_lepas(): void
    {
        $kakak = $this->buatMurid(['nama_lengkap' => 'Kakak', 'no_kk' => '3215010101010001']);
        $adik = $this->buatMurid(['nama_lengkap' => 'Adik', 'no_kk' => '3215010101010001']);
        $ibu = $this->waliDari($kakak, 'Ibu Kakak');
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/murid/{$adik->id}?tab=orang-tua")->assertOk()->assertSee('Belum punya akun wali.');

        // Saran saudara tampil di jendela; Pakai akun ini mengisi Email, lalu simpan menautkan ke akun itu.
        $halaman = Livewire::test(LihatMurid::class, ['record' => $adik->id])->mountAction($this->aksi('tautkanAkunWali'));
        $this->assertStringContainsString('Saudaranya, Kakak, tertaut ke akun Ibu Kakak', $this->isiJendela($halaman));

        $halaman->callAction(TestAction::make('pakaiAkunSaudara')->schemaComponent('saran-saudara', 'mountedActionSchema0'))
            ->assertSet('mountedActions.0.data.email', $ibu->email);
        $isi = $this->isiJendela($halaman);
        $this->assertStringContainsString('Email ini sudah dipakai akun Ibu Kakak', $isi);
        $this->assertStringNotContainsString('Saudaranya, Kakak', $isi);
        $halaman->callMountedAction(['akun_lama_id' => $ibu->id])->assertNotified("Adik ditautkan ke akun {$ibu->nama}.");

        $this->assertTrue($adik->wali()->sole()->is($ibu));

        Livewire::test(LihatMurid::class, ['record' => $adik->id])
            ->callAction($this->aksi('lepasAkunWali'))
            ->assertNotified('Tautan akun wali dilepas.');
        $this->assertSame(0, $adik->wali()->count());
        $this->assertSame(1, $ibu->anak()->count());
    }

    public function test_kolom_dan_saringan_akun_wali_di_tabel_murid(): void
    {
        $tertaut = $this->buatMurid(['nama_lengkap' => 'Tertaut']);
        $bebas = $this->buatMurid(['nama_lengkap' => 'Bebas']);
        $this->waliDari($tertaut);

        $this->sebagai(PeranBawaan::Operator);
        Livewire::test(DaftarMurid::class)
            ->assertTableColumnExists('akun_wali')
            ->filterTable('belum_akun_wali')
            ->assertCanSeeTableRecords([$bebas])
            ->assertCanNotSeeTableRecords([$tertaut])
            ->removeTableFilter('belum_akun_wali')
            ->toggleAllTableColumns()
            ->sortTable('akun_wali')
            ->assertOk()
            ->sortTable('akun_wali', 'desc')
            ->assertCanSeeTableRecords([$tertaut, $bebas], inOrder: true);

        $this->sebagai(PeranBawaan::Bendahara);
        Livewire::test(DaftarMurid::class)->assertTableColumnHidden('akun_wali')->assertTableFilterHidden('belum_akun_wali');
    }

    public function test_tambah_akun_staf_dengan_email_wali_menambahkan_peran(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $wali = $this->waliDari($murid);
        $this->sebagai(PeranBawaan::Admin);
        $guru = Peran::bawaan(PeranBawaan::Guru)->id;

        $halaman = Livewire::test(ManageAkunStaf::class)->mountAction('create')->fillForm(['email' => $wali->email, 'peran' => [$guru]]);
        $isi = Schema::make($this->halamanDari($halaman))->statePath('mountedActions.0.data')->components(AkunStafResource::formulir(baru: true))->toHtml();
        $this->assertStringContainsString('Email ini sudah dipakai akun Rina Marlina · Aktif · wali dari Citra', $isi);
        $this->assertSame('Tambahkan Peran ke Akun Ini', $this->halamanDari($halaman)->getMountedAction()->getModalSubmitAction()->getLabel());

        $halaman->callMountedAction()->assertNotified('Tidak dapat diproses');
        $this->assertFalse($wali->fresh()->punyaPeranStaf());

        $halaman->callMountedAction(['akun_lama_id' => $wali->id])->assertNotified('Peran ditambahkan ke akun Rina Marlina.');

        $wali->refresh()->load('peran');
        $this->assertTrue($wali->punyaPeranStaf());
        $this->assertTrue($wali->adalahWali());
        $this->assertSame(1, Akun::query()->where('email', $wali->email)->count());
    }
}
