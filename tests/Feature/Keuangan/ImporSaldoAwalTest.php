<?php

namespace Tests\Feature\Keuangan;

use App\Actions\Keuangan\BatalkanSaldoAwalTabungan;
use App\Actions\Keuangan\ImporSaldoTabungan;
use App\Actions\Keuangan\ImporTunggakan;
use App\Actions\Keuangan\PeriksaImporSaldoTabungan;
use App\Actions\Keuangan\PeriksaImporTunggakan;
use App\Actions\Keuangan\TarikTabungan;
use App\Actions\Keuangan\TutupBulan;
use App\Actions\Sistem\SimpanPengaturan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Sistem\PeranBawaan;
use App\Filament\Pages\Keuangan\ImporSaldoTabungan as HalamanImporSaldoTabungan;
use App\Filament\Pages\Keuangan\ImporTunggakan as HalamanImporTunggakan;
use App\Filament\Resources\Keuangan\SaldoTabungan\Pages\ManageSaldoTabungan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use App\Support\Impor\BerkasImporTidakSah;
use App\Support\Impor\PembacaSaldoTabungan;
use App\Support\Impor\PembacaTunggakan;
use App\Support\Impor\PilihanMuridImpor;
use App\Support\Impor\TemplateSaldoTabungan;
use App\Support\Impor\TemplateTunggakan;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\BukuTabungan;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\Support\DataMuridUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Impor saldo awal (alur 6 dan 7, spec 3.8): tunggakan lama, saldo awal tabungan beserta pembatalannya, template,
 * izin, dan halaman. Tanggal mulai 1 Januari 2027.
 */
class ImporSaldoAwalTest extends TestCase
{
    use DataMuridUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private Akun $bendahara;

    private AkunKas $tunai;

    private Murid $aisyah;

    private Murid $bima;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2027-02-10 09:00:00');
        Notification::fake();
        Storage::fake('local');

        $this->bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $this->tunai = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 500_000, 'tanggal_saldo_awal' => '2027-01-01']);
        app(SimpanPengaturan::class)->handle(Akun::factory()->berperan(PeranBawaan::Admin)->create(), [
            'akun_kas_tunai_bawaan_id' => $this->tunai->id,
            'akun_kas_tabungan_bawaan_id' => $this->tunai->id,
        ]);
        $this->aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah Putri']);
        $this->bima = $this->buatMurid(['nama_lengkap' => 'Bima Sakti', 'ibu_nama' => 'Ibu Bima']);
    }

    /**
     * Satu baris seperti keluaran pembaca.
     *
     * @param  array<string, string|null>  $nilai
     * @return array{nomor: int, nilai: array<string, string|null>}
     */
    private function baris(int $nomor, array $nilai): array
    {
        return ['nomor' => $nomor, 'nilai' => $nilai];
    }

    /**
     * Baris tunggakan SPP sah untuk murid itu.
     *
     * @param  array<string, string|null>  $ubah
     * @return array{nomor: int, nilai: array<string, string|null>}
     */
    private function barisSpp(Murid $murid, string $bulan = '10/2026', array $ubah = [], int $nomor = 2): array
    {
        return $this->baris($nomor, array_merge(['murid' => PilihanMuridImpor::label($murid), 'jenis' => 'SPP', 'bulan' => $bulan, 'sisa' => '160000'], $ubah));
    }

    /**
     * Pesan kesalahan dari hasil pemeriksaan, digabung.
     *
     * @param  array{baris: list<array{kesalahan: list<string>}>}  $hasil
     * @return list<string>
     */
    private function kesalahan(array $hasil): array
    {
        return array_merge(...array_map(fn (array $b): array => $b['kesalahan'], $hasil['baris']));
    }

    /**
     * Menulis lembar berjudul kolom dan baris ke berkas .xlsx sementara.
     *
     * @param  array<string, string>  $kolom  judul => kunci
     * @param  list<array<string, string>>  $baris
     */
    private function tulisBerkas(string $lembar, array $kolom, array $baris): string
    {
        $buku = new Spreadsheet;
        $sheet = $buku->getActiveSheet()->setTitle($lembar);
        $judul = array_keys($kolom);

        foreach ($judul as $i => $satu) {
            $sheet->setCellValue([$i + 1, 1], $satu);
        }

        foreach ($baris as $n => $isi) {
            foreach ($judul as $i => $satu) {
                if (isset($isi[$kolom[$satu]])) {
                    $sheet->setCellValueExplicit([$i + 1, $n + 2], $isi[$kolom[$satu]], DataType::TYPE_STRING);
                }
            }
        }

        $jalur = tempnam(sys_get_temp_dir(), 'imporuji').'.xlsx';
        (new Xlsx($buku))->save($jalur);

        return $jalur;
    }

    public function test_tunggakan_spp_dan_sekali_tersimpan_sebagai_saldo_awal_tanpa_kas_dan_tanpa_kabar(): void
    {
        $this->bima->update(['status' => StatusMurid::Lulus]);
        $baris = [
            $this->barisSpp($this->aisyah),
            $this->baris(3, ['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'Uang Pangkal', 'sisa' => 'Rp300.000', 'jatuh_tempo' => '2026-12-31', 'keterangan' => 'Sisa cicilan']),
            $this->baris(4, ['murid' => PilihanMuridImpor::label($this->bima), 'jenis' => 'biaya kegiatan', 'nama' => 'Outbound 2026', 'sisa' => '75000', 'jatuh_tempo' => '30/11/2026']),
        ];

        $periksa = app(PeriksaImporTunggakan::class)->handle($this->bendahara, $baris);
        $this->assertSame(0, $periksa['jumlah_kesalahan']);
        $this->assertSame(['Baris 4: Bima Sakti berstatus Lulus. Tagihannya tetap diimpor.'], $periksa['baris'][2]['peringatan']);

        $hasil = app(ImporTunggakan::class)->handle($this->bendahara, $baris);
        $this->assertSame(3, $hasil['tagihan']);
        $this->assertSame(535_000, $hasil['total']);

        $spp = Tagihan::query()->where('murid_id', $this->aisyah->id)->whereNotNull('bulan')->sole();
        $this->assertSame('SPP Oktober 2026', $spp->nama);
        $this->assertSame('2026-10-01', $spp->bulan?->toDateString());
        $this->assertSame('2026-10-31', $spp->jatuh_tempo->toDateString());
        $this->assertTrue($spp->saldo_awal);
        $this->assertSame(StatusTagihan::BelumDibayar, $spp->status);
        $this->assertNull($spp->penagihan_id);
        $this->assertSame($this->bendahara->id, $spp->dibuat_oleh_id);

        $pangkal = Tagihan::query()->where('nama', 'Uang Pangkal')->sole();
        $this->assertSame(300_000, $pangkal->nominal);
        $this->assertSame('2026-12-31', $pangkal->jatuh_tempo->toDateString());
        $this->assertSame('Sisa cicilan', $pangkal->keterangan);
        $this->assertSame('Outbound 2026', Tagihan::query()->where('murid_id', $this->bima->id)->sole()->nama);

        $this->assertSame(0, TransaksiKas::query()->count());
        Notification::assertNothingSent();
        $log = LogAktivitas::query()->where('aksi', 'tagihan.impor_saldo_awal')->sole();
        $this->assertSame($hasil['kode_kelompok'], $log->kode_kelompok);
    }

    public function test_kesalahan_tunggakan_per_baris(): void
    {
        $label = PilihanMuridImpor::label($this->aisyah);
        $calon = $this->buatMurid(['nama_lengkap' => 'Citra Calon', 'status' => StatusMurid::Calon]);
        $hasil = app(PeriksaImporTunggakan::class)->handle($this->bendahara, [
            $this->baris(2, ['murid' => 'Aisyah Putri', 'jenis' => 'SPP', 'bulan' => '10/2026', 'sisa' => '160000']),
            $this->baris(3, ['murid' => 'Orang Lain · A1 · #'.$this->aisyah->id, 'jenis' => 'SPP', 'bulan' => '10/2026', 'sisa' => '160000']),
            $this->baris(4, ['murid' => PilihanMuridImpor::label($calon), 'jenis' => 'SPP', 'bulan' => '10/2026', 'sisa' => '160000']),
            $this->baris(5, ['murid' => $label, 'jenis' => 'Les Renang', 'sisa' => '160000']),
            $this->baris(6, ['murid' => $label, 'jenis' => 'SPP', 'sisa' => '160000']),
            $this->baris(7, ['murid' => $label, 'jenis' => 'SPP', 'bulan' => '01/2027', 'sisa' => '160000']),
            $this->baris(8, ['murid' => $label, 'jenis' => 'SPP', 'bulan' => '13/2026', 'sisa' => '160000']),
            $this->baris(9, ['murid' => $label, 'jenis' => 'SPP', 'bulan' => '09/2026', 'sisa' => '0']),
            $this->baris(10, ['murid' => $label, 'jenis' => 'Uang Pangkal', 'sisa' => '300000']),
            $this->baris(11, ['murid' => $label, 'jenis' => 'Uang Pangkal', 'sisa' => '300000', 'jatuh_tempo' => '31/02/2026']),
            $this->baris(12, ['murid' => $label, 'jenis' => 'SPP', 'bulan' => '08/2026', 'sisa' => '160000']),
            $this->baris(13, ['murid' => $label, 'jenis' => 'SPP', 'bulan' => '2026-08-01', 'sisa' => '160000']),
        ]);
        $pesan = $this->kesalahan($hasil);

        $this->assertContains('Baris 2: Murid "Aisyah Putri" tidak dikenal. Pilih dari daftar pilihan.', $pesan);
        $this->assertContains('Baris 3: Murid "Orang Lain · A1 · #'.$this->aisyah->id.'" tidak dikenal. Pilih dari daftar pilihan.', $pesan);
        $this->assertContains('Baris 4: Citra Calon masih Calon. Biaya Calon dibuat lewat PPDB, tidak diimpor.', $pesan);
        $this->assertContains('Baris 5: Jenis tagihan "Les Renang" tidak dikenal. Pilih dari daftar.', $pesan);
        $this->assertContains('Baris 6: Bulan SPP wajib diisi untuk SPP, misalnya 10/2026.', $pesan);
        $this->assertContains('Baris 7: SPP Januari 2027 tidak diimpor, karena sejak Januari 2027 dibuat sistem.', $pesan);
        $this->assertContains('Baris 8: Bulan SPP "13/2026" tidak dikenal. Tulis bulan/tahun, misalnya 10/2026.', $pesan);
        $this->assertContains('Baris 9: Sisa Tagihan harus angka bulat Rp1 sampai Rp999.999.999.', $pesan);
        $this->assertContains('Baris 10: Jatuh Tempo wajib diisi untuk Uang Pangkal.', $pesan);
        $this->assertContains('Baris 11: Jatuh Tempo "31/02/2026" bukan tanggal. Tulis hari/bulan/tahun, misalnya 31/12/2026.', $pesan);
        $this->assertContains('Baris 13: SPP Agustus 2026 untuk Aisyah Putri sama dengan baris 12.', $pesan);
        $this->assertNotContains('Baris 12', array_map(fn (string $p): string => substr($p, 0, 8), $pesan));
    }

    public function test_tunggakan_yang_sudah_ada_ditolak_dan_impor_gagal_tidak_menyimpan_apa_pun(): void
    {
        $this->buatTagihanUji($this->aisyah, KodeJenisTagihan::Spp, ['nama' => 'SPP Oktober 2026', 'bulan' => '2026-10-01', 'nominal' => 160_000]);
        app(ImporTunggakan::class)->handle($this->bendahara, [
            $this->baris(2, ['murid' => PilihanMuridImpor::label($this->bima), 'jenis' => 'Uang Pangkal', 'sisa' => '300000', 'jatuh_tempo' => '31/12/2026']),
        ]);

        try {
            app(ImporTunggakan::class)->handle($this->bendahara, [
                $this->barisSpp($this->aisyah),
                $this->baris(3, ['murid' => PilihanMuridImpor::label($this->bima), 'jenis' => 'Uang Pangkal', 'sisa' => '100000', 'jatuh_tempo' => '31/12/2026']),
                $this->barisSpp($this->bima, '11/2026', [], 4),
            ]);
            $this->fail('Impor seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertSame([
                'Baris 2: SPP Oktober 2026 untuk Aisyah Putri sudah ada di sistem.',
                'Baris 3: Uang Pangkal untuk Bima Sakti sudah ada di sistem.',
            ], $e->errors()['impor']);
        }

        $this->assertSame(2, Tagihan::query()->count());
    }

    public function test_saldo_awal_tabungan_tersimpan_per_tanggal_mulai_tanpa_kas_dan_boleh_di_bulan_ditutup(): void
    {
        app(TutupBulan::class)->handle($this->bendahara, Carbon::parse('2027-01-01'));
        $baris = [
            $this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '125.000']),
            $this->baris(3, ['murid' => PilihanMuridImpor::label($this->bima), 'saldo' => '40000']),
        ];

        $hasil = app(ImporSaldoTabungan::class)->handle($this->bendahara, $baris);

        $this->assertSame(['murid' => 2, 'total' => 165_000], array_intersect_key($hasil, ['murid' => 0, 'total' => 0]));
        $this->assertSame(125_000, app(BukuTabungan::class)->saldo($this->aisyah));
        $mutasi = MutasiTabungan::query()->where('jenis', JenisMutasiTabungan::SaldoAwal)->orderBy('id')->firstOrFail();
        $this->assertSame('2027-01-01', $mutasi->tanggal->toDateString());
        $this->assertSame(0, TransaksiKas::query()->count());
        $this->assertSame(500_000, app(BukuKas::class)->saldo($this->tunai));
        $this->assertSame($hasil['kode_kelompok'], LogAktivitas::query()->where('aksi', 'tabungan.impor_saldo_awal')->sole()->kode_kelompok);
    }

    public function test_kesalahan_saldo_tabungan_dan_saldo_awal_ganda(): void
    {
        app(ImporSaldoTabungan::class)->handle($this->bendahara, [$this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '10000'])]);

        $hasil = app(PeriksaImporSaldoTabungan::class)->handle($this->bendahara, [
            $this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '5000']),
            $this->baris(3, ['murid' => PilihanMuridImpor::label($this->bima), 'saldo' => 'seratus']),
            $this->baris(4, ['murid' => PilihanMuridImpor::label($this->bima), 'saldo' => '7000']),
        ]);

        $this->assertSame([
            'Baris 2: Aisyah Putri sudah punya saldo awal. Batalkan dulu di halaman Saldo Tabungan jika salah.',
            'Baris 3: Saldo Awal harus angka bulat Rp1 sampai Rp999.999.999.',
            'Baris 4: Bima Sakti sama dengan baris 3.',
        ], $this->kesalahan($hasil));
    }

    public function test_batalkan_saldo_awal_lalu_impor_ulang_dan_ditolak_jika_sudah_terpakai(): void
    {
        app(ImporSaldoTabungan::class)->handle($this->bendahara, [
            $this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '100000']),
            $this->baris(3, ['murid' => PilihanMuridImpor::label($this->bima), 'saldo' => '50000']),
        ]);
        $saldoAwal = fn (Murid $m): MutasiTabungan => MutasiTabungan::query()->where('jenis', JenisMutasiTabungan::SaldoAwal)->whereNull('membatalkan_id')->whereHas('tabungan', fn ($t) => $t->where('murid_id', $m->id))->firstOrFail();

        $pembalik = app(BatalkanSaldoAwalTabungan::class)->handle($this->bendahara, $saldoAwal($this->aisyah), 'Salah ketik');
        $this->assertSame('2027-01-01', $pembalik->tanggal->toDateString());
        $this->assertSame(0, app(BukuTabungan::class)->saldo($this->aisyah));
        $this->assertSame(0, TransaksiKas::query()->count());

        app(ImporSaldoTabungan::class)->handle($this->bendahara, [$this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '120000'])]);
        $this->assertSame(120_000, app(BukuTabungan::class)->saldo($this->aisyah));

        app(TarikTabungan::class)->handle($this->bendahara, ['murid_id' => $this->bima->id, 'tanggal' => '2027-02-10', 'akun_kas_id' => $this->tunai->id, 'nominal' => 30_000, 'penerima' => 'Ibu Bima', 'keterangan' => 'Keperluan mendesak']);

        try {
            app(BatalkanSaldoAwalTabungan::class)->handle($this->bendahara, $saldoAwal($this->bima), 'Salah ketik');
            $this->fail('Pembatalan seharusnya ditolak karena tabungan sudah terpakai.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('tidak boleh kurang dari nol', $e->errors()['alasan'][0]);
        }
    }

    public function test_izin_impor_dan_batal_saldo_awal(): void
    {
        foreach ([PeranBawaan::KepalaRa, PeranBawaan::Operator, PeranBawaan::Guru] as $peran) {
            $akun = Akun::factory()->berperan($peran)->create();

            foreach ([
                fn () => app(ImporTunggakan::class)->handle($akun, [$this->barisSpp($this->aisyah)]),
                fn () => app(ImporSaldoTabungan::class)->handle($akun, [$this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '1000'])]),
            ] as $kerja) {
                try {
                    $kerja();
                    $this->fail("{$peran->value} seharusnya ditolak.");
                } catch (AuthorizationException) {
                    $this->addToAssertionCount(1);
                }
            }
        }

        $this->assertSame(0, Tagihan::query()->count());
        $this->assertSame(0, MutasiTabungan::query()->count());
    }

    public function test_template_tunggakan_berisi_pilihan_dan_baris_contoh_dilewati(): void
    {
        $jalur = tempnam(sys_get_temp_dir(), 'tmpl').'.xlsx';
        file_put_contents($jalur, app(TemplateTunggakan::class)->buat());

        // Dropdown harus tampil di sel: di berkas .xlsx, showDropDown="1" justru menyembunyikan panahnya (catatan 188).
        $zip = new \ZipArchive;
        $zip->open($jalur);
        $lembarData = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        $this->assertStringContainsString('<dataValidation type="list"', $lembarData);
        $this->assertSame(2, substr_count($lembarData, 'type="list"'));
        $this->assertStringNotContainsString('showDropDown="1"', $lembarData);

        $buku = IOFactory::load($jalur);
        $this->assertSame(['Tunggakan', 'Petunjuk', 'Pilihan'], $buku->getSheetNames());
        $pilihan = $buku->getSheetByNameOrThrow('Pilihan');
        $this->assertSame(PilihanMuridImpor::label($this->aisyah), $pilihan->getCell('A1')->getValue());
        $this->assertContains('SPP', array_map(fn (array $r): mixed => $r[0], $pilihan->rangeToArray('B1:B20')));

        try {
            app(PembacaTunggakan::class)->baca($jalur);
            $this->fail('Template kosong seharusnya ditolak.');
        } catch (BerkasImporTidakSah $e) {
            $this->assertSame('Berkas tidak berisi baris data. Isi data mulai baris 2.', $e->getMessage());
        }

        $isi = $this->tulisBerkas(TemplateTunggakan::LEMBAR_DATA, TemplateTunggakan::KOLOM, [
            ['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'SPP', 'bulan' => '10/2026', 'sisa' => '160000'],
        ]);
        $this->assertSame([['nomor' => 2, 'nilai' => ['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'SPP', 'nama' => null, 'bulan' => '10/2026', 'sisa' => '160000', 'jatuh_tempo' => null, 'keterangan' => null]]], app(PembacaTunggakan::class)->baca($isi));
    }

    public function test_template_saldo_tabungan_berisi_murid_tanpa_saldo_awal_dan_baris_kosong_dilewati(): void
    {
        app(ImporSaldoTabungan::class)->handle($this->bendahara, [$this->baris(2, ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '1000'])]);
        $jalur = tempnam(sys_get_temp_dir(), 'tmpl').'.xlsx';
        file_put_contents($jalur, app(TemplateSaldoTabungan::class)->buat());

        $lembar = IOFactory::load($jalur)->getSheetByNameOrThrow(TemplateSaldoTabungan::LEMBAR_DATA);
        $this->assertSame(PilihanMuridImpor::label($this->bima), $lembar->getCell('A2')->getValue());
        $this->assertNull($lembar->getCell('A3')->getValue());

        $this->expectException(BerkasImporTidakSah::class);
        app(PembacaSaldoTabungan::class)->baca($jalur);
    }

    /**
     * Halaman unggah memakai waktu nyata, karena Livewire menghapus unggahan sementara yang lebih tua dari sehari
     * menurut now(). Tanggal mulai digeser ke awal bulan lalu agar tetap sebelum hari ini.
     */
    private function waktuNyata(): Carbon
    {
        Carbon::setTestNow();
        $mulai = today()->subMonthNoOverflow()->startOfMonth();
        $this->tunai->update(['tanggal_saldo_awal' => $mulai->toDateString()]);

        return $mulai;
    }

    public function test_halaman_impor_tunggakan_pratinjau_dan_simpan(): void
    {
        $bulan = $this->waktuNyata()->subMonthNoOverflow();
        $this->actingAs($this->bendahara);
        $berkas = fn (array $baris): UploadedFile => UploadedFile::fake()->createWithContent('tunggakan.xlsx', (string) file_get_contents($this->tulisBerkas(TemplateTunggakan::LEMBAR_DATA, TemplateTunggakan::KOLOM, $baris)));

        Livewire::test(HalamanImporTunggakan::class)
            ->assertActionVisible('unduhTemplate')
            ->set('berkas', $berkas([['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'SPP', 'sisa' => '160000']]))
            ->assertSet('galat', null)
            ->assertSee('Baris 2: Bulan SPP wajib diisi untuk SPP, misalnya 10/2026.')
            ->assertActionDisabled('simpan')
            ->set('berkas', $berkas([['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'SPP', 'bulan' => $bulan->format('m/Y'), 'sisa' => '160000']]))
            ->assertSee('SPP '.$bulan->translatedFormat('F Y'))
            ->assertActionEnabled('simpan')
            ->callAction('simpan')
            ->assertSee('1 tunggakan lama disimpan, total Rp160.000.');

        $this->assertSame(1, Tagihan::query()->where('saldo_awal', true)->count());
    }

    /**
     * Temuan gerbang 3.11 (T7): lencana Hasil di pratinjau tidak terpotong ("Kesala...") karena kolomnya tidak boleh
     * menyempit di bawah lebar lencana.
     */
    public function test_lencana_hasil_pratinjau_tidak_terpotong(): void
    {
        $this->waktuNyata();
        $this->actingAs($this->bendahara);
        $berkas = UploadedFile::fake()->createWithContent('tunggakan.xlsx', (string) file_get_contents($this->tulisBerkas(TemplateTunggakan::LEMBAR_DATA, TemplateTunggakan::KOLOM, [
            ['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'SPP', 'sisa' => '160000'],
        ])));

        Livewire::test(HalamanImporTunggakan::class)
            ->set('berkas', $berkas)
            ->assertSee('Kesalahan')
            ->assertSeeHtml('<td class="whitespace-nowrap px-3 py-2 align-top">');
    }

    /**
     * Temuan gerbang 3.11 (T9): Simpan Impor ada di bawah pratinjau, bersebelahan dengan Buang Berkas Ini, bukan di
     * kepala halaman yang jauh dari pratinjau.
     */
    public function test_simpan_impor_di_bawah_pratinjau_bersama_buang_berkas(): void
    {
        $bulan = $this->waktuNyata()->subMonthNoOverflow();
        $this->actingAs($this->bendahara);
        $berkas = UploadedFile::fake()->createWithContent('tunggakan.xlsx', (string) file_get_contents($this->tulisBerkas(TemplateTunggakan::LEMBAR_DATA, TemplateTunggakan::KOLOM, [
            ['murid' => PilihanMuridImpor::label($this->aisyah), 'jenis' => 'SPP', 'bulan' => $bulan->format('m/Y'), 'sisa' => '160000'],
        ])));

        Livewire::test(HalamanImporTunggakan::class)
            ->assertActionHidden('simpan')
            ->set('berkas', $berkas)
            ->assertActionEnabled('simpan')
            ->assertSeeInOrder(['Pratinjau', 'Simpan Impor', 'Buang Berkas Ini']);
    }

    /**
     * Temuan gerbang 3.11 (T10): judul halaman impor saldo tabungan sependek label tabnya.
     */
    public function test_judul_impor_saldo_tabungan_pendek(): void
    {
        $this->assertSame('Impor Saldo Awal', (new HalamanImporSaldoTabungan)->getTitle());
    }

    public function test_halaman_impor_saldo_tabungan_dan_aksi_batalkan_saldo_awal(): void
    {
        $this->waktuNyata();
        $this->actingAs($this->bendahara);
        $berkas = UploadedFile::fake()->createWithContent('tabungan.xlsx', (string) file_get_contents($this->tulisBerkas(TemplateSaldoTabungan::LEMBAR_DATA, TemplateSaldoTabungan::KOLOM, [
            ['murid' => PilihanMuridImpor::label($this->aisyah), 'saldo' => '25000'],
            ['murid' => PilihanMuridImpor::label($this->bima)],
        ])));

        Livewire::test(HalamanImporSaldoTabungan::class)
            ->set('berkas', $berkas)
            ->assertSee('Saldo awal Rp25.000')
            ->assertDontSee('Bima Sakti')
            ->callAction('simpan')
            ->assertSee('Saldo awal tabungan 1 murid disimpan, total Rp25.000.');

        Livewire::test(ManageSaldoTabungan::class)
            ->assertActionVisible(TestAction::make('batalkanSaldoAwal')->table($this->aisyah))
            ->assertActionHidden(TestAction::make('batalkanSaldoAwal')->table($this->bima))
            ->callAction(TestAction::make('batalkanSaldoAwal')->table($this->aisyah), ['alasan' => 'Salah ketik'])
            ->assertNotified('Saldo awal dibatalkan.');

        $this->assertSame(0, app(BukuTabungan::class)->saldo($this->aisyah));
    }

    public function test_halaman_impor_hanya_untuk_pemegang_izin(): void
    {
        $this->actingAs(Akun::factory()->berperan(PeranBawaan::KepalaRa)->create());
        $this->get(HalamanImporTunggakan::getUrl())->assertForbidden();
        $this->get(HalamanImporSaldoTabungan::getUrl())->assertForbidden();

        $this->actingAs($this->bendahara);
        $this->get(HalamanImporTunggakan::getUrl())->assertOk();
        $this->get(HalamanImporSaldoTabungan::getUrl())->assertOk();
    }
}
