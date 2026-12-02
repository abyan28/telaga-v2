<?php

namespace App\Filament\Pages\Beranda;

use Filament\Pages\Dashboard;

/**
 * Beranda panel staf. Isinya per peran dibuat di Task 1.8 dan task beranda setiap peran.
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
}
