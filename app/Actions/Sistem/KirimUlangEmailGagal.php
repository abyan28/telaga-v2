<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Models\Sistem\EmailGagal;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Mengirim ulang satu email yang gagal, setelah penyebabnya diperbaiki (arsi 3, Daftar email gagal).
 */
class KirimUlangEmailGagal
{
    public function __construct(private CatatLog $catat) {}

    /**
     * Mengembalikan email ke antrean semula dan menghapusnya dari daftar gagal. Penerima dibaca ulang saat
     * email dikirim, jadi alamat yang sudah dibetulkan ikut terpakai. Pekerjaan yang bukan email, atau yang
     * sudah dikirim ulang orang lain, ditolak.
     *
     * @throws ValidationException jika email tidak ada di daftar gagal
     */
    public function handle(Akun $pelaku, string $uuid): void
    {
        Gate::forUser($pelaku)->authorize('email_gagal.kelola');

        DB::transaction(function () use ($pelaku, $uuid) {
            $email = EmailGagal::query()->email()->where('uuid', $uuid)->lockForUpdate()->first();

            if ($email === null) {
                throw ValidationException::withMessages(['email' => 'Email ini tidak ada lagi di daftar email gagal. Mungkin sudah dikirim ulang.']);
            }

            Artisan::call('queue:retry', ['id' => [$uuid]]);

            $this->catat->handle(
                AksiLog::EmailGagalKirimUlang,
                "mengirim ulang email {$email->jenis()} ke {$email->penerima()}",
                dataTambahan: ['uuid' => $uuid, 'antrean' => $email->queue],
                pelaku: $pelaku,
            );
        });
    }
}
