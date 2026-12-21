<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\SimpanLatarRapor;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiContohRapor;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Models\Sistem\Akun;
use App\Support\Rapor\LatarRapor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Tampilan Rapor (alur 9, Cetak): mengganti gambar latar halaman rapor dan latar halaman Dokumentasi Kegiatan
 * di PDF, serta logo Qiroati rapor hafalan, tanpa bantuan pengembang. Hanya untuk pemegang `rapor.atur`. Belum diganti berarti memakai gambar bawaan.
 *
 * @property-read Schema $form
 */
class TampilanRapor extends Page
{
    use DenganAksiDiKartu;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Latar dan Logo Rapor';

    protected static ?string $navigationLabel = 'Latar dan Logo Rapor';

    protected static ?string $slug = 'tampilan-rapor';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-image';

    protected static ?int $navigationSort = 7;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `rapor.atur`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->punyaIzin(Izin::RaporAtur);
    }

    /**
     * Tombol Lihat Contoh Rapor, memakai latar dan logo yang tersimpan.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [AksiContohRapor::buat()];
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
     * Mengosongkan isian unggahan.
     */
    public function mount(): void
    {
        $this->form->fill([]);
    }

    /**
     * Isian halaman: pratinjau dan pengunggah untuk masing-masing latar.
     */
    public function form(Schema $schema): Schema
    {
        $pengunggah = fn (string $nama, string $label) => FileUpload::make($nama)
            ->label($label)
            ->helperText('JPG, PNG, atau WebP, paling besar 5 MB. Pakai gambar seukuran halaman A4 tegak (perbandingan 1 : 1,41).')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(5120)
            ->storeFiles(false);

        return $schema
            ->statePath('data')
            ->components([
                View::make('filament.rapor.latar')->viewData(fn (): array => $this->pratinjau()),
                $pengunggah('rapor', 'Latar Halaman Rapor Baru'),
                $pengunggah('dokumentasi', 'Latar Halaman Dokumentasi Kegiatan Baru'),
                $pengunggah('qiroati', 'Logo Qiroati (Rapor Hafalan)')
                    ->helperText('JPG, PNG, atau WebP, paling besar 5 MB. Dicetak di kanan kop rapor hafalan. PNG berlatar tembus pandang paling rapi.'),
            ]);
    }

    /**
     * Data pratinjau: gambar yang dipakai sekarang dan apakah sudah diganti.
     *
     * @return array{latar: list<array{jenis: string, nama: string, uri: string|null, diganti: bool}>}
     */
    public function pratinjau(): array
    {
        $latar = app(LatarRapor::class);

        return ['latar' => [
            ['jenis' => 'rapor', 'nama' => 'Latar halaman rapor', 'uri' => $latar->uriData('rapor'), 'diganti' => $latar->diganti('rapor')],
            ['jenis' => 'dokumentasi', 'nama' => 'Latar halaman Dokumentasi Kegiatan', 'uri' => $latar->uriData('dokumentasi'), 'diganti' => $latar->diganti('dokumentasi')],
            ['jenis' => 'qiroati', 'nama' => 'Logo Qiroati', 'uri' => $latar->logoQiroati(), 'diganti' => $latar->diganti('qiroati')],
        ]];
    }

    /**
     * Susunan halaman: form dengan tombol Simpan Latar.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan Latar')->icon('lucide-save')->submit('simpan'),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Mengganti latar yang dipilih lewat SimpanLatarRapor. Latar yang tidak dipilih tidak berubah.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();
        $diganti = 0;

        try {
            foreach (['rapor', 'dokumentasi', 'qiroati'] as $jenis) {
                $berkas = array_values(array_filter(Arr::wrap($isi[$jenis] ?? null), fn (mixed $f): bool => $f instanceof UploadedFile))[0] ?? null;

                if ($berkas !== null) {
                    JalankanAksi::coba(fn () => app(SimpanLatarRapor::class)->handle(JalankanAksi::pelaku(), $jenis, $berkas));
                    $diganti++;
                }
            }
        } catch (Halt) {
            return;
        }

        if ($diganti === 0) {
            Notifikasi::peringatan('Pilih gambar yang akan dipakai.')->send();

            return;
        }

        $this->form->fill([]);
        Notification::make()->success()->title('Latar rapor disimpan.')->send();
    }

    /**
     * Jendela konfirmasi untuk tombol Kembalikan ke bawaan dan Hapus logo di pratinjau.
     */
    public function kembalikanGambarAction(): Action
    {
        $logo = fn (array $arguments): bool => ($arguments['jenis'] ?? null) === 'qiroati';

        return Action::make('kembalikanGambar')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading(fn (array $arguments): string => $logo($arguments) ? 'Hapus logo ini?' : 'Kembalikan ke gambar bawaan?')
            ->modalSubmitActionLabel(fn (array $arguments): string => $logo($arguments) ? 'Hapus' : 'Kembalikan')
            ->action(fn (array $arguments) => $this->kembalikan((string) ($arguments['jenis'] ?? '')));
    }

    /**
     * Mengembalikan satu latar ke gambar bawaan.
     */
    public function kembalikan(string $jenis): void
    {
        try {
            JalankanAksi::coba(fn () => app(SimpanLatarRapor::class)->handle(JalankanAksi::pelaku(), $jenis, null));
        } catch (Halt) {
            return;
        }

        Notification::make()->success()->title($jenis === 'qiroati' ? 'Logo Qiroati dihapus.' : 'Dikembalikan ke gambar bawaan.')->send();
    }
}
