<?php

namespace Tests\Feature\Sistem;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Sistem\Peran\Pages\ManagePeran;
use App\Filament\Resources\Sistem\Peran\PeranResource;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use Filament\Actions\Testing\TestAction;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Halaman Manajemen Peran di panel staf: akses khusus Admin, daftar, tambah, ubah izin, dan hapus (spec 1.8).
 */
class PeranHalamanTest extends TestCase
{
    use RefreshDatabase;

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    /**
     * Membuat peran buatan Admin dengan izin tertentu.
     *
     * @param  list<string>  $izin
     */
    private function peranBuatan(string $nama, array $izin = []): Peran
    {
        $peran = Peran::query()->create(['nama' => $nama, 'dikunci' => false]);

        foreach ($izin as $kode) {
            DB::table('peran_izin')->insert(['peran_id' => $peran->id, 'izin' => $kode]);
        }

        return $peran;
    }

    /**
     * Isian izin untuk formulir: setiap modul kosong, lalu diisi sesuai $isi.
     * Data aksi di tes digabung dengan isian awal formulir, jadi modul yang tidak disebut harus dikosongkan eksplisit.
     *
     * @param  array<string, list<string>>  $isi
     * @return array<string, list<string>>
     */
    private function izinForm(array $isi): array
    {
        $semua = [];

        foreach (array_keys(Izin::perModul()) as $modul) {
            $semua[Str::slug($modul, '_')] = [];
        }

        return array_merge($semua, $isi);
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
    public function test_halaman_hanya_untuk_admin(PeranBawaan $peran, bool $boleh): void
    {
        $this->sebagai($peran);

        $respons = $this->get('/staf/manajemen-peran');

        $boleh ? $respons->assertOk()->assertSee('Manajemen Peran') : $respons->assertForbidden();
    }

    public function test_pemegang_izin_akun_staf_yang_bukan_admin_tetap_ditolak(): void
    {
        $peran = $this->peranBuatan('Pengelola akun', ['akun_staf.kelola']);
        $akun = Akun::factory()->create();
        $akun->peran()->attach($peran->id);

        $this->actingAs($akun)->get('/staf/manajemen-peran')->assertForbidden();
    }

    public function test_daftar_tanpa_wali_dan_admin_tampil_dikunci(): void
    {
        $this->peranBuatan('Pengelola akun', ['akun_staf.kelola', 'murid.lihat']);
        $this->sebagai(PeranBawaan::Admin);
        $wali = Peran::bawaan(PeranBawaan::Wali);
        $admin = Peran::bawaan(PeranBawaan::Admin);
        $operator = Peran::bawaan(PeranBawaan::Operator);
        $buatan = Peran::query()->where('nama', 'Pengelola akun')->firstOrFail();

        Livewire::test(ManagePeran::class)
            ->assertCanSeeTableRecords([$admin, $operator, $buatan])
            ->assertCanNotSeeTableRecords([$wali])
            ->assertSee('Dikunci')
            ->assertSee('Semua izin')
            ->assertSee('Dapat diubah')
            ->assertSee('2 izin');
    }

    public function test_tombol_ubah_dan_hapus_mengikuti_aturan_peran(): void
    {
        $dipakai = $this->peranBuatan('Dipakai');
        Akun::factory()->create()->peran()->attach($dipakai->id);
        $kosong = $this->peranBuatan('Kosong');
        $this->sebagai(PeranBawaan::Admin);
        $admin = Peran::bawaan(PeranBawaan::Admin);
        $operator = Peran::bawaan(PeranBawaan::Operator);

        Livewire::test(ManagePeran::class)
            ->assertActionHidden(TestAction::make('edit')->table($admin))
            ->assertActionHidden(TestAction::make('delete')->table($admin))
            ->assertActionVisible(TestAction::make('edit')->table($operator))
            ->assertActionVisible(TestAction::make('edit')->table($dipakai))
            ->assertActionHidden(TestAction::make('delete')->table($dipakai))
            ->assertActionVisible(TestAction::make('delete')->table($kosong));
    }

    public function test_tambah_peran_dengan_izin_per_modul(): void
    {
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManagePeran::class)
            ->callAction('create', ['nama' => 'Pengelola akun', 'izin' => ['sistem' => ['akun_staf.kelola'], 'murid' => ['murid.lihat', 'murid.ubah']]])
            ->assertHasNoFormErrors()
            ->assertNotified('Peran dibuat.');

        $peran = Peran::query()->where('nama', 'Pengelola akun')->firstOrFail();
        $this->assertEqualsCanonicalizing(['akun_staf.kelola', 'murid.lihat', 'murid.ubah'], $peran->barisIzin->pluck('izin')->all());
        $this->assertFalse($peran->dikunci);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'tambah')->count());
    }

    public function test_label_kelompok_izin_ditulis_sesuai_nama_modul(): void
    {
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManagePeran::class)
            ->mountAction('create')
            ->assertFormFieldExists('izin.ppdb', fn ($field): bool => $field->getLabel() === 'Izin PPDB')
            ->assertFormFieldExists('izin.sistem', fn ($field): bool => $field->getLabel() === 'Izin Sistem');
    }

    public function test_nama_peran_kembar_ditolak_dengan_pemberitahuan(): void
    {
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManagePeran::class)
            ->callAction('create', ['nama' => 'Operator', 'izin' => []])
            ->assertNotified('Tidak dapat diproses');

        $this->assertSame(1, Peran::query()->where('nama', 'Operator')->count());
    }

    public function test_formulir_ubah_terisi_izin_per_modul_dan_menyimpan(): void
    {
        $peran = $this->peranBuatan('Pengelola akun', ['akun_staf.kelola', 'murid.lihat']);
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManagePeran::class)
            ->mountAction(TestAction::make('edit')->table($peran))
            ->assertSchemaStateSet(['nama' => 'Pengelola akun', 'izin.sistem' => ['akun_staf.kelola'], 'izin.murid' => ['murid.lihat']])
            ->setActionData(['nama' => 'Pengelola data', 'izin' => $this->izinForm(['murid' => ['murid.lihat', 'murid.ubah']])])
            ->callMountedAction()
            ->assertNotified('Peran disimpan.');

        $peran->refresh();
        $this->assertSame('Pengelola data', $peran->nama);
        $this->assertEqualsCanonicalizing(['murid.lihat', 'murid.ubah'], $peran->barisIzin->pluck('izin')->all());
    }

    public function test_peran_operator_bawaan_dapat_diubah_izinnya(): void
    {
        $this->sebagai(PeranBawaan::Admin);
        $operator = Peran::bawaan(PeranBawaan::Operator);

        Livewire::test(ManagePeran::class)
            ->callAction(TestAction::make('edit')->table($operator), ['nama' => 'Operator', 'izin' => $this->izinForm(['murid' => ['murid.lihat']])])
            ->assertNotified('Peran disimpan.');

        $this->assertSame(['murid.lihat'], $operator->fresh()->barisIzin->pluck('izin')->all());
    }

    public function test_hapus_peran_yang_tidak_dipegang_akun(): void
    {
        $kosong = $this->peranBuatan('Kosong');
        $this->sebagai(PeranBawaan::Admin);

        Livewire::test(ManagePeran::class)->callAction(TestAction::make('delete')->table($kosong));

        $this->assertNull(Peran::query()->find($kosong->id));
        $this->assertSame('Kosong', LogAktivitas::query()->where('aksi', 'hapus')->sole()->nilai_lama['nama']);
    }

    public function test_keterangan_izin_lingkup_kelas_dan_khusus_wali_kelas(): void
    {
        $this->assertSame('Melihat murid kelas sendiri (hanya kelas yang diampu)', PeranResource::labelIzin(Izin::MuridLihatKelas));
        $this->assertStringContainsString('khusus wali kelas', PeranResource::labelIzin(Izin::PengumumanKirimKelas));
        $this->assertSame(Izin::MuridLihat->label(), PeranResource::labelIzin(Izin::MuridLihat));
    }

    public function test_formulir_menampilkan_setiap_modul_dari_daftar_izin(): void
    {
        $komponen = PeranResource::formulir();
        $judul = [];

        // Bagian modul berada di dalam Grid dua kolom.
        foreach ($komponen as $item) {
            $isi = $item instanceof Grid ? (array) $item->getDefaultChildComponents() : [$item];
            foreach ($isi as $bagian) {
                if ($bagian instanceof Section) {
                    $judul[] = $bagian->getHeading();
                }
            }
        }

        $this->assertSame(array_keys(Izin::perModul()), $judul);
    }
}
