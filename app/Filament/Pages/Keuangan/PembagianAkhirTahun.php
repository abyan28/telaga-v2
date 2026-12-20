<?php

namespace App\Filament\Pages\Keuangan;

use App\Actions\Keuangan\SerahkanTabungan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Clusters\MenuTabungan;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Support\Keuangan\PembagianTabungan;
use App\Support\Pengaturan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\Support\Exceptions\Halt;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Halaman Pembagian Akhir Tahun (alur 7, Pembagian akhir tahun; spec 3.7): setiap anak bersaldo per kelas, dengan
 * usulan potongan tunggakan, uang yang diterima orang tua, aksi Atur Potongan dan Serahkan, serta cetak tanda terima.
 * Potongan yang diubah Bendahara disimpan di halaman sampai diserahkan; tidak ada tabel sendiri (db mutasi_tabungan).
 */
class PembagianAkhirTahun extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = MenuTabungan::class;

    protected static ?string $title = 'Pembagian Akhir Tahun';

    protected static ?string $navigationLabel = 'Pembagian Akhir Tahun';

    protected static ?string $slug = 'pembagian';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-gift';

    protected static ?int $navigationSort = 4;

    /** Nilai saringan kelas untuk murid yang sudah tidak aktif. */
    public const TIDAK_AKTIF = 'tidak_aktif';

    /** Rumus perkiraan potongan untuk urut: tunggakan, paling banyak sebesar saldo. */
    private const RUMUS_POTONGAN = 'LEAST('.SaldoTabunganResource::RUMUS_SALDO.", COALESCE((SELECT SUM(tg.nominal - tg.terbayar) FROM tagihan tg WHERE tg.murid_id = murid.id AND tg.status IN ('belum_dibayar', 'sebagian') AND tg.jatuh_tempo < ?), 0))";

    /**
     * Potongan yang diubah Bendahara: id murid ke daftar id tagihan.
     *
     * @var array<int|string, list<int>>
     */
    public array $potongan = [];

    /**
     * Terbuka untuk pemegang `tabungan.pembagian`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('tabungan.pembagian');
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
     * Isi halaman: peringatan di luar bulan pembagian, lalu tabel anak.
     */
    public function content(Schema $schema): Schema
    {
        $bulan = (int) app(Pengaturan::class)->ambil(KunciPengaturan::BulanPembagianTabungan);
        $nama = Carbon::create(2000, $bulan, 1)->locale('id')->translatedFormat('F');

        return $schema->components([
            Callout::make("Sekarang bukan bulan pembagian ({$nama})")
                ->description('Halaman ini tetap dapat dipakai, misalnya untuk murid yang pindah. Pastikan memang waktunya membagikan tabungan.')
                ->icon('lucide-triangle-alert')
                ->warning()
                ->visible(today()->month !== $bulan),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * Anak bersaldo lebih dari 0 dengan saldo, potongan, dan uang yang diterima.
     */
    public function table(Table $table): Table
    {
        $hariIni = today()->toDateString();

        $tabel = Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => Murid::query()
                    ->whereRaw(SaldoTabunganResource::RUMUS_SALDO.' > 0')
                    ->select('murid.*')
                    ->selectRaw(SaldoTabunganResource::RUMUS_SALDO.' AS saldo_tabungan')
                    ->with(['penempatanHariIni.kelas', 'tagihanDipotong.jenis']))
                ->defaultSort('nama_lengkap')
                ->paginated(false)
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kelas')
                        ->label('Kelas')
                        ->state(fn (Murid $record): string => $record->penempatanHariIni->kelas->nama ?? $record->status->label())
                        ->sortable(query: UrutKolom::menurutRumus("COALESCE((SELECT k.nama FROM penempatan_kelas p JOIN kelas k ON k.id = p.kelas_id WHERE p.murid_id = murid.id AND p.tanggal_mulai <= ? AND (p.tanggal_selesai IS NULL OR p.tanggal_selesai >= ?) ORDER BY p.tanggal_mulai DESC LIMIT 1), '')", [$hariIni, $hariIni])),
                    TextColumn::make('saldo_tabungan')
                        ->label('Saldo')
                        ->formatStateUsing(fn (mixed $state): string => Rupiah::format((int) $state))
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus(SaldoTabunganResource::RUMUS_SALDO)),
                    TextColumn::make('potongan')
                        ->label('Potongan')
                        ->state(fn (Murid $record): string => Rupiah::format(array_sum($this->rincianPotongan($record))))
                        ->description(fn (Murid $record): ?string => $this->labelPotongan($record))
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_POTONGAN, [$hariIni])),
                    TextColumn::make('diterima')
                        ->label('Diterima Orang Tua')
                        ->state(fn (Murid $record): string => Rupiah::format((int) $record->getAttribute('saldo_tabungan') - array_sum($this->rincianPotongan($record))))
                        ->weight('bold')
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus(SaldoTabunganResource::RUMUS_SALDO.' - '.self::RUMUS_POTONGAN, [$hariIni])),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->options(fn (): array => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)->orderBy('nama')->pluck('nama', 'id')->all()
                            + [self::TIDAK_AKTIF => 'Sudah tidak aktif'])
                        ->query(fn (Builder $query, array $data): Builder => self::saringKelas($query, $data['value'] ?? null)),
                ]),
            [
                $this->aksiAturPotongan(),
                $this->aksiSerahkan(),
            ],
        ), Datatable::MODE_IKON, 'pembagian-tabungan');

        return $tabel
            ->pushToolbarActions([$this->aksiSerahkanMassal()])
            ->emptyStateHeading('Tidak ada tabungan yang perlu dibagikan')
            ->emptyStateDescription('Semua anak di pilihan ini sudah bersaldo nol.');
    }

    /**
     * Saringan kelas: anak yang hari ini di kelas itu, atau anak yang sudah tidak aktif.
     *
     * @param  Builder<Murid>  $query
     * @return Builder<Murid>
     */
    public static function saringKelas(Builder $query, mixed $kelas): Builder
    {
        if (blank($kelas)) {
            return $query;
        }

        if ($kelas === self::TIDAK_AKTIF) {
            return $query->where('status', '!=', StatusMurid::Aktif);
        }

        return $query->whereHas('penempatan', fn (Builder $p) => $p->berlakuPada(now())->where('kelas_id', $kelas));
    }

    /**
     * Tombol Cetak Tanda Terima untuk anak di saringan kelas saat ini, dengan potongan yang tampil di halaman.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('cetak')
                ->label('Cetak Tanda Terima')
                ->icon('lucide-printer')
                ->color('gray')
                ->url(fn (): string => route('tabungan.pembagian.cetak', [
                    'kelas' => $this->tableFilters['kelas']['value'] ?? null,
                    'potongan' => array_map(fn (array $id): string => implode(',', $id), $this->potongan),
                ]), shouldOpenInNewTab: true),
        ];
    }

    /**
     * Tagihan yang dipotong untuk anak: ubahan Bendahara, atau usulan tunggakan.
     *
     * @return list<int>
     */
    private function tagihanPotongan(Murid $murid): array
    {
        return $this->potongan[$murid->id] ?? PembagianTabungan::usulanTagihan($murid);
    }

    /**
     * Potongan per tagihan untuk anak, dibatasi saldonya.
     *
     * @return array<int, int>
     */
    private function rincianPotongan(Murid $murid): array
    {
        return PembagianTabungan::potongan($murid, $this->tagihanPotongan($murid), (int) $murid->getAttribute('saldo_tabungan'));
    }

    /**
     * Nama tagihan yang dipotong, di bawah nominal potongan.
     */
    private function labelPotongan(Murid $murid): ?string
    {
        $rincian = $this->rincianPotongan($murid);

        return $rincian === [] ? null : $this->namaTagihan($murid, array_keys($rincian))->map(fn (string $nama): string => "{$nama} {$murid->nama_lengkap}")->implode(', ');
    }

    /**
     * Nama tagihan terpilih urut jatuh tempo, dari tagihan yang sudah dimuat bersama baris anak.
     *
     * @param  list<int>  $id
     * @return Collection<int, string>
     */
    private function namaTagihan(Murid $murid, array $id): Collection
    {
        $murid->loadMissing('tagihanDipotong.jenis');

        return $murid->tagihanDipotong->only($id)->sortBy('jatuh_tempo')->map(fn (Tagihan $t): string => $t->nama)->values()->toBase();
    }

    /**
     * Jendela Atur Potongan: memilih tagihan yang dipotong, termasuk yang belum jatuh tempo.
     */
    private function aksiAturPotongan(): Action
    {
        return Action::make('aturPotongan')
            ->label('Atur Potongan')
            ->icon('lucide-scissors')
            ->color('gray')
            ->modalHeading(fn (Murid $record): string => "Atur Potongan {$record->nama_lengkap}")
            ->modalDescription(fn (Murid $record): string => 'Saldo '.Rupiah::format((int) $record->getAttribute('saldo_tabungan')).'. Tagihan dipotong dari yang paling lama. Tagihan yang tidak boleh dicicil hanya dipotong jika saldo cukup melunasinya.')
            ->modalSubmitActionLabel('Simpan Potongan')
            ->schema(fn (Murid $record): array => [
                CheckboxList::make('tagihan')
                    ->label('Tagihan yang Dipotong')
                    ->options(PembagianTabungan::dapatDipotong($record)->orderBy('jatuh_tempo')->get()
                        ->mapWithKeys(fn (Tagihan $t): array => [$t->id => "{$t->nama} · jatuh tempo {$t->jatuh_tempo->format('d/m/Y')} · sisa ".Rupiah::format($t->sisa())])->all())
                    ->descriptions(self::keteranganPilihanPotongan($record, (int) $record->getAttribute('saldo_tabungan'))),
            ])
            ->fillForm(fn (Murid $record): array => ['tagihan' => $this->tagihanPotongan($record)])
            ->action(function (Murid $record, array $data): void {
                $this->potongan[$record->id] = array_values(array_map('intval', $data['tagihan'] ?? []));
                $rincian = $this->rincianPotongan($record);
                $tidakTerpotong = Tagihan::query()->with('jenis')->whereKey($this->potongan[$record->id])->orderBy('jatuh_tempo')->get()
                    ->reject(fn (Tagihan $t): bool => ($rincian[$t->id] ?? 0) > 0)
                    ->map(fn (Tagihan $t): string => $t->nama.($t->bolehDicicil() ? ' (sisa saldo sudah habis)' : ' (tidak boleh dicicil, dan sisa saldo belum cukup melunasinya)'));

                Notification::make()
                    ->title('Potongan '.$record->nama_lengkap.' menjadi '.Rupiah::format(array_sum($rincian)).'.')
                    ->when($tidakTerpotong->isEmpty(), fn (Notification $n) => $n->success(), fn (Notification $n) => Notifikasi::lama($n->warning()->body('Tidak terpotong: '.$tidakTerpotong->implode(', ').'.')))
                    ->send();
            });
    }

    /**
     * Keterangan di bawah pilihan Atur Potongan: tagihan yang tidak boleh dicicil dan sisanya melebihi saldo anak
     * tidak akan terpotong (alur 7, Bayar tagihan dari tabungan).
     *
     * @return array<int, string>
     */
    public static function keteranganPilihanPotongan(Murid $murid, int $saldo): array
    {
        return PembagianTabungan::dapatDipotong($murid)->get()
            ->filter(fn (Tagihan $t): bool => ! $t->bolehDicicil() && $t->sisa() > $saldo)
            ->mapWithKeys(fn (Tagihan $t): array => [$t->id => 'Tidak boleh dicicil, dan saldo '.Rupiah::format($saldo).' belum cukup melunasinya.'])
            ->all();
    }

    /**
     * Jendela Serahkan satu anak: akun kas dan penerima.
     */
    private function aksiSerahkan(): Action
    {
        return Action::make('serahkan')
            ->label('Serahkan')
            ->icon('lucide-hand-coins')
            ->color('success')
            ->modalHeading(fn (Murid $record): string => "Serahkan Tabungan {$record->nama_lengkap}")
            ->modalDescription(fn (Murid $record): string => 'Potongan '.Rupiah::format(array_sum($this->rincianPotongan($record))).' dicatat sebagai pembayaran dari tabungan. Sisanya, '
                .Rupiah::format((int) $record->getAttribute('saldo_tabungan') - array_sum($this->rincianPotongan($record))).', dicatat sebagai penarikan tunai.')
            ->modalSubmitActionLabel('Sudah Diserahkan')
            ->schema(fn (Murid $record): array => [
                Select::make('akun_kas_id')->label('Akun Kas')->options(SaldoTabunganResource::pilihanAkun())->default(SaldoTabunganResource::akunBawaan())->required(),
                SaldoTabunganResource::isianPenerima($record, (int) $record->getAttribute('saldo_tabungan') > array_sum($this->rincianPotongan($record))),
            ])
            ->action(function (Murid $record, array $data): void {
                $hasil = JalankanAksi::coba(fn () => $this->serahkan($record, $data));
                Notification::make()->success()->title("Tabungan {$record->nama_lengkap} diserahkan.")->body('Diterima orang tua '.Rupiah::format($hasil['diterima']).'.')->send();
            });
    }

    /**
     * Aksi massal Serahkan: satu akun kas untuk semua, dan penerima per anak.
     */
    private function aksiSerahkanMassal(): BulkAction
    {
        return BulkAction::make('serahkanMassal')
            ->label('Serahkan')
            ->icon('lucide-hand-coins')
            ->modalHeading('Serahkan Tabungan Anak yang Dicentang')
            ->modalDescription('Potongan setiap anak dicatat sebagai pembayaran dari tabungan, dan sisanya sebagai penarikan tunai.')
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalSubmitActionLabel('Sudah Diserahkan')
            ->schema(fn (Collection $records): array => [
                Select::make('akun_kas_id')->label('Akun Kas')->options(SaldoTabunganResource::pilihanAkun())->default(SaldoTabunganResource::akunBawaan())->required(),
                Repeater::make('anak')
                    ->hiddenLabel()
                    ->addable(false)
                    ->deletable(false)
                    ->reorderable(false)
                    ->table([TableColumn::make('Nama Murid'), TableColumn::make('Diterima'), TableColumn::make('Penerima')])
                    ->schema([
                        Hidden::make('murid_id'),
                        TextInput::make('nama')->hiddenLabel()->disabled()->dehydrated(false),
                        TextInput::make('diterima')->hiddenLabel()->disabled()->dehydrated(false),
                        // Satu sel untuk kolom Penerima: tabel Repeater hanya merender komponen sebanyak kolomnya, jadi pilihan
                        // dan isian ketik dibungkus satu kelompok.
                        Group::make([
                            Select::make('penerima')
                                ->hiddenLabel()
                                ->visible(fn (Get $get): bool => $this->pilihanPenerimaBaris($records, $get) !== [])
                                ->options(fn (Get $get): array => array_combine($this->pilihanPenerimaBaris($records, $get), $this->pilihanPenerimaBaris($records, $get))),
                            // Murid tanpa data ayah, ibu, dan akun wali: nama penerima diketik (alur 7, Penarikan tunai).
                            TextInput::make('penerima_ketik')
                                ->hiddenLabel()
                                ->placeholder('Ketik nama penerima')
                                ->maxLength(100)
                                ->visible(fn (Get $get): bool => $this->pilihanPenerimaBaris($records, $get) === []),
                        ]),
                    ]),
            ])
            ->fillForm(fn (Collection $records): array => [
                'akun_kas_id' => SaldoTabunganResource::akunBawaan(),
                'anak' => $records->map(fn (Murid $murid): array => [
                    'murid_id' => $murid->id,
                    'nama' => $murid->nama_lengkap,
                    'diterima' => Rupiah::format((int) $murid->getAttribute('saldo_tabungan') - array_sum($this->rincianPotongan($murid))),
                    'penerima' => $murid->pilihanPenerimaTabungan()[0] ?? null,
                ])->values()->all(),
            ])
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                $kode = (string) Str::uuid();
                $berhasil = 0;
                $gagal = [];

                foreach ($data['anak'] ?? [] as $baris) {
                    $murid = $records->firstWhere('id', (int) $baris['murid_id']);

                    if (! $murid instanceof Murid) {
                        continue;
                    }

                    try {
                        JalankanAksi::coba(fn () => $this->serahkan($murid, ['akun_kas_id' => $data['akun_kas_id'] ?? null, 'penerima' => $baris['penerima'] ?? $baris['penerima_ketik'] ?? null], $kode));
                        $berhasil++;
                    } catch (Halt) {
                        $gagal[] = $murid->nama_lengkap;
                    }
                }

                Notification::make()
                    ->title("{$berhasil} anak diserahkan".($gagal === [] ? '.' : ', '.count($gagal).' gagal: '.implode(', ', $gagal).'.'))
                    ->when($gagal === [], fn (Notification $n) => $n->success(), fn (Notification $n) => Notifikasi::rinci($n->warning()))
                    ->send();
            });
    }

    /**
     * Pilihan penerima murid di satu baris jendela Serahkan massal.
     *
     * @param  Collection<int, Murid>  $records
     * @return list<string>
     */
    private function pilihanPenerimaBaris(Collection $records, Get $get): array
    {
        $murid = $records->firstWhere('id', (int) $get('murid_id'));

        return $murid instanceof Murid ? $murid->pilihanPenerimaTabungan() : [];
    }

    /**
     * Menyerahkan tabungan satu anak dengan potongan yang tampil, lalu melupakan ubahan potongannya.
     *
     * @param  array<string, mixed>  $data
     * @return array{potongan: int, diterima: int}
     */
    private function serahkan(Murid $murid, array $data, ?string $kode = null): array
    {
        $hasil = app(SerahkanTabungan::class)->handle(JalankanAksi::pelaku(), $murid, [
            'tagihan' => array_keys($this->rincianPotongan($murid)),
            'akun_kas_id' => $data['akun_kas_id'] ?? null,
            'penerima' => $data['penerima'] ?? null,
        ], $kode);
        unset($this->potongan[$murid->id]);

        return $hasil;
    }
}
