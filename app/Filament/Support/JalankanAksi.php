<?php

namespace App\Filament\Support;

use App\Models\Sistem\Akun;
use Closure;
use Filament\Notifications\Notification;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Pembantu aksi Filament yang memanggil Action aplikasi: aturan yang ditolak (ValidationException)
 * ditampilkan sebagai pemberitahuan, dan jendela isian tetap terbuka agar pengguna dapat memperbaikinya.
 */
class JalankanAksi
{
    /**
     * Akun yang sedang masuk di panel.
     */
    public static function pelaku(): Akun
    {
        $akun = Auth::user();
        assert($akun instanceof Akun);

        return $akun;
    }

    /**
     * Menjalankan pekerjaan. Jika aturan menolaknya, pesannya tampil dan aksi dihentikan (Halt) tanpa menutup jendela.
     *
     * @template TNilai
     *
     * @param  Closure(): TNilai  $kerja
     * @param  Closure(): mixed|null  $saatGagal  dijalankan sebelum aksi dihentikan, misalnya menutup jendela konfirmasi yang tidak punya isian untuk diperbaiki
     * @return TNilai
     */
    public static function coba(Closure $kerja, ?Closure $saatGagal = null): mixed
    {
        try {
            return $kerja();
        } catch (ValidationException $e) {
            if ($saatGagal !== null) {
                $saatGagal();
            }

            Notification::make()
                ->danger()
                ->title('Tidak dapat diproses')
                ->body(implode("\n", $e->validator->errors()->all()))
                ->persistent()
                ->send();

            throw new Halt;
        }
    }
}
