<?php

namespace Tests\Feature\Rapor;

use App\Actions\Rapor\BukaRevisiRapor;
use App\Actions\Rapor\KabariRaporTerbit;
use App\Actions\Rapor\SetujuiRapor;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Http\Controllers\Rapor\UnduhRaporWali;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Rapor\RaporWali;
use App\Models\Kesiswaan\Murid;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Rapor\RaporTerbit;
use App\Support\Portal\AnakWali;
use App\Support\Rapor\IsiCetakRapor;
use App\Support\Rapor\SusunIsiRapor;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use RuntimeException;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataRaporUji;
use Tests\TestCase;

/**
 * Rapor di portal wali dan kabar pada tanggal pembagian (spec 7.7). Tanggal pembagian 30/07/2027, hari uji 26/07/2027.
 */
class RaporPortalTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataRaporUji;
    use RefreshDatabase;

    private Akun $ibu;

    private Akun $ayahBima;

    protected function setUp(): void
    {
        parent::setUp();

        $this->siapkanRapor();
        Notification::fake();
        $this->ibu = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->ayahBima = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->aisyah->wali()->attach($this->ibu);
        $this->bima->wali()->attach($this->ayahBima);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Melengkapi, mengajukan, dan menerbitkan rapor seorang murid (versi terbarunya).
     */
    private function terbitkan(Murid $murid): Rapor
    {
        $rapor = $this->lengkapi($murid);
        $this->ajukan($rapor);
        app(SetujuiRapor::class)->handle($this->kepala, [$rapor->fresh() ?? $rapor]);

        return $rapor->fresh() ?? $rapor;
    }

    /**
     * Maju ke hari pembagian rapor.
     */
    private function hariPembagian(): void
    {
        Carbon::setTestNow('2027-07-30 06:00:00');
    }

    public function test_wali_baru_melihat_rapor_mulai_tanggal_pembagian(): void
    {
        $rapor = $this->terbitkan($this->aisyah);
        $this->actingAs($this->ibu);

        Livewire::test(RaporWali::class)->assertSee('Belum ada rapor')->assertDontSee('Unduh PDF');
        $this->get(route('portal.rapor.pdf', $rapor))->assertNotFound();
        Livewire::test(BerandaWali::class)->assertSee('Belum terbit')->assertDontSee('sudah terbit');

        $this->hariPembagian();

        Livewire::test(RaporWali::class)->assertSee('Semester Ganjil 2027/2028')->assertSee('Unduh PDF');
        Livewire::test(BerandaWali::class)->assertSee('sudah terbit')->assertDontSee('Belum terbit');
        $this->get(route('portal.rapor.pdf', $rapor))->assertOk()->assertHeader('content-type', 'application/pdf');
        // Alamat dengan id angka tidak dikenal; hanya slug acak yang berlaku.
        $this->get('/portal/rapor/'.$rapor->id.'/pdf')->assertNotFound();
        $this->assertTrue(LogAktivitas::query()->where('aksi', AksiLog::Ekspor->value)->exists());
    }

    public function test_rapor_belum_terbit_dan_anak_orang_lain_tidak_dapat_dibuka(): void
    {
        $this->terbitkan($this->aisyah);
        $drafBima = $this->rapor($this->bima);
        $this->hariPembagian();

        $this->actingAs($this->ayahBima);
        Livewire::test(RaporWali::class)->assertSee('Belum ada rapor');
        $this->get(route('portal.rapor.pdf', $drafBima))->assertNotFound();
        $this->get(route('portal.rapor.pdf', $this->rapor($this->aisyah)))->assertNotFound();

        // `?anak=` milik orang lain diabaikan.
        Livewire::withQueryParams(['anak' => $this->aisyah->slug])->test(RaporWali::class)->assertDontSee('Aisyah Putri');
    }

    public function test_notifikasi_memilih_anak_yang_dimaksud(): void
    {
        // Satu murid satu akun wali (Task 14.13): Bima dipindah ke akun ibu yang juga wali Aisyah.
        $this->bima->wali()->sync([$this->ibu->id]);

        Livewire::actingAs($this->ibu)->withQueryParams(['anak' => $this->bima->slug])->test(RaporWali::class);

        $this->assertSame($this->bima->id, session(AnakWali::KUNCI_SESI));
    }

    public function test_selama_revisi_versi_lama_terlihat_lalu_diganti_versi_baru(): void
    {
        $v1 = $this->terbitkan($this->aisyah);
        $this->hariPembagian();
        app(BukaRevisiRapor::class)->handle($this->kepala, $v1, 'Salah ketik');
        $this->actingAs($this->ibu);

        $this->assertSame([$v1->id], RaporWali::daftarRapor($this->aisyah)->modelKeys());
        $this->get(route('portal.rapor.pdf', $v1))->assertOk();
        $this->get(route('portal.rapor.pdf', $this->rapor($this->aisyah)))->assertNotFound();

        $v2 = $this->terbitkan($this->aisyah);

        $this->assertSame([$v2->id], RaporWali::daftarRapor($this->aisyah)->modelKeys());
        $this->get(route('portal.rapor.pdf', $v1))->assertNotFound();
        Livewire::test(RaporWali::class)->assertSee('(diperbarui)');
    }

    public function test_riwayat_pengukuran_tampil_untuk_wali(): void
    {
        $this->lengkapi($this->aisyah);

        Livewire::actingAs($this->ibu)->test(RaporWali::class)->assertSee('20/07/2027')->assertSee('105 cm')->assertSee('49,5 cm');
    }

    public function test_catatan_salinan_digital_hanya_di_unduhan_wali(): void
    {
        $rapor = $this->terbitkan($this->aisyah);
        $isi = app(SusunIsiRapor::class)->siapCetak((array) $rapor->isi_terbit);

        $this->assertStringContainsString(UnduhRaporWali::CATATAN_SALINAN, view('cetak.rapor', ['isi' => [...$isi, 'catatan_salinan' => UnduhRaporWali::CATATAN_SALINAN]])->render());
        $this->assertStringNotContainsString(UnduhRaporWali::CATATAN_SALINAN, view('cetak.rapor', ['isi' => app(IsiCetakRapor::class)->untuk($rapor)])->render());
    }

    public function test_kabar_dikirim_pada_tanggal_pembagian_dan_tidak_ganda(): void
    {
        $this->terbitkan($this->aisyah);

        // Sebelum tanggal pembagian tidak ada kabar, walau tugas dijalankan.
        $this->artisan('telaga:kabari-rapor')->assertSuccessful();
        Notification::assertNotSentTo($this->ibu, RaporTerbit::class);

        $this->hariPembagian();
        $this->artisan('telaga:kabari-rapor')->assertSuccessful();
        $this->artisan('telaga:kabari-rapor')->assertSuccessful();

        Notification::assertSentToTimes($this->ibu, RaporTerbit::class, 1);
        Notification::assertSentTo($this->ibu, RaporTerbit::class, fn (RaporTerbit $n, array $saluran): bool => $saluran === ['database', 'mail']
            && str_contains($n->pesan(), 'Ganjil 2027/2028') && $n->url() === route('portal.rapor', ['anak' => $this->aisyah->slug], absolute: false));
        Notification::assertNotSentTo($this->ayahBima, RaporTerbit::class);
        $this->assertNotNull($this->rapor($this->aisyah)->email_dikirim_pada);

        $jadwal = collect(app(Schedule::class)->events())->first(fn (Event $e): bool => str_contains((string) $e->command, 'telaga:kabari-rapor'));
        $this->assertSame('0 6 * * *', $jadwal?->expression);
    }

    public function test_terbit_sesudah_tanggal_pembagian_langsung_dikabarkan_termasuk_revisi(): void
    {
        $this->hariPembagian();
        $v1 = $this->terbitkan($this->aisyah);

        Notification::assertSentToTimes($this->ibu, RaporTerbit::class, 1);

        app(BukaRevisiRapor::class)->handle($this->kepala, $v1, 'Salah ketik');
        $this->terbitkan($this->aisyah);

        Notification::assertSentToTimes($this->ibu, RaporTerbit::class, 2);
        Notification::assertSentTo($this->ibu, RaporTerbit::class, fn (RaporTerbit $n): bool => $n->versi === 2 && str_contains($n->judul(), 'diperbarui'));
    }

    public function test_anak_tanpa_wali_aktif_dikabari_setelah_wali_tertaut(): void
    {
        $this->aisyah->wali()->detach();
        $this->hariPembagian();
        $this->terbitkan($this->aisyah);

        $this->assertNull($this->rapor($this->aisyah)->email_dikirim_pada);

        $this->aisyah->wali()->attach($this->ibu);
        $this->assertSame(1, app(KabariRaporTerbit::class)->handle());
        Notification::assertSentToTimes($this->ibu, RaporTerbit::class, 1);
    }

    public function test_kegagalan_kabar_tidak_membatalkan_penerbitan(): void
    {
        $this->hariPembagian();
        $this->mock(KabariRaporTerbit::class)->shouldReceive('handle')->once()->andThrow(new RuntimeException('antrean mati'));

        $this->assertSame('terbit', $this->terbitkan($this->aisyah)->status->value);
    }
}
