<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\HapusHariLibur;
use App\Actions\Absensi\SimpanHariLibur;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Absensi\HariLibur\Pages\ManageHariLibur;
use App\Models\Absensi\HariLibur;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Absensi\KalenderSekolah;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\TestCase;

/**
 * Hari sekolah dan hari libur (spec tidak ada, Task 6.1 Mudah): kalender, simpan, hapus, izin, log, dan halaman.
 */
class HariLiburTest extends TestCase
{
    use DataAkademikUji;
    use RefreshDatabase;

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    /**
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge(['keterangan' => 'Libur Idulfitri', 'tanggal_mulai' => '2027-09-06', 'tanggal_selesai' => '2027-09-10'], $ubah);
    }

    public function test_hari_libur_disimpan_dan_dicatat_di_log(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);

        $libur = app(SimpanHariLibur::class)->handle($operator, $this->isian());

        $this->assertSame('2027-09-06', $libur->tanggal_mulai->toDateString());
        $this->assertSame(5, $libur->jumlahHari());
        $this->assertFalse($libur->pegawai_tetap_masuk);
        $this->assertSame($operator->id, $libur->dibuat_oleh_id);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'hari_libur.simpan')->count());
    }

    public function test_ubah_mencatat_nilai_lama_dan_baru(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $libur = app(SimpanHariLibur::class)->handle($operator, $this->isian());

        app(SimpanHariLibur::class)->handle($operator, $this->isian(['tanggal_selesai' => '2027-09-08', 'pegawai_tetap_masuk' => true]), $libur);

        $log = LogAktivitas::query()->where('aksi', 'hari_libur.simpan')->latest('id')->firstOrFail();
        $this->assertSame('2027-09-10', $log->nilai_lama['tanggal_selesai']);
        $this->assertSame('2027-09-08', $log->nilai_baru['tanggal_selesai']);
        $this->assertTrue($libur->fresh()->pegawai_tetap_masuk);
    }

    public function test_tanggal_selesai_sebelum_mulai_ditolak(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);

        $this->expectException(ValidationException::class);
        app(SimpanHariLibur::class)->handle($operator, $this->isian(['tanggal_selesai' => '2027-09-01']));
    }

    public function test_keterangan_wajib(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);

        $this->expectException(ValidationException::class);
        app(SimpanHariLibur::class)->handle($operator, $this->isian(['keterangan' => '']));
    }

    public function test_hapus_menghapus_permanen_dan_dicatat(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $libur = app(SimpanHariLibur::class)->handle($operator, $this->isian());

        app(HapusHariLibur::class)->handle($operator, $libur);

        $this->assertDatabaseMissing('hari_libur', ['id' => $libur->id]);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'hari_libur.hapus')->count());
    }

    public function test_hanya_pemegang_izin_hari_libur_yang_boleh_mengelola(): void
    {
        foreach ([PeranBawaan::Guru, PeranBawaan::KepalaRa, PeranBawaan::Bendahara] as $peran) {
            $akun = $this->sebagai($peran);

            try {
                app(SimpanHariLibur::class)->handle($akun, $this->isian());
                $this->fail("{$peran->nama()} seharusnya ditolak");
            } catch (AuthorizationException) {
                $this->assertDatabaseCount('hari_libur', 0);
            }
        }
    }

    public function test_hari_libur_tidak_dihitung_sebagai_hari_efektif(): void
    {
        $this->buatTahun(2027);
        $operator = $this->sebagai(PeranBawaan::Operator);
        app(SimpanHariLibur::class)->handle($operator, $this->isian());
        $kalender = app(KalenderSekolah::class);

        $this->assertTrue($kalender->hariEfektif(Carbon::parse('2027-09-03')));
        $this->assertFalse($kalender->hariEfektif(Carbon::parse('2027-09-06')));
        $this->assertFalse($kalender->hariEfektif(Carbon::parse('2027-09-10')));
        $this->assertTrue($kalender->hariEfektif(Carbon::parse('2027-09-13')));
        $this->assertSame('Libur Idulfitri', $kalender->libur(Carbon::parse('2027-09-08'))?->keterangan);
    }

    public function test_akhir_pekan_dan_di_luar_semester_bukan_hari_efektif(): void
    {
        $this->buatTahun(2027);
        $kalender = app(KalenderSekolah::class);

        $this->assertFalse($kalender->hariEfektif(Carbon::parse('2027-09-04')), 'Sabtu');
        $this->assertFalse($kalender->hariEfektif(Carbon::parse('2027-09-05')), 'Minggu');
        $this->assertFalse($kalender->hariEfektif(Carbon::parse('2027-12-20')), 'Senin setelah semester ganjil berakhir');
        $this->assertTrue($kalender->hariEfektif(Carbon::parse('2027-09-03')), 'Jumat di dalam semester');
    }

    public function test_hari_sekolah_mengikuti_pengaturan(): void
    {
        $this->buatTahun(2027);
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $kalender = app(KalenderSekolah::class);
        $this->assertFalse($kalender->hariEfektif(Carbon::parse('2027-09-04')));

        app(SimpanPengaturan::class)->handle($admin, ['hari_sekolah' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu']]);

        $this->assertTrue(app(KalenderSekolah::class)->hariEfektif(Carbon::parse('2027-09-04')));
    }

    public function test_halaman_menambah_mengubah_dan_menghapus(): void
    {
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManageHariLibur::class)
            ->callAction('create', $this->isian())
            ->assertHasNoActionErrors();

        $libur = HariLibur::query()->sole();

        Livewire::test(ManageHariLibur::class)
            ->set('tampilan', 'daftar')
            ->assertCanSeeTableRecords([$libur])
            ->callAction(TestAction::make('edit')->table($libur), ['keterangan' => 'Libur Semester', 'tanggal_mulai' => '2027-09-06', 'tanggal_selesai' => '2027-09-07'])
            ->assertHasNoActionErrors()
            ->callAction(TestAction::make('delete')->table($libur->fresh()))
            ->assertHasNoActionErrors();

        $this->assertDatabaseCount('hari_libur', 0);
    }

    public function test_kepala_ra_hanya_melihat_tanpa_aksi(): void
    {
        $operator = $this->sebagai(PeranBawaan::Operator);
        $libur = app(SimpanHariLibur::class)->handle($operator, $this->isian());
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(ManageHariLibur::class)
            ->set('tampilan', 'daftar')
            ->assertCanSeeTableRecords([$libur])
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($libur))
            ->assertActionHidden(TestAction::make('delete')->table($libur));
    }
}
