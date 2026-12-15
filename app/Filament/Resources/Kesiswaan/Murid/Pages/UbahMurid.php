<?php

namespace App\Filament\Resources\Kesiswaan\Murid\Pages;

use App\Actions\Kesiswaan\SimpanMurid;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Murid;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Ubah Murid. Penyimpanan lewat SimpanMurid, yang memeriksa NIK ganda dan mencatat nilai lama dan baru.
 */
class UbahMurid extends EditRecord
{
    use DenganBerandaDiRute;

    protected static string $resource = MuridResource::class;

    protected static ?string $title = 'Ubah Murid';

    /**
     * Isian formulir memakai nilai biasa (kode pilihan dan tanggal), bukan objek enum dan Carbon.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var Murid $murid */
        $murid = $this->getRecord();

        return $data + $murid->ringkasan();
    }

    /**
     * Menyimpan perubahan lewat action, dan menampilkan penolakan aturan sebagai pemberitahuan.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Murid $record */
        return JalankanAksi::coba(fn () => app(SimpanMurid::class)->handle(JalankanAksi::pelaku(), $data, $record));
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
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Biodata murid disimpan.';
    }
}
