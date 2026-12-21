<?php

namespace Tests\Feature\Kesiswaan;

use App\Actions\Kesiswaan\ImporMurid;
use App\Actions\Kesiswaan\PeriksaImporMurid;
use App\Actions\Kesiswaan\TempatkanMurid;
use App\Actions\Sistem\CatatLog;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Wilayah;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Impor\KolomImporMurid;
use App\Support\Impor\PembacaMurid;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Support\BerkasImporUji;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataWilayahUji;
use Tests\TestCase;

/**
 * Pemeriksaan dan penyimpanan impor murid (spec 2.5).
 */
class ImporMuridTest extends TestCase
{
    use BerkasImporUji;
    use DataAkademikUji;
    use DataMuridUji;
    use DataWilayahUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private Kelas $kelasA1;

    protected function setUp(): void
    {
        parent::setUp();

        $this->muatWilayahUji();
        $this->tahun = $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->kelasA1 = $this->buatKelas($this->tahun, 'A1');
        $this->buatKelas($this->tahun, 'B1', 'B');
    }

    private ?Akun $operatorUji = null;

    /** Operator yang melakukan impor, dibuat sekali per tes. */
    private function operator(): Akun
    {
        return $this->operatorUji ??= Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    /**
     * Menulis dan membaca berkas dari baris yang diberikan.
     *
     * @param  list<array<string, string>|null>  $baris
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     */
    private function baca(array $baris): array
    {
        return app(PembacaMurid::class)->baca($this->tulisBerkasImpor($baris));
    }

    /**
     * Memeriksa baris dan mengembalikan hasil lengkapnya.
     *
     * @param  list<array<string, string>|null>  $baris
     * @return array<string, mixed>
     */
    private function periksa(array $baris): array
    {
        return app(PeriksaImporMurid::class)->handle($this->operator(), $this->tahun, $this->baca($baris));
    }

    /**
     * Semua kesalahan dari hasil pemeriksaan, berurutan.
     *
     * @param  array<string, mixed>  $hasil
     * @return list<string>
     */
    private function kesalahan(array $hasil): array
    {
        return array_merge(...array_column($hasil['baris'], 'kesalahan'));
    }

    /**
     * Peringatan tentang wilayah saja (tanpa peringatan email wali kosong), berurutan.
     *
     * @param  array<string, mixed>  $hasil
     * @return list<string>
     */
    private function peringatanWilayah(array $hasil): array
    {
        return array_values(array_filter($this->peringatan($hasil), fn (string $pesan): bool => str_contains($pesan, 'Desa/Kelurahan')));
    }

    /**
     * Semua peringatan dari hasil pemeriksaan, berurutan.
     *
     * @param  array<string, mixed>  $hasil
     * @return list<string>
     */
    private function peringatan(array $hasil): array
    {
        return array_merge(...array_column($hasil['baris'], 'peringatan'));
    }

    public function test_berkas_bersih_tidak_menghasilkan_kesalahan(): void
    {
        $hasil = $this->periksa([
            $this->barisImpor(['nik' => '3215010101200001', 'tanggal_lahir' => '14/02/2021', 'agama' => 'Islam', 'sudah_mengaji' => 'Tidak', 'wali_nama' => 'Ahmad', 'wali_email' => 'ahmad@contoh.id']),
            $this->barisImpor(['nama_lengkap' => 'Bima', 'jenis_kelamin' => 'Laki-laki', 'kelas' => 'b1', 'wali_nama' => 'Siti', 'wali_email' => 'siti@contoh.id']),
        ]);

        $this->assertSame(0, $hasil['jumlah_kesalahan']);
        $this->assertSame(0, $hasil['jumlah_peringatan']);
        $this->assertCount(2, $hasil['baris']);

        $satu = $hasil['baris'][0];
        $this->assertSame('P', $satu['isian']['jenis_kelamin']);
        $this->assertSame('2021-02-14', $satu['isian']['tanggal_lahir']);
        $this->assertFalse($satu['isian']['sudah_mengaji']);
        $this->assertSame($this->kelasA1->id, $satu['kelas_id']);
        $this->assertSame(['nama' => 'Ahmad', 'email' => 'ahmad@contoh.id'], $satu['wali']);
        $this->assertSame(now()->toDateString(), $hasil['baris'][1]['isian']['tanggal_aktif']);
    }

    public function test_pesan_kesalahan_menyebut_nomor_baris_dan_isian(): void
    {
        $hasil = $this->periksa([
            $this->barisImpor(),
            $this->barisImpor(['nik' => '12345', 'nisn' => '99', 'no_kk' => 'abc', 'wali_email' => 'bukan-email', 'wali_nama' => 'Ahmad', 'kode_pos' => '123']),
        ]);

        $kesalahan = $this->kesalahan($hasil);

        $this->assertContains('Baris 3: NIK harus 16 angka.', $kesalahan);
        $this->assertContains('Baris 3: NISN harus 10 angka.', $kesalahan);
        $this->assertContains('Baris 3: Nomor KK harus 16 angka.', $kesalahan);
        $this->assertContains('Baris 3: Kode pos harus 5 angka.', $kesalahan);
        $this->assertTrue(collect($kesalahan)->contains(fn (string $pesan): bool => str_starts_with($pesan, 'Baris 3: Email akun wali ')));
        $this->assertSame([], $hasil['baris'][0]['kesalahan']);
    }

    public function test_anak_ke_melebihi_jumlah_saudara_ditambah_satu_menjadi_kesalahan(): void
    {
        $hasil = $this->periksa([
            $this->barisImpor(['nama_lengkap' => 'Pas', 'anak_ke' => '3', 'jumlah_saudara' => '2']),
            $this->barisImpor(['nama_lengkap' => 'Lebih', 'anak_ke' => '4', 'jumlah_saudara' => '2']),
        ]);

        $this->assertSame(['Baris 3: Anak Ke paling besar 3, karena jumlah saudara kandung 2.'], $this->kesalahan($hasil));
    }

    public function test_isian_wajib_pilihan_tidak_dikenal_tanggal_dan_kelas_menjadi_kesalahan(): void
    {
        $hasil = $this->periksa([
            ['nama_lengkap' => '', 'jenis_kelamin' => 'Laki-laki', 'kelas' => 'A1'],
            $this->barisImpor(['nama_lengkap' => 'Tanpa JK', 'jenis_kelamin' => 'Banci']),
            $this->barisImpor(['nama_lengkap' => 'Kelas Salah', 'kelas' => 'Z9']),
            $this->barisImpor(['nama_lengkap' => 'Tanpa Kelas', 'kelas' => '']),
            $this->barisImpor(['nama_lengkap' => 'Tanggal Salah', 'tanggal_lahir' => '31/02/2021', 'agama' => 'Jedi']),
            $this->barisImpor(['nama_lengkap' => 'Masa Depan', 'tanggal_lahir' => '01/01/2999']),
        ]);

        $kesalahan = $this->kesalahan($hasil);

        $this->assertSame('Baris 3: Jenis Kelamin "Banci" tidak dikenal. Pilih dari daftar.', $kesalahan[array_search('Baris 3: Jenis Kelamin "Banci" tidak dikenal. Pilih dari daftar.', $kesalahan, true)]);
        // Satu kesalahan cukup satu pesan: nilai yang tidak dikenal tidak ditambah pesan "wajib diisi".
        $this->assertNotContains('Baris 3: Pilih jenis kelamin.', $kesalahan);
        $this->assertCount(1, array_filter($kesalahan, fn (string $pesan): bool => str_starts_with($pesan, 'Baris 3:')));
        $this->assertContains('Baris 4: Kelas "Z9" tidak ada di tahun ajaran 2026/2027.', $kesalahan);
        $this->assertContains('Baris 5: Kelas wajib diisi.', $kesalahan);
        $this->assertContains('Baris 6: Tanggal Lahir "31/02/2021" bukan tanggal yang sah. Tulis hari/bulan/tahun, misalnya 14/02/2021.', $kesalahan);
        $this->assertContains('Baris 6: Agama "Jedi" tidak dikenal. Pilih dari daftar.', $kesalahan);
        $this->assertContains('Baris 7: Tanggal lahir tidak boleh di masa depan.', $kesalahan);
        $this->assertContains('Baris 2: Nama lengkap wajib diisi.', $kesalahan);
    }

    public function test_nik_nisn_dan_nis_ganda_di_database_dan_di_dalam_berkas_menjadi_kesalahan(): void
    {
        $this->buatMurid(['nama_lengkap' => 'Pemilik Lama', 'nik' => '3215010101200001', 'nisn' => '1234567890', 'nis' => 'N-1']);

        $hasil = $this->periksa([
            $this->barisImpor(['nik' => '3215010101200001', 'nisn' => '1234567890', 'nis' => 'N-1']),
            $this->barisImpor(['nama_lengkap' => 'Kembar', 'nik' => '3215010101200009', 'nisn' => '1111111111', 'nis' => 'N-9']),
            $this->barisImpor(['nama_lengkap' => 'Kembar Dua', 'nik' => '3215010101200009', 'nisn' => '1111111111', 'nis' => 'N-9']),
        ]);

        $kesalahan = $this->kesalahan($hasil);

        $this->assertContains('Baris 2: NIK 3215010101200001 sudah dipakai murid Pemilik Lama.', $kesalahan);
        $this->assertContains('Baris 2: NISN 1234567890 sudah dipakai murid Pemilik Lama.', $kesalahan);
        $this->assertContains('Baris 2: NIS N-1 sudah dipakai murid Pemilik Lama.', $kesalahan);
        $this->assertContains('Baris 4: NIK 3215010101200009 sama dengan baris 3.', $kesalahan);
        $this->assertContains('Baris 4: NISN 1111111111 sama dengan baris 3.', $kesalahan);
        $this->assertContains('Baris 4: NIS N-9 sama dengan baris 3.', $kesalahan);
        $this->assertSame([], $hasil['baris'][1]['kesalahan']);
    }

    public function test_wilayah_cocok_mengisi_kode_dan_kode_pos_dengan_atau_tanpa_awalan(): void
    {
        $hasil = $this->periksa([
            $this->barisImpor(['alamat_jalan' => 'Jl. A', 'desa_nama' => 'sukamaju', 'kecamatan_nama' => 'Kec. Cibitung', 'kabupaten_nama' => 'Kab. Bekasi']),
            $this->barisImpor(['nama_lengkap' => 'Kode Pos Sendiri', 'desa_nama' => 'Jatibening', 'kode_pos' => '99999']),
        ]);

        $this->assertSame([], $this->peringatanWilayah($hasil));
        $this->assertSame(self::DESA_SUKAMAJU, $hasil['baris'][0]['isian']['kode_wilayah']);
        $this->assertSame('17520', $hasil['baris'][0]['isian']['kode_pos']);
        $this->assertSame(self::DESA_JATIBENING, $hasil['baris'][1]['isian']['kode_wilayah']);
        $this->assertSame('99999', $hasil['baris'][1]['isian']['kode_pos']);
    }

    public function test_wilayah_tidak_cocok_atau_salah_induk_menjadi_peringatan_bukan_kesalahan(): void
    {
        $hasil = $this->periksa([
            $this->barisImpor(['desa_nama' => 'Tidak Ada']),
            $this->barisImpor(['nama_lengkap' => 'Salah Kecamatan', 'desa_nama' => 'Sukamaju', 'kecamatan_nama' => 'Pondok Gede']),
            $this->barisImpor(['nama_lengkap' => 'Kota Bukan Kabupaten', 'desa_nama' => 'Sukamaju', 'kabupaten_nama' => 'Kota Bekasi']),
            $this->barisImpor(['nama_lengkap' => 'Tanpa Desa', 'kecamatan_nama' => 'Cibitung']),
        ]);

        $this->assertSame(0, $hasil['jumlah_kesalahan']);
        $this->assertCount(4, $this->peringatanWilayah($hasil));
        $this->assertStringContainsString('Baris 2: Desa/Kelurahan "Tidak Ada" tidak ditemukan di data wilayah, wilayah alamat dikosongkan.', $hasil['baris'][0]['peringatan'][0]);

        foreach ($hasil['baris'] as $baris) {
            $this->assertNull($baris['isian']['kode_wilayah']);
        }
    }

    public function test_desa_yang_cocok_dengan_dua_wilayah_menjadi_peringatan(): void
    {
        $this->tulisUlangWilayahKembar();

        $hasil = $this->periksa([
            $this->barisImpor(['desa_nama' => 'Sukamaju']),
            $this->barisImpor(['nama_lengkap' => 'Jelas', 'desa_nama' => 'Sukamaju', 'kecamatan_nama' => 'Pondok Gede']),
        ]);

        $this->assertStringContainsString('cocok dengan lebih dari satu wilayah', $hasil['baris'][0]['peringatan'][0]);
        $this->assertNull($hasil['baris'][0]['isian']['kode_wilayah']);
        $this->assertSame([], $this->peringatanWilayah(['baris' => [$hasil['baris'][1]]]));
        $this->assertSame('32.75.01.1002', $hasil['baris'][1]['isian']['kode_wilayah']);
    }

    /** Menambah desa Sukamaju kedua di kecamatan Pondok Gede. */
    private function tulisUlangWilayahKembar(): void
    {
        Wilayah::query()->create(['kode' => '32.75.01.1002', 'kode_induk' => '32.75.01', 'nama' => 'Sukamaju', 'tingkat' => 'desa', 'kode_pos' => '17413', 'aktif' => true]);
    }

    public function test_email_wali_kosong_menjadi_peringatan_dan_tidak_membuat_akun(): void
    {
        $hasil = $this->periksa([$this->barisImpor(['wali_nama' => 'Ahmad'])]);

        $this->assertSame(0, $hasil['jumlah_kesalahan']);
        $this->assertSame(['Baris 2: Email akun wali kosong, akun wali tidak dibuat.'], $hasil['baris'][0]['peringatan']);
        $this->assertNull($hasil['baris'][0]['wali']);
    }

    public function test_akun_wali_beremail_tanpa_nama_menjadi_kesalahan(): void
    {
        $hasil = $this->periksa([$this->barisImpor(['wali_email' => 'a@contoh.id'])]);

        $this->assertContains('Baris 2: Nama akun wali wajib diisi jika email akun wali diisi.', $this->kesalahan($hasil));
    }

    public function test_email_yang_sudah_dipakai_akun_wali_menjadi_catatan_dan_akun_staf_atau_nonaktif_manual_ditolak(): void
    {
        Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Ibu Siti', 'email' => 'siti@contoh.id']);
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['email' => 'guru@contoh.id']);
        $dibekukan = Akun::factory()->berperan(PeranBawaan::Wali)->create(['email' => 'beku@contoh.id', 'status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_MANUAL]);

        $hasil = $this->periksa([
            $this->barisImpor(['wali_email' => 'SITI@contoh.id', 'wali_nama' => 'Siti']),
            $this->barisImpor(['nama_lengkap' => 'B', 'wali_email' => $guru->email, 'wali_nama' => 'Guru']),
            $this->barisImpor(['nama_lengkap' => 'C', 'wali_email' => $dibekukan->email, 'wali_nama' => 'Beku']),
        ]);

        $this->assertSame(['Baris 2: Email akun wali siti@contoh.id sudah dipakai akun Ibu Siti, murid ditautkan ke akun itu.'], $hasil['baris'][0]['peringatan']);
        $this->assertSame([], $hasil['baris'][0]['kesalahan']);
        $this->assertStringContainsString('juga berperan sebagai staf', $hasil['baris'][1]['kesalahan'][0]);
        $this->assertStringContainsString('dinonaktifkan oleh sekolah', $hasil['baris'][2]['kesalahan'][0]);
    }

    public function test_pemeriksaan_tidak_menyimpan_apa_pun(): void
    {
        $this->operator();
        $murid = Murid::query()->count();
        $akun = Akun::query()->count();
        $log = LogAktivitas::query()->count();

        $this->periksa([$this->barisImpor(['wali_email' => 'baru@contoh.id', 'wali_nama' => 'Baru'])]);

        $this->assertSame($murid, Murid::query()->count());
        $this->assertSame($akun, Akun::query()->count());
        $this->assertSame($log, LogAktivitas::query()->count());
    }

    public function test_hanya_pemegang_izin_impor_boleh_memeriksa_dan_menyimpan(): void
    {
        $baris = $this->baca([$this->barisImpor()]);

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            foreach ([PeriksaImporMurid::class, ImporMurid::class] as $kelas) {
                try {
                    app($kelas)->handle($akun, $this->tahun, $baris);
                    $this->fail("{$peran->value} seharusnya ditolak di {$kelas}.");
                } catch (AuthorizationException) {
                    $this->assertSame(0, Murid::query()->count());
                }
            }
        }

        foreach ([PeranBawaan::Operator, PeranBawaan::Admin] as $peran) {
            $hasil = app(PeriksaImporMurid::class)->handle(Akun::factory()->berperan($peran)->create(), $this->tahun, $baris);
            $this->assertSame(0, $hasil['jumlah_kesalahan']);
        }
    }

    public function test_simpan_membuat_murid_aktif_berpenempatan_dengan_log_berkode_kelompok_sama(): void
    {
        $operator = $this->operator();

        $hasil = app(ImporMurid::class)->handle($operator, $this->tahun, $this->baca([
            $this->barisImpor(['nik' => '3215010101200001', 'tanggal_aktif' => '10/07/2026', 'desa_nama' => 'Sukamaju']),
            $this->barisImpor(['nama_lengkap' => 'Bima', 'jenis_kelamin' => 'Laki-laki', 'kelas' => 'B1']),
        ]));

        $this->assertSame(2, $hasil['murid']);
        $this->assertSame(2, Murid::query()->count());

        $aisyah = Murid::query()->where('nama_lengkap', 'Aisyah Putri')->sole();
        $this->assertSame(StatusMurid::Aktif, $aisyah->status);
        $this->assertSame('2026-07-10', $aisyah->tanggal_aktif->toDateString());
        $this->assertSame(self::DESA_SUKAMAJU, $aisyah->kode_wilayah);
        $this->assertSame('17520', $aisyah->kode_pos);

        $bima = Murid::query()->where('nama_lengkap', 'Bima')->sole();
        $this->assertSame(now()->toDateString(), $bima->tanggal_aktif->toDateString());

        $penempatan = $aisyah->penempatan()->sole();
        $this->assertSame($this->kelasA1->id, $penempatan->kelas_id);
        $this->assertSame('2026-07-12', $penempatan->tanggal_mulai->toDateString());
        $this->assertSame('B1', $bima->penempatan()->sole()->kelas->nama);

        // Semua log impor berkode kelompok sama: 2 tambah murid, 2 penempatan, dan 1 ringkasan.
        $log = LogAktivitas::query()->where('kode_kelompok', $hasil['kode_kelompok'])->get();
        $this->assertCount(5, $log);
        $this->assertSame(1, $log->where('aksi', 'murid.impor')->count());
        $this->assertSame(2, $log->where('aksi', 'murid.tempatkan')->count());
        $this->assertSame(0, LogAktivitas::query()->whereNull('kode_kelompok')->whereIn('aksi', ['murid.impor', 'murid.tempatkan'])->count());
        $this->assertSame($operator->id, $log->first()->akun_id);
    }

    public function test_satu_kesalahan_membuat_tidak_ada_yang_tersimpan(): void
    {
        $this->expectException(ValidationException::class);

        try {
            app(ImporMurid::class)->handle($this->operator(), $this->tahun, $this->baca([
                $this->barisImpor(['wali_email' => 'baru@contoh.id', 'wali_nama' => 'Baru']),
                $this->barisImpor(['nama_lengkap' => 'Salah', 'nik' => '123']),
            ]));
        } finally {
            $this->assertSame(0, Murid::query()->count());
            $this->assertSame(0, Akun::query()->where('email', 'baru@contoh.id')->count());
            $this->assertSame(0, LogAktivitas::query()->where('aksi', 'murid.impor')->count());
        }
    }

    public function test_pesan_kesalahan_saat_simpan_memuat_nomor_baris(): void
    {
        try {
            app(ImporMurid::class)->handle($this->operator(), $this->tahun, $this->baca([$this->barisImpor(['nik' => '123'])]));
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['Baris 2: NIK harus 16 angka.'], $e->errors()['impor']);
        }
    }

    public function test_kegagalan_di_tengah_transaksi_membatalkan_semuanya_termasuk_akun_wali_dan_log(): void
    {
        $this->app->bind(TempatkanMurid::class, fn () => new class(app(CatatLog::class)) extends TempatkanMurid
        {
            private int $panggilan = 0;

            public function handle(Akun $pelaku, Murid $murid, Kelas $kelas, CarbonInterface $tanggal, ?string $kodeKelompok = null): PenempatanKelas
            {
                if (++$this->panggilan === 2) {
                    throw new RuntimeException('gagal di baris kedua');
                }

                return parent::handle($pelaku, $murid, $kelas, $tanggal, $kodeKelompok);
            }
        });

        try {
            app(ImporMurid::class)->handle($this->operator(), $this->tahun, $this->baca([
                $this->barisImpor(['wali_email' => 'pertama@contoh.id', 'wali_nama' => 'Pertama']),
                $this->barisImpor(['nama_lengkap' => 'Kedua']),
            ]));
            $this->fail('Seharusnya gagal.');
        } catch (RuntimeException) {
        }

        $this->assertSame(0, Murid::query()->count());
        $this->assertSame(0, Akun::query()->where('email', 'pertama@contoh.id')->count());
        $this->assertSame(0, PenempatanKelas::query()->count());
        $this->assertSame(0, LogAktivitas::query()->whereIn('aksi', ['murid.impor', 'murid.tambah', 'murid.tempatkan', 'wali.tautkan'])->count());
    }

    public function test_satu_email_menjadi_satu_akun_yang_tertaut_ke_semua_anaknya_tanpa_email_terkirim(): void
    {
        Notification::fake();
        $adaWali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Ibu Lama', 'email' => 'lama@contoh.id']);

        $hasil = app(ImporMurid::class)->handle($this->operator(), $this->tahun, $this->baca([
            $this->barisImpor(['nama_lengkap' => 'Kakak', 'wali_email' => 'Ayah@Contoh.id', 'wali_nama' => 'Ayah']),
            $this->barisImpor(['nama_lengkap' => 'Adik', 'wali_email' => 'ayah@contoh.id', 'wali_nama' => 'Ayah Lagi']),
            $this->barisImpor(['nama_lengkap' => 'Sepupu', 'wali_email' => 'lama@contoh.id', 'wali_nama' => 'Nama Lain']),
            $this->barisImpor(['nama_lengkap' => 'Tanpa Wali']),
        ]));

        $this->assertSame(4, $hasil['murid']);
        $this->assertSame(1, $hasil['akun_baru']);
        $this->assertSame(1, $hasil['akun_ada']);

        $ayah = Akun::query()->where('email', 'ayah@contoh.id')->sole();
        $this->assertSame('Ayah', $ayah->nama);
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $ayah->status);
        $this->assertTrue($ayah->adalahWali());
        $this->assertEqualsCanonicalizing(['Kakak', 'Adik'], $ayah->anak->pluck('nama_lengkap')->all());

        $this->assertSame(['Sepupu'], $adaWali->fresh()->anak->pluck('nama_lengkap')->all());
        $this->assertSame('Ibu Lama', $adaWali->fresh()->nama);
        $this->assertSame(0, Murid::query()->where('nama_lengkap', 'Tanpa Wali')->first()->wali()->count());
        $this->assertSame(2, Akun::query()->whereHas('anak')->count());

        Notification::assertNothingSent();
        $this->assertSame(3, LogAktivitas::query()->where('kode_kelompok', $hasil['kode_kelompok'])->where('aksi', 'wali.tautkan')->count());
        $this->assertSame(1, LogAktivitas::query()->where('kode_kelompok', $hasil['kode_kelompok'])->where('subjek_tipe', 'akun')->where('aksi', 'tambah')->count());
    }

    public function test_tahun_ajaran_selesai_ditolak(): void
    {
        $this->tahun->update(['status' => StatusTahunAjaran::Selesai]);

        $this->expectException(ValidationException::class);
        $this->expectExceptionMessage('sudah Selesai');
        app(ImporMurid::class)->handle($this->operator(), $this->tahun->fresh(), $this->baca([$this->barisImpor()]));
    }

    public function test_data_yang_berubah_sejak_pratinjau_tertangkap_saat_simpan(): void
    {
        $baris = $this->baca([$this->barisImpor(['nik' => '3215010101200001'])]);
        $operator = $this->operator();

        $this->assertSame(0, app(PeriksaImporMurid::class)->handle($operator, $this->tahun, $baris)['jumlah_kesalahan']);

        $this->buatMurid(['nama_lengkap' => 'Pendahulu', 'nik' => '3215010101200001']);

        try {
            app(ImporMurid::class)->handle($operator, $this->tahun, $baris);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame(['Baris 2: NIK 3215010101200001 sudah dipakai murid Pendahulu.'], $e->errors()['impor']);
        }

        $this->assertSame(1, Murid::query()->count());
    }

    public function test_template_tidak_punya_kolom_nomor_hp_wali_dan_judul_akun_wali_baru(): void
    {
        $judul = array_column(KolomImporMurid::semua(), 'judul');

        $this->assertContains('Nama Akun Wali', $judul);
        $this->assertContains('Email Akun Wali', $judul);
        $this->assertNotContains('Nomor HP Wali', $judul);
        $this->assertNotContains('Nama Wali', $judul);
        $this->assertNotContains('Email Wali', $judul);

        // Akun wali dibuat tanpa nomor HP: nomornya dibaca dari Nomor HP Ayah atau Ibu.
        $hasil = $this->periksa([$this->barisImpor(['wali_email' => 'baru@contoh.id', 'wali_nama' => 'Baru'])]);

        $this->assertSame([], $hasil['baris'][0]['kesalahan']);
        $this->assertSame(['nama' => 'Baru', 'email' => 'baru@contoh.id'], $hasil['baris'][0]['wali']);
    }
}
