<?php

namespace App\Filament\Resources\Surat\Surat;

use App\Actions\Surat\HapusDrafSurat;
use App\Enums\Surat\StatusSurat;
use App\Enums\Surat\SumberDataSurat;
use App\Enums\Surat\UkuranKertas;
use App\Filament\Clusters\MenuSurat;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Surat\Surat\Pages\BuatSurat;
use App\Filament\Resources\Surat\Surat\Pages\DaftarSurat;
use App\Filament\Resources\Surat\Surat\Pages\LihatSurat;
use App\Filament\Resources\Surat\Surat\Pages\UbahSurat;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\EditorSurat;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\TabAsal;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Pegawai;
use App\Models\Surat\JenisSurat;
use App\Models\Surat\Surat;
use App\Support\Surat\IsianSurat;
use App\Support\Surat\PratinjauSurat;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Surat Keluar (alur 11): arsip, pembuatan Draf, penerbitan, dan unduhan. Aturannya ada di app/Actions/Surat.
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
     * Jenis surat yang dipilih di formulir Draf baru.
     */
    private static function sumberTerpilih(Get $get): ?SumberDataSurat
    {
        return JenisSurat::query()->find((int) $get('jenis_surat_id'))?->sumber_data;
    }

    /**
     * Formulir Draf baru (pilih jenis dan orangnya) serta formulir ubah (isi dan kertas).
     */
    public static function form(Schema $schema): Schema
    {
        // Isian di kiri, panel Pratinjau di kanan (ui 2).
        return $schema->columns(1)->components([
            Grid::make(1)->extraAttributes(['class' => 'telaga-berpratinjau'])->schema([
                Group::make([
                    Section::make('Surat Baru')->icon('lucide-file-plus')->visibleOn('create')
                        ->description('Template diisi otomatis dengan data yang dipilih. Isinya masih dapat diubah sebelum diterbitkan.')
                        ->schema([
                            Select::make('jenis_surat_id')->label('Jenis Surat')->required()->live()
                                ->options(fn (): array => JenisSurat::query()->where('aktif', true)->orderBy('nama')->pluck('nama', 'id')->all())
                                ->helperText('Jenis surat dan templatenya diatur Admin di tab Jenis Surat.'),
                            Select::make('murid_id')->label('Murid')->searchable()
                                ->visible(fn (Get $get): bool => self::sumberTerpilih($get) === SumberDataSurat::Murid)
                                ->required()
                                ->options(fn (): array => self::cariMurid(''))
                                ->getSearchResultsUsing(fn (string $search): array => self::cariMurid($search))
                                ->getOptionLabelUsing(fn (mixed $value): ?string => Murid::query()->find($value)?->nama_lengkap)
                                ->live(),
                            Select::make('pegawai_id')->label('Pegawai')->searchable()
                                ->visible(fn (Get $get): bool => self::sumberTerpilih($get) === SumberDataSurat::Pegawai)
                                ->required()
                                ->options(fn (): array => Pegawai::query()->orderBy('nama')->pluck('nama', 'id')->all())
                                ->live(),
                        ]),
                    Section::make('Isi Surat')->icon('lucide-file-text')->visibleOn('edit')
                        ->description('Kop dan blok tanda tangan dibuat sistem. Nomor, tanggal, dan nama Kepala RA diisikan saat surat diterbitkan.')
                        ->schema([
                            Select::make('ukuran_kertas')->label('Ukuran Kertas')->options(UkuranKertas::pilihan())->required()->selectablePlaceholder(false)->live(),
                            EditorSurat::make('isi', fn (?Surat $record): array => $record === null ? [] : IsianSurat::daftar($record->jenis->sumber_data))
                                ->hiddenLabel()->live(debounce: 1000),
                        ]),
                ]),
                View::make('filament.surat.lembar-pratinjau')->viewData(fn (Get $get, ?Surat $record): array => [
                    'lembar' => $record === null
                        ? app(PratinjauSurat::class)->baru($get('jenis_surat_id'), $get('murid_id'), $get('pegawai_id'))
                        : app(PratinjauSurat::class)->draf($record, $get('isi'), $get('ukuran_kertas')),
                ]),
            ]),
        ]);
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
                Action::make('pdf')->label('Unduh PDF')->icon('lucide-download')
                    ->url(fn (Surat $record): string => route('surat.pdf', $record), shouldOpenInNewTab: true),
                EditAction::make()
                    ->visible(fn (Surat $record): bool => Gate::allows('update', $record)),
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
     * Daftar, buat, lihat, dan ubah Draf.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarSurat::route('/'),
            'create' => BuatSurat::route('/buat'),
            'view' => LihatSurat::route('/{record}'),
            'edit' => UbahSurat::route('/{record}/ubah'),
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
