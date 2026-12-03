<?php

namespace Tests\Feature\Keuangan;

use App\Models\Kesiswaan\Murid;
use App\Support\Keuangan\BukuTabungan;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Dua penggunaan tabungan bersamaan tidak dapat membuat saldo kurang dari nol (alur 7, Penggunaan tabungan; spec 3.7):
 * penggunaan kedua menunggu kunci rekening sampai yang pertama selesai, lalu membaca saldo terbaru. Berjalan tanpa
 * RefreshDatabase seperti NomorUrutBersamaanTest; murid dan rekening ujinya dihapus sesudah tes.
 */
class TabunganBersamaanTest extends TestCase
{
    private ?int $idMurid = null;

    /**
     * Memastikan tabel ada.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (! Schema::hasTable('tabungan')) {
            Artisan::call('migrate', ['--force' => true]);
        }
    }

    protected function tearDown(): void
    {
        if ($this->idMurid !== null) {
            DB::table('tabungan')->where('murid_id', $this->idMurid)->delete();
            DB::table('murid')->where('id', $this->idMurid)->delete();
        }

        DB::purge('koneksi_kedua');

        parent::tearDown();
    }

    public function test_penggunaan_kedua_menunggu_kunci_rekening_dan_membaca_saldo_terbaru(): void
    {
        $this->idMurid = Murid::factory()->create(['nama_lengkap' => 'Uji Bersamaan'])->id;
        $buku = app(BukuTabungan::class);
        $rekening = $buku->rekening($this->idMurid, kunci: false);
        DB::table('tabungan')->where('id', $rekening->id)->update(['saldo' => 50_000]);

        Config::set('database.connections.koneksi_kedua', Config::get('database.connections.'.Config::get('database.default')));
        $kedua = DB::connection('koneksi_kedua');
        $kedua->statement('SET SESSION innodb_lock_wait_timeout = 1');

        DB::beginTransaction();

        try {
            // Penggunaan pertama mengunci rekening dan mengurangi saldo, tetapi belum selesai.
            $dikunci = $buku->rekening($this->idMurid);
            $dikunci->update(['saldo' => $dikunci->saldo - 40_000]);

            try {
                $kedua->transaction(fn () => $kedua->table('tabungan')->where('id', $rekening->id)->lockForUpdate()->first());
                $this->fail('Penggunaan kedua seharusnya menunggu kunci rekening dan kehabisan waktu tunggu.');
            } catch (QueryException $e) {
                $this->assertStringContainsString('Lock wait timeout', $e->getMessage());
            }
        } finally {
            DB::commit();
        }

        // Setelah yang pertama selesai, penggunaan kedua membaca sisa 10.000, sehingga 40.000 lagi tidak lolos.
        $saldo = (int) $kedua->transaction(fn () => $kedua->table('tabungan')->where('id', $rekening->id)->lockForUpdate()->value('saldo'));
        $this->assertSame(10_000, $saldo);

        try {
            $kedua->table('tabungan')->where('id', $rekening->id)->update(['saldo' => $saldo - 40_000]);
            $this->fail('CHECK seharusnya menolak saldo kurang dari nol.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('tabungan_saldo_check', $e->getMessage());
        }
    }
}
