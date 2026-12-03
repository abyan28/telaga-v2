<?php

namespace Tests\Support;

use App\Actions\Keuangan\CatatKasPembayaran;
use App\Actions\Keuangan\HitungUlangTagihan;
use App\Enums\Keuangan\CaraPembayaran;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;

/**
 * Pembantu tes untuk tagihan, langsung ke database tanpa action. Jenis bawaan sudah terpasang di setiap tes.
 */
trait DataTagihanUji
{
    /**
     * Jenis tagihan bawaan berkode tertentu.
     */
    protected function jenis(KodeJenisTagihan $kode): JenisTagihan
    {
        return JenisTagihan::berkode($kode);
    }

    /**
     * Membuat tagihan langsung ke database. Bawaannya Biaya kegiatan Rp50.000 berjatuh tempo 31/05/2027.
     *
     * @param  array<string, mixed>  $ubah
     */
    protected function buatTagihanUji(Murid $murid, KodeJenisTagihan $kode = KodeJenisTagihan::BiayaKegiatan, array $ubah = []): Tagihan
    {
        $tagihan = Tagihan::query()->create(array_merge([
            'murid_id' => $murid->id,
            'jenis_tagihan_id' => $this->jenis($kode)->id,
            'nama' => 'Outbound',
            'nominal' => 50_000,
            'jatuh_tempo' => '2027-05-31',
        ], $ubah));

        if (isset($ubah['terbayar']) && ! isset($ubah['status'])) {
            $tagihan->perbaruiStatus();
            $tagihan->save();
        }

        return $tagihan->refresh();
    }

    /**
     * Status tagihan dari database.
     */
    protected function statusTagihan(Tagihan $tagihan): StatusTagihan
    {
        return $tagihan->fresh()->status;
    }

    /**
     * Membuat pembayaran langsung ke database tanpa action (bawaannya tunai Sah), lalu menghitung ulang tagihannya.
     *
     * @param  array<int, int>|null  $pembagian  id tagihan ke jumlah; kosong berarti seluruh jumlah ke `$tagihan`
     * @param  array<string, mixed>  $ubah
     */
    protected function bayarUji(Tagihan $tagihan, int $jumlah, ?array $pembagian = null, array $ubah = []): Pembayaran
    {
        $akun = AkunKas::query()->first() ?? AkunKas::factory()->create(['nama' => 'Kas Uji', 'tanggal_saldo_awal' => today()->subYear()->startOfMonth()]);
        $pencatat = Akun::query()->first() ?? Akun::factory()->create();
        $status = $ubah['status'] ?? StatusPembayaran::Sah;

        $pembayaran = Pembayaran::query()->create(array_merge([
            'cara' => CaraPembayaran::DicatatBendahara,
            'metode' => MetodePembayaran::Tunai,
            'jumlah' => $jumlah,
            'tanggal_bayar' => today()->toDateString(),
            'akun_kas_id' => $akun->id,
            'dicatat_oleh_id' => $pencatat->id,
            'status' => $status,
            'sah_pada' => $status === StatusPembayaran::Sah ? now() : null,
        ], $ubah));

        foreach ($pembagian ?? [$tagihan->id => $jumlah] as $id => $bagian) {
            $pembayaran->pembagian()->create(['tagihan_id' => $id, 'jumlah' => $bagian]);
        }

        app(HitungUlangTagihan::class)->handle(array_keys($pembagian ?? [$tagihan->id => $jumlah]));

        // Uang masuk ke kas seperti pembayaran Sah sungguhan, agar saldo akun kas di tes ikut bertambah.
        if ($pembayaran->status === StatusPembayaran::Sah) {
            app(CatatKasPembayaran::class)->masuk($pembayaran, $pencatat);
        }

        return $pembayaran->refresh();
    }
}
