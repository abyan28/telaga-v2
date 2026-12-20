<?php

namespace App\Filament\Pages\Kesiswaan;

use App\Actions\Kesiswaan\ImporMurid as SimpanImporMurid;
use App\Actions\Kesiswaan\PeriksaImporMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\DenganBerandaDiRute;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Impor\BerkasImporTidakSah;
use App\Support\Impor\PembacaMurid;
use App\Support\Impor\TemplateMurid;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;
use UnitEnum;

/**
 * Halaman Impor Murid (spec 2.5): memilih tahun ajaran penempatan, mengunduh template, mengunggah berkas,
 * melihat pratinjau kesalahan dan peringatan per baris, lalu menyimpan. Hanya pemegang izin murid.impor.
 * Berkas unggahan dibaca sekali lalu dihapus, dan barisnya ditahan di keadaan halaman sampai disimpan.
 */
class ImporMurid extends Page
{
    use DenganAksiDiKartu;
    use DenganBerandaDiRute;
    use WithFileUploads;

    protected static ?string $title = 'Impor Murid';

    protected static ?string $slug = 'impor-murid';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-up';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.kesiswaan.impor-murid';

    /** Tahun ajaran tempat murid ditempatkan. */
    public ?int $tahunId = null;

    /** Unggahan sementara Livewire. Dikosongkan setelah dibaca. */
    public ?TemporaryUploadedFile $berkas = null;

    /**
     * Baris hasil baca berkas, ditahan sampai disimpan dan diperiksa ulang saat itu.
     *
     * @var list<array{nomor: int, nilai: array<string, string|null>}>
     */
    public array $baris = [];

    /**
     * Hasil pemeriksaan untuk pratinjau: nomor, nama, kelas, kesalahan, dan peringatan per baris.
     *
     * @var list<array{nomor: int, nama: string, kelas: string|null, kesalahan: list<string>, peringatan: list<string>}>
     */
    public array $pratinjau = [];

    /** Pesan jika berkas tidak dapat dipakai sama sekali. */
    public ?string $galat = null;

    /** Ringkasan impor yang baru selesai. */
    public ?string $selesai = null;

    /**
     * Hanya pemegang izin murid.impor yang boleh membuka halaman ini.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('murid.impor');
    }

    /**
     * Tahun ajaran bawaan: yang Aktif, jika tidak ada yang paling baru dari tahun yang belum Selesai.
     */
    public function mount(): void
    {
        $this->tahunId = ($this->pilihanTahun()->firstWhere('status', StatusTahunAjaran::Aktif) ?? $this->pilihanTahun()->first())?->id;
    }

    /**
     * Tahun ajaran yang masih dapat menerima penempatan (belum Selesai), yang terbaru di atas.
     *
     * @return Collection<int, TahunAjaran>
     */
    public function pilihanTahun(): Collection
    {
        return TahunAjaran::query()->where('status', '!=', StatusTahunAjaran::Selesai)->orderByDesc('tanggal_mulai')->get();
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
                    $tahun = $this->tahun();

                    if ($tahun === null) {
                        Notifikasi::gagal('Pilih tahun ajaran dulu.')->send();

                        return null;
                    }

                    $isi = app(TemplateMurid::class)->buat($tahun);

                    return response()->streamDownload(function () use ($isi): void {
                        echo $isi;
                    }, 'template-impor-murid-'.Str::slug(str_replace('/', '-', $tahun->nama)).'.xlsx', [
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
            ->modalHeading('Simpan impor murid?')
            ->modalDescription(fn (): string => 'Semua '.count($this->baris).' murid akan disimpan sebagai murid Aktif. Jika ada satu yang gagal, tidak ada yang disimpan.')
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
                ['berkas' => ['required', 'file', 'max:'.(PembacaMurid::MAKS_BYTE / 1024)]],
                ['berkas.max' => 'Berkas lebih dari 5 MB.', 'berkas.file' => 'Berkas tidak dapat diunggah.', 'berkas.uploaded' => 'Berkas tidak dapat diunggah.'],
                ['berkas' => 'berkas'],
            );
            $this->baris = app(PembacaMurid::class)->baca((string) $this->berkas->getRealPath());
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
     * Memeriksa ulang baris saat tahun ajaran diganti, karena daftar kelasnya berbeda.
     */
    public function updatedTahunId(): void
    {
        $this->selesai = null;

        if ($this->baris !== []) {
            $this->periksaBaris();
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
     * Menyimpan semua baris. Pemeriksaan diulang di dalam transaksi oleh ImporMurid, sehingga data yang berubah sejak
     * pratinjau tetap tertangkap. Jika ditolak, pratinjau diperbarui dengan kesalahan terbaru.
     */
    public function simpanImpor(): void
    {
        $tahun = $this->tahun();

        if ($tahun === null || $this->baris === []) {
            return;
        }

        try {
            $hasil = app(SimpanImporMurid::class)->handle(JalankanAksi::pelaku(), $tahun, $this->baris);
        } catch (ValidationException $e) {
            $this->periksaBaris();

            Notifikasi::rinci(Notifikasi::gagal('Impor tidak disimpan', implode("\n", array_slice($e->validator->errors()->all(), 0, 5))))->send();

            return;
        }

        $this->selesai = "{$hasil['murid']} murid disimpan di tahun ajaran {$tahun->nama}. Akun wali baru: {$hasil['akun_baru']}, ditautkan ke akun yang sudah ada: {$hasil['akun_ada']}. Kirim tautan aktivasi dari halaman Akun Wali.";
        $this->reset('baris', 'pratinjau', 'galat');

        Notification::make()->success()->title('Impor selesai.')->body($this->selesai)->send();
    }

    /**
     * Tahun ajaran yang dipilih, atau null jika belum ada atau sudah tidak ada.
     */
    private function tahun(): ?TahunAjaran
    {
        return $this->tahunId === null ? null : TahunAjaran::query()->find($this->tahunId);
    }

    /**
     * Memeriksa baris yang ditahan terhadap tahun ajaran terpilih dan mengisi pratinjau.
     */
    private function periksaBaris(): void
    {
        $tahun = $this->tahun();

        if ($tahun === null) {
            $this->pratinjau = [];

            return;
        }

        $hasil = app(PeriksaImporMurid::class)->handle(JalankanAksi::pelaku(), $tahun, $this->baris);

        $this->pratinjau = array_map(fn (array $baris): array => [
            'nomor' => $baris['nomor'],
            'nama' => $baris['nama'],
            'kelas' => $baris['kelas'],
            'kesalahan' => $baris['kesalahan'],
            'peringatan' => $baris['peringatan'],
        ], $hasil['baris']);
    }
}
