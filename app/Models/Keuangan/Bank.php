<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\KelompokBank;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Nama bank atau dompet digital untuk pilihan di isian bank (spec 13.1; db bank). Tidak dirujuk tabel lain:
 * `akun_kas.nama_bank` dan `pembayaran.bank_asal` menyimpan teks namanya.
 *
 * @property int $id
 * @property string $nama
 * @property string $jenis
 * @property KelompokBank $kelompok
 */
#[Table('bank')]
#[Fillable(['nama', 'jenis', 'kelompok'])]
class Bank extends Model
{
    /** Nilai pilihan Lainnya, yang membuka isian teks bebas. */
    public const LAINNYA = '__lainnya';

    /**
     * Konversi tipe kolom.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['kelompok' => KelompokBank::class];
    }

    /**
     * Pilihan bertingkat nama bank: judul kelompok ke daftar nama (A sampai Z). Rekening tujuan sekolah memakai
     * `$denganDompet = false` (hanya jenis `bank`), bank asal wali memakai `true`.
     *
     * @return array<string, list<string>>
     */
    public static function pilihanBertingkat(bool $denganDompet): array
    {
        $hasil = [];
        $semua = static::query()
            ->when(! $denganDompet, fn ($kueri) => $kueri->where('jenis', 'bank'))
            ->orderBy('nama')
            ->get();

        foreach (KelompokBank::cases() as $kelompok) {
            $nama = $semua->where('kelompok', $kelompok)->pluck('nama')->all();

            if ($nama !== []) {
                $hasil[$kelompok->label()] = $nama;
            }
        }

        return $hasil;
    }

    /**
     * Semua nama dalam pilihan bertingkat, rata dan tanpa judul kelompok.
     *
     * @return list<string>
     */
    public static function namaPilihan(bool $denganDompet): array
    {
        return array_merge([], ...array_values(static::pilihanBertingkat($denganDompet)));
    }
}
