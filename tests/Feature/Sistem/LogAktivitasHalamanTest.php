<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\LogAktivitas\LogAktivitasResource;
use App\Filament\Resources\Sistem\LogAktivitas\Pages\ListLogAktivitas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman Log aktivitas di panel staf: hanya Admin dan Kepala RA, hanya baca (alur 1 dan 2).
 */
class LogAktivitasHalamanTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{PeranBawaan, bool}>
     */
    public static function peranDanAkses(): array
    {
        return [
            'Admin' => [PeranBawaan::Admin, true],
            'Kepala RA' => [PeranBawaan::KepalaRa, true],
            'Operator' => [PeranBawaan::Operator, false],
            'Bendahara' => [PeranBawaan::Bendahara, false],
            'Guru' => [PeranBawaan::Guru, false],
        ];
    }

    #[DataProvider('peranDanAkses')]
    public function test_akses_halaman_mengikuti_izin(PeranBawaan $peran, bool $boleh): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        $respons = $this->get('/staf/log-aktivitas');

        $boleh ? $respons->assertOk()->assertSee('Log aktivitas') : $respons->assertForbidden();
    }

    public function test_wali_dan_tamu_ditolak(): void
    {
        $this->get('/staf/log-aktivitas')->assertRedirect('/login');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create())->get('/staf/log-aktivitas')->assertForbidden();
    }

    #[DataProvider('peranDanAkses')]
    public function test_menu_log_hanya_tampil_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $respons = $this->actingAs(Akun::factory()->berperan($peran)->create())->get('/staf')->assertOk();

        $boleh ? $respons->assertSee('/staf/log-aktivitas', false) : $respons->assertDontSee('/staf/log-aktivitas', false);
    }

    public function test_tidak_ada_halaman_buat_ubah_atau_hapus_dan_policy_menolaknya(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $log = app(CatatLog::class)->handle(AksiLog::Tambah, 'uji');

        $this->assertSame(['index'], array_keys(LogAktivitasResource::getPages()));
        $this->assertTrue($admin->can('viewAny', LogAktivitas::class));
        $this->assertTrue($admin->can('view', $log));
        $this->assertFalse($admin->can('create', LogAktivitas::class));
        $this->assertFalse($admin->can('update', $log));
        $this->assertFalse($admin->can('delete', $log));

        $this->actingAs($admin)->get('/staf/log-aktivitas/create')->assertNotFound();
        $this->get("/staf/log-aktivitas/{$log->id}/edit")->assertNotFound();
    }

    public function test_daftar_menampilkan_pelaku_aksi_dan_keterangan_terbaru_di_atas(): void
    {
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $guru = Akun::factory()->create(['nama' => 'Bu Siti']);
        $catat = app(CatatLog::class);
        $lama = $catat->handle(AksiLog::Login, 'masuk ke sistem', pelaku: $guru);
        $baru = $catat->handle(AksiLog::LoginGagal, 'gagal masuk ke sistem', dataTambahan: ['identitas' => 'orang.asing']);
        $sistem = $catat->handle('tagihan.terbit', 'menerbitkan tagihan SPP bulanan');

        $this->actingAs($kepala);

        Livewire::test(ListLogAktivitas::class)
            ->assertCanSeeTableRecords([$sistem, $baru, $lama], inOrder: true)
            ->assertSee('Bu Siti')
            ->assertSee('Masuk')
            ->assertSee('Gagal masuk')
            ->assertSee('Tidak dikenal (orang.asing)')
            ->assertSee('Sistem')
            ->assertSee('tagihan.terbit');
    }

    public function test_pencarian_dan_saringan(): void
    {
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $guru = Akun::factory()->create(['nama' => 'Bu Siti']);
        $catat = app(CatatLog::class);
        $masuk = $catat->handle(AksiLog::Login, 'masuk ke sistem', pelaku: $guru);
        $ganti = $catat->handle(AksiLog::KataSandiGanti, 'mengganti kata sandinya', pelaku: $kepala);

        $this->actingAs($kepala);

        Livewire::test(ListLogAktivitas::class)
            ->searchTable('kata sandi')
            ->assertCanSeeTableRecords([$ganti])
            ->assertCanNotSeeTableRecords([$masuk])
            ->searchTable('')
            ->filterTable('aksi', 'login')
            ->assertCanSeeTableRecords([$masuk])
            ->assertCanNotSeeTableRecords([$ganti])
            ->removeTableFilters()
            ->filterTable('akun_id', $kepala->id)
            ->assertCanSeeTableRecords([$ganti])
            ->assertCanNotSeeTableRecords([$masuk]);
    }

    public function test_saringan_tanggal(): void
    {
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $catat = app(CatatLog::class);
        $kemarin = $catat->handle(AksiLog::Tambah, 'kemarin');
        $this->travel(2)->days();
        $hariIni = $catat->handle(AksiLog::Tambah, 'hari ini');

        $this->actingAs($kepala);

        Livewire::test(ListLogAktivitas::class)
            ->filterTable('tanggal', ['dari' => now()->toDateString(), 'sampai' => now()->toDateString()])
            ->assertCanSeeTableRecords([$hariIni])
            ->assertCanNotSeeTableRecords([$kemarin])
            ->removeTableFilters()
            ->filterTable('tanggal', ['dari' => null, 'sampai' => now()->subDay()->toDateString()])
            ->assertCanSeeTableRecords([$kemarin])
            ->assertCanNotSeeTableRecords([$hariIni]);
    }

    public function test_rincian_menampilkan_nilai_lama_dan_baru(): void
    {
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $log = app(CatatLog::class)->handle(
            AksiLog::Ubah,
            'mengubah peran Guru: menambah 1 izin, mencabut 0 izin',
            nilaiLama: ['nama' => 'Guru', 'izin' => ['murid.lihat']],
            nilaiBaru: ['nama' => 'Guru', 'izin' => ['murid.lihat', 'surat.kelola']],
        );

        $this->actingAs($kepala);

        // Modal Filament tidak ikut dirender di HTML tes, jadi isi rincian diperiksa lewat state kolomnya.
        Livewire::test(ListLogAktivitas::class)
            ->mountAction(TestAction::make('view')->table($log))
            ->assertActionMounted(TestAction::make('view')->table($log));

        $this->assertSame("nama: Guru\nizin: murid.lihat", LogAktivitasResource::formatNilai($log->nilai_lama));
        $this->assertSame("nama: Guru\nizin: murid.lihat, surat.kelola", LogAktivitasResource::formatNilai($log->nilai_baru));
    }

    public function test_format_nilai(): void
    {
        $this->assertNull(LogAktivitasResource::formatNilai(null));
        $this->assertNull(LogAktivitasResource::formatNilai([]));
        $this->assertSame(
            "nama: Budi\nizin: a, b\nkosong: (kosong)\naktif: ya\nbersarang: {\"x\":1}",
            LogAktivitasResource::formatNilai(['nama' => 'Budi', 'izin' => ['a', 'b'], 'kosong' => null, 'aktif' => true, 'bersarang' => ['x' => 1]]),
        );
    }
}
