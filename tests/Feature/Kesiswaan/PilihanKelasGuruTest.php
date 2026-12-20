<?php

namespace Tests\Feature\Kesiswaan;

use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Absensi\PengajuanIzin\Pages\ManagePengajuanIzin;
use App\Filament\Resources\Kesiswaan\Murid\Pages\DaftarMurid;
use App\Filament\Resources\Keuangan\SaldoTabungan\Pages\ManageSaldoTabungan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Pilihan kelas di saringan tabel mengikuti batas data akun: guru hanya melihat kelas yang diampunya (Task 14.1, catatan 123).
 */
class PilihanKelasGuruTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private Kelas $kelasSaya;

    private Kelas $kelasLain;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-12-03 10:00:00');
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->kelasSaya = $this->buatKelas($tahun, 'A1');
        $this->kelasLain = $this->buatKelas($tahun, 'A2');
    }

    private function guruWaliKelas(): Akun
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->buatPenugasan($this->kelasSaya, $guru, JenisPenugasan::WaliKelas, '2026-07-12');
        $this->actingAs($guru);

        return $guru;
    }

    /**
     * @return list<string>
     */
    private function pilihanFilter(string $halaman, string $filter): array
    {
        $komponen = Livewire::test($halaman)->instance();
        $this->assertInstanceOf(HasTable::class, $komponen);

        $saringan = $komponen->getTable()->getFilter($filter);
        $this->assertInstanceOf(SelectFilter::class, $saringan);

        return array_values($saringan->getOptions());
    }

    public function test_guru_hanya_memilih_kelas_yang_diampunya_di_saringan_murid(): void
    {
        $this->guruWaliKelas();

        $this->assertSame(['A1'], $this->pilihanFilter(DaftarMurid::class, 'kelas'));
    }

    public function test_operator_memilih_semua_kelas_di_saringan_murid(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create());

        $this->assertSame(['A1', 'A2'], $this->pilihanFilter(DaftarMurid::class, 'kelas'));
    }

    public function test_saringan_kelas_lain_lewat_permintaan_langsung_tidak_membuka_murid_kelas_lain(): void
    {
        $muridLain = $this->buatMurid(['nama_lengkap' => 'Murid Kelas Lain']);
        $this->tempatkan($muridLain, $this->kelasLain, '2026-07-12');
        $this->guruWaliKelas();

        Livewire::test(DaftarMurid::class)
            ->filterTable('kelas', $this->kelasLain->id)
            ->assertCanNotSeeTableRecords([$muridLain]);
    }

    public function test_guru_hanya_memilih_kelas_yang_diampunya_di_saringan_pengajuan_izin_dan_tabungan(): void
    {
        $this->guruWaliKelas();

        $this->assertSame(['A1'], $this->pilihanFilter(ManagePengajuanIzin::class, 'kelas_id'));
        $this->assertSame(['A1'], $this->pilihanFilter(ManageSaldoTabungan::class, 'kelas'));
    }

    public function test_guru_pendamping_tidak_memilih_kelas_di_saringan_pengajuan_izin(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $this->buatPenugasan($this->kelasSaya, $guru, JenisPenugasan::GuruPendamping, '2026-07-12');
        $this->actingAs($guru);

        // Hanya wali kelas yang memproses pengajuan izin, jadi pendamping tidak mendapat kelas apa pun.
        $this->assertSame([], $this->pilihanFilter(ManagePengajuanIzin::class, 'kelas_id'));
    }
}
