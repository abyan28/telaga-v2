<?php

namespace Tests\Feature\Ppdb;

use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Enums\Sistem\PeranBawaan;
use App\Http\SesiAkun;
use App\Livewire\Ppdb\DaftarAkunPpdb;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Notifications\Ppdb\AkunSudahAda;
use App\Notifications\Sistem\AkunDinonaktifkan;
use App\Notifications\Sistem\TautanAktivasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Pendaftaran akun calon wali dari halaman publik PPDB dan halaman awalnya setelah masuk (alur 3 dan 5, spec 4.2).
 */
class AkunCalonWaliTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    private PeriodePpdb $periode;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        $this->palsukanLayananLuar();
        Notification::fake();

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->periode = $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
    }

    /**
     * Mengirim formulir pendaftaran akun.
     *
     * @return Testable<DaftarAkunPpdb>
     */
    private function daftar(string $email, string $nama = 'Siti Aminah', string $noHp = '081234567890'): Testable
    {
        return Livewire::test(DaftarAkunPpdb::class)
            ->set('nama', $nama)
            ->set('email', $email)
            ->set('no_hp', $noHp)
            ->set('turnstile', 'jawaban-uji')
            ->call('kirim');
    }

    public function test_email_baru_membuat_akun_belum_aktif_tanpa_peran_dan_mengirim_aktivasi(): void
    {
        $this->daftar('Siti@Contoh.TEST')->assertHasNoErrors()->assertSee('Silakan cek email Anda');

        $akun = Akun::query()->where('email', 'siti@contoh.test')->sole();
        $this->assertSame(Akun::STATUS_BELUM_AKTIF, $akun->status);
        $this->assertSame('Siti Aminah', $akun->nama);
        $this->assertNotSame('', (string) $akun->username);
        $this->assertSame(0, $akun->peran()->count());
        Notification::assertSentTo($akun, TautanAktivasi::class, function (TautanAktivasi $n) use ($akun): bool {
            $isi = implode(' ', $n->toMail($akun)->introLines);

            return $n->jenis === JenisToken::Aktivasi
                && str_contains($isi, 'Terima kasih sudah mendaftar PPDB')
                && ! str_contains($isi, 'dibuatkan oleh sekolah');
        });
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => AksiLog::Tambah->value, 'subjek_tipe' => 'akun', 'subjek_id' => $akun->id, 'akun_id' => $akun->id]);
    }

    public function test_email_lama_mendapat_email_sesuai_keadaannya_tanpa_akun_kedua(): void
    {
        $aktif = Akun::factory()->create(['email' => 'aktif@contoh.test']);
        $belumAktif = Akun::factory()->create(['email' => 'belum@contoh.test', 'status' => Akun::STATUS_BELUM_AKTIF, 'password' => null]);
        $otomatis = Akun::factory()->create(['email' => 'otomatis@contoh.test', 'status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_OTOMATIS]);
        $manual = Akun::factory()->create(['email' => 'manual@contoh.test', 'status' => Akun::STATUS_NONAKTIF, 'nonaktif_karena' => Akun::NONAKTIF_MANUAL]);
        $jumlah = Akun::query()->count();

        foreach (['aktif', 'belum', 'otomatis', 'manual'] as $nama) {
            $this->daftar("{$nama}@contoh.test", 'Nama Baru')->assertHasNoErrors()->assertSee($nama === 'aktif' ? 'Email ini sudah punya akun. Silakan masuk.' : 'Silakan cek email Anda');
        }

        $this->assertSame($jumlah, Akun::query()->count());
        $this->assertSame($aktif->nama, $aktif->fresh()?->nama);
        Notification::assertSentTo($aktif, AkunSudahAda::class);
        Notification::assertNotSentTo($aktif, TautanAktivasi::class);
        Notification::assertSentTo($belumAktif, TautanAktivasi::class, fn (TautanAktivasi $n): bool => $n->jenis === JenisToken::Aktivasi);
        Notification::assertSentTo($otomatis, TautanAktivasi::class, fn (TautanAktivasi $n): bool => $n->jenis === JenisToken::AktivasiUlang);
        Notification::assertSentTo($manual, AkunDinonaktifkan::class, fn (AkunDinonaktifkan $n): bool => $n->dariPpdb);
    }

    public function test_turnstile_wajib_lolos(): void
    {
        $this->palsukanLayananLuar(turnstileLolos: false);

        $this->daftar('siti@contoh.test')->assertHasErrors('turnstile')->assertDontSee('Silakan cek email Anda');

        $this->assertDatabaseMissing('akun', ['email' => 'siti@contoh.test']);
    }

    public function test_batas_formulir_email_menahan_email_dan_layar_menyebut_waktu_tunggu(): void
    {
        Akun::factory()->create(['email' => 'aktif@contoh.test']);

        foreach (range(1, 7) as $ke) {
            $this->daftar('aktif@contoh.test')->assertSee($ke <= 5 ? 'Email ini sudah punya akun. Silakan masuk.' : 'Terlalu banyak permintaan. Coba lagi dalam 60 menit.');
        }

        Notification::assertSentTimes(AkunSudahAda::class, 5);
    }

    public function test_tanpa_periode_dibuka_formulir_tidak_tampil_dan_akun_tidak_dibuat(): void
    {
        $this->periode->update(['status' => StatusPeriodePpdb::Ditutup]);

        $this->get(route('ppdb.daftar'))->assertOk()->assertSee('Pendaftaran belum dibuka.')->assertDontSee('Nama Lengkap Orang Tua');
        $this->daftar('siti@contoh.test')->assertHasErrors('email');

        $this->assertDatabaseMissing('akun', ['email' => 'siti@contoh.test']);
        Notification::assertNothingSent();
    }

    public function test_kartu_tanpa_keterangan_periode_syarat_dan_daftar_dokumen_dan_akun_yang_masuk_dialihkan(): void
    {
        // Keterangan periode, syarat usia, dan daftar dokumen sudah ada di landing page (Task 11.2).
        $this->get(route('ppdb.daftar'))->assertOk()
            ->assertSee('Nama Lengkap Orang Tua')
            ->assertDontSee('PPDB 2027/2028')
            ->assertDontSee('lahir 1 Juni 2021 sampai 30 Juni 2023')
            ->assertDontSee('Siapkan:')
            ->assertDontSee('Kartu Keluarga');

        $this->actingAs(Akun::factory()->create())->get(route('ppdb.daftar'))->assertRedirect(route('portal.pendaftaran'));
    }

    public function test_halaman_awal_calon_wali_adalah_menu_pendaftaran(): void
    {
        $calon = Akun::factory()->create();
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $wali->anak()->attach(Murid::factory()->create()->id);
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();

        $this->assertSame(route('portal.pendaftaran'), SesiAkun::halamanAwal($calon));
        $this->assertSame(route('portal.beranda'), SesiAkun::halamanAwal($wali));
        $this->assertSame(url('/staf'), SesiAkun::halamanAwal($operator));
    }

    public function test_nomor_hp_wajib_tersimpan_dan_tidak_mengubah_akun_yang_ada(): void
    {
        Notification::fake();

        $this->daftar('siti@contoh.test', noHp: '')->assertHasErrors(['no_hp']);
        $this->assertDatabaseMissing('akun', ['email' => 'siti@contoh.test']);

        $this->daftar('siti@contoh.test')->assertHasNoErrors();
        $this->assertDatabaseHas('akun', ['email' => 'siti@contoh.test', 'no_hp' => '081234567890']);

        // Formulirnya publik: siapa pun yang tahu email orang lain tidak boleh mengisi nomor HP akunnya.
        $lama = Akun::factory()->create(['email' => 'lama@contoh.test', 'no_hp' => null]);
        $this->daftar('lama@contoh.test', noHp: '089999999999')->assertHasNoErrors();
        $this->assertNull($lama->fresh()->no_hp);
    }
}
