<?php

namespace App\Filament\Pages\Absensi;

use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Sistem\Akun;
use App\Support\Absensi\BentukRekapAbsensi;
use App\Support\Absensi\RekapAbsensi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Rekap Absensi (alur 8, Rekap absensi; spec 6.2): jumlah Hadir, Sakit, Izin, Alpa, dan Belum diisi setiap murid
 * di satu kelas, per bulan atau per semester, dengan unduhan Excel dan PDF. Hitungannya ada di
 * App\Support\Absensi\RekapAbsensi, dan bentuk tabelnya di BentukRekapAbsensi.
 *
 * @property-read Schema $form
 */
class RekapAbsensiKelas extends Page
{
    use DenganAksiDiKartu;

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $title = 'Rekap Absensi';

    protected static ?string $navigationLabel = 'Rekap Absensi';

    protected static ?string $slug = 'rekap-absensi';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-chart-no-axes-column';

    protected static ?int $navigationSort = 4;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `absensi.lihat`, `absensi.koreksi`, atau `absensi.catat_kelas` (kelas yang diampu).
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && RekapAbsensi::kelasUntuk($akun) !== null;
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
     * Tombol unduh Excel dan PDF untuk pilihan yang sedang tampil. Berkas dibuka di tab baru.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $alamat = fn (string $format): string => route('rekap-absensi.unduh', ['format' => $format] + array_filter([
            'kelas' => $this->data['kelas_id'] ?? null,
            'periode' => ($this->data['jenis'] ?? 'bulan') === 'semester' ? 'semester-'.($this->data['semester'] ?? '') : ($this->data['bulan'] ?? null),
        ], fn (mixed $n): bool => filled($n)));

        return [
            Action::make('unduhExcel')->label('Excel')->icon('lucide-file-spreadsheet')->color('gray')->visible(fn (): bool => $this->kelasDipilih() !== null)->url(fn (): string => $alamat('xlsx'), shouldOpenInNewTab: true),
            Action::make('unduhPdf')->label('PDF')->icon('lucide-file-text')->color('gray')->visible(fn (): bool => $this->kelasDipilih() !== null)->url(fn (): string => $alamat('pdf'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Mengisi bulan ini, dan kelasnya jika akun hanya punya satu pilihan.
     */
    public function mount(): void
    {
        $kelas = $this->pilihanKelas();

        $this->form->fill([
            'kelas_id' => count($kelas) === 1 ? array_key_first($kelas) : null,
            'jenis' => 'bulan',
            'bulan' => today()->format('Y-m'),
            'semester' => app(RekapAbsensi::class)->semesterBerjalan()?->id,
        ]);
    }

    /**
     * Kelas yang boleh dilihat akun.
     *
     * @return array<int, string>
     */
    private function pilihanKelas(): array
    {
        $akun = Auth::user();
        $kelas = $akun instanceof Akun ? RekapAbsensi::kelasUntuk($akun) : null;

        return $kelas === null ? [] : $kelas->with('tahunAjaran')->orderBy('nama')->get()
            ->mapWithKeys(fn (Kelas $k): array => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"])->all();
    }

    /**
     * Pilihan rekap: kelas, bulan atau semester.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'sm' => 3])
            ->components([
                Select::make('kelas_id')->label('Kelas')->options(fn (): array => $this->pilihanKelas())->required()->live(),
                Select::make('jenis')->label('Periode')->options(['bulan' => 'Per bulan', 'semester' => 'Per semester'])->selectablePlaceholder(false)->live(),
                Select::make('bulan')
                    ->label('Bulan')
                    ->options(fn (): array => $this->pilihanBulan())
                    ->selectablePlaceholder(false)
                    ->visible(fn (Get $get): bool => $get('jenis') !== 'semester')
                    ->live(),
                Select::make('semester')
                    ->label('Semester')
                    ->options(fn (): array => Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get()->mapWithKeys(fn (Semester $s): array => [$s->id => 'Semester '.$s->jenis->label().' '.$s->tahunAjaran->nama])->all())
                    ->selectablePlaceholder(false)
                    ->visible(fn (Get $get): bool => $get('jenis') === 'semester')
                    ->live(),
            ]);
    }

    /**
     * Bulan yang dapat dipilih: dari awal tahun ajaran kelas terpilih sampai bulan ini, terbaru dulu.
     *
     * @return array<string, string>
     */
    private function pilihanBulan(): array
    {
        $kelas = $this->kelasDipilih();
        $awal = ($kelas?->tahunAjaran->tanggal_mulai ?? today()->subMonths(11))->copy()->startOfMonth();
        $hasil = [];

        for ($b = today()->startOfMonth(); $b->gte($awal) && count($hasil) < 36; $b = $b->copy()->subMonth()) {
            $hasil[$b->format('Y-m')] = $b->locale('id')->translatedFormat('F Y');
        }

        return $hasil;
    }

    /**
     * Kelas yang dipilih, hanya jika boleh dilihat akun.
     */
    private function kelasDipilih(): ?Kelas
    {
        $id = (int) ($this->data['kelas_id'] ?? 0);

        return $id === 0 || ! array_key_exists($id, $this->pilihanKelas()) ? null : Kelas::query()->with('tahunAjaran')->find($id);
    }

    /**
     * Isi halaman: pilihan, lalu tabel rekap.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.absensi.rekap-absensi')->viewData(fn (): array => ['laporan' => $this->laporan()]),
        ]);
    }

    /**
     * Menyusun rekap untuk pilihan saat ini, atau null jika kelas atau periodenya belum sah.
     *
     * @return array<string, mixed>|null
     */
    public function laporan(): ?array
    {
        $kelas = $this->kelasDipilih();

        if ($kelas === null) {
            return null;
        }

        if (($this->data['jenis'] ?? 'bulan') === 'semester') {
            $semester = Semester::query()->find($this->data['semester'] ?? 0);

            return $semester === null ? null : app(BentukRekapAbsensi::class)->susun($kelas, $semester);
        }

        $bulan = (string) ($this->data['bulan'] ?? '');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $bulan) === 1
            ? app(BentukRekapAbsensi::class)->susun($kelas, Carbon::createFromFormat('Y-m-d', $bulan.'-01')->startOfDay())
            : null;
    }
}
