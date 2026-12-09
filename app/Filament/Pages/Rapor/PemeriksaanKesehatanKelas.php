<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\SimpanPemeriksaanKesehatan;
use App\Enums\Kesiswaan\GolonganDarah;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\KondisiKesehatan;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\PemeriksaanKesehatan;
use App\Models\Sistem\Akun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Pemeriksaan Kesehatan (alur 9, Buku induk; spec 7.9): pilih kelas dan semester, lalu wali kelas mengisi
 * keadaan jasmani setiap anak. Pemegang `pengukuran.lihat` dan guru kelas lain yang pernah mengampu hanya melihat.
 * Aturannya ada di SimpanPemeriksaanKesehatan.
 *
 * @property-read Schema $form
 */
class PemeriksaanKesehatanKelas extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Pemeriksaan Kesehatan';

    protected static ?string $navigationLabel = 'Pemeriksaan Kesehatan';

    protected static ?string $slug = 'pemeriksaan-kesehatan';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-stethoscope';

    protected static ?int $navigationSort = 7;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang `pengukuran.catat_kelas` atau `pengukuran.lihat`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && ($akun->punyaIzin(Izin::PengukuranCatatKelas) || $akun->punyaIzin(Izin::PengukuranLihat));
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
     * Kelas awal dari alamat (`?kelas=`) atau kelas tunggal, dengan semester yang sedang berjalan.
     */
    public function mount(): void
    {
        $pilihan = $this->pilihanKelas();
        $diminta = (int) request()->query('kelas');
        $kelas = isset($pilihan[$diminta]) ? $diminta : (count($pilihan) === 1 ? (int) array_key_first($pilihan) : null);

        $this->form->fill(['kelas_id' => $kelas, 'semester_id' => $this->semesterBawaan($kelas)]);
    }

    /**
     * Isian pilihan kelas dan semester. Mengganti pilihan memuat ulang tabel.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                Select::make('kelas_id')
                    ->label('Kelas')
                    ->options(fn (): array => $this->pilihanKelas())
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set): void {
                        $set('semester_id', $this->semesterBawaan($get('kelas_id')));
                        $this->resetTable();
                    }),
                Select::make('semester_id')
                    ->label('Semester')
                    ->options(fn (Get $get): array => $this->pilihanSemester($get('kelas_id')))
                    ->live()
                    ->afterStateUpdated(fn () => $this->resetTable()),
            ]),
        ]);
    }

    /**
     * Susunan halaman: pilihan, lalu tabel anak.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedSchema::make('form'), EmbeddedTable::make()]);
    }

    /**
     * Kelas yang boleh dipilih: semua bagi `pengukuran.lihat`, selain itu kelas yang pernah atau sedang diampu.
     *
     * @return array<int, string>
     */
    public function pilihanKelas(): array
    {
        return once(function (): array {
            $akun = Auth::user();

            if (! $akun instanceof Akun) {
                return [];
            }

            $kelas = Kelas::query()->with('tahunAjaran')->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'kelas.tahun_ajaran_id')
                ->select('kelas.*')->orderByRaw('tahun_ajaran.status = ? desc', [StatusTahunAjaran::Aktif->value])->orderByDesc('tahun_ajaran.tanggal_mulai')->orderBy('kelas.nama');

            if (! $akun->punyaIzin(Izin::PengukuranLihat)) {
                $kelas->pernahDiampuOleh($akun);
            }

            return $kelas->get()->mapWithKeys(fn (Kelas $k): array => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"])->all();
        });
    }

    /**
     * Semester tahun ajaran kelas itu.
     *
     * @return array<int, string>
     */
    public function pilihanSemester(mixed $kelasId): array
    {
        return once(function () use ($kelasId): array {
            $kelas = is_numeric($kelasId) ? Kelas::query()->find((int) $kelasId) : null;

            return $kelas === null ? [] : Semester::query()->where('tahun_ajaran_id', $kelas->tahun_ajaran_id)->orderBy('tanggal_mulai')->get()
                ->mapWithKeys(fn (Semester $s): array => [$s->id => $s->jenis->label()])->all();
        });
    }

    /**
     * Semester yang sudah dimulai paling akhir, atau semester pertama.
     */
    private function semesterBawaan(mixed $kelasId): ?int
    {
        $pilihan = array_keys($this->pilihanSemester($kelasId));

        if ($pilihan === []) {
            return null;
        }

        $berjalan = Semester::query()->whereKey($pilihan)->whereDate('tanggal_mulai', '<=', today())->orderByDesc('tanggal_mulai')->value('id');

        return (int) ($berjalan ?? $pilihan[0]);
    }

    /**
     * Kelas dan semester terpilih, atau null jika belum lengkap atau tidak sah.
     *
     * @return array{0: Kelas, 1: Semester}|null
     */
    public function terpilih(): ?array
    {
        $kelasId = $this->data['kelas_id'] ?? null;
        $semesterId = $this->data['semester_id'] ?? null;

        return once(function () use ($kelasId, $semesterId): ?array {
            if (! is_numeric($kelasId) || ! is_numeric($semesterId) || ! isset($this->pilihanKelas()[(int) $kelasId], $this->pilihanSemester($kelasId)[(int) $semesterId])) {
                return null;
            }

            return [Kelas::query()->with('tahunAjaran')->findOrFail((int) $kelasId), Semester::query()->findOrFail((int) $semesterId)];
        });
    }

    /**
     * Apakah akun yang membuka adalah wali kelas yang boleh mengisi kelas terpilih.
     */
    public function bolehMengisi(): bool
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        return $pilihan !== null && $akun instanceof Akun && once(fn (): bool => SimpanPemeriksaanKesehatan::boleh($akun, $pilihan[0]));
    }

    /**
     * Anak yang pernah di kelas terpilih pada semester itu, beserta ringkasan pemeriksaannya.
     */
    public function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada($table
            ->query(function (): Builder {
                $pilihan = $this->terpilih();

                if ($pilihan === null) {
                    return Murid::query()->whereRaw('1 = 0');
                }

                [$kelas, $semester] = $pilihan;

                return Murid::query()
                    ->with(['pemeriksaanKesehatan' => fn ($q) => $q->where('semester_id', $semester->id)])
                    ->whereIn('id', PenempatanKelas::query()->select('murid_id')->where('kelas_id', $kelas->id)->bertumpuk($semester->tanggal_mulai, $semester->tanggal_selesai));
            })
            ->defaultSort('nama_lengkap')
            ->columns([
                TextColumn::make('nama_lengkap')->label('Nama')->searchable()->sortable(),
                TextColumn::make('golongan_darah')->label('Golongan Darah')->state(fn (Murid $record): ?string => $record->golongan_darah?->value)->placeholder('—')->sortable(),
                TextColumn::make('pemeriksaan')
                    ->label('Pemeriksaan')
                    ->badge()
                    ->state(fn (Murid $record): string => $this->ringkas($this->catatan($record)))
                    ->color(fn (string $state): string => match (true) {
                        $state === 'Belum diisi' => 'gray',
                        $state === 'Semua baik' => 'success',
                        default => 'warning',
                    }),
                TextColumn::make('catatan_kesehatan')->label('Catatan')->state(fn (Murid $record): ?string => $this->catatan($record)?->catatan)->placeholder('—')->wrap(),
            ])
            ->recordActions([$this->aksiIsi()])
            ->emptyStateHeading('Belum ada anak')
            ->emptyStateDescription('Pilih kelas dan semester yang sudah ada muridnya.'),
            [$this->aksiIsi()],
        ), Datatable::MODE_CARI);
    }

    /**
     * Aksi isi atau ubah pemeriksaan satu anak.
     */
    private function aksiIsi(): Action
    {
        $bagian = [];

        foreach (PemeriksaanKesehatan::BAGIAN as $kolom => $label) {
            $bagian[] = Select::make($kolom)->label($label)->options(KondisiKesehatan::pilihan())->required();
        }

        return Action::make('isi')
            ->label('Isi')
            ->icon('lucide-stethoscope')
            ->visible(fn (): bool => $this->bolehMengisi())
            ->modalWidth(Width::TwoExtraLarge)
            ->modalHeading(fn (Murid $record): string => "Pemeriksaan Kesehatan {$record->nama_lengkap}")
            ->modalDescription('Berat dan tinggi badan tidak diisi di sini; buku induk mengambilnya dari Pengukuran Tumbuh Kembang.')
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(function (Murid $record): array {
                $catatan = $this->catatan($record);
                $isi = ['catatan' => $catatan?->catatan, 'golongan_darah' => $record->golongan_darah?->value];

                foreach (array_keys(PemeriksaanKesehatan::BAGIAN) as $kolom) {
                    $isi[$kolom] = $catatan?->{$kolom}->value;
                }

                return $isi;
            })
            ->schema([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    ...$bagian,
                    Select::make('golongan_darah')->label('Golongan Darah')->options(GolonganDarah::pilihan()),
                    Textarea::make('catatan')->label('Catatan Khusus Pertumbuhan Badan atau Jasmani')->maxLength(255)->columnSpanFull(),
                ]),
            ])
            ->action(function (Murid $record, array $data): void {
                $pilihan = $this->terpilih();
                assert($pilihan !== null);

                JalankanAksi::coba(fn () => app(SimpanPemeriksaanKesehatan::class)->handle(JalankanAksi::pelaku(), $record, $pilihan[0], $pilihan[1], $data));
                Notification::make()->success()->title("Pemeriksaan {$record->nama_lengkap} tersimpan.")->send();
            });
    }

    /**
     * Catatan pemeriksaan anak itu pada semester terpilih.
     */
    private function catatan(Murid $murid): ?PemeriksaanKesehatan
    {
        $semester = $this->data['semester_id'] ?? null;

        if (! is_numeric($semester)) {
            return null;
        }

        return $murid->loadMissing(['pemeriksaanKesehatan' => fn ($q) => $q->where('semester_id', (int) $semester)])
            ->pemeriksaanKesehatan->firstWhere('semester_id', (int) $semester);
    }

    /**
     * "Belum diisi", "Semua baik", atau jumlah bagian yang Cukup atau Kurang.
     */
    private function ringkas(?PemeriksaanKesehatan $catatan): string
    {
        if ($catatan === null) {
            return 'Belum diisi';
        }

        $perhatian = count(array_filter(array_keys(PemeriksaanKesehatan::BAGIAN), fn (string $kolom): bool => $catatan->{$kolom} !== KondisiKesehatan::Baik));

        return $perhatian === 0 ? 'Semua baik' : "{$perhatian} perlu perhatian";
    }
}
