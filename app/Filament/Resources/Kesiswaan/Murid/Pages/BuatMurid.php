<?php

namespace App\Filament\Resources\Kesiswaan\Murid\Pages;

use App\Actions\Kesiswaan\SimpanMurid;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Tambah Murid. Penyimpanan lewat SimpanMurid: murid lama berstatus Aktif dengan tanggal aktif.
 */
class BuatMurid extends CreateRecord
{
    use DenganBerandaDiRute;

    protected static string $resource = MuridResource::class;

    protected static ?string $title = 'Tambah Murid';

    /**
     * Menyimpan murid lewat action, dan menampilkan penolakan aturan sebagai pemberitahuan.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return JalankanAksi::coba(fn () => app(SimpanMurid::class)->handle(JalankanAksi::pelaku(), $data));
    }

    /**
     * Setelah tersimpan, murid dibuka di halaman Lihat.
     */
    protected function getRedirectUrl(): string
    {
        return MuridResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * Judul pemberitahuan setelah tersimpan.
     */
    protected function getCreatedNotificationTitle(): ?string
    {
        return 'Murid ditambahkan.';
    }
}
