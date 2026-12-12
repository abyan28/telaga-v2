<?php

namespace App\Filament\Resources\Beranda\Berita\Pages;

use App\Models\Beranda\Berita;
use App\Support\Beranda\PratinjauSitus;
use Livewire\Attributes\Renderless;

/**
 * Panel Pratinjau di halaman Tambah dan Ubah Berita (ui 2).
 */
trait DenganPratinjauBerita
{
    /**
     * Halaman berita dengan isian yang sedang diketik, diminta panel Pratinjau. Tidak menyimpan apa pun.
     */
    #[Renderless]
    public function htmlPratinjau(): string
    {
        return app(PratinjauSitus::class)->berita(
            $this->data['judul'] ?? null,
            $this->data['isi'] ?? null,
            $this->data['foto_sampul'] ?? null,
            $this->record instanceof Berita ? $this->record : null,
        );
    }
}
