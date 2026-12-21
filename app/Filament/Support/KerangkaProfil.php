<?php

namespace App\Filament\Support;

use Closure;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;

/**
 * Kerangka halaman profil panel staf (Task 11.7; docs/ui-ux.md bagian 2): kepala profil yang selalu terlihat, tab yang
 * diingat di alamat halaman, dan kartu kecil bersubjudul di dalam tab. Dipakai profil murid dan halaman lain yang
 * menyajikan banyak data (Task 11.8).
 */
class KerangkaProfil
{
    /** Kunci alamat halaman yang menyimpan tab aktif. */
    public const KUNCI_TAB = 'tab';

    /**
     * Kepala profil. `$data` menerima record dan mengembalikan foto (alamat gambar atau null), nama, lencana
     * (label dan warna, atau null), dan baris keterangan yang disambung titik tengah.
     *
     * `$denganAksi` salah bila tombol aksi halaman ditaruh di kartu lain (halaman Profil, Task 14.22), sehingga kepala
     * tidak menggambar bilah tombol kedua.
     *
     * @param  Closure(mixed): array{foto: ?string, nama: string, lencana: ?array{label: string, warna: string}, baris: list<string>}  $data
     */
    public static function kepala(Closure $data, bool $denganAksi = true): View
    {
        return View::make('filament.profil.kepala')
            ->viewData(fn ($record): array => [...$data($record), 'denganAksi' => $denganAksi])
            ->columnSpanFull();
    }

    /**
     * Kartu kecil bersubjudul untuk isi tab: judul berikon dan entri berderet dalam `$kolom` kolom.
     *
     * @param  array<int, mixed>  $isi
     */
    public static function kartu(string $judul, string $ikon, array $isi, int $kolom = 2): Section
    {
        return Section::make($judul)
            ->icon($ikon)
            ->compact()
            ->columns(['default' => 1, 'sm' => $kolom])
            ->columnSpan(1)
            ->extraAttributes(['class' => 'telaga-profil-kartu'])
            ->schema($isi);
    }

    /**
     * Satu tab berisi kartu-kartu, dua kolom di layar lebar. `$lencana` menerima record dan mengembalikan jumlah isian
     * wajib yang belum lengkap pada tab itu (null atau 0 berarti tanpa lencana). `$belumDiisi` menerima record dan
     * mengembalikan kalimat isian yang kosong di atas kartu, atau null.
     *
     * @param  array<int, mixed>  $kartu
     * @param  (Closure(mixed): ?int)|null  $lencana
     * @param  (Closure(mixed): ?string)|null  $belumDiisi
     */
    public static function tab(string $kunci, string $label, string $ikon, array $kartu, ?Closure $lencana = null, ?Closure $belumDiisi = null): Tab
    {
        return Tab::make($label)
            ->key($kunci)
            ->icon($ikon)
            ->badge($lencana === null ? null : fn ($record): ?int => ($jumlah = $lencana($record)) ? $jumlah : null)
            ->badgeColor('danger')
            ->schema([
                ...($belumDiisi === null ? [] : [
                    Text::make(fn ($record): ?string => $belumDiisi($record))
                        ->color('danger')
                        ->visible(fn ($record): bool => $belumDiisi($record) !== null)
                        ->columnSpanFull(),
                ]),
                Grid::make(['default' => 1, 'lg' => 2])->columnSpanFull()->schema($kartu),
            ]);
    }

    /**
     * Satu tab berisi isian formulir (halaman Pengaturan dan Isi Halaman, Task 11.8): keterangan singkat (bila ada) di atas isian, dan isian dalam
     * `$kolom` kolom. Tab tanpa kunci sendiri agar kunci komponen di dalamnya tidak berubah (tes dan aksi mengacunya).
     *
     * @param  array<int, mixed>  $isi
     */
    public static function tabForm(string $judul, string $ikon, ?string $keterangan, ?int $kolom, array $isi): Tab
    {
        $tab = Tab::make($judul)
            ->icon($ikon)
            ->schema([
                ...($keterangan === null ? [] : [Text::make($keterangan)->color('gray')->columnSpanFull()]),
                ...$isi,
            ]);

        return $kolom === null ? $tab : $tab->columns($kolom);
    }

    /**
     * Pembungkus tab: tab aktif diingat di alamat halaman (`?tab=`) dan dapat digeser di layar sempit.
     *
     * @param  array<int|string, Tab>  $tab
     */
    public static function tabs(array $tab): Tabs
    {
        return Tabs::make()
            ->tabs($tab)
            ->persistTabInQueryString(self::KUNCI_TAB)
            ->columnSpanFull()
            ->extraAttributes(['class' => 'telaga-profil-tab']);
    }
}
