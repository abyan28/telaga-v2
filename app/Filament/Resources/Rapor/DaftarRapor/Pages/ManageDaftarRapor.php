<?php

namespace App\Filament\Resources\Rapor\DaftarRapor\Pages;

use App\Actions\Rapor\SimpanDaftarRapor;
use App\Enums\Rapor\JenisDaftarRapor;
use App\Filament\Resources\Rapor\DaftarRapor\DaftarRaporResource;
use App\Filament\Support\AksiContohRapor;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Rapor\DaftarRapor;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar isian rapor dengan tab jenis dan tombol Tambah Isian.
 */
class ManageDaftarRapor extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = DaftarRaporResource::class;

    /**
     * Tombol Tambah Isian.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            AksiContohRapor::buat(),
            CreateAction::make()
                ->label('Tambah Isian')
                ->modalHeading('Tambah Isian Rapor')
                ->schema(DaftarRaporResource::formulir(true))
                ->using(fn (array $data): DaftarRapor => JalankanAksi::coba(fn () => app(SimpanDaftarRapor::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Isian ditambahkan.'),
        ];
    }

    /**
     * Tab jenis isian, dimulai dari Semua.
     */
    public function getTabs(): array
    {
        $tab = ['semua' => Tab::make('Semua')];

        foreach (JenisDaftarRapor::cases() as $jenis) {
            $tab[$jenis->value] = Tab::make($jenis->label())->modifyQueryUsing(fn (Builder $query) => $query->where('jenis', $jenis->value));
        }

        return $tab;
    }

    /**
     * Isi halaman hanya tabel, karena tab jenis sudah dipasang di bilah alat kartu tabel.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }
}
