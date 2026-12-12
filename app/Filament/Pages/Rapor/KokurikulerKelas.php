<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\SalinKokurikulerKelas;
use App\Actions\Rapor\SimpanKokurikulerKelas;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\PilihanKelasRapor;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Rapor\KokurikulerKelas as KokurikulerKelasModel;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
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
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use UnitEnum;

/**
 * Halaman Kokurikuler Kelas (alur 9, Penyusunan; spec 7.3): uraian kegiatan kokurikuler satu kelas pada satu semester,
 * yang tampil di rapor semua murid kelas itu. Uraian dapat disalin dari kelas atau semester lain.
 *
 * @property-read Schema $form
 */
class KokurikulerKelas extends Page
{
    use PilihanKelasRapor;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Kokurikuler Kelas';

    protected static ?string $navigationLabel = 'Kokurikuler Kelas';

    protected static ?string $slug = 'kokurikuler-kelas';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-trees';

    protected static ?int $navigationSort = 4;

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
     * Mengisi pilihan awal, beserta uraian yang sudah tersimpan.
     */
    public function mount(): void
    {
        $this->form->fill($this->pilihanAwal());
        $this->muatUraian();
    }

    /**
     * Mengisi kolom uraian dari yang tersimpan untuk kelas dan semester terpilih.
     */
    public function muatUraian(): void
    {
        $pilihan = $this->terpilih();
        $this->data['uraian'] = $pilihan === null ? null : KokurikulerKelasModel::query()->where('kelas_id', $pilihan[0]->id)->where('semester_id', $pilihan[1]->id)->value('uraian');
        $this->form->fill($this->data);
    }

    /**
     * Apakah akun boleh mengubah uraian kelas terpilih.
     */
    public function dapatDiubah(): bool
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        return $pilihan !== null && $akun instanceof Akun && AturanRapor::mengampu($akun, $pilihan[0]) && ! $pilihan[0]->tahunAjaran->terkunci();
    }

    /**
     * Isian halaman: kelas, semester, dan uraian.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->isianKelasSemester(fn (Get $get, Set $set) => $this->muatUraian()),
                View::make('filament.rapor.keadaan-ubah')->viewData(fn (): array => ['pilihan' => $this->terpilih() !== null, 'dapatDiubah' => $this->dapatDiubah()]),
                Textarea::make('uraian')
                    ->label('Uraian Kegiatan Kokurikuler')
                    ->helperText('Tampil di rapor semua murid kelas ini pada semester terpilih.')
                    ->rows(10)
                    ->maxLength(10000)
                    ->extraInputAttributes(ValidasiPeramban::atribut())
                    ->visible(fn (): bool => $this->terpilih() !== null)
                    ->disabled(fn (): bool => ! $this->dapatDiubah()),
            ]);
    }

    /**
     * Susunan halaman: form dengan tombol Simpan Uraian, dan Salin dari Kelas Lain di kepala halaman.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan Uraian')->icon('lucide-save')->submit('simpan')->visible(fn (): bool => $this->dapatDiubah()),
                        $this->aksiSalin(),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Tombol untuk menyalin uraian dari kelas atau semester lain.
     */
    public function aksiSalin(): Action
    {
        return Action::make('salin')
            ->label('Salin dari Kelas Lain')
            ->icon('lucide-copy')
            ->color('gray')
            ->visible(fn (): bool => $this->dapatDiubah())
            ->modalHeading('Salin Uraian Kokurikuler')
            ->modalDescription('Uraian yang sudah ada di kelas ini akan diganti.')
            ->schema([
                Select::make('sumber_id')
                    ->label('Salin dari')
                    ->options(fn (): array => $this->pilihanSumber())
                    ->required()
                    ->native(false),
            ])
            ->action(function (array $data): void {
                $pilihan = $this->terpilih();
                $sumber = KokurikulerKelasModel::query()->find((int) $data['sumber_id']);

                if ($pilihan === null || $sumber === null) {
                    return;
                }

                JalankanAksi::coba(fn () => app(SalinKokurikulerKelas::class)->handle(JalankanAksi::pelaku(), $sumber, $pilihan[0], $pilihan[1]));
                $this->muatUraian();
                Notification::make()->success()->title('Uraian disalin.')->send();
            });
    }

    /**
     * Uraian kelas lain yang boleh dibaca akun, selain milik kelas dan semester terpilih.
     *
     * @return array<int, string>
     */
    private function pilihanSumber(): array
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        if ($pilihan === null || ! $akun instanceof Akun) {
            return [];
        }

        return KokurikulerKelasModel::query()->with(['kelas.tahunAjaran', 'semester'])->orderByDesc('id')->get()
            ->filter(fn (KokurikulerKelasModel $k): bool => ! ($k->kelas_id === $pilihan[0]->id && $k->semester_id === $pilihan[1]->id) && AturanRapor::bolehMelihat($akun, $k->kelas))
            ->mapWithKeys(fn (KokurikulerKelasModel $k): array => [$k->id => "{$k->kelas->nama} ({$k->kelas->tahunAjaran->nama}) · {$k->semester->jenis->label()} · ".Str::limit($k->uraian, 50)])->all();
    }

    /**
     * Menyimpan lewat SimpanKokurikulerKelas.
     */
    public function simpan(): void
    {
        $pilihan = $this->terpilih();
        $isi = $this->form->getState();

        if ($pilihan === null) {
            return;
        }

        try {
            JalankanAksi::coba(fn () => app(SimpanKokurikulerKelas::class)->handle(JalankanAksi::pelaku(), $pilihan[0], $pilihan[1], (string) ($isi['uraian'] ?? '')));
        } catch (Halt) {
            return;
        }

        Notification::make()->success()->title('Uraian kokurikuler disimpan.')->send();
    }
}
