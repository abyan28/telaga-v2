<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\UnggahDokumenMurid;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Kesiswaan\Murid\Pages\LihatMurid;
use App\Livewire\Wali\DataTambahanMurid;
use App\Models\Kesiswaan\DokumenMurid;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Kesiswaan\BerkasIdentitasMurid;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Task 12.14: Kartu Keluarga dan akta kelahiran di profil murid, unggahan susulan, dan izinnya.
 */
class DokumenMuridTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private Murid $anak;

    private Akun $wali;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->anak = $this->buatMurid(['nama_lengkap' => 'Anak Dokumen']);
        $this->wali = $this->akunPeran(PeranBawaan::Wali);
        $this->wali->anak()->attach($this->anak->id);
        $this->operator = $this->akunPeran(PeranBawaan::Operator);
    }

    /**
     * Akun aktif berperan tertentu.
     */
    private function akunPeran(PeranBawaan $peran): Akun
    {
        return Akun::factory()->berperan($peran)->create();
    }

    /**
     * Mengunggah satu berkas gambar sebagai akun tertentu.
     */
    private function unggah(Akun $pelaku, string $nama = 'kk.jpg', KodeJenisDokumen $jenis = KodeJenisDokumen::KartuKeluarga): DokumenMurid
    {
        return app(UnggahDokumenMurid::class)->handle($pelaku, $this->anak, $jenis, UploadedFile::fake()->image($nama));
    }

    public function test_berkas_susulan_hanya_dibuka_pemegang_izin_ppdb_dan_wali_anak_itu(): void
    {
        $dokumen = $this->unggah($this->operator);
        $alamat = route('berkas', ['jenis' => 'dokumen-murid', 'id' => $dokumen->slug]);

        foreach ([$this->operator, $this->akunPeran(PeranBawaan::Admin), $this->akunPeran(PeranBawaan::KepalaRa), $this->akunPeran(PeranBawaan::Bendahara), $this->wali] as $boleh) {
            $this->actingAs($boleh)->get($alamat)->assertOk();
        }

        foreach ([$this->akunPeran(PeranBawaan::Guru), $this->akunPeran(PeranBawaan::Wali)] as $ditolak) {
            $this->actingAs($ditolak)->get($alamat)->assertForbidden();
        }

        $this->assertDatabaseHas('log_aktivitas', ['aksi' => AksiLog::MuridDokumen->value]);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', AksiLog::MuridDokumen)->count());
    }

    public function test_guru_dan_wali_anak_lain_tidak_dapat_mengunggah(): void
    {
        foreach ([$this->akunPeran(PeranBawaan::Guru), $this->akunPeran(PeranBawaan::Wali), $this->akunPeran(PeranBawaan::KepalaRa)] as $pelaku) {
            try {
                $this->unggah($pelaku);
                $this->fail('Unggahan seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertSame(0, DokumenMurid::query()->count());
            }
        }
    }

    public function test_wali_hanya_saat_kosong_dan_sekolah_dapat_mengganti(): void
    {
        $this->unggah($this->wali, 'pertama.jpg');

        try {
            $this->unggah($this->wali, 'kedua.jpg');
            $this->fail('Wali tidak boleh menimpa dokumen.');
        } catch (ValidationException $galat) {
            $this->assertStringContainsString('sudah ada', $galat->errors()['berkas'][0]);
        }

        $lama = DokumenMurid::query()->sole()->berkas;
        $this->unggah($this->operator, 'pengganti.jpg');

        $this->assertSame('pengganti.jpg', DokumenMurid::query()->sole()->nama_berkas_asli);
        Storage::disk('local')->assertMissing($lama);
    }

    public function test_berkas_ppdb_tampil_dan_wali_tidak_dapat_menimpanya(): void
    {
        $periode = $this->buatPeriode($this->buatTahun(2027), kuota: 5);
        $pendaftaran = $this->buatPendaftaran($periode, StatusPendaftaran::Diterima, ubah: ['murid_id' => $this->anak->id]);
        DokumenPendaftaran::query()->create([
            'pendaftaran_id' => $pendaftaran->id,
            'jenis_dokumen_id' => JenisDokumen::query()->where('kode', KodeJenisDokumen::KartuKeluarga->value)->sole()->id,
            'berkas' => 'dokumen_ppdb/kk.jpg', 'nama_berkas_asli' => 'kk-ppdb.jpg', 'ukuran' => 10, 'status' => StatusDokumen::Diterima,
        ]);

        $this->assertSame('Formulir PPDB', BerkasIdentitasMurid::berlaku($this->anak, KodeJenisDokumen::KartuKeluarga)['sumber'] ?? null);
        $this->assertNull(BerkasIdentitasMurid::berlaku($this->anak, KodeJenisDokumen::AktaKelahiran));

        $this->expectException(ValidationException::class);
        $this->unggah($this->wali);
    }

    public function test_tab_dokumen_di_profil_mengikuti_izin(): void
    {
        $this->unggah($this->operator, 'kk-terpasang.jpg');

        Livewire::actingAs($this->operator)->test(LihatMurid::class, ['record' => $this->anak->id])
            ->assertSee('Kartu Keluarga')
            ->assertSee('kk-terpasang.jpg');

        $guru = $this->akunPeran(PeranBawaan::Guru);
        $this->assertFalse($guru->can('lihatDokumen', $this->anak));
    }

    public function test_pratinjau_gambar_kecil_dimuat_malas_dan_pdf_tampil_sebagai_kartu(): void
    {
        $gambar = $this->unggah($this->operator, 'kk-gambar.jpg');
        // Berkas PDF susulan: dokumen_murid dibuat langsung karena unggahan lewat action hanya memproses gambar.
        $pdf = DokumenMurid::query()->create([
            'murid_id' => $this->anak->id,
            'jenis' => KodeJenisDokumen::AktaKelahiran,
            'berkas' => 'dokumen-murid/akta-uji.pdf',
            'nama_berkas_asli' => 'akta-uji.pdf',
            'ukuran' => 2_621_440,
            'diunggah_oleh_id' => $this->operator->id,
        ]);
        $this->assertTrue(BerkasIdentitasMurid::berlaku($this->anak, KodeJenisDokumen::AktaKelahiran)['pdf']);

        $html = Livewire::actingAs($this->operator)->test(LihatMurid::class, ['record' => $this->anak->id])->html();

        // Gambar: gambar kecil malas lewat rute berkas privat, bukan tautan publik ke storage.
        $this->assertStringContainsString('loading="lazy"', $html);
        $this->assertStringContainsString(route('berkas', ['jenis' => 'dokumen-murid', 'id' => $gambar->slug, 'v' => md5($gambar->berkas)]), $html);
        $this->assertStringNotContainsString('/storage/', $html);
        // PDF: kartu berikon dengan ukuran, dibuka di tab baru, tanpa gambar kecil.
        $this->assertStringContainsString('akta-uji.pdf', $html);
        $this->assertStringContainsString('PDF · 2,5 MB', $html);
        $this->assertStringContainsString('Buka PDF', $html);
        $this->assertStringNotContainsString('Pratinjau Akta Kelahiran', $html);
        $this->assertStringContainsString('Pratinjau Kartu Keluarga', $html);
        $this->assertSame('dokumen-murid/akta-uji.pdf', $pdf->berkas);
    }

    public function test_wali_mengunggah_dari_halaman_data_tambahan(): void
    {
        Livewire::actingAs($this->wali)->test(DataTambahanMurid::class, ['murid' => $this->anak->slug])
            ->assertSee('Akta Kelahiran')
            ->set('unggahan.akta_kelahiran', UploadedFile::fake()->image('akta.jpg'))
            ->assertHasNoErrors()
            ->assertSee('Sudah diunggah, lihat berkas');

        $this->assertSame(KodeJenisDokumen::AktaKelahiran, DokumenMurid::query()->sole()->jenis);
    }
}
