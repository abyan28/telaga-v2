<?php

namespace Tests\Feature\Auth;

use App\Jobs\KirimEmailJob;
use App\Models\KecocokanOrang;
use App\Models\Orang;
use App\Models\Pengguna;
use App\Support\Rbac\RoleBawaan;
use Database\Seeders\PengaturanSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class DaftarDanVerifikasiTest extends TestCase
{
    use RefreshDatabase;

    private const SANDI = 'kata-sandi-kuat-123';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([PengaturanSeeder::class, RbacSeeder::class]);
        Queue::fake();
    }

    private function daftar(array $ganti = [])
    {
        return $this->post(route('daftar.simpan'), array_merge([
            'nama_lengkap' => 'siti aminah',
            'email' => 'Siti@Example.com',
            'password' => self::SANDI,
            'password_confirmation' => self::SANDI,
        ], $ganti));
    }

    private function kodeTerakhir(): string
    {
        return Queue::pushed(KirimEmailJob::class)->last()->mailable->kode;
    }

    public function test_pendaftaran_membuat_orang_akun_profil_wali_dan_role_wali(): void
    {
        $this->daftar()->assertRedirect(route('verification.notice'));

        $pengguna = Pengguna::query()->where('email', 'siti@example.com')->sole();
        $this->assertSame('SITI AMINAH', $pengguna->orang->nama_lengkap);
        $this->assertNull($pengguna->email_verified_at);
        $this->assertTrue($pengguna->aktif());
        $this->assertSame([RoleBawaan::WALI_MURID], $pengguna->kodeRole());
        $this->assertNotNull($pengguna->orang->profilWali);
        $this->assertDatabaseHas('audit_log', ['aksi' => 'akun.daftar']);
        Queue::assertPushed(KirimEmailJob::class);
    }

    public function test_pendaftaran_tidak_menerima_role_atau_orang_dari_input(): void
    {
        $this->daftar(['role' => 'admin_utama', 'id_orang' => 1, 'status_akun' => 'aktif']);

        $pengguna = Pengguna::query()->where('email', 'siti@example.com')->sole();
        $this->assertSame([RoleBawaan::WALI_MURID], $pengguna->kodeRole());
    }

    public function test_respons_pendaftaran_sama_untuk_email_baru_dan_email_terdaftar(): void
    {
        Pengguna::factory()->create(['email' => 'ada@example.com']);

        $baru = $this->daftar(['email' => 'baru@example.com']);
        $ada = $this->daftar(['email' => 'ada@example.com']);

        $this->assertSame($baru->getStatusCode(), $ada->getStatusCode());
        $this->assertSame($baru->headers->get('Location'), $ada->headers->get('Location'));
        $ada->assertSessionHasNoErrors();
        $this->assertSame(1, Pengguna::query()->where('email', 'ada@example.com')->count());
    }

    public function test_kata_sandi_pendek_ditolak(): void
    {
        $this->daftar(['password' => 'pendek1', 'password_confirmation' => 'pendek1'])->assertSessionHasErrors('password');
        $this->assertDatabaseCount('pengguna', 0);
    }

    public function test_kemungkinan_kecocokan_ditandai_tanpa_penggabungan_otomatis(): void
    {
        $guru = Orang::factory()->create(['nama_lengkap' => 'SITI AMINAH']);

        $this->daftar();

        $baru = Pengguna::query()->where('email', 'siti@example.com')->sole()->orang;
        $this->assertNotSame($guru->id_orang, $baru->id_orang);
        $kecocokan = KecocokanOrang::query()->sole();
        $this->assertSame($baru->id_orang, $kecocokan->id_orang_baru);
        $this->assertSame($guru->id_orang, $kecocokan->id_orang_kandidat);
        $this->assertSame('menunggu', $kecocokan->status);
        $this->assertDatabaseCount('orang', 2);
    }

    public function test_verifikasi_otp_benar_menandai_email_terverifikasi(): void
    {
        $this->daftar();
        $kode = $this->kodeTerakhir();

        $this->post(route('verification.verify'), ['kode' => $kode])
            ->assertRedirect(route('login'))
            ->assertSessionHas('sukses');

        $this->assertNotNull(Pengguna::query()->where('email', 'siti@example.com')->sole()->email_verified_at);

        $this->post(route('login.store'), ['email' => 'siti@example.com', 'password' => self::SANDI])
            ->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_otp_salah_ditolak_dan_email_tetap_belum_terverifikasi(): void
    {
        $this->daftar();
        $kode = $this->kodeTerakhir();
        $salah = $kode === '000000' ? '111111' : '000000';

        $this->post(route('verification.verify'), ['kode' => $salah])->assertSessionHasErrors('kode');

        $this->assertNull(Pengguna::query()->where('email', 'siti@example.com')->sole()->email_verified_at);
    }

    public function test_kirim_ulang_dibatasi_jeda_60_detik(): void
    {
        $this->daftar();

        $this->post(route('verification.send'))->assertSessionHasErrors('kode');

        $this->travel(61)->seconds();
        $this->post(route('verification.send'))->assertSessionHasNoErrors();
    }

    public function test_verifikasi_tanpa_sesi_tertunda_diarahkan_ke_login(): void
    {
        $this->get(route('verification.notice'))->assertRedirect(route('login'));
    }
}
