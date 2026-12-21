<?php

namespace Tests\Feature\Wali;

use App\Actions\Wali\AktifkanKembaliAkunWali;
use App\Actions\Wali\BuatAkunWali;
use App\Actions\Wali\KirimTautanAktivasiMassal;
use App\Actions\Wali\KirimTautanAktivasiWali;
use App\Actions\Wali\LepasWali;
use App\Actions\Wali\NonaktifkanAkunWali;
use App\Actions\Wali\SalinTautanAktivasiWali;
use App\Actions\Wali\TautkanWali;
use App\Actions\Wali\UbahAkunWali;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanAktivasi;
use App\Notifications\Sistem\TautanAktivasiMassal;
use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\DataMuridUji;
use Tests\TestCase;

/**
 * Action akun wali dan tautan wali–anak (spec 2.4): buat, tautkan, lepas, ubah, nonaktifkan, aktifkan kembali,
 * dan pengiriman tautan aktivasi satuan dan massal.
 */
class AkunWaliTest extends TestCase
{
    use DataMuridUji;
    use RefreshDatabase;

    private Akun $operator;

    protected function setUp(): void
    {
        parent::setUp();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
    }

    /**
     * Akun wali yang sudah tertaut ke anak.
     */
    private function wali(?Murid $anak = null, string $keadaan = 'create'): Akun
    {
        $factory = Akun::factory()->berperan(PeranBawaan::Wali);
        $wali = $keadaan === 'create' ? $factory->create() : $factory->{$keadaan}()->create();
        $wali->anak()->attach(($anak ?? $this->buatMurid())->id);

        return $wali->refresh();
    }

    /**
     * Pemanggil `$aksi` sebagai akun peran tertentu.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.id'], $ubah);
    }

    public function test_membuat_akun_wali_baru_belum_aktif_berperan_wali_dan_tertaut_ke_anak(): void
    {
        Notification::fake();
        $a = $this->buatMurid(['nama_lengkap' => 'Anak A']);
        $b = $this->buatMurid(['nama_lengkap' => 'Anak B']);

        $akun = app(BuatAkunWali::class)->handle($this->operator, $this->isian(['email' => 'Siti.Aminah@Contoh.id']), [$a, $b]);

        $this->assertTrue($akun->wasRecentlyCreated);
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertSame('siti.aminah@contoh.id', $akun->email);
        $this->assertSame('siti.aminah', $akun->username);
        $this->assertTrue($akun->adalahWali());
        $this->assertFalse($akun->punyaPeranStaf());
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $akun->anak()->pluck('murid.id')->all());
        Notification::assertSentTo($akun, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::Aktivasi && $n->queue === 'penting');
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'tambah')->count());
        $this->assertSame(2, LogAktivitas::query()->where('aksi', 'wali.tautkan')->count());
    }

    public function test_email_yang_sudah_dipakai_menautkan_akun_lama_tanpa_akun_kedua(): void
    {
        Notification::fake();
        $anakLama = $this->buatMurid();
        $lama = $this->wali($anakLama);
        $lama->forceFill(['nama' => 'Nama Lama'])->save();
        $anakBaru = $this->buatMurid();

        $hasil = app(BuatAkunWali::class)->handle($this->operator, $this->isian(['nama' => 'Nama Lain', 'email' => $lama->email]), [$anakBaru]);

        $this->assertFalse($hasil->wasRecentlyCreated);
        $this->assertTrue($hasil->is($lama));
        $this->assertSame('Nama Lama', $hasil->nama);
        $this->assertSame(2, $lama->anak()->count());
        $this->assertSame(1, Akun::query()->where('email', $lama->email)->count());
        Notification::assertNothingSent();
    }

    public function test_email_akun_nonaktif_otomatis_memicu_tautan_aktivasi_ulang(): void
    {
        Notification::fake();
        $lama = $this->wali(null, 'nonaktifOtomatis');

        app(BuatAkunWali::class)->handle($this->operator, $this->isian(['email' => $lama->email]), [$this->buatMurid()]);

        Notification::assertSentToTimes($lama, TautanAktivasi::class, 1);
        Notification::assertSentTo($lama, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::AktivasiUlang);
        $this->assertSame(Akun::STATUS_NONAKTIF, $lama->fresh()->status);
    }

    public function test_email_akun_nonaktif_manual_ditolak(): void
    {
        Notification::fake();
        $manual = $this->wali(null, 'nonaktifManual');
        $murid = $this->buatMurid();

        try {
            app(BuatAkunWali::class)->handle($this->operator, $this->isian(['email' => $manual->email]), [$murid]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        $this->assertSame(0, $murid->wali()->count());
        Notification::assertNothingSent();
    }

    public function test_guru_yang_juga_wali_memakai_satu_akun_dengan_dua_peran(): void
    {
        Notification::fake();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();

        app(BuatAkunWali::class)->handle($this->operator, $this->isian(['email' => $guru->email]), [$this->buatMurid()]);

        $guru->lupakanIzin();
        $this->assertTrue($guru->adalahWali());
        $this->assertTrue($guru->punyaPeranStaf());
        $this->assertSame(2, $guru->peran()->count());
    }

    public function test_kirim_dimatikan_tidak_mengirim_email(): void
    {
        Notification::fake();

        $akun = app(BuatAkunWali::class)->handle($this->operator, $this->isian(), [$this->buatMurid()], kirim: false);

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        Notification::assertNothingSent();
    }

    public function test_isian_yang_tidak_sah_ditolak_dan_tidak_membuat_apa_pun(): void
    {
        Notification::fake();
        $murid = $this->buatMurid();
        $kasus = [
            'nama' => [$this->isian(['nama' => '']), [$murid], 'nama'],
            'email kosong' => [$this->isian(['email' => '']), [$murid], 'email'],
            'email tidak sah' => [$this->isian(['email' => 'bukan-email']), [$murid], 'email'],
            'tanpa anak' => [$this->isian(), [], 'anak'],
        ];

        foreach ($kasus as $nama => [$isian, $anak, $kolom]) {
            try {
                app(BuatAkunWali::class)->handle($this->operator, $isian, $anak);
                $this->fail("{$nama} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey($kolom, $e->errors(), $nama);
            }
        }

        $this->assertSame(1, Akun::query()->count());
        Notification::assertNothingSent();
    }

    public function test_satu_wali_ke_beberapa_anak_dan_anak_yang_sudah_tertaut_ditolak(): void
    {
        $ayah = Akun::factory()->create(['nama' => 'Ayah Uji']);
        $ibu = Akun::factory()->create();
        $a = $this->buatMurid(['nama_lengkap' => 'Anak Pertama']);
        $b = $this->buatMurid();

        $tautkan = app(TautkanWali::class);
        $this->assertTrue($tautkan->handle($this->operator, $ayah, $a));
        $this->assertTrue($tautkan->handle($this->operator, $ayah, $b));

        // Satu murid satu akun wali (Task 14.13).
        try {
            $tautkan->handle($this->operator, $ibu, $a);
            $this->fail('Murid yang sudah tertaut ke akun lain seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Anak Pertama sudah tertaut ke akun wali Ayah Uji.', $e->errors()['anak'][0]);
        }

        $this->assertSame(1, $a->wali()->count());
        $this->assertSame(2, $ayah->anak()->count());
        $this->assertTrue($ayah->fresh()->adalahWali());
        $this->assertFalse($ibu->fresh()->adalahWali());
        $this->assertSame(2, LogAktivitas::query()->where('aksi', 'wali.tautkan')->count());
    }

    public function test_menautkan_ulang_tidak_menggandakan_dan_tidak_menambah_log(): void
    {
        $wali = Akun::factory()->create();
        $murid = $this->buatMurid();

        $this->assertTrue(app(TautkanWali::class)->handle($this->operator, $wali, $murid));
        $this->assertFalse(app(TautkanWali::class)->handle($this->operator, $wali, $murid));

        $this->assertSame(1, $wali->anak()->count());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'wali.tautkan')->count());
        $this->assertSame(1, $wali->peran()->count());
    }

    public function test_menautkan_wali_nonaktif_otomatis_mengirim_aktivasi_ulang(): void
    {
        Notification::fake();
        $wali = $this->wali(null, 'nonaktifOtomatis');

        app(TautkanWali::class)->handle($this->operator, $wali, $this->buatMurid());

        Notification::assertSentTo($wali, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::AktivasiUlang);
    }

    public function test_peran_wali_dicabut_hanya_saat_tautan_terakhir_dilepas_dan_peran_lain_tetap(): void
    {
        $a = $this->buatMurid();
        $b = $this->buatMurid();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $tautkan = app(TautkanWali::class);
        $tautkan->handle($this->operator, $guru, $a);
        $tautkan->handle($this->operator, $guru, $b);

        app(LepasWali::class)->handle($this->operator, $guru, $a);
        $this->assertTrue($guru->fresh()->adalahWali());

        app(LepasWali::class)->handle($this->operator, $guru, $b);
        $guru = $guru->fresh();
        $this->assertFalse($guru->adalahWali());
        $this->assertTrue($guru->punyaPeranStaf());
        $this->assertSame(2, LogAktivitas::query()->where('aksi', 'wali.lepas')->count());
        $this->assertSame(['peran_wali_dicabut' => true], LogAktivitas::query()->where('aksi', 'wali.lepas')->latest('id')->first()->data_tambahan);
    }

    public function test_melepas_yang_bukan_wali_anak_itu_ditolak(): void
    {
        $this->expectException(ValidationException::class);

        app(LepasWali::class)->handle($this->operator, $this->wali(), $this->buatMurid());
    }

    public function test_ubah_nama_dicatat_di_log(): void
    {
        $wali = $this->wali();

        $hasil = app(UbahAkunWali::class)->handle($this->operator, $wali, ['nama' => 'Nama Baru', 'email' => $wali->email]);

        $this->assertSame('Nama Baru', $hasil->nama);
        $this->assertSame(['nama' => 'Nama Baru'], LogAktivitas::query()->where('aksi', 'ubah')->sole()->nilai_baru);
    }

    public function test_log_ubah_akun_wali_memuat_username_akun(): void
    {
        $wali = $this->wali();

        app(UbahAkunWali::class)->handle($this->operator, $wali, ['nama' => 'Nama Baru', 'email' => $wali->email]);

        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertStringContainsString($wali->username, $log->keterangan);
        $this->assertSame($wali->username, $log->data_tambahan['username']);
    }

    public function test_mengganti_email_wali_aktif_membuatnya_belum_aktif_dan_mengirim_tautan_ke_email_baru(): void
    {
        Notification::fake();
        $wali = $this->wali();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $wali->id, 'payload' => '', 'last_activity' => time()]);

        $hasil = app(UbahAkunWali::class)->handle($this->operator, $wali, ['nama' => $wali->nama, 'email' => 'baru@contoh.id']);

        $this->assertSame('baru@contoh.id', $hasil->email);
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $hasil->status);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $wali->id)->count());
        Notification::assertSentTo($hasil, TautanAktivasi::class);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'akun.email_ganti')->count());
    }

    public function test_ubah_menolak_email_terpakai_dan_akun_staf(): void
    {
        $wali = $this->wali();
        $lain = Akun::factory()->create();

        try {
            app(UbahAkunWali::class)->handle($this->operator, $wali, ['nama' => 'X', 'email' => $lain->email]);
            $this->fail('Email terpakai seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }

        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(TautkanWali::class)->handle($this->operator, $guru, $this->buatMurid());

        $this->expectException(ValidationException::class);
        app(UbahAkunWali::class)->handle($this->operator, $guru, ['nama' => 'X', 'email' => $guru->email]);
    }

    public function test_nonaktifkan_manual_mengeluarkan_sesi_dan_aktifkan_kembali_oleh_operator(): void
    {
        $wali = $this->wali();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $wali->id, 'payload' => '', 'last_activity' => time()]);

        app(NonaktifkanAkunWali::class)->handle($this->operator, $wali);

        $wali = $wali->fresh();
        $this->assertSame(Akun::STATUS_NONAKTIF, $wali->status);
        $this->assertSame(Akun::NONAKTIF_MANUAL, $wali->nonaktif_karena);
        $this->assertSame($this->operator->id, $wali->dinonaktifkan_oleh_id);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $wali->id)->count());

        app(AktifkanKembaliAkunWali::class)->handle($this->operator, $wali);

        $wali = $wali->fresh();
        $this->assertSame(Akun::STATUS_AKTIF, $wali->status);
        $this->assertNull($wali->nonaktif_karena);
        $this->assertNull($wali->dinonaktifkan_oleh_id);
    }

    public function test_aktifkan_kembali_akun_tanpa_kata_sandi_menjadi_belum_aktif_dan_mendapat_tautan(): void
    {
        Notification::fake();
        $wali = $this->wali(null, 'nonaktifManual');
        $wali->forceFill(['password' => null])->save();

        app(AktifkanKembaliAkunWali::class)->handle($this->operator, $wali);

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $wali->fresh()->status);
        Notification::assertSentTo($wali, TautanAktivasi::class);
    }

    public function test_akun_nonaktif_otomatis_tidak_dapat_diaktifkan_manual_dan_aktif_tidak_dapat_dinonaktifkan_dua_kali(): void
    {
        $otomatis = $this->wali(null, 'nonaktifOtomatis');

        try {
            app(AktifkanKembaliAkunWali::class)->handle($this->operator, $otomatis);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('akun', $e->errors());
        }

        $this->expectException(ValidationException::class);
        app(NonaktifkanAkunWali::class)->handle($this->operator, $otomatis);
    }

    public function test_tindakan_akun_ditolak_untuk_akun_yang_juga_staf(): void
    {
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        app(TautkanWali::class)->handle($this->operator, $guru, $this->buatMurid());

        foreach ([NonaktifkanAkunWali::class, KirimTautanAktivasiWali::class, SalinTautanAktivasiWali::class] as $kelas) {
            try {
                app($kelas)->handle($this->operator, $guru);
                $this->fail("{$kelas} seharusnya ditolak.");
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('akun', $e->errors());
            }
        }

        $this->assertSame(Akun::STATUS_AKTIF, $guru->fresh()->status);
    }

    public function test_kirim_tautan_satuan_menurut_status_akun(): void
    {
        Notification::fake();
        $belum = $this->wali(null, 'belumAktif');
        $otomatis = $this->wali(null, 'nonaktifOtomatis');
        $aktif = $this->wali();

        app(KirimTautanAktivasiWali::class)->handle($this->operator, $belum);
        app(KirimTautanAktivasiWali::class)->handle($this->operator, $otomatis);

        Notification::assertSentTo($belum, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::Aktivasi);
        Notification::assertSentTo($otomatis, TautanAktivasi::class, fn (TautanAktivasi $n) => $n->jenis === JenisToken::AktivasiUlang);

        $this->expectException(ValidationException::class);
        app(KirimTautanAktivasiWali::class)->handle($this->operator, $aktif);
    }

    public function test_salin_tautan_membuat_tautan_baru_dan_membatalkan_yang_lama(): void
    {
        $belum = $this->wali(null, 'belumAktif');
        TokenAkun::buat($belum, JenisToken::Aktivasi);

        $url = app(SalinTautanAktivasiWali::class)->handle($this->operator, $belum);

        $this->assertStringContainsString('/aktivasi/', $url);
        $this->assertSame(1, TokenAkun::query()->where('akun_id', $belum->id)->count());
        $this->assertStringNotContainsString($url, (string) LogAktivitas::query()->where('aksi', 'akun.tautan_aktivasi_salin')->sole()->keterangan);

        $this->expectException(ValidationException::class);
        app(SalinTautanAktivasiWali::class)->handle($this->operator, $this->wali());
    }

    public function test_aktivasi_massal_mengantrekan_email_massal_dan_melaporkan_yang_dilewati(): void
    {
        Notification::fake();
        $belumA = $this->wali(null, 'belumAktif');
        $belumB = $this->wali(null, 'belumAktif');
        $otomatis = $this->wali(null, 'nonaktifOtomatis');
        $aktif = $this->wali();
        $manual = $this->wali(null, 'nonaktifManual');

        $hasil = app(KirimTautanAktivasiMassal::class)->handle($this->operator, [$belumA, $belumB, $otomatis, $aktif, $manual]);

        $this->assertSame(3, $hasil['terkirim']);
        $this->assertEqualsCanonicalizing(
            [['nama' => $aktif->nama, 'alasan' => 'sudah aktif'], ['nama' => $manual->nama, 'alasan' => 'dinonaktifkan manual']],
            $hasil['dilewati'],
        );

        foreach ([$belumA, $belumB, $otomatis] as $akun) {
            Notification::assertSentTo($akun, TautanAktivasiMassal::class, fn (TautanAktivasiMassal $n) => $n->queue === 'massal');
        }
        Notification::assertNotSentTo($aktif, TautanAktivasiMassal::class);
        Notification::assertNotSentTo($manual, TautanAktivasiMassal::class);
        Notification::assertNotSentTo($belumA, TautanAktivasi::class);

        $log = LogAktivitas::query()->where('aksi', 'akun.tautan_aktivasi_massal')->get();
        $this->assertCount(3, $log);
        $this->assertCount(1, $log->pluck('kode_kelompok')->unique());
        $this->assertNotNull($log->first()->kode_kelompok);
        $this->assertSame(1, TokenAkun::query()->where('akun_id', $belumA->id)->count());
    }

    public function test_email_massal_memakai_antrean_massal_dan_isi_email_aktivasi(): void
    {
        $notifikasi = new TautanAktivasiMassal('https://contoh.test/aktivasi/abc', JenisToken::Aktivasi);
        $akun = Akun::factory()->make(['nama' => 'Siti']);

        $this->assertSame('massal', $notifikasi->queue);
        $this->assertNull($notifikasi->withDelay($akun, 'mail'));
        $this->assertSame('Tautan aktivasi akun (massal)', TautanAktivasiMassal::labelJenis());
        $this->assertSame('https://contoh.test/aktivasi/abc', $notifikasi->toMail($akun)->actionUrl);
    }

    /**
     * @return array<string, array{0: Closure(self, Akun): mixed}>
     */
    public static function tindakan(): array
    {
        return [
            'buat' => [fn (self $t, Akun $p) => app(BuatAkunWali::class)->handle($p, $t->isian(), [$t->buatMurid()])],
            'tautkan' => [fn (self $t, Akun $p) => app(TautkanWali::class)->handle($p, $t->wali(), $t->buatMurid())],
            'lepas' => [fn (self $t, Akun $p) => app(LepasWali::class)->handle($p, $t->wali($m = $t->buatMurid()), $m)],
            'ubah' => [fn (self $t, Akun $p) => app(UbahAkunWali::class)->handle($p, $w = $t->wali(), ['nama' => 'X', 'email' => $w->email])],
            'nonaktifkan' => [fn (self $t, Akun $p) => app(NonaktifkanAkunWali::class)->handle($p, $t->wali())],
            'aktifkan kembali' => [fn (self $t, Akun $p) => app(AktifkanKembaliAkunWali::class)->handle($p, $t->wali(null, 'nonaktifManual'))],
            'kirim tautan' => [fn (self $t, Akun $p) => app(KirimTautanAktivasiWali::class)->handle($p, $t->wali(null, 'belumAktif'))],
            'salin tautan' => [fn (self $t, Akun $p) => app(SalinTautanAktivasiWali::class)->handle($p, $t->wali(null, 'belumAktif'))],
            'kirim massal' => [fn (self $t, Akun $p) => app(KirimTautanAktivasiMassal::class)->handle($p, [$t->wali(null, 'belumAktif')])],
        ];
    }

    /**
     * @param  Closure(self, Akun): mixed  $tindakan
     */
    #[DataProvider('tindakan')]
    public function test_hanya_pemegang_izin_akun_wali_kelola_yang_dapat_bertindak(Closure $tindakan): void
    {
        Notification::fake();

        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Bendahara, PeranBawaan::Guru, PeranBawaan::Wali] as $peran) {
            $pelaku = Akun::factory()->berperan($peran)->create();

            try {
                $tindakan($this, $pelaku);
                $this->fail("{$peran->value} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        // Admin dan Operator boleh.
        $tindakan($this, $this->operator);
        $tindakan($this, Akun::factory()->berperan(PeranBawaan::Admin)->create());
    }

    public function test_akun_wali_tidak_menyimpan_nomor_hp_dan_membacanya_dari_orang_tua_anak(): void
    {
        Notification::fake();
        $this->assertFalse(Schema::hasColumn('akun', 'no_hp'));

        $anak = $this->buatMurid(['ibu_no_hp' => '081111111111', 'ayah_no_hp' => '082222222222']);
        $adik = $this->buatMurid(['ibu_no_hp' => null, 'ayah_no_hp' => null, 'wali_no_hp' => '083333333333']);

        $akun = app(BuatAkunWali::class)->handle($this->operator, $this->isian(), [$anak, $adik]);

        // Ibu lebih dulu, lalu ayah, lalu wali; dari anak pertama yang punya nomor.
        $this->assertSame('081111111111', $akun->fresh()->nomorHp());

        $anak->forceFill(['ibu_no_hp' => null])->save();
        $this->assertSame('082222222222', Akun::query()->with('anak')->findOrFail($akun->id)->nomorHp());

        $anak->forceFill(['ayah_no_hp' => null])->save();
        $this->assertSame('083333333333', Akun::query()->with('anak')->findOrFail($akun->id)->nomorHp());

        // Akun lama yang dipakai ulang tidak dimintai nomor, dan calon wali tanpa anak tidak punya nomor.
        app(BuatAkunWali::class)->handle($this->operator, $this->isian(['email' => $akun->email]), [$this->buatMurid()]);
        $this->assertNull(Akun::factory()->create()->nomorHp());
    }
}
