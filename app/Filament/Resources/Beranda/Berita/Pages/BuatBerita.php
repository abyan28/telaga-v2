<?php

namespace App\Filament\Resources\Beranda\Berita\Pages;

use App\Actions\Beranda\SimpanBerita;
use App\Filament\Resources\Beranda\Berita\BeritaResource;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Tambah Berita. Berita baru berstatus Draf dan diterbitkan dari daftar atau halaman ubahnya.
 */
class BuatBerita extends CreateRecord
{
    use DenganBerandaDiRute;
    use DenganPratinjauBerita;

    protected static string $resource = BeritaResource::class;

    protected static ?string $title = 'Tambah Berita';

    protected static bool $canCreateAnother = false;

    /**
     * Menyimpan lewat action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return JalankanAksi::coba(fn () => app(SimpanBerita::class)->handle(JalankanAksi::pelaku(), $data));
    }

    /**
     * Kembali ke daftar setelah tersimpan.
     */
    protected function getRedirectUrl(): string
    {
        return BeritaResource::getUrl();
    }

    /**
     * Pemberitahuan setelah tersimpan.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Berita disimpan sebagai draf.';
    }
}
