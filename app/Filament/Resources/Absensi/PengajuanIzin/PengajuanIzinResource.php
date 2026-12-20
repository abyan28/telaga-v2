<?php

namespace App\Filament\Resources\Absensi\PengajuanIzin;

use App\Actions\Absensi\KabariPengajuanIzin;
use App\Actions\Absensi\ProsesPengajuanIzin;
use App\Enums\Absensi\JenisPengajuanIzin;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\Izin;
use App\Enums\Sistem\LingkupData;
use App\Filament\Resources\Absensi\PengajuanIzin\Pages\ManagePengajuanIzin;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\PengajuanIzin;
use App\Models\Kesiswaan\Kelas;
use App\Models\Sistem\Akun;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Pengajuan Izin (alur 8): daftar pengajuan izin dan sakit dari wali, dengan status lama absensi setiap tanggal
 * sebelum diterima, serta aksi Terima dan Tolak. Wali kelas hanya melihat kelasnya. Aturannya ada di
 * App\Actions\Absensi\ProsesPengajuanIzin.
 */
class PengajuanIzinResource extends Resource
{
    protected static ?string $model = PengajuanIzin::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-file-heart';

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $modelLabel = 'pengajuan izin';

    protected static ?string $pluralModelLabel = 'Pengajuan Izin';

    protected static ?string $navigationLabel = 'Pengajuan Izin';

    protected static ?string $slug = 'pengajuan-izin';

    protected static ?int $navigationSort = 3;

    /**
     * Pengajuan yang boleh dilihat akun: semua bagi pelihat atau pemroses semua kelas, kelas yang diwalikannya bagi
     * wali kelas.
     *
     * @return Builder<PengajuanIzin>
     */
    public static function getEloquentQuery(): Builder
    {
        $query = PengajuanIzin::query();
        $akun = Auth::user();

        if (! $akun instanceof Akun || $akun->can('absensi.lihat') || $akun->lingkupIzin(Izin::AbsensiProsesIzinKelas) === LingkupData::Semua) {
            return $query;
        }

        return $query->whereIn('kelas_id', Kelas::query()->diampuOleh($akun, hanyaWaliKelas: true)->select('kelas.id'));
    }

    /**
     * Kelas yang muncul di saringan Kelas, sejalan dengan batas data daftar: semua kelas bagi pemegang izin lihat absensi
     * atau proses izin semua kelas, dan hanya kelas yang diampu sebagai wali kelas bagi yang lain.
     *
     * @return array<int, string>
     */
    public static function pilihanKelas(): array
    {
        $akun = Auth::user();

        if (! $akun instanceof Akun) {
            return [];
        }

        $kelas = Kelas::query();

        if (! $akun->can('absensi.lihat')) {
            $kelas->dapatDipilihOleh($akun, Izin::AbsensiProsesIzinKelas, hanyaWaliKelas: true);
        }

        return $kelas->orderBy('nama')->pluck('nama', 'id')->all();
    }

    /**
     * Jumlah pengajuan yang menunggu, sebagai lencana menu.
     */
    public static function getNavigationBadge(): ?string
    {
        $jumlah = static::getEloquentQuery()->menunggu()->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    /**
     * Tabel daftar: diajukan, murid, kelas, jenis, tanggal, keterangan, status, dan pemroses.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                // Antrean paling lama di atas, status akhir menurut waktunya, Semua menurut waktu dibuat (Task 14.7).
                ->defaultSort(UrutanTab::bawaan([
                    '*' => ['created_at', 'desc'],
                    'menunggu' => ['created_at', 'asc'],
                    'diterima' => ['diproses_pada', 'desc'],
                    'ditolak' => ['diproses_pada', 'desc'],
                    'dibatalkan' => ['dibatalkan_pada', 'desc'],
                ], fn (Builder $query): Builder => $query->orderByRaw('(select nama_lengkap from murid where murid.id = pengajuan_izin.murid_id)')))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['murid', 'kelas', 'pemroses']))
                ->columns([
                    TextColumn::make('created_at')->label('Diajukan')->dateTime('d/m/Y H:i')->sortable(),
                    TextColumn::make('murid.nama_lengkap')->label('Murid')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('kelas.nama')->label('Kelas')->sortable(),
                    TextColumn::make('jenis')
                        ->label('Jenis')
                        ->badge()
                        ->formatStateUsing(fn (JenisPengajuanIzin $state): string => $state->label())
                        ->color(fn (JenisPengajuanIzin $state): string => $state === JenisPengajuanIzin::Sakit ? 'warning' : 'info')
                        ->sortable(query: UrutKolom::menurutEnum('jenis', JenisPengajuanIzin::class)),
                    TextColumn::make('tanggal_mulai')
                        ->label('Tanggal')
                        ->state(fn (PengajuanIzin $record): string => KabariPengajuanIzin::rentang($record))
                        ->sortable(),
                    TextColumn::make('keterangan')->label('Keterangan')->limit(40)->tooltip(fn (PengajuanIzin $record): string => $record->keterangan)->searchable()->sortable()->toggleable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPengajuanIzin $state): string => $state->label())
                        ->color(fn (StatusPengajuanIzin $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusPengajuanIzin::class)),
                    TextColumn::make('pemroses.nama')->label('Diproses Oleh')->placeholder('-')->toggleable(isToggledHiddenByDefault: true)->sortable(),
                    UrutanTab::kolomWaktu('diproses_pada', 'Diproses'),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                ])
                ->filters([
                    SelectFilter::make('jenis')->label('Jenis')->options(JenisPengajuanIzin::pilihan()),
                    SelectFilter::make('kelas_id')->label('Kelas')->options(fn (): array => self::pilihanKelas()),
                ]),
            [
                Action::make('rincian')
                    ->label('Rincian')
                    ->icon('lucide-eye')
                    ->modalHeading(fn (PengajuanIzin $record): string => "Pengajuan {$record->jenis->label()} {$record->murid->nama_lengkap}")
                    ->modalContent(fn (PengajuanIzin $record) => view('filament.absensi.rincian-pengajuan', ['pengajuan' => $record, 'tanggal' => app(ProsesPengajuanIzin::class)->statusLama($record)]))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup')
                    ->visible(fn (PengajuanIzin $record): bool => Gate::allows('view', $record)),
                Action::make('terima')
                    ->label('Terima')
                    ->icon('lucide-circle-check')
                    ->color('success')
                    ->visible(fn (PengajuanIzin $record): bool => Gate::allows('proses', $record))
                    ->modalHeading(fn (PengajuanIzin $record): string => "Terima pengajuan {$record->murid->nama_lengkap}?")
                    ->modalDescription('Absensi diisi otomatis pada hari efektif di bawah ini. Status yang sudah ada pada tanggal itu ditimpa.')
                    ->modalContent(fn (PengajuanIzin $record) => view('filament.absensi.rincian-pengajuan', ['pengajuan' => $record, 'tanggal' => app(ProsesPengajuanIzin::class)->statusLama($record)]))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitActionLabel('Terima Pengajuan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (PengajuanIzin $record): void {
                        JalankanAksi::coba(fn () => app(ProsesPengajuanIzin::class)->terima(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Pengajuan diterima. Absensi sudah diisi.')->send();
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon('lucide-circle-x')
                    ->color('danger')
                    ->visible(fn (PengajuanIzin $record): bool => Gate::allows('proses', $record))
                    ->modalHeading(fn (PengajuanIzin $record): string => "Tolak pengajuan {$record->murid->nama_lengkap}?")
                    ->modalDescription('Wali menerima notifikasi portal beserta alasannya.')
                    ->schema([
                        Textarea::make('alasan')->label('Alasan Penolakan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                    ])
                    ->modalSubmitActionLabel('Tolak Pengajuan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (PengajuanIzin $record, array $data): void {
                        JalankanAksi::coba(fn () => app(ProsesPengajuanIzin::class)->tolak(JalankanAksi::pelaku(), $record, (string) ($data['alasan'] ?? '')));
                        Notification::make()->success()->title('Pengajuan ditolak.')->send();
                    }),
            ],
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada pengajuan')
            ->emptyStateDescription('Pengajuan izin dan sakit dari wali murid muncul di sini.');
    }

    /**
     * Hanya halaman daftar. Rincian, terima, dan tolak memakai jendela.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManagePengajuanIzin::route('/')];
    }
}
