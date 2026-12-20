<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuLaporanKeuangan;
use App\Filament\Forms\DatePicker;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\LaporanTabungan as Laporan;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use Throwable;

/**
 * Halaman Laporan Tabungan (alur 7, Laporan; spec 5.2): rekap mutasi tabungan dalam satu periode dan saldo per kelas
 * pada akhir periode. Hanya melihat; hitungannya ada di App\Support\Keuangan\LaporanTabungan.
 *
 * @property-read Schema $form
 */
class LaporanTabungan extends Page
{
    use DenganAksiDiKartu;

    protected static ?string $cluster = MenuLaporanKeuangan::class;

    protected static ?string $title = 'Laporan Tabungan';

    protected static ?string $navigationLabel = 'Laporan Tabungan';

    protected static ?string $slug = 'laporan-tabungan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-hand-coins';

    protected static ?int $navigationSort = 3;

    /**
     * Pilihan periode: `dari` dan `sampai` berbentuk `Y-m-d`.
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
        $alamat = fn (string $format): string => route('laporan-keuangan.unduh', ['jenis' => 'tabungan', 'format' => $format] + ['dari' => $this->laporan()['dari']->toDateString(), 'sampai' => $this->laporan()['sampai']->toDateString()]);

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
     * Mengisi periode awal bulan ini sampai hari ini.
     */
    public function mount(): void
    {
        $this->form->fill(['dari' => today()->startOfMonth()->toDateString(), 'sampai' => today()->toDateString()]);
    }

    /**
     * Pilihan periode.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                DatePicker::make('dari')->label('Dari')->native(false)->displayFormat('d/m/Y')->maxDate(today())->required()->live(),
                DatePicker::make('sampai')->label('Sampai')->native(false)->displayFormat('d/m/Y')->maxDate(today())->required()->tidakSebelum('dari')->live(),
            ]);
    }

    /**
     * Isi halaman: pilihan periode, lalu laporannya.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.keuangan.laporan-tabungan')->viewData(fn (): array => ['laporan' => $this->laporan()]),
        ]);
    }

    /**
     * Menyusun laporan untuk periode yang dipilih. Tanggal yang tidak sah, atau periode yang terbalik, kembali ke
     * awal bulan ini sampai hari ini.
     *
     * @return array<string, mixed>
     */
    public function laporan(): array
    {
        $dari = $this->tanggal($this->data['dari'] ?? null) ?? today()->startOfMonth();
        $sampai = $this->tanggal($this->data['sampai'] ?? null) ?? today();

        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [today()->startOfMonth(), today()];
        }

        return (new Laporan)->handle($dari, $sampai);
    }

    /**
     * Tanggal dari isian, atau kosong jika tidak dapat dibaca.
     */
    private function tanggal(mixed $nilai): ?Carbon
    {
        if (blank($nilai)) {
            return null;
        }

        try {
            return Carbon::parse((string) $nilai)->startOfDay();
        } catch (Throwable) {
            return null;
        }
    }
}
