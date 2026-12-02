<?php

namespace App\Actions\Sistem;

use App\Models\Sistem\Akun;
use App\Notifications\Sistem\AkunDinonaktifkan;
use Illuminate\Support\Facades\Password;

/**
 * Formulir "Lupa kata sandi". Isi emailnya mengikuti status akun (alur 3),
 * sedangkan pesan di layar selalu sama agar keberadaan akun tidak bocor.
 */
class MintaAturUlangKataSandi
{
    /**
     * Dibuat bersama action ini karena akun yang belum atau tidak aktif mendapat tautan aktivasi.
     */
    public function __construct(
        private KirimTautanAktivasi $kirimAktivasi,
        private KirimTautanAktivasiUlang $kirimAktivasiUlang,
    ) {}

    /**
     * Aktif: tautan atur ulang kata sandi (60 menit). Belum aktif: tautan aktivasi baru.
     * Nonaktif otomatis: tautan aktivasi ulang. Nonaktif manual: pemberitahuan tanpa tautan.
     * Email tak terdaftar: tidak ada email.
     */
    public function handle(string $email): void
    {
        $akun = Akun::query()->where('email', mb_strtolower(trim($email)))->first();

        if ($akun === null) {
            return;
        }

        match (true) {
            $akun->status === Akun::STATUS_AKTIF => Password::broker()->sendResetLink(['email' => $akun->email]),
            $akun->status === Akun::STATUS_BELUM_AKTIF => $this->kirimAktivasi->handle($akun),
            $akun->nonaktifOtomatis() => $this->kirimAktivasiUlang->handle($akun),
            default => $akun->notify(new AkunDinonaktifkan),
        };
    }
}
