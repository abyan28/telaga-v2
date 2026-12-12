<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\AkunStaf\Pages\ManageAkunStaf;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman Manajemen Akun di panel staf: akses, daftar, saringan, tombol, dan aksi (spec 1.8).
 */
class AkunStafHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    /**
     * @return list<int>
     */
    private function id(PeranBawaan ...$kode): array
    {
        return array_map(fn (PeranBawaan $k) => Peran::bawaan($k)->id, $kode);
    }

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanAkses(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Operator' => [PeranBawaan::Operator, false],
            'Kepala RA' => [PeranBawaan::KepalaRa, false],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
            'Wali' => [PeranBawaan::Wali, false],
        ];
    }

    #[DataProvider('peranDanAkses')]
    public function test_halaman_hanya_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $this->sebagai($peran);

        $respons = $this->get('/staf/manajemen-akun');

        $boleh ? $respons->assertOk()->assertSee('Manajemen Akun') : $respons->assertForbidden();
    }

    public function test_daftar_hanya_berisi_akun_staf_dengan_peran_dan_status(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        $guruWali = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create(['nama' => 'Bu Rina']);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Pak Budi']);
        $tanpaPeran = Akun::factory()->create(['nama' => 'Calon Wali']);
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)
            ->assertCanSeeTableRecords([$guru, $guruWali])
            ->assertCanNotSeeTableRecords([$wali, $tanpaPeran])
            ->assertSee('Bu Siti')
            ->assertSee('Guru')
            ->assertSee('Aktif');
    }

    public function test_tab_saringan_status_dan_pencarian(): void
    {
        $aktif = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        // Email ditetapkan agar email acak dari faker tidak kebetulan memuat kata yang dicari.
        $belum = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Rina', 'email' => 'rina@contoh.test']);
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)
            ->assertCanSeeTableRecords([$aktif, $belum])
            ->set('activeTab', 'belum_aktif')
            ->assertCanSeeTableRecords([$belum])
            ->assertCanNotSeeTableRecords([$aktif])
            ->set('activeTab', 'aktif')
            ->assertCanSeeTableRecords([$aktif])
            ->assertCanNotSeeTableRecords([$belum])
            ->set('activeTab', 'semua')
            ->searchTable('Siti')
            ->assertCanSeeTableRecords([$aktif])
            ->assertCanNotSeeTableRecords([$belum]);
    }

    public function test_tab_menghitung_hanya_akun_staf_per_status(): void
    {
        Akun::factory()->berperan(PeranBawaan::Guru)->create();
        Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        // Akun yang hanya berperan Wali tidak termasuk hitungan.
        Akun::factory()->belumAktif()->berperan(PeranBawaan::Wali)->create();
        $this->sebagai(PeranBawaan::Admin);

        $tab = (new ManageAkunStaf)->getTabs();

        $this->assertSame(['semua', 'aktif', 'belum_aktif', 'nonaktif'], array_keys($tab));
        // Admin yang sedang masuk ikut terhitung: 1 Admin + 1 Guru aktif, 1 Guru belum aktif.
        $this->assertEquals([3, 2, 1, 0], array_map(fn ($t) => $t->getBadge(), array_values($tab)));
    }

    public function test_tambah_akun_staf_dari_halaman(): void
    {
        Notification::fake();
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)
            ->callAction('create', ['nama' => 'Bu Siti', 'email' => 'siti@contoh.test', 'no_hp' => '081234567890', 'peran' => $this->id(PeranBawaan::Guru)])
            ->assertHasNoFormErrors()
            ->assertNotified('Akun staf dibuat. Tautan aktivasi dikirim ke emailnya.');

        $akun = Akun::query()->where('email', 'siti@contoh.test')->firstOrFail();
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertSame(['guru'], $akun->peran->pluck('kode.value')->all());
    }

    public function test_aturan_yang_ditolak_tampil_sebagai_pemberitahuan(): void
    {
        Akun::factory()->create(['email' => 'siti@contoh.test']);
        $this->sebagai(PeranBawaan::Admin);
        $jumlah = Akun::query()->count();

        Livewire::test(ManageAkunStaf::class)
            ->callAction('create', ['nama' => 'Bu Siti', 'email' => 'siti@contoh.test', 'no_hp' => '081234567890', 'peran' => $this->id(PeranBawaan::Guru)])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame($jumlah, Akun::query()->count());
    }

    public function test_formulir_ubah_terisi_dari_akun_dan_menyimpan_perubahan(): void
    {
        Notification::fake();
        $akun = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create(['nama' => 'Siti', 'email' => 'siti@contoh.test', 'no_hp' => '081234567890']);
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)
            ->mountAction(TestAction::make('edit')->table($akun))
            ->assertSchemaStateSet(['nama' => 'Siti', 'email' => 'siti@contoh.test', 'no_hp' => '081234567890', 'peran' => $this->id(PeranBawaan::Guru)])
            ->setActionData(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.test', 'no_hp' => '081234567890', 'peran' => $this->id(PeranBawaan::Guru, PeranBawaan::Bendahara)])
            ->callMountedAction()
            ->assertNotified('Akun staf disimpan.');

        $akun->refresh();
        $this->assertSame('Siti Aminah', $akun->nama);
        $this->assertEqualsCanonicalizing(['guru', 'bendahara', 'wali'], $akun->peran->pluck('kode.value')->all());
    }

    public function test_tombol_mengikuti_status_dan_akun_sendiri(): void
    {
        $admin = $this->sebagai(PeranBawaan::Admin);
        $belum = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $aktif = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $manual = Akun::factory()->nonaktifManual()->berperan(PeranBawaan::Guru)->create();

        Livewire::test(ManageAkunStaf::class)
            ->assertActionVisible(TestAction::make('kirimUlangTautan')->table($belum))
            ->assertActionVisible(TestAction::make('salinTautan')->table($belum))
            ->assertActionVisible(TestAction::make('nonaktifkan')->table($belum))
            ->assertActionHidden(TestAction::make('aktifkanKembali')->table($belum))
            ->assertActionHidden(TestAction::make('kirimUlangTautan')->table($aktif))
            ->assertActionHidden(TestAction::make('salinTautan')->table($aktif))
            ->assertActionVisible(TestAction::make('nonaktifkan')->table($aktif))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($manual))
            ->assertActionVisible(TestAction::make('aktifkanKembali')->table($manual))
            ->assertActionHidden(TestAction::make('nonaktifkan')->table($admin))
            ->assertActionVisible(TestAction::make('edit')->table($admin));
    }

    public function test_nonaktifkan_dan_aktifkan_kembali_dari_halaman(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)
            ->callAction(TestAction::make('nonaktifkan')->table($akun))
            ->assertNotified("Akun {$akun->nama} dinonaktifkan.");

        $this->assertSame(Akun::STATUS_NONAKTIF, $akun->fresh()->status);

        Livewire::test(ManageAkunStaf::class)
            ->mountAction(TestAction::make('aktifkanKembali')->table($akun->fresh()))
            ->tap(fn ($halaman) => $this->assertSame('primary', $halaman->instance()->getMountedAction()?->getModalSubmitAction()?->getColor()))
            ->callMountedAction()
            ->assertNotified("Akun {$akun->nama} diaktifkan kembali.");

        $this->assertSame(Akun::STATUS_AKTIF, $akun->fresh()->status);
    }

    public function test_admin_aktif_terakhir_ditolak_dengan_pemberitahuan(): void
    {
        $peran = Peran::query()->create(['nama' => 'Pengelola akun', 'dikunci' => false]);
        DB::table('peran_izin')->insert(['peran_id' => $peran->id, 'izin' => 'akun_staf.kelola']);
        $pengelola = Akun::factory()->create();
        $pengelola->peran()->attach($peran->id);
        $adminTerakhir = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $this->actingAs($pengelola);

        Livewire::test(ManageAkunStaf::class)
            ->callAction(TestAction::make('nonaktifkan')->table($adminTerakhir))
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(Akun::STATUS_AKTIF, $adminTerakhir->fresh()->status);
    }

    public function test_kirim_ulang_dan_salin_tautan_dari_halaman(): void
    {
        Notification::fake();
        $belum = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)
            ->callAction(TestAction::make('kirimUlangTautan')->table($belum))
            ->assertNotified('Tautan aktivasi dikirim ke email.')
            ->callAction(TestAction::make('salinTautan')->table($belum))
            ->assertNotified('Tautan aktivasi siap disalin');

        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'akun.tautan_aktivasi_salin')->count());
    }

    public function test_tombol_salin_di_notifikasi_tidak_memutus_atribut_html(): void
    {
        $belum = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManageAkunStaf::class)->callAction(TestAction::make('salinTautan')->table($belum));

        $this->assertTombolSalinAman();
    }
}
