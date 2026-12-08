<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Enums\Sistem\JenisToken;
use App\Models\Sistem\Akun;
use App\Models\Sistem\TokenAkun;
use App\Notifications\Sistem\TautanGantiEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/**
 * Pengguna meminta email akunnya diganti dari profil (alur 3).
 * Email lama tetap berlaku sampai email baru dikonfirmasi lewat tautan.
 */
class MintaGantiEmail
{
    public function __construct(private CatatLog $catat, private PeriksaKataSandiSaatIni $kataSandi) {}

    /**
     * Memeriksa kata sandi saat ini dan email baru, lalu mengirim tautan konfirmasi
     * (24 jam) ke email baru. Permintaan sebelumnya yang belum dikonfirmasi ikut batal.
     *
     * @param  array{email_baru?: string|null, kata_sandi?: string|null}  $isian
     */
    public function handle(Akun $akun, array $isian): void
    {
        $isian['email_baru'] = mb_strtolower(trim((string) ($isian['email_baru'] ?? '')));

        $data = Validator::make($isian, [
            'email_baru' => ['required', 'email', 'max:255', Rule::notIn([$akun->email]), Rule::unique('akun', 'email')],
            'kata_sandi' => ['required', 'string', function (string $attribute, mixed $nilai, \Closure $gagal) use ($akun) {
                $pesan = $this->kataSandi->periksa($akun, (string) $nilai, 'Kata sandi salah.');

                if ($pesan !== null) {
                    $gagal($pesan);
                }
            }],
        ], [
            'email_baru.not_in' => 'Email baru sama dengan email sekarang.',
            'email_baru.unique' => 'Email ini sudah dipakai akun lain.',
        ], ['email_baru' => 'email baru', 'kata_sandi' => 'kata sandi'])->validate();

        $token = TokenAkun::buat($akun, JenisToken::GantiEmail, $data['email_baru']);

        Notification::route('mail', $data['email_baru'])
            ->notify(new TautanGantiEmail(route('konfirmasi-email', ['token' => $token]), $akun->nama));

        $this->catat->handle(
            AksiLog::EmailMinta,
            'meminta penggantian email',
            $akun,
            dataTambahan: ['email_lama' => $akun->email, 'email_baru' => $data['email_baru']],
            pelaku: $akun,
        );
    }
}
