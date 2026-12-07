<?php

namespace App\Filament\Pages\Rapor;

use App\Enums\Rapor\JenisRapor;
use BackedEnum;

/**
 * Halaman Persetujuan Rapor Hafalan (alur 9, Rapor hafalan; spec 7.8): setujui, kembalikan, dan buka revisi seperti
 * rapor utama, untuk rapor hafalan.
 */
class PersetujuanRaporHafalan extends PersetujuanRapor
{
    protected static ?string $title = 'Persetujuan Rapor Hafalan';

    protected static ?string $navigationLabel = 'Persetujuan Hafalan';

    protected static ?string $slug = 'persetujuan-rapor-hafalan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-badge-check';

    protected static ?int $navigationSort = 4;

    /**
     * Halaman ini menyetujui rapor hafalan.
     */
    public static function jenis(): JenisRapor
    {
        return JenisRapor::Hafalan;
    }
}
