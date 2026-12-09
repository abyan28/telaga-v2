<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\SimpanPengukuran;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Enums\Rapor\IndeksAntropometri;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Rapor\Pengukuran;
use App\Models\Sistem\Akun;
use App\Support\Grafik\GrafikTumbuhKembang;
use App\Support\Rapor\Antropometri;
use App\Support\Rapor\AturanPengukuran;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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
use Illuminate\Database\Query\JoinClause;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Pengukuran Tumbuh Kembang (alur 9, Pengukuran tumbuh kembang; spec 7.6): pilih kelas dan bulan, lalu catat
 * atau ubah tinggi badan, berat badan, dan lingkar kepala setiap anak. Keterangan dihitung dari tabel standar dan dapat
 * diubah guru. Pemegang `pengukuran.lihat` dan guru kelas lama hanya melihat. Aturannya ada di SimpanPengukuran.
 *
 * @property-read Schema $form
 */
class PengukuranKelas extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Pengukuran Tumbuh Kembang';

    protected static ?string $navigationLabel = 'Pengukuran Tumbuh Kembang';

    protected static ?string $slug = 'pengukuran';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-ruler';

    protected static ?int $navigationSort = 6;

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
     * Mengisi kelas dan bulan awal dari alamat (`?kelas=`, `?bulan=`), atau kelas tunggal dan bulan berjalan.
     */
    public function mount(): void
    {
        $pilihan = $this->pilihanKelas();
        $diminta = (int) request()->query('kelas');
        $kelas = isset($pilihan[$diminta]) ? $diminta : (count($pilihan) === 1 ? (int) array_key_first($pilihan) : null);
        $bulan = (string) request()->query('bulan');

        $this->form->fill([
            'kelas_id' => $kelas,
            'bulan' => isset($this->pilihanBulan($kelas)[$bulan]) ? $bulan : $this->bulanBawaan($kelas),
        ]);
    }

    /**
     * Isian pilihan kelas dan bulan. Mengganti pilihan memuat ulang tabel.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Grid::make(['default' => 1, 'sm' => 2])->schema([
                    Select::make('kelas_id')
                        ->label('Kelas')
                        ->options(fn (): array => $this->pilihanKelas())
                        ->live()
                        ->afterStateUpdated(function (Get $get, Set $set): void {
                            $set('bulan', $this->bulanBawaan($get('kelas_id')));
                            $this->resetTable();
                        }),
                    Select::make('bulan')
                        ->label('Bulan')
                        ->options(fn (Get $get): array => $this->pilihanBulan($get('kelas_id')))
                        ->live()
                        ->afterStateUpdated(fn () => $this->resetTable()),
                ]),
            ]);
    }

    /**
     * Susunan halaman: pilihan kelas dan bulan, lalu tabel anak.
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
     * Bulan di dalam tahun ajaran kelas sampai bulan berjalan, terbaru dulu, dengan kunci `Y-m`.
     *
     * @return array<string, string>
     */
    public function pilihanBulan(mixed $kelasId): array
    {
        return once(function () use ($kelasId): array {
            $kelas = is_numeric($kelasId) ? Kelas::query()->with('tahunAjaran')->find((int) $kelasId) : null;

            if ($kelas === null) {
                return [];
            }

            $awal = $kelas->tahunAjaran->tanggal_mulai->copy()->startOfMonth();
            $akhir = $kelas->tahunAjaran->tanggal_selesai->copy()->startOfMonth();
            $akhir = $akhir->gt(today()) ? today()->startOfMonth() : $akhir;
            $hasil = [];

            for ($bulan = $akhir->copy(); $bulan->gte($awal); $bulan->subMonth()) {
                $hasil[$bulan->format('Y-m')] = $bulan->locale('id')->translatedFormat('F Y');
            }

            return $hasil;
        });
    }

    /**
     * Bulan yang dipilih lebih dulu: bulan terbaru yang tersedia untuk kelas itu.
     */
    private function bulanBawaan(mixed $kelasId): ?string
    {
        $bulan = $this->pilihanBulan($kelasId);

        return $bulan === [] ? null : (string) array_key_first($bulan);
    }

    /**
     * Kelas dan awal bulan terpilih, atau null jika belum lengkap atau tidak sah.
     *
     * @return array{0: Kelas, 1: Carbon}|null
     */
    public function terpilih(): ?array
    {
        $kelasId = $this->data['kelas_id'] ?? null;
        $bulan = $this->data['bulan'] ?? null;

        return once(function () use ($kelasId, $bulan): ?array {
            if (! is_numeric($kelasId) || ! is_string($bulan) || ! isset($this->pilihanKelas()[(int) $kelasId], $this->pilihanBulan($kelasId)[$bulan])) {
                return null;
            }

            $kelas = Kelas::query()->with('tahunAjaran')->findOrFail((int) $kelasId);

            return [$kelas, Carbon::createFromFormat('!Y-m', $bulan)];
        });
    }

    /**
     * Apakah akun yang membuka boleh mencatat pengukuran kelas terpilih.
     */
    public function bolehMencatat(): bool
    {
        $pilihan = $this->terpilih();
        $akun = Auth::user();

        return $pilihan !== null && $akun instanceof Akun && once(fn (): bool => AturanPengukuran::bolehMencatat($akun, $pilihan[0]));
    }

    /**
     * Anak yang ditempatkan di kelas terpilih pada bulan itu, beserta catatan pengukuran bulan itu (jika ada).
     */
    public function table(Table $table): Table
    {
        $kolomUkuran = collect(IndeksAntropometri::cases())->map(fn (IndeksAntropometri $indeks): TextColumn => TextColumn::make("p_{$indeks->kunci()}")
            ->label($indeks->label())
            ->state(fn (Murid $record): ?string => $this->teksUkuran($record, $indeks))
            ->placeholder('—')
            ->icon(fn (Murid $record): ?string => $this->berbeda($record, $indeks) ? 'lucide-pencil-line' : null)
            ->iconPosition('after')
            ->tooltip(fn (Murid $record): ?string => $this->berbeda($record, $indeks) ? 'Diubah guru. Hitungan sistem: '.$record->getAttribute("p_ket_{$indeks->kunci()}_sistem") : null)
            ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('p.'.$indeks->kolomUkuran(), $direction)))
            ->all();

        return Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => $this->kueri())
                ->defaultSort('nama_lengkap')
                ->paginated(false)
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('p_tanggal_ukur')
                        ->label('Tanggal Ukur')
                        ->date('d/m/Y')
                        ->placeholder('Belum diukur')
                        ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderBy('p.tanggal_ukur', $direction)),
                    ...$kolomUkuran,
                ]),
            [$this->aksiCatat(), $this->aksiRiwayat()],
        ), Datatable::MODE_CARI)
            ->emptyStateHeading(fn (): string => $this->terpilih() === null ? 'Pilih kelas dan bulan' : 'Tidak ada anak di kelas ini pada bulan itu')
            ->emptyStateDescription(fn (): ?string => $this->terpilih() === null ? 'Daftar anak tampil setelah kelas dan bulan dipilih.' : null);
    }

    /**
     * Kueri anak kelas terpilih (penempatan bertumpuk dengan bulan itu), digabung dengan catatan bulan itu.
     *
     * @return Builder<Murid>
     */
    private function kueri(): Builder
    {
        $pilihan = $this->terpilih();

        if ($pilihan === null) {
            return Murid::query()->whereRaw('1 = 0');
        }

        [$kelas, $bulan] = $pilihan;
        $idMurid = PenempatanKelas::query()->where('kelas_id', $kelas->id)->bertumpuk($bulan, $bulan->copy()->endOfMonth())->pluck('murid_id');

        return Murid::query()
            ->whereIn('murid.id', $idMurid)
            ->where('murid.status', '!=', StatusMurid::Calon->value)
            ->leftJoin('pengukuran as p', fn (JoinClause $join) => $join->on('p.murid_id', '=', 'murid.id')->where('p.bulan', $bulan->toDateString()))
            ->select('murid.*')
            ->addSelect([
                'p.id as p_id', 'p.kelas_id as p_kelas_id', 'p.tanggal_ukur as p_tanggal_ukur',
                'p.tinggi_badan as p_tinggi_badan', 'p.berat_badan as p_berat_badan', 'p.lingkar_kepala as p_lingkar_kepala',
                'p.keterangan_tb as p_ket_tb', 'p.keterangan_tb_sistem as p_ket_tb_sistem',
                'p.keterangan_bb as p_ket_bb', 'p.keterangan_bb_sistem as p_ket_bb_sistem',
                'p.keterangan_lk as p_ket_lk', 'p.keterangan_lk_sistem as p_ket_lk_sistem',
            ]);
    }

    /**
     * Teks satu ukuran di tabel, misalnya "105 cm · Normal", atau null jika belum diukur.
     */
    private function teksUkuran(Murid $record, IndeksAntropometri $indeks): ?string
    {
        $nilai = $record->getAttribute('p_'.$indeks->kolomUkuran());

        if ($nilai === null) {
            return null;
        }

        return Pengukuran::angka((float) $nilai).' '.mb_strtolower($indeks->satuan()).' · '.$record->getAttribute("p_ket_{$indeks->kunci()}");
    }

    /**
     * Apakah keterangan satu ukuran diubah guru sehingga berbeda dari hitungan sistem.
     */
    private function berbeda(Murid $record, IndeksAntropometri $indeks): bool
    {
        $sistem = $record->getAttribute("p_ket_{$indeks->kunci()}_sistem");

        return $sistem !== null && $sistem !== $record->getAttribute("p_ket_{$indeks->kunci()}");
    }

    /**
     * Aksi Catat atau Ubah: modal berisi tanggal ukur, tiga ukuran, dan tiga pilihan keterangan dengan hasil hitung
     * sistem yang diperbarui langsung. Tampil hanya bagi yang boleh mencatat kelas itu, dan untuk catatan kelas itu.
     */
    private function aksiCatat(): Action
    {
        $kolom = [
            DatePicker::make('tanggal_ukur')
                ->label('Tanggal Ukur')
                ->required()
                ->native(false)
                ->displayFormat('d/m/Y')
                ->minDate(fn (): ?Carbon => $this->terpilih()[1] ?? null)
                ->maxDate(fn (): Carbon => min(today(), ($this->terpilih()[1] ?? today())->copy()->endOfMonth()))
                ->live(),
        ];

        foreach (IndeksAntropometri::cases() as $indeks) {
            [$min, $maks] = SimpanPengukuran::BATAS[$indeks->kolomUkuran()];
            $kolom[] = TextInput::make($indeks->kolomUkuran())
                ->label($indeks->label().' ('.mb_strtolower($indeks->satuan()).')')
                ->required()
                ->numeric()
                ->step(0.1)
                ->minValue($min)
                ->maxValue($maks)
                ->extraInputAttributes(ValidasiPeramban::atribut())
                ->live(onBlur: true);
        }

        foreach (IndeksAntropometri::cases() as $indeks) {
            $kolom[] = Select::make('keterangan_'.$indeks->kunci())
                ->label('Keterangan '.mb_strtolower($indeks->label()))
                ->options(array_combine($indeks->kategori(), $indeks->kategori()))
                ->placeholder('Ikuti hitungan sistem')
                ->native(false)
                ->helperText(fn (Get $get, ?Murid $record): ?string => $record === null ? null : $this->petunjukSistem($get, $record, $indeks));
        }

        return Action::make('catat')
            ->label(fn (?Murid $record): string => $record?->getAttribute('p_id') === null ? 'Catat' : 'Ubah')
            ->icon(fn (?Murid $record): string => $record?->getAttribute('p_id') === null ? 'lucide-plus' : 'lucide-pen')
            ->visible(fn (?Murid $record): bool => $record !== null && $this->bolehMencatat()
                && ($record->getAttribute('p_kelas_id') === null || (int) $record->getAttribute('p_kelas_id') === ($this->terpilih()[0]->id ?? 0)))
            ->modalHeading(fn (?Murid $record): string => 'Pengukuran '.$record?->nama_lengkap)
            ->modalWidth(Width::Large)
            ->modalSubmitActionLabel('Simpan')
            ->fillForm(fn (Murid $record): array => $this->isianAwal($record))
            ->schema([Grid::make(['default' => 1, 'sm' => 3])->schema($kolom)])
            ->action(function (array $data, Murid $record): void {
                $pilihan = $this->terpilih();

                if ($pilihan === null) {
                    return;
                }

                JalankanAksi::coba(fn () => app(SimpanPengukuran::class)->handle(JalankanAksi::pelaku(), $record, $pilihan[0], [
                    'tanggal_ukur' => $data['tanggal_ukur'] ?? null,
                    'tinggi_badan' => $data['tinggi_badan'] ?? null,
                    'berat_badan' => $data['berat_badan'] ?? null,
                    'lingkar_kepala' => $data['lingkar_kepala'] ?? null,
                    'keterangan_tb' => $data['keterangan_tb'] ?? null,
                    'keterangan_bb' => $data['keterangan_bb'] ?? null,
                    'keterangan_lk' => $data['keterangan_lk'] ?? null,
                    'bulan' => $pilihan[1]->format('Y-m'),
                ]));

                Notification::make()->success()->title("Pengukuran {$record->nama_lengkap} disimpan.")->send();
            });
    }

    /**
     * Isian awal modal: catatan bulan itu jika ada (keterangan diisi hanya bila pernah diubah guru atau dihitung guru),
     * atau tanggal hari ini (dibatasi ke bulan terpilih).
     *
     * @return array<string, mixed>
     */
    private function isianAwal(Murid $record): array
    {
        $catatan = $record->getAttribute('p_id') === null ? null : Pengukuran::query()->find((int) $record->getAttribute('p_id'));

        if ($catatan === null) {
            $akhir = ($this->terpilih()[1] ?? today())->copy()->endOfMonth();

            return ['tanggal_ukur' => min(today(), $akhir)->toDateString()];
        }

        $isian = [
            'tanggal_ukur' => $catatan->tanggal_ukur->toDateString(),
            'tinggi_badan' => $catatan->ukuran(IndeksAntropometri::TinggiBadan),
            'berat_badan' => $catatan->ukuran(IndeksAntropometri::BeratBadan),
            'lingkar_kepala' => $catatan->ukuran(IndeksAntropometri::LingkarKepala),
        ];

        foreach (IndeksAntropometri::cases() as $indeks) {
            $pilihanGuru = $catatan->berbedaDariSistem($indeks) || $catatan->keteranganSistem($indeks) === null;
            $isian['keterangan_'.$indeks->kunci()] = $pilihanGuru ? $catatan->keteranganUntuk($indeks) : null;
        }

        return $isian;
    }

    /**
     * Petunjuk di bawah pilihan keterangan: hasil hitung sistem dari isian saat ini.
     */
    private function petunjukSistem(Get $get, Murid $record, IndeksAntropometri $indeks): string
    {
        $tanggal = $get('tanggal_ukur');
        $ukuran = $get($indeks->kolomUkuran());

        if ($record->tanggal_lahir === null) {
            return 'Tanggal lahir anak belum diisi, jadi umurnya tidak dapat dihitung.';
        }

        if (! is_string($tanggal) || $tanggal === '' || ! is_numeric($ukuran)) {
            return 'Hitungan sistem tampil setelah tanggal dan ukuran diisi.';
        }

        $umur = Antropometri::umurBulan($record->tanggal_lahir, Carbon::parse($tanggal));
        $hasil = Antropometri::keterangan($indeks, $record->jenis_kelamin, $umur, (float) $ukuran);

        return $hasil === null
            ? "Umur {$umur} bulan di luar tabel standar. Pilih keterangannya."
            : "Hitungan sistem (umur {$umur} bulan): {$hasil}.";
    }

    /**
     * Aksi Riwayat: semua catatan pengukuran anak itu, terbaru dulu.
     */
    private function aksiRiwayat(): Action
    {
        return Action::make('riwayat')
            ->label('Riwayat')
            ->icon('lucide-history')
            ->modalHeading(fn (?Murid $record): string => 'Riwayat Pengukuran '.$record?->nama_lengkap)
            ->modalWidth(Width::TwoExtraLarge)
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup')
            ->modalContent(fn (Murid $record) => view('filament.rapor.riwayat-pengukuran', [
                'riwayat' => Pengukuran::query()->riwayat($record)->with('kelas')->get(),
                'grafik' => app(GrafikTumbuhKembang::class)->susun($record),
            ]));
    }
}
