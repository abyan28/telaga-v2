<?php

namespace App\Filament\Pages\Beranda;

use App\Actions\Beranda\SusunBeranda;
use App\Models\Sistem\Akun;
use Filament\Pages\Dashboard;
use Illuminate\Support\Facades\Auth;

/**
 * Beranda panel staf (ui 7): pekerjaan yang menunggu setiap peran yang dipegang akun.
 * Isinya dari penyedia beranda yang didaftarkan di SusunBeranda.
 */
class Beranda extends Dashboard
{
    protected static ?string $title = 'Beranda';

    protected string $view = 'filament.pages.beranda.beranda';

    /**
     * Beranda belum memakai widget bawaan Filament.
     *
     * @return array<int, never>
     */
    public function getWidgets(): array
    {
        return [];
    }

    /**
     * Bagian beranda untuk akun yang sedang masuk, dibaca tampilan.
     *
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $akun = Auth::user();

        return [
            'akun' => $akun,
            'bagianBeranda' => $akun instanceof Akun ? app(SusunBeranda::class)->handle($akun) : [],
        ];
    }
}
