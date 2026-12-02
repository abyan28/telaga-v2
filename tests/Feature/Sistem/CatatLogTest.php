<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\MasukAkun;
use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;
use Tests\TestCase;

/**
 * Pencatat log aktivitas, sifat tidak dapat diubah, dan pencatatan login (alur 2).
 */
class CatatLogTest extends TestCase
{
    use RefreshDatabase;

    private function catat(): CatatLog
    {
        return app(CatatLog::class);
    }

    public function test_baris_log_terisi_lengkap(): void
    {
        $pelaku = Akun::factory()->create();
        $subjek = Akun::factory()->create(['nama' => 'Budi']);
        $kelompok = (string) Str::uuid();

        $log = $this->catat()->handle(
            AksiLog::Ubah,
            'mengubah nama akun Budi',
            $subjek,
            nilaiLama: ['nama' => 'Bud'],
            nilaiBaru: ['nama' => 'Budi'],
            dataTambahan: ['sumber' => 'uji'],
            pelaku: $pelaku,
            kodeKelompok: $kelompok,
        );

        $log = $log->fresh();
        $this->assertSame($pelaku->id, $log->akun_id);
        $this->assertSame('ubah', $log->aksi);
        $this->assertSame('akun', $log->subjek_tipe);
        $this->assertSame($subjek->id, $log->subjek_id);
        $this->assertSame('mengubah nama akun Budi', $log->keterangan);
        $this->assertSame(['nama' => 'Bud'], $log->nilai_lama);
        $this->assertSame(['nama' => 'Budi'], $log->nilai_baru);
        $this->assertSame(['sumber' => 'uji'], $log->data_tambahan);
        $this->assertSame($kelompok, $log->kode_kelompok);
        $this->assertTrue($log->created_at->isSameMinute(now()));
        $this->assertSame('Ubah data', $log->labelAksi());
    }

    public function test_kode_aksi_di_luar_enum_diterima_dan_ditampilkan_apa_adanya(): void
    {
        $log = $this->catat()->handle('pembayaran.verifikasi', 'memverifikasi pembayaran');

        $this->assertSame('pembayaran.verifikasi', $log->fresh()->aksi);
        $this->assertSame('pembayaran.verifikasi', $log->labelAksi());
    }

    public function test_pelaku_diambil_dari_akun_yang_sedang_masuk_atau_diberikan(): void
    {
        $masuk = Akun::factory()->create();
        $lain = Akun::factory()->create();

        $this->assertNull($this->catat()->handle(AksiLog::Tambah, 'tugas otomatis')->akun_id);

        $this->actingAs($masuk);
        $this->assertSame($masuk->id, $this->catat()->handle(AksiLog::Tambah, 'oleh yang masuk')->akun_id);
        $this->assertSame($lain->id, $this->catat()->handle(AksiLog::Tambah, 'oleh orang lain', pelaku: $lain)->akun_id);
    }

    public function test_ip_dan_user_agent_diambil_dari_permintaan(): void
    {
        $this->app['request']->server->set('REMOTE_ADDR', '203.0.113.7');
        $this->app['request']->headers->set('User-Agent', str_repeat('x', 400));

        $log = $this->catat()->handle(AksiLog::Tambah, 'uji')->fresh();

        $this->assertSame('203.0.113.7', $log->ip);
        $this->assertSame(255, strlen((string) $log->user_agent));
    }

    public function test_kolom_rahasia_dibuang_di_semua_tingkat(): void
    {
        $log = $this->catat()->handle(
            AksiLog::Ubah,
            'uji',
            nilaiLama: ['nama' => 'A', 'password' => 'rahasia-1', 'remember_token' => 'abc'],
            nilaiBaru: ['nama' => 'B', 'Kata_Sandi_Baru' => 'rahasia-2', 'bersarang' => ['token_hash' => 'x', 'aman' => 1]],
            dataTambahan: ['identitas' => 'budi', 'token' => 'tt', 'secret_key' => 'ss'],
        )->fresh();

        $this->assertSame(['nama' => 'A'], $log->nilai_lama);
        $this->assertSame(['nama' => 'B', 'bersarang' => ['aman' => 1]], $log->nilai_baru);
        $this->assertSame(['identitas' => 'budi'], $log->data_tambahan);
        $this->assertStringNotContainsString('rahasia', json_encode($log->getAttributes()));
    }

    public function test_bandingkan_hanya_mengambil_kolom_yang_berubah(): void
    {
        [$lama, $baru] = $this->catat()->bandingkan(
            ['nama' => 'A', 'email' => 'a@x.test', 'hapus' => 1, 'password' => 'x'],
            ['nama' => 'B', 'email' => 'a@x.test', 'tambah' => 2, 'password' => 'y'],
        );

        $this->assertSame(['nama' => 'A', 'hapus' => 1, 'tambah' => null], $lama);
        $this->assertSame(['nama' => 'B', 'hapus' => null, 'tambah' => 2], $baru);

        $this->assertSame([[], []], $this->catat()->bandingkan(['a' => 1], ['a' => 1]));
    }

    public function test_baris_log_tidak_dapat_diubah_atau_dihapus(): void
    {
        $log = $this->catat()->handle(AksiLog::Tambah, 'asli');

        try {
            $log->update(['keterangan' => 'diubah']);
            $this->fail('Perubahan seharusnya ditolak.');
        } catch (LogicException $galat) {
            $this->assertSame('Log aktivitas tidak dapat diubah.', $galat->getMessage());
        }

        try {
            $log->delete();
            $this->fail('Penghapusan seharusnya ditolak.');
        } catch (LogicException $galat) {
            $this->assertSame('Log aktivitas tidak dapat dihapus.', $galat->getMessage());
        }

        $this->assertSame('asli', $log->fresh()->keterangan);
        $this->assertSame(1, LogAktivitas::count());
    }

    public function test_login_berhasil_dan_logout_dicatat_satu_kali(): void
    {
        $akun = Akun::factory()->create(['username' => 'budi']);

        app(MasukAkun::class)->handle('budi', 'password', false, '198.51.100.2');
        Auth::guard('web')->logout();

        $baris = LogAktivitas::query()->orderBy('id')->get();
        $this->assertSame(['login', 'logout'], $baris->pluck('aksi')->all());
        $this->assertSame([$akun->id, $akun->id], $baris->pluck('akun_id')->all());
    }

    public function test_login_gagal_akun_dikenal_dan_tidak_dikenal(): void
    {
        $akun = Akun::factory()->create(['username' => 'budi']);

        foreach (['budi', 'tidak.ada'] as $identitas) {
            try {
                app(MasukAkun::class)->handle($identitas, 'salah-total', false, '198.51.100.2');
            } catch (ValidationException) {
                // Diharapkan: pesan gagal yang sama untuk keduanya.
            }
        }

        $baris = LogAktivitas::query()->orderBy('id')->get();
        $this->assertSame(['login_gagal', 'login_gagal'], $baris->pluck('aksi')->all());
        $this->assertSame($akun->id, $baris[0]->akun_id);
        $this->assertNull($baris[1]->akun_id);
        $this->assertSame(['identitas' => 'budi'], $baris[0]->data_tambahan);
        $this->assertSame(['identitas' => 'tidak.ada'], $baris[1]->data_tambahan);
        $this->assertStringNotContainsString('salah-total', json_encode($baris->toArray()));
    }

    public function test_logout_tanpa_pengguna_tidak_dicatat(): void
    {
        Auth::guard('web')->logout();

        $this->assertSame(0, LogAktivitas::count());
    }
}
