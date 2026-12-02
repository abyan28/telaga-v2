<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mengaktifkan akun lewat tautan aktivasi atau aktivasi ulang (alur 3).
 * Membuka tautan sekaligus membuktikan email itu milik pengguna.
 */
class AktifkanAkun
{
    public function __construct(private CatatLog $catat) {}

    /** Pesan untuk tautan yang salah, sudah dipakai, atau kedaluwarsa. */
    public const TAUTAN_TIDAK_BERLAKU = 'Tautan ini tidak berlaku lagi. Minta tautan baru ke sekolah, atau pakai "Lupa kata sandi" di halaman login.';

    /**
     * Mencari akun pemilik tautan yang masih dapat dipakai, untuk ditampilkan di halaman aktivasi.
     */
    public function tautanBerlaku(string $token): ?TokenAkun
    {
        $tautan = TokenAkun::cariBerlaku($token, [JenisToken::Aktivasi, JenisToken::AktivasiUlang]);

        return $tautan !== null && $this->statusCocok($tautan, $tautan->akun) ? $tautan : null;
    }

    /**
     * Mengisi kata sandi dan username, lalu status menjadi Aktif dan tautan ditandai dipakai.
     * Username yang dikosongkan tetap memakai username awal. Pada aktivasi ulang,
     * kata sandi boleh dikosongkan jika akun sudah punya kata sandi.
     *
     * @param  array{kata_sandi?: string|null, kata_sandi_confirmation?: string|null, username?: string|null}  $isian
     */
    public function handle(string $token, array $isian): Akun
    {
        $tautan = $this->tautanBerlaku($token) ?? throw ValidationException::withMessages(['token' => self::TAUTAN_TIDAK_BERLAKU]);
        $akun = $tautan->akun;
        $bolehTanpaKataSandi = $tautan->jenis === JenisToken::AktivasiUlang && $akun->password !== null;

        // Username yang dikosongkan berarti memakai username awal yang dibuat dari email.
        $isian['username'] = filled($isian['username'] ?? null) ? trim($isian['username']) : $akun->username;

        $data = Validator::make($isian, [
            'username' => AturanIsianAkun::username($akun),
            'kata_sandi' => [
                $bolehTanpaKataSandi ? 'nullable' : 'required',
                ...AturanIsianAkun::kataSandi($akun->email, $isian['username'] ?? $akun->username),
                'confirmed',
            ],
        ], AturanIsianAkun::pesanUsername(), ['kata_sandi' => 'kata sandi'])->validate();

        return DB::transaction(function () use ($token, $data) {
            // Diperiksa ulang dengan baris terkunci, agar dua klik bersamaan tidak sama-sama berhasil.
            $tautan = TokenAkun::cariBerlaku($token, [JenisToken::Aktivasi, JenisToken::AktivasiUlang], kunci: true);
            $akun = $tautan?->akun()->lockForUpdate()->first();

            if ($tautan === null || $akun === null || ! $this->statusCocok($tautan, $akun)) {
                throw ValidationException::withMessages(['token' => self::TAUTAN_TIDAK_BERLAKU]);
            }

            $statusLama = $akun->status;
            $usernameLama = $akun->username;

            if (filled($data['kata_sandi'] ?? null)) {
                $akun->password = $data['kata_sandi'];
            }

            $akun->username = $data['username'];

            $akun->forceFill([
                'status' => Akun::STATUS_AKTIF,
                'nonaktif_karena' => null,
                'dinonaktifkan_oleh_id' => null,
                'dinonaktifkan_pada' => null,
                'tanggal_calon_nonaktif' => null,
            ])->save();

            $tautan->tandaiDipakai();

            [$nilaiLama, $nilaiBaru] = $this->catat->bandingkan(
                ['status' => $statusLama, 'username' => $usernameLama],
                ['status' => $akun->status, 'username' => $akun->username],
            );

            $this->catat->handle(
                AksiLog::Aktivasi,
                $tautan->jenis === JenisToken::AktivasiUlang ? 'mengaktifkan kembali akunnya lewat tautan' : 'mengaktifkan akunnya lewat tautan',
                $akun,
                nilaiLama: $nilaiLama,
                nilaiBaru: $nilaiBaru,
                dataTambahan: ['jenis' => $tautan->jenis->value],
                pelaku: $akun,
            );

            return $akun;
        });
    }

    /**
     * Tautan aktivasi hanya untuk akun belum aktif, dan tautan aktivasi ulang hanya
     * untuk akun nonaktif otomatis. Akun yang statusnya sudah berubah sejak tautan
     * dikirim, misalnya dinonaktifkan manual, tidak dapat diaktifkan lewat tautan.
     */
    private function statusCocok(TokenAkun $tautan, Akun $akun): bool
    {
        return match ($tautan->jenis) {
            JenisToken::Aktivasi => $akun->status === Akun::STATUS_BELUM_AKTIF,
            JenisToken::AktivasiUlang => $akun->nonaktifOtomatis(),
            JenisToken::GantiEmail => false,
        };
    }
}
