<?php

namespace App\Filament\Pages\Keuangan;

use App\Filament\Clusters\MenuKas;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Pages\Beranda\Beranda;
use App\Filament\Support\Datatable;
use App\Models\Keuangan\AkunKas;
use App\Models\Keuangan\TransaksiKas;
use App\Models\Sistem\Akun;
use App\Policies\Keuangan\TransaksiKasPolicy;
use App\Support\Keuangan\BukuKas;
use App\Support\Keuangan\MutasiAkun as Mutasi;
use App\Support\Rupiah;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

/**
 * Halaman Mutasi Akun (alur 7, Mutasi Akun; Task 14.11): baris buku besar satu akun kas dalam satu periode dengan saldo
 * berjalan, seperti mutasi rekening bank. Hanya melihat; hitungannya ada di App\Support\Keuangan\MutasiAkun. Urutan
 * tetap tanggal naik, waktu dicatat, lalu id, jadi kolom tidak dapat diurutkan.
 *
 * @property-read Schema $form
 */
class MutasiAkun extends Page implements HasTable
{
    use InteractsWithTable;

    protected static ?string $cluster = MenuKas::class;

    protected static ?string $title = 'Mutasi Akun';

    protected static ?string $navigationLabel = 'Mutasi Akun';

    protected static ?string $slug = 'mutasi-akun';

    protected static string|BackedEnum|null $navigationIcon = 'lucide-book-text';

    protected static ?int $navigationSort = 2;

    /**
     * Pilihan: `akun` (id akun kas), `dari`, dan `sampai` (yyyy-mm-dd).
     *
     * @var array<string, mixed>
     */
    public ?array $data = [];

    /**
     * Terbuka untuk pemegang izin kas mana pun, sama dengan Catatan Kas.
     */
    public static function canAccess(): bool
    {
        $akun = Auth::user();

        return $akun instanceof Akun && TransaksiKasPolicy::bolehMelihat($akun);
    }

    /**
     * Keterangan di bawah judul kartu judul.
     */
    public function getSubheading(): ?string
    {
        return 'Uang masuk, uang keluar, dan saldo berjalan satu akun kas, seperti mutasi rekening bank.';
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
     * Mengisi akun dari `?akun=` bila ada (akun aktif pertama bila tidak), dari awal bulan ini sampai hari ini.
     */
    public function mount(): void
    {
        $diminta = request()->query('akun');
        $akun = is_scalar($diminta) ? AkunKas::query()->find((int) $diminta) : null;
        $akun ??= AkunKas::query()->aktif()->orderBy('nama')->first() ?? AkunKas::query()->orderBy('nama')->first();

        $this->form->fill([
            'akun' => $akun?->id,
            'dari' => $this->batasBawah(today()->startOfMonth())->toDateString(),
            'sampai' => today()->toDateString(),
        ]);
    }

    /**
     * Pilihan akun dan rentang tanggal. Tanggal dibatasi dari tanggal mulai pembukuan sampai hari ini.
     */
    public function form(Schema $schema): Schema
    {
        $awal = fn (): string => $this->batasBawah(today()->startOfMonth())->toDateString();
        $segarkan = function (): void {
            $this->resetPage();
        };

        return $schema
            ->statePath('data')
            ->columns(['default' => 1, 'sm' => 3])
            ->components([
                Select::make('akun')
                    ->label('Akun Kas')
                    ->options(fn (): array => AkunKas::query()->orderBy('nama')->pluck('nama', 'id')->all())
                    ->required()
                    ->live()
                    ->afterStateUpdated($segarkan),
                DatePicker::make('dari')
                    ->label('Dari')
                    ->minDate(fn (): ?string => app(BukuKas::class)->tanggalMulai()?->toDateString())
                    ->maxDate(fn (): string => today()->toDateString())
                    ->required()
                    ->live()
                    ->afterStateUpdated($segarkan),
                DatePicker::make('sampai')
                    ->label('Sampai')
                    ->minDate($awal)
                    ->maxDate(fn (): string => today()->toDateString())
                    ->required()
                    ->live()
                    ->afterStateUpdated($segarkan),
            ]);
    }

    /**
     * Tanggal terawal yang boleh dipilih: tanggal mulai pembukuan atau, bila belum ada akun kas, tanggal yang diberikan.
     */
    private function batasBawah(Carbon $bawaan): Carbon
    {
        $mulai = app(BukuKas::class)->tanggalMulai();

        return $mulai !== null && $bawaan->lt($mulai) ? $mulai->copy()->startOfDay() : $bawaan;
    }

    /**
     * Akun kas yang dipilih, atau kosong bila belum ada atau id tidak dikenal.
     */
    public function akunTerpilih(): ?AkunKas
    {
        $id = $this->data['akun'] ?? null;

        return is_scalar($id) && $id !== '' ? AkunKas::query()->find((int) $id) : null;
    }

    /**
     * Awal dan akhir periode terpilih. Tanggal yang tidak sah kembali ke awal bulan ini dan hari ini, tanggal melewati hari
     * ini dipotong ke hari ini, dan akhir yang mendahului awal disamakan dengan awal.
     *
     * @return array{0: Carbon, 1: Carbon}
     */
    public function rentang(): array
    {
        $baca = function (mixed $nilai, Carbon $bawaan): Carbon {
            $teks = is_string($nilai) ? substr($nilai, 0, 10) : '';

            return preg_match('/^\d{4}-\d{2}-\d{2}$/', $teks) === 1 && checkdate((int) substr($teks, 5, 2), (int) substr($teks, 8, 2), (int) substr($teks, 0, 4))
                ? Carbon::parse($teks)->startOfDay()
                : $bawaan;
        };

        $dari = $baca($this->data['dari'] ?? null, today()->startOfMonth());
        $sampai = $baca($this->data['sampai'] ?? null, today());

        $dari = $dari->gt(today()) ? today() : $dari;
        $sampai = $sampai->gt(today()) ? today() : $sampai;

        return [$dari, $sampai->lt($dari) ? $dari->copy() : $sampai];
    }

    /**
     * Isi halaman: pilihan, strip kartu, tabel mutasi, lalu baris saldo akhir beserta total masuk dan keluar.
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('form'),
            View::make('filament.keuangan.mutasi-akun-strip')->viewData(fn (): array => $this->ringkasanTampilan()),
            EmbeddedTable::make(),
            View::make('filament.keuangan.mutasi-akun-akhir')->viewData(fn (): array => ['ringkasan' => $this->ringkasanTampilan()['ringkasan'] ?? null, 'sampai' => $this->rentang()[1]]),
        ]);
    }

    /**
     * Bahan strip kartu: lima kartu Saldo Awal, Uang Masuk, Uang Keluar, Pindah Dana Bersih, dan Saldo Akhir. Kosong
     * bila belum ada akun yang dipilih.
     *
     * @return array<string, mixed>
     */
    public function ringkasanTampilan(): array
    {
        $akun = $this->akunTerpilih();

        if ($akun === null) {
            return ['akun' => null, 'kartu' => []];
        }

        [$dari, $sampai] = $this->rentang();
        $r = (new Mutasi)->handle($akun, $dari, $sampai);
        $titipan = $r['titipanMasuk'] > 0 || $r['titipanKeluar'] > 0;
        $pindah = $r['pindahBersih'];

        return [
            'akun' => $akun,
            'kartu' => [
                ['kunci' => 'saldo-awal', 'judul' => 'Saldo Awal', 'nilai' => Rupiah::format($r['saldoAwal']), 'ikon' => 'lucide-wallet', 'keterangan' => 'Sebelum '.$dari->format('d/m/Y')],
                ['kunci' => 'masuk', 'judul' => 'Uang Masuk', 'nilai' => '+'.Rupiah::format($r['masuk']), 'ikon' => 'lucide-arrow-down-left', 'warna' => 'success', 'keterangan' => $r['titipanMasuk'] > 0 ? 'termasuk titipan tabungan '.Rupiah::format($r['titipanMasuk']) : null],
                ['kunci' => 'keluar', 'judul' => 'Uang Keluar', 'nilai' => '−'.Rupiah::format($r['keluar']), 'ikon' => 'lucide-arrow-up-right', 'warna' => 'danger', 'keterangan' => $r['titipanKeluar'] > 0 ? 'termasuk titipan tabungan '.Rupiah::format($r['titipanKeluar']) : null],
                ['kunci' => 'pindah', 'judul' => 'Pindah Dana Bersih', 'nilai' => ($pindah >= 0 ? '+' : '−').Rupiah::format(abs($pindah)), 'ikon' => 'lucide-arrow-left-right', 'warna' => 'info', 'keterangan' => 'Antar akun, bukan uang masuk atau keluar'],
                ['kunci' => 'saldo-akhir', 'judul' => 'Saldo Akhir', 'nilai' => Rupiah::format($r['saldoAkhir']), 'ikon' => 'lucide-landmark', 'keterangan' => 'Sampai '.$sampai->format('d/m/Y')],
            ],
            'titipan' => $titipan,
            'ringkasan' => $r,
        ];
    }

    /**
     * Tabel mutasi: tanggal, keterangan, masuk, keluar, dan saldo berjalan. Bilah alat memuat unduhan Excel dan PDF
     * yang memuat semua baris periode.
     */
    public function table(Table $table): Table
    {
        $tabel = $table
            ->query(function (): Builder {
                $akun = $this->akunTerpilih();

                if ($akun === null) {
                    return TransaksiKas::query()->whereRaw('1 = 0');
                }

                [$dari, $sampai] = $this->rentang();

                return (new Mutasi)->kueri($akun, $dari, $sampai)->with(Mutasi::RELASI);
            })
            ->paginated([25, 50, 100])
            ->defaultPaginationPageOption(25)
            ->recordClasses(fn (TransaksiKas $record): ?string => $record->pembalik !== null ? 'opacity-85' : null)
            ->header(fn () => $this->akunTerpilih() === null ? null : view('filament.keuangan.mutasi-akun-awal', ['saldoAwal' => (new Mutasi)->saldoAwal($this->akunTerpilih(), $this->rentang()[0]), 'dari' => $this->rentang()[0]]))
            ->columns([
                TextColumn::make('tanggal')->label('Tanggal')->date('d/m/Y'),
                TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->state(fn (TransaksiKas $record): string => Mutasi::uraian($record))
                    ->description(fn (TransaksiKas $record): ?string => Mutasi::rincian($record))
                    ->extraAttributes(fn (TransaksiKas $record): array => $record->pembalik !== null ? ['class' => 'line-through'] : [])
                    ->wrap(),
                TextColumn::make('masuk')
                    ->label('Masuk')
                    ->state(fn (TransaksiKas $record): ?string => $this->nominal($record, 'masuk'))
                    ->placeholder('-')
                    ->weight('bold')
                    ->color(fn (TransaksiKas $record): ?string => $this->warna($record))
                    ->alignEnd()
                    ->extraAttributes(fn (TransaksiKas $record): array => $this->atribut($record)),
                TextColumn::make('keluar')
                    ->label('Keluar')
                    ->state(fn (TransaksiKas $record): ?string => $this->nominal($record, 'keluar'))
                    ->placeholder('-')
                    ->weight('bold')
                    ->color(fn (TransaksiKas $record): ?string => $this->warna($record))
                    ->alignEnd()
                    ->extraAttributes(fn (TransaksiKas $record): array => $this->atribut($record)),
                TextColumn::make('saldo')
                    ->label('Saldo')
                    ->state(fn (TransaksiKas $record): string => Rupiah::format((int) $record->getAttribute('saldo')))
                    ->weight('bold')
                    ->alignEnd()
                    ->extraAttributes(['class' => 'tabular-nums']),
            ])
            ->emptyStateHeading('Tidak ada mutasi')
            ->emptyStateDescription('Akun ini tidak punya catatan pada periode yang dipilih.');

        return Datatable::pada($tabel, Datatable::MODE_IKON)->toolbarActions([$this->menuUnduh()]);
    }

    /**
     * Menu unduh Excel dan PDF Mutasi Akun, dibuka di tab baru, memuat semua baris periode.
     */
    private function menuUnduh(): ActionGroup
    {
        $alamat = function (string $format): string {
            [$dari, $sampai] = $this->rentang();

            return route('mutasi-akun.unduh', ['format' => $format, 'akun' => $this->akunTerpilih()->id ?? 0, 'dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()]);
        };

        return ActionGroup::make([
            Action::make('unduhExcel')->label('Unduh Excel (semua baris)')->icon('lucide-file-spreadsheet')->url(fn (): string => $alamat('xlsx'), shouldOpenInNewTab: true),
            Action::make('unduhPdf')->label('Unduh PDF (semua baris)')->icon('lucide-file-text')->url(fn (): string => $alamat('pdf'), shouldOpenInNewTab: true),
        ])
            ->label('Unduh Data')
            ->icon('lucide-download')
            ->iconButton()
            ->tooltip('Unduh Data')
            ->color('gray')
            ->dropdownPlacement('bottom-end')
            ->visible(fn (): bool => $this->akunTerpilih() !== null)
            ->extraAttributes(['class' => 'telaga-aksi telaga-aksi-netral telaga-dt-unduh'], merge: true);
    }

    /**
     * Nominal baris di kolom Masuk atau Keluar dengan tandanya, atau kosong bila baris ini ada di kolom satunya.
     */
    private function nominal(TransaksiKas $baris, string $kolom): ?string
    {
        $akun = $this->akunTerpilih();

        if ($akun === null) {
            return null;
        }

        $tampil = Mutasi::tampil($baris, $akun->id);

        return $tampil['arah'] === $kolom ? $tampil['tanda'].Rupiah::format($baris->nominal) : null;
    }

    /**
     * Warna nominal: kuning untuk baris koreksi, hijau untuk uang masuk, merah untuk uang keluar, dan tanpa warna
     * Filament untuk pindah dana (biru) dan titipan tabungan (abu-abu), yang memakai kelas sendiri agar lolos kontras.
     */
    private function warna(TransaksiKas $baris): ?string
    {
        return match (true) {
            $baris->adalahPembalik() => 'warning',
            $baris->jenis->value === 'masuk' => 'success',
            $baris->jenis->value === 'keluar' => 'danger',
            default => null,
        };
    }

    /**
     * Kelas kolom nominal: pindah dana memakai biru dan titipan tabungan memakai abu-abu, keduanya yang lolos kontras.
     *
     * @return array<string, string>
     */
    private function atribut(TransaksiKas $baris): array
    {
        $kelas = match (true) {
            $this->warna($baris) !== null => '',
            $baris->jenis->value === 'pindah' => ' telaga-nominal-biru',
            default => ' telaga-nominal-redam',
        };

        return ['class' => 'tabular-nums'.$kelas];
    }
}
