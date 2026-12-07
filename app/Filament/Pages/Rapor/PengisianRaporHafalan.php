<?php

namespace App\Filament\Pages\Rapor;

use App\Enums\Rapor\JenisRapor;
use BackedEnum;

/**
 * Halaman Rapor Hafalan (alur 9, Rapor hafalan; spec 7.8): daftar murid per kelas dan semester seperti Pengisian Rapor,
 * tetapi diisi dan diajukan Guru Qiraati kelas itu.
 */
class PengisianRaporHafalan extends PengisianRapor
{
    protected static ?string $title = 'Rapor Hafalan';

    protected static ?string $navigationLabel = 'Rapor Hafalan';

    protected static ?string $slug = 'rapor-hafalan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-book-open-check';

    protected static ?int $navigationSort = 4;

    /**
     * Halaman ini mengisi rapor hafalan.
     */
    public static function jenis(): JenisRapor
    {
        return JenisRapor::Hafalan;
    }
}
