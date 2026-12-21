<?php

namespace App\Filament\Pages\Kesiswaan;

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
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

/**
 * Panel Kelengkapan Data murid (alur 4 dan 5, spec 5.5): jumlah murid Aktif yang sudah mengisi setiap isian EMIS,
 * dengan penanda wajib dan opsional, lalu daftar murid yang masih kosong beserta tautan ke halaman Murid. Hanya melihat;
 * semua hitungan ada di App\Support\Kesiswaan\KelengkapanMurid.
 */
class KelengkapanData extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $title = 'Kelengkapan Data';

    protected static ?string $slug = 'kelengkapan-data';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-clipboard-check';

    protected static string|UnitEnum|null $navigationGroup = 'Kesiswaan';

    protected static ?int $navigationSort = 2;

    /**
     * Terbuka untuk pemegang `murid.ubah`, karena yang melihat kekurangan juga yang berhak memperbaikinya.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && $akun->can('murid.ubah');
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
     * Kelas yang sedang disaring di tabel, atau kosong untuk semua kelas.
     */
    public function kelasDipilih(): ?int
    {
        $nilai = $this->tableFilters['kelas']['value'] ?? null;

        return blank($nilai) ? null : (int) $nilai;
    }

    /**
     * Isi halaman: ringkasan dan hitungan per isian, lalu daftar murid yang masih kosong.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            View::make('filament.pages.kesiswaan.kelengkapan-data')->viewData(fn (): array => [
                'ringkasan' => (new KelengkapanMurid)->ringkasan($this->kelasDipilih()),
                'hitungan' => collect((new KelengkapanMurid)->hitungan($this->kelasDipilih()))->groupBy('kelompok'),
            ]),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * Daftar murid Aktif yang masih punya isian kosong, dengan jumlah kosong wajib dan opsional.
     */
    public function table(Table $table): Table
    {
        $rumusWajib = KelengkapanMurid::rumusKosong(true);
        $rumusOpsional = KelengkapanMurid::rumusKosong(false);
        $tanggal = today()->toDateString();
        $kelasHariIni = "COALESCE((SELECT k.nama FROM penempatan_kelas p JOIN kelas k ON k.id = p.kelas_id WHERE p.murid_id = murid.id AND p.tanggal_mulai <= ? AND (p.tanggal_selesai IS NULL OR p.tanggal_selesai >= ?) ORDER BY p.tanggal_mulai DESC LIMIT 1), '')";

        return Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => (new KelengkapanMurid)->kueriMurid($this->kelasDipilih())->with('penempatanHariIni.kelas')->whereRaw("({$rumusWajib} + {$rumusOpsional}) > 0"))
                ->defaultSort('kosong_wajib', 'desc')
                ->columns([
                    TextColumn::make('nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kelas')
                        ->label('Kelas')
                        ->state(fn (Murid $record): string => $record->penempatanHariIni->kelas->nama ?? 'Tanpa kelas')
                        ->sortable(query: UrutKolom::menurutRumus($kelasHariIni, [$tanggal, $tanggal])),
                    TextColumn::make('kosong_wajib')
                        ->label('Wajib Kosong')
                        ->badge()
                        ->color(fn (mixed $state): string => (int) $state > 0 ? 'danger' : 'success')
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus($rumusWajib)),
                    TextColumn::make('kosong_opsional')
                        ->label('Opsional Kosong')
                        ->badge()
                        ->color('gray')
                        ->alignEnd()
                        ->sortable(query: UrutKolom::menurutRumus($rumusOpsional)),
                    TextColumn::make('kosong_daftar')
                        ->label('Yang Masih Kosong')
                        ->state(fn (Murid $record): array => array_map(
                            fn (array $isian): string => $isian['wajib'] ? $isian['nama'].' (wajib)' : ($isian['nama'] === 'NISN' ? 'NISN (menunggu EMIS)' : $isian['nama']),
                            KelengkapanMurid::namaKosong((string) $record->getAttribute('kosong_daftar')),
                        ))
                        ->badge()
                        ->color(fn (mixed $state): string => str_ends_with((string) $state, '(wajib)') ? 'danger' : (str_contains((string) $state, 'menunggu EMIS') ? 'warning' : 'gray'))
                        ->wrap()
                        ->sortable(query: UrutKolom::menurutRumus("({$rumusWajib} + {$rumusOpsional})")),
                ])
                ->filters([
                    SelectFilter::make('kelas')
                        ->label('Kelas')
                        ->options(fn (): array => Kelas::query()->where('tahun_ajaran_id', TahunAjaran::aktif()->id ?? 0)->orderBy('nama')->pluck('nama', 'id')->all())
                        ->query(fn (Builder $query): Builder => $query),
                    Filter::make('belum_nisn')
                        ->label('Belum Punya NISN')
                        ->toggle()
                        ->query(fn (Builder $query): Builder => $query->where(fn (Builder $kosong) => $kosong->whereNull('murid.nisn')->orWhere('murid.nisn', ''))),
                    Filter::make('wajib_kosong')
                        ->label('Hanya yang Isian Wajibnya Kosong')
                        ->toggle()
                        ->query(fn (Builder $query): Builder => $query->whereRaw("{$rumusWajib} > 0")),
                ]),
            [$this->aksiBuka()],
        ), Datatable::MODE_IKON, 'kelengkapan-data')
            ->emptyStateHeading('Semua isian sudah lengkap')
            ->emptyStateDescription('Tidak ada murid Aktif dengan isian EMIS yang masih kosong.');
    }

    /**
     * Tombol Buka: membuka halaman Ubah murid untuk melengkapi isiannya.
     */
    private function aksiBuka(): Action
    {
        return Action::make('buka')
            ->label('Buka')
            ->icon('lucide-external-link')
            ->color('gray')
            ->url(fn (Murid $record): string => MuridResource::getUrl('edit', ['record' => $record]));
    }
}
