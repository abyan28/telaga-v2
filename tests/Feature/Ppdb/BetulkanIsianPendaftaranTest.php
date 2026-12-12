<?php

namespace Tests\Feature\Ppdb;

use App\Actions\Ppdb\BetulkanIsianPendaftaran;
use App\Actions\Ppdb\KirimPendaftaran;
use App\Actions\Ppdb\PeriksaNikAnak;
use App\Actions\Ppdb\SimpanFormulirPendaftaran;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Ppdb\FormulirPendaftaran;
use App\Models\Kesiswaan\Murid;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Notifications\Ppdb\IsianPendaftaranDibetulkan;
use Filament\Actions\Action;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\Notification as NotifikasiPanel;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataPpdbUji;
use Tests\TestCase;

/**
 * Operator membetulkan isian pendaftaran langsung dan pesan NIK untuk wali (Task 5.8, alur 5): izin, status yang
 * boleh, alasan wajib, log tanpa nilai, notifikasi wali, pesan NIK tanpa kebocoran nama, dan pembatasan pemeriksaan.
 */
class BetulkanIsianPendaftaranTest extends TestCase
{
    use DataAkademikUji;
    use DataPpdbUji;
    use RefreshDatabase;

    /** Pilihan EMIS yang selalu terisi saat formulir tersimpan lewat halaman (bawaan Tidak Ada). */
    private const BAWAAN_EMIS = ['kebutuhan_khusus' => 'tidak_ada', 'disabilitas' => 'tidak_ada'];

    private Akun $operator;

    private Akun $wali;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-10-05 09:00:00');
        Storage::fake('local');
        Notification::fake();

        $this->buatTahun(2026, StatusTahunAjaran::Aktif);
        $this->buatPeriode($this->buatTahun(2027), StatusPeriodePpdb::Dibuka);
        $this->buatWilayahUji();
        $this->operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->wali = Akun::factory()->create();
    }

    /**
     * Pendaftaran lengkap berstatus Dikirim milik wali uji, dengan isian dasar yang dapat ditimpa.
     *
     * @param  array<string, mixed>  $ubah
     */
    private function terkirim(array $ubah = [], ?Akun $wali = null): Pendaftaran
    {
        $wali ??= $this->wali;
        $draf = app(SimpanFormulirPendaftaran::class)->handle($wali, $this->isianFormulirLengkap($ubah + self::BAWAAN_EMIS));
        $this->unggahSemuaDokumen($draf->refresh());

        return app(KirimPendaftaran::class)->handle($wali, $draf->refresh())->refresh();
    }

    /**
     * Isian lengkap dengan beberapa nilai diubah, seperti yang dikirim formulir pembetulan.
     *
     * @param  array<string, mixed>  $ubah
     * @return array<string, mixed>
     */
    private function isianBaru(array $ubah): array
    {
        return $this->isianFormulirLengkap($ubah + self::BAWAAN_EMIS);
    }

    /**
     * Menjalankan aksi dan mengembalikan pesan galatnya per isian.
     *
     * @return array<string, list<string>>
     */
    private function galat(callable $aksi): array
    {
        try {
            $aksi();
        } catch (ValidationException $e) {
            return $e->errors();
        }

        $this->fail('Seharusnya ditolak.');
    }

    public function test_operator_membetulkan_isian_dikirim_dengan_log_dan_notifikasi_tanpa_nilai(): void
    {
        $pendaftaran = $this->terkirim();

        $nama = app(BetulkanIsianPendaftaran::class)->handle(
            $this->operator,
            $pendaftaran,
            $this->isianBaru(['nik' => '3215010101220077', 'ayah_nama' => 'Pak Rahasia Baru']),
            'Salah ketik, sudah dicocokkan dengan KK.',
        );

        $pendaftaran->refresh();
        $this->assertSame('3215010101220077', $pendaftaran->nik);
        $this->assertSame('Pak Rahasia Baru', $pendaftaran->data_formulir['ayah_nama']);
        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status, 'Status tidak berubah.');
        $this->assertEqualsCanonicalizing(['NIK anak', 'nama ayah'], $nama);

        $log = LogAktivitas::query()->where('aksi', AksiLog::PpdbBetulkanIsian->value)->sole();
        $this->assertSame($this->operator->id, $log->akun_id);
        $this->assertSame($pendaftaran->id, $log->subjek_id);
        $this->assertSame('Salah ketik, sudah dicocokkan dengan KK.', $log->data_tambahan['alasan']);
        $this->assertEqualsCanonicalizing(['nik', 'ayah_nama'], $log->data_tambahan['isian']);
        $this->assertNull($log->nilai_lama);
        $this->assertNull($log->nilai_baru);
        $this->assertStringNotContainsString('3215010101220077', json_encode($log->toArray()));
        $this->assertStringNotContainsString('Pak Rahasia Baru', json_encode($log->toArray()));

        Notification::assertSentTo($this->wali, IsianPendaftaranDibetulkan::class, function (IsianPendaftaranDibetulkan $n): bool {
            return $n->alasan === 'Salah ketik, sudah dicocokkan dengan KK.'
                && ! $n->punyaEmail()
                && str_contains($n->pesan(), 'NIK anak')
                && ! str_contains($n->pesan(), '3215010101220077')
                && ! str_contains($n->pesan(), 'Pak Rahasia Baru');
        });
    }

    public function test_status_perlu_perbaikan_boleh_dan_status_lain_ditolak(): void
    {
        $pendaftaran = $this->terkirim();
        $baru = $this->isianBaru(['nama_panggilan' => 'Ubah']);

        $pendaftaran->update(['status' => StatusPendaftaran::PerluPerbaikan]);
        app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $baru, 'Nama panggilan keliru.');
        $this->assertSame('Ubah', $pendaftaran->refresh()->data_formulir['nama_panggilan']);

        foreach ([StatusPendaftaran::Draf, StatusPendaftaran::DaftarTunggu, StatusPendaftaran::Diterima, StatusPendaftaran::Ditolak, StatusPendaftaran::Dibatalkan] as $status) {
            $pendaftaran->update(['status' => $status]);

            try {
                app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['nama_panggilan' => 'Lain']), 'Uji.');
                $this->fail("Status {$status->label()} seharusnya ditolak.");
            } catch (AuthorizationException) {
                $this->assertSame($baru['nama_panggilan'], $pendaftaran->refresh()->data_formulir['nama_panggilan']);
            }
        }
    }

    public function test_hanya_pemegang_izin_daftarkan_yang_boleh_membetulkan(): void
    {
        $pendaftaran = $this->terkirim();
        $baru = $this->isianBaru(['nama_panggilan' => 'Ubah']);

        $tanpaIzin = [
            $this->wali,
            Akun::factory()->berperan(PeranBawaan::Bendahara)->create(),
            Akun::factory()->berperan(PeranBawaan::KepalaRa)->create(),
            Akun::factory()->create(),
        ];

        foreach ($tanpaIzin as $akun) {
            try {
                app(BetulkanIsianPendaftaran::class)->handle($akun, $pendaftaran, $baru, 'Uji.');
                $this->fail('Akun tanpa izin ppdb.daftarkan seharusnya ditolak.');
            } catch (AuthorizationException) {
                $this->assertNotSame('Ubah', $pendaftaran->refresh()->data_formulir['nama_panggilan']);
            }
        }

        $this->assertDatabaseMissing('log_aktivitas', ['aksi' => AksiLog::PpdbBetulkanIsian->value]);
        Notification::assertNotSentTo($this->wali, IsianPendaftaranDibetulkan::class);
    }

    public function test_alasan_wajib_dan_tanpa_perubahan_tidak_disimpan(): void
    {
        $pendaftaran = $this->terkirim();
        $baru = $this->isianBaru(['nama_panggilan' => 'Ubah']);

        $this->assertArrayHasKey('alasan', $this->galat(fn () => app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $baru, '  ')));
        $this->assertArrayHasKey('alasan', $this->galat(fn () => app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $baru, null)));
        $this->assertArrayHasKey('alasan', $this->galat(fn () => app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $baru, str_repeat('a', 256))));

        $sama = $this->galat(fn () => app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru([]), 'Tidak ada yang berubah.'));
        $this->assertSame(['Tidak ada isian yang berubah.'], $sama['formulir']);

        $this->assertNotSame('Ubah', $pendaftaran->refresh()->data_formulir['nama_panggilan']);
        $this->assertDatabaseMissing('log_aktivitas', ['aksi' => AksiLog::PpdbBetulkanIsian->value]);
        Notification::assertNotSentTo($this->wali, IsianPendaftaranDibetulkan::class);
    }

    public function test_isian_tetap_diperiksa_seperti_saat_dikirim(): void
    {
        $pendaftaran = $this->terkirim();

        $galat = $this->galat(fn () => app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['nik' => '123', 'ayah_nama' => '']), 'Uji.'));
        $this->assertArrayHasKey('nik', $galat);
        $this->assertArrayHasKey('ayah_nama', $galat);

        $usia = $this->galat(fn () => app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['tanggal_lahir' => '2015-01-01']), 'Uji.'));
        $this->assertArrayHasKey('tanggal_lahir', $usia);

        $this->assertSame('2022-03-10', $pendaftaran->refresh()->tanggal_lahir->toDateString());
    }

    public function test_dokumen_dan_status_tidak_berubah(): void
    {
        $pendaftaran = $this->terkirim();
        $dokumen = $pendaftaran->dokumen()->count();
        $nomor = $pendaftaran->nomor;
        $riwayat = $pendaftaran->riwayat()->count();

        app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['nama_panggilan' => 'Ubah']), 'Uji.');

        $pendaftaran->refresh();
        $this->assertSame($dokumen, $pendaftaran->dokumen()->count());
        $this->assertSame($nomor, $pendaftaran->nomor);
        $this->assertSame($riwayat, $pendaftaran->riwayat()->count());
        $this->assertSame(StatusPendaftaran::Dikirim, $pendaftaran->status);
    }

    public function test_halaman_pembetulan_hanya_untuk_pemegang_izin_dan_status_yang_boleh(): void
    {
        $pendaftaran = $this->terkirim();

        $this->actingAs($this->wali)->get(route('ppdb.formulir.betulkan', $pendaftaran))->assertForbidden();
        $this->actingAs($this->operator)->get(route('ppdb.formulir.betulkan', $pendaftaran))->assertOk()
            ->assertSee('Simpan Pembetulan')
            ->assertSee('Alasan Pembetulan')
            ->assertDontSee('Kirim Formulir')
            ->assertDontSee('Simpan Draf');

        $pendaftaran->update(['status' => StatusPendaftaran::Diterima]);
        $this->actingAs($this->operator)->get(route('ppdb.formulir.betulkan', $pendaftaran))->assertForbidden();
    }

    public function test_komponen_menyimpan_pembetulan_dengan_alasan(): void
    {
        $pendaftaran = $this->terkirim();
        $this->actingAs($this->operator);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran, 'betulkan' => true])
            ->set('isian.nama_panggilan', 'Dibetulkan')
            ->call('simpanPembetulan')
            ->assertHasErrors(['alasan'])
            ->set('alasan', 'Nama panggilan keliru.')
            ->call('simpanPembetulan')
            ->assertHasNoErrors()
            ->assertRedirect(route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $pendaftaran->id]));

        $this->assertSame('Dibetulkan', $pendaftaran->refresh()->data_formulir['nama_panggilan']);
    }

    // T13 (uji 10.4): isian alamat jalan formulir PPDB memakai autocomplete address-line1.
    public function test_isian_alamat_jalan_formulir_memakai_autocomplete(): void
    {
        $pendaftaran = $this->terkirim();
        $this->actingAs($this->operator);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran, 'betulkan' => true])
            ->assertSeeHtml('autocomplete="address-line1"');
    }

    public function test_mode_pembetulan_tidak_dapat_dinyalakan_dari_peramban(): void
    {
        $pendaftaran = $this->terkirim();
        $this->actingAs($this->operator);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran])
            ->assertSet('betulkan', false)
            ->assertSee('Anda mengisi formulir ini atas nama')
            ->assertDontSee('Simpan Pembetulan');
    }

    public function test_tombol_betulkan_isian_di_halaman_periksa_sesuai_status_dan_izin(): void
    {
        $pendaftaran = $this->terkirim();
        $url = route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $pendaftaran->id]);

        $this->actingAs($this->operator)->get($url)->assertOk()->assertSee('Betulkan Isian');

        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create())->get($url)->assertOk()->assertDontSee('Betulkan Isian');

        $pendaftaran->update(['status' => StatusPendaftaran::Diterima]);
        $this->actingAs($this->operator)->get($url)->assertOk()->assertDontSee('Betulkan Isian');
    }

    public function test_nik_diubah_membuat_pemeriksaan_nik_ganda_berjalan_lagi(): void
    {
        $ganda = Murid::factory()->create(['nama_lengkap' => 'Murid Lama', 'nik' => '3215010101220055']);
        $pendaftaran = $this->terkirim();
        $url = route('filament.staf.ppdb.resources.pendaftaran.periksa', ['record' => $pendaftaran->id]);

        $this->actingAs($this->operator)->get($url)->assertOk()->assertDontSee('Murid Lama');

        app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['nik' => $ganda->nik]), 'Uji.');

        $this->actingAs($this->operator)->get($url)->assertOk()->assertSee('NIK sama dengan murid Murid Lama');
    }

    public function test_wali_mendapat_pesan_umum_tanpa_nama_jika_nik_dipakai_anak_lain(): void
    {
        $pelaku = Akun::factory()->create();
        Murid::factory()->create(['nama_lengkap' => 'Anak Orang Lain', 'nik' => '3215010101200002']);
        $this->terkirim(['nik' => '3215010101200003'], $this->wali);
        $periksa = app(PeriksaNikAnak::class);

        $murid = $periksa->handle($pelaku, '3215010101200002');
        $pendaftaran = $periksa->handle($pelaku, '3215010101200003');

        $this->assertSame(PeriksaNikAnak::PESAN_UMUM, $murid);
        $this->assertSame(PeriksaNikAnak::PESAN_UMUM, $pendaftaran);
        $this->assertStringNotContainsString('Anak Orang Lain', (string) $murid);
        $this->assertNull($periksa->handle($pelaku, '3215010101200009'), 'NIK yang belum dipakai tidak diberi pesan.');
    }

    public function test_wali_dengan_nik_anaknya_sendiri_tetap_mendapat_pesan_bernama(): void
    {
        $anak = Murid::factory()->create(['nama_lengkap' => 'Anak Saya', 'nik' => '3215010101200001']);
        $this->wali->anak()->attach($anak->id);

        $pesan = app(PeriksaNikAnak::class)->handle($this->wali, '3215010101200001');

        $this->assertStringContainsString('Anak Saya', (string) $pesan);
        $this->assertNotSame(PeriksaNikAnak::PESAN_UMUM, $pesan);
    }

    public function test_pemeriksaan_nik_wali_dibatasi_sepuluh_per_menit_dan_staf_tidak(): void
    {
        RateLimiter::clear("periksa-nik:{$this->wali->id}");
        $periksa = app(PeriksaNikAnak::class);

        for ($i = 0; $i < PeriksaNikAnak::BATAS_PER_MENIT; $i++) {
            $this->assertNull($periksa->handle($this->wali, '32150101012200'.sprintf('%02d', $i)));
        }

        Murid::factory()->create(['nik' => '3215010101229999']);
        $this->assertSame(PeriksaNikAnak::PESAN_TERLALU_SERING, $periksa->handle($this->wali, '3215010101229999'), 'Pemeriksaan ke-11 ditahan.');
        $this->assertNull($periksa->handle($this->wali, '123'), 'NIK yang belum 16 angka tidak dihitung dan tidak diperiksa.');

        Carbon::setTestNow(now()->addSeconds(61));
        $this->assertSame(PeriksaNikAnak::PESAN_UMUM, $periksa->handle($this->wali, '3215010101229999'), 'Setelah semenit batas dibuka lagi.');

        for ($i = 0; $i < 15; $i++) {
            $this->assertNotNull($periksa->handle($this->operator, '3215010101229999'));
        }
    }

    public function test_batas_pemeriksaan_nik_terpisah_per_akun(): void
    {
        $lain = Akun::factory()->create();
        $periksa = app(PeriksaNikAnak::class);

        for ($i = 0; $i < PeriksaNikAnak::BATAS_PER_MENIT; $i++) {
            $periksa->handle($this->wali, '32150101012200'.sprintf('%02d', $i));
        }

        Murid::factory()->create(['nik' => '3215010101229999']);
        $this->assertSame(PeriksaNikAnak::PESAN_TERLALU_SERING, $periksa->handle($this->wali, '3215010101229999'));
        $this->assertSame(PeriksaNikAnak::PESAN_UMUM, $periksa->handle($lain, '3215010101229999'));
    }

    public function test_isian_opsional_yang_hanya_berganti_dari_null_ke_kosong_tidak_dilaporkan(): void
    {
        $pendaftaran = $this->terkirim();
        $pendaftaran->update(['data_formulir' => array_diff_key($pendaftaran->data_formulir, ['no_kk' => 1])]);

        $nama = app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran->refresh(), $this->isianBaru(['nama_panggilan' => 'Ubah', 'no_kk' => '']), 'Uji.');

        $this->assertSame(['nama panggilan'], $nama);
    }

    public function test_isian_yang_baru_diwajibkan_tidak_boleh_dikosongkan_bila_sudah_terisi(): void
    {
        $pendaftaran = $this->terkirim();

        try {
            app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['no_kk' => '', 'ayah_nik' => '']), 'Uji.');
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertEqualsCanonicalizing(['no_kk', 'ayah_nik'], array_keys($e->errors()));
        }
    }

    public function test_pembetulan_tanpa_perubahan_menampilkan_pesan_apa_adanya_di_notifikasi_dan_dekat_tombol(): void
    {
        $pendaftaran = $this->terkirim();
        $this->actingAs($this->operator);

        // Pembetulan pertama menyeragamkan isian yang tersimpan dengan isian formulir, lalu yang kedua tidak mengubah apa pun.
        app(BetulkanIsianPendaftaran::class)->handle($this->operator, $pendaftaran, $this->isianBaru(['nama_panggilan' => 'Pertama']), 'Uji.');

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran->refresh(), 'betulkan' => true])
            ->set('alasan', 'Tidak ada yang berubah.')
            ->call('simpanPembetulan')
            ->assertHasErrors(['formulir'])
            ->assertDispatched('toast', pesan: 'Tidak ada isian yang berubah.', jenis: 'galat')
            ->assertSee('Tidak ada isian yang berubah.');
    }

    public function test_pembetulan_berhasil_mengirim_notifikasi_panel_untuk_halaman_periksa(): void
    {
        $pendaftaran = $this->terkirim();
        $this->actingAs($this->operator);

        Livewire::test(FormulirPendaftaran::class, ['pendaftaran' => $pendaftaran, 'betulkan' => true])
            ->set('isian.nama_panggilan', 'Dibetulkan')
            ->set('alasan', 'Nama panggilan keliru.')
            ->call('simpanPembetulan');

        app(NotificationMailbox::class)->flush();
        $komponen = new Notifications;
        $komponen->mount();
        $komponen->pullNotifications();
        $judul = $komponen->notifications->map(fn (NotifikasiPanel $n): ?string => $n->getTitle())->all();
        $this->assertContains('Isian dibetulkan. Wali dikabari lewat notifikasi portal.', $judul);
    }

    public function test_jendela_konfirmasi_memakai_kata_kerja_aksinya_sebagai_tombol(): void
    {
        $this->assertSame('Nonaktifkan', Action::make('a')->label('Nonaktifkan')->requiresConfirmation()->getModalSubmitActionLabel());
        $this->assertSame('Ya, Hapus', Action::make('b')->label('Hapus')->requiresConfirmation()->modalSubmitActionLabel('Ya, Hapus')->getModalSubmitActionLabel());
    }
}
