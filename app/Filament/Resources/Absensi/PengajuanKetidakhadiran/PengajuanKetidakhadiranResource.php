<?php

namespace App\Filament\Resources\Absensi\PengajuanKetidakhadiran;

use App\Actions\Absensi\ProsesPengajuanKetidakhadiran;
use App\Actions\Absensi\UbahPengajuanKetidakhadiran;
use App\Enums\Absensi\StatusPengajuanIzin;
use App\Enums\Sistem\JenisBerkas;
use App\Filament\Resources\Absensi\PengajuanKetidakhadiran\Pages\ManagePengajuanKetidakhadiran;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Absensi\PengajuanKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Policies\Absensi\PengajuanKetidakhadiranPolicy;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Pengajuan Ketidakhadiran (alur 10). Pegawai melihat miliknya, pemroses melihat semua. Aturannya ada di
 * AjukanKetidakhadiran, ProsesPengajuanKetidakhadiran, dan UbahPengajuanKetidakhadiran.
 */
class PengajuanKetidakhadiranResource extends Resource
{
    protected static ?string $model = PengajuanKetidakhadiran::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-clock';

    protected static string|UnitEnum|null $navigationGroup = 'Absensi';

    protected static ?string $modelLabel = 'pengajuan ketidakhadiran';

    protected static ?string $pluralModelLabel = 'Pengajuan Ketidakhadiran';

    protected static ?string $navigationLabel = 'Pengajuan Ketidakhadiran';

    protected static ?string $slug = 'pengajuan-ketidakhadiran';

    protected static ?int $navigationSort = 6;

    /**
     * Semua pengajuan bagi pelihat dan pemroses, selain itu hanya milik sendiri.
     *
     * @return Builder<PengajuanKetidakhadiran>
     */
    public static function getEloquentQuery(): Builder
    {
        $akun = Auth::user();
        $query = PengajuanKetidakhadiran::query();

        return $akun instanceof Akun && PengajuanKetidakhadiranPolicy::melihatSemua($akun) ? $query : $query->where('akun_id', Auth::id());
    }

    /**
     * Jumlah yang menunggu, sebagai lencana menu untuk pemroses.
     */
    public static function getNavigationBadge(): ?string
    {
        if (! (Auth::user()?->can('absensi_pegawai.proses_pengajuan') ?? false)) {
            return null;
        }

        $jumlah = PengajuanKetidakhadiran::query()->menunggu()->count();

        return $jumlah > 0 ? (string) $jumlah : null;
    }

    /**
     * Isian unggah bukti.
     */
    public static function isianBukti(): FileUpload
    {
        return FileUpload::make('lampiran')
            ->label('Bukti')
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
            ->maxSize(JenisBerkas::LampiranPengajuan->batasKb())
            ->storeFiles(false);
    }

    /**
     * Berkas unggahan dari isian formulir, atau null.
     */
    public static function berkasDari(mixed $isi): ?UploadedFile
    {
        $isi = is_array($isi) ? reset($isi) : $isi;

        return $isi instanceof UploadedFile ? $isi : null;
    }

    /**
     * Tabel daftar pengajuan.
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
                ], fn (Builder $query): Builder => $query->orderByRaw('(select nama from akun where akun.id = pengajuan_ketidakhadiran.akun_id)')))
                ->modifyQueryUsing(fn (Builder $query) => $query->with(['pegawai', 'jenis', 'pemroses']))
                ->columns([
                    TextColumn::make('created_at')->label('Diajukan')->dateTime('d/m/Y H:i')->sortable(),
                    TextColumn::make('pegawai.nama')->label('Pegawai')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('jenis.nama')->label('Jenis')->badge()->color('info')->sortable(),
                    TextColumn::make('tanggal_mulai')->label('Tanggal')->state(fn (PengajuanKetidakhadiran $record): string => $record->rentang())->sortable(),
                    TextColumn::make('keterangan')->label('Keterangan')->limit(40)->tooltip(fn (PengajuanKetidakhadiran $record): string => $record->keterangan)->searchable()->sortable()->toggleable(),
                    IconColumn::make('lampiran')->label('Bukti')->boolean()->state(fn (PengajuanKetidakhadiran $record): bool => $record->lampiran !== null)->sortable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPengajuanIzin $state): string => $state->label())
                        ->color(fn (StatusPengajuanIzin $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusPengajuanIzin::class)),
                    TextColumn::make('pemroses.nama')->label('Diproses Oleh')->placeholder('-')->sortable()->toggleable(isToggledHiddenByDefault: true),
                    UrutanTab::kolomWaktu('diproses_pada', 'Diproses'),
                    UrutanTab::kolomWaktu('dibatalkan_pada', 'Dibatalkan'),
                ])
                ->filters([
                    SelectFilter::make('jenis_ketidakhadiran_id')->label('Jenis')->options(fn (): array => JenisKetidakhadiran::query()->orderBy('urutan')->pluck('nama', 'id')->all()),
                ]),
            [
                Action::make('rincian')
                    ->label('Rincian')
                    ->icon('lucide-eye')
                    ->visible(fn (PengajuanKetidakhadiran $record): bool => Gate::allows('view', $record))
                    ->modalHeading(fn (PengajuanKetidakhadiran $record): string => "Pengajuan {$record->jenis->nama} {$record->pegawai->nama}")
                    ->modalContent(fn (PengajuanKetidakhadiran $record): View => self::rincian($record))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                Action::make('unggahBukti')
                    ->label('Unggah Bukti')
                    ->icon('lucide-upload')
                    ->visible(fn (PengajuanKetidakhadiran $record): bool => Gate::allows('kelola', $record))
                    ->modalHeading('Unggah Bukti')
                    ->modalDescription('Foto (JPG, PNG, WebP) atau PDF, paling besar 5 MB. Bukti lama diganti.')
                    ->schema([self::isianBukti()->required()])
                    ->modalSubmitActionLabel('Unggah')
                    ->action(function (PengajuanKetidakhadiran $record, array $data): void {
                        $berkas = self::berkasDari($data['lampiran'] ?? null);

                        if ($berkas === null) {
                            return;
                        }

                        JalankanAksi::coba(fn () => app(UbahPengajuanKetidakhadiran::class)->unggahBukti(JalankanAksi::pelaku(), $record, $berkas));
                        Notification::make()->success()->title('Bukti tersimpan.')->send();
                    }),
                Action::make('batalkan')
                    ->label('Batalkan')
                    ->icon('lucide-ban')
                    ->color('danger')
                    ->visible(fn (PengajuanKetidakhadiran $record): bool => Gate::allows('kelola', $record))
                    ->requiresConfirmation()
                    ->modalHeading('Batalkan pengajuan ini?')
                    ->modalDescription(fn (PengajuanKetidakhadiran $record): string => "{$record->jenis->nama}, {$record->rentang()}.")
                    ->modalSubmitActionLabel('Batalkan Pengajuan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (PengajuanKetidakhadiran $record): void {
                        JalankanAksi::coba(fn () => app(UbahPengajuanKetidakhadiran::class)->batalkan(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Pengajuan dibatalkan.')->send();
                    }),
                Action::make('terima')
                    ->label('Terima')
                    ->icon('lucide-circle-check')
                    ->color('success')
                    ->visible(fn (PengajuanKetidakhadiran $record): bool => Gate::allows('proses', $record))
                    ->modalHeading(fn (PengajuanKetidakhadiran $record): string => "Terima pengajuan {$record->pegawai->nama}?")
                    ->modalDescription('Ketidakhadiran dicatat pada setiap hari kerja di bawah ini. Absen yang sudah ada pada tanggal itu ditimpa.')
                    ->modalContent(fn (PengajuanKetidakhadiran $record): View => self::rincian($record))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitActionLabel('Terima Pengajuan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (PengajuanKetidakhadiran $record): void {
                        JalankanAksi::coba(fn () => app(ProsesPengajuanKetidakhadiran::class)->terima(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Pengajuan diterima. Ketidakhadiran sudah dicatat.')->send();
                    }),
                Action::make('tolak')
                    ->label('Tolak')
                    ->icon('lucide-circle-x')
                    ->color('danger')
                    ->visible(fn (PengajuanKetidakhadiran $record): bool => Gate::allows('proses', $record))
                    ->modalHeading(fn (PengajuanKetidakhadiran $record): string => "Tolak pengajuan {$record->pegawai->nama}?")
                    ->modalDescription('Pegawai menerima notifikasi portal beserta alasannya.')
                    ->schema([Textarea::make('alasan')->label('Alasan Penolakan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut())])
                    ->modalSubmitActionLabel('Tolak Pengajuan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (PengajuanKetidakhadiran $record, array $data): void {
                        JalankanAksi::coba(fn () => app(ProsesPengajuanKetidakhadiran::class)->tolak(JalankanAksi::pelaku(), $record, (string) ($data['alasan'] ?? '')));
                        Notification::make()->success()->title('Pengajuan ditolak.')->send();
                    }),
            ],
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada pengajuan')
            ->emptyStateDescription('Pengajuan Sakit, Izin, dan cuti pegawai muncul di sini.');
    }

    /**
     * Isi jendela rincian.
     */
    private static function rincian(PengajuanKetidakhadiran $pengajuan): View
    {
        return view('filament.absensi.rincian-ketidakhadiran', ['pengajuan' => $pengajuan, 'tanggal' => app(ProsesPengajuanKetidakhadiran::class)->statusLama($pengajuan)]);
    }

    /**
     * Hanya halaman daftar. Aksi lain memakai jendela.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManagePengajuanKetidakhadiran::route('/')];
    }
}
