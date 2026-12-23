<?php

namespace App\Filament\Pages\Kesiswaan;

use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Kesiswaan\Murid\MuridResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use App\Support\Kesiswaan\KelengkapanMurid;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Resources\Concerns\HasTabs;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Url;
use UnitEnum;

/**
 * Halaman Kelengkapan Data murid Aktif (alur 5, Task 14.23): kartu kemajuan dengan kotak Menunggu Sekolah dan Menunggu
 * Wali, daftar murid yang belum lengkap bertab, dan bagian lipat Rincian per Isian. Petugas pemegang `murid.ubah` melihat
 * semua kelas; wali kelas pemegang `murid.ubah_kelas` melihat kelas yang diwalikannya saja. Semua hitungan ada di
 * App\Support\Kesiswaan\KelengkapanMurid, dan halaman ini tidak mengubah data.
 */
class KelengkapanData extends Page implements HasTable
{
    use HasTabs;
    use InteractsWithTable;

    /** Paling banyak isian yang tampil per baris kolom Belum Terisi sebelum "+N lainnya". */
    public const MAKS_ISIAN_TAMPIL = 3;

    protected static ?string $title = 'Kelengkapan Data';

    protected static ?string $slug = 'kelengkapan-data';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-clipboard-check';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?int $navigationSort = 2;

    /** Tab tabel murid: semua, menunggu sekolah, atau menunggu wali. */
    #[Url(as: 'tab')]
    public ?string $activeTab = null;

    /** Kunci isian yang dipilih dari Rincian per Isian untuk menyaring tabel, atau kosong. */
    #[Url(as: 'isian')]
    public ?string $isian = null;

    /** @var array<string, array{murid: int, wajibLengkap: int, semuaLengkap: int, lengkap: int, menungguSekolah: int, menungguWali: int, keduanya: int}> ringkasan per batas kelas */
    private array $ringkasanTersimpan = [];

    /**
     * Terbuka untuk pemegang `murid.ubah`, dan untuk wali kelas pemegang `murid.ubah_kelas` yang hari ini mewalikan
     * kelas. Guru pendamping tidak.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun) {
            return false;
        }

        return match ($akun->lingkupIzin(Izin::MuridUbahKelas)) {
            LingkupData::Semua => true,
            LingkupData::Kelas => $akun->kelasWaliHariIni() !== [],
            null => false,
        };
    }

    /**
     * Memilih tab bawaan saat halaman dibuka.
     */
    public function mount(): void
    {
        $this->loadDefaultActiveTab();

        if ($this->isian !== null && ! in_array($this->isian, array_column(KelengkapanMurid::isianDitunggu(), 'kunci'), true)) {
            $this->isian = null;
        }
    }

    /**
     * Kelas yang dibatasi untuk wali kelas, atau null bagi petugas yang melihat semua kelas.
     *
     * @return list<int>|null
     */
    public function kelasWali(): ?array
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun || $akun->lingkupIzin(Izin::MuridUbahKelas) === LingkupData::Semua) {
            return null;
        }

        return $akun->kelasWaliHariIni();
    }

    /**
     * Apakah halaman dibuka dalam tampilan wali kelas.
     */
    public function tampilanWaliKelas(): bool
    {
        return $this->kelasWali() !== null;
    }

    /**
     * Nama kelas yang diwalikan, dipisah koma.
     */
    public function namaKelasWali(): string
    {
        $kelas = $this->kelasWali() ?? [];

        return $kelas === [] ? '' : Kelas::query()->whereKey($kelas)->orderBy('nama')->pluck('nama')->implode(', ');
    }

    /**
     * Judul: "Kelengkapan Data Kelas A1" untuk wali kelas.
     */
    public function getTitle(): string|Htmlable
    {
        return $this->tampilanWaliKelas() ? 'Kelengkapan Data Kelas '.$this->namaKelasWali() : 'Kelengkapan Data';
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
     * Batas kelas hitungan: kelas wali kelas, atau kelas yang disaring petugas, atau semua.
     *
     * @return int|list<int>|null
     */
    public function batasKelas(): int|array|null
    {
        $wali = $this->kelasWali();

        if ($wali !== null) {
            return $wali;
        }

        $nilai = $this->tableFilters['kelas']['value'] ?? null;

        return blank($nilai) ? null : (int) $nilai;
    }

    /**
     * Ringkasan untuk kartu kemajuan dan jumlah tab, dibaca sekali per permintaan.
     *
     * @return array{murid: int, wajibLengkap: int, semuaLengkap: int, lengkap: int, menungguSekolah: int, menungguWali: int, keduanya: int}
     */
    public function ringkasan(): array
    {
        $batas = $this->batasKelas();

        return $this->ringkasanTersimpan[json_encode($batas)] ??= (new KelengkapanMurid)->ringkasan($batas);
    }

    /**
     * Menyaring tabel murid ke yang isian ini kosong (dari Rincian per Isian). Mengeklik isian yang sama melepasnya.
     */
    public function saringIsian(?string $kunci): void
    {
        $sah = in_array($kunci, array_column(KelengkapanMurid::isianDitunggu(), 'kunci'), true);
        $this->isian = ! $sah || $this->isian === $kunci ? null : $kunci;
        $this->resetPage();
    }

    /**
     * Nama isian yang sedang menyaring tabel.
     */
    public function namaIsianDisaring(): ?string
    {
        foreach (KelengkapanMurid::isianDitunggu() as $isian) {
            if ($isian['kunci'] === $this->isian) {
                return $isian['nama'];
            }
        }

        return null;
    }

    /**
     * Tab Semua, Menunggu Sekolah, dan Menunggu Wali, dengan jumlah dari ringkasan.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $ringkasan = $this->ringkasan();
        $sekolah = KelengkapanMurid::rumusDitunggu(KelengkapanMurid::OLEH_SEKOLAH);
        $wali = KelengkapanMurid::rumusDitunggu(KelengkapanMurid::OLEH_WALI);

        return [
            'semua' => Tab::make('Semua')->badge($ringkasan['murid'] - $ringkasan['lengkap']),
            'sekolah' => Tab::make('Menunggu Sekolah')->badge($ringkasan['menungguSekolah'])->modifyQueryUsing(fn (Builder $query) => $query->whereRaw("{$sekolah} > 0")),
            'wali' => Tab::make('Menunggu Wali')->badge($ringkasan['menungguWali'])->modifyQueryUsing(fn (Builder $query) => $query->whereRaw("{$wali} > 0")),
        ];
    }

    /**
     * Isi halaman: kartu kemajuan, tabel murid, lalu Rincian per Isian.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.pages.kesiswaan.kelengkapan-kemajuan')->viewData(fn (): array => [
                'ringkasan' => $this->ringkasan(),
                'waliKelas' => $this->tampilanWaliKelas(),
                'namaKelas' => $this->tampilanWaliKelas() ? $this->namaKelasWali() : null,
            ]),
            Grid::make(1)->extraAttributes(['class' => 'telaga-kelengkapan'])->schema([
                View::make('filament.pages.kesiswaan.kelengkapan-saringan')
                    ->visible(fn (): bool => $this->isian !== null)
                    ->viewData(fn (): array => ['nama' => $this->namaIsianDisaring()]),
                EmbeddedTable::make(),
            ]),
            View::make('filament.pages.kesiswaan.kelengkapan-rincian')->viewData(fn (): array => [
                'rincian' => $this->rincianIsian(),
                'dipilih' => $this->isian,
                'waliKelas' => $this->tampilanWaliKelas(),
                'namaKelas' => $this->tampilanWaliKelas() ? $this->namaKelasWali() : null,
            ]),
        ]);
    }

    /**
     * Isian ditunggu yang masih kosong, terbanyak dulu.
     *
     * @return list<array{kunci: string, nama: string, kelompok: string, oleh: string, kosong: int, terisi: int, berlaku: int}>
     */
    public function rincianIsian(): array
    {
        $ditunggu = array_column(KelengkapanMurid::isianDitunggu(), 'kunci');
        $hasil = array_values(array_filter(
            (new KelengkapanMurid)->hitungan($this->batasKelas()),
            fn (array $baris): bool => $baris['kosong'] > 0 && in_array($baris['kunci'], $ditunggu, true),
        ));

        usort($hasil, fn (array $a, array $b): int => $b['kosong'] <=> $a['kosong']);

        return array_map(fn (array $b): array => [
            'kunci' => $b['kunci'], 'nama' => $b['nama'], 'kelompok' => $b['kelompok'], 'oleh' => $b['oleh'],
            'kosong' => $b['kosong'], 'terisi' => $b['terisi'], 'berlaku' => $b['berlaku'],
        ], $hasil);
    }

    /**
     * Daftar murid Aktif yang belum lengkap: isian wajib atau NISN masih kosong.
     */
    public function table(Table $table): Table
    {
        $rumusWajib = KelengkapanMurid::rumusKosong(true);
        $rumusUtama = KelengkapanMurid::rumusDitunggu();
        $tanggal = today()->toDateString();
        $kelasHariIni = "COALESCE((SELECT k.nama FROM penempatan_kelas p JOIN kelas k ON k.id = p.kelas_id WHERE p.murid_id = murid.id AND p.tanggal_mulai <= ? AND (p.tanggal_selesai IS NULL OR p.tanggal_selesai >= ?) ORDER BY p.tanggal_mulai DESC LIMIT 1), '')";
        $waliKelas = $this->tampilanWaliKelas();
        $lengkapi = $this->aksiLengkapi();

        $tabel = Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => (new KelengkapanMurid)->kueriMurid($this->batasKelas())
                    ->with('penempatanHariIni.kelas')
                    ->whereRaw("{$rumusUtama} > 0")
                    ->when($this->isian !== null, fn (Builder $q) => $q->whereRaw(KelengkapanMurid::rumusKosongIsian((string) $this->isian))))
                ->modifyQueryUsing($this->modifyQueryWithActiveTab(...))
                ->defaultSort(fn (Builder $query): Builder => $query->orderByRaw("{$rumusWajib} DESC")->orderByRaw("{$rumusUtama} DESC")->orderBy('murid.nama_lengkap'))
                ->columns([
                    TextColumn::make('nama_lengkap')
                        ->label('Murid')
                        ->weight('bold')
                        ->searchable()
                        ->sortable()
                        ->description(fn (Murid $record): ?string => ($n = self::opsionalKosong($record)) > 0 ? "+{$n} isian opsional kosong" : null),
                    TextColumn::make('kelas')
                        ->label('Kelas')
                        ->visible(! $waliKelas)
                        ->state(fn (Murid $record): string => $record->penempatanHariIni->kelas->nama ?? 'Tanpa kelas')
                        ->sortable(query: UrutKolom::menurutRumus($kelasHariIni, [$tanggal, $tanggal])),
                    TextColumn::make('kosong_utama')
                        ->label('Isian Wajib Kosong')
                        ->badge()
                        ->color(fn (Murid $record): string => (int) $record->getAttribute('kosong_wajib') > 0 ? 'danger' : 'warning')
                        ->alignCenter()
                        ->sortable(query: UrutKolom::menurutRumus($rumusUtama)),
                    ViewColumn::make('belum_terisi')
                        ->label('Belum Terisi')
                        ->view('filament.pages.kesiswaan.kelengkapan-belum-terisi')
                        ->state(fn (Murid $record): array => self::belumTerisi($record))
                        ->sortable(query: UrutKolom::menurutRumus(KelengkapanMurid::rumusDitunggu(KelengkapanMurid::OLEH_SEKOLAH))),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->visible(! $waliKelas)
                        ->options(fn (): array => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)->orderBy('nama')->pluck('nama', 'id')->all())
                        ->query(fn (Builder $query): Builder => $query),
                    Filter::make('belum_nisn')
                        ->label('Belum Punya NISN')
                        ->toggle()
                        ->query(fn (Builder $query): Builder => $query->where(fn (Builder $kosong) => $kosong->whereNull('murid.nisn')->orWhere('murid.nisn', ''))),
                ]),
            [$lengkapi],
        ), Datatable::MODE_IKON, 'kelengkapan-data')
            ->emptyStateHeading($this->isian !== null ? 'Tidak ada murid dengan isian ini kosong' : 'Semua isian sudah lengkap')
            ->emptyStateDescription($waliKelas ? 'Tidak ada murid Aktif di kelas Anda yang datanya belum lengkap.' : 'Tidak ada murid Aktif yang datanya belum lengkap.');

        // Tombol Lengkapi berlabel (rancangan kelompok 15), bukan ikon seperti aksi baris lain.
        $lengkapi->button()->size('sm')->icon(null)->tooltip(null)->extraAttributes(['class' => 'telaga-kelengkapan-lengkapi']);

        return $tabel;
    }

    /**
     * Jumlah isian opsional yang kosong, tanpa NISN karena NISN sudah disebut di Belum Terisi.
     */
    public static function opsionalKosong(Murid $record): int
    {
        $kunci = explode('|', (string) $record->getAttribute('kosong_daftar'));

        return (int) $record->getAttribute('kosong_opsional') - (in_array(KelengkapanMurid::KUNCI_NISN, $kunci, true) ? 1 : 0);
    }

    /**
     * Isian ditunggu yang kosong pada satu murid, dikelompokkan menurut yang melengkapi.
     *
     * @return array{sekolah: list<array{nama: string, nisn: bool}>, wali: list<array{nama: string, nisn: bool}>}
     */
    public static function belumTerisi(Murid $record): array
    {
        $kunci = explode('|', (string) $record->getAttribute('kosong_daftar'));
        $hasil = [KelengkapanMurid::OLEH_SEKOLAH => [], KelengkapanMurid::OLEH_WALI => []];

        foreach (KelengkapanMurid::isianDitunggu() as $isian) {
            if (in_array($isian['kunci'], $kunci, true)) {
                $nisn = $isian['kunci'] === KelengkapanMurid::KUNCI_NISN;
                $hasil[$isian['oleh']][] = ['nama' => $nisn ? 'NISN · menunggu EMIS' : $isian['nama'], 'nisn' => $nisn];
            }
        }

        // NISN di akhir baris Diisi Sekolah, setelah isian wajib.
        usort($hasil[KelengkapanMurid::OLEH_SEKOLAH], fn (array $a, array $b): int => $a['nisn'] <=> $b['nisn']);

        return $hasil;
    }

    /**
     * Tombol Lengkapi: membuka halaman Ubah Murid. Di ponsel berlabel "Lengkapi Data Murid" selebar kartu.
     */
    private function aksiLengkapi(): Action
    {
        return Action::make('lengkapi')
            ->label(new HtmlString('Lengkapi<span class="telaga-kelengkapan-ponsel"> Data Murid</span>'))
            ->color('gray')
            ->url(fn (Murid $record): string => MuridResource::getUrl('edit', ['record' => $record]));
    }
}
