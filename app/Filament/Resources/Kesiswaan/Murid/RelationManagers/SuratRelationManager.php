<?php

namespace App\Filament\Resources\Kesiswaan\Murid\RelationManagers;

use App\Enums\Surat\StatusSurat;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\UrutKolom;
use App\Models\Surat\Surat;
use Filament\Actions\Action;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Surat tentang seorang murid di halaman Lihat (alur 11, Unduhan dan arsip). Hanya tampil bagi yang boleh melihat surat.
 */
class SuratRelationManager extends RelationManager
{
    protected static string $relationship = 'surat';

    protected static ?string $title = 'Surat';

    /**
     * Izin surat diperiksa terpisah dari izin murid.
     */
    public static function canViewForRecord(Model $ownerRecord, string $pageClass): bool
    {
        return Gate::allows('viewAny', Surat::class);
    }

    /**
     * Daftar surat, yang terbaru di atas. Rinciannya dibuka di menu Surat.
     */
    public function table(Table $table): Table
    {
        return AksiBaris::pada(
            $table
                ->defaultSort('id', 'desc')
                ->columns([
                    TextColumn::make('nomor')->label('Nomor')->placeholder('Belum bernomor')->sortable(),
                    TextColumn::make('jenis.nama')->label('Jenis')->sortable(),
                    TextColumn::make('tanggal_surat')->label('Tanggal Surat')->date('d/m/Y')->placeholder('-')->sortable(),
                    TextColumn::make('status')->label('Status')->badge()
                        ->formatStateUsing(fn (StatusSurat $state): string => $state->label())
                        ->color(fn (StatusSurat $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('surat.status', StatusSurat::class)),
                ])
                ->emptyStateHeading('Belum ada surat'),
            [
                Action::make('buka')->label('Buka Surat')->icon('lucide-eye')
                    ->url(fn (Surat $record): string => SuratResource::getUrl('view', ['record' => $record])),
            ],
        );
    }
}
