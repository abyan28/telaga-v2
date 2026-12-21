<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Sistem\KunciPengaturan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Sistem\Pengaturan as HalamanPengaturan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Pengaturan as BarisPengaturan;
use App\Support\Pengaturan;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataPengaturanUji;
use Tests\Support\DataWilayahUji;
use Tests\TestCase;

/**
 * Pengaturan sistem: bawaan, cache, isian, izin, log, dan halaman Pengaturan (spec 1.4).
 */
class PengaturanTest extends TestCase
{
    use DataPengaturanUji;
    use DataWilayahUji;
    use RefreshDatabase;

    private function admin(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Admin)->create();
    }

    private function pembaca(): Pengaturan
    {
        return app(Pengaturan::class);
    }

    public function test_nilai_bawaan_dipakai_jika_belum_diisi(): void
    {
        $this->assertSame('TELAGA', $this->pembaca()->namaAplikasi());
        $this->assertSame('', $this->pembaca()->namaSekolah());
        $this->assertSame(['senin', 'selasa', 'rabu', 'kamis', 'jumat'], $this->pembaca()->ambil(KunciPengaturan::HariSekolah));
        $this->assertNull($this->pembaca()->ambil(KunciPengaturan::Nsm));
        $this->assertNull($this->pembaca()->urlLogo());
    }

    public function test_setiap_kunci_punya_label_dan_aturan(): void
    {
        foreach (KunciPengaturan::cases() as $kunci) {
            $this->assertNotSame('', $kunci->label());
            $this->assertArrayHasKey('', $kunci->aturan(), $kunci->value);
        }

        $this->assertCount(63, KunciPengaturan::cases());
    }

    public function test_nilai_tersimpan_menggantikan_bawaan_dan_kosong_kembali_ke_bawaan(): void
    {
        $admin = $this->admin();

        app(SimpanPengaturan::class)->handle($admin, ['nama_aplikasi' => '  Telaga Kita  ', 'nama_sekolah' => 'RA Al Kautsar', 'persen_syarat_aktif' => '40']);

        $this->assertSame('Telaga Kita', $this->pembaca()->namaAplikasi());
        $this->assertSame('RA Al Kautsar', $this->pembaca()->namaSekolah());
        $this->assertSame(40, $this->pembaca()->ambil(KunciPengaturan::PersenSyaratAktif));

        app(SimpanPengaturan::class)->handle($admin, ['nama_aplikasi' => '   ', 'persen_syarat_aktif' => null]);

        $this->assertSame('TELAGA', $this->pembaca()->namaAplikasi());
        $this->assertSame(30, $this->pembaca()->ambil(KunciPengaturan::PersenSyaratAktif));
        $this->assertNull($this->pembaca()->tersimpan(KunciPengaturan::NamaAplikasi));
    }

    public function test_pembacaan_kedua_memakai_cache_dan_penyimpanan_menghapusnya(): void
    {
        BarisPengaturan::create(['kunci' => 'nama_sekolah', 'nilai' => 'Lama']);

        $this->assertSame('Lama', $this->pembaca()->namaSekolah());

        // Pembaca baru (permintaan lain) membaca dari cache tanpa query.
        DB::enableQueryLog();
        $this->assertSame('Lama', (new Pengaturan)->namaSekolah());
        $this->assertSame([], DB::getQueryLog());
        DB::disableQueryLog();

        app(SimpanPengaturan::class)->handle($this->admin(), ['nama_sekolah' => 'Baru']);

        $this->assertSame('Baru', (new Pengaturan)->namaSekolah());
        $this->assertSame('Baru', $this->pembaca()->namaSekolah());
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'kunci tidak dikenal' => [['tidak_ada' => 'x'], 'pengaturan'],
            'nama aplikasi kepanjangan' => [['nama_aplikasi' => str_repeat('a', 51)], 'nama_aplikasi'],
            'persen di atas 100' => [['persen_syarat_aktif' => 101], 'persen_syarat_aktif'],
            'persen minus' => [['persen_potongan_pengunduran_diri' => -1], 'persen_potongan_pengunduran_diri'],
            'tanggal SPP 29' => [['tanggal_buat_spp' => 29], 'tanggal_buat_spp'],
            'tanggal SPP 0' => [['tanggal_buat_spp' => 0], 'tanggal_buat_spp'],
            'bulan 13' => [['bulan_pembagian_tabungan' => 13], 'bulan_pembagian_tabungan'],
            'email kontak salah' => [['kontak_email' => 'bukan-email'], 'kontak_email'],
            'NPSN bukan 8 digit' => [['npsn' => '1234'], 'npsn'],
            'tahun berdiri sebelum 1900' => [['tahun_berdiri' => 1800], 'tahun_berdiri'],
            'tahun berdiri di masa depan' => [['tahun_berdiri' => 2999], 'tahun_berdiri'],
            'akta terlalu panjang' => [['akta_notaris' => str_repeat('a', 256)], 'akta_notaris'],
            'NSM bukan angka' => [['nsm' => 'abc'], 'nsm'],
            'NSM kurang dari 12 digit' => [['nsm' => '1012321'], 'nsm'],
            'NSM lebih dari 12 digit' => [['nsm' => '1012332150027'], 'nsm'],
            'jabatan penanda tangan terlalu panjang' => [['jabatan_penanda_surat' => str_repeat('a', 101)], 'jabatan_penanda_surat'],
            'WhatsApp berisi huruf' => [['kontak_whatsapp' => 'abc123'], 'kontak_whatsapp'],
            'WhatsApp bertanda baca' => [['kontak_whatsapp' => '0812-3456-7890'], 'kontak_whatsapp'],
            'WhatsApp terlalu pendek' => [['kontak_whatsapp' => '0812345'], 'kontak_whatsapp'],
            'batas pindahan pada tanggal yang tidak ada' => [['batas_pindahan_kelompok_b' => ['hari' => 31, 'bulan' => 2]], 'batas_pindahan_kelompok_b.hari'],
            'hari sekolah tidak dikenal' => [['hari_sekolah' => ['senin', 'bukanhari']], 'hari_sekolah.1'],
            'format nomor surat tanpa urut' => [['format_nomor_surat' => 'tanpa-penanda'], 'format_nomor_surat'],
            'karya anak lebih dari 4' => [['situs_karya_anak' => ['a', 'b', 'c', 'd', 'e']], 'situs_karya_anak'],
            'titik peta di luar bumi' => [['titik_peta' => ['lintang' => 100, 'bujur' => 0]], 'titik_peta.lintang'],
            'jam kerja salah format' => [['jam_kerja' => ['senin' => ['masuk' => '7', 'pulang' => '12:00']]], 'jam_kerja.senin.masuk'],
        ];
    }

    /**
     * @param  array<string, mixed>  $nilai
     */
    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak_dan_tidak_disimpan(array $nilai, string $kolom): void
    {
        try {
            app(SimpanPengaturan::class)->handle($this->admin(), $nilai);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kolom, $e->errors());
        }

        $this->assertSame(0, BarisPengaturan::count());
        $this->assertSame(0, LogAktivitas::count());
    }

    public function test_isian_sah_untuk_nilai_berstruktur_diterima(): void
    {
        app(SimpanPengaturan::class)->handle($this->admin(), [
            'hari_sekolah' => ['senin', 'selasa'],
            'batas_pindahan_kelompok_b' => ['hari' => 7, 'bulan' => 9],
            'titik_peta' => ['lintang' => -8.65, 'bujur' => 115.21],
            'situs_fakta' => [['nilai' => '2002', 'keterangan' => 'mendidik anak usia dini sejak']],
            'format_nomor_surat' => '{urut}/RA/{kode}/{bulan}/{tahun}',
            'kontak_whatsapp' => '08123456789',
        ]);

        $this->assertSame(['senin', 'selasa'], $this->pembaca()->ambil(KunciPengaturan::HariSekolah));
        $this->assertSame(-8.65, $this->pembaca()->ambil(KunciPengaturan::TitikPeta)['lintang']);
    }

    public function test_identitas_sekolah_tambahan_tersimpan_dan_terbaca(): void
    {
        $this->isiIdentitas();
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->fillForm([
                'nama_aplikasi' => 'TELAGA',
                'nama_yayasan' => 'Yayasan Al Kautsar',
                'akta_notaris' => 'No. 12, 3 Maret 2002',
                'akreditasi' => 'B, SK 123, berlaku sampai 2028',
                'sk_izin_operasional' => 'No. 45, 1 Januari 2003',
                'tahun_berdiri' => 2002,
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame('Yayasan Al Kautsar', $this->pembaca()->ambil(KunciPengaturan::NamaYayasan));
        $this->assertSame('No. 12, 3 Maret 2002', $this->pembaca()->ambil(KunciPengaturan::AktaNotaris));
        $this->assertSame('B, SK 123, berlaku sampai 2028', $this->pembaca()->ambil(KunciPengaturan::Akreditasi));
        $this->assertSame('No. 45, 1 Januari 2003', $this->pembaca()->ambil(KunciPengaturan::SkIzinOperasional));
        $this->assertSame(2002, (int) $this->pembaca()->ambil(KunciPengaturan::TahunBerdiri));
        $this->assertTrue(LogAktivitas::where('keterangan', 'mengubah pengaturan nama yayasan')->exists());
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function peranTanpaIzin(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('peranTanpaIzin')]
    public function test_peran_selain_admin_ditolak_menyimpan(PeranBawaan $peran): void
    {
        $akun = Akun::factory()->berperan($peran)->create();

        try {
            app(SimpanPengaturan::class)->handle($akun, ['nama_sekolah' => 'Diubah']);
            $this->fail('Seharusnya ditolak.');
        } catch (AuthorizationException) {
            $this->assertSame(0, BarisPengaturan::count());
        }
    }

    public function test_perubahan_dicatat_per_kunci_dengan_nilai_lama_dan_baru_dan_tanpa_perubahan_tidak(): void
    {
        $admin = $this->admin();

        app(SimpanPengaturan::class)->handle($admin, ['nama_sekolah' => 'RA Lama', 'kota' => 'Denpasar']);
        $jumlah = LogAktivitas::count();
        $this->assertSame(2, $jumlah);

        app(SimpanPengaturan::class)->handle($admin, ['nama_sekolah' => 'RA Lama', 'kota' => 'Denpasar']);
        $this->assertSame($jumlah, LogAktivitas::count());

        app(SimpanPengaturan::class)->handle($admin, ['nama_sekolah' => 'RA Baru']);
        $log = LogAktivitas::query()->latest('id')->firstOrFail();

        $this->assertSame('ubah', $log->aksi);
        $this->assertSame('pengaturan', $log->subjek_tipe);
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertSame(['nama_sekolah' => 'RA Lama'], $log->nilai_lama);
        $this->assertSame(['nama_sekolah' => 'RA Baru'], $log->nilai_baru);
        $this->assertStringContainsString('nama sekolah', $log->keterangan);

        // Dua perubahan dalam satu penyimpanan memakai kode kelompok yang sama.
        $pertama = LogAktivitas::query()->oldest('id')->get();
        $this->assertNotNull($pertama[0]->kode_kelompok);
        $this->assertSame($pertama[0]->kode_kelompok, $pertama[1]->kode_kelompok);
    }

    public function test_logo_lama_dihapus_dari_disk_setelah_diganti(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('logo/lama.png', 'x');
        Storage::disk('public')->put('logo/baru.png', 'y');
        $admin = $this->admin();

        app(SimpanPengaturan::class)->handle($admin, ['logo' => 'logo/lama.png']);
        $this->assertStringContainsString('logo/lama.png', (string) $this->pembaca()->urlLogo());

        app(SimpanPengaturan::class)->handle($admin, ['logo' => 'logo/baru.png']);

        Storage::disk('public')->assertMissing('logo/lama.png');
        Storage::disk('public')->assertExists('logo/baru.png');
    }

    public function test_logo_lama_tetap_ada_jika_penyimpanan_ditolak(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('logo/lama.png', 'x');
        $admin = $this->admin();
        app(SimpanPengaturan::class)->handle($admin, ['logo' => 'logo/lama.png']);

        try {
            app(SimpanPengaturan::class)->handle($admin, ['logo' => 'logo/baru.png', 'persen_syarat_aktif' => 500]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            Storage::disk('public')->assertExists('logo/lama.png');
        }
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
        ];
    }

    #[DataProvider('peranDanAkses')]
    public function test_halaman_hanya_untuk_pemegang_izin(PeranBawaan $peran, bool $boleh): void
    {
        $this->actingAs(Akun::factory()->berperan($peran)->create());

        $respons = $this->get('/staf/pengaturan');

        $boleh ? $respons->assertOk()->assertSee('Identitas Aplikasi dan Sekolah') : $respons->assertForbidden();
    }

    public function test_halaman_menyimpan_identitas_dan_logo(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->assertSchemaStateSet(['nama_aplikasi' => 'TELAGA', 'nama_sekolah' => null])
            ->fillForm([
                'nama_aplikasi' => 'Telaga Kita',
                'nama_sekolah' => 'RA Al Kautsar',
                'npsn' => '12345678',
                'nsm' => '101232150027',
                'kota' => 'Karawang',
                'alamat' => 'Jalan Melati 1',
                'kontak_email' => 'info@contoh.test',
                'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame('Telaga Kita', (new Pengaturan)->namaAplikasi());
        $this->assertSame('RA Al Kautsar', (new Pengaturan)->namaSekolah());
        $this->assertNotNull((new Pengaturan)->urlLogo());
        $this->assertCount(1, Storage::disk('public')->files('logo'));
    }

    public function test_halaman_menyimpan_aturan_yang_menurut_dokumen_diatur_di_pengaturan(): void
    {
        $this->isiIdentitas();
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->fillForm([
                'batas_bayar_biaya_pendaftaran' => '14',
                'persen_syarat_aktif' => '40',
                'persen_potongan_pengunduran_diri' => '0',
                'batas_pindahan_kelompok_b' => ['hari' => '15', 'bulan' => 8],
                'bulan_pembagian_tabungan' => 6,
                'hari_sekolah' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'],
                'fase_rapor' => 'Pondasi',
                'refleksi_guru_bawaan' => 'Terus semangat belajar.',
                'batas_email_massal_harian' => '100',
            ])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $pembaca = new Pengaturan;

        $this->assertSame(14, $pembaca->ambil(KunciPengaturan::BatasBayarBiayaPendaftaran));
        $this->assertSame(40, $pembaca->ambil(KunciPengaturan::PersenSyaratAktif));
        $this->assertSame(0, $pembaca->ambil(KunciPengaturan::PersenPotonganPengunduranDiri));
        $this->assertEquals(['hari' => 15, 'bulan' => 8], $pembaca->ambil(KunciPengaturan::BatasPindahanKelompokB));
        $this->assertSame(6, $pembaca->ambil(KunciPengaturan::BulanPembagianTabungan));
        $this->assertSame(['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu'], $pembaca->ambil(KunciPengaturan::HariSekolah));
        $this->assertSame('Pondasi', $pembaca->ambil(KunciPengaturan::FaseRapor));
        $this->assertSame('Terus semangat belajar.', $pembaca->ambil(KunciPengaturan::RefleksiGuruBawaan));
        $this->assertSame(100, $pembaca->ambil(KunciPengaturan::BatasEmailMassalHarian));
    }

    public function test_bulan_batas_pindahan_tidak_tampak_terisi_dan_aturan_berpasangan_dijelaskan(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->assertSee('Pilih bulan')
            ->assertSee('Isi tanggal dan bulan sekaligus, atau kosongkan keduanya.')
            ->fillForm(['batas_pindahan_kelompok_b' => ['hari' => '15', 'bulan' => null]])
            ->call('simpan')
            ->assertHasFormErrors();
    }

    public function test_menyimpan_tanpa_mengisi_aturan_membiarkan_nilai_bawaan(): void
    {
        $this->isiIdentitas();
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->assertSchemaStateSet(['hari_sekolah' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat']])
            ->call('simpan')
            ->assertHasNoFormErrors();

        // Selain identitas yang sudah diisi, hanya nama aplikasi (selalu terisi di form) yang boleh tersimpan.
        $this->assertEqualsCanonicalizing(['nama_aplikasi', 'nama_sekolah', 'nsm', 'npsn', 'alamat', 'kota'], BarisPengaturan::query()->whereNotNull('nilai')->pluck('kunci')->all());
    }

    public function test_identitas_sekolah_tidak_dapat_dikosongkan(): void
    {
        $this->isiIdentitas();

        foreach (['nama_sekolah', 'alamat', 'kota'] as $kunci) {
            try {
                app(SimpanPengaturan::class)->handle($this->admin(), [$kunci => '  ']);
                $this->fail("{$kunci} dapat dikosongkan.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kunci, $e->errors());
            }
        }
    }

    public function test_halaman_menolak_isian_yang_salah(): void
    {
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->fillForm(['nama_aplikasi' => ''])
            ->call('simpan')
            ->assertHasErrors(['data.nama_aplikasi' => 'required']);

        $this->assertSame(0, BarisPengaturan::count());
    }

    public function test_logo_selain_png_dan_jpg_atau_lebih_dari_1mb_ditolak(): void
    {
        Storage::fake('public');
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->fillForm(['logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')])
            ->call('simpan')
            ->assertHasErrors();

        Livewire::test(HalamanPengaturan::class)
            ->fillForm(['logo' => UploadedFile::fake()->image('besar.png')->size(2048)])
            ->call('simpan')
            ->assertHasErrors();

        $this->assertSame(0, BarisPengaturan::count());
    }

    public function test_server_menolak_npsn_yang_salah_lewat_halaman(): void
    {
        $this->actingAs($this->admin());

        // Peramban sudah menahan isian ini lewat pola. Server tetap memeriksa ulang di SimpanPengaturan.
        Livewire::test(HalamanPengaturan::class)
            ->fillForm(['npsn' => '12'])
            ->call('simpan');

        $this->assertSame(0, BarisPengaturan::count());
    }

    public function test_identitas_tampil_di_halaman_login_dan_panel(): void
    {
        app(SimpanPengaturan::class)->handle($this->admin(), ['nama_aplikasi' => 'Telaga Kita', 'nama_sekolah' => 'RA Al Kautsar']);

        $this->get('/login')->assertOk()->assertSee('Telaga Kita');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Admin)->create())
            ->get('/staf')->assertOk()->assertSee('Telaga Kita');
    }

    public function test_wilayah_sekolah_tersimpan_dan_tampil_dengan_nama_lengkap(): void
    {
        $this->isiIdentitas();
        $this->muatWilayahUji();
        $this->actingAs($this->admin());

        Livewire::test(HalamanPengaturan::class)
            ->assertSchemaStateSet(['kode_wilayah_sekolah' => null])
            ->fillForm(['kode_wilayah_sekolah' => '32.16'])
            ->call('simpan')
            ->assertHasNoErrors();

        $this->assertSame('32.16', $this->pembaca()->ambil(KunciPengaturan::KodeWilayahSekolah));

        Livewire::test(HalamanPengaturan::class)
            ->assertSchemaStateSet(['kode_wilayah_sekolah' => '32.16'])
            ->assertSee('Kab. Bekasi, Jawa Barat');
    }

    public function test_wilayah_sekolah_hanya_menerima_kabupaten_atau_kota_yang_ada(): void
    {
        $this->muatWilayahUji();
        $admin = $this->admin();

        foreach (['32', '32.16.10', self::DESA_SUKAMAJU, '99.99', 'bukan-kode'] as $salah) {
            try {
                app(SimpanPengaturan::class)->handle($admin, ['kode_wilayah_sekolah' => $salah]);
                $this->fail("Kode {$salah} seharusnya ditolak.");
            } catch (ValidationException) {
                $this->assertNull($this->pembaca()->tersimpan(KunciPengaturan::KodeWilayahSekolah));
            }
        }

        app(SimpanPengaturan::class)->handle($admin, ['kode_wilayah_sekolah' => '32.75']);
        $this->assertSame('32.75', $this->pembaca()->ambil(KunciPengaturan::KodeWilayahSekolah));

        app(SimpanPengaturan::class)->handle($admin, ['kode_wilayah_sekolah' => null]);
        $this->assertNull($this->pembaca()->ambil(KunciPengaturan::KodeWilayahSekolah));
    }

    public function test_penanda_tangan_dipilih_dari_akun_kepala_ra_di_halaman(): void
    {
        $this->isiIdentitas();
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        Livewire::actingAs($this->admin())->test(HalamanPengaturan::class)
            ->fillForm([KunciPengaturan::AkunPenandaTanganId->value => $guru->id])
            ->call('simpan')
            ->assertHasFormErrors([KunciPengaturan::AkunPenandaTanganId->value])
            ->fillForm([KunciPengaturan::AkunPenandaTanganId->value => $kepala->id])
            ->call('simpan')
            ->assertHasNoFormErrors();

        $this->assertSame($kepala->id, $this->pembaca()->ambil(KunciPengaturan::AkunPenandaTanganId));
    }

    public function test_nsm_dan_npsn_boleh_dikosongkan_selama_masih_diurus(): void
    {
        $this->isiIdentitas();

        app(SimpanPengaturan::class)->handle($this->admin(), ['nsm' => '', 'npsn' => '']);

        $this->assertSame(0, BarisPengaturan::query()->whereIn('kunci', ['nsm', 'npsn'])->whereNotNull('nilai')->count());
    }
}
