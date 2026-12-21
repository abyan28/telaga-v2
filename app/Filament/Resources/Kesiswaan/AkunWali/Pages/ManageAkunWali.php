<?php

namespace App\Filament\Resources\Kesiswaan\AkunWali\Pages;

use App\Actions\Wali\BuatAkunWali;
use App\Filament\Resources\Kesiswaan\AkunWali\AkunWaliResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\IsianAkunLama;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar akun wali dengan tombol Tambah Akun Wali.
 */
class ManageAkunWali extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = AkunWaliResource::class;

    /**
     * Tombol Tambah Akun Wali. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            IsianAkunLama::pasangTombol(CreateAction::make()
                ->label('Tambah Akun Wali')
                // Izinnya akun_wali.kelola, bukan AkunPolicy (yang khusus akun staf).
                ->authorize(fn (): bool => AkunWaliResource::canCreate())
                ->modalHeading('Tambah Akun Wali')
                ->createAnother(false)
                ->schema(AkunWaliResource::formulir(baru: true))
                ->using(function (array $data, array $arguments): Akun {
                    $anak = Murid::query()->whereKey($data['anak'] ?? [])->get()->all();
                    $akun = JalankanAksi::coba(fn () => app(BuatAkunWali::class)->handle(
                        JalankanAksi::pelaku(),
                        [...$data, 'akun_lama_id' => IsianAkunLama::akunLamaId($arguments)],
                        $anak,
                        periksaAkunLama: true,
                    ));

                    Notification::make()->success()->title($akun->wasRecentlyCreated
                        ? 'Akun wali dibuat. Tautan aktivasi dikirim ke emailnya.'
                        : "Anak ditautkan ke akun {$akun->nama}.")->send();

                    return $akun;
                })
                ->successNotification(null), 'Tautkan ke Akun Ini'),
        ];
    }

    /**
     * Isi halaman hanya tabel. Tab saringan status tidak ditampilkan di atas kartu, tetapi di dalam bilah alat
     * kartu tabel (lihat App\Filament\Support\Datatable), jadi komponen tab bawaan Filament dilewati.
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
     * Tab saringan cepat berdasarkan status: Semua, Aktif, Belum aktif, dan Nonaktif, masing-masing dengan jumlahnya.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $jumlah = fn (?string $status): int => AkunWaliResource::kueriWali(Akun::query())
            ->when($status !== null, fn (Builder $q) => $q->where('status', $status))
            ->count();

        return [
            'semua' => Tab::make('Semua')->badge($jumlah(null)),
            'aktif' => Tab::make('Aktif')
                ->badge($jumlah(Akun::STATUS_AKTIF))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Akun::STATUS_AKTIF)),
            'belum_aktif' => Tab::make('Belum aktif')
                ->badge($jumlah(Akun::STATUS_BELUM_AKTIF))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Akun::STATUS_BELUM_AKTIF)),
            'nonaktif' => Tab::make('Nonaktif')
                ->badge($jumlah(Akun::STATUS_NONAKTIF))
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Akun::STATUS_NONAKTIF)),
        ];
    }
}
