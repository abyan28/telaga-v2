<?php

namespace App\Filament\Resources\Surat\JenisSurat;

use App\Actions\Surat\HapusJenisSurat;
use App\Enums\Surat\SumberDataSurat;
use App\Filament\Clusters\MenuSurat;
use App\Filament\Forms\Select;
use App\Filament\Resources\Surat\JenisSurat\Pages\BuatJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\Pages\DaftarJenisSurat;
use App\Filament\Resources\Surat\JenisSurat\Pages\UbahJenisSurat;
use App\Filament\Resources\Surat\Surat\SuratResource;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\AksiKartu;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Surat\JenisSurat;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Gate;

/**
 * Tab Jenis Surat (alur 11, Task 14.31): nama, kode, sumber data, dan template Word yang tidak wajib. Aturannya ada di
 * SimpanJenisSurat dan HapusJenisSurat.
 */
class JenisSuratResource extends Resource
{
    protected static ?string $model = JenisSurat::class;

    protected static ?string $cluster = MenuSurat::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-cog';

    protected static ?string $modelLabel = 'jenis surat';

    protected static ?string $pluralModelLabel = 'Jenis Surat';

    protected static ?string $navigationLabel = 'Jenis Surat';

    protected static ?string $slug = 'jenis';

    protected static ?int $navigationSort = 2;

    /**
     * Formulir tambah dan ubah jenis surat: isian di kiri, kartu Penanda di kanan.
     */
    public static function form(Schema $schema): Schema
    {
        return $schema->columns(['default' => 1, 'lg' => 3])->components([
            Group::make([
                Section::make('Jenis Surat')->icon('lucide-file-cog')->columns(2)->schema([
                    TextInput::make('nama')->label('Nama')->placeholder('Surat Keterangan Aktif')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
                    TextInput::make('kode')->label('Kode di Nomor Surat')->placeholder('SKA')->required()->maxLength(10)
                        ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: ['pattern' => '[A-Za-z0-9.\-]+', 'title' => 'Huruf, angka, titik, dan tanda hubung.', 'autocapitalize' => 'characters'])),
                    Select::make('sumber_data')->label('Sumber Data')->options(SumberDataSurat::pilihan())->default(SumberDataSurat::Murid->value)->required()->selectablePlaceholder(false)->live()
                        ->helperText('Menentukan penanda data yang dapat dipakai, dan apakah murid atau pegawai dipilih saat surat dibuat.'),
                    Toggle::make('aktif')->label('Aktif')->default(true)->helperText('Jenis yang tidak aktif tidak dapat dipilih untuk surat baru.'),
                ]),
                Section::make('Template Word')->icon('lucide-file-text')->afterHeader([AksiKartu::bilah()])
                    ->description('Tidak wajib. Tanpa template, Operator mengunggah berkas Word setiap membuat surat. Kop, isi, dan blok tanda tangan ditulis di Word dengan penanda dari kartu Penanda.')
                    ->schema([
                        SuratResource::unggahWord('berkas_template')
                            ->label(fn (?JenisSurat $record): string => $record?->template === null ? 'Template Word' : 'Ganti Template Word')
                            ->helperText(fn (?JenisSurat $record): string => ($record?->template === null ? '' : 'Template sekarang: '.self::ringkasPenanda($record).'. ').'Berkas .docx, paling besar 5 MB, wajib memuat ${nomor}.'),
                    ]),
            ])->columnSpan(['default' => 1, 'lg' => 2]),
            SuratResource::kartuPenanda(fn (Get $get): ?SumberDataSurat => SumberDataSurat::tryFrom((string) $get('sumber_data'))),
        ]);
    }

    /**
     * Daftar jenis surat.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('nama')
                ->columns([
                    TextColumn::make('nama')->label('Nama')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kode')->label('Kode')->badge()->color('gray')->searchable()->sortable(),
                    TextColumn::make('sumber_data')->label('Sumber Data')->formatStateUsing(fn (SumberDataSurat $state): string => $state->label())->sortable(),
                    IconColumn::make('template')->label('Template')->boolean()
                        ->state(fn (JenisSurat $record): bool => $record->template !== null)
                        ->sortable(),
                    IconColumn::make('aktif')->label('Aktif')->boolean()->sortable(),
                ]),
            [
                Action::make('unduhTemplate')
                    ->label('Unduh Template')
                    ->icon('lucide-file-down')
                    ->visible(fn (JenisSurat $record): bool => $record->template !== null && Gate::any(['surat.atur', 'surat.kelola']))
                    ->url(fn (JenisSurat $record): string => route('jenis-surat.template', $record)),
                EditAction::make()
                    ->visible(fn (JenisSurat $record): bool => Gate::allows('update', $record))
                    ->url(fn (JenisSurat $record): string => self::getUrl('edit', ['record' => $record])),
                DeleteAction::make()
                    ->visible(fn (JenisSurat $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (JenisSurat $record): string => "Hapus {$record->nama}?")
                    ->modalDescription('Template Word-nya ikut terhapus.')
                    ->using(function (JenisSurat $record): bool {
                        JalankanAksi::coba(fn () => app(HapusJenisSurat::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_CARI_TAMBAH)
            ->emptyStateHeading('Belum ada jenis surat')
            ->emptyStateDescription('Tambahkan jenis surat sebelum membuat surat.');
    }

    /**
     * Daftar, tambah, dan ubah.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => DaftarJenisSurat::route('/'),
            'create' => BuatJenisSurat::route('/tambah'),
            'edit' => UbahJenisSurat::route('/{record}/ubah'),
        ];
    }

    /**
     * Ringkasan template tersimpan: jumlah penandanya.
     */
    private static function ringkasPenanda(JenisSurat $jenis): string
    {
        return count($jenis->penanda ?? []).' penanda';
    }
}
