<?php

namespace App\Filament\Resources\Surat\JenisSurat\Pages;

use App\Actions\Surat\SimpanJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\JenisSuratResource;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Tambah Jenis Surat.
 */
class BuatJenisSurat extends CreateRecord
{
    use DenganBerandaDiRute;

    protected static string $resource = JenisSuratResource::class;

    protected static ?string $title = 'Tambah Jenis Surat';

    /**
     * Menyimpan lewat action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $data['berkas_template'] = SuratResource::unggahan($data['berkas_template'] ?? null);

        return JalankanAksi::coba(fn () => app(SimpanJenisSurat::class)->handle(JalankanAksi::pelaku(), $data));
    }

    /**
     * Kembali ke daftar setelah tersimpan.
     */
    protected function getRedirectUrl(): string
    {
        return JenisSuratResource::getUrl();
    }

    /**
     * Pemberitahuan setelah tersimpan.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Jenis surat ditambahkan.';
    }
}
