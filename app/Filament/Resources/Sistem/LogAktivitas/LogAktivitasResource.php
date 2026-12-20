<?php

namespace App\Filament\Resources\Sistem\LogAktivitas;

use App\Enums\Sistem\AksiLog;
use App\Filament\Forms\DatePicker;
use App\Filament\Resources\Sistem\LogAktivitas\Pages\ListLogAktivitas;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\UrutKolom;
use App\Models\Sistem\Akun;
use App\Models\Sistem\LogAktivitas;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * Halaman Log aktivitas (alur 2): daftar dan rincian saja, tanpa tombol tambah, ubah, atau hapus.
 * Dapat dibuka pemegang izin log_aktivitas.lihat (Admin dan Kepala RA) lewat LogAktivitasPolicy.
 */
class LogAktivitasResource extends Resource
{
    protected static ?string $model = LogAktivitas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-clipboard-list';

    protected static string|UnitEnum|null $navigationGroup = 'Sistem';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'log aktivitas';

    protected static ?string $pluralModelLabel = 'Log Aktivitas';

    protected static ?string $navigationLabel = 'Log Aktivitas';

    protected static ?string $slug = 'log-aktivitas';

    /**
     * Daftar log: terbaru di atas, dapat dicari di keterangan dan disaring.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('created_at', 'desc')
                ->paginated([25, 50, 100])
                ->defaultPaginationPageOption(25)
                ->modifyQueryUsing(fn (Builder $query) => $query->with('akun'))
                ->columns([
                    TextColumn::make('created_at')
                        ->label('Waktu')
                        ->dateTime('d/m/Y H:i:s')
                        ->sortable(),
                    TextColumn::make('pelaku')
                        ->label('Pelaku')
                        ->state(fn (LogAktivitas $log): string => self::namaPelaku($log))
                        ->searchable(query: fn (Builder $query, string $search) => $query->whereHas('akun', fn (Builder $akun) => $akun->where('nama', 'like', "%{$search}%")))
                        // Menurut nama akun pelaku. Log tanpa akun (sistem atau login tak dikenal) di akhir.
                        ->sortable(query: UrutKolom::menurutSubkueri(fn () => Akun::query()->whereColumn('akun.id', 'log_aktivitas.akun_id')->select('akun.nama')))
                        ->wrap(),
                    TextColumn::make('aksi')
                        ->label('Aksi')
                        ->state(fn (LogAktivitas $log): string => $log->labelAksi())
                        // Menurut label yang tampil, bukan kode aksinya.
                        ->sortable(query: UrutKolom::menurutDaftar('log_aktivitas.aksi', fn (): array => collect(AksiLog::cases())
                            ->sortBy(fn (AksiLog $aksi): string => $aksi->label())
                            ->map(fn (AksiLog $aksi): string => $aksi->value)
                            ->values()
                            ->all()))
                        ->badge()
                        ->color(fn (LogAktivitas $log): string => $log->aksi === AksiLog::LoginGagal->value ? 'danger' : 'gray'),
                    TextColumn::make('keterangan')
                        ->label('Keterangan')
                        ->searchable()
                        ->wrap()
                        ->limit(120)
                        ->tooltip(fn (LogAktivitas $log): string => $log->keterangan),
                    TextColumn::make('ip')
                        ->label('IP')
                        ->toggleable(isToggledHiddenByDefault: true)
                        ->sortable(),
                ])
                ->filters([
                    SelectFilter::make('aksi')
                        ->label('Aksi')
                        ->options(fn (): array => LogAktivitas::query()->distinct()->orderBy('aksi')->pluck('aksi')
                            ->mapWithKeys(fn (string $aksi) => [$aksi => AksiLog::labelDari($aksi)])->all()),
                    SelectFilter::make('akun_id')
                        ->label('Pelaku')
                        ->relationship('akun', 'nama')
                        ->searchable()
                        ->preload(),
                    Filter::make('tanggal')
                        ->label('Tanggal')
                        ->schema([
                            DatePicker::make('dari')->label('Dari Tanggal'),
                            DatePicker::make('sampai')->label('Sampai Tanggal')->tidakSebelum('dari'),
                        ])
                        ->query(fn (Builder $query, array $data): Builder => $query
                            ->when($data['dari'] ?? null, fn (Builder $q, string $tanggal) => $q->whereDate('created_at', '>=', $tanggal))
                            ->when($data['sampai'] ?? null, fn (Builder $q, string $tanggal) => $q->whereDate('created_at', '<=', $tanggal))),
                ]),
            [
                ViewAction::make()
                    ->label('Rincian')
                    ->modalHeading('Rincian Log Aktivitas')
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
            ],
        ), Datatable::MODE_IKON, 'log-aktivitas')
            ->emptyStateHeading('Belum ada log')
            ->emptyStateDescription('Tindakan yang dicatat akan tampil di sini.');
    }

    /**
     * Rincian satu baris, disusun ringkas: siapa, kapan, dan apa di atas; perubahan data di bagian tengah;
     * lalu keterangan teknis (alamat IP, perangkat, kode kelompok) yang diredupkan di bawah. Isian yang kosong tidak tampil.
     */
    public static function infolist(Schema $schema): Schema
    {
        $kode = fn (string $nama, string $label, string $kolom): TextEntry => TextEntry::make($nama)
            ->label($label)
            ->state(fn (LogAktivitas $log): ?string => self::formatNilai($log->{$kolom}))
            ->visible(fn (LogAktivitas $log): bool => self::formatNilai($log->{$kolom}) !== null)
            ->html()
            ->formatStateUsing(fn (?string $state): string => nl2br(e((string) $state)))
            ->fontFamily(FontFamily::Mono)
            ->extraAttributes(['class' => 'telaga-nilai-log']);

        return $schema->components([
            Grid::make(['default' => 1, 'sm' => 2])->schema([
                TextEntry::make('created_at')->label('Waktu')->icon('lucide-clock')->dateTime('d/m/Y H:i:s'),
                TextEntry::make('pelaku')->label('Pelaku')->icon('lucide-user-round')->state(fn (LogAktivitas $log): string => self::namaPelaku($log)),
                TextEntry::make('aksi')->label('Aksi')->state(fn (LogAktivitas $log): string => $log->labelAksi())->badge()->color('primary'),
                TextEntry::make('subjek')
                    ->label('Data yang Terkena')
                    ->state(fn (LogAktivitas $log): ?string => $log->subjek_tipe === null ? null : "{$log->subjek_tipe} #{$log->subjek_id}")
                    ->visible(fn (LogAktivitas $log): bool => $log->subjek_tipe !== null),
                TextEntry::make('keterangan')->label('Keterangan')->columnSpanFull(),
            ]),
            Section::make('Perubahan Data')
                ->icon('lucide-git-compare')
                ->compact()
                ->visible(fn (LogAktivitas $log): bool => collect([$log->nilai_lama, $log->nilai_baru, $log->data_tambahan])->contains(fn (?array $nilai): bool => self::formatNilai($nilai) !== null))
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                        $kode('nilai_lama', 'Nilai Lama', 'nilai_lama'),
                        $kode('nilai_baru', 'Nilai Baru', 'nilai_baru'),
                        $kode('data_tambahan', 'Data Tambahan', 'data_tambahan')->columnSpanFull(),
                    ]),
                ]),
            Section::make('Teknis')
                ->icon('lucide-monitor-smartphone')
                ->compact()
                ->extraAttributes(['class' => 'telaga-log-teknis'])
                ->schema([
                    Grid::make(['default' => 1, 'sm' => 2])->schema([
                        TextEntry::make('ip')->label('Alamat IP')->placeholder('-'),
                        TextEntry::make('kode_kelompok')->label('Kode Kelompok')->placeholder('-')->copyable(),
                        TextEntry::make('user_agent')->label('Perangkat')->placeholder('-')->columnSpanFull(),
                    ]),
                ]),
        ])->columns(1);
    }

    /**
     * Hanya halaman daftar. Rincian dibuka sebagai dialog, dan tidak ada halaman buat atau ubah.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ListLogAktivitas::route('/'),
        ];
    }

    /**
     * Nama pelaku. Untuk login gagal dengan akun yang tidak dikenal, yang tampil identitas yang diketik.
     * Untuk tugas otomatis sistem, tampil "Sistem".
     */
    public static function namaPelaku(LogAktivitas $log): string
    {
        if ($log->akun !== null) {
            return $log->akun->nama;
        }

        $identitas = $log->data_tambahan['identitas'] ?? null;

        return is_string($identitas) && $identitas !== '' ? "Tidak dikenal ({$identitas})" : 'Sistem';
    }

    /**
     * Menulis nilai lama, nilai baru, atau data tambahan sebagai baris "kolom: nilai".
     * Daftar ditulis dipisah koma, dan kolom bersarang ditulis sebagai JSON.
     *
     * @param  array<string, mixed>|null  $nilai
     */
    public static function formatNilai(?array $nilai): ?string
    {
        if ($nilai === null || $nilai === []) {
            return null;
        }

        return collect($nilai)->map(function (mixed $isi, string|int $kolom): string {
            $teks = match (true) {
                is_array($isi) && array_is_list($isi) && collect($isi)->every(fn ($butir) => is_scalar($butir) || $butir === null) => $isi === [] ? '(kosong)' : implode(', ', array_map(fn ($butir) => (string) $butir, $isi)),
                is_array($isi) => (string) json_encode($isi, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $isi === null => '(kosong)',
                is_bool($isi) => $isi ? 'ya' : 'tidak',
                default => (string) $isi,
            };

            return "{$kolom}: {$teks}";
        })->implode("\n");
    }
}
