<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BuatSppBulanan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Pengaturan as HalamanPengaturan;
use App\Filament\Resources\Keuangan\Penagihan\Pages\ManagePenagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Keuangan\TagihanBaru;
use App\Support\Pengaturan;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPengaturanUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * SPP otomatis bulanan (alur 6, arsi 3, spec 3.2).
 */
class SppBulananTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPengaturanUji;
    use DataTagihanUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-03-10 09:00:00');
        Notification::fake();
    }

    /**
     * Membuat SPP satu bulan oleh sistem.
     */
    private function buat(string $bulan): int
    {
        return app(BuatSppBulanan::class)->handle(null, $bulan);
    }

    /**
     * Menjalankan proses terjadwal seolah-olah hari ini tanggal tertentu pukul 00.30.
     *
     * @return array<string, int>
     */
    private function jadwalPada(string $tanggal): array
    {
        Carbon::setTestNow("{$tanggal} 00:30:00");

        return app(BuatSppBulanan::class)->terjadwal();
    }

    /**
     * Id murid yang punya SPP bulan tertentu.
     *
     * @return list<int>
     */
    private function muridBerSpp(string $bulan): array
    {
        return Tagihan::query()->where('jenis_tagihan_id', $this->jenis(KodeJenisTagihan::Spp)->id)
            ->whereDate('bulan', "{$bulan}-01")->orderBy('murid_id')->pluck('murid_id')->all();
    }

    public function test_spp_dibuat_untuk_murid_aktif_dengan_nama_nominal_dan_jatuh_tempo(): void
    {
        $aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($aisyah->id);

        $this->assertSame(1, $this->buat('2027-03'));

        $tagihan = Tagihan::query()->sole();
        $this->assertSame('SPP Maret 2027', $tagihan->nama);
        $this->assertSame('2027-03-01', $tagihan->bulan?->toDateString());
        $this->assertSame('2027-03-31', $tagihan->jatuh_tempo->toDateString());
        $this->assertSame(160_000, $tagihan->nominal);
        $this->assertSame(StatusTagihan::BelumDibayar, $tagihan->status);
        $this->assertNull($tagihan->dibuat_oleh_id);

        $penagihan = Penagihan::query()->sole();
        $this->assertSame($penagihan->id, $tagihan->penagihan_id);
        $this->assertSame('SPP Maret 2027', $penagihan->nama);
        $this->assertNull($penagihan->dibuat_oleh_id);
        $this->assertSame('Murid wajib SPP Maret 2027', $penagihan->labelSasaran());

        $log = LogAktivitas::query()->where('aksi', AksiLog::TagihanSpp->value)->sole();
        $this->assertNull($log->akun_id);
        $this->assertSame([$aisyah->id => 'Aisyah'], $log->data_tambahan['murid']);

        Notification::assertSentTo($wali, TagihanBaru::class, fn (TagihanBaru $n): bool => $n->judul() === 'Tagihan baru: SPP Maret 2027');
    }

    public function test_calon_dan_murid_yang_aktif_setelah_bulan_itu_tidak_ditagih(): void
    {
        $aktif = $this->buatMurid();
        $this->buatMurid(['status' => StatusMurid::Calon, 'tanggal_aktif' => null]);
        $this->buatMurid(['tanggal_aktif' => '2027-04-01']);
        $akhirBulan = $this->buatMurid(['tanggal_aktif' => '2027-03-31']);
        $tanpaTanggal = $this->buatMurid(['tanggal_aktif' => null]);

        $this->buat('2027-03');

        $this->assertSame([$aktif->id, $akhirBulan->id, $tanpaTanggal->id], $this->muridBerSpp('2027-03'));
    }

    public function test_murid_yang_keluar_di_bulan_itu_tetap_ditagih_penuh_dan_sebelumnya_tidak(): void
    {
        $pindah = Murid::factory()->sudahKeluar(StatusMurid::Pindah, '2027-03-01')->create();
        $keluar = Murid::factory()->sudahKeluar(StatusMurid::Keluar, '2027-03-31')->create();
        Murid::factory()->sudahKeluar(StatusMurid::Lulus, '2027-02-28')->create();

        $this->buat('2027-03');

        $this->assertSame([$pindah->id, $keluar->id], $this->muridBerSpp('2027-03'));
    }

    public function test_calon_yang_mengundurkan_diri_sebelum_aktif_tidak_ditagih_spp(): void
    {
        $mundur = Murid::factory()->sudahKeluar(StatusMurid::Keluar, '2027-03-10')->create(['tanggal_aktif' => null]);
        $pernahAktif = Murid::factory()->sudahKeluar(StatusMurid::Keluar, '2027-03-10')->create(['tanggal_aktif' => '2026-07-13']);

        $this->buat('2027-03');

        $this->assertSame([$pernahAktif->id], $this->muridBerSpp('2027-03'));
        $this->assertNotContains($mundur->id, $this->muridBerSpp('2027-03'));
    }

    public function test_murid_berencana_lulus_ke_tahun_yang_mulai_bulan_itu_dilewati(): void
    {
        Carbon::setTestNow('2027-07-01 00:30:00');
        $berikutnya = $this->buatTahun(2027);
        $lulus = $this->buatMurid(['nama_lengkap' => 'Lulus']);
        $naik = $this->buatMurid(['nama_lengkap' => 'Naik']);
        $sudahDiterapkan = $this->buatMurid(['nama_lengkap' => 'Diterapkan']);
        RencanaKenaikan::query()->create(['murid_id' => $lulus->id, 'tahun_ajaran_id' => $berikutnya->id, 'hasil' => HasilKenaikan::Lulus]);
        RencanaKenaikan::query()->create(['murid_id' => $sudahDiterapkan->id, 'tahun_ajaran_id' => $berikutnya->id, 'hasil' => HasilKenaikan::Lulus, 'diterapkan_pada' => '2027-06-30 10:00:00']);

        $this->buat('2027-07');
        $this->assertSame([$naik->id, $sudahDiterapkan->id], $this->muridBerSpp('2027-07'));

        // SPP Juni (sebelum tahun berikutnya mulai) tetap ditagih untuk murid yang akan lulus.
        $this->buat('2027-06');
        $this->assertContains($lulus->id, $this->muridBerSpp('2027-06'));
    }

    public function test_dijalankan_ulang_tidak_menggandakan_dan_murid_baru_masuk_penagihan_yang_sama(): void
    {
        $this->buatMurid();
        $this->assertSame(1, $this->buat('2027-03'));
        $this->assertSame(0, $this->buat('2027-03'));
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::TagihanSpp->value)->count());
        Notification::assertSentTimes(TagihanBaru::class, 0);

        $baru = $this->buatMurid();
        $this->jenis(KodeJenisTagihan::Spp)->update(['nominal_bawaan' => 175_000]);
        $this->assertSame(1, $this->buat('2027-03'));

        $penagihan = Penagihan::query()->sole();
        $this->assertSame(2, $penagihan->tagihan()->count());
        $this->assertSame(160_000, Tagihan::query()->where('murid_id', $baru->id)->value('nominal'));
        $this->assertSame(2, LogAktivitas::query()->where('aksi', AksiLog::TagihanSpp->value)->count());
    }

    public function test_murid_yang_sudah_punya_spp_satuan_atau_spp_dibatalkan_dilewati(): void
    {
        $satuan = $this->buatMurid();
        $batal = $this->buatMurid();
        $biasa = $this->buatMurid();
        $this->buatTagihanUji($satuan, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-03-31']);
        $this->buatTagihanUji($batal, KodeJenisTagihan::Spp, ['nama' => 'SPP Maret 2027', 'bulan' => '2027-03-01', 'nominal' => 160_000, 'jatuh_tempo' => '2027-03-31', 'status' => StatusTagihan::Dibatalkan]);

        $this->assertSame(1, $this->buat('2027-03'));
        $this->assertSame($biasa->id, Penagihan::query()->sole()->tagihan()->value('murid_id'));
    }

    public function test_tanpa_murid_wajib_tidak_membuat_penagihan(): void
    {
        $this->assertSame(0, $this->buat('2027-03'));

        $this->assertSame(0, Penagihan::query()->count());
        $this->assertSame(0, LogAktivitas::query()->where('aksi', AksiLog::TagihanSpp->value)->count());
    }

    public function test_jadwal_menunggu_tanggal_di_pengaturan(): void
    {
        $this->buatMurid();
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['tanggal_buat_spp' => 15]);

        $this->assertSame([], $this->jadwalPada('2027-03-14'));
        $this->assertSame(['2027-03' => 1], $this->jadwalPada('2027-03-15'));
        $this->assertSame([], $this->jadwalPada('2027-03-20'));

        // Bulan berikutnya juga menunggu tanggal 15.
        $this->assertSame([], $this->jadwalPada('2027-04-14'));
        $this->assertSame(['2027-04' => 1], $this->jadwalPada('2027-04-16'));
    }

    public function test_tanggal_bawaan_satu_dan_belum_pernah_ada_spp_hanya_membuat_bulan_ini(): void
    {
        $this->buatMurid();

        $this->assertSame(['2027-03' => 1], $this->jadwalPada('2027-03-01'));
        $this->assertSame([], $this->muridBerSpp('2027-02'));
    }

    public function test_bulan_yang_terlewat_saat_server_mati_ikut_dibuat(): void
    {
        $murid = $this->buatMurid();
        $this->jadwalPada('2027-01-02');

        // Server mati sejak awal Februari dan baru hidup 5 April.
        $hasil = $this->jadwalPada('2027-04-05');

        $this->assertSame(['2027-02' => 1, '2027-03' => 1, '2027-04' => 1], $hasil);
        $this->assertSame(4, Tagihan::query()->where('murid_id', $murid->id)->count());
        $this->assertSame(4, Penagihan::query()->count());
    }

    public function test_nominal_spp_kosong_dan_bulan_mendatang_ditolak(): void
    {
        $this->buatMurid();

        $this->assertDitolak(fn () => $this->buat('2027-04'));
        $this->assertDitolak(fn () => $this->buat('bukan bulan'));

        $this->jenis(KodeJenisTagihan::Spp)->update(['nominal_bawaan' => null]);
        $this->assertDitolak(fn () => $this->buat('2027-03'));
        $this->artisan('telaga:buat-spp')->expectsOutputToContain('Nominal bawaan SPP belum diisi')->assertFailed();

        $this->assertSame(0, Tagihan::query()->count());
    }

    public function test_bendahara_boleh_membuat_spp_dan_peran_lain_ditolak(): void
    {
        $this->buatMurid();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            try {
                app(BuatSppBulanan::class)->handle(Akun::factory()->berperan($peran)->create(), '2027-03');
                $this->fail("{$peran->nama()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                // Ditolak sesuai izin.
            }
        }

        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->assertSame(1, app(BuatSppBulanan::class)->handle($bendahara, '2027-03'));
        $this->assertSame($bendahara->id, Penagihan::query()->sole()->dibuat_oleh_id);
        $this->assertSame($bendahara->id, LogAktivitas::query()->where('aksi', AksiLog::TagihanSpp->value)->value('akun_id'));
    }

    public function test_perintah_artisan_dan_jadwal_0030_terpasang(): void
    {
        $this->buatMurid();

        $this->artisan('telaga:buat-spp')->expectsOutputToContain('SPP Maret 2027: 1 tagihan baru.')->assertSuccessful();
        $this->artisan('telaga:buat-spp')->expectsOutputToContain('Belum ada SPP yang perlu dibuat.')->assertSuccessful();

        $jadwal = collect(app(Schedule::class)->events())
            ->first(fn ($event): bool => str_contains((string) $event->command, 'telaga:buat-spp'));
        $this->assertNotNull($jadwal);
        $this->assertSame('30 0 * * *', $jadwal->expression);
    }

    public function test_tombol_buat_spp_di_halaman_penagihan(): void
    {
        $this->buatMurid();
        $this->buatMurid();

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::test(ManagePenagihan::class)->assertActionHidden('buatSpp');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        Livewire::test(ManagePenagihan::class)
            ->assertActionVisible('buatSpp')
            ->callAction('buatSpp', ['bulan' => '2027-02'])
            ->assertNotified('SPP Februari 2027 dibuat untuk 2 murid.')
            ->callAction('buatSpp', ['bulan' => '2027-02'])
            ->assertNotified('Semua murid wajib SPP sudah punya SPP Februari 2027.');

        $this->assertCount(2, $this->muridBerSpp('2027-02'));
    }

    public function test_jendela_buat_spp_menampilkan_daftar_murid_yang_akan_ditagih(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Zahra Nur']);
        $sudah = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $this->buat('2027-03');
        Tagihan::query()->where('murid_id', $sudah->id)->delete();
        $this->buatMurid(['nama_lengkap' => 'Bima Sakti']);
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        // Hanya murid yang belum punya SPP Maret yang tampil; Zahra sudah ditagih.
        $halaman = Livewire::test(ManagePenagihan::class)->mountAction('buatSpp')->assertSchemaStateSet(['bulan' => '2027-03']);
        $instance = $halaman->instance();
        $this->assertInstanceOf(ManagePenagihan::class, $instance);
        $this->assertSame(
            'Tombol ini hanya membuat tagihan SPP untuk murid yang belum memiliki tagihan SPP pada bulan yang dipilih.',
            $instance->getAction('buatSpp')?->getModalDescription(),
        );

        $html = view('filament.keuangan.daftar-spp-ditagih', ['ringkasan' => app(BuatSppBulanan::class)->ringkasan('2027-03')])->render();
        $this->assertStringContainsString('Akan ditagih: 2 murid', $html);
        $this->assertStringContainsString('Aisyah Putri', $html);
        $this->assertStringContainsString('Bima Sakti', $html);
        $this->assertStringNotContainsString('Zahra Nur', $html);
        $this->assertStringContainsString('Rp160.000 per murid, jatuh tempo 31/03/2027.', preg_replace('/\s+/', ' ', $html));

        $ringkasan = app(BuatSppBulanan::class)->ringkasan('2027-04');
        $this->assertSame('SPP April 2027', $ringkasan['nama']);
        $this->assertCount(3, $ringkasan['murid']);
        $this->assertSame([], app(BuatSppBulanan::class)->ringkasan('bukan bulan')['murid']->all());
    }

    public function test_tautan_dari_beranda_membuka_jendela_buat_spp_dengan_bulan_terpilih(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $tautan = ['action' => 'buatSpp', 'actionArguments' => ['bulan' => '2027-02']];
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());

        // Filament membuka jendela dari tautan lewat `wire:init="mountDefaultActions"` setelah halaman dimuat.
        $halaman = Livewire::withQueryParams($tautan)->test(ManagePenagihan::class)
            ->assertSee('wire:init="mountDefaultActions"', false)
            ->call('mountDefaultActions')
            ->assertSchemaStateSet(['bulan' => '2027-02']);
        $this->assertSame('buatSpp', $halaman->get('mountedActions.0.name'));

        // Peran tanpa izin tidak mendapat jendelanya.
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        Livewire::withQueryParams($tautan)->test(ManagePenagihan::class)->call('mountDefaultActions')->assertSet('mountedActions', []);
    }

    public function test_tanggal_pembuatan_spp_disimpan_dari_halaman_pengaturan(): void
    {
        $this->isiIdentitas();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create());

        Livewire::test(HalamanPengaturan::class)
            ->set('data.tanggal_buat_spp', 5)
            ->call('simpan')
            ->assertHasNoFormErrors()
            ->assertNotified('Pengaturan disimpan.');

        $this->assertSame(5, (int) app(Pengaturan::class)->ambil(KunciPengaturan::TanggalBuatSpp));

        Livewire::test(HalamanPengaturan::class)
            ->set('data.tanggal_buat_spp', 29)
            ->call('simpan')
            ->assertHasFormErrors(['tanggal_buat_spp']);
    }

    /**
     * Pekerjaan harus ditolak dengan pesan pada isian bulan.
     */
    private function assertDitolak(callable $kerja): void
    {
        try {
            $kerja();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('bulan', $e->errors());
        }
    }
}
