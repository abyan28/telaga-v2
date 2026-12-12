<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Ppdb\AturanFormulirPpdb;
use App\Actions\Ppdb\HapusDrafPendaftaran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Actions\Ppdb\UnggahDokumenPendaftaran;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\KodeJenisDokumen;
use App\Enums\Ppdb\StatusDokumen;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\DokumenPendaftaran;
use App\Models\Ppdb\JenisDokumen;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Formulir PPDB calon wali (alur 5, spec 4.2): simpan draf, isian wajib, syarat usia, dokumen, kirim, kuota, kirim
 * ulang, hapus draf, dan batas data.
 */
class FormulirPpdbTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private PeriodePpdb $periode;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->tahun = $this->buatTahun(2027);
        $this->periode = $this->buatPeriode($this->tahun, StatusPeriodePpdb::Dibuka);
        $this->wali = Akun::factory()->create();
        $this->buatWilayahUji();
    }

    /**
     * Menyimpan draf lewat action. Bawaannya formulir lengkap milik wali uji.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function simpan(array $ubah = [], ?Pendaftaran $pendaftaran = null, ?Akun $pelaku = null): Pendaftaran
    {
        return app(SimpanFormulirPendaftaran::class)->handle($pelaku ?? $this->wali, $this->isianFormulirLengkap($ubah), $pendaftaran);
    }

    /**
     * Draf lengkap dengan semua dokumen terunggah, siap dikirim.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function siapKirim(array $ubah = [], ?Akun $akun = null): Pendaftaran
    {
        $pendaftaran = $this->simpan($ubah, pelaku: $akun);
        $this->unggahSemuaDokumen($pendaftaran);

        return $pendaftaran->refresh();
    }

    /**
     * Mengirim pendaftaran oleh pendaftarnya.
     */
    private function kirim(Pendaftaran $pendaftaran, ?Akun $pelaku = null): Pendaftaran
    {
        return app(KirimPendaftaran::class)->handle($pelaku ?? $pendaftaran->akun, $pendaftaran);
    }

    /**
     * Menjalankan aksi dan mengembalikan pesan galatnya per isian.
     *
     * @return array<string, list<string>>
     */
    private function galat(callable $aksi): array
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            return $e->errors();
        }

        $this->fail('Seharusnya ditolak.');
    }

    public function test_draf_cukup_nama_lengkap_dan_format_yang_terisi_tetap_diperiksa(): void
    {
        $draf = app(SimpanFormulirPendaftaran::class)->handle($this->wali, ['nama_lengkap' => '  Budi  ']);

        $this->assertSame(StatusPendaftaran::Draf, $draf->status);
        $this->assertSame('Budi', $draf->nama_lengkap);
        $this->assertNull($draf->nomor);
        $this->assertSame($this->wali->id, $draf->akun_id);
        $this->assertSame($this->wali->id, $draf->diisi_oleh_id);
        $this->assertSame('A', $draf->tingkat->kode);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => AksiLog::Tambah->value, 'subjek_tipe' => 'pendaftaran', 'subjek_id' => $draf->id]);

        $galat = $this->galat(fn () => app(SimpanFormulirPendaftaran::class)->handle($this->wali, ['nama_lengkap' => 'Budi', 'nik' => '123', 'ayah_no_hp' => '08ab']));
        $this->assertSame(['NIK harus 16 angka.'], $galat['nik']);
        $this->assertArrayHasKey('ayah_no_hp', $galat);

        $this->assertArrayHasKey('nama_lengkap', $this->galat(fn () => app(SimpanFormulirPendaftaran::class)->handle($this->wali, ['nik' => ''])));
    }

    public function test_isian_disimpan_di_kolom_inti_dan_data_formulir_lalu_perubahan_dicatat(): void
    {
        $pendaftaran = $this->simpan();

        $this->assertSame('3215010101220001', $pendaftaran->nik);
        $this->assertSame('2022-03-10', $pendaftaran->tanggal_lahir?->toDateString());
        $this->assertSame('Santoso', $pendaftaran->data_formulir['ayah_nama']);
        $this->assertTrue($pendaftaran->data_formulir['sudah_mengaji']);
        $this->assertSame(1, $pendaftaran->data_formulir['anak_ke']);
        $this->assertArrayNotHasKey('nik', $pendaftaran->data_formulir);

        $this->simpan(['ayah_nama' => 'Santoso Wijaya'], $pendaftaran);

        $log = LogAktivitas::query()->where('aksi', AksiLog::Ubah->value)->where('subjek_id', $pendaftaran->id)->sole();
        $this->assertSame(['ayah_nama' => 'Santoso'], $log->nilai_lama);
        $this->assertSame(['ayah_nama' => 'Santoso Wijaya'], $log->nilai_baru);
    }

    public function test_formulir_baru_ditolak_tanpa_periode_dibuka(): void
    {
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $this->assertSame(['Pendaftaran PPDB belum dibuka.'], $this->galat(fn () => $this->simpan())['formulir']);
        $this->assertSame(0, Pendaftaran::query()->count());
    }

    public function test_tingkat_diusulkan_dari_usia_lalu_tidak_dihitung_ulang_setelah_dikirim(): void
    {
        // 30 Juni 2027: lahir Januari 2023 berumur 53 bulan (Kelompok A), lahir Maret 2022 berumur 63 bulan (Kelompok B).
        $pendaftaran = $this->simpan(['tanggal_lahir' => '2023-01-10']);
        $this->assertSame('A', $pendaftaran->tingkat->kode);

        $pendaftaran = $this->simpan(['tanggal_lahir' => '2022-03-10'], $pendaftaran);
        $this->assertSame('B', $pendaftaran->fresh()?->tingkat->kode);

        $this->unggahSemuaDokumen($pendaftaran);
        $pendaftaran = $this->kirim($pendaftaran);

        // Operator memindahkan ke Kelompok A lalu meminta perbaikan (4.3): simpan ulang tidak mengubah tingkatnya.
        $pendaftaran->update(['tingkat_id' => $this->tingkatA(), 'status' => StatusPendaftaran::PerluPerbaikan]);
        $this->simpan(['ayah_nama' => 'Santoso Wijaya'], $pendaftaran);

        $this->assertSame($this->tingkatA(), $pendaftaran->fresh()?->tingkat_id);
    }

    public function test_kirim_menolak_isian_wajib_yang_kosong_dengan_nama_isiannya(): void
    {
        $draf = app(SimpanFormulirPendaftaran::class)->handle($this->wali, ['nama_lengkap' => 'Budi']);
        $this->unggahSemuaDokumen($draf);

        $galat = $this->galat(fn () => $this->kirim($draf));

        foreach (['nama_panggilan', 'nik', 'jenis_kelamin', 'agama', 'tempat_lahir', 'tanggal_lahir', 'anak_ke', 'jumlah_saudara', 'kewarganegaraan', 'bahasa_sehari_hari', 'no_kk', 'alamat_jalan', 'alamat_rt', 'alamat_rw', 'kode_wilayah', 'ayah_status', 'ibu_status', 'sudah_mengaji', 'riwayat_belajar', 'ukuran_baju'] as $kolom) {
            $this->assertArrayHasKey($kolom, $galat, "{$kolom} seharusnya wajib.");
        }

        foreach (['riwayat_penyakit', 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji', 'tempat_belajar', 'kode_pos'] as $kolom) {
            $this->assertArrayNotHasKey($kolom, $galat, "{$kolom} seharusnya tidak wajib.");
        }

        $this->assertSame(['NIK anak wajib diisi.'], $galat['nik']);
        $this->assertSame(StatusPendaftaran::Draf, $draf->fresh()?->status);
    }

    public function test_isian_orang_tua_wajib_mengikuti_keadaannya(): void
    {
        $kosongkan = fn (string $orangTua): array => collect(['nik', 'tempat_lahir', 'tanggal_lahir', 'agama', 'pendidikan', 'pekerjaan', 'penghasilan', 'no_hp'])
            ->mapWithKeys(fn (string $kolom): array => ["{$orangTua}_{$kolom}" => ''])
            ->all();

        // Ayah yang meninggal cukup keadaan dan nama, ibu yang tidak diketahui cukup keadaannya.
        $pendaftaran = $this->siapKirim(['ayah_status' => 'meninggal', ...$kosongkan('ayah'), 'ibu_status' => 'tidak_diketahui', 'ibu_nama' => '', ...$kosongkan('ibu'), 'wali_nama' => 'Paman Budi', 'wali_no_hp' => '085700000009']);
        $this->assertSame(StatusPendaftaran::Dikirim, $this->kirim($pendaftaran)->status);

        $tanpaNama = $this->siapKirim(['nik' => '3215010101220002', 'ayah_status' => 'meninggal', 'ayah_nama' => '', ...$kosongkan('ayah')]);
        $this->assertSame(['Nama ayah wajib diisi.'], $this->galat(fn () => $this->kirim($tanpaNama))['ayah_nama']);

        $lainnya = $this->siapKirim(['nik' => '3215010101220003', 'ibu_pekerjaan' => 'lainnya']);
        $this->assertArrayHasKey('ibu_pekerjaan_lainnya', $this->galat(fn () => $this->kirim($lainnya)));

        $hidupTanpaHp = $this->siapKirim(['nik' => '3215010101220004', 'ayah_no_hp' => '']);
        $this->assertArrayHasKey('ayah_no_hp', $this->galat(fn () => $this->kirim($hidupTanpaHp)));
    }

    public function test_nik_orang_tua_dan_rincian_mengaji_serta_paud_wajib_sesuai_jawabannya(): void
    {
        $pendaftaran = $this->siapKirim(['ayah_nik' => '', 'ibu_nik' => '', 'tempat_mengaji' => '', 'metode_mengaji' => '', 'jilid_mengaji' => '', 'tempat_belajar' => '']);
        $galat = $this->galat(fn () => $this->kirim($pendaftaran));

        foreach (['ayah_nik', 'ibu_nik', 'tempat_mengaji', 'metode_mengaji', 'jilid_mengaji', 'tempat_belajar'] as $kolom) {
            $this->assertArrayHasKey($kolom, $galat, "{$kolom} seharusnya wajib.");
        }

        $belum = $this->siapKirim(['nik' => '3215010101220005', 'sudah_mengaji' => '0', 'tempat_mengaji' => '', 'metode_mengaji' => '', 'jilid_mengaji' => '', 'riwayat_belajar' => 'belum', 'tempat_belajar' => '']);
        $this->assertSame(StatusPendaftaran::Dikirim, $this->kirim($belum)->status);
    }

    public function test_syarat_usia_lahir_1_juni_sampai_30_juni_tepat_di_batasnya(): void
    {
        foreach (['2021-05-31' => false, '2021-06-01' => true, '2023-06-30' => true, '2023-07-01' => false] as $lahir => $boleh) {
            $pendaftaran = $this->siapKirim(['tanggal_lahir' => $lahir, 'nik' => '32150101'.str_replace('-', '', $lahir)]);

            if ($boleh) {
                $this->assertSame(StatusPendaftaran::Dikirim, $this->kirim($pendaftaran)->status, "Lahir {$lahir} seharusnya diterima.");

                continue;
            }

            $galat = $this->galat(fn () => $this->kirim($pendaftaran));
            $this->assertStringContainsString('lahir 1 Juni 2021 sampai 30 Juni 2023', $galat['tanggal_lahir'][0], "Lahir {$lahir} seharusnya ditolak.");
        }
    }

    /**
     * Batas kelompok tepat di 30 Juni: genap 5 tahun masuk Kelompok B, sehari lebih muda masuk Kelompok A.
     */
    public function test_usulan_kelompok_tepat_di_batas_30_juni(): void
    {
        $this->assertSame('B', $this->simpan(['tanggal_lahir' => '2022-06-30'])->tingkat->kode);
        $this->assertSame('A', $this->simpan(['tanggal_lahir' => '2022-07-01', 'nik' => '3215010101220009'])->tingkat->kode);
    }

    /**
     * Tanggal lahir di luar batas langsung ditandai saat diisi, sebelum formulir dikirim.
     */
    public function test_batas_usia_diperiksa_saat_tanggal_lahir_diisi(): void
    {
        Livewire::actingAs($this->wali)->test(FormulirPendaftaran::class)
            ->set('isian.tanggal_lahir', '2023-07-01')
            ->assertHasErrors('isian.tanggal_lahir')
            ->assertSee('lahir 1 Juni 2021 sampai 30 Juni 2023')
            ->set('isian.tanggal_lahir', '2023-06-30')
            ->assertHasNoErrors('isian.tanggal_lahir')
            ->set('isian.tanggal_lahir', '')
            ->assertHasNoErrors('isian.tanggal_lahir');
    }

    /**
     * Kelompok B untuk anak yang belum genap 6 tahun saat lulus hanya diberi peringatan.
     */
    public function test_peringatan_saat_anak_terlalu_muda_untuk_kelompok_b(): void
    {
        [$a, $b] = Tingkat::query()->orderBy('urutan')->get()->all();
        $tahun = PeriodePpdb::dibuka()?->tahunAjaran;
        $this->assertNotNull($tahun);

        $this->assertNull(SyaratUsiaPpdb::peringatanTingkat($b, Carbon::parse('2022-06-30'), $tahun));
        $this->assertStringContainsString('belum genap 6 tahun', (string) SyaratUsiaPpdb::peringatanTingkat($b, Carbon::parse('2022-07-01'), $tahun));
        $this->assertNull(SyaratUsiaPpdb::peringatanTingkat($a, Carbon::parse('2023-06-30'), $tahun));
    }

    public function test_semua_dokumen_wajib_harus_terunggah(): void
    {
        $pendaftaran = $this->simpan();
        $kk = JenisDokumen::query()->where('kode', KodeJenisDokumen::KartuKeluarga->value)->sole();
        app(UnggahDokumenPendaftaran::class)->handle($this->wali, $pendaftaran, $kk, UploadedFile::fake()->image('kk.jpg'));

        $galat = $this->galat(fn () => $this->kirim($pendaftaran));

        $this->assertSame(['Dokumen belum diunggah: Akta Kelahiran, Foto Anak.'], $galat['dokumen']);
    }

    public function test_kirim_memberi_nomor_berurutan_riwayat_dan_log(): void
    {
        $pertama = $this->kirim($this->siapKirim());
        $kedua = $this->kirim($this->siapKirim(['nik' => '3215010101220009'], Akun::factory()->create()));

        $this->assertSame('2027-0001', $pertama->nomor);
        $this->assertSame('2027-0002', $kedua->nomor);
        $this->assertSame(StatusPendaftaran::Dikirim, $pertama->status);
        $this->assertNotNull($pertama->dikirim_pada);
        $this->assertDatabaseHas('riwayat_pendaftaran', ['pendaftaran_id' => $pertama->id, 'status_lama' => 'draf', 'status_baru' => 'dikirim', 'oleh_id' => $this->wali->id]);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => AksiLog::PpdbKirim->value, 'subjek_id' => $pertama->id, 'akun_id' => $this->wali->id]);
        $this->assertSame(2, $this->periode->kursiTerisi());
    }

    public function test_nik_yang_sudah_dipakai_murid_atau_pendaftar_lain_tidak_ditolak(): void
    {
        Murid::factory()->create(['nik' => '3215010101220001']);
        $this->kirim($this->siapKirim());

        $this->assertSame(StatusPendaftaran::Dikirim, $this->kirim($this->siapKirim([], Akun::factory()->create()))->status);
    }

    public function test_kuota_penuh_membuat_formulir_masuk_daftar_tunggu(): void
    {
        $this->periode->update(['kuota' => 1]);
        $this->buatPendaftaran($this->periode);

        $pendaftaran = $this->kirim($this->siapKirim());

        $this->assertSame(StatusPendaftaran::DaftarTunggu, $pendaftaran->status);
        $this->assertSame('2027-0001', $pendaftaran->nomor);
        $this->assertDatabaseHas('riwayat_pendaftaran', ['pendaftaran_id' => $pendaftaran->id, 'status_baru' => 'daftar_tunggu']);
    }

    public function test_peralihan_tetap_dikirim_dan_pindahan_ditolak_saat_kuota_penuh(): void
    {
        $this->periode->update(['kuota' => 1]);

        // Peralihan berstatus Draf sudah menahan kursi terakhir, jadi kuotanya kini penuh.
        $peralihan = $this->siapKirim();
        $peralihan->update(['jenis' => JenisPendaftaran::Peralihan]);
        $this->assertTrue($this->periode->kuotaPenuh());
        $this->assertSame(StatusPendaftaran::Dikirim, $this->kirim($peralihan)->status);

        $pindahan = $this->siapKirim(['nik' => '3215010101220009']);
        $pindahan->update(['jenis' => JenisPendaftaran::Pindahan]);
        $this->assertArrayHasKey('formulir', $this->galat(fn () => $this->kirim($pindahan)));
    }

    public function test_pengiriman_pertama_saat_periode_ditutup_ditolak(): void
    {
        $pendaftaran = $this->siapKirim();
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $galat = $this->galat(fn () => $this->kirim($pendaftaran));

        $this->assertSame(['Pendaftaran PPDB sudah ditutup, sehingga formulir tidak dapat dikirim.'], $galat['formulir']);
        $this->assertNull($pendaftaran->fresh()?->nomor);
    }

    public function test_kirim_ulang_setelah_perbaikan_kembali_dikirim_walau_periode_ditutup_dan_nomornya_tetap(): void
    {
        $pendaftaran = $this->kirim($this->siapKirim());
        $akta = JenisDokumen::query()->where('kode', KodeJenisDokumen::AktaKelahiran->value)->sole();
        $pendaftaran->update(['status' => StatusPendaftaran::PerluPerbaikan]);
        DokumenPendaftaran::query()->where('pendaftaran_id', $pendaftaran->id)->where('jenis_dokumen_id', $akta->id)
            ->update(['status' => StatusDokumen::Ditolak, 'catatan' => 'Buram.']);
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $this->assertSame(['Dokumen yang ditolak sekolah belum diganti: Akta Kelahiran.'], $this->galat(fn () => $this->kirim($pendaftaran))['dokumen']);

        app(UnggahDokumenPendaftaran::class)->handle($this->wali, $pendaftaran, $akta, UploadedFile::fake()->image('akta.jpg'));
        $ulang = $this->kirim($pendaftaran->fresh() ?? $pendaftaran);

        $this->assertSame(StatusPendaftaran::Dikirim, $ulang->status);
        $this->assertSame('2027-0001', $ulang->nomor);
        $this->assertDatabaseHas('riwayat_pendaftaran', ['pendaftaran_id' => $pendaftaran->id, 'status_lama' => 'perlu_perbaikan', 'status_baru' => 'dikirim']);
        $this->assertStringContainsString('mengirim ulang', (string) LogAktivitas::query()->where('aksi', AksiLog::PpdbKirim->value)->latest('id')->value('keterangan'));
    }

    public function test_formulir_yang_sudah_dikirim_tidak_dapat_diubah_atau_dikirim_lagi(): void
    {
        $pendaftaran = $this->kirim($this->siapKirim());

        $this->expectException(AuthorizationException::class);
        $this->simpan(['ayah_nama' => 'Lain'], $pendaftaran);
    }

    public function test_unggah_dokumen_memeriksa_jenis_format_dan_mengganti_berkas_lama(): void
    {
        $pendaftaran = $this->simpan();
        $kk = JenisDokumen::query()->where('kode', KodeJenisDokumen::KartuKeluarga->value)->sole();
        $foto = JenisDokumen::query()->where('kode', KodeJenisDokumen::FotoAnak->value)->sole();
        $lain = JenisDokumen::query()->create(['kode' => 'ijazah_paud', 'nama' => 'Ijazah PAUD', 'aktif' => true]);
        $unggah = app(UnggahDokumenPendaftaran::class);

        $this->assertSame(['Ijazah PAUD tidak diwajibkan pada periode ini.'], $this->galat(fn () => $unggah->handle($this->wali, $pendaftaran, $lain, UploadedFile::fake()->image('a.jpg')))['berkas']);
        $this->assertArrayHasKey('berkas', $this->galat(fn () => $unggah->handle($this->wali, $pendaftaran, $kk, UploadedFile::fake()->createWithContent('kk.txt', 'bukan dokumen'))));
        $this->assertArrayHasKey('berkas', $this->galat(fn () => $unggah->handle($this->wali, $pendaftaran, $foto, UploadedFile::fake()->createWithContent('foto.pdf', "%PDF-1.4\n%%EOF"))));

        $pertama = $unggah->handle($this->wali, $pendaftaran, $kk, UploadedFile::fake()->createWithContent('kk.pdf', "%PDF-1.4\n%%EOF"));
        $lokasiLama = $pertama->berkas;
        Storage::disk('local')->assertExists($lokasiLama);
        $pertama->update(['status' => StatusDokumen::Ditolak, 'catatan' => 'Buram.']);

        $kedua = $unggah->handle($this->wali, $pendaftaran, $kk, UploadedFile::fake()->image('kk-baru.jpg'));

        $this->assertSame($pertama->id, $kedua->id);
        $this->assertSame(StatusDokumen::Menunggu, $kedua->status);
        $this->assertNull($kedua->catatan);
        $this->assertSame('kk-baru.jpg', $kedua->nama_berkas_asli);
        Storage::disk('local')->assertMissing($lokasiLama);
        Storage::disk('local')->assertExists($kedua->berkas);
        $this->assertStringContainsString('mengganti Kartu Keluarga', (string) LogAktivitas::query()->where('aksi', AksiLog::PpdbDokumenUnggah->value)->latest('id')->value('keterangan'));

        $kedua->update(['status' => StatusDokumen::Diterima]);
        $this->assertArrayHasKey('berkas', $this->galat(fn () => $unggah->handle($this->wali, $pendaftaran, $kk, UploadedFile::fake()->image('kk-3.jpg'))));
    }

    public function test_hapus_draf_menghapus_dokumen_dan_berkasnya(): void
    {
        $pendaftaran = $this->siapKirim();
        $berkas = $pendaftaran->dokumen()->pluck('berkas')->all();

        app(HapusDrafPendaftaran::class)->handle($this->wali, $pendaftaran);

        $this->assertModelMissing($pendaftaran);
        $this->assertSame(0, DokumenPendaftaran::query()->count());

        foreach ($berkas as $lokasi) {
            Storage::disk('local')->assertMissing($lokasi);
        }

        $this->assertDatabaseHas('log_aktivitas', ['aksi' => AksiLog::Hapus->value, 'subjek_tipe' => 'pendaftaran']);
    }

    public function test_formulir_yang_pernah_dikirim_tidak_dapat_dihapus(): void
    {
        $pendaftaran = $this->kirim($this->siapKirim());

        $this->expectException(AuthorizationException::class);
        app(HapusDrafPendaftaran::class)->handle($this->wali, $pendaftaran);
    }

    public function test_akun_lain_tidak_dapat_menyentuh_pendaftaran_orang_lain(): void
    {
        $pendaftaran = $this->siapKirim();
        $orangLain = Akun::factory()->create();
        $kk = JenisDokumen::query()->where('kode', KodeJenisDokumen::KartuKeluarga->value)->sole();

        foreach ([
            'ubah' => fn () => $this->simpan(['ayah_nama' => 'X'], $pendaftaran, $orangLain),
            'unggah' => fn () => app(UnggahDokumenPendaftaran::class)->handle($orangLain, $pendaftaran, $kk, UploadedFile::fake()->image('kk.jpg')),
            'kirim' => fn () => $this->kirim($pendaftaran, $orangLain),
            'hapus' => fn () => app(HapusDrafPendaftaran::class)->handle($orangLain, $pendaftaran),
            'buat untuk akun lain' => fn () => app(SimpanFormulirPendaftaran::class)->handle($orangLain, ['nama_lengkap' => 'X'], pendaftar: $this->wali),
        ] as $aksi => $jalankan) {
            try {
                $jalankan();
                $this->fail("Aksi {$aksi} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(StatusPendaftaran::Draf, $pendaftaran->fresh()?->status);
    }

    public function test_operator_dapat_mengisi_dan_mengirim_atas_nama_wali(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $pendaftaran = app(SimpanFormulirPendaftaran::class)->handle($operator, $this->isianFormulirLengkap(), pendaftar: $this->wali);
        $this->unggahSemuaDokumen($pendaftaran, $operator);
        $terkirim = $this->kirim($pendaftaran, $operator);

        $this->assertSame($this->wali->id, $terkirim->akun_id);
        $this->assertSame($operator->id, $terkirim->diisi_oleh_id);
        $this->assertSame(StatusPendaftaran::Dikirim, $terkirim->status);
    }

    public function test_formulir_adik_terisi_awal_dari_data_kakak(): void
    {
        $kakak = Murid::factory()->create(['ayah_nama' => 'Santoso', 'ibu_nama' => 'Siti', 'alamat_jalan' => 'Puri Kosambi', 'kode_pos' => '41371']);
        $this->wali->anak()->attach($kakak->id);

        $awal = AturanFormulirPpdb::isianAwalDariKakak($this->wali);

        $this->assertSame('Santoso', $awal['ayah_nama']);
        $this->assertSame('Siti', $awal['ibu_nama']);
        $this->assertSame('Puri Kosambi', $awal['alamat_jalan']);
        $this->assertArrayNotHasKey('nama_lengkap', $awal);
        $this->assertArrayNotHasKey('nik', $awal);
        $this->assertSame([], AturanFormulirPpdb::isianAwalDariKakak(Akun::factory()->create()));
    }

    public function test_berkas_dokumen_hanya_terbuka_bagi_pendaftar_dan_staf_ppdb(): void
    {
        $pendaftaran = $this->siapKirim();
        $dokumen = $pendaftaran->dokumen()->firstOrFail();
        $url = route('berkas', ['jenis' => 'dokumen-pendaftaran', 'id' => $dokumen->id]);

        $this->actingAs($this->wali)->get($url)->assertOk()->assertHeader('Cache-Control', 'no-store, private');
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Operator)->create())->get($url)->assertOk();
        $this->actingAs(Akun::factory()->create())->get($url)->assertForbidden();
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Guru)->create())->get($url)->assertForbidden();
    }

    /**
     * Id tingkat Kelompok A.
     */
    private function tingkatA(): int
    {
        return (int) Tingkat::query()->where('kode', 'A')->value('id');
    }

    public function test_nomor_hp_akun_diambil_dari_ibu_lalu_ayah_lalu_wali(): void
    {
        $akun = fn (): Akun => Akun::factory()->create(['no_hp' => null]);

        $ibu = $akun();
        $this->kirim($this->siapKirim(akun: $ibu));
        $this->assertSame('081298765432', $ibu->fresh()->no_hp);

        $ayah = $akun();
        $this->kirim($this->siapKirim(['nik' => '3215010101220002', 'ibu_status' => 'meninggal', 'ibu_nama' => 'Siti'], $ayah));
        $this->assertSame('081234567890', $ayah->fresh()->no_hp);

        $wali = $akun();
        $yatim = ['nik' => '3215010101220003', 'ayah_status' => 'meninggal', 'ibu_status' => 'tidak_diketahui', 'wali_nama' => 'Paman Budi', 'wali_no_hp' => '085700000009'];
        $this->kirim($this->siapKirim($yatim, $wali));
        $this->assertSame('085700000009', $wali->fresh()->no_hp);
    }

    public function test_nomor_hp_calon_wali_mengikuti_formulir_terakhir_sedangkan_akun_berperan_hanya_dilengkapi(): void
    {
        $calon = Akun::factory()->create(['no_hp' => '085600000001']);
        $berperan = Akun::factory()->berperan(PeranBawaan::Wali)->create(['no_hp' => '085600000002']);

        $this->kirim($this->siapKirim(akun: $calon));
        $this->kirim($this->siapKirim(['nik' => '3215010101220002'], $berperan));

        $this->assertSame('081298765432', $calon->fresh()->no_hp);
        $this->assertSame('085600000002', $berperan->fresh()->no_hp);
    }

    public function test_tanpa_ayah_dan_ibu_nama_dan_nomor_wali_wajib_dan_dibersihkan_bila_orang_tua_ada(): void
    {
        $pendaftaran = $this->siapKirim(['ayah_status' => 'tidak_diketahui', 'ibu_status' => 'tidak_diketahui']);
        $galat = $this->galat(fn () => $this->kirim($pendaftaran));
        $this->assertArrayHasKey('wali_nama', $galat);
        $this->assertArrayHasKey('wali_no_hp', $galat);

        $adaOrangTua = $this->simpan(['nik' => '3215010101220002', 'wali_nama' => 'Paman', 'wali_no_hp' => '085700000009']);
        $this->assertNull($adaOrangTua->data_formulir['wali_nama']);
        $this->assertNull($adaOrangTua->data_formulir['wali_no_hp']);
    }
}
