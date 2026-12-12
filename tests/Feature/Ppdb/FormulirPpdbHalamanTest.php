<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Ppdb\PeriksaNikAnak;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Halaman daftar pendaftaran dan formulir PPDB calon wali (spec 4.2).
 */
class FormulirPpdbHalamanTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private PeriodePpdb $periode;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->wali = Akun::factory()->create();
        $this->buatWilayahUji();
    }

    public function test_daftar_pendaftaran_perlu_masuk_dan_hanya_menampilkan_milik_sendiri(): void
    {
        $this->get(route('portal.pendaftaran'))->assertRedirect(route('login'));
        $this->get('/ppdb/formulir')->assertRedirect('/portal/pendaftaran');

        $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali, ubah: ['nama_lengkap' => 'Budi Draf']);
        $this->buatPendaftaran($this->periode, akun: $this->wali, ubah: ['nama_lengkap' => 'Ani Terkirim', 'nomor' => '2027-0001']);
        $this->buatPendaftaran($this->periode, ubah: ['nama_lengkap' => 'Anak Orang Lain']);

        $this->actingAs($this->wali)->get(route('portal.pendaftaran'))->assertOk()
            ->assertSee('Daftarkan Anak')
            ->assertSee('Budi Draf')
            ->assertSee('Lanjutkan Mengisi')
            ->assertSee('Ani Terkirim')
            ->assertSee('2027-0001')
            ->assertDontSee('Anak Orang Lain');
    }

    public function test_kuota_penuh_diberi_peringatan_daftar_tunggu(): void
    {
        $this->periode->update(['kuota' => 1]);
        $this->buatPendaftaran($this->periode);

        $this->actingAs($this->wali)->get(route('portal.pendaftaran'))->assertOk()->assertSee('masuk daftar tunggu');
    }

    public function test_formulir_yang_belum_dikirim_memperingatkan_kuota_penuh(): void
    {
        $draf = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali);
        $this->actingAs($this->wali);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $draf])
            ->assertDontSee('masuk daftar tunggu')
            ->assertSee('Kirim Formulir')
            ->assertSeeInOrder(['A. Identitas Anak', 'B. Identitas Ayah', 'C. Identitas Ibu', 'D. Keterangan Lain', 'E. Dokumen']);

        $this->periode->update(['kuota' => 1]);
        $this->buatPendaftaran($this->periode);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $draf])
            ->assertSee('masuk daftar tunggu')
            ->assertSee('Kirim ke Daftar Tunggu');
        Livewire::test(FormulirPendaftaran::class)->assertSee('Kirim ke Daftar Tunggu');

        $perbaikan = $this->buatPendaftaran($this->periode, StatusPendaftaran::PerluPerbaikan, akun: $this->wali, ubah: ['nomor' => '2027-0009', 'dikirim_pada' => now()]);
        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $perbaikan])
            ->assertDontSee('masuk daftar tunggu')
            ->assertSee('Kirim Formulir');
    }

    public function test_nik_anak_yang_sudah_terdata_diberi_peringatan_tanpa_membuka_data_anak_orang_lain(): void
    {
        $anakSaya = Murid::factory()->create(['nama_lengkap' => 'Anak Saya', 'nik' => '3215010101200001']);
        Murid::factory()->create(['nama_lengkap' => 'Anak Orang Lain', 'nik' => '3215010101200002']);
        $this->wali->anak()->attach($anakSaya->id);
        $this->actingAs($this->wali);

        Livewire::test(FormulirPendaftaran::class)
            ->set('isian.nik', '3215010101200001')
            ->assertSet('peringatanNik', fn (?string $pesan): bool => $pesan !== null && str_contains($pesan, 'Anak Saya'))
            ->set('isian.nik', '3215010101200002')
            ->assertSet('peringatanNik', fn (?string $pesan): bool => $pesan === PeriksaNikAnak::PESAN_UMUM)
            ->assertSee('NIK ini sudah terdaftar di sekolah')
            ->assertDontSee('Anak Orang Lain');
    }

    public function test_formulir_menyediakan_kebutuhan_khusus_dan_disabilitas_berawal_tidak_ada(): void
    {
        $this->actingAs($this->wali);

        Livewire::test(FormulirPendaftaran::class)
            ->assertSet('isian.kebutuhan_khusus', 'tidak_ada')
            ->assertSet('isian.disabilitas', 'tidak_ada')
            ->assertSee('Kebutuhan Khusus')
            ->assertSee('Disabilitas');
    }

    public function test_formulir_milik_orang_lain_ditolak(): void
    {
        $lain = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf);

        $this->actingAs($this->wali)->get(route('ppdb.formulir.ubah', $lain))->assertForbidden();
    }

    public function test_formulir_baru_tanpa_periode_dibuka_kembali_ke_daftar(): void
    {
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $this->actingAs($this->wali)->get(route('ppdb.formulir.baru'))->assertRedirect(route('portal.pendaftaran'));
    }

    public function test_mengisi_draf_mengunggah_dokumen_lalu_mengirim(): void
    {
        $this->actingAs($this->wali);
        $isian = $this->isianFormulirLengkap();

        $baru = Livewire::test(FormulirPendaftaran::class)->set('isian.nama_lengkap', 'Budi Santoso')->call('simpanDraf')->assertHasNoErrors();
        $pendaftaran = Pendaftaran::query()->sole();
        $baru->assertRedirect(route('ppdb.formulir.ubah', $pendaftaran));

        $formulir = Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran]);

        foreach ($isian as $kolom => $nilai) {
            if (! in_array($kolom, ['bahasa_sehari_hari', 'metode_mengaji'], true)) {
                $formulir->set("isian.{$kolom}", $nilai);
            }
        }

        $formulir->set('bahasa', ['Indonesia', 'Lainnya'])->set('bahasaLainnya', 'Batak')
            ->set('metode', 'Lainnya')->set('metodeLainnya', 'Al-Barqy')
            ->set('ibuAlamatSama', false)->set('isian.ibu_alamat', 'Jl. Melati 3');

        foreach ($this->periode->dokumenWajib as $jenis) {
            $formulir->set("unggahan.{$jenis->id}", UploadedFile::fake()->image("{$jenis->kode}.jpg", 40, 40))->assertHasNoErrors();
        }

        $formulir->call('kirim')->assertHasNoErrors()->assertRedirect(route('portal.pendaftaran.rincian', $pendaftaran));

        $pendaftaran->refresh();
        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);
        $this->assertSame('2027-0001', $pendaftaran->nomor);
        $this->assertSame(3, $pendaftaran->dokumen()->count());
        $this->assertSame('Indonesia, Batak', $pendaftaran->data_formulir['bahasa_sehari_hari']);
        $this->assertSame('Al-Barqy', $pendaftaran->data_formulir['metode_mengaji']);
        $this->assertNull($pendaftaran->data_formulir['ayah_alamat']);
        $this->assertSame('Jl. Melati 3', $pendaftaran->data_formulir['ibu_alamat']);
    }

    public function test_pilihan_tersimpan_dimuat_kembali_dan_desa_mengisi_kode_pos(): void
    {
        $this->actingAs($this->wali);
        $pendaftaran = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali, ubah: [
            'data_formulir' => ['bahasa_sehari_hari' => 'Sunda, Batak', 'metode_mengaji' => 'Al-Barqy', 'kode_wilayah' => $this->desaUji, 'sudah_mengaji' => true],
        ]);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran])
            ->assertSet('bahasa', ['Sunda', 'Lainnya'])
            ->assertSet('bahasaLainnya', 'Batak')
            ->assertSet('metode', 'Lainnya')
            ->assertSet('metodeLainnya', 'Al-Barqy')
            ->assertSet('isian.sudah_mengaji', '1')
            ->assertSet('kecamatan', '32.15.01')
            ->set('isian.kode_pos', '')
            ->set('isian.kode_wilayah', $this->desaUji)
            ->assertSet('isian.kode_pos', '41371')
            ->set('provinsi', '32')
            ->assertSet('isian.kode_wilayah', '');
    }

    public function test_kirim_yang_belum_lengkap_menandai_isiannya(): void
    {
        $this->actingAs($this->wali);
        $pendaftaran = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran])
            ->call('kirim')
            ->assertHasErrors(['isian.nik', 'isian.ayah_status', 'dokumen'])
            ->assertNoRedirect();
    }

    public function test_formulir_terkirim_tampil_baca_saja(): void
    {
        $pendaftaran = $this->buatPendaftaran($this->periode, akun: $this->wali, ubah: ['nomor' => '2027-0001']);

        $this->actingAs($this->wali)->get(route('ppdb.formulir.ubah', $pendaftaran))->assertOk()
            ->assertSee('Nomor 2027-0001')
            ->assertDontSee('Kirim Formulir')
            ->assertDontSee('Simpan Draf');

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran])
            ->set('isian.nama_lengkap', 'Diubah')
            ->call('simpanDraf');

        $this->assertSame('Anak Uji', $pendaftaran->fresh()?->nama_lengkap);
    }

    public function test_unggahan_salah_ditampilkan_di_bawah_dokumennya(): void
    {
        $this->actingAs($this->wali);
        $pendaftaran = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali);
        $foto = JenisDokumen::query()->where('kode', KodeJenisDokumen::FotoAnak->value)->sole();

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran])
            ->set("unggahan.{$foto->id}", UploadedFile::fake()->createWithContent('foto.pdf', "%PDF-1.4\n%%EOF"))
            ->assertHasErrors("unggahan.{$foto->id}");

        $this->assertSame(0, $pendaftaran->dokumen()->count());
    }

    public function test_hapus_draf(): void
    {
        $this->actingAs($this->wali);
        $pendaftaran = $this->buatPendaftaran($this->periode, StatusPendaftaran::Draf, akun: $this->wali);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran])
            ->assertSee('Hapus Draf')
            ->call('hapus')
            ->assertRedirect(route('portal.pendaftaran'));

        $this->assertModelMissing($pendaftaran);
    }
}
