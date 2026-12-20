<?php

namespace App\Filament\Resources\Keuangan\Pembayaran\Pages;

use App\Actions\Keuangan\SahkanPembayaran;
use App\Actions\Keuangan\TolakPembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Keuangan\Pembayaran\PembayaranResource;
use App\Filament\Support\DenganTabAsal;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Keuangan\Pembayaran;
use App\Support\Rupiah;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Verifikasi Pembayaran (ui-ux bagian 8): foto bukti transfer di samping rincian, tabel pembagian yang dapat
 * diubah, serta tombol Sahkan dan Tolak. Pembayaran yang sudah diproses orang lain tampil dengan status terbarunya
 * tanpa tombol (alur 12).
 */
class VerifikasiPembayaran extends Page
{
    use DenganTabAsal;
    use InteractsWithRecord {
        getBreadcrumbs as private ruteBawaanRekam;
    }

    /**
     * Rute dengan Beranda di awal, di depan rute bawaan halaman rekam.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return $this->sisipTabAsal(array_unique([Beranda::getUrl() => 'Beranda'] + $this->ruteBawaanRekam()));
    }

    /**
     * Daftar asal: Pembayaran, dengan tab per status. Tanpa petunjuk, tab diturunkan dari status pembayaran.
     *
     * @return array{resource: class-string<\Filament\Resources\Resource>, label: array<string, string>, bawaan: string}
     */
    protected function daftarAsal(?string $asal): array
    {
        $label = ['semua' => 'Semua'];

        foreach (StatusPembayaran::cases() as $status) {
            $label[$status->value] = $status->label();
        }

        return ['resource' => PembayaranResource::class, 'label' => $label, 'bawaan' => $this->pembayaran()->status->value];
    }

    protected static string $resource = PembayaranResource::class;

    protected string $view = 'filament.keuangan.verifikasi-pembayaran';

    /**
     * Pembagian yang sedang diisi: id tagihan ke jumlah bagian.
     *
     * @var array<int|string, mixed>
     */
    public array $pembagian = [];

    /**
     * Membuka pembayaran dan mengisi pembagian dari yang tersimpan.
     */
    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->isiPembagian();
    }

    /**
     * Halaman terbuka bagi yang boleh melihat pembayaran.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof Model && Gate::allows('view', $record);
    }

    /**
     * Pembayaran pada halaman ini, dengan data yang ditampilkan.
     */
    public function pembayaran(): Pembayaran
    {
        $record = $this->getRecord();
        assert($record instanceof Pembayaran);

        return $record->loadMissing(['tagihan.murid', 'tagihan.pendaftaran', 'tagihan.jenis', 'akunKas', 'wali', 'dicatatOleh', 'diverifikasiOleh']);
    }

    /**
     * Judul halaman.
     */
    public function getTitle(): string|Htmlable
    {
        return 'Verifikasi Pembayaran';
    }

    /**
     * Apakah pembayaran ini masih dapat diverifikasi oleh akun yang sedang masuk.
     */
    public function bolehVerifikasi(): bool
    {
        return Gate::allows('verifikasi', $this->pembayaran());
    }

    /**
     * Jumlah pembagian yang sedang diisi, untuk ditampilkan di bawah tabel.
     */
    public function totalPembagian(): string
    {
        return Rupiah::format(array_sum($this->pembagianBersih()));
    }

    /**
     * Pembagian sebagai bilangan bulat. Isiannya bertitik ribuan (150.000, lihat Nominal), jadi semua yang bukan
     * angka dibuang dan isian kosong dihitung 0.
     *
     * @return array<int|string, int>
     */
    private function pembagianBersih(): array
    {
        return array_map(fn (mixed $n): int => (int) preg_replace('/\D/', '', (string) $n), $this->pembagian);
    }

    /**
     * Membuka jendela Sahkan atau Tolak. Jika pembayaran sudah diproses di jendela lain sejak halaman ini dibuka,
     * jendela tidak dibuka (tombolnya sudah tersembunyi karena status terbaru). Pengguna diberi tahu dan halaman
     * disegarkan, bukan memuat ulang diam-diam (catatan 164).
     *
     * @param  array<string, mixed>  $arguments
     * @param  array<string, mixed>  $context
     */
    public function mountAction(string $name, array $arguments = [], array $context = []): mixed
    {
        if (in_array($name, ['sahkan', 'tolak'], true) && ! $this->bolehVerifikasi() && Gate::allows('pembayaran.verifikasi')) {
            $this->segarkan();
            Notifikasi::gagal('Pembayaran ini sudah diproses', "Pembayaran ini sudah berstatus {$this->pembayaran()->status->label()}. Halaman dimuat ulang dengan status terbarunya.")->send();

            return null;
        }

        return parent::mountAction($name, $arguments, $context);
    }

    /**
     * Tombol Sahkan: menandai pembayaran Sah dengan pembagian yang sedang diisi.
     */
    public function sahkanAction(): Action
    {
        return Action::make('sahkan')
            ->label('Sahkan')
            ->icon('lucide-circle-check')
            ->color('success')
            ->visible(fn (): bool => $this->bolehVerifikasi())
            ->requiresConfirmation()
            ->modalHeading('Sahkan Pembayaran?')
            ->modalDescription(fn (): string => 'Pastikan '.Rupiah::format($this->pembayaran()->jumlah).' sudah masuk di mutasi rekening. Wali dikabari lewat notifikasi portal dan email, dan kuitansi dibuat.')
            ->modalSubmitActionLabel('Sahkan')
            ->action(function (): void {
                JalankanAksi::coba(fn () => app(SahkanPembayaran::class)->handle(JalankanAksi::pelaku(), $this->pembayaran(), $this->pembagianBersih()));
                $this->segarkan();
                Notification::make()->success()->title("Pembayaran Sah dengan kuitansi {$this->pembayaran()->nomor_kuitansi}.")->send();
            });
    }

    /**
     * Tombol Tolak: menandai pembayaran Ditolak dengan alasan yang dikirim ke wali.
     */
    public function tolakAction(): Action
    {
        return Action::make('tolak')
            ->label('Tolak')
            ->icon('lucide-circle-x')
            ->color('danger')
            ->visible(fn (): bool => $this->bolehVerifikasi())
            ->modalHeading('Tolak Bukti Transfer?')
            ->modalDescription('Alasan dikirim ke wali lewat email dan notifikasi portal, lalu wali dapat mengunggah bukti lagi.')
            ->schema([
                Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->modalCancelActionLabel('Kembali')
            ->modalSubmitActionLabel('Tolak')
            ->action(function (array $data): void {
                JalankanAksi::coba(fn () => app(TolakPembayaran::class)->handle(JalankanAksi::pelaku(), $this->pembayaran(), $data['alasan'] ?? null));
                $this->segarkan();
                Notification::make()->success()->title('Bukti transfer ditolak. Wali dikabari lewat email dan notifikasi portal.')->send();
            });
    }

    /**
     * Memuat ulang pembayaran setelah diproses, agar halaman menampilkan status terbarunya.
     */
    private function segarkan(): void
    {
        $this->record = Pembayaran::query()->findOrFail($this->pembayaran()->id);
        $this->isiPembagian();
    }

    /**
     * Mengisi pembagian dari yang tersimpan.
     */
    private function isiPembagian(): void
    {
        $this->pembagian = $this->pembayaran()->tagihan
            ->mapWithKeys(fn ($tagihan): array => [$tagihan->id => (int) $tagihan->getRelationValue('pivot')->getAttribute('jumlah')])
            ->all();
    }

    /**
     * Apakah pembayaran masih Menunggu verifikasi.
     */
    public function menunggu(): bool
    {
        return $this->pembayaran()->status === StatusPembayaran::MenungguVerifikasi;
    }
}
