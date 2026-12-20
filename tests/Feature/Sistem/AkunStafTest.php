<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AktifkanAkun;
use App\Actions\Sistem\AktifkanKembaliAkunStaf;
use App\Actions\Sistem\BuatAkunStaf;
use App\Actions\Sistem\KirimUlangTautanAktivasiStaf;
use App\Actions\Sistem\NonaktifkanAkunStaf;
use App\Actions\Sistem\SalinTautanAktivasiStaf;
use App\Actions\Sistem\UbahAkunStaf;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanAktivasi;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Action akun staf: tambah, ubah, ganti email, nonaktifkan, aktifkan kembali, dan tautan aktivasi (spec 1.8).
 */
class AkunStafTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Admin)->create();
    }

    /**
     * Akun bukan Admin yang memegang izin akun_staf.kelola lewat peran buatan.
     */
    private function pengelola(): Akun
    {
        // Peran dibuat langsung, tanpa Admin tambahan, agar tes "Admin aktif terakhir" tidak terganggu.
        $peran = Peran::query()->create(['nama' => 'Pengelola akun', 'dikunci' => false]);
        DB::table('peran_izin')->insert(['peran_id' => $peran->id, 'izin' => 'akun_staf.kelola']);
        $akun = Akun::factory()->create();
        $akun->peran()->attach($peran->id);

        return $akun;
    }

    /**
     * @return list<int>
     */
    private function id(PeranBawaan ...$kode): array
    {
        return array_map(fn (PeranBawaan $k) => Peran::bawaan($k)->id, $kode);
    }

    /**
     * Isian akun staf yang sah.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isian(array $ubah = []): array
    {
        return array_merge([
            'nama' => 'Siti Aminah',
            'email' => 'siti.aminah@contoh.test',
            'no_hp' => '081234567890',
            'peran' => $this->id(PeranBawaan::Guru),
        ], $ubah);
    }

    /**
     * Akun guru yang sudah Aktif dan punya kata sandi.
     */
    private function guruAktif(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Guru)->create();
    }

    private function masukkanSesi(Akun $akun): void
    {
        DB::table('sessions')->insert(['id' => 'sesi-'.$akun->id, 'user_id' => $akun->id, 'payload' => 'x', 'last_activity' => time()]);
    }

    public function test_akun_staf_dibuat_belum_aktif_dengan_username_peran_dan_tautan(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $akun = app(BuatAkunStaf::class)->handle($admin, $this->isian());

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertNull($akun->password);
        $this->assertSame('siti.aminah', $akun->username);
        $this->assertSame('081234567890', $akun->no_hp);
        $this->assertSame(['guru'], $akun->peran->pluck('kode.value')->all());
        Notification::assertSentTo($akun, TautanAktivasi::class);
        $this->assertSame(1, TokenAkun::query()->where('akun_id', $akun->id)->count());
    }

    public function test_tambah_akun_dicatat_dengan_pelaku_admin(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $akun = app(BuatAkunStaf::class)->handle($admin, $this->isian());

        $tambah = LogAktivitas::query()->where('aksi', 'tambah')->sole();
        $this->assertSame($admin->id, $tambah->akun_id);
        $this->assertSame($akun->id, $tambah->subjek_id);
        $this->assertSame('siti.aminah@contoh.test', $tambah->nilai_baru['email']);
        $this->assertSame($admin->id, LogAktivitas::query()->where('aksi', 'akun.tautan_aktivasi_kirim')->sole()->akun_id);
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'akun.peran_atur')->count());
    }

    public function test_email_dirapikan_dan_nomor_hp_wajib(): void
    {
        Notification::fake();

        $akun = app(BuatAkunStaf::class)->handle($this->admin(), $this->isian(['email' => '  Siti.Aminah@Contoh.TEST ']));

        $this->assertSame('siti.aminah@contoh.test', $akun->email);

        try {
            app(BuatAkunStaf::class)->handle($this->admin(), $this->isian(['email' => 'lain@contoh.test', 'no_hp' => '']));
            $this->fail('Nomor HP wajib.');
        } catch (ValidationException $e) {
            $this->assertSame(['Nomor HP wajib diisi.'], $e->errors()['no_hp']);
        }
    }

    public function test_email_yang_sudah_dipakai_ditolak_tanpa_membedakan_huruf(): void
    {
        Akun::factory()->create(['email' => 'siti.aminah@contoh.test']);

        try {
            app(BuatAkunStaf::class)->handle($this->admin(), $this->isian(['email' => 'SITI.Aminah@contoh.test']));
            $this->fail('Email ganda seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function isianTidakSah(): array
    {
        return [
            'nama kosong' => [['nama' => ''], 'nama'],
            'nama kelewat panjang' => [['nama' => str_repeat('a', 101)], 'nama'],
            'email kosong' => [['email' => ''], 'email'],
            'email bukan email' => [['email' => 'bukan-email'], 'email'],
            'nomor HP berisi huruf' => [['no_hp' => '0812abc7890'], 'no_hp'],
            'nomor HP terlalu pendek' => [['no_hp' => '12345678'], 'no_hp'],
            'nomor HP terlalu panjang' => [['no_hp' => '123456789012345'], 'no_hp'],
            'peran kosong' => [['peran' => []], 'peran'],
            'peran tidak dikenal' => [['peran' => [99999]], 'peran'],
        ];
    }

    /**
     * @param  array<string, mixed>  $ubah
     */
    #[DataProvider('isianTidakSah')]
    public function test_isian_tidak_sah_ditolak_dan_tidak_membuat_akun(array $ubah, string $kunci): void
    {
        $admin = $this->admin();

        try {
            app(BuatAkunStaf::class)->handle($admin, $this->isian($ubah));
            $this->fail('Isian tidak sah seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($kunci, $e->errors());
        }

        $this->assertSame(1, Akun::query()->count());
    }

    public function test_peran_wali_ditolak_dan_akunnya_tidak_jadi_dibuat(): void
    {
        $admin = $this->admin();

        try {
            app(BuatAkunStaf::class)->handle($admin, $this->isian(['peran' => $this->id(PeranBawaan::Wali)]));
            $this->fail('Peran Wali seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('peran', $e->errors());
        }

        $this->assertSame(1, Akun::query()->count());
        $this->assertSame(0, TokenAkun::query()->count());
    }

    public function test_pemegang_izin_yang_bukan_admin_tidak_dapat_membuat_akun_karena_tidak_dapat_memberi_peran(): void
    {
        $pengelola = $this->pengelola();
        $jumlah = Akun::query()->count();

        try {
            app(BuatAkunStaf::class)->handle($pengelola, $this->isian());
            $this->fail('Pemberian peran khusus Admin.');
        } catch (AuthorizationException) {
            $this->assertSame($jumlah, Akun::query()->count());
        }
    }

    public function test_nama_dan_nomor_hp_diubah_dan_dicatat_dengan_nilai_lama_dan_baru(): void
    {
        $admin = $this->admin();
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Siti', 'no_hp' => '081111111111', 'email' => 'siti@contoh.test']);

        app(UbahAkunStaf::class)->handle($admin, $akun, $this->isian(['nama' => 'Siti Aminah', 'email' => 'siti@contoh.test', 'no_hp' => '082222222222']));

        $akun->refresh();
        $this->assertSame('Siti Aminah', $akun->nama);
        $this->assertSame('082222222222', $akun->no_hp);
        $log = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $this->assertSame(['nama' => 'Siti', 'no_hp' => '081111111111'], $log->nilai_lama);
        $this->assertSame(['nama' => 'Siti Aminah', 'no_hp' => '082222222222'], $log->nilai_baru);
    }

    public function test_log_ubah_akun_dan_ganti_email_memuat_username_akun(): void
    {
        $admin = $this->admin();
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Siti', 'no_hp' => '081111111111', 'email' => 'siti@contoh.test', 'username' => 'siti.guru']);

        app(UbahAkunStaf::class)->handle($admin, $akun, $this->isian(['nama' => 'Siti Aminah', 'email' => 'siti.baru@contoh.test', 'no_hp' => '082222222222']));

        $logUbah = LogAktivitas::query()->where('aksi', 'ubah')->sole();
        $logEmail = LogAktivitas::query()->where('aksi', 'akun.email_ganti')->sole();
        $this->assertStringContainsString('siti.guru', $logUbah->keterangan);
        $this->assertSame('siti.guru', $logUbah->data_tambahan['username']);
        $this->assertStringContainsString('siti.guru', $logEmail->keterangan);
        $this->assertSame('siti.guru', $logEmail->data_tambahan['username']);
    }

    public function test_simpan_tanpa_perubahan_tidak_menulis_log(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Siti Aminah', 'no_hp' => '081234567890', 'email' => 'siti.aminah@contoh.test']);

        app(UbahAkunStaf::class)->handle($this->admin(), $akun, $this->isian());

        $this->assertSame(0, LogAktivitas::query()->count());
    }

    public function test_peran_diubah_dan_peran_wali_dipertahankan(): void
    {
        $admin = $this->admin();
        $akun = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create(['nama' => 'Siti Aminah', 'no_hp' => '081234567890', 'email' => 'siti.aminah@contoh.test']);

        app(UbahAkunStaf::class)->handle($admin, $akun, $this->isian(['peran' => $this->id(PeranBawaan::Bendahara, PeranBawaan::Operator)]));

        $this->assertEqualsCanonicalizing(['bendahara', 'operator', 'wali'], $akun->fresh()->peran->pluck('kode.value')->all());
        $this->assertSame(1, LogAktivitas::query()->where('aksi', 'akun.peran_atur')->count());
    }

    public function test_pemegang_izin_bukan_admin_dapat_mengubah_isian_tetapi_tidak_peran(): void
    {
        $pengelola = $this->pengelola();
        $akun = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Siti', 'email' => 'siti.aminah@contoh.test', 'no_hp' => '081234567890']);

        app(UbahAkunStaf::class)->handle($pengelola, $akun, $this->isian(['nama' => 'Siti Aminah']));
        $this->assertSame('Siti Aminah', $akun->fresh()->nama);

        try {
            app(UbahAkunStaf::class)->handle($pengelola, $akun, $this->isian(['nama' => 'Nama Lain', 'peran' => $this->id(PeranBawaan::Operator)]));
            $this->fail('Pemberian peran khusus Admin.');
        } catch (AuthorizationException) {
            // Seluruh perubahan dibatalkan, termasuk nama.
            $this->assertSame('Siti Aminah', Akun::query()->whereKey($akun->id)->value('nama'));
        }
    }

    public function test_peran_staf_tidak_boleh_dikosongkan(): void
    {
        $akun = Akun::factory()->berperan(PeranBawaan::Guru, PeranBawaan::Wali)->create();

        $this->expectException(ValidationException::class);

        app(UbahAkunStaf::class)->handle($this->admin(), $akun, $this->isian(['email' => $akun->email, 'peran' => []]));
    }

    public function test_admin_aktif_terakhir_tidak_kehilangan_peran_admin_lewat_halaman_ubah(): void
    {
        $admin = $this->admin();

        try {
            app(UbahAkunStaf::class)->handle($admin, $admin, $this->isian(['email' => $admin->email, 'peran' => $this->id(PeranBawaan::Guru)]));
            $this->fail('Admin aktif terakhir harus tetap Admin.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('peran', $e->errors());
        }
    }

    public function test_email_akun_aktif_diganti_membuatnya_belum_aktif_mengeluarkan_sesi_dan_mengirim_tautan(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $akun = $this->guruAktif();
        $this->masukkanSesi($akun);
        TokenAkun::buat($akun, JenisToken::GantiEmail, 'pending@contoh.test');

        app(UbahAkunStaf::class)->handle($admin, $akun, $this->isian(['nama' => $akun->nama, 'email' => 'baru@contoh.test']));

        $akun->refresh();
        $this->assertSame('baru@contoh.test', $akun->email);
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $akun->id)->count());
        Notification::assertSentTo($akun, TautanAktivasi::class);
        $this->assertSame(0, TokenAkun::query()->where('akun_id', $akun->id)->where('jenis', JenisToken::GantiEmail)->count());

        $log = LogAktivitas::query()->where('aksi', 'akun.email_ganti')->sole();
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertSame(['email' => 'baru@contoh.test', 'status' => 'belum_aktif'], $log->nilai_baru);
        $this->assertTrue($log->data_tambahan['oleh_admin']);
    }

    public function test_email_akun_belum_aktif_diganti_mengirim_tautan_baru_dan_membatalkan_yang_lama(): void
    {
        Notification::fake();
        $akun = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $tautanLama = TokenAkun::buat($akun, JenisToken::Aktivasi);

        app(UbahAkunStaf::class)->handle($this->admin(), $akun, $this->isian(['nama' => $akun->nama, 'email' => 'baru@contoh.test']));

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->fresh()->status);
        Notification::assertSentTo($akun, TautanAktivasi::class);
        $this->assertSame(1, TokenAkun::query()->where('akun_id', $akun->id)->where('jenis', JenisToken::Aktivasi)->count());
        $this->assertNull(TokenAkun::cariBerlaku($tautanLama, JenisToken::Aktivasi));
    }

    public function test_email_akun_nonaktif_diganti_tetap_nonaktif_tanpa_tautan(): void
    {
        Notification::fake();
        $akun = Akun::factory()->nonaktifManual()->berperan(PeranBawaan::Guru)->create();

        app(UbahAkunStaf::class)->handle($this->admin(), $akun, $this->isian(['nama' => $akun->nama, 'email' => 'baru@contoh.test']));

        $this->assertSame(Akun::STATUS_NONAKTIF, $akun->fresh()->status);
        $this->assertSame('baru@contoh.test', $akun->fresh()->email);
        Notification::assertNothingSent();
    }

    public function test_email_akun_sendiri_tidak_diganti_dari_halaman_akun_staf(): void
    {
        $admin = $this->admin();
        Akun::factory()->berperan(PeranBawaan::Admin)->create();

        try {
            app(UbahAkunStaf::class)->handle($admin, $admin, $this->isian(['nama' => $admin->nama, 'email' => 'baru@contoh.test', 'peran' => $this->id(PeranBawaan::Admin)]));
            $this->fail('Email sendiri diganti lewat Profil.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
            $this->assertNotSame('baru@contoh.test', $admin->fresh()->email);
        }
    }

    public function test_email_admin_aktif_terakhir_tidak_diganti_dari_sini(): void
    {
        $adminTerakhir = $this->admin();
        $pengelola = $this->pengelola();

        try {
            app(UbahAkunStaf::class)->handle($pengelola, $adminTerakhir, $this->isian(['nama' => $adminTerakhir->nama, 'email' => 'baru@contoh.test', 'peran' => $this->id(PeranBawaan::Admin)]));
            $this->fail('Admin aktif terakhir tidak boleh menjadi Belum aktif.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('email', $e->errors());
            $this->assertSame(Akun::STATUS_AKTIF, $adminTerakhir->fresh()->status);
        }
    }

    public function test_email_yang_dipakai_akun_lain_ditolak_saat_ubah(): void
    {
        Akun::factory()->create(['email' => 'dipakai@contoh.test']);
        $akun = $this->guruAktif();

        $this->expectException(ValidationException::class);

        app(UbahAkunStaf::class)->handle($this->admin(), $akun, $this->isian(['nama' => $akun->nama, 'email' => 'dipakai@contoh.test']));
    }

    public function test_nonaktifkan_akun_aktif_mengeluarkan_sesi_dan_dicatat(): void
    {
        $admin = $this->admin();
        $akun = $this->guruAktif();
        $this->masukkanSesi($akun);

        app(NonaktifkanAkunStaf::class)->handle($admin, $akun);

        $akun->refresh();
        $this->assertSame(Akun::STATUS_NONAKTIF, $akun->status);
        $this->assertSame(Akun::NONAKTIF_MANUAL, $akun->nonaktif_karena);
        $this->assertSame($admin->id, $akun->dinonaktifkan_oleh_id);
        $this->assertNotNull($akun->dinonaktifkan_pada);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $akun->id)->count());

        $log = LogAktivitas::query()->where('aksi', 'akun.nonaktifkan')->sole();
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertSame(['status' => 'aktif'], $log->nilai_lama);
        $this->assertSame(['status' => 'nonaktif', 'nonaktif_karena' => 'manual'], $log->nilai_baru);
    }

    public function test_akun_belum_aktif_dapat_dinonaktifkan(): void
    {
        $akun = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();

        app(NonaktifkanAkunStaf::class)->handle($this->admin(), $akun);

        $this->assertSame(Akun::STATUS_NONAKTIF, $akun->fresh()->status);
    }

    public function test_akun_nonaktif_tidak_dapat_dinonaktifkan_lagi(): void
    {
        $akun = Akun::factory()->nonaktifManual()->berperan(PeranBawaan::Guru)->create();

        $this->expectException(ValidationException::class);

        app(NonaktifkanAkunStaf::class)->handle($this->admin(), $akun);
    }

    public function test_admin_tidak_dapat_menonaktifkan_dirinya_sendiri(): void
    {
        $admin = $this->admin();
        Akun::factory()->berperan(PeranBawaan::Admin)->create();

        try {
            app(NonaktifkanAkunStaf::class)->handle($admin, $admin);
            $this->fail('Akun sendiri tidak boleh dinonaktifkan.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('akun', $e->errors());
            $this->assertSame(Akun::STATUS_AKTIF, $admin->fresh()->status);
        }
    }

    public function test_admin_aktif_terakhir_tidak_dapat_dinonaktifkan_tetapi_boleh_jika_ada_admin_lain(): void
    {
        $terakhir = $this->admin();
        $pengelola = $this->pengelola();

        try {
            app(NonaktifkanAkunStaf::class)->handle($pengelola, $terakhir);
            $this->fail('Admin aktif terakhir tidak boleh dinonaktifkan.');
        } catch (ValidationException $e) {
            $this->assertSame(Akun::STATUS_AKTIF, $terakhir->fresh()->status);
        }

        $lain = $this->admin();
        app(NonaktifkanAkunStaf::class)->handle($lain, $terakhir);

        $this->assertSame(Akun::STATUS_NONAKTIF, $terakhir->fresh()->status);
    }

    public function test_akun_yang_hanya_wali_bukan_akun_staf(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $admin = $this->admin();

        foreach ([
            fn () => app(NonaktifkanAkunStaf::class)->handle($admin, $wali),
            fn () => app(AktifkanKembaliAkunStaf::class)->handle($admin, $wali),
            fn () => app(KirimUlangTautanAktivasiStaf::class)->handle($admin, $wali),
            fn () => app(SalinTautanAktivasiStaf::class)->handle($admin, $wali),
            fn () => app(UbahAkunStaf::class)->handle($admin, $wali, $this->isian(['email' => $wali->email])),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Akun hanya-Wali dikelola di Task 2.4.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame(Akun::STATUS_AKTIF, $wali->fresh()->status);
    }

    public function test_aktifkan_kembali_akun_yang_punya_kata_sandi_langsung_aktif(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $akun = Akun::factory()->nonaktifManual()->berperan(PeranBawaan::Guru)->create();

        app(AktifkanKembaliAkunStaf::class)->handle($admin, $akun);

        $akun->refresh();
        $this->assertSame(Akun::STATUS_AKTIF, $akun->status);
        $this->assertNull($akun->nonaktif_karena);
        $this->assertNull($akun->dinonaktifkan_oleh_id);
        $this->assertNull($akun->dinonaktifkan_pada);
        Notification::assertNothingSent();
        $this->assertSame($admin->id, LogAktivitas::query()->where('aksi', 'akun.aktifkan_kembali')->sole()->akun_id);
    }

    public function test_aktifkan_kembali_akun_tanpa_kata_sandi_menjadi_belum_aktif_dan_mendapat_tautan(): void
    {
        Notification::fake();
        $akun = Akun::factory()->nonaktifManual()->berperan(PeranBawaan::Guru)->create();
        $akun->forceFill(['password' => null])->save();

        app(AktifkanKembaliAkunStaf::class)->handle($this->admin(), $akun);

        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->fresh()->status);
        Notification::assertSentTo($akun, TautanAktivasi::class);
    }

    public function test_aktifkan_kembali_hanya_dari_nonaktif_manual(): void
    {
        $admin = $this->admin();

        foreach ([
            Akun::factory()->nonaktifOtomatis()->berperan(PeranBawaan::Guru)->create(),
            $this->guruAktif(),
            Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create(),
        ] as $akun) {
            try {
                app(AktifkanKembaliAkunStaf::class)->handle($admin, $akun);
                $this->fail('Hanya nonaktif manual yang diaktifkan kembali dari sini.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('akun', $e->errors());
            }
        }
    }

    public function test_kirim_ulang_tautan_membuat_tautan_baru_dan_mencatat(): void
    {
        Notification::fake();
        $admin = $this->admin();
        $akun = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $lama = TokenAkun::buat($akun, JenisToken::Aktivasi);

        app(KirimUlangTautanAktivasiStaf::class)->handle($admin, $akun);

        Notification::assertSentTo($akun, TautanAktivasi::class);
        $this->assertNull(TokenAkun::cariBerlaku($lama, JenisToken::Aktivasi));
        $this->assertSame($admin->id, LogAktivitas::query()->where('aksi', 'akun.tautan_aktivasi_kirim')->sole()->akun_id);
    }

    public function test_kirim_ulang_ditolak_untuk_akun_yang_sudah_aktif(): void
    {
        Notification::fake();

        try {
            app(KirimUlangTautanAktivasiStaf::class)->handle($this->admin(), $this->guruAktif());
            $this->fail('Tautan aktivasi hanya untuk akun belum aktif.');
        } catch (ValidationException) {
            Notification::assertNothingSent();
        }
    }

    public function test_salin_tautan_menghasilkan_tautan_yang_dapat_dipakai_dan_dicatat_tanpa_menyimpan_tautannya(): void
    {
        $this->palsukanLayananLuar();
        $admin = $this->admin();
        $akun = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $lama = TokenAkun::buat($akun, JenisToken::Aktivasi);

        $url = app(SalinTautanAktivasiStaf::class)->handle($admin, $akun);

        $token = basename(parse_url($url, PHP_URL_PATH));
        $this->assertStringContainsString('/aktivasi/', $url);
        $this->assertNull(TokenAkun::cariBerlaku($lama, JenisToken::Aktivasi));

        $aktif = app(AktifkanAkun::class)->handle($token, ['kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77']);
        $this->assertSame(Akun::STATUS_AKTIF, $aktif->status);

        $log = LogAktivitas::query()->where('aksi', 'akun.tautan_aktivasi_salin')->sole();
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertStringNotContainsString($token, json_encode($log->getAttributes(), JSON_THROW_ON_ERROR));
    }

    public function test_salin_tautan_ditolak_untuk_akun_yang_sudah_aktif(): void
    {
        $this->expectException(ValidationException::class);

        app(SalinTautanAktivasiStaf::class)->handle($this->admin(), $this->guruAktif());
    }

    /**
     * @return array<string, array{PeranBawaan}>
     */
    public static function perananTanpaIzin(): array
    {
        return [
            'Operator' => [PeranBawaan::Operator],
            'Kepala RA' => [PeranBawaan::KepalaRa],
            'Bendahara' => [PeranBawaan::Bendahara],
            'Guru' => [PeranBawaan::Guru],
            'Wali' => [PeranBawaan::Wali],
        ];
    }

    #[DataProvider('perananTanpaIzin')]
    public function test_peran_tanpa_izin_akun_staf_ditolak_di_setiap_action(PeranBawaan $peran): void
    {
        $pelaku = Akun::factory()->berperan($peran)->create();
        $sasaran = $this->guruAktif();
        $nonaktif = Akun::factory()->nonaktifManual()->berperan(PeranBawaan::Guru)->create();
        $belum = Akun::factory()->belumAktif()->berperan(PeranBawaan::Guru)->create();
        $jumlahAkun = Akun::query()->count();
        $jumlahLog = LogAktivitas::query()->count();

        foreach ([
            fn () => app(BuatAkunStaf::class)->handle($pelaku, $this->isian()),
            fn () => app(UbahAkunStaf::class)->handle($pelaku, $sasaran, $this->isian(['email' => $sasaran->email])),
            fn () => app(NonaktifkanAkunStaf::class)->handle($pelaku, $sasaran),
            fn () => app(AktifkanKembaliAkunStaf::class)->handle($pelaku, $nonaktif),
            fn () => app(KirimUlangTautanAktivasiStaf::class)->handle($pelaku, $belum),
            fn () => app(SalinTautanAktivasiStaf::class)->handle($pelaku, $belum),
        ] as $tindakan) {
            try {
                $tindakan();
                $this->fail('Peran tanpa izin akun_staf.kelola seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertSame($jumlahAkun, Akun::query()->count());
        $this->assertSame($jumlahLog, LogAktivitas::query()->count());
        $this->assertSame(Akun::STATUS_AKTIF, $sasaran->fresh()->status);
    }
}
