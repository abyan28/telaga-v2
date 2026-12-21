<?php

namespace App\Filament\Pages\Absensi;

use App\Actions\Absensi\CatatKetidakhadiranPegawai;
use App\Actions\Absensi\KoreksiAbsensiPegawai;
use App\Enums\Absensi\StatusAbsensiPegawai;
use App\Filament\Clusters\MenuAbsensiPegawai;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Absensi\AbsensiPegawai;
use App\Models\Absensi\JenisKetidakhadiran;
use App\Models\Sistem\Akun;
use App\Support\Absensi\KalenderSekolah;
use App\Support\Absensi\RekapPegawai;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TimePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * Tab Kehadiran Harian (alur 10): status setiap pegawai pada satu tanggal, dengan aksi Koreksi per baris dan tombol
 * Catat Ketidakhadiran untuk pemegang `absensi_pegawai.koreksi`.
 *
 * @property-read Schema $form
 */
class KehadiranPegawai extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = MenuAbsensiPegawai::class;

    protected static ?string $title = 'Kehadiran Harian';

    protected static ?string $navigationLabel = 'Kehadiran Harian';

    protected static ?string $slug = 'kehadiran';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-check';

    protected static ?int $navigationSort = 1;

    /** @var array<string, mixed> */
    public ?array $data = [];

    /**
     * Catatan tanggal terpilih per akun, dibaca sekali per permintaan.
     *
     * @var array<int, AbsensiPegawai>|null
     */
    private ?array $catatan = null;

    /**
     * Terbuka untuk pemegang `absensi_pegawai.lihat` atau `.koreksi`.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && ($akun->can('absensi_pegawai.lihat') || $akun->can('absensi_pegawai.koreksi'));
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
     * Tanggal awal: dari `?tanggal=` jika sah, selain itu hari ini.
     */
    public function mount(): void
    {
        $diminta = request()->query('tanggal');
        $sah = is_string($diminta) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $diminta) === 1;

        $this->form->fill(['tanggal' => $sah ? $diminta : today()->toDateString()]);
    }

    /**
     * Pilihan tanggal.
     */
    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->columns(['default' => 1, 'sm' => 3])->components([
            DatePicker::make('tanggal')->label('Tanggal')->native(false)->displayFormat('d/m/Y')->live()
                ->afterStateUpdated(function (): void {
                    $this->catatan = null;
                    $this->resetTable();
                }),
        ]);
    }

    /**
     * Tanggal yang dipilih.
     */
    public function tanggal(): Carbon
    {
        $nilai = substr((string) ($this->data['tanggal'] ?? ''), 0, 10);

        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $nilai) === 1 ? Carbon::parse($nilai) : today();
    }

    /**
     * Isi halaman: tanggal, keterangan bukan hari kerja, lalu tabel.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            Callout::make('Bukan hari kerja')
                ->description('Tidak ada absensi yang diharapkan pada tanggal ini.')
                ->icon('lucide-calendar-off')
                ->warning()
                ->visible(fn (): bool => ! $this->hariKerja()),
            EmbeddedTable::make(),
        ]);
    }

    /**
     * Tombol Catat Ketidakhadiran.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('catatKetidakhadiran')
                ->label('Catat Ketidakhadiran')
                ->icon('lucide-user-x')
                ->visible(fn (): bool => Auth::user()?->can('absensi_pegawai.koreksi') ?? false)
                ->modalHeading('Catat Ketidakhadiran Pegawai')
                ->modalDescription('Dicatat pada setiap hari kerja dalam rentang. Absen yang sudah ada pada tanggal itu ditimpa.')
                ->modalSubmitActionLabel('Catat')
                ->schema([
                    Select::make('akun_id')->label('Pegawai')->searchable()->required()
                        ->options(fn (): array => Akun::query()->where('wajib_absen', true)->whereKeyNot(Auth::id())->orderBy('nama')->pluck('nama', 'id')->all()),
                    Select::make('jenis_ketidakhadiran_id')->label('Jenis')->required()->options(fn (): array => JenisKetidakhadiran::pilihan()),
                    DatePicker::make('tanggal_mulai')->label('Tanggal Mulai')->native(false)->displayFormat('d/m/Y')->required()->default(fn (): string => $this->tanggal()->toDateString()),
                    DatePicker::make('tanggal_selesai')->label('Tanggal Selesai')->native(false)->displayFormat('d/m/Y')->required()->tidakSebelum('tanggal_mulai')
                        ->validationMessages(['after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.'])
                        ->default(fn (): string => $this->tanggal()->toDateString()),
                    Textarea::make('alasan')->label('Alasan')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
                ])
                ->action(function (array $data): void {
                    $hari = JalankanAksi::coba(fn () => app(CatatKetidakhadiranPegawai::class)->handle(JalankanAksi::pelaku(), $data));
                    $this->catatan = null;
                    Notification::make()->success()->title("Ketidakhadiran dicatat pada {$hari} hari kerja.")->send();
                }),
        ];
    }

    /**
     * Apakah tanggal terpilih hari kerja pegawai. Dibaca sekali untuk semua baris.
     */
    private function hariKerja(): bool
    {
        $tanggal = $this->tanggal()->toDateString();

        return once(fn (): bool => app(KalenderSekolah::class)->hariKerja(Carbon::parse($tanggal)));
    }

    /**
     * Catatan tanggal terpilih milik satu pegawai.
     */
    private function catatanDari(Akun $akun): ?AbsensiPegawai
    {
        $this->catatan ??= AbsensiPegawai::query()->with('jenisKetidakhadiran')->whereDate('tanggal', $this->tanggal())->get()->keyBy('akun_id')->all();

        return $this->catatan[$akun->id] ?? null;
    }

    /**
     * Urutan menurut catatan tanggal terpilih. Pegawai tanpa nilai ditaruh paling akhir.
     */
    private function urutCatatan(string $rumus): Closure
    {
        return UrutKolom::menurutSubkueri(fn () => AbsensiPegawai::query()
            ->selectRaw($rumus)
            ->whereColumn('absensi_pegawai.akun_id', 'akun.id')
            ->whereDate('tanggal', $this->tanggal()));
    }

    /**
     * Pegawai beserta status, jam, tanda, dan keterangannya.
     */
    public function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->query(fn (): Builder => app(RekapPegawai::class)->pegawai($this->tanggal(), $this->tanggal()))
                ->defaultSort('nama')
                ->paginated(false)
                ->columns([
                    TextColumn::make('nama')->label('Pegawai')->weight('bold')->searchable()->sortable(),
                    TextColumn::make('status_hari')
                        ->label('Status')
                        ->badge()
                        ->state(function (Akun $record): string {
                            $catatan = $this->catatanDari($record);

                            if ($catatan === null && ! $this->hariKerja()) {
                                return 'Libur';
                            }

                            if ($catatan === null && $this->tanggal()->isAfter(today())) {
                                return 'Belum waktunya';
                            }

                            $status = RekapPegawai::status($catatan, $this->tanggal());

                            return $status === StatusAbsensiPegawai::TidakHadir ? (string) $catatan?->jenisKetidakhadiran?->nama : $status->label();
                        })
                        ->color(fn (Akun $record): string => RekapPegawai::status($this->catatanDari($record), $this->tanggal())->warna())
                        ->sortable(query: $this->urutCatatan("if(jam_masuk is not null, '1', concat('2', coalesce((select nama from jenis_ketidakhadiran where jenis_ketidakhadiran.id = absensi_pegawai.jenis_ketidakhadiran_id), '')))")),
                    TextColumn::make('jam_masuk')->label('Masuk')->state(fn (Akun $record): string => AbsensiPegawai::jam($this->catatanDari($record)?->jam_masuk))
                        ->description(fn (Akun $record): ?string => $this->catatanDari($record)?->metode_masuk?->label())
                        ->sortable(query: $this->urutCatatan('jam_masuk')),
                    TextColumn::make('jam_pulang')->label('Pulang')->state(fn (Akun $record): string => AbsensiPegawai::jam($this->catatanDari($record)?->jam_pulang))
                        ->description(fn (Akun $record): ?string => $this->catatanDari($record)?->metode_pulang?->label())
                        ->sortable(query: $this->urutCatatan('jam_pulang')),
                    TextColumn::make('tanda')
                        ->label('Tanda')
                        ->badge()
                        ->color('warning')
                        ->state(function (Akun $record): array {
                            $catatan = $this->catatanDari($record);

                            return $catatan === null ? [] : RekapPegawai::tanda($catatan);
                        })
                        ->placeholder('-')
                        // Menurut banyaknya tanda. Tanpa tanda ditaruh di akhir.
                        ->sortable(query: $this->urutCatatan('nullif(coalesce(time_to_sec(jam_masuk) div 60 > time_to_sec(jam_masuk_resmi) div 60 + toleransi_menit, 0) + coalesce(time_to_sec(jam_pulang) div 60 < time_to_sec(jam_pulang_resmi) div 60 - toleransi_menit, 0) + (jam_masuk is not null and jam_pulang is null and tanggal < curdate()), 0)')),
                    TextColumn::make('keterangan_hari')
                        ->label('Keterangan')
                        ->state(fn (Akun $record): ?string => $this->catatanDari($record)?->keterangan)
                        ->limit(40)
                        ->placeholder('-')
                        ->toggleable()
                        ->sortable(query: $this->urutCatatan('keterangan')),
                ]),
            [$this->aksiKoreksi()],
        ), Datatable::MODE_IKON)
            ->checkIfRecordIsSelectableUsing(fn (Akun $record): bool => $this->dapatDitandaiHadir($record))
            ->pushToolbarActions([$this->aksiTandaiHadir()])
            ->emptyStateHeading('Belum ada pegawai wajib absen')
            ->emptyStateDescription('Guru dan Kepala RA ditandai otomatis. Staf lain ditandai di Profil Pegawai.');
    }

    /**
     * Aksi Koreksi: tidak tersedia untuk diri sendiri atau di luar hari kerja.
     */
    private function aksiKoreksi(): Action
    {
        return Action::make('koreksi')
            ->label('Koreksi')
            ->icon('lucide-pen-line')
            ->visible(fn (Akun $record): bool => (Auth::user()?->can('absensi_pegawai.koreksi') ?? false)
                && $record->id !== Auth::id()
                && $this->hariKerja())
            ->modalHeading(fn (Akun $record): string => "Koreksi {$record->nama}, ".$this->tanggal()->format('d/m/Y'))
            ->modalDescription('Nilai lama dan baru dicatat di log aktivitas.')
            ->modalSubmitActionLabel('Simpan Koreksi')
            ->fillForm(fn (Akun $record): array => $this->isianKoreksi($this->catatanDari($record)))
            ->schema(fn (Akun $record): array => [
                Radio::make('keadaan')->label('Keadaan')->required()->live()->options([
                    KoreksiAbsensiPegawai::HADIR => 'Hadir',
                    KoreksiAbsensiPegawai::TIDAK_HADIR => 'Tidak hadir dengan keterangan',
                    KoreksiAbsensiPegawai::KOSONG => 'Hapus catatan hari ini',
                ]),
                TextEntry::make('masuk_tercatat')->label('Datang')
                    ->state(function () use ($record): string {
                        $catatan = $this->catatanDari($record);

                        return 'Masuk tercatat pukul '.AbsensiPegawai::jam($catatan?->jam_masuk).' lewat '.mb_strtolower((string) $catatan?->metode_masuk?->label()).'. Jam ini dipertahankan.';
                    })
                    ->visible(fn (Get $get): bool => $get('keadaan') === KoreksiAbsensiPegawai::HADIR && KoreksiAbsensiPegawai::masukAsli($this->catatanDari($record))),
                Radio::make('datang')->label('Datang')->required()->live()->inline()
                    ->options([KoreksiAbsensiPegawai::TEPAT_WAKTU => 'Tepat waktu', KoreksiAbsensiPegawai::TERLAMBAT => 'Terlambat'])
                    ->visible(fn (Get $get): bool => $get('keadaan') === KoreksiAbsensiPegawai::HADIR && ! KoreksiAbsensiPegawai::masukAsli($this->catatanDari($record))),
                TimePicker::make('jam_masuk')->label('Jam Masuk')->seconds(false)->required()
                    ->visible(fn (Get $get): bool => $get('keadaan') === KoreksiAbsensiPegawai::HADIR && $get('datang') === KoreksiAbsensiPegawai::TERLAMBAT && ! KoreksiAbsensiPegawai::masukAsli($this->catatanDari($record))),
                Radio::make('pulang')->label('Pulang')->required()->live()
                    ->options([
                        KoreksiAbsensiPegawai::SESUAI_JAM_PULANG => 'Sesuai jam pulang',
                        KoreksiAbsensiPegawai::PULANG_CEPAT => 'Pulang cepat',
                        KoreksiAbsensiPegawai::TIDAK_ABSEN_PULANG => 'Tidak absen pulang',
                    ])
                    ->disableOptionWhen(fn (string $value): bool => $value === KoreksiAbsensiPegawai::SESUAI_JAM_PULANG && ! $this->jamPulangLewat($this->catatanDari($record)))
                    ->helperText(fn (): ?string => $this->jamPulangLewat($this->catatanDari($record)) ? null : 'Jam pulang resmi hari ini belum lewat.')
                    ->visible(fn (Get $get): bool => $get('keadaan') === KoreksiAbsensiPegawai::HADIR),
                TimePicker::make('jam_pulang')->label('Jam Pulang')->seconds(false)->required()
                    ->visible(fn (Get $get): bool => $get('keadaan') === KoreksiAbsensiPegawai::HADIR && $get('pulang') === KoreksiAbsensiPegawai::PULANG_CEPAT),
                Select::make('jenis_ketidakhadiran_id')->label('Jenis')->required()->options(fn (): array => JenisKetidakhadiran::pilihan())->visible(fn (Get $get): bool => $get('keadaan') === KoreksiAbsensiPegawai::TIDAK_HADIR),
                Textarea::make('alasan')->label('Alasan Koreksi')->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->action(function (Akun $record, array $data): void {
                foreach (['jam_masuk', 'jam_pulang'] as $jam) {
                    $data[$jam] = filled($data[$jam] ?? null) ? substr((string) $data[$jam], 0, 5) : null;
                }

                JalankanAksi::coba(fn () => app(KoreksiAbsensiPegawai::class)->handle(JalankanAksi::pelaku(), $record, $this->tanggal(), $data));
                $this->catatan = null;
                Notification::make()->success()->title("Absensi {$record->nama} dikoreksi.")->send();
            });
    }

    /**
     * Isian awal jendela Koreksi dari catatan hari itu (keputusan 154): Tepat waktu dan Sesuai jam pulang sebagai
     * bawaan, atau keadaan yang sudah tercatat. Sesuai jam pulang tidak dipilih jika jam pulang resmi belum lewat.
     *
     * @return array<string, mixed>
     */
    private function isianKoreksi(?AbsensiPegawai $catatan): array
    {
        $terlambat = $catatan !== null && $catatan->menitTerlambat() > 0;
        $cepat = $catatan !== null && $catatan->menitPulangCepat() > 0;

        $pulang = match (true) {
            $cepat => KoreksiAbsensiPegawai::PULANG_CEPAT,
            $catatan?->jam_pulang !== null || $this->jamPulangLewat($catatan) => KoreksiAbsensiPegawai::SESUAI_JAM_PULANG,
            default => KoreksiAbsensiPegawai::TIDAK_ABSEN_PULANG,
        };

        return [
            'keadaan' => $catatan?->jenis_ketidakhadiran_id !== null ? KoreksiAbsensiPegawai::TIDAK_HADIR : KoreksiAbsensiPegawai::HADIR,
            'datang' => $terlambat ? KoreksiAbsensiPegawai::TERLAMBAT : KoreksiAbsensiPegawai::TEPAT_WAKTU,
            'jam_masuk' => $terlambat ? substr((string) $catatan->jam_masuk, 0, 5) : null,
            'pulang' => $pulang,
            'jam_pulang' => $cepat ? substr((string) $catatan->jam_pulang, 0, 5) : null,
            'jenis_ketidakhadiran_id' => $catatan?->jenis_ketidakhadiran_id,
        ];
    }

    /**
     * Apakah jam pulang resmi pada tanggal terpilih sudah lewat. Jam resmi dibaca dari salinan catatan jika ada.
     */
    private function jamPulangLewat(?AbsensiPegawai $catatan): bool
    {
        $jam = $catatan->jam_pulang_resmi ?? app(KalenderSekolah::class)->jamKerja($this->tanggal())['pulang'];

        return ! Carbon::parse($this->tanggal()->toDateString().' '.$jam)->gt(now());
    }

    /**
     * Pegawai yang dapat dicentang untuk Tandai Hadir: bukan diri sendiri, tidak tercatat tidak hadir dengan
     * keterangan, dan absennya belum lengkap.
     */
    private function dapatDitandaiHadir(Akun $record): bool
    {
        $catatan = $this->catatanDari($record);

        return (Auth::user()?->can('absensi_pegawai.koreksi') ?? false)
            && $record->id !== Auth::id()
            && $this->hariKerja()
            && $catatan?->jenis_ketidakhadiran_id === null
            && ($catatan?->jam_masuk === null || $catatan->jam_pulang === null);
    }

    /**
     * Aksi massal Tandai Hadir untuk kejadian yang menggagalkan absen banyak pegawai (keputusan 154).
     */
    private function aksiTandaiHadir(): BulkAction
    {
        return BulkAction::make('tandaiHadir')
            ->label('Tandai Hadir')
            ->icon('lucide-user-check')
            ->visible(fn (): bool => (Auth::user()?->can('absensi_pegawai.koreksi') ?? false) && $this->hariKerja())
            ->modalHeading(fn (): string => 'Tandai Hadir, '.$this->tanggal()->format('d/m/Y'))
            ->modalDescription('Pegawai yang dicentang dicatat Tepat waktu dan Sesuai jam pulang. Yang sudah absen Masuk hanya dilengkapi Pulang-nya, dan Pulang dibiarkan kosong jika jam pulang resmi belum lewat. Setiap pegawai dicatat di log.')
            ->modalSubmitActionLabel('Tandai Hadir')
            ->schema([
                Textarea::make('alasan')->label('Alasan Koreksi')->required()->maxLength(255)
                    ->placeholder('Misalnya: listrik mati, alat absen tidak menyala.')
                    ->extraInputAttributes(ValidasiPeramban::atribut()),
            ])
            ->deselectRecordsAfterCompletion()
            ->action(function (Collection $records, array $data): void {
                $hasil = JalankanAksi::coba(fn () => app(KoreksiAbsensiPegawai::class)->tandaiHadir(JalankanAksi::pelaku(), $records, $this->tanggal(), (string) ($data['alasan'] ?? '')));
                $this->catatan = null;

                Notification::make()->success()
                    ->title("{$hasil['ditandai']} pegawai ditandai hadir.")
                    ->body($hasil['dilewati'] === [] ? null : 'Dilewati: '.implode(', ', $hasil['dilewati']).'.')
                    ->send();
            });
    }
}
