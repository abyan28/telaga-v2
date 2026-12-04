<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Mengganti kata sandi lewat tautan "Lupa kata sandi" (alur 3).
 * Token disimpan dan diperiksa password broker Laravel: berlaku 60 menit dan sekali pakai.
 */
class AturUlangKataSandi
{
    public function __construct(private CatatLog $catat) {}

    /** Pesan untuk tautan yang salah, sudah dipakai, atau kedaluwarsa. */
    public const TAUTAN_TIDAK_BERLAKU = 'Tautan atur ulang kata sandi ini tidak berlaku lagi. Minta tautan baru dari halaman "Lupa kata sandi".';

    /**
     * Mengganti kata sandi akun aktif, lalu mengeluarkan akun itu dari semua perangkat.
     *
     * @param  array{kata_sandi?: string|null, kata_sandi_confirmation?: string|null}  $isian
     */
    public function handle(string $token, string $email, array $isian): Akun
    {
        $email = mb_strtolower(trim($email));
        $akun = $this->akunTautan($token, $email);

        if ($akun === null) {
            throw ValidationException::withMessages(['token' => self::TAUTAN_TIDAK_BERLAKU]);
        }

        $data = Validator::make($isian, [
            'kata_sandi' => ['required', ...AturanIsianAkun::kataSandi($akun->email, $akun->username), 'confirmed'],
        ], [], ['kata_sandi' => 'kata sandi'])->validate();

        $status = Password::broker()->reset(
            ['email' => $email, 'token' => $token, 'password' => $data['kata_sandi']],
            function (Akun $akun, string $kataSandi) {
                $akun->password = $kataSandi;
                $akun->keluarkanDariSesiLain();

                event(new PasswordReset($akun));
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['token' => self::TAUTAN_TIDAK_BERLAKU]);
        }

        $akun->refresh();

        // Isi kata sandi tidak dicatat, hanya kejadiannya.
        $this->catat->handle(AksiLog::KataSandiAturUlang, 'mengatur ulang kata sandi lewat tautan email', $akun, pelaku: $akun);

        return $akun;
    }

    /**
     * Akun aktif pemilik tautan, atau null jika tautannya salah, sudah dipakai, atau kedaluwarsa.
     * Dipakai juga saat halaman dibuka, agar tautan yang tidak berlaku langsung ditolak tanpa formulir.
     */
    public function akunTautan(string $token, string $email): ?Akun
    {
        $akun = Akun::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($akun === null || $akun->status !== Akun::STATUS_AKTIF || ! Password::broker()->tokenExists($akun, $token)) {
            return null;
        }

        return $akun;
    }
}
