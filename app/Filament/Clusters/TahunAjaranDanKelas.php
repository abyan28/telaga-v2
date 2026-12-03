<?php

namespace App\Filament\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Menu "Tahun ajaran dan kelas" (ui-ux bagian 6): tiga halaman daftar, yaitu Tahun ajaran, Kelas, dan Penugasan guru.
 * Menu tampil bagi pemegang izin akademik.lihat atau akademik.kelola, lewat kebijakan setiap halaman.
 */
class TahunAjaranDanKelas extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?string $navigationLabel = 'Tahun Ajaran dan Kelas';

    protected static ?string $slug = 'tahun-ajaran-dan-kelas';

    protected static ?string $clusterBreadcrumb = 'Tahun Ajaran dan Kelas';
}
