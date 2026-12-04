<?php

namespace App\Filament\Resources\Ppdb\Pendaftaran\Pages;

use App\Enums\Ppdb\StatusPendaftaran;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Models\Ppdb\Pendaftaran;
use Closure;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar pendaftaran dengan tab menurut langkah pemeriksaan (spec 4.3).
 */
class ManagePendaftaran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PendaftaranResource::class;

    /**
     * Isi halaman hanya tabel. Tab tampil di bilah alat kartu tabel (App\Filament\Support\Datatable).
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * Tab: Perlu Diperiksa, Menunggu Bayar, Perlu Perbaikan, Daftar Tunggu (urut waktu kirim), Diterima, Ditolak,
     * Dibatalkan, dan Semua, masing-masing dengan jumlahnya pada periode yang sedang disaring.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $status = fn (StatusPendaftaran $s): Closure => fn (Builder $query): Builder => $query->where('status', $s);

        $saringan = [
            'perlu_diperiksa' => ['Perlu Diperiksa', fn (Builder $query): Builder => (new Pendaftaran)->scopeBiayaPendaftaranLunas($query->where('status', StatusPendaftaran::Dikirim))],
            'menunggu_bayar' => ['Menunggu Bayar', fn (Builder $query): Builder => (new Pendaftaran)->scopeBiayaPendaftaranLunas($query->where('status', StatusPendaftaran::Dikirim), false)],
            'perlu_perbaikan' => ['Perlu Perbaikan', $status(StatusPendaftaran::PerluPerbaikan)],
            'daftar_tunggu' => ['Daftar Tunggu', fn (Builder $query): Builder => $query->where('status', StatusPendaftaran::DaftarTunggu)->reorder('dikirim_pada')],
            'diterima' => ['Diterima', $status(StatusPendaftaran::Diterima)],
            'ditolak' => ['Ditolak', $status(StatusPendaftaran::Ditolak)],
            'dibatalkan' => ['Dibatalkan', $status(StatusPendaftaran::Dibatalkan)],
        ];

        $tab = [];

        foreach ($saringan as $kunci => [$label, $kueri]) {
            $tab[$kunci] = Tab::make($label)
                ->badge($kueri($this->dasarHitung())->count())
                ->modifyQueryUsing($kueri);
        }

        $tab['semua'] = Tab::make('Semua')->badge($this->dasarHitung()->count());

        return $tab;
    }

    /**
     * Kueri dasar jumlah tab: pendaftaran yang tampil, pada periode di saringan (bawaan periode terbaru).
     *
     * @return Builder<Pendaftaran>
     */
    private function dasarHitung(): Builder
    {
        $periode = $this->tableFilters['periode_ppdb_id']['value'] ?? PendaftaranResource::periodeTerbaru();

        return PendaftaranResource::getEloquentQuery()->when(filled($periode), fn (Builder $q) => $q->where('periode_ppdb_id', $periode));
    }
}
