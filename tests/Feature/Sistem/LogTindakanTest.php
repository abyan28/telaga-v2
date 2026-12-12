<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AktifkanAkun;
use App\Actions\Sistem\AturPeranAkun;
use App\Actions\Sistem\AturUlangKataSandi;
use App\Actions\Sistem\BuatTautanAktivasi;
use App\Actions\Sistem\GantiKataSandi;
use App\Actions\Sistem\GantiUsername;
use App\Actions\Sistem\HapusPeran;
use App\Actions\Sistem\KeluarDariPerangkatLain;
use App\Actions\Sistem\KirimTautanAktivasi;
use App\Actions\Sistem\KirimTautanAktivasiUlang;
use App\Actions\Sistem\KonfirmasiGantiEmail;
use App\Actions\Sistem\MintaGantiEmail;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Models\Sistem\Peran;
use App\Notifications\Sistem\TautanAturUlangKataSandi;
use App\Notifications\Sistem\TautanGantiEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * Setiap tindakan 1.1 dan 1.3 yang wajib dicatat menulis satu baris log (alur 2, spec 1.2).
 */
class LogTindakanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->palsukanLayananLuar();
        Notification::fake();
    }

    /**
     * Baris log terakhir yang ada, atau gagal jika log masih kosong.
     */
    private function logTerakhir(): LogAktivitas
    {
        return LogAktivitas::query()->latest('id')->firstOrFail();
    }

    private function admin(): Akun
    {
        return Akun::factory()->berperan(PeranBawaan::Admin)->create(['nama' => 'Admin Uji']);
    }

    public function test_peran_baru_dicatat_dengan_izinnya(): void
    {
        $admin = $this->admin();

        $peran = app(SimpanPeran::class)->handle($admin, null, 'Staf TU', ['surat.kelola', 'murid.lihat']);

        $log = $this->logTerakhir();
        $this->assertSame('tambah', $log->aksi);
        $this->assertSame('peran', $log->subjek_tipe);
        $this->assertSame($peran->id, $log->subjek_id);
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertSame(['nama' => 'Staf TU', 'izin' => ['murid.lihat', 'surat.kelola']], $log->nilai_baru);
        $this->assertNull($log->nilai_lama);
    }

    public function test_perubahan_peran_mencatat_nilai_lama_dan_baru_dan_tanpa_perubahan_tidak_dicatat(): void
    {
        $admin = $this->admin();
        $peran = app(SimpanPeran::class)->handle($admin, null, 'Staf TU', ['murid.lihat']);
        $jumlah = LogAktivitas::count();

        app(SimpanPeran::class)->handle($admin, $peran, 'Staf TU', ['murid.lihat']);
        $this->assertSame($jumlah, LogAktivitas::count());

        app(SimpanPeran::class)->handle($admin, $peran->fresh(), 'Staf TU Utama', ['surat.kelola', 'murid.lihat']);

        $log = $this->logTerakhir();
        $this->assertSame('ubah', $log->aksi);
        $this->assertSame(['nama' => 'Staf TU', 'izin' => ['murid.lihat']], $log->nilai_lama);
        $this->assertSame(['nama' => 'Staf TU Utama', 'izin' => ['murid.lihat', 'surat.kelola']], $log->nilai_baru);
        $this->assertStringContainsString('menambah 1 izin, mencabut 0 izin', $log->keterangan);
    }

    public function test_peran_yang_ditolak_tidak_dicatat(): void
    {
        $this->expectException(ValidationException::class);

        try {
            app(SimpanPeran::class)->handle($this->admin(), null, '', []);
        } finally {
            $this->assertSame(0, LogAktivitas::count());
        }
    }

    public function test_penghapusan_peran_dicatat_dengan_nilai_lamanya(): void
    {
        $admin = $this->admin();
        $peran = app(SimpanPeran::class)->handle($admin, null, 'Sementara', ['murid.lihat']);

        app(HapusPeran::class)->handle($admin, $peran);

        $log = $this->logTerakhir();
        $this->assertSame('hapus', $log->aksi);
        $this->assertSame($peran->id, $log->subjek_id);
        $this->assertSame(['nama' => 'Sementara', 'izin' => ['murid.lihat']], $log->nilai_lama);
        $this->assertDatabaseMissing('peran', ['id' => $peran->id]);
    }

    public function test_peran_yang_tidak_jadi_dihapus_tidak_dicatat(): void
    {
        $this->expectException(ValidationException::class);

        try {
            // Peran Admin dikunci sehingga tidak dapat dihapus.
            app(HapusPeran::class)->handle($this->admin(), Peran::bawaan(PeranBawaan::Admin));
        } finally {
            $this->assertSame(0, LogAktivitas::count());
        }
    }

    public function test_pemberian_peran_akun_dicatat_jika_berubah(): void
    {
        $admin = $this->admin();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create(['nama' => 'Bu Siti']);
        $operator = Peran::bawaan(PeranBawaan::Operator);

        app(AturPeranAkun::class)->handle($admin, $guru, [$operator->id]);

        $log = $this->logTerakhir();
        $this->assertSame('akun.peran_atur', $log->aksi);
        $this->assertSame($guru->id, $log->subjek_id);
        $this->assertSame($admin->id, $log->akun_id);
        $this->assertSame(['peran' => [Peran::bawaan(PeranBawaan::Guru)->nama]], $log->nilai_lama);
        $this->assertSame(['peran' => [$operator->nama]], $log->nilai_baru);

        $jumlah = LogAktivitas::count();
        app(AturPeranAkun::class)->handle($admin, $guru->fresh(), [$operator->id]);
        $this->assertSame($jumlah, LogAktivitas::count());
    }

    public function test_pelepasan_admin_terakhir_ditolak_dan_tidak_dicatat(): void
    {
        $admin = $this->admin();

        try {
            app(AturPeranAkun::class)->handle($admin, $admin, [Peran::bawaan(PeranBawaan::Guru)->id]);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(0, LogAktivitas::count());
        }
    }

    public function test_pembuatan_admin_lewat_perintah_dicatat_tanpa_kata_sandi(): void
    {
        $this->artisan('telaga:buat-admin')
            ->expectsQuestion('Nama', 'Pemilik Projek')
            ->expectsQuestion('Email', 'pemilik@contoh.test')
            ->expectsQuestion('Nomor HP', '081234567890')
            ->expectsQuestion('Kata sandi (minimal 8 karakter)', 'telaga-aman-2027')
            ->assertSuccessful();

        $log = $this->logTerakhir();
        $this->assertSame('akun.admin_dibuat', $log->aksi);
        $this->assertNull($log->akun_id);
        $this->assertSame('pemilik@contoh.test', $log->nilai_baru['email']);
        $this->assertStringNotContainsString('telaga-aman-2027', json_encode($log->getAttributes()));
    }

    public function test_pengiriman_tautan_aktivasi_dan_aktivasi_ulang_dicatat(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $belumAktif = Akun::factory()->belumAktif()->create();
        $nonaktif = Akun::factory()->nonaktifOtomatis()->create();
        $this->actingAs($operator);

        app(KirimTautanAktivasi::class)->handle($belumAktif);
        $log = $this->logTerakhir();
        $this->assertSame('akun.tautan_aktivasi_kirim', $log->aksi);
        $this->assertSame($belumAktif->id, $log->subjek_id);
        $this->assertSame($operator->id, $log->akun_id);
        $this->assertSame(['jenis' => 'aktivasi'], $log->data_tambahan);

        app(KirimTautanAktivasiUlang::class)->handle($nonaktif);
        $log = $this->logTerakhir();
        $this->assertSame(['jenis' => 'aktivasi_ulang'], $log->data_tambahan);
        $this->assertSame($nonaktif->id, $log->subjek_id);
    }

    public function test_tautan_aktivasi_tidak_memuat_token_di_log(): void
    {
        $belumAktif = Akun::factory()->belumAktif()->create();

        app(KirimTautanAktivasi::class)->handle($belumAktif);

        $token = (string) DB::table('token_akun')->value('token_hash');
        $this->assertStringNotContainsString($token, json_encode($this->logTerakhir()->getAttributes()));
    }

    public function test_aktivasi_akun_dicatat_dengan_pelaku_akun_itu_sendiri(): void
    {
        $akun = Akun::factory()->belumAktif()->create(['email' => 'siti@contoh.test']);
        $token = basename((string) parse_url(app(BuatTautanAktivasi::class)->handle($akun), PHP_URL_PATH));

        app(AktifkanAkun::class)->handle($token, ['username' => 'bu.siti', 'kata_sandi' => 'kebun-mangga-77', 'kata_sandi_confirmation' => 'kebun-mangga-77']);

        $log = $this->logTerakhir();
        $this->assertSame('akun.aktivasi', $log->aksi);
        $this->assertSame($akun->id, $log->akun_id);
        $this->assertSame($akun->id, $log->subjek_id);
        $this->assertSame(['status' => 'belum_aktif', 'username' => 'siti'], $log->nilai_lama);
        $this->assertSame(['status' => 'aktif', 'username' => 'bu.siti'], $log->nilai_baru);
        $this->assertStringNotContainsString('kebun-mangga-77', json_encode($log->getAttributes()));
    }

    public function test_atur_ulang_dan_ganti_kata_sandi_dicatat_tanpa_isinya(): void
    {
        $akun = Akun::factory()->create(['email' => 'siti@contoh.test']);

        app(GantiKataSandi::class)->handle($akun, ['kata_sandi_lama' => 'password', 'kata_sandi' => 'sandi-baru-2027', 'kata_sandi_confirmation' => 'sandi-baru-2027'], null);
        $log = $this->logTerakhir();
        $this->assertSame('akun.kata_sandi_ganti', $log->aksi);
        $this->assertSame($akun->id, $log->akun_id);

        $akun->sendPasswordResetNotification(app('auth.password.broker')->createToken($akun));
        $token = '';
        Notification::assertSentTo($akun, TautanAturUlangKataSandi::class, function (TautanAturUlangKataSandi $n) use (&$token) {
            $token = $n->token;

            return true;
        });

        app(AturUlangKataSandi::class)->handle($token, $akun->email, ['kata_sandi' => 'sandi-lain-2028', 'kata_sandi_confirmation' => 'sandi-lain-2028']);
        $log = $this->logTerakhir();
        $this->assertSame('akun.kata_sandi_atur_ulang', $log->aksi);
        $this->assertSame($akun->id, $log->akun_id);

        foreach (LogAktivitas::all() as $baris) {
            $this->assertStringNotContainsString('sandi-baru-2027', json_encode($baris->getAttributes()));
            $this->assertStringNotContainsString('sandi-lain-2028', json_encode($baris->getAttributes()));
        }
    }

    public function test_permintaan_dan_konfirmasi_ganti_email_dicatat(): void
    {
        $akun = Akun::factory()->create(['email' => 'lama@contoh.test']);

        app(MintaGantiEmail::class)->handle($akun, ['email_baru' => 'baru@contoh.test', 'kata_sandi' => 'password']);
        $log = $this->logTerakhir();
        $this->assertSame('akun.email_minta', $log->aksi);
        $this->assertSame(['email_lama' => 'lama@contoh.test', 'email_baru' => 'baru@contoh.test'], $log->data_tambahan);

        $token = '';
        Notification::assertSentTo(new AnonymousNotifiable, TautanGantiEmail::class, function (TautanGantiEmail $n) use (&$token) {
            $token = basename((string) parse_url($n->url, PHP_URL_PATH));

            return true;
        });

        app(KonfirmasiGantiEmail::class)->handle($token);
        $log = $this->logTerakhir();
        $this->assertSame('akun.email_ganti', $log->aksi);
        $this->assertSame(['email' => 'lama@contoh.test'], $log->nilai_lama);
        $this->assertSame(['email' => 'baru@contoh.test'], $log->nilai_baru);
        $this->assertSame($akun->id, $log->akun_id);
    }

    public function test_ganti_username_dicatat_hanya_jika_berubah(): void
    {
        $akun = Akun::factory()->create(['username' => 'siti']);

        app(GantiUsername::class)->handle($akun, 'siti');
        $this->assertSame(0, LogAktivitas::count());

        app(GantiUsername::class)->handle($akun, 'Bu.Siti');
        $log = $this->logTerakhir();
        $this->assertSame('akun.username_ganti', $log->aksi);
        $this->assertSame(['username' => 'siti'], $log->nilai_lama);
        $this->assertSame(['username' => 'bu.siti'], $log->nilai_baru);
    }

    public function test_keluar_dari_semua_perangkat_dicatat(): void
    {
        $akun = Akun::factory()->create();

        app(KeluarDariPerangkatLain::class)->handle($akun, 'password', null);

        $log = $this->logTerakhir();
        $this->assertSame('akun.keluar_semua_perangkat', $log->aksi);
        $this->assertSame($akun->id, $log->akun_id);
    }

    public function test_kata_sandi_salah_tidak_dicatat_sebagai_tindakan_berhasil(): void
    {
        $akun = Akun::factory()->create();

        try {
            app(KeluarDariPerangkatLain::class)->handle($akun, 'salah', null);
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException) {
            $this->assertSame(0, LogAktivitas::count());
        }
    }
}
