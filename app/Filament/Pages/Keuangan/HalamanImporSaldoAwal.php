<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Models\Sistem\Akun;
use App\Support\Impor\BerkasImporTidakSah;
use App\Support\Impor\PembacaExcel;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Kerangka bersama halaman impor saldo awal keuangan (arsi 6, Impor Excel; spec 3.8): unduh template, unggah berkas,
 * pratinjau kesalahan dan peringatan per baris, lalu simpan semua atau tidak sama sekali. Berkas unggahan dibaca
 * sekali lalu dihapus, dan barisnya ditahan di keadaan halaman sampai disimpan. Aturannya ada di action turunan.
 */
abstract class HalamanImporSaldoAwal extends Page
{
    use DenganAksiDiKartu;
    use DenganBerandaDiRute;
    use WithFileUploads;

    protected string $view = 'filament.pages.keuangan.impor-saldo-awal';

    /** Unggahan sementara Livewire. Dikosongkan setelah dibaca. */
    public ?TemporaryUploadedFile $berkas = null;

    /**
     * Baris hasil baca berkas, ditahan sampai disimpan dan diperiksa ulang saat itu.
     *
     * @var list<array{nomor: int, nilai: array<string, string|null>}>
     */
    public array $baris = [];

    /**
     * Hasil pemeriksaan untuk pratinjau.
     *
     * @var list<array{nomor: int, murid: string, rincian: string, kesalahan: list<string>, peringatan: list<string>}>
     */
    public array $pratinjau = [];

    /** Pesan jika berkas tidak dapat dipakai sama sekali. */
    public ?string $galat = null;

    /** Ringkasan impor yang baru selesai. */
    public ?string $selesai = null;

    /** Izin yang membuka halaman ini. */
    abstract protected static function izin(): string;

    /** Penjelasan singkat di kartu Berkas Impor. */
    abstract public function penjelasan(): string;

    /** Nama berkas template yang diunduh. */
    abstract protected function namaTemplate(): string;

    /** Isi berkas template .xlsx. */
    abstract protected function isiTemplate(): string;

    /**
     * Membaca baris dari berkas unggahan.
     *
     * @return list<array{nomor: int, nilai: array<string, string|null>}>
     *
     * @throws BerkasImporTidakSah
     */
    abstract protected function baca(string $jalur): array;

    /**
     * Memeriksa baris tanpa menyimpan.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris
     * @return array{baris: list<array{nomor: int, murid: string, rincian: string, kesalahan: list<string>, peringatan: list<string>}>, jumlah_kesalahan: int}
     */
    abstract protected function periksa(Akun $pelaku, array $baris): array;

    /**
     * Menyimpan baris dan mengembalikan ringkasan untuk pengguna.
     *
     * @param  list<array{nomor: int, nilai: array<string, string|null>}>  $baris
     *
     * @throws ValidationException
     */
    abstract protected function simpan(Akun $pelaku, array $baris): string;

    /**
     * Hanya pemegang izin impor saldo awal yang boleh membuka halaman ini.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can(static::izin());
    }

    /**
     * Jumlah kesalahan di seluruh baris pratinjau.
     */
    public function jumlahKesalahan(): int
    {
        return array_sum(array_map(fn (array $baris): int => count($baris['kesalahan']), $this->pratinjau));
    }

    /**
     * Jumlah peringatan di seluruh baris pratinjau.
     */
    public function jumlahPeringatan(): int
    {
        return array_sum(array_map(fn (array $baris): int => count($baris['peringatan']), $this->pratinjau));
    }

    /**
     * Tombol di kepala halaman: unduh template. Simpan Impor ada di bawah pratinjau (simpanAction).
     *
     * @return list<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('unduhTemplate')
                ->label('Unduh Template')
                ->icon('lucide-download')
                ->color('gray')
                ->action(function () {
                    $isi = $this->isiTemplate();

                    return response()->streamDownload(function () use ($isi): void {
                        echo $isi;
                    }, $this->namaTemplate(), [
                        'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    ]);
                }),
        ];
    }

    /**
     * Tombol Simpan Impor di bawah pratinjau, di samping Buang Berkas Ini. Nonaktif selama masih ada kesalahan.
     */
    public function simpanAction(): Action
    {
        return Action::make('simpan')
            ->label('Simpan Impor')
            ->icon('lucide-save')
            ->size('sm')
            ->visible(fn (): bool => $this->baris !== [])
            ->disabled(fn (): bool => $this->jumlahKesalahan() > 0)
            ->requiresConfirmation()
            ->modalHeading('Simpan impor?')
            ->modalDescription(fn (): string => 'Semua '.count($this->baris).' baris akan disimpan. Jika ada satu yang gagal, tidak ada yang disimpan.')
            ->modalSubmitActionLabel('Simpan')
            ->action(fn () => $this->simpanImpor());
    }

    /**
     * Membaca berkas yang baru diunggah dan memeriksa isinya. Berkas sementara dihapus setelah dibaca.
     */
    public function updatedBerkas(): void
    {
        $this->reset('baris', 'pratinjau', 'galat', 'selesai');

        if ($this->berkas === null) {
            return;
        }

        try {
            $this->validate(
                ['berkas' => ['required', 'file', 'max:'.(PembacaExcel::MAKS_BYTE / 1024)]],
                ['berkas.max' => 'Berkas lebih dari 5 MB.', 'berkas.file' => 'Berkas tidak dapat diunggah.', 'berkas.uploaded' => 'Berkas tidak dapat diunggah.'],
                ['berkas' => 'berkas'],
            );
            $this->baris = $this->baca((string) $this->berkas->getRealPath());
            $this->periksaBaris();
        } catch (BerkasImporTidakSah $e) {
            $this->galat = $e->getMessage();
        } catch (ValidationException $e) {
            $this->galat = implode(' ', $e->validator->errors()->all());
            $this->resetErrorBag();
        } finally {
            $this->berkas?->delete();
            $this->berkas = null;
        }
    }

    /**
     * Membuang berkas yang sudah dibaca dan memulai dari awal.
     */
    public function batalkan(): void
    {
        $this->reset('baris', 'pratinjau', 'galat', 'selesai');
    }

    /**
     * Menyimpan semua baris. Pemeriksaan diulang di dalam transaksi oleh action, sehingga data yang berubah sejak
     * pratinjau tetap tertangkap. Jika ditolak, pratinjau diperbarui dengan kesalahan terbaru.
     */
    public function simpanImpor(): void
    {
        if ($this->baris === []) {
            return;
        }

        try {
            $this->selesai = $this->simpan(JalankanAksi::pelaku(), $this->baris);
        } catch (ValidationException $e) {
            $this->periksaBaris();
            Notifikasi::rinci(Notifikasi::gagal('Impor tidak disimpan', implode("\n", array_slice($e->validator->errors()->all(), 0, 5))))->send();

            return;
        }

        $this->reset('baris', 'pratinjau', 'galat');
        Notification::make()->success()->title('Impor selesai.')->body($this->selesai)->send();
    }

    /**
     * Memeriksa baris yang ditahan dan mengisi pratinjau.
     */
    private function periksaBaris(): void
    {
        $hasil = $this->periksa(JalankanAksi::pelaku(), $this->baris);

        $this->pratinjau = array_map(fn (array $baris): array => [
            'nomor' => $baris['nomor'],
            'murid' => $baris['murid'],
            'rincian' => $baris['rincian'],
            'kesalahan' => $baris['kesalahan'],
            'peringatan' => $baris['peringatan'],
        ], $hasil['baris']);
    }
}
