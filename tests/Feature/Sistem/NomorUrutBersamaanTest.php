<?php

namespace Tests\Feature\Sistem;

use App\Actions\Sistem\AmbilNomorUrut;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Dua koneksi database yang meminta nomor bersamaan tidak mendapat nomor yang sama (spec 1.4).
 * Berjalan tanpa RefreshDatabase, karena penguncian baris hanya terlihat antar koneksi
 * jika perubahannya benar-benar disimpan (commit). Baris ujinya dihapus sebelum dan sesudah tes.
 */
class NomorUrutBersamaanTest extends TestCase
{
    private const KUNCI = 'uji-bersamaan:1';

    /**
     * Memastikan tabel ada dan penghitung uji bersih.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('nomor_urut')) {
            Artisan::call('migrate', ['--force' => true]);
        }

        DB::table('nomor_urut')->where('kunci', self::KUNCI)->delete();
    }

    protected function tearDown(): void
    {
        DB::table('nomor_urut')->where('kunci', self::KUNCI)->delete();
        DB::purge('koneksi_kedua');

        parent::tearDown();
    }

    public function test_koneksi_kedua_menunggu_kunci_baris_sampai_koneksi_pertama_selesai(): void
    {
        Config::set('database.connections.koneksi_kedua', Config::get('database.connections.'.Config::get('database.default')));
        $kedua = DB::connection('koneksi_kedua');
        $kedua->statement('SET SESSION innodb_lock_wait_timeout = 1');

        $ambil = app(AmbilNomorUrut::class);
        $this->assertSame(1, $ambil->handle(self::KUNCI));

        DB::beginTransaction();

        try {
            // Koneksi pertama memegang kunci baris di dalam transaksi yang belum selesai.
            $this->assertSame(2, $ambil->handle(self::KUNCI));

            try {
                $kedua->transaction(fn () => $kedua->table('nomor_urut')->where('kunci', self::KUNCI)->lockForUpdate()->first());
                $this->fail('Koneksi kedua seharusnya menunggu kunci baris dan kehabisan waktu tunggu.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
            }
        } finally {
            DB::commit();
        }

        // Setelah koneksi pertama selesai, koneksi kedua membaca nomor terakhir yang benar dan dapat meneruskannya.
        $nomor = $kedua->transaction(function () use ($kedua): int {
            $baris = $kedua->table('nomor_urut')->where('kunci', self::KUNCI)->lockForUpdate()->first();
            $kedua->table('nomor_urut')->where('kunci', self::KUNCI)->update(['nomor_terakhir' => $baris->nomor_terakhir + 1]);

            return $baris->nomor_terakhir + 1;
        });

        $this->assertSame(3, $nomor);
        $this->assertSame(4, $ambil->handle(self::KUNCI));
    }
}
