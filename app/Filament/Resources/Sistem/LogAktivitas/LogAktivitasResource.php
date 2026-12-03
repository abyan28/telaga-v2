<?php

namespace App\Filament\Resources\Sistem\LogAktivitas;

use App\Enums\Sistem\AksiLog;
use App\Filament\Resources\Sistem\LogAktivitas\Pages\ListLogAktivitas;
use App\Filament\Support\AksiBaris;
use App\Models\Sistem\LogAktivitas;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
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
        return AksiBaris::pada(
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
                        ->wrap(),
                    TextColumn::make('aksi')
                        ->label('Aksi')
                        ->state(fn (LogAktivitas $log): string => $log->labelAksi())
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
                        ->toggleable(isToggledHiddenByDefault: true),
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
                            DatePicker::make('sampai')->label('Sampai Tanggal'),
                        ])
                        ->query(fn (Builder $query, array $data): Builder => $query
                            ->when($data['dari'] ?? null, fn (Builder $q, string $tanggal) => $q->whereDate('created_at', '>=', $tanggal))
                            ->when($data['sampai'] ?? null, fn (Builder $q, string $tanggal) => $q->whereDate('created_at', '<=', $tanggal))),
                ]),
            [
                ViewAction::make()->label('Rincian'),
            ],
        )
            ->emptyStateHeading('Belum ada log')
            ->emptyStateDescription('Tindakan yang dicatat akan tampil di sini.');
    }

    /**
     * Rincian satu baris: siapa, kapan, apa, serta nilai lama dan nilai baru.
     */
    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            TextEntry::make('created_at')->label('Waktu')->dateTime('d/m/Y H:i:s'),
            TextEntry::make('pelaku')->label('Pelaku')->state(fn (LogAktivitas $log): string => self::namaPelaku($log)),
            TextEntry::make('aksi')->label('Aksi')->state(fn (LogAktivitas $log): string => $log->labelAksi())->badge(),
            TextEntry::make('keterangan')->label('Keterangan'),
            TextEntry::make('subjek')
                ->label('Data yang Terkena')
                ->state(fn (LogAktivitas $log): ?string => $log->subjek_tipe === null ? null : "{$log->subjek_tipe} #{$log->subjek_id}")
                ->placeholder('-'),
            TextEntry::make('nilai_lama')
                ->label('Nilai Lama')
                ->state(fn (LogAktivitas $log): ?string => self::formatNilai($log->nilai_lama))
                ->placeholder('-')
                ->fontFamily(FontFamily::Mono)
                ->extraAttributes(['class' => 'whitespace-pre-wrap break-words']),
            TextEntry::make('nilai_baru')
                ->label('Nilai Baru')
                ->state(fn (LogAktivitas $log): ?string => self::formatNilai($log->nilai_baru))
                ->placeholder('-')
                ->fontFamily(FontFamily::Mono)
                ->extraAttributes(['class' => 'whitespace-pre-wrap break-words']),
            TextEntry::make('data_tambahan')
                ->label('Data Tambahan')
                ->state(fn (LogAktivitas $log): ?string => self::formatNilai($log->data_tambahan))
                ->placeholder('-')
                ->fontFamily(FontFamily::Mono)
                ->extraAttributes(['class' => 'whitespace-pre-wrap break-words']),
            TextEntry::make('kode_kelompok')->label('Kode Kelompok')->placeholder('-')->copyable(),
            TextEntry::make('ip')->label('IP')->placeholder('-'),
            TextEntry::make('user_agent')->label('Perangkat')->placeholder('-')->columnSpanFull(),
        ])->columns(2);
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
