<?php

namespace App\Filament\Resources\Surat\Surat\Pages;

use App\Actions\Surat\UbahDrafSurat;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Models\Surat\Surat;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Halaman ubah isi surat Draf. Surat yang sudah terbit ditolak oleh SuratPolicy.
 */
class UbahSurat extends EditRecord
{
    use DenganAksiDiKartu;
    use DenganBerandaDiRute;

    protected static string $resource = SuratResource::class;

    /**
     * Judul memuat jenis dan nama yang disurati.
     */
    public function getTitle(): string|Htmlable
    {
        /** @var Surat $surat */
        $surat = $this->getRecord();

        return $surat->sebutan();
    }

    /**
     * Menyimpan lewat action.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var Surat $record */
        return JalankanAksi::coba(fn () => app(UbahDrafSurat::class)->handle(JalankanAksi::pelaku(), $record, $data));
    }

    /**
     * Tombol di bawah formulir: Simpan, Pratinjau PDF (memakai isi yang sudah tersimpan), dan Batal. Aksinya
     * didaftarkan lewat getHeaderActions() tetapi digambar di sini, bukan di kepala halaman (Task 14.5 lanjutan).
     *
     * @return array<int, Action>
     */
    protected function getFormActions(): array
    {
        return array_values(array_filter([$this->getSaveFormAction(), $this->aksiTerdaftar('pratinjau'), $this->getCancelFormAction()]));
    }

    /**
     * Tombol Pratinjau memakai isi yang sudah tersimpan.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('pratinjau')->label('Pratinjau PDF')->icon('lucide-eye')->color('gray')
                ->url(fn (): string => route('surat.pdf', $this->getRecord()), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Setelah disimpan, ke halaman surat untuk diterbitkan.
     */
    protected function getRedirectUrl(): string
    {
        return SuratResource::getUrl('view', ['record' => $this->getRecord()]);
    }

    /**
     * Pemberitahuan setelah tersimpan.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Draf disimpan.';
    }
}
