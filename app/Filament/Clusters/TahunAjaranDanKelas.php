<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Tahun ajaran dan kelas" (ui-ux bagian 6): empat halaman, yaitu Tahun ajaran, Kelas, Penugasan guru, dan Kenaikan kelas.
 * Menu tampil bagi pemegang izin akademik.lihat atau akademik.kelola, lewat kebijakan setiap halaman.
 */
class TahunAjaranDanKelas extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-graduation-cap';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?string $navigationLabel = 'Tahun Ajaran dan Kelas';

    protected static ?string $slug = 'tahun-ajaran-dan-kelas';

    protected static ?string $clusterBreadcrumb = 'Tahun Ajaran dan Kelas';
}
