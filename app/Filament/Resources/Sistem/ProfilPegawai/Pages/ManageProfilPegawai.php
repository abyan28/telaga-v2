<?php

namespace App\Filament\Resources\Sistem\ProfilPegawai\Pages;

use App\Filament\Resources\Sistem\ProfilPegawai\ProfilPegawaiResource;
use App\Filament\Support\DenganRuteHalaman;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar profil pegawai. Tidak ada tombol tambah: profil dibuat dari aksi Lengkapi Profil di setiap baris.
 */
class ManageProfilPegawai extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = ProfilPegawaiResource::class;
}
