<?php

namespace App\Filament\Resources\Kesiswaan\TahunAjaran;

use App\Actions\Kesiswaan\AktifkanTahunAjaran;
use App\Actions\Kesiswaan\HapusTahunAjaran;
use App\Actions\Kesiswaan\PeringatanAktivasi;
use App\Actions\Kesiswaan\SimpanTahunAjaran;
use App\Actions\Kesiswaan\TerapkanRencanaKenaikan;
use App\Enums\Kesiswaan\HasilKenaikan;
use App\Enums\Kesiswaan\JenisSemester;
use App\Enums\Kesiswaan\StatusTahunAjaran;
use App\Filament\Clusters\TahunAjaranDanKelas;
use App\Filament\Forms\DatePicker;
use App\Filament\Resources\Kesiswaan\TahunAjaran\Pages\ManageTahunAjaran;
use App\Filament\Support\AksiBaris;
use App\Filament\Support\Datatable;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\UrutKolom;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\RencanaKenaikan;
use App\Models\Kesiswaan\Semester;
use App\Models\Kesiswaan\TahunAjaran;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Support\Enums\Width;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\HtmlString;

/**
 * Halaman Tahun ajaran (alur 4): daftar, tambah, ubah, aktifkan, dan hapus tahun ajaran beserta semesternya.
 * Pemegang izin akademik.lihat hanya melihat. Semua aturan ada di App\Actions\Kesiswaan.
 */
class TahunAjaranResource extends Resource
{
    protected static ?string $model = TahunAjaran::class;

    protected static ?string $cluster = TahunAjaranDanKelas::class;

    protected static string|BackedEnum|null $navigationIcon = 'lucide-calendar-days';

    protected static ?string $modelLabel = 'tahun ajaran';

    protected static ?string $pluralModelLabel = 'Tahun Ajaran';

    protected static ?string $navigationLabel = 'Tahun Ajaran';

    protected static ?string $slug = 'tahun-ajaran';

    protected static ?int $navigationSort = 1;

    /**
     * Isian tahun ajaran: nama, tanggal tahun, dan tanggal kedua semester.
     * Kuncinya sama dengan yang dibaca SimpanTahunAjaran.
     *
     * @return array<int, mixed>
     */
    public static function formulir(): array
    {
        $tanggal = fn (string $kunci, string $label): DatePicker => DatePicker::make($kunci)
            ->label($label)
            ->native(false)
            ->displayFormat('d/m/Y')
            ->required();

        return [
            TextInput::make('nama')
                ->label('Nama Tahun Ajaran')
                ->placeholder('2027/2028')
                ->required()
                ->maxLength(9)
                ->regex('/^\d{4}\/\d{4}$/')
                ->validationMessages(['regex' => 'Nama tahun ajaran berbentuk 2027/2028.'])
                ->extraInputAttributes(ValidasiPeramban::atribut(tambahan: [
                    'pattern' => '[0-9]{4}/[0-9]{4}',
                    'title' => 'Nama tahun ajaran berbentuk 2027/2028.',
                ])),
            Section::make('Tahun Ajaran')->icon('lucide-calendar-range')->columns(2)->schema([
                $tanggal('tanggal_mulai', 'Tanggal Mulai'),
                $tanggal('tanggal_selesai', 'Tanggal Selesai')->tidakSebelum('tanggal_mulai'),
            ]),
            Section::make('Semester Ganjil')->icon('lucide-calendar-days')->columns(2)->schema([
                $tanggal('ganjil_mulai', 'Tanggal Mulai'),
                $tanggal('ganjil_selesai', 'Tanggal Selesai')->tidakSebelum('ganjil_mulai'),
            ]),
            Section::make('Semester Genap')->icon('lucide-calendar-days')->columns(2)->schema([
                $tanggal('genap_mulai', 'Tanggal Mulai'),
                $tanggal('genap_selesai', 'Tanggal Selesai')->tidakSebelum('genap_mulai'),
            ]),
        ];
    }

    /**
     * Isian formulir dari tahun ajaran yang sudah ada, untuk dialog Ubah.
     *
     * @return array<string, string|null>
     */
    public static function isian(TahunAjaran $tahun): array
    {
        $isian = [
            'nama' => $tahun->nama,
            'tanggal_mulai' => $tahun->tanggal_mulai->toDateString(),
            'tanggal_selesai' => $tahun->tanggal_selesai->toDateString(),
        ];

        foreach ([JenisSemester::Ganjil, JenisSemester::Genap] as $jenis) {
            $semester = $tahun->semesterJenis($jenis);
            $isian["{$jenis->value}_mulai"] = $semester?->tanggal_mulai->toDateString();
            $isian["{$jenis->value}_selesai"] = $semester?->tanggal_selesai->toDateString();
        }

        return $isian;
    }

    /**
     * Daftar tahun ajaran: terbaru di atas, dengan status, tanggal, dan jumlah kelas.
     */
    public static function table(Table $table): Table
    {
        return Datatable::pada(AksiBaris::pada(
            $table
                ->defaultSort('tanggal_mulai', 'desc')
                ->modifyQueryUsing(fn (Builder $query) => $query->with('semester')->withCount('kelas'))
                ->columns([
                    TextColumn::make('nama')->label('Tahun Ajaran')->weight('bold')->sortable(),
                    TextColumn::make('status')
                        ->label('Status')
                        ->sortable(query: UrutKolom::menurutEnum('tahun_ajaran.status', StatusTahunAjaran::class))
                        ->badge()
                        ->formatStateUsing(fn (StatusTahunAjaran $state): string => $state->label())
                        ->color(fn (StatusTahunAjaran $state): string => match ($state) {
                            StatusTahunAjaran::Aktif => 'success',
                            StatusTahunAjaran::Disiapkan => 'warning',
                            StatusTahunAjaran::Selesai => 'gray',
                        }),
                    TextColumn::make('rentang')
                        ->label('Tanggal')
                        // Rentang tanggal dua baris agar kolom Aksi muat di 1280 px (temuan pemeriksaan tahap 0–2 L8).
                        ->state(fn (TahunAjaran $tahun): array => [$tahun->tanggal_mulai->format('d/m/Y'), 's.d. '.$tahun->tanggal_selesai->format('d/m/Y')])
                        ->listWithLineBreaks()
                        ->sortable(['tanggal_mulai']),
                    TextColumn::make('ganjil')
                        ->label('Semester Ganjil')
                        ->state(fn (TahunAjaran $tahun): array => self::rentangSemester($tahun, JenisSemester::Ganjil))
                        ->listWithLineBreaks()
                        ->sortable(query: self::urutSemester(JenisSemester::Ganjil)),
                    TextColumn::make('genap')
                        ->label('Semester Genap')
                        ->state(fn (TahunAjaran $tahun): array => self::rentangSemester($tahun, JenisSemester::Genap))
                        ->listWithLineBreaks()
                        ->sortable(query: self::urutSemester(JenisSemester::Genap)),
                    TextColumn::make('kelas_count')->label('Jumlah Kelas')->numeric()->sortable(),
                ]),
            [
                Action::make('aktifkan')
                    ->label('Aktifkan')
                    ->icon('lucide-circle-play')
                    ->color('success')
                    ->visible(fn (TahunAjaran $record): bool => Gate::allows('activate', $record))
                    ->requiresConfirmation()
                    ->modalHeading(fn (TahunAjaran $record): string => "Aktifkan Tahun Ajaran {$record->nama}?")
                    ->modalDescription(fn (TahunAjaran $record): HtmlString => self::isiDialogAktifkan($record))
                    ->action(function (TahunAjaran $record): void {
                        JalankanAksi::coba(fn () => app(AktifkanTahunAjaran::class)->handle(JalankanAksi::pelaku(), $record));
                        Notification::make()
                            ->success()
                            ->title("Tahun ajaran {$record->nama} sekarang Aktif.")
                            ->body(self::teksKenaikanDiterapkan($record))
                            ->send();
                    }),
                EditAction::make()
                    ->modalWidth(Width::TwoExtraLarge)
                    ->visible(fn (TahunAjaran $record): bool => Gate::allows('update', $record))
                    ->modalHeading(fn (TahunAjaran $record): string => "Ubah Tahun Ajaran {$record->nama}")
                    ->schema(self::formulir())
                    ->fillForm(fn (TahunAjaran $record): array => self::isian($record->load('semester')))
                    ->using(function (TahunAjaran $record, array $data): TahunAjaran {
                        return JalankanAksi::coba(fn () => app(SimpanTahunAjaran::class)->handle(JalankanAksi::pelaku(), $data, $record));
                    }),
                DeleteAction::make()
                    ->visible(fn (TahunAjaran $record): bool => Gate::allows('delete', $record))
                    ->modalHeading(fn (TahunAjaran $record): string => "Hapus Tahun Ajaran {$record->nama}?")
                    ->modalDescription('Hanya untuk tahun ajaran yang salah dibuat dan belum punya kelas. Penghapusan dicatat di log aktivitas.')
                    ->using(function (TahunAjaran $record): bool {
                        JalankanAksi::coba(fn () => app(HapusTahunAjaran::class)->handle(JalankanAksi::pelaku(), $record));

                        return true;
                    }),
            ],
        ), Datatable::MODE_TAMBAH)
            ->emptyStateHeading('Belum ada tahun ajaran')
            ->emptyStateDescription('Tambahkan tahun ajaran pertama dengan tombol di kanan atas.');
    }

    /**
     * Isi dialog Aktifkan: nasib tahun lama, rencana kenaikan yang akan diterapkan, dan peringatan sebagai daftar.
     */
    public static function isiDialogAktifkan(TahunAjaran $tahun): HtmlString
    {
        $lama = TahunAjaran::aktif();
        $kenaikan = app(TerapkanRencanaKenaikan::class)->ringkasan($tahun);
        $peringatan = app(PeringatanAktivasi::class)->untuk($tahun);

        $html = '<p>'.e($lama === null
            ? 'Belum ada tahun ajaran Aktif.'
            : "Tahun ajaran {$lama->nama} akan menjadi Selesai dan datanya dikunci.").'</p>';

        if (array_sum($kenaikan) > 0) {
            $html .= '<p class="mt-2">'.e("Kenaikan kelas yang akan diterapkan: {$kenaikan['naik']} naik, {$kenaikan['tinggal_kelas']} tinggal kelas, {$kenaikan['lulus']} lulus.").'</p>';
        }

        if ($peringatan !== []) {
            $html .= '<p class="mt-2 font-semibold">Perhatian:</p><ul class="mt-1 list-disc ps-5 text-start">'
                .implode('', array_map(fn (string $baris): string => '<li>'.e($baris).'</li>', $peringatan))
                .'</ul>';
        }

        return new HtmlString($html);
    }

    /**
     * Ringkasan rencana kenaikan yang sudah diterapkan ke tahun ini, untuk pemberitahuan setelah aktivasi.
     */
    private static function teksKenaikanDiterapkan(TahunAjaran $tahun): ?string
    {
        $jumlah = RencanaKenaikan::query()
            ->where('tahun_ajaran_id', $tahun->id)
            ->whereNotNull('diterapkan_pada')
            ->get()
            ->countBy(fn (RencanaKenaikan $rencana): string => $rencana->hasil->value);

        if ($jumlah->isEmpty()) {
            return null;
        }

        return 'Kenaikan kelas diterapkan: '.($jumlah[HasilKenaikan::Naik->value] ?? 0).' naik, '
            .($jumlah[HasilKenaikan::TinggalKelas->value] ?? 0).' tinggal kelas, '
            .($jumlah[HasilKenaikan::Lulus->value] ?? 0).' lulus.';
    }

    /**
     * Urut kolom semester menurut tanggal mulai semester itu. Tahun tanpa semester tersebut di akhir.
     */
    private static function urutSemester(JenisSemester $jenis): Closure
    {
        return UrutKolom::menurutSubkueri(fn () => Semester::query()
            ->whereColumn('semester.tahun_ajaran_id', 'tahun_ajaran.id')
            ->where('semester.jenis', $jenis)
            ->select('semester.tanggal_mulai'));
    }

    /**
     * Rentang tanggal satu semester sebagai dua baris (mulai, lalu "s.d." selesai), atau tanda strip jika belum ada.
     *
     * @return list<string>
     */
    private static function rentangSemester(TahunAjaran $tahun, JenisSemester $jenis): array
    {
        $semester = $tahun->semesterJenis($jenis);

        return $semester === null
            ? ['-']
            : [$semester->tanggal_mulai->format('d/m/Y'), 's.d. '.$semester->tanggal_selesai->format('d/m/Y')];
    }

    /**
     * Hanya halaman daftar. Tambah dan ubah memakai jendela isian.
     *
     * @return array<string, mixed>
     */
    public static function getPages(): array
    {
        return [
            'index' => ManageTahunAjaran::route('/'),
        ];
    }
}
