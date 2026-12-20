<?php

namespace App\Filament\Resources\Keuangan\KeringananMurid;

use App\Enums\Keuangan\KategoriKeringanan;
use App\Enums\Keuangan\SasaranKeringanan;
use App\Filament\Clusters\MenuTagihan;
use App\Filament\Resources\Keuangan\KeringananMurid\Pages\ManageKeringananMurid;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\UrutanTab;
use App\Models\Keuangan\KeringananMurid;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Keringanan (spec 11.14): semua keringanan per murid dengan tab Menunggu Persetujuan, Berlaku, dan Semua.
 * Pengajuan dibuat dari tab Keringanan di halaman murid. Aturannya ada di App\Actions\Keuangan.
 */
class KeringananMuridResource extends Resource
{
    protected static ?string $model = KeringananMurid::class;

    protected static ?string $cluster = MenuTagihan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-badge-percent';

    protected static ?string $modelLabel = 'keringanan';

    protected static ?string $pluralModelLabel = 'Keringanan';

    protected static ?string $navigationLabel = 'Keringanan';

    protected static ?string $slug = 'keringanan';

    protected static ?int $navigationSort = 4;

    /**
     * Jumlah yang menunggu keputusan, sebagai lencana menu untuk pemegang izin persetujuan.
     */
    public static function getNavigationBadge(): ?string
    {
        if (! (Auth::user()?->can('keringanan.setujui') ?? false)) {
            return null;
        }

        $jumlah = KeringananMurid::query()->menungguKeputusan()->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    /**
     * Tabel semua keringanan per murid.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean paling lama di atas, status akhir menurut waktunya, Semua menurut waktu dibuat (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['diajukan_pada', 'desc'],
                    'menunggu' => [DB::raw('COALESCE(keringanan_murid.pencabutan_diajukan_pada, keringanan_murid.diajukan_pada)'), 'asc'],
                    'berlaku' => ['diputuskan_pada', 'desc'],
                ], fn (Builder $query): Builder => $query->orderByRaw('(select nama_lengkap from murid where murid.id = keringanan_murid.murid_id)')))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['murid', 'diajukanOleh', 'diputuskanOleh']))
                ->columns(AksiKeringanan::kolom(denganMurid: true))
                ->filters([
                    SelectFilter::make('sasaran')->label('Berlaku Untuk')->options(SasaranKeringanan::pilihan()),
                    SelectFilter::make('kategori')->label('Kategori')->options(KategoriKeringanan::pilihan()),
                ]),
            AksiKeringanan::baris(),
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada keringanan')
            ->emptyStateDescription('Keringanan diajukan dari tab Keringanan di halaman murid.');
    }

    /**
     * Hanya halaman daftar. Aksi lain memakai jendela.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManageKeringananMurid::route('/')];
    }
}
