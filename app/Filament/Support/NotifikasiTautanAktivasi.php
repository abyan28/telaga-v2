<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Js;

/**
 * Notifikasi "Tautan aktivasi siap disalin" untuk aksi Salin Tautan di Manajemen Akun dan Akun Wali.
 */
class NotifikasiTautanAktivasi
{
    /**
     * Menampilkan tautan beserta tombol Salin Tautan yang menyalinnya ke papan klip lalu memberi tooltip "Tersalin".
     * Tautan disisipkan lewat Js::from (kutip tunggal), karena kutip ganda dari json_encode memutus atribut HTML tombol.
     */
    public static function kirim(string $url): void
    {
        $tautan = Js::from($url);

        Notifikasi::rinci(Notification::make()->success()->title('Tautan aktivasi siap disalin')->body($url))
            ->actions([
                Action::make('salin')
                    ->label('Salin Tautan')
                    ->icon('lucide-copy')
                    ->button()
                    ->alpineClickHandler("window.navigator.clipboard.writeText({$tautan}).then(() => \$tooltip('Tersalin', { theme: \$store.theme, timeout: 2000 })).catch(() => \$tooltip('Gagal menyalin. Salin tautan di atas secara manual.', { theme: \$store.theme, timeout: 4000 }))"),
            ])
            ->send();
    }
}
