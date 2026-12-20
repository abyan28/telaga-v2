<?php

namespace App\Filament\Resources\Surat\JenisSurat\Pages;

use App\Actions\Surat\SimpanJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\JenisSuratResource;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Models\Surat\JenisSurat;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Ubah Jenis Surat.
 */
class UbahJenisSurat extends EditRecord
{
    use DenganAksiDiKartu;
    use DenganBerandaDiRute;

    protected static string $resource = JenisSuratResource::class;

    protected static ?string $title = 'Ubah Jenis Surat';

    /**
     * Menyimpan lewat action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var JenisSurat $record */
        return JalankanAksi::coba(fn () => app(SimpanJenisSurat::class)->handle(JalankanAksi::pelaku(), $data, $record));
    }

    /**
     * Tombol Pratinjau memakai template yang sudah tersimpan. Tampilnya di kepala kartu Template (Task 14.5).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('pratinjau')
                ->label('Pratinjau PDF')
                ->icon('lucide-eye')
                ->color('gray')
                ->url(fn (): string => route('jenis-surat.pratinjau', $this->getRecord()), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Pemberitahuan setelah tersimpan.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Jenis surat disimpan.';
    }
}
