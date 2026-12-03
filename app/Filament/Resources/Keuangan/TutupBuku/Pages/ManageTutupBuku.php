<?php

namespace App\Filament\Resources\Keuangan\TutupBuku\Pages;

use App\Actions\Keuangan\TutupBulan;
use App\Filament\Resources\Keuangan\TutupBuku\TutupBukuResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Keuangan\TutupBuku;
use App\Support\Keuangan\TutupBukuBulanan;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Enums\Width;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar bulan yang ditutup dengan tombol Tutup Buku untuk bulan berikutnya yang sudah berakhir.
 */
class ManageTutupBuku extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = TutupBukuResource::class;

    /**
     * Tombol Tutup Buku. Bulannya ditentukan urutan, jadi tidak dipilih. Tombol tampil nonaktif dengan keterangan jika
     * belum ada bulan yang dapat ditutup.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $tutupBuku = app(TutupBukuBulanan::class);
        $bulan = $tutupBuku->bulanDapatDitutup();
        $berikutnya = $tutupBuku->bulanBerikutnya();

        return [
            Action::make('tutupBuku')
                ->label($bulan === null ? 'Tutup Buku' : 'Tutup Buku '.$bulan->translatedFormat('F Y'))
                ->icon('lucide-book-lock')
                ->visible(fn (): bool => Gate::allows('create', TutupBuku::class))
                ->disabled($bulan === null)
                ->tooltip($bulan !== null ? null : ($berikutnya === null
                    ? 'Belum ada akun kas.'
                    : 'Bulan '.$berikutnya->translatedFormat('F Y').' dapat ditutup mulai tanggal 1 bulan berikutnya.'))
                ->modalHeading(fn (): string => 'Tutup Buku '.$bulan?->translatedFormat('F Y').'?')
                ->modalDescription(fn () => $bulan === null ? null : TutupBukuResource::isiDialogTutup($bulan))
                ->modalWidth(Width::Large)
                ->modalSubmitActionLabel('Tutup Buku')
                ->action(function () use ($bulan): void {
                    if ($bulan === null) {
                        return;
                    }

                    JalankanAksi::coba(fn () => app(TutupBulan::class)->handle(JalankanAksi::pelaku(), $bulan));
                    Notification::make()->success()->title('Buku bulan '.$bulan->translatedFormat('F Y').' ditutup.')->send();
                }),
        ];
    }
}
