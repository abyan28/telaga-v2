<?php

namespace App\Filament\Resources\Sistem\AkunStaf\Pages;

use App\Actions\Sistem\BuatAkunStaf;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\IsianAkunLama;
use App\Filament\Support\JalankanAksi;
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
 * Daftar akun staf dengan tombol Tambah Akun.
 */
class ManageAkunStaf extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = AkunStafResource::class;

    /**
     * Tombol Tambah Akun. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            IsianAkunLama::pasangTombol(CreateAction::make()
                ->label('Tambah Akun')
                ->modalHeading('Tambah Akun')
                ->createAnother(false)
                ->schema(AkunStafResource::formulir(baru: true))
                ->using(function (array $data, array $arguments): Akun {
                    $akun = JalankanAksi::coba(fn () => app(BuatAkunStaf::class)->handle(JalankanAksi::pelaku(), [...$data, 'akun_lama_id' => IsianAkunLama::akunLamaId($arguments)]));

                    Notification::make()->success()->title($akun->wasRecentlyCreated
                        ? 'Akun staf dibuat. Tautan aktivasi dikirim ke emailnya.'
                        : "Peran ditambahkan ke akun {$akun->nama}.")->send();

                    return $akun;
                })
                ->successNotification(null), 'Tambahkan Peran ke Akun Ini'),
        ];
    }

    /**
     * Isi halaman hanya tabel. Tab saringan status tidak ditampilkan di atas kartu, tetapi di dalam bilah alat
     * kartu tabel (lihat AppFilamentSupportDatatable), jadi komponen tab bawaan Filament dilewati.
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
        $jumlah = fn (?string $status): int => AkunStafResource::hanyaStaf(Akun::query())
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
