<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Absensi Pegawai" di kelompok Absensi (ui-ux bagian 6): kehadiran harian dan rekap, titik lokasi, jam kerja,
 * dan jenis ketidakhadiran. Setiap tab memeriksa izinnya sendiri.
 */
class MenuAbsensiPegawai extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-user-check';

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $navigationLabel = 'Absensi Pegawai';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'absensi-pegawai';

    protected static ?string $clusterBreadcrumb = 'Absensi Pegawai';
}
