<?php

namespace App\Filament\Resources\Beranda\Berita\Pages;

use App\Actions\Beranda\SimpanBerita;
use App\Actions\Beranda\UbahStatusBerita;
use App\Enums\Beranda\StatusBerita;
use App\Filament\Resources\Beranda\Berita\BeritaResource;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Models\Beranda\Berita;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman Ubah Berita, juga untuk berita yang sudah terbit.
 */
class UbahBerita extends EditRecord
{
    use DenganAksiDiKartu;
    use DenganBerandaDiRute;
    use DenganPratinjauBerita;

    protected static string $resource = BeritaResource::class;

    protected static ?string $title = 'Ubah Berita';

    /**
     * Menyimpan lewat action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Berita $record */
        return JalankanAksi::coba(fn () => app(SimpanBerita::class)->handle(JalankanAksi::pelaku(), $data, $record));
    }

    /**
     * Tombol di bawah formulir: Simpan, Simpan dan Terbitkan (hanya draf), dan Batal. Aksinya didaftarkan lewat
     * getHeaderActions() tetapi digambar di sini, bukan di kepala halaman (Task 14.5 lanjutan).
     *
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        $terbitkan = $this->aksiTerdaftar('terbitkan');

        return array_values(array_filter([$this->getSaveFormAction(), $terbitkan, $this->getCancelFormAction()]));
    }

    /**
     * Tombol Terbitkan untuk draf. Perubahan di formulir disimpan dulu sebelum diterbitkan.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('terbitkan')
                ->label('Simpan dan Terbitkan')
                ->icon('lucide-send')
                ->visible(fn (): bool => $this->getRecord() instanceof Berita && $this->getRecord()->status === StatusBerita::Draf)
                ->requiresConfirmation()
                ->modalHeading('Terbitkan Berita?')
                ->modalDescription('Berita akan tampil di situs dan dapat dilihat siapa saja.')
                ->action(function (): void {
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    /** @var Berita $berita */
                    $berita = $this->getRecord();
                    JalankanAksi::coba(fn () => app(UbahStatusBerita::class)->handle(JalankanAksi::pelaku(), $berita, StatusBerita::Terbit));
                    Notification::make()->success()->title('Berita diterbitkan.')->send();
                    $this->redirect(BeritaResource::getUrl(), navigate: true);
                }),
        ];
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
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Berita disimpan.';
    }
}
