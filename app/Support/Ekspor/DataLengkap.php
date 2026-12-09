<?php

namespace App\Support\Ekspor;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/**
 * Isi "Unduh data lengkap" satu tabel panel staf (Task 11.6; arsi 6): seluruh isi halaman rincian untuk baris yang
 * sedang tampil, dengan kolom yang tidak mengikuti Atur Kolom. Data bertingkat (riwayat, rincian tagihan) menjadi lembar
 * tambahan. Setiap tabel yang mendapat unduhan ini punya satu kelas turunan, dipasang lewat `Datatable::pada()`.
 *
 * @phpstan-type Lembar array{nama: string, judul: list<string>, baris: list<list<mixed>>, kolomTeks?: list<int>}
 */
interface DataLengkap
{
    /**
     * Awal nama berkas unduhan, misalnya `murid-lengkap`.
     */
    public function berkas(): string;

    /**
     * Nama jamak yang tampil di log dan keterangan, misalnya `murid`.
     */
    public function nama(): string;

    /**
     * Menambahkan relasi yang dibutuhkan ke kueri tabel (eager load) agar isi lembar tidak memicu kueri per baris.
     *
     * @param  Builder<covariant Model>  $kueri
     * @return Builder<covariant Model>
     */
    public function siapkan(Builder $kueri): Builder;

    /**
     * Lembar-lembar Excel dari baris tabel. Lembar pertama berisi satu baris per catatan.
     *
     * @param  Collection<int, Model>  $catatan
     * @return list<Lembar>
     */
    public function lembar(Collection $catatan): array;
}
