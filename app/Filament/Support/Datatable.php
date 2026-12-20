<?php

namespace App\Filament\Support;

use App\Actions\Sistem\CatatLog;
use App\Actions\Sistem\UnduhDataLengkap;
use App\Enums\Sistem\AksiLog;
use App\Support\Ekspor\DataLengkap;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Facades\FilamentView;
use Filament\Tables\Columns\Column;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use OpenSpout\Common\Entity\Cell\StringCell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;
use WeakMap;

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
 * Ikon unduh berupa satu tombol "Unduh Data". Bila tabel punya data lengkap (`$lengkap`) atau aksi unduhan lain
 * (`$aksiUnduhan`, misalnya Ekspor EMIS), ikon itu menjadi menu: "Unduh tabel ini", "Unduh data lengkap", lalu aksi lain.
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

    /** @var WeakMap<object, array<class-string, true>>|null kelas halaman yang kait bilah alatnya sudah dipasang, per aplikasi */
    private static ?WeakMap $terpasang = null;

    /** @var array<class-string, object> halaman Livewire terkini per kelas, dibaca kait bilah alat */
    private static array $halamanSaatIni = [];

    /** @var array<class-string, string> mode bilah alat terkini per kelas halaman */
    private static array $modeSaatIni = [];

    /** Jumlah baris terbanyak yang ikut terunduh, agar berkas dan memori tetap kecil. */
    public const MAKS_BARIS_UNDUH = 5000;

    /**
     * Memasang bilah alat pada tabel: penanda mode, tab saringan, tombol tambah, dan tombol unduh.
     *
     * @param  string|null  $namaBerkas  awal nama berkas unduhan; kosong berarti tabel tanpa tombol unduh
     * @param  DataLengkap|null  $lengkap  isi "Unduh data lengkap" (hanya pemegang `ekspor.data_lengkap` yang melihatnya)
     * @param  array<int, Action>  $aksiUnduhan  aksi unduhan tambahan di menu unduh, setelah dua pilihan bawaan
     */
    public static function pada(Table $tabel, string $mode, ?string $namaBerkas = null, ?DataLengkap $lengkap = null, array $aksiUnduhan = []): Table
    {
        $livewire = $tabel->getLivewire();

        $kelas = $livewire::class;
        self::$halamanSaatIni[$kelas] = $livewire;

        // Kait tampilan bersifat global dan bertahan selama proses PHP, sedangkan tabel dibuat ulang setiap halaman
        // memuat ulang tabelnya. Karena itu kait dipasang sekali per kelas halaman dan selalu membaca halaman terkini.
        $tampilan = function () use ($kelas): View {
            $halaman = self::$halamanSaatIni[$kelas];

            return view('filament.tabel.bilah-awal', [
                'mode' => self::$modeSaatIni[$kelas] ?? self::MODE_TAMBAH,
                'tab' => self::tabDari($halaman),
                'tabAktif' => $halaman->activeTab ?? null,
                'aksi' => method_exists($halaman, 'getCachedHeaderActions') ? $halaman->getCachedHeaderActions() : [],
            ]);
        };
        self::$modeSaatIni[$kelas] = $mode;

        // Tanpa cari, saringan, atau atur kolom, bilah alat Filament tidak tampil. Tombol tambah lalu dipasang di kepala kartu.
        if ($mode === self::MODE_TAMBAH) {
            $tabel->header($tampilan);
        } elseif (self::tandaiTerpasang($kelas)) {
            FilamentView::registerRenderHook(TablesRenderHook::TOOLBAR_START, $tampilan, scopes: $kelas);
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
            $tabel->toolbarActions([self::menuUnduh($namaBerkas, $lengkap, $aksiUnduhan)]);
        }

        return $tabel;
    }

    /**
     * Menandai bahwa kait bilah alat kelas halaman ini sudah dipasang, dan mengembalikan true hanya pada pemanggilan
     * pertama. Penandanya per aplikasi (bukan per proses), karena kait tampilan Filament dibuat ulang bersama aplikasi
     * (misalnya antar tes), dan kait yang sudah ada di aplikasi lama tidak ikut terbawa.
     */
    private static function tandaiTerpasang(string $kelas): bool
    {
        self::$terpasang ??= new WeakMap;
        $aplikasi = app();
        $sudah = self::$terpasang[$aplikasi] ?? [];

        if (isset($sudah[$kelas])) {
            return false;
        }

        $sudah[$kelas] = true;
        self::$terpasang[$aplikasi] = $sudah;

        return true;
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
     * Ikon unduh di bilah alat. Tanpa pilihan lain ia tetap satu tombol; dengan data lengkap atau aksi unduhan lain
     * ia menjadi menu berisi "Unduh tabel ini (N baris)", "Unduh data lengkap (N baris)", dan aksi lain itu.
     *
     * @param  array<int, Action>  $aksiUnduhan
     */
    private static function menuUnduh(string $namaBerkas, ?DataLengkap $lengkap, array $aksiUnduhan): Action|ActionGroup
    {
        if ($lengkap === null && $aksiUnduhan === []) {
            return self::aksiUnduh($namaBerkas);
        }

        $butir = [
            Action::make('unduh')
                ->label(fn (HasTable $livewire): string => 'Unduh tabel ini ('.self::jumlahBaris($livewire).' baris)')
                ->icon('lucide-table')
                ->action(fn (HasTable $livewire): ?StreamedResponse => self::unduh($livewire, $namaBerkas)),
        ];

        if ($lengkap !== null) {
            $butir[] = self::aksiUnduhLengkap($lengkap);
        }

        return ActionGroup::make([...$butir, ...$aksiUnduhan])
            ->label('Unduh Data')
            ->icon('lucide-download')
            ->iconButton()
            ->tooltip('Unduh Data')
            ->color('gray')
            ->dropdownPlacement('bottom-end')
            ->extraAttributes(['class' => 'telaga-aksi telaga-aksi-netral telaga-dt-unduh'], merge: true);
    }

    /**
     * Jumlah baris yang akan terunduh (menurut cari, saringan, dan tab), dibatasi MAKS_BARIS_UNDUH, dalam format ribuan.
     */
    private static function jumlahBaris(HasTable $livewire): string
    {
        return number_format(min((clone $livewire->getTableQueryForExport())->count(), self::MAKS_BARIS_UNDUH), 0, ',', '.');
    }

    /**
     * Butir "Unduh data lengkap": seluruh isi halaman rincian untuk baris yang tampil, hanya bagi pemegang izin
     * `ekspor.data_lengkap`. Aturan dan batas ada di App\Actions\Sistem\UnduhDataLengkap.
     */
    private static function aksiUnduhLengkap(DataLengkap $lengkap): Action
    {
        return Action::make('unduhLengkap')
            ->label(fn (HasTable $livewire): string => 'Unduh data lengkap ('.self::jumlahBaris($livewire).' baris)')
            ->icon('lucide-file-spreadsheet')
            ->visible(fn (): bool => Gate::allows('ekspor.data_lengkap'))
            ->action(function (HasTable $livewire) use ($lengkap): ?StreamedResponse {
                $hasil = JalankanAksi::coba(fn (): ?array => app(UnduhDataLengkap::class)->handle(JalankanAksi::pelaku(), $lengkap, $livewire->getTableQueryForExport()));

                if ($hasil === null) {
                    Notifikasi::peringatan('Tidak ada data untuk diunduh.')->send();

                    return null;
                }

                if ($hasil['terpotong']) {
                    Notifikasi::peringatan('Unduhan dibatasi '.number_format(UnduhDataLengkap::MAKS_BARIS, 0, ',', '.').' baris pertama.', 'Persempit data dengan cari atau filter untuk mengunduh sisanya.')->send();
                }

                return response()->streamDownload(function () use ($hasil): void {
                    echo $hasil['isi'];
                }, $hasil['berkas'], ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
            });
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
        // Kolom gambar (misalnya foto) tidak punya nilai teks, jadi tidak ikut diunduh.
        $kolom = array_filter($tabel->getVisibleColumns(), fn (Column $satu): bool => ! $satu instanceof ImageColumn);
        $kueri = $livewire->getTableQueryForExport();
        $total = (clone $kueri)->count();

        if ($total === 0) {
            Notifikasi::peringatan('Tidak ada data untuk diunduh.')->send();

            return null;
        }

        if ($total > self::MAKS_BARIS_UNDUH) {
            Notifikasi::peringatan('Unduhan dibatasi '.number_format(self::MAKS_BARIS_UNDUH, 0, ',', '.').' baris pertama.', 'Persempit data dengan cari atau filter untuk mengunduh sisanya.')->send();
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
        $penulis = new Writer(self::pilihanLebarKolom($judul, $isi));
        $penulis->openToFile('php://output');
        $penulis->addRow(self::barisTeks($judul, (new Style)->setFontBold()));

        foreach ($isi as $baris) {
            $penulis->addRow(self::barisTeks($baris));
        }

        $penulis->close();
    }

    /**
     * Lebar kolom sesuai isi terpanjang (judul dan semua baris), antara 8 dan 60 karakter, agar nama dan NIS tidak terpotong.
     *
     * @param  array<int, string>  $judul
     * @param  Collection<int, array<int, string>>  $isi
     */
    private static function pilihanLebarKolom(array $judul, Collection $isi): Options
    {
        $pilihan = new Options;

        foreach (array_values($judul) as $i => $teks) {
            $terpanjang = mb_strlen($teks);

            foreach ($isi as $baris) {
                $terpanjang = max($terpanjang, mb_strlen((string) ($baris[$i] ?? '')));
            }

            $pilihan->setColumnWidth((float) min(60, max(8, $terpanjang + 2)), $i + 1);
        }

        return $pilihan;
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
