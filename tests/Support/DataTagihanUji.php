<?php

namespace Tests\Support;

use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\StatusTagihan;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Tagihan;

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
}
