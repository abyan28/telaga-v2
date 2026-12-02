<?php

namespace App\Filament\Resources\Sistem\AkunStaf\Pages;

use App\Actions\Sistem\BuatAkunStaf;
use App\Filament\Resources\Sistem\AkunStaf\AkunStafResource;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Akun;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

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
                ->label('Tambah akun staf')
                ->modalHeading('Tambah akun staf')
                ->schema(AkunStafResource::formulir())
                ->using(fn (array $data): Akun => JalankanAksi::coba(fn () => app(BuatAkunStaf::class)->handle(JalankanAksi::pelaku(), $data)))
                ->successNotificationTitle('Akun staf dibuat. Tautan aktivasi dikirim ke emailnya.'),
        ];
    }
}
