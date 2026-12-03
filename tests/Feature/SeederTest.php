<?php

namespace Tests\Feature;

use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\KategoriKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use Database\Seeders\AkunContohSeeder;
use Database\Seeders\DatabaseSeeder;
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

        // Satu akun per peran, ditambah akun ibu contoh yang belum aktif.
        $this->assertDatabaseCount('akun', count(AkunContohSeeder::USERNAME) + 1);
        $this->assertDatabaseCount('murid', 6);
        $this->assertDatabaseCount('penempatan_kelas', 6);
        $this->assertDatabaseCount('wali_murid', 3);

        // Tahun Aktif dan tahun berikutnya yang Disiapkan, masing-masing dua kelas, untuk mencoba kenaikan kelas.
        $this->assertDatabaseCount('tahun_ajaran', 2);
        $this->assertDatabaseCount('kelas', 4);
        $this->assertNotNull(TahunAjaran::tujuanKenaikan());

        // Tujuh jenis tagihan bawaan, satu penagihan contoh untuk enam murid, dan satu tagihan diberi keringanan.
        $this->assertDatabaseCount('jenis_tagihan', 7);
        $this->assertDatabaseCount('penagihan', 1);
        $this->assertDatabaseCount('tagihan', 6);
        $this->assertSame(1, Tagihan::query()->where('nominal', 50_000)->count());

        // Kas Tunai dan satu rekening yang tampil ke wali, satu pembayaran tunai Sah, dan satu bukti transfer Menunggu.
        $this->assertDatabaseCount('akun_kas', 2);
        $this->assertSame(1, Pembayaran::query()->where('status', StatusPembayaran::Sah)->whereNotNull('nomor_kuitansi')->count());
        $this->assertSame(1, Pembayaran::query()->where('status', StatusPembayaran::MenungguVerifikasi)->whereNotNull('bukti')->count());
        $this->assertSame(1, Tagihan::query()->where('status', StatusTagihan::Lunas)->count());

        // Lima kategori contoh dan tiga catatan kas contoh, ditambah uang masuk dari pembayaran tunai contoh.
        $this->assertSame(5, KategoriKas::query()->manual()->count());
        $this->assertDatabaseCount('transaksi_kas', 4);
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
     * Seeder data contoh ditolak di produksi.
     */
    public function test_seeder_ditolak_di_produksi(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);

        (new DatabaseSeeder)->run();
    }
}
