<?php

namespace App\Filament\Resources\Sistem\AkunStaf\Pages;

use App\Actions\Sistem\BuatAkunStaf;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Akun;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/**
 * Daftar akun staf dengan tombol Tambah akun staf.
 */
class ManageAkunStaf extends ManageRecords
{
    protected static string $resource = AkunStafResource::class;

    /**
     * Tombol Tambah akun staf di kanan atas.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Akun Staf')
                ->modalHeading('Tambah Akun Staf')
                ->schema(AkunStafResource::formulir())
                ->using(fn (array $data): Akun => JalankanAksi::coba(fn () => app(BuatAkunStaf::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Akun staf dibuat. Tautan aktivasi dikirim ke emailnya.'),
        ];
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
