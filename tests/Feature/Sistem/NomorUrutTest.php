<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AmbilNomorUrut;
use App\Models\Sistem\NomorUrut;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

/**
 * Nomor urut berurutan, terpisah per kunci, dan tanpa celah (spec 1.4).
 */
class NomorUrutTest extends TestCase
{
    use RefreshDatabase;

    public function test_nomor_berurutan_dari_satu_dan_membuat_baris_otomatis(): void
    {
        $ambil = app(AmbilNomorUrut::class);

        $this->assertDatabaseMissing('nomor_urut', ['kunci' => 'kuitansi:2027']);
        $this->assertSame(1, $ambil->handle('kuitansi:2027'));
        $this->assertSame(2, $ambil->handle('kuitansi:2027'));
        $this->assertSame(3, $ambil->handle('kuitansi:2027'));
        $this->assertSame(3, NomorUrut::query()->where('kunci', 'kuitansi:2027')->value('nomor_terakhir'));
    }

    public function test_kunci_berbeda_punya_penghitung_sendiri_dan_masa_baru_mulai_dari_satu(): void
    {
        $ambil = app(AmbilNomorUrut::class);

        $this->assertSame(1, $ambil->handle('kuitansi:2027'));
        $this->assertSame(2, $ambil->handle('kuitansi:2027'));
        $this->assertSame(1, $ambil->handle('nis:2027'));
        $this->assertSame(1, $ambil->handle('kuitansi:2028'));
        $this->assertSame(3, $ambil->handle('kuitansi:2027'));
        $this->assertSame(3, NomorUrut::count());
    }

    public function test_nomor_ikut_batal_jika_transaksi_pemanggil_dibatalkan_sehingga_tanpa_celah(): void
    {
        $ambil = app(AmbilNomorUrut::class);
        $this->assertSame(1, $ambil->handle('surat:2026/2027'));

        try {
            DB::transaction(function () use ($ambil) {
                $this->assertSame(2, $ambil->handle('surat:2026/2027'));

                throw new RuntimeException('gagal setelah mengambil nomor');
            });
        } catch (RuntimeException) {
            // Dibatalkan dengan sengaja.
        }

        $this->assertSame(2, $ambil->handle('surat:2026/2027'));
    }

    public function test_kunci_tidak_boleh_ganda_di_database(): void
    {
        NomorUrut::create(['kunci' => 'nis:2027', 'nomor_terakhir' => 1]);

        $this->expectException(QueryException::class);

        NomorUrut::create(['kunci' => 'nis:2027', 'nomor_terakhir' => 5]);
    }

    /**
     * Baris yang sudah ada dinaikkan dengan satu UPDATE yang langsung mengunci eksklusif. Menyisipkan lebih
     * dulu (INSERT IGNORE) memegang kunci bersama pada baris yang ada, sehingga dua proses yang meminta
     * bersamaan saling menunggu dan salah satunya gagal dengan deadlock.
     */
    public function test_baris_yang_sudah_ada_dinaikkan_tanpa_menyisipkan_lebih_dulu_agar_tidak_deadlock(): void
    {
        $ambil = app(AmbilNomorUrut::class);
        $ambil->handle('surat:2026/2027');

        $perintah = [];
        DB::listen(function ($query) use (&$perintah): void {
            $perintah[] = strtolower($query->sql);
        });

        $this->assertSame(2, $ambil->handle('surat:2026/2027'));

        $this->assertSame([], array_values(array_filter($perintah, fn (string $sql): bool => str_starts_with($sql, 'insert'))));
        $this->assertNotEmpty(array_filter($perintah, fn (string $sql): bool => str_starts_with($sql, 'update `nomor_urut`')));
    }
}
