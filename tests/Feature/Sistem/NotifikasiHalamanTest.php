<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Sistem\DaftarNotifikasi;
use App\Livewire\Sistem\LoncengNotifikasi;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\NotifikasiUji;
use Tests\TestCase;

/**
 * Lonceng dan halaman daftar notifikasi di portal wali dan panel staf (spec 1.6).
 */
class NotifikasiHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function kirimKe(Akun $akun, string $judul, ?string $url = '/staf'): string
    {
        Notification::send($akun, new NotifikasiUji(judulUji: $judul, urlUji: $url));

        return (string) $akun->notifications()->latest()->first()?->id;
    }

    public function test_lonceng_menampilkan_jumlah_dan_daftar_milik_sendiri(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $budi = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kirimKe($siti, 'Tagihan untuk Siti');
        $this->kirimKe($budi, 'Tagihan untuk Budi');
        $this->actingAs($siti);

        Livewire::test(LoncengNotifikasi::class, ['urlSemua' => '/portal/notifikasi'])
            ->assertSee('Tagihan untuk Siti')
            ->assertDontSee('Tagihan untuk Budi')
            ->assertSee('1 belum dibaca')
            ->assertSee('Lihat Semua Notifikasi')
            ->assertSee('Tandai Semua Dibaca');
    }

    public function test_lonceng_tanpa_notifikasi_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create());

        Livewire::test(LoncengNotifikasi::class)
            ->assertSee('Belum ada notifikasi.')
            ->assertDontSee('belum dibaca');
    }

    public function test_tandai_semua_dari_lonceng(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kirimKe($siti, 'A');
        $this->kirimKe($siti, 'B');
        $this->actingAs($siti);

        Livewire::test(LoncengNotifikasi::class)
            ->assertSee('2 belum dibaca')
            ->call('tandaiSemua')
            ->assertDispatchedTo(DaftarNotifikasi::class, DaftarNotifikasi::PERISTIWA_DIBACA)
            ->assertDontSee('belum dibaca');

        $this->assertSame(0, $siti->unreadNotifications()->count());
    }

    public function test_membuka_dari_lonceng_menandai_dibaca_dan_menuju_halaman_tujuan(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $id = $this->kirimKe($siti, 'Tagihan', '/portal/tagihan');
        $this->actingAs($siti);

        Livewire::test(LoncengNotifikasi::class)
            ->call('buka', $id)
            ->assertRedirect('/portal/tagihan');

        $this->assertSame(0, $siti->unreadNotifications()->count());
    }

    public function test_membuka_notifikasi_dengan_alamat_luar_situs_tidak_mengalihkan(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $id = $this->kirimKe($siti, 'Jebakan', 'https://jahat.test/curi');
        $this->actingAs($siti);

        Livewire::test(LoncengNotifikasi::class)
            ->call('buka', $id)
            ->assertNoRedirect();

        $this->assertSame(0, $siti->unreadNotifications()->count());
    }

    public function test_lonceng_tidak_dapat_membuka_notifikasi_akun_lain(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $budi = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $milikBudi = $this->kirimKe($budi, 'Rahasia Budi');
        $this->actingAs($siti);

        Livewire::test(LoncengNotifikasi::class)->call('buka', $milikBudi)->assertNotFound();

        $this->assertSame(1, $budi->unreadNotifications()->count());
    }

    public function test_halaman_daftar_menampilkan_semua_milik_sendiri_dan_tanda_belum_dibaca(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $budi = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kirimKe($siti, 'Tagihan Desember');
        $this->kirimKe($siti, 'Rapor terbit');
        $this->kirimKe($budi, 'Milik Budi');
        $this->actingAs($siti);

        Livewire::test(DaftarNotifikasi::class)
            ->assertSee('Tagihan Desember')
            ->assertSee('Rapor terbit')
            ->assertDontSee('Milik Budi')
            ->assertSee('2 notifikasi belum dibaca.')
            ->assertSee('(belum dibaca)')
            ->call('tandaiSemua')
            ->assertDispatchedTo(LoncengNotifikasi::class, DaftarNotifikasi::PERISTIWA_DIBACA)
            ->assertSee('Semua notifikasi sudah dibaca.')
            ->assertDontSee('(belum dibaca)');
    }

    public function test_waktu_notifikasi_di_halaman_daftar_ditulis_dd_mm_yyyy(): void
    {
        $this->travelTo(Carbon::parse('2027-07-08 09:05'));
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kirimKe($siti, 'Tagihan Juli');
        $this->actingAs($siti);

        Livewire::test(DaftarNotifikasi::class)
            ->assertSee('08/07/2027 09:05')
            ->assertDontSee('Juli 2027');
    }

    public function test_halaman_daftar_dibagi_per_halaman(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        // Setiap notifikasi diberi jarak satu detik, karena urutan daftar memakai waktu dibuat (presisi detik).
        foreach (range(1, 25) as $i) {
            Carbon::setTestNow(now()->startOfDay()->addSeconds($i));
            $this->kirimKe($siti, "Kabar nomor {$i}");
        }

        Carbon::setTestNow();

        $this->actingAs($siti);

        Livewire::test(DaftarNotifikasi::class)
            ->assertSee('Kabar nomor 25')
            ->assertDontSee('Kabar nomor 1<')
            ->assertDontSee('Kabar nomor 5 ')
            ->call('nextPage')
            ->assertSee('Kabar nomor 1')
            ->assertDontSee('Kabar nomor 25');
    }

    public function test_halaman_kosong_menampilkan_keadaan_kosong(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create());

        Livewire::test(DaftarNotifikasi::class)->assertSee('Belum ada notifikasi');
    }

    public function test_halaman_tidak_menyediakan_tombol_hapus(): void
    {
        $siti = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kirimKe($siti, 'Satu');
        $this->actingAs($siti);

        Livewire::test(DaftarNotifikasi::class)
            ->assertDontSee('Hapus')
            ->assertSee('Tandai Semua Dibaca');

        $this->assertFalse(method_exists(DaftarNotifikasi::class, 'hapus'));
        $this->assertFalse(method_exists(LoncengNotifikasi::class, 'hapus'));
    }

    public function test_portal_wali_punya_lonceng_dan_halaman_notifikasi(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->kirimKe($wali, 'Tagihan Desember');
        $this->actingAs($wali);

        $this->get('/portal')->assertOk()->assertSee('sistem.lonceng-notifikasi', false);
        $this->get('/portal/notifikasi')->assertOk()->assertSee('sistem.daftar-notifikasi', false)->assertSee('Tagihan Desember');
    }

    public function test_tamu_dialihkan_ke_login(): void
    {
        $this->get('/portal/notifikasi')->assertRedirect('/login');
        $this->get('/staf/notifikasi')->assertRedirect('/login');
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function semuaPeranStaf(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin],
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
        ];
    }

    #[DataProvider('semuaPeranStaf')]
    public function test_panel_staf_punya_lonceng_dan_halaman_notifikasi_untuk_setiap_peran(PeranBawaan $peran): void
    {
        $staf = Akun::factory()->berperan($peran)->create();
        $this->kirimKe($staf, 'Kabar untuk staf');
        $this->actingAs($staf);

        $this->get('/staf')->assertOk()->assertSee('sistem.lonceng-notifikasi', false);
        $this->get('/staf/notifikasi')->assertOk()->assertSee('sistem.daftar-notifikasi', false)->assertSee('Kabar untuk staf');
    }

    public function test_lonceng_staf_menautkan_ke_halaman_daftar(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create());

        $this->get('/staf')->assertSee('/staf/notifikasi', false);
    }
}
