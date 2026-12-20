<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\HapusFotoKegiatan;
use App\Actions\Rapor\UnggahFotoKegiatan;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\PilihanKelasRapor;
use App\Models\Rapor\FotoKegiatan as FotoKegiatanModel;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Foto Kegiatan (alur 9, Foto lampiran; spec 7.3): galeri foto kegiatan satu kelas pada satu semester. Foto
 * diunggah sekali lalu dipilih untuk setiap anak dan dimensi di rapor. Foto dikecilkan otomatis dan disimpan privat.
 *
 * @property-read Schema $form
 */
class FotoKegiatan extends Page
{
    use PilihanKelasRapor;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Foto Kegiatan';

    protected static ?string $navigationLabel = 'Foto Kegiatan';

    protected static ?string $slug = 'foto-kegiatan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-images';

    protected static ?int $navigationSort = 5;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `rapor.isi_kelas` atau `rapor.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && ($akun->punyaIzin(Izin::RaporIsiKelas) || $akun->punyaIzin(Izin::RaporLihat));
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
     * Mengisi pilihan awal.
     */
    public function mount(): void
    {
        $this->form->fill($this->pilihanAwal());
    }

    /**
     * Apakah akun boleh mengunggah dan menghapus foto kelas terpilih.
     */
    public function dapatDiubah(): bool
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        return $pilihan !== null && $akun instanceof Akun && AturanRapor::mengampu($akun, $pilihan[0]) && ! $pilihan[0]->tahunAjaran->terkunci();
    }

    /**
     * Isian halaman: kelas, semester, pengunggah foto, dan galeri.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->isianKelasSemester(fn (Get $get, Set $set) => null),
                View::make('filament.rapor.keadaan-ubah')->viewData(fn (): array => ['pilihan' => $this->terpilih() !== null, 'dapatDiubah' => $this->dapatDiubah()]),
                FileUpload::make('berkas')
                    ->label('Foto Baru')
                    ->helperText('JPG, PNG, atau WebP, paling besar 10 MB per foto. Foto dikecilkan otomatis. Boleh memilih beberapa foto sekaligus.')
                    ->multiple()
                    ->image()
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(10240)
                    ->storeFiles(false)
                    ->visible(fn (): bool => $this->dapatDiubah()),
                TextInput::make('keterangan')->label('Keterangan')->helperText('Tidak wajib. Dipakai untuk semua foto yang diunggah sekarang.')->maxLength(150)->visible(fn (): bool => $this->dapatDiubah()),
                Actions::make([
                    Action::make('unggah')->label('Unggah Foto')->icon('lucide-upload')->submit('unggah')->visible(fn (): bool => $this->dapatDiubah()),
                ])->alignEnd(),
                View::make('filament.rapor.galeri-foto')->viewData(fn (): array => $this->galeri()),
            ]);
    }

    /**
     * Data tampilan galeri: foto kelas dan semester terpilih beserta pemakaiannya.
     *
     * @return array{foto: list<array<string, mixed>>, dapatDiubah: bool, pilihan: bool}
     */
    public function galeri(): array
    {
        $pilihan = $this->terpilih();

        if ($pilihan === null) {
            return ['foto' => [], 'dapatDiubah' => false, 'pilihan' => false];
        }

        $foto = FotoKegiatanModel::query()->with('dipakai:id,foto_kegiatan_id,rapor_id')->where('kelas_id', $pilihan[0]->id)->where('semester_id', $pilihan[1]->id)->orderByDesc('id')->get()
            ->map(fn (FotoKegiatanModel $f): array => [
                'id' => $f->id,
                'url' => route('berkas', ['jenis' => 'foto-kegiatan', 'id' => $f->id]),
                'keterangan' => $f->keterangan,
                'dipakai' => $f->dipakai->pluck('rapor_id')->unique()->count(),
            ])->all();

        return ['foto' => $foto, 'dapatDiubah' => $this->dapatDiubah(), 'pilihan' => true];
    }

    /**
     * Susunan halaman: satu form, tombol Unggah Foto ada di atas galeri.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('unggah'),
        ]);
    }

    /**
     * Menyimpan setiap foto terpilih lewat UnggahFotoKegiatan.
     */
    public function unggah(): void
    {
        $pilihan = $this->terpilih();
        $isi = $this->form->getState();
        $berkas = array_values(array_filter((array) ($isi['berkas'] ?? []), fn (mixed $f): bool => $f instanceof UploadedFile));

        if ($pilihan === null || $berkas === []) {
            Notifikasi::peringatan('Pilih foto yang akan diunggah.')->send();

            return;
        }

        try {
            foreach ($berkas as $satu) {
                JalankanAksi::coba(fn () => app(UnggahFotoKegiatan::class)->handle(JalankanAksi::pelaku(), $pilihan[0], $pilihan[1], $satu, $isi['keterangan'] ?? null));
            }
        } catch (Halt) {
            return;
        }

        $this->form->fill(['kelas_id' => $pilihan[0]->id, 'semester_id' => $pilihan[1]->id, 'berkas' => [], 'keterangan' => null]);
        Notification::make()->success()->title(count($berkas).' foto diunggah.')->send();
    }

    /**
     * Jendela konfirmasi untuk tombol Hapus di galeri.
     */
    public function hapusFotoAction(): Action
    {
        return Action::make('hapusFoto')
            ->requiresConfirmation()
            ->color('danger')
            ->modalHeading('Hapus foto ini dari galeri?')
            ->modalSubmitActionLabel('Hapus')
            ->action(fn (array $arguments) => $this->hapus((int) ($arguments['id'] ?? 0)));
    }

    /**
     * Menghapus satu foto lewat HapusFotoKegiatan.
     */
    public function hapus(int $id): void
    {
        $foto = FotoKegiatanModel::query()->find($id);

        if ($foto === null) {
            return;
        }

        try {
            JalankanAksi::coba(fn () => app(HapusFotoKegiatan::class)->handle(JalankanAksi::pelaku(), $foto));
        } catch (Halt) {
            return;
        }

        Notification::make()->success()->title('Foto dihapus.')->send();
    }
}
