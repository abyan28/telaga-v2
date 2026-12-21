<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\KelolaNotifikasiAkun;
use App\Actions\Sistem\SimpanPengaturan;
use App\Actions\Sistem\SimpanPeran;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\PeranBawaan;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Keuangan\TagihanBaru;
use App\Support\PenerimaNotifikasi;
use App\Support\Pengaturan;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\NotifikasiUji;
use Tests\TestCase;

/**
 * Kelas dasar notifikasi, pencari penerima, dan pengelolaan notifikasi milik akun (spec 1.6).
 */
class NotifikasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kejadian_tanpa_email_hanya_lewat_saluran_database(): void
    {
        $notifikasi = new NotifikasiUji;

        $this->assertSame(['database'], $notifikasi->via(new Akun));
        $this->assertSame(['database', 'mail'], (new NotifikasiUji(denganEmail: true))->via(new Akun));
    }

    public function test_notifikasi_di_sistem_tersimpan_langsung_dan_email_menunggu_antrean_massal(): void
    {
        Config::set('queue.default', 'database');
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        Notification::send($wali, new NotifikasiUji(denganEmail: true));

        // Tersimpan langsung walaupun pekerja antrean belum berjalan.
        $this->assertSame(1, $wali->notifications()->count());
        // Email masuk antrean massal, bukan menunggu bersama notifikasi di sistem.
        $this->assertSame(1, DB::table('jobs')->count());
        $this->assertSame('massal', DB::table('jobs')->value('queue'));
    }

    public function test_kejadian_tanpa_email_tidak_membuat_pekerjaan_antrean(): void
    {
        Config::set('queue.default', 'database');
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        Notification::send($wali, new NotifikasiUji);

        $this->assertSame(1, $wali->notifications()->count());
        $this->assertSame(0, DB::table('jobs')->count());
    }

    public function test_isi_notifikasi_berformat_filament_dan_memuat_alamat_tujuan(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        Notification::send($wali, new NotifikasiUji);

        $data = $wali->notifications()->firstOrFail()->data;
        $this->assertSame('filament', $data['format']);
        $this->assertSame('Tagihan baru', $data['title']);
        $this->assertSame('Tagihan SPP Desember sudah terbit.', $data['body']);
        $this->assertSame('/portal/tagihan', $data['url']);
        $this->assertSame('/portal/tagihan', $data['actions'][0]['url']);
        $this->assertTrue($data['actions'][0]['shouldMarkAsRead']);
    }

    public function test_notifikasi_tanpa_alamat_tujuan_tidak_punya_tombol(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        Notification::send($wali, new NotifikasiUji(urlUji: null));

        $data = $wali->notifications()->firstOrFail()->data;
        $this->assertNull($data['url']);
        $this->assertSame([], $data['actions']);
    }

    public function test_isi_email_memakai_judul_pesan_dan_nama_aplikasi(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $surat = (new NotifikasiUji(denganEmail: true))->toMail($wali);

        $this->assertSame('Tagihan baru', $surat->subject);
        $this->assertSame('Tagihan SPP Desember sudah terbit.', $surat->introLines[0]);
        $this->assertSame('Salam, TELAGA', $surat->salutation);
        $this->assertStringEndsWith('/portal/tagihan', $surat->actionUrl);
    }

    /**
     * Temuan gerbang 3.11 (T6): sapaan, catatan tombol, dan kaki email berbahasa Indonesia.
     */
    public function test_email_notifikasi_tanpa_kalimat_bahasa_inggris(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Bu Siti']);

        $html = (string) (new NotifikasiUji(denganEmail: true))->toMail($wali)->render();

        $this->assertStringContainsString("Assalamu'alaikum, Bu Siti", html_entity_decode($html, ENT_QUOTES));
        $this->assertStringContainsString('Jika tombol', html_entity_decode($html, ENT_QUOTES));
        $this->assertStringContainsString('Mohon tidak membalas email ini.', $html);

        foreach (['Hello!', 'having trouble', 'All rights reserved', 'Regards'] as $inggris) {
            $this->assertStringNotContainsString($inggris, $html);
        }
    }

    /**
     * Task 12.11: kepala memuat logo dan nama sekolah, kaki memuat nama dan alamat sekolah, tombol berwarna sistem.
     */
    public function test_email_memakai_logo_dan_identitas_sekolah(): void
    {
        Storage::fake('public');
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        $tanpaLogo = (string) (new NotifikasiUji(denganEmail: true))->toMail($wali)->render();
        $this->assertStringContainsString(rtrim((string) config('app.url'), '/').'/images/logo-ra.png', $tanpaLogo);

        app(SimpanPengaturan::class)->handle($admin, ['nama_sekolah' => 'RA Al Kautsar', 'alamat' => 'Jalan Melati 1', 'logo' => 'logo/sekolah.png']);
        $html = (string) (new NotifikasiUji(denganEmail: true))->toMail($wali)->render();

        $this->assertStringContainsString(rtrim((string) config('app.url'), '/').'/storage/logo/sekolah.png', $html);
        $this->assertStringNotContainsString('logo-ra.png', $html);
        $this->assertStringContainsString('RA Al Kautsar', $html);
        $this->assertStringContainsString('Jalan Melati 1', $html);
        $this->assertStringContainsString('#0e6b63', $html);
    }

    /**
     * Task 14.29: baris bantuan di kaki email mengikuti Pengaturan (WhatsApp), dan hilang bila nomornya kosong.
     */
    public function test_baris_bantuan_email_mengikuti_nomor_whatsapp_di_pengaturan(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $simpan = app(SimpanPengaturan::class);

        $simpan->handle($admin, ['kontak_whatsapp' => '081234567890']);
        $html = (string) (new NotifikasiUji(denganEmail: true))->toMail($wali)->render();
        $this->assertStringContainsString('Butuh bantuan? Hubungi sekolah di WhatsApp', $html);
        $this->assertStringContainsString('https://wa.me/6281234567890', $html);

        $kosong = \Mockery::mock(Pengaturan::class)->makePartial();
        $kosong->shouldReceive('nomorBantuan')->andReturn(null);
        $this->app->instance(Pengaturan::class, $kosong);
        $html = (string) (new NotifikasiUji(denganEmail: true))->toMail($wali)->render();
        $this->assertStringNotContainsString('Butuh bantuan?', $html);
        $this->assertStringContainsString('Mohon tidak membalas email ini.', $html);
    }

    /**
     * Task 14.29: email berdata memakai kotak rincian, dan nominalnya ditulis tanpa spasi (Rp250.000).
     */
    public function test_email_tagihan_baru_memuat_kotak_rincian(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create(['nama' => 'Bu Rina']);

        $surat = (new TagihanBaru('SPP Januari 2027', [['nama' => 'Aisyah', 'nominal' => 'Rp250.000']], '10/01/2027'))->toMail($wali);
        $html = (string) $surat->render();

        $this->assertStringContainsString('class="rincian"', $html);
        foreach (['SPP Januari 2027', 'Aisyah', 'Rp250.000', 'Jatuh Tempo', '10/01/2027', "Assalamu'alaikum, Bu Rina"] as $teks) {
            $this->assertStringContainsString($teks, html_entity_decode($html, ENT_QUOTES));
        }
        $this->assertStringNotContainsString('Rp 250.000', $html);
        $this->assertStringNotContainsString('Nama pengguna', $html);
    }

    /**
     * Task 14.29: email tanpa rincian tidak memakai kotak rincian.
     */
    public function test_email_tanpa_rincian_tidak_memakai_kotak(): void
    {
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();

        $html = (string) (new NotifikasiUji(denganEmail: true))->toMail($wali)->render();

        $this->assertStringNotContainsString('class="rincian"', $html);
    }

    public function test_admin_dicari_hanya_dari_akun_aktif_berperan_admin(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        Akun::factory()->berperan(PeranBawaan::Admin)->nonaktifOtomatis()->create();
        Akun::factory()->berperan(PeranBawaan::Admin)->belumAktif()->create();
        Akun::factory()->berperan(PeranBawaan::Guru)->create();

        $penerima = app(PenerimaNotifikasi::class)->admin();

        $this->assertSame([$admin->id], $penerima->modelKeys());
    }

    public function test_pemegang_izin_tidak_menyertakan_admin_yang_memegangnya_hanya_karena_peran_admin(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
        $guru = Akun::factory()->berperan(PeranBawaan::Guru)->create();
        $nonaktif = Akun::factory()->berperan(PeranBawaan::KepalaRa)->nonaktifOtomatis()->create();

        $penerima = app(PenerimaNotifikasi::class)->pemegangIzin(Izin::LogAktivitasLihat);

        $this->assertTrue($admin->can('log_aktivitas.lihat'));
        $this->assertSame([$kepala->id], $penerima->modelKeys());
        $this->assertNotContains($guru->id, $penerima->modelKeys());
        $this->assertNotContains($nonaktif->id, $penerima->modelKeys());
    }

    public function test_pemegang_izin_lewat_peran_buatan_dan_admin_yang_juga_memegang_peran_itu_ikut(): void
    {
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();
        $peran = app(SimpanPeran::class)->handle($admin, null, 'Staf Surat', ['surat.kelola']);
        $staf = Akun::factory()->create();
        $staf->peran()->attach($peran->id);
        $admin->peran()->attach($peran->id);
        $izin = Izin::from('surat.kelola');

        $penerima = app(PenerimaNotifikasi::class)->pemegangIzin($izin)->modelKeys();

        sort($penerima);
        $diharapkan = [$admin->id, $staf->id];
        sort($diharapkan);
        $this->assertSame($diharapkan, $penerima);
    }

    private function kirimKe(Akun $akun, string $judul = 'Satu', ?string $url = '/staf'): string
    {
        Notification::send($akun, new NotifikasiUji(judulUji: $judul, urlUji: $url));

        return (string) $akun->notifications()->latest()->first()?->id;
    }

    public function test_daftar_dan_jumlah_hanya_milik_akun_sendiri(): void
    {
        $kelola = app(KelolaNotifikasiAkun::class);
        $siti = Akun::factory()->create();
        $budi = Akun::factory()->create();
        $this->kirimKe($siti, 'Untuk Siti');
        $this->kirimKe($siti, 'Untuk Siti dua');
        $this->kirimKe($budi, 'Untuk Budi');

        $this->assertSame(2, $kelola->jumlahBelumDibaca($siti));
        $this->assertSame(1, $kelola->jumlahBelumDibaca($budi));
        $judul = $kelola->daftar($siti)->getCollection()->map(fn ($n) => $n->data['title'])->all();
        $this->assertEqualsCanonicalizing(['Untuk Siti', 'Untuk Siti dua'], $judul);
        $this->assertCount(1, $kelola->terbaru($budi));
    }

    public function test_tandai_dibaca_satu_dan_semua(): void
    {
        $kelola = app(KelolaNotifikasiAkun::class);
        $siti = Akun::factory()->create();
        $pertama = $this->kirimKe($siti, 'A');
        $this->kirimKe($siti, 'B');
        $this->kirimKe($siti, 'C');

        $kelola->tandaiDibaca($siti, $pertama);
        $this->assertSame(2, $kelola->jumlahBelumDibaca($siti));

        $kelola->tandaiSemuaDibaca($siti);
        $this->assertSame(0, $kelola->jumlahBelumDibaca($siti));
        $this->assertSame(3, $siti->notifications()->count());
    }

    public function test_akun_tidak_dapat_menandai_atau_membuka_notifikasi_milik_akun_lain(): void
    {
        $kelola = app(KelolaNotifikasiAkun::class);
        $siti = Akun::factory()->create();
        $budi = Akun::factory()->create();
        $milikSiti = $this->kirimKe($siti);

        foreach (['tandaiDibaca', 'buka'] as $method) {
            try {
                $kelola->{$method}($budi, $milikSiti);
                $this->fail("{$method} seharusnya ditolak.");
            } catch (ModelNotFoundException) {
                $this->assertSame(1, $kelola->jumlahBelumDibaca($siti));
            }
        }

        $kelola->tandaiSemuaDibaca($budi);
        $this->assertSame(1, $kelola->jumlahBelumDibaca($siti));
    }

    public function test_buka_menandai_dibaca_dan_mengembalikan_alamat_tujuan(): void
    {
        $kelola = app(KelolaNotifikasiAkun::class);
        $siti = Akun::factory()->create();
        $id = $this->kirimKe($siti, url: '/staf/email-gagal');

        $this->assertSame('/staf/email-gagal', $kelola->buka($siti, $id));
        $this->assertSame(0, $kelola->jumlahBelumDibaca($siti));
    }

    /**
     * @return array<string, array{string|null, string|null}>
     */
    public static function alamatTujuan(): array
    {
        return [
            'alamat dalam situs' => ['/portal/tagihan', '/portal/tagihan'],
            'host aplikasi' => ['http://localhost/portal/tagihan', 'http://localhost/portal/tagihan'],
            'situs lain' => ['https://jahat.test/x', null],
            'tanpa skema' => ['//jahat.test/x', null],
            'javascript' => ['javascript:alert(1)', null],
            'garis miring terbalik' => ['/\\jahat.test', null],
            'host mirip' => ['http://localhost.jahat.test/x', null],
            'tanpa alamat' => [null, null],
        ];
    }

    #[DataProvider('alamatTujuan')]
    public function test_buka_hanya_mengembalikan_alamat_dalam_situs(?string $url, ?string $diharapkan): void
    {
        Config::set('app.url', 'http://localhost');
        $kelola = app(KelolaNotifikasiAkun::class);
        $siti = Akun::factory()->create();
        $id = $this->kirimKe($siti, url: $url);

        $this->assertSame($diharapkan, $kelola->buka($siti, $id));
        $this->assertSame(0, $kelola->jumlahBelumDibaca($siti));
    }

    public function test_mengelola_notifikasi_tidak_dicatat_di_log(): void
    {
        $kelola = app(KelolaNotifikasiAkun::class);
        $siti = Akun::factory()->create();
        $id = $this->kirimKe($siti);

        $kelola->buka($siti, $id);
        $kelola->tandaiSemuaDibaca($siti);

        $this->assertSame(0, LogAktivitas::count());
    }
}
