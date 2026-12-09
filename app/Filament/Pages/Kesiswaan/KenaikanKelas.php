<?php

namespace App\Filament\Pages\Kesiswaan;

use App\Actions\Kesiswaan\DaftarKenaikanKelas;
use App\Actions\Kesiswaan\SimpanRencanaKenaikan;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Filament\Clusters\TahunAjaranDanKelas;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Kesiswaan\Kelas\KelasResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Sistem\Akun;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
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

/**
 * Halaman Kenaikan Kelas (alur 4, spec 2.6): ringkasan rencana per kelas tahun Aktif, dan jendela Atur Kenaikan
 * per kelas untuk memilih hasil dan kelas tujuan setiap murid. Rencana baru berlaku saat tahun tujuan diaktifkan.
 * Pemegang akademik.lihat hanya melihat. Semua aturan ada di App\Actions\Kesiswaan.
 */
class KenaikanKelas extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = TahunAjaranDanKelas::class;

    protected static ?string $title = 'Kenaikan Kelas';

    protected static ?string $navigationLabel = 'Kenaikan Kelas';

    protected static ?string $slug = 'kenaikan-kelas';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-trending-up';

    protected static ?int $navigationSort = 4;

    /**
     * Ringkasan per kelas, dihitung sekali per permintaan.
     *
     * @var array<int, array{murid: int, naik: int, tinggal_kelas: int, lulus: int, belum: int}>|null
     */
    private ?array $ringkasan = null;

    /**
     * Terbuka untuk pemegang izin akademik.lihat atau akademik.kelola.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && ($akun->can('akademik.lihat') || $akun->can('akademik.kelola'));
    }

    /**
     * Nama halaman pada rute di kartu judul.
     */
    public function getBreadcrumb(): string
    {
        return 'Kenaikan Kelas';
    }

    /**
     * Rute lengkap dengan Beranda di awal, seperti halaman daftar lain di panel staf.
     *
     * @return array<string|int, string>
     */
    public function getBreadcrumbs(): array
    {
        return [Beranda::getUrl() => 'Beranda'] + parent::getBreadcrumbs();
    }

    /**
     * Isi halaman: keterangan arah kenaikan, lalu tabel kelas.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make($this->judulKeterangan())
                ->description($this->isiKeterangan())
                ->icon('lucide-info')
                ->info(),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * Tabel kelas tahun Aktif dengan jumlah rencana per hasil, dan aksi Atur Kenaikan atau Lihat.
     */
    public function table(Table $table): Table
    {
        $asal = TahunAjaran::aktif();

        return Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => Kelas::query()
                    ->where('tahun_ajaran_id', $asal->id ?? 0)
                    ->with('tingkat'))
                ->defaultSort('nama')
                ->paginated(false)
                ->columns([
                    TextColumn::make('nama')->label('Kelas')->weight('bold')->sortable(),
                    TextColumn::make('tingkat.nama')->label('Tingkat')->sortable(query: KelasResource::urutTingkat()),
                    TextColumn::make('jumlah_murid')->label('Jumlah Murid')->state(fn (Kelas $kelas): int => $this->hitung($kelas, 'murid'))
                        ->sortable(query: $this->urutHitungan('murid')),
                    TextColumn::make('naik')->label('Naik')->state(fn (Kelas $kelas): int => $this->hitung($kelas, 'naik'))
                        ->sortable(query: $this->urutHitungan('naik')),
                    TextColumn::make('tinggal_kelas')->label('Tinggal Kelas')->state(fn (Kelas $kelas): int => $this->hitung($kelas, 'tinggal_kelas'))
                        ->sortable(query: $this->urutHitungan('tinggal_kelas')),
                    TextColumn::make('lulus')->label('Lulus')->state(fn (Kelas $kelas): int => $this->hitung($kelas, 'lulus'))
                        ->sortable(query: $this->urutHitungan('lulus')),
                    TextColumn::make('belum')
                        ->label('Belum Ditentukan')
                        ->state(fn (Kelas $kelas): int => $this->hitung($kelas, 'belum'))
                        ->color(fn (int $state): ?string => $state > 0 ? 'warning' : null)
                        ->sortable(query: $this->urutHitungan('belum')),
                ]),
            [
                $this->aksiAtur(),
                $this->aksiLihat(),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada kelas di tahun ajaran Aktif')
            ->emptyStateDescription('Kenaikan kelas diatur dari kelas tahun ajaran Aktif ke kelas tahun ajaran berikutnya.');
    }

    /**
     * Jendela Atur Kenaikan: hanya pemegang akademik.kelola, selama ada tahun tujuan yang Disiapkan.
     */
    private function aksiAtur(): Action
    {
        return Action::make('atur')
            ->label('Atur Kenaikan')
            ->icon('lucide-list-checks')
            ->visible(fn (): bool => $this->bolehMengatur())
            ->modalHeading(fn (Kelas $record): string => "Atur Kenaikan Kelas {$record->nama}")
            ->modalDescription(fn (Kelas $record): string => $this->petunjukJendela($record))
            ->modalWidth(Width::FourExtraLarge)
            ->modalSubmitActionLabel('Simpan Rencana')
            ->schema(fn (Kelas $record): array => $this->formulir($record))
            ->fillForm(fn (Kelas $record): array => $this->isianAwal($record))
            ->action(function (Kelas $record, array $data): void {
                $rencana = [];

                foreach ($data['murid'] ?? [] as $baris) {
                    $rencana[(int) $baris['murid_id']] = [
                        'hasil' => $baris['hasil'] ?? null,
                        'kelas_tujuan_id' => $baris['kelas_tujuan_id'] ?? null,
                    ];
                }

                $jumlah = JalankanAksi::coba(fn (): int => app(SimpanRencanaKenaikan::class)->handle(JalankanAksi::pelaku(), $record, $rencana));
                $this->ringkasan = null;

                Notification::make()
                    ->success()
                    ->title($jumlah === 0 ? 'Tidak ada rencana yang berubah.' : "Rencana kenaikan {$jumlah} murid disimpan.")
                    ->send();
            });
    }

    /**
     * Jendela yang sama tanpa tombol simpan, untuk pemegang izin lihat saja atau saat rencana tidak dapat diubah.
     */
    private function aksiLihat(): Action
    {
        return Action::make('lihat')
            ->modalSubmitActionLabel('Simpan Rencana')
            ->label('Lihat')
            ->icon('lucide-eye')
            ->visible(fn (): bool => ! $this->bolehMengatur() && $this->adaTujuan())
            ->modalHeading(fn (Kelas $record): string => "Kenaikan Kelas {$record->nama}")
            ->modalWidth(Width::FourExtraLarge)
            ->schema(fn (Kelas $record): array => $this->formulir($record))
            ->fillForm(fn (Kelas $record): array => $this->isianAwal($record, usulan: false))
            ->disabledForm()
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    /**
     * Isian jendela: kelas tujuan untuk semua (khusus tingkat yang naik) dan daftar murid dengan hasil dan kelas tujuan.
     *
     * @return array<int, mixed>
     */
    private function formulir(Kelas $asal): array
    {
        $daftar = app(DaftarKenaikanKelas::class);
        $tujuan = TahunAjaran::tujuanKenaikan();
        $kelasTujuan = $tujuan === null ? [] : $daftar->pilihanKelasTujuan($asal, $tujuan);
        $hasil = collect($daftar->pilihanHasil($asal))->mapWithKeys(fn (HasilKenaikan $h): array => [$h->value => $h->label()])->all();
        $akhir = $asal->tingkat->adalahAkhir();

        return [
            Select::make('kelas_semua')
                ->label('Kelas Tujuan untuk Semua')
                ->placeholder('Pilih kelas')
                ->options($kelasTujuan)
                ->visible(! $akhir)
                ->dehydrated(false)
                ->live()
                ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                    $murid = $get('murid');

                    if (blank($state) || ! is_array($murid)) {
                        return;
                    }

                    // Kunci baris jendela dipertahankan (array_map dengan satu larik menyimpan kuncinya).
                    $set('murid', array_map(
                        fn (array $baris): array => [...$baris, 'hasil' => HasilKenaikan::Naik->value, 'kelas_tujuan_id' => (int) $state],
                        $murid,
                    ));
                }),
            Repeater::make('murid')
                ->hiddenLabel()
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->table([
                    TableColumn::make('Nama Murid'),
                    TableColumn::make('Hasil'),
                    TableColumn::make('Kelas Tujuan'),
                ])
                ->schema([
                    Hidden::make('murid_id'),
                    TextInput::make('nama')->hiddenLabel()->disabled()->dehydrated(false),
                    Select::make('hasil')
                        ->hiddenLabel()
                        ->placeholder('Belum ditentukan')
                        ->options($hasil)
                        ->live()
                        ->afterStateUpdated(function (?string $state, Set $set): void {
                            if ($state === HasilKenaikan::Lulus->value) {
                                $set('kelas_tujuan_id', null);
                            }
                        }),
                    Select::make('kelas_tujuan_id')
                        ->hiddenLabel()
                        ->placeholder($akhir ? '-' : 'Pilih kelas')
                        ->options($kelasTujuan)
                        ->disabled(fn (Get $get): bool => in_array($get('hasil'), [null, '', HasilKenaikan::Lulus->value], true)),
                ]),
        ];
    }

    /**
     * Isian awal jendela: rencana yang tersimpan. Dengan `$usulan`, murid tanpa rencana diisi usulan: tingkat akhir
     * Lulus, selain itu Naik (kelas tujuan terisi jika pilihannya hanya satu).
     *
     * @return array<string, mixed>
     */
    private function isianAwal(Kelas $asal, bool $usulan = true): array
    {
        $daftar = app(DaftarKenaikanKelas::class);
        $tujuan = TahunAjaran::tujuanKenaikan();
        $kelasTujuan = $tujuan === null ? [] : $daftar->pilihanKelasTujuan($asal, $tujuan);
        $satuKelas = count($kelasTujuan) === 1 ? array_key_first($kelasTujuan) : null;
        $akhir = $asal->tingkat->adalahAkhir();

        $baris = $daftar->murid($asal, $tujuan)->map(function (Murid $murid) use ($usulan, $akhir, $satuKelas): array {
            $rencana = $murid->rencanaKenaikan->first();

            if ($rencana !== null) {
                return ['murid_id' => $murid->id, 'nama' => $murid->nama_lengkap, 'hasil' => $rencana->hasil->value, 'kelas_tujuan_id' => $rencana->kelas_tujuan_id];
            }

            return [
                'murid_id' => $murid->id,
                'nama' => $murid->nama_lengkap,
                'hasil' => ! $usulan ? null : ($akhir ? HasilKenaikan::Lulus->value : HasilKenaikan::Naik->value),
                'kelas_tujuan_id' => $usulan && ! $akhir ? $satuKelas : null,
            ];
        });

        return ['murid' => $baris->values()->all()];
    }

    /**
     * Petunjuk di atas daftar murid, berbeda untuk tingkat akhir dan tingkat yang naik.
     */
    private function petunjukJendela(Kelas $asal): string
    {
        if ($asal->tingkat->adalahAkhir()) {
            return "Murid {$asal->tingkat->nama} diusulkan Lulus. Ubah menjadi Tinggal kelas dan pilih kelasnya untuk murid yang tetap di {$asal->tingkat->nama}.";
        }

        $tingkat = $asal->tingkat->berikutnya()->nama ?? 'tingkat berikutnya';

        return "Murid {$asal->tingkat->nama} selalu naik ke {$tingkat}. Pilih kelas tujuan untuk semua sekaligus, lalu ubah murid tertentu bila perlu.";
    }

    /**
     * Rencana dapat diatur oleh pemegang akademik.kelola selama ada tahun Aktif dan tahun tujuan yang Disiapkan.
     */
    private function bolehMengatur(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('akademik.kelola') && $this->adaTujuan();
    }

    /**
     * Apakah tahun ajaran tujuan sudah ada. Dibaca sekali, karena ditanyakan oleh tombol di setiap baris.
     */
    private function adaTujuan(): bool
    {
        return once(fn (): bool => TahunAjaran::tujuanKenaikan() !== null);
    }

    /**
     * Satu angka ringkasan untuk satu kelas.
     */
    private function hitung(Kelas $kelas, string $kunci): int
    {
        return $this->ringkasan()[$kelas->id][$kunci] ?? 0;
    }

    /**
     * Ringkasan kenaikan per kelas (DaftarKenaikanKelas), dihitung sekali per permintaan.
     *
     * @return array<int, array{murid: int, naik: int, tinggal_kelas: int, lulus: int, belum: int}>
     */
    private function ringkasan(): array
    {
        if ($this->ringkasan === null) {
            $asal = TahunAjaran::aktif();
            $this->ringkasan = $asal === null ? [] : app(DaftarKenaikanKelas::class)->ringkasan($asal, TahunAjaran::tujuanKenaikan());
        }

        return $this->ringkasan;
    }

    /**
     * Urut kolom angka ringkasan: id kelas diurutkan menurut angka yang sama dengan yang tampil, sehingga aturan
     * hitungnya tidak ditulis ulang dalam SQL. Kelas tanpa murid dihitung 0.
     */
    private function urutHitungan(string $kunci): Closure
    {
        return UrutKolom::menurutDaftar('kelas.id', function () use ($kunci): array {
            $ringkasan = $this->ringkasan();
            $id = Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)->pluck('id')->all();
            usort($id, fn (int $a, int $b): int => ($ringkasan[$a][$kunci] ?? 0) <=> ($ringkasan[$b][$kunci] ?? 0));

            return $id;
        });
    }

    /**
     * Judul keterangan di atas tabel: arah kenaikan, atau apa yang perlu disiapkan dulu.
     */
    private function judulKeterangan(): string
    {
        $asal = TahunAjaran::aktif();
        $tujuan = TahunAjaran::tujuanKenaikan();

        return match (true) {
            $asal === null => 'Belum ada tahun ajaran Aktif',
            $tujuan === null => 'Tahun ajaran berikutnya belum dibuat',
            default => "Dari tahun ajaran {$asal->nama} ke {$tujuan->nama}",
        };
    }

    /**
     * Penjelasan keterangan di atas tabel.
     */
    private function isiKeterangan(): string
    {
        $asal = TahunAjaran::aktif();
        $tujuan = TahunAjaran::tujuanKenaikan();

        if ($asal === null) {
            return 'Kenaikan kelas diatur dari kelas tahun ajaran Aktif. Aktifkan tahun ajaran di halaman Tahun Ajaran lebih dulu.';
        }

        if ($tujuan === null) {
            return 'Buat tahun ajaran berikutnya di halaman Tahun Ajaran, beserta kelasnya, lalu atur kenaikan kelas di sini.';
        }

        $kelas = $tujuan->kelas()->exists()
            ? ''
            : " Tahun ajaran {$tujuan->nama} belum punya kelas. Tambah atau salin kelas lebih dulu.";

        return "Rencana kenaikan baru berlaku saat tahun ajaran {$tujuan->nama} diaktifkan. Sebelum itu, murid tetap di kelas lamanya.{$kelas}";
    }
}
