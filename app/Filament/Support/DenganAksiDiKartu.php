<?php

namespace App\Filament\Support;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;

/**
 * Untuk halaman panel staf yang tombol aksinya tidak boleh tampil di kartu judul (Task 14.5): kartu judul hanya berisi
 * judul dan rute. Aksi tetap didaftarkan lewat getHeaderActions() (izin, jendela konfirmasi, dan tautannya tidak
 * berubah), tetapi disembunyikan dari kepala halaman dan digambar di kartu yang dikenai lewat <x-aksi-kartu> atau
 * kepala profil. Aksi bertanda AksiKartu::TANPA_TOMBOL dipicu dari elemen lain, misalnya foto profil.
 */
trait DenganAksiDiKartu
{
    /**
     * Kepala halaman Filament membaca daftar ini; dikosongkan agar tombol tidak tampil di kartu judul.
     *
     * @return array<Action|ActionGroup>
     */
    public function getCachedHeaderActions(): array
    {
        return [];
    }

    /**
     * Aksi halaman yang sudah terdaftar, disusun menjadi tombol utama, tombol kedua, dan menu ⋯.
     *
     * @return array<int, Action|ActionGroup>
     */
    public function aksiKartu(int $tombol = 2): array
    {
        return AksiKartu::susun($this->cachedHeaderActions, $this, $tombol);
    }

    /**
     * Aksi halaman yang sama, datar tanpa menu ⋯, untuk bilah bawah di ponsel (resources/js/bilah-aksi.js yang melipatnya).
     *
     * @return array<int, Action|ActionGroup>
     */
    public function aksiKartuDatar(): array
    {
        return AksiKartu::susun($this->cachedHeaderActions, $this, null);
    }

    /**
     * Aksi terdaftar menurut namanya (termasuk yang tanpa tombol), untuk dipicu dari elemen lain.
     */
    public function aksiTerdaftar(string $nama): ?Action
    {
        foreach ($this->cachedHeaderActions as $satu) {
            if ($satu instanceof Action && $satu->getName() === $nama) {
                return $satu;
            }
        }

        return null;
    }
}
