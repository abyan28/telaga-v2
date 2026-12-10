<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuLaporanKeuangan;
use App\Filament\Pages\Beranda\Beranda;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\RekapKeringanan as Rekap;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Rekap Keringanan (spec 11.14): potongan keringanan per bulan dalam satu tahun, per kategori dan keringanan
 * tagihan. Hanya melihat; hitungannya di App\Support\Keuangan\RekapKeringanan.
 *
 * @property-read Schema $form
 */
class RekapKeringanan extends Page
{
    protected static ?string $cluster = MenuLaporanKeuangan::class;

    protected static ?string $title = 'Rekap Keringanan';

    protected static ?string $navigationLabel = 'Rekap Keringanan';

    protected static ?string $slug = 'rekap-keringanan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-badge-percent';

    protected static ?int $navigationSort = 4;

    /**
     * Pilihan rekap: `tahun`.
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
     * Rute lengkap dengan Beranda di awal.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs();
    }

    /**
     * Mengisi tahun ini.
     */
    public function mount(): void
    {
        $this->form->fill(['tahun' => (string) today()->year]);
    }

    /**
     * Pilihan tahun.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'sm' => 2])
            ->components([
                Select::make('tahun')
                    ->label('Tahun')
                    ->options(fn (): array => (new Rekap)->pilihanTahun())
                    ->required()
                    ->selectablePlaceholder(false)
                    ->live(),
            ]);
    }

    /**
     * Isi halaman: pilihan tahun, lalu rekapnya.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.keuangan.rekap-keringanan')->viewData(fn (): array => ['rekap' => $this->rekap()]),
        ]);
    }

    /**
     * Rekap tahun yang dipilih. Pilihan yang tidak sah kembali ke tahun ini.
     *
     * @return array<string, mixed>
     */
    public function rekap(): array
    {
        $tahun = (string) ($this->data['tahun'] ?? '');

        return (new Rekap)->handle(preg_match('/^\d{4}$/', $tahun) === 1 ? (int) $tahun : (int) today()->year);
    }
}
