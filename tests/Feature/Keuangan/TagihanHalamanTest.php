<?php

namespace Tests\Feature\Keuangan;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\JenisTagihan\Pages\ManageJenisTagihan;
use App\Filament\Resources\Keuangan\Penagihan\Pages\ManagePenagihan;
use App\Filament\Resources\Keuangan\Tagihan\Pages\ManageTagihan;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Halaman Daftar Tagihan, Penagihan, dan Jenis Tagihan di panel staf (spec 3.1).
 */
class TagihanHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-05-10 09:00:00');
    }

    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    public function test_daftar_tagihan_menampilkan_nominal_rupiah_tanggal_dan_status(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(['nama_lengkap' => 'Aisyah']), KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 1_300_000, 'terbayar' => 300_000]);
        $this->sebagai(PeranBawaan::KepalaRa);

        Livewire::test(ManageTagihan::class)
            ->assertCanSeeTableRecords([$tagihan])
            ->assertSee('Aisyah')
            ->assertSee('Rp1.300.000')
            ->assertSee('Rp300.000')
            ->assertSee('31/05/2027')
            ->assertSee('Sebagian');
    }

    public function test_keterangan_tagihan_tampil_di_bawah_namanya(): void
    {
        $murid = $this->buatMurid(['nama_lengkap' => 'Eka']);
        $tagihan = $this->buatTagihanUji($murid, KodeJenisTagihan::UangPangkal, ['nama' => 'Uang Pangkal', 'nominal' => 875_000, 'keterangan' => 'potongan pengunduran diri 30%']);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageTagihan::class)
            ->assertCanSeeTableRecords([$tagihan])
            ->assertSee('potongan pengunduran diri 30%');
    }

    public function test_tab_status_dan_saringan_tunggakan(): void
    {
        $murid = $this->buatMurid();
        $tunggak = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Lama', 'jatuh_tempo' => '2027-04-30']);
        $belum = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Baru', 'jatuh_tempo' => '2027-05-31']);
        $batal = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Batal', 'status' => StatusTagihan::Dibatalkan]);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageTagihan::class)
            ->set('activeTab', 'dibatalkan')
            ->assertCanSeeTableRecords([$batal])
            ->assertCanNotSeeTableRecords([$tunggak, $belum])
            ->set('activeTab', 'tunggakan')
            ->assertCanSeeTableRecords([$tunggak])
            ->assertCanNotSeeTableRecords([$belum, $batal]);
    }

    /**
     * Task 12.16: tab Tunggakan menaruh yang paling lama di atas, dan tiap tab menulis berapa hari sudah lewat.
     */
    public function test_tab_tunggakan_urut_terlama_dan_menulis_lewat_berapa_hari(): void
    {
        $murid = $this->buatMurid();
        $baru = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Baru Lewat', 'jatuh_tempo' => today()->subDays(3)->toDateString()]);
        $lama = $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['nama' => 'Lama Lewat', 'jatuh_tempo' => today()->subDays(40)->toDateString()]);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageTagihan::class)
            ->assertSee('lewat 3 hari')
            ->set('activeTab', 'tunggakan')
            ->assertCanSeeTableRecords([$lama, $baru], inOrder: true)
            ->assertSee('lewat 40 hari');

        $this->assertSame(0, $this->buatTagihanUji($murid, KodeJenisTagihan::BiayaKegiatan, ['jatuh_tempo' => today()->toDateString()])->hariLewat());
    }

    public function test_bendahara_menambah_tagihan_satuan_dari_halaman(): void
    {
        $murid = $this->buatMurid();
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageTagihan::class)
            ->callAction('create', [
                'murid_id' => $murid->id,
                'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id,
                'nama' => 'Manasik',
                'nominal' => 40000,
                'jatuh_tempo' => '2027-06-01',
            ])
            ->assertHasNoFormErrors();

        $this->assertSame('Manasik', Tagihan::query()->sole()->nama);
    }

    public function test_tombol_kirim_jendela_adalah_tombol_simpan_bukan_tombol_pembuka(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $this->sebagai(PeranBawaan::Bendahara);

        $halaman = Livewire::test(ManageTagihan::class);

        foreach (['create', TestAction::make('keringanan')->table($tagihan), TestAction::make('batalkan')->table($tagihan)] as $aksi) {
            $halaman->mountAction($aksi);
            $laman = $halaman->instance();
            $this->assertInstanceOf(ManageTagihan::class, $laman);
            $kirim = $laman->getMountedAction()?->getModalSubmitAction();
            $this->assertNotNull($kirim);
            $this->assertSame('submit', $kirim->getName());
            $halaman->call('unmountAction');
        }
    }

    public function test_peramban_membatasi_nominal_keringanan_di_bawah_nominal_sekarang(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000]);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageTagihan::class)
            ->callAction(TestAction::make('keringanan')->table($tagihan), ['nominal' => 50000, 'alasan' => 'Sama'])
            ->assertHasFormErrors(['nominal' => 'max']);

        Livewire::test(ManageTagihan::class)
            ->callAction(TestAction::make('keringanan')->table($tagihan), ['nominal' => 0, 'alasan' => 'Nol'])
            ->assertHasFormErrors(['nominal' => 'min']);

        $this->assertSame(50_000, $tagihan->fresh()->nominal);
    }

    public function test_keringanan_dan_batalkan_dari_halaman_sesuai_izin(): void
    {
        $belum = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000]);
        $sebagian = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::UangPangkal, ['nominal' => 100_000]);
        $this->bayarUji($sebagian, 10_000);
        $lunas = $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::BiayaKegiatan, ['nominal' => 50_000]);
        $this->bayarUji($lunas, 50_000);
        $this->sebagai(PeranBawaan::Bendahara);

        // Tagihan Sebagian boleh diberi keringanan sejak spec 11.14, tetapi tetap tidak dapat dibatalkan.
        Livewire::test(ManageTagihan::class)
            ->assertActionVisible(TestAction::make('keringanan')->table($belum))
            ->assertActionVisible(TestAction::make('keringanan')->table($sebagian))
            ->assertActionHidden(TestAction::make('keringanan')->table($lunas))
            ->assertActionHidden(TestAction::make('batalkan')->table($sebagian))
            ->callAction(TestAction::make('keringanan')->table($belum), ['nominal' => 30000, 'alasan' => 'Yatim'])
            ->assertNotified('Nominal tagihan diubah.')
            ->callAction(TestAction::make('batalkan')->table($belum), ['alasan' => 'Salah kelas'])
            ->assertNotified('Tagihan dibatalkan.');

        $this->assertSame(30_000, $belum->fresh()->nominal);
        $this->assertSame(StatusTagihan::Dibatalkan, $this->statusTagihan($belum));
    }

    public function test_kepala_ra_hanya_melihat_kecuali_keringanan(): void
    {
        $tagihan = $this->buatTagihanUji($this->buatMurid());
        $jenis = $this->jenis(KodeJenisTagihan::Spp);
        $this->sebagai(PeranBawaan::KepalaRa);

        // Kepala RA memegang tagihan.keringanan sejak spec 11.14, tetapi tidak membuat atau membatalkan tagihan.
        Livewire::test(ManageTagihan::class)
            ->assertActionHidden('create')
            ->assertActionVisible(TestAction::make('keringanan')->table($tagihan))
            ->assertActionHidden(TestAction::make('batalkan')->table($tagihan));
        Livewire::test(ManagePenagihan::class)->assertActionHidden('create');
        Livewire::test(ManageJenisTagihan::class)
            ->assertActionHidden('create')
            ->assertActionHidden(TestAction::make('edit')->table($jenis));
    }

    public function test_buat_penagihan_dari_halaman_dan_tautan_lihat_tagihan(): void
    {
        $tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $kelas = $this->buatKelas($tahun);
        $this->tempatkan($this->buatMurid(), $kelas, '2026-07-12');
        $this->tempatkan($this->buatMurid(), $kelas, '2026-07-12');
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManagePenagihan::class)
            ->callAction('create', [
                'jenis_tagihan_id' => $this->jenis(KodeJenisTagihan::BiayaKegiatan)->id,
                'nama' => 'Outbound',
                'nominal' => 75000,
                'jatuh_tempo' => '2027-06-15',
                'sasaran' => 'kelas',
                'kelas_id' => [$kelas->id],
            ])
            ->assertHasNoFormErrors()
            ->assertNotified('Tagihan massal dibuat untuk 2 murid.');

        $penagihan = Penagihan::query()->sole();
        Livewire::test(ManagePenagihan::class)
            ->assertCanSeeTableRecords([$penagihan])
            ->assertSee('Kelas A1')
            ->assertActionVisible(TestAction::make('unduh')->table())
            ->assertActionHasUrl(TestAction::make('lihatTagihan')->table($penagihan), TagihanResource::getUrl('index', ['filters' => ['penagihan_id' => ['value' => $penagihan->id]]]));

        // Tautan itu membuka Daftar Tagihan yang tersaring penagihan tersebut.
        $lain = $this->buatTagihanUji($this->buatMurid());
        Livewire::withQueryParams(['filters' => ['penagihan_id' => ['value' => $penagihan->id]]])
            ->test(ManageTagihan::class)
            ->assertCanSeeTableRecords($penagihan->tagihan)
            ->assertCanNotSeeTableRecords([$lain]);
    }

    public function test_jenis_tagihan_ditambah_dan_bawaan_tanpa_tombol_hapus_atau_nonaktif(): void
    {
        $spp = $this->jenis(KodeJenisTagihan::Spp);
        $this->sebagai(PeranBawaan::Bendahara);

        Livewire::test(ManageJenisTagihan::class)
            ->assertSee('Rp160.000')
            ->assertSee('Diisi per tagihan')
            ->assertActionVisible(TestAction::make('edit')->table($spp))
            ->assertActionHidden(TestAction::make('delete')->table($spp))
            ->assertActionHidden(TestAction::make('aturAktif')->table($spp))
            ->callAction('create', ['nama' => 'Buku Paket', 'sifat' => 'sekali', 'nominal_bawaan' => 120000])
            ->assertHasNoFormErrors();

        $buku = JenisTagihan::query()->where('nama', 'Buku Paket')->sole();
        Livewire::test(ManageJenisTagihan::class)
            ->assertActionVisible(TestAction::make('delete')->table($buku))
            ->callAction(TestAction::make('aturAktif')->table($buku))
            ->assertNotified('Jenis tagihan dinonaktifkan.');

        $this->assertFalse($buku->fresh()->aktif);
    }

    public function test_daftar_tagihan_tidak_bertanya_pembayaran_per_baris(): void
    {
        foreach (range(1, 5) as $i) {
            $this->buatTagihanUji($this->buatMurid(), KodeJenisTagihan::UangPangkal);
        }

        $this->sebagai(PeranBawaan::Bendahara);

        DB::enableQueryLog();
        Livewire::test(ManageTagihan::class)->assertOk();
        $menyentuhPembayaran = array_filter(array_column(DB::getQueryLog(), 'query'), fn (string $q): bool => str_contains($q, 'pembayaran_tagihan'));
        DB::disableQueryLog();

        $this->assertCount(1, $menyentuhPembayaran);
    }
}
