<?php

namespace App\Filament\Resources\Keuangan\SaldoTabungan;

use App\Actions\Keuangan\BatalkanPenarikan;
use App\Actions\Keuangan\BatalkanSaldoAwalTabungan;
use App\Actions\Keuangan\BayarDariTabungan;
use App\Actions\Keuangan\TarikTabungan;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Keuangan\JenisMutasiTabungan;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\KunciPengaturan;
use App\Filament\Clusters\MenuTabungan;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\SaldoTabungan\Pages\ManageSaldoTabungan;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Murid;
use App\Models\Kesiswaan\PenempatanKelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\MutasiTabungan;
use App\Models\Keuangan\Tagihan;
use App\Models\Sistem\Akun;
use App\Policies\Keuangan\TabunganPolicy;
use App\Support\Keuangan\BukuTabungan;
use App\Support\Keuangan\PembagianTabungan;
use App\Support\Pengaturan;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

/**
 * Halaman Saldo Tabungan (spec 3.7): saldo setiap murid Aktif dan murid tidak aktif yang masih bersaldo, beserta
 * mutasi, setoran langsung, bayar tagihan, dan tarik tunai. Wali kelas hanya melihat murid kelasnya. Semua aturan ada
 * di App\Actions\Keuangan.
 */
class SaldoTabunganResource extends Resource
{
    protected static ?string $model = Murid::class;

    protected static ?string $cluster = MenuTabungan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-wallet';

    protected static ?string $modelLabel = 'saldo tabungan';

    protected static ?string $pluralModelLabel = 'Saldo Tabungan';

    protected static ?string $navigationLabel = 'Saldo Tabungan';

    protected static ?string $slug = 'saldo';

    protected static ?int $navigationSort = 1;

    /** Rumus saldo tabungan murid untuk kolom dan urut. */
    public const RUMUS_SALDO = 'COALESCE((SELECT t.saldo FROM tabungan t WHERE t.murid_id = murid.id), 0)';

    /** Rumus tanggal mutasi terakhir murid. */
    private const RUMUS_MUTASI = '(SELECT MAX(m.tanggal) FROM mutasi_tabungan m JOIN tabungan t ON t.id = m.tabungan_id WHERE t.murid_id = murid.id)';

    /** Rumus nama kelas murid pada tanggal ikatan, untuk urut. */
    private const RUMUS_KELAS = "COALESCE((SELECT k.nama FROM penempatan_kelas p JOIN kelas k ON k.id = p.kelas_id WHERE p.murid_id = murid.id AND p.tanggal_mulai <= ? AND (p.tanggal_selesai IS NULL OR p.tanggal_selesai >= ?) ORDER BY p.tanggal_mulai DESC LIMIT 1), '')";

    /**
     * Terbuka untuk pemegang `tabungan.lihat` atau `tabungan.lihat_kelas`.
     */
    public static function canViewAny(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && TabunganPolicy::bolehMelihat($akun);
    }

    /**
     * Murid tidak dibuat dari halaman ini.
     */
    public static function canCreate(): bool
    {
        return false;
    }

    /**
     * Murid yang saldonya boleh dilihat: Aktif, atau tidak aktif tetapi masih bersaldo, dalam batas data akun.
     *
     * @return Builder<Murid>
     */
    public static function getEloquentQuery(): Builder
    {
        $akun = Auth::user();

        return Murid::query()
            ->when($akun instanceof Akun, fn (Builder $q) => $q->tabunganDapatDilihatOleh($akun), fn (Builder $q) => $q->whereRaw('1 = 0'))
            ->where(fn (Builder $q) => $q->where('status', StatusMurid::Aktif)->orWhereRaw(self::RUMUS_SALDO.' > 0'))
            ->select('murid.*')
            ->selectRaw(self::RUMUS_SALDO.' AS saldo_tabungan')
            ->selectRaw(self::RUMUS_MUTASI.' AS mutasi_terakhir')
            ->with('penempatanHariIni.kelas');
    }

    /**
     * Kelas tahun ajaran Aktif yang muncul di saringan Kelas, sejalan dengan batas data daftar: semua kelas bagi pemegang
     * izin tabungan semua murid, dan hanya kelas yang diampu sebagai wali kelas bagi yang lain.
     *
     * @return array<int, string>
     */
    public static function pilihanKelas(): array
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun) {
            return [];
        }

        return Kelas::query()
            ->dapatDipilihOleh($akun, Izin::TabunganLihatKelas, hanyaWaliKelas: true)
            ->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)
            ->orderBy('nama')
            ->pluck('nama', 'id')
            ->all();
    }

    /**
     * Daftar saldo per murid dengan aksi tabungan.
     */
    public static function table(Table $table): Table
    {
        $hariIni = today()->toDateString();

        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama_lengkap')
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kelas')
                        ->label('Kelas')
                        ->state(fn (Murid $record): ?string => $record->penempatanHariIni?->kelas?->nama)
                        ->placeholder('-')
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_KELAS, [$hariIni, $hariIni])),
                    TextColumn::make('status')
                        ->label('Status Murid')
                        ->badge()
                        ->formatStateUsing(fn (StatusMurid $state): string => $state->label())
                        ->color(fn (StatusMurid $state): string => $state === StatusMurid::Aktif ? 'success' : 'gray')
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusMurid::class)),
                    TextColumn::make('saldo_tabungan')
                        ->label('Saldo')
                        ->formatStateUsing(fn (mixed $state): string => Rupiah::format((int) $state))
                        ->weight('bold')
                        ->extraAttributes(['class' => 'tabular-nums'])
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus(self::RUMUS_SALDO)),
                    TextColumn::make('mutasi_terakhir')
                        ->label('Mutasi Terakhir')
                        ->date('d/m/Y')
                        ->placeholder('-')
                        ->sortable(query: UrutKolom::menurutRumus('COALESCE('.self::RUMUS_MUTASI.", '1970-01-01')")),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->options(fn (): array => self::pilihanKelas())
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->whereIn(
                            'murid.id',
                            PenempatanKelas::query()->berlakuPada(now())->where('kelas_id', $data['value'])->select('murid_id'),
                        )),
                    Filter::make('tidak_aktif_bersaldo')
                        ->label('Tidak Aktif, Masih Bersaldo')
                        ->toggle()
                        ->query(fn (Builder $query): Builder => $query->where('status', '!=', StatusMurid::Aktif)->whereRaw(self::RUMUS_SALDO.' > 0')),
                ]),
            [
                self::aksiMutasi(),
                self::aksiBayarTagihan(),
                self::aksiTarik(),
                self::aksiBatalkanPenarikan(),
                self::aksiBatalkanSaldoAwal(),
            ],
        ), Datatable::MODE_IKON, 'saldo-tabungan')
            ->emptyStateHeading('Belum ada murid')
            ->emptyStateDescription('Saldo tampil untuk murid Aktif dan murid yang sudah tidak aktif tetapi masih bersaldo.');
    }

    /**
     * Jendela riwayat mutasi satu murid, dari yang paling baru.
     */
    private static function aksiMutasi(): Action
    {
        return Action::make('mutasi')
            ->label('Mutasi')
            ->icon('lucide-history')
            ->color('gray')
            ->modalHeading(fn (Murid $record): string => "Mutasi Tabungan {$record->nama_lengkap}")
            ->modalWidth(Width::ThreeExtraLarge)
            ->modalContent(fn (Murid $record): View => view('filament.keuangan.mutasi-tabungan', ['baris' => self::riwayat($record)]))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel('Tutup');
    }

    /**
     * Riwayat mutasi murid dengan saldo berjalan, terbaru di atas (lihat BukuTabungan::riwayat()).
     *
     * @return list<array{tanggal: string, jenis: string, keterangan: string, masuk: ?int, keluar: ?int, saldo: int, keadaan: ?string}>
     */
    public static function riwayat(Murid $murid): array
    {
        return app(BukuTabungan::class)->riwayat($murid);
    }

    /**
     * Pilihan akun kas aktif, untuk isian akun tempat uang tabungan.
     *
     * @return array<int, string>
     */
    public static function pilihanAkun(): array
    {
        return AkunKas::query()->where('aktif', true)->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * Akun kas tabungan bawaan di pengaturan, untuk isian awal.
     */
    public static function akunBawaan(): ?int
    {
        $id = app(Pengaturan::class)->ambil(KunciPengaturan::AkunKasTabunganBawaanId);

        return blank($id) ? null : (int) $id;
    }

    /**
     * Isian penerima uang tabungan (alur 7, Penarikan tunai): pilihan nama ayah, nama ibu, dan akun wali. Jika murid
     * belum punya satu pun, Bendahara mengetik nama penerima. Dipakai Tarik Tunai dan Serahkan.
     */
    public static function isianPenerima(Murid $murid, bool $wajib = true, string $nama = 'penerima', bool $tanpaLabel = false): Select|TextInput
    {
        $pilihan = $murid->pilihanPenerimaTabungan();

        if ($pilihan === []) {
            return TextInput::make($nama)
                ->label('Penerima')
                ->hiddenLabel($tanpaLabel)
                ->placeholder('Ketik nama penerima')
                ->maxLength(100)
                ->required($wajib)
                ->helperText($tanpaLabel ? null : 'Data ayah, ibu, dan akun wali belum ada, jadi ketik nama orang yang menerima uang.');
        }

        return Select::make($nama)
            ->label('Penerima')
            ->hiddenLabel($tanpaLabel)
            ->options(array_combine($pilihan, $pilihan))
            ->required($wajib)
            ->helperText($tanpaLabel ? null : 'Nama ayah, nama ibu, atau akun wali yang tertaut.');
    }

    /**
     * Jendela Bayar Tagihan dari tabungan satu murid.
     */
    private static function aksiBayarTagihan(): Action
    {
        return Action::make('bayarTagihan')
            ->label('Bayar Tagihan')
            ->icon('lucide-receipt')
            ->visible(fn (Murid $record): bool => Gate::allows('tabungan.transaksi') && (int) $record->getAttribute('saldo_tabungan') > 0)
            ->modalHeading(fn (Murid $record): string => "Bayar Tagihan dari Tabungan {$record->nama_lengkap}")
            ->modalDescription(fn (Murid $record): string => 'Saldo '.Rupiah::format((int) $record->getAttribute('saldo_tabungan')).'. Tagihan dibayar dari yang paling lama. Jika saldo tidak cukup, tagihan terakhir dibayar sebagian sebesar sisa saldo, dan sisanya dibayar wali seperti biasa. Pembayaran langsung Sah dan wali dikabari.')
            ->modalSubmitActionLabel('Bayar dari Tabungan')
            ->schema(fn (Murid $record): array => [
                CheckboxList::make('tagihan')
                    ->label('Tagihan')
                    ->options(PembagianTabungan::dapatDipotong($record)->orderBy('jatuh_tempo')->get()
                        ->mapWithKeys(fn (Tagihan $t): array => [$t->id => "{$t->label()} · sisa ".Rupiah::format($t->sisa())])->all())
                    ->required()
                    ->helperText('Tagihan yang masih punya bukti transfer Menunggu verifikasi tidak tampil.'),
                Select::make('akun_kas_id')
                    ->label('Akun Kas Tempat Uang Tabungan')
                    ->options(self::pilihanAkun())
                    ->default(self::akunBawaan())
                    ->required(),
            ])
            ->action(function (Murid $record, array $data): void {
                $pembayaran = JalankanAksi::coba(fn () => app(BayarDariTabungan::class)->handle(JalankanAksi::pelaku(), [...$data, 'murid_id' => $record->id]));
                Notification::make()->success()->title('Tagihan dibayar dari tabungan '.Rupiah::format($pembayaran->jumlah).'.')->body("Kuitansi {$pembayaran->nomor_kuitansi}.")->send();
            });
    }

    /**
     * Jendela Tarik Tunai. Untuk murid Aktif di luar bulan pembagian, tampil peringatan dan keterangan wajib.
     */
    private static function aksiTarik(): Action
    {
        $perluKeterangan = fn (Murid $record, mixed $tanggal): bool => app(TarikTabungan::class)->perluKeterangan($record, Carbon::parse(blank($tanggal) ? today() : $tanggal));

        return Action::make('tarik')
            ->label('Tarik Tunai')
            ->icon('lucide-vault')
            ->color('warning')
            ->visible(fn (Murid $record): bool => Gate::allows('tabungan.transaksi') && (int) $record->getAttribute('saldo_tabungan') > 0)
            ->modalHeading(fn (Murid $record): string => "Tarik Tunai Tabungan {$record->nama_lengkap}")
            ->modalDescription(fn (Murid $record): string => 'Saldo '.Rupiah::format((int) $record->getAttribute('saldo_tabungan')).'.')
            ->modalSubmitActionLabel('Catat Penarikan')
            ->schema(fn (Murid $record): array => [
                Callout::make('Bukan bulan pembagian tabungan')
                    ->description("{$record->nama_lengkap} masih Aktif. Penarikan di luar bulan pembagian tetap boleh, tetapi alasannya wajib diisi di keterangan.")
                    ->icon('lucide-triangle-alert')
                    ->warning()
                    ->visible(fn (Get $get): bool => $perluKeterangan($record, $get('tanggal'))),
                DatePicker::make('tanggal')->label('Tanggal')->native(false)->displayFormat('d/m/Y')->default(today())->maxDate(today())->required()->live(),
                Select::make('akun_kas_id')->label('Akun Kas')->options(self::pilihanAkun())->default(self::akunBawaan())->required(),
                TextInput::make('nominal')
                    ->label('Nominal')
                    ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                    ->integer()
                    ->minValue(1)
                    ->maxValue((int) $record->getAttribute('saldo_tabungan'))
                    // Angka batas ditulis sebagai Rupiah seperti di seluruh aplikasi (T10 Task 10.3).
                    ->validationMessages(['max' => 'Nominal tidak boleh lebih dari '.Rupiah::format((int) $record->getAttribute('saldo_tabungan')).'.'])
                    ->default((int) $record->getAttribute('saldo_tabungan'))
                    ->required()
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
                self::isianPenerima($record),
                Textarea::make('keterangan')
                    ->label('Keterangan')
                    ->maxLength(255)
                    ->rows(2)
                    ->required(fn (Get $get): bool => $perluKeterangan($record, $get('tanggal'))),
            ])
            ->action(function (Murid $record, array $data): void {
                JalankanAksi::coba(fn () => app(TarikTabungan::class)->handle(JalankanAksi::pelaku(), [...$data, 'murid_id' => $record->id]));
                Notification::make()->success()->title('Penarikan tabungan dicatat.')->send();
            });
    }

    /**
     * Jendela Batalkan Penarikan: memilih penarikan yang masih berlaku, lalu alasan.
     */
    private static function aksiBatalkanPenarikan(): Action
    {
        $penarikan = fn (Murid $murid): Builder => MutasiTabungan::query()
            ->whereHas('tabungan', fn (Builder $t) => $t->where('murid_id', $murid->id))
            ->where('jenis', JenisMutasiTabungan::Penarikan)
            ->whereNull('membatalkan_id')
            ->whereDoesntHave('pembalik');

        return Action::make('batalkanPenarikan')
            ->label('Batalkan Penarikan')
            ->icon('lucide-undo-2')
            ->color('danger')
            ->visible(fn (Murid $record): bool => Gate::allows('tabungan.batal') && $penarikan($record)->exists())
            ->modalHeading(fn (Murid $record): string => "Batalkan Penarikan {$record->nama_lengkap}")
            ->modalDescription('Saldo tabungan dan saldo akun kas kembali bertambah. Pembatalan dicatat di log.')
            ->modalSubmitActionLabel('Batalkan Penarikan')
            ->schema(fn (Murid $record): array => [
                Select::make('mutasi_id')
                    ->label('Penarikan')
                    ->options($penarikan($record)->orderByDesc('tanggal')->get()
                        ->mapWithKeys(fn (MutasiTabungan $m): array => [$m->id => "{$m->tanggal->format('d/m/Y')} · ".Rupiah::format($m->nominal)." · {$m->penerima}"])->all())
                    ->required(),
                Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->rows(2),
            ])
            ->action(function (Murid $record, array $data) use ($penarikan): void {
                $mutasi = $penarikan($record)->findOrFail($data['mutasi_id']);
                JalankanAksi::coba(fn () => app(BatalkanPenarikan::class)->handle(JalankanAksi::pelaku(), $mutasi, $data['alasan'] ?? null));
                Notification::make()->success()->title('Penarikan dibatalkan.')->send();
            });
    }

    /**
     * Jendela Batalkan Saldo Awal (spec 3.8): saldo awal hasil impor yang masih berlaku, dengan alasan. Setelah itu
     * saldo awal anak itu dapat diimpor ulang.
     */
    private static function aksiBatalkanSaldoAwal(): Action
    {
        $saldoAwal = fn (Murid $murid): Builder => MutasiTabungan::query()
            ->whereHas('tabungan', fn (Builder $t) => $t->where('murid_id', $murid->id))
            ->where('jenis', JenisMutasiTabungan::SaldoAwal)
            ->whereNull('membatalkan_id')
            ->whereDoesntHave('pembalik');

        return Action::make('batalkanSaldoAwal')
            ->label('Batalkan Saldo Awal')
            ->icon('lucide-rotate-ccw')
            ->color('danger')
            ->visible(fn (Murid $record): bool => Gate::allows('tabungan.batal') && $saldoAwal($record)->exists())
            ->modalHeading(fn (Murid $record): string => "Batalkan Saldo Awal {$record->nama_lengkap}")
            ->modalDescription(fn (Murid $record): string => 'Saldo awal '.Rupiah::format((int) $saldoAwal($record)->value('nominal')).' dibatalkan dengan catatan koreksi, lalu dapat diimpor ulang. Ditolak jika tabungannya sudah terpakai. Pembatalan dicatat di log.')
            ->modalSubmitActionLabel('Batalkan Saldo Awal')
            ->schema([
                Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->rows(2),
            ])
            ->action(function (Murid $record, array $data) use ($saldoAwal): void {
                JalankanAksi::coba(fn () => app(BatalkanSaldoAwalTabungan::class)->handle(JalankanAksi::pelaku(), $saldoAwal($record)->firstOrFail(), $data['alasan'] ?? null));
                Notification::make()->success()->title('Saldo awal dibatalkan.')->send();
            });
    }

    /**
     * Hanya halaman daftar.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageSaldoTabungan::route('/'),
        ];
    }
}
