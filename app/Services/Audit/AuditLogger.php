<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Pengguna;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Satu-satunya pintu menulis audit log. Rahasia (kata sandi, OTP, token, isi berkas) disaring (BR-AUD-003).
 */
class AuditLogger
{
    public const BERHASIL = 'berhasil';

    public const GAGAL = 'gagal';

    public const DITOLAK = 'ditolak';

    /** Potongan nama kunci yang tidak boleh masuk ringkasan. */
    private const KUNCI_RAHASIA = ['password', 'kata_sandi', 'sandi', 'otp', 'token', 'secret', 'rahasia', 'isi_berkas'];

    /**
     * @param  array<string, mixed>  $ringkasan  perubahan/konteks aman (nilai_lama, nilai_baru, alasan, dst.)
     */
    public function catat(
        string $aksi,
        string $objekTipe,
        int|string|null $objekId = null,
        string $hasil = self::BERHASIL,
        array $ringkasan = [],
        Pengguna|int|null $pelaku = null,
    ): AuditLog {
        $idPengguna = match (true) {
            $pelaku instanceof Pengguna => $pelaku->getKey(),
            is_int($pelaku) => $pelaku,
            default => Auth::id(),
        };

        $bersih = $this->saring($ringkasan);

        return AuditLog::query()->create([
            'waktu' => Carbon::now(),
            'id_pengguna' => $idPengguna,
            'aksi' => $aksi,
            'objek_tipe' => $objekTipe,
            'objek_id' => $objekId === null ? null : (string) $objekId,
            'hasil' => $hasil,
            'alamat_ip' => request()->ip(),
            'ringkasan_perubahan' => $bersih === [] ? null : json_encode($bersih, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $data
     * @return array<array-key, mixed>
     */
    public function saring(array $data): array
    {
        $hasil = [];
        foreach ($data as $kunci => $nilai) {
            if (is_string($kunci) && $this->rahasia($kunci)) {
                $hasil[$kunci] = '[disembunyikan]';

                continue;
            }
            $hasil[$kunci] = is_array($nilai) ? $this->saring($nilai) : $nilai;
        }

        return $hasil;
    }

    private function rahasia(string $kunci): bool
    {
        $kunci = strtolower($kunci);
        foreach (self::KUNCI_RAHASIA as $potongan) {
            if (str_contains($kunci, $potongan)) {
                return true;
            }
        }

        return $kunci === 'kode' || preg_match('/^kode_(otp|aktivasi|verifikasi)/', $kunci) === 1;
    }
}
