<?php

namespace App\Services\Auth;

use App\Enums\HasilOtp;
use App\Exceptions\OtpDitahan;
use App\Mail\OtpMail;
use App\Models\KodeVerifikasi;
use App\Models\Pengguna;
use App\Services\Audit\AuditLogger;
use App\Services\Email\PengirimEmail;
use App\Services\Pengaturan\PengaturanService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * OTP email 6 digit (BR-AUTH-002..010). Kode: acak kriptografis, disimpan sebagai hash, berlaku sekali,
 * terikat pada tujuan, dibatasi percobaan/jeda/jumlah per jam. Kode asli hanya ada di email (job terenkripsi)
 * dan tidak pernah ditulis ke log, audit, atau riwayat.
 */
class OtpService
{
    public function __construct(
        private readonly PengaturanService $pengaturan,
        private readonly PengirimEmail $email,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * @throws OtpDitahan
     */
    public function terbitkan(Pengguna $pengguna, string $tujuan, ?string $emailTujuan = null): KodeVerifikasi
    {
        $penerima = $emailTujuan ?? $pengguna->email;
        if ($penerima === null) {
            throw new \InvalidArgumentException('Akun tidak memiliki email tujuan OTP.');
        }

        $kode = sprintf('%06d', random_int(0, 999999));
        $ttl = (int) $this->pengaturan->ambil('otp_ttl_menit', 10);

        $baris = DB::transaction(function () use ($pengguna, $tujuan, $kode, $ttl): KodeVerifikasi {
            // kunci baris pengguna agar dua permintaan bersamaan tidak lolos batas jeda/jumlah
            Pengguna::query()->whereKey($pengguna->getKey())->lockForUpdate()->first();

            $this->periksaBatas($pengguna, $tujuan);

            KodeVerifikasi::query()
                ->where('id_pengguna', $pengguna->getKey())
                ->where('tujuan', $tujuan)
                ->whereNull('dikonsumsi_pada')
                ->whereNull('dibatalkan_pada')
                ->update(['dibatalkan_pada' => Carbon::now()]);

            return KodeVerifikasi::query()->create([
                'id_pengguna' => $pengguna->getKey(),
                'tujuan' => $tujuan,
                'kode_hash' => Hash::make($kode),
                'berlaku_sampai' => Carbon::now()->addMinutes($ttl),
                'percobaan' => 0,
                'dikirim_pada' => Carbon::now(),
                'alamat_ip' => request()->ip(),
            ]);
        });

        $this->email->kirim($penerima, 'otp.'.$tujuan, new OtpMail($tujuan, $kode, $ttl), 'otp:'.$baris->getKey());

        $this->audit->catat('otp.terbit', 'pengguna', $pengguna->getKey(), AuditLogger::BERHASIL, ['tujuan' => $tujuan], $pengguna);

        return $baris;
    }

    public function verifikasi(Pengguna $pengguna, string $tujuan, string $kode): HasilOtp
    {
        $hasil = DB::transaction(function () use ($pengguna, $tujuan, $kode): HasilOtp {
            $baris = KodeVerifikasi::query()
                ->where('id_pengguna', $pengguna->getKey())
                ->where('tujuan', $tujuan)
                ->whereNull('dikonsumsi_pada')
                ->whereNull('dibatalkan_pada')
                ->orderByDesc('id_kode_verifikasi')
                ->lockForUpdate()
                ->first();

            if ($baris === null) {
                return HasilOtp::TidakAda;
            }

            if ($baris->berlaku_sampai->isPast()) {
                return HasilOtp::Kedaluwarsa;
            }

            $maks = (int) $this->pengaturan->ambil('otp_maks_percobaan', 5);
            if ($baris->percobaan >= $maks) {
                return HasilOtp::TerlaluBanyakPercobaan;
            }

            $baris->forceFill(['percobaan' => $baris->percobaan + 1])->save();

            if (! Hash::check($kode, $baris->kode_hash)) {
                return HasilOtp::Salah;
            }

            $baris->forceFill(['dikonsumsi_pada' => Carbon::now()])->save();

            return HasilOtp::Valid;
        });

        if ($hasil !== HasilOtp::Valid) {
            $this->audit->catat('otp.verifikasi', 'pengguna', $pengguna->getKey(), AuditLogger::GAGAL, ['tujuan' => $tujuan, 'sebab' => $hasil->value], $pengguna);
        }

        return $hasil;
    }

    /**
     * @throws OtpDitahan
     */
    private function periksaBatas(Pengguna $pengguna, string $tujuan): void
    {
        $jeda = (int) $this->pengaturan->ambil('otp_jeda_kirim_ulang_detik', 60);
        $terakhir = KodeVerifikasi::query()
            ->where('id_pengguna', $pengguna->getKey())
            ->where('tujuan', $tujuan)
            ->max('dikirim_pada');

        if ($terakhir !== null) {
            $sisa = Carbon::parse($terakhir)->addSeconds($jeda)->diffInSeconds(Carbon::now(), false);
            if ($sisa < 0) {
                throw new OtpDitahan((int) ceil(abs($sisa)), 'jeda');
            }
        }

        $maksPerJam = (int) $this->pengaturan->ambil('otp_reset_maks_per_jam', 5);
        $jumlah = KodeVerifikasi::query()
            ->where('id_pengguna', $pengguna->getKey())
            ->where('dikirim_pada', '>=', Carbon::now()->subHour())
            ->count();

        if ($jumlah >= $maksPerJam) {
            throw new OtpDitahan(3600, 'batas_per_jam');
        }
    }
}
