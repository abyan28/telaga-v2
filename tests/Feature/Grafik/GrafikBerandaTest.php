<?php

namespace Tests\Feature\Grafik;

use App\Actions\Absensi\SimpanAbsensiKelas;
use App\Actions\Keuangan\BatalkanTransaksiKas;
use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\SetoranLangsung;
use App\Enums\Absensi\StatusAbsensi;
use App\Enums\Beranda\JenisGrafik;
use App\Enums\Kesiswaan\JenisKelamin;
use App\Enums\Kesiswaan\JenisPenugasan;
use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\PeranBawaan;
use App\Livewire\Beranda\GrafikBeranda;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use App\Support\Kesiswaan\KelengkapanMurid;
use App\Support\Keuangan\LaporanKas;
use App\Support\Keuangan\RekapTunggakan;
use App\Support\Rupiah;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon as Tanggal;
use Livewire\Livewire;
use Tests\Support\DataAkademikUji;
use Tests\Support\DataGrafikUji;
use Tests\Support\DataMuridUji;
use Tests\Support\DataPpdbUji;
use Tests\Support\DataTagihanUji;
use Tests\TestCase;

/**
 * Grafik beranda panel staf (spec 7A.2 dan 7A.3): angkanya sama dengan laporan, dan hanya tampil untuk yang berhak.
 * Waktu uji: 15/09/2027, tahun ajaran 2027/2028 (mulai 12/07/2027).
 */
class GrafikBerandaTest extends TestCase
{
    use DataAkademikUji;
    use DataGrafikUji;
    use DataMuridUji;
    use DataPpdbUji;
    use DataTagihanUji;
    use RefreshDatabase;

    private TahunAjaran $tahun;

    private Kelas $kelas;

    private Akun $kepala;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2027-09-15 09:00:00');
        $this->tahun = $this->buatTahun(2027, StatusTahunAjaran::Aktif);
        $this->kelas = $this->buatKelas($this->tahun, 'A1');
        $this->kepala = Akun::factory()->berperan(PeranBawaan::KepalaRa)->create();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    /**
     * Akun kas tunai dan kategori masuk serta keluar, lalu catatan Juli sampai September.
     *
     * @return array{akun: AkunKas, batal: TransaksiKas}
     */
    private function isiKas(): array
    {
        $bendahara = Akun::factory()->berperan(PeranBawaan::Bendahara)->create();
        $akun = AkunKas::factory()->create(['nama' => 'Kas Tunai', 'saldo_awal' => 100_000, 'tanggal_saldo_awal' => '2027-07-01']);
        $infak = KategoriKas::query()->create(['nama' => 'Infak', 'arah' => ArahKategori::Masuk]);
        $atk = KategoriKas::query()->create(['nama' => 'ATK', 'arah' => ArahKategori::Keluar]);
        $catat = fn (string $jenis, string $tanggal, int $nominal) => app(CatatKas::class)->handle($bendahara, [
            'jenis' => $jenis, 'tanggal' => $tanggal, 'akun_kas_id' => $akun->id,
            'kategori_kas_id' => $jenis === 'masuk' ? $infak->id : $atk->id, 'nominal' => $nominal, 'keterangan' => 'Uji',
        ]);

        $catat('masuk', '2027-07-15', 50_000);
        $catat('keluar', '2027-08-02', 20_000);
        $catat('masuk', '2027-09-01', 70_000);
        $batal = $catat('masuk', '2027-09-02', 999_000);
        app(BatalkanTransaksiKas::class)->handle($bendahara, $batal, 'Salah ketik');
        app(SetoranLangsung::class)->handle($bendahara, ['murid_id' => $this->buatMurid()->id, 'tanggal' => '2027-09-03', 'nominal' => 40_000, 'akun_kas_id' => $akun->id]);

        return ['akun' => $akun, 'batal' => $batal];
    }

    // ---- Hak melihat ----

    public function test_admin_dan_kepala_ra_melihat_semua_grafik_keuangan_murid_dan_ppdb(): void
    {
        foreach ([PeranBawaan::Admin, PeranBawaan::KepalaRa] as $peran) {
            $kartu = JenisGrafik::untuk(Akun::factory()->berperan($peran)->create());

            foreach ([JenisGrafik::Murid, JenisGrafik::Kehadiran, JenisGrafik::ArusKas, JenisGrafik::SaldoKas, JenisGrafik::UangKas, JenisGrafik::Tunggakan, JenisGrafik::PpdbTahunan, JenisGrafik::PpdbPeriode] as $jenis) {
                $this->assertContains($jenis, $kartu, "{$peran->value} {$jenis->value}");
            }
        }
    }

    public function test_bendahara_operator_dan_guru_hanya_melihat_grafiknya(): void
    {
        $harapan = [
            PeranBawaan::Bendahara->value => ['arus-kas', 'saldo-kas', 'uang-kas', 'tunggakan'],
            PeranBawaan::Operator->value => ['murid', 'kelengkapan-emis', 'kehadiran', 'ppdb-tahunan', 'ppdb-periode'],
            PeranBawaan::Guru->value => ['kehadiran', 'kemajuan-rapor'],
        ];

        foreach ($harapan as $peran => $kartu) {
            $akun = Akun::factory()->berperan(PeranBawaan::from($peran))->create();
            $this->assertSame($kartu, array_map(fn (JenisGrafik $j): string => $j->value, JenisGrafik::untuk($akun)), $peran);

            foreach (JenisGrafik::cases() as $jenis) {
                $halaman = Livewire::actingAs($akun)->test(GrafikBeranda::class, ['jenis' => $jenis->value]);
                in_array($jenis->value, $kartu, true) ? $halaman->assertOk() : $halaman->assertForbidden();
            }
        }
    }

    public function test_beranda_menampilkan_bagian_grafik(): void
    {
        $this->actingAs($this->kepala)->get('/staf')->assertOk()->assertSee('data-grafik-beranda', false);
    }

    public function test_kartu_keuangan_ditolak_untuk_guru_dan_jenis_asing(): void
    {
        $guru = $this->buatGuru();

        foreach (['arus-kas', 'saldo-kas', 'uang-kas', 'tunggakan', 'ppdb-periode', 'tidak-ada'] as $jenis) {
            Livewire::actingAs($guru)->test(GrafikBeranda::class, ['jenis' => $jenis])->assertForbidden();
        }
    }

    public function test_semua_kartu_terbuka_saat_belum_ada_data(): void
    {
        $this->kelas->delete();
        $admin = Akun::factory()->berperan(PeranBawaan::Admin)->create();

        foreach (JenisGrafik::untuk($admin) as $jenis) {
            Livewire::actingAs($admin)->test(GrafikBeranda::class, ['jenis' => $jenis->value])->assertOk();
        }

        $this->tahun->semester()->delete();
        $this->tahun->delete();

        foreach (JenisGrafik::untuk($admin) as $jenis) {
            Livewire::actingAs($admin)->test(GrafikBeranda::class, ['jenis' => $jenis->value])->assertOk();
        }
    }

    public function test_saringan_palsu_diganti_bawaan(): void
    {
        $this->isiKas();

        Livewire::actingAs($this->kepala)->test(GrafikBeranda::class, ['jenis' => 'arus-kas'])
            ->set('saringan.akun', '999999')
            ->assertSet('saringan.akun', 'semua')
            ->set('saringan.tahun', ['x'])
            ->assertSet('saringan.tahun', (string) $this->tahun->id);
    }

    // ---- Keuangan ----

    public function test_pemasukan_dan_pengeluaran_sama_dengan_laporan_kas(): void
    {
        $this->isiKas();

        $nilai = $this->nilaiSeri(JenisGrafik::ArusKas, $this->kepala);

        $this->assertSame([50_000, 0, 70_000], $nilai['Pemasukan']);
        $this->assertSame([0, 20_000, 0], $nilai['Pengeluaran']);
        $this->assertSame(app(LaporanKas::class)->handle(Tanggal::parse('2027-09-01'))['totalMasuk'], $nilai['Pemasukan'][2]);

        $tahunan = $this->nilaiSeri(JenisGrafik::ArusKas, $this->kepala, ['tampilan' => 'tahun']);
        $this->assertSame([120_000], $tahunan['Pemasukan']);
        $this->assertSame([20_000], $tahunan['Pengeluaran']);
    }

    public function test_saringan_akun_kas_mengubah_angka(): void
    {
        $this->isiKas();
        $lain = AkunKas::factory()->bank()->create(['nama' => 'Bank', 'saldo_awal' => 500_000, 'tanggal_saldo_awal' => '2027-07-01']);

        $this->assertSame([0, 0, 0], $this->nilaiSeri(JenisGrafik::ArusKas, $this->kepala, ['akun' => $lain->id])['Pemasukan']);
        $this->assertSame([500_000, 500_000, 500_000], $this->nilaiSeri(JenisGrafik::SaldoKas, $this->kepala, ['akun' => $lain->id])['Saldo']);
    }

    public function test_saldo_dan_uang_kas_sama_dengan_laporan(): void
    {
        $this->isiKas();

        $saldo = $this->nilaiSeri(JenisGrafik::SaldoKas, $this->kepala)['Saldo'];
        $uang = $this->nilaiSeri(JenisGrafik::UangKas, $this->kepala);

        $this->assertSame([150_000, 130_000, 240_000], $saldo);
        $this->assertSame([0, 0, 40_000], $uang['Titipan tabungan']);
        $this->assertSame([150_000, 130_000, 200_000], $uang['Uang sekolah']);

        foreach ($saldo as $i => $jumlah) {
            $this->assertSame($jumlah, $uang['Uang sekolah'][$i] + $uang['Titipan tabungan'][$i]);
        }
    }

    public function test_tunggakan_per_bulan_tagihan_sama_dengan_rekap(): void
    {
        $murid = $this->buatMurid();
        // SPP masuk bulan SPP-nya walau jatuh temponya bulan berikutnya.
        $this->buatTagihanUji($murid, KodeJenisTagihan::Spp, ['bulan' => '2027-07-01', 'jatuh_tempo' => '2027-08-10', 'nominal' => 200_000, 'terbayar' => 50_000]);
        // Sekali bayar masuk bulan jatuh temponya.
        $this->buatTagihanUji($murid, ubah: ['jatuh_tempo' => '2027-08-31', 'nominal' => 80_000]);
        // Tunggakan lama di luar tahun ajaran ini.
        $this->buatTagihanUji($murid, ubah: ['jatuh_tempo' => '2027-03-31', 'nominal' => 30_000]);
        // Belum jatuh tempo dan sudah lunas: bukan tunggakan.
        $this->buatTagihanUji($murid, ubah: ['jatuh_tempo' => '2027-09-30', 'nominal' => 10_000]);
        $this->buatTagihanUji($murid, ubah: ['jatuh_tempo' => '2027-07-31', 'nominal' => 10_000, 'terbayar' => 10_000]);

        $grafik = $this->panel(JenisGrafik::Tunggakan, $this->kepala)[0]->grafik;

        $this->assertSame([150_000, 80_000, 0], $grafik->seri[0]->nilai);
        $this->assertSame(260_000, (new RekapTunggakan)->ringkasan()['total']);
        $this->assertStringContainsString(Rupiah::format(260_000), (string) $grafik->catatan);
        $this->assertStringContainsString(Rupiah::format(30_000), (string) $grafik->catatan);

        $spp = $this->panel(JenisGrafik::Tunggakan, $this->kepala, ['jenis' => $this->jenis(KodeJenisTagihan::Spp)->id])[0]->grafik;
        $this->assertSame([150_000, 0, 0], $spp->seri[0]->nilai);
    }

    // ---- Murid dan kehadiran ----

    public function test_kehadiran_dari_hari_yang_sudah_diisi_saja(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $kelasB = $this->buatKelas($this->tahun, 'B1', 'B');
        $aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $bima = $this->buatMurid(['nama_lengkap' => 'Bima']);
        $citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $this->tempatkan($aisyah, $this->kelas, '2027-07-12');
        $this->tempatkan($bima, $this->kelas, '2027-07-12');
        $this->tempatkan($citra, $kelasB, '2027-07-12');
        $simpan = fn (Kelas $k, string $tanggal, array $baris) => app(SimpanAbsensiKelas::class)->handle($operator, $k->id, $tanggal, $baris);
        $simpan($this->kelas, '2027-08-02', [['murid_id' => $aisyah->id, 'status' => StatusAbsensi::Hadir->value], ['murid_id' => $bima->id, 'status' => StatusAbsensi::Sakit->value]]);
        $simpan($this->kelas, '2027-08-03', [['murid_id' => $aisyah->id, 'status' => StatusAbsensi::Hadir->value], ['murid_id' => $bima->id, 'status' => StatusAbsensi::Hadir->value]]);
        $simpan($kelasB, '2027-08-02', [['murid_id' => $citra->id, 'status' => StatusAbsensi::Alpa->value]]);

        // Semua kelas: 3 hadir dari 5 hari yang diisi. Juli dan September belum diisi sama sekali.
        $this->assertSame([null, 60.0, null], $this->nilaiSeri(JenisGrafik::Kehadiran, $this->kepala)['Hadir']);
        $this->assertSame([null, 75.0, null], $this->nilaiSeri(JenisGrafik::Kehadiran, $this->kepala, ['kelas' => $this->kelas->id])['Hadir']);

        $rekap = app(RekapAbsensi::class)->perKelasBulan($this->kelas, Tanggal::parse('2027-08-01'));
        $gabungan = app(RekapAbsensi::class)->perBulan([$this->kelas->id], [Tanggal::parse('2027-08-01')])['2027-08'];

        foreach (['hadir', 'sakit', 'izin', 'alpa', 'belum'] as $kunci) {
            $this->assertSame(array_sum(array_column($rekap['baris'], $kunci)), $gabungan[$kunci], $kunci);
        }
    }

    public function test_jumlah_murid_per_tahun_dan_saringannya(): void
    {
        $this->tempatkan($this->buatMurid(['jenis_kelamin' => JenisKelamin::LakiLaki]), $this->kelas, '2027-07-12');
        $this->tempatkan($this->buatMurid(['jenis_kelamin' => JenisKelamin::Perempuan]), $this->kelas, '2027-07-12');
        $this->tempatkan($this->buatMurid(['jenis_kelamin' => JenisKelamin::Perempuan]), $this->buatKelas($this->tahun, 'B1', 'B'), '2027-07-12');

        $this->assertSame([3], $this->nilaiSeri(JenisGrafik::Murid, $this->kepala)['Murid']);
        $this->assertSame([2], $this->nilaiSeri(JenisGrafik::Murid, $this->kepala, ['jk' => 'p'])['Murid']);
        $this->assertSame([2], $this->nilaiSeri(JenisGrafik::Murid, $this->kepala, ['kelompok' => 'a'])['Murid']);
        $this->assertSame([1], $this->nilaiSeri(JenisGrafik::Murid, $this->kepala, ['kelompok' => 'a', 'jk' => 'l'])['Murid']);
    }

    public function test_guru_hanya_melihat_kehadiran_kelasnya(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $guru = $this->buatGuru();
        $this->buatPenugasan($this->kelas, $guru, JenisPenugasan::WaliKelas, '2027-07-12');
        // Nama bertanda hubung: ID acak Livewire hanya huruf dan angka, sehingga tidak bisa kebetulan memuatnya.
        $kelasLain = $this->buatKelas($this->tahun, 'B-1', 'B');
        $aisyah = $this->buatMurid(['nama_lengkap' => 'Aisyah']);
        $citra = $this->buatMurid(['nama_lengkap' => 'Citra']);
        $this->tempatkan($aisyah, $this->kelas, '2027-07-12');
        $this->tempatkan($citra, $kelasLain, '2027-07-12');
        app(SimpanAbsensiKelas::class)->handle($operator, $this->kelas->id, '2027-08-02', [['murid_id' => $aisyah->id, 'status' => StatusAbsensi::Hadir->value]]);
        app(SimpanAbsensiKelas::class)->handle($operator, $kelasLain->id, '2027-08-02', [['murid_id' => $citra->id, 'status' => StatusAbsensi::Alpa->value]]);

        $this->assertSame([null, 100.0, null], $this->nilaiSeri(JenisGrafik::Kehadiran, $guru)['Hadir']);

        // Memaksa kelas lain lewat saringan tidak membuka datanya.
        $this->assertSame([null, 100.0, null], $this->nilaiSeri(JenisGrafik::Kehadiran, $guru, ['kelas' => $kelasLain->id])['Hadir']);
        Livewire::actingAs($guru)->test(GrafikBeranda::class, ['jenis' => 'kehadiran'])
            ->set('saringan.kelas', (string) $kelasLain->id)
            ->assertSet('saringan.kelas', 'semua')
            ->assertDontSee('B-1');

        // Guru tanpa kelas melihat grafik kosong.
        $tanpaKelas = $this->buatGuru('Bu Baru');
        $this->assertTrue($this->panel(JenisGrafik::Kehadiran, $tanpaKelas)[0]->grafik->kosong());
        $this->assertTrue($this->panel(JenisGrafik::KemajuanRapor, $tanpaKelas)[0]->grafik->kosong());
    }

    public function test_kemajuan_rapor_per_kelas_menurut_status(): void
    {
        $guru = $this->buatGuru();
        $this->buatPenugasan($this->kelas, $guru, JenisPenugasan::WaliKelas, '2027-07-12');
        $kelasLain = $this->buatKelas($this->tahun, 'B1', 'B');
        $semester = $this->tahun->semester->firstWhere('jenis', JenisSemester::Ganjil);
        $murid = [];

        foreach (['Aisyah', 'Bima', 'Citra', 'Dani'] as $nama) {
            $murid[$nama] = $this->buatMurid(['nama_lengkap' => $nama]);
            $this->tempatkan($murid[$nama], $this->kelas, '2027-07-12');
        }

        $this->tempatkan($this->buatMurid(['nama_lengkap' => 'Eka']), $kelasLain, '2027-07-12');

        $buat = fn (string $nama, StatusRapor $status, int $versi = 1, JenisRapor $jenis = JenisRapor::Utama) => Rapor::query()->create([
            'murid_id' => $murid[$nama]->id, 'semester_id' => $semester->id, 'kelas_id' => $this->kelas->id, 'jenis' => $jenis, 'versi' => $versi, 'status' => $status,
        ]);
        $buat('Aisyah', StatusRapor::Terbit);
        $buat('Bima', StatusRapor::Terbit);
        $buat('Bima', StatusRapor::Draf, 2);
        $buat('Citra', StatusRapor::Diajukan);
        $buat('Dani', StatusRapor::Terbit, jenis: JenisRapor::Hafalan);

        $milikGuru = $this->panel(JenisGrafik::KemajuanRapor, $guru)[0]->grafik;
        $this->assertSame(['A1'], $milikGuru->kategori);
        $this->assertSame(
            ['Terbit' => [1], 'Diajukan' => [1], 'Draf atau dikembalikan' => [1], 'Belum dibuat' => [1]],
            $this->nilaiSeri(JenisGrafik::KemajuanRapor, $guru),
        );

        $this->assertSame(['A1', 'B1'], $this->panel(JenisGrafik::KemajuanRapor, $this->kepala)[0]->grafik->kategori);
        $this->assertSame([1, 1], $this->nilaiSeri(JenisGrafik::KemajuanRapor, $this->kepala)['Belum dibuat']);
    }

    public function test_kelengkapan_emis_sama_dengan_halaman_kelengkapan_data(): void
    {
        $operator = Akun::factory()->berperan(PeranBawaan::Operator)->create();
        $this->assertTrue($this->panel(JenisGrafik::KelengkapanEmis, $operator)[0]->grafik->kosong());

        $this->tempatkan($this->buatMurid(['nik' => '3215010101220001']), $this->kelas, '2027-07-12');
        $this->buatMurid(['nik' => null]);

        $grafik = $this->panel(JenisGrafik::KelengkapanEmis, $operator)[0]->grafik;
        $this->assertSame(50, array_combine($grafik->kategori, $grafik->seri[0]->nilai)['NIK']);
        $this->assertSame(
            array_column(array_filter(app(KelengkapanMurid::class)->hitungan(), fn (array $i): bool => $i['wajib']), 'persen'),
            $grafik->seri[0]->nilai,
        );

        $kelas = $this->panel(JenisGrafik::KelengkapanEmis, $operator, ['kelas' => $this->kelas->id])[0]->grafik;
        $this->assertSame(100, array_combine($kelas->kategori, $kelas->seri[0]->nilai)['NIK']);
        $this->assertStringContainsString('dari 1 murid', (string) $kelas->catatan);
    }

    // ---- PPDB ----

    public function test_pendaftar_per_tahun_tanpa_draf_dan_saringan_jalur(): void
    {
        $periode = $this->buatPeriode($this->buatTahun(2028));
        $this->buatPendaftaran($periode, StatusPendaftaran::Draf);
        $this->buatPendaftaran($periode, StatusPendaftaran::Dikirim);
        $this->buatPendaftaran($periode, StatusPendaftaran::Diterima);
        $this->buatPendaftaran($periode, StatusPendaftaran::Ditolak, JenisPendaftaran::Pindahan);

        $nilai = $this->nilaiSeri(JenisGrafik::PpdbTahunan, $this->kepala);
        $this->assertSame([3], $nilai['Pendaftar']);
        $this->assertSame([1], $nilai['Diterima']);
        $this->assertSame([1], $this->nilaiSeri(JenisGrafik::PpdbTahunan, $this->kepala, ['jalur' => 'pindahan'])['Pendaftar']);
    }

    public function test_rincian_pendaftar_satu_periode(): void
    {
        $this->buatWilayahUji();
        $periode = $this->buatPeriode($this->buatTahun(2028), kuota: 10);
        $this->buatPendaftaran($periode, StatusPendaftaran::Draf);
        $this->buatPendaftaran($periode, StatusPendaftaran::Dikirim, ubah: [
            'jenis_kelamin' => 'L', 'tanggal_lahir' => '2023-03-01',
            'data_formulir' => ['kode_wilayah' => $this->desaUji, 'ukuran_baju' => 'M', 'sudah_mengaji' => true, 'ayah_pekerjaan' => 'lainnya'],
        ]);
        $this->buatPendaftaran($periode, StatusPendaftaran::DaftarTunggu, ubah: ['jenis_kelamin' => 'P', 'tanggal_lahir' => '2022-03-01']);

        $panel = $this->panel(JenisGrafik::PpdbPeriode, $this->kepala);

        $this->assertSame(['Dikirim' => 1, 'Perlu perbaikan' => 0, 'Daftar tunggu' => 1, 'Diterima' => 0, 'Ditolak' => 0, 'Dibatalkan' => 0], $this->isiPanel($panel, 'Menurut Status'));
        $this->assertSame(['Terisi' => 1, 'Sisa' => 9], $this->isiPanel($panel, 'Kursi dari Kuota'));
        $this->assertSame(['Laki-laki' => 1, 'Perempuan' => 1], $this->isiPanel($panel, 'Jenis Kelamin'));
        $this->assertSame(['5 tahun' => 1, '6 tahun' => 1], $this->isiPanel($panel, 'Usia pada 30 Juni'));
        $this->assertSame(['Klari' => 1, 'Tidak diisi' => 1], $this->isiPanel($panel, 'Asal Kecamatan'));
        $this->assertSame(['M' => 1, 'Tidak diisi' => 1], $this->isiPanel($panel, 'Ukuran Baju Seragam'));
        $this->assertSame(['Sudah' => 1, 'Belum' => 0, 'Tidak diisi' => 1], $this->isiPanel($panel, 'Sudah Mengaji'));
        $this->assertSame(['Sep 27' => 2], $this->isiPanel($panel, 'Formulir Masuk per Bulan'));

        Livewire::actingAs($this->kepala)->test(GrafikBeranda::class, ['jenis' => 'ppdb-periode'])
            ->assertSee('Orang Tua')
            ->assertSee('Pekerjaan Ayah')
            ->set('saringan.jalur', 'pindahan')
            ->assertDontSee('Menurut Jalur')
            ->assertSee('Belum ada formulir yang dikirim.');
    }

    /**
     * Pilihan tahun ajaran dan semester menaruh tahun yang Aktif di atas tahun mendatang (temuan T3 gerbang 7A).
     */
    public function test_pilihan_tahun_dan_semester_aktif_di_atas(): void
    {
        $mendatang = $this->buatTahun(2028, StatusTahunAjaran::Disiapkan);

        $tahun = JenisGrafik::Tunggakan->penyusun()->saringan($this->kepala, [])[0];
        $this->assertSame([$this->tahun->id, $mendatang->id], array_keys($tahun->pilihan));

        $semester = JenisGrafik::KemajuanRapor->penyusun()->saringan($this->kepala, [])[0];
        $this->assertSame('Ganjil '.$this->tahun->nama, array_values($semester->pilihan)[0]);
        $this->assertSame(
            ['Ganjil '.$this->tahun->nama, 'Genap '.$this->tahun->nama, 'Ganjil '.$mendatang->nama, 'Genap '.$mendatang->nama],
            array_values($semester->pilihan),
        );
    }
}
