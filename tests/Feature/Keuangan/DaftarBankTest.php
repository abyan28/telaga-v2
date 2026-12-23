<?php

namespace Tests\Feature\Keuangan;

use App\Enums\Sistem\PeranBawaan;
use App\Filament\Resources\Keuangan\AkunKas\Pages\ManageAkunKas;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Support\PilihanBank;
use App\Livewire\Keuangan\UnggahBuktiWali;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Bank;
use App\Models\Keuangan\Pembayaran;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\NormalkanNamaBank;
use Database\Seeders\BankBawaanSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\Support\GambarUji;
use Tests\TestCase;

/**
 * Daftar bank (spec 13.1): isi tabel, pilihan di akun kas dan unggah bukti wali, pilihan Lainnya, dan normalisasi
 * teks lama.
 */
class DaftarBankTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use GambarUji;
    use RefreshDatabase;

    public function test_seeder_mengisi_semua_nama_tanpa_duplikat_dan_aman_diulang(): void
    {
        $semua = array_merge(...array_values(BankBawaanSeeder::DAFTAR));
        $this->assertCount(count($semua), array_unique($semua));
        $this->assertSame(count($semua), Bank::query()->count());

        (new BankBawaanSeeder)->run();
        (new BankBawaanSeeder)->run();

        $this->assertCount(count($semua), Bank::all());
        $this->assertSame(['GoPay', 'OVO', 'DANA', 'ShopeePay', 'LinkAja', 'iSaku', 'DOKU'], Bank::query()->where('jenis', 'dompet_digital')->orderBy('id')->pluck('nama')->all());
        $this->assertSame('bank', Bank::query()->where('nama', 'Bank BCA')->value('jenis'));
        foreach ($semua as $nama) {
            $this->assertLessThanOrEqual(50, mb_strlen($nama), $nama);
        }
    }

    public function test_pilihan_rekening_sekolah_hanya_bank_dan_pilihan_wali_memuat_dompet(): void
    {
        $hanyaBank = Bank::pilihanBertingkat(denganDompet: false);
        $semua = Bank::pilihanBertingkat(denganDompet: true);

        $this->assertArrayNotHasKey('Dompet digital', $hanyaBank);
        $this->assertNotContains('GoPay', Bank::namaPilihan(false));
        $this->assertSame(['Bank', 'Bank digital', 'Bank syariah', 'Bank daerah', 'Dompet digital'], array_keys($semua));
        $this->assertContains('GoPay', Bank::namaPilihan(true));
        // A sampai Z di dalam kelompok.
        $sudahUrut = $semua['Bank daerah'];
        sort($sudahUrut, SORT_NATURAL | SORT_FLAG_CASE);
        $this->assertSame($sudahUrut, $semua['Bank daerah']);
    }

    public function test_akun_kas_menyimpan_bank_dari_daftar_atau_ketikan_lainnya(): void
    {
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->actingAs($bendahara);
        $dasar = ['jenis' => 'bank', 'nomor_rekening' => '0123', 'atas_nama' => 'RA Al Kautsar', 'saldo_awal' => 0, 'tanggal_saldo_awal' => today()->startOfMonth()->toDateString()];

        Livewire::test(ManageAkunKas::class)
            ->callAction('create', ['nama' => 'BCA Sekolah', 'nama_bank' => 'Bank BCA', ...$dasar])
            ->assertHasNoFormErrors()
            ->callAction('create', ['nama' => 'Bank Kecil', 'nama_bank' => Bank::LAINNYA, 'nama_bank_lainnya' => '  BPR Sejahtera  ', ...$dasar])
            ->assertHasNoFormErrors();

        $this->assertSame('Bank BCA', AkunKas::query()->where('nama', 'BCA Sekolah')->value('nama_bank'));
        $this->assertSame('BPR Sejahtera', AkunKas::query()->where('nama', 'Bank Kecil')->value('nama_bank'));
    }

    /**
     * Mengetik nama yang tidak ada di daftar menyaring pilihan Lainnya juga, jadi pesan "tidak ada yang cocok" harus
     * menunjukkan jalan keluarnya (temuan gerbang Task 13.4).
     */
    public function test_pesan_tanpa_hasil_pencarian_menunjuk_pilihan_lainnya(): void
    {
        $pilihan = PilihanBank::isian('nama_bank', 'Nama Bank')[0];

        $this->assertStringContainsString('Lainnya', (string) $pilihan->getNoSearchResultsMessage());
    }

    public function test_lainnya_menolak_kosong_dan_lebih_dari_50_karakter(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        $dasar = ['nama' => 'Rekening Baru', 'jenis' => 'bank', 'nomor_rekening' => '0123', 'atas_nama' => 'RA', 'saldo_awal' => 0, 'tanggal_saldo_awal' => today()->startOfMonth()->toDateString()];

        Livewire::test(ManageAkunKas::class)
            ->callAction('create', [...$dasar, 'nama_bank' => Bank::LAINNYA, 'nama_bank_lainnya' => ''])
            ->assertHasFormErrors(['nama_bank_lainnya' => 'required']);
        Livewire::test(ManageAkunKas::class)
            ->callAction('create', [...$dasar, 'nama_bank' => Bank::LAINNYA, 'nama_bank_lainnya' => str_repeat('a', 51)])
            ->assertHasFormErrors(['nama_bank_lainnya' => 'max']);

        $this->assertSame(0, AkunKas::query()->where('nama', 'Rekening Baru')->count());
    }

    public function test_ubah_akun_dengan_nama_bank_lama_membukanya_sebagai_lainnya(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        $lama = AkunKas::factory()->bank()->create(['nama' => 'Rekening Lama', 'nama_bank' => 'BPR Lama']);
        $baku = AkunKas::factory()->bank()->create(['nama' => 'Rekening Baku', 'nama_bank' => 'Bank Jago']);

        Livewire::test(ManageAkunKas::class)
            ->mountAction(TestAction::make('edit')->table($lama))
            ->assertSchemaStateSet(['nama_bank' => Bank::LAINNYA, 'nama_bank_lainnya' => 'BPR Lama'])
            ->unmountAction()
            ->mountAction(TestAction::make('edit')->table($baku))
            ->assertSchemaStateSet(['nama_bank' => 'Bank Jago']);
    }

    public function test_wali_mengunggah_bukti_dengan_bank_dari_daftar_dompet_atau_ketikan_sendiri(): void
    {
        Storage::fake('local');
        Notification::fake();
        Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        AkunKas::factory()->bank()->create(['tanggal_saldo_awal' => today()->subYear()->startOfMonth()]);
        $wali = Akun::factory()->berperan(PeranBawaan::Wali)->create();
        $murid = $this->buatMurid();
        $wali->anak()->attach($murid->id);
        $tagihan = $this->buatTagihanUji($murid);

        $komponen = Livewire::actingAs($wali)->withQueryParams(['tagihan' => $tagihan->slug])->test(UnggahBuktiWali::class)
            ->assertSee('Cari atau pilih')
            ->assertSee('Dompet digital')
            ->assertSee('GoPay')
            ->assertSee('Lainnya')
            ->set('bank_asal', 'GoPay')
            ->set('bukti', UploadedFile::fake()->createWithContent('bukti.jpg', $this->jpeg(400, 300)))
            ->call('kirim')
            ->assertHasNoErrors();

        $this->assertSame('GoPay', Pembayaran::query()->sole()->bank_asal);

        // Ketikan sendiri lewat Lainnya: kosong dan lebih dari 50 karakter ditolak, selebihnya diterima.
        $komponen->set('bank_asal', '')->call('kirim')->assertHasErrors(['bank_asal']);
        $komponen->set('bank_asal', str_repeat('b', 51))->call('kirim')->assertHasErrors(['bank_asal']);
    }

    public function test_catat_pembayaran_transfer_memakai_pilihan_bank_asal_dengan_lainnya(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::Bendahara)->create());
        $rekening = AkunKas::factory()->bank()->create(['tanggal_saldo_awal' => today()->subYear()->startOfMonth()]);
        $murid = $this->buatMurid();
        $dasar = fn (array $ubah): array => ['murid_id' => $murid->id, 'tagihan' => [$this->buatTagihanUji($murid)->id], 'jumlah' => 50_000, 'metode' => 'transfer', 'tanggal_bayar' => today()->toDateString(), 'akun_kas_id' => $rekening->id, ...$ubah];

        Livewire::test(ManagePembayaran::class)
            ->callAction('create', $dasar(['bank_asal' => 'DANA']))

            ->assertHasNoFormErrors();
        Livewire::test(ManagePembayaran::class)
            ->callAction('create', $dasar(['bank_asal' => Bank::LAINNYA, 'bank_asal_lainnya' => ' BPR Sejahtera ']))
            ->assertHasNoFormErrors();
        Livewire::test(ManagePembayaran::class)
            ->callAction('create', $dasar(['bank_asal' => Bank::LAINNYA, 'bank_asal_lainnya' => str_repeat('a', 51)]))
            ->assertHasFormErrors(['bank_asal_lainnya' => 'max']);

        $this->assertEqualsCanonicalizing(['DANA', 'BPR Sejahtera'], Pembayaran::query()->pluck('bank_asal')->all());
    }

    public function test_normalisasi_menyeragamkan_nama_lama_tanpa_mengubah_nominal_atau_status(): void
    {
        $lama = ['tanggal_saldo_awal' => today()->subYear()->startOfMonth()];
        $bank = AkunKas::factory()->bank()->create(['nama' => 'Rekening A', 'nama_bank' => ' BANK  bca ', ...$lama]);
        $bsi = AkunKas::factory()->bank()->create(['nama' => 'Rekening B', 'nama_bank' => 'BSI', ...$lama]);
        $asing = AkunKas::factory()->bank()->create(['nama' => 'Rekening C', 'nama_bank' => 'BPR Sejahtera', ...$lama]);
        $tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai']);

        $murid = $this->buatMurid();
        $transfer = fn (string $bankAsal): Pembayaran => $this->bayarUji($this->buatTagihanUji($murid), 10_000, null, ['metode' => 'transfer', 'bank_asal' => $bankAsal, 'akun_kas_id' => $bank->id]);
        $a = $transfer('bca');
        $b = $transfer('Bank BCA');
        $c = $transfer('Mandiri');
        $d = $transfer('Tidak Dikenal');
        $e = $transfer('BTPN');
        $sebelum = Pembayaran::query()->orderBy('id')->get(['id', 'jumlah', 'status'])->toArray();

        $hasil = app(NormalkanNamaBank::class)->handle();

        $this->assertSame('Bank BCA', $bank->fresh()->nama_bank);
        $this->assertSame('Bank Syariah Indonesia (BSI)', $bsi->fresh()->nama_bank);
        $this->assertSame('BPR Sejahtera', $asing->fresh()->nama_bank);
        $this->assertNull($tunai->fresh()->nama_bank);
        $this->assertSame('Bank BCA', $a->fresh()->bank_asal);
        $this->assertSame('Bank BCA', $b->fresh()->bank_asal);
        $this->assertSame('Bank Mandiri', $c->fresh()->bank_asal);
        $this->assertSame('Tidak Dikenal', $d->fresh()->bank_asal);
        $this->assertSame('Bank SMBC Indonesia (dulu BTPN)', $e->fresh()->bank_asal);
        $this->assertEqualsCanonicalizing(['BPR Sejahtera', 'Tidak Dikenal'], $hasil['tidak_cocok']);
        $this->assertSame(Pembayaran::query()->orderBy('id')->get(['id', 'jumlah', 'status'])->toArray(), $sebelum);

        // Dijalankan lagi: tidak ada yang berubah.
        $lagi = app(NormalkanNamaBank::class)->handle();
        $this->assertSame(0, $lagi['akun_kas']);
        $this->assertSame(0, $lagi['pembayaran']);
    }

    public function test_normalisasi_tidak_menebak_singkatan_yang_menunjuk_dua_nama(): void
    {
        Bank::query()->create(['nama' => 'Bank Contoh Satu (CTH)', 'jenis' => 'bank', 'kelompok' => 'bank']);
        Bank::query()->create(['nama' => 'Bank Contoh Dua (CTH)', 'jenis' => 'bank', 'kelompok' => 'bank']);
        $akun = AkunKas::factory()->bank()->create(['nama_bank' => 'CTH']);

        app(NormalkanNamaBank::class)->handle();

        $this->assertSame('CTH', $akun->fresh()->nama_bank);
        $this->assertSame(0, DB::table('pembayaran')->count());
    }
}
