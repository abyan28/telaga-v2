<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Mengganti email akun setelah pemilik email baru menekan tombol konfirmasi.
 */
class KonfirmasiGantiEmail
{
    public function __construct(private CatatLog $catat) {}

    /** Pesan untuk tautan yang salah, sudah dipakai, atau kedaluwarsa. */
    public const TAUTAN_TIDAK_BERLAKU = 'Tautan konfirmasi ini tidak berlaku lagi. Minta penggantian email lagi dari halaman profil.';

    /**
     * Mencari tautan yang masih dapat dipakai, untuk ditampilkan di halaman konfirmasi.
     */
    public function tautanBerlaku(string $token): ?TokenAkun
    {
        return TokenAkun::cariBerlaku($token, JenisToken::GantiEmail);
    }

    /**
     * Mengganti email. Email baru diperiksa ulang, karena dapat saja sudah dipakai akun lain
     * sejak tautan dikirim. Tautan atur ulang kata sandi untuk email lama dihapus.
     */
    public function handle(string $token): Akun
    {
        return DB::transaction(function () use ($token) {
            $tautan = TokenAkun::cariBerlaku($token, JenisToken::GantiEmail, kunci: true)
                ?? throw ValidationException::withMessages(['token' => self::TAUTAN_TIDAK_BERLAKU]);
            $akun = $tautan->akun()->lockForUpdate()->firstOrFail();
            $emailBaru = (string) $tautan->email_tujuan;

            if ($akun->status !== Akun::STATUS_AKTIF) {
                throw ValidationException::withMessages(['token' => self::TAUTAN_TIDAK_BERLAKU]);
            }

            if (Akun::query()->where('email', $emailBaru)->whereKeyNot($akun->id)->exists()) {
                throw ValidationException::withMessages(['token' => 'Email ini sudah dipakai akun lain. Pakai alamat email yang lain.']);
            }

            DB::table('password_reset_tokens')->where('email', $akun->email)->delete();

            $emailLama = $akun->email;
            $akun->email = $emailBaru;
            $akun->save();
            $tautan->tandaiDipakai();

            $this->catat->handle(
                AksiLog::EmailGanti,
                'mengganti email setelah konfirmasi',
                $akun,
                nilaiLama: ['email' => $emailLama],
                nilaiBaru: ['email' => $emailBaru],
                pelaku: $akun,
            );

            return $akun;
        });
    }
}
