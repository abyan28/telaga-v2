<?php

namespace App\Filament\Resources\Pengumuman\Pengumuman\Pages;

use App\Actions\Pengumuman\SimpanPengumuman;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Filament\Resources\Pengumuman\Pengumuman\PengumumanResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Pengumuman\Pengumuman;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar pengumuman dengan tab status dan tombol Buat Pengumuman. Pengumuman baru berstatus Draf.
 */
class ManagePengumuman extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PengumumanResource::class;

    /**
     * Tombol Buat Pengumuman.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Buat Pengumuman')
                ->modalHeading('Buat Pengumuman')
                ->modalDescription('Disimpan sebagai Draf. Terbitkan dari daftar setelah diperiksa.')
                ->modalWidth(Width::ThreeExtraLarge)
                ->schema(PengumumanResource::formulir())
                ->using(function (array $data): Pengumuman {
                    [$isian, $lampiran] = PengumumanResource::masukan($data);

                    return JalankanAksi::coba(fn () => app(SimpanPengumuman::class)->handle(JalankanAksi::pelaku(), $isian, $lampiran));
                })
                ->successNotificationTitle('Draf pengumuman disimpan.'),
        ];
    }

    /**
     * Tab saringan status, dimulai dari Semua.
     */
    public function getTabs(): array
    {
        $tab = ['semua' => Tab::make('Semua')];

        foreach (StatusPengumuman::cases() as $status) {
            $tab[$status->value] = Tab::make($status->label())->modifyQueryUsing(fn (Builder $query) => $query->where('status', $status));
        }

        return $tab;
    }

    /**
     * Isi halaman hanya tabel.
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
