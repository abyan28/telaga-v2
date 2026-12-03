<?php

namespace Database\Seeders;

use App\Actions\Keuangan\CatatKas;
use App\Actions\Keuangan\PindahDana;
use App\Actions\Keuangan\SimpanKategoriKas;
use App\Enums\Keuangan\ArahKategori;
use App\Enums\Keuangan\JenisAkunKas;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\KategoriKas;
use App\Models\Sistem\Akun;
use Illuminate\Database\Seeder;

/**
 * Data contoh kas: kategori umum (BOP, Infak, Honor Guru, ATK, Listrik) dan beberapa catatan kas. Hanya untuk
 * pengembangan, dijalankan lewat action agar log ikut terbentuk.
 */
class KasContohSeeder extends Seeder
{
    /**
     * Membuat kategori dan catatan contoh jika belum ada kategori manual.
     */
    public function run(): void
    {
        $bendahara = Akun::query()->where('username', 'bendahara')->first();
        $tunai = AkunKas::query()->where('jenis', JenisAkunKas::Tunai)->first();
        $bank = AkunKas::query()->where('jenis', JenisAkunKas::Bank)->first();

        if ($bendahara === null || $tunai === null || $bank === null || KategoriKas::query()->manual()->exists()) {
            return;
        }

        $kategori = [];

        foreach (['BOP' => ArahKategori::Masuk, 'Infak' => ArahKategori::Masuk, 'Honor Guru' => ArahKategori::Keluar, 'ATK' => ArahKategori::Keluar, 'Listrik' => ArahKategori::Keluar] as $nama => $arah) {
            $kategori[$nama] = app(SimpanKategoriKas::class)->handle($bendahara, ['nama' => $nama, 'arah' => $arah->value]);
        }

        $tanggal = today()->toDateString();
        $catat = app(CatatKas::class);
        $catat->handle($bendahara, ['jenis' => 'masuk', 'tanggal' => $tanggal, 'akun_kas_id' => $bank->id, 'kategori_kas_id' => $kategori['BOP']->id, 'nominal' => 3_000_000, 'keterangan' => 'Contoh BOP tahap 1']);
        $catat->handle($bendahara, ['jenis' => 'keluar', 'tanggal' => $tanggal, 'akun_kas_id' => $tunai->id, 'kategori_kas_id' => $kategori['ATK']->id, 'nominal' => 85_000, 'keterangan' => 'Contoh kertas dan spidol']);
        app(PindahDana::class)->handle($bendahara, ['tanggal' => $tanggal, 'akun_kas_id' => $tunai->id, 'akun_kas_tujuan_id' => $bank->id, 'nominal' => 200_000, 'keterangan' => 'Contoh setor tunai ke bank']);
    }
}
