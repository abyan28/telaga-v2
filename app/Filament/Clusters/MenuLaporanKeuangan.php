<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Laporan Keuangan" di kelompok Keuangan (ui-ux bagian 6): Rekap Tunggakan, Laporan Kas, dan Laporan Tabungan.
 * Semua halamannya hanya melihat dan terbuka untuk pemegang `laporan_keuangan.lihat`.
 */
class MenuLaporanKeuangan extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-chart-column';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Laporan Keuangan';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'laporan-keuangan';

    protected static ?string $clusterBreadcrumb = 'Laporan Keuangan';
}
