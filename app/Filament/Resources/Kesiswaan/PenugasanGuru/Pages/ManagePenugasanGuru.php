<?php

namespace App\Filament\Resources\Kesiswaan\PenugasanGuru\Pages;

use App\Actions\Kesiswaan\SimpanPenugasanGuru;
use App\Filament\Resources\Kesiswaan\PenugasanGuru\PenugasanGuruResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\PenugasanGuru;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

/**
 * Daftar penugasan guru dengan tombol Tambah penugasan.
 */
class ManagePenugasanGuru extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PenugasanGuruResource::class;

    /**
     * Tombol Tambah penugasan di kanan atas.
     *
     * @return array<int, CreateAction>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Tambah Penugasan')
                ->modalHeading('Tambah Penugasan Guru')
                ->schema(PenugasanGuruResource::formulir())
                ->using(function (array $data): PenugasanGuru {
                    return JalankanAksi::coba(fn () => app(SimpanPenugasanGuru::class)->handle(JalankanAksi::pelaku(), $data));
                })
                ->successNotificationTitle('Penugasan ditambahkan.'),
        ];
    }
}
