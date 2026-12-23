<?php

namespace App\Filament\Resources\Surat\JenisSurat\Pages;

use App\Actions\Surat\SimpanJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\JenisSuratResource;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Models\Surat\JenisSurat;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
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
     * Menyimpan lewat action. Template lama tetap dipakai bila tidak ada unggahan baru.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var JenisSurat $record */
        $data['berkas_template'] = SuratResource::unggahan($data['berkas_template'] ?? null);

        return JalankanAksi::coba(fn () => app(SimpanJenisSurat::class)->handle(JalankanAksi::pelaku(), $data, $record));
    }

    /**
     * Tombol Unduh Template dan Hapus Template di kepala kartu Template Word (Task 14.5).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduhTemplate')
                ->label('Unduh Template')
                ->icon('lucide-file-down')
                ->color('gray')
                ->visible(fn (): bool => $this->jenis()->template !== null)
                ->url(fn (): string => route('jenis-surat.template', $this->jenis())),
            Action::make('hapusTemplate')
                ->label('Hapus Template')
                ->icon('lucide-trash-2')
                ->color('danger')
                ->visible(fn (): bool => $this->jenis()->template !== null)
                ->requiresConfirmation()
                ->modalHeading('Hapus template Word?')
                ->modalDescription('Surat yang sudah dibuat tidak berubah. Setelah ini Operator mengunggah berkas Word sendiri setiap membuat surat jenis ini.')
                ->modalSubmitActionLabel('Hapus Template')
                ->action(function (): void {
                    $jenis = $this->jenis();
                    JalankanAksi::coba(fn () => app(SimpanJenisSurat::class)->handle(JalankanAksi::pelaku(), [
                        'nama' => $jenis->nama,
                        'kode' => $jenis->kode,
                        'sumber_data' => $jenis->sumber_data->value,
                        'aktif' => $jenis->aktif,
                        'hapus_template' => true,
                    ], $jenis));
                    Notification::make()->success()->title('Template dihapus.')->send();
                    $this->redirect(JenisSuratResource::getUrl('edit', ['record' => $jenis]), navigate: true);
                }),
        ];
    }

    /**
     * Jenis surat yang sedang diubah.
     */
    private function jenis(): JenisSurat
    {
        /** @var JenisSurat $jenis */
        $jenis = $this->getRecord();

        return $jenis;
    }

    /**
     * Kembali ke daftar setelah tersimpan, agar kotak unggah tidak menyimpan berkas yang sama lagi.
     */
    protected function getRedirectUrl(): string
    {
        return JenisSuratResource::getUrl();
    }

    /**
     * Pemberitahuan setelah tersimpan.
     */
    protected function getSavedNotificationTitle(): ?string
    {
        return 'Jenis surat disimpan.';
    }
}
