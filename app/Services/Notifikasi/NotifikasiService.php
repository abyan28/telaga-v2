<?php

namespace App\Services\Notifikasi;

use App\Models\Notifikasi;
use App\Models\Pengguna;
use Illuminate\Support\Carbon;

/**
 * Notifikasi portal per pengguna (kanal utama; email hanya tambahan). `payload` hanya berisi data terkontrol
 * yang aman ditampilkan; jangan memasukkan OTP, token, atau data sensitif anak.
 */
class NotifikasiService
{
    /**
     * @param  array<string, scalar|null>  $payload
     */
    public function kirim(Pengguna|int $penerima, string $jenis, string $judul, ?string $isi = null, ?string $tautan = null, array $payload = []): Notifikasi
    {
        return Notifikasi::query()->create([
            'id_pengguna' => $penerima instanceof Pengguna ? $penerima->getKey() : $penerima,
            'jenis' => $jenis,
            'judul' => mb_substr($judul, 0, 150),
            'isi' => $isi === null ? null : mb_substr($isi, 0, 500),
            'tautan' => $tautan,
            'payload' => $payload === [] ? null : json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
    }

    public function jumlahBelumDibaca(Pengguna $pengguna): int
    {
        return Notifikasi::query()->where('id_pengguna', $pengguna->getKey())->whereNull('dibaca_pada')->count();
    }

    public function tandaiDibaca(Notifikasi $notifikasi): void
    {
        if ($notifikasi->dibaca_pada === null) {
            $notifikasi->forceFill(['dibaca_pada' => Carbon::now()])->save();
        }
    }

    public function tandaiSemuaDibaca(Pengguna $pengguna): int
    {
        return Notifikasi::query()
            ->where('id_pengguna', $pengguna->getKey())
            ->whereNull('dibaca_pada')
            ->update(['dibaca_pada' => Carbon::now()]);
    }
}
