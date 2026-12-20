<?php

namespace App\Filament\Resources\Ppdb\Pendaftaran\Pages;

use App\Actions\Ppdb\AturanPindahan;
use App\Actions\Ppdb\BeriPengecualianTunggakan;
use App\Actions\Ppdb\BuatPendaftaranSekolah;
use App\Actions\Ppdb\SyaratUsiaPpdb;
use App\Enums\Ppdb\JenisPendaftaran;
use App\Enums\Ppdb\StatusPendaftaran;
use App\Filament\Forms\DatePicker;
use App\Filament\Forms\Select;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Filament\Support\ValidasiPeramban;
use App\Models\Kesiswaan\Tingkat;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Models\Sistem\Akun;
use App\Support\Ppdb\TunggakanPendaftar;
use App\Support\Rupiah;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\Width;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar pendaftaran dengan tab menurut langkah pemeriksaan (spec 4.3), dan tombol Buat Pendaftaran untuk pendaftaran
 * yang dibuat sekolah (spec 4.4).
 */
class ManagePendaftaran extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = PendaftaranResource::class;

    /** Label tab menurut kuncinya; dibaca juga oleh breadcrumb halaman rincian (DenganTabAsal). */
    public const LABEL_TAB = [
        'perlu_diperiksa' => 'Perlu Diperiksa',
        'menunggu_bayar' => 'Menunggu Bayar',
        'perlu_perbaikan' => 'Perlu Perbaikan',
        'daftar_tunggu' => 'Daftar Tunggu',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
        'dibatalkan' => 'Dibatalkan',
        'belum_dikirim' => 'Belum Dikirim',
        'semua' => 'Semua',
    ];

    /**
     * Tombol Buat Pendaftaran: PPDB atas nama orang tua, pindahan, atau peralihan. Setelah dibuat, Operator dibawa ke
     * formulirnya. Tampilannya dipindah ke bilah alat kartu tabel oleh Datatable.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buatPendaftaran')
                ->label('Buat Pendaftaran')
                ->icon('lucide-user-plus')
                ->visible(fn (): bool => Gate::allows('ppdb.daftarkan'))
                ->modalHeading('Buat Pendaftaran')
                ->modalDescription('Untuk orang tua yang datang ke sekolah, murid pindahan, atau anak yang sudah mendaftar di luar sistem (formulir kertas). Akun wali dibuat dari email orang tua, atau akun yang sudah ada dipakai.')
                ->modalIcon('lucide-user-plus')
                ->modalWidth(Width::TwoExtraLarge)
                ->schema(self::isian())
                ->modalSubmitActionLabel('Buat dan Isi Formulir')
                ->action(function (array $data): void {
                    $pendaftaran = JalankanAksi::coba(fn () => app(BuatPendaftaranSekolah::class)->handle(JalankanAksi::pelaku(), $data));
                    Notification::make()->success()->title("Pendaftaran {$pendaftaran->nama_lengkap} dibuat. Lengkapi formulirnya, atau biarkan wali melengkapinya.")->send();
                    $this->redirect(route('ppdb.formulir.ubah', ['pendaftaran' => $pendaftaran->id]));
                }),
            Action::make('izinkanWaliMenunggak')
                ->label('Izinkan Wali Menunggak')
                ->icon('lucide-shield-check')
                ->color('gray')
                ->visible(fn (): bool => Gate::allows('ppdb.pengecualian_tunggakan') && PeriodePpdb::dibuka() !== null)
                ->modalHeading('Izinkan Wali Menunggak')
                ->modalDescription('Wali yang menunggak tidak dapat mengirim formulir PPDB. Dispensasi berlaku untuk semua formulir akun itu selama periode yang sedang Dibuka, dan tunggakannya tetap perlu dilunasi.')
                ->modalIcon('lucide-shield-check')
                ->schema([
                    Select::make('akun_id')
                        ->label('Akun Wali')
                        ->helperText('Cari nama atau email. Hanya akun yang menunggak yang tampil.')
                        ->searchable()
                        ->required()
                        ->options(fn (): array => self::pilihanWaliMenunggak(''))
                        ->getSearchResultsUsing(fn (string $search): array => self::pilihanWaliMenunggak($search))
                        ->getOptionLabelUsing(fn (mixed $value): ?string => ($akun = Akun::query()->find($value)) === null ? null : self::labelWali($akun)),
                    Textarea::make('alasan')->label('Alasan')->required()->maxLength(500)->extraInputAttributes(ValidasiPeramban::atribut()),
                ])
                ->modalSubmitActionLabel('Izinkan')
                ->action(function (array $data): void {
                    $wali = Akun::query()->findOrFail($data['akun_id']);
                    JalankanAksi::coba(fn () => app(BeriPengecualianTunggakan::class)->handle(JalankanAksi::pelaku(), $wali, $data['alasan'] ?? null));
                    Notification::make()->success()->title("{$wali->nama} dapat mengirim formulir PPDB periode ini.")->send();
                }),
        ];
    }

    /**
     * Akun wali yang menunggak dan cocok dengan pencarian, paling banyak 20.
     *
     * @return array<int, string>
     */
    private static function pilihanWaliMenunggak(string $cari): array
    {
        return Akun::query()
            ->whereHas('anak.tagihan', fn (Builder $tagihan) => $tagihan->tunggakan())
            ->where(fn (Builder $q) => $q->where('nama', 'like', "%{$cari}%")->orWhere('email', 'like', "%{$cari}%"))
            ->orderBy('nama')
            ->limit(50)
            ->get()
            ->mapWithKeys(fn (Akun $akun): array => [$akun->id => self::labelWali($akun)])
            ->all();
    }

    /**
     * Label pilihan wali: nama, email, dan jumlah tunggakannya.
     */
    private static function labelWali(Akun $akun): string
    {
        return "{$akun->nama} ({$akun->email}) · tunggakan ".Rupiah::format(TunggakanPendaftar::jumlah($akun));
    }

    /**
     * Isian jendela Buat Pendaftaran. Isian pindahan dan peralihan hanya tampil untuk jenisnya.
     *
     * @return array<int, mixed>
     */
    public static function isian(): array
    {
        $pindahan = fn (Get $get): bool => $get('jenis') === JenisPendaftaran::Pindahan->value;

        return [
            Radio::make('jenis')
                ->label('Jenis')
                ->options([
                    JenisPendaftaran::Ppdb->value => 'Atas nama orang tua (PPDB)',
                    JenisPendaftaran::Pindahan->value => 'Pindahan',
                    JenisPendaftaran::Peralihan->value => 'Formulir Kertas',
                ])
                ->descriptions([
                    JenisPendaftaran::Ppdb->value => self::keteranganPpdb(),
                    JenisPendaftaran::Pindahan->value => self::keteranganPindahan(),
                    JenisPendaftaran::Peralihan->value => 'Anak yang sudah mendaftar dengan formulir kertas sebelum sistem dipakai. Kursinya tertahan sejak dibuat dan biaya pendaftaran langsung ditagihkan.',
                ])
                ->required()
                ->live(),
            TextInput::make('nama_wali')->label('Nama Orang Tua')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('email')->label('Email Orang Tua')->email()->required()->maxLength(255)->extraInputAttributes(ValidasiPeramban::atribut()),
            TextInput::make('nama_lengkap')->label('Nama Lengkap Anak')->required()->maxLength(100)->extraInputAttributes(ValidasiPeramban::atribut()),
            DatePicker::make('tanggal_lahir')
                ->label('Tanggal Lahir Anak')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->maxDate(fn (): string => today()->subDay()->toDateString())
                ->required($pindahan)
                ->live()
                ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                    $tahun = BuatPendaftaranSekolah::periodePindahan()?->tahunAjaran;

                    if ($get('jenis') === JenisPendaftaran::Pindahan->value && $tahun !== null && filled($state)) {
                        $set('tingkat_id', SyaratUsiaPpdb::usulanTingkat(Carbon::parse($state), $tahun)->id);
                    }
                })
                ->helperText(fn (Get $get, ?string $state): ?string => self::keteranganUsia((string) $get('jenis'), $get('periode_ppdb_id'), $state)),
            Select::make('periode_ppdb_id')
                ->label('Periode')
                ->live()
                ->options(fn (): array => self::pilihanPeriodePeralihan())
                ->required(fn (Get $get): bool => $get('jenis') === JenisPendaftaran::Peralihan->value)
                ->visible(fn (Get $get): bool => $get('jenis') === JenisPendaftaran::Peralihan->value),
            Select::make('tingkat_id')
                ->label('Tingkat Tujuan')
                ->options(fn (): array => Tingkat::query()->orderBy('urutan')->pluck('nama', 'id')->all())
                ->live()
                ->helperText(function (Get $get, $state): ?string {
                    $tahun = BuatPendaftaranSekolah::periodePindahan()?->tahunAjaran;
                    $tingkat = Tingkat::query()->find($state);

                    return $tahun === null || $tingkat === null || blank($get('tanggal_lahir'))
                        ? null
                        : SyaratUsiaPpdb::peringatanTingkat($tingkat, Carbon::parse($get('tanggal_lahir')), $tahun);
                })
                ->required($pindahan)
                ->visible($pindahan),
            DatePicker::make('jatuh_tempo_penerimaan')
                ->label('Jatuh Tempo Biaya Penerimaan')
                ->native(false)
                ->displayFormat('d/m/Y')
                ->minDate(fn (): string => today()->toDateString())
                ->required($pindahan)
                ->visible($pindahan)
                ->helperText('Jatuh tempo di periode PPDB bisa sudah lewat, jadi diisi untuk anak ini.'),
        ];
    }

    /**
     * Periode yang boleh dipakai peralihan (Dibuka atau Ditutup), dengan sisa kursinya.
     *
     * @return array<int, string>
     */
    public static function pilihanPeriodePeralihan(): array
    {
        return PeriodePpdb::query()
            ->with('tahunAjaran')
            ->whereIn('status', BuatPendaftaranSekolah::statusPeriodeSekolah())
            ->get()
            ->sortByDesc(fn (PeriodePpdb $p): string => $p->tahunAjaran->tanggal_mulai->toDateString())
            ->mapWithKeys(fn (PeriodePpdb $p): array => [$p->id => "{$p->nama()} ({$p->status->label()}) · sisa {$p->sisaKursi()} kursi"])
            ->all();
    }

    /**
     * Keterangan di bawah tanggal lahir: syarat usia periode tujuan langsung tampil saat tanggalnya di luar batas.
     */
    private static function keteranganUsia(string $jenis, mixed $periodeId, ?string $lahir): ?string
    {
        $periode = match ($jenis) {
            JenisPendaftaran::Pindahan->value => BuatPendaftaranSekolah::periodePindahan(),
            JenisPendaftaran::Peralihan->value => PeriodePpdb::query()->find((int) $periodeId),
            default => PeriodePpdb::dibuka(),
        };
        $tahun = $periode?->tahunAjaran;

        if ($tahun !== null && filled($lahir) && ! SyaratUsiaPpdb::memenuhi(Carbon::parse($lahir), $tahun)) {
            return SyaratUsiaPpdb::kalimat($tahun);
        }

        return $jenis === JenisPendaftaran::Pindahan->value ? 'Tingkat tujuan diusulkan dari tanggal lahir.' : null;
    }

    /**
     * Keterangan pilihan PPDB atas nama orang tua: periode yang Dibuka, atau peringatan jika tidak ada.
     */
    private static function keteranganPpdb(): string
    {
        $periode = PeriodePpdb::dibuka();

        return $periode === null
            ? 'Tidak ada periode yang Dibuka, jadi pilihan ini belum dapat dipakai.'
            : "Formulir {$periode->nama()} diisi sekolah untuk orang tua yang datang langsung. Sisa {$periode->sisaKursi()} kursi; jika penuh, formulir masuk daftar tunggu.";
    }

    /**
     * Keterangan pilihan pindahan: periode tahun ajaran Aktif, sisa kursi, dan batas Kelompok B.
     */
    private static function keteranganPindahan(): string
    {
        $periode = BuatPendaftaranSekolah::periodePindahan();

        if ($periode === null) {
            return 'Tahun ajaran Aktif belum punya periode PPDB yang Dibuka atau Ditutup. Buat periode berstatus Ditutup lebih dulu.';
        }

        return "Masuk di tengah {$periode->tahunAjaran->nama}, memakai kuota {$periode->nama()} (sisa {$periode->sisaKursi()} kursi). "
            .'Pindahan ke Kelompok B hanya sampai '.AturanPindahan::tanggalBatas($periode->tahunAjaran)->format('d/m/Y').'.';
    }

    /**
     * Isi halaman hanya tabel. Tab tampil di bilah alat kartu tabel (App\Filament\Support\Datatable).
     */
    public function content(Schema $schema): Schema
    {
        return $schema->components([
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE),
            EmbeddedTable::make(),
            RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_LIST_RECORDS_TABLE_AFTER),
        ]);
    }

    /**
     * Tab: Perlu Diperiksa, Menunggu Bayar, Perlu Perbaikan, Daftar Tunggu (urut waktu kirim), Diterima, Ditolak,
     * Dibatalkan, Belum Dikirim (draf yang dibuat sekolah, spec 4.4), dan Semua, masing-masing dengan jumlahnya pada
     * periode yang sedang disaring.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $status = fn (StatusPendaftaran $s): Closure => fn (Builder $query): Builder => $query->where('status', $s);

        $saringan = [
            'perlu_diperiksa' => [self::LABEL_TAB['perlu_diperiksa'], fn (Builder $query): Builder => (new Pendaftaran)->scopeBiayaPendaftaranLunas($query->where('status', StatusPendaftaran::Dikirim))],
            'menunggu_bayar' => [self::LABEL_TAB['menunggu_bayar'], fn (Builder $query): Builder => (new Pendaftaran)->scopeBiayaPendaftaranLunas($query->where('status', StatusPendaftaran::Dikirim), false)],
            'perlu_perbaikan' => [self::LABEL_TAB['perlu_perbaikan'], $status(StatusPendaftaran::PerluPerbaikan)],
            'daftar_tunggu' => [self::LABEL_TAB['daftar_tunggu'], fn (Builder $query): Builder => $query->where('status', StatusPendaftaran::DaftarTunggu)->reorder('dikirim_pada')],
            'diterima' => [self::LABEL_TAB['diterima'], $status(StatusPendaftaran::Diterima)],
            'ditolak' => [self::LABEL_TAB['ditolak'], $status(StatusPendaftaran::Ditolak)],
            'dibatalkan' => [self::LABEL_TAB['dibatalkan'], $status(StatusPendaftaran::Dibatalkan)],
            'belum_dikirim' => [self::LABEL_TAB['belum_dikirim'], fn (Builder $query): Builder => (new Pendaftaran)->scopeDibuatSekolah($query->where('status', StatusPendaftaran::Draf))->reorder('created_at')],
        ];

        $tab = [];

        foreach ($saringan as $kunci => [$label, $kueri]) {
            $tab[$kunci] = Tab::make($label)
                ->badge($kueri($this->dasarHitung())->count())
                ->modifyQueryUsing($kueri);
        }

        $tab['semua'] = Tab::make(self::LABEL_TAB['semua'])->badge($this->dasarHitung()->count());

        return $tab;
    }

    /**
     * Kueri dasar jumlah tab: pendaftaran yang tampil, pada periode di saringan (bawaan periode terbaru).
     *
     * @return Builder<Pendaftaran>
     */
    private function dasarHitung(): Builder
    {
        $periode = $this->tableFilters['periode_ppdb_id']['value'] ?? PendaftaranResource::periodeTerbaru();

        return PendaftaranResource::getEloquentQuery()->when(filled($periode), fn (Builder $q) => $q->where('periode_ppdb_id', $periode));
    }
}
