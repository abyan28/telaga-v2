<?php

namespace App\Filament\Pages\Rapor;

use App\Actions\Rapor\BukaRevisiRapor;
use App\Actions\Rapor\KembalikanRapor;
use App\Actions\Rapor\SetujuiRapor;
use App\Enums\Rapor\JenisRapor;
use App\Enums\Rapor\StatusRapor;
use App\Enums\Sistem\Izin;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Semester;
use App\Models\Rapor\Rapor;
use App\Models\Sistem\Akun;
use App\Support\Absensi\RekapAbsensi;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Halaman Persetujuan Rapor (alur 9, Persetujuan dan penerbitan, Revisi; spec 7.4): versi terbaru setiap rapor dengan
 * saringan kelas, semester, dan status. Kepala RA menyetujui banyak rapor satu kelas sekaligus, mengembalikan dengan
 * catatan, dan membuka kembali rapor yang sudah Terbit. Aturannya ada di App\Actions\Rapor.
 */
class PersetujuanRapor extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|UnitEnum|null $navigationGroup = 'Rapor';

    protected static ?string $title = 'Persetujuan Rapor';

    protected static ?string $navigationLabel = 'Persetujuan Rapor';

    protected static ?string $slug = 'persetujuan-rapor';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-stamp';

    protected static ?int $navigationSort = 3;

    /**
     * Jenis rapor yang disetujui di halaman ini. Halaman Persetujuan Rapor Hafalan menggantinya.
     */
    public static function jenis(): JenisRapor
    {
        return JenisRapor::Utama;
    }

    /**
     * Terbuka untuk pemegang `rapor.setujui`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->punyaIzin(Izin::RaporSetujui);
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
     * Isi halaman: tabel rapor.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([EmbeddedTable::make()]);
    }

    /**
     * Versi terbaru setiap rapor, bawaannya yang Diajukan pada semester berjalan. `?kelas=` dan `?semester=` (dari
     * notifikasi) mengisi saringan awal.
     */
    public function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => Rapor::query()->jenis(static::jenis())->versiTerbaru()->with(['murid', 'kelas.tahunAjaran', 'semester.tahunAjaran']))
                ->defaultSort('diajukan_pada', 'desc')
                ->paginated([25, 50, 100])
                ->columns([
                    TextColumn::make('murid.nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kelas.nama')->label('Kelas')->sortable(),
                    TextColumn::make('semester_id')
                        ->label('Semester')
                        ->formatStateUsing(fn (Rapor $record): string => $record->semester->jenis->label().' '.$record->semester->tahunAjaran->nama)
                        ->sortable(),
                    TextColumn::make('versi')->label('Versi')->sortable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusRapor $state): string => $state->label())
                        ->color(fn (StatusRapor $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusRapor::class)),
                    TextColumn::make('diajukan_pada')->label('Diajukan')->dateTime('d/m/Y H:i')->placeholder('—')->sortable(),
                    TextColumn::make('terbit_pada')->label('Terbit')->dateTime('d/m/Y H:i')->placeholder('—')->sortable(),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->options(fn (): array => Kelas::query()->with('tahunAjaran')->join('tahun_ajaran', 'tahun_ajaran.id', '=', 'kelas.tahun_ajaran_id')
                            ->select('kelas.*')->orderByDesc('tahun_ajaran.tanggal_mulai')->orderBy('kelas.nama')->get()
                            ->mapWithKeys(fn (Kelas $k): array => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"])->all())
                        ->default(fn (): ?string => is_numeric(request()->query('kelas')) ? (string) request()->query('kelas') : null)
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->where('rapor.kelas_id', (int) $data['value'])),
                    SelectFilter::make('semester')
                        ->label('Semester')
                        ->options(fn (): array => Semester::query()->with('tahunAjaran')->orderByDesc('tanggal_mulai')->get()
                            ->mapWithKeys(fn (Semester $s): array => [$s->id => $s->jenis->label().' '.$s->tahunAjaran->nama])->all())
                        ->default(fn (): ?string => is_numeric(request()->query('semester')) ? (string) request()->query('semester') : (($id = app(RekapAbsensi::class)->semesterBerjalan()?->id) === null ? null : (string) $id))
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->where('rapor.semester_id', (int) $data['value'])),
                    SelectFilter::make('status')
                        ->label('Status')
                        ->options(collect(StatusRapor::cases())->mapWithKeys(fn (StatusRapor $s): array => [$s->value => $s->label()])->all())
                        ->default(StatusRapor::Diajukan->value)
                        ->query(fn (Builder $query, array $data): Builder => blank($data['value'] ?? null) ? $query : $query->where('rapor.status', $data['value'])),
                ]),
            [$this->aksiLihat(), $this->aksiPdf(), $this->aksiSetujui(), $this->aksiKembalikan(), $this->aksiBukaRevisi()],
        ), Datatable::MODE_IKON)
            ->checkIfRecordIsSelectableUsing(fn (Rapor $record): bool => $record->status === StatusRapor::Diajukan)
            ->pushToolbarActions([$this->aksiSetujuiMassal()])
            ->emptyStateHeading('Tidak ada rapor')
            ->emptyStateDescription('Tidak ada rapor dengan filter ini. Ubah filter status atau kelas.');
    }

    /**
     * Membuka halaman isi rapor untuk dibaca.
     */
    private function aksiLihat(): Action
    {
        return Action::make('lihat')
            ->label('Lihat')
            ->icon('lucide-eye')
            ->url(fn (Rapor $record): string => IsiRapor::getUrl(['rapor' => $record->id]));
    }

    /**
     * Membuka PDF rapor di tab baru.
     */
    private function aksiPdf(): Action
    {
        return Action::make('pdf')
            ->label('PDF')
            ->icon('lucide-file-down')
            ->url(fn (Rapor $record): string => route('rapor.unduh', $record), shouldOpenInNewTab: true);
    }

    /**
     * Menyetujui satu rapor yang Diajukan.
     */
    private function aksiSetujui(): Action
    {
        return Action::make('setujui')
            ->label('Setujui')
            ->icon('lucide-badge-check')
            ->color('success')
            ->visible(fn (Rapor $record): bool => $record->status === StatusRapor::Diajukan)
            ->requiresConfirmation()
            ->modalHeading(fn (Rapor $record): string => 'Setujui rapor '.$record->murid->nama_lengkap.'?')
            ->modalDescription('Rapor langsung Terbit dan isinya tidak dapat diubah lagi.')
            ->modalSubmitActionLabel('Setujui dan Terbitkan')
            ->action(function (Rapor $record): void {
                JalankanAksi::coba(fn () => app(SetujuiRapor::class)->handle(JalankanAksi::pelaku(), [$record]));
                Notification::make()->success()->title("Rapor {$record->murid->nama_lengkap} terbit.")->send();
            });
    }

    /**
     * Menyetujui rapor Diajukan yang dicentang, dari satu kelas.
     */
    private function aksiSetujuiMassal(): BulkAction
    {
        return BulkAction::make('setujuiMassal')
            ->label('Setujui Terpilih')
            ->icon('lucide-badge-check')
            ->color('success')
            ->requiresConfirmation()
            ->modalHeading('Setujui rapor yang dicentang?')
            ->modalDescription('Semua rapor yang dicentang langsung Terbit dan isinya tidak dapat diubah lagi. Pilih rapor dari satu kelas.')
            ->modalSubmitActionLabel('Setujui dan Terbitkan')
            ->action(function (Collection $records): void {
                $jumlah = JalankanAksi::coba(fn () => app(SetujuiRapor::class)->handle(JalankanAksi::pelaku(), $records));
                Notification::make()->success()->title("{$jumlah} rapor terbit.")->send();
            })
            ->deselectRecordsAfterCompletion();
    }

    /**
     * Mengembalikan satu rapor yang Diajukan dengan catatan wajib.
     */
    private function aksiKembalikan(): Action
    {
        return Action::make('kembalikan')
            ->label('Kembalikan')
            ->icon('lucide-undo-2')
            ->color('warning')
            ->visible(fn (Rapor $record): bool => $record->status === StatusRapor::Diajukan)
            ->modalHeading(fn (Rapor $record): string => 'Kembalikan rapor '.$record->murid->nama_lengkap)
            ->modalSubmitActionLabel('Kembalikan')
            ->schema([self::isianCatatan()])
            ->action(function (array $data, Rapor $record): void {
                JalankanAksi::coba(fn () => app(KembalikanRapor::class)->handle(JalankanAksi::pelaku(), $record, $data['catatan'] ?? null));
                Notification::make()->success()->title("Rapor {$record->murid->nama_lengkap} dikembalikan ke {$record->jenis->pengaju()}.")->send();
            });
    }

    /**
     * Membuka kembali rapor Terbit menjadi versi baru berstatus Draf, dengan alasan wajib.
     */
    private function aksiBukaRevisi(): Action
    {
        return Action::make('bukaRevisi')
            ->label('Buka Revisi')
            ->icon('lucide-file-pen-line')
            ->visible(fn (Rapor $record): bool => $record->status === StatusRapor::Terbit && ! $record->kelas->tahunAjaran->terkunci())
            ->modalHeading(fn (Rapor $record): string => 'Buka kembali rapor '.$record->murid->nama_lengkap)
            ->modalDescription('Versi baru berstatus Draf dibuat dari isi rapor ini. Wali tetap melihat versi yang sudah Terbit sampai versi baru terbit.')
            ->modalSubmitActionLabel('Buka Revisi')
            ->schema([self::isianAlasan()])
            ->action(function (array $data, Rapor $record): void {
                $baru = JalankanAksi::coba(fn () => app(BukaRevisiRapor::class)->handle(JalankanAksi::pelaku(), $record, $data['alasan'] ?? null));
                Notification::make()->success()->title("Rapor {$record->murid->nama_lengkap} dibuka kembali menjadi versi {$baru->versi}.")->send();
            });
    }

    /**
     * Isian catatan pengembalian, dipakai juga di halaman Isi Rapor.
     */
    public static function isianCatatan(): Textarea
    {
        return Textarea::make('catatan')
            ->label('Catatan untuk '.static::jenis()->pengaju())
            ->required()
            ->rows(4)
            ->maxLength(KembalikanRapor::MAKS_CATATAN)
            ->extraInputAttributes(ValidasiPeramban::atribut());
    }

    /**
     * Isian alasan membuka revisi, dipakai juga di halaman Isi Rapor.
     */
    public static function isianAlasan(): Textarea
    {
        return Textarea::make('alasan')
            ->label('Alasan')
            ->required()
            ->rows(3)
            ->maxLength(BukaRevisiRapor::MAKS_ALASAN)
            ->extraInputAttributes(ValidasiPeramban::atribut());
    }
}
