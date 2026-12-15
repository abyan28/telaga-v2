<?php

namespace App\Filament\Resources\Surat\Surat\Pages;

use App\Actions\Surat\BuatDrafSurat;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Buat Surat: membuat Draf, lalu membuka isinya untuk diperiksa.
 */
class BuatSurat extends CreateRecord
{
    use DenganBerandaDiRute;

    protected static string $resource = SuratResource::class;

    protected static ?string $title = 'Buat Surat';

    protected static bool $canCreateAnother = false;

    /**
     * Membuat Draf lewat action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return JalankanAksi::coba(fn () => app(BuatDrafSurat::class)->handle(JalankanAksi::pelaku(), $data));
    }

    /**
     * Tombol simpan.
     */
    protected function getCreateFormAction(): Action
    {
        return parent::getCreateFormAction()->label('Buat Draf');
    }

    /**
     * Langsung ke isi Draf.
     */
    protected function getRedirectUrl(): string
    {
        return SuratResource::getUrl('edit', ['record' => $this->getRecord()]);
    }

    /**
     * Pemberitahuan setelah Draf dibuat.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Draf surat dibuat.';
    }
}
