<?php

namespace App\Filament\Pages\Absensi;

use App\Filament\Clusters\MenuAbsensiPegawai;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganKalenderBulan;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Sistem\Akun;
use App\Support\Absensi\BentukRekapPegawai;
use App\Support\Kalender\KalenderPegawai;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Illuminate\Contracts\View\View as TampilanBlade;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Rekap Bulanan (alur 10, Rekap): jumlah per pegawai untuk satu bulan, dengan unduhan Excel dan PDF.
 *
 * @property-read Schema $form
 */
class RekapPegawaiBulanan extends Page
{
    use DenganAksiDiKartu;
    use DenganKalenderBulan;

    protected static ?string $cluster = MenuAbsensiPegawai::class;

    protected static ?string $title = 'Rekap Bulanan';

    protected static ?string $navigationLabel = 'Rekap Bulanan';

    protected static ?string $slug = 'rekap';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-chart-no-axes-column';

    protected static ?int $navigationSort = 2;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /** Bulan yang dilihat di jendela Kalender pegawai, "Y-m". Awalnya bulan rekap yang dipilih. */
    public string $bulanRincian = '';

    /**
     * Hanya kalender di jendela rincian yang dapat digeser.
     *
     * @return list<string>
     */
    protected function propertiBulanKalender(): array
    {
        return ['bulanRincian'];
    }

    /**
     * Bulan paling akhir yang dapat dibuka adalah bulan ini.
     *
     * @return array{0: string|null, 1: string|null}
     */
    protected function batasBulanKalender(string $properti): array
    {
        return [null, today()->format('Y-m')];
    }

    /**
     * Terbuka untuk pemegang `absensi_pegawai.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('absensi_pegawai.lihat');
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
     * Mengisi bulan ini.
     */
    public function mount(): void
    {
        $this->form->fill(['bulan' => today()->format('Y-m')]);
    }

    /**
     * Bulan yang dapat dipilih: dari catatan pertama sampai bulan ini, terbaru dulu.
     *
     * @return array<string, string>
     */
    public static function pilihanBulan(?int $akunId = null): array
    {
        $pertama = AbsensiPegawai::query()->when($akunId !== null, fn (Builder $q) => $q->where('akun_id', $akunId))->min('tanggal');
        $awal = ($pertama === null ? today() : Carbon::parse($pertama)->min(today()))->copy()->startOfMonth();
        $hasil = [];

        for ($b = today()->startOfMonth(); $b->gte($awal) && count($hasil) < 36; $b = $b->copy()->subMonth()) {
            $hasil[$b->format('Y-m')] = $b->locale('id')->translatedFormat('F Y');
        }

        return $hasil;
    }

    /**
     * Pilihan bulan.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(['default' => 1, 'sm' => 3])->components([
            Select::make('bulan')->label('Bulan')->options(fn (): array => self::pilihanBulan())->selectablePlaceholder(false)->live(),
        ]);
    }

    /**
     * Bulan yang dipilih.
     */
    private function bulan(): string
    {
        $nilai = (string) ($this->data['bulan'] ?? '');

        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $nilai) === 1 ? $nilai : today()->format('Y-m');
    }

    /**
     * Tombol unduh Excel dan PDF.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        $alamat = fn (string $format): string => route('rekap-absensi-pegawai.unduh', ['format' => $format, 'bulan' => $this->bulan()]);

        return [
            Action::make('unduhExcel')->label('Excel')->icon('lucide-file-spreadsheet')->color('gray')->url(fn (): string => $alamat('xlsx'), shouldOpenInNewTab: true),
            Action::make('unduhPdf')->label('PDF')->icon('lucide-file-text')->color('gray')->url(fn (): string => $alamat('pdf'), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Jendela Kalender per pegawai (Task 14.19): rincian satu bulan pegawai itu, memakai kalender yang sama dengan Absen
     * Saya. Hanya untuk pemegang `absensi_pegawai.lihat` (izin halaman ini), dan hanya akun yang pernah menjadi pegawai
     * wajib absen. Dibuka dari tombol Kalender di baris rekap.
     */
    public function kalenderPegawaiAction(): Action
    {
        return Action::make('kalenderPegawai')
            ->label('Kalender')
            ->icon('lucide-calendar-days')
            ->modalHeading(fn (array $arguments): string => 'Kalender '.$this->pegawaiRincian($arguments)->nama)
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->mountUsing(function (array $arguments): void {
                $this->pegawaiRincian($arguments);
                $this->bulanRincian = $this->bulan();
            })
            ->modalContent(fn (array $arguments): TampilanBlade => view('filament.absensi.kalender-pegawai', $this->dataRincian($arguments)));
    }

    /**
     * Pegawai pada argumen aksi: akun wajib absen atau yang punya catatan absensi. Lainnya 404.
     *
     * @param  array<string, mixed>  $arguments
     */
    private function pegawaiRincian(array $arguments): Akun
    {
        abort_unless(Gate::allows('absensi_pegawai.lihat'), 403);

        return Akun::query()
            ->whereKey((int) ($arguments['pegawai'] ?? 0))
            ->where(fn (Builder $q) => $q->where('wajib_absen', true)->orWhereIn('akun.id', AbsensiPegawai::query()->select('akun_id')))
            ->firstOrFail();
    }

    /**
     * Data kalender satu pegawai untuk jendela rincian.
     *
     * @param  array<string, mixed>  $arguments
     * @return array<string, mixed>
     */
    private function dataRincian(array $arguments): array
    {
        $bulan = $this->awalBulanKalender('bulanRincian');
        $kalender = app(KalenderPegawai::class)->susun($this->pegawaiRincian($arguments), $bulan);

        return ['bulan' => $bulan, 'maks' => today()->format('Y-m'), 'sel' => $kalender['sel'], 'ket' => $kalender['ket'], 'jenis' => $kalender['jenis']];
    }

    /**
     * Isi halaman: pilihan bulan, lalu tabel rekap.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.absensi.rekap-pegawai')->viewData(fn (): array => app(BentukRekapPegawai::class)->susunDenganId(Carbon::parse($this->bulan().'-01'))),
        ]);
    }
}
