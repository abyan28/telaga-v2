<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Pembayaran" di kelompok Keuangan (ui-ux bagian 6): Daftar Pembayaran (beserta halaman verifikasi) dan
 * Pengembalian. Menu tampil bagi pemegang izin pembayaran, lewat kebijakan setiap halaman.
 */
class MenuPembayaran extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-wallet';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Pembayaran';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'pembayaran';

    protected static ?string $clusterBreadcrumb = 'Pembayaran';
}
