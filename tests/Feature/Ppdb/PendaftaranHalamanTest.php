<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Keuangan\CatatPembayaran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\ManagePendaftaran;
use App\Filament\Resources\Ppdb\Pendaftaran\Pages\PeriksaPendaftaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Halaman Pendaftaran dan Periksa Pendaftaran (spec 4.3): tab, pemeriksaan dokumen sampai Diterima, tombol sesuai
 * status, dan tampilan baca saja.
 */
class PendaftaranHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private PeriodePpdb $periode;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->buatWilayahUji();

        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'tanggal_saldo_awal' => '2026-01-01']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), ['akun_kas_tunai_bawaan_id' => $tunai->id]);
    }

    /**
     * Masuk sebagai akun baru berperan tertentu.
     */
    private function sebagai(PeranBawaan $peran): Akun
    {
        $akun = Akun::factory()->berperan($peran)->create();
        $this->actingAs($akun);

        return $akun;
    }

    /**
     * Formulir lengkap yang dikirim calon wali baru, dan biaya pendaftarannya dibayar jika `$lunas`.
     */
    private function kirim(bool $lunas = true, string $nik = '3215010101220001'): Pendaftaran
    {
        $wali = Akun::factory()->create();
        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap(['nik' => $nik]));
        $this->unggahSemuaDokumen($pendaftaran);
        $pendaftaran = app(KirimPendaftaran::class)->handle($wali, $pendaftaran->refresh())->refresh();

        if ($lunas) {
            app(CatatPembayaran::class)->handle(Akun::factory()->berperan(PeranBawaan::Bendahara)->create(), [
                'tagihan' => [$pendaftaran->tagihanBiayaPendaftaran()?->id],
                'jumlah' => 100_000,
                'metode' => 'tunai',
                'tanggal_bayar' => '2026-10-05',
            ]);
        }

        return $pendaftaran->refresh();
    }

    public function test_daftar_menampilkan_tab_dan_menyembunyikan_draf_ppdb(): void
    {
        $siap = $this->kirim();
        $belumBayar = $this->kirim(false, '3215010101220002');
        $draf = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, ubah: ['nama_lengkap' => 'Draf Wali']);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManagePendaftaran::class)
            ->assertOk()
            ->set('activeTab', 'perlu_diperiksa')
            ->assertCanSeeTableRecords([$siap])
            ->assertCanNotSeeTableRecords([$belumBayar, $draf])
            ->set('activeTab', 'menunggu_bayar')
            ->assertCanSeeTableRecords([$belumBayar])
            ->assertCanNotSeeTableRecords([$siap])
            ->set('activeTab', 'semua')
            ->assertCanSeeTableRecords([$siap, $belumBayar])
            ->assertCanNotSeeTableRecords([$draf])
            ->assertSee('0/3 diterima');
    }

    public function test_operator_menerima_semua_dokumen_sampai_diterima(): void
    {
        $pendaftaran = $this->kirim();
        $this->sebagai(PeranBawaan::Operator);
        $halaman = Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])->assertOk();

        foreach ($pendaftaran->dokumen()->orderBy('id')->get() as $dokumen) {
            $halaman->callAction(TestAction::make('terimaDokumen')->arguments(['dokumen' => $dokumen->id]));
        }

        $halaman->assertNotified('Semua dokumen Diterima. Pendaftaran Diterima.');
        $this->assertSame(StatusPendaftaran::Diterima, $pendaftaran->refresh()->status);
        $this->assertSame(StatusDokumen::Diterima, $pendaftaran->dokumen()->firstOrFail()->status);
        $halaman->assertActionHidden('terimaDokumen')->assertActionVisible('bukaKembali')->assertActionHidden('tolak');
    }

    public function test_halaman_periksa_memakai_kerangka_profil_dengan_kepala_dan_tab(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/ppdb/pendaftaran/{$pendaftaran->id}")
            ->assertOk()
            ->assertSee('telaga-profil-kepala', false)
            ->assertSee($pendaftaran->nama_lengkap)
            ->assertSee($pendaftaran->nomor)
            ->assertSee('telaga-profil-tab', false)
            ->assertSeeInOrder(['Ringkasan', 'Dokumen', 'Identitas Anak', 'Orang Tua dan Wali', 'Keterangan Lain', 'Buku Induk', 'Riwayat Status', 'Tagihan'])
            // Tab diingat di alamat halaman (?tab=) lewat Alpine, dan semua isi tab dimuat sekali.
            ->assertSee("tab === 'dokumen'", false)
            ->assertSee("tab === 'tagihan'", false)
            ->assertSee('URLSearchParams', false)
            ->assertSee('Identitas Ayah')
            // Kartu judul berisi judul penanda jenis halaman, bukan nama anak (Task 14.5).
            ->assertSee('fi-header-heading', false)
            ->assertSee('Periksa Pendaftaran');
    }

    public function test_tombol_sesuai_status_dan_tolak_dengan_alasan(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])
            ->assertActionVisible('mintaPerbaikan')
            ->assertActionVisible('tolak')
            ->assertActionHidden('pilihDaftarTunggu')
            ->assertActionHidden('bukaKembali')
            ->assertActionHidden('terimaDokumen')
            ->assertSee('Dokumen diperiksa setelah biaya pendaftaran Lunas.')
            ->callAction('tolak', ['alasan' => ''])
            ->assertHasActionErrors(['alasan' => 'required'])
            ->fillForm(['alasan' => 'Data tidak benar.'])
            ->callMountedAction()
            ->assertNotified('Pendaftaran ditolak. Wali dikabari lewat email dan notifikasi portal.')
            ->assertActionVisible('bukaKembali');

        $this->assertSame(StatusPendaftaran::Ditolak, $pendaftaran->refresh()->status);
    }

    public function test_tautan_baris_membawa_tab_asal_ke_halaman_periksa(): void
    {
        $this->kirim();
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(ManagePendaftaran::class)
            ->set('activeTab', 'perlu_diperiksa')
            ->assertSeeHtml('dari=tab%3Dperlu_diperiksa');
    }

    public function test_breadcrumb_periksa_memuat_tab_asal_yang_dapat_diklik_dan_memulihkan_daftar(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/ppdb/pendaftaran/{$pendaftaran->id}?dari=".rawurlencode('tab=ditolak&search=Nabila&page=2&filters[periode_ppdb_id][value]=1'))
            ->assertOk()
            ->assertSeeInOrder(['Pendaftaran', 'Ditolak', $pendaftaran->label()])
            // Tab menuju daftar dengan pencarian, filter, dan nomor halaman seperti sebelum baris diklik.
            ->assertSee('/staf/ppdb/pendaftaran?tab=ditolak&amp;search=Nabila&amp;page=2&amp;filters%5Bperiode_ppdb_id%5D%5Bvalue%5D=1', false);
    }

    public function test_tanpa_petunjuk_tab_asal_diturunkan_dari_status_dan_petunjuk_aneh_diabaikan(): void
    {
        $siap = $this->kirim();
        $belumBayar = $this->kirim(false, '3215010101220002');
        $this->sebagai(PeranBawaan::Operator);

        $this->get("/staf/ppdb/pendaftaran/{$siap->id}")->assertOk()->assertSeeInOrder(['Pendaftaran', 'Perlu Diperiksa', $siap->label()]);
        $this->get("/staf/ppdb/pendaftaran/{$belumBayar->id}")->assertOk()->assertSeeInOrder(['Pendaftaran', 'Menunggu Bayar', $belumBayar->label()]);

        // Tab yang tidak dikenal diganti tab dari status; kunci lain di luar daftar tidak ikut ke alamat daftar.
        $this->get("/staf/ppdb/pendaftaran/{$belumBayar->id}?dari=".rawurlencode('tab=hack&evil=1'))
            ->assertOk()
            ->assertSee('Menunggu Bayar')
            ->assertDontSee('evil=1', false);
    }

    public function test_tab_asal_tetap_setelah_aksi_mengubah_status(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        $halaman = Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])->assertSee('Menunggu Bayar');
        $halaman->callAction('tolak', ['alasan' => 'Data tidak benar.']);

        $this->assertSame(StatusPendaftaran::Ditolak, $pendaftaran->refresh()->status);
        // Status kini Ditolak, tetapi breadcrumb tetap menunjuk tab asal semula.
        $halaman->assertSee('Menunggu Bayar');
        $this->assertSame('tab=menunggu_bayar', $halaman->get('tabAsal'));
    }

    public function test_ubah_keputusan_tersembunyi_untuk_pengunduran_diri_setelah_diterima(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        // Pengunduran diri setelah diterima ditandai potongan yang tersimpan; keputusannya tidak dapat dibuka kembali.
        $pendaftaran->forceFill(['status' => StatusPendaftaran::Dibatalkan, 'persen_potongan' => 30, 'nominal_potongan' => 975000])->save();

        Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])
            ->assertActionHidden('bukaKembali');
    }

    public function test_kepala_ra_dan_bendahara_hanya_melihat(): void
    {
        $pendaftaran = $this->kirim();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara] as $peran) {
            $this->sebagai($peran);

            Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])
                ->assertOk()
                ->assertSee('Budi Santoso')
                ->assertActionHidden('terimaDokumen')
                ->assertActionHidden('mintaPerbaikan')
                ->assertActionHidden('tolak')
                ->assertActionHidden('batalkan')
                ->assertActionHidden('prosesPenerimaan');
        }
    }

    /**
     * Temuan cek ulang 4.7 (U1): di kartu Tagihan yang sempit, lencana status terpotong menjadi "Belum ...". Sel
     * status tidak boleh menyempit di bawah lebar lencananya.
     */
    public function test_lencana_status_kartu_tagihan_tidak_terpotong(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])
            ->assertSee('telaga-status-tagihan', false)
            ->assertSee('Belum dibayar');

        $view = (string) file_get_contents(resource_path('views/filament/ppdb/periksa-pendaftaran.blade.php'));
        $this->assertMatchesRegularExpression('/<td class="[^"]*whitespace-nowrap[^"]*telaga-status-tagihan[^"]*"><x-filament::badge[^\n]*class="w-max"/', $view);
    }

    public function test_guru_dan_wali_tidak_dapat_membuka_halaman_periksa(): void
    {
        $pendaftaran = $this->kirim();

        $this->sebagai(PeranBawaan::Guru);
        $this->get(PeriksaPendaftaran::getUrl(['record' => $pendaftaran]))->assertForbidden();

        $this->actingAs($pendaftaran->akun);
        $this->get(PeriksaPendaftaran::getUrl(['record' => $pendaftaran]))->assertForbidden();
    }

    public function test_tombol_dokumen_mengikuti_statusnya_dan_minta_perbaikan_memilih_dokumen(): void
    {
        $pendaftaran = $this->kirim();
        [$satu, $dua] = $pendaftaran->dokumen()->orderBy('id')->get()->all();
        $this->sebagai(PeranBawaan::Operator);
        $aksi = fn (string $nama, int $id): TestAction => TestAction::make($nama)->arguments(['dokumen' => $id]);

        $halaman = Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])
            ->callAction($aksi('terimaDokumen', $satu->id))
            ->assertActionHidden($aksi('terimaDokumen', $satu->id))
            ->assertActionVisible($aksi('tolakDokumen', $satu->id))
            ->callAction($aksi('tolakDokumen', $dua->id), ['catatan' => 'Terpotong'])
            ->assertActionHidden($aksi('tolakDokumen', $dua->id))
            ->assertActionVisible($aksi('terimaDokumen', $dua->id))
            // Dari tiga dokumen: Terima hilang pada yang Diterima, Tolak hilang pada yang Ditolak.
            ->tap(function (Testable $halaman): void {
                $this->assertSame(2, substr_count($halaman->html(), 'wire:click="mountAction(\'terimaDokumen\''));
                $this->assertSame(2, substr_count($halaman->html(), 'wire:click="mountAction(\'tolakDokumen\''));
            })
            ->mountAction('mintaPerbaikan')
            ->assertActionDataSet(['catatan' => null, 'dokumen' => [$dua->id]])
            ->fillForm(['catatan' => 'Ganti dua berkas.', 'dokumen' => [$satu->id, $dua->id]])
            ->callMountedAction()
            ->assertHasNoActionErrors()
            ->assertNotified('Wali diminta memperbaiki formulir.')
            ->assertSee('Menunggu wali memperbaiki dan mengirim ulang.')
            ->assertActionHidden($aksi('terimaDokumen', $satu->id))
            ->assertActionHidden($aksi('tolakDokumen', $satu->id));

        $this->assertSame(StatusDokumen::Ditolak, $satu->refresh()->status);
        $this->assertSame('Terpotong', $dua->refresh()->catatan);

        // Saat Perlu perbaikan, permintaan dapat diulang dengan catatan sebelumnya sudah terisi.
        $halaman->assertActionVisible('mintaPerbaikan')
            ->mountAction('mintaPerbaikan')
            ->assertActionDataSet(['catatan' => 'Ganti dua berkas.']);
    }

    public function test_daftar_centang_dokumen_tidak_tampil_sebelum_biaya_pendaftaran_lunas(): void
    {
        $pendaftaran = $this->kirim(false);
        $this->sebagai(PeranBawaan::Operator);

        Livewire::test(PeriksaPendaftaran::class, ['record' => $pendaftaran->id])
            ->mountAction('mintaPerbaikan')
            ->assertDontSee('Dokumen yang Harus Diunggah Ulang')
            ->fillForm(['catatan' => 'Betulkan nama ayah.'])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $this->assertSame(StatusPendaftaran::PerluPerbaikan, $pendaftaran->refresh()->status);
        $this->assertSame(StatusDokumen::Menunggu, $pendaftaran->dokumen()->firstOrFail()->status);
    }
}
