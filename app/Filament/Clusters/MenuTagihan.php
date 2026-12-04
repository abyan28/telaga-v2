<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Tagihan" di kelompok Keuangan (ui-ux bagian 6): tiga halaman, yaitu Daftar Tagihan, Penagihan, dan
 * Jenis Tagihan. Menu tampil bagi pemegang izin tagihan, lewat kebijakan setiap halaman.
 */
class MenuTagihan extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-receipt';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Tagihan';

    protected static ?int $navigationSort = 1;

    protected static ?string $slug = 'tagihan';

    protected static ?string $clusterBreadcrumb = 'Tagihan';
}
