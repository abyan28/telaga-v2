<?php

namespace App\Filament\Resources\Kesiswaan\Murid\RelationManagers;

use App\Filament\Resources\Keuangan\KeringananMurid\AksiKeringanan;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\KeringananMurid;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Keringanan di halaman Lihat Murid (spec 11.14): keringanan per murid beserta statusnya, tombol Ajukan Keringanan,
 * dan Ringankan Tunggakan. Hanya tampil bagi pemegang izin keringanan.
 */
class KeringananRelationManager extends RelationManager
{
    protected static string $relationship = 'keringanan';

    protected static ?string $title = 'Keringanan';

    /**
     * Tombol di tab tetap diperiksa izinnya masing-masing.
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Tampil bagi pemegang izin keringanan per murid atau keringanan tagihan.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', KeringananMurid::class) || Gate::allows('tagihan.keringanan');
    }

    /**
     * Daftar keringanan murid ini, yang terbaru di atas.
     */
    public function table(Table $table): Table
    {
        $murid = fn (): Murid => $this->murid();

        // Judul kartu, ikon cari, atur kolom, dan tombol tampil dalam satu baris bilah tabel (Task 14.5).
        return AksiBaris::pada(
            Datatable::pada($table, Datatable::MODE_IKON)
                ->defaultSort('diajukan_pada', 'desc')
                ->modifyQueryUsing(fn ($query) => $query->with(['murid', 'diajukanOleh', 'diputuskanOleh']))
                ->columns(AksiKeringanan::kolom(denganMurid: false))
                ->headerActions([AksiKeringanan::ajukan($murid), AksiKeringanan::ringankanTunggakan($murid)])
                ->emptyStateHeading('Belum ada keringanan')
                ->emptyStateDescription('Keringanan persen untuk Biaya Masuk atau SPP berlaku setelah disetujui Kepala RA.'),
            AksiKeringanan::baris(),
        );
    }

    /**
     * Murid pemilik halaman.
     */
    private function murid(): Murid
    {
        /** @var Murid */
        return $this->getOwnerRecord();
    }
}
