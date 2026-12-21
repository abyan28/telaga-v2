<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuLaporanKeuangan;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\PilihanPeriodeLaporan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\LaporanTabungan as Laporan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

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

    protected static string|BackedEnum|null $navigationIcon = 'lucide-vault';

    protected static ?int $navigationSort = 3;

    /**
     * Pilihan periode: `periode` dan `nilai` (PeriodeLaporan).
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
        $alamat = fn (string $format): string => route('laporan-keuangan.unduh', ['jenis' => 'tabungan', 'format' => $format] + PilihanPeriodeLaporan::periode($this->data)->parameter());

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
     * Mengisi periode bulan ini.
     */
    public function mount(): void
    {
        $this->form->fill(PilihanPeriodeLaporan::bawaan());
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
                ...PilihanPeriodeLaporan::isian(),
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
     * Menyusun laporan untuk periode yang dipilih. Pilihan yang tidak sah kembali ke bulan ini.
     *
     * @return array<string, mixed>
     */
    public function laporan(): array
    {
        $periode = PilihanPeriodeLaporan::periode($this->data);

        return [...(new Laporan)->handle($periode->dari, $periode->sampai), 'periode' => $periode];
    }
}
