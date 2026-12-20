<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuLaporanKeuangan;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Models\Keuangan\AkunKas;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\LaporanKas as Laporan;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Laporan Kas (alur 7, Laporan; spec 5.2): laporan bulanan satu akun atau semua akun. Hanya melihat; semua
 * hitungan ada di App\Support\Keuangan\LaporanKas.
 *
 * @property-read Schema $form
 */
class LaporanKas extends Page
{
    use DenganAksiDiKartu;

    protected static ?string $cluster = MenuLaporanKeuangan::class;

    protected static ?string $title = 'Laporan Kas';

    protected static ?string $navigationLabel = 'Laporan Kas';

    protected static ?string $slug = 'laporan-kas';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-landmark';

    protected static ?int $navigationSort = 2;

    /**
     * Pilihan laporan: `bulan` berbentuk `Y-m`, dan `akun` berisi id akun kas atau kosong untuk semua akun.
     *
     * @var array<string, mixed>
     */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `laporan_keuangan.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('laporan_keuangan.lihat');
    }

    /**
     * Tombol unduh Excel dan PDF untuk pilihan yang sedang tampil (spec 5.3). Berkas dibuka di tab baru.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $alamat = fn (string $format): string => route('laporan-keuangan.unduh', ['jenis' => 'kas', 'format' => $format] + array_filter(['bulan' => $this->data['bulan'] ?? null, 'akun' => $this->data['akun'] ?? null], fn (mixed $n): bool => filled($n)));

        return [
            Action::make('unduhExcel')->label('Excel')->icon('lucide-file-spreadsheet')->color('gray')->url(fn (): string => $alamat('xlsx'), shouldOpenInNewTab: true),
            Action::make('unduhPdf')->label('PDF')->icon('lucide-file-text')->color('gray')->url(fn (): string => $alamat('pdf'), shouldOpenInNewTab: true),
        ];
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
     * Mengisi bulan ini dan semua akun.
     */
    public function mount(): void
    {
        $this->form->fill(['bulan' => today()->format('Y-m'), 'akun' => '']);
    }

    /**
     * Pilihan laporan: bulan dan akun kas.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                Select::make('bulan')
                    ->label('Bulan')
                    ->options(fn (): array => (new Laporan)->pilihanBulan())
                    ->required()
                    ->selectablePlaceholder(false)
                    ->live(),
                Select::make('akun')
                    ->label('Akun Kas')
                    ->options(fn (): array => ['' => 'Semua akun'] + AkunKas::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->selectablePlaceholder(false)
                    ->live(),
            ]);
    }

    /**
     * Isi halaman: pilihan laporan, lalu laporannya.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.keuangan.laporan-kas')->viewData(fn (): array => ['laporan' => $this->laporan()]),
        ]);
    }

    /**
     * Menyusun laporan untuk bulan dan akun yang dipilih. Pilihan yang tidak sah kembali ke bulan ini dan semua akun.
     *
     * @return array<string, mixed>
     */
    public function laporan(): array
    {
        $bulan = (string) ($this->data['bulan'] ?? '');
        $tanggal = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1 ? Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay() : today();
        $akun = blank($this->data['akun'] ?? null) ? null : AkunKas::query()->find($this->data['akun']);

        return (new Laporan)->handle($tanggal, $akun);
    }
}
