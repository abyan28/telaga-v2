<?php

namespace App\Services\Email;

use App\Jobs\KirimEmailJob;
use App\Models\RiwayatPengirimanEmail;
use Illuminate\Contracts\Mail\Mailable;
use Illuminate\Database\QueryException;
use RuntimeException;

/**
 * Pintu tunggal mengirim email transaksional lewat antrean. `kunciIdempotensi` mencegah pengiriman
 * ganda untuk peristiwa yang sama (mis. retry request); email yang sama tidak dibuat dua kali.
 */
class PengirimEmail
{
    public function kirim(string $penerima, string $jenisPesan, Mailable $mailable, ?string $kunciIdempotensi = null): RiwayatPengirimanEmail
    {
        if (app()->isProduction() && config('mail.default') === 'log') {
            throw new RuntimeException('Mailer log tidak boleh dipakai di produksi: isi email (OTP) akan tertulis di log.');
        }

        $kunci = $kunciIdempotensi === null ? null : substr(hash('sha256', $kunciIdempotensi), 0, 64);

        try {
            $riwayat = RiwayatPengirimanEmail::query()->create([
                'penerima' => $penerima,
                'jenis_pesan' => $jenisPesan,
                'status' => 'antre',
                'kunci_idempotensi' => $kunci,
            ]);
        } catch (QueryException $e) {
            $ada = $kunci === null ? null : RiwayatPengirimanEmail::query()->where('kunci_idempotensi', $kunci)->first();
            if ($ada === null) {
                throw $e;
            }

            return $ada;
        }

        KirimEmailJob::dispatch($riwayat->getKey(), $mailable)->afterCommit();

        return $riwayat;
    }
}
