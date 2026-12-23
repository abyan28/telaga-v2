<?php

namespace App\Filament\Pages\Sistem;

use App\Actions\Surat\SimpanGambarSurat;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\JalankanAksi;
use App\Models\Sistem\Akun;
use App\Support\Surat\GambarSurat;
use App\Support\Surat\PenandaTangan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Tanda Tangan & Stempel (alur 11): Operator atau Kepala RA mengunggah gambar PNG yang ditempel di penanda
 * `${ttd}` saat surat terbit.
 */
class TandaTanganStempel extends Page
{
    use DenganAksiDiKartu;

    protected static ?string $title = 'Tanda Tangan & Stempel';

    protected static ?string $navigationLabel = 'Tanda Tangan & Stempel';

    protected static ?string $slug = 'tanda-tangan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-signature';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 6;

    /**
     * Hanya Operator (`surat.kelola`) atau Kepala RA.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && SimpanGambarSurat::boleh($akun);
    }

    /**
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs();
    }

    /**
     * Isi halaman: pratinjau kedua gambar yang tersimpan.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.surat.tanda-tangan')->viewData(fn (): array => $this->keadaan()),
        ]);
    }

    /**
     * Gambar yang tersimpan dan penanda tangan sekarang.
     *
     * @return array<string, mixed>
     */
    public function keadaan(): array
    {
        $gambar = app(GambarSurat::class);
        $penanda = app(PenandaTangan::class)->sekarang();
        $pemilik = $gambar->pemilikTandaTangan();

        return [
            'penanda' => $penanda['nama'] ?? null,
            'tandaTangan' => $gambar->tandaTangan($pemilik),
            'pemilikBeda' => $pemilik !== null && $pemilik !== ($penanda['id'] ?? null),
            'pemilik' => $pemilik === null ? null : Akun::query()->whereKey($pemilik)->value('nama'),
            'stempel' => $gambar->stempel(),
        ];
    }

    /**
     * Tombol unggah dan hapus untuk kedua gambar. Tombolnya tampil di kartu masing-masing (Task 14.5), bukan di kepala halaman.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            $this->aksiUnggah('unggahTandaTangan', 'Unggah Tanda Tangan', SimpanGambarSurat::TANDA_TANGAN),
            $this->aksiUnggah('unggahStempel', 'Unggah Stempel', SimpanGambarSurat::STEMPEL),
            $this->aksiHapus('hapusTandaTangan', 'Hapus Tanda Tangan', SimpanGambarSurat::TANDA_TANGAN),
            $this->aksiHapus('hapusStempel', 'Hapus Stempel', SimpanGambarSurat::STEMPEL),
        ];
    }

    /**
     * Apakah gambar jenis ini sudah tersimpan (tanda tangan dihitung ada bila pemiliknya tercatat).
     */
    public function gambarAda(string $jenis): bool
    {
        return $jenis === SimpanGambarSurat::STEMPEL
            ? app(GambarSurat::class)->stempel() !== null
            : app(GambarSurat::class)->pemilikTandaTangan() !== null;
    }

    /**
     * Jendela unggah satu gambar.
     */
    private function aksiUnggah(string $nama, string $label, string $jenis): Action
    {
        return Action::make($nama)
            ->label(fn (): string => $this->gambarAda($jenis) ? 'Ganti' : 'Unggah')
            ->icon('lucide-upload')
            ->color(fn (): string => $this->gambarAda($jenis) ? 'gray' : 'primary')
            ->modalHeading($label)
            ->modalDescription('PNG berlatar tembus pandang, paling besar 5 MB. Gambar lama diganti.')
            ->modalSubmitActionLabel('Unggah')
            ->schema([FileUpload::make('berkas')->label('Gambar PNG')->image()->acceptedFileTypes(['image/png'])->maxSize(5120)->storeFiles(false)->required()])
            ->action(function (array $data) use ($jenis): void {
                $berkas = is_array($data['berkas']) ? reset($data['berkas']) : $data['berkas'];

                if (! $berkas instanceof UploadedFile) {
                    return;
                }

                JalankanAksi::coba(fn () => app(SimpanGambarSurat::class)->handle(JalankanAksi::pelaku(), $jenis, $berkas));
                Notification::make()->success()->title('Gambar tersimpan.')->send();
            });
    }

    /**
     * Konfirmasi hapus satu gambar. Hanya tampil jika gambarnya ada.
     */
    private function aksiHapus(string $nama, string $label, string $jenis): Action
    {
        return Action::make($nama)
            ->label($label)
            ->tooltip($label)
            ->icon('lucide-trash-2')
            ->iconButton()
            ->color('danger')
            ->visible(fn (): bool => $this->gambarAda($jenis))
            ->requiresConfirmation()
            ->modalHeading($label.'?')
            ->modalDescription('Surat yang diunduh sesudahnya tidak lagi memuat gambar ini.')
            ->action(function () use ($jenis): void {
                JalankanAksi::coba(fn () => app(SimpanGambarSurat::class)->handle(JalankanAksi::pelaku(), $jenis, null));
                Notification::make()->success()->title('Gambar dihapus.')->send();
            });
    }
}
