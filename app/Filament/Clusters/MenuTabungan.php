<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Tabungan" di kelompok Keuangan (ui-ux bagian 6): Saldo Tabungan, Setoran, Catat Setoran Kelas, dan Pembagian
 * Akhir Tahun. Setiap halaman tampil menurut izin tabungan masing-masing.
 */
class MenuTabungan extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-piggy-bank';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Tabungan';

    protected static ?int $navigationSort = 4;

    protected static ?string $slug = 'tabungan';

    protected static ?string $clusterBreadcrumb = 'Tabungan';
}
