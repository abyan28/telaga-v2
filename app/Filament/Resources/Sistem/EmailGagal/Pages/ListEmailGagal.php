<?php

namespace App\Filament\Resources\Sistem\EmailGagal\Pages;

use App\Filament\Resources\Sistem\EmailGagal\EmailGagalResource;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar email gagal. Tanpa tombol tambah: baris ditulis oleh antrean.
 */
class ListEmailGagal extends ListRecords
{
    protected static string $resource = EmailGagalResource::class;
}
