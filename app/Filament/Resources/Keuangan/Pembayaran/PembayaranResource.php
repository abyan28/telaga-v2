<?php

namespace App\Filament\Resources\Keuangan\Pembayaran;

use App\Actions\Keuangan\BatalkanPembayaran;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\JenisAkunKas;
use App\Enums\Keuangan\KanalPembayaran;
use App\Enums\Keuangan\MetodePembayaran;
use App\Enums\Keuangan\StatusPembayaran;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Filament\Clusters\MenuPembayaran;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\ManagePembayaran;
use App\Filament\Resources\Keuangan\Pembayaran\Pages\VerifikasiPembayaran;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\PilihanBank;
use App\Filament\Support\TabAsal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Murid;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\Pembayaran;
use App\Models\Keuangan\Tagihan;
use App\Models\Ppdb\Pendaftaran;
use App\Support\Ekspor\DataLengkap\DataLengkapPembayaran;
use App\Support\Keuangan\AturanPembayaran;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\PembagianPembayaran;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Daftar Pembayaran (alur 6): semua pembayaran, Catat Pembayaran, rincian, verifikasi bukti, dan pembatalan.
 * Pemegang `pembayaran.lihat` hanya melihat. Semua aturan ada di App\Actions\Keuangan.
 */
class PembayaranResource extends Resource
{
    protected static ?string $model = Pembayaran::class;

    protected static ?string $cluster = MenuPembayaran::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-hand-coins';

    protected static ?string $modelLabel = 'pembayaran';

    protected static ?string $pluralModelLabel = 'Pembayaran';

    protected static ?string $navigationLabel = 'Daftar Pembayaran';

    protected static ?string $slug = 'daftar-pembayaran';

    protected static ?int $navigationSort = 1;

    /**
     * Isian Catat Pembayaran: murid, tagihan keluarga yang belum lunas, jumlah, metode, tanggal, akun, dan pembagian
     * yang terisi otomatis dari usulan setiap kali tagihan atau jumlah berubah.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Select::make('murid_id')
                ->label('Murid atau Pendaftar')
                ->required()
                ->searchable()
                ->options(fn (): array => self::cariPembayar(''))
                ->getSearchResultsUsing(fn (string $search): array => self::cariPembayar($search))
                ->getOptionLabelUsing(fn (mixed $value): ?string => self::labelPembayar((string) $value))
                ->helperText('Hanya murid atau pendaftar PPDB yang punya tagihan belum lunas. Tagihan saudara yang satu wali ikut tampil.')
                ->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('tagihan', []);
                    $set('pembagian', []);
                }),
            CheckboxList::make('tagihan')
                ->label('Tagihan')
                ->required()
                ->options(fn (Get $get): array => filled($get('murid_id')) ? self::pilihanTagihan((string) $get('murid_id')) : [])
                // Tagihan yang buktinya masih Menunggu verifikasi tidak dapat dicentang, sama seperti di Bayar dari Tabungan (T12 Task 10.3).
                ->disableOptionWhen(fn (string $value): bool => in_array((int) $value, self::idTagihanMenunggu([(int) $value]), true))
                ->visible(fn (Get $get): bool => filled($get('murid_id')))
                ->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::isiDariTagihan($get, $set)),
            TextInput::make('jumlah')
                ->label('Jumlah')
                ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                ->integer()
                ->minValue(1)
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Get $get, Set $set) => self::isiPembagian($get, $set))
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            Radio::make('metode')
                ->label('Metode')
                ->options([MetodePembayaran::Tunai->value => 'Tunai', MetodePembayaran::Transfer->value => 'Transfer'])
                ->default(MetodePembayaran::Tunai->value)
                ->inline()
                ->required()
                ->live(),
            DatePicker::make('tanggal_bayar')
                ->label('Tanggal Bayar')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->default(fn (): string => today()->toDateString())
                ->maxDate(fn (): string => today()->toDateString())
                ->required()
                ->helperText('Tanggal transfer atau tanggal uang tunai diterima.'),
            Select::make('akun_kas_id')
                ->label('Rekening Tujuan')
                ->options(fn (): array => AkunKas::query()->aktif()->where('jenis', JenisAkunKas::Bank)->orderBy('nama')->get()
                    ->mapWithKeys(fn (AkunKas $akun): array => [$akun->id => $akun->labelPilihan()])->all())
                ->required()
                ->visible(fn (Get $get): bool => $get('metode') === MetodePembayaran::Transfer->value),
            ...PilihanBank::isian('bank_asal', 'Bank Asal', denganDompet: true, tampil: fn (Get $get): bool => $get('metode') === MetodePembayaran::Transfer->value),
            Repeater::make('pembagian')
                ->label('Pembagian ke Tagihan')
                ->helperText('Diisi otomatis mulai dari tagihan paling lama. Ubah jika perlu. Isi 0 agar tagihan tidak ikut dibayar.')
                ->schema([
                    Hidden::make('tagihan_id'),
                    TextInput::make('label')->label('Tagihan')->disabled()->dehydrated(false),
                    TextInput::make('jumlah')->label('Bagian')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(0)->required()->extraInputAttributes(ValidasiPeramban::atribut()),
                ])
                ->columns(2)
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->visible(fn (Get $get): bool => filled($get('tagihan'))),
            Textarea::make('keterangan')
                ->label('Keterangan')
                ->maxLength(255)
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Isian Catat Sebelum Tanggal Mulai (spec 4.4): pendaftaran peralihan, tagihannya yang belum lunas, jumlah, metode,
     * tanggal dari buku lama, dan pembagian. Tanpa rekening tujuan, karena tidak dicatat di kas.
     *
     * @return array<int, mixed>
     */
    public static function formulirSebelumMulai(): array
    {
        return [
            Select::make('pendaftaran_id')
                ->label('Pendaftar Formulir Kertas')
                ->required()
                ->options(fn (): array => self::pilihanPeralihan())
                ->searchable()
                ->helperText('Hanya pendaftaran formulir kertas yang masih punya tagihan belum lunas.')
                ->live()
                ->afterStateUpdated(function (Set $set): void {
                    $set('tagihan', []);
                    $set('pembagian', []);
                }),
            CheckboxList::make('tagihan')
                ->label('Tagihan')
                ->required()
                ->options(fn (Get $get): array => filled($get('pendaftaran_id')) ? self::pilihanTagihanPeralihan((int) $get('pendaftaran_id')) : [])
                ->visible(fn (Get $get): bool => filled($get('pendaftaran_id')))
                ->live()
                ->afterStateUpdated(fn (Get $get, Set $set) => self::isiDariTagihan($get, $set)),
            TextInput::make('jumlah')
                ->label('Jumlah')
                ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                ->integer()
                ->minValue(1)
                ->required()
                ->live(onBlur: true)
                ->afterStateUpdated(fn (Get $get, Set $set) => self::isiPembagian($get, $set))
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            Radio::make('metode')
                ->label('Metode')
                ->options([MetodePembayaran::Tunai->value => 'Tunai', MetodePembayaran::Transfer->value => 'Transfer'])
                ->default(MetodePembayaran::Tunai->value)
                ->inline()
                ->required()
                ->live(),
            DatePicker::make('tanggal_bayar')
                ->label('Tanggal Bayar')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->maxDate(fn (): ?string => app(BukuKas::class)->tanggalMulai()?->subDay()->toDateString())
                ->validationMessages(['before_or_equal' => 'Tanggal bayar harus sebelum tanggal mulai pembukuan (lihat keterangan di bawah isian).'])
                ->required()
                // Menyebut tanggalnya agar jelas sampai kapan boleh dipilih (T6 Task 10.3).
                ->helperText(function (): string {
                    $mulai = app(BukuKas::class)->tanggalMulai();

                    return 'Tanggal bayar dari buku lama, sebelum tanggal mulai pembukuan'.($mulai !== null ? ' ('.$mulai->format('d/m/Y').'), jadi paling lambat '.$mulai->subDay()->format('d/m/Y') : '').'.';
                }),
            ...PilihanBank::isian('bank_asal', 'Bank Asal', denganDompet: true, tampil: fn (Get $get): bool => $get('metode') === MetodePembayaran::Transfer->value),
            Repeater::make('pembagian')
                ->label('Pembagian ke Tagihan')
                ->helperText('Diisi otomatis mulai dari tagihan paling lama. Ubah jika perlu. Isi 0 agar tagihan tidak ikut dibayar.')
                ->schema([
                    Hidden::make('tagihan_id'),
                    TextInput::make('label')->label('Tagihan')->disabled()->dehydrated(false),
                    TextInput::make('jumlah')->label('Bagian')->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)->integer()->minValue(0)->required()->extraInputAttributes(ValidasiPeramban::atribut()),
                ])
                ->columns(2)
                ->addable(false)
                ->deletable(false)
                ->reorderable(false)
                ->visible(fn (Get $get): bool => filled($get('tagihan'))),
            Textarea::make('keterangan')
                ->label('Keterangan')
                ->maxLength(255)
                ->placeholder('Misalnya nomor kuitansi kertas')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
        ];
    }

    /**
     * Pendaftaran peralihan yang masih punya tagihan belum lunas, misalnya "Budi · Pendaftaran 2027-0001".
     *
     * @return array<int, string>
     */
    public static function pilihanPeralihan(): array
    {
        return Pendaftaran::query()
            ->where('jenis', JenisPendaftaran::Peralihan)
            ->whereHas('tagihan', fn (Builder $q) => $q->belumLunas())
            ->orderBy('nama_lengkap')
            ->get()
            ->mapWithKeys(fn (Pendaftaran $p): array => [$p->id => $p->nama_lengkap.' · '.($p->nomor === null ? 'Belum dikirim' : "Pendaftaran {$p->nomor}")])
            ->all();
    }

    /**
     * Tagihan belum lunas satu pendaftaran peralihan, urut dari yang paling lama.
     *
     * @return array<int, string>
     */
    public static function pilihanTagihanPeralihan(int $idPendaftaran): array
    {
        $tagihan = Tagihan::query()
            ->where('pendaftaran_id', $idPendaftaran)
            ->whereHas('pendaftaran', fn (Builder $q) => $q->where('jenis', JenisPendaftaran::Peralihan))
            ->belumLunas()
            ->with(['murid', 'pendaftaran', 'jenis'])
            ->get();

        return PembagianPembayaran::urutkan($tagihan)
            ->mapWithKeys(fn (Tagihan $t): array => [$t->id => self::labelTagihan($t)])
            ->all();
    }

    /**
     * Nama murid dan NIS untuk pilihan.
     */
    private static function labelMurid(Murid $murid): string
    {
        $catatan = $murid->status === StatusMurid::Aktif ? '' : " ({$murid->status->label()})";

        return $murid->nama_lengkap.($murid->nis ? " · NIS {$murid->nis}" : '').$catatan;
    }

    /**
     * Hasil cari pilihan pembayar: murid yang punya tagihan belum lunas (nilai id murid) dan pendaftar PPDB yang biaya
     * pendaftarannya belum lunas dan belum menjadi murid (nilai `p:` dan id pendaftaran), spec 4.3.
     *
     * @return array<int|string, string>
     */
    private static function cariPembayar(string $search): array
    {
        $murid = Murid::query()
            ->where(fn (Builder $q) => $q->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nis', 'like', "{$search}%"))
            ->whereHas('tagihan', fn (Builder $q) => $q->belumLunas())
            ->orderBy('nama_lengkap')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Murid $murid): array => [$murid->id => self::labelMurid($murid)]);

        $pendaftar = Pendaftaran::query()
            ->where(fn (Builder $q) => $q->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nomor', 'like', "%{$search}%"))
            ->whereHas('tagihan', fn (Builder $q) => $q->whereNull('murid_id')->belumLunas())
            ->orderBy('nama_lengkap')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Pendaftaran $p): array => ['p:'.$p->id => self::labelPendaftar($p)]);

        // Paling banyak 50 pilihan, dan pendaftar PPDB tidak tersingkir oleh murid.
        return $murid->take(50 - $pendaftar->count())->all() + $pendaftar->all();
    }

    /**
     * Label pilihan pembayar dari nilainya (id murid, atau `p:` dan id pendaftaran).
     */
    private static function labelPembayar(string $nilai): ?string
    {
        if (str_starts_with($nilai, 'p:')) {
            $pendaftaran = Pendaftaran::query()->find((int) substr($nilai, 2));

            return $pendaftaran ? self::labelPendaftar($pendaftaran) : null;
        }

        return ($murid = Murid::query()->find((int) $nilai)) ? self::labelMurid($murid) : null;
    }

    /**
     * Nama anak dan nomor pendaftaran untuk pilihan, misalnya "Budi · Pendaftaran 2027-0001".
     */
    private static function labelPendaftar(Pendaftaran $pendaftaran): string
    {
        return "{$pendaftaran->nama_lengkap} · Pendaftaran {$pendaftaran->nomor}";
    }

    /**
     * Pilihan tagihan belum lunas, urut dari yang paling lama: milik murid dan saudaranya yang satu wali, atau biaya
     * pendaftaran PPDB yang belum punya murid jika nilainya berawalan `p:`.
     *
     * @return array<int, string>
     */
    public static function pilihanTagihan(string $pilihan): array
    {
        $kueri = str_starts_with($pilihan, 'p:')
            ? Tagihan::query()->whereNull('murid_id')->where('pendaftaran_id', (int) substr($pilihan, 2))->belumLunas()
            : AturanPembayaran::tagihanKeluarga((int) $pilihan);
        $tagihan = $kueri->with(['murid', 'pendaftaran', 'jenis'])->get();
        $menunggu = self::idTagihanMenunggu($tagihan->modelKeys());

        return PembagianPembayaran::urutkan($tagihan)
            ->mapWithKeys(fn (Tagihan $t): array => [$t->id => self::labelTagihan($t).(in_array($t->id, $menunggu, true) ? ', bukti menunggu verifikasi' : '')])
            ->all();
    }

    /**
     * Id tagihan di antara yang diberikan yang punya bukti transfer Menunggu verifikasi, jadi belum dapat dibayar
     * langsung sebelum buktinya disahkan atau ditolak.
     *
     * @param  array<int, int|string>  $idTagihan
     * @return array<int, int>
     */
    public static function idTagihanMenunggu(array $idTagihan): array
    {
        return Tagihan::query()
            ->whereKey($idTagihan)
            ->whereHas('pembagian.pembayaran', fn (Builder $q) => $q->where('status', StatusPembayaran::MenungguVerifikasi))
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    /**
     * Label tagihan: nama, murid, jatuh tempo, sisa, dan tanda jika tidak boleh dicicil.
     */
    public static function labelTagihan(Tagihan $tagihan): string
    {
        $cicil = $tagihan->bolehDicicil() ? '' : ', bayar penuh';

        return "{$tagihan->nama} · {$tagihan->namaAnak()} · jatuh tempo {$tagihan->jatuh_tempo->format('d/m/Y')} · sisa ".Rupiah::format($tagihan->sisa()).$cicil;
    }

    /**
     * Setelah tagihan dicentang: Jumlah terisi total sisa tagihan yang dicentang dan setiap bagian terisi sebesar
     * sisanya (Task 14.10, catatan 193). Mengecilkan Jumlah sesudahnya menghitung ulang bagian dari tagihan paling
     * lama (`isiPembagian`). Tanpa tagihan yang dicentang, Jumlah dikosongkan.
     */
    private static function isiDariTagihan(Get $get, Set $set): void
    {
        $tagihan = Tagihan::query()->whereKey((array) ($get('tagihan') ?? []))->get();
        $total = (int) $tagihan->sum(fn (Tagihan $t): int => $t->sisa());

        $set('jumlah', $total > 0 ? $total : null);
        self::isiPembagian($get, $set, $total);
    }

    /**
     * Mengisi ulang tabel pembagian dari usulan (tagihan paling lama lebih dulu). Jumlah yang dibagi diambil dari isian
     * Jumlah, kecuali diberikan (setelah Jumlah baru saja diisi otomatis).
     */
    private static function isiPembagian(Get $get, Set $set, ?int $jumlah = null): void
    {
        $tagihan = Tagihan::query()->with(['jenis', 'murid', 'pendaftaran'])->whereKey((array) ($get('tagihan') ?? []))->get();
        $usulan = PembagianPembayaran::usulan($tagihan, $jumlah ?? (int) $get('jumlah'));

        $set('pembagian', PembagianPembayaran::urutkan($tagihan)
            ->map(fn (Tagihan $t): array => [
                'tagihan_id' => $t->id,
                'label' => "{$t->nama} · {$t->namaAnak()} (sisa ".Rupiah::format($t->sisa()).')',
                'jumlah' => $usulan[$t->id] ?? 0,
            ])
            ->values()
            ->all());
    }

    /**
     * Pembagian dari isian tabel menjadi id tagihan ke jumlah.
     *
     * @param  array<array-key, mixed>|null  $baris
     * @return array<int, mixed>
     */
    public static function pembagianDariIsian(?array $baris): array
    {
        return collect($baris ?? [])
            ->filter(fn (mixed $satu): bool => is_array($satu) && isset($satu['tagihan_id']))
            ->mapWithKeys(fn (array $satu): array => [(int) $satu['tagihan_id'] => $satu['jumlah'] ?? 0])
            ->all();
    }

    /**
     * Daftar pembayaran: tanggal bayar, murid, jumlah, cara, metode, akun kas, kuitansi, dan status.
     */
    public static function table(Table $table): Table
    {
        $namaMurid = UrutKolom::menurutSubkueri(fn () => DB::table('pembayaran_tagihan')
            ->join('tagihan', 'tagihan.id', '=', 'pembayaran_tagihan.tagihan_id')
            ->leftJoin('murid', 'murid.id', '=', 'tagihan.murid_id')
            ->leftJoin('pendaftaran', 'pendaftaran.id', '=', 'tagihan.pendaftaran_id')
            ->whereColumn('pembayaran_tagihan.pembayaran_id', 'pembayaran.id')
            ->selectRaw('MIN(COALESCE(murid.nama_lengkap, pendaftaran.nama_lengkap))'));

        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean paling lama di atas, status akhir menurut waktunya, Semua menurut waktu dibuat (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'menunggu_verifikasi' => ['created_at', 'asc'],
                    'sah' => ['sah_pada', 'desc'],
                    'ditolak' => ['ditolak_pada', 'desc'],
                    'dibatalkan' => ['dibatalkan_pada', 'desc'],
                ], $namaMurid))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['tagihan.murid', 'tagihan.pendaftaran', 'akunKas', 'dicatatOleh.peran']))
                ->columns([
                    TextColumn::make('tanggal_bayar')->label('Tanggal Bayar')->date('d/m/Y')->sortable(),
                    TextColumn::make('murid')
                        ->label('Murid')
                        ->weight('bold')
                        ->state(fn (Pembayaran $record): string => $record->namaMurid())
                        ->searchable(query: fn (Builder $query, string $search): Builder => $query->whereHas('tagihan', fn (Builder $t) => $t
                            ->whereHas('murid', fn (Builder $q) => $q->where('nama_lengkap', 'like', "%{$search}%"))
                            ->orWhereHas('pendaftaran', fn (Builder $q) => $q->where('nama_lengkap', 'like', "%{$search}%"))))
                        ->sortable(query: $namaMurid),
                    TagihanResource::kolomRupiah('jumlah', 'Jumlah'),
                    TextColumn::make('kanal')
                        ->label('Kanal')
                        ->badge()
                        ->state(fn (Pembayaran $record): string => KanalPembayaran::dari($record)->label())
                        ->color(fn (Pembayaran $record): string => KanalPembayaran::dari($record)->warna())
                        ->sortable(query: UrutKolom::menurutRumus(KanalPembayaran::rumusSql())),
                    TextColumn::make('metode')
                        ->label('Metode')
                        ->toggleable()
                        ->formatStateUsing(fn (MetodePembayaran $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('metode', MetodePembayaran::class)),
                    TextColumn::make('akunKas.nama')->label('Akun Kas')->placeholder('-')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    UrutanTab::kolomWaktu('created_at', 'Dibuat'),
                    UrutanTab::kolomWaktu('sah_pada', 'Disahkan'),
                    UrutanTab::kolomWaktu('ditolak_pada', 'Ditolak'),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                    TextColumn::make('nomor_kuitansi')->label('Kuitansi')->placeholder('-')->searchable()->sortable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPembayaran $state): string => $state->label())
                        ->color(fn (StatusPembayaran $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusPembayaran::class)),
                ])
                ->filters([
                    SelectFilter::make('kanal')
                        ->label('Kanal')
                        ->options(KanalPembayaran::pilihan())
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query
                            : $query->whereRaw(KanalPembayaran::rumusSql().' = ?', [$data['value']])),
                    SelectFilter::make('metode')->label('Metode')->options(MetodePembayaran::pilihan()),
                    SelectFilter::make('akun_kas_id')->label('Akun Kas')->relationship('akunKas', 'nama'),
                ]),
            [
                Action::make('periksa')
                    ->label('Periksa')
                    ->icon('lucide-scan-search')
                    ->visible(fn (Pembayaran $record): bool => Gate::allows('verifikasi', $record))
                    ->url(fn (Pembayaran $record, Table $table): string => TabAsal::tautan(VerifikasiPembayaran::getUrl(['record' => $record]), $table)),
                Action::make('rincian')
                    ->label('Rincian')
                    ->icon('lucide-eye')
                    ->modalHeading(fn (Pembayaran $record): string => 'Rincian Pembayaran '.($record->nomor_kuitansi ?? Rupiah::format($record->jumlah)))
                    ->modalContent(fn (Pembayaran $record) => view('filament.keuangan.rincian-pembayaran', ['pembayaran' => $record->load(['tagihan.murid', 'tagihan.pendaftaran', 'akunKas', 'dicatatOleh.peran', 'diverifikasiOleh', 'dibatalkanOleh'])]))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('kuitansi')
                    ->label('Kuitansi')
                    ->icon('lucide-receipt')
                    ->visible(fn (Pembayaran $record): bool => Gate::allows('kuitansi', $record))
                    ->url(fn (Pembayaran $record): string => route('kuitansi', $record), shouldOpenInNewTab: true),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('lucide-ban')
                    ->color('danger')
                    ->visible(fn (Pembayaran $record): bool => Gate::allows('batalkan', $record))
                    ->modalHeading(fn (Pembayaran $record): string => trim('Batalkan Pembayaran '.($record->nomor_kuitansi ?? '')).'?')
                    ->modalDescription(fn (Pembayaran $record): string => 'Pembayaran '.Rupiah::format($record->jumlah)." untuk {$record->namaMurid()} tidak dihapus, tetapi berstatus Dibatalkan, dan status tagihannya dihitung ulang. Catat ulang jika perlu.")
                    ->schema([
                        Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    ])
                    ->modalCancelActionLabel('Kembali')
                    ->modalSubmitActionLabel('Batalkan Pembayaran')
                    ->action(function (Pembayaran $record, array $data): void {
                        JalankanAksi::coba(fn () => app(BatalkanPembayaran::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                        Notification::make()->success()->title('Pembayaran dibatalkan.')->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'pembayaran', new DataLengkapPembayaran)
            ->emptyStateHeading('Belum ada pembayaran')
            ->emptyStateDescription('Pembayaran tunai dicatat lewat Catat Pembayaran. Bukti transfer dari wali muncul di sini untuk diperiksa.');
    }

    /**
     * Halaman daftar dan halaman verifikasi bukti transfer.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePembayaran::route('/'),
            'verifikasi' => VerifikasiPembayaran::route('/{record}/verifikasi'),
        ];
    }
}
