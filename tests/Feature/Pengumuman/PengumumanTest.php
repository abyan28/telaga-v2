<?php

namespace Tests\Feature\Pengumuman;

use App\Actions\Pengumuman\BacaPengumuman;
use App\Actions\Pengumuman\HapusPengumuman;
use App\Actions\Pengumuman\SimpanPengumuman;
use App\Actions\Pengumuman\TarikPengumuman;
use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Pengumuman\Pengumuman\Pages\ManagePengumuman;
use App\Livewire\Beranda\BerandaWali;
use App\Livewire\Pengumuman\DaftarPengumumanWali;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Pengumuman\PengumumanBaru;
use Carbon\Carbon;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Pengumuman: penentuan penerima, izin pembuat, terbit, tarik, hapus draf, lampiran, email, tanda dibaca, halaman staf,
 * dan portal wali (spec 6.5, alur 8). Waktu uji: Rabu 18/08/2027.
 */
class PengumumanTest extends TestCase
{
    use DataAkademikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use GambarUji;
    use RefreshDatabase;

    private Kelas $kelasA;

    private Kelas $kelasB;

    private Kelas $kelasKb;

    private Akun $operator;

    private Akun $kepalaRa;

    private Akun $waliKelasA;

    private Akun $waliAisyah;

    private Akun $waliCitra;

    /**
     * Menyiapkan tiga kelas, pegawai, dan dua wali murid (Aisyah di A1, Citra di B1).
     */
    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-08-18 09:00:00');
        Storage::fake('local');
        Notification::fake();
        $tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelasA = $this->buatKelas($tahun, 'A1');
        $this->kelasB = $this->buatKelas($tahun, 'A2');
        $this->kelasKb = $this->buatKelas($tahun, 'B1', 'B');
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->kepalaRa = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $this->waliKelasA = $this->buatGuru('Bu A');
        $this->buatPenugasan($this->kelasA, $this->waliKelasA, JenisPenugasan::WaliKelas, '2027-07-12');
        $this->waliAisyah = $this->waliDari('Aisyah', $this->kelasA);
        $this->waliCitra = $this->waliDari('Citra', $this->kelasKb);
    }

    /**
     * Mengembalikan waktu uji seperti semula.
     */
    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Membuat murid aktif di kelas beserta satu akun wali yang tertaut.
     */
    private function waliDari(string $nama, Kelas $kelas): Akun
    {
        $murid = $this->buatMurid(['nama_lengkap' => $nama]);
        $this->tempatkan($murid, $kelas, '2027-07-12');
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach($murid->id);

        return $wali;
    }

    /**
     * Isian pengumuman standar, dapat ditimpa.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge(['judul' => 'Libur Maulid', 'isi' => "Sekolah libur.\nSampai jumpa.", 'sasaran' => 'semua', 'sasaran_rincian' => [], 'kirim_email' => false], $ubah);
    }

    /**
     * Membuat draf.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function buat(?Akun $pembuat = null, array $ubah = []): Pengumuman
    {
        return app(SimpanPengumuman::class)->handle($pembuat ?? $this->operator, $this->isian($ubah));
    }

    /**
     * Membuat lalu menerbitkan.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function terbit(?Akun $pembuat = null, array $ubah = []): Pengumuman
    {
        $pembuat ??= $this->operator;

        return app(TerbitkanPengumuman::class)->handle($pembuat, $this->buat($pembuat, $ubah));
    }

    /**
     * Id akun penerima, terurut.
     *
     * @return list<int>
     */
    private function penerima(Pengumuman $pengumuman): array
    {
        return $pengumuman->penerima()->pluck('akun.id')->map(fn ($id): int => (int) $id)->sort()->values()->all();
    }

    /**
     * Waktu baca penerima (null jika belum dibaca).
     */
    private function waktuBaca(Pengumuman $pengumuman, Akun $akun): ?string
    {
        $waktu = DB::table('penerima_pengumuman')->where('pengumuman_id', $pengumuman->id)->where('akun_id', $akun->id)->value('dibaca_pada');

        return $waktu === null ? null : (string) $waktu;
    }

    public function test_pengumuman_baru_berstatus_draf(): void
    {
        $pengumuman = $this->buat();

        $this->assertSame(StatusPengumuman::Draf, $pengumuman->status);
        $this->assertNull($pengumuman->terbit_pada);
        $this->assertSame(0, $pengumuman->penerima()->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'pengumuman.simpan')->count());
    }

    public function test_sasaran_semua_mencakup_wali_murid_aktif_dan_calon_saja(): void
    {
        $calon = $this->buatMurid(['nama_lengkap' => 'Dina', 'status' => StatusMurid::Calon]);
        $waliCalon = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $waliCalon->anak()->attach($calon->id);
        $lulus = $this->buatMurid(['nama_lengkap' => 'Eko', 'status' => StatusMurid::Lulus]);
        $waliLulus = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $waliLulus->anak()->attach($lulus->id);

        $pengumuman = $this->terbit();

        $this->assertEqualsCanonicalizing([$this->waliAisyah->id, $this->waliCitra->id, $waliCalon->id], $this->penerima($pengumuman));
    }

    public function test_sasaran_kelas_dan_tingkat_hanya_murid_aktif_di_kelas_itu(): void
    {
        $perKelas = $this->terbit(null, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);
        $this->assertSame([$this->waliAisyah->id], $this->penerima($perKelas));

        $perTingkat = $this->terbit(null, ['judul' => 'Tingkat B', 'sasaran' => 'tingkat', 'sasaran_rincian' => [$this->kelasKb->tingkat_id]]);
        $this->assertSame([$this->waliCitra->id], $this->penerima($perTingkat));
    }

    public function test_wali_dengan_beberapa_anak_dalam_sasaran_hanya_tercatat_satu_kali(): void
    {
        $adik = $this->buatMurid(['nama_lengkap' => 'Adik']);
        $this->tempatkan($adik, $this->kelasA, '2027-07-12');
        $this->waliAisyah->anak()->attach($adik->id);

        $pengumuman = $this->terbit(null, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);

        $this->assertSame(1, $pengumuman->penerima()->count());
    }

    public function test_murid_yang_sudah_pindah_kelas_tidak_dihitung_di_kelas_lama(): void
    {
        $murid = Murid::query()->where('nama_lengkap', 'Aisyah')->firstOrFail();
        $murid->penempatan()->update(['tanggal_selesai' => '2027-08-10']);
        $this->tempatkan($murid, $this->kelasB, '2027-08-11');

        $b = $this->terbit(null, ['judul' => 'Untuk A2', 'sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasB->id]]);
        $this->assertSame([$this->waliAisyah->id], $this->penerima($b));

        // Kelas lama tidak punya penerima lagi, jadi tidak dapat diterbitkan.
        $this->expectException(ValidationException::class);
        $this->terbit(null, ['judul' => 'Untuk A1', 'sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);
    }

    public function test_sasaran_pendaftar_ppdb_mengecualikan_draf_ditolak_dan_dibatalkan(): void
    {
        $periode = $this->buatPeriode($this->kelasA->tahunAjaran);
        $akunDikirim = Akun::factory()->create();
        $akunDiterima = Akun::factory()->create();
        $this->buatPendaftaran($periode, StatusPendaftaran::Dikirim, akun: $akunDikirim);
        $this->buatPendaftaran($periode, StatusPendaftaran::Diterima, akun: $akunDiterima);
        foreach ([StatusPendaftaran::Draf, StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan] as $status) {
            $this->buatPendaftaran($periode, $status);
        }

        $pengumuman = $this->terbit(null, ['sasaran' => 'pendaftar_ppdb', 'sasaran_rincian' => [$periode->id]]);

        $this->assertEqualsCanonicalizing([$akunDikirim->id, $akunDiterima->id], $this->penerima($pengumuman));
    }

    public function test_terbit_tanpa_penerima_ditolak(): void
    {
        $draf = $this->buat(null, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasB->id]]);

        $this->expectException(ValidationException::class);
        app(TerbitkanPengumuman::class)->handle($this->operator, $draf);
    }

    public function test_penerima_dikunci_saat_terbit_dan_wali_baru_tidak_menerima(): void
    {
        $pengumuman = $this->terbit();
        $terlambat = $this->waliDari('Fajar', $this->kelasA);

        $this->assertNotContains($terlambat->id, $this->penerima($pengumuman));
        $this->assertSame(StatusPengumuman::Terbit, $pengumuman->status);
        $this->assertNotNull($pengumuman->terbit_pada);
    }

    public function test_sasaran_rincian_wajib_dan_harus_ada(): void
    {
        foreach ([['sasaran' => 'kelas', 'sasaran_rincian' => []], ['sasaran' => 'kelas', 'sasaran_rincian' => [9999]]] as $ubah) {
            try {
                $this->buat(null, $ubah);
                $this->fail('Sasaran tidak sah seharusnya ditolak');
            } catch (ValidationException) {
                $this->assertSame(0, Pengumuman::query()->count());
            }
        }
    }

    public function test_wali_kelas_hanya_boleh_mengirim_ke_kelasnya(): void
    {
        $this->buat($this->waliKelasA, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);

        foreach ([
            ['sasaran' => 'semua', 'sasaran_rincian' => []],
            ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasB->id]],
            ['sasaran' => 'tingkat', 'sasaran_rincian' => [$this->kelasA->tingkat_id]],
        ] as $ubah) {
            try {
                $this->buat($this->waliKelasA, $ubah);
                $this->fail('Seharusnya ditolak');
            } catch (ValidationException) {
                $this->assertSame(1, Pengumuman::query()->count());
            }
        }
    }

    public function test_guru_pendamping_dan_wali_murid_tidak_boleh_membuat(): void
    {
        $pendamping = $this->buatGuru('Bu Pendamping');
        $this->buatPenugasan($this->kelasA, $pendamping, JenisPenugasan::GuruPendamping, '2027-07-12');

        try {
            $this->buat($pendamping, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);
            $this->fail('Pendamping seharusnya ditolak');
        } catch (ValidationException) {
            $this->assertSame(0, Pengumuman::query()->count());
        }

        $this->expectException(AuthorizationException::class);
        $this->buat($this->waliAisyah);
    }

    public function test_hanya_pembuat_yang_mengubah_dan_menerbitkan(): void
    {
        $draf = $this->buat();

        try {
            app(TerbitkanPengumuman::class)->handle($this->kepalaRa, $draf);
            $this->fail('Bukan pembuat seharusnya ditolak');
        } catch (AuthorizationException) {
            $this->assertSame(StatusPengumuman::Draf, $draf->fresh()->status);
        }

        $this->expectException(AuthorizationException::class);
        app(SimpanPengumuman::class)->handle($this->kepalaRa, $this->isian(['judul' => 'Dibajak']), [], $draf);
    }

    public function test_mengubah_yang_terbit_memberi_tanda_diperbarui_dan_mengunci_sasaran(): void
    {
        $pengumuman = $this->terbit();

        $diubah = app(SimpanPengumuman::class)->handle($this->operator, $this->isian(['judul' => 'Libur Maulid (revisi)', 'sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]), [], $pengumuman);

        $this->assertSame('Libur Maulid (revisi)', $diubah->judul);
        $this->assertNotNull($diubah->diperbarui_pada);
        $this->assertSame('semua', $diubah->sasaran->value);
        $this->assertSame(2, $diubah->penerima()->count());
        Notification::assertSentTimes(PengumumanBaru::class, 2);
    }

    public function test_pengumuman_ditarik_tidak_dapat_diubah_atau_diterbitkan_lagi(): void
    {
        $pengumuman = $this->terbit();
        app(TarikPengumuman::class)->handle($this->operator, $pengumuman);

        try {
            app(SimpanPengumuman::class)->handle($this->operator, $this->isian(), [], $pengumuman);
            $this->fail('Diubah seharusnya ditolak');
        } catch (ValidationException) {
            $this->assertSame(StatusPengumuman::Ditarik, $pengumuman->fresh()->status);
        }

        $this->expectException(ValidationException::class);
        app(TerbitkanPengumuman::class)->handle($this->operator, $pengumuman);
    }

    public function test_kepala_ra_dapat_menarik_pengumuman_orang_lain_tetapi_operator_tidak(): void
    {
        $pengumuman = $this->terbit($this->waliKelasA, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);

        try {
            app(TarikPengumuman::class)->handle($this->operator, $pengumuman);
            $this->fail('Operator tidak berizin menarik milik orang lain');
        } catch (AuthorizationException) {
            $this->assertSame(StatusPengumuman::Terbit, $pengumuman->fresh()->status);
        }

        $ditarik = app(TarikPengumuman::class)->handle($this->kepalaRa, $pengumuman);

        $this->assertSame(StatusPengumuman::Ditarik, $ditarik->status);
        $this->assertSame($this->kepalaRa->id, $ditarik->ditarik_oleh_id);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'pengumuman.tarik')->count());
    }

    public function test_hanya_draf_yang_dapat_dihapus_beserta_lampirannya(): void
    {
        $draf = app(SimpanPengumuman::class)->handle($this->operator, $this->isian(), [UploadedFile::fake()->createWithContent('jadwal.jpg', $this->jpeg(400, 300))]);
        $lokasi = $draf->lampiran()->value('berkas');
        Storage::disk('local')->assertExists($lokasi);

        app(HapusPengumuman::class)->handle($this->operator, $draf);

        $this->assertDatabaseMissing('pengumuman', ['id' => $draf->id]);
        $this->assertDatabaseCount('lampiran_pengumuman', 0);
        Storage::disk('local')->assertMissing($lokasi);

        $terbit = $this->terbit();
        $this->expectException(ValidationException::class);
        app(HapusPengumuman::class)->handle($this->operator, $terbit);
    }

    public function test_lampiran_dibatasi_lima_berkas_dan_dapat_dibuang(): void
    {
        $berkas = fn (): UploadedFile => UploadedFile::fake()->createWithContent('a.jpg', $this->jpeg(300, 200));
        $pengumuman = app(SimpanPengumuman::class)->handle($this->operator, $this->isian(), [$berkas(), $berkas(), $berkas(), $berkas(), $berkas()]);
        $this->assertSame(5, $pengumuman->lampiran()->count());

        try {
            app(SimpanPengumuman::class)->handle($this->operator, $this->isian(), [$berkas()], $pengumuman);
            $this->fail('Lampiran keenam seharusnya ditolak');
        } catch (ValidationException) {
            $this->assertSame(5, $pengumuman->lampiran()->count());
        }

        $id = $pengumuman->lampiran()->value('id');
        $lokasi = $pengumuman->lampiran()->value('berkas');
        app(SimpanPengumuman::class)->handle($this->operator, $this->isian(), [], $pengumuman, [(int) $id]);

        $this->assertSame(4, $pengumuman->lampiran()->count());
        Storage::disk('local')->assertMissing($lokasi);
    }

    public function test_lampiran_privat_dibuka_penerima_dan_pembuat_saja(): void
    {
        $pengumuman = app(SimpanPengumuman::class)->handle($this->operator, $this->isian(), [UploadedFile::fake()->createWithContent('jadwal.jpg', $this->jpeg(400, 300))]);
        $slug = $pengumuman->lampiran()->value('slug');
        $url = route('berkas', ['jenis' => 'lampiran-pengumuman', 'id' => $slug]);

        $this->actingAs($this->operator)->get($url)->assertOk();
        $this->actingAs($this->waliAisyah)->get($url)->assertForbidden();

        app(TerbitkanPengumuman::class)->handle($this->operator, $pengumuman);
        $this->actingAs($this->waliAisyah)->get($url)->assertOk();
        $this->actingAs($this->kepalaRa)->get($url)->assertOk();

        $luar = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $this->actingAs($luar)->get($url)->assertForbidden();

        app(TarikPengumuman::class)->handle($this->operator, $pengumuman);
        $this->actingAs($this->waliAisyah)->get($url)->assertForbidden();
    }

    public function test_email_hanya_untuk_penerima_saat_terbit_dan_tidak_dikirim_ulang(): void
    {
        $luar = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $pengumuman = $this->terbit(null, ['kirim_email' => true]);

        $denganEmail = fn (PengumumanBaru $notifikasi, array $saluran): bool => $saluran === ['database', 'mail'];
        Notification::assertSentTo($this->waliAisyah, PengumumanBaru::class, $denganEmail);
        Notification::assertSentTo($this->waliCitra, PengumumanBaru::class, $denganEmail);
        Notification::assertNotSentTo($luar, PengumumanBaru::class);
        Notification::assertSentTimes(PengumumanBaru::class, 2);

        app(SimpanPengumuman::class)->handle($this->operator, $this->isian(['judul' => 'Revisi']), [], $pengumuman);
        Notification::assertSentTimes(PengumumanBaru::class, 2);
    }

    public function test_tanpa_email_hanya_notifikasi_di_lonceng_yang_dibuat(): void
    {
        $this->terbit();

        Notification::assertSentTimes(PengumumanBaru::class, 2);
        Notification::assertSentTo($this->waliAisyah, PengumumanBaru::class, fn (PengumumanBaru $notifikasi, array $saluran): bool => $saluran === ['database']);
    }

    public function test_dibaca_dicatat_sekali_dan_hanya_untuk_penerima_pengumuman_terbit(): void
    {
        $pengumuman = $this->terbit();
        $baca = app(BacaPengumuman::class);

        $baca->handle($this->waliAisyah, $pengumuman);
        $pertama = $this->waktuBaca($pengumuman, $this->waliAisyah);
        Carbon::setTestNow('2027-08-19 09:00:00');
        $baca->handle($this->waliAisyah, $pengumuman);

        $this->assertSame($pertama, $this->waktuBaca($pengumuman, $this->waliAisyah));
        $this->assertNull($this->waktuBaca($pengumuman, $this->waliCitra));

        $this->expectException(AuthorizationException::class);
        $baca->handle(Akun::factory()->berperan(PeranBawaan::Wali)->create(), $pengumuman);
    }

    public function test_pengumuman_ditarik_tidak_dapat_dibaca_dan_hilang_dari_daftar_wali(): void
    {
        $pengumuman = $this->terbit();
        app(TarikPengumuman::class)->handle($this->operator, $pengumuman);
        $this->actingAs($this->waliAisyah);

        $this->get(route('portal.pengumuman', ['baca' => $pengumuman->slug]))->assertNotFound();
        Livewire::test(DaftarPengumumanWali::class)->assertDontSee('Libur Maulid');
    }

    public function test_portal_wali_menampilkan_daftar_tanda_baru_diperbarui_dan_isi(): void
    {
        $pengumuman = $this->terbit();
        $this->actingAs($this->waliAisyah);

        Livewire::test(DaftarPengumumanWali::class)->assertSee('Libur Maulid')->assertSee('Baru');
        $this->get(route('portal.pengumuman', ['baca' => $pengumuman->slug]))->assertOk()->assertSee('Sekolah libur.')->assertSee('Sampai jumpa.');
        Livewire::test(DaftarPengumumanWali::class)->assertSee('Libur Maulid')->assertDontSee('Baru');

        app(SimpanPengumuman::class)->handle($this->operator, $this->isian(['isi' => 'Isi baru']), [], $pengumuman);
        Livewire::test(DaftarPengumumanWali::class)->assertSee('Diperbarui');
    }

    public function test_wali_bukan_penerima_tidak_melihat_pengumuman(): void
    {
        $pengumuman = $this->terbit(null, ['sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);
        $this->actingAs($this->waliCitra);

        $this->get(route('portal.pengumuman', ['baca' => $pengumuman->slug]))->assertNotFound();
        Livewire::test(DaftarPengumumanWali::class)->assertSee('Belum ada pengumuman');
    }

    public function test_beranda_wali_memuat_kartu_pengumuman_dengan_jumlah_belum_dibaca(): void
    {
        $this->terbit();
        $this->actingAs($this->waliAisyah);

        Livewire::test(BerandaWali::class)->assertSeeHtml('data-kartu="pengumuman-ringkas"')->assertSee('belum dibaca')->assertSee('Libur Maulid');
    }

    public function test_halaman_staf_membatasi_daftar_menurut_pembuat_dan_status(): void
    {
        $this->buat($this->operator, ['judul' => 'Draf Operator']);
        $this->terbit($this->waliKelasA, ['judul' => 'Terbit Wali Kelas', 'sasaran' => 'kelas', 'sasaran_rincian' => [$this->kelasA->id]]);

        $this->actingAs($this->kepalaRa);
        Livewire::test(ManagePengumuman::class)->assertSee('Terbit Wali Kelas')->assertDontSee('Draf Operator');

        $this->actingAs($this->operator);
        Livewire::test(ManagePengumuman::class)->assertSee('Terbit Wali Kelas')->assertSee('Draf Operator');

        $this->actingAs($this->waliKelasA);
        Livewire::test(ManagePengumuman::class)->assertSee('Terbit Wali Kelas')->assertDontSee('Draf Operator');
    }

    public function test_rincian_penerima_wajib_di_formulir_sesuai_sasaran(): void
    {
        $this->actingAs($this->operator);

        foreach (['tingkat' => 'tingkat_ids', 'kelas' => 'kelas_ids', 'pendaftar_ppdb' => 'periode_ids'] as $sasaran => $isian) {
            Livewire::test(ManagePengumuman::class)
                ->callAction('create', ['judul' => 'Rapat', 'isi' => 'Sabtu.', 'sasaran' => $sasaran])
                ->assertHasFormErrors([$isian => 'required']);
        }

        $this->assertSame(0, Pengumuman::query()->count());
    }

    public function test_buat_terbitkan_dan_tarik_dari_halaman_staf(): void
    {
        $this->actingAs($this->operator);

        Livewire::test(ManagePengumuman::class)
            ->callAction('create', ['judul' => 'Rapat Wali', 'isi' => 'Hari Sabtu.', 'sasaran' => 'semua', 'kirim_email' => false])
            ->assertNotified('Draf pengumuman disimpan.');

        $pengumuman = Pengumuman::query()->where('judul', 'Rapat Wali')->firstOrFail();

        Livewire::test(ManagePengumuman::class)
            ->callAction(TestAction::make('terbitkan')->table($pengumuman))
            ->assertNotified('Pengumuman diterbitkan.');

        $this->assertSame(StatusPengumuman::Terbit, $pengumuman->fresh()->status);

        Livewire::test(ManagePengumuman::class)
            ->callAction(TestAction::make('tarik')->table($pengumuman))
            ->assertNotified('Pengumuman ditarik.');

        $this->assertSame(StatusPengumuman::Ditarik, $pengumuman->fresh()->status);
    }

    public function test_pembaca_menampilkan_yang_sudah_dan_belum_membaca(): void
    {
        $pengumuman = $this->terbit();
        app(BacaPengumuman::class)->handle($this->waliAisyah, $pengumuman);
        $this->actingAs($this->operator);

        Livewire::test(ManagePengumuman::class)
            ->mountAction(TestAction::make('pembaca')->table($pengumuman))
            ->assertSeeInOrder(['Pembaca Libur Maulid', 'penerima sudah membaca', 'Sudah membaca (1)', $this->waliAisyah->nama, 'Belum membaca (1)']);
    }

    public function test_guru_tanpa_izin_kirim_tidak_melihat_pengumuman_orang_lain(): void
    {
        $this->terbit();
        $guru = $this->buatGuru('Bu Lain');
        $this->actingAs($guru);

        Livewire::test(ManagePengumuman::class)->assertDontSee('Libur Maulid');
    }
}
