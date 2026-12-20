<?php

namespace App\Filament\Resources\Ppdb\CalonMurid\Pages;

use App\Actions\Ppdb\BuatNisMassal;
use App\Enums\Kesiswaan\StatusMurid;
use App\Enums\Ppdb\StatusPeriodePpdb;
use App\Filament\Forms\Select;
use App\Filament\Resources\Ppdb\CalonMurid\CalonMuridResource;
use App\Filament\Resources\Ppdb\Pendaftaran\PendaftaranResource;
use App\Filament\Support\DenganRuteHalaman;
use App\Filament\Support\JalankanAksi;
use App\Models\Ppdb\Pendaftaran;
use App\Models\Ppdb\PeriodePpdb;
use App\Support\Ppdb\BiayaPenerimaan;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\View\PanelsRenderHook;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;

/**
 * Daftar Calon Murid dengan tab menurut syarat pembayaran (spec 4.5) dan tombol Buat NIS.
 */
class ManageCalonMurid extends ManageRecords
{
    use DenganRuteHalaman;

    protected static string $resource = CalonMuridResource::class;

    /** Label tab menurut kuncinya; dibaca juga oleh breadcrumb halaman rincian (DenganTabAsal). */
    public const LABEL_TAB = [
        'calon' => 'Semua Calon',
        'memenuhi' => 'Memenuhi Syarat',
        'sebagian' => 'Sudah Membayar Sebagian',
        'belum' => 'Belum Membayar',
        'aktif' => 'Sudah Aktif',
    ];

    /**
     * Isi halaman hanya tabel. Tab dan tombol tampil di bilah alat kartu tabel (App\Filament\Support\Datatable).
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
     * Tab: Semua Calon, Memenuhi Syarat (termasuk yang dikecualikan), Sudah Membayar Sebagian, Belum Membayar, dan Sudah
     * Aktif, masing-masing dengan jumlahnya pada periode yang sedang disaring.
     *
     * @return array<string, Tab>
     */
    public function getTabs(): array
    {
        $calon = fn (Builder $query): Builder => $query->whereHas('murid', fn (Builder $murid) => $murid->where('status', StatusMurid::Calon));
        $kelompok = fn (string $k, bool $dikecualikan = false): Closure => fn (Builder $query): Builder => BiayaPenerimaan::saring($calon($query), $k, denganDikecualikan: $dikecualikan);

        $saringan = [
            'calon' => [self::LABEL_TAB['calon'], $calon],
            'memenuhi' => [self::LABEL_TAB['memenuhi'], $kelompok(BiayaPenerimaan::MEMENUHI, true)],
            'sebagian' => [self::LABEL_TAB['sebagian'], $kelompok(BiayaPenerimaan::SEBAGIAN)],
            'belum' => [self::LABEL_TAB['belum'], $kelompok(BiayaPenerimaan::BELUM_MEMBAYAR)],
            'aktif' => [self::LABEL_TAB['aktif'], fn (Builder $query): Builder => $query->whereHas('murid', fn (Builder $murid) => $murid->where('status', StatusMurid::Aktif))],
        ];

        $tab = [];

        foreach ($saringan as $kunci => [$label, $kueri]) {
            $tab[$kunci] = Tab::make($label)
                ->badge($kueri($this->dasarHitung())->count())
                ->modifyQueryUsing($kueri);
        }

        return $tab;
    }

    /**
     * Tombol Buat NIS: memilih periode Ditutup, dengan jumlah anak dan contoh nomor pertama di setiap pilihan.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('buatNis')
                ->label('Buat NIS')
                ->icon('lucide-hash')
                ->visible(fn (): bool => Gate::allows('ppdb.nis'))
                ->modalHeading('Buat NIS')
                ->modalDescription('NIS dibuat untuk anak yang diterima dan memenuhi syarat atau mendapat dispensasi, urut abjad nama. Anak yang sudah punya NIS dilewati. NIS yang sudah terbit tidak berubah.')
                ->modalIcon('lucide-hash')
                ->schema([
                    Select::make('periode')
                        ->label('Periode')
                        ->options(fn (): array => self::pilihanPeriode())
                        ->required(),
                ])
                ->modalSubmitActionLabel('Buat NIS')
                ->action(function (array $data): void {
                    $periode = PeriodePpdb::query()->findOrFail((int) ($data['periode'] ?? 0));
                    $jumlah = JalankanAksi::coba(fn () => app(BuatNisMassal::class)->handle(JalankanAksi::pelaku(), $periode));
                    Notification::make()->success()->title("NIS dibuat untuk {$jumlah} anak.")->send();
                }),
        ];
    }

    /**
     * Periode Ditutup untuk tombol Buat NIS, misalnya "PPDB 2027/2028 · 12 anak, mulai 1234567827001".
     *
     * @return array<int, string>
     */
    public static function pilihanPeriode(): array
    {
        $nis = app(BuatNisMassal::class);

        return PeriodePpdb::query()->with('tahunAjaran')->where('status', StatusPeriodePpdb::Ditutup)->get()
            ->sortByDesc(fn (PeriodePpdb $p): string => $p->tahunAjaran->tanggal_mulai->toDateString())
            ->mapWithKeys(function (PeriodePpdb $p) use ($nis): array {
                $ringkas = $nis->pratinjau($p);
                $contoh = $ringkas['contoh'] === null ? 'NSM belum diisi' : "mulai {$ringkas['contoh']}";

                return [$p->id => "{$p->nama()} · {$ringkas['jumlah']} anak, {$contoh}"];
            })
            ->all();
    }

    /**
     * Kueri dasar jumlah tab: Calon Murid pada periode di saringan (bawaan periode terbaru).
     *
     * @return Builder<Pendaftaran>
     */
    private function dasarHitung(): Builder
    {
        $periode = $this->tableFilters['periode_ppdb_id']['value'] ?? PendaftaranResource::periodeTerbaru();

        return CalonMuridResource::getEloquentQuery()->when(filled($periode), fn (Builder $q) => $q->where('periode_ppdb_id', $periode));
    }
}
