<?php

namespace App\Filament\Pages\Sistem;

use App\Filament\Support\DenganBerandaDiRute;
use Filament\Pages\Page;

/**
 * Halaman daftar notifikasi staf (alur 12). Tidak masuk menu, dibuka dari "Lihat Semua Notifikasi"
 * di lonceng. Setiap akun hanya melihat notifikasinya sendiri, jadi halaman ini terbuka untuk semua staf.
 */
class Notifikasi extends Page
{
    use DenganBerandaDiRute;

    protected static ?string $title = 'Notifikasi';

    protected static ?string $slug = 'notifikasi';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.sistem.notifikasi';
}
