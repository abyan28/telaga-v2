<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use Illuminate\Support\Facades\Validator;

/**
 * Mengganti kata sandi dari halaman profil (panel staf dan portal wali).
 */
class GantiKataSandi
{
    public function __construct(private CatatLog $catat, private PeriksaKataSandiSaatIni $kataSandi) {}

    /**
     * Memeriksa kata sandi lama, mengganti kata sandi, lalu mengeluarkan akun dari
     * perangkat lain (alur 3). Sesi $sesiSaatIni tetap masuk.
     *
     * @param  array{kata_sandi_lama?: string|null, kata_sandi?: string|null, kata_sandi_confirmation?: string|null}  $isian
     */
    public function handle(Akun $akun, array $isian, ?string $sesiSaatIni): void
    {
        $data = Validator::make($isian, [
            'kata_sandi_lama' => ['required', 'string', function (string $attribute, mixed $nilai, \Closure $gagal) use ($akun) {
                $pesan = $this->kataSandi->periksa($akun, (string) $nilai, 'Kata sandi lama salah.');

                if ($pesan !== null) {
                    $gagal($pesan);
                }
            }],
            'kata_sandi' => ['required', ...AturanIsianAkun::kataSandi($akun->email, $akun->username), 'confirmed', 'different:kata_sandi_lama'],
        ], ['kata_sandi.different' => 'Kata sandi baru harus berbeda dari kata sandi lama.'], [
            'kata_sandi_lama' => 'kata sandi lama',
            'kata_sandi' => 'kata sandi baru',
        ])->validate();

        $akun->password = $data['kata_sandi'];
        $akun->keluarkanDariSesiLain($sesiSaatIni);

        // Isi kata sandi tidak dicatat, hanya kejadiannya.
        $this->catat->handle(AksiLog::KataSandiGanti, 'mengganti kata sandinya', $akun, pelaku: $akun);
    }
}
