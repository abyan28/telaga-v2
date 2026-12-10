<?php

namespace Tests\Feature;

use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\StatusKeringanan;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusSetoran;
use App\Enums\Keuangan\StatusTagihan;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Models\Absensi\AbsensiMurid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\KeringananMurid;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Keuangan\Tagihan;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Rapor\Pengukuran;
use App\Models\Sistem\Akun;
use Database\Seeders\AkunContohSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\UjiGrafikContohSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Seeder dapat dijalankan di lingkungan pengembangan, juga berulang kali.
     */
    public function test_seeder_berjalan_di_lokal(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        // Satu akun per peran, akun ibu contoh yang belum aktif, dan lima calon wali PPDB.
        $this->assertDatabaseCount('akun', count(AkunContohSeeder::USERNAME) + 1 + 5);
        // Enam murid contoh dan satu murid Calon dari pendaftaran PPDB yang Diterima.
        $this->assertDatabaseCount('murid', 7);
        $this->assertDatabaseCount('penempatan_kelas', 6);
        $this->assertDatabaseCount('wali_murid', 4);

        // Tahun Aktif dan tahun berikutnya yang Disiapkan, masing-masing dua kelas, untuk mencoba kenaikan kelas.
        $this->assertDatabaseCount('tahun_ajaran', 2);
        $this->assertDatabaseCount('kelas', 4);
        $this->assertNotNull(TahunAjaran::tujuanKenaikan());

        // Tujuh jenis tagihan bawaan, satu penagihan contoh untuk enam murid, dan satu tagihan diberi keringanan.
        $this->assertDatabaseCount('jenis_tagihan', 7);
        $this->assertDatabaseCount('penagihan', 1);
        // Ditambah empat biaya pendaftaran PPDB dan empat biaya penerimaan pendaftaran yang Diterima.
        $this->assertDatabaseCount('tagihan', 14);
        $this->assertSame(1, Tagihan::query()->where('nominal', 50_000)->count());
        // Keringanan per murid: satu SPP yang berlaku mulai bulan depan dan satu Biaya Masuk yang menunggu persetujuan.
        $this->assertDatabaseCount('keringanan_murid', 2);
        $this->assertSame(1, KeringananMurid::query()->where('status', StatusKeringanan::Diajukan)->count());

        // Kas Tunai dan satu rekening yang tampil ke wali, satu pembayaran tunai Sah, dan satu bukti transfer Menunggu.
        $this->assertDatabaseCount('akun_kas', 2);
        // Ditambah tiga biaya pendaftaran PPDB yang dibayar tunai.
        $this->assertSame(4, Pembayaran::query()->where('cara', CaraPembayaran::DicatatBendahara)->where('status', StatusPembayaran::Sah)->whereNotNull('nomor_kuitansi')->count());
        $this->assertSame(1, Pembayaran::query()->where('status', StatusPembayaran::MenungguVerifikasi)->whereNotNull('bukti')->count());

        // Lima kategori contoh dan tiga catatan kas contoh, ditambah uang masuk dari pembayaran tunai contoh.
        $this->assertSame(5, KategoriKas::query()->manual()->count());
        $this->assertSame(7, TransaksiKas::query()->whereNull('setoran_tabungan_id')->whereNull('mutasi_tabungan_id')->whereDoesntHave('pembayaran', fn ($q) => $q->where('cara', CaraPembayaran::DariTabungan))->count());

        // Tabungan: setoran kelas Dicatat dan Diposting, setoran langsung, dan satu tagihan dibayar dari tabungan.
        $this->assertSame([StatusSetoran::Dicatat->value => 1, StatusSetoran::Diposting->value => 2], SetoranTabungan::query()->get()->countBy(fn (SetoranTabungan $s): string => $s->status->value)->sortKeys()->all());
        $this->assertSame(1, Pembayaran::query()->where('cara', CaraPembayaran::DariTabungan)->where('status', StatusPembayaran::Sah)->count());
        $this->assertSame(5, Tagihan::query()->where('status', StatusTagihan::Lunas)->count());
        $this->assertDatabaseCount('transaksi_kas', 11);

        // PPDB: tiga jenis dokumen bawaan dan satu periode Dibuka untuk tahun berikutnya dengan ketiganya wajib, berisi
        // lima pendaftaran contoh pada setiap langkah pemeriksaan.
        $this->assertDatabaseCount('jenis_dokumen', 3);
        $periode = PeriodePpdb::query()->sole();
        $this->assertSame(StatusPeriodePpdb::Dibuka, $periode->status);
        $this->assertSame(
            ['daftar_tunggu' => 1, 'dikirim' => 2, 'diterima' => 1, 'perlu_perbaikan' => 1],
            Pendaftaran::query()->get()->countBy(fn (Pendaftaran $p): string => $p->status->value)->sortKeys()->all(),
        );
        $this->assertSame(TahunAjaran::berikutnya()?->id, $periode->tahun_ajaran_id);
        $this->assertSame(3, $periode->dokumenWajib()->count());
    }

    /**
     * Data contoh berisi satu akun aktif untuk setiap peran bawaan.
     */
    public function test_data_contoh_berisi_satu_akun_untuk_setiap_peran(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (AkunContohSeeder::USERNAME as $username => $kode) {
            $akun = Akun::query()->where('username', $username)->firstOrFail();

            $this->assertSame(Akun::STATUS_AKTIF, $akun->status);
            $this->assertSame([$kode->value], $akun->peran->pluck('kode.value')->all());
            $this->assertTrue(Hash::check('password', $akun->password));
        }
    }

    /**
     * Data bantu pemeriksaan grafik (tahap 7A) berisi tren pengukuran, ketidakhadiran, dan tunggakan, juga bila diulang.
     */
    public function test_seeder_uji_grafik_berjalan(): void
    {
        $this->travelTo('2026-12-08 09:00:00');
        $this->seed(DatabaseSeeder::class);
        $this->seed(UjiGrafikContohSeeder::class);
        $this->seed(UjiGrafikContohSeeder::class);

        // Juli sampai November untuk dua anak, ditambah Desember dari data bantu rapor.
        $this->assertGreaterThanOrEqual(11, Pengukuran::query()->count());
        $this->assertTrue(AbsensiMurid::query()->where('status', '!=', 'hadir')->exists());
        $this->assertSame(4, Tagihan::query()->where('nama', 'like', 'Kegiatan Contoh%')->count());
    }

    /**
     * Seeder data contoh ditolak di produksi.
     */
    public function test_seeder_ditolak_di_produksi(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        (new DatabaseSeeder)->run();
    }
}
