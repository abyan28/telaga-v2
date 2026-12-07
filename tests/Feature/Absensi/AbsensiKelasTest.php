<?php

namespace Tests\Feature\Absensi;

use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Absensi\SimpanHariLibur;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Absensi\AbsensiBelumDiisi;
use App\Filament\Pages\Absensi\AbsensiKelasHarian;
use App\Filament\Pages\Absensi\RekapAbsensiKelas;
use App\Models\Absensi\AbsensiKelas;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Absensi\RekapAbsensi;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Absensi kelas harian, Belum diisi, rekap, dan penghapusan saat hari libur (spec 6.2, alur 8).
 * Waktu uji: Rabu 18/08/2027, di dalam semester Ganjil 2027/2028.
 */
class AbsensiKelasTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private Kelas $kelas;

    private Akun $wali;

    private Murid $aisyah;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        $this->tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($this->tahun, 'A1');
        $this->wali = $this->buatGuru('Bu Wali');
        $this->buatPenugasan($this->kelas, $this->wali, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $this->tempatkan($this->aisyah, $this->kelas, '2027-07-12');
        $this->tempatkan($this->bima, $this->kelas, '2027-07-12');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function baris(StatusAbsensi $aisyah = StatusAbsensi::Hadir, StatusAbsensi $bima = StatusAbsensi::Hadir, ?string $ket = null): array
    {
        return [
            ['murid_id' => $this->aisyah->id, 'status' => $aisyah->value, 'keterangan' => $ket],
            ['murid_id' => $this->bima->id, 'status' => $bima->value, 'keterangan' => null],
        ];
    }

    /**
     * @param  list<array<string, mixed>>|null  $baris
     */
    private function simpan(Akun $pelaku, string $tanggal = '2027-08-18', ?array $baris = null, ?int $kelas = null): AbsensiKelas
    {
        return app(SimpanAbsensiKelas::class)->handle($pelaku, $kelas ?? $this->kelas->id, $tanggal, $baris ?? $this->baris());
    }

    public function test_wali_kelas_menyimpan_absensi_dan_penanda_kelas_tercatat(): void
    {
        $penanda = $this->simpan($this->wali, baris: $this->baris(StatusAbsensi::Hadir, StatusAbsensi::Sakit, 'demam'));

        $this->assertSame($this->wali->id, $penanda->disimpan_oleh_id);
        $this->assertSame(2, AbsensiMurid::query()->count());
        $bima = AbsensiMurid::query()->where('murid_id', $this->bima->id)->firstOrFail();
        $this->assertSame(StatusAbsensi::Sakit, $bima->status);
        $this->assertSame($this->kelas->id, $bima->kelas_id);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'absensi.simpan')->count());
    }

    public function test_keterangan_disimpan_dan_dipangkas(): void
    {
        $this->simpan($this->wali, baris: [
            ['murid_id' => $this->aisyah->id, 'status' => 'sakit', 'keterangan' => '  demam  '],
            ['murid_id' => $this->bima->id, 'status' => 'hadir', 'keterangan' => ''],
        ]);

        $this->assertSame('demam', AbsensiMurid::query()->where('murid_id', $this->aisyah->id)->value('keterangan'));
        $this->assertNull(AbsensiMurid::query()->where('murid_id', $this->bima->id)->value('keterangan'));
    }

    public function test_koreksi_mengubah_status_dan_log_mencatat_status_lama_dan_baru(): void
    {
        $this->simpan($this->wali);
        $this->simpan($this->wali, baris: $this->baris(StatusAbsensi::Alpa));

        $this->assertSame(1, AbsensiKelas::query()->count());
        $this->assertSame(2, AbsensiMurid::query()->count());
        $log = LogAktivitas::query()->where('aksi', 'absensi.simpan')->latest('id')->firstOrFail();
        $this->assertSame(["murid_{$this->aisyah->id}" => 'hadir'], $log->nilai_lama);
        $this->assertSame(["murid_{$this->aisyah->id}" => 'alpa'], $log->nilai_baru);
    }

    public function test_guru_pendamping_boleh_mengisi(): void
    {
        $pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelas, $pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');

        $this->simpan($pendamping);

        $this->assertSame(1, AbsensiKelas::query()->count());
    }

    public function test_guru_kelas_lain_ditolak(): void
    {
        $lain = $this->buatGuru('Bu Lain');

        $this->expectException(ValidationException::class);
        $this->simpan($lain);
    }

    public function test_penugasan_yang_sudah_selesai_ditolak(): void
    {
        $lama = $this->buatGuru('Bu Lama');
        $this->buatPenugasan($this->kelas, $lama, JenisPenugasan::GuruPendamping, '2027-07-12', '2027-08-10');

        $this->expectException(ValidationException::class);
        $this->simpan($lama);
    }

    public function test_operator_boleh_mengoreksi_semua_kelas(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->simpan($operator);

        $this->assertSame($operator->id, AbsensiKelas::query()->sole()->disimpan_oleh_id);
    }

    public function test_kepala_ra_dan_bendahara_tidak_boleh_mengisi(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            try {
                $this->simpan($akun);
                $this->fail("{$peran->nama()} seharusnya ditolak");
            } catch (AuthorizationException) {
                $this->assertSame(0, AbsensiKelas::query()->count());
            }
        }
    }

    public function test_tanggal_masa_depan_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->simpan($this->wali, '2027-08-19');
    }

    public function test_akhir_pekan_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->simpan($this->wali, '2027-08-14');
    }

    public function test_hari_libur_ditolak(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        app(SimpanHariLibur::class)->handle($operator, ['keterangan' => 'Libur', 'tanggal_mulai' => '2027-08-17', 'tanggal_selesai' => '2027-08-17']);

        $this->expectException(ValidationException::class);
        $this->simpan($this->wali, '2027-08-17');
    }

    public function test_tanggal_lampau_dalam_masa_penugasan_boleh_diisi(): void
    {
        $this->simpan($this->wali, '2027-08-10');

        $this->assertSame('2027-08-10', AbsensiKelas::query()->sole()->tanggal->toDateString());
    }

    public function test_tahun_ajaran_selesai_mengunci_absensi(): void
    {
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->expectException(ValidationException::class);
        $this->simpan($operator);
    }

    public function test_murid_harus_sama_dengan_murid_kelas(): void
    {
        $asing = $this->buatMurid(['nama_lengkap' => 'Asing']);

        foreach ([
            [$this->baris()[0]],
            [...$this->baris(), ['murid_id' => $asing->id, 'status' => 'hadir']],
        ] as $baris) {
            try {
                $this->simpan($this->wali, baris: $baris);
                $this->fail('Daftar murid yang tidak sesuai seharusnya ditolak');
            } catch (ValidationException) {
                $this->assertSame(0, AbsensiMurid::query()->count());
            }
        }
    }

    public function test_murid_tidak_aktif_tidak_termasuk_daftar_kelas(): void
    {
        $this->bima->update(['status' => StatusMurid::Lulus]);

        $this->assertSame([$this->aisyah->id], SimpanAbsensiKelas::muridKelas($this->kelas->id, today()));
    }

    public function test_status_tidak_sah_ditolak(): void
    {
        $this->expectException(ValidationException::class);
        $this->simpan($this->wali, baris: [
            ['murid_id' => $this->aisyah->id, 'status' => 'terlambat'],
            ['murid_id' => $this->bima->id, 'status' => 'hadir'],
        ]);
    }

    public function test_hubungan_pengajuan_dipertahankan_jika_status_sama_dan_dilepas_jika_diubah(): void
    {
        $this->simpan($this->wali, baris: $this->baris(StatusAbsensi::Sakit));
        $pengajuan = PengajuanIzin::query()->create([
            'murid_id' => $this->aisyah->id, 'akun_id' => $this->wali->id, 'kelas_id' => $this->kelas->id, 'jenis' => 'sakit',
            'tanggal_mulai' => '2027-08-18', 'tanggal_selesai' => '2027-08-18', 'keterangan' => 'demam', 'status' => 'diterima',
        ]);
        AbsensiMurid::query()->where('murid_id', $this->aisyah->id)->update(['pengajuan_izin_id' => $pengajuan->id]);

        $this->simpan($this->wali, baris: $this->baris(StatusAbsensi::Sakit, ket: 'flu'));
        $this->assertSame($pengajuan->id, AbsensiMurid::query()->where('murid_id', $this->aisyah->id)->value('pengajuan_izin_id'));

        $this->simpan($this->wali, baris: $this->baris(StatusAbsensi::Alpa));
        $this->assertNull(AbsensiMurid::query()->where('murid_id', $this->aisyah->id)->value('pengajuan_izin_id'));
    }

    public function test_belum_diisi_dan_rekap_menghitung_hari_efektif_sampai_hari_ini(): void
    {
        // Hari efektif 16, 17, 18 Agustus (Senin sampai Rabu); hanya 16 yang diisi.
        $this->simpan($this->wali, '2027-08-16', $this->baris(StatusAbsensi::Sakit));
        // Pengajuan wali mengisi baris murid pada 17, tetapi kelasnya belum disimpan: tetap Belum diisi.
        AbsensiMurid::query()->create(['murid_id' => $this->aisyah->id, 'tanggal' => '2027-08-17', 'kelas_id' => $this->kelas->id, 'status' => 'izin', 'diubah_oleh_id' => $this->wali->id]);

        $rekap = app(RekapAbsensi::class);
        $belum = collect($rekap->belumDiisi())->filter(fn (array $b): bool => $b['tanggal']->between('2027-08-16', '2027-08-18'));

        $this->assertSame(['2027-08-18', '2027-08-17'], $belum->map(fn (array $b): string => $b['tanggal']->toDateString())->values()->all());

        $bulan = $rekap->perKelasBulan($this->kelas, today());
        $baris = collect($bulan['baris'])->keyBy(fn (array $b): string => $b['murid']->nama_lengkap);
        $this->assertSame(0, $baris['Aisyah']['izin']);
        $this->assertSame(1, $baris['Aisyah']['sakit']);
        $this->assertSame(1, $baris['Bima']['hadir']);
        $this->assertSame($bulan['hariEfektif'] - 1, $baris['Bima']['belum']);
    }

    public function test_rekap_semester_per_murid_mengikuti_penempatannya(): void
    {
        $this->simpan($this->wali, '2027-08-16', $this->baris(StatusAbsensi::Alpa));
        $h = app(RekapAbsensi::class)->perMuridSemester($this->aisyah, $this->tahun->semester->first());

        $this->assertSame(1, $h['alpa']);
        $this->assertGreaterThan(1, $h['belum']);
    }

    public function test_menjadikan_tanggal_libur_menghapus_absensi_setelah_konfirmasi(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->simpan($this->wali, '2027-08-16');
        $isian = ['keterangan' => 'Libur mendadak', 'tanggal_mulai' => '2027-08-16', 'tanggal_selesai' => '2027-08-16'];

        try {
            app(SimpanHariLibur::class)->handle($operator, $isian);
            $this->fail('Konfirmasi seharusnya diminta');
        } catch (ValidationException) {
            $this->assertSame(1, AbsensiKelas::query()->count());
        }

        app(SimpanHariLibur::class)->handle($operator, $isian, hapusAbsensi: true);

        $this->assertSame(0, AbsensiKelas::query()->count());
        $this->assertSame(0, AbsensiMurid::query()->count());
        $this->assertSame(3, LogAktivitas::query()->where('aksi', 'hari_libur.simpan')->firstOrFail()->data_tambahan['absensi_dihapus']);
    }

    public function test_halaman_absensi_kelas_memuat_murid_dengan_status_hadir_dan_menyimpan(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(AbsensiKelasHarian::class)
            ->assertSet('data.kelas_id', $this->kelas->id)
            ->assertSet('data.baris', fn (array $b): bool => array_column(array_values($b), 'nama') === ['Aisyah', 'Bima'] && array_unique(array_column(array_values($b), 'status')) === ['hadir'])
            ->set('data.baris', array_map(fn (array $b): array => $b + ['status' => 'hadir'], [
                ['murid_id' => $this->aisyah->id, 'nama' => 'Aisyah', 'status' => 'izin', 'keterangan' => 'acara keluarga'],
                ['murid_id' => $this->bima->id, 'nama' => 'Bima', 'status' => 'hadir', 'keterangan' => null],
            ]))
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->assertNotified('Absensi disimpan.');

        $this->assertSame(StatusAbsensi::Izin, AbsensiMurid::query()->where('murid_id', $this->aisyah->id)->firstOrFail()->status);
    }

    public function test_halaman_menolak_hari_libur_dan_menyembunyikan_isian(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(AbsensiKelasHarian::class)
            ->set('data.tanggal', '2027-08-14')
            ->assertSee('bukan hari efektif');
    }

    public function test_halaman_belum_diisi_hanya_menampilkan_kelas_wali_kelas_itu(): void
    {
        $lain = $this->buatKelas($this->tahun, 'B1');
        $murid = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $this->tempatkan($murid, $lain, '2027-07-12');
        $this->actingAs($this->wali);

        Livewire::test(AbsensiBelumDiisi::class)
            ->assertSee('A1')
            ->assertDontSee('B1');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(AbsensiBelumDiisi::class)->assertSee('A1')->assertSee('B1');
    }

    public function test_halaman_rekap_membatasi_kelas_guru_dan_unduhan_di_luar_jangkauan_404(): void
    {
        $lain = $this->buatKelas($this->tahun, 'B1');
        $this->actingAs($this->wali);

        Livewire::test(RekapAbsensiKelas::class)
            ->assertSet('data.kelas_id', $this->kelas->id)
            ->assertSee('Aisyah');

        $this->get(route('rekap-absensi.unduh', ['format' => 'xlsx', 'kelas' => $this->kelas->id, 'periode' => '2027-08']))->assertOk();
        $this->get(route('rekap-absensi.unduh', ['format' => 'xlsx', 'kelas' => $lain->id, 'periode' => '2027-08']))->assertNotFound();
        $this->get(route('rekap-absensi.unduh', ['format' => 'csv', 'kelas' => $this->kelas->id, 'periode' => '2027-08']))->assertNotFound();
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'ekspor')->count());
    }

    public function test_unduhan_pdf_dan_semester_terbuka_untuk_kepala_ra(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        $semester = $this->tahun->semester->first();

        $this->get(route('rekap-absensi.unduh', ['format' => 'pdf', 'kelas' => $this->kelas->id, 'periode' => 'semester-'.$semester->id]))->assertOk();
    }

    public function test_unduhan_excel_per_semester_berhasil_walau_nama_semester_memuat_garis_miring(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        $semester = $this->tahun->semester->first();

        $this->get(route('rekap-absensi.unduh', ['format' => 'xlsx', 'kelas' => $this->kelas->id, 'periode' => 'semester-'.$semester->id]))->assertOk();
    }

    public function test_wali_murid_tidak_dapat_mengunduh_rekap(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Wali)->create());

        $this->get(route('rekap-absensi.unduh', ['format' => 'xlsx', 'kelas' => $this->kelas->id, 'periode' => '2027-08']))->assertNotFound();
    }
}
