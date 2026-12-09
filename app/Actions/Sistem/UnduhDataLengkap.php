<?php

namespace App\Actions\Sistem;

use App\Enums\Sistem\AksiLog;
use App\Models\Sistem\Akun;
use App\Support\Ekspor\BukuDataLengkap;
use App\Support\Ekspor\DataLengkap;
use App\Support\Ekspor\LembarExcel;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;

/**
 * "Unduh data lengkap" sebuah tabel (Task 11.6; arsi 6): berkas Excel berisi seluruh isi halaman rincian untuk baris
 * yang sedang tampil (kueri tabel: cari, saringan, tab, urutan), paling banyak 5.000 baris. Hanya pemegang izin
 * `ekspor.data_lengkap`, karena berkasnya memuat NIK dan data sensitif. Setiap unduhan dicatat sebagai Ekspor data.
 * Batas data tetap mengikuti kueri tabel yang diberikan pemanggil.
 */
class UnduhDataLengkap
{
    /** Jumlah baris terbanyak dalam satu berkas. */
    public const MAKS_BARIS = 5000;

    public function __construct(private readonly CatatLog $catat) {}

    /**
     * Membuat berkas. Mengembalikan null bila tidak ada baris. `terpotong` benar bila baris melebihi batas.
     *
     * @param  Builder<covariant Model>  $kueri
     * @return array{berkas: string, isi: string, jumlah: int, terpotong: bool}|null
     */
    public function handle(Akun $pelaku, DataLengkap $isi, Builder $kueri): ?array
    {
        Gate::forUser($pelaku)->authorize('ekspor.data_lengkap');

        $total = (clone $kueri)->count();

        if ($total === 0) {
            return null;
        }

        $catatan = $isi->siapkan($kueri)->limit(self::MAKS_BARIS)->get();
        $waktu = now();
        $judul = 'Data lengkap '.$isi->nama();

        $this->catat->handle(AksiLog::Ekspor, "mengunduh data lengkap {$isi->nama()} ({$catatan->count()} baris)", pelaku: $pelaku);

        return [
            'berkas' => $isi->berkas().'-'.$waktu->format('Y-m-d').'.xlsx',
            'isi' => LembarExcel::isi((new BukuDataLengkap)->susun($isi->lembar($catatan->values()), $judul, $waktu)),
            'jumlah' => $catatan->count(),
            'terpotong' => $total > self::MAKS_BARIS,
        ];
    }
}
