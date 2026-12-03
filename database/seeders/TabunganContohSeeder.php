<?php

namespace Database\Seeders;

use App\Actions\Keuangan\BayarDariTabungan;
use App\Actions\Keuangan\PostingSetoran;
use App\Actions\Keuangan\SetoranLangsung;
use App\Actions\Keuangan\SimpanSetoranKelas;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\SetoranTabungan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\PembagianTabungan;
use Illuminate\Database\Seeder;

/**
 * Data contoh tabungan: satu setoran kelas yang masih Dicatat, satu yang sudah Diposting, satu setoran langsung, dan
 * satu pembayaran tagihan dari tabungan. Hanya untuk pengembangan, dijalankan lewat action agar log ikut terbentuk.
 */
class TabunganContohSeeder extends Seeder
{
    /**
     * Membuat setoran contoh di kelas wali kelas `guru` jika belum ada setoran.
     */
    public function run(): void
    {
        $guru = Akun::query()->where('username', 'guru')->first();
        $bendahara = Akun::query()->where('username', 'bendahara')->first();
        $tahun = TahunAjaran::aktif();

        if ($guru === null || $bendahara === null || $tahun === null || SetoranTabungan::query()->exists()) {
            return;
        }

        $kelas = Kelas::diampuOleh($guru, today(), hanyaWaliKelas: true)->where('tahun_ajaran_id', $tahun->id)->first();
        $murid = $kelas === null ? [] : PenempatanKelas::query()->berlakuPada(today())->where('kelas_id', $kelas->id)
            ->with('murid')->orderBy('murid_id')->get()->pluck('murid')->all();

        if ($kelas === null || count($murid) < 2) {
            return;
        }

        $kemarin = today()->subDay()->toDateString();
        $rincian = fn (int $nominal): array => array_map(fn ($satu): array => ['murid_id' => $satu->id, 'nominal' => $nominal], $murid);

        $diposting = app(SimpanSetoranKelas::class)->handle($guru, ['kelas_id' => $kelas->id, 'tanggal' => $kemarin, 'rincian' => $rincian(10_000)]);
        app(PostingSetoran::class)->handle($bendahara, $diposting, [
            'tanggal_diposting' => today()->toDateString(),
            'rincian' => $diposting->rincian->map(fn ($satu): array => ['id' => $satu->id, 'nominal_diterima' => $satu->nominal_dicatat, 'keterangan' => null])->all(),
        ]);

        app(SimpanSetoranKelas::class)->handle($guru, ['kelas_id' => $kelas->id, 'tanggal' => today()->toDateString(), 'rincian' => $rincian(5_000)]);

        // Setoran langsung yang cukup untuk melunasi satu tagihan, lalu tagihan itu dibayar dari tabungan.
        $pertama = collect($murid)->first(fn ($satu): bool => PembagianTabungan::dapatDipotong($satu)->exists()) ?? $murid[0];
        $tagihan = PembagianTabungan::dapatDipotong($pertama)->orderBy('jatuh_tempo')->first();
        app(SetoranLangsung::class)->handle($bendahara, ['murid_id' => $pertama->id, 'tanggal' => today()->toDateString(), 'nominal' => 150_000, 'keterangan' => 'Contoh setoran langsung']);

        if ($tagihan !== null) {
            app(BayarDariTabungan::class)->handle($bendahara, ['murid_id' => $pertama->id, 'tagihan' => [$tagihan->id]]);
        }
    }
}
