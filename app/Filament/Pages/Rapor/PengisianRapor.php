<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\AjukanRapor;
use App\Actions\Rapor\BuatDrafRapor;
use App\Actions\Rapor\MintaPdfRaporKelas;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\DenganAksiDiKartu;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\PilihanKelasRapor;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Rapor\AturanRapor;
use App\Support\Rapor\KelengkapanRapor;
use App\Support\Rapor\PdfKelas;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use UnitEnum;

/**
 * Halaman Pengisian Rapor (alur 9, Penyusunan; spec 7.3): pilih kelas dan semester, lalu buka draf rapor setiap murid.
 * Draf dibuat otomatis untuk kelas yang diampu akun. Pemegang `rapor.lihat` dan guru kelas lama hanya melihat.
 *
 * @property-read Schema $form
 */
class PengisianRapor extends Page
{
    use DenganAksiDiKartu;
    use PilihanKelasRapor;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Pengisian Rapor';

    protected static ?string $navigationLabel = 'Pengisian Rapor';

    protected static ?string $slug = 'pengisian-rapor';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-notebook-pen';

    protected static ?int $navigationSort = 3;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Jenis rapor yang diisi di halaman ini. Halaman Rapor Hafalan menggantinya.
     */
    public static function jenis(): JenisRapor
    {
        return JenisRapor::Utama;
    }

    /**
     * Terbuka untuk pemegang `rapor.isi_kelas` atau `rapor.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && ($akun->punyaIzin(Izin::RaporIsiKelas) || $akun->punyaIzin(Izin::RaporLihat));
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
     * Mengisi kelas dan semester awal, lalu menyiapkan draf bila kelas itu diampu akun.
     */
    public function mount(): void
    {
        $this->form->fill($this->pilihanAwal());
        $this->siapkanDraf();
    }

    /**
     * Isian halaman: kelas, semester, lalu daftar murid.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                ...$this->isianKelasSemester(fn (Get $get) => $this->siapkanDraf()),
                View::make('filament.rapor.daftar-murid')->viewData(fn (): array => $this->ringkasan()),
            ]);
    }

    /**
     * Susunan halaman: hanya isian pilihan dan daftar murid.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedSchema::make('form')]);
    }

    /**
     * Membuat draf yang belum ada untuk kelas dan semester terpilih. Kelas yang tidak diampu, atau tahun ajaran yang
     * Selesai, dibiarkan: halaman hanya menampilkan draf yang sudah ada.
     */
    public function siapkanDraf(): void
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        if ($pilihan === null || ! $akun instanceof Akun) {
            return;
        }

        try {
            app(BuatDrafRapor::class)->handle($akun, $pilihan[0], $pilihan[1], static::jenis());
        } catch (AuthorizationException|ValidationException) {
            // Hanya membaca: akun tidak mengampu kelas ini atau tahun ajarannya terkunci.
        }
    }

    /**
     * Data tampilan: pesan, serta baris rapor setiap murid dengan status dan kemajuannya.
     *
     * @return array{kelas: Kelas|null, semester: Semester|null, pesan: string|null, baris: list<array<string, mixed>>, bisaMengisi: bool, tautan: array<string, string>, pdfKelas: array<string, mixed>|null}
     */
    public function ringkasan(): array
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        if ($pilihan === null || ! $akun instanceof Akun) {
            return ['kelas' => null, 'semester' => null, 'pesan' => null, 'baris' => [], 'bisaMengisi' => false, 'tautan' => [], 'pdfKelas' => null];
        }

        [$kelas, $semester] = $pilihan;
        $jenis = static::jenis();
        $bisaMengisi = AturanRapor::mengisi($akun, $kelas, $jenis) && ! $kelas->tahunAjaran->terkunci();

        $rapor = Rapor::query()->jenis($jenis)->with('murid')->where('kelas_id', $kelas->id)->where('semester_id', $semester->id)
            ->orderByDesc('versi')->get()->unique('murid_id')->sortBy(fn (Rapor $r): string => $r->murid->nama_lengkap)->values();

        $semuaKemajuan = KelengkapanRapor::kemajuanBanyak($rapor);

        $baris = $rapor->map(function (Rapor $r) use ($bisaMengisi, $semuaKemajuan): array {
            $kemajuan = $semuaKemajuan[$r->id];

            return [
                'id' => $r->id,
                'nama' => $r->murid->nama_lengkap,
                'status' => $r->status,
                'terisi' => $kemajuan['terisi'],
                'total' => $kemajuan['total'],
                'url' => IsiRapor::getUrl(['rapor' => $r->id]),
                'pdf' => route('rapor.unduh', $r),
                'dapatDiisi' => $bisaMengisi && $r->dapatDiubah(),
            ];
        })->all();

        $pesan = null;

        if ($kelas->tahunAjaran->terkunci()) {
            $pesan = 'Tahun ajaran kelas ini sudah Selesai, jadi rapornya hanya dapat dilihat.';
        } elseif ($jenis === JenisRapor::Hafalan && $kelas->guruQiraatiPada() === null) {
            $pesan = 'Kelas ini belum punya Guru Qiraati. Tandai wali kelas atau salah satu guru pendampingnya di Penugasan Guru.';
        } elseif (! $bisaMengisi) {
            $pesan = $jenis === JenisRapor::Hafalan
                ? 'Anda bukan Guru Qiraati kelas ini, jadi rapor hafalannya hanya dapat dilihat.'
                : 'Ini bukan kelas Anda sekarang, jadi rapornya hanya dapat dilihat.';
        } elseif ($baris === []) {
            $pesan = 'Belum ada murid di kelas ini pada batas tanggal kehadiran '.AturanRapor::akhirHitung($semester)->format('d/m/Y').'.';
        }

        return ['kelas' => $kelas, 'semester' => $semester, 'pesan' => $pesan, 'baris' => $baris, 'bisaMengisi' => $bisaMengisi, 'tautan' => $jenis === JenisRapor::Utama ? $this->tautan() : [], 'pdfKelas' => app(PdfKelas::class)->keadaan($kelas->id, $semester->id, $jenis)];
    }

    /**
     * Tombol kepala halaman: buat dan unduh PDF kelas, serta pengajuan sekaligus oleh wali kelas.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buatPdfKelas')
                ->label(fn (): string => $this->pdfKelas() === null ? 'Buat PDF Kelas' : 'Buat Ulang PDF Kelas')
                ->icon('lucide-printer')
                ->color('gray')
                ->visible(fn (): bool => $this->bolehMencetakKelas() && ! $this->pdfSedangDibuat())
                ->action(function (): void {
                    $pilihan = $this->terpilih();
                    assert($pilihan !== null);

                    JalankanAksi::coba(fn () => app(MintaPdfRaporKelas::class)->handle(JalankanAksi::pelaku(), $pilihan[0], $pilihan[1], static::jenis()));
                    Notification::make()->success()->title('PDF kelas sedang dibuat. Tombol Unduh muncul setelah siap, biasanya dalam beberapa menit.')->send();
                }),
            Action::make('unduhPdfKelas')
                ->label('Unduh PDF Kelas')
                ->icon('lucide-file-down')
                ->visible(fn (): bool => $this->bolehMencetakKelas() && ($this->pdfKelas()['status'] ?? null) === 'siap')
                ->url(function (): ?string {
                    $pilihan = $this->terpilih();

                    return $pilihan === null ? null : route('rapor-kelas.unduh', ['kelas' => $pilihan[0]->id, 'semester' => $pilihan[1]->id] + (static::jenis() === JenisRapor::Utama ? [] : ['jenis' => static::jenis()->value]));
                }, shouldOpenInNewTab: true),
            Action::make('ajukanSemua')
                ->label('Ajukan Semua yang Lengkap')
                ->icon('lucide-send')
                ->visible(function (): bool {
                    $pilihan = $this->terpilih();

                    return $pilihan !== null && AturanRapor::mengajukan(JalankanAksi::pelaku(), $pilihan[0], static::jenis()) && ! $pilihan[0]->tahunAjaran->terkunci();
                })
                ->requiresConfirmation()
                ->modalHeading('Ajukan rapor yang sudah lengkap?')
                ->modalDescription('Rapor Draf dan Dikembalikan yang semua isiannya lengkap diajukan ke Kepala RA. Rapor yang belum lengkap tetap Draf.')
                ->modalSubmitActionLabel('Ajukan')
                ->action(function (): void {
                    $siap = $this->raporSiapDiajukan();

                    if ($siap === []) {
                        Notifikasi::peringatan('Belum ada rapor lengkap yang dapat diajukan.')->send();

                        return;
                    }

                    $jumlah = JalankanAksi::coba(fn () => app(AjukanRapor::class)->handle(JalankanAksi::pelaku(), $siap));
                    Notification::make()->success()->title("{$jumlah} rapor diajukan ke Kepala RA.")->send();
                }),
        ];
    }

    /**
     * Apakah akun boleh membuat dan mengunduh PDF kelas terpilih, dan kelas itu sudah punya rapor.
     */
    private function bolehMencetakKelas(): bool
    {
        $pilihan = $this->terpilih();

        return $pilihan !== null && AturanRapor::bolehMelihat(JalankanAksi::pelaku(), $pilihan[0])
            && Rapor::query()->jenis(static::jenis())->where('kelas_id', $pilihan[0]->id)->where('semester_id', $pilihan[1]->id)->exists();
    }

    /**
     * Keadaan PDF kelas terpilih.
     *
     * @return array<string, mixed>|null
     */
    private function pdfKelas(): ?array
    {
        $pilihan = $this->terpilih();

        return $pilihan === null ? null : app(PdfKelas::class)->keadaan($pilihan[0]->id, $pilihan[1]->id, static::jenis());
    }

    /**
     * Apakah PDF kelas terpilih sedang dibuat.
     */
    private function pdfSedangDibuat(): bool
    {
        $pilihan = $this->terpilih();

        return $pilihan !== null && app(PdfKelas::class)->sedangDibuat($pilihan[0]->id, $pilihan[1]->id, static::jenis());
    }

    /**
     * Versi terbaru rapor kelas dan semester terpilih yang masih dapat diubah dan sudah lengkap.
     *
     * @return list<Rapor>
     */
    private function raporSiapDiajukan(): array
    {
        $pilihan = $this->terpilih();

        if ($pilihan === null) {
            return [];
        }

        return KelengkapanRapor::yangLengkap(Rapor::query()->jenis(static::jenis())->versiTerbaru()->where('kelas_id', $pilihan[0]->id)->where('semester_id', $pilihan[1]->id)
            ->whereIn('status', [StatusRapor::Draf->value, StatusRapor::Dikembalikan->value])->get())->values()->all();
    }

    /**
     * Tautan ke halaman kokurikuler dan foto kegiatan untuk kelas dan semester terpilih.
     *
     * @return array{kokurikuler: string, foto: string}
     */
    public function tautan(): array
    {
        $parameter = ['kelas' => $this->data['kelas_id'] ?? null, 'semester' => $this->data['semester_id'] ?? null];

        return [
            'kokurikuler' => KokurikulerKelas::getUrl($parameter),
            'foto' => FotoKegiatan::getUrl($parameter),
        ];
    }
}
