<?php

namespace App\Filament\Resources\Keuangan\Penagihan;

use App\Actions\Keuangan\BayarPenagihanDariTabungan;
use App\Actions\Keuangan\BuatPenagihan;
use App\Enums\Keuangan\KodeJenisTagihan;
use App\Enums\Keuangan\SifatTagihan;
use App\Filament\Clusters\MenuTagihan;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Keuangan\Penagihan\Pages\ManagePenagihan;
use App\Filament\Resources\Keuangan\SaldoTabungan\SaldoTabunganResource;
use App\Filament\Resources\Keuangan\Tagihan\TagihanResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\Nominal;
use App\Filament\Support\Notifikasi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\TahunAjaran;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Keuangan\JenisTagihan;
use App\Models\Keuangan\Penagihan;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Halaman Penagihan (alur 6): daftar pembuatan tagihan massal dan tombol Buat Penagihan untuk biaya kegiatan,
 * biaya lain, dan Daftar ulang. Semua aturan ada di App\Actions\Keuangan\BuatPenagihan.
 */
class PenagihanResource extends Resource
{
    protected static ?string $model = Penagihan::class;

    protected static ?string $cluster = MenuTagihan::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-layers';

    protected static ?string $modelLabel = 'tagihan massal';

    protected static ?string $pluralModelLabel = 'Tagihan Massal';

    protected static ?string $navigationLabel = 'Tagihan Massal';

    protected static ?string $slug = 'penagihan';

    protected static ?int $navigationSort = 2;

    /**
     * Isian penagihan massal: jenis sekali, nama, nominal, jatuh tempo, lalu sasaran (kelas, tingkat, atau daftar
     * murid). Daftar ulang tidak memilih sasaran, karena sasarannya otomatis.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        return [
            Select::make('jenis_tagihan_id')
                ->label('Jenis Tagihan')
                ->options(fn (): array => JenisTagihan::query()->dapatDitagih()->where('sifat', SifatTagihan::Sekali)->orderBy('id')->pluck('nama', 'id')->all())
                ->required()
                ->live()
                ->helperText(fn (Get $get): ?string => self::daftarUlang($get('jenis_tagihan_id'))
                    ? 'Penerima otomatis: murid Kelompok A, dan Kelompok B yang akan tinggal kelas, kecuali yang sudah ditagih.'
                    : null)
                ->afterStateUpdated(function (?string $state, Set $set): void {
                    $jenis = JenisTagihan::query()->find($state);
                    $set('nominal', $jenis?->nominal_bawaan);
                    $berikutnya = TahunAjaran::tujuanKenaikan();
                    $set('nama', $jenis?->kode === KodeJenisTagihan::DaftarUlang && $berikutnya !== null ? "Daftar Ulang {$berikutnya->nama}" : $jenis?->nama);
                }),
            TextInput::make('nama')
                ->label('Nama Tagihan Massal')
                ->required()
                ->maxLength(150)
                ->helperText('Nama yang tampil ke wali, misalnya "Outbound Semester Ganjil".')
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('nominal')
                ->label('Nominal per Murid')
                ->prefix('Rp')->mask(Nominal::topeng())->stripCharacters(Nominal::PEMISAH)
                ->integer()
                ->minValue(1)
                ->required()
                ->extraInputAttributes(ValidasiPeramban::atribut()),
            DatePicker::make('jatuh_tempo')
                ->label('Jatuh Tempo')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->required(),
            Select::make('sasaran')
                ->label('Ditagihkan Kepada')
                ->options([
                    BuatPenagihan::SASARAN_KELAS => 'Per kelas',
                    BuatPenagihan::SASARAN_TINGKAT => 'Per tingkat',
                    BuatPenagihan::SASARAN_MURID => 'Murid tertentu',
                ])
                ->default(BuatPenagihan::SASARAN_KELAS)
                ->selectablePlaceholder(false)
                ->required()
                ->live()
                ->visible(fn (Get $get): bool => ! self::daftarUlang($get('jenis_tagihan_id'))),
            Select::make('kelas_id')
                ->label('Kelas')
                ->multiple()
                ->options(fn (): array => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()?->id)->orderBy('nama')->pluck('nama', 'id')->all())
                ->required()
                ->helperText('Murid Aktif yang hari ini di kelas itu.')
                ->visible(fn (Get $get): bool => ! self::daftarUlang($get('jenis_tagihan_id')) && $get('sasaran') === BuatPenagihan::SASARAN_KELAS),
            Select::make('tingkat_id')
                ->label('Tingkat')
                ->options(fn (): array => Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all())
                ->required()
                ->helperText('Murid Aktif di semua kelas tingkat itu pada tahun ajaran Aktif.')
                ->visible(fn (Get $get): bool => ! self::daftarUlang($get('jenis_tagihan_id')) && $get('sasaran') === BuatPenagihan::SASARAN_TINGKAT),
            TagihanResource::pilihanMurid('murid_id', 'Murid', multiple: true)
                ->required()
                ->visible(fn (Get $get): bool => ! self::daftarUlang($get('jenis_tagihan_id')) && $get('sasaran') === BuatPenagihan::SASARAN_MURID),
        ];
    }

    /**
     * Apakah jenis yang dipilih adalah Daftar ulang.
     */
    private static function daftarUlang(mixed $idJenis): bool
    {
        return JenisTagihan::query()->find($idJenis)?->kode === KodeJenisTagihan::DaftarUlang;
    }

    /**
     * Daftar penagihan: nama, jenis, nominal, jatuh tempo, sasaran, jumlah tagihan, pembuat, dan tanggal dibuat.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('created_at', 'desc')
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['jenis', 'dibuatOleh']))
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('jenis.nama')->label('Jenis')->sortable(),
                    TagihanResource::kolomRupiah('nominal', 'Nominal'),
                    TextColumn::make('jatuh_tempo')->label('Jatuh Tempo')->date('d/m/Y')->sortable(),
                    TextColumn::make('sasaran')
                        ->label('Ditagihkan Kepada')
                        ->state(fn (Penagihan $record): string => $record->labelSasaran())
                        ->sortable(query: UrutKolom::menurutRumus("JSON_UNQUOTE(JSON_EXTRACT(sasaran, '$.label'))")),
                    TextColumn::make('tagihan_count')->label('Jumlah Tagihan')->counts('tagihan')->alignEnd()->sortable(),
                    TextColumn::make('dibuatOleh.nama')->label('Dibuat Oleh')->placeholder('Sistem')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    TextColumn::make('created_at')->label('Dibuat')->date('d/m/Y')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                ])
                ->filters([
                    SelectFilter::make('jenis_tagihan_id')->label('Jenis')->relationship('jenis', 'nama'),
                ]),
            [
                Action::make('lihatTagihan')
                    ->label('Lihat Tagihan')
                    ->icon('lucide-list')
                    ->url(fn (Penagihan $record): string => TagihanResource::getUrl('index', ['filters' => ['penagihan_id' => ['value' => $record->id]]])),
                Action::make('bayarDariTabungan')
                    ->label('Bayar dari Tabungan')
                    ->icon('lucide-piggy-bank')
                    ->visible(fn (Penagihan $record): bool => Gate::allows('tabungan.transaksi') && $record->tagihan()->belumLunas()->exists())
                    ->modalHeading(fn (Penagihan $record): string => "Bayar {$record->nama} dari Tabungan")
                    ->modalDescription('Setiap tagihan yang belum lunas dibayar dari tabungan muridnya, satu pembayaran per murid. Murid yang saldonya nol, saldonya kurang untuk tagihan yang tidak boleh dicicil, atau tagihannya masih punya bukti Menunggu verifikasi dilewati.')
                    ->modalSubmitActionLabel('Bayar dari Tabungan')
                    ->schema([
                        Select::make('akun_kas_id')
                            ->label('Akun Kas Tempat Uang Tabungan')
                            ->options(SaldoTabunganResource::pilihanAkun())
                            ->default(SaldoTabunganResource::akunBawaan())
                            ->required(),
                    ])
                    ->action(function (Penagihan $record, array $data): void {
                        $hasil = JalankanAksi::coba(fn () => app(BayarPenagihanDariTabungan::class)->handle(JalankanAksi::pelaku(), $record, $data['akun_kas_id'] ?? null));
                        $dilewati = count($hasil['dilewati']);

                        Notification::make()
                            ->title("{$hasil['dibayar']} murid dibayar dari tabungan".($dilewati > 0 ? ", {$dilewati} dilewati" : '').'.')
                            ->body($dilewati === 0 ? null : self::daftarDilewati($hasil['dilewati']))
                            ->when($dilewati === 0, fn (Notification $n) => $n->success(), fn (Notification $n) => Notifikasi::rinci($n->warning()))
                            ->send();
                    }),
            ],
        ), Datatable::MODE_IKON, 'penagihan')
            ->emptyStateHeading('Belum ada tagihan massal')
            ->emptyStateDescription('Buat tagihan untuk satu kelas, satu tingkat, atau beberapa murid sekaligus dengan tombol Buat Tagihan Massal.');
    }

    /**
     * Isi pesan Bayar dari Tabungan: murid yang dilewati sebagai daftar, satu murid per butir dengan nama tebal.
     *
     * @param  array<string, string>  $dilewati  nama murid => alasan
     */
    public static function daftarDilewati(array $dilewati): HtmlString
    {
        $butir = collect($dilewati)
            ->map(fn (string $alasan, string $nama): string => '<li><strong>'.e($nama).'</strong>: '.e($alasan).'</li>')
            ->implode('');

        return new HtmlString('<ul style="margin:0.25rem 0 0;padding-inline-start:1.1rem;list-style:disc;display:grid;gap:0.375rem">'.$butir.'</ul>');
    }

    /**
     * Hanya halaman daftar. Pembuatan memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManagePenagihan::route('/'),
        ];
    }
}
