<?php

namespace App\Filament\Clusters;

use App\Filament\Support\ClusterBerizin;
use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "Surat" di kelompok Komunikasi (ui-ux bagian 6): surat keluar dan jenis surat. Setiap tab memeriksa izinnya
 * sendiri.
 */
class MenuSurat extends Cluster
{
    use ClusterBerizin;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-mail';

    protected static string|UnitEnum|null $navigationGroup = 'Komunikasi';

    protected static ?string $navigationLabel = 'Surat';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'surat';

    protected static ?string $clusterBreadcrumb = 'Surat';
}
