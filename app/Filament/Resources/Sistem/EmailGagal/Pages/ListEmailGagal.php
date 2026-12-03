<?php

namespace App\Filament\Resources\Sistem\EmailGagal\Pages;

use App\Filament\Resources\Sistem\EmailGagal\EmailGagalResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Resources\Pages\ListRecords;

/**
 * Daftar email gagal. Tanpa tombol tambah: baris ditulis oleh antrean.
 */
class ListEmailGagal extends ListRecords
{
    use DenganRuteHalaman;

    protected static string $resource = EmailGagalResource::class;
}
