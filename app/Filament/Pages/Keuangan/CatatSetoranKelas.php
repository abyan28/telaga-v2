<?php

namespace App\Filament\Pages\Keuangan;

use App\Actions\Keuangan\SimpanSetoranKelas;
use App\Filament\Clusters\MenuTabungan;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Keuangan\SetoranTabungan\SetoranTabunganResource;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Akun;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Catat Setoran Kelas untuk wali kelas (alur 7, Setoran tabungan cara 1; spec 3.7): pilih kelas yang diampu
 * hari ini, tanggal, lalu nominal setiap anak. Dibuka dari ponsel, jadi isiannya satu kolom. Aturannya ada di
 * App\Actions\Keuangan\SimpanSetoranKelas.
 *
 * @property-read Schema $form
 */
class CatatSetoranKelas extends Page
{
    protected static ?string $cluster = MenuTabungan::class;

    protected static ?string $title = 'Catat Setoran Kelas';

    protected static ?string $navigationLabel = 'Catat Setoran Kelas';

    protected static ?string $slug = 'setoran-kelas';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-notebook-pen';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `tabungan.setor_kelas`. Kelas yang dapat dipilih dibatasi penugasan wali kelas.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('tabungan.setor_kelas');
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
     * Mengisi tanggal hari ini, dan kelasnya jika akun hanya mengampu satu kelas.
     */
    public function mount(): void
    {
        $kelas = $this->pilihanKelas();
        $satu = count($kelas) === 1 ? (int) array_key_first($kelas) : null;

        $this->form->fill([
            'kelas_id' => $satu,
            'tanggal' => today()->toDateString(),
            'rincian' => $satu === null ? [] : self::barisMurid($satu, today()),
        ]);
    }

    /**
     * Kelas yang hari ini diampu akun sebagai wali kelas.
     *
     * @return array<int, string>
     */
    private function pilihanKelas(): array
    {
        $akun = Auth::user();

        return $akun instanceof Akun ? Kelas::query()->diampuOleh($akun, hanyaWaliKelas: true)->orderBy('nama')->pluck('nama', 'id')->all() : [];
    }

    /**
     * Isian halaman: kelas, lalu tanggal dan nominal per anak.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('kelas_id')
                    ->label('Kelas')
                    ->options(fn (): array => $this->pilihanKelas())
                    ->required()
                    ->live()
                    ->helperText(fn (): ?string => $this->pilihanKelas() === [] ? 'Anda tidak sedang menjadi wali kelas, jadi belum dapat mencatat setoran kelas.' : null)
                    ->afterStateUpdated(fn (mixed $state, Get $get, Set $set) => $set('rincian', blank($state) ? [] : self::barisMurid((int) $state, Carbon::parse($get('tanggal') ?: today())))),
                ...self::isianRincian(),
            ]);
    }

    /**
     * Isian tanggal dan daftar anak dengan nominal. Dipakai juga jendela Ubah di halaman Setoran.
     *
     * @return array<int, mixed>
     */
    public static function isianRincian(): array
    {
        return [
            DatePicker::make('tanggal')
                ->label('Tanggal')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->maxDate(today())
                ->required(),
            Repeater::make('rincian')
                ->label('Nominal per Anak')
                ->helperText('Kosongkan nominal anak yang tidak menyetor.')
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->table([
                    TableColumn::make('Nama Murid'),
                    TableColumn::make('Nominal'),
                ])
                ->schema([
                    Hidden::make('murid_id'),
                    TextInput::make('nama')->hiddenLabel()->disabled()->dehydrated(false),
                    TextInput::make('nominal')->hiddenLabel()->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(1)->inputMode('numeric'),
                ]),
        ];
    }

    /**
     * Baris anak yang ditempatkan di kelas pada tanggal itu, urut nama, dengan nominal yang sudah ada.
     *
     * @param  array<int, int>  $nominal  id murid ke nominal
     * @return list<array{murid_id: int, nama: string, nominal: int|null}>
     */
    public static function barisMurid(?int $idKelas, CarbonInterface $tanggal, array $nominal = []): array
    {
        if ($idKelas === null) {
            return [];
        }

        return Murid::query()
            ->whereHas('penempatan', fn ($p) => $p->where('kelas_id', $idKelas)->berlakuPada($tanggal))
            ->orderBy('nama_lengkap')
            ->get()
            ->map(fn (Murid $murid): array => ['murid_id' => $murid->id, 'nama' => $murid->nama_lengkap, 'nominal' => $nominal[$murid->id] ?? null])
            ->values()
            ->all();
    }

    /**
     * Susunan halaman: satu form dengan tombol Simpan Setoran.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('simpan')
                ->footer([
                    Actions::make([
                        Action::make('simpan')->label('Simpan Setoran')->icon('lucide-save')->submit('simpan'),
                    ])->alignEnd(),
                ]),
        ]);
    }

    /**
     * Menyimpan lewat SimpanSetoranKelas, lalu kembali ke daftar setoran.
     */
    public function simpan(): void
    {
        $isi = $this->form->getState();

        try {
            $setoran = JalankanAksi::coba(fn () => app(SimpanSetoranKelas::class)->handle(JalankanAksi::pelaku(), $isi));
        } catch (Halt) {
            return;
        }

        Notification::make()->success()->title('Setoran dicatat.')->body("{$setoran->rincian()->count()} anak. Saldo bertambah setelah Bendahara memposting.")->send();
        $this->redirect(SetoranTabunganResource::getUrl('index'));
    }
}
