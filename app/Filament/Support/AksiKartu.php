<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Schemas\Components\View;
use Filament\Support\Enums\Size;
use Livewire\Component;

/**
 * Menyusun tombol aksi halaman untuk ditaruh di kartu yang dikenai aksinya (Task 14.5, docs/ui-ux.md bagian 2),
 * bukan di kartu judul halaman. Paling banyak dua tombol terlihat (tombol utama dan satu tombol kedua), sisanya di
 * menu ⋯. Aksi berbahaya selalu di menu ⋯, paling bawah, berwarna merah. Aksi bertanda `data-telaga-tanpa-tombol`
 * tetap terdaftar (jendelanya dibuka dari elemen lain, misalnya foto profil) tetapi tidak diberi tombol.
 */
class AksiKartu
{
    /** Penanda tombol utama (sudah dipakai bilah ponsel, resources/js/bilah-aksi.js). */
    public const UTAMA = 'data-telaga-utama';

    /** Penanda aksi yang dipicu dari tempat lain (foto profil), tanpa tombol sendiri. */
    public const TANPA_TOMBOL = 'data-telaga-tanpa-tombol';

    /**
     * Komponen skema berisi tombol aksi halaman, untuk ditaruh di `afterHeader()` sebuah Section (halaman yang kartunya
     * dibangun dari skema Filament, bukan dari berkas Blade). Halamannya memakai DenganAksiDiKartu.
     */
    public static function bilah(): View
    {
        return View::make('filament.aksi-kartu-bilah');
    }

    /**
     * Mengubah daftar aksi halaman menjadi tombol utama, tombol kedua, dan menu ⋯ (bila ada sisanya).
     *
     * @param  array<int, Action|ActionGroup>  $aksi  aksi yang sudah terdaftar di halaman
     * @param  int|null  $tombol  jumlah tombol terlihat paling banyak sebelum sisanya dilipat ke menu ⋯; null berarti
     *                            semua tombol datar tanpa menu (dipakai bilah bawah di ponsel, resources/js/bilah-aksi.js)
     * @return array<int, Action|ActionGroup>
     */
    public static function susun(array $aksi, Component $livewire, ?int $tombol = 2): array
    {
        $biasa = [];
        $bahaya = [];
        $lipatan = [];

        foreach ($aksi as $satu) {
            if ($satu instanceof ActionGroup) {
                // Menu bawaan halaman: isinya ikut dilipat, dengan aturan urutan yang sama.
                foreach ($satu->getFlatActions() as $dalam) {
                    if ($dalam->isVisible() && ! self::tanpaTombol($dalam)) {
                        $lipatan[] = $dalam;
                    }
                }

                continue;
            }

            if (! $satu->isVisible() || self::tanpaTombol($satu)) {
                continue;
            }

            if ($satu->getColor() === 'danger') {
                $bahaya[] = $satu;
            } else {
                $biasa[] = $satu;
            }
        }

        $utama = null;

        foreach ($biasa as $kunci => $satu) {
            if (($satu->getExtraAttributes()[self::UTAMA] ?? null) !== null) {
                $utama = $kunci;

                break;
            }
        }

        // Tombol utama tampil paling depan, selebihnya mengikuti urutan penulisan di halaman.
        if ($utama !== null && $utama !== 0) {
            $biasa = [$biasa[$utama], ...array_values(array_diff_key($biasa, [$utama => true]))];
        }

        if ($tombol === null) {
            return [...$biasa, ...$lipatan, ...$bahaya];
        }

        $terlihat = array_slice($biasa, 0, $tombol);
        $sisa = [...array_slice($biasa, $tombol), ...$lipatan, ...$bahaya];

        if ($sisa === []) {
            return $terlihat;
        }

        $menu = ActionGroup::make($sisa)
            ->label('Aksi lain')
            ->icon('lucide-ellipsis')
            ->color('gray')
            ->button()
            ->iconButton()
            ->size(Size::Medium)
            ->dropdownPlacement('bottom-end')
            ->extraAttributes(['class' => 'telaga-aksi-lagi-kartu']);
        $menu->livewire($livewire);

        return [...$terlihat, $menu];
    }

    /**
     * True bila aksi tidak diberi tombol karena dipicu dari tempat lain.
     */
    private static function tanpaTombol(Action $aksi): bool
    {
        return ($aksi->getExtraAttributes()[self::TANPA_TOMBOL] ?? null) !== null;
    }
}
