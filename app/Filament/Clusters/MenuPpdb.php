<?php

namespace App\Filament\Clusters;

use BackedEnum;
use Filament\Clusters\Cluster;
use UnitEnum;

/**
 * Menu "PPDB" di kelompok Kesiswaan (ui-ux bagian 6): halaman Periode dan Jenis Dokumen. Task 4.3 menambah halaman
 * Pendaftaran. Menu tampil bagi pemegang izin PPDB, lewat kebijakan setiap halaman.
 */
class MenuPpdb extends Cluster
{
    protected static string|BackedEnum|null $navigationIcon = 'lucide-clipboard-pen-line';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?string $navigationLabel = 'PPDB';

    protected static ?int $navigationSort = 5;

    protected static ?string $slug = 'ppdb';

    protected static ?string $clusterBreadcrumb = 'PPDB';
}
