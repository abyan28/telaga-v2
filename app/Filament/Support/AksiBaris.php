<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Support\Enums\Alignment;
use Filament\Tables\Table;

/**
 * Aksi di setiap baris tabel panel staf (docs/ui-ux.md bagian 2, acuan dashboard shadcn).
 *
 * - Kolom aksi berjudul "Aksi", rata kanan, berisi tombol ikon tanpa teks (tooltip memuat namanya).
 * - Ikon Lucide, dan warnanya berubah halus saat disorot: ubah mengikuti warna utama, hapus merah.
 * - Aksi masuk ke menu tiga titik (dropdown) agar kolom tidak penuh, jika:
 *   (1) aksinya lebih dari MAKS_SEJAJAR, atau
 *   (2) tabelnya lebar (MIN_KOLOM_LEBAR kolom atau lebih yang tampil bawaan) dan aksinya lebih dari satu.
 *   Tabel sempit dengan satu aksi tetap menampilkan satu ikon.
 */
class AksiBaris
{
    /** Jumlah aksi terbanyak yang masih ditampilkan berjajar sebagai ikon. */
    public const MAKS_SEJAJAR = 3;

    /** Tabel dengan kolom sebanyak ini (yang tampil bawaan) dianggap lebar. */
    public const MIN_KOLOM_LEBAR = 6;

    /** Judul kolom aksi. */
    public const JUDUL_KOLOM = 'Aksi';

    /** Ikon Lucide bawaan untuk aksi standar Filament. */
    private const IKON_BAWAAN = [
        'edit' => 'lucide-pen',
        'view' => 'lucide-eye',
        'delete' => 'lucide-trash',
    ];

    /**
     * Memasang aksi baris pada tabel beserta judul dan rata kolomnya.
     *
     * @param  array<int, Action>  $aksi
     */
    public static function pada(Table $tabel, array $aksi): Table
    {
        return $tabel
            ->recordActions(self::susun($aksi, self::hitungKolomTampil($tabel)))
            ->recordActionsColumnLabel(self::JUDUL_KOLOM)
            ->recordActionsAlignment(Alignment::End->value);
    }

    /**
     * Menyusun aksi menjadi tombol ikon berjajar, atau satu menu tiga titik jika terlalu banyak.
     *
     * @param  array<int, Action>  $aksi
     * @param  int  $jumlahKolom  Jumlah kolom data yang tampil bawaan di tabel.
     * @return array<int, Action|ActionGroup>
     */
    public static function susun(array $aksi, int $jumlahKolom = 0): array
    {
        if (self::perluKelompok(count($aksi), $jumlahKolom)) {
            foreach ($aksi as $satu) {
                self::beriIkonBawaan($satu);
            }

            return [
                ActionGroup::make($aksi)
                    ->label(self::JUDUL_KOLOM)
                    ->icon('lucide-ellipsis-vertical')
                    ->iconButton()
                    ->tooltip('Aksi Lainnya')
                    ->dropdownPlacement('bottom-end')
                    ->extraAttributes(['class' => 'telaga-aksi telaga-aksi-netral'], merge: true),
            ];
        }

        return array_map(self::jadikanIkon(...), $aksi);
    }

    /**
     * Apakah aksi sebanyak ini pada tabel selebar ini harus masuk ke menu tiga titik.
     */
    public static function perluKelompok(int $jumlahAksi, int $jumlahKolom): bool
    {
        return $jumlahAksi > self::MAKS_SEJAJAR
            || ($jumlahAksi > 1 && $jumlahKolom >= self::MIN_KOLOM_LEBAR);
    }

    /**
     * Jumlah kolom data yang tampil bawaan (kolom yang disembunyikan secara bawaan tidak dihitung).
     */
    private static function hitungKolomTampil(Table $tabel): int
    {
        return count(array_filter($tabel->getColumns(), fn ($kolom): bool => ! $kolom->isToggledHiddenByDefault()));
    }

    /**
     * Mengubah satu aksi menjadi tombol ikon dengan tooltip dan warna sorot sesuai jenisnya.
     */
    private static function jadikanIkon(Action $aksi): Action
    {
        self::beriIkonBawaan($aksi);

        $nada = match (true) {
            $aksi->getName() === 'delete', $aksi->getColor() === 'danger' => 'bahaya',
            $aksi->getName() === 'edit' => 'ubah',
            $aksi->getColor() === 'success' => 'sukses',
            default => 'netral',
        };

        return $aksi
            ->iconButton()
            // Label dibaca dari salinan aksi untuk baris itu (yang membawa recordnya), bukan dari aksi asal. Label yang bergantung pada
            // keadaan data (Nonaktifkan atau Aktifkan Kembali) tetap menyebut aksi yang akan dijalankan (catatan 174).
            ->tooltip(fn (Action $action): string => (string) $action->getLabel())
            ->extraAttributes(['class' => "telaga-aksi telaga-aksi-{$nada}"], merge: true);
    }

    /**
     * Mengganti ikon aksi standar Filament (ubah, lihat, hapus) dengan ikon Lucide.
     */
    private static function beriIkonBawaan(Action $aksi): void
    {
        if (isset(self::IKON_BAWAAN[$aksi->getName()])) {
            $aksi->icon(self::IKON_BAWAAN[$aksi->getName()]);
        }
    }
}
