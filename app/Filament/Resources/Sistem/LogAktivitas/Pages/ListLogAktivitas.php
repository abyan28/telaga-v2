<?php

namespace App\Filament\Resources\Sistem\LogAktivitas\Pages;

use App\Filament\Resources\Sistem\LogAktivitas\LogAktivitasResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar log aktivitas. Tanpa tombol tambah: log hanya ditulis oleh sistem.
 */
class ListLogAktivitas extends ListRecords
{
    protected static string $resource = LogAktivitasResource::class;
}
