<?php

namespace App\Models\Surat;

use App\Enums\Surat\StatusSurat;
use App\Models\Kesiswaan\Murid;
use App\Models\Sistem\Pegawai;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Satu surat keluar (alur 11, Task 14.31). Draf memakai berkas Word `berkas`; surat yang sudah terbit dibaca dari
 * `berkas_terbit`, yang tidak pernah ditimpa.
 *
 * @property int $id
 * @property int $jenis_surat_id
 * @property int|null $murid_id
 * @property int|null $pegawai_id
 * @property string $berkas lokasi berkas Word Draf di disk privat
 * @property list<string>|null $penanda
 * @property StatusSurat $status
 * @property string|null $nomor
 * @property Carbon|null $tanggal_surat
 * @property int|null $penanda_tangan_id
 * @property string|null $berkas_terbit
 * @property array{penanda: array{nama: string, jabatan: string, nuptk: string}, gambar_ttd: bool}|null $data_terbit
 * @property string|null $pindaian
 * @property string|null $alasan_batal
 */
#[Table('surat')]
#[Fillable(['jenis_surat_id', 'murid_id', 'pegawai_id', 'berkas', 'penanda', 'status', 'nomor', 'tanggal_surat', 'penanda_tangan_id', 'berkas_terbit', 'data_terbit', 'pindaian', 'dibuat_oleh_id', 'diterbitkan_oleh_id', 'terbit_pada', 'alasan_batal', 'dibatalkan_oleh_id', 'dibatalkan_pada'])]
class Surat extends Model
{
    /** @var array<string, mixed> */
    protected $attributes = ['status' => 'draf'];

    /**
     * Pengubah tipe kolom.
     *
     * @return array<string, mixed>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusSurat::class,
            'tanggal_surat' => 'date',
            'penanda' => 'array',
            'data_terbit' => 'array',
            'terbit_pada' => 'datetime',
            'dibatalkan_pada' => 'datetime',
        ];
    }

    /** @return BelongsTo<JenisSurat, $this> */
    public function jenis(): BelongsTo
    {
        return $this->belongsTo(JenisSurat::class, 'jenis_surat_id');
    }

    /** @return BelongsTo<Murid, $this> */
    public function murid(): BelongsTo
    {
        return $this->belongsTo(Murid::class, 'murid_id');
    }

    /** @return BelongsTo<Pegawai, $this> */
    public function pegawai(): BelongsTo
    {
        return $this->belongsTo(Pegawai::class, 'pegawai_id');
    }

    /**
     * Nama murid atau pegawai yang disurati. Kosong untuk surat tanpa data.
     */
    public function perihalNama(): ?string
    {
        return $this->murid->nama_lengkap ?? $this->pegawai?->nama;
    }

    /**
     * Sebutan surat di judul halaman, pesan, dan log.
     */
    public function sebutan(): string
    {
        $nama = $this->perihalNama();

        return $this->nomor ?? 'Draf '.($this->jenis->nama ?? 'surat').($nama === null ? '' : " untuk {$nama}");
    }
}
