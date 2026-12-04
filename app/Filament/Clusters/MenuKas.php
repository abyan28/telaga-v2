<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Kas" di kelompok Keuangan (ui-ux bagian 6): Catatan Kas, Akun Kas, Kategori, dan Tutup Buku. Menu tampil bagi
 * pemegang izin kas, lewat kebijakan setiap halaman.
 */
class MenuKas extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-landmark';

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?string $navigationLabel = 'Kas';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'kas';

    protected static ?string $clusterBreadcrumb = 'Kas';
}
