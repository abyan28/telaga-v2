<?php

namespace App\Filament\Resources\Kesiswaan\Murid\RelationManagers;

use App\Enums\Keuangan\StatusTagihan;
use App\Filament\Support\Datatable;
use App\Filament\Support\UrutKolom;
use App\Models\Keuangan\Tagihan;
use App\Policies\Keuangan\TagihanPolicy;
use App\Support\Rupiah;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Tabel Tagihan di tab Keuangan profil murid (Task 14.20): jenis, periode, nominal, sisa, dan status, 10 baris per
 * halaman, hanya baca. Tampil bagi pemegang izin tagihan.
 */
class TagihanRelationManager extends RelationManager
{
    protected static string $relationship = 'tagihan';

    protected static ?string $title = 'Tagihan';

    /**
     * Tabel ini hanya menampilkan.
     */
    public function isReadOnly(): bool
    {
        return true;
    }

    /**
     * Izin tagihan diperiksa terpisah dari izin murid.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        $akun = Auth::user();

        return $akun !== null && TagihanPolicy::bolehMelihat($akun);
    }

    /**
     * Tagihan murid ini, yang jatuh temponya terbaru di atas.
     */
    public function table(Table $table): Table
    {
        return Datatable::pada($table, Datatable::MODE_IKON)
            ->defaultSort('jatuh_tempo', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with('jenis'))
            ->paginated([10])
            ->defaultPaginationPageOption(10)
            ->columns([
                TextColumn::make('nama')->label('Tagihan')->description(fn (Tagihan $record): ?string => $record->jenis?->nama)->sortable(),
                TextColumn::make('bulan')->label('Periode')->placeholder('-')
                    ->formatStateUsing(fn (Tagihan $record): string => $record->bulan === null ? '-' : $record->bulan->locale('id')->translatedFormat('F Y'))
                    ->sortable(),
                TextColumn::make('nominal')->label('Nominal')->formatStateUsing(fn (?int $state): string => Rupiah::format($state))->extraAttributes(['class' => 'tabular-nums'])->alignEnd()->sortable(),
                TextColumn::make('sisa')->label('Sisa')
                    ->state(fn (Tagihan $record): int => $record->sisa())
                    ->formatStateUsing(fn (int $state): string => Rupiah::format($state))
                    ->extraAttributes(['class' => 'tabular-nums'])
                    ->alignEnd()
                    ->sortable(query: UrutKolom::menurutRumus('(nominal - terbayar)')),
                TextColumn::make('jatuh_tempo')->label('Jatuh Tempo')->date('d/m/Y')
                    ->color(fn (Tagihan $record): ?string => $record->hariLewat() > 0 ? 'danger' : null)
                    ->description(fn (Tagihan $record): ?string => $record->hariLewat() > 0 ? "lewat {$record->hariLewat()} hari" : null)
                    ->sortable(),
                TextColumn::make('status')->label('Status')->badge()
                    ->formatStateUsing(fn (StatusTagihan $state): string => $state->label())
                    ->color(fn (StatusTagihan $state): string => $state->warna())
                    ->sortable(query: UrutKolom::menurutEnum('tagihan.status', StatusTagihan::class)),
            ])
            ->emptyStateHeading('Belum ada tagihan');
    }
}
