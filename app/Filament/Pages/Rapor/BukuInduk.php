<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\MintaBukuInduk;
use App\Enums\Sistem\Izin;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Rapor\BerkasBukuInduk;
use App\Support\Rapor\SusunBukuInduk;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Buku Induk (alur 9, Buku induk; spec 7.9): pilih tahun ajaran dan cara cetak, buat di antrean, lalu unduh.
 * Aturannya ada di MintaBukuInduk.
 *
 * @property-read Schema $form
 */
class BukuInduk extends Page
{
    use DenganAksiDiKartu;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Buku Induk';

    protected static ?string $navigationLabel = 'Buku Induk';

    protected static ?string $slug = 'buku-induk';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-book-marked';

    protected static ?int $navigationSort = 12;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `rapor.buku_induk`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->punyaIzin(Izin::RaporBukuInduk);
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
     * Mengisi pilihan awal: tahun ajaran terbaru yang sudah punya murid, cetak satu sisi.
     */
    public function mount(): void
    {
        $tahun = TahunAjaran::query()->orderByDesc('tanggal_mulai')->get()
            ->first(fn (TahunAjaran $satu): bool => SusunBukuInduk::daftarMurid($satu) !== []);

        $this->form->fill(['tahun_ajaran_id' => $tahun?->id, 'sisi' => 'satu']);
    }

    /**
     * Pilihan tahun ajaran dan cara cetak.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                Select::make('tahun_ajaran_id')
                    ->label('Tahun Ajaran')
                    ->options(fn (): array => TahunAjaran::query()->orderByDesc('tanggal_mulai')->pluck('nama', 'id')->all())
                    ->live(),
                Radio::make('sisi')
                    ->label('Cara Cetak')
                    ->options(['satu' => 'Satu sisi', 'bolak_balik' => 'Bolak-balik'])
                    ->descriptions(['bolak_balik' => 'Setiap anak mulai di halaman depan; diberi halaman kosong bila perlu.'])
                    ->inline(false),
            ]),
        ]);
    }

    /**
     * Susunan halaman: pilihan, lalu keadaan berkas.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Buku Induk')->icon('lucide-book-marked')->afterHeader([AksiKartu::bilah()])->schema([EmbeddedSchema::make('form')]),
            View::make('filament.rapor.buku-induk')->viewData(fn (): array => $this->ringkasan()),
        ]);
    }

    /**
     * Tahun terpilih, jumlah muridnya, dan keadaan berkasnya.
     *
     * @return array{tahun: TahunAjaran|null, jumlah: int, keadaan: array<string, mixed>|null, berjalan: bool}
     */
    public function ringkasan(): array
    {
        $tahun = $this->tahun();

        return [
            'tahun' => $tahun,
            'jumlah' => $tahun === null ? 0 : count(SusunBukuInduk::daftarMurid($tahun)),
            'keadaan' => $tahun === null ? null : app(BerkasBukuInduk::class)->baca((string) $tahun->id),
            'berjalan' => $tahun !== null && app(BerkasBukuInduk::class)->berjalan((string) $tahun->id),
        ];
    }

    /**
     * Aksi buat dan unduh.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buat')
                ->label(fn (): string => $this->ringkasan()['keadaan'] === null ? 'Buat Buku Induk' : 'Buat Ulang')
                ->icon('lucide-printer')
                ->visible(fn (): bool => $this->ringkasan()['jumlah'] > 0 && ! $this->ringkasan()['berjalan'])
                ->action(function (): void {
                    $tahun = $this->tahun();
                    assert($tahun !== null);

                    JalankanAksi::coba(fn () => app(MintaBukuInduk::class)->handle(JalankanAksi::pelaku(), $tahun, ($this->data['sisi'] ?? 'satu') === 'bolak_balik'));
                    Notification::make()->success()->title('Buku induk sedang dibuat. Tombol Unduh muncul setelah siap.')->send();
                }),
            Action::make('unduh')
                ->label('Unduh Buku Induk')
                ->icon('lucide-file-down')
                ->visible(fn (): bool => ($this->ringkasan()['keadaan']['status'] ?? null) === 'siap')
                ->url(fn (): ?string => $this->tahun() === null ? null : route('buku-induk.unduh', ['tahun' => $this->tahun()->id]), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Tahun ajaran yang sedang dipilih.
     */
    private function tahun(): ?TahunAjaran
    {
        $id = $this->data['tahun_ajaran_id'] ?? null;

        return is_numeric($id) ? TahunAjaran::query()->find((int) $id) : null;
    }
}
