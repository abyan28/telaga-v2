<?php

namespace App\Filament\Support;

use App\Actions\Sistem\CatatLog;
use App\Enums\Sistem\AksiLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Bilah alat kartu datatable di panel staf (docs/ui-ux.md bagian 2, acuan halaman User Datatable di demo shadcn).
 *
 * Setiap tabel memilih satu mode sesuai kebutuhannya:
 * - MODE_CARI: hanya kotak cari utuh (tampilan bawaan).
 * - MODE_CARI_TAMBAH: kotak cari di pojok kiri dan tombol tambah di pojok kanan.
 * - MODE_IKON: lebih dari dua kebutuhan. Tab saringan (bila ada) di kiri, lalu ikon cari, saringan, atur kolom,
 *   unduh, dan tombol tambah di kanan.
 * - MODE_TAMBAH: hanya tombol tambah di pojok kanan.
 *
 * Tombol tambah adalah aksi header halaman yang dipindah tampilannya ke bilah alat, sehingga aksi, izin,
 * dan tes-nya tetap sama.
 */
class Datatable
{
    public const MODE_CARI = 'cari';

    public const MODE_CARI_TAMBAH = 'cari-tambah';

    public const MODE_IKON = 'ikon';

    public const MODE_TAMBAH = 'tambah';

    /** Jumlah baris terbanyak yang ikut terunduh, agar berkas dan memori tetap kecil. */
    public const MAKS_BARIS_UNDUH = 5000;

    /**
     * Memasang bilah alat pada tabel: penanda mode, tab saringan, tombol tambah, dan tombol unduh.
     *
     * @param  string|null  $namaBerkas  awal nama berkas unduhan; kosong berarti tabel tanpa tombol unduh
     */
    public static function pada(Table $tabel, string $mode, ?string $namaBerkas = null): Table
    {
        $livewire = $tabel->getLivewire();

        $tampilan = fn (): View => view('filament.tabel.bilah-awal', [
            'mode' => $mode,
            'tab' => self::tabDari($livewire),
            'tabAktif' => $livewire->activeTab ?? null,
            'aksi' => method_exists($livewire, 'getCachedHeaderActions') ? $livewire->getCachedHeaderActions() : [],
        ]);

        // Tanpa cari, saringan, atau atur kolom, bilah alat Filament tidak tampil. Tombol tambah lalu dipasang di kepala kartu.
        if ($mode === self::MODE_TAMBAH) {
            $tabel->header($tampilan);
        } else {
            FilamentView::registerRenderHook(TablesRenderHook::TOOLBAR_START, $tampilan, scopes: $livewire::class);
        }

        // Ikon Lucide untuk saringan dan atur kolom, seperti ikon di bilah alat demo.
        $tabel
            ->filtersTriggerAction(function (Action $action) use ($tabel): Action {
                // Nama aksesibel memuat angka lencana yang terlihat, supaya pembaca layar dan kontrol suara cocok (uji 10.4 T5).
                $aktif = $tabel->getActiveFiltersCount();

                return $action->icon('lucide-list-filter')->tooltip('Filter')->label($aktif > 0 ? "Filter, {$aktif} aktif" : 'Filter');
            })
            ->columnManagerTriggerAction(fn (Action $action): Action => $action->icon('lucide-columns-3')->tooltip('Atur Kolom'));

        if ($namaBerkas !== null) {
            $tabel->toolbarActions([self::aksiUnduh($namaBerkas)]);
        }

        return $tabel;
    }

    /**
     * Daftar tab saringan halaman: kunci, label, dan jumlahnya. Kosong bila halaman tanpa tab.
     *
     * @return array<string, array{label: string, jumlah: mixed}>
     */
    private static function tabDari(mixed $livewire): array
    {
        if (! method_exists($livewire, 'getTabs')) {
            return [];
        }

        $hasil = [];

        foreach ($livewire->getTabs() as $kunci => $tab) {
            if ($tab->isVisible()) {
                $hasil[(string) $kunci] = ['label' => (string) $tab->getLabel(), 'jumlah' => $tab->getBadge()];
            }
        }

        return $hasil;
    }

    /**
     * Tombol ikon Unduh Data: berkas Excel berisi baris yang sedang tampil menurut cari, saringan, tab, dan urutan,
     * dengan kolom yang sedang ditampilkan.
     */
    private static function aksiUnduh(string $namaBerkas): Action
    {
        return Action::make('unduh')
            ->label('Unduh Data')
            ->icon('lucide-download')
            ->iconButton()
            ->tooltip('Unduh Data')
            ->color('gray')
            ->extraAttributes(['class' => 'telaga-aksi telaga-aksi-netral telaga-dt-unduh'], merge: true)
            ->action(fn (HasTable $livewire): ?StreamedResponse => self::unduh($livewire, $namaBerkas));
    }

    /**
     * Membuat berkas Excel dari tabel yang sedang tampil, mencatatnya ke log, dan mengirimkannya.
     */
    private static function unduh(HasTable $livewire, string $namaBerkas): ?StreamedResponse
    {
        $tabel = $livewire->getTable();
        /** @var array<string, Column> $kolom */
        $kolom = $tabel->getVisibleColumns();
        $kueri = $livewire->getTableQueryForExport();
        $total = (clone $kueri)->count();

        if ($total === 0) {
            Notification::make()->warning()->title('Tidak ada data untuk diunduh.')->send();

            return null;
        }

        if ($total > self::MAKS_BARIS_UNDUH) {
            Notification::make()
                ->warning()
                ->title('Unduhan dibatasi '.number_format(self::MAKS_BARIS_UNDUH, 0, ',', '.').' baris pertama.')
                ->body('Persempit data dengan cari atau saringan untuk mengunduh sisanya.')
                ->send();
        }

        $baris = $kueri->limit(self::MAKS_BARIS_UNDUH)->get();
        $jumlah = $baris->count();

        app(CatatLog::class)->handle(AksiLog::Ekspor, "mengunduh data {$tabel->getPluralModelLabel()} ({$jumlah} baris)");

        $judul = collect($kolom)->map(fn (Column $satu): string => (string) $satu->getLabel())->values()->all();
        $isi = $baris->map(fn ($catatan): array => collect($kolom)
            ->map(fn (Column $satu): string => self::nilaiSel($satu, $catatan))
            ->values()
            ->all());

        return response()->streamDownload(function () use ($judul, $isi): void {
            self::tulisExcel($judul, $isi);
        }, $namaBerkas.'-'.now()->format('Y-m-d').'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Nilai satu sel dalam bentuk teks, sama seperti yang tampil di tabel (daftar dipisah koma).
     */
    private static function nilaiSel(Column $kolom, mixed $catatan): string
    {
        $salinan = $kolom->getCloneForRecord($catatan);
        $nilai = $salinan instanceof TextColumn ? $salinan->formatState($salinan->getState()) : $salinan->getState();

        if ($nilai instanceof Collection) {
            $nilai = $nilai->all();
        }

        if (is_array($nilai)) {
            return implode(', ', array_map(fn (mixed $butir): string => (string) $butir, $nilai));
        }

        return (string) ($nilai ?? '');
    }

    /**
     * Menulis berkas xlsx ke keluaran: baris judul tebal, lalu isi tabel. Setiap nilai ditulis sebagai teks, sehingga
     * isian pengguna yang berawalan `=` tidak menjadi rumus Excel (injeksi rumus).
     *
     * @param  array<int, string>  $judul
     * @param  Collection<int, array<int, string>>  $isi
     */
    private static function tulisExcel(array $judul, Collection $isi): void
    {
        $penulis = new Writer;
        $penulis->openToFile('php://output');
        $penulis->addRow(self::barisTeks($judul, (new Style)->setFontBold()));

        foreach ($isi as $baris) {
            $penulis->addRow(self::barisTeks($baris));
        }

        $penulis->close();
    }

    /**
     * Baris xlsx yang semua selnya bertipe teks, agar nilai berawalan `=` tidak dibaca sebagai rumus.
     *
     * @param  array<int, string>  $nilai
     */
    private static function barisTeks(array $nilai, ?Style $gaya = null): Row
    {
        return new Row(array_map(fn (string $teks): StringCell => new StringCell($teks, null), $nilai), $gaya);
    }
}
