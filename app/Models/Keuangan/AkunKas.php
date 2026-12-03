<?php

namespace App\Models\Keuangan;

use App\Enums\Keuangan\JenisAkunKas;
use Database\Factories\Keuangan\AkunKasFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Attributes\UseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Akun kas (alur 7, db akun_kas): kotak kas tunai atau rekening bank. Saldo tidak disimpan, tetapi dihitung dari
 * saldo awal ditambah buku besar kas (Task 3.5). Akun yang sudah dipakai tidak dihapus, cukup dinonaktifkan.
 *
 * @property int $id
 * @property string $nama
 * @property JenisAkunKas $jenis
 * @property string|null $nama_bank
 * @property string|null $nomor_rekening
 * @property string|null $atas_nama
 * @property bool $tampil_ke_wali
 * @property int $saldo_awal
 * @property Carbon $tanggal_saldo_awal
 * @property bool $aktif
 */
#[Table('akun_kas')]
#[UseFactory(AkunKasFactory::class)]
#[Fillable(['nama', 'jenis', 'nama_bank', 'nomor_rekening', 'atas_nama', 'tampil_ke_wali', 'saldo_awal', 'tanggal_saldo_awal', 'aktif'])]
class AkunKas extends Model
{
    /** @use HasFactory<AkunKasFactory> */
    use HasFactory;

    /**
     * Nilai bawaan kolom yang tidak diisi saat dibuat.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'tampil_ke_wali' => false,
        'saldo_awal' => 0,
        'aktif' => true,
    ];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisAkunKas::class,
            'tampil_ke_wali' => 'boolean',
            'saldo_awal' => 'integer',
            'tanggal_saldo_awal' => 'date',
            'aktif' => 'boolean',
        ];
    }

    /**
     * Nama yang tampil di pilihan: nama akun, ditambah bank dan nomor rekening untuk akun bank.
     */
    public function labelPilihan(): string
    {
        return $this->jenis === JenisAkunKas::Bank
            ? "{$this->nama} · {$this->nama_bank} {$this->nomor_rekening} a.n. {$this->atas_nama}"
            : $this->nama;
    }

    /**
     * Akun aktif.
     *
     * @param  Builder<AkunKas>  $query
     * @return Builder<AkunKas>
     */
    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('aktif', true);
    }

    /**
     * Rekening bank aktif yang menjadi pilihan rekening tujuan wali (alur 6, cara 1).
     *
     * @param  Builder<AkunKas>  $query
     * @return Builder<AkunKas>
     */
    public function scopeTujuanWali(Builder $query): Builder
    {
        return $query->where('aktif', true)->where('jenis', JenisAkunKas::Bank)->where('tampil_ke_wali', true);
    }
}
