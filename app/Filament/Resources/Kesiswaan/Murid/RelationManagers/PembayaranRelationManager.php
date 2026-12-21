<?php

namespace App\Filament\Resources\Kesiswaan\Murid\RelationManagers;

use App\Enums\Keuangan\StatusPembayaran;
use App\Filament\Support\Datatable;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\PembayaranTagihan;
use App\Policies\Keuangan\PembayaranPolicy;
use App\Support\Rupiah;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Tabel Pembayaran di tab Keuangan profil murid (Task 14.20): tanggal, kuitansi, tagihan yang dibayar, jumlah, dan status,
 * 10 baris per halaman, hanya baca. Satu baris mewakili bagian pembayaran yang masuk ke satu tagihan murid ini, sehingga
 * pembayaran gabungan dengan saudara hanya menampilkan jumlah untuk anak ini.
 */
class PembayaranRelationManager extends RelationManager
{
    protected static string $relationship = 'bagianPembayaran';

    protected static ?string $title = 'Pembayaran';

    /**
     * Tabel ini hanya menampilkan.
     */
    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * Izin pembayaran diperiksa terpisah dari izin murid.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $akun = Auth::user();

        return $akun !== null && PembayaranPolicy::bolehMelihat($akun);
    }

    /**
     * Pembayaran murid ini, yang terbaru di atas.
     */
    public function table(Table $table): Table
    {
        $tanggal = Pembayaran::query()->select('tanggal_bayar')->whereColumn('pembayaran.id', 'pembayaran_tagihan.pembayaran_id');

        return Datatable::pada($table, Datatable::MODE_IKON)
            ->defaultSort(fn (Builder $query): Builder => $query->orderByDesc($tanggal)->orderByDesc('pembayaran_tagihan.id'))
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['pembayaran', 'tagihan']))
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('pembayaran.tanggal_bayar')->label('Tanggal')->date('d/m/Y'),
                TextColumn::make('pembayaran.nomor_kuitansi')->label('Kuitansi')->placeholder('-'),
                TextColumn::make('tagihan.nama')->label('Untuk Tagihan'),
                TextColumn::make('jumlah')->label('Jumlah')->formatStateUsing(fn (?int $state): string => Rupiah::format($state))->extraAttributes(['class' => 'tabular-nums'])->alignEnd(),
                TextColumn::make('status')->label('Status')->badge()
                    ->state(fn (PembayaranTagihan $record): StatusPembayaran => $record->pembayaran->status)
                    ->formatStateUsing(fn (StatusPembayaran $state): string => $state->label())
                    ->color(fn (StatusPembayaran $state): string => $state->warna()),
            ])
            ->emptyStateHeading('Belum ada pembayaran');
    }
}
