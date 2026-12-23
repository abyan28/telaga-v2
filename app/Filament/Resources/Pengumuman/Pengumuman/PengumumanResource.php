<?php

namespace App\Filament\Resources\Pengumuman\Pengumuman;

use App\Actions\Pengumuman\HapusPengumuman;
use App\Actions\Pengumuman\SimpanPengumuman;
use App\Actions\Pengumuman\TarikPengumuman;
use App\Actions\Pengumuman\TerbitkanPengumuman;
use App\Enums\Pengumuman\SasaranPengumuman;
use App\Enums\Pengumuman\StatusPengumuman;
use App\Filament\Forms\Select;
use App\Filament\Resources\Pengumuman\Pengumuman\Pages\ManagePengumuman;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\PoinDialog;
use App\Filament\Support\UrutanTab;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Kelas;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Pengumuman\Pengumuman;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Pengumuman\PenentuPenerima;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use UnitEnum;

/**
 * Halaman Pengumuman (alur 8): daftar, buat draf, ubah, terbitkan, tarik, hapus draf, dan lihat pembaca. Aturannya ada di
 * App\Actions\Pengumuman. Wali kelas hanya mengirim ke kelasnya, dan hanya melihat pengumuman buatannya sendiri.
 */
class PengumumanResource extends Resource
{
    protected static ?string $model = Pengumuman::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-megaphone';

    protected static string|UnitEnum|null $navigationGroup = 'Komunikasi';

    protected static ?string $modelLabel = 'pengumuman';

    protected static ?string $pluralModelLabel = 'Pengumuman';

    protected static ?string $navigationLabel = 'Pengumuman';

    protected static ?string $slug = 'pengumuman';

    protected static ?int $navigationSort = 1;

    /**
     * Pengumuman yang boleh dilihat akun: miliknya sendiri, ditambah yang sudah terbit bagi pemegang izin kirim atau tarik.
     * Draf orang lain tidak pernah terlihat.
     *
     * @return Builder<Pengumuman>
     */
    public static function getEloquentQuery(): Builder
    {
        $akun = Auth::user();
        $query = Pengumuman::query();

        if (! $akun instanceof Akun) {
            return $query->whereRaw('1 = 0');
        }

        if ($akun->can('pengumuman.kirim') || $akun->can('pengumuman.tarik')) {
            return $query->where(fn (Builder $q) => $q->where('dibuat_oleh_id', $akun->id)->orWhere('status', '!=', StatusPengumuman::Draf));
        }

        return $query->where('dibuat_oleh_id', $akun->id);
    }

    /**
     * Isian pengumuman. Pada pengumuman yang sudah terbit, sasaran dikunci dan lampiran lama dapat dibuang.
     *
     * @return array<int, mixed>
     */
    public static function formulir(?Pengumuman $record = null): array
    {
        $akun = Auth::user();
        $semua = $akun instanceof Akun && $akun->can('pengumuman.kirim');
        $terbit = $record !== null && $record->status === StatusPengumuman::Terbit;
        $sisa = Pengumuman::MAKS_LAMPIRAN - ($record?->lampiran()->count() ?? 0);

        return [
            TextInput::make('judul')->label('Judul')->required()->maxLength(150)->extraInputAttributes(ValidasiPeramban::atribut()),
            Textarea::make('isi')->label('Isi Pengumuman')->required()->rows(7)->maxLength(10000)->extraInputAttributes(ValidasiPeramban::atribut()),
            Select::make('sasaran')
                ->label('Penerima')
                ->options($semua ? SasaranPengumuman::pilihan() : [SasaranPengumuman::Kelas->value => SasaranPengumuman::Kelas->label()])
                ->default($semua ? SasaranPengumuman::Semua->value : SasaranPengumuman::Kelas->value)
                ->required()
                ->live()
                ->disabled($terbit)
                ->helperText($terbit ? 'Penerima sudah ditetapkan saat terbit, jadi tidak dapat diubah.' : 'Wali yang punya beberapa anak dalam daftar penerima yang sama hanya menerima satu kali.'),
            Select::make('tingkat_ids')->label('Tingkat')->multiple()->required()->options(fn (): array => Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all())
                ->visible(fn (Get $get): bool => $get('sasaran') === SasaranPengumuman::Tingkat->value)->disabled($terbit),
            Select::make('kelas_ids')->label('Kelas')->multiple()->required()->options(fn (): array => self::pilihanKelas())
                ->visible(fn (Get $get): bool => $get('sasaran') === SasaranPengumuman::Kelas->value)->disabled($terbit),
            Select::make('periode_ids')->label('Periode PPDB')->multiple()->required()
                ->options(fn (): array => PeriodePpdb::query()->with('tahunAjaran')->get()->mapWithKeys(fn (PeriodePpdb $p): array => [$p->id => $p->nama()])->all())
                ->visible(fn (Get $get): bool => $get('sasaran') === SasaranPengumuman::PendaftarPpdb->value)->disabled($terbit),
            Toggle::make('kirim_email')->label('Kirim Juga Lewat Email')->helperText($terbit ? 'Pengumuman yang sudah terbit tidak dikirim ulang lewat email.' : 'Email dikirim beberapa saat lagi setelah pengumuman diterbitkan.')->disabled($terbit),
            CheckboxList::make('hapus_lampiran')
                ->label('Buang Lampiran')
                ->options(fn (): array => $record?->lampiran->pluck('nama_berkas_asli', 'id')->all() ?? [])
                ->visible(fn (): bool => $record !== null && $record->lampiran->isNotEmpty()),
            FileUpload::make('lampiran')
                ->label('Lampiran')
                ->helperText('Tidak wajib. Gambar atau PDF, paling banyak '.Pengumuman::MAKS_LAMPIRAN.' berkas per pengumuman, masing-masing 5 MB.')
                ->multiple()
                ->maxFiles(max($sisa, 0))
                ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'application/pdf'])
                ->maxSize(5120)
                ->storeFiles(false),
        ];
    }

    /**
     * Kelas yang boleh dipilih: semua bagi pemegang izin kirim, kelas yang diwalikan bagi wali kelas.
     *
     * @return array<int, string>
     */
    public static function pilihanKelas(): array
    {
        $akun = Auth::user();
        $kelas = Kelas::query()->with('tahunAjaran')->orderBy('nama');

        if ($akun instanceof Akun && ! $akun->can('pengumuman.kirim')) {
            $kelas->diampuOleh($akun, hanyaWaliKelas: true);
        }

        return $kelas->get()->mapWithKeys(fn (Kelas $k): array => [$k->id => "{$k->nama} ({$k->tahunAjaran->nama})"])->all();
    }

    /**
     * Isian dari record yang diubah.
     *
     * @return array<string, mixed>
     */
    public static function isian(Pengumuman $record): array
    {
        $rincian = $record->sasaran_rincian ?? [];

        return [
            'judul' => $record->judul,
            'isi' => $record->isi,
            'sasaran' => $record->sasaran->value,
            'tingkat_ids' => $record->sasaran === SasaranPengumuman::Tingkat ? $rincian : [],
            'kelas_ids' => $record->sasaran === SasaranPengumuman::Kelas ? $rincian : [],
            'periode_ids' => $record->sasaran === SasaranPengumuman::PendaftarPpdb ? $rincian : [],
            'kirim_email' => $record->kirim_email,
            'hapus_lampiran' => [],
        ];
    }

    /**
     * Mengubah isian formulir menjadi masukan SimpanPengumuman: data, lampiran baru, dan id lampiran yang dibuang.
     *
     * @param  array<string, mixed>  $data
     * @return array{0: array<string, mixed>, 1: list<UploadedFile>, 2: list<int>}
     */
    public static function masukan(array $data): array
    {
        $sasaran = $data['sasaran'] ?? SasaranPengumuman::Semua->value;
        $rincian = match ($sasaran) {
            SasaranPengumuman::Tingkat->value => $data['tingkat_ids'] ?? [],
            SasaranPengumuman::Kelas->value => $data['kelas_ids'] ?? [],
            SasaranPengumuman::PendaftarPpdb->value => $data['periode_ids'] ?? [],
            default => [],
        };
        $lampiran = array_values(array_filter((array) ($data['lampiran'] ?? []), fn (mixed $f): bool => $f instanceof UploadedFile));

        return [
            [
                'judul' => $data['judul'] ?? '',
                'isi' => $data['isi'] ?? '',
                'sasaran' => $sasaran,
                'sasaran_rincian' => array_values((array) $rincian),
                'kirim_email' => (bool) ($data['kirim_email'] ?? false),
            ],
            $lampiran,
            array_map('intval', (array) ($data['hapus_lampiran'] ?? [])),
        ];
    }

    /**
     * Data untuk daftar pembaca: penerima urut nama beserta anak yang membuatnya menjadi penerima (satu kueri tambahan).
     *
     * @return array{pengumuman: Pengumuman, anak: array<int, list<string>>}
     */
    public static function dataPembaca(Pengumuman $pengumuman): array
    {
        $pengumuman->load(['penerima' => fn ($q) => $q->orderBy('akun.nama')]);
        $anak = app(PenentuPenerima::class)->anakPerAkun(
            $pengumuman->sasaran,
            array_map('intval', $pengumuman->sasaran_rincian ?? []),
            $pengumuman->penerima->pluck('id')->map(fn ($id): int => (int) $id)->all(),
        );

        return ['pengumuman' => $pengumuman, 'anak' => $anak];
    }

    /**
     * Daftar pengumuman: judul, sasaran, status, pembuat, dan waktu terbit.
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
                    'ditarik' => ['ditarik_pada', 'desc'],
                ], fn (Builder $query): Builder => $query->orderBy('judul')))
                ->modifyQueryUsing(fn (Builder $query) => $query->with('pembuat')->withCount(['penerima', 'penerima as sudah_dibaca_count' => fn (Builder $q) => $q->whereNotNull('penerima_pengumuman.dibaca_pada')]))
                ->columns([
                    TextColumn::make('judul')->label('Judul')->weight('bold')->searchable()->sortable()->limit(50),
                    TextColumn::make('sasaran')
                        ->label('Penerima')
                        ->formatStateUsing(fn (SasaranPengumuman $state): string => $state->label())
                        ->sortable(query: UrutKolom::menurutEnum('sasaran', SasaranPengumuman::class)),
                    TextColumn::make('status')
                        ->label('Status')
                        ->badge()
                        ->formatStateUsing(fn (StatusPengumuman $state): string => $state->label())
                        ->color(fn (StatusPengumuman $state): string => $state->warna())
                        ->sortable(query: UrutKolom::menurutEnum('status', StatusPengumuman::class)),
                    TextColumn::make('penerima_count')
                        ->label('Dibaca')
                        ->state(fn (Pengumuman $record): string => $record->status === StatusPengumuman::Draf ? '-' : "{$record->sudah_dibaca_count} dari {$record->penerima_count}")
                        ->sortable(),
                    TextColumn::make('pembuat.nama')->label('Pembuat')->sortable()->toggleable(),
                    TextColumn::make('terbit_pada')->label('Terbit')->dateTime('d/m/Y H:i')->placeholder('-')->sortable(),
                    TextColumn::make('created_at')->label('Dibuat')->dateTime('d/m/Y H:i')->sortable()->toggleable(isToggledHiddenByDefault: true),
                    UrutanTab::kolomWaktu('ditarik_pada', 'Ditarik'),
                ]),
            [
                Action::make('pembaca')
                    ->label('Pembaca')
                    ->icon('lucide-eye')
                    ->visible(fn (Pengumuman $record): bool => Gate::allows('pembaca', $record))
                    ->modalHeading(fn (Pengumuman $record): string => "Pembaca {$record->judul}")
                    ->modalContent(fn (Pengumuman $record) => view('filament.pengumuman.pembaca', self::dataPembaca($record)))
                    ->modalWidth(Width::TwoExtraLarge)
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Tutup'),
                EditAction::make()
                    ->visible(fn (Pengumuman $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (Pengumuman $record): string => "Ubah Pengumuman {$record->judul}")
                    ->modalWidth(Width::ThreeExtraLarge)
                    ->schema(fn (Pengumuman $record): array => self::formulir($record))
                    ->fillForm(fn (Pengumuman $record): array => self::isian($record))
                    ->using(function (Pengumuman $record, array $data): Pengumuman {
                        [$isian, $lampiran, $hapus] = self::masukan($data);

                        return JalankanAksi::coba(fn () => app(SimpanPengumuman::class)->handle(JalankanAksi::pelaku(), $isian, $lampiran, $record, $hapus));
                    })
                    ->successNotificationTitle('Pengumuman disimpan.'),
                Action::make('terbitkan')
                    ->label('Terbitkan')
                    ->icon('lucide-send')
                    ->color('success')
                    ->visible(fn (Pengumuman $record): bool => Gate::allows('terbitkan', $record))
                    ->modalHeading(fn (Pengumuman $record): string => "Terbitkan {$record->judul}?")
                    ->modalDescription(PoinDialog::buat([
                        'Pengumuman dikirim kepada wali yang tercantum sebagai penerima saat diterbitkan.',
                        'Wali yang baru terdaftar setelah itu tidak akan menerima pengumuman tersebut.',
                        'Pengumuman yang sudah diterbitkan hanya dapat ditarik, bukan dihapus.',
                    ]))
                    ->modalSubmitActionLabel('Terbitkan')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (Pengumuman $record): void {
                        $terbit = JalankanAksi::coba(fn () => app(TerbitkanPengumuman::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Pengumuman diterbitkan.')->body($terbit->penerima()->count().' wali menjadi penerima.')->send();
                    }),
                Action::make('tarik')
                    ->label('Tarik')
                    ->icon('lucide-undo-2')
                    ->color('warning')
                    ->visible(fn (Pengumuman $record): bool => Gate::allows('tarik', $record))
                    ->modalHeading(fn (Pengumuman $record): string => "Tarik {$record->judul}?")
                    ->modalDescription('Pengumuman tidak lagi tampil di beranda wali, tetapi tetap tersimpan.')
                    ->modalSubmitActionLabel('Tarik Pengumuman')
                    ->modalCancelActionLabel('Kembali')
                    ->action(function (Pengumuman $record): void {
                        JalankanAksi::coba(fn () => app(TarikPengumuman::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()->success()->title('Pengumuman ditarik.')->send();
                    }),
                DeleteAction::make()
                    ->visible(fn (Pengumuman $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (Pengumuman $record): string => "Hapus draf {$record->judul}?")
                    ->modalDescription('Draf dan lampirannya dihapus permanen.')
                    ->using(function (Pengumuman $record): bool {
                        JalankanAksi::coba(fn () => app(HapusPengumuman::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_IKON)
            ->emptyStateHeading('Belum ada pengumuman')
            ->emptyStateDescription('Buat pengumuman untuk wali murid. Pengumuman baru berstatus Draf sampai diterbitkan.');
    }

    /**
     * Hanya halaman daftar. Buat, ubah, terbitkan, dan tarik memakai jendela.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return ['index' => ManagePengumuman::route('/')];
    }
}
