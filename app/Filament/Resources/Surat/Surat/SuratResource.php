<?php

namespace App\Filament\Resources\Surat\Surat;

use App\Actions\Surat\HapusDrafSurat;
use App\Enums\Surat\StatusSurat;
use App\Enums\Surat\SumberDataSurat;
use App\Filament\Clusters\MenuSurat;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Surat\Surat\Pages\BuatSurat;
use App\Filament\Resources\Surat\Surat\Pages\DaftarSurat;
use App\Filament\Resources\Surat\Surat\Pages\LihatSurat;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\TabAsal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Pegawai;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Surat\BerkasWord;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Surat Keluar (alur 11, Task 14.31): arsip, pembuatan Draf dari berkas Word, penerbitan, dan unduhan. Aturannya ada
 * di app/Actions/Surat.
 */
class SuratResource extends Resource
{
    protected static ?string $model = Surat::class;

    protected static ?string $cluster = MenuSurat::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-send';

    protected static ?string $modelLabel = 'surat';

    protected static ?string $pluralModelLabel = 'Surat Keluar';

    protected static ?string $navigationLabel = 'Surat Keluar';

    protected static ?string $slug = 'keluar';

    protected static ?int $navigationSort = 1;

    /**
     * Formulir Buat Surat: jenis, murid atau pegawai, dan berkas Word bila jenisnya tanpa template. Kartu Penanda di kanan.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Section::make('Surat Baru')->icon('lucide-file-plus')
                ->description('Berkas Word Draf dibuat dari template jenis surat, atau dari berkas yang Anda unggah, lalu penanda datanya diisi. Nomor dan tanggal diisi saat terbit.')
                ->columnSpan(['default' => 1, 'lg' => 2])
                ->schema([
                    Select::make('jenis_surat_id')->label('Jenis Surat')->required()->live()
                        ->options(fn (): array => JenisSurat::query()->where('aktif', true)->orderBy('nama')->pluck('nama', 'id')->all())
                        ->helperText('Jenis surat dan templatenya diatur Admin di tab Jenis Surat.'),
                    Select::make('murid_id')->label('Murid')->searchable()
                        ->visible(fn (Get $get): bool => self::jenisTerpilih($get)?->sumber_data === SumberDataSurat::Murid)
                        ->required()
                        ->options(fn (): array => self::cariMurid(''))
                        ->getSearchResultsUsing(fn (string $search): array => self::cariMurid($search))
                        ->getOptionLabelUsing(fn (mixed $value): ?string => Murid::query()->find($value)?->nama_lengkap),
                    Select::make('pegawai_id')->label('Pegawai')->searchable()
                        ->visible(fn (Get $get): bool => self::jenisTerpilih($get)?->sumber_data === SumberDataSurat::Pegawai)
                        ->required()
                        ->options(fn (): array => Pegawai::query()->orderBy('nama')->pluck('nama', 'id')->all()),
                    self::unggahWord('berkas')->label('Berkas Word')->required()
                        ->visible(fn (Get $get): bool => ($jenis = self::jenisTerpilih($get)) !== null && $jenis->template === null)
                        ->helperText('Jenis surat ini tidak punya template. Berkas .docx, paling besar 5 MB, wajib memuat ${nomor}.'),
                ]),
            self::kartuPenanda(fn (Get $get): ?SumberDataSurat => self::jenisTerpilih($get)?->sumber_data),
        ]);
    }

    /**
     * Jenis surat yang dipilih di formulir Buat Surat.
     */
    private static function jenisTerpilih(Get $get): ?JenisSurat
    {
        return JenisSurat::query()->find((int) $get('jenis_surat_id'));
    }

    /**
     * Kotak unggah berkas Word surat (.docx, paling besar 5 MB). Isinya diperiksa lagi di server oleh BerkasWord.
     */
    public static function unggahWord(string $nama): FileUpload
    {
        return FileUpload::make($nama)
            ->acceptedFileTypes(['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'])
            ->maxSize(BerkasWord::BATAS_KB)
            ->storeFiles(false);
    }

    /**
     * Kartu Penanda: daftar penanda untuk sumber data yang dipilih, dengan tombol salin dan Unduh Contoh Template.
     *
     * @param  Closure(Get): ?SumberDataSurat  $sumber
     */
    public static function kartuPenanda(Closure $sumber): Section
    {
        return Section::make('Penanda')->icon('lucide-braces')->columnSpan(1)
            ->extraAttributes(['class' => 'telaga-kartu-penanda'])
            ->schema([
                View::make('filament.surat.daftar-penanda')->viewData(function (Get $get) use ($sumber): array {
                    $terpilih = $sumber($get);

                    return [
                        'sumber' => $terpilih,
                        'tautanContoh' => $terpilih === null ? null : route('jenis-surat.contoh', $terpilih->value),
                    ];
                }),
            ]);
    }

    /**
     * Berkas pertama dari isian unggah Filament, atau null.
     */
    public static function unggahan(mixed $isian): ?UploadedFile
    {
        return array_values(array_filter(Arr::wrap($isian), fn (mixed $berkas): bool => $berkas instanceof UploadedFile))[0] ?? null;
    }

    /**
     * Arsip surat: dapat dicari menurut nomor, jenis, murid, pegawai, dan disaring menurut tanggal.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean paling lama di atas, status akhir menurut waktunya, Semua menurut waktu dibuat (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'draf' => ['created_at', 'asc'],
                    'terbit' => ['terbit_pada', 'desc'],
                    'dibatalkan' => ['dibatalkan_pada', 'desc'],
                ], UrutKolom::menurutRumus('coalesce((select nama_lengkap from murid where murid.id = surat.murid_id), (select nama from pegawai where pegawai.id = surat.pegawai_id))')))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['jenis', 'murid', 'pegawai']))
                ->columns([
                    TextColumn::make('nomor')->label('Nomor')->placeholder('Belum bernomor')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('jenis.nama')->label('Jenis')->searchable()->sortable(),
                    TextColumn::make('perihal')->label('Murid atau Pegawai')
                        ->state(fn (Surat $surat): ?string => $surat->perihalNama())
                        ->placeholder('-')
                        ->searchable(query: fn (Builder $query, string $search): Builder => $query->where(fn (Builder $q) => $q
                            ->whereHas('murid', fn (Builder $murid) => $murid->where('nama_lengkap', 'like', "%{$search}%"))
                            ->orWhereHas('pegawai', fn (Builder $pegawai) => $pegawai->where('nama', 'like', "%{$search}%"))))
                        ->sortable(query: UrutKolom::menurutRumus('coalesce((select nama_lengkap from murid where murid.id = surat.murid_id), (select nama from pegawai where pegawai.id = surat.pegawai_id))')),
                    TextColumn::make('tanggal_surat')->label('Tanggal Surat')->date('d/m/Y')->placeholder('-')->sortable(),
                    TextColumn::make('status')->label('Status')->badge()
                        ->formatStateUsing(fn (StatusSurat $state): string => $state->label())
                        ->color(fn (StatusSurat $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('surat.status', StatusSurat::class)),
                    UrutanTab::kolomWaktu('created_at', 'Dibuat'),
                    UrutanTab::kolomWaktu('terbit_pada', 'Terbit'),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                ])
                ->filters([
                    SelectFilter::make('jenis_surat_id')->label('Jenis')
                        ->options(fn (): array => JenisSurat::query()->orderBy('nama')->pluck('nama', 'id')->all()),
                    Filter::make('tanggal_surat')
                        ->schema([
                            DatePicker::make('dari')->label('Tanggal Surat Dari')->native(false)->displayFormat('d/m/Y'),
                            DatePicker::make('sampai')->label('Sampai')->native(false)->displayFormat('d/m/Y')->tidakSebelum('dari'),
                        ])
                        ->query(fn (Builder $query, array $data): Builder => $query
                            ->when($data['dari'] ?? null, fn (Builder $q, string $dari) => $q->whereDate('tanggal_surat', '>=', $dari))
                            ->when($data['sampai'] ?? null, fn (Builder $q, string $sampai) => $q->whereDate('tanggal_surat', '<=', $sampai))),
                ]),
            [
                ViewAction::make()->url(fn (Surat $record, Table $table): string => TabAsal::tautan(LihatSurat::getUrl(['record' => $record]), $table)),
                Action::make('word')->label('Unduh Word')->icon('lucide-file-down')
                    ->url(fn (Surat $record): string => route('surat.word', $record)),
                DeleteAction::make()
                    ->visible(fn (Surat $record): bool => Gate::allows('delete', $record))
                    ->modalHeading('Hapus Draf ini?')
                    ->modalDescription('Draf yang dihapus tidak dapat dikembalikan.')
                    ->using(function (Surat $record): bool {
                        JalankanAksi::coba(fn () => app(HapusDrafSurat::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada surat')
            ->emptyStateDescription('Buat surat dengan tombol Buat Surat.');
    }

    /**
     * Daftar, buat, dan lihat.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarSurat::route('/'),
            'create' => BuatSurat::route('/buat'),
            'view' => LihatSurat::route('/{record}'),
        ];
    }

    /**
     * Murid untuk sumber data surat, paling banyak 50, menurut nama atau NIS.
     *
     * @return array<int, string>
     */
    private static function cariMurid(string $search): array
    {
        return Murid::query()
            ->where(fn (Builder $query) => $query->where('nama_lengkap', 'like', "%{$search}%")->orWhere('nis', 'like', "%{$search}%"))
            ->orderBy('nama_lengkap')->limit(50)->get()
            ->mapWithKeys(fn (Murid $murid): array => [$murid->id => $murid->nama_lengkap.($murid->nis === null ? '' : " ({$murid->nis})")])->all();
    }
}
